<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;

/**
 * @property \CodeIgniter\HTTP\IncomingRequest $request
 */
class Kurir extends BaseController
{
    private function getSession()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) return null;
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        return [
            'session'    => $session,
            'usession'   => $usession,
            'user_info'  => $user_info,
            'user_id'    => $usession['sup_user_id'],
            'company_id' => ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'],
        ];
    }

    // ─── Halaman utama ────────────────────────────────────────────────────────
    public function index()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) return redirect()->to(site_url('erp/login'));

        $s         = $this->getSession();
        $user_info = $s['user_info'];
        $is_company = ($user_info['user_type'] == 'company' || $user_info['user_type'] == 'super_user');

        if (!$is_company && !in_array('kurir1', staff_role_resource()) && !in_array('hr_kurir', staff_role_resource())) {
            $session->setFlashdata('unauthorized_module', 'Anda tidak punya akses ke halaman ini.');
            return redirect()->to(site_url('erp/dashboard'));
        }

        $SystemModel = new \App\Models\SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first() ?? [];

        $data = [
            'title'       => 'Pengantaran Kurir | ' . ($xin_system['application_name'] ?? 'HRIS'),
            'path_url'    => 'kurir_list',
            'breadcrumbs' => 'Laporan Pengantaran Kurir',
            'user_id'     => $s['user_id'],
            'user_info'   => $user_info,
            'xin_system'  => $xin_system,
            'is_company'  => $is_company,
        ];

        $data['subview'] = view('erp/kurir/kurir_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ─── Pastikan tabel ci_kurir_delivery_logs ada ───────────────────────────
    private function ensureLogTable()
    {
        $db = \Config\Database::connect();
        try {
            $db->query("CREATE TABLE IF NOT EXISTS ci_kurir_delivery_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                rental_id INT NOT NULL,
                kurir_id INT NOT NULL,
                tipe_aktivitas ENUM('pengantaran', 'penjemputan') NOT NULL,
                ongkir INT NOT NULL DEFAULT 0,
                barcode VARCHAR(100) NULL,
                tanggal DATE NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_rental (rental_id),
                INDEX idx_kurir (kurir_id),
                INDEX idx_tanggal (tanggal),
                INDEX idx_tipe (tipe_aktivitas)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // Jika tabel masih kosong, sinkronkan data rental terdahulu yang memiliki kurir_id & biaya_kirim > 0
            $countLogs = $db->table('ci_kurir_delivery_logs')->countAllResults();
            if ($countLogs === 0) {
                $oldRentals = $db->table('ci_rentals')
                    ->where('kurir_id IS NOT NULL')
                    ->where('kurir_id >', 0)
                    ->where('biaya_kirim >', 0)
                    ->get()->getResultArray();
                foreach ($oldRentals as $or) {
                    $tgl = !empty($or['tanggal_kirim']) ? $or['tanggal_kirim'] : (!empty($or['invoice_date']) ? $or['invoice_date'] : date('Y-m-d'));
                    $db->table('ci_kurir_delivery_logs')->insert([
                        'rental_id'      => (int)$or['rental_id'],
                        'kurir_id'       => (int)$or['kurir_id'],
                        'tipe_aktivitas' => 'pengantaran',
                        'ongkir'         => 25000,
                        'barcode'        => $or['barcode'] ?? null,
                        'tanggal'        => $tgl,
                        'created_at'     => !empty($or['created_at']) ? $or['created_at'] : date('Y-m-d H:i:s'),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Kurir ensureLogTable error: ' . $e->getMessage());
        }
    }

    // ─── DataTables AJAX ──────────────────────────────────────────────────────
    public function list()
    {
        $this->ensureLogTable();
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['data' => [], 'recordsTotal' => 0, 'recordsFiltered' => 0]);

        $db     = \Config\Database::connect();
        /** @var \CodeIgniter\HTTP\IncomingRequest $req */
        $req    = $this->request;
        $draw   = (int)($req->getGet('draw') ?? 1);
        $start  = (int)($req->getGet('start') ?? 0);
        $length = (int)($req->getGet('length') ?? 25);
        $search = trim($req->getGet('search')['value'] ?? '');

        $bulan    = $req->getGet('bulan');
        $dateFrom = $req->getGet('date_from') ?? '';
        $dateTo   = $req->getGet('date_to') ?? '';
        $kurirId  = (int)($req->getGet('kurir_id') ?? 0);

        if (!empty($bulan)) {
            if ($bulan === 'all') {
                $dateFrom = '';
                $dateTo   = '';
            } else if (preg_match('/^\d{4}-\d{2}$/', $bulan)) {
                $dateFrom = $bulan . '-01';
                $dateTo   = date('Y-m-t', strtotime($dateFrom));
            }
        } else if (empty($dateFrom) && empty($dateTo)) {
            $dateFrom = date('Y-m-01');
            $dateTo   = date('Y-m-t');
        }

        // Staff/kurir biasa cuma boleh lihat pengantaran miliknya sendiri
        $is_company_list = ($s['user_info']['user_type'] == 'company' || $s['user_info']['user_type'] == 'super_user');
        if (!$is_company_list) {
            $kurirId = (int)$s['user_id'];
        }

        // Query utama dari ci_kurir_delivery_logs
        $qb = $db->table('ci_kurir_delivery_logs kdl')
            ->select("
                kdl.id AS log_id,
                kdl.rental_id,
                kdl.kurir_id,
                kdl.tipe_aktivitas,
                kdl.ongkir,
                kdl.barcode AS unit_barcode,
                kdl.tanggal AS tanggal_log,
                kdl.created_at AS waktu_scan,
                r.invoice_number,
                r.nama_pribadi,
                r.nama_perusahaan,
                r.whatsapp,
                r.invoice_date,
                r.invoice_due_date,
                r.lama_sewa,
                r.tipe_pengiriman,
                r.status AS rental_status,
                r.kabupaten_current,
                r.kecamatan_current,
                r.provinsi_current,
                r.desa_current,
                r.domisili,
                CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,'')) AS nama_kurir,
                COALESCE(u.first_name, 'Kurir') AS kurir_first_name
            ")
            ->join('ci_rentals r', 'r.rental_id = kdl.rental_id', 'left')
            ->join('ci_erp_users u', 'u.user_id = kdl.kurir_id', 'left');

        if (!empty($dateFrom)) $qb->where('kdl.tanggal >=', $dateFrom);
        if (!empty($dateTo))   $qb->where('kdl.tanggal <=', $dateTo);
        if ($kurirId > 0)      $qb->where('kdl.kurir_id', $kurirId);

        if (!empty($search)) {
            $qb->groupStart()
               ->like('r.nama_pribadi', $search)
               ->orLike('r.nama_perusahaan', $search)
               ->orLike('r.invoice_number', $search)
               ->orLike('kdl.barcode', $search)
               ->orLike('kdl.tipe_aktivitas', $search)
               ->orLike('r.kabupaten_current', $search)
               ->orLike('r.provinsi_current', $search)
               ->orLike('u.first_name', $search)
               ->orLike('u.last_name', $search)
               ->groupEnd();
        }

        $total = (clone $qb)->countAllResults(false);
        $rows  = $qb->orderBy('kdl.tanggal', 'DESC')->orderBy('kdl.id', 'DESC')->limit($length, $start)->get()->getResultArray();

        $data = [];
        foreach ($rows as $i => $r) {
            $clientName = trim($r['nama_pribadi'] ?: ($r['nama_perusahaan'] ?: '-'));
            $alamat = implode(', ', array_filter([
                $r['domisili'],
                $r['desa_current'],
                $r['kecamatan_current'],
                $r['kabupaten_current'],
                $r['provinsi_current'],
            ]));
            if (!$alamat) $alamat = '<em class="text-muted">—</em>';

            $kurirLabel = trim($r['nama_kurir']) ?: ('Kurir #' . $r['kurir_id']);
            $kurirBadge = '<span class="badge badge-light-primary font-weight-bold"><i class="feather icon-truck mr-1"></i>' . esc($kurirLabel) . '</span>';

            $tipeAktivitas = strtolower($r['tipe_aktivitas'] ?? '');
            if ($tipeAktivitas === 'penjemputan') {
                $tipeBadge = '<span class="badge badge-light-warning font-weight-bold"><i class="feather icon-corner-down-left mr-1"></i>Penjemputan (25rb)</span>';
            } else {
                $tipeBadge = '<span class="badge badge-light-success font-weight-bold"><i class="feather icon-arrow-up-right mr-1"></i>Pengantaran (25rb)</span>';
            }

            $statusBadge = match(strtolower($r['rental_status'] ?? '')) {
                'active', 'aktif', 'confirmed' => '<span class="badge badge-light-primary">Aktif</span>',
                'completed', 'selesai'         => '<span class="badge badge-light-success">Selesai</span>',
                'new', 'baru'                  => '<span class="badge badge-light-info">Baru</span>',
                'cancelled'                    => '<span class="badge badge-light-danger">Dibatalkan</span>',
                default                        => '<span class="badge badge-light-secondary">' . esc($r['rental_status']) . '</span>',
            };

            $formattedDate = !empty($r['tanggal_log']) ? date('d/m/Y', strtotime($r['tanggal_log'])) : '-';
            $waktuScan     = !empty($r['waktu_scan']) ? date('H:i', strtotime($r['waktu_scan'])) : '';

            $data[] = [
                $start + $i + 1,
                '<div>
                    <div class="font-weight-bold text-dark">' . esc($clientName) . '</div>
                    <small class="text-muted">' . esc($r['invoice_number'] ?: ('Rental #' . $r['rental_id'])) . '</small>' .
                    (!empty($r['unit_barcode']) ? ('<br><span class="badge badge-light-secondary font-weight-normal" style="font-size:10px;">' . esc($r['unit_barcode']) . '</span>') : '') . '
                </div>',
                '<div class="text-center"><small class="font-weight-bold">' . esc($formattedDate) . '</small>' . ($waktuScan ? ('<br><small class="text-muted">' . esc($waktuScan) . ' WIB</small>') : '') . '</div>',
                $kurirBadge,
                '<div class="alamat-cell" style="max-width:240px;font-size:12px;">' . $alamat . '</div>',
                '<span class="font-weight-bold text-primary">Rp ' . number_format((int)$r['ongkir'], 0, ',', '.') . '</span>',
                $tipeBadge,
                $statusBadge,
            ];
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $total,
            'data'            => $data,
        ]);
    }

    // ─── Stats Card AJAX ──────────────────────────────────────────────────────
    public function stats()
    {
        $this->ensureLogTable();
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON([]);

        $db       = \Config\Database::connect();
        /** @var \CodeIgniter\HTTP\IncomingRequest $req */
        $req      = $this->request;
        $bulan    = $req->getGet('bulan');
        $dateFrom = $req->getGet('date_from') ?? '';
        $dateTo   = $req->getGet('date_to') ?? '';
        $kurirId  = (int)($req->getGet('kurir_id') ?? 0);

        if (!empty($bulan)) {
            if ($bulan === 'all') {
                $dateFrom = '';
                $dateTo   = '';
            } else if (preg_match('/^\d{4}-\d{2}$/', $bulan)) {
                $dateFrom = $bulan . '-01';
                $dateTo   = date('Y-m-t', strtotime($dateFrom));
            }
        } else if (empty($dateFrom) && empty($dateTo)) {
            $dateFrom = date('Y-m-01');
            $dateTo   = date('Y-m-t');
        }

        // Staff/kurir biasa cuma boleh lihat statistik miliknya sendiri
        $is_company_stats = ($s['user_info']['user_type'] == 'company' || $s['user_info']['user_type'] == 'super_user');
        if (!$is_company_stats) {
            $kurirId = (int)$s['user_id'];
        }

        $qb = $db->table('ci_kurir_delivery_logs kdl')
            ->join('ci_rentals r', 'r.rental_id = kdl.rental_id', 'left');
        if (!empty($dateFrom)) $qb->where('kdl.tanggal >=', $dateFrom);
        if (!empty($dateTo))   $qb->where('kdl.tanggal <=', $dateTo);
        if ($kurirId > 0) $qb->where('kdl.kurir_id', $kurirId);

        $rows = (clone $qb)->select('kdl.ongkir, kdl.kurir_id, kdl.rental_id, kdl.tipe_aktivitas, r.status AS rental_status')->get()->getResultArray();

        $totalOngkir   = array_sum(array_column($rows, 'ongkir'));
        $totalAntar    = count($rows);
        $totalSelesai  = count(array_filter($rows, fn($r) => strtolower($r['tipe_aktivitas'] ?? '') === 'penjemputan' || strtolower($r['rental_status'] ?? '') === 'completed'));
        $totalKurir    = count(array_unique(array_filter(array_column($rows, 'kurir_id'))));

        // Per kurir breakdown
        $kurirStats = [];
        $qbKurir = $db->table('ci_kurir_delivery_logs kdl')
            ->select("CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,'')) AS nama_kurir, SUM(kdl.ongkir) AS total_ongkir, COUNT(*) AS total_antar")
            ->join('ci_erp_users u', 'u.user_id = kdl.kurir_id', 'left');
        if (!empty($dateFrom)) $qbKurir->where('kdl.tanggal >=', $dateFrom);
        if (!empty($dateTo))   $qbKurir->where('kdl.tanggal <=', $dateTo);
        $qbKurir->groupBy('kdl.kurir_id')
            ->orderBy('total_ongkir', 'DESC');
        if ($kurirId > 0) $qbKurir->where('kdl.kurir_id', $kurirId);
        $kurirStats = $qbKurir->get()->getResultArray();

        // Tren harian (untuk chart)
        $qbChart = $db->table('ci_kurir_delivery_logs kdl')
            ->select("kdl.tanggal AS tgl, SUM(kdl.ongkir) AS total");
        if (!empty($dateFrom)) $qbChart->where('kdl.tanggal >=', $dateFrom);
        if (!empty($dateTo))   $qbChart->where('kdl.tanggal <=', $dateTo);
        $qbChart->groupBy('kdl.tanggal')
            ->orderBy('tgl', 'ASC');
        if ($kurirId > 0) $qbChart->where('kdl.kurir_id', $kurirId);
        $chartData = $qbChart->get()->getResultArray();

        return $this->response->setJSON([
            'total_ongkir'  => $totalOngkir,
            'total_antar'   => $totalAntar,
            'total_selesai' => $totalSelesai,
            'total_kurir'   => $totalKurir,
            'kurir_stats'   => $kurirStats,
            'chart_labels'  => array_column($chartData, 'tgl'),
            'chart_data'    => array_map('intval', array_column($chartData, 'total')),
        ]);
    }

    // ─── Daftar kurir (untuk dropdown filter) ─────────────────────────────────
    public function kurir_list()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON([]);

        $db = \Config\Database::connect();
        $rows = $db->query("
            SELECT DISTINCT u.user_id,
                   CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,'')) AS nama
            FROM ci_erp_users u
            LEFT JOIN ci_erp_users_details ud ON ud.user_id = u.user_id
            LEFT JOIN ci_designations d ON d.designation_id = ud.designation_id
            WHERE UPPER(d.designation_name) LIKE '%COURIER%'
               OR UPPER(d.designation_name) LIKE '%KURIR%'
               OR UPPER(d.designation_name) LIKE '%DRIVER%'
               OR u.user_id = 184
               OR u.user_id IN (SELECT DISTINCT kurir_id FROM ci_kurir_delivery_logs)
            ORDER BY nama ASC
        ")->getResultArray();

        return $this->response->setJSON($rows);
    }

    private function isSuperAdmin($user_info): bool
    {
        $ut = strtolower($user_info['user_type'] ?? '');
        return in_array($ut, ['company', 'super_user', 'superadmin', 'super_admin'], true);
    }

    // ─── Halaman Live Tracking & Rute Kurir (KHUSUS SUPER ADMIN) ──────────────
    public function tracking()
    {
        $s = $this->getSession();
        if (!$s) return redirect()->to(site_url('erp/login'));

        if (!$this->isSuperAdmin($s['user_info'])) {
            $s['session']->setFlashdata('unauthorized_module', 'Fitur Tracking Kurir hanya untuk Super Admin.');
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new \App\Models\SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first() ?? [];

        $svc = new \App\Libraries\KurirTrackingService();
        $data = [
            'title'       => 'Tracking Kurir | ' . ($xin_system['application_name'] ?? 'HRIS'),
            'path_url'    => 'kurir_tracking',
            'breadcrumbs' => 'Live Tracking & Rute Kurir',
            'user_id'     => $s['user_id'],
            'user_info'   => $s['user_info'],
            'xin_system'  => $xin_system,
            'rentals'     => $svc->getDispatchableRentals(0),
        ];

        $data['subview'] = view('erp/kurir/kurir_tracking', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ─── API JSON: Posisi Live & Daftar Trip Hari Ini (KHUSUS SUPER ADMIN) ───
    public function tracking_live()
    {
        $s = $this->getSession();
        if (!$s || !$this->isSuperAdmin($s['user_info'])) {
            return $this->response->setStatusCode(403)->setJSON(['status' => false, 'message' => 'Forbidden']);
        }

        $db = \Config\Database::connect();
        $date = $this->request->getGet('date') ?: date('Y-m-d');

        $trips = $db->table('ci_kurir_trip_sessions ts')
            ->select("ts.*, CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,'')) AS nama_kurir, r.invoice_number, r.nama_pribadi, r.nama_perusahaan")
            ->join('ci_erp_users u', 'u.user_id = ts.kurir_id', 'left')
            ->join('ci_rentals r', 'r.rental_id = ts.rental_id', 'left')
            ->groupStart()
                ->where('ts.status', 'active')
                ->orWhere('DATE(ts.started_at)', $date)
            ->groupEnd()
            ->orderBy("FIELD(ts.status, 'active', 'completed', 'cancelled')", '', false)
            ->orderBy('ts.id', 'DESC')
            ->limit(100)
            ->get()->getResultArray();

        foreach ($trips as &$t) {
            $t['nama_kurir'] = trim($t['nama_kurir'] ?? '') ?: ('Kurir #' . $t['kurir_id']);
            $t['client_name'] = trim(($t['nama_pribadi'] ?? '') ?: ($t['nama_perusahaan'] ?? ''));
            $t['tracking_url'] = site_url('track/' . $t['public_token']);
            $t['last_lat'] = $t['last_lat'] !== null ? (float)$t['last_lat'] : null;
            $t['last_lng'] = $t['last_lng'] !== null ? (float)$t['last_lng'] : null;
        }

        return $this->response->setJSON([
            'status' => true,
            'date'   => $date,
            'trips'  => $trips,
        ]);
    }

    // ─── API JSON: Riwayat Rute Koordinat Kurir (KHUSUS SUPER ADMIN) ──────────
    public function tracking_route()
    {
        $s = $this->getSession();
        if (!$s || !$this->isSuperAdmin($s['user_info'])) {
            return $this->response->setStatusCode(403)->setJSON(['status' => false, 'message' => 'Forbidden']);
        }

        $db = \Config\Database::connect();
        $tripId  = (int)($this->request->getGet('trip_id') ?? 0);
        $kurirId = (int)($this->request->getGet('kurir_id') ?? 0);
        $date    = $this->request->getGet('date') ?: date('Y-m-d');

        $qb = $db->table('ci_kurir_location_logs l')
            ->select('l.id, l.trip_id, l.kurir_id, l.lat, l.lng, l.accuracy, l.speed, l.battery_level, l.recorded_at');

        if ($tripId > 0) {
            $qb->where('l.trip_id', $tripId);
        } elseif ($kurirId > 0) {
            $qb->where('l.kurir_id', $kurirId)
               ->where('DATE(l.recorded_at)', $date);
        } else {
            return $this->response->setJSON(['status' => true, 'points' => [], 'distance_km' => 0]);
        }

        $points = $qb->orderBy('l.recorded_at', 'ASC')->orderBy('l.id', 'ASC')->limit(2000)->get()->getResultArray();

        $distanceMeters = 0.0;
        $prev = null;
        foreach ($points as &$p) {
            $p['lat'] = (float)$p['lat'];
            $p['lng'] = (float)$p['lng'];
            if ($prev !== null) {
                $distanceMeters += \App\Libraries\KurirTrackingService::distanceMeters($prev['lat'], $prev['lng'], $p['lat'], $p['lng']);
            }
            $prev = $p;
        }

        return $this->response->setJSON([
            'status'      => true,
            'points'      => $points,
            'distance_km' => round($distanceMeters / 1000, 2),
        ]);
    }

    // ─── API POST: Super Admin buat/ambil link tracking untuk rental ──────────
    public function create_trip_link()
    {
        $s = $this->getSession();
        if (!$s || !$this->isSuperAdmin($s['user_info'])) {
            return $this->response->setStatusCode(403)->setJSON(['status' => false, 'message' => 'Forbidden']);
        }

        $rentalId = (int)($this->request->getPost('rental_id') ?? 0);
        $kurirId  = (int)($this->request->getPost('kurir_id') ?? 0);
        $tipe     = strtolower(trim($this->request->getPost('tipe_aktivitas') ?? 'pengantaran'));

        if ($kurirId <= 0) {
            return $this->response->setStatusCode(400)->setJSON(['status' => false, 'message' => 'Pilih kurir terlebih dahulu']);
        }

        $svc = new \App\Libraries\KurirTrackingService();
        $trip = $svc->startTrip($kurirId, $rentalId, $tipe, null, null, null, 'Dibuat oleh Super Admin');

        return $this->response->setJSON([
            'status'       => true,
            'trip_id'      => (int)$trip['id'],
            'public_token' => $trip['public_token'],
            'tracking_url' => site_url('track/' . $trip['public_token']),
        ]);
    }

    // ─── Mode Kurir Web HP (Bisa dipakai langsung dari browser HP kurir) ────
    public function driver()
    {
        $s = $this->getSession();
        if (!$s) return redirect()->to(site_url('erp/login'));

        $db = \Config\Database::connect();
        $kurirId = (int)$s['user_id'];
        $activeTrip = $db->table('ci_kurir_trip_sessions ts')
            ->select('ts.*, r.invoice_number, r.nama_pribadi, r.nama_perusahaan')
            ->join('ci_rentals r', 'r.rental_id = ts.rental_id', 'left')
            ->where('ts.kurir_id', $kurirId)
            ->where('ts.status', 'active')
            ->orderBy('ts.id', 'DESC')
            ->get()->getRowArray();

        $svc = new \App\Libraries\KurirTrackingService();
        return view('erp/kurir/kurir_driver', [
            'user_info'   => $s['user_info'],
            'active_trip' => $activeTrip,
            'rentals'     => $svc->getDispatchableRentals($kurirId),
        ]);
    }

    public function driver_start()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setStatusCode(401)->setJSON(['status' => false]);

        $rentalId = (int)($this->request->getPost('rental_id') ?? 0);
        $tipe     = strtolower(trim($this->request->getPost('tipe_aktivitas') ?? 'pengantaran'));
        $lat      = $this->request->getPost('lat') !== null && $this->request->getPost('lat') !== '' ? (float)$this->request->getPost('lat') : null;
        $lng      = $this->request->getPost('lng') !== null && $this->request->getPost('lng') !== '' ? (float)$this->request->getPost('lng') : null;
        $acc      = $this->request->getPost('accuracy') !== null && $this->request->getPost('accuracy') !== '' ? (float)$this->request->getPost('accuracy') : null;

        $svc = new \App\Libraries\KurirTrackingService();
        $trip = $svc->startTrip((int)$s['user_id'], $rentalId, $tipe, $lat, $lng, $acc);

        return $this->response->setJSON([
            'status'       => true,
            'trip_id'      => (int)$trip['id'],
            'public_token' => $trip['public_token'],
            'tracking_url' => site_url('track/' . $trip['public_token']),
        ]);
    }

    public function driver_ping()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setStatusCode(401)->setJSON(['status' => false]);

        $tripId = (int)($this->request->getPost('trip_id') ?? 0);
        $lat    = $this->request->getPost('lat');
        $lng    = $this->request->getPost('lng');
        if ($lat === null || $lng === null) {
            return $this->response->setStatusCode(400)->setJSON(['status' => false, 'message' => 'Missing coordinates']);
        }

        $acc   = $this->request->getPost('accuracy') !== null ? (float)$this->request->getPost('accuracy') : null;
        $speed = $this->request->getPost('speed') !== null ? (float)$this->request->getPost('speed') : null;

        $svc = new \App\Libraries\KurirTrackingService();
        $trip = $svc->recordPing($tripId, (int)$s['user_id'], (float)$lat, (float)$lng, $acc, $speed);

        return $this->response->setJSON([
            'status'       => true,
            'trip_id'      => (int)$trip['id'],
            'tracking_url' => site_url('track/' . $trip['public_token']),
        ]);
    }

    public function driver_end()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setStatusCode(401)->setJSON(['status' => false]);

        $tripId = (int)($this->request->getPost('trip_id') ?? 0);
        $lat    = $this->request->getPost('lat') !== null && $this->request->getPost('lat') !== '' ? (float)$this->request->getPost('lat') : null;
        $lng    = $this->request->getPost('lng') !== null && $this->request->getPost('lng') !== '' ? (float)$this->request->getPost('lng') : null;

        $svc = new \App\Libraries\KurirTrackingService();
        $closed = $svc->endTrip((int)$s['user_id'], $tripId, $lat, $lng);

        return $this->response->setJSON(['status' => true, 'closed' => $closed]);
    }
}
