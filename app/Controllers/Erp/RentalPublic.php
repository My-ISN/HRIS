<?php

namespace App\Controllers\Erp;

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\ConstantsModel;
use App\Controllers\BaseController;

class RentalPublic extends BaseController
{
    public function form()
    {
        $db = \Config\Database::connect();
        $SystemModel    = new SystemModel();
        $ConstantsModel = new ConstantsModel();

        try { $xin_system = $SystemModel->where('setting_id', 1)->first(); }
        catch (\Throwable $e) { $xin_system = ['application_name' => 'HRIS']; }

        // Price ranges
        try {
            $data['price_ranges'] = $db->tableExists('ci_laptop_prices')
                ? $db->table('ci_laptop_prices')->orderBy('min_qty','ASC')->get()->getResultArray()
                : [];
        } catch (\Throwable $e) { $data['price_ranges'] = []; }

        // Shipping costs
        try {
            $data['shipping_costs'] = $db->table('ci_erp_constants')
                ->where('type', 'biaya_kirim')
                ->orderBy('min_km', 'ASC')
                ->orderBy('constants_id', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable $e) { $data['shipping_costs'] = []; }
        if (empty($data['shipping_costs'])) {
            $data['shipping_costs'] = [
                ['constants_id' => 363, 'category_name' => '1 - 20 km', 'min_km' => 1, 'max_km' => 20, 'field_one' => '25000', 'field_two' => '55000'],
                ['constants_id' => 364, 'category_name' => '21 - 25 km', 'min_km' => 21, 'max_km' => 25, 'field_one' => '35000', 'field_two' => '70000'],
                ['constants_id' => 421, 'category_name' => '26 - 30 km', 'min_km' => 26, 'max_km' => 30, 'field_one' => '45000', 'field_two' => '90000'],
            ];
        }

        // Laptops
        try {
            $data['laptops'] = $db->tableExists('mas_laptop')
                ? $db->table('mas_laptop')->where('stok >', 0)->orderBy('id','ASC')->get()->getResultArray()
                : [];
        } catch (\Throwable $e) { $data['laptops'] = []; }

        // Pass mas_harga untuk client-side price lookup (update instan tanpa fetch)
        try {
            $rawHarga = $db->tableExists('mas_harga')
                ? $db->table('mas_harga')->get()->getResultArray()
                : [];
        } catch (\Throwable $e) { $rawHarga = []; }
        $data['harga_table'] = $rawHarga;

        try {
            $data['accessories'] = $db->tableExists('ci_rental_accessories')
                ? $db->table('ci_rental_accessories')
                    ->where('is_published', 1)
                    ->orderBy('nama', 'ASC')
                    ->get()->getResultArray()
                : [];
        } catch (\Throwable $e) { $data['accessories'] = []; }

        // Jaminan
        try {
            $all_constants = $ConstantsModel->findAll();
        } catch (\Throwable $e) { $all_constants = []; }

        $data['jaminan_pribadi']    = [];
        $data['jaminan_perusahaan'] = [];
        foreach ($all_constants as $jam) {
            $type = strtolower($jam['type'] ?? '');
            if (in_array($type, ['guarantee', 'jaminan_pribadi', 'jaminan_perusahaan'])) {
                $name = strtolower($jam['category_name'] ?? '');
                if (strpos($name, 'perusahaan') !== false || $type === 'jaminan_perusahaan') {
                    $data['jaminan_perusahaan'][] = $jam;
                } else {
                    $data['jaminan_pribadi'][] = $jam;
                }
            }
        }

        $data['rental_type_default'] = 'pribadi';

        $data['tau_dari_options'] = [];
        foreach ($all_constants as $c) {
            if (strtolower($c['type'] ?? '') === 'tau_dari') {
                $data['tau_dari_options'][] = $c['category_name'];
            }
        }
        if (empty($data['tau_dari_options'])) {
            $data['tau_dari_options'] = [
                'fb grup',
                'fb marketplace',
                'website',
                'teman',
                'google',
                'ig',
                'youtube',
                'lain lain'
            ];
        }

        helper('invoice');
        $data['order_number'] = generate_random_transaction_id();
        $data['title']        = 'Form Sewa Laptop | ' . ($xin_system['application_name'] ?? 'HRIS');
        $data['admin_fee']    = get_rental_admin_fee(2);

        return view('public/rental_form', $data);
    }

    public function submit()
    {
        ob_start(); // buffer semua output ekstra
        $db      = \Config\Database::connect();
        $request = \Config\Services::request();

        $name        = trim($request->getPost('renter_name') ?? '');
        $phone       = trim($request->getPost('renter_phone') ?? '');
        $familyPhone = trim($request->getPost('family_phone') ?? '');
        $email       = trim($request->getPost('renter_email') ?? '');
        $laptopId    = trim($request->getPost('laptop_id') ?? '');
        $startDate   = trim($request->getPost('start_date') ?? '');
        $endDate     = trim($request->getPost('end_date') ?? '');
        $duration    = (int)($request->getPost('duration') ?? 0);
        $ktpProv     = trim($request->getPost('ktp_province_name') ?? '');
        $nik         = trim($request->getPost('nik_pribadi') ?? '');
        $keperluan   = trim($request->getPost('keperluan') ?? 'Sewa Pribadi');
        $tauDari     = trim($request->getPost('tau_dari') ?? '') ?: 'rental-public';
        $referralCode= trim($request->getPost('referral_code') ?? '');

        // Validation of primary fields
        if (empty($name) || empty($phone) || empty($familyPhone) || empty($nik) || empty($laptopId) || empty($startDate) || empty($endDate) || $duration < 1 || empty($ktpProv)) {
            ob_clean();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mohon lengkapi seluruh data diri (Nama, NIK, No. WA), tanggal sewa, dan alamat KTP Anda.'
            ]);
        }

        // Skema Jaminan & Nilai Deposit
        $skemaJaminan = trim($request->getPost('skema_jaminan') ?? 'deposit_2dok');
        $depositPost  = $request->getPost('deposit_uang');

