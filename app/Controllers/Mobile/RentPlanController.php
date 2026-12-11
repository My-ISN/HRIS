<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;
use App\Libraries\SerahTerimaScanGuard;
use App\Libraries\RentalUnitValidator;

class RentPlanController extends BaseMobileController
{
    public function get_rent_plans()
    {
        try {
            $user_id = $this->request->getGet('user_id');
            $status_filter = $this->request->getGet('status') ?? 'all';
            $search = $this->request->getGet('search');
            $limit = $this->request->getGet('limit') ?? 10;
            $offset = $this->request->getGet('offset') ?? 0;
            // Dipakai layar serah terima di aplikasi:
            //   status_in = daftar status relevan (mis. "confirmed,pengembalian")
            //   lite      = kirim hanya kolom yang dipakai layar itu
            $status_in = trim((string)($this->request->getGet('status_in') ?? ''));
            $mode_lite = trim((string)($this->request->getGet('lite') ?? ''));

            $db = \Config\Database::connect();

            // Check user type for data isolation
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            $is_customer = ($user && $user['user_type'] === 'customer');

            $builder = $db->table('ci_rentals r');
            if ($mode_lite !== '') {
                // Hanya kolom yang ditampilkan layar pencarian (nama, nomor HP,
                // invoice, unit, tanggal, status) — data pelanggan lain tidak ikut.
                $builder->select('r.rental_id, r.invoice_number, r.status, r.jenis_sewa, r.nama_pribadi, r.nama_perusahaan, r.whatsapp, r.barcode, r.tipe_pengiriman, r.invoice_date, r.invoice_due_date, r.lama_sewa, r.tanggal_kirim, r.tanggal_jemput, r.total_laptop, r.harga_harian, r.biaya_kirim, u.first_name, u.last_name, u.contact_number');
            } else {
                $builder->select('r.*, u.first_name, u.last_name');
            }
            $builder->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left');

            // Data Isolation: If customer, only show their own rentals
            if ($is_customer) {
                $builder->where('r.renter_id', $user_id);
            }

            // status_in menang atas status tunggal; hanya status yang dikenal yang diterima
            $daftar_status = $status_in !== ''
                ? array_values(array_intersect(
                    array_map('trim', explode(',', $status_in)),
                    ['new', 'pending', 'confirmed', 'pengembalian', 'masalah', 'completed']
                ))
                : [];

            if (!empty($daftar_status)) {
                $builder->whereIn('r.status', $daftar_status);
            } elseif ($status_filter !== 'all') {
                $builder->where('r.status', $status_filter);
            }

            if ($search) {
                $builder->groupStart()
                    ->like('r.invoice_number', $search)
                    ->orLike('r.nama_pribadi', $search)
                    ->orLike('r.nama_perusahaan', $search)
                    ->orLike('u.first_name', $search)
                    ->orLike('u.last_name', $search)
                    ->groupEnd();
            }

            // Clone to count total before pagination
            $total_count = $builder->countAllResults(false);

            $builder->orderBy('r.rental_id', 'DESC');
            $list = $builder->get((int)$limit, (int)$offset)->getResultArray();

            foreach ($list as &$rental) {
                $rental_id = $rental['rental_id'];
                $tanggal_sewa = !empty($rental['invoice_date']) ? $rental['invoice_date'] : date('Y-m-d');
                $lama_sewa = (int)($rental['lama_sewa'] ?? 0);

                if ($lama_sewa <= 0 && !empty($rental['invoice_due_date'])) {
                    $d1 = new \DateTime($tanggal_sewa);
                    $d2 = new \DateTime($rental['invoice_due_date']);
                    $lama_sewa = max(1, (int)$d1->diff($d2)->days);
                }

                $total_harga = 0;
                $items = $db->table('ci_rental_items')->where('rental_id', $rental_id)->get()->getResultArray();
                foreach ($items as $it) {
                    if (!empty($it['total_price']) && $it['total_price'] > 0) {
                        $total_harga += (int)$it['total_price'];
                    } elseif (!empty($it['unit_price']) && $it['unit_price'] > 0) {
                        $total_harga += ($it['unit_price'] * ($it['quantity'] ?? 1) * $lama_sewa);
                    }
                }

                // Fallback to ci_invoices
                if ($total_harga <= 0) {
                    $inv = $db->table('ci_invoices')->where('rental_id', $rental_id)->get()->getRowArray();
                    if ($inv && !empty($inv['grand_total'])) $total_harga = (int)$inv['grand_total'];
                }

                // Secondary Fallback: Calculation from ci_rentals columns
                if ($total_harga <= 0) {
                    $total_harga = (int)($rental['harga_harian'] ?? 0) * (int)($rental['total_laptop'] ?? 1) * $lama_sewa;
                }

                $biaya_kirim = (int)($rental['biaya_kirim'] ?? 0);
                if (!function_exists('get_rental_admin_fee')) {
                    helper(['main']);
                }
                $dynamic_fee = function_exists('get_rental_admin_fee') ? get_rental_admin_fee($rental['company_id'] ?? null) : 0;
                $admin_fee = ($dynamic_fee > 0 && ($total_harga % 10000 === $dynamic_fee || $total_harga % 10000 === 7000)) ? 0 : $dynamic_fee;
                $rental['grand_total'] = $total_harga + $biaya_kirim + $admin_fee;
            }

            // Calculate stats with data isolation
            $total_masuk_q = $db->table('ci_rentals');
            $new_q = $db->table('ci_rentals')->where('status', 'new');
            $pending_q = $db->table('ci_rentals')->where('status', 'pending');
            $masalah_q = $db->table('ci_rentals')->where('status', 'masalah');
            $completed_q = $db->table('ci_rentals')->where('status', 'completed');

            if ($is_customer) {
                $total_masuk_q->where('renter_id', $user_id);
                $new_q->where('renter_id', $user_id);
                $pending_q->where('renter_id', $user_id);
                $masalah_q->where('renter_id', $user_id);
                $completed_q->where('renter_id', $user_id);
            }

            $stats = [
                'total_masuk' => $total_masuk_q->countAllResults(),
                'new' => $new_q->countAllResults(),
                'pending' => $pending_q->countAllResults(),
                'masalah' => $masalah_q->countAllResults(),
                'completed' => $completed_q->countAllResults(),
            ];

            return $this->respond([
                'status' => true,
                'data' => $list,
                'total_count' => $total_count,
                'stats' => $stats
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_order_history()
    {
        try {
            $user_id = $this->request->getGet('user_id');
            $filter = $this->request->getGet('filter') ?? 'all';
            
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $db = \Config\Database::connect();
            
            $builder = $db->table('ci_app_orders');
            $builder->where('user_id', $user_id);
            
            if ($filter !== 'all') {
                if ($filter == 'unpaid') {
                    $builder->where('payment_status', 'unpaid');
                } else if ($filter == 'waiting') {
                    // Assuming waiting means 'pending' order status and COD/paid
                    $builder->where('order_status', 'pending');
                    $builder->where('payment_status !=', 'unpaid');
                } else {
                    $builder->where('order_status', $filter);
                }
            }
            
            $builder->orderBy('created_at', 'DESC');
            $orders = $builder->get()->getResultArray();
            
            // Format order for flutter app
            foreach ($orders as &$order) {
                // Map columns to match flutter expectations
                $order['invoice_number'] = $order['order_number'];
                $order['status'] = $order['order_status'];
                $order['status_pembayaran'] = ($order['payment_status'] == 'unpaid' && $order['payment_method'] != 'COD') ? 'belum' : 'sudah';
                
                // Fetch items
                $items = $db->table('ci_app_order_items')->where('order_id', $order['id'])->get()->getResultArray();
                
                // Enhance items with image
                foreach ($items as &$item) {
                    $item['nama_laptop'] = $item['product_name'];
                    $item['image_url'] = null; // Default null
                    
                    // Try to get image from mas_laptop
                    $laptop = $db->table('mas_laptop')->where('kode_laptop', $item['product_id'])->orWhere('id', $item['product_id'])->get()->getRowArray();
                    if ($laptop && !empty($laptop['gambar'])) {
                        // Fix URL encoding for spaces and special characters
                        $imagePath = 'uploads/laptop/' . $laptop['gambar'];
                        $item['image_url'] = base_url(str_replace(' ', '%20', $imagePath));
                    } else {
                        // Try from ci_stock_products
                        $stock = $db->table('ci_stock_products')->where('product_sku', $item['product_id'])->orWhere('product_id', $item['product_id'])->get()->getRowArray();
                        if ($stock && !empty($stock['product_image'])) {
                            // Fix URL encoding for spaces and special characters
                            $imagePath = 'uploads/products/' . $stock['product_image'];
                            $item['image_url'] = base_url(str_replace(' ', '%20', $imagePath));
                        }
                    }
                    
                    // Add fallback image if still null
                    if (empty($item['image_url'])) {
                        $item['image_url'] = base_url('uploads/laptop/default-laptop.jpg');
                    }
                }
                
                $order['items'] = $items;
            }
            
            return $this->respond([
                'status' => true,
                'data' => $orders
            ]);
            
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_rent_plan_detail()
    {
        try {
            $rental_id = $this->request->getGet('rental_id');
            if (!$rental_id) {
                return $this->respond(['status' => false, 'message' => 'Rental ID is required'], 400);
            }

            $db = \Config\Database::connect();
            $rental = $db->table('ci_rentals r')
                ->select('r.*, u.first_name, u.last_name, u.email as renter_email, u.contact_number as renter_contact')
                ->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left')
                ->where('r.rental_id', $rental_id)
                ->get()->getRowArray();

            if (!$rental) {
                return $this->respond(['status' => false, 'message' => 'Rental not found'], 404);
            }

            // Fetch Laptop Info separately to avoid collation issues with JOIN
            if (!empty($rental['laptop_id'])) {
                $laptop = $db->table('mas_laptop')
                    ->where('kode_laptop', $rental['laptop_id'])
                    ->orWhere('id', $rental['laptop_id'])
                    ->get()->getRowArray();

                if ($laptop) {
                    $rental['nama_laptop'] = $laptop['nama_laptop'];
                    $rental['price_group'] = $laptop['price_group'];
                } else {
                    // Fallback to ci_erp_products
                    $product = $db->table('ci_erp_products')->where('product_id', $rental['laptop_id'])->get()->getRowArray();
                    if ($product) $rental['nama_laptop'] = $product['product_name'];
                    $rental['price_group'] = '';
                }
            } else {
                $rental['price_group'] = '';
            }

            // Format Addresses (with deduplication)
            $addr_ktp = [
                $rental['desa_ktp'] ?? '',
                $rental['kecamatan_ktp'] ?? '',
                $rental['kabupaten_ktp'] ?? '',
                $rental['provinsi_ktp'] ?? ''
            ];
            $rental['alamat_ktp_formatted'] = implode(', ', array_unique(array_filter(array_map('trim', $addr_ktp))));

            $addr_curr = [
                $rental['desa_current'] ?? '',
                $rental['kecamatan_current'] ?? '',
                $rental['kabupaten_current'] ?? '',
                $rental['provinsi_current'] ?? ''
            ];
            $rental['alamat_current_formatted'] = implode(', ', array_unique(array_filter(array_map('trim', $addr_curr))));

            // Calculate progress_day
            $tanggal_sewa = !empty($rental['invoice_date']) ? $rental['invoice_date'] : date('Y-m-d');
            $lama_sewa = (int)($rental['lama_sewa'] ?? 0);

            if ($lama_sewa <= 0 && !empty($rental['invoice_due_date'])) {
                $d1 = new \DateTime($tanggal_sewa);
                $d2 = new \DateTime($rental['invoice_due_date']);
                $lama_sewa = max(1, (int)$d1->diff($d2)->days);
            }

            // JOIN WITH TRACKING TABLE IF EXISTS
            $tracking = $db->table('ci_mobile_orders')->where('rental_id', $rental_id)->get()->getRowArray();
            $rental['tracking_status'] = $tracking['order_status'] ?? ($rental['status_pembayaran'] == 'belum' ? 'unpaid' : 'waiting');
            $rental['tracking_number'] = $tracking['tracking_number'] ?? null;
            $rental['courier_name'] = $tracking['courier_name'] ?? null;

            $tanggal_berakhir = date('Y-m-d', strtotime($tanggal_sewa . ' + ' . $lama_sewa . ' days'));
            $today = date('Y-m-d');

            $start = strtotime($tanggal_sewa);
            $end = strtotime($tanggal_berakhir);
            $now = strtotime($today);

            if ($now < $start) {
                $progress_day = 0;
            } elseif ($now > $end) {
                $progress_day = 100;
            } else {
                $total_days = ($end - $start) / (60 * 60 * 24);
                $elapsed_days = ($now - $start) / (60 * 60 * 24);
                $progress_day = $total_days > 0 ? ($elapsed_days / $total_days) * 100 : 0;
            }

            $rental['progress_day_calc'] = round($progress_day, 2);
            $rental['tanggal_berakhir'] = $tanggal_berakhir;

            // Calculate Total Biaya (Grand Total)
            $app_order = $db->table('ci_app_orders')->where('rental_id', $rental_id)->get()->getRowArray();
            if ($app_order) {
                $items = $db->table('ci_app_order_items')->where('order_id', $app_order['id'])->get()->getResultArray();
                // Map keys for visibility in mobile app calculation
                foreach ($items as &$it) {
                    $it['nama_laptop'] = $it['product_name'];
                    $it['total_price'] = $it['subtotal'];
                }
            } else {
                $items = $db->table('ci_rental_items')->where('rental_id', $rental_id)->get()->getResultArray();
            }
            
            $total_harga = 0;
            foreach ($items as $it) {
                if (!empty($it['total_price']) && $it['total_price'] > 0) {
                    $total_harga += (int)$it['total_price'];
                } elseif (!empty($it['unit_price']) && $it['unit_price'] > 0) {
                    $total_harga += ($it['unit_price'] * ($it['quantity'] ?? 1) * $lama_sewa);
                }
            }
            // Fallback to ci_invoices
            if ($total_harga <= 0) {
                $inv = $db->table('ci_invoices')->where('rental_id', $rental_id)->get()->getRowArray();
                if ($inv && !empty($inv['grand_total'])) $total_harga = (int)$inv['grand_total'];
            }
            // Secondary Fallback: Calculation from ci_rentals columns
            if ($total_harga <= 0) {
                $total_harga = (int)($rental['harga_harian'] ?? 0) * (int)($rental['total_laptop'] ?? 1) * $lama_sewa;
            }

            $biaya_kirim = (int)($rental['biaya_kirim'] ?? 0);
            if (!function_exists('get_rental_admin_fee')) {
                helper(['main']);
            }
            $dynamic_fee = function_exists('get_rental_admin_fee') ? get_rental_admin_fee($rental['company_id'] ?? null) : 0;
            $admin_fee = ($dynamic_fee > 0 && ($total_harga % 10000 === $dynamic_fee || $total_harga % 10000 === 7000)) ? 0 : $dynamic_fee;
            $rental['grand_total'] = $total_harga + $biaya_kirim + $admin_fee;

            // Get Debt Info
            $debt = $db->table('ci_rental_debts')->where('rental_id', $rental_id)->get()->getRowArray();
            $installments = [];
            if ($debt) {
                $installments = $db->table('ci_debt_installments')
                    ->where('debt_id', $debt['debt_id'])
                    ->orderBy('installment_no', 'ASC')
                    ->get()->getResultArray();
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'rental' => $rental,
                    'debt' => $debt,
                    'installments' => $installments
                ]
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function update_rent_plan_status()
    {
        try {
            $rental_id = $this->request->getPost('rental_id');
            $field = $this->request->getPost('field'); // status_pembayaran, status_denda, status_approve
            $value = $this->request->getPost('value');

            if (!$rental_id || !$field) {
                return $this->respond(['status' => false, 'message' => 'Missing required fields'], 400);
            }

            $allowed_fields = ['status_pembayaran', 'status_denda', 'status_approve', 'status'];
            if (!in_array($field, $allowed_fields)) {
                return $this->respond(['status' => false, 'message' => 'Invalid field'], 400);
            }

            $db = \Config\Database::connect();
            $updated = $db->table('ci_rentals')->where('rental_id', $rental_id)->update([
                $field => $value,
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            if ($updated) {
                // Sync laptop unit status
                $this->syncLaptopUnitStatus($rental_id);
                return $this->respond(['status' => true, 'message' => 'Status updated successfully']);
            } else {
                return $this->respond(['status' => false, 'message' => 'Failed to update status'], 500);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function update_rent_plan_detail()
    {
        try {
            $db = \Config\Database::connect();
            $rentalModel = new \App\Models\RentalModel();

            $rental_id = $this->request->getPost('rental_id');
            $data_raw = $this->request->getPost('data');

            if (!$rental_id) {
                return $this->respond(['status' => false, 'message' => 'Missing rental_id'], 400);
            }

            $updateData = [];
            if ($data_raw) {
                $decoded = json_decode($data_raw, true);
                if ($decoded) {
                    // Mapping fields from Add Form to Database Columns
                    $mapping = [
                        'nama_lengkap' => 'nama_pribadi',
                        'nik' => 'nik_pribadi',
                        'whatsapp' => 'whatsapp',
                        'lama_sewa' => 'lama_sewa',
                        'notes' => 'notes',
                        'province_ktp_name' => 'provinsi_ktp',
                        'regency_ktp_name' => 'kabupaten_ktp',
                        'district_ktp_name' => 'kecamatan_ktp',
                        'village_ktp_name' => 'desa_ktp',
                        'province_current_name' => 'provinsi_current',
                        'regency_current_name' => 'kabupaten_current',
                        'district_current_name' => 'kecamatan_current',
                        'village_current_name' => 'desa_current',
                        'jenis_sewa' => 'jenis_sewa',
                        'nama_perusahaan' => 'nama_perusahaan',
                        'npwp' => 'npwp',
                        'tipe_pengiriman' => 'tipe_pengiriman',
                        'biaya_kirim' => 'biaya_kirim',
                        'invoice_date' => 'invoice_date',
                        'jaminan_ids' => 'jaminan_tambahan',
                        'emergency_contact_number' => 'emergency_contact_number'
                    ];

                    $allowed = $rentalModel->allowedFields;

                    foreach ($decoded as $key => $value) {
                        if (isset($mapping[$key])) {
                            $mappedKey = $mapping[$key];
                            if ($mappedKey == 'jaminan_tambahan') {
                                $updateData[$mappedKey] = is_array($value) ? json_encode($value) : $value;
                            } else {
                                $updateData[$mappedKey] = $value;
                            }
                        } elseif (in_array($key, $allowed)) {
                            // Also allow direct column names if sent AND allowed
                            $updateData[$key] = $value;
                        }
                    }

                    // Special handling for invoice_due_date calculation
                    if (isset($updateData['invoice_date']) && isset($updateData['lama_sewa'])) {
                        $updateData['invoice_due_date'] = date('Y-m-d', strtotime($updateData['invoice_date'] . ' + ' . $updateData['lama_sewa'] . ' days'));
                    }
                }
            }

            // Handle File Uploads (Same logic as store_rent_plan)
            $uploadPath = FCPATH . 'uploads/rentals/';
            $files = [
                'file_ktp' => $this->request->getFile('file_ktp'),
                'file_jaminan_1' => $this->request->getFile('file_jaminan_1'),
                'file_jaminan_2' => $this->request->getFile('file_jaminan_2'),
                'file_jaminan_3' => $this->request->getFile('file_jaminan_3'),
                'file_npwp' => $this->request->getFile('file_npwp'),
                'file_po' => $this->request->getFile('file_po'),
                'file_ktp_pimpinan' => $this->request->getFile('file_ktp_pimpinan'),
                'file_domisili_perusahaan' => $this->request->getFile('file_domisili_perusahaan'),
            ];

            foreach ($files as $key => $file) {
                if ($file && $file->isValid()) {
                    $newName = $file->getRandomName();
                    $file->move($uploadPath, $newName);

                    if ($key == 'file_jaminan_1') $updateData['foto_jaminan1'] = $newName;
                    elseif ($key == 'file_jaminan_2') $updateData['foto_jaminan2'] = $newName;
                    elseif ($key == 'file_jaminan_3') $updateData['foto_jaminan3'] = $newName;
                    elseif ($key == 'file_domisili_perusahaan') $updateData['domisili'] = $newName;
                    else $updateData[$key] = $newName;
                }
            }

            if (empty($updateData)) {
                return $this->respond(['status' => false, 'message' => 'No data to update'], 400);
            }

            // Get old barcode first
            $oldRental = $db->table('ci_rentals')->where('rental_id', $rental_id)->get()->getRowArray();
            $oldBarcode = $oldRental['barcode'] ?? null;

            $updateData['updated_at'] = date('Y-m-d H:i:s');
            $db->table('ci_rentals')->where('rental_id', $rental_id)->update($updateData);

            // Sync laptop unit status
            $this->syncLaptopUnitStatus($rental_id, $oldBarcode);

            // SINKRONISASI GDRIVE
            $this->syncRentalFilesToGDrive($rental_id, $updateData);

            return $this->respond(['status' => true, 'message' => 'Detail updated successfully']);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function delete_rent_plan()
    {
        try {
            $rental_id = $this->request->getPost('rental_id');
            if (!$rental_id) {
                return $this->respond(['status' => false, 'message' => 'Missing rental_id'], 400);
            }

            $db = \Config\Database::connect();

            // 1. Get Debt Info to delete installments
            $debt = $db->table('ci_rental_debts')->where('rental_id', $rental_id)->get()->getRowArray();
            if ($debt) {
                $db->table('ci_debt_installments')->where('debt_id', $debt['debt_id'])->delete();
                $db->table('ci_rental_debts')->where('rental_id', $rental_id)->delete();
            }

            // Release laptop unit status
            $rental = $db->table('ci_rentals')->where('rental_id', $rental_id)->get()->getRowArray();
            if ($rental && !empty($rental['barcode'])) {
                $barcodes = array_filter(array_map('trim', explode(',', $rental['barcode'])));
                if (!empty($barcodes)) {
                    $activeRentals = $db->table('ci_rentals')
                        ->whereIn('status', ['confirmed', 'aktif', 'pengembalian'])
                        ->where('rental_id !=', $rental_id)
                        ->where('barcode IS NOT NULL')
                        ->where('barcode !=', '')
                        ->get()
                        ->getResultArray();
                    
                    $rentedBarcodes = [];
                    foreach ($activeRentals as $ar) {
                        $bList = array_filter(array_map('trim', explode(',', $ar['barcode'])));
                        foreach ($bList as $b) {
                            $rentedBarcodes[$b] = true;
                        }
                    }
                    
                    $toRelease = [];
                    foreach ($barcodes as $b) {
                        if (!isset($rentedBarcodes[$b])) {
                            $toRelease[] = $b;
                        }
                    }
                    if (!empty($toRelease)) {
                        $db->table('ci_laptop_units')
                            ->whereIn('barcode', $toRelease)
                            ->update(['status' => 'Tersedia']);
                    }
                }
            }

            // 2. Delete Items
            $db->table('ci_rental_items')->where('rental_id', $rental_id)->delete();

            // 3. Delete Invoices
            $db->table('ci_invoices')->where('rental_id', $rental_id)->delete();

            // 4. Delete Main Record
            $deleted = $db->table('ci_rentals')->where('rental_id', $rental_id)->delete();

            if ($deleted) {
                return $this->respond(['status' => true, 'message' => 'Rental deleted successfully']);
            } else {
                return $this->respond(['status' => false, 'message' => 'Failed to delete rental or data not found'], 404);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint API rekap status sewa aktif dan jatuh tempo untuk dashboard (Task #5959)
     * GET /mobileapi/get_rentals_summary
     */
    public function get_rentals_summary()
    {
        try {
            $db = \Config\Database::connect();
            $today = date('Y-m-d');
            $tomorrow = date('Y-m-d', strtotime('+1 day'));

            // 1. Total Semua Sewa Tercatat
            $totalAll = $db->table('ci_rentals')->countAllResults();

            // 2. Status Breakdown
            $statusCounts = $db->query(
                "SELECT status, COUNT(*) as total 
                 FROM ci_rentals 
                 GROUP BY status"
            )->getResultArray();

            $statusMap = [];
            foreach ($statusCounts as $sc) {
                $statusMap[$sc['status'] ?? 'unknown'] = (int)$sc['total'];
            }

            // 3. Sewa Aktif (bukan completed, cancelled, masalah, returned, selesai)
            $activeBuilder = $db->table('ci_rentals')
                ->whereNotIn('COALESCE(status, "")', ['completed', 'cancelled', 'masalah', 'returned', 'selesai']);
            $totalActive = $activeBuilder->countAllResults();

            // 4. Sewa Jatuh Tempo (Overdue: due date < today dan masih aktif)
            $overdueQuery = $db->query(
                "SELECT rental_id, invoice_number, jenis_sewa, nama_pribadi, nama_perusahaan, 
                        whatsapp, total_laptop, invoice_due_date, status, tanggal_kirim, lama_sewa,
                        DATEDIFF(?, invoice_due_date) as days_overdue
                 FROM ci_rentals
                 WHERE COALESCE(status, '') NOT IN ('completed', 'cancelled', 'masalah', 'returned', 'selesai')
                   AND invoice_due_date IS NOT NULL 
                   AND invoice_due_date != '' 
                   AND invoice_due_date != '0000-00-00'
                   AND DATE(invoice_due_date) < ?
                 ORDER BY invoice_due_date ASC",
                [$today, $today]
            );
            $overdueList = $overdueQuery ? $overdueQuery->getResultArray() : [];
            $totalOverdue = count($overdueList);

            // 5. Sewa Jatuh Tempo Hari Ini (Due Today)
            $dueTodayQuery = $db->query(
                "SELECT rental_id, invoice_number, jenis_sewa, nama_pribadi, nama_perusahaan, 
                        whatsapp, total_laptop, invoice_due_date, status
                 FROM ci_rentals
                 WHERE COALESCE(status, '') NOT IN ('completed', 'cancelled', 'masalah', 'returned', 'selesai')
                   AND DATE(invoice_due_date) = ?",
                [$today]
            );
            $dueTodayList = $dueTodayQuery ? $dueTodayQuery->getResultArray() : [];
            $totalDueToday = count($dueTodayList);

            // 6. Sewa Jatuh Tempo H-1 (Due Tomorrow)
            $dueH1Query = $db->query(
                "SELECT rental_id, invoice_number, jenis_sewa, nama_pribadi, nama_perusahaan, 
                        whatsapp, total_laptop, invoice_due_date, status
                 FROM ci_rentals
                 WHERE COALESCE(status, '') NOT IN ('completed', 'cancelled', 'masalah', 'returned', 'selesai')
                   AND DATE(invoice_due_date) = ?",
                [$tomorrow]
            );
            $dueH1List = $dueH1Query ? $dueH1Query->getResultArray() : [];
            $totalDueH1 = count($dueH1List);

            // Helper format nama penyewa
            $formatList = function($list) {
                return array_map(function($item) {
                    $clientName = ($item['jenis_sewa'] === 'perusahaan') 
                        ? ($item['nama_perusahaan'] ?: $item['nama_pribadi'])
                        : ($item['nama_pribadi'] ?: $item['nama_perusahaan']);
                    $item['client_name'] = $clientName ?: 'Penyewa #' . $item['rental_id'];
                    return $item;
                }, $list);
            };

            $summary = [
                'status' => true,
                'data' => [
                    'summary' => [
                        'total_rentals'     => $totalAll,
                        'total_active'      => $totalActive,
                        'total_overdue'     => $totalOverdue,
                        'total_due_today'   => $totalDueToday,
                        'total_due_h1'      => $totalDueH1,
                        'status_breakdown'  => $statusMap,
                    ],
                    'overdue_rentals'   => $formatList($overdueList),
                    'due_today_rentals' => $formatList($dueTodayList),
                    'due_h1_rentals'    => $formatList($dueH1List),
                ]
            ];

            return $this->respond($summary);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_customer_dashboard()
    {
        try {
            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $rental_offset = (int)($this->request->getGet('rental_offset') ?? 0);
            $purchase_offset = (int)($this->request->getGet('purchase_offset') ?? 0);
            $limit = 10;
            $is_initial = ($rental_offset == 0 && $purchase_offset == 0);

            $db = \Config\Database::connect();

            $data = [];

            if ($is_initial) {
                // 1. Stats
                $active_rentals = $db->table('ci_rentals')
                    ->where('renter_id', $user_id)
                    ->where('status', 'confirmed')
                    ->countAllResults();

                $total_invoice = $db->table('ci_rentals')
                    ->where('renter_id', $user_id)
                    ->countAllResults();

                // Sum paid/unpaid from ci_invoices with 1 fast joined query
                $invoice_sums = $db->query(
                    "SELECT 
                        COALESCE(SUM(CASE WHEN i.status = 1 THEN i.grand_total ELSE 0 END), 0) AS total_paid,
                        COALESCE(SUM(CASE WHEN i.status = 0 THEN i.grand_total ELSE 0 END), 0) AS total_unpaid
                     FROM ci_rentals r
                     INNER JOIN ci_invoices i ON i.rental_id = r.rental_id
                     WHERE r.renter_id = ?",
                    [$user_id]
                )->getRowArray();

                $total_paid = (int)($invoice_sums['total_paid'] ?? 0);
                $total_unpaid = (int)($invoice_sums['total_unpaid'] ?? 0);

                $data['stats'] = [
                    'active_rentals' => $active_rentals,
                    'total_paid' => $total_paid,
                    'total_unpaid' => $total_unpaid,
                    'total_invoice' => $total_invoice,
                ];

                // 2. Rental History (fetch separately to avoid collation mismatch on JOIN)
                $historyQuery = $db->table('ci_rentals')
                    ->select('rental_id, invoice_number, status, invoice_date, invoice_due_date, laptop_id')
                    ->where('renter_id', $user_id)
                    ->orderBy('rental_id', 'DESC')
                    ->limit(5)
                    ->get();
                $history = $historyQuery ? $historyQuery->getResultArray() : [];

                foreach ($history as &$h) {
                    $h['nama_laptop'] = '-';
                    if (!empty($h['laptop_id'])) {
                        $laptopQuery = $db->table('mas_laptop')
                            ->select('nama_laptop')
                            ->where('kode_laptop', $h['laptop_id'])
                            ->orWhere('id', $h['laptop_id'])
                            ->get();
                        $laptopRow = $laptopQuery ? $laptopQuery->getRowArray() : null;
                        if ($laptopRow && !empty($laptopRow['nama_laptop'])) {
                            $h['nama_laptop'] = $laptopRow['nama_laptop'];
                        }
                    }
                }
                unset($h);

                $data['rental_history'] = $history;

                // 4. Contact Help
                $data['contact'] = [
                    'company_name' => 'PT. ISKOM SARANA NUSANTARA',
                    'address' => 'Jl. Bukti No 29 B, Kp. Makasar, Jakarta Timur',
                    'whatsapp' => '628123456789'
                ];
            }

            // 3. Products Available (Rental) - select needed fields only
            $products_query = $db->table('mas_laptop')
                ->select('id, nama_laptop, gambar, kode_laptop')
                ->orderBy('id', 'DESC');
            $products_res = $products_query->get($limit, $rental_offset);
            $rental_products = $products_res ? $products_res->getResultArray() : [];
            
            // Map default rental price
            foreach ($rental_products as &$rp) {
                $rp['harga_sewa_ke_1'] = 100000;
                $rp['is_purchase'] = false;
            }
            unset($rp);
            $data['products'] = $rental_products;
            $data['has_more_rental'] = count($data['products']) == $limit;

            // 3b. Products Available (Purchase)
            $purchase_query = $db->table('ci_stock_products')->orderBy('product_id', 'DESC');
            $purchase_res = $purchase_query->get($limit, $purchase_offset);
            $purchase_products_raw = $purchase_res ? $purchase_res->getResultArray() : [];
            
            $purchase_products = [];
            foreach ($purchase_products_raw as $p) {
                $purchase_products[] = [
                    'id'            => $p['product_id'],
                    'nama_laptop'   => $p['product_name'],
                    'gambar'        => $p['product_image'],
                    'harga_beli'    => $p['reference_price'] ?? 0,
                    'harga_jual'    => $p['reference_price'] ?? 0, // Added for consistency
                    'harga_sewa_ke_1' => 0, // Not for rent
                    'product_sku'   => $p['product_sku'],
                    'product_rating' => (float)($p['product_rating'] ?? 0),
                    'total_sold'    => (int)($p['total_sold'] ?? 0),
                    'is_purchase'   => true
                ];
            }
            $data['purchase_products'] = $purchase_products;
            $data['has_more_purchase'] = count($purchase_products) == $limit;

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_rent_form_data()
    {
        try {
            helper('invoice');
            $db = \Config\Database::connect();

            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            // 1. Order Number
            $order_number = generate_random_transaction_id();

            // 2. Customers
            $customers = $db->table('ci_erp_users')
                ->select('user_id, first_name, last_name, contact_number')
                ->where('user_type', 'customer')
                ->where('is_active', 1)
                ->get()->getResultArray();

            // 3. Laptops
            $laptops = $db->table('mas_laptop')
                ->select('id, kode_laptop, nama_laptop, procesor, ram, hardisk, gambar, price_group')
                ->get()->getResultArray();

            // 4. Jaminan (Flexible lookup like ERP)
            $all_constants = $db->table('ci_erp_constants')->get()->getResultArray();
            $jaminan_pribadi = [];
            $jaminan_perusahaan = [];

            foreach ($all_constants as $jam) {
                $type = strtolower($jam['type'] ?? '');
                if ($type === 'guarantee' || $type === 'jaminan_pribadi' || $type === 'jaminan_perusahaan') {
                    $field_one = strtolower($jam['field_one'] ?? '');
                    $cat_name = strtolower($jam['category_name'] ?? '');

                    if ($type === 'jaminan_pribadi' || $field_one === 'pribadi' || strpos($cat_name, 'pribadi') !== false) {
                        $jaminan_pribadi[] = $jam;
                    } elseif ($type === 'jaminan_perusahaan' || $field_one === 'perusahaan' || strpos($cat_name, 'perusahaan') !== false) {
                        $jaminan_perusahaan[] = $jam;
                    } else {
                        // If ambiguous, add to both like ERP
                        $jaminan_pribadi[] = $jam;
                        $jaminan_perusahaan[] = $jam;
                    }
                }
            }

            // 5. Shipping Costs
            $shipping_costs = $db->table('ci_erp_constants')
                ->where('type', 'biaya_kirim')
                ->orderBy('min_km', 'ASC')
                ->orderBy('constants_id', 'ASC')
                ->get()->getResultArray();

            // 5b. Pricing Tiers (from mas_harga)
            $pricing_tiers = $db->table('mas_harga')
                ->orderBy('nama_harga + 0', 'ASC', false)
                ->get()->getResultArray();

            // 6. Provinces (Fallback to external API if table empty)
            $provinces = $db->table('ci_provinces')->orderBy('name', 'ASC')->get()->getResultArray();
            if (empty($provinces)) {
                $client = \Config\Services::curlrequest();
                try {
                    $response = $client->get('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json', ['timeout' => 5]);
                    $provinces = json_decode($response->getBody(), true);
                } catch (\Exception $e) {
                    $provinces = [];
                }
            }

            // 7. Rental Agreements
            $agreements = $db->table('ci_rental_agreement')
                ->select('agreement_id, title, description')
                ->where('company_id', $user['company_id'])
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data' => [
                    'order_number' => $order_number,
                    'customers' => $customers,
                    'laptops' => $laptops,
                    'jaminan_pribadi' => $jaminan_pribadi,
                    'jaminan_perusahaan' => $jaminan_perusahaan,
                    'shipping_costs' => $shipping_costs,
                    'pricing_tiers' => $pricing_tiers,
                    'provinces' => $provinces,
                    'agreements' => $agreements
                ]
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_regencies()
    {
        $province_id = $this->request->getGet('province_id');
        if (!$province_id) return $this->respond(['status' => false, 'message' => 'Province ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $data = $db->table('ci_regencies')->where('province_id', $province_id)->orderBy('name', 'ASC')->get()->getResultArray();

            if (empty($data)) {
                $client = \Config\Services::curlrequest();
                try {
                    $response = $client->get("https://www.emsifa.com/api-wilayah-indonesia/api/regencies/{$province_id}.json", ['timeout' => 5]);
                    $data = json_decode($response->getBody(), true);
                } catch (\Exception $e) {
                    $data = [];
                }
            }

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_districts()
    {
        $regency_id = $this->request->getGet('regency_id');
        if (!$regency_id) return $this->respond(['status' => false, 'message' => 'Regency ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $data = $db->table('ci_districts')->where('regency_id', $regency_id)->orderBy('name', 'ASC')->get()->getResultArray();

            if (empty($data)) {
                $client = \Config\Services::curlrequest();
                try {
                    $response = $client->get("https://www.emsifa.com/api-wilayah-indonesia/api/districts/{$regency_id}.json", ['timeout' => 5]);
                    $data = json_decode($response->getBody(), true);
                } catch (\Exception $e) {
                    $data = [];
                }
            }

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_customer_info()
    {
        try {
            $user_id = $this->request->getGet('user_id');
            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
            }

            $db = \Config\Database::connect();
            $user = $db->table('ci_erp_users')
                ->select('contact_number, emergency_contact_number')
                ->where('user_id', $user_id)
                ->get()->getRowArray();

            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }

            return $this->respond([
                'status' => true,
                'data' => [
                    'whatsapp' => $user['contact_number'] ?? '',
                    'emergency_contact_number' => $user['emergency_contact_number'] ?? ''
                ]
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_villages()
    {
        $district_id = $this->request->getGet('district_id');
        if (!$district_id) return $this->respond(['status' => false, 'message' => 'District ID required'], 400);

        try {
            $db = \Config\Database::connect();
            $data = $db->table('ci_villages')->where('district_id', $district_id)->orderBy('name', 'ASC')->get()->getResultArray();

            if (empty($data)) {
                $client = \Config\Services::curlrequest();
                try {
                    $response = $client->get("https://www.emsifa.com/api-wilayah-indonesia/api/villages/{$district_id}.json", ['timeout' => 5]);
                    $data = json_decode($response->getBody(), true);
                } catch (\Exception $e) {
                    $data = [];
                }
            }

            return $this->respond(['status' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function store_rent_plan()
    {
        try {
            $db = \Config\Database::connect();
            $InvoicesModel    = new \App\Models\InvoicesModel();
            $UsersModel       = new \App\Models\UsersModel();

            $uploadPath = FCPATH . 'uploads/rentals/';
            $post = $this->request->getPost();
            $order_number = $post['order_number'] ?? '';

            // CEK APAKAH ORDER SUDAH ADA
            $existingOrder = $db->table('ci_app_orders')->where('order_number', $order_number)->get()->getRowArray();
            if ($existingOrder) {
                if ($existingOrder['rental_id']) {
                    $this->syncRentalFilesToGDrive($existingOrder['rental_id'], $post);
                }
                return $this->respond([
                    'status' => true,
                    'message' => 'Pesanan sudah terdaftar (Retry Success)',
                    'order_id' => $existingOrder['id']
                ]);
            }
            
            $laptop_codes = json_decode($post['laptop_codes'] ?? '[]', true);
            $quantities   = json_decode($post['quantities'] ?? '[]', true);
            $unit_prices  = json_decode($post['unit_prices'] ?? '[]', true);
            $is_rentals   = json_decode($post['is_rentals'] ?? '[]', true);

            $lama_sewa    = (int)($post['lama_sewa'] ?? 0);
            $is_sale      = ($post['is_sale'] ?? '0') === '1' || ($post['jenis_sewa'] ?? '') === 'beli';
            $payment_method = $post['payment_method'] ?? 'transfer';

            if (!$is_sale && $lama_sewa <= 0) {
                return $this->respond(['status' => false, 'message' => 'Lama sewa harus lebih dari 0'], 400);
            }
            if ($is_sale && $lama_sewa <= 0) $lama_sewa = 1;

            $total_all_laptops = array_sum($quantities);
            
            // Calculate rental-specific quantities for ci_rentals
            $rental_qty_count = 0;
            for ($i = 0; $i < count($laptop_codes); $i++) {
                if (isset($is_rentals[$i]) && $is_rentals[$i] == 1) {
                    $rental_qty_count += (int)($quantities[$i] ?? 0);
                }
            }

            $sub_total_price = array_sum($unit_prices);
            $biaya_kirim = (int)($post['biaya_kirim'] ?? 0);
            $admin_fee = (int)($post['admin_fee'] ?? 0);
            $grand_total = $sub_total_price + $biaya_kirim + $admin_fee;
            
            // 1. UPDATE USER PROFILE ADDRESS IF PROVIDED
            if (!empty($post['address_1'])) {
                $userDataToUpdate = [
                    'address_1' => $post['address_1'],
                    'address_2' => $post['address_2'] ?? '',
                    'city'      => $post['city'] ?? '',
                    'state'     => $post['state'] ?? '',
                    'zipcode'   => $post['zipcode'] ?? '',
                ];
                $UsersModel->update($post['customer_id'], $userDataToUpdate);
            }

            // 2. CREATE APP ORDER HEADER (Master)
            $orderStatus = 'pending';
            $paymentStatus = 'unpaid';
            if ($payment_method == 'cash') {
                $payment_method = 'COD';
                $orderStatus = 'pending'; // Cash order needs validation/processing
            }

            $orderData = [
                'order_number'      => $order_number,
                'user_id'           => $post['customer_id'],
                'order_type'        => $is_sale ? 'purchase' : 'rental',
                'subtotal_amount'   => $sub_total_price,
                'shipping_amount'   => $biaya_kirim,
                'admin_fee'         => $admin_fee,
                'grand_total'       => $grand_total,
                'payment_method'    => $payment_method,
                'payment_status'    => $paymentStatus,
                'order_status'      => $orderStatus,
                'shipping_address'  => $post['address_1'] ?? ($post['village_current_name'] ?? ''),
                'shipping_village'  => $post['village_current_name'] ?? '',
                'shipping_district' => $post['district_current_name'] ?? '',
                'shipping_city'     => $post['regency_current_name'] ?? $post['city'] ?? '',
                'shipping_state'    => $post['province_current_name'] ?? $post['state'] ?? '',
                'shipping_zipcode'  => $post['zipcode'] ?? '',
                'notes'             => $post['notes'] ?? '',
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s')
            ];
            $db->table('ci_app_orders')->insert($orderData);
            $orderId = $db->insertID();

            // 3. IF RENTAL, CREATE RENTAL RECORD FOR DOCS
            $rentalId = null;
            if (!$is_sale) {
                $harga_harian = ($total_all_laptops > 0) ? (int)($sub_total_price / $total_all_laptops) : 0;
                $primary_laptop = null;
                if (!empty($laptop_codes)) {
                    $laptop = $db->table('mas_laptop')->where('id', $laptop_codes[0])->get()->getRowArray();
                    $primary_laptop = $laptop['kode_laptop'] ?? $laptop_codes[0];
                }
                $jaminan_ids = json_decode($post['jaminan_ids'] ?? '[]', true);

                $rentalData = [
                    'renter_id'         => $post['customer_id'],
                    'invoice_number'    => $order_number,
                    'invoice_date'      => $post['invoice_date'],
                    'invoice_due_date'  => date('Y-m-d', strtotime($post['invoice_date'] . ' + ' . $lama_sewa . ' days')),
                    'notes'             => $post['notes'] ?? '',
                    'whatsapp'          => $post['whatsapp'] ?? '',
                    'jenis_sewa'        => $post['jenis_sewa'],
                    'nama_pribadi'      => $post['nama_lengkap'] ?? null,
                    'nik_pribadi'       => $post['nik'] ?? null,
                    'nama_perusahaan'   => $post['nama_perusahaan'] ?? null,
                    'npwp'              => $post['npwp'] ?? null,
                    'provinsi_ktp'      => $post['province_ktp_name'] ?? '',
                    'kabupaten_ktp'     => $post['regency_ktp_name'] ?? '',
                    'kecamatan_ktp'     => $post['district_ktp_name'] ?? '',
                    'desa_ktp'          => $post['village_ktp_name'] ?? '',
                    'desa_current'      => $post['village_current_name'] ?? $post['address_1'] ?? '',
                    'provinsi_current'  => $post['province_current_name'] ?? $post['state'] ?? '',
                    'kabupaten_current' => $post['regency_current_name'] ?? $post['city'] ?? '',
                    'kecamatan_current' => $post['district_current_name'] ?? '',
                    'total_laptop'      => $rental_qty_count,
                    'laptop_id'         => $primary_laptop,
                    'jaminan_tambahan'  => json_encode($jaminan_ids),
                    'lama_sewa'         => $lama_sewa,
                    'harga_harian'      => $harga_harian,
                    'biaya_kirim'       => $biaya_kirim,
                    'tipe_pengiriman'   => $post['tipe_pengiriman'] ?? '',
                    'emergency_contact_number' => $post['emergency_contact_number'] ?? null,
                    'status'            => 'new',
                    'status_pembayaran' => ($payment_method == 'COD') ? 'sudah' : 'belum',
                    'created_at'        => date('Y-m-d H:i:s')
                ];

                $files = ['file_ktp', 'file_jaminan_1', 'file_jaminan_2', 'file_jaminan_3', 'file_npwp', 'file_po', 'file_ktp_pimpinan', 'file_domisili_perusahaan'];
                foreach ($files as $key) {
                    $file = $this->request->getFile($key);
                    if ($file && $file->isValid()) {
                        $newName = $file->getRandomName();
                        $file->move($uploadPath, $newName);
                        if ($key == 'file_jaminan_1') $rentalData['foto_jaminan1'] = $newName;
                        elseif ($key == 'file_jaminan_2') $rentalData['foto_jaminan2'] = $newName;
                        elseif ($key == 'file_jaminan_3') $rentalData['foto_jaminan3'] = $newName;
                        elseif ($key == 'file_domisili_perusahaan') $rentalData['domisili'] = $newName;
                        else $rentalData[$key] = $newName;
                    }
                }

                $rentalModel = new \App\Models\RentalModel();
                $rentalModel->insert($rentalData);
                $rentalId = $rentalModel->getInsertID();

                // Update Order with rental_id
                $db->table('ci_app_orders')->where('id', $orderId)->update(['rental_id' => $rentalId]);

                // Sync GDrive
                $this->syncRentalFilesToGDrive($rentalId, $rentalData);
                
                // Save to ci_rental_items just for backward compatibility on ERP Detail
                $rentalItemModel  = new \App\Models\RentalItemModel();
            }

            // 4. SAVE ORDER ITEMS
            $invoiceItemModel = new \App\Models\InvoiceitemsModel();
            for ($i = 0; $i < count($laptop_codes); $i++) {
                $qty = (int)($quantities[$i] ?? 1);
                $row_total = (int)($unit_prices[$i] ?? 0);
                $laptop = $db->table('mas_laptop')->where('id', $laptop_codes[$i])->get()->getRowArray();
                $kode_laptop = $laptop['kode_laptop'] ?? $laptop_codes[$i];
                $nama_laptop = $laptop['nama_laptop'] ?? 'Produk';
                $is_item_rental = isset($is_rentals[$i]) ? (int)$is_rentals[$i] : (!$is_sale ? 1 : 0);
                
                // Real unit price (without duration multiplication if rental)
                $unit_price = ($is_item_rental == 1) 
                    ? (($lama_sewa > 0 && $qty > 0) ? (int)($row_total / ($lama_sewa * $qty)) : 0)
                    : (($qty > 0) ? (int)($row_total / $qty) : 0);

                // Insert to unified items array
                $db->table('ci_app_order_items')->insert([
                    'order_id'     => $orderId,
                    'product_id'   => $kode_laptop,
                    'product_name' => $nama_laptop,
                    'is_rental'    => $is_item_rental,
                    'quantity'     => $qty,
                    'unit_price'   => $unit_price,
                    'subtotal'     => $row_total
                ]);

                // Insert to ERP Invoice Items for compatibility with billing views
                $invoiceItemModel->insert([
                    'invoice_id'      => $invoiceId,
                    'project_id'      => 0, // Not project-based
                    'item_name'       => $nama_laptop . ($is_item_rental == 1 ? " (Sewa $lama_sewa Hari)" : " (Beli)"),
                    'item_qty'        => $qty,
                    'item_unit_price' => ($is_item_rental == 1) ? $unit_price * $lama_sewa : $unit_price,
                    'item_sub_total'  => $row_total,
                    'created_at'      => date('d-m-Y H:i:s')
                ]);
                
                // Insert to ci_rental_items specifically for rental tracking
                if ($is_item_rental == 1 && $rentalId && isset($rentalItemModel)) {
                    $rentalItemModel->insert([
                        'rental_id'  => $rentalId,
                        'product_id' => $kode_laptop,
                        'quantity'   => $qty,
                        'unit_price' => $unit_price, // Stores daily rate
                    ]);
                }
            }

            // 5. CREATE INVOICE
            $renterInfo = $UsersModel->find($post['customer_id']);
            $companyId  = $renterInfo['company_id'] ?? 2;

            $InvoicesModel->insert([
                'invoice_number'   => $order_number,
                'company_id'       => $companyId,
                'client_id'        => $post['customer_id'],
                'rental_id'        => $rentalId, // Bisa null untuk purchase
                'order_id'         => $orderId, // Link ke unified order
                'invoice_date'     => $post['invoice_date'],
                'invoice_due_date' => date('Y-m-d', strtotime($post['invoice_date'] . ' + ' . $lama_sewa . ' days')),
                'grand_total'      => $grand_total,
                'sub_total_amount' => $sub_total_price,
                'total_tax'        => $admin_fee,
                'status'           => ($payment_method == 'COD') ? 'paid' : 'unpaid',
                'created_at'       => date('Y-m-d H:i:s'),
            ]);

            // 5a. GENERATE FLIP PAYMENT IF TRANSFER
            $paymentUrl = null;
            if ($payment_method == 'transfer' && $grand_total >= 10000) {
                $flipService = new FlipService();
                $title = 'Pembayaran Pesanan #' . $order_number;
                $sender = [
                    'name'  => $post['nama_lengkap'] ?? $post['nama_perusahaan'] ?? $renterInfo['first_name'] ?? 'Penyewa',
                    'phone' => $post['whatsapp'] ?? $renterInfo['contact_number'] ?? ''
                ];
                $bill = $flipService->createBill($title, $grand_total, $sender);
                if ($bill && ($bill->link_url ?? $bill->payment_url ?? null)) {
                    $paymentUrl = $bill->link_url ?? $bill->payment_url;
                    if (!empty($paymentUrl) && !preg_match("~^(?:f|ht)tps?://~i", $paymentUrl)) {
                        $paymentUrl = "https://" . $paymentUrl;
                    }
                }
            }

            // 6. Push Notification to User
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $post['customer_id'])->get()->getResultArray();
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = $is_sale ? "Pesanan Pembelian Berhasil" : "Pesanan Rental Dibuat";
                $body = "Pesanan #{$order_number} telah berhasil diterbitkan.";
                self::send_push($fcmTokens, $title, $body, [
                    'type' => 'unified_order',
                    'order_id' => $orderId
                ]);
            }

            return $this->respond([
                'status' => true,
                'message' => 'Pesanan berhasil dibuat',
                'rental_id' => $rentalId,
                'order_id' => $orderId,
                'payment_url' => $paymentUrl
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function save_debt()
    {
        try {
            $db = \Config\Database::connect();
            $debtModel = new \App\Models\DebtModel();
            $installmentModel = new \App\Models\DebtInstallmentModel();
            $rentalModel = new \App\Models\RentalModel();

            $rental_id = $this->request->getPost('rental_id');
            $reason = $this->request->getPost('reason');
            $total_amount = $this->request->getPost('total_amount');
            $jumlah_cicilan = $this->request->getPost('jumlah_cicilan');
            $jatuh_tempo_tgl = $this->request->getPost('jatuh_tempo_tgl'); // 1-31
            $mulai_cicilan = $this->request->getPost('mulai_cicilan'); // date
            $keterangan = $this->request->getPost('keterangan');
            $created_by = $this->request->getPost('user_id');

            if (!$rental_id || !$total_amount || !$jumlah_cicilan) {
                return $this->respond(['status' => false, 'message' => 'Missing required fields'], 400);
            }

            $rental = $rentalModel->find($rental_id);
            if (!$rental) {
                return $this->respond(['status' => false, 'message' => 'Rental not found'], 404);
            }

            // check if debt already exists
            $existing = $debtModel->where('rental_id', $rental_id)->first();
            if ($existing) {
                return $this->respond(['status' => false, 'message' => 'Data hutang sudah ada untuk rental ini'], 400);
            }

            $debtData = [
                'rental_id'    => $rental_id,
                'company_id'   => $rental['company_id'] ?? 2,
                'total_amount' => (float)$total_amount,
                'paid_amount'  => 0,
                'reason'       => $reason,
                'keterangan'   => $keterangan,
                'status'       => 'aktif',
                'created_by'   => $created_by,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ];

            $debtId = $debtModel->insert($debtData);
            if (!$debtId) {
                return $this->respond(['status' => false, 'message' => 'Gagal membuat data hutang'], 500);
            }

            // Generate Schedule
            $installmentModel->generateSchedule(
                (int)$debtId,
                (float)$total_amount,
                (int)$jumlah_cicilan,
                $mulai_cicilan ?: date('Y-m-d'),
                (int)$jatuh_tempo_tgl ?: 1
            );

            return $this->respond(['status' => true, 'message' => 'Data hutang berhasil dibuat', 'debt_id' => $debtId]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function pay_installment()
    {
        try {
            $installmentModel = new \App\Models\DebtInstallmentModel();
            $debtModel = new \App\Models\DebtModel();

            $installment_id = $this->request->getPost('installment_id');
            $amount = $this->request->getPost('amount');
            $catatan = $this->request->getPost('catatan');
            $user_id = $this->request->getPost('user_id');

            if (!$installment_id || !$amount) {
                return $this->respond(['status' => false, 'message' => 'Missing required fields'], 400);
            }

            $proofFile = null;
            $file = $this->request->getFile('payment_proof');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $newName = $file->getRandomName();
                $file->move('uploads/finance/debt_proof/', $newName);
                $proofFile = $newName;
            }

            if (!$proofFile) {
                return $this->respond(['status' => false, 'message' => 'Bukti pembayaran wajib diunggah'], 400);
            }

            $result = $installmentModel->processPayment(
                (int)$installment_id,
                (float)$amount,
                (int)$user_id,
                $catatan ?: 'Pembayaran via Mobile',
                $proofFile
            );

            if (isset($result['error'])) {
                return $this->respond(['status' => false, 'message' => $result['error']], 400);
            }

            // Sync debt total
            $installment = $installmentModel->find($installment_id);
            $debtModel->syncPaidAmount($installment['debt_id']);

            return $this->respond(['status' => true, 'message' => 'Pembayaran berhasil dicatat', 'result' => $result]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete_debt()
    {
        try {
            $debt_id = $this->request->getPost('debt_id');
            if (!$debt_id) {
                return $this->respond(['status' => false, 'message' => 'Debt ID is required'], 400);
            }

            $debtModel = new \App\Models\DebtModel();
            $installmentModel = new \App\Models\DebtInstallmentModel();

            // Delete installments first (FK constraint safety)
            $installmentModel->where('debt_id', $debt_id)->delete();

            // Delete debt
            $debtModel->delete($debt_id);

            return $this->respond(['status' => true, 'message' => 'Hutang berhasil dihapus']);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function extend_rental()
    {
        try {
            $db = \Config\Database::connect();
            $rentalModel = new \App\Models\RentalModel();
            $rentalItemModel = new \App\Models\RentalItemModel();
            $invoicesModel = new \App\Models\InvoicesModel();
            $usersModel = new \App\Models\UsersModel();

            $original_id = $this->request->getPost('rental_id');
            $extend_days = (int)$this->request->getPost('lama_sewa');
            $jaminan_ids = json_decode($this->request->getPost('jaminan_ids') ?? '[]', true);
            $notes = $this->request->getPost('notes');
            $discount_code = trim($this->request->getPost('kode_diskon') ?? $this->request->getPost('discount_code') ?? '');

            if (!$original_id || $extend_days <= 0) {
                return $this->respond(['status' => false, 'message' => 'Invalid parameters'], 400);
            }

            // 1. Fetch Original Rental
            $original = $rentalModel->find($original_id);
            if (!$original) {
                return $this->respond(['status' => false, 'message' => 'Original rental not found'], 404);
            }

            // 2. Generate New Invoice Number
            helper('invoice');
            do {
                $newInvoiceNumber = generate_random_transaction_id();
                $exists = $rentalModel->where('invoice_number', $newInvoiceNumber)->first();
            } while ($exists);

            // 3. Calculate New Dates
            // Default to start from current due date if in future, else from today
            $current_due_date = new \DateTime($original['invoice_due_date']);
            $today = new \DateTime();

            $startDate = ($current_due_date > $today) ? $current_due_date : $today;
            $invoiceDate = $startDate->format('Y-m-d');
            $invoiceDueDate = date('Y-m-d', strtotime($invoiceDate . ' + ' . $extend_days . ' days'));

            // 4. Calculate Price from ci_laptop_prices
            $hargaPerHari = 0;
            $priceRow = $db->table('ci_laptop_prices')
                ->where('min_qty <=', $extend_days)
                ->groupStart()->where('max_qty >=', $extend_days)->orWhere('max_qty IS NULL')->groupEnd()
                ->orderBy('min_qty', 'DESC')
                ->get(1)->getRow();

            if ($priceRow) {
                $hargaPerHari = (int)$priceRow->price_per_unit;
            } else {
                $hargaPerHari = (int)($original['harga_harian'] ?? 0);
            }

            $qty = (int)($original['total_laptop'] ?? 1);
            $subtotalPrice = $hargaPerHari * $extend_days * $qty;
            $discountAmount = 0;

            if (!empty($discount_code)) {
                $discData = $db->table('ci_rental_discounts')
                    ->where('LOWER(name)', strtolower($discount_code))
                    ->where('status', 'aktif')
                    ->groupStart()
                        ->where('expired_date IS NULL')
                        ->orWhere('expired_date', '0000-00-00')
                        ->orWhere('expired_date', '')
                        ->orWhere('expired_date >=', date('Y-m-d'))
                    ->groupEnd()
                    ->get()->getRowArray();

                if ($discData) {
                    $minSewa = (float)($discData['min_sewa'] ?? 0);
                    $meetsMin = ($minSewa <= 0);
                    if ($minSewa > 0) {
                        if ($minSewa > 100) {
                            $meetsMin = ($subtotalPrice >= $minSewa);
                        } else {
                            $meetsMin = ($extend_days >= $minSewa || $subtotalPrice >= $minSewa);
                        }
                    }

                    if ($meetsMin) {
                        if ($discData['type'] === 'persen') {
                            $discountAmount = $subtotalPrice * ((float)$discData['value'] / 100);
                            $maxDisc = (float)($discData['max_diskon'] ?? 0);
                            if ($maxDisc > 0 && $discountAmount > $maxDisc) {
                                $discountAmount = $maxDisc;
                            }
                        } else {
                            $discountAmount = (float)$discData['value'];
                        }
                        if ($discountAmount > $subtotalPrice) {
                            $discountAmount = $subtotalPrice;
                        }
                    }
                }
            }

            $totalPrice = max(0, $subtotalPrice - $discountAmount);

            // 5. Prepare New Rental Data (Copy from Original)
            $newRentalData = $original;
            unset($newRentalData['rental_id']);

            $newRentalData['invoice_number'] = $newInvoiceNumber;
            $newRentalData['invoice_date'] = $invoiceDate;
            $newRentalData['invoice_due_date'] = $invoiceDueDate;
            $newRentalData['lama_sewa'] = $extend_days;
            $newRentalData['harga_harian'] = $hargaPerHari;
            $newRentalData['jaminan_tambahan'] = json_encode($jaminan_ids);
            $newRentalData['notes'] = $notes ?: ($original['notes'] . " (Extension of " . $original['invoice_number'] . ")");
            $newRentalData['status'] = 'new';
            $newRentalData['status_pembayaran'] = 'belum';
            $newRentalData['created_at'] = date('Y-m-d H:i:s');
            $newRentalData['updated_at'] = date('Y-m-d H:i:s');

            // Handle Guarantee Files
            for ($i = 1; $i <= 3; $i++) {
                $file = $this->request->getFile("file_jaminan_$i");
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $newName = $file->getRandomName();
                    $file->move(FCPATH . 'uploads/guaranty', $newName);
                    $newRentalData["foto_jaminan$i"] = $newName;
                } else {
                    // Optional: decide if we want to copy old files or leave blank
                    // Since it's a new extension period, we usually want new uploads
                    // $newRentalData["foto_jaminan$i"] = null; 
                }
            }

            // 6. Save New Rental
            $newId = $rentalModel->insert($newRentalData, true);
            if (!$newId) {
                return $this->respond(['status' => false, 'message' => 'Failed to create extension record'], 500);
            }

            // SINKRONISASI GDRIVE
            $this->syncRentalFilesToGDrive($newId, $newRentalData);

            // 7. Save Rental Item
            $rentalItemModel->insert([
                'rental_id' => $newId,
                'product_id' => $original['laptop_id'],
                'quantity' => $qty,
                'unit_price' => $hargaPerHari,
                'total_price' => $totalPrice
            ]);

            // 8. Save Invoice
            $renterInfo = $usersModel->find($original['renter_id']);
            $companyId = $renterInfo['company_id'] ?? 2;

            $invoicesModel->insert([
                'invoice_number' => $newInvoiceNumber,
                'company_id' => $companyId,
                'client_id' => $original['renter_id'],
                'rental_id' => $newId,
                'invoice_date' => $invoiceDate,
                'invoice_due_date' => $invoiceDueDate,
                'grand_total' => $totalPrice,
                'sub_total_amount' => $subtotalPrice,
                'discount_amount' => $discountAmount,
                'discount_name' => $discount_code,
                'status' => 0, // Unpaid
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            return $this->respond([
                'status' => true,
                'message' => 'Perpanjangan sewa berhasil diajukan',
                'rental_id' => $newId,
                'invoice_number' => $newInvoiceNumber
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function display_gdrive_file($fileId)
    {
        if (!$fileId) {
            return $this->response->setStatusCode(404);
        }

        try {
            helper('gdrive_helper');
            $service = gdrive_init();
            if (!$service) {
                return $this->response->setStatusCode(500);
            }

            // Get file metadata for mimeType
            $file = $service->files->get($fileId, [
                'fields'            => 'mimeType, name',
                'supportsAllDrives' => true,
            ]);

            // Get file content (media)
            $response = $service->files->get($fileId, [
                'alt'               => 'media',
                'supportsAllDrives' => true,
            ]);

            // Robust stream handling
            if ($response instanceof \Psr\Http\Message\ResponseInterface) {
                $content = $response->getBody()->getContents();
            } else {
                $content = (string)$response;
            }

            if (empty($content)) {
                return $this->response->setStatusCode(404);
            }

            $mimeType = $file->mimeType ?? 'image/jpeg';
            if (empty($mimeType) || $mimeType === 'application/octet-stream') {
                // Try to guess from file name
                $ext = pathinfo($file->name, PATHINFO_EXTENSION);
                if (in_array(strtolower($ext), ['jpg', 'jpeg'])) $mimeType = 'image/jpeg';
                else if (strtolower($ext) === 'png') $mimeType = 'image/png';
                else if (strtolower($ext) === 'pdf') $mimeType = 'application/pdf';
            }

            return $this->response
                ->setHeader('Content-Type', $mimeType)
                ->setHeader('Cache-Control', 'max-age=3600, public')
                ->setBody($content);
        } catch (\Throwable $e) {
            log_message('error', "[GDrive-Proxy] Error fetching $fileId: " . $e->getMessage());
            return $this->response->setStatusCode(404);
        }
    }


    private function syncRentalFilesToGDrive($rentalId, $data = [])
    {
        set_time_limit(0);
        try {
            helper('gdrive_helper');
            $rentalModel = new \App\Models\RentalModel();
            $rental = $rentalModel->find($rentalId);
            if (!$rental) return;

            $folderName = $rental['invoice_number'];
            $folderId = $rental['gdrive_folder_id'] ?: gdrive_get_or_create_folder($folderName);

            if (!$folderId) {
                log_message('error', "[GDrive-Mobile] Gagal mendapatkan folder ID untuk rental_id=$rentalId");
                return;
            }

            $gdriveUpdate = ['gdrive_folder_id' => $folderId];
            $basePath = FCPATH . 'uploads/rentals/';

            // Pemetaan Internal/DB Column => Suffix GDrive
            $columnMap = [
                'file_ktp'      => 'ktp',
                'file_npwp'     => 'npwp',
                'file_po'       => 'po',
                'domisili'      => 'domisili',
                'foto_jaminan1' => 'jaminan1',
                'foto_jaminan2' => 'jaminan2',
                'foto_jaminan3' => 'jaminan3',
            ];

            // Mapping dari key POST/UpdateData (jika berbeda dari nama kolom DB)
            $aliasMap = [
                'file_jaminan_1'           => 'foto_jaminan1',
                'file_jaminan_2'           => 'foto_jaminan2',
                'file_jaminan_3'           => 'foto_jaminan3',
                'file_domisili_perusahaan' => 'domisili',
            ];

            foreach ($columnMap as $col => $suffix) {
                $gdriveCol = 'gdrive_' . $suffix . '_id';

                // Cari nama file (bisa dari $data atau dari record $rental di DB)
                $fileName = $rental[$col] ?? '';

                // [KHUSUS KTP] Jika tipe sewa perusahaan, gunakan file_ktp_pimpinan
                if ($suffix === 'ktp' && ($rental['jenis_sewa'] ?? '') === 'perusahaan') {
                    $fileName = $rental['file_ktp_pimpinan'] ?? '';
                    if (isset($data['file_ktp_pimpinan']) && is_string($data['file_ktp_pimpinan'])) {
                        $fileName = $data['file_ktp_pimpinan'];
                    }
                }

                if (isset($data[$col]) && is_string($data[$col])) {
                    $fileName = $data[$col];
                }
                // Cek alias (misal file_jaminan_1 dari POST)
                else {
                    $aliasKey = array_search($col, $aliasMap);
                    if ($aliasKey !== false && isset($data[$aliasKey]) && is_string($data[$aliasKey])) {
                        $fileName = $data[$aliasKey];
                    }
                }

                if (empty($fileName)) continue;

                // Jika file ini SUDAH punya GDrive ID, dan kita TIDAK sedang melakukan update (fileName sama), skip
                if (!empty($rental[$gdriveCol]) && $rental[$col] === $fileName) {
                    continue;
                }

                // Hapus file lama di GDrive jika ada dan kita mengganti file
                if (!empty($rental[$gdriveCol]) && $rental[$col] !== $fileName) {
                    gdrive_delete_file($rental[$gdriveCol]);
                }

                // Tentukan path
                $filePath = $basePath . $fileName;
                if (!file_exists($filePath)) {
                    $altPath = FCPATH . 'uploads/guaranty/' . $fileName;
                    if (file_exists($altPath)) $filePath = $altPath;
                }

                if (!file_exists($filePath)) continue;

                // Upload
                $remoteName = strtoupper($suffix) . ' - ' . $folderName . '.' . pathinfo($fileName, PATHINFO_EXTENSION);
                $newId = gdrive_upload_file($filePath, $remoteName, $folderId);

                if ($newId) {
                    $gdriveUpdate[$gdriveCol] = $newId;
                    log_message('info', "[GDrive-Mobile] Sukses sinkronisasi $suffix untuk rental_id=$rentalId");
                }
            }

            if (count($gdriveUpdate) > 1) {
                $rentalModel->update($rentalId, $gdriveUpdate);
            }
        } catch (\Throwable $e) {
            log_message('error', "[GDrive-Mobile] Error: " . $e->getMessage());
        }
    }

    // ── Helpdesk Methods ──────────────────────────────────────────


    public function update_rental_barcode()
    {
        try {
            $rental_id = $this->request->getPost('rental_id');
            $barcode = $this->request->getPost('barcode');

            if (!$rental_id || !$barcode) {
                return $this->respond(['status' => false, 'message' => 'Missing rental_id or barcode'], 400);
            }

            $db = \Config\Database::connect();
            
            // 1. Verify if barcode is valid
            $unit = $db->table('ci_laptop_units u')
                ->select('u.barcode, p.kode_laptop')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.barcode', $barcode)
                ->get()->getRowArray();

            if (!$unit) {
                return $this->respond(['status' => false, 'message' => 'Barcode laptop tidak terdaftar di sistem.']);
            }

            // Validasi unit: tolak unit yang sedang disewa atau berstatus rusak (#5993)
            $availability = RentalUnitValidator::validateBarcode((string) $barcode, (int) $rental_id, $db);
            if (!$availability['ok']) {
                return $this->respond([
                    'status'  => false,
                    'code'    => $availability['code'],
                    'message' => $availability['message'],
                ], 409);
            }

            // Get old barcode first
            $oldRental = $db->table('ci_rentals')->where('rental_id', $rental_id)->get()->getRowArray();
            $oldBarcode = $oldRental['barcode'] ?? null;

            // 2. Update rental table: barcode and laptop_id (matching the barcode's product)
            $updateData = [
                'barcode' => $unit['barcode'],
                'laptop_id' => $unit['kode_laptop'],
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $updated = $db->table('ci_rentals')->where('rental_id', $rental_id)->update($updateData);

            if ($updated) {
                // Sync laptop unit status
                $this->syncLaptopUnitStatus($rental_id, $oldBarcode);

                return $this->respond([
                    'status' => true,
                    'message' => 'Barcode laptop berhasil dipasang.',
                    'data' => [
                        'barcode' => $unit['barcode'],
                        'kode_laptop' => $unit['kode_laptop']
                    ]
                ]);
            } else {
                return $this->respond(['status' => false, 'message' => 'Gagal memperbarui barcode rental.'], 500);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_laptop_unit_by_barcode()
    {
        try {
            $barcode = $this->request->getVar('barcode');
            if (!$barcode) {
                return $this->respond(['status' => false, 'message' => 'Missing barcode'], 400);
            }

            $db = \Config\Database::connect();
            $unit = $db->table('ci_laptop_units u')
                ->select('u.barcode, u.serial_number, u.kondisi, u.status, p.nama_laptop, p.kode_laptop')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.barcode', $barcode)
                ->get()->getRowArray();

            if ($unit) {
                return $this->respond(['status' => true, 'data' => $unit]);
            } else {
                return $this->respond(['status' => false, 'message' => 'Laptop tidak ditemukan']);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_active_rental_by_barcode()
    {
        try {
            $barcode = $this->request->getVar('barcode');
            if (!$barcode) {
                return $this->respond(['status' => false, 'message' => 'Missing barcode'], 400);
            }

            $barcode = trim($barcode);
            $db = \Config\Database::connect();
            
            // Pastikan kolom potong_deposit_ongkir ada di ci_rentals
            try {
                $colCheckPotong = $db->query("SHOW COLUMNS FROM ci_rentals LIKE 'potong_deposit_ongkir'")->getRow();
                if (!$colCheckPotong) {
                    $db->query("ALTER TABLE ci_rentals ADD COLUMN potong_deposit_ongkir TINYINT(1) DEFAULT 0 AFTER jumlah_deposit");
                }
            } catch (\Throwable $e) {}

            // 1. Fetch laptop unit info
            $unitQuery = $db->table('ci_laptop_units u')
                ->select('u.barcode, u.serial_number, u.kondisi, u.status, p.nama_laptop, p.kode_laptop')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.barcode', $barcode)
                ->get();
            $unit = $unitQuery ? $unitQuery->getRowArray() : null;

            if (!$unit) {
                // Fallback: cek apakah ada data rental dengan barcode ini
                $rentalCheckQ = $db->table('ci_rentals')
                    ->groupStart()
                        ->where('barcode', $barcode)
                        ->orWhere("FIND_IN_SET(" . $db->escape($barcode) . ", REPLACE(barcode, ' ', '')) > 0")
                    ->groupEnd()
                    ->orderBy('rental_id', 'DESC')
                    ->get();
                $rentalCheck = $rentalCheckQ ? $rentalCheckQ->getRowArray() : null;

                if ($rentalCheck) {
                    $unit = [
                        'id'          => 0,
                        'barcode'     => $barcode,
                        'nama_laptop' => $rentalCheck['laptop_id'] ?? 'Unit Rental',
                        'brand'       => '',
                        'model'       => '',
                        'spesifikasi' => '',
                        'status'      => 'Disewa',
                        'kondisi'     => 'Bagus',
                    ];
                } else {
                    return $this->respond(['status' => false, 'message' => 'Laptop unit tidak ditemukan'], 404);
                }
            }

            // 2. Fetch active rental info for this barcode
            // Status aktif/berjalan di ci_rentals: new, confirmed, aktif, active, pengembalian, pending, masalah, problem
            $activeStatuses = ['new', 'confirmed', 'aktif', 'active', 'pengembalian', 'pending', 'masalah', 'problem'];

            $activeRentalQuery = $db->table('ci_rentals r')
                ->select('r.rental_id, r.invoice_number, r.status as rental_status, r.jenis_sewa, r.nama_pribadi, r.nama_perusahaan, r.whatsapp, r.lokasi, r.tanggal_kirim, r.tipe_pengiriman, r.jumlah_deposit, r.potong_deposit_ongkir, u.first_name, u.last_name, u.contact_number')
                ->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left')
                ->groupStart()
                    ->where('r.barcode', $barcode)
                    ->orWhere("FIND_IN_SET(" . $db->escape($barcode) . ", REPLACE(r.barcode, ' ', '')) > 0")
                ->groupEnd()
                ->whereIn('r.status', $activeStatuses)
                ->orderBy('r.rental_id', 'DESC')
                ->get();
            $activeRental = $activeRentalQuery ? $activeRentalQuery->getRowArray() : null;

            // Fallback: Jika tidak ditemukan dengan activeStatuses, ambil rental terakhir untuk barcode ini
            if (!$activeRental) {
                $fallbackQuery = $db->table('ci_rentals r')
                    ->select('r.rental_id, r.invoice_number, r.status as rental_status, r.jenis_sewa, r.nama_pribadi, r.nama_perusahaan, r.whatsapp, r.lokasi, r.tanggal_kirim, r.tipe_pengiriman, r.jumlah_deposit, r.potong_deposit_ongkir, u.first_name, u.last_name, u.contact_number')
                    ->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left')
                    ->groupStart()
                        ->where('r.barcode', $barcode)
                        ->orWhere("FIND_IN_SET(" . $db->escape($barcode) . ", REPLACE(r.barcode, ' ', '')) > 0")
                    ->groupEnd()
                    ->orderBy('r.rental_id', 'DESC')
                    ->get();
                $activeRental = $fallbackQuery ? $fallbackQuery->getRowArray() : null;

                // Jika benar-benar tidak ada riwayat rental sama sekali namun unit berstatus 'Disewa'
                if (!$activeRental && (strcasecmp($unit['status'] ?? '', 'Disewa') === 0)) {
                    $activeRental = [
                        'rental_id'             => null,
                        'invoice_number'        => '-',
                        'rental_status'         => 'Disewa',
                        'jenis_sewa'            => 'pribadi',
                        'nama_pribadi'          => 'Unit Tercatat Disewa',
                        'contact_number'        => '-',
                        'whatsapp'              => '-',
                        'lokasi'                => '-',
                        'tanggal_kirim'         => null,
                        'tipe_pengiriman'       => '-',
                        'jumlah_deposit'        => 0,
                        'potong_deposit_ongkir' => 0,
                    ];
                }
            }

            if ($activeRental) {
                $renterName = '';
                if (($activeRental['jenis_sewa'] ?? '') === 'pribadi') {
                    $renterName = !empty($activeRental['nama_pribadi']) ? $activeRental['nama_pribadi'] : trim(($activeRental['first_name'] ?? '') . ' ' . ($activeRental['last_name'] ?? ''));
                } else {
                    $renterName = !empty($activeRental['nama_perusahaan']) ? $activeRental['nama_perusahaan'] : trim(($activeRental['first_name'] ?? '') . ' ' . ($activeRental['last_name'] ?? ''));
                }
                if (empty($renterName)) {
                    $renterName = !empty($activeRental['rental_id']) ? ('Penyewa #' . $activeRental['rental_id']) : 'Unit Tercatat Disewa';
                }
                
                $unit['active_rental'] = [
                    'rental_id'             => !empty($activeRental['rental_id']) ? (int)$activeRental['rental_id'] : null,
                    'invoice_number'        => $activeRental['invoice_number'] ?? '-',
                    'rental_status'         => $activeRental['rental_status'] ?? '-',
                    'renter_name'           => $renterName,
                    'contact_number'        => !empty($activeRental['contact_number']) ? $activeRental['contact_number'] : ($activeRental['whatsapp'] ?? '-'),
                    'whatsapp'              => $activeRental['whatsapp'] ?? '-',
                    'lokasi'                => $activeRental['lokasi'] ?? '-',
                    'tanggal_kirim'         => $activeRental['tanggal_kirim'] ?? null,
                    'tipe_pengiriman'       => $activeRental['tipe_pengiriman'] ?? '-',
                    'jumlah_deposit'        => (int)($activeRental['jumlah_deposit'] ?? 0),
                    'potong_deposit_ongkir' => (int)($activeRental['potong_deposit_ongkir'] ?? 0),
                ];
            } else {
                $unit['active_rental'] = null;
            }

            return $this->respond(['status' => true, 'data' => $unit]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    // ══════════════════════════════════════════════════════════════════════════
    // PAGAR "SATU INVOICE, SATU SCAN" (KIRIM & TERIMA) — 14 Okt 2026
    //
    // Satu invoice/rental hanya boleh di-scan SEKALI untuk kirim dan SEKALI untuk
    // terima. Bukti "sudah pernah" dibaca dari kolom/tabel yang SUDAH ADA:
    //   kirim  : ci_rentals.status='confirmed', foto_kirim/video_kirim, atau
    //            ci_kurir_delivery_logs.tipe_aktivitas='pengantaran'
    //   terima : ci_rentals.status='completed', foto_pengembalian/video_pengembalian,
    //            atau ci_kurir_delivery_logs.tipe_aktivitas='penjemputan'
    // (Tidak ada kolom penanda baru. Tanggal kirim TERISI saat rental dibuat,
    //  jadi tanggal_kirim TIDAK dipakai sebagai penanda.)
    //
    // Kelas keputusannya: App\Libraries\SerahTerimaScanGuard (murni, bisa diuji).
    // ══════════════════════════════════════════════════════════════════════════

    /** Riwayat serah terima terakhir untuk rental ini (bila tabelnya ada). */
    private function logSerahTerima($db, int $rentalId, string $jenis): ?array
    {
        try {
            return $db->table('ci_kurir_delivery_logs')
                ->where('rental_id', $rentalId)
                ->where('tipe_aktivitas', $jenis === 'kirim' ? 'pengantaran' : 'penjemputan')
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Nama petugas/kurir untuk pesan galat (null bila tidak terbaca). */
    private function namaPetugas($db, int $userId): ?string
    {
        if ($userId <= 0) {
            return null;
        }
        try {
            $u = $db->table('ci_erp_users')
                ->select('first_name, last_name')
                ->where('user_id', $userId)
                ->get()->getRowArray();
            if ($u) {
                $nama = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));

                return $nama !== '' ? $nama : null;
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    /** Alasan "sudah pernah discan" (null = boleh lanjut). */
    private function alasanScanGanda($db, array $rental, string $jenis): ?array
    {
        $log = $this->logSerahTerima($db, (int)$rental['rental_id'], $jenis);
        $kurirId = (int)($log['kurir_id'] ?? ($jenis === 'kirim'
            ? ($rental['kurir_id'] ?? 0)
            : ($rental['kurir_jemput_id'] ?? 0)));
        $nama = $this->namaPetugas($db, $kurirId);

        return $jenis === 'kirim'
            ? SerahTerimaScanGuard::alasanSudahKirim($rental, $log, $nama)
            : SerahTerimaScanGuard::alasanSudahTerima($rental, $log, $nama);
    }

    /** Catat percobaan scan ganda yang ditolak (jejak audit; tidak menggagalkan balasan). */
    private function catatScanGandaDitolak(array $rental, string $jenis, array $hasil): void
    {
        try {
            helper(['activity_log']);
            if (function_exists('log_user_action')) {
                log_user_action(
                    'Scan Ganda Ditolak',
                    'ci_rentals',
                    $rental['rental_id'] ?? null,
                    'Percobaan scan ke-2 untuk ' . $jenis . ' invoice ' . ($rental['invoice_number'] ?? '-') . ' ditolak: ' . ($hasil['pesan'] ?? '')
                );
            }
        } catch (\Throwable $e) {
        }
    }

    /** Balasan 409 yang jelas: sudah pernah discan, kapan, oleh siapa, buktinya apa. */
    private function balasScanGanda(array $hasil, array $rental)
    {
        return $this->respond([
            'status'         => false,
            'code'           => $hasil['kode'],
            'sudah_discan'   => true,
            'scan'           => $hasil['scan'],
            'rental_id'      => (int)($rental['rental_id'] ?? 0),
            'invoice_number' => $rental['invoice_number'] ?? null,
            'oleh'           => $hasil['oleh'],
            'scan_terakhir'  => $hasil['tanggal'],
            'bukti'          => $hasil['bukti'],
            'message'        => $hasil['pesan'],
        ], 409);
    }

    public function receive_rental_laptop()
    {
        try {
            $barcode = $this->request->getPost('barcode');
            $rental_id = $this->request->getPost('rental_id');
            $kondisi = $this->request->getPost('kondisi'); // optional
            $photo_count = (int)($this->request->getPost('photo_count') ?? 0);
            $notes = trim((string)($this->request->getPost('notes') ?: $this->request->getPost('catatan') ?: ''));

            if (!$barcode && !$rental_id) {
                return $this->respond(['status' => false, 'message' => 'Barcode atau Rental ID wajib diisi.'], 400);
            }

            $barcode = trim((string)$barcode);
            $db = \Config\Database::connect();

            $this->ensureKurirLogTable($db);

            // Pastikan kolom potong_deposit_ongkir tersedia di ci_rentals
            try {
                $colCheckPotong = $db->query("SHOW COLUMNS FROM ci_rentals LIKE 'potong_deposit_ongkir'")->getRow();
                if (!$colCheckPotong) {
                    $db->query("ALTER TABLE ci_rentals ADD COLUMN potong_deposit_ongkir TINYINT(1) DEFAULT 0 AFTER jumlah_deposit");
                }
            } catch (\Throwable $e) {}

            $db->transStart();

            // 1. Identify the rental record
            $rental = null;
            if (!empty($rental_id)) {
                $rental = $db->table('ci_rentals')
                    ->where('rental_id', $rental_id)
                    ->get()->getRowArray();
            }

            $activeStatuses = ['new', 'confirmed', 'aktif', 'active', 'pengembalian', 'pending', 'masalah', 'problem'];

            if (!$rental && !empty($barcode)) {
                // Find latest active rental
                $rental = $db->table('ci_rentals')
                    ->groupStart()
                        ->where('barcode', $barcode)
                        ->orWhere("FIND_IN_SET(" . $db->escape($barcode) . ", REPLACE(barcode, ' ', '')) > 0")
                    ->groupEnd()
                    ->whereIn('status', $activeStatuses)
                    ->orderBy('rental_id', 'DESC')
                    ->get()->getRowArray();
            }

            // Fallback: If still not found, check latest rental regardless of status
            if (!$rental && !empty($barcode)) {
                $rental = $db->table('ci_rentals')
                    ->groupStart()
                        ->where('barcode', $barcode)
                        ->orWhere("FIND_IN_SET(" . $db->escape($barcode) . ", REPLACE(barcode, ' ', '')) > 0")
                    ->groupEnd()
                    ->orderBy('rental_id', 'DESC')
                    ->get()->getRowArray();
            }

            if (empty($barcode) && $rental && !empty($rental['barcode'])) {
                $barcode = trim($rental['barcode']);
            }

            // 2. Verify laptop unit exists (if barcode available)
            $unit = null;
            if (!empty($barcode)) {
                $unit = $db->table('ci_laptop_units')
                    ->where('barcode', $barcode)
                    ->orWhere('TRIM(barcode)', $barcode)
                    ->get()->getRowArray();
            }

            if (!$unit && !$rental) {
                return $this->respond(['status' => false, 'message' => 'Laptop unit atau data rental tidak ditemukan.'], 404);
            }

            // ── PAGAR TERIMA: satu invoice hanya boleh di-scan SEKALI untuk terima ──
            if ($rental) {
                $sudahTerima = $this->alasanScanGanda($db, $rental, 'terima');
                if ($sudahTerima !== null) {
                    $db->transRollback();
                    $this->catatScanGandaDitolak($rental, 'terima', $sudahTerima);

                    return $this->balasScanGanda($sudahTerima, $rental);
                }
            }

            // 3. Handle photo uploads (photo_0, photo_1, ...)
            $savedPhotos = [];
            $uploadDir = ROOTPATH . 'public/uploads/penyewa/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $safeBarcode = !empty($barcode) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', $barcode) : ('rental_' . ($rental['rental_id'] ?? '0'));
            for ($i = 0; $i < $photo_count && $i < 5; $i++) {
                $photoFile = $this->request->getFile('photo_' . $i);
                if ($photoFile && $photoFile->isValid() && !$photoFile->hasMoved()) {
                    $ext = $photoFile->getClientExtension() ?: 'jpg';
                    $newName = 'terima_' . $safeBarcode . '_p' . $i . '_' . time() . '.' . $ext;
                    $photoFile->move($uploadDir, $newName);
                    $savedPhotos[] = 'uploads/penyewa/' . $newName;
                }
            }

            // 4. Handle video upload (optional)
            $savedVideo = null;
            $videoFile = $this->request->getFile('video_file');
            if ($videoFile && $videoFile->isValid() && !$videoFile->hasMoved()) {
                $videoDir = ROOTPATH . 'public/uploads/penyewa/videos/';
                if (!is_dir($videoDir)) {
                    mkdir($videoDir, 0755, true);
                }
                $ext = $videoFile->getClientExtension() ?: 'mp4';
                $newVideoName = 'terima_' . $safeBarcode . '_vid_' . time() . '.' . $ext;
                $videoFile->move($videoDir, $newVideoName);
                $savedVideo = 'uploads/penyewa/videos/' . $newVideoName;
            }

            // 5. Courier assignment & shipping fee rule
            $kurirId = (int)($this->request->getPost('kurir_id') ?: $this->request->getPost('user_id') ?: 0);
            if (!$kurirId) {
                $kurirId = (int)(session('user_id') ?: session('staff_id') ?: 0);
            }
            if (!$kurirId && !empty($rental['kurir_jemput_id'])) {
                $kurirId = (int)$rental['kurir_jemput_id'];
            }
            if (!$kurirId && !empty($rental['kurir_id'])) {
                $kurirId = (int)$rental['kurir_id'];
            }

            // Aturan Ongkir & Potong Deposit:
            // - Kurir jemput mendapat ongkos kirim Rp 25.000 ke delivery logs.
            // - Jika penyewa hanya memilih ongkos kirim saja (bukan antar & jemput),
            //   maka Rp 25.000 nya dipotong dari deposit penyewa.
            $tipePengiriman = strtolower(trim((string)($rental['tipe_pengiriman'] ?? '')));
            $isPickupPrepaid = (strpos($tipePengiriman, 'jemput') !== false);
            $potongDepositAmount = 0;
            $depositNote = '';

            $rentalUpdate = [
                'status'     => 'completed',
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            if (!empty($savedPhotos)) {
                $rentalUpdate['foto_pengembalian'] = json_encode($savedPhotos);
                $rentalUpdate['foto_pengembalian_client'] = basename($savedPhotos[0]);
            }
            if (!empty($savedVideo)) {
                $rentalUpdate['video_pengembalian'] = $savedVideo;
            }
            if ($kurirId > 0) {
                $rentalUpdate['kurir_jemput_id'] = $kurirId;
                $rentalUpdate['tanggal_jemput']  = date('Y-m-d');
            }

            if ($rental && !$isPickupPrepaid && empty($rental['potong_deposit_ongkir'])) {
                $currentDeposit = (int)($rental['jumlah_deposit'] ?? 0);
                $potongDepositAmount = 25000;
                $newDeposit = max(0, $currentDeposit - $potongDepositAmount);

                $rentalUpdate['jumlah_deposit'] = $newDeposit;
                $rentalUpdate['potong_deposit_ongkir'] = 1;

                $depositNote = '[Auto Potong Deposit ' . date('d/m/Y H:i') . '] Dipotong ongkir penjemputan kurir Rp 25.000 karena opsi pengiriman hanya antar saja (Deposit Rp ' . number_format($currentDeposit, 0, ',', '.') . ' -> Rp ' . number_format($newDeposit, 0, ',', '.') . ').';
            }

            $noteLines = [];
            $existingNotes = trim($rental['notes'] ?? '');
            if (!empty($existingNotes)) $noteLines[] = $existingNotes;
            if (!empty($notes)) $noteLines[] = '[Pengembalian ' . date('d/m/Y H:i') . '] ' . $notes;
            if (!empty($depositNote)) $noteLines[] = $depositNote;

            if (!empty($noteLines)) {
                $rentalUpdate['notes'] = implode("\n", $noteLines);
            }

            if ($rental) {
                // Klaim ATOMIK: hanya satu permintaan yang boleh menutup rental ini.
                // Kalau rental sudah ter-claim (klik/scan dobel dalam waktu sangat
                // dekat), 0 baris terpengaruh -> tolak, jangan buat catatan ganda.
                $db->table('ci_rentals')
                    ->where('rental_id', $rental['rental_id'])
                    ->where('status !=', 'completed')
                    ->where('foto_pengembalian IS NULL', null, false)
                    ->where('video_pengembalian IS NULL', null, false)
                    ->update($rentalUpdate);

                if ($db->affectedRows() === 0) {
                    $db->transRollback();
                    $hasilGanda = SerahTerimaScanGuard::alasanSudahTerima($rental) ?? [
                        'kode'    => 'SUDAH_DISCAN_TERIMA',
                        'scan'    => 'terima',
                        'oleh'    => null,
                        'tanggal' => null,
                        'bukti'   => 'permintaan dobel terdeteksi hampir bersamaan',
                    ];
                    $hasilGanda['pesan'] = SerahTerimaScanGuard::susunPesan(
                        SerahTerimaScanGuard::LABEL_TERIMA,
                        (string)($rental['invoice_number'] ?? ('rental #' . $rental['rental_id'])),
                        $hasilGanda['tanggal'] ?? null,
                        $hasilGanda['oleh'] ?? null,
                        (string)($hasilGanda['bukti'] ?? '')
                    );
                    $this->catatScanGandaDitolak($rental, 'terima (dobel hampir bersamaan)', $hasilGanda);

                    return $this->balasScanGanda($hasilGanda, $rental);
                }

                // 5b. Catat log penjemputan kurir senilai Rp 25.000
                if ($kurirId > 0) {
                    $checkLog = $db->table('ci_kurir_delivery_logs')
                        ->where('rental_id', $rental['rental_id'])
                        ->where('tipe_aktivitas', 'penjemputan')
                        ->get()->getRowArray();

                    if ($checkLog) {
                        $db->table('ci_kurir_delivery_logs')
                            ->where('id', $checkLog['id'])
                            ->update([
                                'kurir_id' => $kurirId,
                                'barcode'  => $barcode ?: ($checkLog['barcode'] ?? null),
                                'tanggal'  => date('Y-m-d'),
                                'ongkir'   => 25000,
                            ]);
                    } else {
                        $db->table('ci_kurir_delivery_logs')->insert([
                            'rental_id'      => $rental['rental_id'],
                            'kurir_id'       => $kurirId,
                            'tipe_aktivitas' => 'penjemputan',
                            'ongkir'         => 25000,
                            'barcode'        => $barcode ?: ($rental['barcode'] ?? null),
                            'tanggal'        => date('Y-m-d'),
                            'created_at'     => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            // 6. Update laptop unit status to Tersedia (Ready) and optionally condition
            if ($unit) {
                $unitUpdate = [
                    'status'     => 'Tersedia',
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($kondisi) {
                    $unitUpdate['kondisi'] = $kondisi;
                }
                $db->table('ci_laptop_units')
                    ->where('id', $unit['id'])
                    ->update($unitUpdate);
            } elseif (!empty($barcode)) {
                $unitUpdate = [
                    'status'     => 'Tersedia',
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($kondisi) {
                    $unitUpdate['kondisi'] = $kondisi;
                }
                $db->table('ci_laptop_units')
                    ->where('barcode', $barcode)
                    ->update($unitUpdate);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                $dbErr = $db->error();
                $errTxt = !empty($dbErr['message']) ? $dbErr['message'] : 'Gagal memproses penerimaan laptop.';
                return $this->respond(['status' => false, 'message' => $errTxt], 500);
            }

            $msg = 'Laptop berhasil diterima. Status laptop ready kembali dan status rental selesai. Ongkir jemput Rp 25.000 dicatat untuk kurir.';
            if ($potongDepositAmount > 0) {
                $msg .= ' Biaya jemput Rp 25.000 telah otomatis dipotong dari deposit penyewa (opsi hanya antar saja).';
            }

            // Kirim pesan WhatsApp terima kasih sewa ke client jika broadcast aktif
            $waSent = false;
            if ($rental) {
                $waSent = $this->sendReturnNotification($rental, $barcode, $unit);

                helper(['activity_log']);
                if (function_exists('log_user_action')) {
                    $clientName = ($rental['jenis_sewa'] === 'pribadi') ? ($rental['nama_pribadi'] ?? 'Client') : ($rental['nama_perusahaan'] ?? 'Client');
                    log_user_action(
                        'Penerimaan Laptop Kembali',
                        'ci_rentals',
                        $rental['rental_id'] ?? null,
                        'Kurir/staff scan terima laptop kembali (Barcode: ' . $barcode . ') milik ' . $clientName . ($waSent ? ' - Pesan WA terima kasih terkirim' : '') . ($potongDepositAmount > 0 ? ' [Potong deposit ongkir 25rb]' : '')
                    );
                }
            }

            if ($waSent) {
                $msg .= ' Pesan WhatsApp terima kasih telah dikirimkan ke penyewa.';
            }
            if (!empty($savedPhotos)) {
                $msg .= ' ' . count($savedPhotos) . ' foto berhasil disimpan.';
            }
            if (!empty($savedVideo)) {
                $msg .= ' Video berhasil disimpan.';
            }

            return $this->respond([
                'status'                 => true,
                'message'                => $msg,
                'potong_deposit'         => $potongDepositAmount,
                'sisa_deposit'           => $rentalUpdate['jumlah_deposit'] ?? ($rental['jumlah_deposit'] ?? 0),
                'wa_sent'                => $waSent,
                'photos'                 => $savedPhotos,
                'video'                  => $savedVideo,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Kirim chat WhatsApp terima kasih ke client saat laptop kembali/di-scan
     * Menggunakan template dari menu broadcast (ci_broadcast_config: laptop_kembali)
     */
    protected function sendReturnNotification(array $rental, string $barcode = '', ?array $unit = null): bool
    {
        try {
            $db = \Config\Database::connect();

            // 1. Cek konfigurasi broadcast laptop_kembali
            $cfg = $db->table('ci_broadcast_config')
                ->where('broadcast_key', 'laptop_kembali')
                ->where('is_active', 1)
                ->get()->getRowArray();

            if (!$cfg || empty(trim($cfg['template'] ?? ''))) {
                return false;
            }

            // 2. Tentukan nomor WhatsApp tujuan
            $rawPhone = trim($rental['whatsapp'] ?? '');
            if (empty($rawPhone) && !empty($rental['renter_id'])) {
                $user = $db->table('ci_erp_users')->select('contact_number')->where('user_id', $rental['renter_id'])->get()->getRowArray();
                $rawPhone = trim($user['contact_number'] ?? '');
            }
            if (empty($rawPhone)) {
                log_message('warning', '[sendReturnNotification] No phone number for rental_id: ' . ($rental['rental_id'] ?? '-'));
                return false;
            }

            // Normalisasi nomor HP (format 62...)
            $phone = preg_replace('/\D/', '', $rawPhone);
            if (substr($phone, 0, 1) === '0') {
                $phone = '62' . substr($phone, 1);
            } elseif (substr($phone, 0, 2) !== '62') {
                $phone = '62' . $phone;
            }

            // 3. Tentukan nama client
            $nama = trim($rental['nama_perusahaan'] ?? '');
            if (empty($nama)) $nama = trim($rental['nama_pribadi'] ?? '');
            if (empty($nama) && !empty($rental['renter_id'])) {
                $user = $db->table('ci_erp_users')->select('first_name, last_name')->where('user_id', $rental['renter_id'])->get()->getRowArray();
                if ($user) {
                    $nama = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                }
            }
            if (empty($nama)) $nama = 'Pelanggan';

            // 4. Tentukan nama laptop
            $laptopName = 'Laptop';
            $laptopId = $rental['laptop_id'] ?? ($unit['laptop_id'] ?? null);
            if (!empty($laptopId)) {
                $lRow = $db->table('mas_laptop')->select('nama_laptop')->where('id', $laptopId)->get()->getRowArray();
                if (!empty($lRow['nama_laptop'])) {
                    $laptopName = $lRow['nama_laptop'];
                }
            }

            // 5. Cek anti-duplikasi hari ini (hindari spam jika scan berulang di hari yang sama)
            $cek = $db->query(
                "SELECT id FROM ci_broadcast_log 
                 WHERE broadcast_key = 'laptop_kembali' 
                   AND phone = ? 
                   AND status = 'success' 
                   AND DATE(sent_at) = CURDATE() 
                 LIMIT 1",
                [$phone]
            )->getRowArray();

            if ($cek) {
                log_message('info', "[sendReturnNotification] Already sent today to $phone");
                return true;
            }

            // 6. Siapkan variabel pengganti template
            $vars = [
                'nama'            => $nama,
                'invoice_number'  => $rental['invoice_number'] ?? '-',
                'barcode'         => !empty($barcode) ? $barcode : ($rental['barcode'] ?? '-'),
                'nama_laptop'     => $laptopName,
                'tanggal_kembali' => date('d/m/Y'),
                'jam_kembali'     => date('H:i'),
            ];

            $pesan = $cfg['template'];
            foreach ($vars as $k => $v) {
                $pesan = str_replace('{' . $k . '}', $v, $pesan);
            }

            // 7. Kirim pesan WA via sendWablasMessage
            $res = $this->sendWablasMessage($phone, $pesan);
            $is_success = false;
            if (is_array($res)) {
                if (isset($res['status']) && ($res['status'] === true || $res['status'] === 'true' || $res['status'] === 1)) {
                    $is_success = true;
                } elseif (isset($res['status']) && ($res['status'] === false || $res['status'] === 'false')) {
                    $is_success = false;
                } elseif (!isset($res['error'])) {
                    $is_success = true;
                }
            }

            // 8. Catat log pengiriman ke ci_broadcast_log
            $db->query(
                "INSERT INTO ci_broadcast_log (broadcast_key, phone, nama, status, response, sent_at) VALUES (?, ?, ?, ?, ?, NOW())",
                [
                    'laptop_kembali',
                    $phone,
                    $nama,
                    $is_success ? 'success' : 'failed',
                    is_string($res) ? $res : json_encode($res)
                ]
            );

            // 9. Jika sukses, simpan juga di bot_wa_history
            if ($is_success) {
                try {
                    $db->query(
                        "INSERT INTO bot_wa_history (phone, role, content) VALUES (?, 'assistant', ?)",
                        [$phone, $pesan]
                    );
                } catch (\Throwable $e) {}
            }

            log_message('info', "[sendReturnNotification] Sent return WA to $phone: " . ($is_success ? 'SUCCESS' : 'FAILED'));
            return $is_success;
        } catch (\Throwable $e) {
            log_message('error', '[sendReturnNotification] Error: ' . $e->getMessage());
            return false;
        }
    }


    private function ensureKurirLogTable($db)
    {
        try {
            $db->query("CREATE TABLE IF NOT EXISTS ci_kurir_delivery_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                rental_id INT NOT NULL,
                kurir_id INT NOT NULL,
                tipe_aktivitas ENUM('pengantaran', 'penjemputan') NOT NULL,
                ongkir INT NOT NULL DEFAULT 0,
                barcode VARCHAR(100) NULL,
                tanggal DATE NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_rental (rental_id),
                INDEX idx_kurir (kurir_id),
                INDEX idx_tanggal (tanggal),
                INDEX idx_tipe (tipe_aktivitas)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $colCheckJemput = $db->query("SHOW COLUMNS FROM ci_rentals LIKE 'kurir_jemput_id'")->getRow();
            if (!$colCheckJemput) {
                $db->query("ALTER TABLE ci_rentals ADD COLUMN kurir_jemput_id INT NULL AFTER kurir_id");
            }
            $colCheckTglJemput = $db->query("SHOW COLUMNS FROM ci_rentals LIKE 'tanggal_jemput'")->getRow();
            if (!$colCheckTglJemput) {
                $db->query("ALTER TABLE ci_rentals ADD COLUMN tanggal_jemput DATE NULL AFTER tanggal_kirim");
            }
        } catch (\Throwable $e) {
            log_message('error', 'ensureKurirLogTable error: ' . $e->getMessage());
        }
    }

    public function send_rental_laptop()
    {
        try {
            $barcode = $this->request->getPost('barcode');
            $rental_id = $this->request->getPost('rental_id');
            $catatan = $this->request->getPost('catatan'); // optional
            $photo_count = (int)($this->request->getPost('photo_count') ?? 0);

            if (!$barcode && !$rental_id) {
                return $this->respond(['status' => false, 'message' => 'Barcode atau Rental ID wajib diisi.'], 400);
            }

            $barcode = trim((string)$barcode);
            $db = \Config\Database::connect();

            // Run DDL checks BEFORE starting transaction to prevent MySQL implicit commit breaking transStatus()
            $this->ensureKurirLogTable($db);
            try {
                $colCheck = $db->query("SHOW COLUMNS FROM ci_rentals LIKE 'foto_kirim'")->getRow();
                if (!$colCheck) {
                    $db->query("ALTER TABLE ci_rentals ADD COLUMN foto_kirim TEXT NULL AFTER foto_tiba_gudang");
                }
                $colCheckVid = $db->query("SHOW COLUMNS FROM ci_rentals LIKE 'video_kirim'")->getRow();
                if (!$colCheckVid) {
                    $db->query("ALTER TABLE ci_rentals ADD COLUMN video_kirim VARCHAR(255) NULL AFTER foto_kirim");
                }
            } catch (\Throwable $e) {}

            $kurirId = (int)($this->request->getPost('kurir_id') ?: $this->request->getPost('user_id') ?: 0);
            if (!$kurirId) {
                $kurirId = (int)(session('user_id') ?: session('staff_id') ?: 0);
            }

            // 1. Verify laptop unit if barcode provided
            $unit = null;
            if (!empty($barcode)) {
                $unit = $db->table('ci_laptop_units')
                    ->where('barcode', $barcode)
                    ->get()->getRowArray();
            }

            // 2. Identify rental record
            $rental = null;
            if (!empty($rental_id)) {
                $rental = $db->table('ci_rentals')
                    ->where('rental_id', $rental_id)
                    ->get()->getRowArray();
            }

            if (!$rental && !empty($barcode)) {
                $activeStatuses = ['new', 'pending', 'confirmed', 'aktif', 'active'];
                $rental = $db->table('ci_rentals')
                    ->groupStart()
                        ->where('barcode', $barcode)
                        ->orWhere("FIND_IN_SET(" . $db->escape($barcode) . ", REPLACE(barcode, ' ', '')) > 0")
                    ->groupEnd()
                    ->whereIn('status', $activeStatuses)
                    ->orderBy('rental_id', 'DESC')
                    ->get()->getRowArray();
            }

            if (!$rental) {
                return $this->respond(['status' => false, 'message' => 'Data rental tidak ditemukan untuk pengiriman ini.'], 404);
            }

            // ── PAGAR KIRIM: satu invoice hanya boleh di-scan SEKALI untuk kirim ──
            $sudahKirim = $this->alasanScanGanda($db, $rental, 'kirim');
            if ($sudahKirim !== null) {
                $this->catatScanGandaDitolak($rental, 'kirim', $sudahKirim);

                return $this->balasScanGanda($sudahKirim, $rental);
            }

            if (!$kurirId && !empty($rental['kurir_id'])) {
                $kurirId = (int)$rental['kurir_id'];
            }

            // 3. Handle photo uploads (photo_0, photo_1, ...)
            $savedPhotos = [];
            $uploadDir = ROOTPATH . 'public/uploads/penyewa/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $safeBarcode = !empty($barcode) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', $barcode) : ('rental_' . $rental['rental_id']);
            for ($i = 0; $i < $photo_count && $i < 5; $i++) {
                $photoFile = $this->request->getFile('photo_' . $i);
                if ($photoFile && $photoFile->isValid() && !$photoFile->hasMoved()) {
                    $ext = $photoFile->getClientExtension() ?: 'jpg';
                    $newName = 'kirim_' . $safeBarcode . '_p' . $i . '_' . time() . '.' . $ext;
                    $photoFile->move($uploadDir, $newName);
                    $savedPhotos[] = 'uploads/penyewa/' . $newName;
                }
            }

            // 4. Handle video upload (optional)
            $savedVideo = null;
            $videoFile = $this->request->getFile('video_file');
            if ($videoFile && $videoFile->isValid() && !$videoFile->hasMoved()) {
                $videoDir = ROOTPATH . 'public/uploads/penyewa/videos/';
                if (!is_dir($videoDir)) {
                    mkdir($videoDir, 0755, true);
                }
                $ext = $videoFile->getClientExtension() ?: 'mp4';
                $newVideoName = 'kirim_' . $safeBarcode . '_vid_' . time() . '.' . $ext;
                $videoFile->move($videoDir, $newVideoName);
                $savedVideo = 'uploads/penyewa/videos/' . $newVideoName;
            }

            // Start transaction AFTER DDL and file operations
            $db->transStart();

            // 5. Update rental status: jika masih pending/new -> 'new', selainnya -> 'confirmed' (#6030)
            $curStatus = strtolower(trim((string)($rental['status'] ?? '')));
            $targetStatus = ($curStatus === 'pending' || $curStatus === 'new' || $curStatus === '') ? 'new' : 'confirmed';
            $rentalUpdate = [
                'status'        => $targetStatus,
                'tanggal_kirim' => date('Y-m-d'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ];
            if ($kurirId > 0) {
                $rentalUpdate['kurir_id'] = $kurirId;
            }
            if (!empty($savedPhotos)) {
                $rentalUpdate['foto_kirim'] = json_encode($savedPhotos);
            }
            if (!empty($savedVideo)) {
                $rentalUpdate['video_kirim'] = $savedVideo;
            }
            if (!empty($catatan)) {
                $existingNotes = trim($rental['notes'] ?? '');
                $deliveryNote = '[Pengiriman ' . date('d/m/Y H:i') . '] ' . trim($catatan);
                $rentalUpdate['notes'] = $existingNotes ? ($existingNotes . "\n" . $deliveryNote) : $deliveryNote;
            }
            if (!empty($barcode) && empty($rental['barcode'])) {
                $rentalUpdate['barcode'] = $barcode;
            }

            // Klaim ATOMIK: hanya satu permintaan yang boleh menandai rental ini
            // terkirim (klik/scan dobel dalam waktu sangat dekat -> yang kedua ditolak).
            $db->table('ci_rentals')
                ->where('rental_id', $rental['rental_id'])
                ->where("(status IS NULL OR status NOT IN ('confirmed', 'pengembalian', 'completed'))", null, false)
                ->where('foto_kirim IS NULL', null, false)
                ->where('video_kirim IS NULL', null, false)
                ->update($rentalUpdate);

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                $hasilGanda = SerahTerimaScanGuard::alasanSudahKirim($rental) ?? [
                    'kode'    => 'SUDAH_DISCAN_KIRIM',
                    'scan'    => 'kirim',
                    'oleh'    => null,
                    'tanggal' => null,
                    'bukti'   => 'permintaan dobel terdeteksi hampir bersamaan',
                ];
                $hasilGanda['pesan'] = SerahTerimaScanGuard::susunPesan(
                    SerahTerimaScanGuard::LABEL_KIRIM,
                    (string)($rental['invoice_number'] ?? ('rental #' . $rental['rental_id'])),
                    $hasilGanda['tanggal'] ?? null,
                    $hasilGanda['oleh'] ?? null,
                    (string)($hasilGanda['bukti'] ?? '')
                );
                $this->catatScanGandaDitolak($rental, 'kirim (dobel hampir bersamaan)', $hasilGanda);

                return $this->balasScanGanda($hasilGanda, $rental);
            }

            // 5b. Catat log pengantaran kurir senilai Rp 25.000 (Task #5721)
            // Penyewa yang memilih AMBIL SENDIRI DI TOKO tidak menerima pengantaran,
            // jadi biaya kirim TIDAK boleh masuk ke kurir (arahan Owner 2 Nov 2026).
            $ambilDiToko = stripos((string) ($rental['tipe_pengiriman'] ?? ''), 'ambil sendiri') !== false;
            if ($ambilDiToko) {
                $db->table('ci_kurir_delivery_logs')
                    ->where('rental_id', $rental['rental_id'])
                    ->where('tipe_aktivitas', 'pengantaran')
                    ->update(['ongkir' => 0]);
                log_message('info', "Ongkir kurir dilewati: rental {$rental['rental_id']} ambil sendiri di toko");
            }
            if ($kurirId > 0 && !$ambilDiToko) {
                $checkLog = $db->table('ci_kurir_delivery_logs')
                    ->where('rental_id', $rental['rental_id'])
                    ->where('tipe_aktivitas', 'pengantaran')
                    ->get()->getRowArray();

                if ($checkLog) {
                    $db->table('ci_kurir_delivery_logs')
                        ->where('id', $checkLog['id'])
                        ->update([
                            'kurir_id' => $kurirId,
                            'barcode'  => $barcode ?: $checkLog['barcode'],
                            'tanggal'  => date('Y-m-d'),
                            'ongkir'   => 25000,
                        ]);
                } else {
                    $db->table('ci_kurir_delivery_logs')->insert([
                        'rental_id'      => $rental['rental_id'],
                        'kurir_id'       => $kurirId,
                        'tipe_aktivitas' => 'pengantaran',
                        'ongkir'         => 25000,
                        'barcode'        => $barcode,
                        'tanggal'        => date('Y-m-d'),
                        'created_at'     => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            // 6. Update laptop unit status to 'Disewa' if barcode exists
            if (!empty($barcode) && $unit) {
                $unitUpdate = [
                    'status'     => 'Disewa',
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                $db->table('ci_laptop_units')
                    ->where('barcode', $barcode)
                    ->update($unitUpdate);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                $dbErr = $db->error();
                $errTxt = !empty($dbErr['message']) ? $dbErr['message'] : 'Gagal memproses serah terima kirim laptop.';
                return $this->respond(['status' => false, 'message' => $errTxt], 500);
            }

            $msg = 'Laptop berhasil diserahkan ke penyewa. Status sewa aktif dan unit tercatat Disewa. Ongkir antar Rp 25.000 dicatat untuk kurir.';
            if (!empty($savedPhotos)) {
                $msg .= ' ' . count($savedPhotos) . ' foto penyewa berhasil disimpan.';
            }
            if (!empty($savedVideo)) {
                $msg .= ' Video serah terima berhasil disimpan.';
            }

            return $this->respond([
                'status'  => true,
                'message' => $msg,
                'photos'  => $savedPhotos,
                'video'   => $savedVideo,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ── Laptop Unit Management (Mobile) ───────────────────────────────────────


    public function mobile_laptop_units()
    {
        try {
            $user_id  = $this->request->getVar('user_id');
            $search   = $this->request->getVar('search');
            $limit    = (int) ($this->request->getVar('limit') ?? 20);
            $offset   = (int) ($this->request->getVar('offset') ?? 0);

            if (!$user_id) {
                return $this->respond(['status' => false, 'message' => 'Missing user_id'], 400);
            }

            $db = \Config\Database::connect();

            // Resolve company_id
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            $builder = $db->table('ci_laptop_units u')
                ->select('u.id, u.barcode, u.verified, u.serial_number, u.kondisi, u.status, u.tanggal_masuk, u.catatan, p.nama_laptop, p.kode_laptop, p.id as laptop_id')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.company_id', $company_id)
                ->orderBy('u.id', 'DESC');

            if ($search) {
                $builder->groupStart()
                    ->like('u.barcode', $search)
                    ->orLike('u.serial_number', $search)
                    ->orLike('p.nama_laptop', $search)
                    ->groupEnd();
            }

            $total   = (clone $builder)->countAllResults(false);
            $results = $builder->limit($limit, $offset)->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'total'  => $total,
                'data'   => $results,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function verify_laptop_barcode()
    {
        try {
            $barcode = $this->request->getPost('barcode');
            $user_id = $this->request->getPost('user_id');

            if (!$barcode || !$user_id) {
                return $this->respond(['status' => false, 'message' => 'Missing barcode or user_id'], 400);
            }

            $db = \Config\Database::connect();

            // Resolve company_id
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            $unit = $db->table('ci_laptop_units u')
                ->select('u.id, u.barcode, u.verified, u.serial_number, u.kondisi, u.status, u.tanggal_masuk, u.catatan, p.nama_laptop, p.kode_laptop, p.id as laptop_id')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.barcode', $barcode)
                ->where('u.company_id', $company_id)
                ->get()->getRowArray();

            if ($unit) {
                // Mark as verified
                $db->table('ci_laptop_units')
                    ->where('id', $unit['id'])
                    ->update(['verified' => 1, 'updated_at' => date('Y-m-d H:i:s')]);

                $unit['verified'] = 1;

                return $this->respond([
                    'status' => true,
                    'action' => 'verified',
                    'message' => 'Barcode ditemukan dan status telah diverifikasi.',
                    'data'   => $unit,
                ]);
            } else {
                return $this->respond([
                    'status' => true,
                    'action' => 'not_found',
                    'message' => 'Barcode belum terdaftar di database.',
                    'barcode' => $barcode,
                ]);
            }
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function create_laptop_unit_from_scan()
    {
        try {
            $user_id       = $this->request->getPost('user_id');
            $barcode       = $this->request->getPost('barcode');
            $laptop_id     = $this->request->getPost('laptop_id');
            $serial_number = $this->request->getPost('serial_number');
            $kondisi       = $this->request->getPost('kondisi');
            $status        = $this->request->getPost('status') ?? 'Tersedia';
            $tanggal_masuk = $this->request->getPost('tanggal_masuk');
            $catatan       = $this->request->getPost('catatan') ?? '';

            if (!$user_id || !$barcode || !$laptop_id || !$serial_number || !$kondisi || !$tanggal_masuk) {
                return $this->respond(['status' => false, 'message' => 'Data tidak lengkap. Harap isi semua field yang wajib.'], 400);
            }

            $db = \Config\Database::connect();

            // Resolve company_id
            $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
            if (!$user) {
                return $this->respond(['status' => false, 'message' => 'User not found'], 404);
            }
            $company_id = ($user['user_type'] === 'staff') ? $user['company_id'] : $user_id;

            // Cek duplikat barcode
            $existing = $db->table('ci_laptop_units')->where('barcode', $barcode)->get()->getRowArray();
            if ($existing) {
                return $this->respond(['status' => false, 'message' => 'Barcode sudah terdaftar untuk unit lain.']);
            }

            // Validasi laptop_id
            $laptop = $db->table('mas_laptop')->where('id', $laptop_id)->get()->getRowArray();
            if (!$laptop) {
                return $this->respond(['status' => false, 'message' => 'Model laptop tidak ditemukan.'], 404);
            }

            $data = [
                'laptop_id'     => $laptop_id,
                'barcode'       => $barcode,
                'verified'      => 1,
                'serial_number' => $serial_number,
                'kondisi'       => $kondisi,
                'status'        => $status,
                'tanggal_masuk' => $tanggal_masuk,
                'catatan'       => $catatan,
                'company_id'    => $company_id,
                'added_by'      => $user_id,
                'created_at'    => date('Y-m-d H:i:s'),
            ];

            $db->table('ci_laptop_units')->insert($data);
            $new_id = $db->insertID();

            if (!$new_id) {
                return $this->respond(['status' => false, 'message' => 'Gagal menyimpan unit laptop.'], 500);
            }

            // Sync stok mas_laptop
            $count = $db->table('ci_laptop_units')
                ->where('laptop_id', $laptop_id)
                ->where('status', 'Tersedia')
                ->countAllResults();
            $db->table('mas_laptop')->where('id', $laptop_id)->update(['stok' => $count]);

            return $this->respond([
                'status'  => true,
                'message' => 'Unit laptop berhasil didaftarkan dan diverifikasi.',
                'data'    => array_merge($data, ['id' => $new_id, 'nama_laptop' => $laptop['nama_laptop']]),
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_laptop_detail_scan()
    {
        try {
            $barcode = $this->request->getVar('barcode');
            if (!$barcode) {
                return $this->respond(['status' => false, 'message' => 'Barcode atau Serial Number wajib disertakan.'], 400);
            }

            $db = \Config\Database::connect();

            // 1. Fetch laptop unit info by barcode
            $unit = $db->table('ci_laptop_units u')
                ->select('u.id, u.laptop_id, u.barcode, u.verified, u.serial_number, u.kondisi, u.status, u.tanggal_masuk, u.catatan, u.created_at, u.updated_at, p.nama_laptop, p.kode_laptop')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.barcode', trim($barcode))
                ->get()->getRowArray();

            // Fallback search by serial number if not found by barcode
            if (!$unit) {
                $unit = $db->table('ci_laptop_units u')
                    ->select('u.id, u.laptop_id, u.barcode, u.verified, u.serial_number, u.kondisi, u.status, u.tanggal_masuk, u.catatan, u.created_at, u.updated_at, p.nama_laptop, p.kode_laptop')
                    ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                    ->where('u.serial_number', trim($barcode))
                    ->get()->getRowArray();
            }

            if (!$unit) {
                return $this->respond(['status' => false, 'message' => 'Unit laptop tidak ditemukan untuk barcode: ' . $barcode], 404);
            }

            $actualBarcode = $unit['barcode'] ?? $barcode;

            // 2. Fetch active rental info for this barcode
            $activeRental = $db->table('ci_rentals r')
                ->select('r.rental_id, r.invoice_number, r.status as rental_status, r.jenis_sewa, r.nama_pribadi, r.nama_perusahaan, r.whatsapp, r.invoice_date, r.invoice_due_date, r.lama_sewa, r.domisili, r.notes, u.first_name, u.last_name, u.contact_number, k.first_name as kurir_first_name, k.last_name as kurir_last_name')
                ->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left')
                ->join('ci_erp_users k', 'r.kurir_id = k.user_id', 'left')
                ->groupStart()
                    ->where('r.barcode', $actualBarcode)
                    ->orLike('r.barcode', $actualBarcode)
                ->groupEnd()
                ->whereIn('r.status', ['new', 'confirmed', 'aktif', 'pengembalian', 'pending', 'problem', 'masalah', 'active'])
                ->orderBy('r.rental_id', 'DESC')
                ->get()->getRowArray();

            $activeRentalData = null;
            if ($activeRental) {
                $renterName = ($activeRental['jenis_sewa'] === 'perusahaan' && !empty($activeRental['nama_perusahaan']))
                    ? $activeRental['nama_perusahaan']
                    : (!empty($activeRental['nama_pribadi']) ? $activeRental['nama_pribadi'] : trim(($activeRental['first_name'] ?? '') . ' ' . ($activeRental['last_name'] ?? '')));

                $contactPhone = !empty($activeRental['whatsapp']) ? $activeRental['whatsapp'] : ($activeRental['contact_number'] ?? '-');
                $kurirName = trim(($activeRental['kurir_first_name'] ?? '') . ' ' . ($activeRental['kurir_last_name'] ?? ''));

                $activeRentalData = [
                    'rental_id'        => (int) $activeRental['rental_id'],
                    'invoice_number'   => $activeRental['invoice_number'] ?? '-',
                    'rental_status'    => $activeRental['rental_status'] ?? 'aktif',
                    'jenis_sewa'       => $activeRental['jenis_sewa'] ?? 'pribadi',
                    'renter_name'      => !empty($renterName) ? $renterName : 'Penyewa ISN',
                    'contact_number'   => $contactPhone,
                    'invoice_date'     => $activeRental['invoice_date'] ?? '-',
                    'invoice_due_date' => $activeRental['invoice_due_date'] ?? '-',
                    'lama_sewa'        => $activeRental['lama_sewa'] ?? '-',
                    'domisili'         => $activeRental['domisili'] ?? '-',
                    'notes'            => $activeRental['notes'] ?? '',
                    'kurir_name'       => !empty($kurirName) ? $kurirName : '-',
                ];
            }

            // 3. Past rentals history (if not currently rented or for historical reference)
            $pastRentals = $db->table('ci_rentals r')
                ->select('r.rental_id, r.invoice_number, r.status as rental_status, r.jenis_sewa, r.nama_pribadi, r.nama_perusahaan, r.invoice_date, r.invoice_due_date, u.first_name, u.last_name')
                ->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left')
                ->groupStart()
                    ->where('r.barcode', $actualBarcode)
                    ->orLike('r.barcode', $actualBarcode)
                ->groupEnd()
                ->whereNotIn('r.status', ['new', 'confirmed', 'aktif', 'pengembalian', 'pending', 'problem', 'masalah', 'active'])
                ->orderBy('r.rental_id', 'DESC')
                ->limit(5)
                ->get()->getResultArray();

            $pastRentalList = [];
            foreach ($pastRentals as $pr) {
                $pName = ($pr['jenis_sewa'] === 'perusahaan' && !empty($pr['nama_perusahaan']))
                    ? $pr['nama_perusahaan']
                    : (!empty($pr['nama_pribadi']) ? $pr['nama_pribadi'] : trim(($pr['first_name'] ?? '') . ' ' . ($pr['last_name'] ?? '')));

                $pastRentalList[] = [
                    'rental_id'        => (int) $pr['rental_id'],
                    'invoice_number'   => $pr['invoice_number'] ?? '-',
                    'rental_status'    => $pr['rental_status'] ?? '-',
                    'renter_name'      => !empty($pName) ? $pName : 'Penyewa',
                    'invoice_date'     => $pr['invoice_date'] ?? '-',
                    'invoice_due_date' => $pr['invoice_due_date'] ?? '-',
                ];
            }

            $unit['active_rental'] = $activeRentalData;
            $unit['past_rentals']  = $pastRentalList;

            return $this->respond([
                'status' => true,
                'data'   => $unit,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function update_laptop_damage_notes()
    {
        try {
            $barcode   = $this->request->getPost('barcode');
            $unit_id   = $this->request->getPost('unit_id');
            $kondisi   = $this->request->getPost('kondisi');
            $status    = $this->request->getPost('status');
            $new_note  = $this->request->getPost('catatan');
            $user_id   = $this->request->getPost('user_id');

            if (!$barcode && !$unit_id) {
                return $this->respond(['status' => false, 'message' => 'Barcode atau Unit ID wajib diisi.'], 400);
            }

            $db = \Config\Database::connect();
            
            $builder = $db->table('ci_laptop_units');
            if ($unit_id) {
                $builder->where('id', $unit_id);
            } else {
                $builder->where('barcode', trim($barcode));
            }
            $unit = $builder->get()->getRowArray();

            if (!$unit) {
                return $this->respond(['status' => false, 'message' => 'Unit laptop tidak ditemukan.'], 404);
            }

            $staffName = 'Staff';
            if ($user_id) {
                $staff = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();
                if ($staff) {
                    $staffName = trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? ''));
                    if (empty($staffName)) {
                        $staffName = $staff['username'] ?? 'Staff';
                    }
                }
            }

            $updateData = [
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            if (!empty($kondisi)) {
                $updateData['kondisi'] = $kondisi;
            }
            if (!empty($status)) {
                $updateData['status'] = $status;
            }

            // Append new note entry with date and staff author
            if (!empty($new_note)) {
                $timestamp = date('d/m/Y H:i');
                $formattedEntry = "[$timestamp - $staffName]: " . trim($new_note);
                $existingNote = trim($unit['catatan'] ?? '');
                if (!empty($existingNote)) {
                    $updateData['catatan'] = $formattedEntry . "\n" . $existingNote;
                } else {
                    $updateData['catatan'] = $formattedEntry;
                }
            }

            $db->table('ci_laptop_units')
                ->where('id', $unit['id'])
                ->update($updateData);

            // Sync stock if status changed
            if (!empty($unit['laptop_id'])) {
                $count = $db->table('ci_laptop_units')
                    ->where('laptop_id', $unit['laptop_id'])
                    ->where('status', 'Tersedia')
                    ->countAllResults();
                $db->table('mas_laptop')->where('id', $unit['laptop_id'])->update(['stok' => $count]);
            }

            // Return updated unit data
            $updatedUnit = $db->table('ci_laptop_units u')
                ->select('u.id, u.laptop_id, u.barcode, u.verified, u.serial_number, u.kondisi, u.status, u.tanggal_masuk, u.catatan, u.created_at, u.updated_at, p.nama_laptop, p.kode_laptop')
                ->join('mas_laptop p', 'u.laptop_id = p.id', 'left')
                ->where('u.id', $unit['id'])
                ->get()->getRowArray();

            return $this->respond([
                'status'  => true,
                'message' => 'Catatan & status unit laptop berhasil diperbarui.',
                'data'    => $updatedUnit,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    private function syncLaptopUnitStatus($rentalId, $oldBarcode = null)
    {
        $db = \Config\Database::connect();
        
        $rental = $db->table('ci_rentals')->where('rental_id', $rentalId)->get()->getRowArray();
        if (!$rental) {
            return;
        }
        
        $rentalStatus = $rental['status'] ?? 'new';
        $newBarcode = $rental['barcode'] ?? null;
        
        $newBarcodes = !empty($newBarcode) ? array_filter(array_map('trim', explode(',', $newBarcode))) : [];
        $oldBarcodes = !empty($oldBarcode) ? array_filter(array_map('trim', explode(',', $oldBarcode))) : [];
        
        // Temukan semua barcode yang disewa oleh rental aktif lainnya
        $activeRentals = $db->table('ci_rentals')
            ->whereIn('status', ['new', 'confirmed', 'aktif', 'pengembalian', 'pending'])
            ->where('rental_id !=', $rentalId)
            ->where('barcode IS NOT NULL')
            ->where('barcode !=', '')
            ->get()
            ->getResultArray();
        
        $rentedBarcodes = [];
        foreach ($activeRentals as $ar) {
            $bList = array_filter(array_map('trim', explode(',', $ar['barcode'])));
            foreach ($bList as $b) {
                $rentedBarcodes[$b] = true;
            }
        }
        
        if (in_array($rentalStatus, ['new', 'confirmed', 'aktif', 'pengembalian', 'pending'])) {
            // Tandai barcode baru sebagai 'Disewa'
            if (!empty($newBarcodes)) {
                $db->table('ci_laptop_units')
                    ->whereIn('barcode', $newBarcodes)
                    ->update(['status' => 'Disewa']);
            }
            
            // Kembalikan barcode lama yang sudah tidak dipakai dan tidak disewa oleh rental aktif lainnya
            $toRelease = [];
            foreach ($oldBarcodes as $ob) {
                if (!in_array($ob, $newBarcodes) && !isset($rentedBarcodes[$ob])) {
                    $toRelease[] = $ob;
                }
            }
            if (!empty($toRelease)) {
                $db->table('ci_laptop_units')
                    ->whereIn('barcode', $toRelease)
                    ->update(['status' => 'Tersedia']);
            }
        } else {
            // Jika rental bertatus selain aktif (misal completed, new, dll.), kembalikan semua barcode (jika tidak disewa rental aktif lain)
            $toRelease = [];
            foreach (array_unique(array_merge($newBarcodes, $oldBarcodes)) as $b) {
                if (!isset($rentedBarcodes[$b])) {
                    $toRelease[] = $b;
                }
            }
            if (!empty($toRelease)) {
                $db->table('ci_laptop_units')
                    ->whereIn('barcode', $toRelease)
                    ->update(['status' => 'Tersedia']);
            }
        }
    }

    private function ensureChecklistTablesExist()
    {
        $db = \Config\Database::connect();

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
    }

    public function get_checklist_templates()
    {
        try {
            $db = \Config\Database::connect();
            $this->ensureChecklistTablesExist();

            $templates = $db->table('ci_checklist_templates t')
                ->select('t.id, t.nama_template, t.deskripsi, t.customer_id, t.rental_id, t.is_default, t.is_active, COUNT(ti.id) as total_indikator')
                ->join('ci_checklist_template_items ti', 'ti.template_id = t.id', 'left')
                ->where('t.is_active', 1)
                ->groupBy('t.id')
                ->orderBy('t.is_default', 'DESC')
                ->orderBy('t.nama_template', 'ASC')
                ->get()->getResultArray();

            return $this->respond([
                'status' => true,
                'data'   => $templates,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_template_indicators()
    {
        try {
            $db = \Config\Database::connect();
            $this->ensureChecklistTablesExist();

            $templateId = (int)($this->request->getVar('template_id') ?? 0);
            if (!$templateId) {
                $def = $db->table('ci_checklist_templates')->where('is_default', 1)->where('is_active', 1)->get()->getRowArray();
                if ($def) {
                    $templateId = (int)$def['id'];
                }
            }

            if (!$templateId) {
                $first = $db->table('ci_checklist_templates')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getRowArray();
                if ($first) {
                    $templateId = (int)$first['id'];
                }
            }

            $template = null;
            $indicators = [];
            if ($templateId) {
                $template = $db->table('ci_checklist_templates')->where('id', $templateId)->get()->getRowArray();
                $indicators = $db->table('ci_checklist_template_items ti')
                    ->select('ind.id as indicator_id, ind.nama_indikator, ind.kategori, ind.tipe_input, ind.deskripsi, ti.urutan, ti.is_required, ti.catatan_petunjuk')
                    ->join('ci_checklist_indicators ind', 'ind.id = ti.indicator_id')
                    ->where('ti.template_id', $templateId)
                    ->where('ind.is_active', 1)
                    ->orderBy('ti.urutan', 'ASC')
                    ->get()->getResultArray();
            }

            return $this->respond([
                'status'     => true,
                'template'   => $template,
                'indicators' => $indicators,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function submit_laptop_inspection()
    {
        try {
            $db = \Config\Database::connect();
            $this->ensureChecklistTablesExist();

            $barcode = trim($this->request->getVar('barcode') ?? '');
            $unitId = (int)($this->request->getVar('unit_id') ?? 0);
            $templateId = (int)($this->request->getVar('template_id') ?? 0);
            $rentalId = (int)($this->request->getVar('rental_id') ?? 0);
            $namaTemplate = trim($this->request->getVar('nama_template') ?? '');
            $namaProyek = trim($this->request->getVar('nama_proyek') ?? '');
            $userId = (int)($this->request->getVar('user_id') ?? 0);
            $inspectorName = trim($this->request->getVar('inspected_by_name') ?? 'Staff Pemeriksa');
            $overallStatus = trim($this->request->getVar('overall_status') ?? 'Pass');
            $kondisiUnit = trim($this->request->getVar('kondisi_unit_setelah') ?? 'Baik');
            $catatanUmum = trim($this->request->getVar('catatan_umum') ?? '');
            $itemsRaw = $this->request->getVar('items');

            if (empty($barcode)) {
                return $this->respond(['status' => false, 'message' => 'Barcode laptop tidak boleh kosong.'], 400);
            }

            // Temukan data unit
            $unit = $db->table('ci_laptop_units')->where('barcode', $barcode)->get()->getRowArray();
            if ($unit) {
                $unitId = (int)$unit['id'];
            }

            // Parse items array
            $items = [];
            if (is_array($itemsRaw)) {
                $items = $itemsRaw;
            } elseif (is_string($itemsRaw)) {
                $items = json_decode($itemsRaw, true) ?? [];
            }

            $now = date('Y-m-d H:i:s');

            // 1. Insert header inspeksi
            $db->table('ci_laptop_inspections')->insert([
                'company_id'           => 1,
                'unit_id'              => $unitId,
                'barcode'              => $barcode,
                'rental_id'            => $rentalId,
                'template_id'          => $templateId,
                'nama_template'        => $namaTemplate ?: 'Checklist Laptop',
                'nama_proyek'          => $namaProyek,
                'inspected_by_user_id' => $userId,
                'inspected_by_name'    => $inspectorName,
                'overall_status'       => $overallStatus,
                'kondisi_unit_setelah' => $kondisiUnit,
                'catatan_umum'         => $catatanUmum,
                'inspection_date'      => $now,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
            $inspectionId = $db->insertID();

            // 2. Insert detail tiap item indikator
            foreach ($items as $item) {
                $indId = (int)($item['indicator_id'] ?? 0);
                $indName = $item['nama_indikator'] ?? 'Indikator';
                $kategori = $item['kategori'] ?? 'Software';
                $statusHasil = $item['status_hasil'] ?? 'OK';
                $catatanTemuan = $item['catatan_temuan'] ?? '';

                $db->table('ci_laptop_inspection_details')->insert([
                    'inspection_id'  => $inspectionId,
                    'indicator_id'   => $indId,
                    'nama_indikator' => $indName,
                    'kategori'       => $kategori,
                    'status_hasil'   => $statusHasil,
                    'catatan_temuan' => $catatanTemuan,
                    'created_at'     => $now,
                ]);
            }

            // 3. Update kondisi & catatan unit jika ada temuan
            if ($unitId) {
                $updateUnit = ['kondisi' => $kondisiUnit, 'updated_at' => $now];
                if ($overallStatus === 'Fail' || $overallStatus === 'Gagal') {
                    $updateUnit['kondisi'] = 'Rusak';
                } elseif ($overallStatus === 'Needs Repair' || $overallStatus === 'Perlu Servis') {
                    $updateUnit['kondisi'] = 'Perlu Servis';
                }

                $oldNotes = trim($unit['catatan'] ?? '');
                $formattedDate = date('d/m/Y H:i');
                $statusLabel = ($overallStatus === 'Pass' || $overallStatus === 'Lolos') ? 'Lolos QC' : ($overallStatus === 'Needs Repair' ? 'Perlu Servis' : 'Gagal QC');
                $newNoteEntry = "[$formattedDate - $inspectorName (Checklist $namaTemplate)]: $statusLabel" . ($catatanUmum ? " - $catatanUmum" : "");
                
                $finalNotes = !empty($oldNotes) ? ($oldNotes . "\n" . $newNoteEntry) : $newNoteEntry;
                $updateUnit['catatan'] = $finalNotes;

                $db->table('ci_laptop_units')->where('id', $unitId)->update($updateUnit);
            }

            return $this->respond([
                'status'        => true,
                'message'       => 'Pemeriksaan checklist berhasil disimpan.',
                'inspection_id' => $inspectionId,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function get_laptop_inspection_history()
    {
        try {
            $db = \Config\Database::connect();
            $this->ensureChecklistTablesExist();

            $barcode = trim($this->request->getVar('barcode') ?? '');
            $unitId = (int)($this->request->getVar('unit_id') ?? 0);

            $builder = $db->table('ci_laptop_inspections i')
                ->select('i.*');

            if (!empty($barcode)) {
                $builder->where('i.barcode', $barcode);
            } elseif ($unitId) {
                $builder->where('i.unit_id', $unitId);
            }

            $inspections = $builder->orderBy('i.id', 'DESC')->limit(20)->get()->getResultArray();

            foreach ($inspections as &$insp) {
                $insp['items'] = $db->table('ci_laptop_inspection_details')
                    ->where('inspection_id', $insp['id'])
                    ->get()->getResultArray();
            }

            return $this->respond([
                'status' => true,
                'data'   => $inspections,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint API rekap riwayat perpanjangan sewa (ci_rental_billings)
     * GET /mobileapi/get_rental_extensions
     */
    public function get_rental_extensions()
    {
        try {
            $db = \Config\Database::connect();
            $rentalId = $this->request->getVar('rental_id');
            $status   = $this->request->getVar('status');
            $limit    = (int)($this->request->getVar('limit') ?? 50);
            $limit    = max(1, min(200, $limit));

            $builder = $db->table('ci_rental_billings b')
                ->select('b.billing_id, b.rental_id, r.invoice_number, r.nama_pribadi, r.nama_perusahaan, r.whatsapp, b.period_no, b.period_total, b.period_start, b.period_end, b.issue_date, b.due_date, b.amount, b.status, b.paid_at, b.paid_method, b.payment_url')
                ->join('ci_rentals r', 'b.rental_id = r.rental_id', 'left');

            if (!empty($rentalId)) {
                $builder->where('b.rental_id', (int)$rentalId);
            }
            if (!empty($status)) {
                $builder->where('b.status', $status);
            }

            $list = $builder->orderBy('b.billing_id', 'DESC')->limit($limit)->get()->getResultArray();

            foreach ($list as &$item) {
                $clientName = !empty($item['nama_pribadi']) ? $item['nama_pribadi'] : ($item['nama_perusahaan'] ?? '-');
                $item['client_name'] = $clientName;
                $item['formatted_amount'] = 'Rp ' . number_format((float)($item['amount'] ?? 0), 0, ',', '.');
            }

            return $this->respond([
                'status'  => true,
                'message' => 'Data perpanjangan sewa berhasil dimuat',
                'total'   => count($list),
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint API rekap deposit & jaminan sewa client
     * GET /mobileapi/get_rental_deposits
     */
    public function get_rental_deposits()
    {
        try {
            $db = \Config\Database::connect();
            $statusDeposit = $this->request->getVar('status_deposit');
            $jenisSewa     = $this->request->getVar('jenis_sewa');
            $search        = trim($this->request->getVar('search') ?? '');
            $limit         = (int)($this->request->getVar('limit') ?? 50);
            $limit         = max(1, min(200, $limit));

            $builder = $db->table('ci_rentals')
                ->select('rental_id, invoice_number, nama_pribadi, nama_perusahaan, whatsapp, jenis_sewa, total_laptop, jumlah_deposit, status_deposit, status, invoice_date, invoice_due_date')
                ->where('jumlah_deposit >', 0);

            if (!empty($statusDeposit)) {
                $builder->where('status_deposit', $statusDeposit);
            }
            if (!empty($jenisSewa)) {
                $builder->where('jenis_sewa', $jenisSewa);
            }
            if (!empty($search)) {
                $builder->groupStart()
                    ->like('nama_pribadi', $search)
                    ->orLike('nama_perusahaan', $search)
                    ->orLike('invoice_number', $search)
                    ->orLike('whatsapp', $search)
                    ->groupEnd();
            }

            $list = $builder->orderBy('rental_id', 'DESC')->limit($limit)->get()->getResultArray();

            $totalDeposit     = 0.0;
            $totalUnreturned  = 0.0;
            $totalReturned    = 0.0;
            $countUnreturned  = 0;

            foreach ($list as &$item) {
                $dep = (float)($item['jumlah_deposit'] ?? 0);
                $isReturned = ($item['status_deposit'] ?? 'belum') === 'sudah';
                $totalDeposit += $dep;

                if ($isReturned) {
                    $totalReturned += $dep;
                } else {
                    $totalUnreturned += $dep;
                    $countUnreturned++;
                }

                $item['client_name'] = !empty($item['nama_pribadi']) ? $item['nama_pribadi'] : ($item['nama_perusahaan'] ?? '-');
                $item['formatted_deposit'] = 'Rp ' . number_format($dep, 0, ',', '.');
            }

            return $this->respond([
                'status'  => true,
                'message' => 'Data rekap deposit sewa berhasil dimuat',
                'summary' => [
                    'total_deposit'        => $totalDeposit,
                    'total_unreturned'     => $totalUnreturned,
                    'total_returned'       => $totalReturned,
                    'count_unreturned'     => $countUnreturned,
                    'formatted_unreturned' => 'Rp ' . number_format($totalUnreturned, 0, ',', '.'),
                ],
                'total'   => count($list),
                'data'    => $list,
            ]);
        } catch (\Throwable $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}