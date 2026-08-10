<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;

class Live extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $today = date('Y-m-d');

        // 1. Query staff yang masuk payroll (sama persis dengan logic di Payroll.php)
        $iskom_user_ids = $db->table('ci_erp_users_details ud')
            ->select('ud.user_id')
            ->join('ci_departments d', 'd.department_id = ud.department_id', 'left')
            ->where('d.department_name IS NOT NULL')
            ->like('d.department_name', 'ISKOM', 'both')
            ->get()->getResultArray();

        $iskom_ids = array_column($iskom_user_ids, 'user_id');

        $builder = $db->table('ci_erp_users u')
            ->select('u.user_id, u.first_name, u.last_name, u.profile_photo, u.username, u.email, ud.salay_type, ud.basic_salary, des.designation_name, dep.department_name, s.shift_name')
            ->join('ci_erp_users_details ud', 'ud.user_id = u.user_id', 'left')
            ->join('ci_designations des', 'des.designation_id = ud.designation_id', 'left')
            ->join('ci_departments dep', 'dep.department_id = ud.department_id', 'left')
            ->join('ci_office_shifts s', 's.office_shift_id = ud.office_shift_id', 'left')
            ->where('u.user_type', 'staff')
            ->where('u.is_active', 1)
            ->groupStart()
                ->where('ud.salay_type', 1)
                ->orWhere('ud.salay_type', 2)
            ->groupEnd()
            ->like('s.shift_name', 'ISN', 'both');

        if (!empty($iskom_ids)) {
            $builder->whereIn('u.user_id', $iskom_ids);
        }

        $payroll_staff = $builder->orderBy('u.first_name', 'ASC')->get()->getResultArray();

        // 2. Query data presensi hari ini dari ci_timesheet
        $timesheets = $db->table('ci_timesheet')
            ->where('attendance_date', $today)
            ->get()->getResultArray();

        // Index timesheet berdasarkan employee_id
        $ts_map = [];
        foreach ($timesheets as $ts) {
            $ts_map[$ts['employee_id']] = $ts;
        }

        // 3. Kelompokkan ke 4 kategori presensi
        $belum_absen = [];
        $absen_istirahat = [];
        $istirahat_masuk = [];
        $belum_absen_pulang = [];

        foreach ($payroll_staff as $s) {
            $emp_id = $s['user_id'];
            $ts = $ts_map[$emp_id] ?? null;

            $has_clock_in  = !empty($ts['clock_in']);
            $has_break_out = !empty($ts['break_out']);
            $has_break_in  = !empty($ts['break_in']);
            $has_clock_out = !empty($ts['clock_out']);

            $s['timesheet'] = $ts;

            // Kategori 1: Belum Absen sama sekali hari ini
            if (!$has_clock_in) {
                $belum_absen[] = $s;
            } else {
                // Kategori 4: Belum Absen Pulang (Sudah clock-in tapi belum clock-out)
                if (!$has_clock_out) {
                    $belum_absen_pulang[] = $s;
                }

                // Kategori 2: Absen Istirahat (Sedang Istirahat: break_out terisi, break_in belum)
                if ($has_break_out && !$has_break_in) {
                    $absen_istirahat[] = $s;
                }

                // Kategori 3: Istirahat Masuk (Sudah Kembali Istirahat: break_out & break_in terisi)
                if ($has_break_out && $has_break_in) {
                    $istirahat_masuk[] = $s;
                }
            }
        }

        // Response jika permintaan AJAX untuk live auto-refresh data
        if ($this->request->isAJAX() || $this->request->getGet('json') == 1) {
            return $this->response->setJSON([
                'success'             => true,
                'today'               => date('d F Y'),
                'payroll_staff_count' => count($payroll_staff),
                'belum_absen'         => $belum_absen,
                'absen_istirahat'     => $absen_istirahat,
                'istirahat_masuk'     => $istirahat_masuk,
                'belum_absen_pulang'  => $belum_absen_pulang,
            ]);
        }

        $data = [
            'today_formatted'     => date('d F Y'),
            'payroll_staff_count' => count($payroll_staff),
            'belum_absen'         => $belum_absen,
            'absen_istirahat'     => $absen_istirahat,
            'istirahat_masuk'     => $istirahat_masuk,
            'belum_absen_pulang'  => $belum_absen_pulang,
        ];

        return view('erp/live/index', $data);
    }
}
