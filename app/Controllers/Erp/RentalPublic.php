<?php

namespace App\Controllers\Erp;

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\ConstantsModel;
use App\Controllers\BaseController;

class RentalPublic extends BaseController
{
    /**
     * Redirect route /ref/:code atau /r/:code ke form sewa tanpa URL /public
     */
    public function refRedirect($code = '')
    {
        $code = trim($code);
        $url = site_url('sewa') . (!empty($code) ? '?ref=' . urlencode($code) : '');
        return redirect()->to($url);
    }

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
            // Form publik = penyewa Pribadi: pakai tarif 'semua' + 'pribadi'
            $data['shipping_costs'] = \App\Libraries\ShippingTiers::forJenis($data['shipping_costs'], 'pribadi');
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
        // Form publik = penyewa Pribadi: harga 'semua' + 'pribadi' (harga khusus pribadi menggantikan 'semua')
        $rawHarga = \App\Libraries\PriceTiers::forJenis($rawHarga, 'pribadi');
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

        // ── Referral Detection via GET / Session / Cookie (Task #5780) ──────
        $refCode = trim($this->request->getGet('ref') ?? ($this->request->getGet('referral') ?? ''));
        $session = \Config\Services::session();
        if (!empty($refCode)) {
            $session->set('active_referral_code', $refCode);
            if (!headers_sent()) {
                setcookie('isn_rental_ref', $refCode, time() + (86400 * 30), '/');
            }
        } else {
            $refCode = (string)($session->get('active_referral_code') ?? ($_COOKIE['isn_rental_ref'] ?? ''));
            $refCode = trim($refCode);
        }

        $active_referrer = null;
        if (!empty($refCode)) {
            try {
                if ($db->tableExists('ci_referrers')) {
                    $active_referrer = $db->table('ci_referrers')
                        ->where('referral_code', $refCode)
                        ->where('status', 'active')
                        ->get()->getRowArray();
                }
                if (!$active_referrer) {
                    $cleanRef = preg_replace('/\D/', '', $refCode);
                    $fallbackRental = null;
                    if (!empty($cleanRef)) {
                        $fallbackRental = $db->table('ci_rentals')
                            ->like('whatsapp', $cleanRef)
                            ->orderBy('rental_id', 'DESC')
                            ->get()->getRowArray();
                    }
                    if (!$fallbackRental) {
                        $fallbackRental = $db->table('ci_rentals')
                            ->where('invoice_number', $refCode)
                            ->orderBy('rental_id', 'DESC')
                            ->get()->getRowArray();
                    }
                    if ($fallbackRental) {
                        $active_referrer = [
                            'name'          => $fallbackRental['nama_pribadi'] ?? ($fallbackRental['nama_perusahaan'] ?? $refCode),
                            'referral_code' => $refCode,
                            'phone'         => $fallbackRental['whatsapp'] ?? '',
                        ];
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', '[RentalPublic] Error check referrer: ' . $e->getMessage());
            }
        }

        $data['active_referral_code'] = $refCode;
        $data['active_referrer']      = $active_referrer;

        return view('public/rental_form', $data);
    }

    /**
     * Endpoint AJAX untuk validasi ketersediaan NIK di form publik (Task #5714)
     */
    public function checkNik()
    {
        $db      = \Config\Database::connect();
        $request = \Config\Services::request();
        $nik     = trim($request->getVar('nik') ?? '');
        $nik     = preg_replace('/\D/', '', $nik);

        if (empty($nik) || strlen($nik) !== 16) {
            return $this->response->setJSON([
                'valid'     => false,
                'available' => false,
                'message'   => 'NIK harus terdiri dari 16 digit angka.'
            ]);
        }

        $existing = $db->table('ci_rentals')
            ->select('rental_id, invoice_number, status, nama_pribadi, created_at')
            ->where('nik_pribadi', $nik)
            ->where('nik_pribadi !=', '')
            ->where('nik_pribadi !=', '-')
            ->orderBy('rental_id', 'DESC')
            ->get()->getRowArray();

        if ($existing) {
            $status = $existing['status'] ?? '';
            if (in_array($status, ['new', 'pending', 'masalah'])) {
                $msg = 'NIK ini sudah terdaftar dan masih memiliki transaksi sewa aktif / dalam proses (No. Invoice: ' . ($existing['invoice_number'] ?? '-') . '). Pengajuan baru tidak dapat diproses.';
            } else {
                $msg = 'NIK ini sudah pernah terdaftar di sistem. Untuk penyewaan kembali atau perpanjangan, silakan hubungi admin kami via WhatsApp.';
            }

            return $this->response->setJSON([
                'valid'     => true,
                'available' => false,
                'message'   => $msg,
                'status'    => $status,
                'invoice'   => $existing['invoice_number'] ?? ''
            ]);
        }

        return $this->response->setJSON([
            'valid'     => true,
            'available' => true,
            'message'   => 'NIK valid dan dapat digunakan.'
        ]);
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
        $tauDari     = trim($request->getPost('tau_dari') ?? '');
        $tauDariCustom = trim($request->getPost('tau_dari_custom') ?? '');
        if ((empty($tauDari) || in_array(strtolower($tauDari), ['lain-lain', 'lain lain', 'lainnya', 'ketik sendiri', 'lainnya (ketik sendiri)', 'other'])) && !empty($tauDariCustom)) {
            $tauDari = $tauDariCustom;
        }
        if (empty($tauDari)) {
            $tauDari = 'rental-public';
        }
        $referralCode= trim($request->getPost('referral_code') ?? '');
        if (empty($referralCode)) {
            $session = \Config\Services::session();
            $referralCode = (string)($session->get('active_referral_code') ?? ($_COOKIE['isn_rental_ref'] ?? ''));
            $referralCode = trim($referralCode);
        }

        // Validation of primary fields
        if (empty($name) || empty($phone) || empty($familyPhone) || empty($nik) || empty($laptopId) || empty($startDate) || empty($endDate) || $duration < 1 || empty($ktpProv)) {
            ob_clean();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mohon lengkapi seluruh data diri (Nama, NIK, No. WA), tanggal sewa, dan alamat KTP Anda.'
            ]);
        }

