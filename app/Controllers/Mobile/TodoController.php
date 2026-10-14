<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class TodoController extends BaseMobileController
{
    public function get_unread_todos_count()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $user_id = $this->request->getGet('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        // Unread todos: is_done = 0 AND not in ci_todos_seen
        $sql = "SELECT COUNT(*) as unread_count, MAX(t.todo_item_id) as latest_id
                FROM ci_todo_items t
                LEFT JOIN ci_todos_seen s ON t.todo_item_id = s.todo_id AND s.user_id = ? AND s.is_deleted = 0
                WHERE t.user_id = ?
                AND t.is_done = 0
                AND t.yeeted_at IS NULL
                AND s.seen_id IS NULL";

        try {
            $row = $db->query($sql, [(int)$user_id, (int)$user_id])->getRow();

            $unread_count = (int)($row->unread_count ?? 0);
            $latest_id = (int)($row->latest_id ?? 0);
            $latest_description = '';

            if ($latest_id > 0) {
                $latest = $db->table('ci_todo_items')
                    ->select('description')
                    ->where('todo_item_id', $latest_id)
                    ->get()->getRow();
                if ($latest) {
                    $latest_description = $latest->description;
                }
            }

            return $this->respond([
                'status' => true,
                'unread_count' => $unread_count,
                'latest_todo_id' => $latest_id,
                'latest_description' => $latest_description
            ], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'DB Error'], 500);
        }
    }


    public function mark_todo_seen()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        // Get all unread todos for this user
        $sql = "SELECT t.todo_item_id
                FROM ci_todo_items t
                LEFT JOIN ci_todos_seen s ON t.todo_item_id = s.todo_id AND s.user_id = ? AND s.is_deleted = 0
                WHERE t.user_id = ?
                AND t.is_done = 0
                AND t.yeeted_at IS NULL
                AND s.seen_id IS NULL";

        $unread = $db->query($sql, [(int)$user_id, (int)$user_id])->getResultArray();

        foreach ($unread as $row) {
            $db->table('ci_todos_seen')->insert([
                'user_id' => $user_id,
                'todo_id' => $row['todo_item_id'],
                'viewed_at' => date('Y-m-d H:i:s')
            ]);
        }

        return $this->respond(['status' => true, 'message' => 'Todos marked as seen'], 200);
    }


    public function get_todos()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $date    = $this->request->getVar('date'); // Format: YYYY-MM-DD (tanggal dari date picker)

            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);

            // Base builder for stats and data
            $base_builder = $db->table('ci_todo_items')
                ->where('user_id', $user_id)
                ->where('yeeted_at', null);

            // Get stats for the dashboard (always calculated based on all active todos)
            $total_count = (clone $base_builder)->countAllResults();
            $completed_count = (clone $base_builder)->where('is_done', 1)->countAllResults();
            $pending_count = $total_count - $completed_count;
            $completed_today_count = (clone $base_builder)
                ->where('is_done', 1)
                ->where('DATE(done_at)', date('Y-m-d'))
                ->countAllResults();

            // Select data
            $builder = $db->table('ci_todo_items')
                ->select('todo_item_id, user_id, description, description as item_name, is_done, is_done as status, is_recurring, created_at, done_at as completed_at, priority')
                ->where('user_id', $user_id)
                ->where('yeeted_at', null);

            if ($date) {
                // Filter for Worklog: completed at specific date
                $builder->where('is_done', 1)
                    ->where('DATE(done_at)', $date)
                    ->orderBy('done_at', 'DESC');
            } else {
                // Default for Todo List Page
                $builder->orderBy('is_done', 'ASC')
                    ->orderBy('CASE WHEN is_done = 0 THEN priority ELSE 999 END', 'ASC', false)
                    ->orderBy('created_at', 'DESC')
                    ->orderBy('todo_item_id', 'DESC');
            }

            $todos = $builder->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data'   => $todos,
                'total_count' => $total_count,
                'completed_count' => $completed_count,
                'pending_count' => $pending_count,
                'completed_today_count' => $completed_today_count,
                'date'   => $date ?? null,
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }


    public function get_jobdesks()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $f_designation_id = $this->request->getVar('designation_id'); // Optional filter

            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);
            
            // Access Control
            if (!$this->check_mobile_resource($user_id, 'mobile_jobdesk_view')) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to view Job Desk items.'], 403);
            }

            // Get user info and company_id
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            // Automatically filter by user's designation if not provided
            if (!$f_designation_id || $f_designation_id == 0) {
                $userDetails = $db->table('ci_erp_users_details')
                    ->where('user_id', $user_id)
                    ->get()->getRowArray();
                if ($userDetails) {
                    $f_designation_id = $userDetails['designation_id'];
                }
            }

            // Get all designations for this company
            $designations = $db->table('ci_designations')
                ->select('designation_id, designation_name')
                ->where('company_id', $company_id)
                ->get()->getResultArray();

            // Count events per designation
            $counts = $db->table('ci_events')
                ->select('designation_id, count(*) as total')
                ->where('company_id', $company_id)
                ->groupBy('designation_id')
                ->get()->getResultArray();
            
            $count_map = [];
            foreach ($counts as $c) {
                $count_map[$c['designation_id']] = $c['total'];
            }

            // Enhance designations with count
            foreach ($designations as &$d) {
                $d['total_count'] = $count_map[$d['designation_id']] ?? 0;
            }

            // Get actual jobdesks
            $builder = $db->table('ci_events')
                ->select('event_id, event_title as item_name, event_note as item_note, event_color as item_color, designation_id')
                ->where('company_id', $company_id);

            if ($f_designation_id && $f_designation_id != 0) {
                $builder->where('designation_id', $f_designation_id);
            }

            $jobdesks = $builder->orderBy('event_id', 'DESC')->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data'   => $jobdesks,
                'designations' => $designations
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function save_jobdesk()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $title = $this->request->getPost('title');
            $note = $this->request->getPost('note');
            $color = $this->request->getPost('color');
            $designation_id = $this->request->getPost('designation_id');

            if (!$user_id || !$title || !$designation_id) {
                return $this->respond(['status' => false, 'message' => 'Missing required fields (user_id, title, designation_id).'], 400);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);

            // Access Control
            if (!$this->check_mobile_resource($user_id, 'mobile_jobdesk_add')) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to add Job Desk items.'], 403);
            }

            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $data = [
                'company_id'     => $company_id,
                'event_title'    => $title,
                'event_note'     => $note,
                'event_color'    => $color ?: '#673AB7', // Default purple
                'designation_id' => $designation_id,
                'event_date'     => date('Y-m-d'),
                'event_time'     => date('H:i:s'),
                'created_at'     => date('Y-m-d H:i:s')
            ];

            $db->table('ci_events')->insert($data);
            
            return $this->respond([
                'status' => true,
                'message' => 'Job Desk successfully saved.'
            ], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_jobdesk()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $jobdesk_id = $this->request->getPost('jobdesk_id');

            if (!$user_id || !$jobdesk_id) {
                return $this->respond(['status' => false, 'message' => 'Missing required fields (user_id, jobdesk_id).'], 400);
            }

            // Access Control
            if (!$this->check_mobile_resource($user_id, 'mobile_jobdesk_delete')) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to delete Job Desk items.'], 403);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            // Verify ownership
            $check = $db->table('ci_events')->where(['event_id' => $jobdesk_id, 'company_id' => $company_id])->countAllResults();
            if ($check == 0) {
                return $this->respond(['status' => false, 'message' => 'Job desk not found or access denied.'], 404);
            }

            $db->table('ci_events')->where('event_id', $jobdesk_id)->delete();
            
            return $this->respond(['status' => true, 'message' => 'Job Desk successfully deleted.'], 200);

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function add_todo_mobile()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id'); // assignee ID
            $logged_in_user_id = $this->request->getPost('logged_in_user_id') ?: $user_id; // requester ID
            $description = $this->request->getPost('description', FILTER_SANITIZE_STRING);

            if (!$user_id || !$description) return $this->respond(['status' => false, 'message' => 'User ID and Description are required.'], 400);

            // Access Control: check if requester has permission to add Todo items
            if (!$this->check_mobile_resource($logged_in_user_id, 'mobile_todo_add')) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to add Todo items.'], 403);
            }

            // If assigning task to someone else, check if requester has permission to manage team todos
            if ($user_id != $logged_in_user_id) {
                if (!$this->check_mobile_resource($logged_in_user_id, 'mobile_todo_team')) {
                    return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to add Todo items for other team members.'], 403);
                }
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $data = [
                'company_id'  => $company_id,
                'user_id'     => $user_id,
                'description' => $description,
                'is_done'     => 0,
                'created_at'  => date('Y-m-d H:i:s'),
                'is_recurring' => 0
            ];

            $db->table('ci_todo_items')->insert($data);
            $todo_id = $db->insertID();

            // SEND PUSH NOTIFICATION (Always send for now to verify)
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $user_id)->get()->getResultArray();
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = "Tugas To-Do Baru";
                $body = "Anda telah ditugaskan tugas baru: \"$description\"";
                self::send_push($fcmTokens, $title, $body, [
                    'type' => 'todo',
                    'todo_id' => (string)$todo_id
                ]);
            }

            return $this->respond(['status' => true, 'message' => 'Tugas berhasil ditambahkan.', 'todo_id' => $todo_id]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }


    public function toggle_todo()
    {
        try {
            $db = \Config\Database::connect();
            $todo_id = $this->request->getPost('todo_item_id');

            if (!$todo_id) return $this->respond(['status' => false, 'message' => 'Todo Item ID is required.'], 400);

            $todo = $db->table('ci_todo_items')->where('todo_item_id', $todo_id)->get()->getRowArray();
            if (!$todo) return $this->respond(['status' => false, 'message' => 'Todo item not found.'], 404);

            $new_status = $todo['is_done'] == 1 ? 0 : 1;
            $update_data = ['is_done' => $new_status];
            if ($new_status == 1) {
                $update_data['done_at'] = date('Y-m-d H:i:s');
                $update_data['completed_at'] = date('Y-m-d H:i:s'); // Keep synced if column exists
            } else {
                $update_data['done_at'] = null;
                $update_data['completed_at'] = null;
            }
            $db->table('ci_todo_items')->where('todo_item_id', $todo_id)->update($update_data);

            return $this->respond(['status' => true, 'message' => 'Status tugas berhasil diperbarui.', 'is_done' => $new_status]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }


    public function delete_todo_mobile()
    {
        try {
            $db = \Config\Database::connect();
            $todo_id = $this->request->getPost('todo_item_id');
            $user_id = $this->request->getPost('user_id');

            if (!$todo_id || !$user_id) return $this->respond(['status' => false, 'message' => 'Todo Item ID and User ID are required.'], 400);

            // Access Control
            if (!$this->check_mobile_resource($user_id, 'mobile_todo_delete')) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to delete Todo items.'], 403);
            }

            $db->table('ci_todo_items')->where('todo_item_id', $todo_id)->update(['yeeted_at' => date('Y-m-d H:i:s')]);

            return $this->respond(['status' => true, 'message' => 'Tugas berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }


    public function edit_todo_mobile()
    {
        try {
            $db = \Config\Database::connect();
            $todo_id = $this->request->getPost('todo_item_id');
            $new_user_id = $this->request->getPost('user_id'); // Handle reassignment
            $logged_in_user_id = $this->request->getPost('logged_in_user_id');
            $description = $this->request->getPost('description'); // Removed deprecated FILTER

            if (!$todo_id) {
                return $this->respond(['status' => false, 'message' => 'Todo Item ID is required.'], 400);
            }

            $todo = $db->table('ci_todo_items')->where('todo_item_id', $todo_id)->get()->getRowArray();
            if (!$todo) return $this->respond(['status' => false, 'message' => 'Todo item not found.'], 404);

            // Access Control: check if requester has permission to edit/reassign
            if ($logged_in_user_id) {
                $is_editing_others = ($todo['user_id'] != $logged_in_user_id);
                $is_reassigning_to_others = ($new_user_id && $new_user_id != $logged_in_user_id);
                if ($is_editing_others || $is_reassigning_to_others) {
                    if (!$this->check_mobile_resource($logged_in_user_id, 'mobile_todo_team')) {
                        return $this->respond(['status' => false, 'message' => 'Unauthorized: Your role does not have permission to edit/reassign team member todos.'], 403);
                    }
                }
            }

            $update_data = [];
            if ($description !== null) {
                $update_data['description'] = $description;
            }
            if ($new_user_id) {
                $update_data['user_id'] = $new_user_id;
            }
            $priority = $this->request->getPost('priority');
            if ($priority !== null) {
                $update_data['priority'] = $priority;
            }

            if (empty($update_data)) {
                return $this->respond(['status' => true, 'message' => 'Tidak ada perubahan.']);
            }

            $db->table('ci_todo_items')
                ->where('todo_item_id', $todo_id)
                ->update($update_data);

            // SEND PUSH NOTIFICATION (Notify the current assignee)
            $notif_user_id = $new_user_id ?: $todo['user_id'];
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $notif_user_id)->get()->getResultArray();
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = ($new_user_id && $new_user_id != $todo['user_id']) ? "Pindahan Tugas Baru" : "Tugas To-Do Diperbarui";
                $actual_description = $description ?: $todo['description'];
                $body = "Tugas: \"$actual_description\"";
                self::send_push($fcmTokens, $title, $body, [
                    'type' => 'todo',
                    'todo_id' => (string)$todo_id
                ]);
            }

            return $this->respond(['status' => true, 'message' => 'Tugas berhasil diperbarui.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Internal Server Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get shortcut list of employees who recently received/were assigned to-do items.
     * Corresponds directly to the "Shortcut: [NAMA 1] [NAMA 2] ..." bar in Web ERP.
     */
    public function get_shortcut_employees()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        try {
            helper(['url']);
            $db = \Config\Database::connect();

            // Fetch up to 8 user_ids with the most recent todo assignments
            $shortcutRows = $db->table('ci_todo_items t')
                ->select('t.user_id, MAX(t.created_at) as last_sent')
                ->where('t.yeeted_at IS NULL', null, false)
                ->groupBy('t.user_id')
                ->orderBy('last_sent', 'DESC')
                ->limit(8)
                ->get()->getResultArray();

            // Count pending todos for each user
            $todoCounts = $db->table('ci_todo_items')
                ->select('user_id, COUNT(todo_item_id) as total')
                ->where('yeeted_at IS NULL', null, false)
                ->where('is_done', 0)
                ->groupBy('user_id')
                ->get()->getResultArray();

            $countsMap = [];
            foreach ($todoCounts as $tc) {
                $countsMap[$tc['user_id']] = (int)$tc['total'];
            }

            $shortcut_employees = [];
            foreach ($shortcutRows as $row) {
                $emp = $db->table('ci_erp_users')
                    ->select('user_id, first_name, last_name, profile_photo')
                    ->where('user_id', $row['user_id'])
                    ->get()->getRowArray();

                if ($emp) {
                    $fullName = trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
                    $photo = '';
                    if (!empty($emp['profile_photo']) && $emp['profile_photo'] !== 'default.png') {
                        $photo = base_url('uploads/profile/' . $emp['profile_photo']);
                    }
                    $shortcut_employees[] = [
                        'user_id'         => (string)$emp['user_id'],
                        'first_name'      => $emp['first_name'] ?? '',
                        'last_name'       => $emp['last_name'] ?? '',
                        'name'            => $fullName,
                        'profile_picture' => $photo,
                        'last_sent'       => $row['last_sent'],
                        'incomplete_todo' => $countsMap[$emp['user_id']] ?? 0,
                    ];
                }
            }

            return $this->respond([
                'status' => true,
                'data'   => $shortcut_employees
            ], 200);
        } catch (\Exception $e) {
            return $this->respond([
                'status'  => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}