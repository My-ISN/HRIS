<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;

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

    // ─── DataTables AJAX ──────────────────────────────────────────────────────
    public function list()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['data' => [], 'recordsTotal' => 0, 'recordsFiltered' => 0]);

        $db     = \Config\Database::connect();
        $req    = $this->request;
        $draw   = (int)($req->getGet('draw') ?? 1);
        $start  = (int)($req->getGet('start') ?? 0);
        $length = (int)($req->getGet('length') ?? 25);
        $search = trim($req->getGet('search')['value'] ?? '');

        $dateFrom = $req->getGet('date_from') ?? '';
        $dateTo   = $req->getGet('date_to') ?? '';
        $kurirId  = (int)($req->getGet('kurir_id') ?? 0);

        // Staff/kurir biasa cuma boleh lihat pengantaran miliknya sendiri —
        // paksa filter ke user_id sendiri, abaikan parameter kurir_id dari URL
        // (supaya tidak bisa diakali lewat manipulasi query string).
        $is_company_list = ($s['user_info']['user_type'] == 'company' || $s['user_info']['user_type'] == 'super_user');
        if (!$is_company_list) {
            $kurirId = (int)$s['user_id'];
        }

        // Query utama: satu baris per pengantaran (rental yang punya biaya kirim > 0)
        $qb = $db->table('ci_rentals r')
            ->select("
                r.rental_id,
                r.invoice_number,
                r.nama_pribadi,
                r.whatsapp,
                r.invoice_date,
                r.invoice_due_date,
                r.lama_sewa,
                r.biaya_kirim,
                r.tipe_pengiriman,
                r.status,
                r.kurir_id,
                r.kabupaten_current,
                r.kecamatan_current,
                r.provinsi_current,
                r.desa_current,
                r.domisili,
                CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,'')) AS nama_kurir,
                COALESCE(u.first_name, 'Belum Ditugaskan') AS kurir_first_name
            ")
            ->join('ci_erp_users u', 'u.user_id = r.kurir_id', 'left')
            ->where('r.biaya_kirim >', 0);

        if (!empty($dateFrom)) $qb->where('r.invoice_date >=', $dateFrom);
        if (!empty($dateTo))   $qb->where('r.invoice_date <=', $dateTo);
        if ($kurirId > 0)      $qb->where('r.kurir_id', $kurirId);

        if (!empty($search)) {
            $qb->groupStart()
               ->like('r.nama_pribadi', $search)
               ->orLike('r.invoice_number', $search)
               ->orLike('r.tipe_pengiriman', $search)
               ->orLike('r.kabupaten_current', $search)
               ->orLike('r.provinsi_current', $search)
               ->orLike('u.first_name', $search)
               ->groupEnd();
        }

        $total      = (clone $qb)->countAllResults(false);
        $rows       = $qb->orderBy('r.invoice_date', 'DESC')->limit($length, $start)->get()->getResultArray();

        $data = [];
        foreach ($rows as $i => $r) {
            $alamat = implode(', ', array_filter([
                $r['domisili'],
                $r['desa_current'],
                $r['kecamatan_current'],
                $r['kabupaten_current'],
                $r['provinsi_current'],
            ]));
            if (!$alamat) $alamat = '<em class="text-muted">—</em>';

            $kurirLabel = trim($r['nama_kurir']) ?: 'Belum Ditugaskan';
            $kurirBadge = trim($r['nama_kurir'])
                ? '<span class="badge badge-light-success font-weight-bold"><i class="feather icon-truck mr-1"></i>' . esc($kurirLabel) . '</span>'
                : '<span class="badge badge-light-secondary">Belum Ditugaskan</span>';

            $statusBadge = match(strtolower($r['status'] ?? '')) {
                'active'    => '<span class="badge badge-light-primary">Aktif</span>',
                'completed' => '<span class="badge badge-light-success">Selesai</span>',
                'new'       => '<span class="badge badge-light-info">Baru</span>',
                'cancelled' => '<span class="badge badge-light-danger">Dibatalkan</span>',
                default     => '<span class="badge badge-light-secondary">' . esc($r['status']) . '</span>',
            };

            $data[] = [
                $start + $i + 1,
                '<div>
                    <div class="font-weight-bold text-dark">' . esc($r['nama_pribadi']) . '</div>
                    <small class="text-muted">' . esc($r['invoice_number']) . '</small>
                </div>',
                '<small>' . esc($r['invoice_date']) . '</small><br><small class="text-muted">' . (int)$r['lama_sewa'] . ' hari</small>',
                $kurirBadge,
                '<div style="max-width:200px;font-size:12px;">' . $alamat . '</div>',
                '<span class="font-weight-bold text-primary">Rp ' . number_format((int)$r['biaya_kirim'], 0, ',', '.') . '</span>',
                esc($r['tipe_pengiriman'] ?: '—'),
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
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON([]);

        $db       = \Config\Database::connect();
        $req      = $this->request;
        $dateFrom = $req->getGet('date_from') ?? date('Y-m-01');
        $dateTo   = $req->getGet('date_to') ?? date('Y-m-d');
        $kurirId  = (int)($req->getGet('kurir_id') ?? 0);

        // Staff/kurir biasa cuma boleh lihat statistik miliknya sendiri
        $is_company_stats = ($s['user_info']['user_type'] == 'company' || $s['user_info']['user_type'] == 'super_user');
        if (!$is_company_stats) {
            $kurirId = (int)$s['user_id'];
        }

        $qb = $db->table('ci_rentals r')
            ->where('r.biaya_kirim >', 0)
            ->where('r.invoice_date >=', $dateFrom)
            ->where('r.invoice_date <=', $dateTo);
        if ($kurirId > 0) $qb->where('r.kurir_id', $kurirId);

        $rows = (clone $qb)->select('r.biaya_kirim, r.kurir_id, r.rental_id, r.status')->get()->getResultArray();

        $totalOngkir   = array_sum(array_column($rows, 'biaya_kirim'));
        $totalAntar    = count($rows);
        $totalSelesai  = count(array_filter($rows, fn($r) => strtolower($r['status']) === 'completed'));
        $totalKurir    = count(array_unique(array_filter(array_column($rows, 'kurir_id'))));

        // Per kurir breakdown
        $kurirStats = [];
        $qbKurir = $db->table('ci_rentals r')
            ->select("CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,'')) AS nama_kurir, SUM(r.biaya_kirim) AS total_ongkir, COUNT(*) AS total_antar")
            ->join('ci_erp_users u', 'u.user_id = r.kurir_id', 'left')
            ->where('r.biaya_kirim >', 0)
            ->where('r.invoice_date >=', $dateFrom)
            ->where('r.invoice_date <=', $dateTo)
            ->groupBy('r.kurir_id')
            ->orderBy('total_ongkir', 'DESC');
        if ($kurirId > 0) $qbKurir->where('r.kurir_id', $kurirId);
        $kurirStats = $qbKurir->get()->getResultArray();

        // Tren harian (untuk chart)
        $qbChart = $db->table('ci_rentals r')
            ->select("DATE(r.invoice_date) AS tgl, SUM(r.biaya_kirim) AS total")
            ->where('r.biaya_kirim >', 0)
            ->where('r.invoice_date >=', $dateFrom)
            ->where('r.invoice_date <=', $dateTo)
            ->groupBy('DATE(r.invoice_date)')
            ->orderBy('tgl', 'ASC');
        if ($kurirId > 0) $qbChart->where('r.kurir_id', $kurirId);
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
            FROM ci_rentals r
            JOIN ci_erp_users u ON u.user_id = r.kurir_id
            WHERE r.kurir_id IS NOT NULL AND r.biaya_kirim > 0
            ORDER BY nama ASC
        ")->getResultArray();

        return $this->response->setJSON($rows);
    }
}
