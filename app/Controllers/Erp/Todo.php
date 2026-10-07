<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\StaffdetailsModel;
use App\Models\TodoModel;
use App\Models\TicketreplyModel;
use App\Models\NotificationsModel;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\Pager\Pager;

class Todo extends BaseController
{
    public function index()
    {
        $RolesModel  = new RolesModel();
        $TodoModel   = new TodoModel();
        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();
        $session     = \Config\Services::session();
        $usession    = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }

        $xin_system  = $SystemModel->where('setting_id', 1)->first();
        $user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        $employees          = [];
        $selected_employee  = null;
        $employee_todos     = [];

        // Definisi perPage & search di atas semua blok agar tersedia untuk staff & company
        $perPage = $this->request->getGet('perPage') ?? 10;
        $perPage = is_numeric($perPage) && $perPage > 0 ? (int)$perPage : 10;
        $search  = $this->request->getGet('search', FILTER_SANITIZE_STRING);

        $is_admin = in_array($user_info['user_type'], ['company', 'super_user']);

        if ($is_admin) {
            $employees = $UsersModel->getActiveEmployees();

            // Ambil company_id yang relevan
            $adminCompanyId = ($user_info['user_type'] == 'staff')
                ? $user_info['company_id']
                : $usession['sup_user_id'];

            // --- OPTIMIZED: Get counts in one shot (N+1 Fix) ---
            $todoCounts = $TodoModel
                ->select('user_id, COUNT(todo_item_id) as total')
                ->where('yeeted_at', null)
                ->where('is_done', 0)
                ->groupBy('user_id')
                ->findAll();

            $countsMap = [];
            foreach ($todoCounts as $tc) {
                $countsMap[$tc['user_id']] = $tc['total'];
            }

            foreach ($employees as $key => $emp) {
                $employees[$key]['incomplete_todo'] = $countsMap[$emp['user_id']] ?? 0;
            }
            // --- END OPTIMIZATION ---

            // --- SHORTCUT: 8 user dengan todo paling baru dikirim ---
            $db = \Config\Database::connect();
            $shortcutRows = $db->table('ci_todo_items t')
                ->select('t.user_id, MAX(t.created_at) as last_sent')
                ->where('t.yeeted_at', null)
                ->groupBy('t.user_id')
                ->orderBy('last_sent', 'DESC')
                ->limit(8)
                ->get()->getResultArray();

            $shortcut_employees = [];
            if (!empty($shortcutRows)) {
                $shortcutUserIds = array_column($shortcutRows, 'user_id');
                $usersList = $UsersModel->whereIn('user_id', $shortcutUserIds)->findAll();
                $usersById = [];
                foreach ($usersList as $u) {
                    $usersById[$u['user_id']] = $u;
                }

                foreach ($shortcutRows as $row) {
                    if (isset($usersById[$row['user_id']])) {
                        $emp = $usersById[$row['user_id']];
                        $emp['last_sent']       = $row['last_sent'];
                        $emp['incomplete_todo'] = $countsMap[$emp['user_id']] ?? 0;
                        $shortcut_employees[]   = $emp;
                    }
                }
            }
            // --- END SHORTCUT ---

            $selectedId = $this->request->getGet('employee_id');
            if ($selectedId) {
                $selected_employee = $UsersModel->where('user_id', $selectedId)->first();

                if ($selected_employee) {
                    $employee_todos_builder = $TodoModel
                        ->where('yeeted_at', null)
                        ->where('user_id', $selectedId)
                        ->orderBy('is_done', 'ASC')->orderBy('priority', 'ASC')->orderBy('todo_item_id', 'DESC');
                    
                    if ($search) {
                        $employee_todos_builder->like('description', $search);
                    }

                    $employee_todos = $employee_todos_builder->paginate($perPage, 'employee');
                    $employee_pager = $TodoModel->pager;
                }
            }
        }

        // Pagination for staff or self-todo
        $today = date('Y-m-d');

