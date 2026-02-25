<?php

namespace App\Controllers\Erp;

use CodeIgniter\I18n\Time;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\Files\UploadedFile;

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\TasksModel;
use App\Models\ActivityModel;
use App\Models\ProjectsModel;
use App\Models\ProjectbugsModel;
use App\Models\SmstemplatesModel;
use App\Models\ProjectnotesModel;
use App\Models\ProjectfilesModel;
use App\Models\EmailtemplatesModel;
use App\Models\ProjecttimelogsModel;
use App\Models\ProjectdiscussionModel;
use App\Models\ConstantsModel;
use App\Models\LaptopModel;
use App\Models\LaptoppriceModel;
use App\Models\ProductsModel;
use App\Models\ProductsssModel;

use App\Models\WilayahModel;
use App\Models\RentalModel;
use App\Models\RentalItemModel;
use CodeIgniter\Controller;

class RentalController extends BaseController
{
    // app/Controllers/Erp/RentalController.php

    public function index()
    {
        // load helper agar fungsi tersedia
        helper('invoice');
        $RolesModel = new RolesModel();
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        //$AssetsModel = new AssetsModel();
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff' && $user_info['user_type'] != 'customer') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        // if($user_info['user_type'] != 'company'){
        //     if(!in_array('project1',staff_role_resource())) {
        //         $session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
        //         return redirect()->to(site_url('erp/desk'));
        //     }
        // }
        // generate satu order number
        $data['order_number'] = generate_random_transaction_id();

        // ambil data rental atau projects sesuai kebutuhan
        $rentalModel         = new \App\Models\RentalModel();
        $data['rentals']     = $rentalModel->orderBy('created_at', 'DESC')->paginate(10);
        $data['pager']       = $rentalModel->pager;

        // … data lain yang diperlukan …

        $usession = $session->get('sup_username');
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['title'] = lang('Dashboard.left_projects') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'rental';
        $data['breadcrumbs'] = lang('Dashboard.left_projects');

        $data['subview'] = view('erp/projects/rental_list', $data);
        return view('erp/layout/layout_main', $data); //page load
    }

    // Controller: RentalsController.php
    public function getLaptopPrice($kode_laptop)
    {
        $db = \Config\Database::connect();
        $builder = $db->table('ci_laptop_prices');

        // Ambil harga pertama berdasarkan kode_laptop
        $result = $builder->where('kode_laptop', $kode_laptop)->orderBy('price_id', 'ASC')->get()->getRow();

        if ($result) {
            return $this->response->setJSON([
                'success' => true,
                'price_per_unit' => $result->price_per_unit
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Harga tidak ditemukan.'
            ]);
        }
    }

    public function edit($id)
    {
        $RentalModel = new \App\Models\RentalModel();

        $rental = $RentalModel->find($id);

        if (!$rental) {
            return 'Rental tidak ditemukan.';
        }

        $data['subview'] = view('erp/projects/edit_rental', $data);
        return view('erp/layout/layout_main', ['rental' => $rental]);
    }


