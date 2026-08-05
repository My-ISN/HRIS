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
                ->orderBy('category_name', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable $e) { $data['shipping_costs'] = []; }

        // Laptops
        try {
            $data['laptops'] = $db->tableExists('mas_laptop')
                ? $db->table('mas_laptop')->where('stok >', 0)->orderBy('id','ASC')->get()->getResultArray()
                : [];
        } catch (\Throwable $e) { $data['laptops'] = []; }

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

        // Validation of primary fields
        if (empty($name) || empty($phone) || empty($familyPhone) || empty($laptopId) || empty($startDate) || empty($endDate) || $duration < 1 || empty($ktpProv)) {
            ob_clean();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mohon lengkapi seluruh data diri, tanggal sewa, dan alamat KTP Anda.'
            ]);
        }

        // Validation of deposit bank account
        $namaBank = trim($request->getPost('nama_bank') ?? '');
        $nomorRek = trim($request->getPost('nomor_rekening') ?? '');
        $namaRek  = trim($request->getPost('nama_rekening') ?? '');
        if (empty($namaBank) || empty($nomorRek) || empty($namaRek)) {
            ob_clean();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mohon lengkapi data rekening pengembalian deposit.'
            ]);
        }

        // Validation of guarantees count — must be exactly 2 NON-deposit items
        $jaminan_arr = json_decode($request->getPost('jaminan_types_json') ?? '[]', true) ?: [];
        // Filter keluar item yang mengandung 'deposit' - deposit sudah hardcoded terpisah
        $jaminan_arr = array_values(array_filter($jaminan_arr, function($v) {
            return stripos($v, 'deposit') === false;
        }));
        if (count($jaminan_arr) !== 2) {
            ob_clean();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Wajib melampirkan tepat 2 jaminan tambahan (selain Deposit Rp 700.000). Total: Deposit + Jaminan 1 + Jaminan 2.'
            ]);
        }

        // Validation of guarantee file uploads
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

        // Upload dokumen jaminan
        $fotoJaminan = ['', '', ''];
        $uploadDir   = WRITEPATH . 'uploads/jaminan/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $fileIdx = 0;
        foreach ($jaminan_arr as $val) {
            if ($fileIdx >= 3) break;
            $slug = preg_replace('/[^a-z0-9]/', '_', strtolower($val));
            $file = $this->request->getFile('jaminan_doc_' . $slug);
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $newName = $order_number . '_jaminan' . ($fileIdx+1) . '.' . $file->getExtension();
                $file->move($uploadDir, $newName);
                $fotoJaminan[$fileIdx] = 'writable/uploads/jaminan/' . $newName;
                $fileIdx++;
            }
        }

        // Hitung harga harian
        // rental_price = harga sewa murni (tanpa deposit & ongkir), dikirim dari form.
        // Jika ada, gunakan rental_price; jika tidak (fallback), kurangi total_price dengan shipping & deposit.
        $DEPOSIT_AMOUNT   = 700000;
        $ADMIN_FEE        = 7000;
        $rentalPriceField = (int)($request->getPost('rental_price') ?? 0);
        $totalPrice  = (int)($request->getPost('total_price') ?? 0);
        $duration    = max(1, (int)($request->getPost('duration') ?? 1));
        $shipping    = (int)($request->getPost('shipping_cost') ?? 0);
        if ($rentalPriceField > 0) {
            // Harga sewa murni tersedia dari form — gunakan langsung
            $hargaHarian = $duration > 0 ? (int)($rentalPriceField / $duration) : 0;
        } else {
            // Fallback: kurangi deposit, ongkir, dan biaya admin dari total
            $hargaHarian = $duration > 0 ? (int)(($totalPrice - $shipping - $DEPOSIT_AMOUNT - $ADMIN_FEE) / $duration) : 0;
        }

        // Upload KTP
        $ktpPath = '';
        $ktpFile = $this->request->getFile('file_ktp');
        if ($ktpFile && $ktpFile->isValid() && !$ktpFile->hasMoved()) {
            $ktpDir = WRITEPATH . 'uploads/ktp/';
            if (!is_dir($ktpDir)) mkdir($ktpDir, 0755, true);
            $newName = $order_number . '_ktp.' . $ktpFile->getExtension();
            $ktpFile->move($ktpDir, $newName);
            $ktpPath = 'writable/uploads/ktp/' . $newName;
        }

        // Cek/buat customer
        $UsersModel = new UsersModel();
        $customer   = !empty($email) ? $UsersModel->where('email', $email)->first() : null;
        if (!$customer && !empty($email)) {
            $UsersModel->insert([
                'first_name' => $name,
                'email'      => $email,
                'username'   => $phone,
                'password'   => password_hash(rand(100000,999999), PASSWORD_BCRYPT),
                'user_type'  => 'customer',
                'company_id' => 2,
                'is_active'  => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $customer = $UsersModel->where('email', $email)->first();
        }

        // Ambil kode laptop
        $laptop     = $db->table('mas_laptop')->where('id', $laptopId)->get()->getRowArray();
        $kodeLaptop = $laptop['kode_laptop'] ?? $laptopId;

        // --- Pilih rak dokumen secara random (background, tidak ditampilkan ke user) ---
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
            $db->table('ci_rentals')->insert([
                'invoice_number'           => $order_number,
                'renter_id'                => $customer['user_id'] ?? 0,
                'nama_pribadi'             => $name,
                'total_laptop'             => 1,
                'whatsapp'                 => $phone,
                'emergency_contact_number' => $familyPhone,
                'nama_bank'                => $request->getPost('nama_bank') ?? '',
                'nomor_rekening'           => $request->getPost('nomor_rekening') ?? '',
                'nama_rekening'            => $request->getPost('nama_rekening') ?? '',
                'laptop_id'                => $kodeLaptop,
                'jenis_sewa'               => $request->getPost('rental_type') ?? 'pribadi',
                'invoice_date'             => $request->getPost('start_date'),
                'invoice_due_date'         => $request->getPost('end_date'),
                'tanggal_kirim'            => $request->getPost('start_date'),
                'lama_sewa'                => $duration,
                'harga_harian'             => $hargaHarian,
                'biaya_kirim'              => $shipping,
                'tipe_pengiriman'          => $request->getPost('shipping_type') ?? '',
                'provinsi_ktp'             => $request->getPost('ktp_province_name') ?? '',
                'kabupaten_ktp'            => $request->getPost('ktp_regency_name') ?? '',
                'kecamatan_ktp'            => $request->getPost('ktp_district_name') ?? '',
                'desa_ktp'                 => $request->getPost('ktp_village_name') ?? '',
                'provinsi_current'         => $request->getPost('dom_province_name') ?? '',
                'kabupaten_current'        => $request->getPost('dom_regency_name') ?? '',
                'kecamatan_current'        => $request->getPost('dom_district_name') ?? '',
                'desa_current'             => $request->getPost('dom_village_name') ?? '',
                'domisili'                 => substr($request->getPost('dom_address_detail') ?? '', 0, 100),
                'file_ktp'                 => $ktpPath,
                'foto_jaminan1'            => $fotoJaminan[0],
                'foto_jaminan2'            => $fotoJaminan[1],
                'foto_jaminan3'            => $fotoJaminan[2],
                'jaminan_tambahan'         => $request->getPost('jaminan_types_json') ?? '[]',
                'accessories'              => $request->getPost('accessories_json') ?? '[]',
                'nik_pribadi'              => $request->getPost('nik_pribadi') ?? '',
                'referral_code'            => trim($request->getPost('referral_code') ?? ''),
                'tau_dari'                 => trim($request->getPost('tau_dari') ?? '') ?: 'rental-public',
                'rak'                      => $rakId,
                'status'                   => 'new',
                'status_pembayaran'        => 'belum',
                'payment_status'           => 'not-paid',
                'status_approve'           => 'pending',
                'created_at'               => date('Y-m-d H:i:s'),
            ]);
            $rentalId = $db->insertID();

            // ── PROCESS REFERRAL POINTS ──────────────────────────────────────────
            $referralCode = trim($request->getPost('referral_code') ?? '');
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
                                ->orWhere('referral_code', $referralCode)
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
                    if (!empty($ktpPath)) {
                        $ktpGdriveId = gdrive_upload_file(
                            ROOTPATH . $ktpPath,
                            'KTP - ' . $folderName . '.' . pathinfo($ktpPath, PATHINFO_EXTENSION),
                            $folderId
                        );
                        if (!empty($ktpGdriveId)) $gdriveData['gdrive_ktp_id'] = $ktpGdriveId;
                    }

                    // Upload Jaminan 1-3
                    for ($j = 1; $j <= 3; $j++) {
                        $jamPath = $fotoJaminan[$j-1];
                        if (!empty($jamPath)) {
                            $jamGdriveId = gdrive_upload_file(
                                ROOTPATH . $jamPath,
                                'JAMINAN' . $j . ' - ' . $folderName . '.' . pathinfo($jamPath, PATHINFO_EXTENSION),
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
                'message' => 'Pesanan berhasil dikirim!'
            ]);
        } catch (\Throwable $e) {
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
}
