<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;

class Hutang extends BaseController
{
    private function getSession()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) return null;
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        return [
            'session'   => $session,
            'usession'  => $usession,
            'user_info' => $user_info,
            'user_id'   => $usession['sup_user_id'],
            'company_id'=> ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'],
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

    public function index()
    {
        $redirect = $this->checkLogin();
        if ($redirect) return $redirect;
        $s = $this->getSession();
        
        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('hutang1', staff_role_resource())) {
                $s['session']->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $SystemModel = new SystemModel();
        $xin_system  = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Catatan Hutang | ' . $xin_system['application_name'];
        $data['path_url']    = 'hutang';
        $data['breadcrumbs'] = 'Catatan Hutang';
        $data['user_id']     = $s['user_id'];
        $data['user_info']   = $s['user_info'];
        $data['xin_system']  = $xin_system;

        $data['subview'] = view('erp/hutang/hutang_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function list()
    {
        try {
            $s   = $this->getSession();
            if (!$s) return $this->response->setJSON(['data' => []]);
            
            $user_info = $s['user_info'];
            if ($user_info['user_type'] != 'company') {
                if ($user_info['user_type'] != 'staff' || !in_array('hutang1', staff_role_resource())) {
                    return $this->response->setJSON(['data' => []]);
                }
            }

            $db = \Config\Database::connect();

            $rows = $db->query("
                SELECT h.*,
                    COALESCE((SELECT SUM(p.jumlah) FROM ci_hutang_bayar p WHERE p.hutang_id = h.hutang_id AND p.tipe = 'bayar'), 0) as total_bayar,
                    COALESCE((SELECT SUM(p.jumlah) FROM ci_hutang_bayar p WHERE p.hutang_id = h.hutang_id AND p.tipe = 'tambah'), 0) as total_tambah
                FROM ci_hutang h
                WHERE h.user_id = ?
                ORDER BY h.created_at DESC
            ", [$s['user_id']])->getResultArray();

            $data = [];
            foreach ($rows as $r) {
                $total_hutang_akhir = (int)$r['jumlah_hutang'] + (int)$r['total_tambah'];
                $sisa_hutang        = max($total_hutang_akhir - (int)$r['total_bayar'], 0);

                $status_pct  = $total_hutang_akhir > 0 ? min(round(($r['total_bayar'] / $total_hutang_akhir) * 100), 100) : 0;
                $is_lunas    = $sisa_hutang <= 0;
                $badge_color = $is_lunas ? 'success' : ($status_pct >= 50 ? 'warning' : 'danger');
                $badge_label = $is_lunas ? 'Lunas' : 'Belum Lunas';

                $actions = '';
                if ($user_info['user_type'] == 'company' || in_array('hutang1', staff_role_resource())) {
                    $actions .= '<button class="btn btn-sm btn-light-primary btn-icon mr-1" onclick="showDetail(' . $r['hutang_id'] . ')" data-toggle="tooltip" title="Detail & Bayar"><i class="feather icon-eye"></i></button>';
                }
                if ($user_info['user_type'] == 'company' || in_array('hutang3', staff_role_resource())) {
                    $actions .= '<button class="btn btn-sm btn-light-warning btn-icon mr-1" onclick="editHutang(' . $r['hutang_id'] . ',\'' . esc($r['judul_hutang']) . '\',' . $r['jumlah_hutang'] . ',\'' . $r['tanggal_hutang'] . '\',\'' . esc(addslashes($r['keterangan'] ?? '')) . '\')" data-toggle="tooltip" title="Edit"><i class="feather icon-edit"></i></button>';
                }
                if ($user_info['user_type'] == 'company' || in_array('hutang4', staff_role_resource())) {
                    $actions .= '<button class="btn btn-sm btn-light-danger btn-icon" onclick="deleteHutang(' . $r['hutang_id'] . ')" data-toggle="tooltip" title="Hapus"><i class="feather icon-trash-2"></i></button>';
                }

                $progress = '<div class="d-flex align-items-center" style="min-width:120px;">
                    <div class="progress flex-grow-1 mr-2" style="height:6px;border-radius:4px;">
                        <div class="progress-bar bg-' . $badge_color . '" style="width:' . $status_pct . '%"></div>
                    </div>
                    <small class="text-muted">' . $status_pct . '%</small></div>';

                $data[] = [
                    '<div><strong>' . esc($r['judul_hutang']) . '</strong><br><small class="text-muted">' . esc($r['keterangan'] ?? '') . '</small></div>',
                    'Rp ' . number_format($total_hutang_akhir, 0, ',', '.'),
                    '<span class="text-success">Rp ' . number_format((int)$r['total_bayar'], 0, ',', '.') . '</span>',
                    '<span class="text-danger font-weight-bold">Rp ' . number_format($sisa_hutang, 0, ',', '.') . '</span>',
                    $progress,
                    '<span class="badge badge-light-' . $badge_color . '">' . $badge_label . '</span>',
                    date('d M Y', strtotime($r['tanggal_hutang'])),
                    '<div class="d-flex">' . $actions . '</div>',
                ];
            }
            return $this->response->setJSON(['data' => $data, 'csrf_hash' => csrf_hash()]);
        } catch (\Throwable $e) {
            log_message('error', 'Hutang list error: ' . $e->getMessage());
            return $this->response->setJSON(['data' => [], 'error' => $e->getMessage(), 'csrf_hash' => csrf_hash()]);
        }
    }

    public function stats()
    {
        try {
            $s  = $this->getSession();
            if (!$s) return $this->response->setJSON(['total_hutang' => 0, 'total_bayar' => 0, 'sisa_hutang' => 0, 'total_count' => 0, 'lunas_count' => 0]);
            
            $user_info = $s['user_info'];
            if ($user_info['user_type'] != 'company') {
                if ($user_info['user_type'] != 'staff' || !in_array('hutang1', staff_role_resource())) {
                    return $this->response->setJSON(['total_hutang' => 0, 'total_bayar' => 0, 'sisa_hutang' => 0, 'total_count' => 0, 'lunas_count' => 0]);
                }
            }

            $db = \Config\Database::connect();

            $total_hutang = (int)($db->table('ci_hutang')->selectSum('jumlah_hutang')->where('user_id', $s['user_id'])->get()->getRow()->jumlah_hutang ?? 0);
            $total_bayar  = (int)($db->query("SELECT COALESCE(SUM(p.jumlah),0) as jml FROM ci_hutang_bayar p JOIN ci_hutang h ON h.hutang_id = p.hutang_id WHERE h.user_id = ? AND p.tipe = 'bayar'", [$s['user_id']])->getRow()->jml ?? 0);
            $total_tambah = (int)($db->query("SELECT COALESCE(SUM(p.jumlah),0) as jml FROM ci_hutang_bayar p JOIN ci_hutang h ON h.hutang_id = p.hutang_id WHERE h.user_id = ? AND p.tipe = 'tambah'", [$s['user_id']])->getRow()->jml ?? 0);
            
            $total_hutang_akhir = $total_hutang + $total_tambah;
            $total_count  = (int)$db->table('ci_hutang')->where('user_id', $s['user_id'])->countAllResults();
            
            $lunas_count  = (int)($db->query("
                SELECT COUNT(*) as c 
                FROM ci_hutang h 
                WHERE h.user_id = ? 
                  AND (h.jumlah_hutang + COALESCE((SELECT SUM(p.jumlah) FROM ci_hutang_bayar p WHERE p.hutang_id = h.hutang_id AND p.tipe = 'tambah'),0)) 
                      <= COALESCE((SELECT SUM(p.jumlah) FROM ci_hutang_bayar p WHERE p.hutang_id = h.hutang_id AND p.tipe = 'bayar'),0)
            ", [$s['user_id']])->getRow()->c ?? 0);

            return $this->response->setJSON([
                'total_hutang' => $total_hutang_akhir,
                'total_bayar'  => $total_bayar,
                'sisa_hutang'  => max($total_hutang_akhir - $total_bayar, 0),
                'total_count'  => $total_count,
                'lunas_count'  => $lunas_count,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Hutang stats error: ' . $e->getMessage());
            return $this->response->setJSON(['total_hutang' => 0, 'total_bayar' => 0, 'sisa_hutang' => 0, 'total_count' => 0, 'lunas_count' => 0]);
        }
    }

    public function add()
    {
        $s  = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('hutang2', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menambah data.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = \Config\Database::connect();

        $judul   = trim($this->request->getPost('judul_hutang'));
        $jumlah  = (int) str_replace(['.', ','], '', $this->request->getPost('jumlah_hutang'));
        $tanggal = $this->request->getPost('tanggal_hutang');
        $ket     = $this->request->getPost('keterangan');

        if (empty($judul) || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Judul, jumlah, dan tanggal wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        $db->table('ci_hutang')->insert([
            'user_id' => $s['user_id'], 'judul_hutang' => $judul,
            'jumlah_hutang' => $jumlah, 'tanggal_hutang' => $tanggal,
            'keterangan' => $ket, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Hutang berhasil ditambahkan.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function update()
    {
        $s  = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('hutang3', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk mengubah data.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = \Config\Database::connect();

        $id      = (int)$this->request->getPost('hutang_id');
        $judul   = trim($this->request->getPost('judul_hutang'));
        $jumlah  = (int) str_replace(['.', ','], '', $this->request->getPost('jumlah_hutang'));
        $tanggal = $this->request->getPost('tanggal_hutang');
        $ket     = $this->request->getPost('keterangan');

        if ($id <= 0 || empty($judul) || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Data tidak valid.', 'csrf_hash' => csrf_hash()]);
        }
        $db->table('ci_hutang')->where('hutang_id', $id)->update([
            'judul_hutang' => $judul, 'jumlah_hutang' => $jumlah,
            'tanggal_hutang' => $tanggal, 'keterangan' => $ket,
        ]);
        return $this->response->setJSON(['result' => 'Hutang berhasil diperbarui.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function delete()
    {
        $s  = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('hutang4', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menghapus data.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = \Config\Database::connect();

        $id = (int)$this->request->getPost('hutang_id');
        $db->table('ci_hutang_bayar')->where('hutang_id', $id)->delete();
        $db->table('ci_hutang')->where('hutang_id', $id)->where('user_id', $s['user_id'])->delete();
        return $this->response->setJSON(['result' => 'Hutang berhasil dihapus.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function detail()
    {
        $s  = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired']);
        
        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('hutang1', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Unauthorized access']);
            }
        }

        $db = \Config\Database::connect();

        $id     = (int)$this->request->getGet('id');
        $hutang = $db->table('ci_hutang')->where('hutang_id', $id)->where('user_id', $s['user_id'])->get()->getRowArray();
        if (!$hutang) return $this->response->setJSON(['error' => 'Data tidak ditemukan']);

        $bayars      = $db->table('ci_hutang_bayar')->where('hutang_id', $id)->orderBy('tanggal_bayar', 'ASC')->get()->getResultArray();
        
        $total_bayar = 0;
        $total_tambah = 0;
        foreach ($bayars as $b) {
            $tipe = isset($b['tipe']) ? $b['tipe'] : 'bayar';
            if ($tipe === 'tambah') {
                $total_tambah += $b['jumlah'];
            } else {
                $total_bayar += $b['jumlah'];
            }
        }
        
        $total_hutang_akhir = (int)$hutang['jumlah_hutang'] + $total_tambah;
        $sisa = max($total_hutang_akhir - $total_bayar, 0);

        return $this->response->setJSON([
            'hutang'             => $hutang,
            'bayars'             => $bayars,
            'total_hutang_akhir' => (int)$total_hutang_akhir,
            'total_bayar'        => (int)$total_bayar,
            'total_tambah'       => (int)$total_tambah,
            'sisa'               => (int)$sisa,
            'csrf_hash'          => csrf_hash(),
        ]);
    }

    public function add_bayar()
    {
        $s  = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('hutang2', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menambah pembayaran.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = \Config\Database::connect();

        $hutang_id = (int)$this->request->getPost('hutang_id');
        $jumlah    = (int) str_replace(['.', ','], '', $this->request->getPost('jumlah_bayar'));
        $tanggal   = $this->request->getPost('tanggal_bayar');
        $catatan   = $this->request->getPost('catatan_bayar');

        if ($hutang_id <= 0 || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Jumlah dan tanggal wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        $db->table('ci_hutang_bayar')->insert([
            'hutang_id' => $hutang_id, 'jumlah' => $jumlah,
            'tanggal_bayar' => $tanggal, 'catatan' => $catatan,
            'tipe' => 'bayar',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Pembayaran berhasil dicatat.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function add_tambah()
    {
        $s  = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('hutang2', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menambah data hutang.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = \Config\Database::connect();

        $hutang_id = (int)$this->request->getPost('hutang_id');
        $jumlah    = (int) str_replace(['.', ','], '', $this->request->getPost('jumlah_tambah'));
        $tanggal   = $this->request->getPost('tanggal_tambah');
        $catatan   = $this->request->getPost('catatan_tambah');

        if ($hutang_id <= 0 || $jumlah <= 0 || empty($tanggal)) {
            return $this->response->setJSON(['error' => 'Jumlah dan tanggal wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }
        $db->table('ci_hutang_bayar')->insert([
            'hutang_id' => $hutang_id, 'jumlah' => $jumlah,
            'tanggal_bayar' => $tanggal, 'catatan' => $catatan,
            'tipe' => 'tambah',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['result' => 'Hutang tambahan berhasil dicatat.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }

    public function delete_bayar()
    {
        $s  = $this->getSession();
        if (!$s) return $this->response->setJSON(['error' => 'Session expired', 'csrf_hash' => csrf_hash()]);
        
        $user_info = $s['user_info'];
        if ($user_info['user_type'] != 'company') {
            if ($user_info['user_type'] != 'staff' || !in_array('hutang4', staff_role_resource())) {
                return $this->response->setJSON(['error' => 'Anda tidak memiliki akses untuk menghapus pembayaran.', 'csrf_hash' => csrf_hash()]);
            }
        }

        $db = \Config\Database::connect();

        $bayar_id = (int)$this->request->getPost('bayar_id');
        $db->table('ci_hutang_bayar')->where('bayar_id', $bayar_id)->delete();
        return $this->response->setJSON(['result' => 'Data bayar dihapus.', 'error' => '', 'csrf_hash' => csrf_hash()]);
    }
};