    public function update($id)
    {
        $RentalModel = new \App\Models\RentalModel();
        $RentalItemModel = new \App\Models\RentalItemModel();
        $post = $this->request->getPost();

        // Hitung ulang due date jika extend_days diisi
        $invoiceDueDate = $post['invoice_due_date'];
        if (!empty($post['extend_days']) && is_numeric($post['extend_days'])) {
            $invoiceDueDate = date('Y-m-d', strtotime($invoiceDueDate . ' + ' . intval($post['extend_days']) . ' days'));
        }

        $jaminan = $post['jaminan_pribadi'] ?? [];

        $data = [
            'invoice_number' => $post['order_number'],
            'invoice_date' => $post['invoice_date'],
            'invoice_due_date' => $invoiceDueDate,
            'nama_pribadi' => $post['nama_pribadi'],
            'whatsapp' => $post['whatsapp'],
            'status' => $post['status'],
            'provinsi_ktp' => $post['province_ktp_name'],
            'kabupaten_ktp' => $post['regency_ktp_name'],
            'kecamatan_ktp' => $post['district_ktp_name'],
            'desa_ktp' => $post['village_ktp_name'],
            'provinsi_ktp_id' => $post['province_ktp_id'],
            'kabupaten_ktp_id' => $post['regency_ktp_id'],
            'kecamatan_ktp_id' => $post['district_ktp_id'],
            'desa_ktp_id' => $post['village_ktp_id'],
            'provinsi_current' => $post['province_current_name'],
            'kabupaten_current' => $post['regency_current_name'],
            'kecamatan_current' => $post['district_current_name'],
            'desa_current' => $post['village_current_name'],
            'provinsi_current_id' => $post['province_current_id'],
            'kabupaten_current_id' => $post['regency_current_id'],
            'kecamatan_current_id' => $post['district_current_id'],
            'desa_current_id' => $post['village_current_id'],
            'jenis_sewa' => $post['jenis_sewa'],
            'jaminan_tambahan' => json_encode($jaminan),
            'notes' => $post['notes']
        ];

        $RentalModel->update($id, $data);

        return redirect()->to('erp/rentals/detail/' . $id)->with('success', 'Rental berhasil diperbarui.');
    }