        if ($skemaJaminan === 'ktp_deposit25') {
            $DEPOSIT_AMOUNT = 2500000;
            $requiredDocs   = 0;
        } elseif ($skemaJaminan === 'tanpa_deposit4') {
            $DEPOSIT_AMOUNT = 0;
            $requiredDocs   = 4;
        } else {
            // Default: deposit_2dok (Rp 700.000 + 2 Dokumen)
            $skemaJaminan   = 'deposit_2dok';
            $DEPOSIT_AMOUNT = 700000;
            $requiredDocs   = 2;
        }

        if ($depositPost !== null && is_numeric($depositPost)) {
            $DEPOSIT_AMOUNT = (int)$depositPost;
        }

        // Validation of deposit bank account (hanya jika ada deposit uang > 0)
        $namaBank = trim($request->getPost('nama_bank') ?? '');
        $nomorRek = trim($request->getPost('nomor_rekening') ?? '');
        $namaRek  = trim($request->getPost('nama_rekening') ?? '');
        if ($DEPOSIT_AMOUNT > 0 && (empty($namaBank) || empty($nomorRek) || empty($namaRek))) {
            ob_clean();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mohon lengkapi data rekening pengembalian deposit.'
            ]);
        }

        // Validation of guarantees count
        $jaminan_arr = json_decode($request->getPost('jaminan_types_json') ?? '[]', true) ?: [];
        $jaminan_arr = array_values(array_filter($jaminan_arr, function($v) {
            return stripos($v, 'deposit') === false;
        }));

        if ($requiredDocs > 0 && count($jaminan_arr) !== $requiredDocs) {
            ob_clean();
            return $this->response->setJSON([
                'success' => false,
                'message' => $requiredDocs === 4
                    ? 'Skema Tanpa Deposit wajib melampirkan tepat 4 dokumen jaminan asli.'
                    : 'Skema Deposit Rp 700.000 wajib melampirkan tepat 2 jaminan tambahan.'
            ]);
        }

        // Validation of guarantee file uploads
        if ($requiredDocs > 0) {
            foreach ($jaminan_arr as $val) {
                $slug = preg_replace('/[^a-z0-9]/', '_', strtolower($val));
                $file = $this->request->getFile('jaminan_doc_' . $slug);
                if (!$file || !$file->isValid()) {
                    ob_clean();
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Harap upload dokumen untuk jaminan: ' . $val
                    ]);
                }
            }
        }

        // Normalize phone
        $normalizePhone = function($p) {
            $p = preg_replace('/\D/', '', $p);
            if (!$p) return '';
            if (substr($p, 0, 1) === '0') $p = '62' . substr($p, 1);
            if (substr($p, 0, 2) !== '62') $p = '62' . $p;
            return '+' . $p;
        };
        $phone       = $normalizePhone($phone);
        $familyPhone = $normalizePhone($familyPhone);

        helper('invoice');
        $order_number = generate_random_transaction_id();

        // Upload dokumen jaminan ke FCPATH . 'uploads/rentals/' (sama seperti admin ERP)
        $fotoJaminan = ['', '', '', ''];
        $ktpFileName = '';
        $uploadDir   = FCPATH . 'uploads/rentals/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $fileIdx = 0;
        foreach ($jaminan_arr as $val) {
            if ($fileIdx >= 4) break;
            $slug = preg_replace('/[^a-z0-9]/', '_', strtolower($val));
            $file = $this->request->getFile('jaminan_doc_' . $slug);
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $newName = $file->getRandomName();
                $file->move($uploadDir, $newName);
                $fotoJaminan[$fileIdx] = $newName;
                if (stripos($val, 'ktp') !== false) {
                    $ktpFileName = $newName;
                }
                $fileIdx++;
            }
        }

        // Upload KTP terpisah jika ada (baik dari opsi 2 maupun dokumen jaminan)
        $ktpFile = $this->request->getFile('file_ktp');
        if (!$ktpFile || !$ktpFile->isValid()) {
            $ktpFile = $this->request->getFile('jaminan_doc_ktp');
        }
        if ($ktpFile && $ktpFile->isValid() && !$ktpFile->hasMoved()) {
            $newName = $ktpFile->getRandomName();
            $ktpFile->move($uploadDir, $newName);
            $ktpFileName = $newName;
        }
        if (empty($ktpFileName) && !empty($fotoJaminan[0])) {
            $ktpFileName = $fotoJaminan[0];
        }

        // Hitung harga sewa & komponen biaya
        $ADMIN_FEE        = get_rental_admin_fee(2);
        $rentalPriceField = (int)($request->getPost('rental_price') ?? 0);
        $totalPrice       = (int)($request->getPost('total_price') ?? 0);
        $duration         = max(1, (int)($request->getPost('duration') ?? 1));
        $shipping         = (int)($request->getPost('shipping_cost') ?? 0);
        $shippingType     = trim($request->getPost('shipping_type') ?? '');
        $accessoriesJson  = $request->getPost('accessories_json') ?? '[]';

        $accList = json_decode($accessoriesJson, true) ?: [];
        $accessoriesTotal = 0;
        foreach ($accList as $acc) {
            $accessoriesTotal += (int)($acc['harga'] ?? 0);
        }
        $accessoriesTotal *= $duration;

        if ($rentalPriceField > 0) {
            $hargaHarian = (int)($rentalPriceField / $duration);
            $totalRental = $rentalPriceField;
        } else {
            $calculatedRental = max(0, $totalPrice - $shipping - $DEPOSIT_AMOUNT - $ADMIN_FEE - $accessoriesTotal);
            $hargaHarian = $duration > 0 ? (int)($calculatedRental / $duration) : 0;
            $totalRental = $hargaHarian * $duration;
        }

        // Cek/buat customer di ci_erp_users
        $UsersModel = new UsersModel();
        $cleanPhone = preg_replace('/\D/', '', $phone);
        $customer = null;
        if (!empty($email)) {
            $customer = $UsersModel->where('email', $email)->first();
        }
        if (!$customer) {
            $customer = $UsersModel->where('username', $phone)
                ->orWhere('username', $cleanPhone)
                ->orWhere('contact_number', $phone)
                ->orWhere('contact_number', $cleanPhone)
                ->first();
        }
        if (!$customer) {
            $customerEmail = !empty($email) ? $email : ($cleanPhone . '@customer.istanakomputer.com');
            $UsersModel->insert([
                'first_name'               => $name,
                'email'                    => $customerEmail,
                'username'                 => $phone,
                'contact_number'           => $phone,
                'emergency_contact_number' => $familyPhone,
                'password'                 => password_hash((string)rand(100000, 999999), PASSWORD_BCRYPT),
                'user_type'                => 'customer',
                'company_id'               => 2,
                'is_active'                => 1,
            ]);
            $renterId = (int)$UsersModel->getInsertID();
        } else {
            $renterId = (int)($customer['user_id'] ?? 0);
        }

        // Ambil kode laptop dari mas_laptop
        $laptop     = $db->table('mas_laptop')->where('id', $laptopId)->orWhere('kode_laptop', $laptopId)->get()->getRowArray();
        $kodeLaptop = $laptop['kode_laptop'] ?? $laptopId;

        // Pilih rak dokumen secara random
        $rakId = 0;
        try {
            $rakRows = $db->table('ci_rak_dokumen')
                ->where('company_id', 2)
                ->get()->getResultArray();
            if (!empty($rakRows)) {
                $randomRak = $rakRows[array_rand($rakRows)];
                $rakId = (int)($randomRak['rak_id'] ?? 0);
            }
        } catch (\Throwable $rakErr) {
            log_message('error', '[RentalPublic] Gagal ambil rak: ' . $rakErr->getMessage());
        }

        try {
            // Pastikan kolom foto_jaminan4 ada di ci_rentals jika 4 jaminan diupload
            $hasCol4 = false;
            try {
                $colCheck = $db->query("SHOW COLUMNS FROM ci_rentals LIKE 'foto_jaminan4'")->getRow();
                if (!$colCheck) {
                    $db->query("ALTER TABLE ci_rentals ADD COLUMN foto_jaminan4 VARCHAR(255) NULL AFTER foto_jaminan3");
                    $hasCol4 = true;
                } else {
                    $hasCol4 = true;
                }
            } catch (\Throwable $colErr) {}

            $insertData = [
                'invoice_number'           => $order_number,
                'renter_id'                => $renterId,
                'nama_pribadi'             => $name,
                'total_laptop'             => 1,
                'whatsapp'                 => $phone,
                'emergency_contact_number' => $familyPhone,
                'nama_bank'                => $namaBank,
                'nomor_rekening'           => $nomorRek,
                'nama_rekening'            => $namaRek,
                'laptop_id'                => $kodeLaptop,
                'jenis_sewa'               => $request->getPost('rental_type') ?? 'pribadi',
                'invoice_date'             => $startDate,
                'invoice_due_date'         => $endDate,
                'tanggal_kirim'            => $startDate,
                'lama_sewa'                => $duration,
                'harga_harian'             => $hargaHarian,
                'biaya_kirim'              => $shipping,
                'tipe_pengiriman'          => $shippingType,
                'jumlah_deposit'           => $DEPOSIT_AMOUNT,
                'provinsi_ktp'             => $request->getPost('ktp_province_name') ?? '',
                'kabupaten_ktp'            => $request->getPost('ktp_regency_name') ?? '',
                'kecamatan_ktp'            => $request->getPost('ktp_district_name') ?? '',
                'desa_ktp'                 => $request->getPost('ktp_village_name') ?? '',
                'provinsi_current'         => $request->getPost('dom_province_name') ?? '',
                'kabupaten_current'        => $request->getPost('dom_regency_name') ?? '',
                'kecamatan_current'        => $request->getPost('dom_district_name') ?? '',
                'desa_current'             => $request->getPost('dom_village_name') ?? '',
                'domisili'                 => substr($request->getPost('dom_address_detail') ?? '', 0, 100),
                'file_ktp'                 => $ktpFileName,
                'foto_jaminan1'            => $fotoJaminan[0] ?? '',
                'foto_jaminan2'            => $fotoJaminan[1] ?? '',
                'foto_jaminan3'            => $fotoJaminan[2] ?? '',
                'jaminan_tambahan'         => $request->getPost('jaminan_types_json') ?? '[]',
                'accessories'              => $accessoriesJson,
                'nik_pribadi'              => $nik,
                'tau_dari'                 => $tauDari,
                'rak'                      => $rakId,
                'status'                   => 'new',
                'status_pembayaran'        => 'belum',
                'jumlah_dibayar'           => 0,
                'payment_status'           => 'not-paid',
                'status_approve'           => 'pending',
                'created_at'               => date('Y-m-d H:i:s'),
            ];

            if ($hasCol4) {
                $insertData['foto_jaminan4'] = $fotoJaminan[3] ?? '';
            }

            // 1. Insert Master ci_rentals
            $db->table('ci_rentals')->insert($insertData);
            $rentalId = $db->insertID();

            // 2. Insert ci_rental_items (diperlukan untuk tampilan ERP Rent Plan & Detail)
            try {
                $RentalItemModel = new \App\Models\RentalItemModel();
                $RentalItemModel->insert([
                    'rental_id'   => $rentalId,
                    'product_id'  => $kodeLaptop,
                    'quantity'    => 1,
                    'unit_price'  => $hargaHarian,
                    'total_price' => $totalRental,
                ]);
            } catch (\Throwable $itemErr) {
                log_message('error', '[RentalPublic] Error insert rental items: ' . $itemErr->getMessage());
            }

            // 3. Auto-Generate Invoice di ci_invoices
            try {
                $InvoicesModel = new \App\Models\InvoicesModel();
                $invoiceGrandTotal = $totalRental + $shipping + $accessoriesTotal + $ADMIN_FEE;
                $InvoicesModel->insert([
                    'invoice_number'   => $order_number,
                    'company_id'       => 2,
                    'client_id'        => $renterId,
                    'rental_id'        => $rentalId,
                    'invoice_date'     => $startDate,
                    'invoice_due_date' => $endDate,
                    'grand_total'      => $invoiceGrandTotal,
                    'sub_total_amount' => $totalRental + $accessoriesTotal,
                    'status'           => 'unpaid',
                    'created_at'       => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $invErr) {
                log_message('error', '[RentalPublic] Error insert invoice: ' . $invErr->getMessage());
            }

            // ── PROCESS REFERRAL POINTS ──────────────────────────────────────────
            if (!empty($referralCode)) {
                try {
                    if (!$db->tableExists('ci_client_referrals')) {
                        $db->query("CREATE TABLE IF NOT EXISTS ci_client_referrals (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            company_id INT NOT NULL DEFAULT 2,
                            referrer_phone VARCHAR(50) NOT NULL,
                            referrer_name VARCHAR(150) NOT NULL,
                            referrer_user_id INT DEFAULT 0,
                            referral_code VARCHAR(50) NOT NULL,
                            referred_rental_id INT DEFAULT 0,
                            referred_client_name VARCHAR(150) DEFAULT NULL,
                            points INT DEFAULT 1,
                            status VARCHAR(20) DEFAULT 'active',
                            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    }

                    $cleanRef = preg_replace('/\D/', '', $referralCode);
                    $referrer = null;

                    if (!empty($cleanRef)) {
                        $referrer = $db->table('ci_rentals')
                            ->like('whatsapp', $cleanRef)
                            ->where('rental_id !=', $rentalId)
                            ->orderBy('rental_id', 'DESC')
                            ->get()->getRowArray();
                    }

                    if (!$referrer) {
                        $referrer = $db->table('ci_rentals')
                            ->groupStart()
                                ->where('invoice_number', $referralCode)
                                ->orLike('nama_pribadi', $referralCode)
                            ->groupEnd()
                            ->where('rental_id !=', $rentalId)
                            ->orderBy('rental_id', 'DESC')
                            ->get()->getRowArray();
                    }

                    $refName   = $referrer['nama_pribadi'] ?? ($referrer['nama_perusahaan'] ?? $referralCode);
                    $refPhone  = $referrer['whatsapp'] ?? $referralCode;
                    $refUserId = (int)($referrer['renter_id'] ?? 0);

                    $db->table('ci_client_referrals')->insert([
                        'company_id'           => 2,
                        'referrer_phone'       => $refPhone,
                        'referrer_name'        => $refName,
                        'referrer_user_id'     => $refUserId,
                        'referral_code'        => $referralCode,
                        'referred_rental_id'   => $rentalId,
                        'referred_client_name' => $name,
                        'points'               => 1,
                        'status'               => 'active',
                        'created_at'           => date('Y-m-d H:i:s')
                    ]);
                } catch (\Throwable $refErr) {
                    log_message('error', '[Referral System] Error: ' . $refErr->getMessage());
                }
            }

            // --- INTEGRASI GOOGLE DRIVE ---
            try {
                helper('gdrive_helper');
                $clientName = strtoupper(trim($name));
                $folderName = !empty($clientName) ? ($clientName . ' - ' . $order_number) : $order_number;
                $folderId = gdrive_get_or_create_folder($folderName);
                if ($folderId) {
                    $gdriveData = ['gdrive_folder_id' => $folderId];

                    // Upload KTP
                    $actualKtp = $ktpFileName ?: ($fotoJaminan[0] ?? '');
                    if (!empty($actualKtp) && file_exists($uploadDir . $actualKtp)) {
                        $ktpGdriveId = gdrive_upload_file(
                            $uploadDir . $actualKtp,
                            'KTP - ' . $folderName . '.' . pathinfo($actualKtp, PATHINFO_EXTENSION),
                            $folderId
                        );
                        if (!empty($ktpGdriveId)) $gdriveData['gdrive_ktp_id'] = $ktpGdriveId;
                    }

                    // Upload Jaminan 1-3
                    for ($j = 1; $j <= 3; $j++) {
                        $jamFile = $fotoJaminan[$j-1] ?? '';
                        if (!empty($jamFile) && file_exists($uploadDir . $jamFile)) {
                            $jamGdriveId = gdrive_upload_file(
                                $uploadDir . $jamFile,
                                'JAMINAN' . $j . ' - ' . $folderName . '.' . pathinfo($jamFile, PATHINFO_EXTENSION),
                                $folderId
                            );
                            if (!empty($jamGdriveId)) $gdriveData["gdrive_jaminan{$j}_id"] = $jamGdriveId;
                        }
                    }

                    $db->table('ci_rentals')->where('rental_id', $rentalId)->update($gdriveData);
                }
            } catch (\Throwable $gdriveErr) {
                log_message('error', '[GDrive Public] Error: ' . $gdriveErr->getMessage());
            }

            ob_clean(); return $this->response->setJSON([
                'success'      => true,
                'order_number' => $order_number,
                'message'      => 'Pesanan berhasil dikirim!'
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[RentalPublic] Submit error: ' . $e->getMessage());
            ob_clean(); return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan: ' . $e->getMessage()
            ]);
        }
    }

    public function serveFile($folder, $filename)
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return $this->response->setStatusCode(403)->setBody('Access Denied');
        }

        // Sanitize folder and filename to prevent directory traversal
        $folder = str_replace(['..', '/', '\\'], '', $folder);
        $filename = str_replace(['..', '/', '\\'], '', $filename);

        $path = WRITEPATH . 'uploads/' . $folder . '/' . $filename;
        if (empty($folder) || empty($filename) || !file_exists($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $mimeType = mime_content_type($path);
        
        return $this->response
            ->setHeader('Content-Type', $mimeType)
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody(file_get_contents($path));
    }

    public function getPriceByDuration()
    {
        $request = \Config\Services::request();
        $days = (int) $request->getGet('days');
        $kode_laptop = $request->getGet('kode_laptop');

        $db = \Config\Database::connect();

        // Find price_group for the laptop
        $price_group = null;
        if (!empty($kode_laptop)) {
            $laptop = $db->table('mas_laptop')
                ->groupStart()
                    ->where('kode_laptop', $kode_laptop)
                    ->orWhere('id', $kode_laptop)
                ->groupEnd()
                ->get()->getRowArray();
            if ($laptop) {
                $price_group = $laptop['price_group'] ?? null;
            }
        }

        // Find in mas_harga
        $builder = $db->table('mas_harga');
        $builder->where('nama_harga <=', $days);
        $builder->groupStart()
            ->where('nama_harga2 >=', $days)
            ->orWhere('nama_harga2 IS NULL')
            ->orWhere('nama_harga2', '')
            ->groupEnd();
        
        if (!empty($price_group)) {
            $builder->where('nama_group', $price_group);
        }

        $builder->orderBy('nama_harga', 'DESC');
        $query = $builder->get(1);
        $result = $query->getRowArray();

        if ($result && (int)($result['harga'] ?? 0) > 0) {
            return $this->response->setJSON([
                'status' => 'success',
                'price_per_unit' => (int) $result['harga']
            ]);
        } else {
            // Fallback: take highest available tier for price_group or overall (e.g. for 40+ days)
            $builder = $db->table('mas_harga');
            if (!empty($price_group)) {
                $builder->where('nama_group', $price_group);
            }
            $builder->orderBy('nama_harga', 'DESC');
            $fallbackResult = $builder->get(1)->getRowArray();

            if (!$fallbackResult || (int)($fallbackResult['harga'] ?? 0) <= 0) {
                $fallbackResult = $db->table('mas_harga')->orderBy('nama_harga', 'DESC')->get(1)->getRowArray();
            }

            if ($fallbackResult && (int)($fallbackResult['harga'] ?? 0) > 0) {
                return $this->response->setJSON([
                    'status' => 'success',
                    'price_per_unit' => (int) $fallbackResult['harga']
                ]);
            } else {
                return $this->response->setJSON([
                    'status' => 'error',
                    'price_per_unit' => 0
                ]);
            }
        }
    }

    /**
     * Hitung jarak dan tarif ongkir dinamis dari Kantor Iskom
     * Jl. Bukit No 29 B, Kp. Makasar, Jaktim (-6.2664338, 106.8758517)
     */
    public function calculateShipping()
    {
        $request = \Config\Services::request();
        $address = trim($request->getVar('address') ?? '');
        $lat     = $request->getVar('lat');
        $lng     = $request->getVar('lng');

        // Kantor Iskom
        $originLat = -6.2664338;
        $originLng = 106.8758517;

        $destLat = null;
        $destLng = null;

        if ($lat !== null && $lng !== null && is_numeric($lat) && is_numeric($lng) && (float)$lat != 0) {
            $destLat = (float)$lat;
            $destLng = (float)$lng;
        } elseif (!empty($address)) {
            $cleanAddress = preg_replace('/\s+/', ' ', $address);
            $queryUrl = "https://nominatim.openstreetmap.org/search?q=" . urlencode($cleanAddress) . "&format=json&limit=1&countrycodes=id";

            try {
                $client = \Config\Services::curlrequest(['timeout' => 2.5]);
                $response = $client->get($queryUrl, [
                    'headers' => [
                        'User-Agent' => 'IskomShippingCalc/1.0 (info@istanakomputer.com)'
                    ]
                ]);
                if ($response->getStatusCode() === 200) {
                    $json = json_decode($response->getBody(), true);
                    if (!empty($json[0]['lat']) && !empty($json[0]['lon'])) {
                        $destLat = (float)$json[0]['lat'];
                        $destLng = (float)$json[0]['lon'];
                    }
                }
            } catch (\Throwable $e) {}

            // Fallback koordinat jika external geocode gagal
            if ($destLat === null) {
                $destCoord = $this->getJabodetabekFallbackCoords($cleanAddress);
                if ($destCoord) {
                    $destLat = $destCoord['lat'];
                    $destLng = $destCoord['lng'];
                }
            }
        }

        if ($destLat === null || $destLng === null) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Koordinat alamat belum dapat dipastikan. Silakan pilih pengiriman manual atau gunakan tombol GPS.',
                'origin'  => 'Jl. Bukit No 29 B, Kp. Makasar, Jaktim'
            ]);
        }

        // Hitung rute jarak tempuh berkendara (driving distance) via OSRM
        $distance = null;
        try {
            $client = \Config\Services::curlrequest(['timeout' => 2.5]);
            $osrmUrl = "https://router.project-osrm.org/route/v1/driving/{$originLng},{$originLat};{$destLng},{$destLat}?overview=false";
            $osrmRes = $client->get($osrmUrl, [
                'headers' => ['User-Agent' => 'IskomShippingCalc/1.0']
            ]);
            if ($osrmRes->getStatusCode() === 200) {
                $osrmJson = json_decode($osrmRes->getBody(), true);
                if (!empty($osrmJson['routes'][0]['distance'])) {
                    $distance = round(((float)$osrmJson['routes'][0]['distance']) / 1000, 1);
                }
            }
        } catch (\Throwable $e) {}

        // Fallback jika OSRM timeout: Haversine * 1.35 (estimasi faktor jalan darat)
        if ($distance === null) {
            $R = 6371; // km
            $dLat = deg2rad($destLat - $originLat);
            $dLng = deg2rad($destLng - $originLng);
            $a = sin($dLat / 2) * sin($dLat / 2) +
                 cos(deg2rad($originLat)) * cos(deg2rad($destLat)) *
                 sin($dLng / 2) * sin($dLng / 2);
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $haversine = $R * $c;
            $distance = round($haversine * 1.35, 1);
        }

        $shippingCosts = [];
        try {
            $db = \Config\Database::connect();
            $shippingCosts = $db->table('ci_erp_constants')
                ->where('type', 'biaya_kirim')
                ->orderBy('min_km', 'ASC')
                ->orderBy('constants_id', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable $e) {}

        if (empty($shippingCosts)) {
            $shippingCosts = [
                ['constants_id' => 363, 'category_name' => '1 - 20 km', 'min_km' => 1, 'max_km' => 20, 'field_one' => '25000', 'field_two' => '55000'],
                ['constants_id' => 364, 'category_name' => '21 - 25 km', 'min_km' => 21, 'max_km' => 25, 'field_one' => '35000', 'field_two' => '70000'],
                ['constants_id' => 421, 'category_name' => '26 - 30 km', 'min_km' => 26, 'max_km' => 30, 'field_one' => '45000', 'field_two' => '90000'],
            ];
        }

        $matchedTier = null;
        if (!empty($shippingCosts)) {
            $first = $shippingCosts[0];
            if ($distance <= (float)($first['max_km'] ?? 0)) {
                $matchedTier = $first;
            } else {
                foreach ($shippingCosts as $sc) {
                    $min = (float)($sc['min_km'] ?? 0);
                    $max = (float)($sc['max_km'] ?? 0);
                    if ($distance >= $min && ($max == 0 || $distance <= $max)) {
                        $matchedTier = $sc;
                        break;
                    }
                }
            }
            if (!$matchedTier) {
                $matchedTier = end($shippingCosts);
                $matchedTier['is_out_of_range'] = true;
            }
        }

        $costAntar   = (int)($matchedTier['field_one'] ?? 25000);
        $costJemput  = (int)($matchedTier['field_two'] ?? 55000);
        $tierName    = $matchedTier['category_name'] ?? 'Standar';

        return $this->response->setJSON([
            'status'          => true,
            'distance_km'     => $distance,
            'origin'          => 'Jl. Bukit No 29 B, Kp. Makasar, Jaktim',
            'cost_antar'      => $costAntar,
            'cost_jemput'     => $costJemput,
            'tier_name'       => $tierName,
            'tier_id'         => $matchedTier['constants_id'] ?? null,
            'is_out_of_range' => !empty($matchedTier['is_out_of_range'])
        ]);
    }

    private function getJabodetabekFallbackCoords(string $address): ?array
    {
        $addr = strtolower($address);
        $coords = [
            'makasar'         => ['lat' => -6.2664, 'lng' => 106.8758],
            'kramat jati'     => ['lat' => -6.2731, 'lng' => 106.8682],
            'pinang ranti'    => ['lat' => -6.2892, 'lng' => 106.8853],
            'halim'           => ['lat' => -6.2552, 'lng' => 106.8841],
            'ciracas'         => ['lat' => -6.3314, 'lng' => 106.8758],
            'cipayung'        => ['lat' => -6.3241, 'lng' => 106.9021],
            'pasar rebo'      => ['lat' => -6.3211, 'lng' => 106.8614],
            'duren sawit'     => ['lat' => -6.2341, 'lng' => 106.9142],
            'jatinegara'      => ['lat' => -6.2291, 'lng' => 106.8703],
            'matraman'        => ['lat' => -6.2052, 'lng' => 106.8601],
            'pulo gadung'     => ['lat' => -6.1963, 'lng' => 106.8984],
            'pulogadung'      => ['lat' => -6.1963, 'lng' => 106.8984],
            'cakung'          => ['lat' => -6.1843, 'lng' => 106.9463],
            'jakarta timur'   => ['lat' => -6.2250, 'lng' => 106.9004],

            'pancoran'        => ['lat' => -6.2527, 'lng' => 106.8458],
            'tebet'           => ['lat' => -6.2304, 'lng' => 106.8522],
            'pasar minggu'    => ['lat' => -6.2855, 'lng' => 106.8352],
            'mampang'         => ['lat' => -6.2558, 'lng' => 106.8242],
            'cilandak'        => ['lat' => -6.2921, 'lng' => 106.8042],
            'jagakarsa'       => ['lat' => -6.3354, 'lng' => 106.8272],
            'kebayoran baru'  => ['lat' => -6.2443, 'lng' => 106.8006],
            'kebayoran lama'  => ['lat' => -6.2415, 'lng' => 106.7772],
            'pesanggrahan'    => ['lat' => -6.2611, 'lng' => 106.7612],
            'setiabudi'       => ['lat' => -6.2162, 'lng' => 106.8306],
            'jakarta selatan' => ['lat' => -6.2615, 'lng' => 106.8106],

            'menteng'         => ['lat' => -6.1953, 'lng' => 106.8372],
            'gambir'          => ['lat' => -6.1751, 'lng' => 106.8271],
            'senen'           => ['lat' => -6.1882, 'lng' => 106.8462],
            'kemayoran'       => ['lat' => -6.1602, 'lng' => 106.8621],
            'tanah abang'     => ['lat' => -6.1983, 'lng' => 106.8142],
            'cempaka putih'   => ['lat' => -6.1832, 'lng' => 106.8711],
            'sawah besar'     => ['lat' => -6.1552, 'lng' => 106.8311],
            'johar baru'      => ['lat' => -6.1852, 'lng' => 106.8581],
            'jakarta pusat'   => ['lat' => -6.1805, 'lng' => 106.8284],

            'palmerah'        => ['lat' => -6.1983, 'lng' => 106.7942],
            'grogol'          => ['lat' => -6.1663, 'lng' => 106.7862],
            'kebon jeruk'     => ['lat' => -6.1923, 'lng' => 106.7682],
            'kembangan'       => ['lat' => -6.1823, 'lng' => 106.7412],
            'cengkareng'      => ['lat' => -6.1523, 'lng' => 106.7322],
            'kalideres'       => ['lat' => -6.1483, 'lng' => 106.7022],
            'tambora'         => ['lat' => -6.1463, 'lng' => 106.8042],
            'taman sari'      => ['lat' => -6.1463, 'lng' => 106.8182],
            'jakarta barat'   => ['lat' => -6.1683, 'lng' => 106.7588],

            'kelapa gading'   => ['lat' => -6.1603, 'lng' => 106.9062],
            'tanjung priok'   => ['lat' => -6.1263, 'lng' => 106.8822],
            'koja'            => ['lat' => -6.1243, 'lng' => 106.9142],
            'penjaringan'     => ['lat' => -6.1243, 'lng' => 106.7862],
            'pademangan'      => ['lat' => -6.1363, 'lng' => 106.8402],
            'cilincing'       => ['lat' => -6.1203, 'lng' => 106.9402],
            'jakarta utara'   => ['lat' => -6.1384, 'lng' => 106.8642],

            'cimanggis'       => ['lat' => -6.3752, 'lng' => 106.8682],
            'beji'            => ['lat' => -6.3723, 'lng' => 106.8202],
            'cinere'          => ['lat' => -6.3253, 'lng' => 106.7842],
            'pancoran mas'    => ['lat' => -6.3983, 'lng' => 106.8142],
            'sukmajaya'       => ['lat' => -6.4023, 'lng' => 106.8402],
            'sawangan'        => ['lat' => -6.4103, 'lng' => 106.7642],
            'tapos'           => ['lat' => -6.4253, 'lng' => 106.8802],
            'cilodong'        => ['lat' => -6.4353, 'lng' => 106.8402],
            'bojongsari'      => ['lat' => -6.4203, 'lng' => 106.7342],
            'depok'           => ['lat' => -6.4025, 'lng' => 106.7942],

            'pondok gede'     => ['lat' => -6.2863, 'lng' => 106.9142],
            'jatiasih'        => ['lat' => -6.3023, 'lng' => 106.9602],
            'pondok melati'   => ['lat' => -6.3163, 'lng' => 106.9242],
            'jatisampurna'    => ['lat' => -6.3503, 'lng' => 106.9302],
            'cibubur'         => ['lat' => -6.3688, 'lng' => 106.8906],
            'bekasi barat'    => ['lat' => -6.2363, 'lng' => 106.9742],
            'bekasi selatan'  => ['lat' => -6.2623, 'lng' => 106.9802],
            'bekasi timur'    => ['lat' => -6.2623, 'lng' => 107.0142],
            'bekasi utara'    => ['lat' => -6.2163, 'lng' => 107.0002],
            'medan satria'    => ['lat' => -6.1963, 'lng' => 106.9802],
            'rawalumbu'       => ['lat' => -6.2753, 'lng' => 106.9982],
            'mustika jaya'    => ['lat' => -6.3123, 'lng' => 107.0242],
            'bantar gebang'   => ['lat' => -6.3323, 'lng' => 106.9942],
            'tambun'          => ['lat' => -6.2623, 'lng' => 107.0602],
            'cikarang'        => ['lat' => -6.3123, 'lng' => 107.1602],
            'bekasi'          => ['lat' => -6.2383, 'lng' => 106.9756],

            'ciputat'         => ['lat' => -6.3103, 'lng' => 106.7442],
            'pamulang'        => ['lat' => -6.3453, 'lng' => 106.7342],
            'pondok aren'     => ['lat' => -6.2753, 'lng' => 106.7142],
            'bintaro'         => ['lat' => -6.2753, 'lng' => 106.7142],
            'serpong'         => ['lat' => -6.3153, 'lng' => 106.6742],
            'bsd'             => ['lat' => -6.3023, 'lng' => 106.6842],
            'setu'            => ['lat' => -6.3453, 'lng' => 106.6742],
            'tangerang selatan'=>['lat' => -6.2888, 'lng' => 106.7179],
            'pondok bahar'    => ['lat' => -6.2054, 'lng' => 106.7003],
            'karang tengah'   => ['lat' => -6.2162, 'lng' => 106.7142],
            'ciledug'         => ['lat' => -6.2291, 'lng' => 106.7081],
            'larangan'        => ['lat' => -6.2372, 'lng' => 106.7321],
            'pinang'          => ['lat' => -6.2191, 'lng' => 106.6781],
            'cipondoh'        => ['lat' => -6.1852, 'lng' => 106.6781],
            'batuceper'       => ['lat' => -6.1621, 'lng' => 106.6631],
            'benda'           => ['lat' => -6.1261, 'lng' => 106.6851],
            'cibodas'         => ['lat' => -6.1951, 'lng' => 106.6021],
            'jatiuwung'       => ['lat' => -6.1921, 'lng' => 106.5781],
            'periuk'          => ['lat' => -6.1621, 'lng' => 106.5921],
            'negalsari'       => ['lat' => -6.1551, 'lng' => 106.6341],
            'kelapa dua'      => ['lat' => -6.2481, 'lng' => 106.6211],
            'curug'           => ['lat' => -6.2621, 'lng' => 106.5621],
            'pasar kemis'     => ['lat' => -6.1721, 'lng' => 106.5521],
            'tangerang'       => ['lat' => -6.1783, 'lng' => 106.6319],

            'cibinong'        => ['lat' => -6.4806, 'lng' => 106.8337],
            'gunung putri'    => ['lat' => -6.4303, 'lng' => 106.9142],
            'cileungsi'       => ['lat' => -6.4003, 'lng' => 106.9602],
            'citeureup'       => ['lat' => -6.5003, 'lng' => 106.8802],
            'bojong gede'     => ['lat' => -6.4953, 'lng' => 106.7952],
            'bogor'           => ['lat' => -6.5971, 'lng' => 106.8060],
        ];

        foreach ($coords as $key => $coord) {
            if (strpos($addr, $key) !== false) {
                return $coord;
            }
        }
        return null;
    }

    /**
     * AI-Powered KTP OCR Extraction
     * Menggunakan konfigurasi AI dari BotWA (ci_bot_wa_config) dan fallback .env
     */
    public function scanKtpAi()
    {
        $file = $this->request->getFile('file');
        $base64Input = $this->request->getPost('image');

        $imgData = null;
        $mimeType = 'image/jpeg';

        if ($file && $file->isValid()) {
            $imgData = file_get_contents($file->getTempName());
            $mimeType = $file->getClientMimeType() ?: 'image/jpeg';
        } elseif (!empty($base64Input)) {
            if (preg_match('/^data:(image\/[a-zA-Z0-9\+\-\.]+);base64,(.+)$/', $base64Input, $m)) {
                $mimeType = $m[1];
                $imgData = base64_decode($m[2]);
            } else {
                $imgData = base64_decode($base64Input);
            }
        }

        if (empty($imgData)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'File gambar KTP tidak ditemukan.'
            ]);
        }

        // Ambil konfigurasi AI dari BotWA (ci_bot_wa_config)
        $db = \Config\Database::connect();
        $row = $db->table('ci_bot_wa_config')->orderBy('id', 'ASC')->get()->getRowArray();
        $botCfg = ($row && !empty($row['config_json'])) ? json_decode($row['config_json'], true) : [];

        // 1. Cek Gemini Key (dari BotWA config atau .env)
        $geminiKey = trim($botCfg['providers']['gemini']['api_key'] ?? '');
        if (empty($geminiKey)) {
            $geminiKey = trim(env('GEMINI_API_KEY', ''));
        }

        // 2. Cek OpenAI Key (dari BotWA config atau .env)
        $openaiKey = trim($botCfg['providers']['openai']['api_key'] ?? '');
        if (empty($openaiKey)) {
            $openaiKey = trim(env('OPENAI_API_KEY', ''));
        }

        $b64 = base64_encode($imgData);

        // Strategi A: Gemini Vision (Prioritas utama: cepat, sangat akurat pada KTP)
        if (!empty($geminiKey)) {
            $geminiModels = ['gemini-3.6-flash', 'gemini-2.0-flash', 'gemini-1.5-flash', 'gemini-flash-latest'];
            foreach ($geminiModels as $model) {
                $result = $this->_callGeminiVisionKtp($geminiKey, $model, $b64, $mimeType);
                if ($result && (!empty($result['nik']) || !empty($result['nama']))) {
                    return $this->response->setJSON([
                        'success'  => true,
                        'nik'      => $result['nik'],
                        'nama'     => $result['nama'],
                        'provider' => 'gemini (' . $model . ')'
                    ]);
                }
            }
        }

        // Strategi B: OpenAI Vision jika ada
        if (!empty($openaiKey)) {
            $result = $this->_callOpenAiVisionKtp($openaiKey, $b64, $mimeType);
            if ($result && (!empty($result['nik']) || !empty($result['nama']))) {
                return $this->response->setJSON([
                    'success'  => true,
                    'nik'      => $result['nik'],
                    'nama'     => $result['nama'],
                    'provider' => 'openai'
                ]);
            }
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'AI Vision tidak dapat membaca data KTP atau API Key belum terkonfigurasi.'
        ]);
    }

    private function _callGeminiVisionKtp(string $apiKey, string $model, string $b64, string $mimeType): ?array
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . $apiKey;
        $prompt = "Kamu adalah sistem OCR AI presisi tinggi untuk KTP Indonesia (Kartu Tanda Penduduk).\n"
                . "Tugas: Baca dan ekstrak data dari gambar KTP ini.\n\n"
                . "Ekstrak HANYA dua data berikut:\n"
                . "1. NIK: Tepat 16 digit angka Nomor Induk Kependudukan (hanya digit 0-9 tanpa spasi atau simbol).\n"
                . "2. NAMA: Nama lengkap sesuai yang tertera di KTP (huruf kapital, tanpa label 'NAMA', tanpa gelar, tanpa tempat/tgl lahir).\n\n"
                . "Kembalikan HANYA format JSON valid tanpa tanda kutip markdown, tanpa backtick, tanpa penjelasan lain:\n"
                . "{\"nik\": \"...\", \"nama\": \"...\"}\n"
                . "Jika ada data yang tidak terbaca, beri nilai string kosong \"\".";

        $payload = json_encode([
            'contents' => [
                [
                    'parts' => [
                        [
                            'inlineData' => [
                                'mimeType' => $mimeType,
                                'data'     => $b64
                            ]
                        ],
                        [
                            'text' => $prompt
                        ]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature'     => 0.1,
                'maxOutputTokens' => 300
            ]
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ]);
        $res  = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http !== 200 || empty($res)) {
            return null;
        }

        $data = json_decode($res, true);
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        return $this->_parseKtpJsonResponse($text);
    }

    private function _callOpenAiVisionKtp(string $apiKey, string $b64, string $mimeType): ?array
    {
        $url = "https://api.openai.com/v1/chat/completions";
        $prompt = "Kamu adalah sistem OCR AI presisi tinggi untuk KTP Indonesia (Kartu Tanda Penduduk).\n"
                . "Tugas: Baca dan ekstrak data dari gambar KTP ini.\n\n"
                . "Ekstrak HANYA dua data berikut:\n"
                . "1. NIK: Tepat 16 digit angka Nomor Induk Kependudukan (hanya digit 0-9 tanpa spasi atau simbol).\n"
                . "2. NAMA: Nama lengkap sesuai yang tertera di KTP (huruf kapital, tanpa label 'NAMA', tanpa gelar, tanpa tempat/tgl lahir).\n\n"
                . "Kembalikan HANYA format JSON valid tanpa tanda kutip markdown, tanpa backtick, tanpa penjelasan lain:\n"
                . "{\"nik\": \"...\", \"nama\": \"...\"}\n"
                . "Jika ada data yang tidak terbaca, beri nilai string kosong \"\".";

        $payload = json_encode([
            'model'    => 'gpt-4o-mini',
            'messages' => [
                [
                    'role'    => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $prompt],
                        [
                            'type'      => 'image_url',
                            'image_url' => [
                                'url' => "data:{$mimeType};base64,{$b64}"
                            ]
                        ]
                    ]
                ]
            ],
            'max_tokens'  => 300,
            'temperature' => 0.1
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey
            ],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ]);
        $res  = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http !== 200 || empty($res)) {
            return null;
        }

        $data = json_decode($res, true);
        $text = $data['choices'][0]['message']['content'] ?? '';
        return $this->_parseKtpJsonResponse($text);
    }

    private function _parseKtpJsonResponse(string $text): ?array
    {
        if (empty($text)) return null;

        $clean = preg_replace('/^```(?:json)?\s*/i', '', trim($text));
        $clean = preg_replace('/\s*```$/', '', $clean);
        $clean = trim($clean);

        $start = strpos($clean, '{');
        $end   = strrpos($clean, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $clean = substr($clean, $start, $end - $start + 1);
        }

        $decoded = json_decode($clean, true);
        if (!is_array($decoded)) {
            return null;
        }

        $nik = preg_replace('/[^0-9]/', '', (string)($decoded['nik'] ?? ''));
        if (strlen($nik) > 16) {
            $nik = substr($nik, 0, 16);
        }

        $nama = strtoupper(trim((string)($decoded['nama'] ?? '')));
        $nama = preg_replace('/[^A-Z\s\.\,\']/', '', $nama);

        return [
            'nik'  => $nik,
            'nama' => $nama
        ];
    }
}
