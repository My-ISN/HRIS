<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;

class Piutang extends BaseController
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

    private function getScopedRows($db, $s)
    {
        $company_id = (int)$s['company_id'];
        $user_id    = (int)$s['user_id'];

        return $db->query("
            SELECT p.*,
                COALESCE((SELECT SUM(t.jumlah) FROM ci_piutang_terima t WHERE t.piutang_id = p.piutang_id AND t.tipe = 'terima'), 0) as total_terima,
                COALESCE((SELECT SUM(t.jumlah) FROM ci_piutang_terima t WHERE t.piutang_id = p.piutang_id AND t.tipe = 'tambah'), 0) as total_tambah
            FROM ci_piutang p
            WHERE (p.user_id = ? OR p.user_id = ? OR p.user_id IN (SELECT u.user_id FROM ci_erp_users u WHERE u.company_id = ?))
            ORDER BY p.created_at DESC
        ", [$company_id, $user_id, $company_id])->getResultArray();
    }

    private function computeStatsFromRows(array $rows): array
    {
        $total_piutang = 0;
        $total_terima  = 0;
        $sisa_piutang  = 0;
        $lunas_count   = 0;

        foreach ($rows as $r) {
            $total_piutang_akhir = (int)$r['jumlah_piutang'] + (int)$r['total_tambah'];
            $sisa                = max($total_piutang_akhir - (int)$r['total_terima'], 0);

            $total_piutang += $total_piutang_akhir;
            $total_terima  += (int)$r['total_terima'];
            $sisa_piutang  += $sisa;
            if ($sisa <= 0) {
                $lunas_count++;
            }
        }

        return [
            'total_piutang' => $total_piutang,
            'total_terima'  => $total_terima,
            'sisa_piutang'  => $sisa_piutang,
            'total_count'   => count($rows),
            'lunas_count'   => $lunas_count,
        ];
    }

    public function index()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;
        $s = $this->getSession();

        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('piutang1', staff_role_resource())) {
                $s['session']->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        // Pre-compute stats so stat cards are populated instantly on initial page render
        $initial_stats = ['total_piutang' => 0, 'total_terima' => 0, 'sisa_piutang' => 0, 'total_count' => 0, 'lunas_count' => 0];
        try {
            $db   = $this->getDb();
            $rows = $this->getScopedRows($db, $s);
            $initial_stats = $this->computeStatsFromRows($rows);
        } catch (\Throwable $e) {
            log_message('error', 'Piutang index pre-stats error: ' . $e->getMessage());
        }

        $data['title']         = 'Catatan Piutang | ' . $xin_system['application_name'];
        $data['path_url']      = 'piutang';
        $data['breadcrumbs']   = 'Catatan Piutang';
        $data['user_id']       = $s['user_id'];
        $data['user_info']     = $s['user_info'];
        $data['xin_system']    = $xin_system;
        $data['initial_stats'] = $initial_stats;

        $data['subview'] = view('erp/piutang/piutang_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function list()
    {
        try {
            $s   = $this->getSession();
            if (!$s) return $this->response->setJSON(['data' => [], 'stats' => null]);

            $user_info = $s['user_info'];
            if ($user_info['user_type'] != 'company') {
                if ($user_info['user_type'] != 'staff' || !in_array('piutang1', staff_role_resource())) {
                    return $this->response->setJSON(['data' => [], 'stats' => null]);
                }
            }

            $db   = $this->getDb();
            $rows = $this->getScopedRows($db, $s);
            $stats = $this->computeStatsFromRows($rows);

            $data = [];
            foreach ($rows as $r) {
                $total_piutang_akhir = (int)$r['jumlah_piutang'] + (int)$r['total_tambah'];
                $sisa_piutang        = max($total_piutang_akhir - (int)$r['total_terima'], 0);

                $status_pct  = $total_piutang_akhir > 0 ? min(round(($r['total_terima'] / $total_piutang_akhir) * 100), 100) : 0;
                $is_lunas    = $sisa_piutang <= 0;
                $badge_color = $is_lunas ? 'success' : ($status_pct >= 50 ? 'warning' : 'danger');
                $badge_label = $is_lunas ? 'Lunas' : 'Belum Lunas';

                $actions = '';
                if ($user_info['user_type'] == 'company' || in_array('piutang1', staff_role_resource())) {
                    $actions .= '<button class="btn btn-sm btn-light-primary btn-icon mr-1" onclick="showDetail(' . $r['piutang_id'] . ')" data-toggle="tooltip" title="Detail & Terima"><i class="feather icon-eye"></i></button>';
                }
                if ($user_info['user_type'] == 'company' || in_array('piutang3', staff_role_resource())) {
                    $actions .= '<button class="btn btn-sm btn-light-warning btn-icon mr-1" onclick="editPiutang(' . $r['piutang_id'] . ',\'' . esc($r['judul_piutang']) . '\',' . $r['jumlah_piutang'] . ',\'' . $r['tanggal_piutang'] . '\',\'' . esc(addslashes($r['keterangan'] ?? '')) . '\')" data-toggle="tooltip" title="Edit"><i class="feather icon-edit"></i></button>';
                }
                if ($user_info['user_type'] == 'company' || in_array('piutang4', staff_role_resource())) {
                    $actions .= '<button class="btn btn-sm btn-light-danger btn-icon" onclick="deletePiutang(' . $r['piutang_id'] . ')" data-toggle="tooltip" title="Hapus"><i class="feather icon-trash-2"></i></button>';
                }

                $progress = '<div class="d-flex align-items-center" style="min-width:120px;">
                    <div class="progress flex-grow-1 mr-2" style="height:6px;border-radius:4px;">
                        <div class="progress-bar bg-' . $badge_color . '" style="width:' . $status_pct . '%"></div>
                    </div>
                    <small class="text-muted">' . $status_pct . '%</small></div>';

                $data[] = [
                    '<div><strong>' . esc($r['judul_piutang']) . '</strong><br><small class="text-muted">' . esc($r['keterangan'] ?? '') . '</small></div>',
                    'Rp ' . number_format($total_piutang_akhir, 0, ',', '.'),
                    '<span class="text-success">Rp ' . number_format((int)$r['total_terima'], 0, ',', '.') . '</span>',
                    '<span class="text-danger font-weight-bold">Rp ' . number_format($sisa_piutang, 0, ',', '.') . '</span>',
                    $progress,
                    '<span class="badge badge-light-' . $badge_color . '">' . $badge_label . '</span>',
                    date('d M Y', strtotime($r['tanggal_piutang'])),
                    '<div class="d-flex">' . $actions . '</div>',
                ];
            }
            return $this->response->setJSON([
                'data'      => $data,
                'stats'     => $stats,
                'csrf_hash' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Piutang list error: ' . $e->getMessage());
            return $this->response->setJSON([
                'data'      => [],
                'stats'     => null,
                'error'     => 'Gagal memuat data piutang: ' . $e->getMessage(),
                'csrf_hash' => csrf_hash(),
            ]);
        }
    }

    public function stats()
    {
        try {
            $s = $this->getSession();
            if (!$s) return $this->response->setJSON(['total_piutang' => 0, 'total_terima' => 0, 'sisa_piutang' => 0, 'total_count' => 0, 'lunas_count' => 0]);

            $user_info = $s['user_info'];
            if ($user_info['user_type'] != 'company') {
                if ($user_info['user_type'] != 'staff' || !in_array('piutang1', staff_role_resource())) {
                    return $this->response->setJSON(['total_piutang' => 0, 'total_terima' => 0, 'sisa_piutang' => 0, 'total_count' => 0, 'lunas_count' => 0]);
                }
            }

            $db    = $this->getDb();
            $rows  = $this->getScopedRows($db, $s);
            $stats = $this->computeStatsFromRows($rows);

            return $this->response->setJSON($stats);
        } catch (\Throwable $e) {
            log_message('error', 'Piutang stats error: ' . $e->getMessage());
            return $this->response->setJSON(['total_piutang' => 0, 'total_terima' => 0, 'sisa_piutang' => 0, 'total_count' => 0, 'lunas_count' => 0]);
        }
    }

    public function add()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);

        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('piutang2', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menambah data.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = $this->getDb();

        $judul   = trim($this->request->getPost('judul_piutang'));
        $jumlah  = (int) str_replace(['.', ','], '', $this->request->getPost('jumlah_piutang'));
        $tanggal = $this->request->getPost('tanggal_piutang');
        $ket     = $this->request->getPost('keterangan');

        if (empty($judul) || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Judul, jumlah, dan tanggal wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $company_id = (int)$s['company_id'];

        $db->table('ci_piutang')->insert([
            'user_id'        => $company_id,
            'judul_piutang'  => $judul,
            'jumlah_piutang' => $jumlah,
            'tanggal_piutang' => $tanggal,
            'keterangan'     => $ket,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Piutang berhasil ditambahkan.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function update()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);

        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('piutang3', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk mengubah data.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = $this->getDb();

        $id      = (int)$this->request->getPost('piutang_id');
        $judul   = trim($this->request->getPost('judul_piutang'));
        $jumlah  = (int) str_replace(['.', ','], '', $this->request->getPost('jumlah_piutang'));
        $tanggal = $this->request->getPost('tanggal_piutang');
        $ket     = $this->request->getPost('keterangan');

        if ($id <= 0 || empty($judul) || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Data tidak valid.', 'csrf_hash' => csrf_hash()]);
        }

        $company_id = (int)$s['company_id'];
        $user_id    = (int)$s['user_id'];

        $db->query("
            UPDATE ci_piutang
            SET judul_piutang = ?, jumlah_piutang = ?, tanggal_piutang = ?, keterangan = ?
            WHERE piutang_id = ?
              AND (user_id = ? OR user_id = ? OR user_id IN (SELECT user_id FROM ci_erp_users WHERE company_id = ?))
        ", [$judul, $jumlah, $tanggal, $ket, $id, $company_id, $user_id, $company_id]);

        return $this->response->setJSON(['result' => 'Piutang berhasil diperbarui.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function delete()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);

        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('piutang4', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menghapus data.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = $this->getDb();

        $id         = (int)$this->request->getPost('piutang_id');
        $company_id = (int)$s['company_id'];
        $user_id    = (int)$s['user_id'];

        $db->table('ci_piutang_terima')->where('piutang_id', $id)->delete();
        $db->query("
            DELETE FROM ci_piutang
            WHERE piutang_id = ?
              AND (user_id = ? OR user_id = ? OR user_id IN (SELECT user_id FROM ci_erp_users WHERE company_id = ?))
        ", [$id, $company_id, $user_id, $company_id]);

        return $this->response->setJSON(['result' => 'Piutang berhasil dihapus.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function detail()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired']);

        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('piutang1', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Unauthorized access']);
            }
        }

        $db = $this->getDb();

        $id         = (int)$this->request->getGet('id');
        $company_id = (int)$s['company_id'];
        $user_id    = (int)$s['user_id'];

        $piutang = $db->query("
            SELECT * FROM ci_piutang
            WHERE piutang_id = ?
              AND (user_id = ? OR user_id = ? OR user_id IN (SELECT user_id FROM ci_erp_users WHERE company_id = ?))
        ", [$id, $company_id, $user_id, $company_id])->getRowArray();

        if (!$piutang) return $this->response->setJSON(['error' => 'Data tidak ditemukan']);

        $terimas = $db->table('ci_piutang_terima')->where('piutang_id', $id)->orderBy('tanggal_terima', 'ASC')->get()->getResultArray();

        $total_terima = 0;
        $total_tambah = 0;
        foreach ($terimas as $t) {
            $tipe = isset($t['tipe']) ? $t['tipe'] : 'terima';
            if ($tipe === 'tambah') {
                $total_tambah += $t['jumlah'];
            } else {
                $total_terima += $t['jumlah'];
            }
        }

        $total_piutang_akhir = (int)$piutang['jumlah_piutang'] + $total_tambah;
        $sisa                = max($total_piutang_akhir - $total_terima, 0);

        return $this->response->setJSON([
            'piutang'            => $piutang,
            'terimas'            => $terimas,
            'total_piutang_akhir' => (int)$total_piutang_akhir,
            'total_terima'       => (int)$total_terima,
            'total_tambah'       => (int)$total_tambah,
            'sisa'               => (int)$sisa,
            'csrf_hash'          => csrf_hash(),
        ]);
    }

    public function add_terima()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);

        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('piutang2', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menambah penerimaan.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = $this->getDb();

        $piutang_id = (int)$this->request->getPost('piutang_id');
        $jumlah     = (int) str_replace(['.', ','], '', $this->request->getPost('jumlah_terima'));
        $tanggal    = $this->request->getPost('tanggal_terima');
        $catatan    = $this->request->getPost('catatan_terima');

        if ($piutang_id <= 0 || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Jumlah dan tanggal wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        $db->table('ci_piutang_terima')->insert([
            'piutang_id'     => $piutang_id,
            'jumlah'         => $jumlah,
            'tanggal_terima' => $tanggal,
            'catatan'        => $catatan,
            'tipe'           => 'terima',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Penerimaan berhasil dicatat.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function add_tambah()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);

        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('piutang2', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menambah data piutang.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = $this->getDb();

        $piutang_id = (int)$this->request->getPost('piutang_id');
        $jumlah     = (int) str_replace(['.', ','], '', $this->request->getPost('jumlah_tambah'));
        $tanggal    = $this->request->getPost('tanggal_tambah');
        $catatan    = $this->request->getPost('catatan_tambah');

        if ($piutang_id <= 0 || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Jumlah dan tanggal wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        $db->table('ci_piutang_terima')->insert([
            'piutang_id'     => $piutang_id,
            'jumlah'         => $jumlah,
            'tanggal_terima' => $tanggal,
            'catatan'        => $catatan,
            'tipe'           => 'tambah',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Piutang tambahan berhasil dicatat.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function delete_terima()
    {
        $s = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);

        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('piutang4', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menghapus data penerimaan.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = $this->getDb();

        $terima_id = (int)$this->request->getPost('terima_id');
        $db->table('ci_piutang_terima')->where('terima_id', $terima_id)->delete();
        return $this->response->setJSON(['result' => 'Data penerimaan dihapus.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }
}