        // ── Validasi Duplikasi NIK (Task #5714) ──
        $cleanNik = preg_replace('/\D/', '', $nik);
        if (strlen($cleanNik) !== 16) {
            ob_clean();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'NIK harus terdiri dari 16 digit angka yang valid.'
            ]);
        }

        $existingRental = $db->table('ci_rentals')
            ->select('rental_id, invoice_number, status, nama_pribadi, created_at')
            ->where('nik_pribadi', $cleanNik)
            ->where('nik_pribadi !=', '')
            ->where('nik_pribadi !=', '-')
            ->orderBy('rental_id', 'DESC')
            ->get()->getRowArray();

        if ($existingRental) {
            ob_clean();
            $status = $existingRental['status'] ?? '';
            if (in_array($status, ['new', 'pending', 'masalah'])) {
                $msg = 'NIK ' . $cleanNik . ' sudah terdaftar dan masih memiliki transaksi sewa yang sedang aktif atau dalam proses (No. Invoice: ' . ($existingRental['invoice_number'] ?? '-') . '). Tidak dapat mengajukan sewa baru dengan NIK yang sama.';
            } else {
                $msg = 'NIK ' . $cleanNik . ' sudah pernah terdaftar di sistem kami. Untuk penyewaan kembali atau perpanjangan sewa, silakan hubungi admin via WhatsApp.';
            }
            return $this->response->setJSON([
                'success' => false,
                'message' => $msg
            ]);
        }

        // Skema Jaminan & Nilai Deposit (wajib ditentukan server berdasarkan skema, abaikan manipulasi deposit_uang dari client)
        $skemaJaminan = trim($request->getPost('skema_jaminan') ?? 'deposit_2dok');

        $depositKtpVal = get_rental_deposit_ktp(2);
        $depositStdVal = get_rental_deposit_standar(2);

        if ($skemaJaminan === 'ktp_deposit25') {
            $DEPOSIT_AMOUNT = $depositKtpVal;
            $requiredDocs   = 0;
        } elseif ($skemaJaminan === 'tanpa_deposit4') {
            $DEPOSIT_AMOUNT = 0;
            $requiredDocs   = 4;
        } else {
            // Default: deposit_2dok
            $skemaJaminan   = 'deposit_2dok';
            $DEPOSIT_AMOUNT = $depositStdVal;
            $requiredDocs   = 2;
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

        // Validation of guarantees count (unik, tidak boleh duplikat)
        $jaminan_arr = json_decode($request->getPost('jaminan_types_json') ?? '[]', true) ?: [];
        $jaminan_arr = array_values(array_unique(array_filter(array_map('trim', $jaminan_arr), function($v) {
            return $v !== '' && stripos($v, 'deposit') === false;
        })));

        if ($requiredDocs > 0 && count($jaminan_arr) !== $requiredDocs) {
            ob_clean();
            return $this->response->setJSON([
                'success' => false,
                'message' => $requiredDocs === 4
                    ? 'Skema Tanpa Deposit wajib melampirkan tepat 4 dokumen jaminan asli yang berbeda.'
                    : 'Skema Deposit Rp 700.000 wajib melampirkan tepat 2 jaminan tambahan.'
            ]);
        }

        // Validation of guarantee file uploads
        if ($requiredDocs > 0) {
            foreach ($jaminan_arr as $val) {
                $slug = preg_replace('/[^a-z0-9]/', '_', strtolower($val));
                $file = $this->request->getFile('jaminan_doc_' . $slug);
                if (!$file || !$file->isValid() || $file->getSize() <= 0) {
                    ob_clean();
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Harap upload dokumen yang valid untuk jaminan: ' . $val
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
                'kurir_id'                 => null,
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
                'nik_pribadi'              => $cleanNik,
                'tau_dari'                 => mb_substr($tauDari, 0, 80),
                'kesesuaian_admin'         => trim($request->getPost('kesesuaian_admin') ?? '') ?: 'sudah_sesuai',
                'masukan_admin'            => trim($request->getPost('masukan_admin') ?? '') ?: null,
                'rak'                      => $rakId,
                'status'                   => 'pending',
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

            // 1b. Auto-sync ke CRM Customers (#5811)
            try {
                (new \App\Models\CrmCustomersModel())->syncFromRental($rentalId);
            } catch (\Throwable $crmErr) {
                log_message('error', '[RentalPublic] Gagal sync ke CRM Customer: ' . $crmErr->getMessage());
            }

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

            // 4. Send Android Push Notification
            try {
                $superUsers = $db->table('ci_erp_users')
                    ->whereIn('user_type', ['company', 'super_user', 'superadmin'])
                    ->where('is_active', 1)
                    ->get()->getResultArray();
                $userIds = array_column($superUsers, 'user_id');

                $staffRoles = $db->table('ci_staff_roles')
                    ->groupStart()
                        ->where('role_access', 1)
                        ->orLike('role_resources', 'rent_plan')
                        ->orLike('role_resources', 'mobile_rent_plan_enable')
                    ->groupEnd()
                    ->get()->getResultArray();

                if (!empty($staffRoles)) {
                    $roleIds = array_column($staffRoles, 'role_id');
                    if (!empty($roleIds)) {
                        $staffUsers = $db->table('ci_erp_users')
                            ->whereIn('user_role_id', $roleIds)
                            ->where('user_type', 'staff')
                            ->where('is_active', 1)
                            ->get()->getResultArray();
                        $userIds = array_merge($userIds, array_column($staffUsers, 'user_id'));
                    }
                }
                
                $userIds = array_unique($userIds);

                if (!empty($userIds)) {
                    $tokens = $db->table('ci_user_fcm_tokens')->whereIn('user_id', $userIds)->get()->getResultArray();
                    if (!empty($tokens)) {
                        $fcmTokens = array_column($tokens, 'fcm_token');
                        $notifTitle = "Penyewa Baru (Pending Verifikasi)";
                        $laptopNameStr = $laptop['name'] ?? $kodeLaptop;
                        $notifBody = "Ada pengajuan sewa baru menunggu verifikasi dari " . $name . " (" . $laptopNameStr . ")";
                        
                        \App\Controllers\MobileApi::send_push($fcmTokens, $notifTitle, $notifBody, [
                            'type' => 'rent_plan'
                        ]);
                    }
                }
            } catch (\Throwable $fcmErr) {
                log_message('error', '[RentalPublic] FCM Error: ' . $fcmErr->getMessage());
            }

            // ── PROCESS REFERRAL SYSTEM (Task #5780) ───────────────────────────────
            if (!empty($referralCode)) {
                try {
                    if (!$db->tableExists('ci_client_referrals')) {
                        $db->query("CREATE TABLE IF NOT EXISTS ci_client_referrals (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            company_id INT NOT NULL DEFAULT 2,
                            referrer_id INT NOT NULL DEFAULT 0,
                            referrer_phone VARCHAR(50) NOT NULL,
                            referrer_name VARCHAR(150) NOT NULL,
                            referrer_user_id INT DEFAULT 0,
                            referral_code VARCHAR(50) NOT NULL,
                            referred_rental_id INT DEFAULT 0,
                            referred_client_name VARCHAR(150) DEFAULT NULL,
                            lead_phone VARCHAR(50) DEFAULT NULL,
                            order_number VARCHAR(50) DEFAULT NULL,
                            deal_amount DECIMAL(15,2) DEFAULT 0.00,
                            commission_amount DECIMAL(15,2) DEFAULT 0.00,
                            commission_status VARCHAR(20) DEFAULT 'pending',
                            stage VARCHAR(30) DEFAULT 'sewa',
                            channel VARCHAR(50) DEFAULT 'link',
                            points INT DEFAULT 1,
                            status VARCHAR(20) DEFAULT 'active',
                            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    }
                    if (!$db->tableExists('ci_referrers')) {
                        $db->query("CREATE TABLE IF NOT EXISTS ci_referrers (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            company_id INT NOT NULL DEFAULT 2,
                            referral_code VARCHAR(50) NOT NULL UNIQUE,
                            name VARCHAR(150) NOT NULL,
                            phone VARCHAR(50) NOT NULL,
                            email VARCHAR(100) DEFAULT NULL,
                            category VARCHAR(50) NOT NULL DEFAULT 'partner',
                            bank_name VARCHAR(50) DEFAULT NULL,
                            bank_account_number VARCHAR(50) DEFAULT NULL,
                            bank_account_holder VARCHAR(150) DEFAULT NULL,
                            commission_type VARCHAR(20) NOT NULL DEFAULT 'percentage',
                            commission_rate DECIMAL(10,2) NOT NULL DEFAULT 5.00,
                            points INT NOT NULL DEFAULT 0,
                            status VARCHAR(20) NOT NULL DEFAULT 'active',
                            notes TEXT DEFAULT NULL,
                            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    }

                    // Cek apakah transaksi rental ini sudah pernah dicatat referral-nya (cegah duplikasi)
                    $existingRefTx = $db->table('ci_client_referrals')
                        ->where('referred_rental_id', $rentalId)
                        ->get()->getRowArray();

                    if (!$existingRefTx) {
                        $refRecord = null;
                        if ($db->tableExists('ci_referrers')) {
                            $refRecord = $db->table('ci_referrers')
                                ->where('referral_code', $referralCode)
                                ->get()->getRowArray();
                        }

                        $refName     = '';
                        $refPhone    = '';
                        $refUserId   = 0;
                        $commRate    = 5.00;
                        $commType    = 'percentage';
                        $referrerId  = 0;

                        if ($refRecord) {
                            $referrerId  = (int)$refRecord['id'];
                            $refName     = $refRecord['name'];
                            $refPhone    = $refRecord['phone'];
                            $commRate    = (float)($refRecord['commission_rate'] ?? 5.00);
                            $commType    = $refRecord['commission_type'] ?? 'percentage';
                        } else {
                            // Fallback cari di ci_rentals
                            $cleanRef = preg_replace('/\D/', '', $referralCode);
                            $fallbackRental = null;
                            if (!empty($cleanRef)) {
                                $fallbackRental = $db->table('ci_rentals')
                                    ->like('whatsapp', $cleanRef)
                                    ->where('rental_id !=', $rentalId)
                                    ->orderBy('rental_id', 'DESC')
                                    ->get()->getRowArray();
                            }
                            if (!$fallbackRental) {
                                $fallbackRental = $db->table('ci_rentals')
                                    ->groupStart()
                                        ->where('invoice_number', $referralCode)
                                        ->orLike('nama_pribadi', $referralCode)
                                    ->groupEnd()
                                    ->where('rental_id !=', $rentalId)
                                    ->orderBy('rental_id', 'DESC')
                                    ->get()->getRowArray();
                            }

                            if ($fallbackRental) {
                                $refName   = $fallbackRental['nama_pribadi'] ?? ($fallbackRental['nama_perusahaan'] ?? $referralCode);
                                $refPhone  = $fallbackRental['whatsapp'] ?? $referralCode;
                                $refUserId = (int)($fallbackRental['renter_id'] ?? 0);
                            } else {
                                $refName   = $referralCode;
                                $refPhone  = $referralCode;
                            }

                            // Daftarkan otomatis ke ci_referrers agar tercatat terstruktur
                            if ($db->tableExists('ci_referrers')) {
                                $db->table('ci_referrers')->insert([
                                    'company_id'      => 2,
                                    'referral_code'   => strtoupper($referralCode),
                                    'name'            => $refName,
                                    'phone'           => $refPhone,
                                    'category'        => 'client',
                                    'commission_type' => 'percentage',
                                    'commission_rate' => 5.00,
                                    'points'          => 0,
                                    'status'          => 'active',
                                    'created_at'      => date('Y-m-d H:i:s'),
                                ]);
                                $referrerId = $db->insertID();
                            }
                        }

                        // Hitung perkiraan komisi murni dari invoice sewa bersih (tanpa admin fee, ongkir, deposit)
                        $dealAmount = (float)($totalRental ?? 0);
                        if ($dealAmount <= 0) {
                            $dealAmount = (float)($invoiceGrandTotal ?? 0);
                        }
                        if ($commType === 'percentage') {
                            $commAmount = round(($dealAmount * $commRate) / 100);
                        } else {
                            $commAmount = $commRate;
                        }

                        // Insert ke ci_client_referrals
                        $db->table('ci_client_referrals')->insert([
                            'company_id'           => 2,
                            'referrer_id'          => $referrerId,
                            'referrer_phone'       => $refPhone,
                            'referrer_name'        => $refName,
                            'referrer_user_id'     => $refUserId,
                            'referral_code'        => strtoupper($referralCode),
                            'referred_rental_id'   => $rentalId,
                            'referred_client_name' => $name,
                            'lead_phone'           => $phone,
                            'order_number'         => $order_number ?? '',
                            'deal_amount'          => $dealAmount,
                            'commission_amount'    => $commAmount,
                            'commission_status'    => 'pending',
                            'stage'                => 'sewa',
                            'channel'              => 'web_public',
                            'points'               => 1,
                            'status'               => 'active',
                            'created_at'           => date('Y-m-d H:i:s'),
                            'updated_at'           => date('Y-m-d H:i:s')
                        ]);

                        // Tambahkan poin ke ci_referrers
                        if ($referrerId > 0 && $db->tableExists('ci_referrers')) {
                            $db->table('ci_referrers')->where('id', $referrerId)->increment('points', 1);
                        }
                    }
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

            // --- AUTO-SAVE KONTAK KE AKUN GOOGLE BISNIS (WHATSAPP BISNIS) ---
            try {
                $contactsService = new \App\Libraries\GoogleContactsService();
                $contactsService->saveRentalContact((int)$rentalId, 2);
            } catch (\Throwable $contactErr) {
                log_message('error', '[RentalPublic Contacts Auto-Save Error] ' . $contactErr->getMessage());
            }

            // ── CREATE DUITKU PAYMENT LINK (SANDBOX / PROD) ──────────────────────
            $duitkuPaymentUrl = '';
            $duitkuReference  = '';
            try {
                $duitku = new \App\Libraries\DuitkuService();
                if ($duitku->isConfigured()) {
                    $payAmount = (int) round($totalRental + $shipping + $accessoriesTotal + $ADMIN_FEE + $DEPOSIT_AMOUNT);
                    if ($payAmount >= 10000) {
                        $mOrderId = preg_replace('/[^A-Za-z0-9]/', '', (string) $order_number) . '-' . time();
                        $dRes = $duitku->createInvoice([
                            'amount'          => $payAmount,
                            'merchantOrderId' => substr($mOrderId, 0, 40),
                            'paymentMethod'   => 'BC',
                            'productDetails'  => 'Sewa Laptop ' . $order_number . ' - ' . $name,
                            'customerName'    => $name,
                            'email'           => !empty($email) ? $email : 'customer@istanakomputer.com',
                            'phoneNumber'     => $phone,
                            'returnUrl'       => site_url('rental-public'),
                        ]);
                        if (!empty($dRes['success'])) {
                            $duitkuPaymentUrl = $dRes['paymentUrl'] ?? '';
                            $duitkuReference  = $dRes['reference'] ?? '';
                            $db->table('ci_duitku_transactions')->insert([
                                'rental_id'         => (int) $rentalId,
                                'merchant_order_id' => $dRes['merchantOrderId'],
                                'reference'         => $duitkuReference,
                                'payment_method'    => 'BC',
                                'amount'            => $payAmount,
                                'payment_url'       => $duitkuPaymentUrl,
                                'va_number'         => $dRes['vaNumber'] ?? '',
                                'qr_string'         => $dRes['qrString'] ?? '',
                                'status'            => 'PENDING',
                                'raw_response'      => json_encode($dRes['raw'] ?? []),
                            ]);
                        }
                    }
                }
            } catch (\Throwable $dkErr) {
                log_message('error', '[RentalPublic Duitku Error] ' . $dkErr->getMessage());
            }

            ob_clean(); return $this->response->setJSON([
                'success'      => true,
                'rental_id'    => (int) $rentalId,
                'order_number' => $order_number,
                'payment_url'  => $duitkuPaymentUrl,
                'reference'    => $duitkuReference,
                'status'       => 'pending',
                'message'      => 'Data berhasil dikirim! Data segera kami verifikasi ya kak, nanti kami info kembali.'
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[RentalPublic] Submit error: ' . $e->getMessage());
            ob_clean(); return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * POST rental-public/duitku-pay
     * Membuat link pembayaran Duitku untuk pesanan dari form publik berdasarkan metode pilihan.
     */
    public function duitkuPay()
    {
        $rentalId      = (int) ($this->request->getPost('rental_id') ?? 0);
        $paymentMethod = trim((string) ($this->request->getPost('payment_method') ?? 'BC'));
        if ($rentalId <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'ID pesanan tidak valid.']);
        }

        $db     = \Config\Database::connect();
        $rental = $db->table('ci_rentals')->where('rental_id', $rentalId)->get()->getRowArray();
        if (!$rental) {
            return $this->response->setJSON(['success' => false, 'message' => 'Pesanan tidak ditemukan.']);
        }

        $hari   = max(1, (int) ($rental['lama_sewa'] ?? 1));
        $amount = (int) round(
            ($hari * (float) ($rental['harga_harian'] ?? 0))
            + (float) ($rental['biaya_kirim'] ?? 0)
            + (float) ($rental['jumlah_deposit'] ?? 0)
            + get_rental_admin_fee(2)
        );
        if ($amount < 10000) {
            $amount = 10000;
        }

        $clientName = trim((string) ($rental['nama_pribadi'] ?? 'Pelanggan'));
        $invBase    = preg_replace('/[^A-Za-z0-9]/', '', (string) ($rental['invoice_number'] ?? ('R' . $rentalId)));
        $mOrderId   = substr($invBase, 0, 22) . '-' . time();

        $duitku = new \App\Libraries\DuitkuService();
        $res    = $duitku->createInvoice([
            'amount'          => $amount,
            'merchantOrderId' => $mOrderId,
            'paymentMethod'   => $paymentMethod ?: 'BC',
            'productDetails'  => 'Sewa Laptop ' . ($rental['invoice_number'] ?? ('#' . $rentalId)) . ' - ' . $clientName,
            'customerName'    => $clientName,
            'email'           => 'customer@istanakomputer.com',
            'phoneNumber'     => (string) ($rental['whatsapp'] ?? '081210846420'),
            'returnUrl'       => site_url('rental-public'),
        ]);

        if (!$res['success']) {
            return $this->response->setJSON(['success' => false, 'message' => $res['message'] ?? 'Gagal membuat transaksi Duitku.']);
        }

        try {
            $db->table('ci_duitku_transactions')->insert([
                'rental_id'         => $rentalId,
                'merchant_order_id' => $res['merchantOrderId'],
                'reference'         => $res['reference'],
                'payment_method'    => $paymentMethod ?: 'BC',
                'amount'            => $amount,
                'payment_url'       => $res['paymentUrl'],
                'va_number'         => $res['vaNumber'],
                'qr_string'         => $res['qrString'],
                'status'            => 'PENDING',
                'raw_response'      => json_encode($res['raw'] ?? []),
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[RentalPublic duitkuPay] ' . $e->getMessage());
        }

        return $this->response->setJSON([
            'success'     => true,
            'payment_url' => $res['paymentUrl'],
            'va_number'   => $res['vaNumber'],
            'reference'   => $res['reference'],
        ]);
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
        \App\Libraries\PriceTiers::scope($builder, 'pribadi'); // form publik = Pribadi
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
            \App\Libraries\PriceTiers::scope($builder, 'pribadi');
            if (!empty($price_group)) {
                $builder->where('nama_group', $price_group);
            }
            $builder->orderBy('nama_harga', 'DESC');
            $fallbackResult = $builder->get(1)->getRowArray();

            if (!$fallbackResult || (int)($fallbackResult['harga'] ?? 0) <= 0) {
                $fallbackResult = \App\Libraries\PriceTiers::scope($db->table('mas_harga'), 'pribadi')->orderBy('nama_harga', 'DESC')->get(1)->getRowArray();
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
        $alasanGeo = '';
        $pesanGeo  = '';

        if ($lat !== null && $lng !== null && is_numeric($lat) && is_numeric($lng) && (float)$lat != 0) {
            $destLat = (float)$lat;
            $destLng = (float)$lng;
        } elseif (!empty($address)) {
            $cleanAddress = preg_replace('/\s+/', ' ', $address);

            // Sebelumnya: satu kueri, Nominatim limit=1, timeout 2,5 detik. Alamat seperti
            // "Margonda Residence 5 belakang Dmall, Depok" tidak ketemu -> jatuh ke koordinat
            // pusat kecamatan (Beji) -> 21,6 km, padahal titik sebenarnya 19,8 km, sehingga
            // form publik menolak pelanggan yang sebenarnya masuk jangkauan.
            // Sekarang: beberapa kandidat kueri + 5 kandidat per kueri, DIBATASI ke wilayah
            // layanan Jabodetabek (kecuali alamat menyebut wilayah lain), lalu dipilih
            // kandidat TERDEKAT yang skornya sepadan — bukan kandidat pertama/berskor brutu.
            // Bukti yang diperbaiki (produksi 15 Okt 2026): "Cikarang" -> 121,5 km.
            $geo = \App\Libraries\GeocoderAlamat::geocode($cleanAddress);
            if (!empty($geo['ok'])) {
                $destLat = $geo['lat'];
                $destLng = $geo['lng'];
            } else {
                $alasanGeo = (string)($geo['alasan'] ?? 'tidak_ditemukan');
                $pesanGeo  = (string)($geo['pesan'] ?? '');
            }

            // Fallback koordinat jika external geocode gagal
            if ($destLat === null) {
                $destCoord = $this->getJabodetabekFallbackCoords($cleanAddress);
                if ($destCoord) {
                    $destLat = $destCoord['lat'];
                    $destLng = $destCoord['lng'];
                    $alasanGeo = '';
                }
            }
        }

        if ($destLat === null || $destLng === null) {
            // Alasan kegagalan WAJIB jelas: alamat di luar wilayah layanan BUKAN alasan
            // memakai angka jauh sebagai tier ongkir (dulu "Cikarang" tertagih tier 29-35 km
            // dari kandidat nama tempat yang sama di lokasi 121,5 km).
            $pesan = 'Koordinat alamat belum dapat dipastikan. Silakan pilih pengiriman manual atau gunakan tombol GPS.';
            if ($alasanGeo === 'luar_wilayah_layanan') {
                $pesan = 'Alamat yang paling cocok berada di luar wilayah layanan (Jabodetabek). Silakan pilih pengiriman manual atau hubungi admin.';
            } elseif ($pesanGeo !== '') {
                $pesan = $pesanGeo . ' Silakan pilih pengiriman manual atau gunakan tombol GPS.';
            }
            return $this->response->setJSON([
                'status'  => false,
                'message' => $pesan,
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

        // Aturan Owner (15 Okt 2026): jarak dibulatkan KE BAWAH ke bilangan bulat km
        // SEBELUM dicocokkan ke tier ongkir — "20,9 masih ke hitung 20 km". Jadi 20,6 km
        // masuk tier '1 - 20 km'; 21,0-21,9 -> tier 21-28; 35,9 masih tier 29-35;
        // mulai 36 km barulah benar-benar di luar jangkauan. Angka yang DITAMPILKAN ke
        // pelanggan tetap 1 desimal (distance_km) supaya jujur, HANYA pemilihan tier
        // yang memakai hasil pembulatan ke bawah ini. Nominal tarif tidak diubah.
        // Sebab (bukti produksi 15 Okt 2026): pelanggan Depok 20,6 km tidak cocok tier
        // mana pun (20,6 > 20 dan < 21) -> jatuh ke fallback end($shippingCosts):
        // tier '29 - 35 km' + is_out_of_range=true + tarif cadangan 45.000/90.000,
        // padahal tier 1-20 km = 25.000/50.000.
        // Satu sumber kebenaran bersama bot WA: App\Libraries\OngkirTier.
        // (Pemilihan tier dilakukan SESUDAH daftar tier dibaca di bawah.)

        $shippingCosts = [];
        try {
            $db = \Config\Database::connect();
            $shippingCosts = $db->table('ci_erp_constants')
                ->where('type', 'biaya_kirim')
                ->orderBy('min_km', 'ASC')
                ->orderBy('constants_id', 'ASC')
                ->get()->getResultArray();
            // Tarif sesuai tipe penyewa (param jenis_sewa: pribadi | perusahaan). Form publik tidak mengirim => pribadi.
            $jenisSewa     = \App\Libraries\ShippingTiers::normalize($request->getVar('jenis_sewa'), 'pribadi');
            $shippingCosts = \App\Libraries\ShippingTiers::forJenis($shippingCosts, $jenisSewa);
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
            // Pencocokan tier memakai jarak yang dibulatkan KE BAWAH (aturan Owner);
            // lihat App\Libraries\OngkirTier::cocok().
            $hasilTier = \App\Libraries\OngkirTier::cocok($shippingCosts, $distance);
            $matchedTier = $hasilTier['tier'];
            if ($hasilTier['out_of_range'] && $matchedTier !== null) {
                $matchedTier['is_out_of_range'] = true;
            }
        }

        $costAntar   = (int)($matchedTier['field_one'] ?? 25000);
        $costJemput  = (int)($matchedTier['field_two'] ?? 55000);
        $tierName    = $matchedTier['category_name'] ?? 'Standar';
        $isOutOfRange = !empty($matchedTier['is_out_of_range']);

        // Minimal masa sewa mengikuti URUTAN tier di tabel Biaya Kirim (sumber kebenaran Owner):
        // tier pertama (mis. 1-20 km) tanpa minimal, tier kedua 2 minggu, tier ketiga 1 bulan.
        // Jadi kalau Owner mengubah rentangnya di menu Biaya Kirim, aturan ini ikut berubah.
        $minSewaHari = 0;
        foreach ($shippingCosts as $urutan => $sc) {
            if (($matchedTier['constants_id'] ?? null) == ($sc['constants_id'] ?? null)) {
                $minSewaHari = $urutan <= 0 ? 0 : ($urutan === 1 ? 14 : 30);
                break;
            }
        }
        if ($isOutOfRange) {
            $minSewaHari = 0;
        }
        $maksKm = (float)(($shippingCosts[count($shippingCosts) - 1]['max_km'] ?? 0));

        // Kolom BARU `jarak_tampil` (+ teksnya): bilangan bulat hasil pembulatan KE BAWAH,
        // angka yang SAMA dengan yang dipakai memilih tier — inilah yang boleh dilihat
        // pelanggan (aturan Owner 15 Okt 2026: "di tampilkan ke pelanggan dibulatkan saja
        // 20 km"). `distance_km` SENGAJA tidak diubah (tetap 1 desimal) supaya pemakai lama
        // (form, ERP, hitungan internal) tidak rusak. Presisi tetap masuk log untuk
        // penelusuran.
        $jarakTampil     = \App\Libraries\OngkirTier::jarakTier($distance);
        $jarakTampilTeks = \App\Libraries\OngkirTier::teksTampil($distance);
        log_message('info', '[calculateShipping] jarak presisi=' . number_format((float)$distance, 1, '.', '')
            . ' km | tampil=' . $jarakTampilTeks . ' | tier=' . $tierName
            . ' | luar_jangkauan=' . ($isOutOfRange ? '1' : '0'));

        return $this->response->setJSON([
            'status'          => true,
            'distance_km'     => $distance,
            'jarak_tampil'    => $jarakTampil,
            'jarak_tampil_teks' => $jarakTampilTeks,
            'origin'          => 'Jl. Bukit No 29 B, Kp. Makasar, Jaktim',
            'cost_antar'      => $costAntar,
            'cost_jemput'     => $costJemput,
            'tier_name'       => $tierName,
            'tier_id'         => $matchedTier['constants_id'] ?? null,
            'min_sewa_hari'   => $minSewaHari,
            'maks_km'         => $maksKm,
            'is_out_of_range' => $isOutOfRange
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // PERPANJANGAN SEWA (permintaan Owner, 13 Nov 2026)
    // Klien lama cukup memasukkan nomor HP -> seluruh data sewa sebelumnya
    // terisi otomatis; dia hanya memilih tanggal mulai & lama sewa.
    // ══════════════════════════════════════════════════════════════════

    public function formPerpanjang()
    {
        return view('public/rental_perpanjang', ['app_name' => 'Istana Komputer']);
    }

    /** Langkah 1: cari data sewa terakhir berdasarkan nomor HP. */
    public function lookupPerpanjang()
    {
        $hp = trim((string) ($this->request->getPost('phone') ?? ''));
        $db = \Config\Database::connect();

        $prev = $this->cariRentalTerakhir($db, $hp);
        if (!$prev) {
            return $this->response->setJSON([
                'status'  => 'not_found',
                'message' => 'Nomor HP ini belum punya riwayat sewa. Silakan isi form sewa baru.',
                'url'     => site_url('rental-public'),
            ]);
        }

        $laptop = null;
        try {
            $laptop = $db->table('mas_laptop')
                ->groupStart()->where('kode_laptop', $prev['laptop_id'])->orWhere('id', $prev['laptop_id'])->groupEnd()
                ->get()->getRowArray();
        } catch (\Throwable $e) {}

        // Nama aksesoris & jaminan dari data sebelumnya (tanpa menampilkan dokumen)
        $accNames = [];
        foreach ((json_decode((string) ($prev['accessories'] ?? '[]'), true) ?: []) as $a) {
            if (!empty($a['nama'])) $accNames[] = $a['nama'];
        }
        $jamNames = [];
        $jamRaw = json_decode((string) ($prev['jaminan_tambahan'] ?? '[]'), true);
        if (!is_array($jamRaw)) {
            $jamRaw = array_filter(array_map('trim', explode(',', str_replace(['[', ']', '"'], '', (string) ($prev['jaminan_tambahan'] ?? '')))));
        }
        $jamIds   = array_values(array_filter($jamRaw, static fn($v) => ctype_digit((string) $v)));
        $jamNames = array_values(array_filter($jamRaw, static fn($v) => !ctype_digit((string) $v) && trim((string) $v) !== ''));
        if (!empty($jamIds)) {
            try {
                $rows = $db->table('ci_erp_constants')->whereIn('constants_id', $jamIds)->get()->getResultArray();
                foreach ($rows as $r) $jamNames[] = $r['category_name'];
            } catch (\Throwable $e) {}
        }

        // Alamat: jangan ulang bagian yang sudah tertulis di domisili
        $parts = array_filter([trim((string) ($prev['domisili'] ?? ''))]);
        foreach (['desa_current', 'kecamatan_current', 'kabupaten_current', 'provinsi_current'] as $f) {
            $v = trim((string) ($prev[$f] ?? ''));
            if ($v === '') continue;
            $sudah = false;
            foreach ($parts as $p) {
                if ($p !== '' && stripos($p, $v) !== false) { $sudah = true; break; }
            }
            if (!$sudah) $parts[] = $v;
        }
        $alamat = implode(', ', $parts);

        // Saran tanggal mulai = sehari setelah sewa terakhir berakhir (kalau sudah lewat -> hari ini)
        $saran = date('Y-m-d');
        if (!empty($prev['invoice_due_date'])) {
            $besok = date('Y-m-d', strtotime((string) $prev['invoice_due_date'] . ' +1 day'));
            $saran = $besok > $saran ? $besok : $saran;
        }

        return $this->response->setJSON([
            'status' => 'found',
            'data'   => [
                'nama'            => $prev['nama_pribadi'] ?? '',
                'hp_masked'       => $this->maskHp((string) ($prev['whatsapp'] ?? '')),
                'nik_masked'      => !empty($prev['nik_pribadi']) ? '••••••••••••' . substr((string) $prev['nik_pribadi'], -4) : '',
                'laptop_kode'     => $prev['laptop_id'] ?? '',
                'laptop_nama'     => $laptop['nama_laptop'] ?? ($prev['laptop_id'] ?? ''),
                'jenis_sewa'      => $prev['jenis_sewa'] ?? 'pribadi',
                'alamat'          => $alamat,
                'aksesoris'       => $accNames,
                'jaminan'         => $jamNames,
                'invoice_terakhir'=> $prev['invoice_number'] ?? '',
                'selesai_terakhir'=> $prev['invoice_due_date'] ?? '',
                'status_terakhir' => $prev['status'] ?? '',
                'saran_mulai'     => $saran,
            ],
        ]);
    }

    /** Langkah 2: buat pengajuan perpanjangan (data lama disalin, tanpa upload ulang). */
    public function submitPerpanjangan()
    {
        $hp      = trim((string) ($this->request->getPost('phone') ?? ''));
        $mulai   = trim((string) ($this->request->getPost('start_date') ?? ''));
        $durasi  = (int) ($this->request->getPost('duration') ?? 0);
        $catatan = mb_substr(trim((string) ($this->request->getPost('note') ?? '')), 0, 200);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $mulai) || $durasi < 1) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tanggal mulai & lama sewa wajib diisi.']);
        }
        $durasi = min(365, max(1, $durasi));

        $db   = \Config\Database::connect();
        $prev = $this->cariRentalTerakhir($db, $hp);
        if (!$prev) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Data sewa tidak ditemukan untuk nomor tersebut.']);
        }

        $kodeLaptop = (string) ($prev['laptop_id'] ?? '');
        $laptop = null;
        try {
            $laptop = $db->table('mas_laptop')
                ->groupStart()->where('kode_laptop', $kodeLaptop)->orWhere('id', $kodeLaptop)->groupEnd()
                ->get()->getRowArray();
        } catch (\Throwable $e) {}
        $kodeLaptop = $laptop['kode_laptop'] ?? $kodeLaptop;

        $hargaHarian = $this->hargaPerHariPribadi($db, $kodeLaptop, $durasi);
        if ($hargaHarian <= 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Harga untuk laptop ini belum tersedia, silakan hubungi admin.']);
        }

        $endDate    = date('Y-m-d', strtotime($mulai . ' +' . ($durasi - 1) . ' days'));
        $totalRental = $hargaHarian * $durasi;

        // Aksesoris ikut seperti sewa sebelumnya (tarif harian x durasi)
        $accList = json_decode((string) ($prev['accessories'] ?? '[]'), true) ?: [];
        $accPerHari = 0;
        foreach ($accList as $a) $accPerHari += (int) ($a['harga'] ?? 0);
        $accessoriesTotal = $accPerHari * $durasi;

        helper('invoice');
        $order_number = generate_random_transaction_id();
        $ADMIN_FEE    = function_exists('get_rental_admin_fee') ? (int) get_rental_admin_fee(2) : 0;

        // Rak dokumen: ikut rak sewa sebelumnya (dokumen sudah ada di sana)
        $rakId = (int) ($prev['rak'] ?? 0);
        if ($rakId === 0) {
            try {
                $rakRows = $db->table('ci_rak_dokumen')->where('company_id', 2)->get()->getResultArray();
                if (!empty($rakRows)) $rakId = (int) ($rakRows[array_rand($rakRows)]['rak_id'] ?? 0);
            } catch (\Throwable $e) {}
        }

        $insertData = [
            'invoice_number'           => $order_number,
            'renter_id'                => (int) ($prev['renter_id'] ?? 0),
            'nama_pribadi'             => $prev['nama_pribadi'] ?? '',
            'total_laptop'             => 1,
            'whatsapp'                 => $prev['whatsapp'] ?? $hp,
            'emergency_contact_number' => $prev['emergency_contact_number'] ?? '',
            'nama_bank'                => $prev['nama_bank'] ?? '',
            'nomor_rekening'           => $prev['nomor_rekening'] ?? '',
            'nama_rekening'            => $prev['nama_rekening'] ?? '',
            'laptop_id'                => $kodeLaptop,
            'jenis_sewa'               => $prev['jenis_sewa'] ?? 'pribadi',
            'invoice_date'             => $mulai,
            'invoice_due_date'         => $endDate,
            'tanggal_kirim'            => $mulai,
            'lama_sewa'                => $durasi,
            'harga_harian'             => $hargaHarian,
            'biaya_kirim'              => 0, // unit sudah di tangan penyewa -> tanpa antar-jemput
            'tipe_pengiriman'          => 'perpanjangan',
            'jumlah_deposit'           => 0, // deposit sewa sebelumnya tetap dipakai
            'provinsi_ktp'             => $prev['provinsi_ktp'] ?? '',
            'kabupaten_ktp'            => $prev['kabupaten_ktp'] ?? '',
            'kecamatan_ktp'            => $prev['kecamatan_ktp'] ?? '',
            'desa_ktp'                 => $prev['desa_ktp'] ?? '',
            'provinsi_current'         => $prev['provinsi_current'] ?? '',
            'kabupaten_current'        => $prev['kabupaten_current'] ?? '',
            'kecamatan_current'        => $prev['kecamatan_current'] ?? '',
            'desa_current'             => $prev['desa_current'] ?? '',
            'domisili'                 => $prev['domisili'] ?? '',
            'file_ktp'                 => $prev['file_ktp'] ?? '',
            'foto_jaminan1'            => $prev['foto_jaminan1'] ?? '',
            'foto_jaminan2'            => $prev['foto_jaminan2'] ?? '',
            'foto_jaminan3'            => $prev['foto_jaminan3'] ?? '',
            'jaminan_tambahan'         => $prev['jaminan_tambahan'] ?? '[]',
            'accessories'              => json_encode($accList),
            'nik_pribadi'              => $prev['nik_pribadi'] ?? '',
            'tau_dari'                 => 'perpanjangan',
            'keperluan'                => 'Perpanjangan sewa',
            'rak'                      => $rakId,
            'notes'                    => 'PERPANJANGAN dari ' . ($prev['invoice_number'] ?? '-')
                                          . ' (rental #' . ($prev['rental_id'] ?? '-') . ').'
                                          . ($catatan !== '' ? ' Catatan penyewa: ' . $catatan : ''),
            'status'                   => 'new',
            'status_pembayaran'        => 'belum',
            'jumlah_dibayar'           => 0,
            'payment_status'           => 'not-paid',
            'status_approve'           => 'pending',
            'created_at'               => date('Y-m-d H:i:s'),
        ];

        try {
            $db->table('ci_rentals')->insert($insertData);
            $rentalId = (int) $db->insertID();
        } catch (\Throwable $e) {
            log_message('error', '[Perpanjangan] insert ci_rentals gagal: ' . $e->getMessage());
            return $this->response->setJSON(['status' => 'error', 'message' => 'Gagal menyimpan perpanjangan, silakan coba lagi.']);
        }

        try {
            (new \App\Models\CrmCustomersModel())->syncFromRental($rentalId);
        } catch (\Throwable $e) {
            log_message('error', '[Perpanjangan] sync CRM gagal: ' . $e->getMessage());
        }

        try {
            (new \App\Models\RentalItemModel())->insert([
                'rental_id'   => $rentalId,
                'product_id'  => $kodeLaptop,
                'quantity'    => 1,
                'unit_price'  => $hargaHarian,
                'total_price' => $totalRental,
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[Perpanjangan] insert rental items gagal: ' . $e->getMessage());
        }

        try {
            (new \App\Models\InvoicesModel())->insert([
                'invoice_number'   => $order_number,
                'company_id'       => 2,
                'client_id'        => (int) ($prev['renter_id'] ?? 0),
                'rental_id'        => $rentalId,
                'invoice_date'     => $mulai,
                'invoice_due_date' => $endDate,
                'grand_total'      => $totalRental + $accessoriesTotal + $ADMIN_FEE,
                'sub_total_amount' => $totalRental + $accessoriesTotal,
                'status'           => 'unpaid',
                'created_at'       => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[Perpanjangan] insert invoice gagal: ' . $e->getMessage());
        }

        return $this->response->setJSON([
            'status'         => 'success',
            'invoice_number' => $order_number,
            'rental_id'      => $rentalId,
            'nama'           => $prev['nama_pribadi'] ?? '',
            'laptop'         => $laptop['nama_laptop'] ?? $kodeLaptop,
            'mulai'          => $mulai,
            'selesai'        => $endDate,
            'durasi'         => $durasi,
            'harga_harian'   => $hargaHarian,
            'total_sewa'     => $totalRental,
            'total_aksesori' => $accessoriesTotal,
            'admin_fee'      => $ADMIN_FEE,
            'grand_total'    => $totalRental + $accessoriesTotal + $ADMIN_FEE,
        ]);
    }

    /** Sewa terakhir milik satu nomor HP (varian 08/62/+62 dianggap sama). */
    private function cariRentalTerakhir($db, string $hp): ?array
    {
        $digits = preg_replace('/\D/', '', $hp);
        if (strlen($digits) < 9) return null;
        $lokal   = '0' . substr($digits, -10);          // 08xxxxxxxxxx
        $varian = array_values(array_unique([$lokal, '62' . substr($lokal, 1), '+62' . substr($lokal, 1), $digits]));

        try {
            $inList = implode(',', array_map(static fn($v) => $db->escape($v), $varian));
            $row = $db->table('ci_rentals')
                ->groupStart()
                    ->whereIn('whatsapp', $varian)
                    ->orWhere("REPLACE(REPLACE(REPLACE(whatsapp,'+',''),'-',''),' ','') IN (" . $inList . ')', null, false)
                ->groupEnd()
                ->orderBy('rental_id', 'DESC')
                ->get(1)->getRowArray();
            return $row ?: null;
        } catch (\Throwable $e) {
            log_message('error', '[Perpanjangan] cari rental gagal: ' . $e->getMessage());
            return null;
        }
    }

    /** Harga per hari (tarif pribadi) untuk kode laptop + lama sewa. */
    private function hargaPerHariPribadi($db, string $kodeLaptop, int $durasi): int
    {
        $priceGroup = null;
        try {
            $laptop = $db->table('mas_laptop')
                ->groupStart()->where('kode_laptop', $kodeLaptop)->orWhere('id', $kodeLaptop)->groupEnd()
                ->get()->getRowArray();
            $priceGroup = $laptop['price_group'] ?? null;
        } catch (\Throwable $e) {}

        $builder = $db->table('mas_harga');
        \App\Libraries\PriceTiers::scope($builder, 'pribadi');
        if (!empty($priceGroup)) $builder->where('nama_group', $priceGroup);
        $builder->where('nama_harga <=', $durasi);
        $builder->groupStart()
            ->where('nama_harga2 >=', $durasi)
            ->orWhere('nama_harga2 IS NULL')
            ->orWhere('nama_harga2', '')
        ->groupEnd();
        $row = $builder->orderBy('nama_harga', 'DESC')->get(1)->getRowArray();

        if (!$row || (int) ($row['harga'] ?? 0) <= 0) {
            $fb = $db->table('mas_harga');
            \App\Libraries\PriceTiers::scope($fb, 'pribadi');
            if (!empty($priceGroup)) $fb->where('nama_group', $priceGroup);
            $row = $fb->orderBy('nama_harga', 'DESC')->get(1)->getRowArray();
        }
        return (int) ($row['harga'] ?? 0);
    }

    private function maskHp(string $hp): string
    {
        $d = preg_replace('/\D/', '', $hp);
        if (strlen($d) < 8) return '••••';
        return substr($d, 0, 4) . '••••' . substr($d, -4);
    }

    /**
     * Halaman publik Edit Data Penyewa (Task #6012):
     * Penyewa memasukkan nomor HP terlebih dahulu sebelum bisa mengubah data diri, alamat, atau dokumen.
     */
    public function formEdit()
    {
        $ConstantsModel = new ConstantsModel();
        try {
            $all_constants = $ConstantsModel->findAll();
        } catch (\Throwable $e) {
            $all_constants = [];
        }

        $jaminanPribadi = [];
        foreach ($all_constants as $jam) {
            $type = strtolower($jam['type'] ?? '');
            if (in_array($type, ['guarantee', 'jaminan_pribadi', 'jaminan_perusahaan'])) {
                $name = strtolower($jam['category_name'] ?? '');
                if (strpos($name, 'perusahaan') === false && $type !== 'jaminan_perusahaan') {
                    $jaminanPribadi[] = $jam;
                }
            }
        }

        return view('public/rental_edit', [
            'app_name'        => 'Istana Komputer',
            'jaminan_pribadi' => $jaminanPribadi,
        ]);
    }

    /** Langkah 1 Edit Data: verifikasi nomor HP dan kembalikan data penyewa yang boleh diedit. */
    public function lookupEdit()
    {
        $hp = trim((string) ($this->request->getPost('phone') ?? ''));
        $db = \Config\Database::connect();

        $row = $this->cariRentalUntukEdit($db, $hp);
        if (!$row) {
            return $this->response->setJSON([
                'status'  => 'not_found',
                'message' => 'Nomor HP ini belum terdaftar pada data sewa. Silakan isi form sewa baru.',
                'url'     => site_url('rental-public'),
            ]);
        }

        $st = strtolower((string) ($row['status'] ?? ''));
        if (in_array($st, ['completed', 'cancelled'], true)) {
            return $this->response->setJSON([
                'status'  => 'locked',
                'message' => 'Data sewa dengan nomor ini sudah selesai/dibatalkan sehingga tidak bisa diedit. Untuk sewa kembali silakan gunakan menu Perpanjang atau Form Sewa Baru.',
            ]);
        }

        $jaminanRaw = json_decode((string) ($row['jaminan_tambahan'] ?? '[]'), true);
        if (!is_array($jaminanRaw)) {
            $jaminanRaw = array_values(array_filter(array_map('trim', explode(',', str_replace(['[', ']', '"'], '', (string) ($row['jaminan_tambahan'] ?? ''))))));
        }

        return $this->response->setJSON([
            'status' => 'found',
            'data'   => [
                'rental_id'                => (int) ($row['rental_id'] ?? 0),
                'invoice_number'           => $row['invoice_number'] ?? '',
                'status'                   => $row['status'] ?? '',
                'nama_pribadi'             => $row['nama_pribadi'] ?? '',
                'nik_pribadi'              => $row['nik_pribadi'] ?? '',
                'whatsapp'                 => $row['whatsapp'] ?? '',
                'emergency_contact_number' => $row['emergency_contact_number'] ?? '',
                'keperluan'                => $row['keperluan'] ?? '',
                'provinsi_ktp'             => $row['provinsi_ktp'] ?? '',
                'kabupaten_ktp'            => $row['kabupaten_ktp'] ?? '',
                'kecamatan_ktp'            => $row['kecamatan_ktp'] ?? '',
                'desa_ktp'                 => $row['desa_ktp'] ?? '',
                'provinsi_current'         => $row['provinsi_current'] ?? '',
                'kabupaten_current'        => $row['kabupaten_current'] ?? '',
                'kecamatan_current'        => $row['kecamatan_current'] ?? '',
                'desa_current'             => $row['desa_current'] ?? '',
                'domisili'                 => $row['domisili'] ?? '',
                'nama_bank'                => $row['nama_bank'] ?? '',
                'nomor_rekening'           => $row['nomor_rekening'] ?? '',
                'nama_rekening'            => $row['nama_rekening'] ?? '',
                'jumlah_deposit'           => (int) ($row['jumlah_deposit'] ?? 0),
                'jaminan_tambahan'         => $jaminanRaw,
                'has_file_ktp'             => !empty($row['file_ktp']),
                'has_foto_jaminan1'        => !empty($row['foto_jaminan1']),
                'has_foto_jaminan2'        => !empty($row['foto_jaminan2']),
                'has_foto_jaminan3'        => !empty($row['foto_jaminan3']),
                'has_foto_jaminan4'        => !empty($row['foto_jaminan4']),
            ],
        ]);
    }

    /** Langkah 2 Edit Data: simpan perubahan data penyewa & dokumen pengganti (hanya jika nomor HP cocok). */
    public function updateEdit()
    {
        $db       = \Config\Database::connect();
        $request  = \Config\Services::request();
        $hpVerif  = trim((string) ($request->getPost('verify_phone') ?? ''));
        $rentalId = (int) ($request->getPost('rental_id') ?? 0);

        if ($rentalId <= 0 || $hpVerif === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Verifikasi nomor HP diperlukan sebelum menyimpan perubahan.']);
        }

        $current = $this->cariRentalUntukEdit($db, $hpVerif, $rentalId);
        if (!$current) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Data sewa tidak cocok dengan nomor HP yang diverifikasi.']);
        }

        $st = strtolower((string) ($current['status'] ?? ''));
        if (in_array($st, ['completed', 'cancelled'], true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Data sewa yang sudah selesai/dibatalkan tidak dapat diubah.']);
        }

        $nama       = trim((string) ($request->getPost('nama_pribadi') ?? ''));
        $nik        = preg_replace('/\D/', '', (string) ($request->getPost('nik_pribadi') ?? ''));
        $whatsappIn = trim((string) ($request->getPost('whatsapp') ?? ''));
        $emergIn    = trim((string) ($request->getPost('emergency_contact_number') ?? ''));
        $keperluan  = trim((string) ($request->getPost('keperluan') ?? ''));

        if ($nama === '' || $whatsappIn === '' || $emergIn === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Nama lengkap, No. WhatsApp, dan No. WA keluarga wajib diisi.']);
        }
        if (strlen($nik) !== 16) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'NIK harus terdiri dari 16 digit angka yang valid.']);
        }

        // Cegah NIK bentrok dengan transaksi aktif/pending milik penyewa lain
        $dupNik = $db->table('ci_rentals')
            ->select('rental_id, invoice_number, status')
            ->where('nik_pribadi', $nik)
            ->where('rental_id !=', $rentalId)
            ->whereIn('status', ['pending', 'new', 'confirmed', 'aktif', 'masalah'])
            ->get()->getRowArray();
        if ($dupNik) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'NIK ' . $nik . ' sudah dipakai pada pengajuan aktif lain (No. Invoice: ' . ($dupNik['invoice_number'] ?? '-') . ').',
            ]);
        }

        $whatsapp = $this->normalizePhonePlus62($whatsappIn);
        $emerg    = $this->normalizePhonePlus62($emergIn);
        if ($whatsapp === '' || $emerg === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Format nomor WhatsApp tidak valid.']);
        }

        // Validasi dokumen pengganti (opsional, hanya slot yang diunggah ulang)
        $docSlots = [
            'file_ktp'      => 'Foto KTP',
            'foto_jaminan1' => 'Dokumen Jaminan 1',
            'foto_jaminan2' => 'Dokumen Jaminan 2',
            'foto_jaminan3' => 'Dokumen Jaminan 3',
            'foto_jaminan4' => 'Dokumen Jaminan 4',
        ];
        $validFiles = [];
        foreach ($docSlots as $field => $label) {
            $file = $this->request->getFile($field);
            if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                $err = $this->validateUploadDocument($file, $label);
                if ($err !== null) {
                    return $this->response->setJSON(['status' => 'error', 'message' => $err]);
                }
                if ($file->isValid() && !$file->hasMoved()) {
                    $validFiles[$field] = $file;
                }
            }
        }

        $hasCol4 = false;
        try {
            $hasCol4 = (bool) $db->query("SHOW COLUMNS FROM ci_rentals LIKE 'foto_jaminan4'")->getRow();
        } catch (\Throwable $e) {}

        $uploadDir = FCPATH . 'uploads/rentals/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $uploadedFileCols = [];
        foreach ($validFiles as $field => $file) {
            if ($field === 'foto_jaminan4' && !$hasCol4) {
                continue;
            }
            $newName = $file->getRandomName();
            $file->move($uploadDir, $newName);
            $uploadedFileCols[$field] = $newName;
        }

        $updateData = [
            'nama_pribadi'             => $nama,
            'nik_pribadi'              => $nik,
            'whatsapp'                 => $whatsapp,
            'emergency_contact_number' => $emerg,
            'keperluan'                => $keperluan !== '' ? $keperluan : ($current['keperluan'] ?? 'Sewa Pribadi'),
            'provinsi_ktp'             => trim((string) ($request->getPost('provinsi_ktp') ?? ($current['provinsi_ktp'] ?? ''))),
            'kabupaten_ktp'            => trim((string) ($request->getPost('kabupaten_ktp') ?? ($current['kabupaten_ktp'] ?? ''))),
            'kecamatan_ktp'            => trim((string) ($request->getPost('kecamatan_ktp') ?? ($current['kecamatan_ktp'] ?? ''))),
            'desa_ktp'                 => trim((string) ($request->getPost('desa_ktp') ?? ($current['desa_ktp'] ?? ''))),
            'provinsi_current'         => trim((string) ($request->getPost('provinsi_current') ?? ($current['provinsi_current'] ?? ''))),
            'kabupaten_current'        => trim((string) ($request->getPost('kabupaten_current') ?? ($current['kabupaten_current'] ?? ''))),
            'kecamatan_current'        => trim((string) ($request->getPost('kecamatan_current') ?? ($current['kecamatan_current'] ?? ''))),
            'desa_current'             => trim((string) ($request->getPost('desa_current') ?? ($current['desa_current'] ?? ''))),
            'domisili'                 => mb_substr(trim((string) ($request->getPost('domisili') ?? ($current['domisili'] ?? ''))), 0, 100),
            'nama_bank'                => trim((string) ($request->getPost('nama_bank') ?? ($current['nama_bank'] ?? ''))),
            'nomor_rekening'           => trim((string) ($request->getPost('nomor_rekening') ?? ($current['nomor_rekening'] ?? ''))),
            'nama_rekening'            => trim((string) ($request->getPost('nama_rekening') ?? ($current['nama_rekening'] ?? ''))),
        ];

        $jaminanJson = $request->getPost('jaminan_tambahan_json');
        if ($jaminanJson !== null && $jaminanJson !== '') {
            $decodedJam = json_decode((string) $jaminanJson, true);
            if (is_array($decodedJam)) {
                $updateData['jaminan_tambahan'] = json_encode(array_values($decodedJam));
            }
        }

        foreach ($uploadedFileCols as $col => $fileName) {
            $updateData[$col] = $fileName;
        }

        try {
            $db->table('ci_rentals')->where('rental_id', $rentalId)->update($updateData);
        } catch (\Throwable $e) {
            log_message('error', '[RentalPublic::updateEdit] Update ci_rentals gagal: ' . $e->getMessage());
            return $this->response->setJSON(['status' => 'error', 'message' => 'Gagal menyimpan perubahan data. Silakan coba lagi.']);
        }

        // Sinkronkan ke tabel user & CRM customer
        try {
            $renterId = (int) ($current['renter_id'] ?? 0);
            if ($renterId > 0) {
                $db->table('ci_erp_users')->where('user_id', $renterId)->update([
                    'first_name'               => $nama,
                    'contact_number'           => $whatsapp,
                    'emergency_contact_number' => $emerg,
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', '[RentalPublic::updateEdit] Sync ci_erp_users gagal: ' . $e->getMessage());
        }

        try {
            (new \App\Models\CrmCustomersModel())->syncFromRental($rentalId);
        } catch (\Throwable $e) {
            log_message('error', '[RentalPublic::updateEdit] Sync CRM gagal: ' . $e->getMessage());
        }

        // Sinkronkan dokumen yang diganti ke Google Drive
        if (!empty($uploadedFileCols)) {
            try {
                helper('gdrive_helper');
                $invNum     = (string) ($current['invoice_number'] ?? '');
                $clientName = strtoupper(trim($nama));
                $folderName = $clientName !== '' ? ($clientName . ' - ' . $invNum) : $invNum;
                $folderId   = !empty($current['gdrive_folder_id']) ? $current['gdrive_folder_id'] : gdrive_get_or_create_folder($folderName);

                if ($folderId) {
                    $gdriveUpdate = ['gdrive_folder_id' => $folderId];
                    $gdriveColMap = [
                        'file_ktp'      => ['col' => 'gdrive_ktp_id',      'prefix' => 'KTP'],
                        'foto_jaminan1' => ['col' => 'gdrive_jaminan1_id', 'prefix' => 'JAMINAN1'],
                        'foto_jaminan2' => ['col' => 'gdrive_jaminan2_id', 'prefix' => 'JAMINAN2'],
                        'foto_jaminan3' => ['col' => 'gdrive_jaminan3_id', 'prefix' => 'JAMINAN3'],
                        'foto_jaminan4' => ['col' => null,                 'prefix' => 'JAMINAN4'],
                    ];
                    foreach ($uploadedFileCols as $col => $fileName) {
                        if (!isset($gdriveColMap[$col]) || !file_exists($uploadDir . $fileName)) {
                            continue;
                        }
                        $meta = $gdriveColMap[$col];
                        if ($meta['col'] !== null && !empty($current[$meta['col']])) {
                            gdrive_delete_file((string) $current[$meta['col']]);
                        }
                        $remoteName = $meta['prefix'] . ' - ' . $folderName . '.' . pathinfo($fileName, PATHINFO_EXTENSION);
                        $newId = gdrive_upload_file($uploadDir . $fileName, $remoteName, $folderId);
                        if ($newId && $meta['col'] !== null) {
                            $gdriveUpdate[$meta['col']] = $newId;
                        }
                    }
                    $db->table('ci_rentals')->where('rental_id', $rentalId)->update($gdriveUpdate);
                }
            } catch (\Throwable $e) {
                log_message('error', '[RentalPublic::updateEdit] Sync GDrive gagal: ' . $e->getMessage());
            }
        }

        return $this->response->setJSON([
            'status'         => 'success',
            'message'        => 'Perubahan data berhasil disimpan! Data segera kami verifikasi ya kak, nanti kami info kembali.',
            'invoice_number' => $current['invoice_number'] ?? '',
            'nama_pribadi'   => $nama,
            'whatsapp'       => $whatsapp,
        ]);
    }

    /** Cari data sewa berdasarkan nomor HP (varian 08/62/+62), prioritaskan yang belum selesai. */
    private function cariRentalUntukEdit($db, string $hp, ?int $rentalId = null): ?array
    {
        $digits = preg_replace('/\D/', '', $hp);
        if (strlen($digits) < 9) return null;
        $lokal  = '0' . substr($digits, -10);
        $varian = array_values(array_unique([$lokal, '62' . substr($lokal, 1), '+62' . substr($lokal, 1), $digits]));

        try {
            $inList = implode(',', array_map(static fn($v) => $db->escape($v), $varian));
            $builder = $db->table('ci_rentals')
                ->groupStart()
                    ->whereIn('whatsapp', $varian)
                    ->orWhere("REPLACE(REPLACE(REPLACE(whatsapp,'+',''),'-',''),' ','') IN (" . $inList . ')', null, false)
                ->groupEnd();
            if ($rentalId !== null) {
                $builder->where('rental_id', $rentalId);
            } else {
                $builder->orderBy("CASE WHEN status IN ('pending','new','confirmed','aktif','masalah') THEN 0 ELSE 1 END", 'ASC', false);
            }
            $row = $builder->orderBy('rental_id', 'DESC')->get(1)->getRowArray();
            return $row ?: null;
        } catch (\Throwable $e) {
            log_message('error', '[RentalPublic::cariRentalUntukEdit] gagal: ' . $e->getMessage());
            return null;
        }
    }

    private function normalizePhonePlus62(string $p): string
    {
        $p = preg_replace('/\D/', '', $p);
        if (!$p) return '';
        if (substr($p, 0, 1) === '0') $p = '62' . substr($p, 1);
        if (substr($p, 0, 2) !== '62') $p = '62' . $p;
        return '+' . $p;
    }

    private function validateUploadDocument($file, string $label = 'Dokumen'): ?string
    {
        if (!$file || !$file->isValid()) {
            return "{$label} gagal diunggah.";
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            return "Ukuran {$label} melebihi batas maksimum 5MB.";
        }
        $allowedExts  = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf', 'application/x-pdf'];
        $ext  = strtolower($file->getClientExtension());
        $mime = strtolower($file->getMimeType());
        if (!in_array($ext, $allowedExts, true) && !in_array($mime, $allowedMimes, true)) {
            return "Format {$label} tidak didukung. Harap upload file gambar (JPG, PNG, WEBP) atau PDF.";
        }
        return null;
    }

    // Jalur geocode + pemilihan kandidat pindah ke App\Libraries\GeocoderAlamat
    // (satu logika, dibatasi wilayah layanan Jabodetabek) supaya jalur publik dan
    // bot WA tidak memakai aturan geocoding yang berbeda-beda.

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
}
