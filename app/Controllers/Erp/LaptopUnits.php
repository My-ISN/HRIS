<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\ProductsModel;
use App\Models\LaptopUnitsModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class LaptopUnits extends BaseController
{
    public function index()
    {
        $session = \Config\Services::session();
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        $ProductsModel = new ProductsModel();

        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }

        if ($user_info['user_type'] != 'company') {
            if (!in_array('product1', staff_role_resource()) && !in_array('rent_plan', staff_role_resource()) && !in_array('laptop_unit1', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = 'Unit Laptop | ' . $xin_system['application_name'];
        $data['path_url'] = 'laptop_units';
        $data['breadcrumbs'] = 'Unit Laptop';

        // Load all product models from mas_laptop to populate select dropdown
        $data['products'] = $ProductsModel->orderBy('nama_laptop', 'ASC')->findAll();

        // Synchronize all laptop unit statuses with active rentals & mas_laptop stock
        $this->syncAllLaptopUnitStatuses();
        
        $db = \Config\Database::connect();
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        $current_month = date('Y-m');
        $last_month = date('Y-m', strtotime('-1 month'));

        // Track Record Counts
        $pembelian_bulan_ini = $db->table('ci_laptop_units')
            ->where('company_id', $company_id)
            ->where("DATE_FORMAT(tanggal_masuk, '%Y-%m') =", $current_month)
            ->countAllResults();

        $pembelian_bulan_lalu = $db->table('ci_laptop_units')
            ->where('company_id', $company_id)
            ->where("DATE_FORMAT(tanggal_masuk, '%Y-%m') =", $last_month)
            ->countAllResults();

        // Available periods for filter dropdown
        $available_months = $db->table('ci_laptop_units')
            ->select("DATE_FORMAT(tanggal_masuk, '%Y-%m') as ym, COUNT(*) as total_unit, SUM(CASE WHEN kondisi = 'Baru' THEN 1 ELSE 0 END) as baru, SUM(CASE WHEN kondisi = 'Bekas' THEN 1 ELSE 0 END) as bekas")
            ->where('company_id', $company_id)
            ->groupBy('ym')
            ->orderBy('ym', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($available_months as &$am) {
            $am['label'] = $this->formatIndonesianMonthYear($am['ym']);
        }
        unset($am);

        $data['pembelian_bulan_ini'] = $pembelian_bulan_ini;
        $data['pembelian_bulan_lalu'] = $pembelian_bulan_lalu;
        $data['nama_bulan_ini'] = $this->formatIndonesianMonthYear($current_month);
        $data['nama_bulan_lalu'] = $this->formatIndonesianMonthYear($last_month);
        $data['available_months'] = $available_months;
        
        $data['subview'] = view('erp/inventory/key_laptop_units', $data);
        return view('erp/layout/layout_main', $data);
    }

    private function syncAllLaptopUnitStatuses()
    {
        $db = \Config\Database::connect();

        // 1. Fetch all active rentals that have barcodes
        $activeRentals = $db->table('ci_rentals')
            ->whereIn('status', ['new', 'confirmed', 'aktif', 'pengembalian', 'pending'])
            ->where('barcode IS NOT NULL')
            ->where('barcode !=', '')
            ->get()
            ->getResultArray();

        $rentedBarcodes = [];
        foreach ($activeRentals as $ar) {
            $bList = array_filter(array_map('trim', explode(',', $ar['barcode'])));
            foreach ($bList as $b) {
                if (!empty($b)) {
                    $rentedBarcodes[$b] = true;
                }
            }
        }

        // 2. Mark units that are in active rentals as 'Disewa'
        if (!empty($rentedBarcodes)) {
            $barcodes = array_keys($rentedBarcodes);
            $db->table('ci_laptop_units')
                ->whereIn('barcode', $barcodes)
                ->where('status !=', 'Rusak')
                ->update(['status' => 'Disewa']);

            // 3. Mark units currently set to 'Disewa' but NOT in active rentals back to 'Tersedia'
            $db->table('ci_laptop_units')
                ->whereNotIn('barcode', $barcodes)
                ->where('status', 'Disewa')
                ->update(['status' => 'Tersedia']);
        } else {
            // No active rentals: mark all 'Disewa' units back to 'Tersedia'
            $db->table('ci_laptop_units')
                ->where('status', 'Disewa')
                ->update(['status' => 'Tersedia']);
        }

        // 4. Synchronize mas_laptop stock with ci_laptop_units available count
        $all_laptops = $db->table('mas_laptop')->get()->getResultArray();
        foreach ($all_laptops as $lp) {
            $count = $db->table('ci_laptop_units')
                ->where('laptop_id', $lp['id'])
                ->where('status', 'Tersedia')
                ->countAllResults();
            $db->table('mas_laptop')
                ->where('id', $lp['id'])
                ->update(['stok' => $count]);
        }
    }

    public function unit_list()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        $db = \Config\Database::connect();
        $this->syncAllLaptopUnitStatuses();

        $builder = $db->table('ci_laptop_units u');
        $builder->select('u.*, p.nama_laptop, p.kode_laptop');
        $builder->join('mas_laptop p', 'u.laptop_id = p.id', 'left');
        
        // Filter by company_id if needed
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
        $builder->where('u.company_id', $company_id);
        $builder->orderBy('u.id', 'DESC');
        
        $query = $builder->get();
        $get_data = $query->getResultArray();

        $grouped = [];
        foreach ($get_data as $r) {
            $laptop_id = $r['laptop_id'];
            if (!isset($grouped[$laptop_id])) {
                $grouped[$laptop_id] = [
                    'laptop_id' => $laptop_id,
                    'nama_laptop' => $r['nama_laptop'],
                    'kode_laptop' => $r['kode_laptop'],
                    'total_units' => 0,
                    'tersedia' => 0,
                    'disewa' => 0,
                    'rusak' => 0,
                    'units' => []
                ];
            }

            $unit_id_encoded = uencode($r['id']);
            
            // Edit & Delete actions
            $edit = '';
            if (in_array('product3', staff_role_resource()) || in_array('laptop_unit3', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $edit = '<span data-toggle="tooltip" data-placement="top" title="Edit"><button type="button" class="btn icon-btn btn-sm btn-light-warning waves-effect waves-light btn-edit-unit mr-1" data-id="' . $r['id'] . '" data-token="' . $unit_id_encoded . '"><i class="feather icon-edit"></i></button></span>';
            }
            $delete = '';
            if (in_array('product4', staff_role_resource()) || in_array('laptop_unit4', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $delete = '<span data-toggle="tooltip" data-placement="top" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . $unit_id_encoded . '"><i class="feather icon-trash-2"></i></button></span>';
            }

            // Badges for Condition
            $condisi_badge = ($r['kondisi'] == 'Baru') 
                ? '<span class="badge badge-light-success">Baru</span>' 
                : '<span class="badge badge-light-warning">Bekas</span>';

            // Badges for Status
            $status = trim($r['status']);
            if ($status == 'Tersedia') {
                $status_badge = '<span class="badge badge-light-success">Tersedia</span>';
                $grouped[$laptop_id]['tersedia']++;
            } elseif ($status == 'Disewa') {
                $status_badge = '<span class="badge badge-light-info">Disewa</span>';
                $grouped[$laptop_id]['disewa']++;
            } elseif ($status == 'Rusak') {
                $status_badge = '<span class="badge badge-light-danger">Rusak</span>';
                $grouped[$laptop_id]['rusak']++;
            } else {
                $status_badge = '<span class="badge badge-light-secondary">' . esc($status) . '</span>';
            }

            $grouped[$laptop_id]['total_units']++;

            // Badge for Verified
            $verified_badge = (isset($r['verified']) && $r['verified'] == 1)
                ? '<span class="badge badge-light-success"><i class="feather icon-check-circle" style="font-size:11px;"></i> Verified</span>'
                : '<span class="badge badge-light-danger"><i class="feather icon-x-circle" style="font-size:11px;"></i> Belum Verifikasi</span>';

            $grouped[$laptop_id]['units'][] = [
                'barcode'        => esc($r['barcode']),
                'serial_number'  => esc($r['serial_number']),
                'kondisi_badge'  => $condisi_badge,
                'status_badge'   => $status_badge,
                'verified_badge' => $verified_badge,
                'tanggal_masuk'  => set_date_format($r['tanggal_masuk']),
                'catatan'        => esc($r['catatan'] ?? '--'),
                'actions'        => $edit . $delete
            ];
        }

        $data = [];
        foreach ($grouped as $g) {
            $search_keys = [];
            foreach ($g['units'] as $u) {
                $search_keys[] = $u['barcode'];
                $search_keys[] = $u['serial_number'];
            }
            $search_str = implode(' ', $search_keys);

            $data[] = [
                'model_laptop' => '<strong>' . esc($g['nama_laptop']) . '</strong><br><small class="text-muted">' . esc($g['kode_laptop']) . '</small><span style="display:none !important;">' . esc($search_str) . '</span>',
                'total_units' => '<span class="badge badge-primary font-weight-bold" style="font-size: 13px;">' . $g['total_units'] . ' Unit</span>',
                'tersedia' => '<span class="badge badge-success font-weight-bold" style="font-size: 13px;">' . $g['tersedia'] . ' Unit</span>',
                'disewa' => '<span class="badge badge-info font-weight-bold" style="font-size: 13px;">' . $g['disewa'] . ' Unit</span>',
                'rusak' => '<span class="badge badge-danger font-weight-bold" style="font-size: 13px;">' . $g['rusak'] . ' Unit</span>',
                'units' => $g['units']
            ];
        }

        $output = array(
            "data" => $data
        );
        echo json_encode($output);
        exit();
    }

    private function formatIndonesianMonthYear($ym)
    {
        $months = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
            '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        $parts = explode('-', $ym);
        if (count($parts) === 2) {
            $m = $parts[1];
            $y = $parts[0];
            return ($months[$m] ?? $m) . ' ' . $y;
        }
        return $ym;
    }

    public function track_record_list()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        $db = \Config\Database::connect();
        $builder = $db->table('ci_laptop_units u');
        $builder->select('u.*, p.nama_laptop, p.kode_laptop, us.first_name, us.last_name, us.username');
        $builder->join('mas_laptop p', 'u.laptop_id = p.id', 'left');
        $builder->join('ci_erp_users us', 'u.added_by = us.user_id', 'left');

        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
        $builder->where('u.company_id', $company_id);

        $month_filter = $this->request->getGet('month');
        if (!empty($month_filter) && $month_filter !== 'all') {
            $builder->where("DATE_FORMAT(u.tanggal_masuk, '%Y-%m') =", $month_filter);
        }

        $kondisi_filter = $this->request->getGet('kondisi');
        if (!empty($kondisi_filter) && $kondisi_filter !== 'all') {
            $builder->where('u.kondisi', $kondisi_filter);
        }

        $status_filter = $this->request->getGet('status');
        if (!empty($status_filter) && $status_filter !== 'all') {
            $builder->where('u.status', $status_filter);
        }

        $builder->orderBy('u.tanggal_masuk', 'DESC');
        $builder->orderBy('u.id', 'DESC');

        $units = $builder->get()->getResultArray();

        $data = [];
        $no = 1;
        $total_baru = 0;
        $total_bekas = 0;
        $total_tersedia = 0;
        $total_disewa = 0;
        $total_rusak = 0;

        foreach ($units as $r) {
            $unit_id_encoded = uencode($r['id']);
            
            // Edit & Delete actions
            $edit = '';
            if (in_array('product3', staff_role_resource()) || in_array('laptop_unit3', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $edit = '<span data-toggle="tooltip" data-placement="top" title="Edit"><button type="button" class="btn icon-btn btn-sm btn-light-warning waves-effect waves-light btn-edit-unit mr-1" data-id="' . $r['id'] . '" data-token="' . $unit_id_encoded . '"><i class="feather icon-edit"></i></button></span>';
            }
            $delete = '';
            if (in_array('product4', staff_role_resource()) || in_array('laptop_unit4', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $delete = '<span data-toggle="tooltip" data-placement="top" title="' . lang('Main.xin_delete') . '"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="' . $unit_id_encoded . '"><i class="feather icon-trash-2"></i></button></span>';
            }

            // Kondisi
            if ($r['kondisi'] == 'Baru') {
                $condisi_badge = '<span class="badge badge-light-success font-weight-bold">Baru</span>';
                $total_baru++;
            } else {
                $condisi_badge = '<span class="badge badge-light-warning font-weight-bold">Bekas</span>';
                $total_bekas++;
            }

            // Status
            $status = trim($r['status']);
            if ($status == 'Tersedia') {
                $status_badge = '<span class="badge badge-light-success font-weight-bold">Tersedia</span>';
                $total_tersedia++;
            } elseif ($status == 'Disewa') {
                $status_badge = '<span class="badge badge-light-info font-weight-bold">Disewa</span>';
                $total_disewa++;
            } elseif ($status == 'Rusak') {
                $status_badge = '<span class="badge badge-light-danger font-weight-bold">Rusak</span>';
                $total_rusak++;
            } else {
                $status_badge = '<span class="badge badge-light-secondary font-weight-bold">' . esc($status) . '</span>';
            }

            $added_by_name = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
            if (empty($added_by_name)) {
                $added_by_name = $r['username'] ?? 'Staff ISKOM';
            }

            $tgl_masuk_formatted = set_date_format($r['tanggal_masuk']);
            $jam_formatted = !empty($r['created_at']) ? date('H:i', strtotime($r['created_at'])) . ' WIB' : '';

            $data[] = [
                'no' => $no++,
                'tanggal_masuk' => '<div class="font-weight-bold text-dark">' . $tgl_masuk_formatted . '</div>' . ($jam_formatted ? '<small class="text-muted">' . $jam_formatted . '</small>' : ''),
                'model_laptop' => '<strong>' . esc($r['nama_laptop'] ?? 'Unit #' . $r['laptop_id']) . '</strong><br><small class="text-muted">' . esc($r['kode_laptop'] ?? '') . '</small>',
                'barcode' => '<span class="badge badge-light-dark font-weight-bold" style="font-family: monospace; font-size:12px;">' . esc($r['barcode']) . '</span>',
                'serial_number' => '<span class="text-muted font-weight-normal" style="font-family: monospace;">' . esc($r['serial_number'] ?: '--') . '</span>',
                'kondisi' => $condisi_badge,
                'status' => $status_badge,
                'added_by' => '<span class="text-secondary"><i class="feather icon-user mr-1 text-muted" style="font-size:11px;"></i>' . esc($added_by_name) . '</span>',
                'catatan' => esc($r['catatan'] ?: '--'),
                'actions' => $edit . $delete
            ];
        }

        $output = [
            'data' => $data,
            'summary' => [
                'total' => count($units),
                'baru' => $total_baru,
                'bekas' => $total_bekas,
                'tersedia' => $total_tersedia,
                'disewa' => $total_disewa,
                'rusak' => $total_rusak
            ]
        ];

        echo json_encode($output);
        exit();
    }

    public function track_record_stats()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            echo json_encode(['status' => false]);
            exit();
        }

        $UsersModel = new UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        $db = \Config\Database::connect();
        $current_month = date('Y-m');
        $last_month = date('Y-m', strtotime('-1 month'));

        $this_month_total = $db->table('ci_laptop_units')
            ->where('company_id', $company_id)
            ->where("DATE_FORMAT(tanggal_masuk, '%Y-%m') =", $current_month)
            ->countAllResults();

        $this_month_baru = $db->table('ci_laptop_units')
            ->where('company_id', $company_id)
            ->where("DATE_FORMAT(tanggal_masuk, '%Y-%m') =", $current_month)
            ->where('kondisi', 'Baru')
            ->countAllResults();

        $this_month_bekas = $db->table('ci_laptop_units')
            ->where('company_id', $company_id)
            ->where("DATE_FORMAT(tanggal_masuk, '%Y-%m') =", $current_month)
            ->where('kondisi', 'Bekas')
            ->countAllResults();

        $last_month_total = $db->table('ci_laptop_units')
            ->where('company_id', $company_id)
            ->where("DATE_FORMAT(tanggal_masuk, '%Y-%m') =", $last_month)
            ->countAllResults();

        $total_units = $db->table('ci_laptop_units')
            ->where('company_id', $company_id)
            ->countAllResults();

        $tersedia = $db->table('ci_laptop_units')
            ->where('company_id', $company_id)
            ->where('status', 'Tersedia')
            ->countAllResults();

        $disewa = $db->table('ci_laptop_units')
            ->where('company_id', $company_id)
            ->where('status', 'Disewa')
            ->countAllResults();

        $rusak = $db->table('ci_laptop_units')
            ->where('company_id', $company_id)
            ->where('status', 'Rusak')
            ->countAllResults();

        echo json_encode([
            'status' => true,
            'total_units' => $total_units,
            'tersedia' => $tersedia,
            'disewa' => $disewa,
            'rusak' => $rusak,
            'pembelian_bulan_ini' => $this_month_total,
            'pembelian_bulan_ini_baru' => $this_month_baru,
            'pembelian_bulan_ini_bekas' => $this_month_bekas,
            'pembelian_bulan_lalu' => $last_month_total,
            'nama_bulan_ini' => $this->formatIndonesianMonthYear($current_month),
            'nama_bulan_lalu' => $this->formatIndonesianMonthYear($last_month)
        ]);
        exit();
    }

    public function store()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
            
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company' && !in_array('product2', staff_role_resource()) && !in_array('laptop_unit2', staff_role_resource())) {
                $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                $this->output($Return);
            }

            $rules = [
                'laptop_id' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Produk laptop wajib dipilih']
                ],
                'barcode' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Barcode/QR wajib diisi']
                ],
                'serial_number' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Serial Number wajib diisi']
                ],
                'kondisi' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Kondisi wajib diisi']
                ],
                'status' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Status wajib diisi']
                ],
                'tanggal_masuk' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Tanggal masuk wajib diisi']
                ]
            ];

            if (!$this->validate($rules)) {
                $Return['error'] = $validation->getError('laptop_id') 
                    ?: $validation->getError('barcode') 
                    ?: $validation->getError('serial_number') 
                    ?: $validation->getError('kondisi') 
                    ?: $validation->getError('status') 
                    ?: $validation->getError('tanggal_masuk');
                $this->output($Return);
            } else {
                $laptop_id = $this->request->getPost('laptop_id', FILTER_SANITIZE_NUMBER_INT);
                $barcode = $this->request->getPost('barcode', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $serial_number = $this->request->getPost('serial_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $kondisi = $this->request->getPost('kondisi', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $status = $this->request->getPost('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $tanggal_masuk = $this->request->getPost('tanggal_masuk', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $catatan = $this->request->getPost('catatan', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

                $LaptopUnitsModel = new LaptopUnitsModel();

                // Manual unique check for barcode
                $check = $LaptopUnitsModel->where('barcode', $barcode)->first();
                if ($check) {
                    $Return['error'] = "Barcode/QR sudah terdaftar untuk unit lain.";
                    $this->output($Return);
                }

                $UsersModel = new UsersModel();
                $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
                $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

                $data = [
                    'laptop_id' => $laptop_id,
                    'barcode' => $barcode,
                    'serial_number' => $serial_number,
                    'kondisi' => $kondisi,
                    'status' => $status,
                    'tanggal_masuk' => $tanggal_masuk,
                    'catatan' => $catatan,
                    'company_id' => $company_id,
                    'added_by' => $usession['sup_user_id'],
                    'created_at' => date('Y-m-d H:i:s'),
                ];

                $result = $LaptopUnitsModel->insert($data);
                $Return['csrf_hash'] = csrf_hash();
                if ($result) {
                    $Return['result'] = "Unit Laptop berhasil ditambahkan.";
                    // Sync stock
                    $db = \Config\Database::connect();
                    $count = $db->table('ci_laptop_units')
                        ->where('laptop_id', $laptop_id)
                        ->where('status', 'Tersedia')
                        ->countAllResults();
                    $db->table('mas_laptop')->where('id', $laptop_id)->update(['stok' => $count]);
                } else {
                    $Return['error'] = lang('Main.xin_error_msg');
                }
                $this->output($Return);
            }
        }
    }

    public function read_unit()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $id = $this->request->getGet('id', FILTER_SANITIZE_NUMBER_INT);
        $LaptopUnitsModel = new LaptopUnitsModel();
        $unit = $LaptopUnitsModel->find($id);

        if (!$unit) {
            $this->output(['error' => 'Data unit tidak ditemukan']);
        }

        // Add encoded token
        $unit['token'] = uencode($unit['id']);

        $this->output($unit);
    }

    public function update()
    {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        if ($this->request->getPost('type') === 'edit_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
            
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company' && !in_array('product3', staff_role_resource()) && !in_array('laptop_unit3', staff_role_resource())) {
                $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                $this->output($Return);
            }

            $rules = [
                'token' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Token tidak valid']
                ],
                'laptop_id' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Produk laptop wajib dipilih']
                ],
                'barcode' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Barcode/QR wajib diisi']
                ],
                'serial_number' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Serial Number wajib diisi']
                ],
                'kondisi' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Kondisi wajib diisi']
                ],
                'status' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Status wajib diisi']
                ],
                'tanggal_masuk' => [
                    'rules' => 'required',
                    'errors' => ['required' => 'Tanggal masuk wajib diisi']
                ]
            ];

            if (!$this->validate($rules)) {
                $Return['error'] = $validation->getError('token')
                    ?: $validation->getError('laptop_id') 
                    ?: $validation->getError('barcode') 
                    ?: $validation->getError('serial_number') 
                    ?: $validation->getError('kondisi') 
                    ?: $validation->getError('status') 
                    ?: $validation->getError('tanggal_masuk');
                $this->output($Return);
            } else {
                $id = udecode($this->request->getPost('token', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
                $laptop_id = $this->request->getPost('laptop_id', FILTER_SANITIZE_NUMBER_INT);
                $barcode = $this->request->getPost('barcode', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $serial_number = $this->request->getPost('serial_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $kondisi = $this->request->getPost('kondisi', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $status = $this->request->getPost('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $tanggal_masuk = $this->request->getPost('tanggal_masuk', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                $catatan = $this->request->getPost('catatan', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

                $LaptopUnitsModel = new LaptopUnitsModel();
                $oldUnit = $LaptopUnitsModel->find($id);
                $oldLaptopId = $oldUnit ? $oldUnit['laptop_id'] : null;

                // Manual unique check for barcode excluding current ID
                $check = $LaptopUnitsModel->where('barcode', $barcode)->where('id !=', $id)->first();
                if ($check) {
                    $Return['error'] = "Barcode/QR sudah terdaftar untuk unit lain.";
                    $this->output($Return);
                }

                $data = [
                    'laptop_id' => $laptop_id,
                    'barcode' => $barcode,
                    'serial_number' => $serial_number,
                    'kondisi' => $kondisi,
                    'status' => $status,
                    'tanggal_masuk' => $tanggal_masuk,
                    'catatan' => $catatan,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];

                $result = $LaptopUnitsModel->update($id, $data);
                $Return['csrf_hash'] = csrf_hash();
                if ($result) {
                    $Return['result'] = "Unit Laptop berhasil diperbarui.";
                    
                    // Sync stock for current laptop_id
                    $db = \Config\Database::connect();
                    $countCurrent = $db->table('ci_laptop_units')
                        ->where('laptop_id', $laptop_id)
                        ->where('status', 'Tersedia')
                        ->countAllResults();
                    $db->table('mas_laptop')->where('id', $laptop_id)->update(['stok' => $countCurrent]);

                    // Sync stock for old laptop_id if it was different
                    if ($oldLaptopId && $oldLaptopId != $laptop_id) {
                        $countOld = $db->table('ci_laptop_units')
                            ->where('laptop_id', $oldLaptopId)
                            ->where('status', 'Tersedia')
                            ->countAllResults();
                        $db->table('mas_laptop')->where('id', $oldLaptopId)->update(['stok' => $countOld]);
                    }
                } else {
                    $Return['error'] = lang('Main.xin_error_msg');
                }
                $this->output($Return);
            }
        }
    }

    public function delete()
    {
        if ($this->request->getPost('type') === 'delete_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => csrf_hash());
            $session = \Config\Services::session();
            
            if (!$session->has('sup_username')) {
                return redirect()->to(site_url('erp/login'));
            }

            $usession = $session->get('sup_username');
            $UsersModel = new UsersModel();
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            if ($user_info['user_type'] != 'company' && !in_array('product4', staff_role_resource()) && !in_array('laptop_unit4', staff_role_resource())) {
                $Return['error'] = lang('Dashboard.xin_error_unauthorized_module');
                $this->output($Return);
            }

            $id = udecode($this->request->getPost('_token', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
            $LaptopUnitsModel = new LaptopUnitsModel();
            
            // Get old unit for stock syncing
            $unit = $LaptopUnitsModel->find($id);
            $laptop_id = $unit ? $unit['laptop_id'] : null;

            $result = $LaptopUnitsModel->delete($id);
            $Return['csrf_hash'] = csrf_hash();
            
            if ($result) {
                $Return['result'] = "Unit Laptop berhasil dihapus.";
                if ($laptop_id) {
                    // Sync stock
                    $db = \Config\Database::connect();
                    $count = $db->table('ci_laptop_units')
                        ->where('laptop_id', $laptop_id)
                        ->where('status', 'Tersedia')
                        ->countAllResults();
                    $db->table('mas_laptop')->where('id', $laptop_id)->update(['stok' => $count]);
                }
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }
            
            $this->output($Return);
        }
    }
}
