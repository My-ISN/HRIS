<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\RentalBillingModel;
use App\Libraries\RentalBillingConfig as BillingSettings;

/**
 * Menu "Pengaturan Tagihan": atur tanggal & jam terbit tagihan bulanan sewa multi-bulan.
 *   GET  erp/rental-billing-settings
 *   POST erp/rental-billing-settings/save
 */
class RentalBillingSettings extends BaseController
{
    /** @return array [userId|null, bool diizinkan] — company, atau staff dengan hak "rental_shipping" (sama seperti menu Biaya Kirim) */
    private function auth(): array
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession || !isset($usession['sup_user_id'])) {
            return [null, false];
        }
        $user = (new UsersModel())->where('user_id', $usession['sup_user_id'])->first();
        $type = $user['user_type'] ?? '';
        $ok   = ($type === 'company') || ($type === 'staff' && in_array('rental_shipping', staff_role_resource()));
        return [(int) $usession['sup_user_id'], $ok];
    }

    public function index()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }

        [$uid, $allowed] = $this->auth();
        if (!$allowed) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $xin_system = (new SystemModel())->where('setting_id', 1)->first();

        $data = [
            'title'       => 'Pengaturan Tagihan Bulanan | ' . ($xin_system['application_name'] ?? ''),
            'path_url'    => 'rental_billing_settings',
            'breadcrumbs' => 'Rent Plan - Pengaturan Tagihan Bulanan',
            'settings'    => BillingSettings::get(),
            'upcoming'    => (new RentalBillingModel())->getUpcoming(10),
        ];

        $data['subview'] = view('erp/rent_plan/rental_billing_settings', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function save()
    {
        $Return = ['success' => false, 'message' => '', 'csrf_hash' => csrf_hash()];

        [$uid, $allowed] = $this->auth();
        if (!$allowed) {
            $Return['message'] = 'Tidak punya izin untuk mengubah pengaturan ini.';
            return $this->response->setJSON($Return);
        }

        $day  = (int) $this->request->getPost('billing_day');
        $due  = (int) $this->request->getPost('due_day');
        $time = trim((string) $this->request->getPost('billing_time'));

        if ($day < 1 || $day > 31) {
            $Return['message'] = 'Tanggal terbit harus antara 1 dan 31.';
            return $this->response->setJSON($Return);
        }
        if ($due < 1 || $due > 31) {
            $Return['message'] = 'Tanggal jatuh tempo harus antara 1 dan 31.';
            return $this->response->setJSON($Return);
        }
        if (!BillingSettings::isValidTime($time)) {
            $Return['message'] = 'Jam terbit tidak valid (format HH:MM, contoh 08:00).';
            return $this->response->setJSON($Return);
        }

        if (!BillingSettings::save($day, $time, $due, $uid)) {
            $Return['message'] = 'Gagal menyimpan pengaturan.';
            return $this->response->setJSON($Return);
        }

        // Tagihan yang belum terbit ikut mengikuti tanggal baru
        $changed = (new RentalBillingModel())->rescheduleScheduled();

        $Return['success'] = true;
        $Return['message'] = "Pengaturan disimpan: tagihan terbit tiap tanggal $day pukul $time WIB, jatuh tempo tanggal $due."
            . ($changed > 0 ? " $changed tagihan yang belum terbit dijadwalkan ulang." : '');
        $Return['changed'] = $changed;
        return $this->response->setJSON($Return);
    }
}
