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

        // 1. Calculate dates
        $invoiceDueDate = $post['invoice_due_date'];
        if (!empty($post['extend_days']) && is_numeric($post['extend_days'])) {
            $invoiceDueDate = date('Y-m-d', strtotime($invoiceDueDate . ' + ' . intval($post['extend_days']) . ' days'));
        }

        // 2. Safe Guarantee mapping
        $jaminan = [];
        if ($post['jenis_sewa'] === 'pribadi') {
            $jaminan = $post['jaminan_pribadi'] ?? [];
        } else {
            $jaminan = $post['jaminan_perusahaan'] ?? [];
        }

        // 3. Update Master Rental Table
        $data = [
            'invoice_number' => $post['order_number'],
            'invoice_date' => $post['invoice_date'],
            'invoice_due_date' => $invoiceDueDate,
            'nama_pribadi' => $post['nama_pribadi'] ?? null,
            'whatsapp' => $post['whatsapp'],
            'status' => $post['status'],
            'provinsi_ktp' => $post['province_ktp_name'] ?? '',
            'kabupaten_ktp' => $post['regency_ktp_name'] ?? '',
            'kecamatan_ktp' => $post['district_ktp_name'] ?? '',
            'desa_ktp' => $post['village_ktp_name'] ?? '',
            'provinsi_current' => $post['province_current_name'] ?? '',
            'kabupaten_current' => $post['regency_current_name'] ?? '',
            'kecamatan_current' => $post['district_current_name'] ?? '',
            'desa_current' => $post['village_current_name'] ?? '',
            'jenis_sewa' => $post['jenis_sewa'],
            'jaminan_tambahan' => json_encode($jaminan),
            'notes' => $post['notes'],
            
            // Link the selected laptop and qty to the master record
            'laptop_id' => $post['kode_laptop'],
            'total_laptop' => $post['total_laptop']
        ];

        $RentalModel->update($id, $data);

        // 4. APPLY THE NEW PRICE FORMULA
        $startDate = new \DateTime($post['invoice_date']);
        $endDate = new \DateTime($invoiceDueDate);
        $interval = $startDate->diff($endDate);
        // Ensure duration is at least 1 day
        $daysRent = $interval->days > 0 ? $interval->days : 1; 

        $hargaPerHari = $post['harga_per_hari'] ?? 0;
        $qty = $post['total_laptop'] ?? 1;
        
        // Formula: Harga Per Hari * Quantity * Jumlah Hari
        $totalPrice = $hargaPerHari * $qty * $daysRent;

        // 5. Save the updated items and price to the database
        $RentalItemModel->where('rental_id', $id)->delete();
        $RentalItemModel->insert([
            'rental_id'   => $id,
            'product_id'  => $post['kode_laptop'],
            'quantity'    => $qty,
            'days_rent'   => $daysRent,
            'total_price' => $totalPrice,
        ]);

        return redirect()->to('erp/rentals/detail/' . $id)->with('success', 'Data & Harga Rental berhasil diperbarui.');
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
                
                // [MODIFIED] Fetch rental data BEFORE update to get info for WhatsApp
                $rental = $rentalModel->find($rentalId);

                $updated = $rentalModel->update($rentalId, ['payment_status' => $status]);

                // [NEW] Send WhatsApp if Status is 'paid'
                if ($updated && strtolower($status) === 'paid' && $rental) {
                    $this->triggerPaymentWhatsApp($rental);
                }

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

        // [NEW] Prepare Data and Send WhatsApp
        private function triggerPaymentWhatsApp($rental)
        {
            // 1. Calculate Total Amount
            $RentalItemModel = new \App\Models\RentalItemModel();
            $items = $RentalItemModel->where('rental_id', $rental['rental_id'])->findAll();
            $totalAmount = 0;
            foreach($items as $item) {
                $totalAmount += $item['total_price'];
            }

            // 2. Prepare Message
            $invoiceNo = $rental['invoice_number'];
            $amountFormatted = number_format($totalAmount, 0, ',', '.');
            $customerName = $rental['nama_pribadi'] ?? 'Pelanggan'; // Fallback name
            
            $message = "Halo {$customerName},\n\n";
            $message .= "Pembayaran Anda untuk Invoice *#{$invoiceNo}* sebesar *Rp {$amountFormatted}* telah kami terima.\n\n";
            $message .= "Terima kasih telah menyewa di Istana Komputer!";

            // 3. Send via Wablas
            if (!empty($rental['whatsapp'])) {
                $this->sendWablasMessage($rental['whatsapp'], $message);
            }
        }

        // [NEW] Wablas API Call
        private function sendWablasMessage($phone, $message)
        {
            // --- WABLAS CONFIGURATION ---
            $domain = "https://solo.wablas.com"; // Change if you use a different node
            $token  = "Iu1IqPOmzszT4MGrlgrsz4S6UbCkR1R603UD8hxT23Qz5CPe7XmiguS"; // <--- PUT YOUR TOKEN HERE
            // ----------------------------

            $curl = curl_init();
            $data = [
                'phone' => $phone,
                'message' => $message,
            ];

            curl_setopt($curl, CURLOPT_HTTPHEADER, [
                "Authorization: $token",
                "Content-Type: application/x-www-form-urlencoded"
            ]);
            curl_setopt($curl, CURLOPT_URL, $domain . "/api/send-message");
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
            
            $result = curl_exec($curl);
            curl_close($curl);
            
            return $result;
        }

    public function create()
    {
        $session = \Config\Services::session();
        $db = \Config\Database::connect(); 
        
        $SystemModel = new \App\Models\SystemModel();
        $UsersModel = new \App\Models\UsersModel();
        $ConstantsModel = new \App\Models\ConstantsModel();
        
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        // 1. SAFE SYSTEM SETTINGS
        try {
            $xin_system = $SystemModel->where('setting_id', 1)->first();
        } catch (\Throwable $e) {
            $xin_system = ['application_name' => 'HRIS'];
        }

        // 2. SAFE USER
        try {
            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        } catch (\Throwable $e) {
            $user_info = null;
        }

        // 3. SAFE LAPTOP PRICES
        try {
            if ($db->tableExists('ci_laptop_prices')) {
                $data['price_ranges'] = $db->table('ci_laptop_prices')->get()->getResultArray(); 
            } else {
                $data['price_ranges'] = [];
            }
        } catch (\Throwable $e) {
            $data['price_ranges'] = [];
        }

        // 4. WILAYAH DATA BYPASS
        $data['provinces'] = [];
        $data['regencies'] = [];
        $data['districts'] = [];
        $data['villages'] = [];

        helper('invoice');
        $data['order_number'] = generate_random_transaction_id();

        // 5. SAFE CUSTOMERS
        if ($user_info && $user_info['user_type'] === 'company') {
            try {
                $data['customers'] = $UsersModel->where('user_type', 'customer')->findAll();
            } catch (\Throwable $e) {
                $data['customers'] = [];
            }
        } else {
            $data['customers'] = $user_info ? [$user_info] : [];
        }

        // 6. FETCH LAPTOPS FROM mas_laptop TABLE
        try {
            if ($db->tableExists('mas_laptop')) {
                $lapQuery = $db->table('mas_laptop')->orderBy('id', 'ASC')->get(); 
                $data['laptops'] = ($lapQuery !== false) ? $lapQuery->getResultArray() : [];
            } else {
                $data['laptops'] = [];
            }
        } catch (\Throwable $e) {
            $data['laptops'] = [];
        }

        // 7. BULLETPROOF GUARANTEES (JAMINAN)
        // We fetch ALL constants safely so the database cannot crash on missing columns
        try {
            $all_constants = $ConstantsModel->findAll();
        } catch (\Throwable $e) {
            $jamQuery = $db->table('ci_constants')->get();
            $all_constants = ($jamQuery !== false) ? $jamQuery->getResultArray() : [];
        }

        $jaminan_pribadi = [];
        $jaminan_perusahaan = [];
        $all_jaminan = [];

        foreach ($all_constants as $jam) {
            $type = strtolower($jam['type'] ?? '');
            
            // Check if it belongs to ANY guarantee type
            if ($type === 'guarantee' || $type === 'jaminan_pribadi' || $type === 'jaminan_perusahaan') {
                $all_jaminan[] = $jam;
                
                $name = strtolower($jam['category_name'] ?? '');
                $field_one = isset($jam['field_one']) ? strtolower($jam['field_one']) : '';
                
                if ($type === 'jaminan_pribadi' || $field_one === 'pribadi' || strpos($name, 'pribadi') !== false) {
                    $jaminan_pribadi[] = $jam;
                } elseif ($type === 'jaminan_perusahaan' || $field_one === 'perusahaan' || strpos($name, 'perusahaan') !== false) {
                    $jaminan_perusahaan[] = $jam;
                } else {
                    $jaminan_pribadi[] = $jam;
                    $jaminan_perusahaan[] = $jam;
                }
            }
        }

        // If the filters fail, we just pass everything so the dropdown isn't empty!
        $data['jaminan_pribadi'] = !empty($jaminan_pribadi) ? $jaminan_pribadi : $all_jaminan;
        $data['jaminan_perusahaan'] = !empty($jaminan_perusahaan) ? $jaminan_perusahaan : $all_jaminan;
        $data['jaminan'] = $all_jaminan;

        $data['user'] = $user_info;
        $data['title'] = lang('Inventory.xin_create_new_rental') . ' | ' . ($xin_system['application_name'] ?? 'HRIS');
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
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $RentalModel = new \App\Models\RentalModel();
        $rental = $RentalModel->find($id);

        if (!$rental) {
            return redirect()->back()->with('error', 'Rental not found');
        }

        $ConstantsModel = new \App\Models\ConstantsModel();
        $UsersModel = new \App\Models\UsersModel();

        // Get all necessary data first
        $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();

        // Safe Laptops Fetch
        $db = \Config\Database::connect();
        try {
            if ($db->tableExists('mas_laptop')) {
                $data['laptops'] = $db->table('mas_laptop')->orderBy('id', 'ASC')->get()->getResultArray();
            } else {
                $data['laptops'] = [];
            }
        } catch (\Throwable $e) {
            $data['laptops'] = [];
        }

        $laptopNames = [];
        foreach ($data['laptops'] as $laptop) {
            $laptopNames[$laptop['kode_laptop']] = $laptop['nama_laptop'];
        }

        $jaminan_pribadi = [];
        $jaminan_perusahaan = [];
        try {
            $jaminan_pribadi = $ConstantsModel->where('type', 'jaminan_pribadi')->findAll();
            $jaminan_perusahaan = $ConstantsModel->where('type', 'jaminan_perusahaan')->findAll();
        } catch (\Throwable $e) {}

        $jaminanNames = [];
        $jaminanIds = [];
        if (!empty($rental['jaminan_tambahan'])) {
            $jaminanIds = json_decode($rental['jaminan_tambahan'], true);
            if (is_array($jaminanIds) && !empty($jaminanIds)) {
                $jaminans = $ConstantsModel->whereIn('constants_id', $jaminanIds)->findAll();
                foreach ($jaminans as $j) {
                    $jaminanNames[] = $j['category_name'];
                }
            }
        }

        // --- THE BOSS'S EXACT FORMULA START ---
        $startDate = new \DateTime($rental['invoice_date']);
        $endDate = new \DateTime($rental['invoice_due_date']);
        $interval = $startDate->diff($endDate);
        $totalHari = $interval->days > 0 ? $interval->days : 1;

        // 1. Calculate Default System Price (Fallback for Old Records)
        $fallbackUnitPrice = 0;
        $db = \Config\Database::connect();
        try {
            $builder = $db->table('ci_laptop_prices');
            $builder->where('min_qty <=', $totalHari);
            $builder->groupStart()
                ->where('max_qty >=', $totalHari)
                ->orWhere('max_qty IS NULL')
                ->groupEnd();
            $builder->orderBy('min_qty', 'DESC');
            $priceRow = $builder->get(1)->getRow();

            if ($priceRow) {
                $fallbackUnitPrice = (int) $priceRow->price_per_unit;
            }
        } catch (\Throwable $e) {}

        // 2. Fetch the REAL saved item from the database
        $RentalItemModel = new \App\Models\RentalItemModel();
        $savedItem = $RentalItemModel->where('rental_id', $id)->first();

        // 3. Safely Get Quantity (From Item or Master Rental)
        $qty = 1;
        if ($savedItem && isset($savedItem['quantity']) && $savedItem['quantity'] > 0) {
            $qty = $savedItem['quantity'];
        } elseif (isset($rental['total_laptop']) && $rental['total_laptop'] > 0) {
            $qty = $rental['total_laptop'];
        }

        // 4. Determine Final Price (Custom vs System Default)
        if ($savedItem && isset($savedItem['total_price']) && $savedItem['total_price'] > 0) {
            // New/Edited Records: Use Custom Saved Price
            $totalPrice = $savedItem['total_price'];
            $unitPrice = $totalPrice / $qty / $totalHari;
        } else {
            // Old Records: Auto-Calculate System Default Price!
            $unitPrice = $fallbackUnitPrice;
            $totalPrice = $unitPrice * $qty * $totalHari;
        }
        // --- THE BOSS'S EXACT FORMULA END ---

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
            'tipe_penyewa' => $rental['jenis_sewa'],
            'totalPrice' => $totalPrice, // Real Total
            'unitPrice' => $unitPrice,   // Real Per Day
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
            // 1. [FIX] ADD THE SESSION TO THE CONTROLLER
            $session = \Config\Services::session();
            $usession = $session->get('sup_username');
            if (!$session->has('sup_username')) {
                return redirect()->to(site_url('erp/login'));
            }

            $RentalModel = new \App\Models\RentalModel();
            $rental = $RentalModel->find($id);

            if (!$rental) {
                return redirect()->back()->with('error', 'Rental not found');
            }

            $ConstantsModel = new \App\Models\ConstantsModel();
            $UsersModel = new \App\Models\UsersModel();
            
            // Ambil user info
            $user_info = $UsersModel->where('user_id', $rental['renter_id'])->first();

            // Ambil nama jaminan (Safe JSON decode)
            $jaminanNames = [];
            if (!empty($rental['jaminan_tambahan'])) {
                $jaminanIds = json_decode($rental['jaminan_tambahan'], true);
                if (is_array($jaminanIds) && !empty($jaminanIds)) { 
                    $jaminans = $ConstantsModel
                        ->whereIn('constants_id', $jaminanIds)
                        ->findAll();

                    foreach ($jaminans as $j) {
                        $jaminanNames[] = $j['category_name'];
                    }
                }
            }

            // 2. [FIX] SAFE LAPTOP FETCH FROM NEW TABLE
            $db = \Config\Database::connect();
            try {
                if ($db->tableExists('mas_laptop')) {
                    $lapQuery = $db->table('mas_laptop')->orderBy('id', 'ASC')->get(); 
                    $data['laptops'] = ($lapQuery !== false) ? $lapQuery->getResultArray() : [];
                } else {
                    $data['laptops'] = [];
                }
            } catch (\Throwable $e) {
                $data['laptops'] = [];
            }

            $laptopNames = [];
            foreach ($data['laptops'] as $laptop) {
                $laptopNames[$laptop['kode_laptop']] = $laptop['nama_laptop'];
            }

            // Hitung total hari rental (Safe Calculation)
            $startDate = new \DateTime($rental['invoice_date']);
            $endDate = new \DateTime($rental['invoice_due_date']);
            $interval = $startDate->diff($endDate);
            $totalHari = $interval->days > 0 ? $interval->days : 1; // Minimum 1 hari

            // Ambil Harga dari DB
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
                $totalPrice = $unitPrice * $totalHari; 
            } else {
                $unitPrice = 0;
                $totalPrice = 0;
            }

            // Kirim data ke view
            $data = [
                'title' => 'Rental Invoice',
                'rental' => $rental, 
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
            $rentalModel      = new \App\Models\RentalModel();
            $rentalItemModel  = new \App\Models\RentalItemModel();

            $uploadPath = FCPATH . 'uploads/rentals/';
            $post = $this->request->getPost();

            // 1. Get the Arrays from the Frontend Fix
            $laptop_codes = $post['kode_laptop_arr'] ?? [];
            $quantities   = $post['qty_arr'] ?? [];
            $total_prices = $post['unit_price_arr'] ?? [];

            // Calculate total laptops for the master record
            $total_all_laptops = array_sum($quantities);
            // Default laptop_id for the master record (use the first one)
            $primary_laptop = !empty($laptop_codes) ? $laptop_codes[0] : null;

            $jaminan = ($post['jenis_sewa'] === 'pribadi')
                ? ($post['jaminan_pribadi'] ?? [])
                : ($post['jaminan_perusahaan'] ?? []);

            // 2. Prepare Master Rental Data
            $rentalData = [
                'renter_id'         => $post['customer'],
                'invoice_number'    => $post['order_number'],
                'invoice_date'      => $post['invoice_date'],
                'invoice_due_date'  => date('Y-m-d', strtotime($post['invoice_date'] . ' + ' . ($post['invoice_due_date'] ?? 0) . ' days')),
                'notes'             => $post['notes'],
                'whatsapp'          => $post['whatsapp'],
                'jenis_sewa'        => $post['jenis_sewa'],
                'nama_pribadi'      => $post['nama_pribadi'] ?? null,
                'nik_pribadi'       => $post['nik_pribadi'] ?? null,
                'nama_perusahaan'   => $post['nama_perusahaan'] ?? null,
                'npwp'              => $post['npwp'] ?? null,
                'domisili'          => $post['domisili'] ?? null,
                'provinsi_ktp'      => $post['province_ktp_name'] ?? '',
                'kabupaten_ktp'     => $post['regency_ktp_name'] ?? '',
                'kecamatan_ktp'     => $post['district_ktp_name'] ?? '',
                'desa_ktp'          => $post['village_ktp_name'] ?? '',
                'provinsi_current'  => $post['province_current_name'] ?? '',
                'kabupaten_current' => $post['regency_current_name'] ?? '',
                'kecamatan_current' => $post['district_current_name'] ?? '',
                'desa_current'      => $post['village_current_name'] ?? '',
                'total_laptop'      => $total_all_laptops,
                'laptop_id'         => $primary_laptop,
                'jaminan_tambahan'  => json_encode($jaminan),
                'status'            => 'pending',
            ];

            // 3. Upload KTP
            $ktpFile = ($post['jenis_sewa'] === 'pribadi') 
                ? $this->request->getFile('file_ktp_pribadi') 
                : $this->request->getFile('file_ktp_perusahaan');

            if ($ktpFile && $ktpFile->isValid()) {
                $newName = $ktpFile->getRandomName();
                $ktpFile->move($uploadPath, $newName);
                $rentalData['file_ktp'] = $newName; 
            }

            // 4. Upload NPWP & PO (Perusahaan)
            if ($post['jenis_sewa'] === 'perusahaan') {
                $npwpFile = $this->request->getFile('file_npwp');
                if ($npwpFile && $npwpFile->isValid()) {
                    $newName = $npwpFile->getRandomName();
                    $npwpFile->move($uploadPath, $newName);
                    $rentalData['file_npwp'] = $newName;
                }

                $poFile = $this->request->getFile('file_po');
                if ($poFile && $poFile->isValid()) {
                    $newName = $poFile->getRandomName();
                    $poFile->move($uploadPath, $newName);
                    $rentalData['file_po'] = $newName;
                }
            }

            // 5. Save the Master Record
            if (!$rentalModel->insert($rentalData)) {
                return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data rental.');
            }
            $rentalId = $rentalModel->getInsertID();

            // 6. [FIX] SAVE RENTAL ITEMS CORRECTLY
            for ($i = 0; $i < count($laptop_codes); $i++) {
                if (!empty($laptop_codes[$i])) {
                    $rentalItemModel->insert([
                        'rental_id'   => $rentalId,
                        'product_id'  => $laptop_codes[$i], // Saving 'kode_laptop'
                        'quantity'    => $quantities[$i] ?? 1,
                        'days_rent'   => $post['invoice_due_date'] ?? 0,
                        'total_price' => $total_prices[$i] ?? 0,
                    ]);
                }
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

    public function calendar()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new \App\Models\UsersModel();
        $RentalModel = new \App\Models\RentalModel();
        $SystemModel = new \App\Models\SystemModel();

        $usession = $session->get('sup_username');
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        // Fetch Rentals safely based on user role
        if ($user_info['user_type'] == 'staff' || $user_info['user_type'] == 'customer') {
            $data['rentals'] = $RentalModel->where('renter_id', $usession['sup_user_id'])->findAll();
        } else {
            $data['rentals'] = $RentalModel->findAll();
        }

        $data['user_info'] = $user_info;
        $data['title'] = 'Rental Calendar | ' . ($xin_system['application_name'] ?? 'HRIS');
        $data['path_url'] = 'rentals_calendar';
        $data['breadcrumbs'] = 'Rental Calendar';

        // Load the completely separated View!
        $data['subview'] = view('erp/projects/calendar_rentals', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function processFlipDisbursement()
    {
        if ($this->request->isAJAX()) {
            $data = $this->request->getJSON();

            $rentalId = $data->rental_id ?? null;
            $bankName = $data->bank_name ?? null;
            $accountNumber = $data->account_number ?? null;

            if (!$rentalId || !$bankName || !$accountNumber) {
                return $this->response->setJSON(['success' => false, 'message' => 'Data tidak lengkap (ID, Bank, atau Rekening hilang).']);
            }

            $rentalModel = new \App\Models\RentalModel();
            $rental = $rentalModel->find($rentalId);

            if (!$rental) {
                return $this->response->setJSON(['success' => false, 'message' => 'Rental tidak ditemukan.']);
            }

            // 1. Calculate the total money to disburse
            $RentalItemModel = new \App\Models\RentalItemModel();
            $items = $RentalItemModel->where('rental_id', $rental['rental_id'])->findAll();
            $totalAmount = 0;
            foreach($items as $item) {
                $totalAmount += $item['total_price'];
            }

            if ($totalAmount <= 0) {
                 return $this->response->setJSON(['success' => false, 'message' => 'Total amount is 0. Tidak ada yang bisa ditransfer.']);
            }

            // 2. Call your Custom Flip Library!
            $flipService = new \App\Libraries\FlipService();
            $bankCode = $flipService->getBankCode($bankName);

            if (!$bankCode) {
                return $this->response->setJSON(['success' => false, 'message' => 'Bank tidak didukung. Coba: BCA, Mandiri, BNI, BRI, dll.']);
            }

            $remark = 'Pay ' . $rental['invoice_number']; // Library already restricts this to 18 chars

            // 3. Send the API Request
            $response = $flipService->createDisbursement($bankCode, $accountNumber, $totalAmount, $remark);

            // 4. Handle Flip Errors
            if (isset($response->errors)) {
                $errorMessage = $response->errors[0]->message ?? 'Unknown Flip API Error';
                return $this->response->setJSON(['success' => false, 'message' => $errorMessage]);
            }

            // Success! 
            // Optional: You could add $rentalModel->update($rentalId, ['payment_status' => 'paid']); here if you want!
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Disbursement created successfully.',
                'flip_data' => $response
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Invalid request']);
    }
}
