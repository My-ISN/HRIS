<?php
namespace App\Models;

use CodeIgniter\Model;

class CrmCustomersModel extends Model {
    protected $table = 'ci_crm_customers';
    protected $primaryKey = 'customer_id';
    
    protected $allowedFields = [
        'customer_id',
        'company_id',
        'customer_type',
        'client_name',
        'company_name',
        'category_id',
        'contact_number',
        'email',
        'city',
        'address',
        'notes',
        'followup_period_months',
        'last_followup',
        'next_followup',
        'status',
        'created_by',
        'created_at',
        'updated_at'
    ];

    /**
     * Sinkronisasi data sewa dari ci_rentals / clients-list (ci_erp_users) ke ci_crm_customers (#5811)
     */
    public function syncFromRental($rentalId): bool
    {
        $db = \Config\Database::connect();
        
        $rental = $db->table('ci_rentals')->where('rental_id', (int)$rentalId)->get()->getRowArray();
        if (!$rental) {
            return false;
        }

        // Ambil data user/client jika terhubung ke ci_erp_users (clients-list)
        $renter = null;
        if (!empty($rental['renter_id'])) {
            $renter = $db->table('ci_erp_users')->where('user_id', (int)$rental['renter_id'])->get()->getRowArray();
        }

        // Cek apakah ini pelanggan perusahaan atau client sewa
        // Tentukan nama perusahaan
        $companyName = trim($rental['nama_perusahaan'] ?? '');
        if (empty($companyName) && !empty($renter)) {
            $rComp = trim($renter['company_name'] ?? '');
            if (stripos($rComp, 'Default Company') === false) {
                $companyName = $rComp;
            }
        }

        $isPerusahaan = (
            strtolower($rental['jenis_sewa'] ?? '') === 'perusahaan' ||
            !empty($companyName)
        );

        $customerType = $isPerusahaan ? 'Perusahaan' : 'Pribadi';

        // Tentukan nama PIC / client
        $clientName = trim($rental['nama_penanggung_jawab'] ?? '');
        if (empty($clientName)) {
            $clientName = trim($rental['nama_pribadi'] ?? '');
        }
        if (empty($clientName) && !empty($renter)) {
            $clientName = trim(($renter['first_name'] ?? '') . ' ' . ($renter['last_name'] ?? ''));
        }
        if (empty($clientName)) {
            $clientName = $companyName ?: 'Pelanggan Sewa';
        }

        // Tentukan nomor kontak (WhatsApp / no HP)
        $phone = trim($rental['whatsapp'] ?? '');
        if (empty($phone) && !empty($renter)) {
            $phone = trim($renter['contact_number'] ?? '');
            if (empty($phone) && preg_match('/^[0-9+]+$/', trim($renter['username'] ?? ''))) {
                $phone = trim($renter['username']);
            }
        }
        if (empty($phone)) {
            $phone = trim($rental['emergency_contact_number'] ?? '');
        }

        if (empty($phone) && empty($companyName)) {
            return false;
        }

        // Normalisasi nomor telepon
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($cleanPhone, 0, 1) === '0') {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }

        // Tentukan email (hindari dummy email jika ada)
        $email = '';
        if (!empty($renter['email']) && strpos($renter['email'], '@customer.istanakomputer.com') === false) {
            $email = trim($renter['email']);
        }

        // Tentukan kota / domisili
        $city = trim($rental['kabupaten_current'] ?? '');
        if (empty($city)) $city = trim($rental['kabupaten_ktp'] ?? '');
        if (empty($city)) $city = trim($rental['kabupaten'] ?? '');
        if (empty($city) && !empty($renter)) $city = trim($renter['city'] ?? '');

        // Tentukan alamat
        $address = trim($rental['domisili'] ?? '');
        if (empty($address)) $address = trim($rental['lokasi'] ?? '');
        if (empty($address) && !empty($renter)) $address = trim($renter['address_1'] ?? '');

        // Tentukan kategori otomatis (misal Sekolah / Instansi jika ada kata kunci)
        $categoryId = 0;
        $searchCategoryText = strtolower($companyName . ' ' . $clientName);
        if (preg_match('/(sekolah|smp|sma|smk|sd|mi |mts|pkbm|yayasan|kampus|univ|pesantren|akadem)/i', $searchCategoryText)) {
            $catRow = $db->table('ci_crm_categories')->like('name', 'Sekolah')->get()->getRowArray();
            if ($catRow) $categoryId = (int)$catRow['category_id'];
        }

