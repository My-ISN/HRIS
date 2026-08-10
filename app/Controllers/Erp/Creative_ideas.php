<?php

/**
 * NOTICE OF LICENSE
 *
 * This source file is subject to the TimeHRM License
 * that is bundled with this package in the file license.txt.
 * It is also available through the world-wide-web at this URL:
 * http://www.timehrm.com/license.txt
 * If you did not receive a copy of the license and are unable to    
 * obtain it through the world-wide-web, please send an email
 * to timehrm.official@gmail.com so we can send you a copy immediately.
 *
 * @author   TimeHRM
 * @author-email  timehrm.official@gmail.com
 * @copyright  Copyright © timehrm.com All Rights Reserved
 */

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\Files\UploadedFile;

use App\Models\OffModel;
use App\Models\MainModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;
use App\Models\ComplaintsModel;
use App\Models\NotificationsModel;

class Creative_ideas extends BaseController
{

    public function index()
    {
        $RolesModel = new RolesModel();
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        $request = \Config\Services::request();
        $session = \Config\Services::session();

        $usession = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        if ($user_info['user_type'] != 'company') {
            if (!in_array('complaint1', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = lang('Dashboard.left_complaints') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'creative_ideas';
        $data['breadcrumbs'] = lang('Dashboard.left_complaints');

        $data['subview'] = view('erp/creative_ideas/key_creative', $data);
        return view('erp/layout/layout_main', $data); //page load
    }
    // |||add record|||
    public function add_complaint()
    {

        $validation =  \Config\Services::validation();
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');
        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
            $Return['csrf_hash'] = csrf_hash();
            // set rules
            $rules = [
                'title' => [
                    'rules'  => 'required',
                    'errors' => [
                        'required' => lang('Main.xin_error_field_text')
                    ]
                ],
            ];
            if (!$this->validate($rules)) {
                $ruleErrors = [
                    "title" => $validation->getError('title'),
                ];
                foreach ($ruleErrors as $err) {
                    $Return['error'] = $err;
                    if ($Return['error'] != '') {
                        $this->output($Return);
                    }
                }
            } else {
                $title = $this->request->getPost('title', FILTER_SANITIZE_STRING);
                $description = $this->request->getPost('description', FILTER_SANITIZE_STRING); // Added description capture
                $UsersModel = new UsersModel();
                $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
                if ($user_info['user_type'] == 'staff') {
                    $sup_user_id = $usession['sup_user_id'];
                    $company_id = $user_info['company_id'];
                } else {
                    $sup_user_id = $usession['sup_user_id'];
                    $company_id = $usession['sup_user_id'];
                }

                // Check if user has permission to set status, otherwise default to 0 (Pending)
                $status = 0;
                if ($user_info['user_type'] == 'company' || in_array('creative_status', staff_role_resource())) {
                    $post_status = $this->request->getPost('status', FILTER_SANITIZE_NUMBER_INT);
                    if ($post_status != '') {
                        $status = $post_status;
                    }
                }
                $data    = [
                    'company_id'  => $company_id,
                    'complaint_from'  => $sup_user_id, // [IMPORTANT] UNCOMMENTED THIS! We need to know who made it.
                    'title'  => $title,
                    'description'  => $description, // Added description to array
                    'status'  => $status,
                    'created_at' => date('d-m-Y h:i:s')
                ];
                $ComplaintsModel = new ComplaintsModel();
                $result = $ComplaintsModel->insert($data);
                $Return['csrf_hash'] = csrf_hash();

                if ($result == TRUE) {
                    $Return['result'] = lang('Success.ci_complaint_added_msg');

                    // --- TRACKER ---
                    log_user_action('Add Creative Idea', 'ci_complaints', null, 'Menambahkan ide/komplain baru: ' . $title);
                } else {
                    // [DEBUG] Capture the actual error from the Model
                    $errors = $ComplaintsModel->errors();
                    if (!empty($errors)) {
                        $Return['error'] = 'Model Error: ' . implode(', ', $errors);
                    } else {
                        $Return['error'] = 'Database Error: A column (likely "description" or "complaint_from") might be missing in your database table.';
                    }
                }
                $this->output($Return);
                exit;
            }
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
            $this->output($Return);
            exit;
        }
    }
    // |||edit record|||
    public function update_complaint()
    {

        $validation =  \Config\Services::validation();
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');

        if ($this->request->getPost('type') === 'edit_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
            $Return['csrf_hash'] = csrf_hash();

            // Load User Info to check permissions
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $is_admin = ($user_info['user_type'] == 'company');

            // Basic Rules
            $rules = [
                'title' => [
                    'rules'  => 'required',
                    'errors' => ['required' => lang('Main.xin_error_field_text')]
                ],
                'description' => [
                    'rules'  => 'required',
                    'errors' => ['required' => lang('Main.xin_error_field_text')]
                ]
            ];

            // Only validate Status if User is Admin
            if ($is_admin) {
                $rules['status'] = [
                    'rules'  => 'required',
                    'errors' => ['required' => lang('Main.xin_error_field_text')]
                ];
            }

            if (!$this->validate($rules)) {
                $ruleErrors = [
                    "title" => $validation->getError('title'),
                    "description" => $validation->getError('description')
                ];
                if ($is_admin) {
                    $ruleErrors["status"] = $validation->getError('status');
                }

                foreach ($ruleErrors as $err) {
                    $Return['error'] = $err;
                    if ($Return['error'] != '') {
                        $this->output($Return);
                    }
                }
            } else {
                $title = $this->request->getPost('title', FILTER_SANITIZE_STRING);
                $description = $this->request->getPost('description', FILTER_SANITIZE_STRING);
                $id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));

                $data = [
                    'title'  => $title,
                    'description'  => $description
                ];

                // Only update Status if User is Admin
                if ($is_admin) {
                    $status = $this->request->getPost('status', FILTER_SANITIZE_STRING);
                    $data['status'] = $status;
                }

                $ComplaintsModel = new ComplaintsModel();
                $result = $ComplaintsModel->update($id, $data);
                $Return['csrf_hash'] = csrf_hash();
                if ($result == TRUE) {
                    $Return['result'] = lang('Success.ci_complaint_updated_msg');
                    // --- TRACKER ---
                    log_user_action('Update Creative Idea', 'ci_complaints', $id, 'Memperbarui ide/komplain: ' . $title);

                    // --- NOTIFICATION ---
                    try {
                        $complaint_data = $ComplaintsModel->find($id);
                        if ($complaint_data && $is_admin) {
                            $NotificationsModel = new NotificationsModel();
                            $status_names = [
                                0 => lang('Main.xin_pending'),
                                1 => lang('Main.xin_accepted'),
                                2 => lang('Main.xin_rejected')
                            ];
                            $current_status = $status_names[$status] ?? 'Unknown';

                            $notif_data = [
                                'company_id'            => $user_info['company_id'],
                                'subject'               => 'Update Status Ide Kreatif',
                                'notification_code'     => generate_random_code(),
                                'department_id'         => null,
                                'employee_id'           => $complaint_data['complaint_from'],
                                'notification_priority' => 2, // Medium
                                'description'           => 'Status ide kreatif anda "' . $title . '" telah diupdate menjadi: ' . $current_status,
                                'notification_status'   => 1,
                                'created_by'            => $usession['sup_user_id'],
                                'created_at'            => date('Y-m-d H:i:s')
                            ];
                            $NotificationsModel->insert($notif_data);
                        }

                        // Auto create To-Do Item for user_id = 2 if status == 1 (ACC)
                        if (isset($status) && $status == 1) {
                            $TodoModel = new \App\Models\TodoModel();
                            $existing = $TodoModel->where('user_id', 2)
                                ->like('description', '[Ide Kreatif] ' . $title, 'after')
                                ->first();
                            if (!$existing && !empty($complaint_data)) {
                                $creator = $UsersModel->find($complaint_data['complaint_from']);
                                $creator_name = $creator ? trim($creator['first_name'] . ' ' . $creator['last_name']) : '';

                                $TodoModel->insert([
                                    'company_id'   => $complaint_data['company_id'] ?? 1,
                                    'user_id'      => 2,
                                    'description'  => '[Ide Kreatif] ' . $title . ($creator_name ? ' (' . $creator_name . ')' : ''),
                                    'is_done'      => 0,
                                    'priority'     => 2,
                                    'is_recurring' => 0,
                                    'created_at'   => date('Y-m-d H:i:s')
                                ]);
                            }
                        }
                    } catch (\Exception $e) {
                        log_message('error', 'Notification Error (Creative Idea): ' . $e->getMessage());
                    }
                } else {
                    $Return['error'] = lang('Main.xin_error_msg');
                }
                $this->output($Return);
                exit;
            }
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
            $this->output($Return);
            exit;
        }
    }
    // record list
    public function complaints_list()
    {

        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $RolesModel = new RolesModel();
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        $ComplaintsModel = new ComplaintsModel();
        $ConstantsModel = new ConstantsModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] == 'staff') {
            // [MODIFIED] STAFF ONLY SEE THEIR OWN RECORDS
            $get_data = $ComplaintsModel
                ->where('company_id', $user_info['company_id'])
                ->where('complaint_from', $usession['sup_user_id']) // Filter by my ID
                ->orderBy('complaint_id', 'ASC')
                ->findAll();
        } else {
            // [ADMIN/COMPANY] SEE ALL RECORDS (To Approve them)
            $get_data = $ComplaintsModel
                ->where('company_id', $usession['sup_user_id'])
                ->orderBy('complaint_id', 'ASC')
                ->findAll();
        }
        $data = array();

        foreach ($get_data as $r) {

            // [NEW] 1. FETCH USER INFO (Name & Photo)
            $user_creator = $UsersModel->where('user_id', $r['complaint_from'])->first();
            if ($user_creator) {
                $fname = $user_creator['first_name'] . ' ' . $user_creator['last_name'];
                // Format: Avatar + Name + Email
                $uname = '<div class="d-inline-block align-middle">
                    <img src="' . base_url() . '/uploads/users/thumb/' . $user_creator['profile_photo'] . '" class="img-radius align-top m-r-15" style="width:40px;">
                    <div class="d-inline-block">
                        <h6 class="m-b-0">' . $fname . '</h6>
                        <p class="m-b-0">' . $user_creator['email'] . '</p>
                    </div>
                </div>';
            } else {
                $uname = 'Unknown User';
            }

            // 2. BUTTONS LOGIC
            if (in_array('complaint3', staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
                $edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' . lang('Main.xin_edit') . '"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="' . uencode($r['complaint_id']) . '"><i class="feather icon-edit"></i></button></span>';
            } else {
                $edit = '';
            }
            if (in_array('complaint4', staff_role_resource()) || $user_info['user_type'] == 'company') { //delete
                $delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['complaint_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
            } else {
                $delete = '';
            }

            // 3. STATUS BADGES
            if ($r['status'] == 0) {
                $status = '<span class="badge badge-light-warning">' . lang('Main.xin_pending') . '</span>';
            } else if ($r['status'] == 1) {
                $status = '<span class="badge badge-light-success">' . lang('Main.xin_accepted') . '</span>';
            } else if ($r['status'] == 2) {
                $status = '<span class="badge badge-light-danger">' . lang('Main.xin_rejected') . '</span>';
            }

            // 4. TITLE & OVERLAY
            $title = $r['title'];
            $combhr = $edit . $delete;

            if (in_array('complaint3', staff_role_resource()) || in_array('complaint4', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $ititle = '
                ' . $title . '
                <div class="overlay-edit">
                    ' . $combhr . '
                </div>';
            } else {
                $ititle = $title;
            }

            // 5. FINAL DATA ARRAY (Added $uname at the start)
            $data[] = array(
                $uname,   // <--- New "User" Column
                $ititle,
                $status
            );
        }
        $output = array(
            //"draw" => $draw,
            "data" => $data
        );
        echo json_encode($output);
        exit();
    }
    // read record
    public function read_complaints()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $id = $request->getGet('field_id');
        $data = [
            'field_id' => $id,
        ];
        if ($session->has('sup_username')) {
            return view('erp/creative_ideas/dialog_creative', $data);
        } else {
            return redirect()->to(site_url('erp/login'));
        }
    }
    // delete record
    public function delete_complaint()
    {

        if ($this->request->getPost('type') == 'delete_record') {
            $session = \Config\Services::session();
            $request = \Config\Services::request();
            $usession = $session->get('sup_username');

            $id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
            $ComplaintsModel = new ComplaintsModel();
            $result = $ComplaintsModel->where('complaint_id', $id)->delete($id);

            // 1. Setup Response Data
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
            $Return['csrf_hash'] = csrf_hash();

            if ($result == TRUE) {
                $Return['result'] = lang('Success.ci_complaint_deleted_msg');
                // --- TRACKER ---
                log_user_action('Delete Creative Idea', 'ci_complaints', $id, 'Menghapus ide/komplain secara permanen.');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }

            // 2. INTELLIGENT RESPONSE CHECK
            // If this request came from JavaScript (AJAX), send JSON
            if ($this->request->isAJAX()) {
                $this->output($Return);
            }
            // If this was a normal Form Submit (Fallback), REDIRECT back to the page
            else {
                if ($result == TRUE) {
                    $session->setFlashdata('message', lang('Success.ci_complaint_deleted_msg'));
                } else {
                    $session->setFlashdata('error', lang('Main.xin_error_msg'));
                }
                return redirect()->to(site_url('erp/creative-ideas'));
            }
        }
    }

    // Quick Update Status (ACC / Tolak) dari Dashboard Super Admin
    public function quick_update_status()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['result' => '', 'error' => 'Silakan login terlebih dahulu.']);
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        // Check Admin Permission: Company OR Super User OR Staff with Role 1 OR permission creative_status
        $is_admin = ($user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user' || $user_info['user_type'] == 'superadmin' || $user_info['user_type'] == 'super_admin' || ($user_info['user_type'] == 'staff' && $user_info['user_role_id'] == 1) || in_array('creative_status', staff_role_resource()));

        if (!$is_admin) {
            return $this->response->setJSON(['result' => '', 'error' => 'Anda tidak memiliki hak akses untuk memproses ide ini.']);
        }

        $complaint_id = (int)$this->request->getPost('complaint_id');
        $status = (int)$this->request->getPost('status'); // 1 = ACC (Accepted), 2 = Tolak (Rejected)

        if ($complaint_id <= 0 || !in_array($status, [1, 2])) {
            return $this->response->setJSON(['result' => '', 'error' => 'Parameter permintaan tidak valid.']);
        }

        $ComplaintsModel = new ComplaintsModel();
        $complaint = $ComplaintsModel->find($complaint_id);
        if (!$complaint) {
            return $this->response->setJSON(['result' => '', 'error' => 'Data ide kreatif tidak ditemukan.']);
        }

        $ComplaintsModel->update($complaint_id, ['status' => $status]);

        $status_text = ($status == 1) ? 'Disetujui (ACC)' : 'Ditolak';
        log_user_action('Quick Update Status Creative Idea', 'ci_complaints', $complaint_id, 'Mengubah status ide "' . $complaint['title'] . '" menjadi: ' . $status_text);

        // Send Notification to staff
        try {
            $NotificationsModel = new NotificationsModel();
            $status_names = [1 => 'Disetujui', 2 => 'Ditolak'];
            $NotificationsModel->insert([
                'company_id'        => $complaint['company_id'],
                'subject'           => 'Update Status Ide Kreatif',
                'notification_code' => generate_random_code(),
                'employee_id'       => $complaint['complaint_from'],
                'module_id'         => $complaint_id,
                'notification_type' => 'creative_idea',
                'description'       => 'Ide Kreatif "' . $complaint['title'] . '" telah ' . $status_names[$status] . '.',
                'created_at'        => date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {}

        // Auto create To-Do Item for user_id = 2 if status == 1 (ACC)
        if ($status == 1) {
            try {
                $TodoModel = new \App\Models\TodoModel();
                $existing = $TodoModel->where('user_id', 2)
                    ->like('description', '[Ide Kreatif] ' . $complaint['title'], 'after')
                    ->first();
                if (!$existing) {
                    $creator = $UsersModel->find($complaint['complaint_from']);
                    $creator_name = $creator ? trim($creator['first_name'] . ' ' . $creator['last_name']) : '';

                    $TodoModel->insert([
                        'company_id'   => $complaint['company_id'] ?? 1,
                        'user_id'      => 2,
                        'description'  => '[Ide Kreatif] ' . $complaint['title'] . ($creator_name ? ' (' . $creator_name . ')' : ''),
                        'is_done'      => 0,
                        'priority'     => 2,
                        'is_recurring' => 0,
                        'created_at'   => date('Y-m-d H:i:s')
                    ]);
                }
            } catch (\Exception $e) {
                log_message('error', 'Todo Create Error (Creative Idea ACC): ' . $e->getMessage());
            }
        }

        return $this->response->setJSON([
            'result' => 'Ide "' . $complaint['title'] . '" berhasil ' . $status_text,
            'error'  => '',
            'csrf_hash' => csrf_hash()
        ]);
    }
}