    public function updatePaymentStatus()
    {
        if ($this->request->isAJAX()) {
            $data = $this->request->getJSON();

            $rentalId = $data->rental_id ?? null;
            $status = $data->payment_status ?? null;

            if (!$rentalId || !$status) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Missing rental ID or payment status'
                ]);
            }

            $rentalModel = new RentalModel();

            $updated = $rentalModel->update($rentalId, ['payment_status' => $status]);

            return $this->response->setJSON([
                'success' => $updated,
                'message' => $updated ? 'Payment status updated.' : 'Update failed.'
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Invalid request'
        ]);
    }

    public function create()
    {
        $session = \Config\Services::session();
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $ConstantsModel = new ConstantsModel();
        $WilayahModel = new \App\Models\WilayahModel();
        $PriceModel = new \App\Models\LaptoppriceModel();
        $data['price_ranges'] = $PriceModel->findAll(); // Kirim semua ke view


        $usession = $session->get('sup_username');
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        try {
            $data['provinces'] = $WilayahModel->getProvinces();
            $data['regencies'] = $WilayahModel->getAllRegencies();
            $data['districts'] = $WilayahModel->getAllDistricts();
            $data['villages'] = $WilayahModel->getAllVillages();
        } catch (\Exception $e) {
            log_message('error', 'Error getting wilayah data: ' . $e->getMessage());
            $session->setFlashdata('error', 'Database wilayah belum terinstall');
            return redirect()->back();
        }

        helper('invoice');
        $data['order_number'] = generate_random_transaction_id();

        if ($user_info['user_type'] === 'company') {
            $data['customers'] = $UsersModel->where('user_type', 'customer')->findAll();
        } else {
            $data['customers'] = [$user_info];
        }

        $ProductsssModel = new \App\Models\ProductsssModel();

        // ✅ Ambil SEMUA produk, tanpa filter
        $data['laptops'] = $ProductsssModel->findAll();

        // Jaminan
        $data['jaminan'] = $ConstantsModel
            ->where('company_id', $user_info['user_type'] === 'staff' ? $user_info['company_id'] : $usession['sup_user_id'])
            ->where('type', 'guarantee')
            ->findAll();

        $ProductsssModel = new \App\Models\ProductsssModel();

        if ($user_info['user_type'] === 'staff') {
            $data['laptops'] = $ProductsssModel->getAllWithSpecs($user_info['company_id']);
        } else {
            $data['laptops'] = $ProductsssModel->getAllWithSpecs($usession['sup_user_id']);
        }




        $jaminan_pribadi = $ConstantsModel
            ->where('company_id', $user_info['user_type'] === 'staff' || $user_info['user_type'] === 'customer'
                ? $user_info['company_id'] : $usession['sup_user_id'])
            ->where('type', 'guarantee')
            ->where('field_one', 'pribadi')
            ->orderBy('constants_id', 'ASC')
            ->findAll();

        $data['jaminan_perusahaan'] = $ConstantsModel
            ->where('company_id', $user_info['user_type'] === 'staff' || $user_info['user_type'] === 'customer'
                ? $user_info['company_id'] : $usession['sup_user_id'])
            ->where('type', 'guarantee')
            ->like('category_name', 'Perusahaan', 'both')
            ->findAll();

        $data['user'] = $user_info;

        $data['title'] = lang('Inventory.xin_create_new_rental') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'create_order';
        $data['breadcrumbs'] = lang('Inventory.xin_create_new_rental');
        $data['subview'] = view('erp/projects/create_rental', $data);

        return view('erp/layout/layout_main', $data);
    }

    public function delete($id)
    {
        $RentalModel = new \App\Models\RentalModel();

        // Check if rental exists
        if (!$RentalModel->find($id)) {
            return redirect()->to(site_url('erp/rentals-list'))
                ->with('error', 'Data tidak ditemukan.');
        }

        try {
            // Delete the rental
            $RentalModel->delete($id);

            return redirect()->to(site_url('erp/rentals-list'))
                ->with('success', 'Rental berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->to(site_url('erp/rentals-list'))
                ->with('error', 'Terjadi kesalahan saat menghapus data.');
        }
    }


    public function detail($id)
    {
        $RentalModel = new \App\Models\RentalModel();
        $rental = $RentalModel->find($id);

        if (!$rental) {
            return redirect()->back()->with('error', 'Rental not found');
        }

        $ConstantsModel = new \App\Models\ConstantsModel();
        $UsersModel = new \App\Models\UsersModel();

        $ConstantsModel = new \App\Models\ConstantsModel();

        // Get all necessary data first
        $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();


        $ProductsssModel = new \App\Models\ProductsssModel();

        $data['laptops'] = $ProductsssModel->findAll();

        // Jaminan
        $data['jaminan'] = $ConstantsModel
            ->where('company_id', $user_info['user_type'] === 'staff' ? $user_info['company_id'] : $usession['sup_user_id'])
            ->where('type', 'guarantee')
            ->findAll();

        $ProductsssModel = new \App\Models\ProductsssModel();

        if ($user_info['user_type'] === 'staff') {
            $data['laptops'] = $ProductsssModel->getAllWithSpecs($user_info['company_id']);
        } else {
            $data['laptops'] = $ProductsssModel->getAllWithSpecs($usession['sup_user_id']);
        }

        // Buat mapping product_id => product_name
        $laptopNames = [];
        foreach ($data['laptops'] as $laptop) {
            $laptopNames[$laptop['product_id']] = $laptop['product_name'];
        }


        $jaminan_pribadi = $ConstantsModel->where('type', 'jaminan_pribadi')->findAll();
        $jaminan_perusahaan = $ConstantsModel->where('type', 'jaminan_perusahaan')->findAll();


        // Process guarantees
        $jaminanNames = [];
        if (!empty($rental['jaminan_tambahan'])) {
            $jaminanIds = json_decode($rental['jaminan_tambahan'], true);
            if (is_array($jaminanIds)) {
                $jaminans = $ConstantsModel
                    ->whereIn('constants_id', $jaminanIds)
                    ->findAll();

                foreach ($jaminans as $j) {
                    $jaminanNames[] = $j['category_name'];
                }
            }
        }

        // Get region data
        $kabupatenJson = file_get_contents('https://www.emsifa.com/api-wilayah-indonesia/api/regencies/51.json');
        $kabupatenList = json_decode($kabupatenJson, true);

        // Hitung total hari rental
        $startDate = new \DateTime($rental['invoice_date']);
        $endDate = new \DateTime($rental['invoice_due_date']);
        $interval = $startDate->diff($endDate);
        $totalHari = $interval->days;

        $db = \Config\Database::connect();
        $builder = $db->table('ci_laptop_prices');
        $builder->where('min_qty <=', $totalHari);
        $builder->groupStart()
            ->where('max_qty >=', $totalHari)
            ->orWhere('max_qty IS NULL')
            ->groupEnd();
        $builder->orderBy('min_qty', 'DESC');

        $query = $builder->get(1);
        $priceRow = $query->getRow();

        if ($priceRow) {
            $unitPrice = (int) $priceRow->price_per_unit;
            $totalPrice = $unitPrice * $totalHari; // <--- INI YANG PENTING
        } else {
            $unitPrice = 0;
            $totalPrice = 0;
        }


        // Prepare the final data array
        $data = [
            'title' => 'Rental Details',
            'rental' => $rental,

            'laptopNames' => $laptopNames,
            'jaminanNames' => $jaminanNames,
            'user_info' => $user_info,
            'selectedJaminanIds' => $jaminanIds ?? [],
            'totalHari' => $totalHari,
            'jaminan_pribadi' => $jaminan_pribadi,
            'jaminan_perusahaan' => $jaminan_perusahaan,
            'tipe_penyewa' => $rental['jenis_sewa'], // biar bisa tahu apakah pribadi/perusahaan
            'totalPrice' => $totalPrice,
            'unitPrice' => $unitPrice,
            'laptops' => $data['laptops'],
            'region_data' => [
                'ktp' => [
                    'province_id' => $rental['province_ktp_id'] ?? '',
                    'regency_id' => $rental['regency_ktp_id'] ?? '',
                    'district_id' => $rental['district_ktp_id'] ?? '',
                    'village_id' => $rental['village_ktp_id'] ?? ''
                ],
                'current' => [
                    'province_id' => $rental['province_current_id'] ?? '',
                    'regency_id' => $rental['regency_current_id'] ?? '',
                    'district_id' => $rental['district_current_id'] ?? '',
                    'village_id' => $rental['village_current_id'] ?? ''
                ]
            ]
        ];

        $data['subview'] = view('erp/projects/rental_detail', $data);
        return view('erp/layout/layout_main', $data);
    }


    public function invoice($id)
    {

        $RentalModel = new \App\Models\RentalModel();
        $rental = $RentalModel->find($id);

        if (!$rental) {
            return redirect()->back()->with('error', 'Rental not found');
        }

        $ConstantsModel = new \App\Models\ConstantsModel();
        $UsersModel = new \App\Models\UsersModel();
        $LaptopModel = new \App\Models\LaptopModel();
        $LaptopPriceModel = new LaptoppriceModel();
        // Ambil user info
        $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();



        // Ambil nama jaminan
        $jaminanNames = [];
        if (!empty($rental['jaminan_tambahan'])) {
            $jaminanIds = json_decode($rental['jaminan_tambahan'], true);
            if (is_array($jaminanIds)) {
                $jaminans = $ConstantsModel
                    ->whereIn('constants_id', $jaminanIds)
                    ->findAll();

                foreach ($jaminans as $j) {
                    $jaminanNames[] = $j['category_name'];
                }
            }
        }

        $ProductsssModel = new \App\Models\ProductsssModel();

        if ($user_info['user_type'] === 'staff') {
            $data['laptops'] = $ProductsssModel->getAllWithSpecs($user_info['company_id']);
        } else {
            $data['laptops'] = $ProductsssModel->getAllWithSpecs($usession['sup_user_id']);
        }

        $laptopNames = [];
        foreach ($data['laptops'] as $laptop) {
            $laptopNames[$laptop['product_id']] = $laptop['product_name'];
        }

        // Hitung total hari rental
        $startDate = new \DateTime($rental['invoice_date']);
        $endDate = new \DateTime($rental['invoice_due_date']);
        $interval = $startDate->diff($endDate);
        $totalHari = $interval->days;

        $db = \Config\Database::connect();
        $builder = $db->table('ci_laptop_prices');
        $builder->where('min_qty <=', $totalHari);
        $builder->groupStart()
            ->where('max_qty >=', $totalHari)
            ->orWhere('max_qty IS NULL')
            ->groupEnd();
        $builder->orderBy('min_qty', 'DESC');

        $query = $builder->get(1);
        $priceRow = $query->getRow();

        if ($priceRow) {
            $unitPrice = (int) $priceRow->price_per_unit;
            $totalPrice = $unitPrice * $totalHari; // <--- INI YANG PENTING
        } else {
            $unitPrice = 0;
            $totalPrice = 0;
        }


        // Kirim data ke view
        $data = [
            'title' => 'Rental Invoice',
            'rental' => $rental, // Make sure this is included
            'laptops' => $data['laptops'],
            'laptopNames' => $laptopNames,
            'jaminanNames' => $jaminanNames,
            'user_info' => $user_info,
            'totalHari' => $totalHari,
            'totalPrice' => $totalPrice,
            'unitPrice' => $unitPrice,
            'region_data' => [
                'ktp' => [
                    'province_id' => $rental['province_ktp_id'] ?? '',
                    'regency_id' => $rental['regency_ktp_id'] ?? '',
                    'district_id' => $rental['district_ktp_id'] ?? '',
                    'village_id' => $rental['village_ktp_id'] ?? ''
                ],
                'current' => [
                    'province_id' => $rental['province_current_id'] ?? '',
                    'regency_id' => $rental['regency_current_id'] ?? '',
                    'district_id' => $rental['district_current_id'] ?? '',
                    'village_id' => $rental['village_current_id'] ?? ''
                ]
            ]
        ];


        $rental = $RentalModel->find($id);

        $data['subview'] = view('erp/projects/rental_invoice', $data);

        return view('erp/layout/pre_layout_main', $data);
    }

    public function ktp($id)
    {

        $RentalModel = new \App\Models\RentalModel();
        $rental = $RentalModel->find($id);

        if (!$rental) {
            return redirect()->back()->with('error', 'Rental not found');
        }

        // Ambil user info

        // Kirim data ke view
        $data = [
            'title' => 'Rental KTP',

            'rental' => $rental, // Make sure this is included


        ];


        $rental = $RentalModel->find($id);

        $data['subview'] = view('erp/projects/rental_ktp', $data);

        return view('erp/layout/pre_layout_main', $data);
    }

    public function store()
    {
        $rentalModel      = new RentalModel();
        $rentalItemModel  = new RentalItemModel();


        $uploadPath = FCPATH . 'uploads/rentals/';

        $ktpFile = $this->request->getFile('file_ktp');
        $npwpFile = $this->request->getFile('file_npwp');
        $poFile = $this->request->getFile('file_po');
        //  jaminan:
        $post = $this->request->getPost();
        $jaminan = ($post['jenis_sewa'] === 'pribadi')
            ? ($post['jaminan_pribadi'] ?? [])
            : ($post['jaminan_perusahaan'] ?? []);

        // Persiapan data rental
        $rentalData = [
            'renter_id'         => $post['customer'],
            'invoice_number'    => $post['order_number'],
            'invoice_date'      => $post['invoice_date'],
            'invoice_due_date'  => date('Y-m-d', strtotime($post['invoice_date'] . ' + ' . $post['invoice_due_date'] . ' days')),
            'notes'             => $post['notes'],
            'whatsapp'          => $post['whatsapp'],
            'jenis_sewa'        => $post['jenis_sewa'],
            'nama_pribadi'      => $post['nama_pribadi'] ?? null,
            'nik_pribadi'       => $post['nik_pribadi'] ?? null,
            'nama_perusahaan'   => $post['nama_perusahaan'] ?? null,
            'npwp'              => $post['npwp'] ?? null,
            'domisili'          => $post['domisili'] ?? null,
            'provinsi_ktp'      => $post['province_ktp_name'],
            'kabupaten_ktp'     => $post['regency_ktp_name'],
            'kecamatan_ktp'     => $post['district_ktp_name'],
            'desa_ktp'          => $post['village_ktp_name'],
            'provinsi_current'  => $post['province_current_name'],
            'kabupaten_current' => $post['regency_current_name'],
            'kecamatan_current' => $post['district_current_name'],
            'desa_current'      => $post['village_current_name'],
            'total_laptop'      => $post['total_laptop'],
            'laptop_id'         => $post['laptop_id'],
            'jaminan_tambahan'  => json_encode($jaminan),
            'status'            => 'pending',
        ];

        // Ambil file KTP berdasarkan jenis_sewa
        if ($post['jenis_sewa'] === 'pribadi') {
            $ktpFile = $this->request->getFile('file_ktp_pribadi');
        } else {
            $ktpFile = $this->request->getFile('file_ktp_perusahaan');
        }

        // Upload KTP
        if ($ktpFile && $ktpFile->isValid()) {
            $newName = $ktpFile->getRandomName();
            $ktpFile->move($uploadPath, $newName);
            $rentalData['file_ktp'] = $newName; // tetap simpan di kolom file_ktp
        }


        // Upload NPWP (untuk perusahaan)
        if ($npwpFile->isValid()) {
            $newName = $npwpFile->getRandomName();
            $npwpFile->move($uploadPath, $newName);
            $rentalData['file_npwp'] = $newName;
        }

        // Upload PO (untuk perusahaan)
        if ($poFile->isValid()) {
            $newName = $poFile->getRandomName();
            $poFile->move($uploadPath, $newName);
            $rentalData['file_po'] = $newName;
        }

        if (!$rentalModel->insert($rentalData)) {
            log_message('error', 'Insert rental gagal: ' . json_encode($rentalModel->errors()));
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data rental.');
        }
        $rentalId = $rentalModel->getInsertID();


        // Simpan detail item rental
        $products     = $post['product_id'] ?? [];
        $quantities   = $post['qty'] ?? [];
        $daysRent     = $post['days'] ?? [];
        $totalPrices  = $post['total_price'] ?? [];

        for ($i = 0; $i < count($products); $i++) {
            $rentalItemModel->insert([
                'rental_id'   => $rentalId,
                'product_id'  => $products[$i],
                'quantity'    => $quantities[$i],
                'days_rent'   => $daysRent[$i],
                'total_price' => $totalPrices[$i],
            ]);
        }

        return redirect()->to(site_url('erp/rentals-list'))->with('success', 'Data sewa berhasil disimpan.');
    }



    public function update_status($id)
    {
        $rentalModel = new \App\Models\RentalModel();
        $post = $this->request->getPost();

        $rentalModel->update($id, [
            'status' => $post['status']
        ]);

        return redirect()->to(site_url('erp/rentals-list'))->with('success', 'Status rental berhasil diperbarui.');
    }

    public function getPriceByDuration()
    {
        $request = \Config\Services::request();
        $days = (int) $request->getGet('days'); // atau getPost jika kamu pakai POST

        $db = \Config\Database::connect();
        $builder = $db->table('ci_laptop_prices');

        $builder->where('min_qty <=', $days);
        $builder->groupStart()
            ->where('max_qty >=', $days)
            ->orWhere('max_qty IS NULL')
            ->groupEnd();
        $builder->orderBy('min_qty', 'DESC'); // ambil yang paling sesuai

        $query = $builder->get(1);
        $result = $query->getRow();

        if ($result) {
            return $this->response->setJSON([
                'status' => 'success',
                'price_per_unit' => (int) $result->price_per_unit
            ]);
        } else {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Harga tidak ditemukan'
            ]);
        }
    }



    public function extend()
    {

        $rentalModel = new RentalModel();
        $rentalItemModel = new RentalItemModel();
        $post = $this->request->getPost();

        // Handle file uploads
        $uploadPath = WRITEPATH . 'uploads/rentals/';

        $ktpFile = $this->request->getFile('file_ktp');
        $npwpFile = $this->request->getFile('file_npwp');
        $poFile = $this->request->getFile('file_po');
        //  jaminan:
        $post = $this->request->getPost();
        $jaminan = ($post['jenis_sewa'] === 'pribadi')
            ? ($post['jaminan_pribadi'] ?? [])
            : ($post['jaminan_perusahaan'] ?? []);



        helper('invoice'); // pastikan ini ada di atas

        do {
            $invoiceNumber = generate_random_transaction_id(); // gunakan helper buatanmu
            $exists = $rentalModel->where('invoice_number', $invoiceNumber)->first();
        } while ($exists);

        $invoiceDueDate = $post['invoice_due_date'];
        if (!empty($post['extend_days']) && is_numeric($post['extend_days'])) {
            $invoiceDueDate = date('Y-m-d', strtotime($invoiceDueDate . ' + ' . intval($post['extend_days']) . ' days'));
        }



        $rentalData = [
            'renter_id' => $post['customer'],
            'invoice_number' => $invoiceNumber, // ← Gunakan yang auto-generated
            'invoice_date' => $post['invoice_date'],
            'notes' => $post['notes'],
            'invoice_due_date' => $invoiceDueDate,
            'whatsapp' => $post['whatsapp'],
            'jenis_sewa' => $post['jenis_sewa'],
            'nama_pribadi' => $post['nama_pribadi'],
            'provinsi_ktp' => $post['province_ktp_name'],
            'kabupaten_ktp' => $post['regency_ktp_name'],
            'kecamatan_ktp' => $post['district_ktp_name'],
            'desa_ktp' => $post['village_ktp_name'],
            'provinsi_current' => $post['province_current_name'],
            'kabupaten_current' => $post['regency_current_name'],
            'kecamatan_current' => $post['district_current_name'],
            'desa_current' => $post['village_current_name'],
            'total_laptop' => $post['total_laptop'],
            'status' => 'pending',
            'nik_pribadi' => $post['nik_pribadi'] ?? null,
            'nama_perusahaan' => $post['nama_perusahaan'] ?? null,
            'npwp' => $post['npwp'] ?? null,
            'domisili' => $post['domisili'] ?? null,
            'jaminan_tambahan'  => json_encode($jaminan),
        ];

        $jaminanPribadi     = $this->request->getPost('jaminan_pribadi');    // array
        $jaminanPerusahaan  = $this->request->getPost('jaminan_perusahaan'); // array
        if ($post['jenis_sewa'] === 'pribadi') {
            $jaminan = $post['jaminan_pribadi'] ?? [];
        } else {
            $jaminan = $post['jaminan_perusahaan'] ?? [];
        }



        $rentalModel->insert($rentalData);



        return redirect()->to(site_url('erp/rentals-list'))->with('success', 'Rencana sewa berhasil dibuat.');
    }

    public function rental_list()
    {
        try {
            $rModel = new RentalModel();
            $request = service('request');

            // Ambil parameter DataTables
            $draw = $request->getGet('draw') ?? 1;
            $start = $request->getGet('start') ?? 0;
            $length = $request->getGet('length') ?? 10;
            $searchValue = $request->getGet('search')['value'] ?? '';

            // Query dasar dengan join
            $builder = $rModel->select('ci_rentals.*, ci_erp_users.first_name, ci_erp_users.last_name')
                ->join('ci_erp_users', 'ci_erp_users.user_id = ci_rentals.renter_id');

            // Total records
            $totalRecords = $builder->countAllResults(false);

            // Filter pencarian
            if (!empty($searchValue)) {
                $builder->groupStart()
                    ->like('ci_rentals.invoice_number', $searchValue)
                    ->orLike('ci_erp_users.first_name', $searchValue)
                    ->orLike('ci_erp_users.last_name', $searchValue)
                    ->groupEnd();
            }

            // Total setelah filter
            $totalFiltered = $builder->countAllResults(false);

            // Ambil data
            $data = $builder->orderBy('ci_rentals.created_at', 'DESC')
                ->findAll($length, $start);

            // Format response
            $response = [];
            foreach ($data as $row) {
                $response[] = [
                    "invoice_number" => $row->invoice_number,
                    "file_ktp" => $row->file_ktp,
                    "customer_name" => $row->first_name . ' ' . $row->last_name,
                    "invoice_date" => $row->invoice_date,
                    "invoice_due_date" => $row->invoice_due_date,
                    "status" => $row->status,
                    "actions" => view('erp/rentals/_actions', ['rental' => $row])
                ];
            }

            return $this->response->setJSON($response);
        } catch (\Exception $e) {
            log_message('error', 'Rental List Error: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                "error" => "Internal Server Error"
            ]);
        }
    }
    public function grid()
    {
        helper('invoice');
        $rModel = new \App\Models\RentalModel();
        $session  = session();
        $UsersModel = new \App\Models\UsersModel();
        $request = \Config\Services::request();
        $data['query_params'] = $request->getGet(); // Ambil semua parameter GET
        $usession = $session->get('sup_username');
        $userInfo = (new \App\Models\UsersModel())->find($usession['sup_user_id']);
        if ($userInfo['user_type'] == 'company') {
            $data['all_clients'] = $UsersModel->where('user_type', 'customer')->findAll();
        }

        // scoping yg sama seperti index()
        $rentals = $rModel->orderBy('created_at', 'DESC')->paginate(9);
        $pager   = $rModel->pager;

        $data['rentals'] = $rentals;
        $data['pager']   = $pager;
        $data['subview'] = view('erp/projects/rentals_grid', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function rental_kanban()
    {
        helper('rental');
        $RentalModel = new RentalModel();
        $UsersModel = new UsersModel();

        $data['pending_rentals'] = $RentalModel->where('status', 'pending')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_rentals.renter_id')
            ->findAll();

        $data['confirmed_rentals'] = $RentalModel->where('status', 'confirmed')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_rentals.renter_id')
            ->findAll();

        $data['completed_rentals'] = $RentalModel->where('status', 'completed')
            ->join('ci_erp_users', 'ci_erp_users.user_id = ci_rentals.renter_id')
            ->findAll();

        $data['subview'] = view('erp/rentals/rental_kanban', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function handover($id)
    {
        $RentalModel = new \App\Models\RentalModel();
        $UsersModel = new \App\Models\UsersModel();
        $LaptopModel = new \App\Models\LaptopModel();

        // Ambil data rental
        $rental = $RentalModel->find($id);
        if (!$rental) {
            return redirect()->back()->with('error', 'Rental tidak ditemukan.');
        }

        // Ambil data user penyewa
        $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();

        // Ambil daftar laptop (untuk mapping nama barang)
        $laptops = $LaptopModel->getLaptopWithPrice();
        $laptopNames = [];
        foreach ($laptops as $laptop) {
            $laptopNames[$laptop['kode_laptop']] = $laptop['nama_laptop'];
        }

        $data = [
            'rental' => $rental,
            'user_info' => $user_info,
            'laptopNames' => $laptopNames,
            'title' => 'Berita Acara Serah Terima Barang'
        ];

        $data['subview'] = view('erp/projects/rental_handover', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function client_invoice_payment()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');

        $RentalModel = new RentalModel();
        $RentalItemModel = new RentalItemModel();
        $ProductsssModel = new ProductsssModel();

        // Ambil semua rental dengan status 'completed'
        $completedRentals = $RentalModel
            ->where('status', 'completed')
            ->where('renter_id', $usession['sup_user_id'])
            ->orderBy('rental_id', 'DESC')
            ->findAll();

        foreach ($completedRentals as &$rental) {
            $items = $RentalItemModel
                ->where('rental_id', $rental['rental_id'])
                ->findAll();

            foreach ($items as &$item) {
                $product = $ProductsssModel->find($item['product_id']);
                $item['purchase_price'] = $product['purchase_price'] ?? 0;
            }

            $rental['items'] = $items;

            // Kalau mau ambil satu data untuk ditampilkan juga
            if (!empty($items)) {
                $firstItem = $items[0];

                $rental['total_laptop'] = $firstItem['quantity'];

                $product = $ProductsssModel->find($firstItem['product_id']);
                $rental['kode_laptop'] = $product ? $product['product_name'] : 'Unknown';
            } else {
                $rental['total_laptop'] = '-';
                $rental['kode_laptop'] = '-';
            }
        }

        $data = [
            'title' => 'Invoice Selesai',
            'path_url' => 'invoice_client_payments',
            'completed_rentals' => $completedRentals,
            'subview' => view('erp/invoices/client_invoice_payment_list', ['completed_rentals' => $completedRentals])
        ];

        return view('erp/layout/layout_main', $data);
    }

    function create_rental_invoice() {}
}