        if ($user_info['user_type'] == 'staff') {
            $todo_builder = $TodoModel
                ->where('yeeted_at', null)
                ->where('company_id', $user_info['company_id'])
                ->where('user_id', $usession['sup_user_id'])
                ->orderBy('is_done', 'ASC')->orderBy('priority', 'ASC')->orderBy('todo_item_id', 'DESC');
            
            if ($search) {
                $todo_builder->like('description', $search);
            }

            $todo = $todo_builder->paginate($perPage, 'default');
            $pager = $TodoModel->pager;

            $whereBase          = ['yeeted_at' => null, 'company_id' => $user_info['company_id'], 'user_id' => $usession['sup_user_id']];
            $todo_total         = $TodoModel->where($whereBase)->countAllResults();
            $todo_done          = $TodoModel->where($whereBase)->where('is_done', 1)->countAllResults();
            $todo_done_today    = $TodoModel->where($whereBase)->where('is_done', 1)->where("DATE(done_at)", $today)->countAllResults();
            $todo_created_today = $TodoModel->where($whereBase)->where("DATE(created_at)", $today)->countAllResults();

        } elseif ($is_admin) {
            // Admin/super_user — tampilkan todo milik sendiri, tapi stat ikuti karyawan yang dipilih
            $selectedId = $this->request->getGet('employee_id');
            $viewUserId = $selectedId ?: $usession['sup_user_id'];

            $todo_builder = $TodoModel
                ->where('yeeted_at', null)
                ->where('user_id', $usession['sup_user_id'])
                ->orderBy('is_done', 'ASC')->orderBy('priority', 'ASC')->orderBy('todo_item_id', 'DESC');
            
            if ($search) {
                $todo_builder->like('description', $search);
            }

            $todo = $todo_builder->paginate($perPage, 'default');
            $pager = $TodoModel->pager;

            // Stat mengikuti user yang sedang dilihat (karyawan dipilih atau diri sendiri)
            $whereBase          = ['yeeted_at' => null, 'user_id' => $viewUserId];
            $todo_total         = $TodoModel->where($whereBase)->countAllResults();
            $todo_done          = $TodoModel->where($whereBase)->where('is_done', 1)->countAllResults();
            $todo_done_today    = $TodoModel->where($whereBase)->where('is_done', 1)->where("DATE(done_at)", $today)->countAllResults();
            $todo_created_today = $TodoModel->where($whereBase)->where("DATE(created_at)", $today)->countAllResults();

        } else {
            $todo_builder = $TodoModel
                ->where('yeeted_at', null)
                ->where('user_id', $usession['sup_user_id'])
                ->orderBy('is_done', 'ASC')->orderBy('priority', 'ASC')->orderBy('todo_item_id', 'DESC');

            if ($search) {
                $todo_builder->like('description', $search);
            }

            $todo = $todo_builder->paginate($perPage, 'default');
            $pager = $TodoModel->pager;

            $whereBase          = ['yeeted_at' => null, 'user_id' => $usession['sup_user_id']];
            $todo_total         = $TodoModel->where($whereBase)->countAllResults();
            $todo_done          = $TodoModel->where($whereBase)->where('is_done', 1)->countAllResults();
            $todo_done_today    = $TodoModel->where($whereBase)->where('is_done', 1)->where("DATE(done_at)", $today)->countAllResults();
            $todo_created_today = $TodoModel->where($whereBase)->where("DATE(created_at)", $today)->countAllResults();
        }

        $todo_pending = $todo_total - $todo_done;

        // Fetch all active employees for selection in the view
        $all_users = $UsersModel->getActiveEmployees();

        // Pass data to view
        $data = [
            'title'              => lang('Dashboard.dashboard_to_do_list') . ' | ' . $xin_system['application_name'],
            'path_url'           => 'todo',
            'breadcrumbs'        => lang('Dashboard.dashboard_to_do_list'),
            'employees'          => $employees,
            'selected_employee'  => $selected_employee,
            'employee_todos'     => $employee_todos,
            'todo'               => $todo,
            'pager'              => $pager,
            'employee_pager'     => $employee_pager ?? null,
            'perPage'            => $perPage,
            'search'             => $search,
            'user_info'          => $user_info,
            'all_users'          => $all_users,
            'todo_total'         => $todo_total,
            'todo_done'          => $todo_done,
            'todo_pending'       => $todo_pending,
            'todo_done_today'    => $todo_done_today,
            'todo_created_today' => $todo_created_today,
            'shortcut_employees' => $shortcut_employees ?? [],
        ];

