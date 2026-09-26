<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;

class Hutang extends BaseController
{
    private function getDb()
    {
        try {
            return \Config\Database::connect();
        } catch (\Throwable $e) {
            usleep(250000); // 250ms retry backoff on transient connection limit
            return \Config\Database::connect();
        }
    }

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
            'company_id' => ($user_info['user_type'] == 'staff') ? (int)$user_info['company_id'] : (int)$usession['sup_user_id'],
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

    private function canAccess($s, $permission = 'hutang1'): bool
    {
        if (!$s) return false;
        $user_info = $s['user_info'] ?? null;
        if (!$user_info) return false;

        // Super User / Company
        if (in_array($user_info['user_type'], ['company', 'super_user', 'superadmin'])) {
            return true;
        }

        // Staff
        if ($user_info['user_type'] === 'staff') {
            // Cek All Menu Access (role_access == 1)
            if (!empty($user_info['user_role_id'])) {
                $db = $this->getDb();
                $role_row = $db->table('ci_staff_roles')->where('role_id', $user_info['user_role_id'])->get()->getRowArray();
                if ($role_row && (string)($role_row['role_access'] ?? '') === '1') {
                    return true;
                }
            }
            $resources = staff_role_resource();
            return in_array($permission, $resources) || in_array('hr_hutang', $resources);
        }

        return false;
    }

