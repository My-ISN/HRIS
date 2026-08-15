<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class ProjectsController extends BaseMobileController
{
    public function get_projects()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);


            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);

            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];
            
            $builder = $db->table('ci_projectss as p')
                ->select('p.*, d.department_name')
                ->join('ci_departments as d', 'd.department_id = p.department_id', 'left');

            // Basic filtering by company/client
            if ($user['user_type'] == 'staff') {
                $builder->where('p.company_id', $user['company_id']);
            } else if ($user['user_type'] == 'company') {
                $builder->where('p.company_id', $user['user_id']);
            } else if ($user['user_type'] == 'customer') {
                $builder->where('p.client_id', $user_id);
            }

            // Role Access Control for Projects
            if (!$this->check_mobile_resource($user_id, 'mobile_projects_view')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki akses ke modul Project.'], 403);
            }

            $view_all = false;
            if ($user['user_type'] == 'super_user') {
                $view_all = true;
            } else {
                $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRowArray();
                if ($role) {
                    $resources = explode(',', $role['role_resources'] ?? '');
                    $view_all = (($role['role_access'] ?? '') == '1' || ($role['role_resources'] ?? '') == 'all' || in_array('mobile_projects_view_all', $resources));
                } else if ($user['user_role_id'] == 0) {
                    $view_all = true;
                }
            }

            if (!$view_all) {
                $user_detail = $db->table('ci_erp_users_details')->where('user_id', $user_id)->get()->getRowArray();
                $user_department_id = $user_detail['department_id'] ?? 0;
                
                if ($user_department_id > 0) {
                    $builder->where('p.department_id', $user_department_id);
                } else {
                    $builder->where('p.project_id', -1);
                }
            }

            // Search filter
            $search = $this->request->getVar('search');
            if (!empty($search)) {
                $builder->like('p.title', $search);
            }

            // Department filter
            $department_id = $this->request->getVar('department_id');
            if (!empty($department_id)) {
                $builder->where('p.department_id', $department_id);
            }

            // Pagination
            $limit = $this->request->getVar('limit') ?? 10;
            $page = $this->request->getVar('page') ?? 1;
            $offset = ($page - 1) * $limit;

            $total_count = $builder->countAllResults(false);
            $projects = $builder->orderBy('p.project_id', 'DESC')->limit($limit, $offset)->get()->getResultArray();

            // Resolve assigned_to IDs to usernames
            foreach ($projects as &$p) {
                $p['assigned_to_ids'] = $p['assigned_to'];
                if (!empty($p['assigned_to'])) {
                    $ids = explode(',', $p['assigned_to']);
                    $users = $db->table('ci_erp_users')
                        ->select('username, first_name, last_name')
                        ->whereIn('user_id', $ids)
                        ->get()
                        ->getResultArray();
                    
                    $names = [];
                    foreach ($users as $u) {
                        $names[] = $u['username'] ?? ($u['first_name'] . ' ' . $u['last_name']);
                    }
                    $p['assigned_to'] = implode(', ', $names);
                } else {
                    $p['assigned_to'] = '-';
                }
            }

            return $this->respond(['status' => true, 'data' => $projects, 'total_count' => $total_count]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_project_details()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $project_id = $this->request->getVar('project_id');

            if (!$user_id || !$project_id) return $this->respond(['status' => false, 'message' => 'User ID and Project ID are required.'], 400);

            $project = $db->table('ci_projectss p')
                ->select('p.*, d.department_name, u.first_name as client_name, u.last_name as client_last_name')
                ->join('ci_departments as d', 'd.department_id = p.department_id', 'left')
                ->join('ci_erp_users as u', 'u.user_id = p.client_id', 'left')
                ->where('p.project_id', $project_id)
                ->get()->getRowArray();

            if (!$project) return $this->respond(['status' => false, 'message' => 'Project not found.'], 404);

            // Resolve member names
            $assigned_ids = explode(',', $project['assigned_to'] ?? '');
            $members = [];
            foreach ($assigned_ids as $uid) {
                $uid = trim($uid);
                if (empty($uid)) continue;
                $u = $db->table('ci_erp_users')->where('user_id', $uid)->get()->getRowArray();
                if ($u) {
                    $members[] = [
                        'user_id' => $u['user_id'],
                        'name' => $u['first_name'] . ' ' . $u['last_name'],
                        'profile_photo' => $u['profile_photo'] ? base_url('public/uploads/users/' . $u['profile_photo']) : null
                    ];
                }
            }
            $project['members'] = $members;
            $project['summary'] = html_entity_decode($project['summary'] ?? '');
            $project['description'] = html_entity_decode($project['description'] ?? '');

            return $this->respond(['status' => true, 'data' => $project]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function update_project_details()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $project_id = $this->request->getPost('project_id');

            if (!$user_id || !$project_id) return $this->respond(['status' => false, 'message' => 'User ID and Project ID are required.'], 400);

            if (!$this->check_mobile_resource($user_id, 'mobile_projects_edit')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk mengubah Proyek.'], 403);
            }

            $update = [
                'title'            => $this->request->getPost('title'),
                'department_id'    => $this->request->getPost('department_id'),
                'start_date'       => $this->request->getPost('start_date'),
                'end_date'         => $this->request->getPost('end_date'),
                'summary'          => $this->request->getPost('summary'),
                'description'      => $this->request->getPost('description'),
                'priority'         => $this->request->getPost('priority'),
                'status'           => $this->request->getPost('status'),
                'assigned_to'      => $this->request->getPost('assigned_to'),
                'project_progress' => $this->request->getPost('project_progress'),
                'budget_hours'     => $this->request->getPost('estimated_hour'),
            ];

            // Filter out nulls
            $update = array_filter($update, function($val) { return $val !== null; });

            if (empty($update)) return $this->respond(['status' => false, 'message' => 'No data to update.'], 400);

            $db->table('ci_projectss')->where('project_id', $project_id)->update($update);

            return $this->respond(['status' => true, 'message' => 'Proyek berhasil diperbarui.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_project_stats()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);

            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];
            
            $builder = $db->table('ci_projectss');

            if ($user['user_type'] == 'staff') {
                $builder->where('company_id', $user['company_id']);
            } else if ($user['user_type'] == 'company') {
                $builder->where('company_id', $user['user_id']);
            } else if ($user['user_type'] == 'customer') {
                $builder->where('client_id', $user_id);
            }

            // Search filter
            $search = $this->request->getVar('search');
            if (!empty($search)) {
                $builder->like('title', $search);
            }

            // Department filter
            $department_id = $this->request->getVar('department_id');
            if (!empty($department_id)) {
                $builder->where('department_id', $department_id);
            }

            $projects = $builder->get()->getResultArray();

            $not_started = 0;
            $in_progress = 0;
            $completed = 0;
            $hold = 0;

            foreach ($projects as $r) {
                if ($r['status'] == 0) {
                    $not_started++;
                } else if ($r['status'] == 1) {
                    $in_progress++;
                } else if ($r['status'] == 2) {
                    $completed++;
                } else if ($r['status'] == 4) {
                    $hold++;
                }
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'not_started' => $not_started,
                    'in_progress' => $in_progress,
                    'completed'   => $completed,
                    'hold'        => $hold,
                    'total'       => count($projects)
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_tasks()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $project_id = $this->request->getVar('project_id');
            $department_id = $this->request->getVar('department_id');
            
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);


            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) return $this->respond(['status' => false, 'message' => 'User not found.'], 404);

            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $limit = $this->request->getVar('limit') ?? 10;
            $page = $this->request->getVar('page') ?? 1;
            $offset = ($page - 1) * $limit;

            $builder = $db->table('ci_tasks t')
                ->select('t.*, p.title as project_name')
                ->join('ci_projectss p', 't.project_id = p.project_id', 'left')
                ->where('t.company_id', $company_id);

            if ($project_id) {
                $builder->where('t.project_id', $project_id);
            }

            if (!empty($department_id)) {
                $builder->where('p.department_id', $department_id);
            }

            // Search filter
            $search = $this->request->getVar('search');
            if (!empty($search)) {
                $builder->like('t.task_name', $search);
            }

            // Role Access Control for Tasks
            $view_all = false;
            if ($user['user_type'] == 'super_user') {
                $view_all = true;
            } else {
                $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRowArray();
                if ($role) {
                    $resources = explode(',', $role['role_resources'] ?? '');
                    $view_all = (($role['role_access'] ?? '') == '1' || ($role['role_resources'] ?? '') == 'all' || in_array('mobile_tasks_view_all', $resources));
                } else if ($user['user_role_id'] == 0) {
                    $view_all = true;
                }
            }

            if (!$view_all) {
                // Get user department
                $user_detail = $db->table('ci_erp_users_details')->where('user_id', $user_id)->get()->getRowArray();
                $user_department_id = $user_detail['department_id'] ?? 0;

                if ($user_department_id > 0) {
                    $builder->where('p.department_id', $user_department_id);
                } else {
                    // If no department assigned to user, show nothing
                    $builder->where('t.task_id', -1);
                }
            }

            // Get total count before applying limit
            $total_count = $builder->countAllResults(false);

            // Calculate status counts (from the filtered set but without pagination)
            $counts_builder = $db->table('ci_tasks t')
                ->join('ci_projectss p', 't.project_id = p.project_id', 'left')
                ->where('t.company_id', $company_id);
            
            if ($project_id) {
                $counts_builder->where('t.project_id', $project_id);
            }
            if (!empty($department_id)) {
                $counts_builder->where('p.department_id', $department_id);
            }

            // Apply same permission filter to counts
            if (!$view_all) {
                if (isset($user_department_id) && $user_department_id > 0) {
                    $counts_builder->where('p.department_id', $user_department_id);
                } else {
                    $counts_builder->where('t.task_id', -1);
                }
            }

            $all_status = $counts_builder->select('task_status, COUNT(*) as count')->groupBy('task_status')->get()->getResultArray();
            
            $status_counts = [
                'completed' => 0,
                'in_progress' => 0,
                'not_started' => 0,
                'on_hold' => 0
            ];
            foreach ($all_status as $row) {
                if ($row['task_status'] == '2') $status_counts['completed'] = (int)$row['count'];
                if ($row['task_status'] == '1') $status_counts['in_progress'] = (int)$row['count'];
                if ($row['task_status'] == '0') $status_counts['not_started'] = (int)$row['count'];
                if ($row['task_status'] == '4') $status_counts['on_hold'] = (int)$row['count'];
            }

            $tasks = $builder->orderBy('t.task_id', 'DESC')
                ->limit($limit, $offset)
                ->get()
                ->getResultArray();

            // Resolve IDs to Names in batch
            $all_user_ids = [];
            foreach ($tasks as $t) {
                if (!empty($t['task_assignees'])) $all_user_ids = array_merge($all_user_ids, explode(',', $t['task_assignees']));
                if (!empty($t['assigned_to'])) $all_user_ids = array_merge($all_user_ids, explode(',', $t['assigned_to']));
            }
            $all_user_ids = array_unique(array_filter($all_user_ids));
            
            $user_map = [];
            if (!empty($all_user_ids)) {
                $users = $db->table('ci_erp_users')->select('user_id, username')
                    ->whereIn('user_id', $all_user_ids)->get()->getResultArray();
                foreach ($users as $u) {
                    $user_map[$u['user_id']] = $u['username'];
                }
            }

            foreach ($tasks as &$t) {
                $t['task_assignees_ids'] = $t['task_assignees'] ?? '';
                if (!empty($t['task_assignees'])) {
                    $ids = explode(',', $t['task_assignees']);
                    $names = [];
                    foreach ($ids as $id) { if (isset($user_map[$id])) $names[] = $user_map[$id]; }
                    $t['task_assignees'] = !empty($names) ? implode(', ', $names) : 'Semua Staff';
                } else {
                    $t['task_assignees'] = 'Semua Staff';
                }

                $t['assigned_to_ids'] = $t['assigned_to'] ?? '';
                if (!empty($t['assigned_to'])) {
                    $ids = explode(',', $t['assigned_to']);
                    $names = [];
                    foreach ($ids as $id) { if (isset($user_map[$id])) $names[] = $user_map[$id]; }
                    $t['assigned_to'] = implode(', ', $names);
                }
            }

            return $this->respond([
                'status' => true, 
                'data' => $tasks,
                'total_count' => $total_count,
                'status_counts' => $status_counts,
                'limit' => (int)$limit,
                'page' => (int)$page
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_task_details()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $task_id = $this->request->getVar('task_id');

            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            $task = $db->table('ci_tasks t')
                ->select('t.*, p.title as project_name')
                ->join('ci_projectss p', 't.project_id = p.project_id', 'left')
                ->where('t.task_id', $task_id)
                ->get()->getRowArray();

            if (!$task) return $this->respond(['status' => false, 'message' => 'Task not found.'], 404);

            // Resolve IDs to Names
            $task['task_assignees_ids'] = $task['task_assignees'] ?? '';
            if (!empty($task['task_assignees'])) {
                $assignee_ids = explode(',', $task['task_assignees']);
                $assignees = $db->table('ci_erp_users')->select('username')
                    ->whereIn('user_id', $assignee_ids)->get()->getResultArray();
                $assignee_names = [];
                foreach ($assignees as $u) { $assignee_names[] = $u['username']; }
                $task['task_assignees'] = implode(', ', $assignee_names);
            } else {
                $task['task_assignees'] = 'Semua Staff';
            }

            $task['assigned_to_ids'] = $task['assigned_to'] ?? '';
            if (!empty($task['assigned_to'])) {
                $team_ids = explode(',', $task['assigned_to']);
                $teams = $db->table('ci_erp_users')->select('username')
                    ->whereIn('user_id', $team_ids)->get()->getResultArray();
                $team_names = [];
                foreach ($teams as $u) { $team_names[] = $u['username']; }
                $task['assigned_to'] = implode(', ', $team_names);
            }

            return $this->respond(['status' => true, 'data' => $task]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function add_task()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);

            // Permission check
            if (!$this->check_mobile_resource($user_id, 'mobile_tasks_add')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk menambah tugas.'], 403);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $data = [
                'company_id'     => $company_id,
                'project_id'     => $this->request->getPost('project_id'),
                'task_name'      => $this->request->getPost('task_name'),
                'assigned_to'    => $this->request->getPost('assigned_to') ?: $user_id, // Default to creator
                'task_assignees' => $this->request->getPost('task_assignees'),
                'task_hour'      => $this->request->getPost('task_hour'),
                'summary'        => $this->request->getPost('summary'),
                'start_date'     => $this->request->getPost('start_date') ?: date('Y-m-d'),
                'end_date'       => $this->request->getPost('end_date'),
                'description'    => $this->request->getPost('description'),
                'task_status'    => 0, // Not Started
                'task_progress'  => 0,
                'created_by'     => $user_id,
                'created_at'     => date('Y-m-d H:i:s')
            ];

            if (empty($data['project_id']) || empty($data['task_name'])) {
                return $this->respond(['status' => false, 'message' => 'Project and Task Name are required.'], 400);
            }

            $db->table('ci_tasks')->insert($data);
            $new_id = $db->insertID();

            return $this->respond(['status' => true, 'message' => 'Tugas berhasil ditambahkan.', 'task_id' => $new_id]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function update_task_status()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');
            $status  = $this->request->getPost('status');
            $progress = $this->request->getPost('progress');

            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            // Permission check
            if (!$this->check_mobile_resource($user_id, 'mobile_tasks_edit')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk mengubah status tugas.'], 403);
            }

            // Update data
            $update = [];
            if ($status !== null) $update['task_status'] = $status;
            if ($progress !== null) $update['task_progress'] = $progress;

            if (empty($update)) return $this->respond(['status' => false, 'message' => 'No data to update.'], 400);

            $db->table('ci_tasks')->where('task_id', $task_id)->update($update);
            
            // Sync project progress
            $task = $db->table('ci_tasks')->where('task_id', $task_id)->get()->getRowArray();
            if ($task && isset($task['project_id'])) {
                $this->_sync_progress($task_id);
            }

            return $this->respond(['status' => true, 'message' => 'Status tugas berhasil diperbarui.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_all_projects()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            if (!$user_id) return $this->respond(['status' => false, 'message' => 'User ID is required.'], 400);

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $projects = $db->table('ci_projectss')
                ->select('project_id, title')
                ->where('company_id', $company_id)
                ->orderBy('title', 'ASC')
                ->get()->getResultArray();

            return $this->respond(['status' => true, 'data' => $projects]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TASK EDIT TAB
    // =========================================================================

    public function update_task_details()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');

            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            // Permission check
            if (!$this->check_mobile_resource($user_id, 'mobile_tasks_edit')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk mengubah detail tugas.'], 403);
            }

            $update = [
                'task_name'        => $this->request->getPost('task_name'),
                'start_date'       => $this->request->getPost('start_date'),
                'end_date'         => $this->request->getPost('end_date'),
                'task_hour'        => $this->request->getPost('task_hour'),
                'project_id'       => $this->request->getPost('project_id'),
                'task_assignees'   => $this->request->getPost('task_assignees'),
                'assigned_to'      => $this->request->getPost('assigned_to'),
                'associated_goals' => $this->request->getPost('associated_goals'),
                'summary'          => $this->request->getPost('summary'),
                'description'      => $this->request->getPost('description'),
            ];

            // Remove null values if partial update
            $update = array_filter($update, function($val) { return $val !== null; });

            if (empty($update)) return $this->respond(['status' => false, 'message' => 'No data to update.'], 400);

            $db->table('ci_tasks')->where('task_id', $task_id)->update($update);
            
            // Sync project progress
            $task = $db->table('ci_tasks')->where('task_id', $task_id)->get()->getRowArray();
            if ($task && isset($task['project_id'])) {
                $this->_sync_progress($task_id);
            }

            return $this->respond(['status' => true, 'message' => 'Detail tugas berhasil diperbarui.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TASK DISCUSSION TAB
    // =========================================================================

    public function get_task_discussions()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $task_id = $this->request->getVar('task_id');
            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            $discussions = $db->table('ci_tasks_discussion td')
                ->select('td.*, u.first_name, u.last_name, u.profile_photo')
                ->join('ci_erp_users u', 'u.user_id = td.employee_id', 'left')
                ->where('td.task_id', $task_id)
                ->orderBy('td.task_discussion_id', 'ASC')
                ->get()->getResultArray();

            foreach ($discussions as &$d) {
                $d['profile_photo_url'] = base_url('public/uploads/users/' . ($d['profile_photo'] ?: 'default_avatar.jpg'));
                $d['discussion_text'] = html_entity_decode($d['discussion_text'] ?? '');
            }

            return $this->respond(['status' => true, 'data' => $discussions]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function add_task_discussion()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');
            $description = $this->request->getPost('description');

            if (!$user_id || !$task_id || !$description) return $this->respond(['status' => false, 'message' => 'Missing required fields.'], 400);

            $data = [
                'task_id'         => $task_id,
                'employee_id'     => $user_id,
                'discussion_text' => htmlspecialchars($description),
                'created_at'      => date('Y-m-d H:i:s')
            ];

            $db->table('ci_tasks_discussion')->insert($data);
            return $this->respond(['status' => true, 'message' => 'Diskusi berhasil ditambahkan.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_task_discussion()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $id = $this->request->getPost('discussion_id');
            if (!$user_id || !$id) return $this->respond(['status' => false, 'message' => 'Missing ID.'], 400);

            $db->table('ci_tasks_discussion')->where('task_discussion_id', $id)->delete();
            return $this->respond(['status' => true, 'message' => 'Diskusi berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TASK NOTES TAB
    // =========================================================================

    public function get_task_notes()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $task_id = $this->request->getVar('task_id');
            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            $notes = $db->table('ci_tasks_notes tn')
                ->select('tn.*, u.first_name, u.last_name, u.profile_photo')
                ->join('ci_erp_users u', 'u.user_id = tn.employee_id', 'left')
                ->where('tn.task_id', $task_id)
                ->orderBy('tn.task_note_id', 'ASC')
                ->get()->getResultArray();

            foreach ($notes as &$n) {
                $n['profile_photo_url'] = base_url('public/uploads/users/' . ($n['profile_photo'] ?: 'default_avatar.jpg'));
            }

            return $this->respond(['status' => true, 'data' => $notes]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function add_task_note()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');
            $description = $this->request->getPost('description');

            if (!$user_id || !$task_id || !$description) return $this->respond(['status' => false, 'message' => 'Missing required fields.'], 400);

            $data = [
                'task_id'     => $task_id,
                'employee_id' => $user_id,
                'task_note'   => htmlspecialchars($description),
                'created_at'  => date('Y-m-d H:i:s')
            ];

            $db->table('ci_tasks_notes')->insert($data);
            return $this->respond(['status' => true, 'message' => 'Catatan berhasil ditambahkan.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_task_note()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $id = $this->request->getPost('note_id');
            if (!$user_id || !$id) return $this->respond(['status' => false, 'message' => 'Missing ID.'], 400);

            $db->table('ci_tasks_notes')->where('task_note_id', $id)->delete();
            return $this->respond(['status' => true, 'message' => 'Catatan berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TASK FILES TAB
    // =========================================================================

    public function get_task_files()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $task_id = $this->request->getVar('task_id');
            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            $files = $db->table('ci_tasks_files tf')
                ->select('tf.*, u.first_name, u.last_name, u.profile_photo')
                ->join('ci_erp_users u', 'u.user_id = tf.employee_id', 'left')
                ->where('tf.task_id', $task_id)
                ->orderBy('tf.task_file_id', 'ASC')
                ->get()->getResultArray();

            foreach ($files as &$f) {
                $f['profile_photo_url'] = base_url('public/uploads/users/' . ($f['profile_photo'] ?: 'default_avatar.jpg'));
                $f['file_url'] = base_url('public/uploads/task_files/' . $f['attachment_file']);
            }

            return $this->respond(['status' => true, 'data' => $files]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function upload_task_file()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');
            $file_title = $this->request->getPost('file_name');
            $file = $this->request->getFile('attachment_file');

            if (!$user_id || !$task_id || !$file || !$file->isValid()) {
                return $this->respond(['status' => false, 'message' => 'File and required fields missing.'], 400);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user['user_id'];

            $newName = $file->getRandomName();
            $file->move(ROOTPATH . 'public/uploads/task_files/', $newName);

            $data = [
                'task_id'         => $task_id,
                'company_id'      => $company_id,
                'employee_id'     => $user_id,
                'file_title'      => $file_title ?: 'Attached File',
                'file_size'       => $file->getSize(),
                'file_extension'  => $file->getClientExtension(),
                'attachment_file' => $newName,
                'created_at'      => date('Y-m-d H:i:s')
            ];

            $db->table('ci_tasks_files')->insert($data);
            return $this->respond(['status' => true, 'message' => 'File berhasil diunggah.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_task_file()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $id = $this->request->getPost('file_id');
            if (!$user_id || !$id) return $this->respond(['status' => false, 'message' => 'Missing ID.'], 400);

            $fileInfo = $db->table('ci_tasks_files')->where('task_file_id', $id)->get()->getRowArray();
            if ($fileInfo && file_exists(ROOTPATH . 'public/uploads/task_files/' . $fileInfo['attachment_file'])) {
                unlink(ROOTPATH . 'public/uploads/task_files/' . $fileInfo['attachment_file']);
            }

            $db->table('ci_tasks_files')->where('task_file_id', $id)->delete();
            return $this->respond(['status' => true, 'message' => 'File berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TASK TODO TAB
    // =========================================================================

    public function add_project()
    {
        $validation = \Config\Services::validation();
        $Return = array('status' => false, 'message' => '', 'data' => []);

        $rules = [
            'title' => 'required',
            'department_id' => 'required',
            'priority' => 'required',
            'start_date' => 'required',
            'end_date' => 'required',
            'summary' => 'required',
            'assigned_to' => 'required', // String of user IDs separated by comma
        ];

        if (!$this->validate($rules)) {
            $Return['message'] = $validation->getErrors() ? implode(', ', $validation->getErrors()) : 'Validation error';
            return $this->response->setJSON($Return);
        }

        $UsersModel = new UsersModel();
        $ProjectssModel = new ProjectssModel();

        $user_id = $this->request->getPost('user_id');
        $user_info = $UsersModel->where('user_id', $user_id)->first();

        if (!$user_info) {
            $Return['message'] = 'User not found';
            return $this->response->setJSON($Return);
        }

        if (!$this->check_mobile_resource($user_id, 'mobile_projects_add')) {
            $Return['message'] = 'Anda tidak memiliki izin untuk menambah Proyek.';
            return $this->response->setJSON($Return);
        }

        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $user_id;

        $data = [
            'title' => $this->request->getPost('title'),
            'department_id' => $this->request->getPost('department_id'),
            'budget_hours' => $this->request->getPost('estimated_hour') ?? 0,
            'priority' => $this->request->getPost('priority'),
            'start_date' => $this->request->getPost('start_date'),
            'end_date' => $this->request->getPost('end_date'),
            'summary' => $this->request->getPost('summary'),
            'description' => $this->request->getPost('description') ?? '',
            'assigned_to' => $this->request->getPost('assigned_to'),
            'project_no' => 'PRJ-' . strtoupper(substr(uniqid(), -5)),
            'project_progress' => 0,
            'status' => 0,
            'project_note' => '',
            'added_by' => $user_id,
            'company_id' => $company_id,
            'created_at' => date('Y-m-d H:i:s')
        ];

        if ($ProjectssModel->insert($data)) {
            $Return['status'] = true;
            $Return['message'] = 'Proyek berhasil ditambahkan';
            $Return['data'] = ['project_id' => $ProjectssModel->insertID()];
        } else {
            $Return['message'] = 'Gagal menambahkan proyek ke database';
        }

        return $this->response->setJSON($Return);
    }


    public function get_project_todos()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getVar('user_id');
            $task_id = $this->request->getVar('task_id');
            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            $todos = $db->table('ci_projects_todo_items t')
                ->select('t.*, u.first_name, u.last_name')
                ->join('ci_erp_users u', 'u.user_id = t.completed_by', 'left')
                ->where('t.task_id', $task_id)
                ->orderBy('t.project_todo_id', 'ASC')
                ->get()->getResultArray();

            return $this->respond(['status' => true, 'data' => $todos]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function add_project_todo()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');
            $todo_text = $this->request->getPost('todo_text');

            if (!$user_id || !$task_id || !$todo_text) return $this->respond(['status' => false, 'message' => 'Missing required fields.'], 400);

            $task = $db->table('ci_tasks')->where('task_id', $task_id)->get()->getRowArray();
            $company_id = $task['company_id'] ?? 0;
            $project_id = $task['project_id'] ?? 0;

            $data = [
                'task_id'      => $task_id,
                'project_id'   => $project_id,
                'company_id'   => $company_id,
                'employee_id'  => $user_id,
                'todo_text'    => htmlspecialchars($todo_text),
                'is_completed' => 0,
                'created_at'   => date('Y-m-d H:i:s')
            ];

            $db->table('ci_projects_todo_items')->insert($data);
            $this->_sync_progress($task_id);
            return $this->respond(['status' => true, 'message' => 'Todo berhasil ditambahkan.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function edit_project_todo()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $todo_id = $this->request->getPost('todo_id');
            $todo_text = $this->request->getPost('todo_text');

            if (!$user_id || !$todo_id || !$todo_text) return $this->respond(['status' => false, 'message' => 'Missing required fields.'], 400);

            $db->table('ci_projects_todo_items')->where('project_todo_id', $todo_id)->update(['todo_text' => htmlspecialchars($todo_text)]);
            return $this->respond(['status' => true, 'message' => 'Todo berhasil diubah.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function toggle_project_todo()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $todo_id = $this->request->getPost('todo_id');

            if (!$user_id || !$todo_id) return $this->respond(['status' => false, 'message' => 'Missing ID.'], 400);

            $todo = $db->table('ci_projects_todo_items')->where('project_todo_id', $todo_id)->get()->getRowArray();
            $newStatus = $todo['is_completed'] ? 0 : 1;

            $updateData = ['is_completed' => $newStatus];
            if ($newStatus == 1) {
                $updateData['completed_by'] = $user_id;
                $updateData['completed_at'] = date('Y-m-d H:i:s');
            } else {
                $updateData['completed_by'] = 0;
                $updateData['completed_at'] = null;
            }

            $db->table('ci_projects_todo_items')->where('project_todo_id', $todo_id)->update($updateData);
            $this->_sync_progress($todo['task_id']);
            return $this->respond(['status' => true, 'message' => 'Status Todo berhasil diubah.', 'is_completed' => $newStatus]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_project_todo()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $todo_id = $this->request->getPost('todo_id');

            if (!$user_id || !$todo_id) return $this->respond(['status' => false, 'message' => 'Missing ID.'], 400);

            $todo = $db->table('ci_projects_todo_items')->where('project_todo_id', $todo_id)->get()->getRowArray();
            $task_id = $todo['task_id'] ?? 0;
            
            $db->table('ci_projects_todo_items')->where('project_todo_id', $todo_id)->delete();
            
            if ($task_id > 0) {
                $this->_sync_progress($task_id);
            }
            
            return $this->respond(['status' => true, 'message' => 'Todo berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_task()
    {
        try {
            $db = \Config\Database::connect();
            $user_id = $this->request->getPost('user_id');
            $task_id = $this->request->getPost('task_id');

            if (!$user_id || !$task_id) return $this->respond(['status' => false, 'message' => 'User ID and Task ID are required.'], 400);

            // Permission check
            if (!$this->check_mobile_resource($user_id, 'mobile_tasks_delete')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk menghapus tugas.'], 403);
            }

            $task = $db->table('ci_tasks')->where('task_id', $task_id)->get()->getRowArray();
            if (!$task) return $this->respond(['status' => false, 'message' => 'Tugas tidak ditemukan.'], 404);

            // Cleanup related todos
            $db->table('ci_projects_todo_items')->where('task_id', $task_id)->delete();
            // Delete task
            $db->table('ci_tasks')->where('task_id', $task_id)->delete();
            
            // Sync project progress after deletion
            if (isset($task['project_id']) && $task['project_id'] > 0) {
                $this->_sync_project_progress($task['project_id']);
            }

            return $this->respond(['status' => true, 'message' => 'Tugas berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_project()
    {
        try {
            $db = \Config\Database::connect();
            $user_id    = $this->request->getPost('user_id');
            $project_id = $this->request->getPost('project_id');

            if (!$user_id || !$project_id) return $this->respond(['status' => false, 'message' => 'User ID and Project ID are required.'], 400);

            // Permission check
            if (!$this->check_mobile_resource($user_id, 'mobile_projects_delete')) {
                return $this->respond(['status' => false, 'message' => 'Anda tidak memiliki izin untuk menghapus proyek.'], 403);
            }

            $project = $db->table('ci_projectss')->where('project_id', $project_id)->get()->getRowArray();
            if (!$project) return $this->respond(['status' => false, 'message' => 'Proyek tidak ditemukan.'], 404);

            // Cleanup related tasks and todos
            $db->table('ci_projects_todo_items')->where('project_id', $project_id)->delete();
            $db->table('ci_tasks')->where('project_id', $project_id)->delete();
            // Delete project
            $db->table('ci_projectss')->where('project_id', $project_id)->delete();

            return $this->respond(['status' => true, 'message' => 'Proyek berhasil dihapus.']);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    private function _sync_progress($task_id)
    {
        $db = \Config\Database::connect();
        
        // 1. Recalculate Task Progress
        $total_todos = $db->table('ci_projects_todo_items')->where('task_id', $task_id)->countAllResults();
        $completed_todos = $db->table('ci_projects_todo_items')->where('task_id', $task_id)->where('is_completed', 1)->countAllResults();
        
        $task_progress = ($total_todos > 0) ? round(($completed_todos / $total_todos) * 100) : 0;
        $db->table('ci_tasks')->where('task_id', $task_id)->update(['task_progress' => $task_progress]);
        
        // 2. Get Project ID
        $task = $db->table('ci_tasks')->where('task_id', $task_id)->get()->getRowArray();
        $project_id = $task['project_id'] ?? 0;
        
        if ($project_id > 0) {
            $this->_sync_project_progress($project_id);
        }
    }


    private function _sync_project_progress($project_id)
    {
        if (!$project_id || $project_id == 0) return;
        $db = \Config\Database::connect();
        
        // Recalculate Project Progress based on all tasks' todos in that project
        $total_p_todos = $db->table('ci_projects_todo_items')->where('project_id', $project_id)->countAllResults();
        $completed_p_todos = $db->table('ci_projects_todo_items')->where('project_id', $project_id)->where('is_completed', 1)->countAllResults();
        
        $project_progress = ($total_p_todos > 0) ? round(($completed_p_todos / $total_p_todos) * 100) : 0;
        $db->table('ci_projectss')->where('project_id', $project_id)->update(['project_progress' => $project_progress]);
    }


    private function check_super_admin($user_id)
    {
        if (!$user_id) return false;
        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) return false;
        if ($user['user_type'] === 'super_user' || $user['user_type'] === 'company') {
            return true;
        }
        if ($user['user_type'] === 'staff') {
            $role = $db->table('ci_staff_roles')->where('role_id', $user['user_role_id'])->get()->getRow();
            if ($role && strtolower($role->role_name) === 'super admin') {
                return true;
            }
        }
        return false;
    }
}