        // Render the view with data
        $data['subview'] = view('erp/todo/key_todo', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function add_todo()
    {
        $session    = \Config\Services::session();
        $request    = \Config\Services::request();
        $usession   = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $TodoModel  = new TodoModel();

        $type = $request->getPost('type', FILTER_SANITIZE_STRING);

        // Berdasarkan type, gunakan input yang sesuai
        if ($type === 'add_regular') {
            $task_description = $request->getPost('regular_task_description', FILTER_SANITIZE_STRING);
        } elseif ($type === 'add_recurring') {
            $task_description = $request->getPost('recurring_task_description', FILTER_SANITIZE_STRING);
        } else {
            $task_description = '';
        }

        if (!$task_description) {
            $session->setFlashdata('error', lang('Main.xin_error_msg'));
            return redirect()->back();
        }

        $employee_id = $request->getPost('employee_id', FILTER_SANITIZE_STRING);
        $target_user_id = $employee_id ? $employee_id : $usession['sup_user_id'];

        $user_info  = $UsersModel->where('user_id', $target_user_id)->first();
        // Fallback safety
        if (!$user_info) {
            $target_user_id = $usession['sup_user_id'];
            $user_info = $UsersModel->where('user_id', $target_user_id)->first();
        }

        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        switch ($type) {
            case 'add_regular':

                $image_path = null;
                $uploadedImage = $request->getFile('todo_image');
                if ($uploadedImage && $uploadedImage->isValid() && !$uploadedImage->hasMoved()) {
                    $newName = $uploadedImage->getRandomName();
                    $uploadDir = FCPATH . 'uploads/todo_images/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $uploadedImage->move($uploadDir, $newName);
                    $image_path = 'uploads/todo_images/' . $newName;
                }

                $data = [
                    'company_id'  => $company_id,
                    'user_id'     => $target_user_id,
                    'description' => $task_description,
                    'image_path'  => $image_path,
                    'is_done'     => 0,
                    'created_at'  => date('Y-m-d H:i:s'),
                    'is_recurring' => 0
                ];
                $result = $TodoModel->insert($data);
                $todo_id = $TodoModel->insertID();
                break;

            case 'add_recurring':
                $user_ids = $request->getPost('user_ids');
                if (!is_array($user_ids)) {
                    $user_ids = !empty($user_ids) ? explode(',', $user_ids) : [$usession['sup_user_id']];
                }

                $task_description = $request->getPost('recurring_task_description', FILTER_SANITIZE_STRING);
                $recurring_end_date = $request->getPost('recurring_end_date', FILTER_SANITIZE_STRING);
                if (empty($task_description) || empty($recurring_end_date)) {
                    $session->setFlashdata('error', 'Task description dan End Date harus diisi.');
                    return redirect()->back();
                }

                $recurring_type = $request->getPost('recurring_type', FILTER_SANITIZE_STRING);
                if ($recurring_type === 'by_day') {
                    $recurring_day = $request->getPost('recurring_day', FILTER_SANITIZE_STRING);
                    if (empty($recurring_day)) {
                        $session->setFlashdata('error', 'Recurring day harus dipilih.');
                        return redirect()->back();
                    }
                    $current_date = date('Y-m-d');
                    while (strtotime($current_date) <= strtotime($recurring_end_date)) {
                        if (date('l', strtotime($current_date)) == $recurring_day) {
                            foreach ($user_ids as $uid) {
                                $data = [
                                    'company_id'  => $company_id,
                                    'user_id'     => $uid,
                                    'description' => $task_description . " (Recurring on " . $recurring_day . ")",
                                    'is_done'     => 0,
                                    'created_at'  => $current_date . ' ' . date('H:i:s'),
                                    'is_recurring' => 1
                                ];
                                $TodoModel->insert($data);
                            }
                        }
                        $current_date = date('Y-m-d', strtotime($current_date . ' +1 day'));
                    }
                } elseif ($recurring_type === 'by_date') {
                    $recurring_date = $request->getPost('recurring_date', FILTER_SANITIZE_STRING);
                    if (empty($recurring_date) || !is_numeric($recurring_date)) {
                        $session->setFlashdata('error', 'Recurring date harus berupa angka (1-31).');
                        return redirect()->back();
                    }
                    $recurring_date = intval($recurring_date);
                    $current_date = date('Y-m-') . str_pad($recurring_date, 2, '0', STR_PAD_LEFT);
                    if (strtotime($current_date) < strtotime(date('Y-m-d'))) {
                        $current_date = date('Y-m-d', strtotime($current_date . ' +1 month'));
                    }
                    while (strtotime($current_date) <= strtotime($recurring_end_date)) {
                        foreach ($user_ids as $uid) {
                            $data = [
                                'company_id'  => $company_id,
                                'user_id'     => $uid,
                                'description' => $task_description . " (Recurring on date " . $recurring_date . ")",
                                'is_done'     => 0,
                                'created_at'  => $current_date . ' ' . date('H:i:s'),
                                'is_recurring' => 1
                            ];
                            $TodoModel->insert($data);
                        }
                        $current_date = date('Y-m-d', strtotime($current_date . ' +1 month'));
                    }
                } else {
                    $session->setFlashdata('error', 'Silahkan pilih tipe recurring task.');
                    return redirect()->back();
                }
                $result = true;
                break;

            default:
                $result = false;
                break;
        }

        if ($result) {
            $session->setFlashdata('success', lang('Success.ci_item_added_msg'));
            
            // --- AUXILIARY ACTIONS (Tracker, Tickets, Push Notification) ---
            try {
                // Tracker
                log_user_action('Add Todo', 'ci_todo_items', null, 'Membuat todo list baru: ' . $task_description);

                // Tickets & Reply
                $TicketsModel = new \App\Models\TicketsModel();
                $ticket_code = generate_random_code();

                $StaffdetailsModel = new StaffdetailsModel();
                $employee_detail = $StaffdetailsModel->where('user_id', $target_user_id)->first();
                $department_id = $employee_detail['department_id'] ?? 0;

                $subject = 'New To-Do Assigned';
                $description = 'You have been assigned a new task: "' . $task_description . '"';

                $ticketData = [
                    'company_id'      => $company_id,
                    'subject'         => $subject,
                    'ticket_code'     => $ticket_code,
                    'department_id'   => $department_id,
                    'employee_id'     => $target_user_id,
                    'ticket_priority' => 3,
                    'description'     => $description,
                    'ticket_status'   => '1',
                    'ticket_remarks'  => '',
                    'created_by'      => $usession['sup_user_id'],
                    'created_at'      => date('d-m-Y h:i:s')
                ];

                $TicketsModel->insert($ticketData);
                $ticket_id = $TicketsModel->insertID();
                $data3 = [
                    'company_id' => $company_id,
                    'ticket_id'  => $ticket_id,
                    'sent_by'    => $usession['sup_user_id'],
                    'assign_to'  => $target_user_id,
                    'reply_text' => $description,
                    'created_at' => date('d-m-Y h:i:s')
                ];
                $TicketreplyModel = new TicketreplyModel();
                $TicketreplyModel->insert($data3);

                // Notification
                $NotificationsModel = new NotificationsModel();
                $notif_data = [
                    'company_id'            => $company_id,
                    'subject'               => 'Tugas To-Do Baru',
                    'notification_code'     => $ticket_code,
                    'department_id'         => $department_id,
                    'employee_id'           => $target_user_id,
                    'notification_priority' => 3,
                    'description'           => 'Anda telah ditugaskan tugas baru: "' . $task_description . '"',
                    'notification_status'   => 1,
                    'created_by'            => $usession['sup_user_id'],
                    'created_at'            => date('Y-m-d H:i:s')
                ];
                $NotificationsModel->insert($notif_data);

                // FCM Push Notification
                if ($target_user_id != $usession['sup_user_id']) {
                    $db = \Config\Database::connect();
                    $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $target_user_id)->get()->getResultArray();
                    if (!empty($tokens)) {
                        $fcmTokens = array_column($tokens, 'fcm_token');
                        $title = "Tugas To-Do Baru";
                        $body = "Anda telah ditugaskan tugas baru: \"" . $task_description . "\"";
                        
                        \App\Controllers\MobileApi::send_push($fcmTokens, $title, $body, [
                            'type' => 'todo',
                            'todo_id' => (string)($todo_id ?? 0)
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'Auxiliary Todo Error (Tracker/Ticket/Notif): ' . $e->getMessage());
            }
        } else {
            $session->setFlashdata('error', lang('Main.xin_error_msg'));
        }

        $currentUserInfo = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($currentUserInfo['user_type'] == 'company') {
            if ($type === 'add_recurring' && !empty($user_ids) && is_array($user_ids)) {
                return redirect()->to(site_url('erp/todo?employee_id=' . $user_ids[0]));
            }
            return redirect()->to(site_url('erp/todo?employee_id=' . $target_user_id));
        }

        return redirect()->to(site_url('erp/todo'));
    }

    public function transfer_todo()
    {
        $session    = \Config\Services::session();
        $request    = \Config\Services::request();
        $TodoModel  = new TodoModel();

        $todo_item_id     = $request->getPost('todo_item_id', FILTER_SANITIZE_STRING);
        $transfer_user_id = $request->getPost('transfer_user_id', FILTER_SANITIZE_STRING);
        $employee_id      = $request->getPost('employee_id', FILTER_SANITIZE_STRING);

        if (!$todo_item_id || !$transfer_user_id) {
            $session->setFlashdata('error', 'Data tidak lengkap untuk transfer');
            return redirect()->to(site_url('erp/todo'));
        }

        if ($TodoModel->update($todo_item_id, ['user_id' => $transfer_user_id])) {
            $session->setFlashdata('success', 'Todo berhasil ditransfer');
            // --- TRACKER ---
            log_user_action('Transfer Todo', 'ci_todo_items', $todo_item_id, 'Mentransfer todo ke user ID: ' . $transfer_user_id);
        } else {
            $session->setFlashdata('error', 'Gagal melakukan transfer');
        }

        $url = site_url('erp/todo');
        $params = [];
        if ($this->request->getPost('employee_id')) {
            $params['employee_id'] = $this->request->getPost('employee_id');
        }
        if ($this->request->getPost('page_default')) {
            $params['page_default'] = $this->request->getPost('page_default');
        }
        if ($this->request->getPost('page_employee')) {
            $params['page_employee'] = $this->request->getPost('page_employee');
        }
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        return redirect()->to($url);
    }

    public function bulk_delete()
    {
        $session   = \Config\Services::session();
        $request   = \Config\Services::request();
        $TodoModel = new TodoModel();
        $ids = $request->getPost('bulk_ids');
        if (!empty($ids) && is_array($ids)) {
            foreach ($ids as $id) {
                $TodoModel->delete($id);
            }
            $session->setFlashdata('success', lang('Success.ci_item_deleted_msg'));
            // --- TRACKER ---
            log_user_action('Bulk Delete Todo', 'ci_todo_items', null, 'Menghapus ' . count($ids) . ' todo item sekaligus.');
        } else {
            $session->setFlashdata('error', lang('Main.xin_error_msg'));
        }
        return redirect()->to(site_url('erp/todo'));
    }

    public function delete_todo()
    {
        if ($this->request->getVar('field_id')) {
            $session   = \Config\Services::session();
            $request   = \Config\Services::request();
            $usession  = $session->get('sup_username');
            $id        = $request->getVar('field_id', FILTER_SANITIZE_STRING);
            $TodoModel = new TodoModel();
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $company_id = ($user_info['user_type'] != "company") ? $user_info['company_id'] : $usession['sup_user_id'];
            $result = $TodoModel->where('todo_item_id', $id)
                ->set(['yeeted_at' => time(), 'seen_by_company' => 0])
                ->update();
            $employee_id = $request->getVar('employee_id', FILTER_SANITIZE_STRING);
            $redirect_url = "erp/todo";
            $params = [];
            if ($user_info['user_type'] == 'company' && !empty($employee_id)) {
                $params['employee_id'] = $employee_id;
            }
            if ($this->request->getVar('page_default')) {
                $params['page_default'] = $this->request->getVar('page_default');
            }
            if ($this->request->getVar('page_employee')) {
                $params['page_employee'] = $this->request->getVar('page_employee');
            }

            if (!empty($params)) {
                $redirect_url .= '?' . http_build_query($params);
            }

            if ($result) {
                // --- TRACKER ---
                log_user_action('Delete Todo', 'ci_todo_items', $id, 'Menghapus satu todo item.');
                return redirect()->to(site_url($redirect_url))
                    ->with('success', lang('Success.ci_item_deleted_msg'));
            } else {
                return redirect()->to(site_url($redirect_url))
                    ->with('error', lang('Main.xin_error_msg'));
            }
        }
        return redirect()->to(site_url('erp/todo'));
    }

    public function update_priority()
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $request    = \Config\Services::request();
        $TodoModel  = new TodoModel();
        $UsersModel = new UsersModel();

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $is_admin  = in_array($user_info['user_type'], ['company', 'super_user']);

        $item_id  = $request->getPost('item_id');
        $priority = (int)$request->getPost('priority');

        if (!$item_id || !in_array($priority, [1, 2, 3])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data tidak valid.', 'csrf_hash' => csrf_hash()]);
        }

        if ($is_admin) {
            $todo = $TodoModel->where('todo_item_id', $item_id)->where('yeeted_at', null)->first();
        } else {
            $company_id = ($user_info['user_type'] == 'staff')
                ? $user_info['company_id']
                : $usession['sup_user_id'];
            $todo = $TodoModel->where('todo_item_id', $item_id)
                ->where('company_id', $company_id)
                ->where('yeeted_at', null)->first();
        }

        if (!$todo) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Main.xin_error_msg'), 'csrf_hash' => csrf_hash()]);
        }

        $TodoModel->update($item_id, ['priority' => $priority]);
        log_user_action('Update Todo Priority', 'ci_todo_items', $item_id, 'Mengubah prioritas todo menjadi: ' . $priority);

        return $this->response->setJSON(['success' => true, 'csrf_hash' => csrf_hash()]);
    }

    public function edit_todo()
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $request    = \Config\Services::request();
        $TodoModel  = new TodoModel();
        $UsersModel = new UsersModel();

        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $is_admin   = in_array($user_info['user_type'], ['company', 'super_user']);

        $item_id = $request->getPost('todo_item_id');
        $desc    = trim($request->getPost('description', FILTER_SANITIZE_STRING));

        if (empty($item_id) || empty($desc)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data tidak lengkap.']);
        }

        if ($is_admin) {
            $todo = $TodoModel->where('todo_item_id', $item_id)->where('yeeted_at', null)->first();
        } else {
            // company_id di tabel todo mengikuti logika yang sama seperti add_todo:
            // jika user_type = staff → pakai company_id dari tabel users
            // jika user_type = company/super_user → pakai user_id sebagai company_id
            $company_id = ($user_info['user_type'] == 'staff')
                ? $user_info['company_id']
                : $usession['sup_user_id'];
            $todo = $TodoModel->where('todo_item_id', $item_id)
                ->where('company_id', $company_id)
                ->where('yeeted_at', null)->first();
        }

        if (!$todo) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Main.xin_error_msg')]);
        }