        // Tanggal sewa dan jadwal follow up
        $invoiceDate = !empty($rental['invoice_date']) ? $rental['invoice_date'] : date('Y-m-d', strtotime($rental['created_at'] ?? 'now'));
        $nextFollowup = date('Y-m-d', strtotime("$invoiceDate + 3 months"));

        $notes = "Sewa " . ($isPerusahaan ? "Perusahaan" : "Klien") . " [Inv: " . ($rental['invoice_number'] ?? '-') . "] (" . ($rental['lama_sewa'] ?? 0) . " hari)";
        if (!empty($rental['notes'])) {
            $notes .= " - " . trim($rental['notes']);
        }

        $companyId = (int)($renter['company_id'] ?? 2) ?: 2;

        // Cari apakah sudah ada di ci_crm_customers untuk menghindari duplikasi
        $existing = null;
        if (strlen($cleanPhone) >= 8) {
            $phoneSuf8 = substr($cleanPhone, -8);
            
            $existing = $db->table('ci_crm_customers')
                ->where('company_id', $companyId)
                ->groupStart()
                    ->where("REGEXP_REPLACE(contact_number, '[^0-9]', '') LIKE", "%$phoneSuf8")
                    ->orWhere('contact_number', $phone)
                ->groupEnd()
                ->get()->getRowArray();
        }

        if (!$existing && !empty($companyName) && strlen($companyName) >= 3) {
            $existing = $db->table('ci_crm_customers')
                ->where('company_id', $companyId)
                ->where('LOWER(TRIM(company_name))', strtolower($companyName))
                ->get()->getRowArray();
        }

        $now = date('Y-m-d H:i:s');

        if ($existing) {
            // Update customer yang ada jika ada sewa yang lebih baru
            $updateData = [
                'updated_at' => $now,
            ];
            if (empty($existing['last_followup']) || $invoiceDate >= $existing['last_followup']) {
                $updateData['last_followup'] = $invoiceDate;
                $updateData['next_followup'] = $nextFollowup;
                $updateData['status'] = 'Aktif';
            }
            if (empty($existing['company_name']) && !empty($companyName)) {
                $updateData['company_name'] = $companyName;
            }
            if (empty($existing['email']) && !empty($email)) {
                $updateData['email'] = $email;
            }
            if (empty($existing['city']) && !empty($city)) {
                $updateData['city'] = $city;
            }
            if (empty($existing['address']) && !empty($address)) {
                $updateData['address'] = $address;
            }
            if ($categoryId > 0 && empty($existing['category_id'])) {
                $updateData['category_id'] = $categoryId;
            }

            if (!empty($rental['invoice_number']) && strpos($existing['notes'] ?? '', $rental['invoice_number']) === false) {
                $updateData['notes'] = trim(($existing['notes'] ?? '') . "\n" . $notes);
            }

            $this->update($existing['customer_id'], $updateData);
            return true;
        } else {
            // Insert baru ke ci_crm_customers
            $insertData = [
                'company_id'             => $companyId,
                'customer_type'          => $customerType,
                'client_name'            => $clientName,
                'company_name'           => $companyName,
                'category_id'            => $categoryId,
                'contact_number'         => !empty($phone) ? $phone : '-',
                'email'                  => $email ?: null,
                'city'                   => $city ?: null,
                'address'                => $address ?: null,
                'notes'                  => $notes,
                'followup_period_months' => 3,
                'last_followup'          => $invoiceDate,
                'next_followup'          => $nextFollowup,
                'status'                 => 'Aktif',
                'created_by'             => (int)($renter['user_id'] ?? 0),
                'created_at'             => $now,
                'updated_at'             => $now
            ];

            return (bool)$this->insert($insertData);
        }
    }

    /**
     * Menyinkronkan semua data sewa perusahaan yang ada di ci_rentals ke ci_crm_customers (#5811)
     */
    public function syncAllCompanyRentals(int $companyId = 2): int
    {
        $db = \Config\Database::connect();
        
        $rentals = $db->table('ci_rentals')
            ->select('rental_id')
            ->groupStart()
                ->where('jenis_sewa', 'perusahaan')
                ->orWhere("nama_perusahaan IS NOT NULL AND TRIM(nama_perusahaan) != ''")
                ->orWhere('renter_id >', 0)
            ->groupEnd()
            ->orderBy('rental_id', 'ASC')
            ->get()->getResultArray();

        $count = 0;
        foreach ($rentals as $r) {
            if ($this->syncFromRental((int)$r['rental_id'])) {
                $count++;
            }
        }

        return $count;
    }
}

