<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ContractModel;
use App\Models\ReimbursementModel;
use App\Models\StaffdetailsModel;
use App\Models\NotificationsModel;

class Reimbursement extends BaseController {

    public function index()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!$user_info) {
            return redirect()->to(site_url('erp/login'));
        }

        $SystemModel = new SystemModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data = [
            'title'       => 'Reimburse | ' . ($xin_system['application_name'] ?? 'ISN'),
            'breadcrumbs' => 'Reimburse',
            'path_url'    => 'reimbursement',
            'user_info'   => $user_info
        ];

        $data['subview'] = view('erp/reimbursement/reimbursement_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function reimbursement_list()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['data' => []]);
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $is_admin = ($user_info['user_type'] === 'company' || $user_info['user_type'] === 'super_user' || ($user_info['user_type'] === 'staff' && $user_info['user_role_id'] == 1));

        $ReimbursementModel = new ReimbursementModel();
        $builder = $ReimbursementModel->select('ci_reimbursement_requests.*, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.profile_photo')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_reimbursement_requests.employee_id', 'left');

        if (!$is_admin) {
            $builder->where('ci_reimbursement_requests.employee_id', $usession['sup_user_id']);
        }

        $reimbursements = $builder->orderBy('ci_reimbursement_requests.reimbursement_id', 'DESC')->findAll();

        $xin_system = erp_company_settings();
        $currency = $xin_system['default_currency'] ?? 'IDR';

        $data = [];
        foreach ($reimbursements as $r) {
            $staff_name = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
            if (empty($staff_name)) $staff_name = 'Staff #' . $r['employee_id'];

            // Status badge
            if ($r['status'] == 1) {
                $status = '<span class="badge badge-light-success"><i class="feather icon-check-circle mr-1"></i>Approved</span>';
            } elseif ($r['status'] == 2) {
                $status = '<span class="badge badge-light-danger"><i class="feather icon-x-circle mr-1"></i>Rejected</span>';
            } else {
                $status = '<span class="badge badge-light-warning"><i class="feather icon-clock mr-1"></i>Pending</span>';
            }

            // Tax Option label
            $tax_map = [
                1 => 'Non Taxable',
                2 => 'Fully Taxable',
                3 => 'Partially Taxable'
            ];
            $tax_label = $tax_map[$r['contract_tax_option']] ?? 'Non Taxable';

            // Amount option label
            $amount_opt_label = ($r['is_fixed'] == 1) ? 'Fixed' : 'Percentage';

            // Month label
            $month_label = !empty($r['month_year']) ? ucfirst($r['month_year']) : '<span class="text-muted">Semua Bulan (Rutin)</span>';

            // Amount formatted
            $amount_formatted = number_to_currency($r['contract_amount'], $currency, null, 0);

            // Action buttons
            $actions = '';
            if ($is_admin && $r['status'] == 0) {
                $actions .= '<button type="button" class="btn btn-sm btn-light-success mr-1 btn-approve-reimburse" data-id="' . $r['reimbursement_id'] . '" title="ACC Reimburse"><i class="feather icon-check"></i> ACC</button>';
                $actions .= '<button type="button" class="btn btn-sm btn-light-danger mr-1 btn-reject-reimburse" data-id="' . $r['reimbursement_id'] . '" title="Tolak Reimburse"><i class="feather icon-x"></i> Tolak</button>';
            }

            if ($is_admin || $r['status'] == 0) {
                $actions .= '<button type="button" class="btn btn-sm btn-light-secondary btn-delete-reimburse" data-id="' . $r['reimbursement_id'] . '" title="Hapus"><i class="feather icon-trash-2"></i></button>';
            }

            $data[] = [
                'id'                  => $r['reimbursement_id'],
                'staff_name'          => esc($staff_name),
                'option_title'        => esc($r['option_title']),
                'contract_amount'     => $amount_formatted,
                'contract_tax_option' => $tax_label,
                'is_fixed'            => $amount_opt_label,
                'month_year'          => $month_label,
                'status'              => $status,
                'created_at'          => date('d M Y H:i', strtotime($r['created_at'])),
                'actions'             => $actions
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    public function add_reimbursement()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['result' => '', 'error' => lang('Main.xin_error_msg')]);
        }

        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $is_admin = ($user_info['user_type'] === 'company' || $user_info['user_type'] === 'super_user' || ($user_info['user_type'] === 'staff' && $user_info['user_role_id'] == 1));

        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        if ($is_admin && !empty($this->request->getPost('employee_id'))) {
            $employee_id = (int)$this->request->getPost('employee_id');
        } else {
            $employee_id = (int)$usession['sup_user_id'];
        }

        $option_title = trim($this->request->getPost('option_title') ?? '');
        $contract_amount_raw = trim($this->request->getPost('contract_amount') ?? '');
        $contract_amount = (float)str_replace(['Rp', '.', ' ', ','], ['', '', '', '.'], $contract_amount_raw);

        $contract_tax_option = (int)($this->request->getPost('contract_tax_option') ?? 1);
        $is_fixed = (int)($this->request->getPost('is_fixed') ?? 1);
        $month_year = trim($this->request->getPost('month_year') ?? '');
        $reason = trim($this->request->getPost('reason') ?? '');

        if (empty($option_title)) {
            $Return['error'] = 'Judul reimbursement (Title) wajib diisi.';
            return $this->response->setJSON($Return);
        }

        if ($contract_amount <= 0) {
            $Return['error'] = 'Nominal reimbursement (Amount) harus lebih besar dari 0.';
            return $this->response->setJSON($Return);
        }

        $ReimbursementModel = new ReimbursementModel();

        // Status default: jika Super Admin yang input langsung approved atau pending?
        // Sesuai permintaan: "tapi butuh acc super admin (masuk pusat persetujuan juga)"
        // Jika staf yang request -> status = 0 (Pending)
        $status = 0;

        $insert_data = [
            'company_id'          => $company_id,
            'employee_id'         => $employee_id,
            'contract_tax_option' => $contract_tax_option,
            'is_fixed'            => $is_fixed,
            'option_title'        => $option_title,
            'contract_amount'     => $contract_amount,
            'month_year'          => $month_year,
            'reason'              => $reason,
            'status'              => $status,
            'created_at'          => date('Y-m-d H:i:s')
        ];

        $reimbursement_id = $ReimbursementModel->insert($insert_data);

        if ($reimbursement_id) {
            // Notifikasi ke admin
            try {
                $staff_user = $UsersModel->where('user_id', $employee_id)->first();
                $staff_name = $staff_user ? ($staff_user['first_name'] . ' ' . $staff_user['last_name']) : 'Karyawan';

                $NotificationsModel = new NotificationsModel();
                $StaffdetailsModel = new StaffdetailsModel();
                $staff_det = $StaffdetailsModel->where('user_id', $employee_id)->first();

                $NotificationsModel->insert([
                    'company_id'            => $company_id,
                    'subject'               => 'Pengajuan Reimburse Baru: ' . $option_title,
                    'notification_code'     => 'REIMBURSE-' . $reimbursement_id,
                    'department_id'         => $staff_det['department_id'] ?? 0,
                    'employee_id'           => 1, // Super Admin
                    'notification_priority' => 2,
                    'description'           => $staff_name . ' mengajukan reimburse "' . $option_title . '" sebesar Rp ' . number_format($contract_amount, 0, ',', '.'),
                    'notification_status'   => 1,
                    'created_by'            => $employee_id,
                    'created_at'            => date('Y-m-d H:i:s')
                ]);
            } catch (\Throwable $e) {}

            $Return['result'] = 'Pengajuan reimburse berhasil dikirim dan menunggu persetujuan Super Admin.';
        } else {
            $Return['error'] = 'Gagal menyimpan pengajuan reimburse.';
        }

        return $this->response->setJSON($Return);
    }

    public function update_status()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['result' => '', 'error' => lang('Main.xin_error_msg')]);
        }

        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $is_admin = ($user_info['user_type'] === 'company' || $user_info['user_type'] === 'super_user' || ($user_info['user_type'] === 'staff' && $user_info['user_role_id'] == 1));

        if (!$is_admin) {
            $Return['error'] = 'Hanya Super Admin yang berhak menyetujui pengajuan reimburse.';
            return $this->response->setJSON($Return);
        }

        $reimbursement_id = (int)$this->request->getPost('reimbursement_id');
        $new_status = (int)$this->request->getPost('status'); // 1: Approved, 2: Rejected

        $ReimbursementModel = new ReimbursementModel();
        $record = $ReimbursementModel->find($reimbursement_id);
        if (!$record) {
            $Return['error'] = 'Data pengajuan reimburse tidak ditemukan.';
            return $this->response->setJSON($Return);
        }

        $ContractModel = new ContractModel();

        if ($new_status === 1) {
            // ACC: Masukkan ke ci_contract_options sebagai other_payments
            $contract_data = [
                'user_id'             => $record['employee_id'],
                'salay_type'          => 'other_payments',
                'contract_tax_option' => $record['contract_tax_option'],
                'is_fixed'            => $record['is_fixed'],
                'option_title'        => $record['option_title'],
                'month_year'          => $record['month_year'],
                'contract_amount'     => $record['contract_amount']
            ];

            // Jika sebelumnya sudah punya contract_option_id, update. Jika belum, insert baru
            if (!empty($record['contract_option_id'])) {
                $ContractModel->update($record['contract_option_id'], $contract_data);
                $contract_id = $record['contract_option_id'];
            } else {
                $contract_id = $ContractModel->insert($contract_data);
            }

            $ReimbursementModel->update($reimbursement_id, [
                'status'             => 1,
                'approved_by'        => $usession['sup_user_id'],
                'approved_at'        => date('Y-m-d H:i:s'),
                'contract_option_id' => $contract_id
            ]);

            // Kirim notifikasi ke staf
            try {
                $db = \Config\Database::connect();
                $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $record['employee_id'])->get()->getResultArray();
                if (!empty($tokens)) {
                    $fcmTokens = array_column($tokens, 'fcm_token');
                    $notifTitle = "✅ Reimburse Disetujui!";
                    $notifBody = "Pengajuan reimburse '" . $record['option_title'] . "' sebesar Rp " . number_format($record['contract_amount'], 0, ',', '.') . " telah disetujui Super Admin dan masuk ke rincian gaji Anda.";
                    \App\Controllers\MobileApi::send_push($fcmTokens, $notifTitle, $notifBody, [
                        'type' => 'reimbursement',
                        'id'   => (string)$reimbursement_id
                    ]);
                }
            } catch (\Throwable $e) {}

            $Return['result'] = 'Pengajuan reimburse berhasil disetujui (ACC) dan langsung masuk ke data reimbursement karyawan.';
        } elseif ($new_status === 2) {
            // Reject: jika ada contract_option_id, hapus dari ci_contract_options
            if (!empty($record['contract_option_id'])) {
                $ContractModel->delete($record['contract_option_id']);
            }

            $ReimbursementModel->update($reimbursement_id, [
                'status'             => 2,
                'approved_by'        => $usession['sup_user_id'],
                'approved_at'        => date('Y-m-d H:i:s'),
                'contract_option_id' => null
            ]);

            // Kirim notifikasi ke staf
            try {
                $db = \Config\Database::connect();
                $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $record['employee_id'])->get()->getResultArray();
                if (!empty($tokens)) {
                    $fcmTokens = array_column($tokens, 'fcm_token');
                    $notifTitle = "❌ Reimburse Ditolak";
                    $notifBody = "Mohon maaf, pengajuan reimburse '" . $record['option_title'] . "' sebesar Rp " . number_format($record['contract_amount'], 0, ',', '.') . " ditolak.";
                    \App\Controllers\MobileApi::send_push($fcmTokens, $notifTitle, $notifBody, [
                        'type' => 'reimbursement',
                        'id'   => (string)$reimbursement_id
                    ]);
                }
            } catch (\Throwable $e) {}

            $Return['result'] = 'Pengajuan reimburse telah ditolak.';
        }

        return $this->response->setJSON($Return);
    }

    public function delete_reimbursement()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['result' => '', 'error' => lang('Main.xin_error_msg')]);
        }

        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        $id = (int)$this->request->getPost('reimbursement_id');

        $ReimbursementModel = new ReimbursementModel();
        $record = $ReimbursementModel->find($id);
        if ($record) {
            // Hapus dari contract_options jika sempat terbuat
            if (!empty($record['contract_option_id'])) {
                $ContractModel = new ContractModel();
                $ContractModel->delete($record['contract_option_id']);
            }
            $ReimbursementModel->delete($id);
            $Return['result'] = 'Data reimbursement berhasil dihapus.';
        } else {
            $Return['error'] = 'Data tidak ditemukan.';
        }

        return $this->response->setJSON($Return);
    }
}
