<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class WorkLogController extends BaseMobileController
{
    public function get_worklog_stats()
    {
        $user_id = $this->request->getGet('user_id');
        $month = $this->request->getGet('month') ?? date('m');
        $year = $this->request->getGet('year') ?? date('Y');

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        // Count total items of estimates for this user this month
        $completed = (int)($db->table('ci_estimates')
            ->select('COUNT(ci_estimates_items.estimate_item_id) as total_items')
            ->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
            ->where('ci_estimates.client_id', $user_id)
            ->where('MONTH(ci_estimates.estimate_date)', (int)$month)
            ->where('YEAR(ci_estimates.estimate_date)', (int)$year)
            ->get()->getRowArray()['total_items'] ?? 0);

        // Get target from user details
        $target_query = $db->table('ci_erp_users_details')
            ->select('worklog')
            ->where('user_id', $user_id)
            ->get()->getRowArray();
        $target = (int)($target_query['worklog'] ?? 0);

        $month_names = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember'
        ];

        $ina_month = $month_names[str_pad($month, 2, '0', STR_PAD_LEFT)] ?? date('F', mktime(0, 0, 0, $month, 1));

        return $this->respond([
            'status' => true,
            'data' => [
                'completed' => $completed,
                'target' => $target,
                'month_name' => $ina_month,
                'year' => $year
            ]
        ]);
    }


    public function get_worklog_list()
    {
        $user_id = $this->request->getGet('user_id');
        $page = $this->request->getGet('page') ?? 1;
        $limit = $this->request->getGet('limit') ?? 10;
        $month = $this->request->getGet('month');
        $year = $this->request->getGet('year');
        $offset = ($page - 1) * $limit;

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();

        $builder = $db->table('ci_estimates')
            ->select('estimate_id, estimate_number, estimate_date, created_at')
            ->where('client_id', $user_id);

        if ($month) $builder->where('MONTH(estimate_date)', (int)$month);
        if ($year) $builder->where('YEAR(estimate_date)', (int)$year);

        $list = $builder->orderBy('estimate_date', 'DESC')
            ->orderBy('estimate_id', 'DESC')
            ->limit($limit, $offset)
            ->get()->getResultArray();

        // Get total count for pagination with same filters
        $count_builder = $db->table('ci_estimates')->where('client_id', $user_id);
        if ($month) $count_builder->where('MONTH(estimate_date)', (int)$month);
        if ($year) $count_builder->where('YEAR(estimate_date)', (int)$year);
        $total = $count_builder->countAllResults();

        // For each estimate, get count of items
        foreach ($list as &$item) {
            $item['item_count'] = $db->table('ci_estimates_items')
                ->where('estimate_id', $item['estimate_id'])
                ->countAllResults();
        }

        return $this->respond([
            'status' => true,
            'data' => $list,
            'pagination' => [
                'total' => $total,
                'page' => (int)$page,
                'limit' => (int)$limit,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
    }


    public function get_worklog_details()
    {
        $estimate_id = $this->request->getGet('estimate_id');
        if (!$estimate_id) {
            return $this->respond(['status' => false, 'message' => 'Estimate ID is required'], 400);
        }

        $db = \Config\Database::connect();

        $estimate = $db->table('ci_estimates')
            ->where('estimate_id', $estimate_id)
            ->get()->getRowArray();

        if (!$estimate) {
            return $this->respond(['status' => false, 'message' => 'Worklog not found'], 404);
        }

        $items = $db->table('ci_estimates_items')
            ->where('estimate_id', $estimate_id)
            ->get()->getResultArray();

        return $this->respond([
            'status' => true,
            'data' => [
                'estimate' => $estimate,
                'items' => $items
            ]
        ]);
    }


    public function get_job_desk_list()
    {
        $designation_id = $this->request->getGet('designation_id');
        if (!$designation_id) {
            return $this->respond(['status' => false, 'message' => 'Designation ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $job_desks = $db->table('ci_events')
            ->where('designation_id', $designation_id)
            ->get()->getResultArray();

        return $this->respond([
            'status' => true,
            'data' => $job_desks
        ]);
    }


    public function save_worklog()
    {
        $user_id = $this->request->getPost('user_id');
        $estimate_id = $this->request->getPost('estimate_id'); // Optional for update
        $date = $this->request->getPost('date'); // Format YYYY-MM-DD
        $items = $this->request->getPost('items'); // JSON Array of strings

        if (!$user_id || !$date || empty($items)) {
            return $this->respond(['status' => false, 'message' => 'Missing required fields'], 400);
        }

        $items = is_array($items) ? $items : json_decode($items, true);

        $db = \Config\Database::connect();

        // 1. Check one log per day (excluding current record if update)
        $builder = $db->table('ci_estimates')
            ->where('client_id', $user_id)
            ->where('estimate_date', $date);

        if ($estimate_id) {
            $builder->where('estimate_id !=', $estimate_id);
        }

        $exists = $builder->countAllResults();

        if ($exists > 0) {
            return $this->respond(['status' => false, 'message' => 'Anda sudah membuat Work Log untuk tanggal ini.'], 400);
        }

        // 2. Get User Info for company_id
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'User not found'], 404);
        }

        $company_id = ($user['user_type'] == 'staff') ? $user['company_id'] : $user_id;

        // 3. Generate Estimate Number: WLOG-YYYYMMDD-USERID
        $number = "WLOG-" . date('Ymd', strtotime($date)) . "-" . $user_id;

        $db->transStart();

        if ($estimate_id) {
            // Check ownership
            $check = $db->table('ci_estimates')->where(['estimate_id' => $estimate_id, 'client_id' => $user_id])->countAllResults();
            if ($check == 0) {
                return $this->respond(['status' => false, 'message' => 'Unauthorized'], 403);
            }

            // Update
            $db->table('ci_estimates')->where('estimate_id', $estimate_id)->update([
                'estimate_date' => $date,
                'estimate_number' => $number // Update number too if date changed
            ]);

            // Re-sync items: delete old ones and insert new ones
            $db->table('ci_estimates_items')->where('estimate_id', $estimate_id)->delete();
        } else {
            // Insert
            $data = [
                'estimate_number' => $number,
                'company_id'      => $company_id,
                'client_id'       => $user_id,
                'estimate_date'   => $date,
                'created_at'      => date('Y-m-d H:i:s')
            ];
            $db->table('ci_estimates')->insert($data);
            $estimate_id = $db->insertID();
        }

        foreach ($items as $iname) {
            if (trim($iname) != '') {
                $item_data = [
                    'estimate_id' => $estimate_id,
                    'item_name'   => $iname,
                    'created_at'  => date('Y-m-d H:i:s')
                ];
                $db->table('ci_estimates_items')->insert($item_data);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === FALSE) {
            return $this->respond(['status' => false, 'message' => 'Gagal menyimpan data'], 500);
        }

        return $this->respond([
            'status' => true,
            'message' => $estimate_id && $this->request->getPost('estimate_id') ? 'Work Log berhasil diperbarui' : 'Work Log berhasil disimpan',
            'estimate_id' => $estimate_id
        ]);
    }


    public function delete_worklog()
    {
        $estimate_id = $this->request->getPost('estimate_id');
        if (!$estimate_id) {
            return $this->respond(['status' => false, 'message' => 'Estimate ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $db->table('ci_estimates_items')->where('estimate_id', $estimate_id)->delete();
        $db->table('ci_estimates')->where('estimate_id', $estimate_id)->delete();
        $db->transComplete();

        if ($db->transStatus() === FALSE) {
            return $this->respond(['status' => false, 'message' => 'Gagal menghapus data'], 500);
        }

        return $this->respond(['status' => true, 'message' => 'Work Log berhasil dihapus']);
    }
}