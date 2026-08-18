<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\ChecklistIndicatorModel;
use App\Models\ChecklistTemplateModel;
use App\Models\ChecklistTemplateItemModel;
use App\Models\LaptopInspectionModel;
use App\Models\LaptopInspectionDetailModel;
use App\Models\SystemModel;
use App\Models\UsersModel;

class LaptopChecklist extends BaseController
{
    protected function ensureTablesExist()
    {
        $db = \Config\Database::connect();

        // 1. Indikator
        $db->query("CREATE TABLE IF NOT EXISTS `ci_checklist_indicators` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `company_id` INT NOT NULL DEFAULT 1,
            `nama_indikator` VARCHAR(150) NOT NULL,
            `kategori` VARCHAR(50) NOT NULL DEFAULT 'Software',
            `tipe_input` VARCHAR(50) NOT NULL DEFAULT 'pass_fail',
            `deskripsi` TEXT NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NULL,
            `updated_at` DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 2. Template
        $db->query("CREATE TABLE IF NOT EXISTS `ci_checklist_templates` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `company_id` INT NOT NULL DEFAULT 1,
            `nama_template` VARCHAR(150) NOT NULL,
            `deskripsi` TEXT NULL,
            `customer_id` INT NULL DEFAULT 0,
            `rental_id` INT NULL DEFAULT 0,
            `is_default` TINYINT(1) NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NULL,
            `updated_at` DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 3. Template Items
        $db->query("CREATE TABLE IF NOT EXISTS `ci_checklist_template_items` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `template_id` INT NOT NULL,
            `indicator_id` INT NOT NULL,
            `urutan` INT NOT NULL DEFAULT 0,
            `is_required` TINYINT(1) NOT NULL DEFAULT 1,
            `catatan_petunjuk` VARCHAR(255) NULL,
            INDEX (`template_id`),
            INDEX (`indicator_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 4. Inspections Header
        $db->query("CREATE TABLE IF NOT EXISTS `ci_laptop_inspections` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `company_id` INT NOT NULL DEFAULT 1,
            `unit_id` INT NULL DEFAULT 0,
            `barcode` VARCHAR(100) NOT NULL,
            `rental_id` INT NULL DEFAULT 0,
            `template_id` INT NOT NULL,
            `nama_template` VARCHAR(150) NOT NULL,
            `nama_proyek` VARCHAR(150) NULL,
            `inspected_by_user_id` INT NOT NULL DEFAULT 0,
            `inspected_by_name` VARCHAR(150) NOT NULL,
            `overall_status` VARCHAR(50) NOT NULL DEFAULT 'Pass',
            `kondisi_unit_setelah` VARCHAR(50) NOT NULL DEFAULT 'Baik',
            `catatan_umum` TEXT NULL,
            `inspection_date` DATETIME NOT NULL,
            `created_at` DATETIME NULL,
            `updated_at` DATETIME NULL,
            INDEX (`barcode`),
            INDEX (`unit_id`),
            INDEX (`rental_id`),
            INDEX (`template_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 5. Inspection Details
        $db->query("CREATE TABLE IF NOT EXISTS `ci_laptop_inspection_details` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `inspection_id` INT NOT NULL,
            `indicator_id` INT NOT NULL,
            `nama_indikator` VARCHAR(150) NOT NULL,
            `kategori` VARCHAR(50) NOT NULL DEFAULT 'Software',
            `status_hasil` VARCHAR(50) NOT NULL DEFAULT 'OK',
            `catatan_temuan` TEXT NULL,
            `created_at` DATETIME NULL,
            INDEX (`inspection_id`),
            INDEX (`indicator_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Auto-seed indicators if empty
        $indCount = $db->table('ci_checklist_indicators')->countAllResults();
        if ($indCount == 0) {
            $now = date('Y-m-d H:i:s');
            $defaultIndicators = [
                ['Google Chrome', 'Software', 'Browser Google Chrome terinstal dan up to date'],
                ['Microsoft Office', 'Software', 'MS Office (Word, Excel, PowerPoint) terinstal dan teraktivasi'],
                ['Safe Exam Browser (SEB)', 'Software', 'Aplikasi SEB terinstal dan siap digunakan untuk ujian'],
                ['Zoom / Teams', 'Software', 'Aplikasi video conference terinstal'],
                ['Charger & Kabel Adaptor', 'Kelengkapan', 'Original/kompatibel, berfungsi normal mengisi daya'],
                ['Mouse USB / Wireless', 'Kelengkapan', 'Mouse berfungsi normal tanpa kendala klik/scroll'],
                ['Tas Laptop', 'Kelengkapan', 'Kondisi tas bersih, resleting berfungsi baik'],
                ['Kondisi Fisik / Casing', 'Fisik', 'Tidak ada pecah/retak, engsel kokoh'],
                ['Keyboard & Touchpad', 'Hardware', 'Semua tombol keyboard dan touchpad berfungsi responsif'],
                ['Layar / Display LCD', 'Hardware', 'Layar jernih, tidak ada dead pixel / garis / flicker'],
                ['Baterai (Health & Charging)', 'Hardware', 'Baterai dapat menyimpan daya minimal 2 jam'],
                ['Webcam & Mikrofon', 'Hardware', 'Kamera dan mic internal berfungsi jernih'],
                ['Port USB & Audio Jack', 'Hardware', 'Semua port mendeteksi perangkat dengan baik'],
                ['Konektivitas WiFi & Bluetooth', 'Hardware', 'Bisa terhubung ke jaringan WiFi & Bluetooth']
            ];

            foreach ($defaultIndicators as $item) {
                $db->table('ci_checklist_indicators')->insert([
                    'company_id'     => 1,
                    'nama_indikator' => $item[0],
                    'kategori'       => $item[1],
                    'tipe_input'     => 'pass_fail',
                    'deskripsi'      => $item[2],
                    'is_active'      => 1,
                    'created_at'     => $now
                ]);
            }
        }

        // Auto-seed templates if empty
        $tplCount = $db->table('ci_checklist_templates')->countAllResults();
        if ($tplCount == 0) {
            $now = date('Y-m-d H:i:s');
            $indRows = $db->table('ci_checklist_indicators')->get()->getResultArray();
            $indMap = [];
            foreach ($indRows as $r) {
                $indMap[$r['nama_indikator']] = $r['id'];
            }

            // Proyek BCA
            $db->table('ci_checklist_templates')->insert([
                'company_id'    => 1,
                'nama_template' => 'Proyek BCA',
                'deskripsi'     => 'Pemeriksaan khusus proyek rental BCA (Google Chrome, Microsoft Office, Charger)',
                'is_default'    => 0,
                'is_active'     => 1,
                'created_at'    => $now
            ]);
            $bcaId = $db->insertID();
            if (isset($indMap['Google Chrome'])) {
                $db->table('ci_checklist_template_items')->insert(['template_id' => $bcaId, 'indicator_id' => $indMap['Google Chrome'], 'urutan' => 1, 'is_required' => 1]);
            }
            if (isset($indMap['Microsoft Office'])) {
                $db->table('ci_checklist_template_items')->insert(['template_id' => $bcaId, 'indicator_id' => $indMap['Microsoft Office'], 'urutan' => 2, 'is_required' => 1]);
            }
            if (isset($indMap['Charger & Kabel Adaptor'])) {
                $db->table('ci_checklist_template_items')->insert(['template_id' => $bcaId, 'indicator_id' => $indMap['Charger & Kabel Adaptor'], 'urutan' => 3, 'is_required' => 1]);
            }

            // Proyek BNI
            $db->table('ci_checklist_templates')->insert([
                'company_id'    => 1,
                'nama_template' => 'Proyek BNI',
                'deskripsi'     => 'Pemeriksaan khusus proyek ujian BNI (Google Chrome, Microsoft Office, Safe Exam Browser, Charger)',
                'is_default'    => 0,
                'is_active'     => 1,
                'created_at'    => $now
            ]);
            $bniId = $db->insertID();
            if (isset($indMap['Google Chrome'])) {
                $db->table('ci_checklist_template_items')->insert(['template_id' => $bniId, 'indicator_id' => $indMap['Google Chrome'], 'urutan' => 1, 'is_required' => 1]);
            }
            if (isset($indMap['Microsoft Office'])) {
                $db->table('ci_checklist_template_items')->insert(['template_id' => $bniId, 'indicator_id' => $indMap['Microsoft Office'], 'urutan' => 2, 'is_required' => 1]);
            }
            if (isset($indMap['Safe Exam Browser (SEB)'])) {
                $db->table('ci_checklist_template_items')->insert(['template_id' => $bniId, 'indicator_id' => $indMap['Safe Exam Browser (SEB)'], 'urutan' => 3, 'is_required' => 1]);
            }
            if (isset($indMap['Charger & Kabel Adaptor'])) {
                $db->table('ci_checklist_template_items')->insert(['template_id' => $bniId, 'indicator_id' => $indMap['Charger & Kabel Adaptor'], 'urutan' => 4, 'is_required' => 1]);
            }

            // Standard QC
            $db->table('ci_checklist_templates')->insert([
                'company_id'    => 1,
                'nama_template' => 'Standard QC & Kelayakan Laptop',
                'deskripsi'     => 'Pemeriksaan lengkap kelayakan operasional laptop di gudang & sebelum serah terima',
                'is_default'    => 1,
                'is_active'     => 1,
                'created_at'    => $now
            ]);
            $qcId = $db->insertID();
            $seq = 1;
            foreach ($indMap as $name => $id) {
                $db->table('ci_checklist_template_items')->insert(['template_id' => $qcId, 'indicator_id' => $id, 'urutan' => $seq, 'is_required' => 1]);
                $seq++;
            }
        }
    }

    public function index()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return redirect()->to(site_url('erp/login'));
        }

        $this->ensureTablesExist();

        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        if ($user_info['user_type'] != 'company' && !in_array('checklist_templates', staff_role_resource())) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $db = \Config\Database::connect();
        
        // Templates list with item count
        $templates = $db->table('ci_checklist_templates t')
            ->select('t.*, COUNT(i.id) as total_indikator')
            ->join('ci_checklist_template_items i', 'i.template_id = t.id', 'left')
            ->groupBy('t.id')
            ->orderBy('t.is_default', 'DESC')
            ->orderBy('t.id', 'DESC')
            ->get()->getResultArray();

        // Master indicators
        $indicators = $db->table('ci_checklist_indicators')
            ->orderBy('kategori', 'ASC')
            ->orderBy('nama_indikator', 'ASC')
            ->get()->getResultArray();

        // Recent Inspections (Last 10)
        $recentInspections = $db->table('ci_laptop_inspections')
            ->orderBy('id', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        $data['title'] = 'Template Checklist Laptop | ' . ($xin_system['application_name'] ?? 'HRIS');
        $data['breadcrumbs'] = 'Template Checklist Laptop';
        $data['path_url'] = 'laptop_checklist';
        $data['templates'] = $templates;
        $data['indicators'] = $indicators;
        $data['recentInspections'] = $recentInspections;
        $data['user_info'] = $user_info;

        $data['subview'] = view('erp/rent_plan/checklist/index', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function template_detail($id)
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company' && !in_array('checklist_templates', staff_role_resource())) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $this->ensureTablesExist();

        $db = \Config\Database::connect();
        $template = $db->table('ci_checklist_templates')->where('id', $id)->get()->getRowArray();
        if (!$template) {
            $session->setFlashdata('error', 'Template tidak ditemukan.');
            return redirect()->to(site_url('erp/checklist-templates'));
        }

        $selectedItems = $db->table('ci_checklist_template_items ti')
            ->select('ti.*, ind.nama_indikator, ind.kategori, ind.deskripsi')
            ->join('ci_checklist_indicators ind', 'ind.id = ti.indicator_id')
            ->where('ti.template_id', $id)
            ->orderBy('ti.urutan', 'ASC')
            ->get()->getResultArray();

        $allIndicators = $db->table('ci_checklist_indicators')
            ->where('is_active', 1)
            ->orderBy('kategori', 'ASC')
            ->orderBy('nama_indikator', 'ASC')
            ->get()->getResultArray();

        $data['title'] = 'Kelola Indikator: ' . esc($template['nama_template']);
        $data['breadcrumbs'] = 'Kelola Template Checklist';
        $data['path_url'] = 'laptop_checklist';
        $data['template'] = $template;
        $data['selectedItems'] = $selectedItems;
        $data['allIndicators'] = $allIndicators;

        $data['subview'] = view('erp/rent_plan/checklist/template_detail', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function save_template()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return $this->response->setJSON(['status' => false, 'message' => 'Unauthorized']);
        }

        $this->ensureTablesExist();
        $db = \Config\Database::connect();

        $id = $request->getPost('id');
        $nama = trim($request->getPost('nama_template') ?? '');
        $deskripsi = trim($request->getPost('deskripsi') ?? '');
        $is_default = $request->getPost('is_default') ? 1 : 0;
        $is_active = $request->getPost('is_active') !== null ? (int)$request->getPost('is_active') : 1;

        if (empty($nama)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Nama template wajib diisi.']);
        }

        if ($is_default) {
            $db->table('ci_checklist_templates')->set('is_default', 0)->update();
        }

        $now = date('Y-m-d H:i:s');
        if (!empty($id)) {
            $db->table('ci_checklist_templates')->where('id', $id)->update([
                'nama_template' => $nama,
                'deskripsi'     => $deskripsi,
                'is_default'    => $is_default,
                'is_active'     => $is_active,
                'updated_at'    => $now
            ]);
            return $this->response->setJSON(['status' => true, 'message' => 'Template berhasil diperbarui.']);
        } else {
            $db->table('ci_checklist_templates')->insert([
                'company_id'    => 1,
                'nama_template' => $nama,
                'deskripsi'     => $deskripsi,
                'is_default'    => $is_default,
                'is_active'     => $is_active,
                'created_at'    => $now,
                'updated_at'    => $now
            ]);
            $newId = $db->insertID();
            return $this->response->setJSON(['status' => true, 'message' => 'Template baru berhasil dibuat.', 'id' => $newId]);
        }
    }

    public function delete_template()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $id = $request->getPost('id');

        $this->ensureTablesExist();
        $db = \Config\Database::connect();
        $db->table('ci_checklist_template_items')->where('template_id', $id)->delete();
        $db->table('ci_checklist_templates')->where('id', $id)->delete();

        return $this->response->setJSON(['status' => true, 'message' => 'Template berhasil dihapus.']);
    }

    public function save_template_indicators()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $templateId = (int)$request->getPost('template_id');
        $indicatorIds = $request->getPost('indicator_ids'); // array

        if (!$templateId) {
            return $this->response->setJSON(['status' => false, 'message' => 'Template ID invalid.']);
        }

        $this->ensureTablesExist();
        $db = \Config\Database::connect();

        // Delete existing and reinsert
        $db->table('ci_checklist_template_items')->where('template_id', $templateId)->delete();

        if (is_array($indicatorIds) && !empty($indicatorIds)) {
            $seq = 1;
            foreach ($indicatorIds as $indId) {
                $db->table('ci_checklist_template_items')->insert([
                    'template_id'  => $templateId,
                    'indicator_id' => (int)$indId,
                    'urutan'       => $seq++,
                    'is_required'  => 1
                ]);
            }
        }

        return $this->response->setJSON(['status' => true, 'message' => 'Daftar indikator template berhasil disimpan.']);
    }

    public function save_indicator()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $this->ensureTablesExist();
        $db = \Config\Database::connect();

        $id = $request->getPost('id');
        $nama = trim($request->getPost('nama_indikator') ?? '');
        $kategori = trim($request->getPost('kategori') ?? 'Software');
        $deskripsi = trim($request->getPost('deskripsi') ?? '');
        $is_active = $request->getPost('is_active') !== null ? (int)$request->getPost('is_active') : 1;

        if (empty($nama)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Nama indikator wajib diisi.']);
        }

        $now = date('Y-m-d H:i:s');
        if (!empty($id)) {
            $db->table('ci_checklist_indicators')->where('id', $id)->update([
                'nama_indikator' => $nama,
                'kategori'       => $kategori,
                'deskripsi'      => $deskripsi,
                'is_active'      => $is_active,
                'updated_at'     => $now
            ]);
            return $this->response->setJSON(['status' => true, 'message' => 'Indikator berhasil diperbarui.']);
        } else {
            $db->table('ci_checklist_indicators')->insert([
                'company_id'     => 1,
                'nama_indikator' => $nama,
                'kategori'       => $kategori,
                'tipe_input'     => 'pass_fail',
                'deskripsi'      => $deskripsi,
                'is_active'      => $is_active,
                'created_at'     => $now,
                'updated_at'     => $now
            ]);
            return $this->response->setJSON(['status' => true, 'message' => 'Indikator baru berhasil ditambahkan.']);
        }
    }

    public function delete_indicator()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $id = $request->getPost('id');

        $this->ensureTablesExist();
        $db = \Config\Database::connect();
        $db->table('ci_checklist_template_items')->where('indicator_id', $id)->delete();
        $db->table('ci_checklist_indicators')->where('id', $id)->delete();

        return $this->response->setJSON(['status' => true, 'message' => 'Indikator berhasil dihapus.']);
    }

    public function inspections()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company' && !in_array('checklist_inspections', staff_role_resource())) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        $this->ensureTablesExist();
        $db = \Config\Database::connect();

        $inspections = $db->table('ci_laptop_inspections i')
            ->select('i.*, (SELECT COUNT(*) FROM ci_laptop_inspection_details d WHERE d.inspection_id = i.id) as total_items, (SELECT COUNT(*) FROM ci_laptop_inspection_details d WHERE d.inspection_id = i.id AND d.status_hasil = "OK") as total_ok')
            ->orderBy('i.id', 'DESC')
            ->get()->getResultArray();

        $data['title'] = 'Audit & Riwayat Pemeriksaan Laptop';
        $data['breadcrumbs'] = 'Riwayat Checklist Pemeriksaan';
        $data['path_url'] = 'laptop_checklist_inspections';
        $data['inspections'] = $inspections;

        $data['subview'] = view('erp/rent_plan/checklist/inspections_history', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function inspection_detail($id)
    {
        $this->ensureTablesExist();
        $db = \Config\Database::connect();

        $inspection = $db->table('ci_laptop_inspections')->where('id', $id)->get()->getRowArray();
        if (!$inspection) {
            return $this->response->setJSON(['status' => false, 'message' => 'Data inspeksi tidak ditemukan.']);
        }

        $details = $db->table('ci_laptop_inspection_details')->where('inspection_id', $id)->get()->getResultArray();

        return $this->response->setJSON([
            'status'     => true,
            'inspection' => $inspection,
            'details'    => $details
        ]);
    }
}
