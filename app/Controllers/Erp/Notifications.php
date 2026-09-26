<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;

class Notifications extends BaseController
{
    private function _getSession()
    {
        $usession  = session()->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        return [$usession, $user_info];
    }

    // ── Alias URL-friendly ──
    public function fetch()        { return $this->fetch_notifications(); }
    public function mark_read()    { return $this->mark_notifications_read(); }
    public function count_unread() { return $this->count_unread_notifications(); }
    public function total_count()  { return $this->total_notification_count(); }

    // ── Halaman Lihat Semua ──
    public function index()
    {
        [$usession, $user_info] = $this->_getSession();
        if (!$user_info) return redirect()->to(site_url('erp/login'));

        $SystemModel = new \App\Models\SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $notifications = $this->_getSmartNotifications($usession['sup_user_id'], $user_info, 100);

        $data = [
            'title'         => 'Semua Notifikasi | ' . $xin_system['application_name'],
            'breadcrumbs'   => 'Notifikasi',
            'notifications' => $notifications,
            'user_info'     => $user_info,
        ];
        $data['subview'] = view('erp/notifications/all_notifications', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ── Fetch untuk dropdown (max 8) ──
    public function fetch_notifications()
    {
        [$usession, $user_info] = $this->_getSession();
        if (!$user_info) return $this->response->setJSON([]);
        $uid = $usession['sup_user_id'];
        $items = $this->_getSmartNotifications($uid, $user_info, 8);

        $db = \Config\Database::connect();
        try {
            $read_ids = array_column(
                $db->table('ci_notification_reads')->select('notification_id')->where('user_id', $uid)->get()->getResultArray(),
                'notification_id'
            );
        } catch (\Throwable $e) { $read_ids = []; }

        $read_lookup = array_fill_keys($read_ids, true);
        foreach ($items as &$item) {
            $hash = 'smart_'.md5($item['type'].$item['date'].$item['message']);
            $item['hash'] = $hash;
            $item['unread'] = !isset($read_lookup[$hash]);
        }
        unset($item);

        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setJSON($items);
    }

    // ── Tandai SATU notifikasi terbaca (dipanggil pas notifikasi itu diklik) ──
    public function mark_single_read()
    {
        [$usession, $user_info] = $this->_getSession();
        if (!$user_info) return $this->response->setJSON(['status'=>'error']);

        $uid  = $usession['sup_user_id'];
        $hash = $this->request->getGet('hash') ?: $this->request->getPost('hash');
        if (empty($hash)) return $this->response->setJSON(['status'=>'error','message'=>'hash kosong']);

        $db = \Config\Database::connect();
        try {
            $exists = $db->table('ci_notification_reads')
                ->where('notification_id', $hash)->where('user_id', $uid)->countAllResults();
            if (!$exists) {
                $db->table('ci_notification_reads')->insert([
                    'notification_id' => $hash,
                    'user_id'         => $uid,
                    'read_at'         => date('Y-m-d H:i:s'),
                ]);
            }
            return $this->response->setJSON(['status'=>'ok']);
        } catch (\Throwable $e) {
            log_message('error', 'mark_single_read: ' . $e->getMessage());
            return $this->response->setJSON(['status'=>'error','message'=>$e->getMessage()]);
        }
    }

    // ── Core: kumpulkan dari semua sumber ──
    private function _getSmartNotifications($uid, $user_info, $limit = 20)
    {
        $db  = \Config\Database::connect();
        $cid = $user_info['user_type'] === 'staff'
            ? $user_info['company_id']
            : $uid;

        $items = [];

        // Check if user is superadmin
        $is_superadmin = ($user_info['user_type'] === 'super_user');
        if ($user_info['user_type'] === 'staff') {
            $role = $db->table('ci_staff_roles')->where('role_id', $user_info['user_role_id'])->get()->getRow();
            if ($role && strtolower($role->role_name) === 'super admin') {
                $is_superadmin = true;
            }
        }

        if ($is_superadmin) {
            // 1. Staff action logs
            try {
                $rows = $db->query("
                    SELECT l.id, l.action, l.description, l.created_at, u.first_name, u.last_name, u.profile_photo
                    FROM ci_user_activity_logs l
                    JOIN ci_erp_users u ON u.user_id = l.user_id
                    WHERE u.user_type = 'staff'
                    ORDER BY l.created_at DESC LIMIT ?
                ", [$limit])->getResultArray();
                foreach ($rows as $r) {
                    $staff_name = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                    
                    $pfp = trim($r['profile_photo'] ?? '');
                    $fallback = 'https://ui-avatars.com/api/?name=' . urlencode($staff_name) . '&background=6366f1&color=fff&rounded=true';
                    $avatar_url = $fallback;
                    
                    if (!empty($pfp) && $pfp !== 'default.png') {
                        if (stripos($pfp, 'http') === 0) {
                            $avatar_url = $pfp;
                        } else {
                            if (file_exists(FCPATH . 'uploads/users/thumb/' . $pfp)) {
                                $avatar_url = base_url('uploads/users/thumb/' . $pfp);
                            } else if (file_exists(FCPATH . 'uploads/users/' . $pfp)) {
                                $avatar_url = base_url('uploads/users/' . $pfp);
                            }
                        }
                    }
                    
                    $icon_html = '<img src="' . $avatar_url . '" style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover; vertical-align: middle;" alt="Avatar">';

                    $items[] = [
                        'type' => 'staff_action',
                        'icon' => $icon_html,
                        'title' => $r['action'] ?? 'Aksi Staff',
                        'message' => $staff_name . ': ' . ($r['description'] ?? ''),
                        'date' => $r['created_at'],
                        'url' => site_url('erp/userlogs')
                    ];
                }
            } catch (\Throwable $e) { 
                log_message('error', 'notif staff action: ' . $e->getMessage()); 
            }

            // 2. System notifications (global)
            try {
                $rows = $db->query("
                    SELECT subject, description, created_at FROM ci_notifications
                    WHERE (company_id = 0 OR company_id IS NULL)
                    ORDER BY created_at DESC LIMIT 5
                ")->getResultArray();
                foreach ($rows as $r) {
                    $items[] = [
                        'type' => 'system',
                        'icon' => '🔔',
                        'title' => $r['subject'],
                        'message' => substr(strip_tags($r['description']), 0, 80),
                        'date' => $r['created_at'],
                        'url' => '#'
                    ];
                }
            } catch (\Throwable $e) { 
                log_message('error', 'notif system: ' . $e->getMessage()); 
            }
        } else {
            // 1. Creative Idea APPROVED (milik staff ini)
            try {
                $rows = $db->query("
                    SELECT c.complaint_id, c.title, c.created_at
                    FROM ci_complaints c
                    WHERE c.company_id = ? AND c.status = 1 AND c.complaint_from = ?
                    ORDER BY c.created_at DESC LIMIT 5
                ", [$cid, $uid])->getResultArray();
                foreach ($rows as $r) {
                    $items[] = ['type'=>'idea','icon'=>'💡','title'=>'Ide Kreatif Disetujui',
                        'message'=>'"'.($r['title'] ?? '').'" telah disetujui',
                        'date'=>$r['created_at'],'url'=>site_url('erp/creative-ideas')];
                }
            } catch (\Throwable $e) { log_message('error','notif idea: '.$e->getMessage()); }

            // 2. Todolist belum selesai milik staff ini
            try {
                $rows = $db->query("
                    SELECT description, created_at FROM ci_todo_items
                    WHERE user_id = ? AND is_done = 0
                    ORDER BY created_at DESC LIMIT 5
                ", [$uid])->getResultArray();
                foreach ($rows as $r) {
                    $items[] = ['type'=>'todo','icon'=>'✅','title'=>'Todolist Baru',
                        'message'=>substr($r['description'],0,80),
                        'date'=>$r['created_at'],'url'=>site_url('erp/todo')];
                }
            } catch (\Throwable $e) { log_message('error','notif todo: '.$e->getMessage()); }

            // 2b. Todo di dalam Task, yang di-assign ke staff ini
            try {
                $rows = $db->query("
                    SELECT pt.todo_text, pt.created_at, pt.task_id, t.task_name
                    FROM ci_projects_todo_items pt
                    LEFT JOIN ci_tasks t ON t.task_id = pt.task_id
                    WHERE pt.assigned_to = ? AND pt.is_completed = 0
                    ORDER BY pt.created_at DESC LIMIT 5
                ", [$uid])->getResultArray();
                foreach ($rows as $r) {
                    $items[] = ['type'=>'todo','icon'=>'✅','title'=>'Todo Task Baru',
                        'message'=>($r['task_name'] ? '"'.$r['task_name'].'": ' : '').substr($r['todo_text'],0,80),
                        'date'=>$r['created_at'],'url'=>site_url('erp/task-detail').'/'.uencode($r['task_id'])];
                }
            } catch (\Throwable $e) { log_message('error','notif task todo: '.$e->getMessage()); }

            // 3. Job Desk sesuai designation
            try {
                $desig_id = null;
                if ($user_info['user_type'] === 'staff') {
                    $sd = $db->table('ci_erp_users_details')->where('user_id',$uid)->get()->getRowArray();
                    $desig_id = $sd['designation_id'] ?? null;
                }
                $qWhere = $desig_id ? "company_id = ? AND designation_id = ?" : "company_id = ?";
                $qParams = $desig_id ? [$cid, $desig_id] : [$cid];
                $rows = $db->query("
                    SELECT event_title, COALESCE(created_at, event_date) as date_val
                    FROM ci_events WHERE $qWhere
                    ORDER BY date_val DESC LIMIT 5
                ", $qParams)->getResultArray();
                foreach ($rows as $r) {
                    $items[] = ['type'=>'jobdesk','icon'=>'📋','title'=>'Job Desk Baru',
                        'message'=>$r['event_title'],
                        'date'=>$r['date_val'],'url'=>site_url('erp/estimates')];
                }
            } catch (\Throwable $e) { log_message('error','notif jobdesk: '.$e->getMessage()); }

            // 4. Task di-assign ke staff ini
            try {
                $rows = $db->query("
                    SELECT t.task_name, t.created_at, u.first_name, u.last_name
                    FROM ci_tasks t
                    LEFT JOIN ci_erp_users u ON u.user_id = t.created_by
                    WHERE t.company_id = ? AND t.assigned_to = ?
                    ORDER BY t.created_at DESC LIMIT 5
                ", [$cid, $uid])->getResultArray();
                foreach ($rows as $r) {
                    $by = trim(($r['first_name']??'').' '.($r['last_name']??''));
                    $items[] = ['type'=>'task','icon'=>'🎯','title'=>'Task Ditugaskan',
                        'message'=>'"'.$r['task_name'].'"'.($by?' oleh '.$by:''),
                        'date'=>$r['created_at'],'url'=>site_url('erp/projects')];
                }
            } catch (\Throwable $e) { log_message('error','notif task: '.$e->getMessage()); }

            // 5. Notes dibagikan ke staff ini
            try {
                $rows = $db->query("
                    SELECT n.title, ns.created_at, u.first_name, u.last_name
                    FROM ci_note_share ns
                    JOIN ci_notes n ON n.note_id = ns.note_id
                    LEFT JOIN ci_erp_users u ON u.user_id = ns.shared_by
                    WHERE ns.user_id = ?
                    ORDER BY ns.created_at DESC LIMIT 5
                ", [$uid])->getResultArray();
                foreach ($rows as $r) {
                    $by = trim(($r['first_name']??'').' '.($r['last_name']??''));
                    $items[] = ['type'=>'note','icon'=>'📝','title'=>'Catatan Dibagikan',
                        'message'=>'"'.($r['title']??'').'"'.($by?' dari '.$by:''),
                        'date'=>$r['created_at'],'url'=>site_url('erp/notes')];
                }
            } catch (\Throwable $e) { log_message('error','notif note: '.$e->getMessage()); }

            // 6. Notifikasi sistem
            try {
                $rows = $db->query("
                    SELECT subject, description, created_at FROM ci_notifications
                    WHERE company_id = ? AND (employee_id IS NULL OR employee_id = ?)
                    ORDER BY created_at DESC LIMIT 5
                ", [$cid, $uid])->getResultArray();
                foreach ($rows as $r) {
                    $items[] = ['type'=>'system','icon'=>'🔔','title'=>$r['subject'],
                        'message'=>substr(strip_tags($r['description']),0,80),
                        'date'=>$r['created_at'],'url'=>'#'];
                }
            } catch (\Throwable $e) { log_message('error','notif system: '.$e->getMessage()); }
        }

        // Sort by date DESC
        usort($items, fn($a,$b) => strtotime($b['date']) <=> strtotime($a['date']));

        // Format label tanggal
        foreach ($items as &$item) {
            $ts   = strtotime($item['date'] ?? 'now');
            $diff = time() - $ts;
            if ($diff < 3600)       $item['date_label'] = round($diff/60).' menit lalu';
            elseif ($diff < 86400)  $item['date_label'] = round($diff/3600).' jam lalu';
            elseif ($diff < 604800) $item['date_label'] = round($diff/86400).' hari lalu';
            else                    $item['date_label'] = date('d M Y', $ts);
        }

        return array_slice($items, 0, $limit);
    }

    // ── Count unread ──
    public function count_unread_notifications()
    {
        [$usession, $user_info] = $this->_getSession();
        if (!$user_info) return $this->response->setJSON(['count'=>0]);

        $uid   = $usession['sup_user_id'];
        $db    = \Config\Database::connect();
        $items = $this->_getSmartNotifications($uid, $user_info, 100);

        try {
            $read_ids = array_column(
                $db->table('ci_notification_reads')->select('notification_id')->where('user_id',$uid)->get()->getResultArray(),
                'notification_id'
            );
        } catch (\Throwable $e) { $read_ids = []; }

        $read_lookup = array_fill_keys($read_ids, true);
        $unread = 0;
        foreach ($items as $item) {
            $hash = 'smart_'.md5($item['type'].$item['date'].$item['message']);
            if (!isset($read_lookup[$hash])) $unread++;
        }
        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setJSON(['count'=>min($unread,99)]);
    }

    // ── Mark semua terbaca ──
    public function mark_notifications_read()
    {
        [$usession, $user_info] = $this->_getSession();
        if (!$user_info) return $this->response->setJSON(['status'=>'error']);

        $uid   = $usession['sup_user_id'];
        $db    = \Config\Database::connect();
        $items = $this->_getSmartNotifications($uid, $user_info, 100);
        $now   = date('Y-m-d H:i:s');

        try {
            $read_ids = array_column(
                $db->table('ci_notification_reads')->select('notification_id')->where('user_id', $uid)->get()->getResultArray(),
                'notification_id'
            );
        } catch (\Throwable $e) {
            $read_ids = [];
        }

        $read_lookup = array_fill_keys($read_ids, true);
        $to_insert = [];

        foreach ($items as $item) {
            $hash = 'smart_'.md5($item['type'].$item['date'].$item['message']);
            if (!isset($read_lookup[$hash])) {
                $read_lookup[$hash] = true;
                $to_insert[] = [
                    'notification_id' => $hash,
                    'user_id'         => $uid,
                    'read_at'         => $now,
                ];
            }
        }

        if (!empty($to_insert)) {
            try {
                $db->table('ci_notification_reads')->insertBatch($to_insert);
            } catch (\Throwable $e) {
                log_message('error', 'mark_notifications_read insertBatch: ' . $e->getMessage());
                foreach ($to_insert as $row) {
                    try {
                        $db->table('ci_notification_reads')->insert($row);
                    } catch (\Throwable $ex) {}
                }
            }
        }

        return $this->response->setJSON(['status'=>'success', 'marked'=>count($to_insert)]);
    }

    // ── Total count ──
    public function total_notification_count()
    {
        [$usession, $user_info] = $this->_getSession();
        if (!$user_info) return $this->response->setBody('0');
        $items = $this->_getSmartNotifications($usession['sup_user_id'], $user_info, 100);
        return $this->response->setBody((string)count($items));
    }
}