        $result = $TodoModel->update($item_id, ['description' => $desc]);

        if ($result) {
            log_user_action('Edit Todo', 'ci_todo_items', $item_id, 'Mengubah deskripsi todo item.');
            return $this->response->setJSON(['success' => true, 'message' => 'Todo berhasil diubah.', 'description' => $desc]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Main.xin_error_msg')]);
    }

    // FIXED UPDATE ITEM FUNCTION: HANDLES AJAX & REDIRECTS
    public function update_item($item_id)
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        $request  = \Config\Services::request(); // Load Request Service
        $TodoModel  = new TodoModel();
        $UsersModel = new UsersModel();

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $is_admin = in_array($user_info['user_type'], ['company', 'super_user']);

        // Find the todo item - admin/super_user can access any todo, staff limited to own company
        if ($is_admin) {
            $todo = $TodoModel->where('todo_item_id', $item_id)
                ->where('yeeted_at', null)
                ->first();
        } else {
            $company_id = $user_info['company_id'];
            $todo = $TodoModel->where('todo_item_id', $item_id)
                ->where('company_id', $company_id)
                ->where('yeeted_at', null)
                ->first();
        }

        if (!$todo) {
            // [FIX] Return JSON error if AJAX
            if ($request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => lang('Main.xin_error_msg')]);
            }
            return redirect()->back()->with('error', lang('Main.xin_error_msg'));
        }

        // Toggle status
        $new_status = $todo['is_done'] ? 0 : 1;
        $TodoModel->update($item_id, [
            'is_done' => $new_status,
            'done_at' => $new_status == 1 ? date('Y-m-d H:i:s') : null,
            'completed_at' => $new_status == 1 ? date('Y-m-d H:i:s') : null,
        ]);

        // --- TRACKER ---
        $status_text = ($new_status == 1) ? 'Selesai' : 'Belum Selesai';
        log_user_action('Update Todo Status', 'ci_todo_items', $item_id, 'Mengubah status todo menjadi: ' . $status_text);

        if ($new_status == 1) {
            $TodoModel->update($item_id, ['seen_by_company' => 0]);
        }

        // [FIX] Return JSON success if AJAX (Prevents black screen)
        if ($request->isAJAX()) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Success.ci_item_updated_msg')
            ]);
        }

        // Standard Fallback (If JS fails)
        if ($user_info['user_type'] == 'company') {
            $owner_id = $todo['user_id'];
            return redirect()->to(site_url("erp/todo?employee_id=" . $owner_id))->with('success', lang('Success.ci_item_updated_msg'));
        }

        return redirect()->back()->with('success', lang('Success.ci_item_updated_msg'));
    }

    public function calendar()
    {
        $session = session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $TodoModel  = new TodoModel();

        // Ambil info user login
        $usession  = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        // Optional filter berdasarkan employee_id (hanya untuk admin/company)
        $employeeId   = null;
        if ($user_info['user_type'] === 'company') {
            $employeeId = $this->request->getGet('employee_id', FILTER_SANITIZE_NUMBER_INT) ?: null;
        }

        // Build query: hanya is_done = 0
        $builder = $TodoModel
            ->where('yeeted_at', null)
            ->where('is_done', 0)
            ->orderBy('created_at', 'ASC');

        // Jika staff (bukan company), paksa user_id = login
        if ($user_info['user_type'] === 'staff') {
            $builder->where('user_id', $usession['sup_user_id']);
        } elseif ($employeeId) {
            // Jika perusahaan dan memilih employee tertentu
            $builder->where('user_id', $employeeId);
        }

        $tasks = $builder->findAll() ?: [];

        // Grouping per tanggal & user seperti sebelumnya...
        $grouped = [];
        foreach ($tasks as $task) {
            $date = date('Y-m-d', strtotime($task['created_at']));
            $uid  = $task['user_id'];
            $grouped[$date][$uid]['count'] = ($grouped[$date][$uid]['count'] ?? 0) + 1;
            $grouped[$date][$uid]['items'][] = $task['description'];
        }

        // Build events
        $events = [];
        foreach ($grouped as $date => $users) {
            foreach ($users as $uid => $info) {
                $user = $UsersModel->find($uid);
                $name = $user
                    ? ($user['first_name'] . ' ' . $user['last_name'])
                    : 'Unknown';

                $events[] = [
                    'title'        => $name . ' (' . $info['count'] . ')',
                    'start'        => $date,
                    'allDay'       => true,
                    'extendedProps' => [
                        'details' => $info['items'],
                        'owner'   => $name,
                        'date'    => $date
                    ],
                    'color'        => '#3174ad'
                ];
            }
        }

        $dataSubView = ['events' => $events];
        $data['subview'] = view('erp/todo/calendar_todo', $dataSubView);
        return view('erp/layout/layout_main', $data);
    }

    public function get_undone()
    {
        $TodoModel  = new TodoModel();
        $users_model = new UsersModel();
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $usession = $session->get('sup_username');
        $user_id = $usession["sup_user_id"];
        $user_info = $users_model->where('user_id', $user_id)->first();
        $unseen_todos = $TodoModel
            ->where('yeeted_at', null)
            ->where('company_id', $user_info['company_id'])
            ->where('user_id', $user_id)
            ->where('is_done', 0)
            ->findAll();
        return $this->response->setJSON($unseen_todos);
    }

    public function get_unseen_by_company($id = null)
    {
        $todo_model = new TodoModel();
        $users_model = new UsersModel();
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $usession = $session->get('sup_username');
        $user_id = $usession["sup_user_id"];
        $user_info = $users_model->where('user_id', $user_id)->first();
        if ($user_info["user_type"] != "company") {
            throw new HTTPException('not company user', 403);
        }
        if ($id == null) {
            //throw new HTTPException('user id not specified', 400);
            $todos = $todo_model->where('seen_by_company', 0)->where('company_id', $user_id)->findAll();
        } else {
            $todos = $todo_model->where('seen_by_company', 0)->where('company_id', $user_id)->where('user_id', $id)->findAll();
        }

        foreach ($todos as $index => $todo) {
            $todo_user = $users_model->where('user_id', $todo["user_id"])->first();
            if ($this->request->getGet("mark_as_seen_after") == "true") {
                $todo_model->update($todo['todo_item_id'], ["seen_by_company" => 1]);
            }
            $todos[$index]["user_first_name"] = $todo_user["first_name"];
            $todos[$index]["user_last_name"] = $todo_user["last_name"];
        }
        // ci4 model ga ada update all ANJ
        return $this->response->setJSON($todos);
    }

    public function uncheck_all_my_regular_todos()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }

        $session = session();
        $userSession = $session->get('sup_username');

        if (!isset($userSession['sup_user_id'])) {
            log_message('info', 'Session sup_username kosong atau tidak berisi user_id.');
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Session expired'
            ]);
        }

        $userId = $userSession['sup_user_id'];
        $todoIds = $this->request->getPost('todo_ids');

        if (!is_array($todoIds) || empty($todoIds)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No todo IDs received'
            ]);
        }

        try {
            $TodoModel = new \App\Models\TodoModel();

            foreach ($todoIds as $todoId) {
                $TodoModel
                    ->where('todo_item_id', $todoId)
                    ->where('user_id', $userId)
                    ->set(['is_done' => 0])
                    ->update();
            }

            // --- TRACKER ---
            log_user_action('Uncheck All Todos', 'ci_todo_items', null, 'Menghapus centang pada ' . count($todoIds) . ' todo item sekaligus.');

            return $this->response->setJSON([
                'success' => true,
                'message' => 'All completed regular tasks have been unchecked.'
            ]);
        } catch (\Throwable $e) {
            log_message('critical', $e->getMessage());

            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Internal server error'
                ]);
        }
    }

    // Quick Approve / Reject Todo dari Dashboard Super Admin
    public function quick_approve_todo()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['result' => '', 'error' => 'Silakan login terlebih dahulu.']);
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $is_admin = in_array($user_info['user_type'], ['company', 'super_user', 'superadmin', 'super_admin']) || ($user_info['user_type'] == 'staff' && $user_info['user_role_id'] == 1);

        if (!$is_admin) {
            return $this->response->setJSON(['result' => '', 'error' => 'Anda tidak memiliki hak akses untuk memproses persetujuan ini.']);
        }

        $todo_id = (int)$this->request->getPost('todo_id');
        $action  = $this->request->getPost('action'); // 'approve' atau 'reject'
        $reason  = $this->request->getPost('reason', FILTER_SANITIZE_STRING) ?: null;

        $TodoModel = new TodoModel();
        $todo = $TodoModel->find($todo_id);

        if (!$todo) {
            return $this->response->setJSON(['result' => '', 'error' => 'Data To-Do tidak ditemukan.']);
        }

        if ($action === 'approve') {
            $TodoModel->update($todo_id, [
                'is_done'          => 1,
                'approval_status'  => 1,
                'seen_by_company'  => 1,
                'rejection_reason' => null
            ]);
            log_user_action('Approve Todo', 'ci_todo_items', $todo_id, 'Menyetujui (ACC) penyelesaian To-Do: ' . $todo['description']);
            return $this->response->setJSON([
                'result' => 'To-Do berhasil disetujui (ACC).',
                'error'  => '',
                'csrf_hash' => csrf_hash()
            ]);
        } elseif ($action === 'reject') {
            $TodoModel->update($todo_id, [
                'is_done'          => 0,
                'done_at'          => null,
                'completed_at'     => null,
                'approval_status'  => 2,
                'seen_by_company'  => 1,
                'rejection_reason' => $reason
            ]);
            log_user_action('Reject Todo', 'ci_todo_items', $todo_id, 'Menolak To-Do: ' . $todo['description'] . ($reason ? ' (Alasan: ' . $reason . ')' : ''));
            return $this->response->setJSON([
                'result' => 'To-Do telah ditolak dan dikembalikan ke staf.',
                'error'  => '',
                'csrf_hash' => csrf_hash()
            ]);
        }

        return $this->response->setJSON(['result' => '', 'error' => 'Aksi tidak valid.']);
    }
    
    // Auto-complete script for "Jalur Dalam"
    public function auto_complete_all() {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return "Login dulu ya bro di browser yang sama!";
        }
        $usession = $session->get('sup_username');
        $employee_id = $this->request->getGet('employee_id');
        if (!$employee_id) $employee_id = $usession['sup_user_id'];
        
        $TodoModel = new \App\Models\TodoModel();
        
        // Update all incomplete tasks for this user
        $TodoModel->where('user_id', $employee_id)
                  ->where('yeeted_at', null)
                  ->where('is_done', 0)
                  ->set(['is_done' => 1, 'done_at' => date('Y-m-d H:i:s'), 'completed_at' => date('Y-m-d H:i:s')])
                  ->update();
                  
        return "BERHASIL BRO! Semua tugas milik Employee ID: " . $employee_id . " udah dicentang beres semua di database! Silakan cek kembali ke halaman Todo.";
    }
}