    private function getScopedRows($db, $s)
    {
        $company_id = (int)$s['company_id'];
        $user_id    = (int)$s['user_id'];

        return $db->query("
            SELECT h.*,
                COALESCE((SELECT SUM(p.jumlah) FROM ci_hutang_bayar p WHERE p.hutang_id = h.hutang_id AND p.tipe = 'bayar'), 0) as total_bayar,
                COALESCE((SELECT SUM(p.jumlah) FROM ci_hutang_bayar p WHERE p.hutang_id = h.hutang_id AND p.tipe = 'tambah'), 0) as total_tambah
            FROM ci_hutang h
            WHERE (h.user_id = ? OR h.user_id = ? OR h.user_id IN (SELECT u.user_id FROM ci_erp_users u WHERE u.company_id = ?))
            ORDER BY h.created_at DESC
        ", [$company_id, $user_id, $company_id])->getResultArray();
    }

    private function computeStatsFromRows(array $rows): array
    {
        $total_hutang = 0;
        $total_bayar  = 0;
        $sisa_hutang  = 0;
        $lunas_count  = 0;

        foreach ($rows as $r) {
            $total_hutang_akhir = (int)$r['jumlah_hutang'] + (int)$r['total_tambah'];
            $sisa               = max($total_hutang_akhir - (int)$r['total_bayar'], 0);

            $total_hutang += $total_hutang_akhir;
            $total_bayar  += (int)$r['total_bayar'];
            $sisa_hutang  += $sisa;
            if ($sisa <= 0) {
                $lunas_count++;
            }
        }

        $pct_bayar = $total_hutang > 0 ? min(round(($total_bayar / $total_hutang) * 100), 100) : 0;

        return [
            'total_hutang' => $total_hutang,
            'total_bayar'  => $total_bayar,
            'sisa_hutang'  => $sisa_hutang,
            'total_count'  => count($rows),
            'lunas_count'  => $lunas_count,
            'pct_bayar'    => $pct_bayar,
        ];
    }

    public function index()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;
        $s = $this->getSession();
        
        if (!$this->canAccess($s, 'hutang1')) {
            $s['session']->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        // Pre-compute stats so stat cards are populated instantly on initial page render
        $initial_stats = ['total_hutang' => 0, 'total_bayar' => 0, 'sisa_hutang' => 0, 'total_count' => 0, 'lunas_count' => 0, 'pct_bayar' => 0];
        try {
            $db   = $this->getDb();
            $rows = $this->getScopedRows($db, $s);
            $initial_stats = $this->computeStatsFromRows($rows);
        } catch (\Throwable $e) {
            log_message('error', 'Hutang index pre-stats error: ' . $e->getMessage());
        }

        $data['title']         = 'Piutang & Hutang Perusahaan | ' . $xin_system['application_name'];
        $data['path_url']      = 'hutang';
        $data['breadcrumbs']   = 'Piutang & Hutang Perusahaan';
        $data['user_id']       = $s['user_id'];
        $data['user_info']     = $s['user_info'];
        $data['xin_system']    = $xin_system;
        $data['initial_stats'] = $initial_stats;
        $data['can_add']       = $this->canAccess($s, 'hutang2');
        $data['can_edit']      = $this->canAccess($s, 'hutang3');
        $data['can_delete']    = $this->canAccess($s, 'hutang4');

        $data['subview'] = view('erp/hutang/hutang_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function list()
    {
        try {
            $s   = $this->getSession();
            if (!$s) return $this->response->setJSON(['data' => [], 'stats' => null]);
            
            if (!$this->canAccess($s, 'hutang1')) {
                return $this->response->setJSON(['data' => [], 'stats' => null]);
            }

            $db    = $this->getDb();
            $rows  = $this->getScopedRows($db, $s);
            $stats = $this->computeStatsFromRows($rows);

            $can_edit   = $this->canAccess($s, 'hutang3');
            $can_delete = $this->canAccess($s, 'hutang4');

            $data = [];
            foreach ($rows as $r) {
                $total_hutang_akhir = (int)$r['jumlah_hutang'] + (int)$r['total_tambah'];
                $sisa_hutang        = max($total_hutang_akhir - (int)$r['total_bayar'], 0);

                $status_pct  = $total_hutang_akhir > 0 ? min(round(($r['total_bayar'] / $total_hutang_akhir) * 100), 100) : 0;
                $is_lunas    = $sisa_hutang <= 0;
                $badge_color = $is_lunas ? 'success' : ($status_pct >= 50 ? 'warning' : 'danger');
                $badge_label = $is_lunas ? 'Lunas' : 'Belum Lunas';

                $actions = '';
                $actions .= '<button class="btn btn-sm btn-light-primary btn-icon mr-1" onclick="showDetail(' . $r['hutang_id'] . ')" data-toggle="tooltip" title="Detail & Riwayat Bayar"><i class="feather icon-eye"></i></button>';
                
                if ($can_edit) {
                    $actions .= '<button class="btn btn-sm btn-light-warning btn-icon mr-1" onclick="editHutang(' . $r['hutang_id'] . ',\'' . esc($r['judul_hutang']) . '\',' . $r['jumlah_hutang'] . ',\'' . $r['tanggal_hutang'] . '\',\'' . esc(addslashes($r['keterangan'] ?? '')) . '\')" data-toggle="tooltip" title="Edit"><i class="feather icon-edit"></i></button>';
                }
                if ($can_delete) {
                    $actions .= '<button class="btn btn-sm btn-light-danger btn-icon" onclick="deleteHutang(' . $r['hutang_id'] . ')" data-toggle="tooltip" title="Hapus"><i class="feather icon-trash-2"></i></button>';
                }

                $progress = '<div class="d-flex align-items-center" style="min-width:120px;">
                    <div class="progress flex-grow-1 mr-2" style="height:6px;border-radius:4px;">
                        <div class="progress-bar bg-' . $badge_color . '" style="width:' . $status_pct . '%"></div>
                    </div>
                    <small class="text-muted font-weight-bold">' . $status_pct . '%</small></div>';

                $data[] = [
                    '<div><strong style="color:#1a202c;">' . esc($r['judul_hutang']) . '</strong>' . (!empty($r['keterangan']) ? '<br><small class="text-muted">' . esc($r['keterangan']) . '</small>' : '') . '</div>',
                    '<strong>Rp ' . number_format($total_hutang_akhir, 0, ',', '.') . '</strong>',
                    '<span class="text-success font-weight-bold">Rp ' . number_format((int)$r['total_bayar'], 0, ',', '.') . '</span>',
                    '<span class="text-danger font-weight-bold">Rp ' . number_format($sisa_hutang, 0, ',', '.') . '</span>',
                    $progress,
                    '<span class="badge badge-light-' . $badge_color . '" style="font-weight:600;padding:5px 9px;">' . $badge_label . '</span>',
                    date('d M Y', strtotime($r['tanggal_hutang'])),
                    '<div class="d-flex">' . $actions . '</div>',
                ];
            }
            return $this->response->setJSON([
                'data'      => $data,
                'stats'     => $stats,
                'csrf_hash' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Hutang list error: ' . $e->getMessage());
            return $this->response->setJSON([
                'data'      => [],
                'stats'     => null,
                'error'     => 'Gagal memuat data hutang: ' . $e->getMessage(),
                'csrf_hash' => csrf_hash(),
            ]);
        }
    }

    public function stats()
    {
        try {
            $s = $this->getSession();
            if (!$s || !$this->canAccess($s, 'hutang1')) {
                return $this->response->setJSON(['total_hutang' => 0, 'total_bayar' => 0, 'sisa_hutang' => 0, 'total_count' => 0, 'lunas_count' => 0, 'pct_bayar' => 0]);
            }

            $db    = $this->getDb();
            $rows  = $this->getScopedRows($db, $s);
            $stats = $this->computeStatsFromRows($rows);

            return $this->response->setJSON($stats);
        } catch (\Throwable $e) {
            log_message('error', 'Hutang stats error: ' . $e->getMessage());
            return $this->response->setJSON(['total_hutang' => 0, 'total_bayar' => 0, 'sisa_hutang' => 0, 'total_count' => 0, 'lunas_count' => 0, 'pct_bayar' => 0]);
        }
    }

    public function add()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        if (!$this->canAccess($s, 'hutang2')) {
            return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menambah data hutang.', 'csrf_hash' => csrf_hash()]);
        }

        $db = $this->getDb();

        $judul   = trim((string)$this->request->getPost('judul_hutang'));
        $jumlah  = (int) str_replace(['.', ',', ' '], '', (string)$this->request->getPost('jumlah_hutang'));
        $tanggal = $this->request->getPost('tanggal_hutang');
        $ket     = trim((string)$this->request->getPost('keterangan'));

        if (empty($judul) || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Judul kreditor, jumlah hutang, dan tanggal wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $company_id = (int)$s['company_id'];

        $db->table('ci_hutang')->insert([
            'user_id'        => $company_id,
            'judul_hutang'   => $judul,
            'jumlah_hutang'  => $jumlah,
            'tanggal_hutang' => $tanggal,
            'keterangan'     => $ket,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Catatan hutang berhasil ditambahkan.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function update()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        if (!$this->canAccess($s, 'hutang3')) {
            return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk mengubah data.', 'csrf_hash' => csrf_hash()]);
        }

        $db = $this->getDb();

        $id      = (int)$this->request->getPost('hutang_id');
        $judul   = trim((string)$this->request->getPost('judul_hutang'));
        $jumlah  = (int) str_replace(['.', ',', ' '], '', (string)$this->request->getPost('jumlah_hutang'));
        $tanggal = $this->request->getPost('tanggal_hutang');
        $ket     = trim((string)$this->request->getPost('keterangan'));

        if ($id <= 0 || empty($judul) || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Data tidak valid.', 'csrf_hash' => csrf_hash()]);
        }

        $company_id = (int)$s['company_id'];
        $user_id    = (int)$s['user_id'];

        $db->query("
            UPDATE ci_hutang 
            SET judul_hutang = ?, jumlah_hutang = ?, tanggal_hutang = ?, keterangan = ?
            WHERE hutang_id = ? 
              AND (user_id = ? OR user_id = ? OR user_id IN (SELECT user_id FROM ci_erp_users WHERE company_id = ?))
        ", [$judul, $jumlah, $tanggal, $ket, $id, $company_id, $user_id, $company_id]);

        return $this->response->setJSON(['result' => 'Catatan hutang berhasil diperbarui.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function delete()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        if (!$this->canAccess($s, 'hutang4')) {
            return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menghapus data.', 'csrf_hash' => csrf_hash()]);
        }

        $db = $this->getDb();

        $id         = (int)$this->request->getPost('hutang_id');
        $company_id = (int)$s['company_id'];
        $user_id    = (int)$s['user_id'];

        $db->table('ci_hutang_bayar')->where('hutang_id', $id)->delete();
        $db->query("
            DELETE FROM ci_hutang 
            WHERE hutang_id = ? 
              AND (user_id = ? OR user_id = ? OR user_id IN (SELECT user_id FROM ci_erp_users WHERE company_id = ?))
        ", [$id, $company_id, $user_id, $company_id]);

        return $this->response->setJSON(['result' => 'Catatan hutang berhasil dihapus.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function detail()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired']);
        
        if (!$this->canAccess($s, 'hutang1')) {
            return $this->response->setJSON(['error' => 'Unauthorized access']);
        }

        $db = $this->getDb();

        $id         = (int)$this->request->getGet('id');
        $company_id = (int)$s['company_id'];
        $user_id    = (int)$s['user_id'];

        $hutang = $db->query("
            SELECT * FROM ci_hutang 
            WHERE hutang_id = ? 
              AND (user_id = ? OR user_id = ? OR user_id IN (SELECT user_id FROM ci_erp_users WHERE company_id = ?))
        ", [$id, $company_id, $user_id, $company_id])->getRowArray();

        if (!$hutang) return $this->response->setJSON(['error' => 'Data tidak ditemukan']);

        $bayars = $db->table('ci_hutang_bayar')->where('hutang_id', $id)->orderBy('tanggal_bayar', 'ASC')->orderBy('bayar_id', 'ASC')->get()->getResultArray();
        
        $total_bayar  = 0;
        $total_tambah = 0;
        foreach ($bayars as $b) {
            $tipe = isset($b['tipe']) ? $b['tipe'] : 'bayar';
            if ($tipe === 'tambah') {
                $total_tambah += (int)$b['jumlah'];
            } else {
                $total_bayar += (int)$b['jumlah'];
            }
        }
        
        $total_hutang_akhir = (int)$hutang['jumlah_hutang'] + $total_tambah;
        $sisa               = max($total_hutang_akhir - $total_bayar, 0);

        return $this->response->setJSON([
            'hutang'             => $hutang,
            'bayars'             => $bayars,
            'total_hutang_akhir' => (int)$total_hutang_akhir,
            'total_bayar'        => (int)$total_bayar,
            'total_tambah'       => (int)$total_tambah,
            'sisa'               => (int)$sisa,
            'can_add'            => $this->canAccess($s, 'hutang2'),
            'can_delete'         => $this->canAccess($s, 'hutang4'),
            'csrf_hash'          => csrf_hash(),
        ]);
    }

    public function add_bayar()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        if (!$this->canAccess($s, 'hutang2')) {
            return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menambah pembayaran.', 'csrf_hash' => csrf_hash()]);
        }

        $db = $this->getDb();

        $hutang_id = (int)$this->request->getPost('hutang_id');
        $jumlah    = (int) str_replace(['.', ',', ' '], '', (string)$this->request->getPost('jumlah_bayar'));
        $tanggal   = $this->request->getPost('tanggal_bayar');
        $catatan   = trim((string)$this->request->getPost('catatan_bayar'));

        if ($hutang_id <= 0 || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Nominal pembayaran dan tanggal bayar wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        $db->table('ci_hutang_bayar')->insert([
            'hutang_id'     => $hutang_id,
            'jumlah'        => $jumlah,
            'tanggal_bayar' => $tanggal,
            'catatan'       => $catatan,
            'tipe'          => 'bayar',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Pembayaran cicilan berhasil dicatat.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function add_tambah()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        if (!$this->canAccess($s, 'hutang2')) {
            return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menambah data hutang.', 'csrf_hash' => csrf_hash()]);
        }

        $db = $this->getDb();

        $hutang_id = (int)$this->request->getPost('hutang_id');
        $jumlah    = (int) str_replace(['.', ',', ' '], '', (string)$this->request->getPost('jumlah_tambah'));
        $tanggal   = $this->request->getPost('tanggal_tambah');
        $catatan   = trim((string)$this->request->getPost('catatan_tambah'));

        if ($hutang_id <= 0 || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Nominal penambahan hutang dan tanggal wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        $db->table('ci_hutang_bayar')->insert([
            'hutang_id'     => $hutang_id,
            'jumlah'        => $jumlah,
            'tanggal_bayar' => $tanggal,
            'catatan'       => $catatan,
            'tipe'          => 'tambah',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Hutang tambahan berhasil dicatat.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function delete_bayar()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        if (!$this->canAccess($s, 'hutang4')) {
            return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menghapus riwayat transaksi.', 'csrf_hash' => csrf_hash()]);
        }

        $db = $this->getDb();

        $bayar_id = (int)$this->request->getPost('bayar_id');
        $db->table('ci_hutang_bayar')->where('bayar_id', $bayar_id)->delete();
        return $this->response->setJSON(['result' => 'Riwayat transaksi berhasil dihapus.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }
}
