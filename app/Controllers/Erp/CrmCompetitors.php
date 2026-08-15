<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\CrmCompetitorsModel;
use App\Models\CrmCompetitorLogsModel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CrmCompetitors extends BaseController {

    private function get_company_context()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return null;
        }
        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!$user_info) {
            return null;
        }
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
        return [
            'user_id' => $usession['sup_user_id'],
            'company_id' => $company_id,
            'user_type' => $user_info['user_type']
        ];
    }

    private function check_and_create_tables()
    {
        try {
            $db = \Config\Database::connect();
            $queries = [
                "CREATE TABLE IF NOT EXISTS `ci_crm_competitors` (
                  `competitor_id` INT(11) NOT NULL AUTO_INCREMENT,
                  `company_id` INT(11) NOT NULL DEFAULT 1,
                  `name` VARCHAR(255) NOT NULL,
                  `type_category` ENUM('kompetitor', 'partner', 'prospek', 'customer') NOT NULL DEFAULT 'kompetitor',
                  `business_category` VARCHAR(150) NULL DEFAULT NULL,
                  `address` TEXT NULL DEFAULT NULL,
                  `city` VARCHAR(100) NULL DEFAULT NULL,
                  `latitude` DECIMAL(10,8) NOT NULL DEFAULT 0.00000000,
                  `longitude` DECIMAL(11,8) NOT NULL DEFAULT 0.00000000,
                  `google_rating` DECIMAL(2,1) NULL DEFAULT 0.0,
                  `google_reviews_count` INT(11) NULL DEFAULT 0,
                  `operating_hours` VARCHAR(255) NULL DEFAULT NULL,
                  `photo_url` TEXT NULL DEFAULT NULL,
                  `description` TEXT NULL DEFAULT NULL,
                  `status` ENUM('Active', 'Monitoring', 'Targeted', 'Archived') NOT NULL DEFAULT 'Active',
                  `pic_user_id` INT(11) NULL DEFAULT NULL,
                  `website` VARCHAR(255) NULL DEFAULT NULL,
                  `google_maps_url` VARCHAR(255) NULL DEFAULT NULL,
                  `whatsapp` VARCHAR(50) NULL DEFAULT NULL,
                  `instagram` VARCHAR(255) NULL DEFAULT NULL,
                  `facebook` VARCHAR(255) NULL DEFAULT NULL,
                  `tiktok` VARCHAR(255) NULL DEFAULT NULL,
                  `linkedin` VARCHAR(255) NULL DEFAULT NULL,
                  `shopee` VARCHAR(255) NULL DEFAULT NULL,
                  `tokopedia` VARCHAR(255) NULL DEFAULT NULL,
                  `other_marketplace` VARCHAR(255) NULL DEFAULT NULL,
                  `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`competitor_id`),
                  INDEX `idx_company` (`company_id`),
                  INDEX `idx_type_category` (`type_category`),
                  INDEX `idx_city` (`city`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

                "CREATE TABLE IF NOT EXISTS `ci_crm_competitor_logs` (
                  `log_id` INT(11) NOT NULL AUTO_INCREMENT,
                  `competitor_id` INT(11) NOT NULL,
                  `company_id` INT(11) NOT NULL DEFAULT 1,
                  `user_id` INT(11) NOT NULL,
                  `log_type` ENUM('Note', 'Followup', 'Data_Update') NOT NULL DEFAULT 'Note',
                  `notes` TEXT NOT NULL,
                  `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`log_id`),
                  INDEX `idx_competitor` (`competitor_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
            ];

            foreach ($queries as $q) {
                $db->query($q);
            }

            // Check and add missing columns if upgrading
            $fields = $db->getFieldNames('ci_crm_competitors');
            if (!in_array('youtube', $fields)) {
                $db->query("ALTER TABLE `ci_crm_competitors` ADD COLUMN `youtube` VARCHAR(255) NULL DEFAULT NULL AFTER `linkedin`");
            }
            if (!in_array('other_links', $fields)) {
                $db->query("ALTER TABLE `ci_crm_competitors` ADD COLUMN `other_links` VARCHAR(255) NULL DEFAULT NULL AFTER `other_marketplace`");
            }
        } catch (\Throwable $e) {}
    }

    public function index()
    {
        $this->check_and_create_tables();

        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return redirect()->to(site_url('erp/desk'));
        }
        if ($ctx['user_type'] == 'staff' && !in_array('competitor1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $UsersModel  = new UsersModel();

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        
        $data['title'] = 'Competitor Intelligence Map | ' . $xin_system['application_name'];
        $data['path_url'] = 'crm_competitor_map';
        $data['breadcrumbs'] = 'Competitor Intelligence Map';
        
        // Staff list for PIC dropdown
        $data['staff_members'] = $UsersModel->where('company_id', $ctx['company_id'])
            ->where('user_type', 'staff')
            ->findAll();

        $data['subview'] = view('erp/crm_competitors/map_view', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function list_view()
    {
        $this->check_and_create_tables();

        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return redirect()->to(site_url('erp/desk'));
        }
        if ($ctx['user_type'] == 'staff' && !in_array('competitor1', staff_role_resource())) {
            return redirect()->to(site_url('erp/desk'));
        }

        $SystemModel = new SystemModel();
        $UsersModel  = new UsersModel();

        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['title']       = 'Daftar Lokasi Intelijen | ' . $xin_system['application_name'];
        $data['path_url']    = 'crm_competitor_list';
        $data['breadcrumbs'] = 'Daftar Lokasi Intel';

        $data['staff_members'] = $UsersModel->where('company_id', $ctx['company_id'])
            ->where('user_type', 'staff')
            ->findAll();

        $data['subview'] = view('erp/crm_competitors/list_view', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function get_markers()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['data' => []]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('competitor1', staff_role_resource())) {
            return $this->response->setJSON(['data' => []]);
        }

        $search       = trim($this->request->getGet('search') ?? '');
        $typeCategory = trim($this->request->getGet('type_category') ?? 'all');
        $businessCat  = trim($this->request->getGet('business_category') ?? 'all');
        $city         = trim($this->request->getGet('city') ?? 'all');
        $status       = trim($this->request->getGet('status') ?? 'all');
        $minRating    = floatval($this->request->getGet('min_rating') ?? 0);
        $userLat      = floatval($this->request->getGet('user_lat') ?? 0);
        $userLng      = floatval($this->request->getGet('user_lng') ?? 0);
        $radiusKm     = floatval($this->request->getGet('radius_km') ?? 0);

        $CrmCompetitorsModel = new CrmCompetitorsModel();
        $builder = $CrmCompetitorsModel->builder();
        $builder->where('company_id', $ctx['company_id']);

        if (!empty($search)) {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('business_category', $search)
                ->orLike('address', $search)
                ->orLike('city', $search)
                ->groupEnd();
        }

        if ($typeCategory !== 'all' && !empty($typeCategory)) {
            $builder->where('type_category', $typeCategory);
        }

        if ($businessCat !== 'all' && !empty($businessCat)) {
            $builder->where('business_category', $businessCat);
        }

        if ($city !== 'all' && !empty($city)) {
            $builder->like('city', $city);
        }

        if ($status !== 'all' && !empty($status)) {
            $builder->where('status', $status);
        }

        if ($minRating > 0) {
            $builder->where('google_rating >=', $minRating);
        }

        $rows = $builder->get()->getResultArray();

        $markers = [];
        foreach ($rows as $r) {
            $lat = floatval($r['latitude']);
            $lng = floatval($r['longitude']);

            // Calculate distance in km if user location is provided
            $distance = null;
            if ($userLat != 0 && $userLng != 0 && $lat != 0 && $lng != 0) {
                $earthRadius = 6371; // Earth radius in km
                $dLat = deg2rad($lat - $userLat);
                $dLng = deg2rad($lng - $userLng);
                $a = sin($dLat / 2) * sin($dLat / 2) +
                     cos(deg2rad($userLat)) * cos(deg2rad($lat)) *
                     sin($dLng / 2) * sin($dLng / 2);
                $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
                $distance = round($earthRadius * $c, 2);
            }

            // Filter radius if requested
            if ($radiusKm > 0 && $distance !== null && $distance > $radiusKm) {
                continue;
            }

            $r['distance_km'] = $distance;
            $markers[] = $r;
        }

        return $this->response->setJSON([
            'success' => true,
            'total'   => count($markers),
            'markers' => $markers
        ]);
    }

    public function read($id = null)
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('competitor1', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $CrmCompetitorsModel = new CrmCompetitorsModel();
        $CrmCompetitorLogsModel = new CrmCompetitorLogsModel();

        $comp = $CrmCompetitorsModel->where('competitor_id', $id)
            ->where('company_id', $ctx['company_id'])
            ->first();

        if (!$comp) {
            return $this->response->setJSON(['error' => 'Data tidak ditemukan.']);
        }

        $logs = $CrmCompetitorLogsModel->select('ci_crm_competitor_logs.*, ci_erp_users.first_name, ci_erp_users.last_name')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_crm_competitor_logs.user_id', 'left')
            ->where('competitor_id', $id)
            ->orderBy('log_id', 'DESC')
            ->findAll();

        return $this->response->setJSON([
            'success'    => true,
            'competitor' => $comp,
            'logs'       => $logs
        ]);
    }

    public function store()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('competitor2', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk menambah data.', 'csrf_hash' => csrf_hash()]);
        }

        $name = trim($this->request->getPost('name') ?? '');
        if (empty($name)) {
            return $this->response->setJSON(['error' => 'Nama perusahaan/kompetitor wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCompetitorsModel = new CrmCompetitorsModel();

        $data = [
            'company_id'           => $ctx['company_id'],
            'name'                 => $name,
            'type_category'        => $this->request->getPost('type_category') ?? 'kompetitor',
            'business_category'    => $this->request->getPost('business_category'),
            'address'              => $this->request->getPost('address'),
            'city'                 => $this->request->getPost('city'),
            'latitude'             => floatval($this->request->getPost('latitude') ?? 0),
            'longitude'            => floatval($this->request->getPost('longitude') ?? 0),
            'google_rating'        => floatval($this->request->getPost('google_rating') ?? 0),
            'google_reviews_count' => intval($this->request->getPost('google_reviews_count') ?? 0),
            'operating_hours'      => $this->request->getPost('operating_hours'),
            'photo_url'            => $this->request->getPost('photo_url'),
            'description'          => $this->request->getPost('description'),
            'status'               => $this->request->getPost('status') ?? 'Active',
            'pic_user_id'          => $this->request->getPost('pic_user_id') ?: null,
            'website'              => $this->request->getPost('website'),
            'google_maps_url'      => $this->request->getPost('google_maps_url'),
            'whatsapp'             => $this->request->getPost('whatsapp'),
            'instagram'            => $this->request->getPost('instagram'),
            'facebook'             => $this->request->getPost('facebook'),
            'tiktok'               => $this->request->getPost('tiktok'),
            'linkedin'             => $this->request->getPost('linkedin'),
            'youtube'              => $this->request->getPost('youtube'),
            'shopee'               => $this->request->getPost('shopee'),
            'tokopedia'            => $this->request->getPost('tokopedia'),
            'other_marketplace'    => $this->request->getPost('other_marketplace'),
            'other_links'          => $this->request->getPost('other_links'),
            'created_at'           => date('Y-m-d H:i:s'),
            'updated_at'           => date('Y-m-d H:i:s')
        ];

        if ($id = $CrmCompetitorsModel->insert($data)) {
            // log creation
            $CrmCompetitorLogsModel = new CrmCompetitorLogsModel();
            $CrmCompetitorLogsModel->insert([
                'competitor_id' => $id,
                'company_id'    => $ctx['company_id'],
                'user_id'       => $ctx['user_id'],
                'log_type'      => 'Data_Update',
                'notes'         => 'Data lokasi baru berhasil ditambahkan.',
                'created_at'    => date('Y-m-d H:i:s')
            ]);

            return $this->response->setJSON(['result' => 'Data lokasi berhasil ditambahkan!', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal menyimpan data.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function update($id = null)
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('competitor3', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk mengedit data.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCompetitorsModel = new CrmCompetitorsModel();
        $comp = $CrmCompetitorsModel->where('competitor_id', $id)->where('company_id', $ctx['company_id'])->first();
        if (!$comp) {
            return $this->response->setJSON(['error' => 'Data tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        $name = trim($this->request->getPost('name') ?? '');
        if (empty($name)) {
            return $this->response->setJSON(['error' => 'Nama wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $data = [
            'name'                 => $name,
            'type_category'        => $this->request->getPost('type_category') ?? $comp['type_category'],
            'business_category'    => $this->request->getPost('business_category'),
            'address'              => $this->request->getPost('address'),
            'city'                 => $this->request->getPost('city'),
            'latitude'             => floatval($this->request->getPost('latitude') ?? 0),
            'longitude'            => floatval($this->request->getPost('longitude') ?? 0),
            'google_rating'        => floatval($this->request->getPost('google_rating') ?? 0),
            'google_reviews_count' => intval($this->request->getPost('google_reviews_count') ?? 0),
            'operating_hours'      => $this->request->getPost('operating_hours'),
            'photo_url'            => $this->request->getPost('photo_url'),
            'description'          => $this->request->getPost('description'),
            'status'               => $this->request->getPost('status') ?? $comp['status'],
            'pic_user_id'          => $this->request->getPost('pic_user_id') ?: null,
            'website'              => $this->request->getPost('website'),
            'google_maps_url'      => $this->request->getPost('google_maps_url'),
            'whatsapp'             => $this->request->getPost('whatsapp'),
            'instagram'            => $this->request->getPost('instagram'),
            'facebook'             => $this->request->getPost('facebook'),
            'tiktok'               => $this->request->getPost('tiktok'),
            'linkedin'             => $this->request->getPost('linkedin'),
            'youtube'              => $this->request->getPost('youtube'),
            'shopee'               => $this->request->getPost('shopee'),
            'tokopedia'            => $this->request->getPost('tokopedia'),
            'other_marketplace'    => $this->request->getPost('other_marketplace'),
            'other_links'          => $this->request->getPost('other_links'),
            'updated_at'           => date('Y-m-d H:i:s')
        ];

        if ($CrmCompetitorsModel->update($id, $data) !== false) {
            $CrmCompetitorLogsModel = new CrmCompetitorLogsModel();
            $CrmCompetitorLogsModel->insert([
                'competitor_id' => $id,
                'company_id'    => $ctx['company_id'],
                'user_id'       => $ctx['user_id'],
                'log_type'      => 'Data_Update',
                'notes'         => 'Perubahan data informasi lokasi disimpan.',
                'created_at'    => date('Y-m-d H:i:s')
            ]);

            return $this->response->setJSON(['result' => 'Data berhasil diperbarui!', 'csrf_hash' => csrf_hash()]);
        } else {
            return $this->response->setJSON(['error' => 'Gagal memperbarui data.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function delete($id = null)
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('competitor4', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk menghapus data.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCompetitorsModel = new CrmCompetitorsModel();
        $comp = $CrmCompetitorsModel->where('competitor_id', $id)->where('company_id', $ctx['company_id'])->first();
        if (!$comp) {
            return $this->response->setJSON(['error' => 'Data tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCompetitorLogsModel = new CrmCompetitorLogsModel();
        $CrmCompetitorLogsModel->where('competitor_id', $id)->delete();
        $CrmCompetitorsModel->delete($id);

        return $this->response->setJSON(['result' => 'Data lokasi berhasil dihapus.', 'csrf_hash' => csrf_hash()]);
    }

    public function add_log()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }

        $competitor_id = $this->request->getPost('competitor_id');
        $notes = trim($this->request->getPost('notes') ?? '');
        $log_type = $this->request->getPost('log_type') ?? 'Note';

        if (empty($notes) || empty($competitor_id)) {
            return $this->response->setJSON(['error' => 'Catatan wajib diisi.', 'csrf_hash' => csrf_hash()]);
        }

        $CrmCompetitorLogsModel = new CrmCompetitorLogsModel();
        $CrmCompetitorLogsModel->insert([
            'competitor_id' => $competitor_id,
            'company_id'    => $ctx['company_id'],
            'user_id'       => $ctx['user_id'],
            'log_type'      => $log_type,
            'notes'         => $notes,
            'created_at'    => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON(['result' => 'Catatan internal berhasil disimpan!', 'csrf_hash' => csrf_hash()]);
    }

    public function import_excel()
    {
        $ctx = $this->get_company_context();
        if (!$ctx) {
            return $this->response->setJSON(['error' => 'Unauthorized', 'csrf_hash' => csrf_hash()]);
        }
        if ($ctx['user_type'] == 'staff' && !in_array('competitor5', staff_role_resource())) {
            return $this->response->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin untuk mengimpor data.', 'csrf_hash' => csrf_hash()]);
        }

        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid()) {
            return $this->response->setJSON(['error' => 'File Excel/CSV tidak valid.', 'csrf_hash' => csrf_hash()]);
        }

        try {
            $spreadsheet = IOFactory::load($file->getTempName());
            $sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

            $CrmCompetitorsModel = new CrmCompetitorsModel();
            $inserted = 0;

            // Skip header row
            $isHeader = true;
            foreach ($sheetData as $row) {
                if ($isHeader) {
                    $isHeader = false;
                    continue;
                }

                $name = trim($row['A'] ?? '');
                if (empty($name)) continue;

                $typeCategory = strtolower(trim($row['B'] ?? 'kompetitor'));
                if (!in_array($typeCategory, ['kompetitor', 'partner', 'prospek', 'customer'])) {
                    $typeCategory = 'kompetitor';
                }

                $data = [
                    'company_id'           => $ctx['company_id'],
                    'name'                 => $name,
                    'type_category'        => $typeCategory,
                    'business_category'    => trim($row['C'] ?? ''),
                    'address'              => trim($row['D'] ?? ''),
                    'city'                 => trim($row['E'] ?? ''),
                    'latitude'             => floatval($row['F'] ?? 0),
                    'longitude'            => floatval($row['G'] ?? 0),
                    'google_rating'        => floatval($row['H'] ?? 0),
                    'google_reviews_count' => intval($row['I'] ?? 0),
                    'operating_hours'      => trim($row['J'] ?? ''),
                    'website'              => trim($row['K'] ?? ''),
                    'google_maps_url'      => trim($row['L'] ?? ''),
                    'whatsapp'             => trim($row['M'] ?? ''),
                    'instagram'            => trim($row['N'] ?? ''),
                    'status'               => 'Active',
                    'created_at'           => date('Y-m-d H:i:s'),
                    'updated_at'           => date('Y-m-d H:i:s')
                ];

                if ($CrmCompetitorsModel->insert($data)) {
                    $inserted++;
                }
            }

            return $this->response->setJSON([
                'result'    => "Berhasil mengimpor {$inserted} data lokasi kompetitor!",
                'csrf_hash' => csrf_hash()
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON(['error' => 'Gagal membaca file Excel: ' . $e->getMessage(), 'csrf_hash' => csrf_hash()]);
        }
    }
}
