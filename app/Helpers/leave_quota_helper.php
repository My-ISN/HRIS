<?php

use App\Models\LeavePolicyModel;
use App\Models\StaffdetailsModel;
use CodeIgniter\I18n\Time;

if (!function_exists('leave_months_between')) {
    function leave_months_between(Time $from, Time $to): int
    {
        $years  = (int) $to->format('Y') - (int) $from->format('Y');
        $months = (int) $to->format('n') - (int) $from->format('n');
        $total  = ($years * 12) + $months;

        if ((int) $to->format('j') < (int) $from->format('j')) {
            $total--;
        }

        return max(0, $total);
    }
}

if (!function_exists('get_leave_quota')) {
    /**
     * Ambil kuota cuti seorang karyawan untuk satu jenis cuti, tahun berjalan.
     * SELALU DIHITUNG LIVE dari leave_policy + tanggal masuk (date_of_joining) —
     * TIDAK dibekukan/disimpan di tabel manapun. Jadi begitu leave_policy diubah
     * (misal kuota diganti dari 10 ke 6), efeknya langsung kelihatan di halaman
     * manapun yang manggil function ini, tanpa delay atau data basi.
     *
     * - Jenis cuti TANPA leave_policy -> pakai kuota flat lama (field_one),
     *   tidak berubah sama sekali.
     * - Jenis cuti DENGAN leave_policy:
     *     - masa kerja belum cukup -> 0
     *     - masa kerja cukup, tahun pertama eligible & prorate aktif -> dihitung prorata
     *     - masa kerja cukup, bukan tahun pertama -> kuota penuh sesuai policy saat ini
     */
    function get_leave_quota(int $employee_id, int $leave_type_id, int $fallback_quota = 12): int
    {
        static $policyModel  = null;
        static $detailsModel = null;

        if ($policyModel === null) {
            $policyModel  = new LeavePolicyModel();
            $detailsModel = new StaffdetailsModel();
        }

        $policy = $policyModel->where('leave_type_id', $leave_type_id)->first();

        if (!$policy) {
            return $fallback_quota;
        }

        $detail = $detailsModel->where('user_id', $employee_id)->first();

        if (!$detail || empty($detail['date_of_joining'])) {
            return 0;
        }

        $today        = Time::now();
        $joinDate     = Time::parse($detail['date_of_joining']);
        $monthsWorked = leave_months_between($joinDate, $today);

        if ($monthsWorked < (int) $policy['min_masa_kerja_bulan']) {
            return 0; // belum genap masa kerja minimum
        }

        $currentYear         = (int) $today->format('Y');
        $eligibleDate        = $joinDate->addMonths((int) $policy['min_masa_kerja_bulan']);
        $isFirstEligibleYear = ((int) $eligibleDate->format('Y')) === $currentYear;

        if ($isFirstEligibleYear && (int) $policy['prorate_tahun_pertama'] === 1) {
            $eligibleMonth   = (int) $eligibleDate->format('n');
            $remainingMonths = 13 - $eligibleMonth; // eligible Maret(3) -> 10 bulan (Mar-Des)
            return (int) round(($remainingMonths / 12) * (int) $policy['default_kuota_per_tahun']);
        }

        return (int) $policy['default_kuota_per_tahun'];
    }
}

if (!function_exists('get_active_leave_types')) {
    /**
     * Ambil HANYA jenis cuti yang punya leave_policy aktif untuk company ini.
     * Dipakai buat filter tampilan "Pemantauan Sisa Cuti Staff" supaya cuma
     * nampilin jenis cuti yang sudah diaktifkan lewat halaman Kebijakan Cuti.
     */
    function get_active_leave_types(int $company_id): array
    {
        $policyModel    = new LeavePolicyModel();
        $constantsModel = new \App\Models\ConstantsModel();

        $active_type_ids = array_column(
            $policyModel->where('company_id', $company_id)->findAll(),
            'leave_type_id'
        );

        if (empty($active_type_ids)) {
            return [];
        }

        return $constantsModel
            ->where('company_id', $company_id)
            ->where('type', 'leave_type')
            ->whereIn('constants_id', $active_type_ids)
            ->orderBy('category_name', 'ASC')
            ->findAll();
    }
}
