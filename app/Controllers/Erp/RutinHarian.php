<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use Config\Database;

/**
 * Controller RutinHarian
 *
 * Monitoring real-time tugas & pesanan rutin harian staf operasional, admin, kurir, dan seluruh divisi.
 * Terintegrasi langsung dengan template tugas rutin (ci_events) dan log penyelesaian (ci_estimates & ci_estimates_items).
 *
 * @property \CodeIgniter\HTTP\IncomingRequest $request
 */
class RutinHarian extends BaseController
{
    /**
     * Halaman penuh monitoring tugas rutin harian staf
     */
    public function index()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }

        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if (!$user_info || $user_info['user_type'] === 'customer') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $ci_erp_settings = $SystemModel->where('setting_id', 1)->first();
        $xin_system = ($user_info['user_type'] == 'super_user') ? $ci_erp_settings : erp_company_settings();

        date_default_timezone_set('Asia/Jakarta');
        $selected_date = $this->request->getGet('date') ?: date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
            $selected_date = date('Y-m-d');
        }

        $rutin_data = $this->fetch_rutin_data($selected_date);

        $data = [
            'title'           => 'Monitoring Rutin & Pesanan Harian Staf | ' . ($ci_erp_settings['application_name'] ?? 'ISN HRIS'),
            'path_url'        => 'rutin_harian',
            'breadcrumbs'     => 'Rutin & Pesanan Harian Staf',
            'user_info'       => $user_info,
            'xin_system'      => $xin_system,
            'ci_erp_settings' => $ci_erp_settings,
            'selected_date'   => $selected_date,
            'rutin_data'      => $rutin_data,
            'ai_agent_jobs'   => $rutin_data['ai_agents'] ?? []
        ];

        $data['subview'] = view('erp/rutin_harian/index', $data);
        return view('erp/layout/layout_main', $data);
    }

    /**
     * Endpoint JSON data status rutin harian staf (untuk widget header dan AJAX polling)
     */
    public function status_hari_ini()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => false,
                'message' => 'Unauthorized. Sesi login telah berakhir.'
            ]);
        }

        $usession = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if (!$user_info || $user_info['user_type'] === 'customer') {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => false,
                'message' => 'Akses ditolak.'
            ]);
        }

        date_default_timezone_set('Asia/Jakarta');
        $date = $this->request->getGet('date') ?: ($this->request->getPost('date') ?: date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        $data = $this->fetch_rutin_data($date);

        return $this->response->setJSON([
            'status' => true,
            'data'   => $data
        ]);
    }

    /**
     * Mengambil & mengolah data rutin harian staf dari ci_events dan ci_estimates_items
     */
    private function fetch_rutin_data(string $date)
    {
        date_default_timezone_set('Asia/Jakarta');
        $db = Database::connect();

        // 1. Ambil seluruh staf aktif
        $staff_builder = $db->table('ci_erp_users u')
            ->select('u.user_id, u.first_name, u.last_name, u.profile_photo, u.user_type, d.designation_id, des.designation_name')
            ->join('ci_erp_users_details d', 'u.user_id = d.user_id', 'inner')
            ->join('ci_designations des', 'd.designation_id = des.designation_id', 'left')
            ->where('u.is_active', 1)
            ->where('u.user_type', 'staff')
            ->orderBy("CASE 
                WHEN des.designation_name LIKE '%COURIER%' OR des.designation_name LIKE '%KURIR%' THEN 1
                WHEN des.designation_name LIKE '%PACKING%' THEN 2
                WHEN des.designation_name LIKE '%ADMIN%' THEN 3
                WHEN des.designation_name LIKE '%IT%' THEN 4
                ELSE 5
            END", 'ASC', false)
            ->orderBy('des.designation_name', 'ASC')
            ->orderBy('u.first_name', 'ASC');

        $staff_rows = $staff_builder->get()->getResultArray();

        // 2. Ambil master template tugas rutin per jabatan dari ci_events
        $events_rows = $db->table('ci_events')
            ->select('event_id, designation_id, event_title, event_time, event_note')
            ->orderBy('event_id', 'ASC')
            ->get()->getResultArray();

        $events_by_desig = [];
        foreach ($events_rows as $ev) {
            $did = (int)$ev['designation_id'];
            $events_by_desig[$did][] = $ev;
        }

        // 3. Ambil log penyelesaian tugas harian staf dari ci_estimates & ci_estimates_items
        $sub_rows = $db->table('ci_estimates_items ei')
            ->select('e.client_id, ei.item_name, ei.created_at, e.created_at as est_created_at')
            ->join('ci_estimates e', 'ei.estimate_id = e.estimate_id', 'inner')
            ->where('e.estimate_date', $date)
            ->get()->getResultArray();

        $submissions_by_user = [];
        foreach ($sub_rows as $sub) {
            $uid = (int)$sub['client_id'];
            $norm = trim(mb_strtolower($sub['item_name']));
            if ($norm !== '') {
                $submissions_by_user[$uid][$norm] = [
                    'item_name'  => $sub['item_name'],
                    'created_at' => $sub['created_at'] ?: $sub['est_created_at']
                ];
            }
        }

        // 4. Strukturkan data per staf
        $staff_list = [];
        $total_tasks_all = 0;
        $done_tasks_all = 0;
        $staff_completed_count = 0;
        $staff_in_progress_count = 0;
        $staff_not_started_count = 0;

        // Metrik khusus pesanan operasional (Kurir & Admin)
        $pesanan_total_staff = 0;
        $pesanan_completed_staff = 0;
        $pesanan_total_tasks = 0;
        $pesanan_done_tasks = 0;

        foreach ($staff_rows as $st) {
            $did = (int)$st['designation_id'];
            if (!isset($events_by_desig[$did]) || empty($events_by_desig[$did])) {
                // Lewati staf yang tidak memiliki template tugas rutin di ci_events
                continue;
            }

            $raw_tasks = $events_by_desig[$did];
            $uid = (int)$st['user_id'];
            $user_subs = $submissions_by_user[$uid] ?? [];

            $name = trim($st['first_name'] . ' ' . $st['last_name']);
            $desig_name = trim($st['designation_name'] ?: 'Staff Operasional');
            $desig_upper = strtoupper($desig_name);

            // Deteksi kategori divisi
            $is_kurir = (strpos($desig_upper, 'COURIER') !== false || strpos($desig_upper, 'KURIR') !== false || strpos($desig_upper, 'PACKING') !== false);
            $is_admin = (strpos($desig_upper, 'ADMIN') !== false);
            $is_pesanan = ($is_kurir || $is_admin);

            $category = 'other';
            $category_label = 'Lainnya';
            if ($is_kurir) {
                $category = 'kurir';
                $category_label = 'Kurir & Packing';
            } elseif ($is_admin) {
                $category = 'admin';
                $category_label = 'Admin Marketplace & Pesanan';
            } elseif (strpos($desig_upper, 'IT') !== false) {
                $category = 'it';
                $category_label = 'IT Budi Luhur';
            } elseif (strpos($desig_upper, 'STRATEGIC') !== false) {
                $category = 'strategic';
                $category_label = 'Strategic';
            } elseif (strpos($desig_upper, 'FINANCE') !== false) {
                $category = 'finance';
                $category_label = 'Finance';
            }

            // Periksa tiap tugas rutin
            $task_items = [];
            $done_count = 0;
            $latest_time = null;

            foreach ($raw_tasks as $ev) {
                $norm_title = trim(mb_strtolower($ev['event_title']));
                $is_done = isset($user_subs[$norm_title]);
                $done_at = null;
                $done_time_str = null;

                if ($is_done) {
                    $done_count++;
                    $done_at = $user_subs[$norm_title]['created_at'];
                    if ($done_at) {
                        $ts = strtotime($done_at);
                        $done_time_str = date('H:i', $ts) . ' WIB';
                        if (!$latest_time || $done_at > $latest_time) {
                            $latest_time = $done_at;
                        }
                    }
                }

                // Cek apakah item ini spesifik tugas pesanan/packing/marketplace
                $is_order_item = (bool) preg_match('/(packing|pembelian|pesanan|paket|unboxing|retur|returan|marketplace|shopee|shope|tiktok|lazada|pickup|kirim|kurir|sewa|stok|rak|dana|keuntungan)/i', $ev['event_title']);

                $task_items[] = [
                    'event_id'      => (int)$ev['event_id'],
                    'task_name'     => $ev['event_title'],
                    'is_done'       => $is_done,
                    'done_at'       => $done_at,
                    'done_time'     => $done_time_str,
                    'is_order_item' => $is_order_item
                ];
            }

            $total_staf_tasks = count($task_items);
            $pct = ($total_staf_tasks > 0) ? round(($done_count / $total_staf_tasks) * 100) : 0;
            $is_completed = ($done_count === $total_staf_tasks && $total_staf_tasks > 0);

            if ($is_completed) {
                $status_key = 'completed';
                $status_label = 'Selesai';
                $status_badge_class = 'badge-light-success';
                $status_color = '#22c55e';
                $staff_completed_count++;
            } elseif ($done_count > 0) {
                $status_key = 'in_progress';
                $status_label = 'Sedang Berjalan';
                $status_badge_class = 'badge-light-warning';
                $status_color = '#ffa940';
                $staff_in_progress_count++;
            } else {
                $status_key = 'not_started';
                $status_label = 'Belum Mulai';
                $status_badge_class = 'badge-light-secondary';
                $status_color = '#8492a6';
                $staff_not_started_count++;
            }

            // Metrik khusus pesanan
            if ($is_pesanan) {
                $pesanan_total_staff++;
                if ($is_completed) {
                    $pesanan_completed_staff++;
                }
                $pesanan_total_tasks += $total_staf_tasks;
                $pesanan_done_tasks += $done_count;
            }

            $total_tasks_all += $total_staf_tasks;
            $done_tasks_all += $done_count;

            // Avatar URL
            $photo_url = $this->resolve_avatar_url($st['profile_photo'] ?? '', $name);

            $staff_list[] = [
                'user_id'             => $uid,
                'name'                => $name,
                'photo_url'           => $photo_url,
                'designation_id'      => $did,
                'designation_name'    => $desig_name,
                'category'            => $category,
                'category_label'      => $category_label,
                'is_pesanan'          => $is_pesanan,
                'total_tasks'         => $total_staf_tasks,
                'done_tasks'          => $done_count,
                'percentage'          => $pct,
                'is_completed'        => $is_completed,
                'status_key'          => $status_key,
                'status_label'        => $status_label,
                'status_badge_class'  => $status_badge_class,
                'status_color'        => $status_color,
                'latest_submitted'    => $latest_time ? date('H:i', strtotime($latest_time)) . ' WIB' : null,
                'tasks'               => $task_items
            ];
        }

        $overall_pct = ($total_tasks_all > 0) ? round(($done_tasks_all / $total_tasks_all) * 100) : 0;
        $pesanan_pct = ($pesanan_total_tasks > 0) ? round(($pesanan_done_tasks / $pesanan_total_tasks) * 100) : 0;

        $ai_agent_jobs = $this->get_ai_agent_jobs();

        return [
            'date'            => $date,
            'formatted_date'  => $this->format_tanggal_indonesia($date),
            'summary'         => [
                'total_staff'         => count($staff_list),
                'staff_completed'     => $staff_completed_count,
                'staff_in_progress'   => $staff_in_progress_count,
                'staff_not_started'   => $staff_not_started_count,
                'total_tasks'         => $total_tasks_all,
                'done_tasks'          => $done_tasks_all,
                'overall_percentage'  => $overall_pct,
                'pesanan'             => [
                    'total_staff'     => $pesanan_total_staff,
                    'completed_staff' => $pesanan_completed_staff,
                    'total_tasks'     => $pesanan_total_tasks,
                    'done_tasks'      => $pesanan_done_tasks,
                    'percentage'      => $pesanan_pct
                ],
                'total_ai_jobs'       => count($ai_agent_jobs)
            ],
            'staff'           => $staff_list,
            'ai_agents'       => $ai_agent_jobs
        ];
    }

    /**
     * Daftar pekerjaan terjadwal Agen AI otomatis sistem ISKOM
     * Berisi 12 pekerjaan terjadwal dari Donita, Mas Donal, IT Manager (Pak Hendry), Scraper Marketing, dan Mesin Antrean
     */
    private function get_ai_agent_jobs()
    {
        return [
            [
                'id'             => 1,
                'agent_code'     => 'AGENT-BIG-01',
                'agent_name'     => 'Donita',
                'agent_role'     => 'Operations & Marketplace Specialist',
                'icon'           => 'shopping-bag',
                'task_name'      => 'Sinkronisasi Produk Gagal BigSeller',
                'schedule'       => 'Tiap 4 jam - 03:00, 07:00, 19:00, 23:00 WIB',
                'schedule_badge' => 'Tiap 4 Jam',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'marketplace',
                'category_label' => 'Marketplace & BigSeller'
            ],
            [
                'id'             => 2,
                'agent_code'     => 'AGENT-BIG-01',
                'agent_name'     => 'Donita',
                'agent_role'     => 'Operations & Marketplace Specialist',
                'icon'           => 'package',
                'task_name'      => 'Auto-Pack Pesanan Kilat RDC Cakung',
                'schedule'       => '06:00 & 10:00 WIB',
                'schedule_badge' => '2x Sehari',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'marketplace',
                'category_label' => 'Marketplace & Pesanan'
            ],
            [
                'id'             => 3,
                'agent_code'     => 'AGENT-BIG-02',
                'agent_name'     => 'Mas Donal',
                'agent_role'     => 'Reputation & Review Strategist',
                'icon'           => 'star',
                'task_name'      => 'Sinkronisasi & Draft Balas Ulasan Google SaaS',
                'schedule'       => 'Tiap 6 jam',
                'schedule_badge' => 'Tiap 6 Jam',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'reputation',
                'category_label' => 'Google Business & Ulasan'
            ],
            [
                'id'             => 4,
                'agent_code'     => 'AGENT-SYS-01',
                'agent_name'     => 'IT Manager / Pak Hendry',
                'agent_role'     => 'IT Manager & Lead Systems Orchestrator',
                'icon'           => 'check-circle',
                'task_name'      => 'Evaluasi & Rencana Kerja Harian Tim',
                'schedule'       => 'Tiap hari 07:30 WIB',
                'schedule_badge' => 'Harian 07:30',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'it_system',
                'category_label' => 'IT & Sistem'
            ],
            [
                'id'             => 5,
                'agent_code'     => 'AGENT-SYS-01',
                'agent_name'     => 'IT Manager / Pak Hendry',
                'agent_role'     => 'IT Manager & Lead Systems Orchestrator',
                'icon'           => 'activity',
                'task_name'      => 'Health Check & Monitor Bot WA',
                'schedule'       => 'Tiap 10 menit',
                'schedule_badge' => 'Tiap 10 Menit',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'it_system',
                'category_label' => 'Bot WhatsApp'
            ],
            [
                'id'             => 6,
                'agent_code'     => 'AGENT-SYS-01',
                'agent_name'     => 'IT Manager / Pak Hendry',
                'agent_role'     => 'IT Manager & Lead Systems Orchestrator',
                'icon'           => 'phone-call',
                'task_name'      => 'Eskalasi Pelanggan Minta Admin WA',
                'schedule'       => 'Tiap 15 menit',
                'schedule_badge' => 'Tiap 15 Menit',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'it_system',
                'category_label' => 'Bot WhatsApp'
            ],
            [
                'id'             => 7,
                'agent_code'     => 'AGENT-SYS-01',
                'agent_name'     => 'IT Manager / Pak Hendry',
                'agent_role'     => 'IT Manager & Lead Systems Orchestrator',
                'icon'           => 'message-square',
                'task_name'      => 'Audit Mutu Percakapan Bot WA',
                'schedule'       => 'Tiap 60 menit',
                'schedule_badge' => 'Tiap 60 Menit',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'it_system',
                'category_label' => 'Bot WhatsApp'
            ],
            [
                'id'             => 8,
                'agent_code'     => 'AGENT-SYS-01',
                'agent_name'     => 'IT Manager / Pak Hendry',
                'agent_role'     => 'IT Manager & Lead Systems Orchestrator',
                'icon'           => 'git-pull-request',
                'task_name'      => 'Auto-Merge PR Tim & Staf',
                'schedule'       => 'Tiap 10 menit',
                'schedule_badge' => 'Tiap 10 Menit',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'it_system',
                'category_label' => 'DevOps & Git'
            ],
            [
                'id'             => 9,
                'agent_code'     => 'AGENT-SYS-01',
                'agent_name'     => 'IT Manager / Pak Hendry',
                'agent_role'     => 'IT Manager & Lead Systems Orchestrator',
                'icon'           => 'alert-triangle',
                'task_name'      => 'Analisa Error 24 Jam & Tiket Persetujuan',
                'schedule'       => 'Tiap hari 05:15 WIB',
                'schedule_badge' => 'Harian 05:15',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'it_system',
                'category_label' => 'IT & Sistem'
            ],
            [
                'id'             => 10,
                'agent_code'     => 'AGENT-MKT-01',
                'agent_name'     => 'Marketing / Scraper',
                'agent_role'     => 'Marketing Lead Generation Specialist',
                'icon'           => 'crosshair',
                'task_name'      => 'Scrape Leads Google Maps ke HRIS CRM',
                'schedule'       => 'Tiap hari 01:30 WIB',
                'schedule_badge' => 'Harian 01:30',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'marketing',
                'category_label' => 'Marketing & Leads'
            ],
            [
                'id'             => 11,
                'agent_code'     => 'AGENT-MKT-01',
                'agent_name'     => 'Marketing / Scraper',
                'agent_role'     => 'Marketing & Content Guardian',
                'icon'           => 'radio',
                'task_name'      => 'Pengawas Posting Status WhatsApp',
                'schedule'       => '07:26, 12:26, 19:26 WIB',
                'schedule_badge' => '3x Sehari',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'marketing',
                'category_label' => 'Marketing & Leads'
            ],
            [
                'id'             => 12,
                'agent_code'     => 'AGENT-QUEUE-01',
                'agent_name'     => 'Mesin Antrean Papan Tugas',
                'agent_role'     => 'Asynchronous Task Runner & Dispatcher',
                'icon'           => 'zap',
                'task_name'      => 'Eksekusi Antrean Tugas Otomatis',
                'schedule'       => 'Tiap 30 menit',
                'schedule_badge' => 'Tiap 30 Menit',
                'status'         => 'AKTIF',
                'status_label'   => 'Terjadwal',
                'status_badge'   => 'badge-light-success',
                'category'       => 'queue',
                'category_label' => 'Queue Runner'
            ],
        ];
    }

    /**
     * URL Avatar resolusi dengan fallback cerdas
     */
    private function resolve_avatar_url(?string $pfp, string $name): string
    {
        $pfp = trim((string)$pfp);
        $fallback = 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff&rounded=true';

        if (empty($pfp) || $pfp === 'default.png' || $pfp === 'default/perbaiki_profilmu2.jpg') {
            return $fallback;
        }

        if (stripos($pfp, 'http') === 0) {
            return $pfp;
        }

        if (file_exists(FCPATH . 'uploads/users/thumb/' . $pfp)) {
            return base_url('uploads/users/thumb/' . $pfp);
        }
        if (file_exists(FCPATH . 'uploads/users/' . $pfp)) {
            return base_url('uploads/users/' . $pfp);
        }

        return $fallback;
    }

    /**
     * Helper format tanggal ke bahasa Indonesia
     */
    private function format_tanggal_indonesia(string $date_str): string
    {
        $days = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu'
        ];
        $months = [
            1  => 'Januari',
            2  => 'Februari',
            3  => 'Maret',
            4  => 'April',
            5  => 'Mei',
            6  => 'Juni',
            7  => 'Juli',
            8  => 'Agustus',
            9  => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember'
        ];

        $time = strtotime($date_str);
        if (!$time) {
            return $date_str;
        }

        $day_name = $days[date('l', $time)] ?? date('l', $time);
        $day_num  = date('j', $time);
        $month_num = (int)date('n', $time);
        $month_name = $months[$month_num] ?? date('F', $time);
        $year     = date('Y', $time);

        return "{$day_name}, {$day_num} {$month_name} {$year}";
    }
}
