<?php

namespace App\Controllers\Mobile;

class KurirController extends BaseMobileController
{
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
        } catch (\Throwable $e) {
            log_message('error', 'Mobile Kurir ensureLogTable error: ' . $e->getMessage());
        }
    }

    /**
     * Endpoint API: /mobileapi/get_kurir_reports
     * Mengambil statistik kurir dan riwayat pengantaran/penjemputan untuk aplikasi Android My-ISN.
     */
    public function get_kurir_reports()
    {
        $this->ensureLogTable();
        $db = \Config\Database::connect();

        $userId = (int)($this->request->getGet('user_id') ?? $this->request->getPost('user_id') ?? 0);
        if ($userId <= 0) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        // Ambil info user
        $user = $db->table('ci_erp_users')->where('user_id', $userId)->get()->getRowArray();
        if (!$user) {
            return $this->respond(['status' => false, 'message' => 'User not found'], 404);
        }

        // Cek hak akses admin/company
        $userType = strtolower($user['user_type'] ?? '');
        $isAdmin = in_array($userType, ['company', 'super_user', 'superadmin']) || $userId === 152; // 152 = Pak Ridwan Owner

        $dateFrom = $this->request->getGet('date_from') ?? date('Y-m-01');
        $dateTo   = $this->request->getGet('date_to') ?? date('Y-m-d');
        $kurirId  = (int)($this->request->getGet('kurir_id') ?? 0);
        $tipe     = strtolower(trim($this->request->getGet('tipe_aktivitas') ?? ''));
        $search   = trim($this->request->getGet('search') ?? '');

        // Jika bukan admin, hanya bisa melihat pengantaran miliknya sendiri
        if (!$isAdmin) {
            $kurirId = $userId;
        }

        // 1. STATS QUERY
        $qbStats = $db->table('ci_kurir_delivery_logs kdl')
            ->join('ci_rentals r', 'r.rental_id = kdl.rental_id', 'left')
            ->where('kdl.tanggal >=', $dateFrom)
            ->where('kdl.tanggal <=', $dateTo);
        if ($kurirId > 0) {
            $qbStats->where('kdl.kurir_id', $kurirId);
        }

        $allRows = (clone $qbStats)->select('kdl.ongkir, kdl.kurir_id, kdl.tipe_aktivitas, r.status AS rental_status')->get()->getResultArray();

        $totalOngkir = 0;
        $totalAntar = 0;
        $totalJemput = 0;
        $totalSelesai = 0;
        $uniqueKurir = [];

        foreach ($allRows as $row) {
            $totalOngkir += (int)($row['ongkir'] ?? 0);
            $act = strtolower($row['tipe_aktivitas'] ?? '');
            if ($act === 'pengantaran') {
                $totalAntar++;
            } elseif ($act === 'penjemputan') {
                $totalJemput++;
            }
            if ($act === 'penjemputan' || strtolower($row['rental_status'] ?? '') === 'completed') {
                $totalSelesai++;
            }
            if (!empty($row['kurir_id'])) {
                $uniqueKurir[$row['kurir_id']] = true;
            }
        }

        // 2. LOGS QUERY
        $qbLogs = $db->table('ci_kurir_delivery_logs kdl')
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
                r.status AS rental_status,
                r.kabupaten_current,
                r.kecamatan_current,
                r.provinsi_current,
                r.desa_current,
                r.domisili,
                CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,'')) AS nama_kurir
            ")
            ->join('ci_rentals r', 'r.rental_id = kdl.rental_id', 'left')
            ->join('ci_erp_users u', 'u.user_id = kdl.kurir_id', 'left')
            ->where('kdl.tanggal >=', $dateFrom)
            ->where('kdl.tanggal <=', $dateTo);

        if ($kurirId > 0) {
            $qbLogs->where('kdl.kurir_id', $kurirId);
        }
        if (!empty($tipe) && in_array($tipe, ['pengantaran', 'penjemputan'])) {
            $qbLogs->where('kdl.tipe_aktivitas', $tipe);
        }

        if (!empty($search)) {
            $qbLogs->groupStart()
                ->like('r.nama_pribadi', $search)
                ->orLike('r.nama_perusahaan', $search)
                ->orLike('r.invoice_number', $search)
                ->orLike('kdl.barcode', $search)
                ->orLike('r.kabupaten_current', $search)
                ->orLike('r.kecamatan_current', $search)
                ->orLike('r.domisili', $search)
                ->orLike('u.first_name', $search)
                ->orLike('u.last_name', $search)
                ->groupEnd();
        }

        $logsRaw = $qbLogs->orderBy('kdl.tanggal', 'DESC')
            ->orderBy('kdl.id', 'DESC')
            ->limit(100)
            ->get()->getResultArray();

        $logs = [];
        foreach ($logsRaw as $l) {
            $clientName = trim($l['nama_pribadi'] ?: ($l['nama_perusahaan'] ?: 'Pelanggan'));
            $alamatParts = array_filter([
                $l['domisili'],
                $l['desa_current'],
                $l['kecamatan_current'],
                $l['kabupaten_current'],
                $l['provinsi_current'],
            ]);
            $alamat = !empty($alamatParts) ? implode(', ', $alamatParts) : '-';

            $logs[] = [
                'id'             => (int)$l['log_id'],
                'rental_id'      => (int)$l['rental_id'],
                'kurir_id'       => (int)$l['kurir_id'],
                'nama_kurir'     => trim($l['nama_kurir']) ?: ('Kurir #' . $l['kurir_id']),
                'tipe_aktivitas' => strtolower($l['tipe_aktivitas'] ?? 'pengantaran'),
                'ongkir'         => (int)$l['ongkir'],
                'barcode'        => $l['unit_barcode'] ?? '',
                'tanggal'        => $l['tanggal_log'] ?? '',
                'waktu_scan'     => !empty($l['waktu_scan']) ? date('H:i', strtotime($l['waktu_scan'])) : '',
                'invoice_number' => $l['invoice_number'] ?: ('#' . $l['rental_id']),
                'client_name'    => $clientName,
                'whatsapp'       => $l['whatsapp'] ?? '',
                'rental_status'  => strtolower($l['rental_status'] ?? ''),
                'alamat'         => $alamat,
            ];
        }

        // 3. DAFTAR KURIR (Untuk filter jika admin)
        $kurirList = [];
        if ($isAdmin) {
            $kurirList = $db->query("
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
        }

        return $this->respond([
            'status' => true,
            'data'   => [
                'is_admin'   => $isAdmin,
                'user_id'    => $userId,
                'date_from'  => $dateFrom,
                'date_to'    => $dateTo,
                'stats'      => [
                    'total_ongkir'   => $totalOngkir,
                    'total_antar'    => $totalAntar,
                    'total_jemput'   => $totalJemput,
                    'total_selesai'  => $totalSelesai,
                    'total_kurir'    => count($uniqueKurir),
                ],
                'logs'       => $logs,
                'kurir_list' => $kurirList,
            ]
        ]);
    }

    /**
     * POST /mobileapi/kurir/start_trip
     */
    public function start_trip()
    {
        $userId = (int)($this->request->getPost('user_id') ?? $this->request->getJSON(true)['user_id'] ?? 0);
        if ($userId <= 0) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $input = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
        $rentalId = (int)($input['rental_id'] ?? 0);
        $tipe = strtolower(trim($input['tipe_aktivitas'] ?? 'pengantaran'));
        $lat = isset($input['lat']) && $input['lat'] !== '' ? (float)$input['lat'] : null;
        $lng = isset($input['lng']) && $input['lng'] !== '' ? (float)$input['lng'] : null;
        $acc = isset($input['accuracy']) && $input['accuracy'] !== '' ? (float)$input['accuracy'] : null;
        $notes = trim($input['notes'] ?? '') ?: null;

        $svc = new \App\Libraries\KurirTrackingService();
        $trip = $svc->startTrip($userId, $rentalId, $tipe, $lat, $lng, $acc, $notes);

        return $this->respond([
            'status' => true,
            'data'   => [
                'trip_id'      => (int)$trip['id'],
                'public_token' => $trip['public_token'],
                'tracking_url' => base_url('track/' . $trip['public_token']),
                'trip'         => $trip,
            ],
        ]);
    }

    /**
     * POST /mobileapi/kurir/ping_location
     */
    public function ping_location()
    {
        $input = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
        $userId = (int)($input['user_id'] ?? 0);
        $tripId = (int)($input['trip_id'] ?? 0);
        if ($userId <= 0 || !isset($input['lat']) || !isset($input['lng'])) {
            return $this->respond(['status' => false, 'message' => 'user_id, lat, dan lng wajib diisi'], 400);
        }

        $lat = (float)$input['lat'];
        $lng = (float)$input['lng'];
        $acc = isset($input['accuracy']) && $input['accuracy'] !== '' ? (float)$input['accuracy'] : null;
        $speed = isset($input['speed']) && $input['speed'] !== '' ? (float)$input['speed'] : null;
        $battery = isset($input['battery_level']) && $input['battery_level'] !== '' ? (int)$input['battery_level'] : null;

        $svc = new \App\Libraries\KurirTrackingService();
        $trip = $svc->recordPing($tripId, $userId, $lat, $lng, $acc, $speed, $battery);

        return $this->respond([
            'status' => true,
            'data'   => [
                'trip_id'      => (int)$trip['id'],
                'public_token' => $trip['public_token'],
                'tracking_url' => base_url('track/' . $trip['public_token']),
            ],
        ]);
    }

    /**
     * POST /mobileapi/kurir/end_trip
     */
    public function end_trip()
    {
        $input = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
        $userId = (int)($input['user_id'] ?? 0);
        $tripId = (int)($input['trip_id'] ?? 0);
        if ($userId <= 0) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $lat = isset($input['lat']) && $input['lat'] !== '' ? (float)$input['lat'] : null;
        $lng = isset($input['lng']) && $input['lng'] !== '' ? (float)$input['lng'] : null;

        $svc = new \App\Libraries\KurirTrackingService();
        $closed = $svc->endTrip($userId, $tripId, $lat, $lng);

        return $this->respond([
            'status'  => true,
            'closed'  => $closed,
            'message' => $closed ? 'Perjalanan selesai' : 'Tidak ada perjalanan aktif',
        ]);
    }

    /**
     * GET /mobileapi/kurir/active_trip
     */
    public function active_trip()
    {
        $userId = (int)($this->request->getGet('user_id') ?? 0);
        if ($userId <= 0) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        $db = \Config\Database::connect();
        $active = $db->table('ci_kurir_trip_sessions ts')
            ->select('ts.*, r.invoice_number, r.nama_pribadi, r.nama_perusahaan')
            ->join('ci_rentals r', 'r.rental_id = ts.rental_id', 'left')
            ->where('ts.kurir_id', $userId)
            ->where('ts.status', 'active')
            ->orderBy('ts.id', 'DESC')
            ->get()->getRowArray();

        if ($active) {
            $active['tracking_url'] = base_url('track/' . $active['public_token']);
        }

        $svc = new \App\Libraries\KurirTrackingService();
        $rentals = $svc->getDispatchableRentals($userId);

        return $this->respond([
            'status' => true,
            'data'   => [
                'active_trip'     => $active ?: null,
                'pending_rentals' => $rentals,
            ],
        ]);
    }
}
