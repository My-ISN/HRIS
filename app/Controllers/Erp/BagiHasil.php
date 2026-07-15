<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;

class BagiHasil extends BaseController
{
    // ─── Session helpers ────────────────────────────────────────────────────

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

    private function checkLogin()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        return null;
    }

    /** Check access: company always OK; staff needs resource key */
    private function hasAccess(array $s, string $resource): bool
    {
        if ($s['user_info']['user_type'] == 'company') return true;
        return $s['user_info']['user_type'] == 'staff' && in_array($resource, staff_role_resource());
    }

    // ─── Pages ──────────────────────────────────────────────────────────────

    public function index()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;
        $s = $this->getSession();
        if (!$this->hasAccess($s, 'bagihasil1')) {
            $s['session']->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Bagi Hasil Investor | ' . $xin_system['application_name'];
        $data['path_url']    = 'bagi_hasil';
        $data['breadcrumbs'] = 'Bagi Hasil Investor';
        $data['user_id']     = $s['user_id'];
        $data['user_info']   = $s['user_info'];
        $data['xin_system']  = $xin_system;
        $data['is_company']  = ($s['user_info']['user_type'] == 'company');

        $data['subview'] = view('erp/bagi_hasil/bagi_hasil_main', $data);
        return view('erp/layout/layout_main', $data);
    }

    // ─── Investor CRUD ───────────────────────────────────────────────────────

    public function investor_list()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil1')) {
            return $this->response->setJSON(['data' => []]);
        }
        $db   = \Config\Database::connect();
        $rows = $db->query("
            SELECT i.*,
                COALESCE((
                    SELECT SUM(CASE WHEN m.tipe IN ('setor','tambah') THEN m.jumlah ELSE -m.jumlah END)
                    FROM ci_investor_modal m WHERE m.investor_id = i.investor_id
                ),0) AS modal_aktif,
                (SELECT COUNT(*) FROM ci_investor_modal m WHERE m.investor_id = i.investor_id) AS jml_transaksi
            FROM ci_investor i
            ORDER BY i.created_at DESC
        ")->getResultArray();

        $is_co  = ($s['user_info']['user_type'] == 'company');
        $can_edit   = $is_co || in_array('bagihasil2', staff_role_resource());
        $can_delete = $is_co || in_array('bagihasil4', staff_role_resource());
        $can_modal  = $is_co || in_array('bagihasil2', staff_role_resource());

        $data = [];
        foreach ($rows as $r) {
            $badge = $r['status'] == 'aktif'
                ? '<span class="badge badge-light-success">Aktif</span>'
                : '<span class="badge badge-light-secondary">Nonaktif</span>';

            $actions = '<div class="d-flex" style="gap:4px;">';
            $actions .= '<button class="btn btn-sm btn-light-info btn-icon" onclick="showModalHistory(' . $r['investor_id'] . ',\'' . esc($r['nama']) . '\')" data-toggle="tooltip" title="Histori Modal"><i class="feather icon-clock"></i></button>';
            if ($can_modal) {
                $actions .= '<button class="btn btn-sm btn-light-success btn-icon" onclick="showAddModal(' . $r['investor_id'] . ',\'' . esc($r['nama']) . '\')" data-toggle="tooltip" title="Tambah Transaksi Modal"><i class="feather icon-dollar-sign"></i></button>';
            }
            if ($can_edit) {
                $actions .= '<button class="btn btn-sm btn-light-warning btn-icon" onclick="editInvestor(' . $r['investor_id'] . ')" data-toggle="tooltip" title="Edit"><i class="feather icon-edit"></i></button>';
            }
            if ($can_delete) {
                $actions .= '<button class="btn btn-sm btn-light-danger btn-icon" onclick="deleteInvestor(' . $r['investor_id'] . ')" data-toggle="tooltip" title="Hapus"><i class="feather icon-trash-2"></i></button>';
            }
            $actions .= '</div>';

            $data[] = [
                '<div><strong>' . esc($r['nama']) . '</strong><br><small class="text-muted">' . esc($r['no_hp'] ?? '') . '</small></div>',
                esc($r['email'] ?? '-'),
                'Rp ' . number_format((int)$r['modal_aktif'], 0, ',', '.'),
                (int)$r['jml_transaksi'] . ' transaksi',
                $badge,
                $actions,
            ];
        }
        return $this->response->setJSON(['data' => $data, 'csrf_hash' => csrf_hash()]);
    }

    public function investor_stats()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil1')) {
            return $this->response->setJSON([]);
        }
        $db = \Config\Database::connect();
        $total_investor = (int)$db->table('ci_investor')->where('status', 'aktif')->countAllResults();
        $total_modal    = (int)($db->query("
            SELECT COALESCE(SUM(CASE WHEN tipe IN ('setor','tambah') THEN jumlah ELSE -jumlah END),0) AS jml
            FROM ci_investor_modal
        ")->getRow()->jml ?? 0);
        $total_periode  = (int)$db->table('ci_bagi_hasil_periode')->countAllResults();
        $total_dibagikan = (int)($db->query("
            SELECT COALESCE(SUM(profit_bersih),0) AS jml FROM ci_bagi_hasil_periode WHERE status='closed'
        ")->getRow()->jml ?? 0);
        return $this->response->setJSON([
            'total_investor'  => $total_investor,
            'total_modal'     => $total_modal,
            'total_periode'   => $total_periode,
            'total_dibagikan' => $total_dibagikan,
        ]);
    }

    public function add_investor()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil2')) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }
        $nama = trim($this->request->getPost('nama'));
        if (empty($nama)) {
            return $this->response->setJSON(['error' => 'Nama investor wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        $db = \Config\Database::connect();
        $db->table('ci_investor')->insert([
            'nama'        => $nama,
            'no_hp'       => trim($this->request->getPost('no_hp') ?? ''),
            'email'       => trim($this->request->getPost('email') ?? ''),
            'alamat'      => trim($this->request->getPost('alamat') ?? ''),
            'keterangan'  => trim($this->request->getPost('keterangan') ?? ''),
            'status'      => 'aktif',
            'created_by'  => $s['user_id'],
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Investor berhasil ditambahkan.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function update_investor()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil2')) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }
        $id   = (int)$this->request->getPost('investor_id');
        $nama = trim($this->request->getPost('nama'));
        if (!$id || empty($nama)) {
            return $this->response->setJSON(['error' => 'Data tidak lengkap.', 'csrf_hash' => csrf_hash()]);
        }
        $db = \Config\Database::connect();
        $db->table('ci_investor')->where('investor_id', $id)->update([
            'nama'       => $nama,
            'no_hp'      => trim($this->request->getPost('no_hp') ?? ''),
            'email'      => trim($this->request->getPost('email') ?? ''),
            'alamat'     => trim($this->request->getPost('alamat') ?? ''),
            'keterangan' => trim($this->request->getPost('keterangan') ?? ''),
            'status'     => $this->request->getPost('status') ?? 'aktif',
        ]);
        return $this->response->setJSON(['result' => 'Investor berhasil diperbarui.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function delete_investor()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil4')) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }
        $id = (int)$this->request->getPost('investor_id');
        $db = \Config\Database::connect();
        // Cek apakah ada transaksi modal — jika ada, nonaktifkan saja
        $has_modal = $db->table('ci_investor_modal')->where('investor_id', $id)->countAllResults();
        if ($has_modal > 0) {
            $db->table('ci_investor')->where('investor_id', $id)->update(['status' => 'nonaktif']);
            return $this->response->setJSON(['result' => 'Investor dinonaktifkan (memiliki histori modal).', 'error' => '', 'csrf_hash' => csrf_hash()]);
        }
        $db->table('ci_investor')->where('investor_id', $id)->delete();
        return $this->response->setJSON(['result' => 'Investor berhasil dihapus.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function get_investor()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil1')) {
            return $this->response->setJSON([]);
        }
        $id = (int)$this->request->getGet('investor_id');
        $db = \Config\Database::connect();
        $row = $db->table('ci_investor')->where('investor_id', $id)->get()->getRowArray();
        return $this->response->setJSON($row ?: []);
    }

    // ─── Transaksi Modal ─────────────────────────────────────────────────────

    public function modal_history()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil1')) {
            return $this->response->setJSON(['data' => []]);
        }
        $investor_id = (int)$this->request->getGet('investor_id');
        $db          = \Config\Database::connect();
        $rows        = $db->query("
            SELECT m.*, u.first_name, u.last_name
            FROM ci_investor_modal m
            LEFT JOIN ci_erp_users u ON u.user_id = m.created_by
            WHERE m.investor_id = ?
            ORDER BY m.tanggal_efektif ASC, m.modal_id ASC
        ", [$investor_id])->getResultArray();

        // Hitung saldo berjalan
        $saldo = 0;
        foreach ($rows as &$r) {
            if ($r['tipe'] == 'tarik') {
                $saldo -= (int)$r['jumlah'];
            } else {
                $saldo += (int)$r['jumlah'];
            }
            $r['saldo_setelah'] = $saldo;
        }
        unset($r);
        return $this->response->setJSON(['data' => $rows, 'csrf_hash' => csrf_hash()]);
    }

    public function add_modal_transaction()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil2')) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }
        $investor_id = (int)$this->request->getPost('investor_id');
        $tipe        = $this->request->getPost('tipe');
        $jumlah      = (int) str_replace(['.', ','], '', $this->request->getPost('jumlah'));
        $tanggal     = $this->request->getPost('tanggal_efektif');
        $ket         = trim($this->request->getPost('keterangan') ?? '');

        if (!$investor_id || !in_array($tipe, ['setor', 'tambah', 'tarik']) || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Data tidak lengkap atau tidak valid.', 'csrf_hash' => csrf_hash()]);
        }

        $db = \Config\Database::connect();

        // Pastikan saldo tidak minus setelah tarik
        if ($tipe == 'tarik') {
            $saldo_row = $db->query("
                SELECT COALESCE(SUM(CASE WHEN tipe IN ('setor','tambah') THEN jumlah ELSE -jumlah END),0) AS saldo
                FROM ci_investor_modal WHERE investor_id = ?
            ", [$investor_id])->getRow();
            $saldo_aktif = (int)($saldo_row->saldo ?? 0);
            if ($jumlah > $saldo_aktif) {
                return $this->response->setJSON(['error' => 'Jumlah tarik melebihi saldo modal aktif (Rp ' . number_format($saldo_aktif, 0, ',', '.') . ').', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db->table('ci_investor_modal')->insert([
            'investor_id'     => $investor_id,
            'tipe'            => $tipe,
            'jumlah'          => $jumlah,
            'tanggal_efektif' => $tanggal,
            'keterangan'      => $ket,
            'created_by'      => $s['user_id'],
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Transaksi modal berhasil dicatat.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    // ─── Periode Bagi Hasil ──────────────────────────────────────────────────

    public function periode_list()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil1')) {
            return $this->response->setJSON(['data' => []]);
        }
        $db   = \Config\Database::connect();
        $rows = $db->query("
            SELECT p.*,
                (SELECT COUNT(*) FROM ci_bagi_hasil_detail d WHERE d.periode_id = p.periode_id) AS jml_investor,
                (SELECT COUNT(*) FROM ci_bagi_hasil_detail d WHERE d.periode_id = p.periode_id AND d.status_bayar='sudah') AS jml_sudah_bayar
            FROM ci_bagi_hasil_periode p
            ORDER BY p.tanggal_mulai DESC
        ")->getResultArray();

        $is_co    = ($s['user_info']['user_type'] == 'company');
        $can_edit = $is_co || in_array('bagihasil2', staff_role_resource());

        $data = [];
        foreach ($rows as $r) {
            $status_badge = $r['status'] == 'closed'
                ? '<span class="badge badge-light-success"><i class="feather icon-lock mr-1"></i>Closed</span>'
                : '<span class="badge badge-light-warning"><i class="feather icon-edit-2 mr-1"></i>Draft</span>';

            $progress_pct = (int)$r['jml_investor'] > 0
                ? round(((int)$r['jml_sudah_bayar'] / (int)$r['jml_investor']) * 100)
                : 0;

            $prog_color = $progress_pct == 100 ? 'success' : ($progress_pct > 0 ? 'warning' : 'danger');
            $progress   = '<div class="d-flex align-items-center" style="min-width:120px;"><div class="progress flex-grow-1 mr-2" style="height:6px;border-radius:4px;"><div class="progress-bar bg-' . $prog_color . '" style="width:' . $progress_pct . '%"></div></div><small class="text-muted">' . $progress_pct . '%</small></div>';

            $can_delete = $is_co || in_array('bagihasil4', staff_role_resource());
            $actions = '<div class="d-flex" style="gap:4px;">';
            $actions .= '<button class="btn btn-sm btn-light-primary btn-icon" onclick="showPeriodeDetail(' . $r['periode_id'] . ')" data-toggle="tooltip" title="Lihat Detail"><i class="feather icon-eye"></i></button>';
            if ($can_edit && $r['status'] == 'draft') {
                $actions .= '<button class="btn btn-sm btn-light-info btn-icon" onclick="recalcPeriode(' . $r['periode_id'] . ')" data-toggle="tooltip" title="Hitung Ulang"><i class="feather icon-refresh-cw"></i></button>';
                $actions .= '<button class="btn btn-sm btn-light-success btn-icon" onclick="closePeriode(' . $r['periode_id'] . ')" data-toggle="tooltip" title="Tutup Periode"><i class="feather icon-lock"></i></button>';
            }
            if ($can_delete && $r['status'] == 'draft') {
                $actions .= '<button class="btn btn-sm btn-light-danger btn-icon" onclick="deletePeriode(' . $r['periode_id'] . ')" data-toggle="tooltip" title="Hapus Periode"><i class="feather icon-trash-2"></i></button>';
            }
            $actions .= '</div>';

            $data[] = [
                '<div><strong>' . esc($r['periode_label']) . '</strong></div>',
                date('d M Y', strtotime($r['tanggal_mulai'])) . ' — ' . date('d M Y', strtotime($r['tanggal_selesai'])),
                'Rp ' . number_format((int)$r['profit_bersih'], 0, ',', '.'),
                'Rp ' . number_format((int)$r['total_modal_tertimbang'], 0, ',', '.'),
                (int)$r['jml_investor'] . ' investor',
                $progress,
                $status_badge,
                $actions,
            ];
        }
        return $this->response->setJSON(['data' => $data, 'csrf_hash' => csrf_hash()]);
    }

    public function create_periode()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil2')) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }
        $label   = trim($this->request->getPost('periode_label'));
        $mulai   = $this->request->getPost('tanggal_mulai');
        $selesai = $this->request->getPost('tanggal_selesai');
        $profit  = (int) str_replace(['.', ','], '', $this->request->getPost('profit_bersih'));
        $catatan = trim($this->request->getPost('catatan') ?? '');

        if (empty($label) || empty($mulai) || empty($selesai) || $profit <= 0) {
            return $this->response->setJSON(['error' => 'Semua field wajib diisi dan profit harus > 0.', 'csrf_hash' => csrf_hash()]);
        }
        if ($mulai >= $selesai) {
            return $this->response->setJSON(['error' => 'Tanggal mulai harus sebelum tanggal selesai.', 'csrf_hash' => csrf_hash()]);
        }

        $db = \Config\Database::connect();

        // Hitung weighted capital
        $calc = $this->_calculateWeightedCapital($db, $mulai, $selesai);
        if (empty($calc['investors'])) {
            return $this->response->setJSON(['error' => 'Tidak ada investor dengan modal aktif pada periode ini.', 'csrf_hash' => csrf_hash()]);
        }

        // Insert periode
        $db->table('ci_bagi_hasil_periode')->insert([
            'periode_label'          => $label,
            'tanggal_mulai'          => $mulai,
            'tanggal_selesai'        => $selesai,
            'profit_bersih'          => $profit,
            'total_modal_tertimbang' => $calc['total_tertimbang'],
            'status'                 => 'draft',
            'catatan'                => $catatan,
            'created_by'             => $s['user_id'],
        ]);
        $periode_id = $db->insertID();

        // Insert detail per investor
        foreach ($calc['investors'] as $inv) {
            $pct     = $calc['total_tertimbang'] > 0 ? ($inv['modal_tertimbang'] / $calc['total_tertimbang']) : 0;
            $nominal = (int)round($pct * $profit);
            $db->table('ci_bagi_hasil_detail')->insert([
                'periode_id'         => $periode_id,
                'investor_id'        => $inv['investor_id'],
                'modal_tertimbang'   => $inv['modal_tertimbang'],
                'persentase'         => round($pct * 100, 6),
                'nominal_bagi_hasil' => $nominal,
                'status_bayar'       => 'belum',
            ]);
        }

        return $this->response->setJSON(['result' => 'Periode bagi hasil berhasil dibuat.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function recalculate_periode()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil2')) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }
        $periode_id = (int)$this->request->getPost('periode_id');
        $db         = \Config\Database::connect();
        $periode    = $db->table('ci_bagi_hasil_periode')->where('periode_id', $periode_id)->get()->getRowArray();

        if (!$periode) {
            return $this->response->setJSON(['error' => 'Periode tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }
        if ($periode['status'] == 'closed') {
            return $this->response->setJSON(['error' => 'Periode sudah ditutup, tidak bisa dihitung ulang.', 'csrf_hash' => csrf_hash()]);
        }

        $calc = $this->_calculateWeightedCapital($db, $periode['tanggal_mulai'], $periode['tanggal_selesai']);

        // Hapus detail lama, buat ulang
        $db->table('ci_bagi_hasil_detail')->where('periode_id', $periode_id)->delete();

        $db->table('ci_bagi_hasil_periode')->where('periode_id', $periode_id)->update([
            'total_modal_tertimbang' => $calc['total_tertimbang'],
        ]);

        foreach ($calc['investors'] as $inv) {
            $pct     = $calc['total_tertimbang'] > 0 ? ($inv['modal_tertimbang'] / $calc['total_tertimbang']) : 0;
            $nominal = (int)round($pct * $periode['profit_bersih']);
            $db->table('ci_bagi_hasil_detail')->insert([
                'periode_id'         => $periode_id,
                'investor_id'        => $inv['investor_id'],
                'modal_tertimbang'   => $inv['modal_tertimbang'],
                'persentase'         => round($pct * 100, 6),
                'nominal_bagi_hasil' => $nominal,
                'status_bayar'       => 'belum',
            ]);
        }
        return $this->response->setJSON(['result' => 'Periode berhasil dihitung ulang.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function close_periode()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil3')) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }
        $periode_id = (int)$this->request->getPost('periode_id');
        $db         = \Config\Database::connect();
        $db->table('ci_bagi_hasil_periode')->where('periode_id', $periode_id)->where('status', 'draft')->update([
            'status'    => 'closed',
            'closed_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Periode berhasil ditutup.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function delete_periode()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil4')) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }
        $periode_id = (int)$this->request->getPost('periode_id');
        $db         = \Config\Database::connect();
        $periode    = $db->table('ci_bagi_hasil_periode')->where('periode_id', $periode_id)->get()->getRowArray();

        if (!$periode) {
            return $this->response->setJSON(['error' => 'Periode tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }
        if ($periode['status'] === 'closed') {
            return $this->response->setJSON(['error' => 'Periode yang sudah ditutup (Closed) tidak dapat dihapus.', 'csrf_hash' => csrf_hash()]);
        }
        // Hapus detail dulu (FK CASCADE sudah di-set, tapi eksplisit lebih aman)
        $db->table('ci_bagi_hasil_detail')->where('periode_id', $periode_id)->delete();
        $db->table('ci_bagi_hasil_periode')->where('periode_id', $periode_id)->delete();
        return $this->response->setJSON(['result' => 'Periode berhasil dihapus.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function get_periode_detail()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil1')) {
            return $this->response->setJSON([]);
        }
        $periode_id = (int)$this->request->getGet('periode_id');
        $db         = \Config\Database::connect();

        $periode = $db->table('ci_bagi_hasil_periode')->where('periode_id', $periode_id)->get()->getRowArray();
        if (!$periode) return $this->response->setJSON(['error' => 'Periode tidak ditemukan.']);

        $details = $db->query("
            SELECT d.*, i.nama, i.no_hp
            FROM ci_bagi_hasil_detail d
            JOIN ci_investor i ON i.investor_id = d.investor_id
            WHERE d.periode_id = ?
            ORDER BY d.modal_tertimbang DESC
        ", [$periode_id])->getResultArray();

        $is_co    = ($s['user_info']['user_type'] == 'company');
        $can_pay  = $is_co || in_array('bagihasil2', staff_role_resource());

        return $this->response->setJSON([
            'periode'  => $periode,
            'details'  => $details,
            'can_pay'  => $can_pay,
            'is_draft' => ($periode['status'] == 'draft'),
            'csrf_hash' => csrf_hash(),
        ]);
    }

    public function update_payment_status()
    {
        $s = $this->getSession();
        if (!$s || !$this->hasAccess($s, 'bagihasil2')) {
            return $this->response->setJSON(['error' => 'Akses ditolak.', 'csrf_hash' => csrf_hash()]);
        }
        $detail_id     = (int)$this->request->getPost('detail_id');
        $status_bayar  = $this->request->getPost('status_bayar');
        $tanggal_bayar = $this->request->getPost('tanggal_bayar');
        $ket           = trim($this->request->getPost('keterangan_bayar') ?? '');

        $db = \Config\Database::connect();
        $updateData = [
            'status_bayar'    => $status_bayar,
            'tanggal_bayar'   => ($status_bayar == 'sudah') ? $tanggal_bayar : null,
            'keterangan_bayar' => $ket,
        ];

        // Handle file upload
        $file = $this->request->getFile('bukti_transfer');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newName = $file->getRandomName();
            $uploadPath = FCPATH . 'uploads/bagi_hasil/';
            if (!is_dir($uploadPath)) mkdir($uploadPath, 0755, true);
            $file->move($uploadPath, $newName);

            // Hapus file lama
            $old = $db->table('ci_bagi_hasil_detail')->where('detail_id', $detail_id)->get()->getRowArray();
            if (!empty($old['bukti_transfer']) && file_exists($uploadPath . $old['bukti_transfer'])) {
                @unlink($uploadPath . $old['bukti_transfer']);
            }
            $updateData['bukti_transfer'] = $newName;
        }

        $db->table('ci_bagi_hasil_detail')->where('detail_id', $detail_id)->update($updateData);
        return $this->response->setJSON(['result' => 'Status pembayaran berhasil diperbarui.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    // ─── Weighted Capital Algorithm ──────────────────────────────────────────

    /**
     * Hitung modal tertimbang (weighted capital) per investor untuk suatu periode.
     * Rumus: SUM(modal_aktif × hari_aktif) / total_hari_periode
     */
    private function _calculateWeightedCapital(\CodeIgniter\Database\BaseConnection $db, string $mulai, string $selesai): array
    {
        $date_start = new \DateTime($mulai);
        $date_end   = new \DateTime($selesai);
        $total_hari = (int)$date_start->diff($date_end)->days + 1;

        // Ambil semua investor aktif
        $investors = $db->table('ci_investor')->where('status', 'aktif')->get()->getResultArray();

        $result = [];
        $grand_total = 0;

        foreach ($investors as $inv) {
            $investor_id = $inv['investor_id'];

            // Ambil semua transaksi modal s.d. tanggal selesai periode
            $transactions = $db->query("
                SELECT tipe, jumlah, tanggal_efektif
                FROM ci_investor_modal
                WHERE investor_id = ? AND tanggal_efektif <= ?
                ORDER BY tanggal_efektif ASC, modal_id ASC
            ", [$investor_id, $selesai])->getResultArray();

            if (empty($transactions)) continue;

            // Bangun timeline saldo per tanggal
            // Mulai dari tanggal_mulai periode atau tanggal transaksi pertama, mana yang lebih baru
            $timeline = []; // tanggal => saldo_kumulatif
            $running  = 0;
            foreach ($transactions as $t) {
                $tgl = $t['tanggal_efektif'];
                if ($t['tipe'] == 'tarik') {
                    $running -= (int)$t['jumlah'];
                } else {
                    $running += (int)$t['jumlah'];
                }
                $timeline[$tgl] = max($running, 0);
            }

            // Hitung weighted = SUM(saldo × hari aktif) / total_hari
            // Segmentasi: dari tanggal_mulai sampai tanggal_selesai
            $weighted_sum = 0;
            $keys         = array_keys($timeline);
            sort($keys);

            // Dapatkan saldo yang berlaku di tanggal_mulai (transaksi sebelum atau pada tanggal mulai)
            $saldo_awal = 0;
            foreach ($transactions as $t) {
                if ($t['tanggal_efektif'] <= $mulai) {
                    if ($t['tipe'] == 'tarik') $saldo_awal -= (int)$t['jumlah'];
                    else $saldo_awal += (int)$t['jumlah'];
                }
            }
            $saldo_awal = max($saldo_awal, 0);

            // Buat list titik perubahan dalam periode
            $change_points = []; // [ tanggal => saldo_setelah_perubahan ]
            $running2 = 0;
            foreach ($transactions as $t) {
                if ($t['tipe'] == 'tarik') $running2 -= (int)$t['jumlah'];
                else $running2 += (int)$t['jumlah'];

                if ($t['tanggal_efektif'] >= $mulai && $t['tanggal_efektif'] <= $selesai) {
                    $change_points[$t['tanggal_efektif']] = max($running2, 0);
                }
            }
            ksort($change_points);

            // Segmentasi: hitung weighted sum
            $current_saldo = $saldo_awal;
            $current_date  = new \DateTime($mulai);
            $end_date      = new \DateTime($selesai);

            foreach ($change_points as $chg_date_str => $chg_saldo) {
                $chg_date  = new \DateTime($chg_date_str);
                // Hari dari current_date sampai sebelum chg_date
                $days_segment = (int)$current_date->diff($chg_date)->days;
                if ($days_segment > 0) {
                    $weighted_sum += $current_saldo * $days_segment;
                }
                $current_saldo = $chg_saldo;
                $current_date  = $chg_date;
            }
            // Sisa hari dari current_date sampai akhir periode (inklusif)
            $days_remaining = (int)$current_date->diff($end_date)->days + 1;
            $weighted_sum  += $current_saldo * $days_remaining;

            // Modal tertimbang = weighted_sum / total_hari
            $modal_tertimbang = (int)round($weighted_sum / $total_hari);

            if ($modal_tertimbang > 0) {
                $result[] = [
                    'investor_id'     => $investor_id,
                    'nama'            => $inv['nama'],
                    'modal_tertimbang' => $modal_tertimbang,
                    'weighted_sum'    => $weighted_sum,
                ];
                $grand_total += $modal_tertimbang;
            }
        }

        return [
            'investors'       => $result,
            'total_tertimbang' => $grand_total,
            'total_hari'      => $total_hari,
        ];
    }
}
