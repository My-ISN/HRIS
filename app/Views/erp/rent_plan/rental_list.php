<?php
// v_NO_CONFIRM_20260320

use CodeIgniter\I18n\Time;
use App\Models\UsersModel;
use App\Models\RentalModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;

$SystemModel = new SystemModel();
$UsersModel  = new UsersModel();
$ConstantsModel = new ConstantsModel();
$RentalModel = new RentalModel();

// Inisialisasi couriers_map (dikirim dari controller, fallback ke array kosong)
$couriers_map = $couriers_map ?? [];

// Rental yang punya >= 2 invoice (multi-periode/mis. perpanjangan): dipakai untuk label
// "Sudah bayar" pada daftar sewa (arahan Owner 2 Nov 2026 — hanya untuk yang punya 2 invoice
// DAN statusnya masih 'new'). Rental lain tetap menampilkan sisa hari / jumlah hari telat.
$multiBillingIds = [];
try {
    $dbMb = \Config\Database::connect();
    foreach ($dbMb->table('ci_rental_billings')
                 ->select('rental_id, COUNT(*) AS jml')
                 ->groupBy('rental_id')
                 ->having('jml >=', 2)
                 ->get()->getResultArray() as $mb) {
        $multiBillingIds[(int) $mb['rental_id']] = (int) $mb['jml'];
    }
} catch (\Throwable $e) {
    $multiBillingIds = [];
}

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
// Permission check berdasarkan role
$_uinf   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$_isComp = ($_uinf['user_type'] ?? '') == 'company';
$_isCli  = ($_uinf['user_type'] ?? '') === 'customer';

// Load WhatsApp Bot config status
$botConfigPath = FCPATH . '../../bot/bot_config.json';
$bot_active = true;
if (file_exists($botConfigPath)) {
    $cfg = json_decode(file_get_contents($botConfigPath), true);
    $bot_active = isset($cfg['bot_active']) ? (bool)$cfg['bot_active'] : true;
}

// Customer pakai RolesModel (ci_staff_roles), staff pakai staff_role_resource()
if ($_isCli) {
    $RolesModel = new \App\Models\RolesModel();
    $customerRole = $RolesModel->where('role_id', $_uinf['user_role_id'])->first();
    $_res = !empty($customerRole['role_resources']) ? explode(',', $customerRole['role_resources']) : [];
} else {
    $_res = staff_role_resource();
}

$_hasViewAll = $_isComp || in_array('rental1', $_res);
$_canCre    = in_array('rental2', $_res) || $_isComp || ($_isCli && in_array('rental_client', $_res));
$_canEdit      = in_array('rental3', $_res) || $_isComp;
$_canChangeBayar = !$_isCli && ($_isComp || in_array('rental_det_bayar', $_res) || in_array('rental3', $_res));
$_canDel       = in_array('rental4', $_res) || $_isComp;
$_canStats  = $_isComp || in_array('rental_stats', $_res);
$_canIncome = $_isComp || in_array('rental_stats', $_res);
$_canLaptop = $_isComp || in_array('rental_unit_laptop', $_res);
$_canTabNew = $_isComp || $_isCli || in_array('rental_tab_new', $_res);
$_canTabPnd = $_isComp || in_array('rental_tab_pending', $_res);
$_canTabMsl = $_isComp || in_array('rental_tab_masalah', $_res);
$_canTabOld = $_isComp || in_array('rental_tab_completed', $_res);
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user_info_raw = $UsersModel->find($usession['sup_user_id']);
$user_info  = is_object($user_info_raw) ? (array)$user_info_raw : $user_info_raw;

function getStatusColor($due_date)
{
  $today = date('Y-m-d');
  $diff = (strtotime($due_date) - strtotime($today)) / 86400;

  if ($diff < 0) {
    return '<span style="width:12px; height:12px; border-radius:50%; background:red; display:inline-block; margin-right:5px;"></span>';
  } elseif ($diff <= 3) {
    return '<span style="width:12px; height:12px; border-radius:50%; background:orange; display:inline-block; margin-right:5px;"></span>';
  } elseif ($diff <= 7) {
    return '<span style="width:12px; height:12px; border-radius:50%; background:yellow; display:inline-block; margin-right:5px;"></span>';
  } else {
    return '<span style="width:12px; height:12px; border-radius:50%; background:green; display:inline-block; margin-right:5px;"></span>';
  }
}

if (!function_exists('renderDepositBadge')) {
    function renderDepositBadge($dep_val, $dep_sts = 'belum', $size = 10, $padding = '2px 6px') {
        if ($dep_val == 0) {
            return '<span class="badge badge-light-secondary" style="font-size:' . $size . 'px;font-weight:600;padding:' . $padding . ';border:1px solid #cbd5e1;background:#f8fafc;color:#64748b;" title="Tanpa Deposit (Rp 0)">'
                . '<i class="fas fa-file-alt mr-1 text-secondary"></i>Tanpa Deposit'
                . '</span>';
        } elseif ($dep_val >= 1000000) {
            $depJtText = 'Rp ' . rtrim(rtrim(number_format($dep_val / 1000000, 1, ',', '.'), '0'), ',') . 'jt';
            if ($dep_sts === 'sudah') {
                return '<span class="badge badge-light-success" style="font-size:' . $size . 'px;font-weight:600;padding:' . $padding . ';border:1px solid #bbf7d0;" title="Deposit Rp ' . number_format($dep_val, 0, ',', '.') . ' sudah dikembalikan">'
                    . '<i class="fas fa-check-circle mr-1 text-success"></i>Dep: ' . $depJtText . ' (Kembali)'
                    . '</span>';
            } else {
                return '<span class="badge badge-light-info" style="font-size:' . $size . 'px;font-weight:600;padding:' . $padding . ';border:1px solid #bae6fd;background:#f0f9ff;color:#0369a1;" title="Deposit KTP + Rp ' . number_format($dep_val, 0, ',', '.') . ' belum dikembalikan">'
                    . '<i class="fas fa-id-card mr-1 text-info"></i>Dep: ' . $depJtText
                    . '</span>';
            }
        } else {
            if ($dep_sts === 'sudah') {
                return '<span class="badge badge-light-success" style="font-size:' . $size . 'px;font-weight:600;padding:' . $padding . ';border:1px solid #bbf7d0;" title="Deposit sudah dikembalikan">'
                    . '<i class="fas fa-check-circle mr-1 text-success"></i>Dep: Rp ' . number_format($dep_val, 0, ',', '.') . ' (Kembali)'
                    . '</span>';
            } else {
                return '<span class="badge badge-light-warning" style="font-size:' . $size . 'px;font-weight:600;padding:' . $padding . ';border:1px solid #fef08a;" title="Deposit belum dikembalikan">'
                    . '<i class="fas fa-shield-alt mr-1 text-warning"></i>Dep: Rp ' . number_format($dep_val, 0, ',', '.')
                    . '</span>';
            }
        }
    }
}

if (!function_exists('renderPaymentStatusIcon')) {
    function renderPaymentStatusIcon($bayar, $sisa = null) {
        if ($bayar === 'sudah') {
            return '<span class="status-box sb-success" title="Lunas"><i class="feather icon-check-circle"></i></span>';
        } elseif ($bayar === 'sebagian') {
            $title = $sisa !== null ? 'Sebagian (Kurang Rp ' . number_format($sisa, 0, ',', '.') . ')' : 'Sebagian';
            return '<span class="status-box" style="background:#fff7ed;color:#ea580c;border-color:#fed7aa;" title="' . $title . '"><i class="feather icon-percent"></i></span>';
        } else {
            return '<span class="status-box sb-warning" title="Belum Bayar"><i class="feather icon-clock"></i></span>';
        }
    }
}

if (!function_exists('renderQuickPayBadge')) {
    function renderQuickPayBadge(array $row, float $totalHarga, string $clientName, bool $canEditPay) {
        $bayar   = (string) ($row['status_pembayaran'] ?? 'belum');
        $dibayar = (float) ($row['jumlah_dibayar'] ?? 0);
        $sisa    = max(0, $totalHarga - $dibayar);

        if ($bayar === 'sudah') {
            $cls   = 'sb-success';
            $style = '';
            $icon  = 'icon-check-circle';
            $label = 'Lunas';
        } elseif ($bayar === 'sebagian') {
            $cls   = '';
            $style = 'background:#fff7ed;color:#ea580c;border-color:#fed7aa;';
            $icon  = 'icon-percent';
            $label = 'Sebagian' . ($sisa > 0 ? ' (Kurang Rp ' . number_format($sisa, 0, ',', '.') . ')' : '');
        } else {
            $cls   = 'sb-warning';
            $style = '';
            $icon  = 'icon-clock';
            $label = 'Belum Bayar';
        }

        if (!$canEditPay) {
            return '<span class="status-box ' . $cls . '" style="' . $style . '" title="' . esc($label) . '"><i class="feather ' . $icon . '"></i></span>';
        }

        $rid     = (int) ($row['rental_id'] ?? 0);
        $invoice = (string) ($row['invoice_number'] ?? '-');
        return '<button type="button" class="status-box ' . $cls . ' btn-quick-pay-status"'
            . ' style="' . $style . 'cursor:pointer;"'
            . ' data-rental-id="' . $rid . '"'
            . ' data-client="' . esc($clientName) . '"'
            . ' data-invoice="' . esc($invoice) . '"'
            . ' data-status="' . esc($bayar) . '"'
            . ' data-total="' . (int) round($totalHarga) . '"'
            . ' data-paid="' . (int) round($dibayar) . '"'
            . ' title="' . esc($label) . ' — Klik untuk ubah status pembayaran">'
            . '<i class="feather ' . $icon . '"></i>'
            . '</button>';
    }
}

if (!function_exists('renderPendingVerificationBar')) {
    /**
     * Hitung skor verifikasi data penyewa Pending (1-100) untuk meminimalkan input asal (#6028).
     */
    function renderPendingVerificationBar(array $r): string {
        $score  = 0;
        $issues = [];

        $nama = trim((string)($r['nama_pribadi'] ?: ($r['nama_perusahaan'] ?? '')));
        if (mb_strlen($nama) >= 3 && preg_match('/[a-zA-Z]{3,}/', $nama)) {
            $score += 10;
        } else {
            $issues[] = 'Nama tidak valid/terlalu pendek';
        }

        $jenis = strtolower((string)($r['jenis_sewa'] ?? 'pribadi'));
        $nik   = preg_replace('/\D/', '', (string)($r['nik_pribadi'] ?? ''));
        if ($jenis === 'perusahaan') {
            $npwp = preg_replace('/\D/', '', (string)($r['npwp'] ?? $nik));
            if (strlen($npwp) >= 10 && !preg_match('/^(\d)\1{7,}$/', $npwp)) {
                $score += 15;
            } else {
                $issues[] = 'NPWP/identitas perusahaan lemah';
            }
        } else {
            if (strlen($nik) === 16 && !preg_match('/^(\d)\1{10,}$/', $nik)) {
                $score += 15;
            } else {
                $issues[] = 'NIK belum 16 digit valid';
            }
        }

        $wa = preg_replace('/\D/', '', (string)($r['whatsapp'] ?? ''));
        if (strlen($wa) >= 10 && strlen($wa) <= 15 && !preg_match('/^(\d)\1{6,}$/', $wa)) {
            $score += 15;
        } else {
            $issues[] = 'No. WA tidak valid';
        }

        $emg = preg_replace('/\D/', '', (string)($r['emergency_contact_number'] ?? ''));
        if (strlen($emg) >= 10 && strlen($emg) <= 15 && !preg_match('/^(\d)\1{6,}$/', $emg) && $emg !== $wa) {
            $score += 15;
        } else {
            $issues[] = ($emg !== '' && $emg === $wa) ? 'HP darurat sama dengan WA' : 'HP darurat belum valid';
        }

        $dom = trim((string)($r['domisili'] ?? ''));
        $prov = trim((string)($r['provinsi_ktp'] ?? ''));
        $kab  = trim((string)($r['kabupaten_ktp'] ?? ''));
        if (mb_strlen($dom) >= 10 && ($prov !== '' || $kab !== '')) {
            $score += 15;
        } else {
            $issues[] = 'Alamat domisili/KTP kurang lengkap';
        }

        $uploadBase = FCPATH . 'uploads/rentals/';
        $ktpFile = trim((string)($r['file_ktp'] ?? ''));
        $ktpPath = $ktpFile !== '' ? $uploadBase . $ktpFile : '';
        if ($ktpFile !== '' && is_file($ktpPath) && filesize($ktpPath) >= 15360) {
            $score += 15;
        } else {
            $issues[] = $ktpFile === '' ? 'KTP belum diupload' : 'Dokumen KTP terlalu kecil/asal (<15KB)';
        }

        $validExtraDocs = 0;
        foreach (['foto_jaminan1', 'foto_jaminan2', 'foto_jaminan3', 'foto_jaminan4'] as $col) {
            $fn = trim((string)($r[$col] ?? ''));
            if ($fn !== '' && is_file($uploadBase . $fn) && filesize($uploadBase . $fn) >= 15360) {
                $validExtraDocs++;
            }
        }
        if ($validExtraDocs >= 2) {
            $score += 15;
        } elseif ($validExtraDocs === 1) {
            $score += 8;
            $issues[] = 'Dokumen jaminan baru 1 valid';
        } else {
            $issues[] = 'Dokumen jaminan kosong/asal (<15KB)';
        }

        $score = max(1, min(100, $score));
        if ($score >= 80) {
            $color = '#16a34a'; $bg = '#dcfce7'; $lbl = 'Kuat';
        } elseif ($score >= 50) {
            $color = '#d97706'; $bg = '#fef3c7'; $lbl = 'Sedang';
        } else {
            $color = '#dc2626'; $bg = '#fee2e2'; $lbl = 'Lemah';
        }

        $tip = empty($issues) ? 'Semua data & dokumen valid (100/100)' : ('Perlu cek: ' . implode(', ', $issues));
        return '<div class="mt-1" title="' . esc($tip) . '" style="max-width:170px;cursor:help;">'
            . '<div class="d-flex justify-content-between align-items-center" style="font-size:9.5px;font-weight:700;color:' . $color . ';margin-bottom:2px;">'
            . '<span>Verifikasi: ' . $lbl . '</span><span>' . $score . '/100</span>'
            . '</div>'
            . '<div style="height:5px;background:#e2e8f0;border-radius:99px;overflow:hidden;">'
            . '<div style="width:' . $score . '%;height:100%;background:' . $color . ';border-radius:99px;"></div>'
            . '</div>'
            . '</div>';
    }
}

$blocked_list    = [];
$blocked_wa_map  = [];
$blocked_nik_map = [];
try {
    $db_blk = \Config\Database::connect();
    if ($db_blk->tableExists('ci_rental_blacklist')) {
        $blocked_list = $db_blk->table('ci_rental_blacklist')->where('is_active', 1)->orderBy('id', 'DESC')->get()->getResultArray() ?: [];
        foreach ($blocked_list as $bl) {
            $bWa = preg_replace('/\D/', '', (string)($bl['whatsapp'] ?? ''));
            $bNik = trim((string)($bl['nik'] ?? ''));
            if ($bWa !== '') $blocked_wa_map[$bWa] = $bl;
            if ($bNik !== '') $blocked_nik_map[$bNik] = $bl;
        }
    }
} catch (\Throwable $e) {}

if (!function_exists('isRentalBlocked')) {
    function isRentalBlocked(array $r, array $waMap, array $nikMap): ?array {
        $wa = preg_replace('/\D/', '', (string)($r['whatsapp'] ?? ''));
        if ($wa !== '' && isset($waMap[$wa])) return $waMap[$wa];
        $nik = trim((string)($r['nik_pribadi'] ?? ''));
        if ($nik !== '' && isset($nikMap[$nik])) return $nikMap[$nik];
        return null;
    }
}

// Get date range & search parameters
$request = \Config\Services::request();
$start_date = isset($start_date) ? $start_date : $request->getGet('start_date');
$end_date = isset($end_date) ? $end_date : $request->getGet('end_date');
$search_client = isset($search_client) ? $search_client : trim($request->getGet('search_client') ?? $request->getGet('search') ?? '');

// Get rental data
if ($_uinf['user_type'] == 'customer') {
  // Customer: lihat data milik sendiri saja
  $mkBase = function($status) use ($RentalModel, $usession, $start_date, $end_date, $search_client) {
    if (is_array($status)) {
      $q = $RentalModel->whereIn('status', $status);
    } else {
      $q = $RentalModel->where('status', $status);
    }
    $q->where('renter_id', $usession['sup_user_id']);
    if (!empty($start_date)) {
      $q->where('invoice_date >=', $start_date);
    }
    if (!empty($end_date)) {
      $q->where('invoice_date <=', $end_date);
    }
    if (!empty($search_client)) {
      $q->groupStart()
        ->like('nama_pribadi', $search_client)
        ->orLike('nama_perusahaan', $search_client)
        ->orLike('invoice_number', $search_client)
        ->orLike('no_ktp', $search_client)
        ->orLike('whatsapp', $search_client)
        ->groupEnd();
    }
    $six_hours_ago_base = date('Y-m-d H:i:s', strtotime('-6 hours'));
    return $q->orderBy("(created_at >= '{$six_hours_ago_base}')", 'DESC', false)
      ->orderBy('created_at', 'DESC')
      ->findAll();
  };
  $rentals           = $mkBase('new');
  $rentals_completed = $mkBase('completed');
  $rentals_masalah   = $mkBase('masalah');
  $rentals_pending   = $mkBase(['pending', 'confirmed', 'aktif']);

  $mkCount = function($status = null, $jenis_sewa = null) use ($RentalModel, $usession, $start_date, $end_date, $search_client) {
    $q = $RentalModel->where('renter_id', $usession['sup_user_id']);
    if ($status) {
      if (is_array($status)) {
        $q->whereIn('status', $status);
      } else {
        $q->where('status', $status);
      }
    }
    if ($jenis_sewa) $q->where('jenis_sewa', $jenis_sewa);
    if (!empty($start_date)) $q->where('invoice_date >=', $start_date);
    if (!empty($end_date)) $q->where('invoice_date <=', $end_date);
    if (!empty($search_client)) {
      $q->groupStart()
        ->like('nama_pribadi', $search_client)
        ->orLike('nama_perusahaan', $search_client)
        ->orLike('invoice_number', $search_client)
        ->orLike('no_ktp', $search_client)
        ->orLike('whatsapp', $search_client)
        ->groupEnd();
    }
    return $q->countAllResults();
  };

  $total_rentals = $mkCount();
  $pending   = $mkCount('pending');
  $confirmed = $mkCount('confirmed');
  $completed = $mkCount('completed');
  
  // New Stats (Staff/Customer) — periode berjalan (default bulan ini)
  $db = \Config\Database::connect();
  $income_start = !empty($start_date) ? date('Y-m-d', strtotime($start_date)) : date('Y-m-01');
  $income_end   = !empty($end_date) ? date('Y-m-d', strtotime($end_date)) : date('Y-m-t');
  $income_query = $db->table('ci_invoices i')
    ->selectSum('i.grand_total')
    ->join('ci_rentals r', 'i.rental_id = r.rental_id')
    ->where('i.client_id', $usession['sup_user_id'])
    ->where('i.rental_id >', 0)
    ->where('i.status', 1)
    ->where('r.invoice_date >=', $income_start)
    ->where('r.invoice_date <=', $income_end . ' 23:59:59');
  $income_row = $income_query->get()->getRow();
  $income = $income_row ? $income_row->grand_total : 0;
  
  $client_pribadi = $mkCount('new', 'pribadi');
  $client_perusahaan = $mkCount('new', 'perusahaan');
  
  $laptop_query = $RentalModel->selectSum('total_laptop')->where('renter_id', $usession['sup_user_id']);
  if (!empty($start_date)) $laptop_query->where('invoice_date >=', $start_date);
  if (!empty($end_date)) $laptop_query->where('invoice_date <=', $end_date);
  $laptop_row = $laptop_query->get()->getRow();
  $jumlah_laptop = $laptop_row ? $laptop_row->total_laptop : 0;
  
  // Belum Bayar = tagihan yang masih berjalan (new/confirmed) & belum dibayar
  $no_paid_query = $RentalModel->where('renter_id', $usession['sup_user_id'])
    ->whereIn('status', ['new', 'confirmed'])
    ->where('status_pembayaran', 'belum');
  if (!empty($start_date)) $no_paid_query->where('invoice_date >=', $start_date);
  if (!empty($end_date)) $no_paid_query->where('invoice_date <=', $end_date);
  $no_paid = $no_paid_query->countAllResults();
  $net_pribadi = 0;
  $net_perusahaan = 0;

} else {
  // Company: lihat semua data
  $mkBaseCompany = function($status) use ($RentalModel, $start_date, $end_date, $search_client) {
    if (is_array($status)) {
      $q = $RentalModel->whereIn('status', $status);
    } else {
      $q = $RentalModel->where('status', $status);
    }
    if (!empty($start_date)) {
      $q->where('invoice_date >=', $start_date);
    }
    if (!empty($end_date)) {
      $q->where('invoice_date <=', $end_date);
    }
    if (!empty($search_client)) {
      $q->groupStart()
        ->like('nama_pribadi', $search_client)
        ->orLike('nama_perusahaan', $search_client)
        ->orLike('invoice_number', $search_client)
        ->orLike('no_ktp', $search_client)
        ->orLike('whatsapp', $search_client)
        ->groupEnd();
    }
    $six_hours_ago_co = date('Y-m-d H:i:s', strtotime('-6 hours'));
    return $q->orderBy("(created_at >= '{$six_hours_ago_co}')", 'DESC', false)
      ->orderBy('(invoice_due_date >= CURDATE())', 'DESC', false)
      ->orderBy('invoice_due_date', 'ASC')
      ->findAll();
  };

  $rentals           = $mkBaseCompany('new');
  $rentals_completed = $mkBaseCompany('completed');
  $rentals_masalah   = $mkBaseCompany('masalah');
  $rentals_pending   = $mkBaseCompany(['pending', 'confirmed', 'aktif']);

  $mkCountCompany = function($status = null, $jenis_sewa = null) use ($RentalModel, $start_date, $end_date, $search_client) {
    $q = $RentalModel;
    if ($status) {
      if (is_array($status)) {
        $q = $q->whereIn('status', $status);
      } else {
        $q = $q->where('status', $status);
      }
    }
    if ($jenis_sewa) $q = $q->where('jenis_sewa', $jenis_sewa);
    if (!empty($start_date)) $q->where('invoice_date >=', $start_date);
    if (!empty($end_date)) $q->where('invoice_date <=', $end_date);
    if (!empty($search_client)) {
      $q->groupStart()
        ->like('nama_pribadi', $search_client)
        ->orLike('nama_perusahaan', $search_client)
        ->orLike('invoice_number', $search_client)
        ->orLike('no_ktp', $search_client)
        ->orLike('whatsapp', $search_client)
        ->groupEnd();
    }
    return $q->countAllResults();
  };

  $total_rentals = $mkCountCompany();
  $pending       = $mkCountCompany('pending');
  $confirmed     = $mkCountCompany('confirmed');
  $completed     = $mkCountCompany('completed');
  
  // ── Pendapatan (Income): periode berjalan (default bulan ini), NET ongkir ──
  // Sebelumnya angka kartu = SUM ci_invoices seluruh masa sementara rincian Pribadi/PT
  // dihitung bulan ini → total tidak nyambung dengan rinciannya. Sekarang satu sumber angka.
  $db = \Config\Database::connect();
  $company_id = $user_info['user_type'] === 'staff' ? $user_info['company_id'] : $usession['sup_user_id'];
  $income_start = !empty($start_date) ? date('Y-m-d', strtotime($start_date)) : date('Y-m-01');
  $income_end   = !empty($end_date) ? date('Y-m-d', strtotime($end_date)) : date('Y-m-t');

  $netIncomeByCat = function ($cat_id) use ($db, $company_id, $income_start, $income_end) {
    $row = $db->query(
      "SELECT COALESCE(SUM(t.amount - COALESCE(r.biaya_kirim, 0)), 0) as total
       FROM ci_finance_transactions t
       LEFT JOIN ci_rentals r ON t.reference = r.invoice_number
       WHERE t.company_id = ?
         AND t.transaction_type = 'income'
         AND t.entity_category_id = ?
         AND t.transaction_date >= ?
         AND t.transaction_date <= ?",
      [$company_id, $cat_id, $income_start, $income_end . ' 23:59:59']
    )->getRow();
    return $row ? (float)$row->total : 0;
  };

  // Net Income Pribadi (177) dan Perusahaan (178) untuk periode berjalan
  $net_pribadi    = $netIncomeByCat(177);
  $net_perusahaan = $netIncomeByCat(178);
  $income         = $net_pribadi + $net_perusahaan;
  
  $client_pribadi = $mkCountCompany('new', 'pribadi');
  $client_perusahaan = $mkCountCompany('new', 'perusahaan');
  
  $laptop_query = $RentalModel->selectSum('total_laptop');
  if (!empty($start_date)) $laptop_query->where('invoice_date >=', $start_date);
  if (!empty($end_date)) $laptop_query->where('invoice_date <=', $end_date);
  $laptop_row = $laptop_query->get()->getRow();
  $jumlah_laptop = $laptop_row ? (int)$laptop_row->total_laptop : 0;
  
  // Belum Bayar = tagihan yang masih berjalan (new/confirmed) & belum dibayar
  $no_paid_query = $RentalModel->whereIn('status', ['new', 'confirmed'])
    ->where('status_pembayaran', 'belum');
  if (!empty($start_date)) $no_paid_query->where('invoice_date >=', $start_date);
  if (!empty($end_date)) $no_paid_query->where('invoice_date <=', $end_date);
  $no_paid = $no_paid_query->countAllResults();
}

// ── Total Akumulasi Deposit Client (Laptop Belum Dikembalikan) ──────────────
$db_dep = \Config\Database::connect();
$dep_q = $db_dep->table('ci_rentals')
    ->where('status', 'new');

if ($_uinf['user_type'] === 'customer') {
    $dep_q->where('renter_id', $usession['sup_user_id']);
}
if (!empty($start_date)) {
    $dep_q->where('invoice_date >=', $start_date);
}
if (!empty($end_date)) {
    $dep_q->where('invoice_date <=', $end_date);
}
if (!empty($search_client)) {
    $dep_q->groupStart()
        ->like('nama_pribadi', $search_client)
        ->orLike('nama_perusahaan', $search_client)
        ->orLike('invoice_number', $search_client)
        ->orLike('no_ktp', $search_client)
        ->orLike('whatsapp', $search_client)
        ->groupEnd();
}

$unreturned_rentals_list = $dep_q->get()->getResultArray();

$deposit_pribadi_unreturned    = 0;
$deposit_perusahaan_unreturned = 0;
$count_unreturned_clients      = 0;
$count_unreturned_units        = 0;

foreach ($unreturned_rentals_list as $ur) {
    if (($ur['status_deposit'] ?? 'belum') === 'sudah') {
        continue;
    }
    // SUM langsung dari kolom jumlah_deposit (tanpa fallback 700rb lagi)
    $dep_val = isset($ur['jumlah_deposit']) ? (float)$ur['jumlah_deposit'] : 0;

    if ($dep_val > 0) {
        $count_unreturned_clients++;
        if (($ur['jenis_sewa'] ?? 'pribadi') === 'perusahaan') {
            $deposit_perusahaan_unreturned += $dep_val;
        } else {
            $deposit_pribadi_unreturned += $dep_val;
        }
    }
    $count_unreturned_units += max(1, (int)($ur['total_laptop'] ?? 1));
}

// Total = SUM murni dari jumlah_deposit (ci_rentals), untuk rental aktif/belum kembali
$auto_total_deposit = $deposit_pribadi_unreturned + $deposit_perusahaan_unreturned;

// ── Override manual (khusus Super Admin) ───────────────────────
$depositOverridePath = FCPATH . '../../bot/deposit_override.json';
$deposit_override_active = false;
$deposit_override_value  = 0;
if (file_exists($depositOverridePath)) {
    $ov = json_decode(file_get_contents($depositOverridePath), true);
    if (!empty($ov['active'])) {
        $deposit_override_active = true;
        $deposit_override_value  = (float)($ov['value'] ?? 0);
    }
}
$total_unreturned_deposit = $deposit_override_active ? $deposit_override_value : $auto_total_deposit;

$active = $confirmed;
$pending_client = $pending;

// Stok per laptop dari mas_laptop
$stok_laptops = $db->table('mas_laptop')
    ->select('kode_laptop, nama_laptop, stok')
    ->orderBy('nama_laptop', 'ASC')
    ->get()->getResultArray();

// Paths for file_ktp uploads
$thumbPath   = FCPATH . 'uploads/rentals/';
$thumbUrl    = base_url('uploads/rentals/');
$placeholder = base_url('assets/images/placeholder.png');

$jaminan = $ConstantsModel
  ->where('company_id', $user_info['user_type'] === 'staff' ? $user_info['company_id'] : $usession['sup_user_id'])
  ->where('type', 'guarantee')
  ->orderBy('constants_id', 'ASC')
  ->findAll();

if (!function_exists('renderPinnedBadge')) {
    // $isExtend: true jika rental ini hasil PERPANJANGAN (bukan client baru) — badge disembunyikan.
    function renderPinnedBadge($created_at, $isExtend = false) {
        if ($isExtend) return '';
        $sixHoursAgo = date('Y-m-d H:i:s', strtotime('-6 hours'));
        if (!empty($created_at) && $created_at >= $sixHoursAgo) {
            $timeFormatted = date('H:i', strtotime($created_at));
            return '<span class="badge badge-danger ml-1" style="font-size:8px; border-radius:50%; font-weight:700; width:15px; height:15px; min-width:15px; padding:0; display:inline-flex; align-items:center; justify-content:center; background:linear-gradient(135deg, #ef4444, #f97316); color:#fff; vertical-align:middle; box-shadow:0 1px 4px rgba(239,68,68,0.25);" title="Client Baru — dibuat ' . $timeFormatted . '"><i class="fas fa-thumbtack" style="font-size:7px;"></i></span>';
        }
        return '';
    }
}

if (!function_exists('renderGroupPinnedBadge')) {
    function renderGroupPinnedBadge($group) {
        $sixHoursAgo = date('Y-m-d H:i:s', strtotime('-6 hours'));
        foreach ($group as $it) {
            // Lewati unit hasil perpanjangan — bukan client baru, jangan ditandai Pinned.
            if (!empty($it['rental']['is_extend'])) continue;
            $cAt = $it['rental']['created_at'] ?? '';
            if (!empty($cAt) && $cAt >= $sixHoursAgo) {
                $timeFormatted = date('H:i', strtotime($cAt));
                return '<span class="badge badge-danger ml-1" style="font-size:8px; border-radius:50%; font-weight:700; width:15px; height:15px; min-width:15px; padding:0; display:inline-flex; align-items:center; justify-content:center; background:linear-gradient(135deg, #ef4444, #f97316); color:#fff; vertical-align:middle; box-shadow:0 1px 4px rgba(239,68,68,0.25);" title="Client Baru — dibuat ' . $timeFormatted . '"><i class="fas fa-thumbtack" style="font-size:7px;"></i></span>';
            }
        }
        return '';
    }
}

if (!function_exists('groupRentalsByClient')) {
    function groupRentalsByClient($rentals, $UsersModel) {
        $grouped = [];
        $sixHoursAgo = date('Y-m-d H:i:s', strtotime('-6 hours'));

        foreach ($rentals as $r) {
            $cust_raw = !empty($r['renter_id']) ? $UsersModel->find($r['renter_id']) : null;
            $cust = is_object($cust_raw) ? (array)$cust_raw : $cust_raw;

            if (!empty($r['nama_pribadi'])) {
                $client_name = strtoupper(esc($r['nama_pribadi']));
            } elseif (!empty($r['nama_perusahaan'])) {
                $client_name = strtoupper(esc($r['nama_perusahaan']));
            } elseif ($cust) {
                $client_name = strtoupper(esc($cust['first_name'] . ' ' . $cust['last_name']));
            } elseif (!empty($r['id_customer_native'])) {
                $client_name = strtoupper(esc($r['id_customer_native']));
            } else {
                $client_name = '-';
            }

            $grouped[$client_name][] = [
                'rental' => $r,
                'client_name' => $client_name,
                'cust' => $cust
            ];
        }

        // ── Pinned grouping: Client yang dibuat dalam 6 jam terakhir dari waktu sekarang otomatis tampil di paling atas (pinned) (Task #5709) ──
        $pinned = [];
        $regular = [];

        foreach ($grouped as $client_name => $items) {
            $is_pinned = false;
            $max_created = '';

            foreach ($items as $it) {
                $cAt = $it['rental']['created_at'] ?? '';
                if (!empty($cAt)) {
                    if ($cAt > $max_created) {
                        $max_created = $cAt;
                    }
                    if ($cAt >= $sixHoursAgo) {
                        $is_pinned = true;
                    }
                }
            }

            if ($is_pinned) {
                $pinned[$client_name] = [
                    'items'       => $items,
                    'max_created' => $max_created,
                ];
            } else {
                $regular[$client_name] = $items;
            }
        }

        // Urutkan grup pinned berdasarkan created_at terbaru
        uasort($pinned, function($a, $b) {
            return strcmp($b['max_created'], $a['max_created']);
        });

        $final_grouped = [];
        foreach ($pinned as $name => $pData) {
            $final_grouped[$name] = $pData['items'];
        }
        foreach ($regular as $name => $items) {
            $final_grouped[$name] = $items;
        }

        return $final_grouped;
    }
}

$grouped_new = groupRentalsByClient($rentals, $UsersModel);
$grouped_pending = groupRentalsByClient($rentals_pending, $UsersModel);
$grouped_masalah = groupRentalsByClient($rentals_masalah, $UsersModel);
$grouped_completed = groupRentalsByClient($rentals_completed, $UsersModel);
?>


<!-- Tabs restored, Kanban Board hidden as requested -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item active"> 
      <a href="<?= site_url('erp/rentals-list'); ?>" class="mb-3 nav-link"> 
        <span class="sw-done-icon feather icon-check-circle"></span> 
        <span class="sw-icon feather icon-layers"></span>
        Rent Plan
        <div class="text-muted small">Set up Rent Plan</div>
      </a> 
    </li>
    <?php if (in_array('projects_calendar', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <li class="nav-item clickable"> <a href="<?= site_url('erp/rentals/calendar'); ?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
          Calendar
          <div class="text-muted small">Projects Calendar</div>
        </a> </li>
    <?php } ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<style>
/* Stat Cards Styles like Bugs & Assets */
.exp-stat-card { background:#fff; border-radius:12px; padding:16px 20px; box-shadow:0 1px 5px rgba(0,0,0,.07); border: none; }
.exp-stat-label { font-size:11px; color:#8492a6; }
.exp-stat-value { font-size:22px; font-weight:700; margin-top:4px; }
.exp-stat-sub   { font-size:11px; color:#8492a6; margin-top:2px; }
</style>

<!-- Statistics Overview Cards (.exp-stat-card) -->
<div class="row mb-3">
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Total Sewa</div>
            <div class="exp-stat-value text-primary" id="card-total-rentals"><?= number_format($total_rentals ?? 0, 0, ',', '.') ?></div>
            <div class="exp-stat-sub">Semua transaksi sewa</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">New Client</div>
            <div class="exp-stat-value" style="color: #6366f1;" id="card-new-rentals"><?= number_format(count($rentals), 0, ',', '.') ?></div>
            <div class="exp-stat-sub">Permintaan sewa baru</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Sewa Berjalan (Pending)</div>
            <div class="exp-stat-value" style="color: #ffa940;" id="card-pending-rentals"><?= number_format(count($rentals_pending), 0, ',', '.') ?></div>
            <div class="exp-stat-sub">Unit sedang disewa</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Client Masalah</div>
            <div class="exp-stat-value" style="color: #ef4444;" id="card-masalah-rentals"><?= number_format(count($rentals_masalah), 0, ',', '.') ?></div>
            <div class="exp-stat-sub">Kendala pembayaran/unit</div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-sm-6 mb-2">
        <div class="exp-stat-card">
            <div class="exp-stat-label">Selesai (Old Client)</div>
            <div class="exp-stat-value" style="color: #10b981;" id="card-completed-rentals"><?= number_format(count($rentals_completed), 0, ',', '.') ?></div>
            <div class="exp-stat-sub">Sewa dikembalikan</div>
        </div>
    </div>
</div>

<?php
// Responsiveness for summary cards: if both income and laptop stats visible => 4 cards (col-xl-3), if only one visible => 2 cards (col-xl-6)
$statCardCol = ($_canIncome && $_canLaptop) ? 'col-xl-3 col-md-6' : 'col-xl-6 col-md-6';
?>

<?php if ($_canIncome || $_canLaptop): ?>
<!-- Dashboard Summary Cards (.exp-stat-card) -->
<div class="row mb-3">
  <?php if ($_canIncome): ?>
  <!-- Card 1: PENDAPATAN (INCOME) -->
  <div class="<?= $statCardCol ?> d-flex mb-3 mb-xl-0">
    <div class="exp-stat-card w-100 mb-0 d-flex flex-column justify-content-between">
      <div>
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="exp-stat-label" style="text-transform: uppercase; letter-spacing: 0.5px;">Pendapatan (Income)<?= (empty($start_date) && empty($end_date)) ? ' — ' . date('M Y') : ' — Periode Filter' ?></span>
          <div class="d-flex align-items-center" style="gap: 6px; flex-shrink: 0;">
            <button id="toggleMoneyBtn" type="button"
              title="Tampilkan / Sembunyikan Nominal"
              style="width: 32px; height: 32px; padding: 0; border-radius: 8px; border: 1px solid #e2e8f0; background: #fff; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; color: #64748b; font-size: 13px; transition: all .15s;"
              onmouseover="this.style.background='#f8fafc';this.style.borderColor='#cbd5e1'"
              onmouseout="this.style.background='#fff';this.style.borderColor='#e2e8f0'">
              <i class="fas fa-eye" id="global-toggle-icon"></i>
            </button>
            <div style="width: 32px; height: 32px; border-radius: 8px; background: #ecfdf5; border: 1px solid #d1fae5; display: flex; align-items: center; justify-content: center; color: #059669; font-size: 13px;">
              <i class="fas fa-money-bill-wave"></i>
            </div>
          </div>
        </div>
        <script>
        (function(){
          var icon = document.getElementById('global-toggle-icon');
          var hidden = localStorage.getItem('hide_income') === 'true';
          if (icon) {
            icon.className = hidden ? 'fas fa-eye-slash' : 'fas fa-eye';
          }
        })();
        </script>
        <div class="exp-stat-value" id="income-amount-display"
            data-income="Rp <?= number_format($income, 0, ',', '.') ?>"
            style="color: #0f172a; visibility:hidden;">—</div>
        <script>
        (function(){
          var el = document.getElementById('income-amount-display');
          var hidden = localStorage.getItem('hide_income') === 'true';
          if (el) {
            el.textContent = hidden ? 'Rp ••••••' : el.dataset.income;
            el.style.visibility = 'visible';
          }
        })();
        </script>
      </div>
      <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;" class="d-flex justify-content-between align-items-center flex-wrap gap-1">
        <div style="font-size: 11px; color: #64748b;">
          <i class="fas fa-user mr-1 text-info"></i>Pribadi: <strong id="pribadi-amount-display" data-pribadi="Rp <?= number_format($net_pribadi, 0, ',', '.') ?>" style="color:#334155; visibility:hidden;">—</strong>
          <script>
          (function(){
            var el = document.getElementById('pribadi-amount-display');
            var hidden = localStorage.getItem('hide_income') === 'true';
            if (el) {
              el.textContent = hidden ? 'Rp ••••••' : el.dataset.pribadi;
              el.style.visibility = 'visible';
            }
          })();
          </script>
        </div>
        <div style="font-size: 11px; color: #64748b;">
          <i class="fas fa-building mr-1 text-purple" style="color:#7c3aed;"></i>PT: <strong id="perusahaan-amount-display" data-perusahaan="Rp <?= number_format($net_perusahaan, 0, ',', '.') ?>" style="color:#334155; visibility:hidden;">—</strong>
          <script>
          (function(){
            var el = document.getElementById('perusahaan-amount-display');
            var hidden = localStorage.getItem('hide_income') === 'true';
            if (el) {
              el.textContent = hidden ? 'Rp ••••••' : el.dataset.perusahaan;
              el.style.visibility = 'visible';
            }
          })();
          </script>
        </div>
      </div>
    </div>
  </div>

  <!-- Card 2: TOTAL DEPOSIT (BELUM KEMBALI) -->
  <div class="<?= $statCardCol ?> d-flex mb-3 mb-xl-0">
    <div class="exp-stat-card w-100 mb-0 d-flex flex-column justify-content-between">
      <div>
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="exp-stat-label" style="text-transform: uppercase; letter-spacing: 0.5px;">
            Total Deposit (Aktif)
            <?php if ($_isComp): ?>
            <a href="#" onclick="openDepositOverrideModal(<?= (int)$auto_total_deposit ?>, <?= $deposit_override_active ? 'true' : 'false' ?>, <?= (int)$deposit_override_value ?>); return false;" title="Sesuaikan Manual" style="color:#94a3b8;margin-left:4px;">
              <i class="fas fa-pen" style="font-size:9px;"></i>
            </a>
            <?php endif; ?>
          </span>
          <div style="width: 32px; height: 32px; border-radius: 8px; background: #eff6ff; border: 1px solid #dbeafe; display: flex; align-items: center; justify-content: center; color: #2563eb; font-size: 13px;">
            <i class="fas fa-shield-alt"></i>
          </div>
        </div>
        <div class="exp-stat-value" id="deposit-amount-display"
            data-deposit="Rp <?= number_format($total_unreturned_deposit, 0, ',', '.') ?>"
            style="color: #0f172a; visibility:hidden;">—</div>
        <script>
        (function(){
          var el = document.getElementById('deposit-amount-display');
          var hidden = localStorage.getItem('hide_income') === 'true';
          if (el) {
            el.textContent = hidden ? 'Rp ••••••' : el.dataset.deposit;
            el.style.visibility = 'visible';
          }
        })();
        </script>
      </div>
      <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;" class="d-flex justify-content-between align-items-center flex-wrap gap-1">
        <div style="font-size: 11px; color: #64748b;">
          <i class="fas fa-user-shield mr-1 text-info"></i>Pribadi: <strong id="deposit-pribadi-display" data-pribadi-deposit="Rp <?= number_format($deposit_pribadi_unreturned, 0, ',', '.') ?>" style="color:#334155; visibility:hidden;">—</strong>
          <script>
          (function(){
            var el = document.getElementById('deposit-pribadi-display');
            var hidden = localStorage.getItem('hide_income') === 'true';
            if (el) {
              el.textContent = hidden ? 'Rp ••••••' : el.dataset.pribadiDeposit;
              el.style.visibility = 'visible';
            }
          })();
          </script>
        </div>
        <div style="font-size: 11px; color: #64748b;">
          <i class="fas fa-building mr-1 text-purple" style="color:#7c3aed;"></i>PT: <strong id="deposit-perusahaan-display" data-perusahaan-deposit="Rp <?= number_format($deposit_perusahaan_unreturned, 0, ',', '.') ?>" style="color:#334155; visibility:hidden;">—</strong>
          <script>
          (function(){
            var el = document.getElementById('deposit-perusahaan-display');
            var hidden = localStorage.getItem('hide_income') === 'true';
            if (el) {
              el.textContent = hidden ? 'Rp ••••••' : el.dataset.perusahaanDeposit;
              el.style.visibility = 'visible';
            }
          })();
          </script>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($_canLaptop): ?>
  <!-- Card 3: STATUS UNIT LAPTOP -->
  <div class="<?= $statCardCol ?> d-flex mb-3 mb-xl-0">
    <div class="exp-stat-card w-100 mb-0 d-flex flex-column justify-content-between">
      <div>
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="exp-stat-label" style="text-transform: uppercase; letter-spacing: 0.5px;">Laptop Belum Kembali</span>
          <div style="width: 32px; height: 32px; border-radius: 8px; background: #fffbeb; border: 1px solid #fef3c7; display: flex; align-items: center; justify-content: center; color: #d97706; font-size: 13px;">
            <i class="fas fa-laptop"></i>
          </div>
        </div>
        <div class="d-flex align-items-baseline">
          <div class="exp-stat-value" style="color: #d97706 !important;">
            <?= $count_unreturned_units ?>
          </div>
          <span class="ml-2 font-weight-bold" style="font-size: 13px; color: #d97706;">Unit Disewa</span>
          <span class="ml-1 text-muted" style="font-size: 11px;">(<?= $count_unreturned_clients ?> Client)</span>
        </div>
      </div>
      <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;" class="d-flex justify-content-between align-items-center">
        <div style="font-size: 11px; color: #64748b;">
          <i class="fas fa-warehouse mr-1 text-secondary"></i>Total Unit: <strong style="color:#334155;"><?= $jumlah_laptop ?></strong>
        </div>
        <div style="font-size: 11px; color: #64748b;">
          <i class="fas fa-clock mr-1 text-warning"></i>Pending: <strong style="color:#334155;"><?= $pending_client ?></strong>
        </div>
      </div>
    </div>
  </div>

  <!-- Card 4: CLIENT & TAGIHAN -->
  <div class="<?= $statCardCol ?> d-flex mb-3 mb-xl-0">
    <div class="exp-stat-card w-100 mb-0 d-flex flex-column justify-content-between">
      <div>
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="exp-stat-label" style="text-transform: uppercase; letter-spacing: 0.5px;">Client & Tagihan</span>
          <div style="width: 32px; height: 32px; border-radius: 8px; background: #fdf2f8; border: 1px solid #fce7f3; display: flex; align-items: center; justify-content: center; color: #db2777; font-size: 13px;">
            <i class="fas fa-users"></i>
          </div>
        </div>
        <div class="d-flex align-items-baseline">
          <div class="exp-stat-value" style="color: #0f172a;">
            <?= $client_pribadi + $client_perusahaan ?>
          </div>
          <span class="ml-2 font-weight-bold text-muted" style="font-size: 13px;">Client Baru</span>
          <span class="ml-1 text-muted" style="font-size: 11px;">(<?= $client_pribadi ?> Pribadi, <?= $client_perusahaan ?> PT)</span>
        </div>
      </div>
      <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;" class="d-flex justify-content-between align-items-center">
        <div style="font-size: 11px; color: #64748b;">
          <i class="fas fa-user-check mr-1 text-success"></i>Aktif: <strong style="color:#334155;"><?= $active ?></strong>
        </div>
        <div style="font-size: 11px; color: #e11d48;">
          <i class="fas fa-file-invoice-dollar mr-1"></i>Belum Bayar: <strong style="color:#e11d48;"><?= $no_paid ?></strong>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
</div>
<?php endif; ?>

<?php if (!$_isCli && $_canLaptop && !empty($stok_laptops)): ?>
<div class="row mb-3">
  <?php foreach ($stok_laptops as $sl): ?>
  <?php
    $stok = (int)($sl['stok'] ?? 0);
    $stokColor = $stok == 0 ? '#ef4444' : ($stok <= 1 ? '#f59e0b' : '#22c55e');
    $stokLabel = $stok == 0 ? 'Habis' : ($stok <= 1 ? 'Hampir Habis' : 'Tersedia');
  ?>
  <div class="col-xl col-md-4 col-sm-6 mb-2 d-flex">
    <div class="exp-stat-card w-100 d-flex align-items-center justify-content-between" style="padding:14px 18px; gap:12px;">
      <div style="min-width:0;">
        <div class="exp-stat-label" style="text-transform:uppercase;letter-spacing:.4px;">Unit Laptop</div>
        <div class="text-truncate" title="<?= esc($sl['nama_laptop']) ?>" style="font-size:13px;font-weight:700;color:#0f172a;margin-top:2px;"><?= esc($sl['nama_laptop']) ?></div>
        <div style="font-size:11px;color:#8492a6;margin-top:2px;"><?= esc($sl['kode_laptop']) ?></div>
      </div>
      <div class="text-right flex-shrink-0">
        <div style="font-size:24px;font-weight:800;line-height:1.1;color:<?= $stokColor ?>;"><?= $stok ?></div>
        <div style="font-size:10px;font-weight:600;color:#8492a6;margin-top:2px;"><?= $stokLabel ?></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<style>
  /* ═══════════════════════════════════════════════════════
     WA Bot Toggle
  ═══════════════════════════════════════════════════════ */
  .wa-bot-toggle-container { transition: all 0.3s ease; }
  .wa-bot-toggle-container:hover {
    border-color: #cbd5e1 !important;
    background: #ffffff !important;
    box-shadow: 0 2px 5px rgba(0,0,0,0.08) !important;
  }
  .wa-bot-status-dot.active  { background-color: #10b981 !important; box-shadow: 0 0 8px #10b981; }
  .wa-bot-status-dot.inactive{ background-color: #ef4444 !important; box-shadow: 0 0 8px #ef4444; }
  .wa-slider:before {
    position: absolute; content: ""; height: 12px; width: 12px;
    left: 3px; bottom: 3px; background-color: white;
    transition: .4s; border-radius: 50%; box-shadow: 0 1px 3px rgba(0,0,0,0.2);
  }
  input:checked + .wa-slider { background-color: #10b981 !important; }
  input:checked + .wa-slider:before { transform: translateX(16px); }

  /* ═══════════════════════════════════════════════════════
     Rental Table – Premium Redesign (Force Override)
  ═══════════════════════════════════════════════════════ */

  /* ── Wrapper card ── */
  .card.user-profile-list {
    border-radius: 16px !important;
    box-shadow: 0 4px 24px rgba(15,23,42,.09) !important;
    border: 1px solid #e2e8f0 !important;
    overflow: hidden !important;
  }
  .card.user-profile-list .card-header {
    background: #f8fafd !important;
    border-bottom: 1px solid #e9edf5 !important;
    padding: 0 !important;
    overflow-x: auto !important;
  }

  /* ── Tab nav (Justified) ── */
  .card.user-profile-list .nav-tabs {
    border-bottom: none !important;
    width: 100% !important;
    display: flex !important;
    flex-wrap: nowrap !important;
    gap: 0 !important;
  }
  .card.user-profile-list .nav-tabs .nav-item {
    flex: 1 1 0 !important;
    min-width: 120px !important;
    text-align: center !important;
  }
  .card.user-profile-list .nav-tabs .nav-link {
    border: none !important;
    border-bottom: 3px solid transparent !important;
    border-radius: 0 !important;
    padding: 14px 12px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    color: #64748b !important;
    transition: all .2s ease !important;
    background: transparent !important;
    margin-bottom: 0 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 100% !important;
    white-space: nowrap !important;
  }
  .card.user-profile-list .nav-tabs .nav-link:hover {
    color: #4680ff !important;
    background: rgba(70,128,255,.06) !important;
  }
  .card.user-profile-list .nav-tabs .nav-link.active {
    color: #4680ff !important;
    border-bottom-color: #4680ff !important;
    background: transparent !important;
  }
  .card.user-profile-list .nav-tabs .badge {
    font-size: 10px !important;
    padding: 2px 7px !important;
    border-radius: 99px !important;
    font-weight: 700 !important;
  }

  /* ── Table: reset semua Bootstrap style ── */
  table.rental-table {
    width: 100% !important;
    border-collapse: collapse !important;
    border-spacing: 0 !important;
    font-size: 13px !important;
    background: #fff !important;
    margin: 0 !important;
    border: none !important;
  }

  /* ── thead ── */
  table.rental-table > thead > tr {
    background: linear-gradient(135deg, #f0f4ff 0%, #e8eeff 100%) !important;
  }
  table.rental-table > thead > tr > th {
    padding: 13px 16px !important;
    font-size: 10.5px !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.7px !important;
    color: #5a6a8a !important;
    border: none !important;
    border-bottom: 2px solid #c7d2f0 !important;
    white-space: nowrap !important;
    background: transparent !important;
    vertical-align: middle !important;
  }

  /* ── tbody rows ── */
  table.rental-table > tbody > tr {
    background: #fff !important;
    border-bottom: 1px solid #f0f4f8 !important;
    transition: background-color .15s ease !important;
  }
  table.rental-table > tbody > tr:nth-child(even) {
    background: #fafbff !important;
  }
  table.rental-table > tbody > tr:hover {
    background: #f0f5ff !important;
  }
  table.rental-table > tbody > tr.group-row {
    background: #fdf8ff !important;
  }
  table.rental-table > tbody > tr.group-row:hover {
    background: #f3e8ff !important;
  }
  table.rental-table > tbody > tr > td {
    padding: 10px 16px !important;
    vertical-align: middle !important;
    border: none !important;
    border-bottom: 1px solid #f0f4f8 !important;
    color: #334155 !important;
  }
  table.rental-table > tbody > tr:last-child > td {
    border-bottom: none !important;
  }

  /* ── No column ── */
  table.rental-table > tbody > tr > td:first-child {
    font-size: 11px !important;
    font-weight: 700 !important;
    color: #a0aec0 !important;
    text-align: center !important;
    width: 44px !important;
  }

  /* ── DataTables override: hilangkan border wrapper ── */
  .dataTables_wrapper { border: none !important; }
  .dataTables_wrapper .dataTables_scroll { border: none !important; }
  .dataTables_wrapper .dataTables_scrollHead { border-radius: 0 !important; }
  table.rental-table.dataTable { border-collapse: collapse !important; }
  table.rental-table.dataTable tbody tr { border-bottom: 1px solid #f0f4f8 !important; }

  /* ── Locked column widths for Rental Plan tables so expand/collapse never shifts columns ── */
  #table_tab_new,
  #table_tab-pending,
  #table_tab-masalah,
  #table_tab-completed {
    table-layout: fixed !important;
    width: 100% !important;
  }
  #table_tab_new > thead > tr > th:nth-child(1),
  #table_tab-pending > thead > tr > th:nth-child(1),
  #table_tab-masalah > thead > tr > th:nth-child(1),
  #table_tab-completed > thead > tr > th:nth-child(1) {
    width: 44px !important;
    max-width: 44px !important;
  }
  #table_tab_new > thead > tr > th:nth-child(2),
  #table_tab-pending > thead > tr > th:nth-child(2),
  #table_tab-masalah > thead > tr > th:nth-child(2),
  #table_tab-completed > thead > tr > th:nth-child(2) {
    width: 24% !important;
  }
  #table_tab_new > thead > tr > th:nth-child(3),
  #table_tab-pending > thead > tr > th:nth-child(3),
  #table_tab-masalah > thead > tr > th:nth-child(3),
  #table_tab-completed > thead > tr > th:nth-child(3) {
    width: 20% !important;
  }
  #table_tab_new > thead > tr > th:nth-child(4),
  #table_tab-pending > thead > tr > th:nth-child(4),
  #table_tab-masalah > thead > tr > th:nth-child(4),
  #table_tab-completed > thead > tr > th:nth-child(4) {
    width: 16% !important;
  }
  #table_tab_new > thead > tr > th:nth-child(5),
  #table_tab-pending > thead > tr > th:nth-child(5),
  #table_tab-masalah > thead > tr > th:nth-child(5),
  #table_tab-completed > thead > tr > th:nth-child(5) {
    width: 18% !important;
  }
  #table_tab_new > thead > tr > th:nth-child(6),
  #table_tab-pending > thead > tr > th:nth-child(6),
  #table_tab-masalah > thead > tr > th:nth-child(6),
  #table_tab-completed > thead > tr > th:nth-child(6) {
    width: 22% !important;
  }

  /* ── Locked column widths for Tab Hutang (No Horizontal Scroll) ── */
  #table_tab_hutang {
    table-layout: fixed !important;
    width: 100% !important;
  }
  #tab-hutang .box-datatable {
    overflow-x: hidden !important;
  }
  #table_tab_hutang > thead > tr > th,
  #table_tab_hutang > tbody > tr > td {
    padding: 10px 6px !important;
    vertical-align: middle !important;
    box-sizing: border-box !important;
  }
  #table_tab_hutang > thead > tr > th:nth-child(1),
  #table_tab_hutang > tbody > tr > td:nth-child(1) { width: 34px !important; max-width: 34px !important; text-align: center !important; }
  #table_tab_hutang > thead > tr > th:nth-child(2),
  #table_tab_hutang > tbody > tr > td:nth-child(2) { width: 17% !important; }
  #table_tab_hutang > thead > tr > th:nth-child(3),
  #table_tab_hutang > tbody > tr > td:nth-child(3) { width: 15% !important; }
  #table_tab_hutang > thead > tr > th:nth-child(4),
  #table_tab_hutang > tbody > tr > td:nth-child(4) { width: 8% !important; text-align: center !important; }
  #table_tab_hutang > thead > tr > th:nth-child(5),
  #table_tab_hutang > tbody > tr > td:nth-child(5) { width: 11% !important; text-align: right !important; }
  #table_tab_hutang > thead > tr > th:nth-child(6),
  #table_tab_hutang > tbody > tr > td:nth-child(6) { width: 11% !important; text-align: right !important; }
  #table_tab_hutang > thead > tr > th:nth-child(7),
  #table_tab_hutang > tbody > tr > td:nth-child(7) { width: 11% !important; text-align: right !important; }
  #table_tab_hutang > thead > tr > th:nth-child(8),
  #table_tab_hutang > tbody > tr > td:nth-child(8) { width: 9% !important; text-align: center !important; }
  #table_tab_hutang > thead > tr > th:nth-child(9),
  #table_tab_hutang > tbody > tr > td:nth-child(9) { width: 8% !important; text-align: center !important; }
  #table_tab_hutang > thead > tr > th:nth-child(10),
  #table_tab_hutang > tbody > tr > td:nth-child(10) { width: 72px !important; min-width: 72px !important; text-align: center !important; }

  /* ── Locked column widths for Tab Point (No Horizontal Scroll) ── */
  #table_tab_point {
    table-layout: fixed !important;
    width: 100% !important;
  }
  #tab-point .box-datatable {
    overflow-x: hidden !important;
  }
  #table_tab_point > thead > tr > th,
  #table_tab_point > tbody > tr > td {
    padding: 10px 8px !important;
    vertical-align: middle !important;
    box-sizing: border-box !important;
  }
  #table_tab_point > thead > tr > th:nth-child(1),
  #table_tab_point > tbody > tr > td:nth-child(1) { width: 34px !important; max-width: 34px !important; text-align: center !important; }
  #table_tab_point > thead > tr > th:nth-child(2),
  #table_tab_point > tbody > tr > td:nth-child(2) { width: 18% !important; }
  #table_tab_point > thead > tr > th:nth-child(3),
  #table_tab_point > tbody > tr > td:nth-child(3) { width: 13% !important; text-align: center !important; }
  #table_tab_point > thead > tr > th:nth-child(4),
  #table_tab_point > tbody > tr > td:nth-child(4) { width: 16% !important; }
  #table_tab_point > thead > tr > th:nth-child(5),
  #table_tab_point > tbody > tr > td:nth-child(5) { width: 12% !important; text-align: center !important; }
  #table_tab_point > thead > tr > th:nth-child(6),
  #table_tab_point > tbody > tr > td:nth-child(6) { width: 9% !important; text-align: center !important; }
  #table_tab_point > thead > tr > th:nth-child(7),
  #table_tab_point > tbody > tr > td:nth-child(7) { width: 8% !important; text-align: center !important; }
  #table_tab_point > thead > tr > th:nth-child(8),
  #table_tab_point > tbody > tr > td:nth-child(8) { width: 13% !important; text-align: center !important; }
  #table_tab_point > thead > tr > th:nth-child(9),
  #table_tab_point > tbody > tr > td:nth-child(9) { width: 72px !important; min-width: 72px !important; text-align: center !important; }

  /* ── Group row styling ── */
  .group-row { cursor: pointer; transition: background .15s ease; }
  .group-row:hover > td { background: #f8faff !important; }
  .group-row .collapsed-info  { display: block; }
  .group-row .expanded-info   { display: none; }
  .group-row.expanded {
    background: #f8faff !important;
  }
  .group-row.expanded > td {
    border-top: 2px solid #6366f1 !important;
    border-bottom: 2px solid #cbd5e1 !important;
    background: #f8faff !important;
    vertical-align: top !important;
    box-shadow: inset 0 2px 4px rgba(99, 102, 241, 0.03) !important;
  }
  .group-row.expanded > td:first-child {
    border-left: 4px solid #6366f1 !important;
  }
  .group-row.expanded > td:last-child  {
    border-right: 1px solid #e2e8f0 !important;
  }
  .group-row.expanded .collapsed-info { display: none !important; }
  .group-row.expanded .expanded-info  { display: block !important; }

  /* ── Group sub-item rows (Perfect Row Alignment) ── */
  .sub-unit-tag {
    font-size: 10px !important;
    font-weight: 700 !important;
    background: #e0e7ff !important;
    color: #4338ca !important;
    border: 1px solid #c7d2fe !important;
    padding: 2px 7px !important;
    border-radius: 6px !important;
    letter-spacing: .3px !important;
    flex-shrink: 0 !important;
    line-height: 1.4 !important;
    display: inline-flex !important;
    align-items: center !important;
  }
  .group-item-row {
    min-height: 76px !important;
    display: flex !important;
    align-items: center;
    box-sizing: border-box !important;
    padding: 6px 0 !important;
    border-bottom: 1px solid #e2e8f0 !important;
  }
  .group-item-row:last-child {
    border-bottom: none !important;
  }

  /* ── Action icon buttons ── */
  .tbl-action-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 30px !important;
    height: 30px !important;
    border-radius: 8px !important;
    border: 1px solid transparent !important;
    font-size: 13px !important;
    cursor: pointer !important;
    transition: all .18s ease !important;
    text-decoration: none !important;
    padding: 0 !important;
    line-height: 1 !important;
    flex-shrink: 0 !important;
  }
  .tbl-action-btn:hover { transform: translateY(-2px) !important; box-shadow: 0 4px 10px rgba(0,0,0,.13) !important; }
  .tbl-action-btn.btn-detail {
    background: #eff6ff !important; color: #2563eb !important; border-color: #bfdbfe !important;
  }
  .tbl-action-btn.btn-detail:hover { background: #dbeafe !important; color: #1d4ed8 !important; }
  .tbl-action-btn.btn-delete {
    background: #fff1f2 !important; color: #e11d48 !important; border-color: #fecdd3 !important;
  }
  .tbl-action-btn.btn-delete:hover { background: #ffe4e6 !important; color: #be123c !important; }
  .tbl-action-btn.btn-wa {
    background: #f0fdf4 !important; color: #16a34a !important; border-color: #bbf7d0 !important;
  }
  .tbl-action-btn.btn-wa:hover { background: #dcfce7 !important; color: #15803d !important; }
  .tbl-action-btn.btn-repeat {
    background: #fffbeb !important; color: #d97706 !important; border-color: #fde68a !important;
  }
  .tbl-action-btn.btn-repeat:hover { background: #fef3c7 !important; color: #b45309 !important; }

  /* ── Aksi wrapper (Strictly Horizontal) ── */
  .tbl-aksi-wrap {
    display: inline-flex !important;
    flex-direction: row !important;
    align-items: center !important;
    gap: 6px !important;
    flex-wrap: nowrap !important;
    white-space: nowrap !important;
  }
  .tbl-aksi-row  {
    display: inline-flex !important;
    flex-direction: row !important;
    align-items: center !important;
    gap: 6px !important;
    flex-wrap: nowrap !important;
    white-space: nowrap !important;
  }

  /* ── Status boxes ── */
  .status-box {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 28px !important;
    height: 28px !important;
    border-radius: 8px !important;
    border: 1px solid #e2e8f0 !important;
    font-size: 13px !important;
    transition: all .15s !important;
    flex-shrink: 0 !important;
  }
  .status-box.sb-success { background: #f0fdf4 !important; color: #16a34a !important; border-color: #bbf7d0 !important; }
  .status-box.sb-warning { background: #fffbeb !important; color: #d97706 !important; border-color: #fde68a !important; }
  .status-box.sb-primary { background: #eff6ff !important; color: #2563eb !important; border-color: #bfdbfe !important; }

  /* ── btn-flip-pay ── */
  .btn-flip-pay {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 30px !important;
    height: 30px !important;
    flex-shrink: 0 !important;
    border-radius: 8px !important;
    background: #f0fdf4 !important;
    color: #16a34a !important;
    border: 1px solid #bbf7d0 !important;
    cursor: pointer !important;
    transition: all .18s ease !important;
    font-size: 14px !important;
    padding: 0 !important;
  }
  .btn-flip-pay:hover { background: #dcfce7 !important; transform: translateY(-2px) !important; box-shadow: 0 4px 10px rgba(22,163,74,.15) !important; }

  /* ── Badges (deduplicated) ── */
  .badge {
    font-size: 10.5px !important;
    padding: 3px 8px !important;
    border-radius: 6px !important;
    font-weight: 700 !important;
    letter-spacing: .1px !important;
    line-height: 1.4 !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 3px !important;
    box-shadow: none !important;
    text-shadow: none !important;
  }
  .badge.badge-secondary { background: #f1f5f9 !important; color: #475569 !important; border: 1px solid #cbd5e1 !important; }
  .badge.badge-warning   { background: #fefce8 !important; color: #a16207 !important; border: 1px solid #fcd34d !important; }
  .badge.badge-danger    { background: #fef2f2 !important; color: #b91c1c !important; border: 1px solid #fca5a5 !important; }
  .badge.badge-dark      { background: #1e293b !important; color: #f1f5f9 !important; }
  .badge.badge-primary   { background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #bfdbfe !important; }
  .badge.badge-success   { background: #f0fdf4 !important; color: #15803d !important; border: 1px solid #86efac !important; }

  /* ── Group expand / collapse (deduplicated) ── */
  .group-row { cursor: pointer; }
  .group-row .collapsed-info  { display: block; }
  .group-row .expanded-info   { display: none;  }
  .group-row.expanded .collapsed-info { display: none;  }
  .group-row.expanded .expanded-info  { display: block; }

  /* ── Kurir pill ── */
  .kurir-pill {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    background: #ecfdf5 !important;
    color: #065f46 !important;
    font-size: 10.5px !important;
    padding: 3px 8px !important;
    border-radius: 6px !important;
    font-weight: 600 !important;
    border: 1px solid #a7f3d0 !important;
    line-height: 1.3 !important;
    box-shadow: 0 1px 2px rgba(5, 150, 105, 0.05) !important;
  }
  .kurir-pill i { font-size: 10px !important; color: #059669 !important; }

  /* ── Barcode chip ── */
  .barcode-chip {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    background: #f8fafc !important;
    color: #334155 !important;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace !important;
    font-size: 10.5px !important;
    font-weight: 600 !important;
    letter-spacing: .4px !important;
    padding: 3px 8px !important;
    border-radius: 6px !important;
    border: 1px solid #cbd5e1 !important;
    line-height: 1.3 !important;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03) !important;
  }
  .barcode-chip i { font-size: 11px !important; color: #64748b !important; }

  /* ── Rak bubble ── */
  .rak-bubble {
    position: absolute;
    bottom: -5px; right: -5px;
    background: linear-gradient(135deg,#4680ff,#6366f1);
    color: #fff; font-size: 9px; font-weight: 800;
    border-radius: 6px; padding: 1px 5px;
    border: 2px solid #fff; line-height: 1.5; letter-spacing: .5px;
  }

  /* ── Harga cell ── */
  .harga-main   { font-weight: 700; font-size: 12.5px; color: #0f172a; }
  .harga-sub    { font-size: 10px; color: #94a3b8; margin-top: 1px; }
  .harga-kurang { font-size: 10px; color: #ea580c; font-weight: 700; margin-top: 2px; }

  /* ═══════════════════════════════════════════════════════
     DataTables Override — styling elemen dinamis DT
  ═══════════════════════════════════════════════════════ */

  /* Wrapper DataTables */
  .dataTables_wrapper { border: none !important; padding: 0 !important; }
  .dataTables_wrapper .dataTables_scrollBody { border: none !important; }
  .dataTables_wrapper .dataTables_scrollHead { border: none !important; overflow: hidden !important; }
  .dataTables_wrapper .dataTables_scrollFoot { border: none !important; }

  /* Tabel dataTable — reset border Bootstrap */
  table.dataTable.rental-table,
  table.dataTable.rental-table.no-footer {
    border-bottom: none !important;
    border-collapse: collapse !important;
    margin: 0 !important;
  }

  /* DataTables thead th — override DT default */
  table.dataTable.rental-table thead th,
  table.dataTable.rental-table thead td {
    border-bottom: 2px solid #c7d2fe !important;
    border-top: none !important;
    border-left: none !important;
    border-right: none !important;
    padding: 13px 16px !important;
    font-size: 10px !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: .7px !important;
  }

  /* DataTables sort icon override */
  table.dataTable thead .sorting:before,
  table.dataTable thead .sorting:after,
  table.dataTable thead .sorting_asc:before,
  table.dataTable thead .sorting_asc:after,
  table.dataTable thead .sorting_desc:before,
  table.dataTable thead .sorting_desc:after {
    opacity: .4 !important;
  }

  /* DataTables tbody td */
  table.dataTable.rental-table tbody td {
    border-top: none !important;
    border-bottom: 1px solid #f0f4f8 !important;
    border-left: none !important;
    border-right: none !important;
    padding: 10px 16px !important;
    vertical-align: middle !important;
    color: #334155 !important;
  }
  table.dataTable.rental-table tbody tr:hover > td {
    background: #f0f5ff !important;
  }
  table.dataTable.rental-table.stripe tbody tr:nth-child(odd) > td,
  table.dataTable.rental-table.stripe tbody tr.odd > td {
    background: #fafbff !important;
  }
  table.dataTable.rental-table tbody tr.group-row > td {
    background: #fdf8ff !important;
  }
  table.dataTable.rental-table tbody tr.group-row:hover > td {
    background: #f3e8ff !important;
  }
  table.dataTable.rental-table tbody tr.group-row.expanded > td {
    background: #f5f0ff !important;
    border-top: 2px solid #c4b5fd !important;
    border-bottom: 2px solid #c4b5fd !important;
  }

  /* ── DataTables Top & Bottom Controls Bar ── */
  .dataTables_wrapper .dt-controls-top {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: wrap !important;
    gap: 12px !important;
    margin-bottom: 14px !important;
    padding: 0 !important;
  }
  .dataTables_wrapper .dt-controls-top .dt-left {
    display: inline-flex !important;
    align-items: center !important;
    gap: 10px !important;
    flex-wrap: wrap !important;
  }
  .dataTables_wrapper .dt-controls-bottom {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: wrap !important;
    gap: 12px !important;
    margin-top: 14px !important;
    padding: 0 !important;
  }

  /* DataTables info, length & filter */
  .dataTables_wrapper .dataTables_info {
    font-size: 12px !important;
    color: #64748b !important;
    padding: 0 !important;
    margin: 0 !important;
  }
  .dataTables_wrapper .dataTables_length {
    display: inline-flex !important;
    align-items: center !important;
    margin: 0 !important;
    padding: 0 !important;
    font-size: 12px !important;
    color: #64748b !important;
    float: none !important;
  }
  .dataTables_wrapper .dataTables_length label {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    margin: 0 !important;
    font-weight: 500 !important;
  }
  .dataTables_wrapper .dataTables_length select {
    height: 32px !important;
    padding: 2px 24px 2px 8px !important;
    font-size: 12px !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 6px !important;
    color: #334155 !important;
    background-color: #fff !important;
    margin: 0 4px !important;
  }
  .dataTables_wrapper .dataTables_filter {
    display: inline-flex !important;
    align-items: center !important;
    margin: 0 !important;
    padding: 0 !important;
    font-size: 12px !important;
    color: #64748b !important;
    float: none !important;
    margin-left: auto !important;
  }
  .dataTables_wrapper .dataTables_filter label {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    margin: 0 !important;
    font-weight: 500 !important;
  }
  .dataTables_wrapper .dataTables_filter input {
    height: 32px !important;
    padding: 4px 10px !important;
    font-size: 12px !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 6px !important;
    color: #334155 !important;
    outline: none !important;
    background: #fff !important;
    transition: all .15s ease !important;
  }
  .dataTables_wrapper .dataTables_filter input:focus {
    border-color: #6366f1 !important;
    box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.15) !important;
  }
  .dataTables_wrapper .dt-buttons {
    display: inline-flex !important;
    gap: 4px !important;
    margin: 0 !important;
    float: none !important;
  }
  .dataTables_wrapper .dt-buttons .dt-button {
    height: 32px !important;
    padding: 4px 10px !important;
    font-size: 12px !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 6px !important;
    background: #f8fafc !important;
    color: #475569 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
  }
  .dataTables_wrapper .dataTables_paginate {
    margin: 0 !important;
    padding: 0 !important;
  }
  .dataTables_wrapper .dataTables_paginate .paginate_button {
    border-radius: 6px !important;
    font-size: 12px !important;
    padding: 3px 8px !important;
  }
  .dataTables_wrapper .dataTables_paginate .paginate_button.current,
  .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
    background: #4f46e5 !important;
    color: #fff !important;
    border-color: #4f46e5 !important;
    border-radius: 6px !important;
  }
</style>

<script>
  $(document).ready(function() {
    let selectedRentalId = null;

    // Handle delete button click (using event delegation)
    $(document).on('click', '.delete-rental', function(e) {
      e.preventDefault();
      selectedRentalId = $(this).data('id');
      $('#deleteInvoiceToo').prop('checked', false); // jangan bawa centangan dari aksi hapus sebelumnya
      $('#deleteConfirmationModal').modal('show');
    });

    // Toggle expand/collapse when clicking anywhere on a group row background/text (except on interactive buttons/links/etc.)
    $(document).on('click', 'tr.group-row', function(e) {
      if ($(e.target).closest('button, a, input, select, textarea, .btn-flip-pay, .delete-rental, .toggle-group-btn').length === 0) {
        var row = $(this);
        row.toggleClass('expanded');
        row.find('.toggle-group-btn i').toggleClass('fa-chevron-down fa-chevron-up');
      }
    });

    // Handle confirm delete button
    $(document).on('click', '#confirmDeleteButton', function() {
      if (selectedRentalId) {
        const withInvoice = $('#deleteInvoiceToo').is(':checked') ? '?with_invoice=1' : '';
        window.location.href = "<?= site_url('erp/rentals/delete/') ?>" + selectedRentalId + withInvoice;
      }
    });

    // Handle WA Bot toggle change
    $(document).on('change', '#waBotToggle', function() {
      var isChecked = $(this).is(':checked');
      var statusDot = $('.wa-bot-status-dot');
      var statusText = $('#waBotStatusText');
      var csrfName = $('#csrf_wa_bot').attr('name');
      var csrfHash = $('#csrf_wa_bot').val();

      var postData = {};
      postData[csrfName] = csrfHash;

      // Temporarily disable the switch during AJAX request
      $(this).prop('disabled', true);

      $.ajax({
        url: "<?= site_url('erp/bot-wa/toggle') ?>",
        type: "POST",
        dataType: "json",
        data: postData,
        success: function(response) {
          $('#waBotToggle').prop('disabled', false);
          if (response.success) {
            if (response.bot_active) {
              statusDot.removeClass('inactive').addClass('active');
              statusText.text('Bot WA: Aktif');
              toastr.success(response.message || 'Bot WA berhasil dinyalakan');
            } else {
              statusDot.removeClass('active').addClass('inactive');
              statusText.text('Bot WA: Nonaktif');
              toastr.warning(response.message || 'Bot WA berhasil dimatikan');
            }
          } else {
            // Revert toggle switch state
            $('#waBotToggle').prop('checked', !isChecked);
            toastr.error(response.error || 'Gagal mengubah status Bot WA');
          }
        },
        error: function() {
          $('#waBotToggle').prop('disabled', false).prop('checked', !isChecked);
          toastr.error('Terjadi kesalahan koneksi saat memproses permintaan');
        }
      });
    });
  });
</script>

<script>
    // Simpan view mode ke list
    localStorage.setItem('rental_view_mode', 'list');
</script>

<div class="modal fade" id="deleteConfirmationModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Konfirmasi Hapus</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger">
          <strong>Apakah Anda yakin ingin menghapus data rental ini?</strong>
          <p class="text-muted small mb-0">Data yang sudah dihapus tidak dapat dikembalikan.</p>
        </div>
        <div class="custom-control custom-checkbox mt-2">
          <input type="checkbox" class="custom-control-input" id="deleteInvoiceToo">
          <label class="custom-control-label" for="deleteInvoiceToo">
            Hapus juga invoice / tagihan terkait rental ini
          </label>
        </div>
        <small class="text-muted d-block mt-1">
          Kalau tidak dicentang, invoice tetap ada di <em>Invoice Payments</em> walau rentalnya sudah dihapus.
          Kalau dicentang, semua invoice dan tagihan bulanan untuk rental ini ikut terhapus permanen — termasuk yang sudah lunas.
        </small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteButton">Ya, Hapus</button>
      </div>
    </div>
  </div>
</div>


<div class="row">
  <div class="col-xl-12 col-lg-12 filter-bar">
    <nav class="navbar m-b-30 p-10">
      <ul class="nav">
        <li class="nav-item dropdown"> 
          <a class="nav-link text-secondary" href="#" id="bydate" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <strong>All rentals</strong>
          </a> 
        </li>
      </ul>
      <div class="nav-item nav-grid f-view" style="display: inline-flex; align-items: center; gap: 12px; float: right;"> 
        <?php if (!$_isCli): ?>
          <div class="wa-bot-toggle-container d-inline-flex align-items-center" style="gap: 8px; background: rgba(255, 255, 255, 0.85); padding: 5px 12px; border-radius: 20px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <span class="wa-bot-label" style="font-size: 11px; font-weight: 600; color: #475569; display: flex; align-items: center; gap: 6px; user-select: none;">
              <span class="wa-bot-status-dot <?= $bot_active ? 'active' : 'inactive' ?>" style="width: 7px; height: 7px; border-radius: 50%; display: inline-block; transition: all 0.3s ease;"></span>
              <span id="waBotStatusText">Bot WA: <?= $bot_active ? 'Aktif' : 'Nonaktif' ?></span>
            </span>
            <label class="wa-switch" style="position: relative; display: inline-block; width: 34px; height: 18px; margin: 0; cursor: pointer;">
              <input type="checkbox" id="waBotToggle" <?= $bot_active ? 'checked' : '' ?> style="opacity: 0; width: 0; height: 0;">
              <span class="wa-slider" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .4s; border-radius: 34px;"></span>
            </label>
            <input type="hidden" id="csrf_wa_bot" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>" />
          </div>

          <button type="button" class="btn btn-sm btn-outline-primary waves-effect m-0" id="btn-open-google-contacts" onclick="openGoogleContactsModal()" style="border-radius: 20px; font-weight: 600; font-size: 11px; display: inline-flex; align-items: center; gap: 6px; padding: 5px 14px; border: 1.5px solid #0284c7; background: #f0f9ff; color: #0284c7; box-shadow: 0 1px 3px rgba(0,0,0,0.05);" title="Kelola Google Kontak & Sinkronisasi WhatsApp Bisnis">
            <i class="fab fa-google" style="color: #ea4335;"></i> Kontak Bisnis
            <span class="badge badge-warning ml-1" id="badge-pending-contacts" style="display:none; font-size:10px; border-radius: 10px;">0</span>
          </button>
        <?php endif; ?>

        <span class="m-r-15"><?= lang('Projects.xin_view_mode'); ?>:</span> 
        <a href="<?= site_url('erp/rentals-list'); ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_list_view'); ?>"> 
          <i class="fas fa-list-ul"></i> 
        </a> 
        <a href="<?= site_url('erp/rentals-grid'); ?>" class="btn btn-sm waves-effect waves-light btn-primary btn-icon m-0" data-toggle="tooltip" data-placement="top" title="<?= lang('Projects.xin_grid_view'); ?>"> 
          <i class="fas fa-th-large"></i> 
        </a>
        <?php if ($_canCre): ?>
        <a href="<?= site_url('erp/rentals/create'); ?>" class="btn waves-effect waves-light btn-primary btn-sm m-0"> 
          <i class="fas fa-plus"></i> Tambah Rental
        </a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</div>

<!-- Date Range & Client Search Filter Card -->
<div class="row mb-3">
  <div class="col-12">
    <div class="card shadow-sm" style="border-radius: 12px; border: none; margin-bottom: 0; background: #fff;">
      <div class="card-body p-3">
        <form method="GET" action="<?= site_url('erp/rentals-list') ?>" id="rental-filter-form" class="form-inline d-flex align-items-center justify-content-between flex-wrap gap-3">
          <input type="hidden" name="active_tab" id="form_active_tab" value="<?= esc($request->getGet('active_tab') ?? '') ?>">
          <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="font-weight-bold text-dark mr-2" style="font-size: 13px;"><i class="feather icon-filter mr-1 text-primary"></i> Filter Tanggal:</span>
            <input type="date" name="start_date" class="form-control form-control-sm mr-1" value="<?= esc($start_date ?? '') ?>" style="border-radius: 8px; border: 1.5px solid #cbd5e1; padding: 6px 10px; font-size: 12px; outline: none; height: auto;">
            <span class="text-muted mr-1">s/d</span>
            <input type="date" name="end_date" class="form-control form-control-sm mr-3" value="<?= esc($end_date ?? '') ?>" style="border-radius: 8px; border: 1.5px solid #cbd5e1; padding: 6px 10px; font-size: 12px; outline: none; height: auto;">

            <span class="font-weight-bold text-dark mr-2" style="font-size: 13px;"><i class="feather icon-user mr-1 text-primary"></i> Cari Client:
              <small class="text-muted font-weight-normal" style="font-size:10px;">(semua tab)</small>
            </span>
            <input type="text" name="search_client" id="top_client_search" autocomplete="off" class="form-control form-control-sm" placeholder="Nama Client / No. Transaksi..." value="<?= esc($search_client ?? '') ?>" style="border-radius: 8px; border: 1.5px solid #cbd5e1; padding: 6px 12px; font-size: 12px; outline: none; height: auto; min-width: 220px;">
          </div>
          <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <button type="submit" class="btn btn-primary btn-sm" style="border-radius: 8px; font-weight: 600; padding: 7px 18px; font-size: 12px;">
              <i class="feather icon-search mr-1"></i> Cari
            </button>
            <?php if (!empty($start_date) || !empty($end_date) || !empty($search_client)): ?>
            <a href="<?= site_url('erp/rentals-list') ?>" class="btn btn-light btn-sm" style="border-radius: 8px; font-weight: 600; padding: 7px 18px; color: #475569; font-size: 12px; border: 1px solid #cbd5e1;">
              <i class="feather icon-refresh-cw mr-1"></i> Reset
            </a>
            <?php endif; ?>
            <a href="<?= site_url('erp/rentals/export-excel') ?>?<?= http_build_query($request->getGet() ?? []) ?>" class="btn btn-success btn-sm" style="border-radius: 8px; font-weight: 600; padding: 7px 16px; font-size: 12px;" target="_blank">
              <i class="feather icon-download mr-1"></i> Export Excel
            </a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="card user-profile-list">

      <!-- Tab Nav -->
      <div class="card-header">
        <ul class="nav nav-tabs nav-justified" id="rentalTabs" role="tablist">
          <?php if ($_canTabNew): ?>
          <li class="nav-item">
            <a class="nav-link active" id="tab-new-tab" data-toggle="tab" href="#tab-new" role="tab">
              New Client
              <span class="badge badge-dark ml-1"><?= count($rentals) ?></span>
            </a>
          </li>
          <?php endif; ?>
          <?php if ($_canTabPnd): ?>
          <li class="nav-item">
            <a class="nav-link" id="tab-pending-tab" data-toggle="tab" href="#tab-pending" role="tab">
              Pending
              <span class="badge badge-dark ml-1"><?= count($rentals_pending) ?></span>
            </a>
          </li>
          <?php endif; ?>
          <?php if ($_canTabMsl): ?>
          <li class="nav-item">
            <a class="nav-link" id="tab-masalah-tab" data-toggle="tab" href="#tab-masalah" role="tab">
              Client Masalah
              <span class="badge badge-dark ml-1"><?= count($rentals_masalah) ?></span>
            </a>
          </li>
          <?php endif; ?>
          <?php if ($_canTabOld): ?>
          <li class="nav-item">
            <a class="nav-link" id="tab-completed-tab" data-toggle="tab" href="#tab-completed" role="tab">
              Old Client
              <span class="badge badge-dark ml-1"><?= count($rentals_completed) ?></span>
            </a>
          </li>
          <?php endif; ?>
          <?php if ($_isComp || $_uinf['user_type'] === 'staff'): ?>
          <li class="nav-item">
            <a class="nav-link" id="tab-hutang-tab" data-toggle="tab" href="#tab-hutang" role="tab">
              Hutang
              <?php if (!empty($recv_jml_belum)): ?>
              <span class="badge badge-danger ml-1"><?= $recv_jml_belum ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="tab-point-tab" data-toggle="tab" href="#tab-point" role="tab">
              <i class="feather icon-award mr-1"></i> Point
              <?php if (!empty($total_referral_points_count)): ?>
              <span class="badge badge-success ml-1"><?= $total_referral_points_count ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="tab-blocked-tab" data-toggle="tab" href="#tab-blocked" role="tab" style="color:#dc2626;">
              <i class="fas fa-ban mr-1"></i> Diblokir
              <?php if (!empty($blocked_list)): ?>
              <span class="badge badge-danger ml-1"><?= count($blocked_list) ?></span>
              <?php endif; ?>
            </a>
          </li>

          <?php endif; ?>
        </ul>
      </div>

      <div class="card-body pt-3">
        <div class="tab-content" id="rentalTabContent">

          <!-- Tab: New Client (active) -->
          <?php if ($_canTabNew): ?>
          <div class="tab-pane fade show active" id="tab-new" role="tabpanel">
            <div class="box-datatable table-responsive">
              <table id="table_tab_new" class="rental-table" style="width:100%">
                 <thead style="background:linear-gradient(135deg,#eef2ff,#e0e7ff);">
                  <tr>
                    <th style="width:44px;padding:13px 12px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;text-align:center;">#</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;"><i class="fas fa-user mr-1" style="opacity:.6;"></i>Customer</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;"><i class="fas fa-clock mr-1" style="opacity:.6;"></i>Sisa Waktu</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;"><i class="fas fa-tag mr-1" style="opacity:.6;"></i>Harga</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;"><i class="fas fa-motorcycle mr-1" style="opacity:.6;"></i>Kurir/Barcode</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;"><i class="fas fa-ellipsis-h mr-1" style="opacity:.6;"></i>Aksi</th>
                  </tr>
                </thead>
                <tbody>

            <?php
            $db_rl = \Config\Database::connect();
            $no_new = 1;
            foreach ($grouped_new as $client_key => $group):
              if (count($group) === 1):
                $r = $group[0]['rental'];
                $client_name = $group[0]['client_name'];
                $cust = $group[0]['cust'];

                $lama_sewa_r = (int)($r['lama_sewa'] ?? 0);
                if ($lama_sewa_r <= 0 && !empty($r['invoice_date']) && !empty($r['invoice_due_date'])) {
                    $d1 = new \DateTime($r['invoice_date']);
                    $d2 = new \DateTime($r['invoice_due_date']);
                    $lama_sewa_r = max(1, (int)$d1->diff($d2)->days);
                }
                $items_r = $db_rl->table('ci_rental_items')->where('rental_id', $r['rental_id'])->get()->getResultArray();
                $total_harga_r = 0;
                foreach ($items_r as $it_r) {
                    if (!empty($it_r['total_price']) && $it_r['total_price'] > 0) {
                        $total_harga_r += (int)$it_r['total_price'];
                    } elseif (!empty($it_r['unit_price']) && $it_r['unit_price'] > 0) {
                        $total_harga_r += ($it_r['unit_price'] * ($it_r['quantity'] ?? 1) * $lama_sewa_r);
                    }
                }
                if ($total_harga_r <= 0 && !empty($r['harga_harian']) && (int)$r['harga_harian'] > 0) {
                    $total_harga_r = (int)$r['harga_harian'] * max(1, (int)$r['lama_sewa']);
                }
                if ($total_harga_r <= 7000) {
                    $inv_r = $db_rl->table('ci_invoices')->where('rental_id', $r['rental_id'])->get()->getRow();
                    if ($inv_r && (int)$inv_r->grand_total > 7000) $total_harga_r = (int)$inv_r->grand_total;
                }
                if ($total_harga_r <= 7000) {
                    try {
                        $pRow = \App\Libraries\PriceTiers::onlyDaily($db_rl->table('mas_harga'))
                            ->where('nama_harga <=', $lama_sewa_r)
                            ->groupStart()
                                ->where('nama_harga2 >=', $lama_sewa_r)
                                ->orWhere('nama_harga2 IS NULL')
                                ->orWhere('nama_harga2', '')
                            ->groupEnd()
                            ->orderBy('nama_harga', 'DESC')
                            ->get(1)->getRow();
                        if (!$pRow || (int)($pRow->harga ?? 0) <= 0) {
                            $pRow = \App\Libraries\PriceTiers::onlyDaily($db_rl->table('mas_harga'))->orderBy('nama_harga', 'DESC')->get(1)->getRow();
                        }
                        if ($pRow && (int)$pRow->harga > 0) {
                            $total_harga_r = ((int)$pRow->harga * max(1, $lama_sewa_r) * max(1, (int)($r['total_laptop'] ?? 1))) + (int)($r['biaya_kirim'] ?? 0) + 7000;
                        }
                    } catch (\Throwable $e) {}
                }
                $fileName  = $r['file_ktp'] ?? '';
                $placeholder = base_url('assets/images/placeholder.png');
                $dueDate = new \DateTime(!empty($r['invoice_due_date']) ? $r['invoice_due_date'] : 'now');
                $today   = new \DateTime('today');
                $diff    = $today->diff($dueDate);
                $days    = $diff->invert ? -$diff->days : $diff->days;
                if ($days > 0) { $sisaket = $days . ' hari | ' . $dueDate->format('d/m/Y'); $sisa_color = $days <= 3 ? 'danger' : ($days <= 7 ? 'warning' : 'secondary'); }
                elseif ($days === 0) { $sisaket = 'Hari ini | ' . $dueDate->format('d/m/Y'); $sisa_color = 'danger'; }
                else { $sisaket = abs($days).' hari telat | ' . $dueDate->format('d/m/Y'); $sisa_color = 'danger'; } if ((isset($multiBillingIds[(int) ($r['rental_id'] ?? 0)]) && strtolower((string) ($r['status'] ?? '')) === 'new')) { $sisaket = 'Sudah bayar | ' . $dueDate->format('d/m/Y'); $sisa_color = 'success'; }
                $boxColor = '#333'; $boxBg = '#f8f9fa'; $boxIcon = '';
                $bayar   = $r['status_pembayaran'] ?? 'belum';
                $rak     = (int)($r['rak'] ?? 0);
                $approve = $r['status_approve'] ?? '';
                $denda   = $r['status_denda'] ?? 'no';
                $laptop  = (int)($r['total_laptop'] ?? 0);
                $jenis   = $r['jenis_sewa'] ?? 'pribadi';
                $avatar  = !empty($fileName) ? site_url('uploads/rentals/' . $fileName) : $placeholder;
                // Jenis color
                $jenisBg = $jenis === 'perusahaan' ? '#f0f9ff' : '#faf5ff';
                $jenisColor = $jenis === 'perusahaan' ? '#0284c7' : '#7c3aed';
                $jenisIcon  = $jenis === 'perusahaan' ? 'fa-building' : 'fa-user';
            ?>
            <tr>
              <td><?= $no_new++; ?></td>
              <!-- ── Customer Cell ── -->
              <td style="min-width:230px;padding:10px 12px;">
                <div class="d-flex align-items-center" style="gap:11px;">
                  <!-- Avatar + rak bubble -->
                  <div style="position:relative;flex-shrink:0;">
                    <img src="<?= $avatar ?>" onerror="this.src='<?= $placeholder ?>'"
                         style="width:44px;height:44px;border-radius:12px;object-fit:cover;box-shadow:0 2px 8px rgba(0,0,0,.1);">
                    <?php if ($rak > 0): ?>
                    <span title="Rak <?= $rak ?>"
                          style="position:absolute;bottom:-5px;right:-5px;background:linear-gradient(135deg,#4680ff,#6366f1);color:#fff;font-size:9px;font-weight:800;border-radius:6px;padding:1px 5px;border:2px solid #fff;line-height:1.5;letter-spacing:.5px;"><?= $rak ?></span>
                    <?php endif; ?>
                  </div>
                  <!-- Info -->
                  <div style="min-width:0;flex:1;">
                    <?php $blk_r = isRentalBlocked($r, $blocked_wa_map, $blocked_nik_map); ?>
                    <div style="font-weight:700;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:170px;"><?= $client_name ?><?= renderPinnedBadge($r['created_at'] ?? '', !empty($r['is_extend'])) ?><?php if ($blk_r): ?> <span class="badge badge-danger" style="font-size:9px;" title="Diblokir: <?= esc($blk_r['alasan'] ?? '') ?>">DIBLOKIR</span><?php endif; ?></div>
                    <div class="d-flex flex-wrap mt-1" style="gap:4px;align-items:center;">
                      <!-- Jenis sewa pill -->
                      <span style="background:<?= $jenisBg ?>;color:<?= $jenisColor ?>;font-size:9px;padding:1px 7px;border-radius:99px;font-weight:600;letter-spacing:.3px;">
                        <i class="fas <?= $jenisIcon ?>" style="font-size:8px;margin-right:2px;"></i><?= ucfirst($jenis) ?>
                      </span>
                      <?php if ($denda === 'yes'): ?>
                      <span style="background:#fef2f2;color:#ef4444;font-size:9px;padding:1px 6px;border-radius:99px;font-weight:700;">⚠ Denda</span>
                      <?php endif; ?>
                      <?php if ($rak > 0): ?>
                      <span style="background:#e0f2fe;color:#0369a1;font-size:9px;padding:1px 6px;border-radius:99px;font-weight:600;">Rak <?= $rak ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </td>
              <!-- ── Sisa Hari Cell ── -->
              <td style="min-width:130px;padding:10px 12px;">
                <span class="badge badge-<?= $sisa_color ?? 'secondary' ?>" style="font-size:11px;"><?= $sisaket ?></span>
              </td>
              <!-- ── Harga Cell ── -->
              <td style="min-width:140px;padding:10px 12px;">
                <div style="font-weight:700;font-size:12px;">Rp <?= number_format($total_harga_r, 0, ',', '.') ?></div>
                <div style="font-size:10px;color:#999;margin-top:2px;"><?= $lama_sewa_r ?> hari</div>
                <?php
                  $dibayar_r = (float)($r['jumlah_dibayar'] ?? 0);
                  $sisa_r = max(0, $total_harga_r - $dibayar_r);
                  if (($r['status_pembayaran'] ?? 'belum') === 'sebagian' && $sisa_r > 0):
                ?>
                <div style="font-size:10px;color:#ea580c;font-weight:700;margin-top:2px;">Kurang: Rp <?= number_format($sisa_r, 0, ',', '.') ?></div>
                <?php endif; ?>
                <?php
                  $has_dep_r = isset($r['jumlah_deposit']) && is_numeric($r['jumlah_deposit']);
                  $dep_val_r = $has_dep_r ? (float)$r['jumlah_deposit'] : 700000;
                  $dep_sts_r = $r['status_deposit'] ?? 'belum';
                ?>
                <div style="margin-top:4px;">
                  <?= renderDepositBadge($dep_val_r, $dep_sts_r, 10, '2px 6px') ?>
                </div>
              </td>
              <!-- ── Kurir Cell ── -->
              <td style="min-width:120px;padding:10px 12px;">
                <div class="d-flex flex-column" style="gap:4px; align-items: flex-start;">
                  <?php $kurir_name_r = !empty($r['kurir_id']) && isset($couriers_map[(int)$r['kurir_id']]) ? $couriers_map[(int)$r['kurir_id']] : null; ?>
                  <?php if ($kurir_name_r): ?>
                    <span class="kurir-pill">
                      <i class="fas fa-motorcycle"></i><?= esc($kurir_name_r) ?>
                    </span>
                  <?php else: ?>
                    <span style="color:#cbd5e1;font-size:11px;">—</span>
                  <?php endif; ?>

                  <?php if (!empty($r['barcode'])): ?>
                    <span class="barcode-chip" title="Barcode Laptop">
                      <i class="fas fa-barcode"></i><?= esc($r['barcode']) ?>
                    </span>
                  <?php endif; ?>
                </div>
              </td>

              <!-- ── Status Cell ── -->
              <td style="white-space:nowrap;min-width:140px;padding:10px 12px;">
                <div class="tbl-aksi-wrap">
                  <?= renderQuickPayBadge($r, (float) $total_harga_r, (string) $client_name, $_canChangeBayar) ?>
                  <?php if ($approve === 'approved' || $approve === 'disetujui'): ?>
                    <span class="status-box sb-primary" title="Disetujui"><i class="feather icon-user-check"></i></span>
                  <?php endif; ?>
                  <a href="<?= site_url('erp/rentals/detail/' . $r['rental_id']) ?>"
                     class="tbl-action-btn btn-detail" title="Detail">
                    <i class="fas fa-eye"></i>
                  </a>
                  <button type="button" class="tbl-action-btn btn-block-renter" data-id="<?= $r['rental_id'] ?>" data-name="<?= esc($client_name) ?>" title="Blokir Orang Ini" style="background:#fff1f2;color:#e11d48;border-color:#fecdd3;">
                    <i class="fas fa-ban"></i>
                  </button>
                  <?php if ($_canDel): ?>
                  <button class="delete-rental tbl-action-btn btn-delete" data-id="<?= $r['rental_id'] ?>" title="Hapus">
                    <i class="fas fa-trash-alt"></i>
                  </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php else:
              // Group rendering
              $total_laptops = 0;
              $total_harga_g = 0;
              $jenis = 'pribadi';
              $avatar = '';
              $rak = 0;
              $denda = 'no';

              foreach ($group as $item) {
                  $r_g = $item['rental'];
                  $total_laptops += (int)($r_g['total_laptop'] ?? 0);
                  if ($r_g['jenis_sewa'] === 'perusahaan') {
                      $jenis = 'perusahaan';
                  }
                  if (empty($avatar) && !empty($r_g['file_ktp'])) {
                      $avatar = site_url('uploads/rentals/' . $r_g['file_ktp']);
                  }
                  if ((int)($r_g['rak'] ?? 0) > 0) {
                      $rak = (int)$r_g['rak'];
                  }
                  if (($r_g['status_denda'] ?? 'no') === 'yes') {
                      $denda = 'yes';
                  }

                  $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                  if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                      $d1 = new \DateTime($r_g['invoice_date']);
                      $d2 = new \DateTime($r_g['invoice_due_date']);
                      $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                  }
                  $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                  $item_price = 0;
                  foreach ($items_g as $it_g) {
                      if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                          $item_price += (int)$it_g['total_price'];
                      } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                          $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                      }
                  }
                  if ($item_price <= 0 && !empty($r_g['harga_harian']) && (int)$r_g['harga_harian'] > 0) {
                      $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                  }
                  if ($item_price <= 7000) {
                      $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                      if ($inv_g && (int)$inv_g->grand_total > 7000) $item_price = (int)$inv_g->grand_total;
                  }
                  if ($item_price <= 7000) {
                      try {
                          $pRowG = \App\Libraries\PriceTiers::onlyDaily($db_rl->table('mas_harga'))
                              ->where('nama_harga <=', $lama_sewa_g)
                              ->groupStart()
                                  ->where('nama_harga2 >=', $lama_sewa_g)
                                  ->orWhere('nama_harga2 IS NULL')
                                  ->orWhere('nama_harga2', '')
                              ->groupEnd()
                              ->orderBy('nama_harga', 'DESC')
                              ->get(1)->getRow();
                          if (!$pRowG || (int)($pRowG->harga ?? 0) <= 0) {
                              $pRowG = \App\Libraries\PriceTiers::onlyDaily($db_rl->table('mas_harga'))->orderBy('nama_harga', 'DESC')->get(1)->getRow();
                          }
                          if ($pRowG && (int)$pRowG->harga > 0) {
                              $item_price = ((int)$pRowG->harga * max(1, $lama_sewa_g) * max(1, (int)($r_g['total_laptop'] ?? 1))) + (int)($r_g['biaya_kirim'] ?? 0) + 7000;
                          }
                      } catch (\Throwable $e) {}
                  }
                  $total_harga_g += $item_price;
              }

              if (empty($avatar)) {
                  $avatar = base_url('assets/images/placeholder.png');
              }

              $jenisBg = $jenis === 'perusahaan' ? '#f0f9ff' : '#faf5ff';
              $jenisColor = $jenis === 'perusahaan' ? '#0284c7' : '#7c3aed';
              $jenisIcon  = $jenis === 'perusahaan' ? 'fa-building' : 'fa-user';
            ?>
            <tr class="group-row">
              <td><?= $no_new++; ?></td>
              <!-- ── Customer Cell (Group) ── -->
              <td style="min-width:230px;padding:10px 12px;">
                <div class="d-flex align-items-center" style="gap:11px;">
                  <div style="position:relative;flex-shrink:0;">
                    <img src="<?= $avatar ?>" onerror="this.src='<?= base_url('assets/images/placeholder.png') ?>'"
                         style="width:44px;height:44px;border-radius:12px;object-fit:cover;box-shadow:0 2px 8px rgba(0,0,0,.1);">
                    <?php if ($rak > 0): ?>
                    <span title="Rak <?= $rak ?>"
                          style="position:absolute;bottom:-5px;right:-5px;background:linear-gradient(135deg,#4680ff,#6366f1);color:#fff;font-size:9px;font-weight:800;border-radius:6px;padding:1px 5px;border:2px solid #fff;line-height:1.5;letter-spacing:.5px;"><?= $rak ?></span>
                    <?php endif; ?>
                  </div>
                  <div style="min-width:0;flex:1;">
                    <div style="font-weight:700;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:190px; display:inline-flex; align-items:center;">
                      <?= $client_key ?>
                      <span class="badge badge-primary ml-1" style="font-size:9px;">Grup</span>
                      <?= renderGroupPinnedBadge($group) ?>
                      <button class="btn btn-xs btn-link toggle-group-btn" style="padding:0; margin-left:6px; color:#4680ff;" onclick="$(this).closest('tr').toggleClass('expanded'); $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up'); event.stopPropagation();" title="Toggle Detail Unit">
                        <i class="fas fa-chevron-down" style="font-size:10px;"></i>
                      </button>
                    </div>
                    <div class="d-flex flex-wrap mt-1" style="gap:4px;align-items:center;">
                      <span style="background:<?= $jenisBg ?>;color:<?= $jenisColor ?>;font-size:9px;padding:1px 7px;border-radius:99px;font-weight:600;letter-spacing:.3px;">
                        <i class="fas <?= $jenisIcon ?>" style="font-size:8px;margin-right:2px;"></i><?= ucfirst($jenis) ?>
                      </span>
                      <?php if ($denda === 'yes'): ?>
                      <span style="background:#fef2f2;color:#ef4444;font-size:9px;padding:1px 6px;border-radius:99px;font-weight:700;">⚠ Denda</span>
                      <?php endif; ?>
                      <?php if ($rak > 0): ?>
                      <span style="background:#e0f2fe;color:#0369a1;font-size:9px;padding:1px 6px;border-radius:99px;font-weight:600;">Rak <?= $rak ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
                <div class="expanded-info mt-2 pt-2" style="border-top:1px dashed #c7d2fe;">
                  <span style="display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#4f46e5;font-weight:700;font-size:10px;padding:2px 8px;border-radius:6px;border:1px solid #c7d2fe;">
                    <i class="fas fa-layer-group" style="font-size:9px;"></i> <?= count($group) ?> Unit Sewa
                  </span>
                </div>
              </td>
              <!-- ── Sisa Hari Cell (Group) ── -->
              <td style="min-width:130px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $dueDate_first = new \DateTime(!empty($first_item['invoice_due_date']) ? $first_item['invoice_due_date'] : 'now');
                    $today_first   = new \DateTime('today');
                    $diff_first    = $today_first->diff($dueDate_first);
                    $days_first    = $diff_first->invert ? -$diff_first->days : $diff_first->days;
                    if ($days_first > 0) { $sisaket_first = $days_first . ' hari'; $sisa_color_first = $days_first <= 3 ? 'danger' : ($days_first <= 7 ? 'warning' : 'secondary'); }
                    elseif ($days_first === 0) { $sisaket_first = 'Hari ini'; $sisa_color_first = 'danger'; }
                    else { $sisaket_first = abs($days_first).' hari telat'; $sisa_color_first = 'danger'; } if ((isset($multiBillingIds[(int) ($first_item['rental_id'] ?? 0)]) && strtolower((string) ($first_item['status'] ?? '')) === 'new')) { $sisaket_first = 'Sudah bayar | ' . $dueDate_first->format('d/m/Y'); $sisa_color_first = 'success'; }
                  ?>
                  <span class="badge badge-<?= $sisa_color_first ?>" style="font-size:10px;">
                    <?= $sisaket_first ?>
                  </span>
                  <span style="font-size:9px;color:#64748b;margin-left:2px;font-weight:700;">(+<?= count($group) - 1 ?> lainnya)</span>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                       $r_g = $item['rental'];
                       $dueDate = new \DateTime(!empty($r_g['invoice_due_date']) ? $r_g['invoice_due_date'] : 'now');
                       $today   = new \DateTime('today');
                       $diff    = $today->diff($dueDate);
                       $days    = $diff->invert ? -$diff->days : $diff->days;
                       if ($days > 0) { $sisaket = $days . ' hari | ' . $dueDate->format('d/m/Y'); $sisa_color = $days <= 3 ? 'danger' : ($days <= 7 ? 'warning' : 'secondary'); }
                       elseif ($days === 0) { $sisaket = 'Hari ini | ' . $dueDate->format('d/m/Y'); $sisa_color = 'danger'; }
                       else { $sisaket = abs($days).' hari telat | ' . $dueDate->format('d/m/Y'); $sisa_color = 'danger'; } if ((isset($multiBillingIds[(int) ($r_g['rental_id'] ?? 0)]) && strtolower((string) ($r_g['status'] ?? '')) === 'new')) { $sisaket = 'Sudah bayar | ' . $dueDate->format('d/m/Y'); $sisa_color = 'success'; }
                    ?>
                      <div class="group-item-row" style="gap:7px; justify-content: flex-start; align-items: center;">
                        <span class="badge badge-<?= $sisa_color ?>" style="font-size:10.5px;">
                          <?= $sisaket ?>
                        </span>
                        <span class="sub-unit-tag">#<?= $idx+1 ?></span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Harga Cell (Group) ── -->
              <td style="min-width:140px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <div style="font-weight:700;font-size:12px;">Rp <?= number_format($total_harga_g, 0, ',', '.') ?></div>
                  <div style="font-size:9px;color:#999;margin-top:2px;">Total (<?= count($group) ?> sewa)</div>
                  <?php
                    $g_dep_total = 0;
                    foreach ($group as $g_item) {
                      $g_r = $g_item['rental'];
                      if (($g_r['status_deposit'] ?? 'belum') !== 'sudah') {
                        $has_g_dep = isset($g_r['jumlah_deposit']) && is_numeric($g_r['jumlah_deposit']);
                        $g_dep_total += $has_g_dep ? (float)$g_r['jumlah_deposit'] : 700000;
                      }
                    }
                  ?>
                  <div style="margin-top:3px;">
                    <?= renderDepositBadge($g_dep_total, 'belum', 10, '2px 6px') ?>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                      if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                          $d1 = new \DateTime($r_g['invoice_date']);
                          $d2 = new \DateTime($r_g['invoice_due_date']);
                          $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                      }
                      $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                      $item_price = 0;
                      foreach ($items_g as $it_g) {
                          if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                              $item_price += (int)$it_g['total_price'];
                          } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                              $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                          }
                      }
                      if ($item_price <= 0) {
                          $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                          if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                      }
                      if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                          $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                      }
                      $has_u_dep = isset($r_g['jumlah_deposit']) && is_numeric($r_g['jumlah_deposit']);
                      $g_dep_unit = $has_u_dep ? (float)$r_g['jumlah_deposit'] : 700000;
                      $g_dep_sts  = $r_g['status_deposit'] ?? 'belum';
                      $g_dibayar = (float)($r_g['jumlah_dibayar'] ?? 0);
                      $g_sisa = max(0, $item_price - $g_dibayar);
                    ?>
                      <div class="group-item-row" style="flex-direction: column; align-items: flex-start !important; justify-content: center !important; text-align: left !important;">
                        <div style="font-weight:700;font-size:12px;color:#1e293b;">Rp <?= number_format($item_price, 0, ',', '.') ?></div>
                        <div style="font-size:10px;color:#999;margin-top:1px;"><?= $lama_sewa_g ?> hari</div>
                        <?php if (($r_g['status_pembayaran'] ?? 'belum') === 'sebagian' && $g_sisa > 0): ?>
                          <div style="font-size:10px;color:#ea580c;font-weight:700;margin-top:1px;">Kurang: Rp <?= number_format($g_sisa, 0, ',', '.') ?></div>
                        <?php endif; ?>
                        <div style="margin-top:3px;">
                          <?= renderDepositBadge($g_dep_unit, $g_dep_sts, 10, '2px 6px') ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Kurir Cell (Group) ── -->
              <td style="min-width:120px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $kurir_name_first = !empty($first_item['kurir_id']) && isset($couriers_map[(int)$first_item['kurir_id']]) ? $couriers_map[(int)$first_item['kurir_id']] : null;
                  ?>
                  <div class="d-flex align-items-center flex-wrap" style="gap:4px;">
                    <?php if ($kurir_name_first): ?>
                      <span class="kurir-pill" style="font-size:9.5px;padding:2px 6px;">
                        <i class="fas fa-motorcycle"></i><?= esc($kurir_name_first) ?>
                      </span>
                    <?php endif; ?>
                    <?php if (!empty($first_item['barcode'])): ?>
                      <span class="barcode-chip" style="font-size:9.5px;padding:2px 6px;" title="Barcode Laptop">
                        <i class="fas fa-barcode"></i><?= esc($first_item['barcode']) ?>
                      </span>
                    <?php endif; ?>
                    <?php if (!$kurir_name_first && empty($first_item['barcode'])): ?>
                      <span style="color:#cbd5e1;font-size:11px;">—</span>
                    <?php endif; ?>
                    <span style="font-size:9px;color:#94a3b8;font-weight:700;margin-left:2px;">(+<?= count($group) - 1 ?>)</span>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $kurir_name = !empty($r_g['kurir_id']) && isset($couriers_map[(int)$r_g['kurir_id']]) ? $couriers_map[(int)$r_g['kurir_id']] : null;
                    ?>
                      <div class="group-item-row" style="flex-direction: column; align-items: flex-start !important; justify-content: center !important; gap: 4px; text-align: left !important;">
                        <?php if ($kurir_name): ?>
                          <span class="kurir-pill">
                            <i class="fas fa-motorcycle"></i><?= esc($kurir_name) ?>
                          </span>
                        <?php endif; ?>
                        <?php if (!empty($r_g['barcode'])): ?>
                          <span class="barcode-chip" title="Barcode Laptop">
                            <i class="fas fa-barcode"></i><?= esc($r_g['barcode']) ?>
                          </span>
                        <?php endif; ?>
                        <?php if (!$kurir_name && empty($r_g['barcode'])): ?>
                          <span style="color:#cbd5e1;font-size:11px;">—</span>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Status Cell (Group) ── -->
              <td style="white-space:nowrap;min-width:140px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $bayar_first = $first_item['status_pembayaran'] ?? 'belum';
                    $approve_first = $first_item['status_approve'] ?? '';
                  ?>
                  <div class="d-flex align-items-center" style="gap:4px;">

                    <?php if ($bayar_first === 'sudah'): ?>
                      <span class="status-box sb-success" title="Lunas" style="padding:2px 4px;font-size:9px;"><i class="feather icon-check-circle" style="font-size:10px;"></i></span>
                    <?php elseif ($bayar_first === 'sebagian'): ?>
                      <span class="status-box" style="background:#fff7ed;color:#ea580c;border-color:#fed7aa;padding:2px 4px;font-size:9px;" title="Sebagian"><i class="feather icon-percent" style="font-size:10px;"></i></span>
                    <?php else: ?>
                      <span class="status-box sb-warning" title="Belum Bayar" style="padding:2px 4px;font-size:9px;"><i class="feather icon-clock" style="font-size:10px;"></i></span>
                    <?php endif; ?>
                    <?php if ($approve_first === 'approved' || $approve_first === 'disetujui'): ?>
                      <span class="status-box sb-primary" title="Disetujui" style="padding:2px 4px;font-size:9px;"><i class="feather icon-user-check" style="font-size:10px;"></i></span>
                    <?php endif; ?>
                    <span style="font-size:9px;color:#94a3b8;font-weight:700;margin-left:2px;">(+<?= count($group) - 1 ?>)</span>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $bayar = $r_g['status_pembayaran'] ?? 'belum';
                      $approve = $r_g['status_approve'] ?? '';

                      $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                      if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                          $d1 = new \DateTime($r_g['invoice_date']);
                          $d2 = new \DateTime($r_g['invoice_due_date']);
                          $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                      }
                      $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                      $item_price = 0;
                      foreach ($items_g as $it_g) {
                          if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                              $item_price += (int)$it_g['total_price'];
                          } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                              $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                          }
                      }
                      if ($item_price <= 0) {
                          $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                          if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                      }
                      if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                          $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                      }
                    ?>
                      <div class="group-item-row" style="align-items:center; justify-content: flex-start;">
                        <div class="tbl-aksi-wrap">
                          <?= renderQuickPayBadge($r_g, (float) $item_price, (string) $client_key, $_canChangeBayar) ?>
                          <?php if ($approve === 'approved' || $approve === 'disetujui'): ?>
                            <span class="status-box sb-primary" title="Disetujui"><i class="feather icon-user-check"></i></span>
                          <?php endif; ?>
                          <a href="<?= site_url('erp/rentals/detail/' . $r_g['rental_id']) ?>"
                             class="tbl-action-btn btn-detail" title="Detail">
                            <i class="fas fa-eye"></i>
                          </a>
                          <?php if ($_canDel): ?>
                          <button class="delete-rental tbl-action-btn btn-delete" data-id="<?= $r_g['rental_id'] ?>" title="Hapus">
                            <i class="fas fa-trash-alt"></i>
                          </button>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
            </tr>
            <?php endif;
            endforeach; ?>
                  <?php if (empty($rentals)): ?>
                  <tr><td colspan="6" class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-2x mb-2 d-block" style="opacity:.3"></i>
                    Tidak ada data New Client
                  </td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Tab: Pending Client -->
          <?php endif; ?>
          <?php if ($_canTabPnd): ?>
          <div class="tab-pane fade" id="tab-pending" role="tabpanel">
            <div class="box-datatable table-responsive">
              <table id="table_tab-pending" class="rental-table" style="width:100%">
                <thead style="background:linear-gradient(135deg,#eef2ff,#e0e7ff);">
                  <tr>
                    <th style="width:44px;padding:13px 12px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;text-align:center;">#</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;"><i class="fas fa-user mr-1" style="opacity:.6;"></i>Customer</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;"><i class="fas fa-clock mr-1" style="opacity:.6;"></i>Sisa Waktu</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;"><i class="fas fa-tag mr-1" style="opacity:.6;"></i>Harga</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;"><i class="fas fa-motorcycle mr-1" style="opacity:.6;"></i>Kurir/Barcode</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#4f46e5;border:none;border-bottom:2px solid #c7d2fe;"><i class="fas fa-ellipsis-h mr-1" style="opacity:.6;"></i>Aksi</th>
                  </tr>
                </thead>
                <tbody>
            <?php $no_pending = 1; foreach ($grouped_pending as $client_key => $group):
              if (count($group) === 1):
                $r = $group[0]['rental'];
                $cname = $group[0]['client_name'];
                $cust_x = $group[0]['cust'];

                $lama_sewa_x = (int)($r['lama_sewa'] ?? 0);
                if ($lama_sewa_x <= 0 && !empty($r['invoice_date']) && !empty($r['invoice_due_date'])) {
                    $d1 = new \DateTime($r['invoice_date']);
                    $d2 = new \DateTime($r['invoice_due_date']);
                    $lama_sewa_x = max(1, (int)$d1->diff($d2)->days);
                }
                if (!isset($db_rl)) $db_rl = \Config\Database::connect();
                $items_x = $db_rl->table('ci_rental_items')->where('rental_id', $r['rental_id'])->get()->getResultArray();
                $total_harga_x = 0;
                foreach ($items_x as $it_x) {
                    if (!empty($it_x['total_price']) && $it_x['total_price'] > 0) {
                        $total_harga_x += (int)$it_x['total_price'];
                    } elseif (!empty($it_x['unit_price']) && $it_x['unit_price'] > 0) {
                        $total_harga_x += ($it_x['unit_price'] * ($it_x['quantity'] ?? 1) * $lama_sewa_x);
                    }
                }
                if ($total_harga_x <= 0) {
                    $inv_x = $db_rl->table('ci_invoices')->where('rental_id', $r['rental_id'])->get()->getRow();
                    if ($inv_x && $inv_x->grand_total > 0) $total_harga_x = (int)$inv_x->grand_total;
                }
                if ($total_harga_x <= 0 && !empty($r['harga_harian'])) {
                    $total_harga_x = (int)$r['harga_harian'] * max(1, (int)$r['lama_sewa']);
                }
                $fileName_x  = $r['file_ktp'] ?? '';
                $ph_x        = base_url('assets/images/placeholder.png');
                $avatar_x    = !empty($fileName_x) ? site_url('uploads/rentals/'.$fileName_x) : $ph_x;
                $dueDate_x = new \DateTime(!empty($r['invoice_due_date']) ? $r['invoice_due_date'] : 'now');
                $today_x   = new \DateTime('today');
                $diff_x    = $today_x->diff($dueDate_x);
                $days_x    = $diff_x->invert ? -$diff_x->days : $diff_x->days;
                if ($days_x > 0) { $sisa_x='+'.$days_x.' hari | ' . $dueDate_x->format('d/m/Y'); $sisa_color_x = $days_x <= 3 ? 'danger' : ($days_x <= 7 ? 'warning' : 'secondary'); }
                elseif ($days_x === 0) { $sisa_x='Hari ini | ' . $dueDate_x->format('d/m/Y'); $sisa_color_x = 'danger'; }
                else { $sisa_x=abs($days_x).' hari telat | ' . $dueDate_x->format('d/m/Y'); $sisa_color_x = 'danger'; } if ((isset($multiBillingIds[(int) ($r['rental_id'] ?? 0)]) && strtolower((string) ($r['status'] ?? '')) === 'new')) { $sisa_x = 'Sudah bayar | ' . $dueDate_x->format('d/m/Y'); $sisa_color_x = 'success'; }
                $bayar_x   = $r['status_pembayaran'] ?? 'belum';
                $denda_x   = $r['status_denda']      ?? 'no';
                $approve_x = $r['status_approve']    ?? '';
                $laptop_x  = (int)($r['total_laptop'] ?? 0);
                $rak_x     = (int)($r['rak'] ?? 0);
                $jenis_x   = $r['jenis_sewa'] ?? 'pribadi';
            ?>
            <tr>
              <td><?= $no_pending++; ?></td>
              <td style="min-width:200px;padding:8px 12px;">
                <div class="d-flex align-items-center" style="gap:10px;">
                  <div style="position:relative;flex-shrink:0;">
                    <img src="<?= $avatar_x ?>" onerror="this.src='<?= $ph_x ?>'"
                         style="width:40px;height:40px;border-radius:10px;object-fit:cover;">
                    <?php if ($rak_x > 0): ?>
                    <span style="position:absolute;bottom:-4px;right:-4px;background:#4680ff;color:#fff;font-size:9px;font-weight:700;border-radius:99px;padding:1px 4px;border:2px solid #fff;"><?= $rak_x ?></span>
                    <?php endif; ?>
                  </div>
                  <div>
                    <?php $blk_x = isRentalBlocked($r, $blocked_wa_map, $blocked_nik_map); ?>
                    <div style="font-weight:600;font-size:13px;max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= $cname ?><?= renderPinnedBadge($r['created_at'] ?? '', !empty($r['is_extend'])) ?><?php if ($blk_x): ?> <span class="badge badge-danger" style="font-size:9px;" title="Diblokir: <?= esc($blk_x['alasan'] ?? '') ?>">DIBLOKIR</span><?php endif; ?></div>
                    <div class="d-flex flex-wrap mt-1" style="gap:3px;">
                      <span style="font-size:10px;color:#94a3b8;"><?= $jenis_x === 'perusahaan' ? '🏢 Perusahaan' : '👤 Pribadi' ?></span>
                      <?php if ($denda_x === 'yes'): ?><span style="font-size:10px;color:#ef4444;">⚠ Denda</span><?php endif; ?>
                      <?php if ($rak_x > 0): ?><span style="font-size:10px;color:#0369a1;background:#e0f2fe;padding:1px 6px;border-radius:99px;font-weight:600;">Rak <?= $rak_x ?></span><?php endif; ?>
                    </div>
                    <?= renderPendingVerificationBar($r) ?>
                  </div>
                </div>
              </td>
              <td style="min-width:110px;">
                <span class="badge badge-<?= $sisa_color_x ?? 'secondary' ?>" style="font-size:11px;"><?= $sisa_x ?></span>
              </td>
              <td style="min-width:120px;padding:8px 12px;">
                <div style="font-weight:700;font-size:12px;">Rp <?= number_format($total_harga_x, 0, ',', '.') ?></div>
                <div style="font-size:10px;color:#999;"><?= $lama_sewa_x ?> hari</div>
                <?php
                  $has_dep_x = isset($r['jumlah_deposit']) && is_numeric($r['jumlah_deposit']);
                  $dep_val_x = $has_dep_x ? (float)$r['jumlah_deposit'] : 700000;
                  $dep_sts_x = $r['status_deposit'] ?? 'belum';
                ?>
                <div style="margin-top:4px;">
                  <?= renderDepositBadge($dep_val_x, $dep_sts_x, 10, '2px 6px') ?>
                </div>
              </td>
              <td style="min-width:120px;padding:8px 12px;">
                <div class="d-flex flex-column" style="gap:5px; align-items: flex-start;">
                  <?php $kurir_name_x = !empty($r['kurir_id']) && isset($couriers_map[(int)$r['kurir_id']]) ? $couriers_map[(int)$r['kurir_id']] : null; ?>
                  <?php if ($kurir_name_x): ?>
                    <span class="kurir-pill">
                      <i class="fas fa-motorcycle"></i><?= esc($kurir_name_x) ?>
                    </span>
                  <?php else: ?>
                    <span style="color:#cbd5e1;font-size:11px;">—</span>
                  <?php endif; ?>

                  <?php if (!empty($r['barcode'])): ?>
                    <span class="barcode-chip" title="Barcode Laptop">
                      <i class="fas fa-barcode"></i><?= esc($r['barcode']) ?>
                    </span>
                  <?php endif; ?>
                </div>
              </td>
              <td style="white-space:nowrap;min-width:140px;padding:10px 12px;">
                <div class="tbl-aksi-wrap">
                  <?= renderQuickPayBadge($r, (float) $total_harga_x, (string) $cname, $_canChangeBayar) ?>
                  <a href="<?= site_url('erp/rentals/detail/'.$r['rental_id']) ?>"
                     class="tbl-action-btn btn-detail" title="Detail">
                    <i class="fas fa-eye"></i>
                  </a>
                  <button type="button" class="tbl-action-btn btn-block-renter" data-id="<?= $r['rental_id'] ?>" data-name="<?= esc($cname) ?>" title="Blokir Orang Ini" style="background:#fff1f2;color:#e11d48;border-color:#fecdd3;">
                    <i class="fas fa-ban"></i>
                  </button>
                  <?php if ($_canDel): ?>
                  <button class="delete-rental tbl-action-btn btn-delete" data-id="<?= $r['rental_id'] ?>" title="Hapus">
                    <i class="fas fa-trash-alt"></i>
                  </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php else:
              // Group rendering
              $total_laptops = 0;
              $total_harga_g = 0;
              $jenis = 'pribadi';
              $avatar = '';
              $rak = 0;
              $denda = 'no';

              foreach ($group as $item) {
                  $r_g = $item['rental'];
                  $total_laptops += (int)($r_g['total_laptop'] ?? 0);
                  if ($r_g['jenis_sewa'] === 'perusahaan') {
                      $jenis = 'perusahaan';
                  }
                  if (empty($avatar) && !empty($r_g['file_ktp'])) {
                      $avatar = site_url('uploads/rentals/' . $r_g['file_ktp']);
                  }
                  if ((int)($r_g['rak'] ?? 0) > 0) {
                      $rak = (int)$r_g['rak'];
                  }
                  if (($r_g['status_denda'] ?? 'no') === 'yes') {
                      $denda = 'yes';
                  }

                  $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                  if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                      $d1 = new \DateTime($r_g['invoice_date']);
                      $d2 = new \DateTime($r_g['invoice_due_date']);
                      $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                  }
                  $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                  $item_price = 0;
                  foreach ($items_g as $it_g) {
                      if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                          $item_price += (int)$it_g['total_price'];
                      } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                          $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                      }
                  }
                  if ($item_price <= 0) {
                      $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                      if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                  }
                  if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                      $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                  }
                  $total_harga_g += $item_price;
              }

              if (empty($avatar)) {
                  $avatar = base_url('assets/images/placeholder.png');
              }

              $jenisBg = $jenis === 'perusahaan' ? '#f0f9ff' : '#faf5ff';
              $jenisColor = $jenis === 'perusahaan' ? '#0284c7' : '#7c3aed';
              $jenisIcon  = $jenis === 'perusahaan' ? 'fa-building' : 'fa-user';
            ?>
            <tr class="group-row">
              <td><?= $no_pending++; ?></td>
              <!-- ── Customer Cell (Group) ── -->
              <td style="min-width:200px;padding:10px 12px;">
                <div class="d-flex align-items-center" style="gap:10px;">
                  <div style="position:relative;flex-shrink:0;">
                    <img src="<?= $avatar ?>" onerror="this.src='<?= base_url('assets/images/placeholder.png') ?>'"
                         style="width:40px;height:40px;border-radius:10px;object-fit:cover;">
                    <?php if ($rak > 0): ?>
                    <span style="position:absolute;bottom:-4px;right:-4px;background:#4680ff;color:#fff;font-size:9px;font-weight:700;border-radius:99px;padding:1px 4px;border:2px solid #fff;"><?= $rak ?></span>
                    <?php endif; ?>
                  </div>
                  <div>
                    <div style="font-weight:700;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:180px; display:inline-flex; align-items:center;">
                      <?= $client_key ?>
                      <span class="badge badge-primary ml-1" style="font-size:9px;">Grup</span>
                      <?= renderGroupPinnedBadge($group) ?>
                      <button class="btn btn-xs btn-link toggle-group-btn" style="padding:0; margin-left:6px; color:#4680ff;" onclick="$(this).closest('tr').toggleClass('expanded'); $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up'); event.stopPropagation();" title="Toggle Detail Unit">
                        <i class="fas fa-chevron-down" style="font-size:10px;"></i>
                      </button>
                    </div>
                    <div class="d-flex flex-wrap mt-1" style="gap:3px;align-items:center;">
                      <span style="background:<?= $jenisBg ?>;color:<?= $jenisColor ?>;font-size:9px;padding:1px 7px;border-radius:99px;font-weight:600;letter-spacing:.3px;">
                        <i class="fas <?= $jenisIcon ?>" style="font-size:8px;margin-right:2px;"></i><?= ucfirst($jenis) ?>
                      </span>
                      <?php if ($denda === 'yes'): ?>
                      <span style="background:#fef2f2;color:#ef4444;font-size:9px;padding:1px 6px;border-radius:99px;font-weight:700;">⚠ Denda</span>
                      <?php endif; ?>
                      <?php if ($rak > 0): ?>
                      <span style="background:#e0f2fe;color:#0369a1;font-size:9px;padding:1px 6px;border-radius:99px;font-weight:600;">🗄 Rak <?= $rak ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
                <div class="expanded-info mt-2 pt-2" style="border-top:1px dashed #c7d2fe;">
                  <span style="display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#4f46e5;font-weight:700;font-size:10px;padding:2px 8px;border-radius:6px;border:1px solid #c7d2fe;">
                    <i class="fas fa-layer-group" style="font-size:9px;"></i> <?= count($group) ?> Unit Sewa
                  </span>
                </div>
              </td>
              <!-- ── Sisa Hari Cell (Group) ── -->
              <td style="min-width:110px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $dueDate_first = new \DateTime(!empty($first_item['invoice_due_date']) ? $first_item['invoice_due_date'] : 'now');
                    $today_first   = new \DateTime('today');
                    $diff_first    = $today_first->diff($dueDate_first);
                    $days_first    = $diff_first->invert ? -$diff_first->days : $diff_first->days;
                    if ($days_first > 0) { $sisaket_first = $days_first . ' hari'; $sisa_color_first = $days_first <= 3 ? 'danger' : ($days_first <= 7 ? 'warning' : 'secondary'); }
                    elseif ($days_first === 0) { $sisaket_first = 'Hari ini'; $sisa_color_first = 'danger'; }
                    else { $sisaket_first = abs($days_first).' hari telat'; $sisa_color_first = 'danger'; } if ((isset($multiBillingIds[(int) ($first_item['rental_id'] ?? 0)]) && strtolower((string) ($first_item['status'] ?? '')) === 'new')) { $sisaket_first = 'Sudah bayar | ' . $dueDate_first->format('d/m/Y'); $sisa_color_first = 'success'; }
                  ?>
                  <span class="badge badge-<?= $sisa_color_first ?>" style="font-size:10px;">
                    <?= $sisaket_first ?>
                  </span>
                  <span style="font-size:9px;color:#64748b;margin-left:2px;font-weight:700;">(+<?= count($group) - 1 ?> lainnya)</span>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $dueDate = new \DateTime(!empty($r_g['invoice_due_date']) ? $r_g['invoice_due_date'] : 'now');
                      $today   = new \DateTime('today');
                      $diff    = $today->diff($dueDate);
                      $days    = $diff->invert ? -$diff->days : $diff->days;
                      if ($days > 0) { $sisaket = $days . ' hari | ' . $dueDate->format('d/m/Y'); $sisa_color = $days <= 3 ? 'danger' : ($days <= 7 ? 'warning' : 'secondary'); }
                      elseif ($days === 0) { $sisaket = 'Hari ini | ' . $dueDate->format('d/m/Y'); $sisa_color = 'danger'; }
                      else { $sisaket = abs($days).' hari telat | ' . $dueDate->format('d/m/Y'); $sisa_color = 'danger'; } if ((isset($multiBillingIds[(int) ($r_g['rental_id'] ?? 0)]) && strtolower((string) ($r_g['status'] ?? '')) === 'new')) { $sisaket = 'Sudah bayar | ' . $dueDate->format('d/m/Y'); $sisa_color = 'success'; }
                    ?>
                      <div class="group-item-row" style="gap:7px; justify-content: flex-start; align-items: center;">
                        <span class="badge badge-<?= $sisa_color ?>" style="font-size:10.5px;">
                          <?= $sisaket ?>
                        </span>
                        <span class="sub-unit-tag">#<?= $idx+1 ?></span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Harga Cell (Group) ── -->
              <td style="min-width:120px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <div style="font-weight:700;font-size:12px;">Rp <?= number_format($total_harga_g, 0, ',', '.') ?></div>
                  <div style="font-size:9px;color:#999;margin-top:2px;">Total (<?= count($group) ?> sewa)</div>
                  <?php
                    $g_dep_total_p = 0;
                    foreach ($group as $g_item) {
                      $g_r = $g_item['rental'];
                      if (($g_r['status_deposit'] ?? 'belum') !== 'sudah') {
                        $has_gp_dep = isset($g_r['jumlah_deposit']) && is_numeric($g_r['jumlah_deposit']);
                        $g_dep_total_p += $has_gp_dep ? (float)$g_r['jumlah_deposit'] : 700000;
                      }
                    }
                  ?>
                  <div style="margin-top:3px;">
                    <?= renderDepositBadge($g_dep_total_p, 'belum', 10, '2px 6px') ?>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                      if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                          $d1 = new \DateTime($r_g['invoice_date']);
                          $d2 = new \DateTime($r_g['invoice_due_date']);
                          $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                      }
                      $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                      $item_price = 0;
                      foreach ($items_g as $it_g) {
                          if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                              $item_price += (int)$it_g['total_price'];
                          } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                              $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                          }
                      }
                      if ($item_price <= 0) {
                          $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                          if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                      }
                      if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                          $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                      }
                      $has_up_dep = isset($r_g['jumlah_deposit']) && is_numeric($r_g['jumlah_deposit']);
                      $g_dep_unit_p = $has_up_dep ? (float)$r_g['jumlah_deposit'] : 700000;
                      $g_dep_sts_p  = $r_g['status_deposit'] ?? 'belum';
                      $g_dibayar_p = (float)($r_g['jumlah_dibayar'] ?? 0);
                      $g_sisa_p = max(0, $item_price - $g_dibayar_p);
                    ?>
                      <div class="group-item-row" style="flex-direction: column; align-items: flex-start !important; justify-content: center !important; text-align: left !important;">
                        <div style="font-weight:700;font-size:12px;color:#1e293b;">Rp <?= number_format($item_price, 0, ',', '.') ?></div>
                        <div style="font-size:10px;color:#999;margin-top:1px;"><?= $lama_sewa_g ?> hari</div>
                        <?php if (($r_g['status_pembayaran'] ?? 'belum') === 'sebagian' && $g_sisa_p > 0): ?>
                          <div style="font-size:10px;color:#ea580c;font-weight:700;margin-top:1px;">Kurang: Rp <?= number_format($g_sisa_p, 0, ',', '.') ?></div>
                        <?php endif; ?>
                        <div style="margin-top:3px;">
                          <?= renderDepositBadge($g_dep_unit_p, $g_dep_sts_p, 10, '2px 6px') ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Kurir Cell (Group) ── -->
              <td style="min-width:120px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $kurir_name_first = !empty($first_item['kurir_id']) && isset($couriers_map[(int)$first_item['kurir_id']]) ? $couriers_map[(int)$first_item['kurir_id']] : null;
                  ?>
                  <div class="d-flex align-items-center flex-wrap" style="gap:4px;">
                    <?php if ($kurir_name_first): ?>
                      <span class="kurir-pill" style="font-size:9.5px;padding:2px 6px;">
                        <i class="fas fa-motorcycle"></i><?= esc($kurir_name_first) ?>
                      </span>
                    <?php endif; ?>
                    <?php if (!empty($first_item['barcode'])): ?>
                      <span class="barcode-chip" style="font-size:9.5px;padding:2px 6px;" title="Barcode Laptop">
                        <i class="fas fa-barcode"></i><?= esc($first_item['barcode']) ?>
                      </span>
                    <?php endif; ?>
                    <?php if (!$kurir_name_first && empty($first_item['barcode'])): ?>
                      <span style="color:#cbd5e1;font-size:11px;">—</span>
                    <?php endif; ?>
                    <span style="font-size:9px;color:#94a3b8;font-weight:700;margin-left:2px;">(+<?= count($group) - 1 ?>)</span>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $kurir_name = !empty($r_g['kurir_id']) && isset($couriers_map[(int)$r_g['kurir_id']]) ? $couriers_map[(int)$r_g['kurir_id']] : null;
                    ?>
                      <div class="group-item-row" style="flex-direction: column; align-items: flex-start !important; justify-content: center !important; gap: 4px; text-align: left !important;">
                        <?php if ($kurir_name): ?>
                          <span class="kurir-pill">
                            <i class="fas fa-motorcycle"></i><?= esc($kurir_name) ?>
                          </span>
                        <?php endif; ?>
                        <?php if (!empty($r_g['barcode'])): ?>
                          <span class="barcode-chip" title="Barcode Laptop">
                            <i class="fas fa-barcode"></i><?= esc($r_g['barcode']) ?>
                          </span>
                        <?php endif; ?>
                        <?php if (!$kurir_name && empty($r_g['barcode'])): ?>
                          <span style="color:#cbd5e1;font-size:11px;">—</span>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Status Cell (Group) ── -->
              <td style="white-space:nowrap;min-width:140px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $bayar_first = $first_item['status_pembayaran'] ?? 'belum';
                  ?>
                  <div class="d-flex align-items-center" style="gap:4px;">

                    <?php if ($bayar_first === 'sudah'): ?>
                      <span class="status-box sb-success" title="Lunas" style="padding:2px 4px;font-size:9px;"><i class="feather icon-check-circle" style="font-size:10px;"></i></span>
                    <?php elseif ($bayar_first === 'sebagian'): ?>
                      <span class="status-box" style="background:#fff7ed;color:#ea580c;border-color:#fed7aa;padding:2px 4px;font-size:9px;" title="Sebagian"><i class="feather icon-percent" style="font-size:10px;"></i></span>
                    <?php else: ?>
                      <span class="status-box sb-warning" title="Belum Bayar" style="padding:2px 4px;font-size:9px;"><i class="feather icon-clock" style="font-size:10px;"></i></span>
                    <?php endif; ?>
                    <span style="font-size:9px;color:#94a3b8;font-weight:700;margin-left:2px;">(+<?= count($group) - 1 ?>)</span>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $bayar = $r_g['status_pembayaran'] ?? 'belum';

                      $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                      if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                          $d1 = new \DateTime($r_g['invoice_date']);
                          $d2 = new \DateTime($r_g['invoice_due_date']);
                          $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                      }
                      $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                      $item_price = 0;
                      foreach ($items_g as $it_g) {
                          if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                              $item_price += (int)$it_g['total_price'];
                          } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                              $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                          }
                      }
                      if ($item_price <= 0) {
                          $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                          if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                      }
                      if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                          $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                      }
                    ?>
                      <div class="group-item-row" style="align-items:center; justify-content: flex-start;">
                        <div class="tbl-aksi-wrap">
                          <?= renderQuickPayBadge($r_g, (float) $item_price, (string) $client_key, $_canChangeBayar) ?>
                          <a href="<?= site_url('erp/rentals/detail/' . $r_g['rental_id']) ?>"
                             class="tbl-action-btn btn-detail" title="Detail">
                            <i class="fas fa-eye"></i>
                          </a>
                          <?php if ($_canDel): ?>
                          <button class="delete-rental tbl-action-btn btn-delete" data-id="<?= $r_g['rental_id'] ?>" title="Hapus">
                            <i class="fas fa-trash-alt"></i>
                          </button>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
            </tr>
            <?php endif;
            endforeach; ?>
            </tbody>
              </table>
            </div>
          </div>
          <!-- Tab: Client Masalah -->
          <?php endif; ?>
          <?php if ($_canTabMsl): ?>
          <div class="tab-pane fade" id="tab-masalah" role="tabpanel">
            <div class="box-datatable table-responsive">
              <table id="table_tab-masalah" class="rental-table" style="width:100%">
                <thead style="background:linear-gradient(135deg,#fff0f0,#ffe0e0);">
                  <tr>
                    <th style="width:44px;padding:13px 12px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#b91c1c;border:none;border-bottom:2px solid #fca5a5;text-align:center;">#</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#b91c1c;border:none;border-bottom:2px solid #fca5a5;"><i class="fas fa-user mr-1" style="opacity:.6;"></i>Customer</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#b91c1c;border:none;border-bottom:2px solid #fca5a5;"><i class="fas fa-clock mr-1" style="opacity:.6;"></i>Sisa Waktu</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#b91c1c;border:none;border-bottom:2px solid #fca5a5;"><i class="fas fa-tag mr-1" style="opacity:.6;"></i>Harga</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#b91c1c;border:none;border-bottom:2px solid #fca5a5;"><i class="fas fa-motorcycle mr-1" style="opacity:.6;"></i>Kurir/Barcode</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#b91c1c;border:none;border-bottom:2px solid #fca5a5;"><i class="fas fa-ellipsis-h mr-1" style="opacity:.6;"></i>Aksi</th>
                  </tr>
                </thead>
                <tbody>

            <?php $no_masalah = 1; foreach ($grouped_masalah as $client_key => $group):
              if (count($group) === 1):
                $r = $group[0]['rental'];
                $client_name = $group[0]['client_name'];
                $cust = $group[0]['cust'];

                $lama_sewa_m = (int)($r['lama_sewa'] ?? 0);
                if ($lama_sewa_m <= 0 && !empty($r['invoice_date']) && !empty($r['invoice_due_date'])) {
                    $d1 = new \DateTime($r['invoice_date']);
                    $d2 = new \DateTime($r['invoice_due_date']);
                    $lama_sewa_m = max(1, (int)$d1->diff($d2)->days);
                }
                if (!isset($db_rl)) $db_rl = \Config\Database::connect();
                $items_m = $db_rl->table('ci_rental_items')->where('rental_id', $r['rental_id'])->get()->getResultArray();
                $total_harga_m = 0;
                foreach ($items_m as $it_m) {
                    if (!empty($it_m['total_price']) && $it_m['total_price'] > 0) {
                        $total_harga_m += (int)$it_m['total_price'];
                    } elseif (!empty($it_m['unit_price']) && $it_m['unit_price'] > 0) {
                        $total_harga_m += ($it_m['unit_price'] * ($it_m['quantity'] ?? 1) * $lama_sewa_m);
                    }
                }
                if ($total_harga_m <= 0) {
                    $inv_m = $db_rl->table('ci_invoices')->where('rental_id', $r['rental_id'])->get()->getRow();
                    if ($inv_m && $inv_m->grand_total > 0) $total_harga_m = (int)$inv_m->grand_total;
                }
                if ($total_harga_m <= 0 && !empty($r['harga_harian'])) {
                    $total_harga_m = (int)$r['harga_harian'] * max(1, (int)$r['lama_sewa']);
                }
                $fileName  = $r['file_ktp'] ?? '';
                $placeholder = base_url('assets/images/placeholder.png');
                $dueDate = new \DateTime(!empty($r['invoice_due_date']) ? $r['invoice_due_date'] : 'now');
                $today   = new \DateTime('today');
                $diff    = $today->diff($dueDate);
                $days    = $diff->invert ? -$diff->days : $diff->days;
                if ($days > 0) { $sisaket = $days . ' hari | ' . $dueDate->format('d/m/Y'); }
                elseif ($days === 0) { $sisaket = 'Hari ini | ' . $dueDate->format('d/m/Y'); }
                else { $sisaket = 'Telat '.abs($days).' hari | ' . $dueDate->format('d/m/Y'); } if ((isset($multiBillingIds[(int) ($r['rental_id'] ?? 0)]) && strtolower((string) ($r['status'] ?? '')) === 'new')) { $sisaket = 'Sudah bayar | ' . $dueDate->format('d/m/Y'); }
                $sisa_color = $days > 7 ? 'secondary' : ($days > 3 ? 'warning' : 'danger');
                $boxColor = '#333'; $boxBg = '#f8f9fa';
                $bayar   = $r['status_pembayaran'] ?? 'belum';
                $rak     = (int)($r['rak'] ?? 0);
                $approve = $r['status_approve'] ?? '';
                $denda   = $r['status_denda'] ?? 'no';
                $laptop  = (int)($r['total_laptop'] ?? 0);
                $avatar  = !empty($fileName) ? site_url('uploads/rentals/' . $fileName) : $placeholder;
            ?>
            <tr>
              <td><?= $no_masalah++; ?></td>
              <td style="min-width:220px;">
                <div class="d-flex align-items-center" style="gap:10px;">
                  <div style="position:relative;flex-shrink:0;">
                    <img src="<?= $avatar ?>" onerror="this.src='<?= $placeholder ?>'"
                         style="width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid #e9ecef;">
                    <?php if ($rak > 0): ?>
                    <span style="position:absolute;bottom:-4px;right:-4px;background:#4680ff;color:#fff;font-size:10px;font-weight:700;border-radius:99px;padding:1px 5px;border:2px solid #fff;line-height:1.4;"><?= $rak ?></span>
                    <?php endif; ?>
                  </div>
                  <div style="min-width:0;">
                    <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= $client_name ?><?= renderPinnedBadge($r['created_at'] ?? '', !empty($r['is_extend'])) ?></div>
                    <div class="d-flex flex-wrap mt-1" style="gap:3px;">
                      <?php if ($denda === 'yes'): ?><span style="background:#fef2f2;color:#ef4444;font-size:10px;padding:1px 6px;border-radius:99px;font-weight:600;">⚠ Denda</span><?php endif; ?>
                      <?php if ($rak > 0): ?><span style="background:#e0f2fe;color:#0369a1;font-size:10px;padding:1px 6px;border-radius:99px;font-weight:600;">Rak <?= $rak ?></span><?php endif; ?>
                    </div>
                  </div>
                </div>
              </td>
              <td style="min-width:110px;">
                <span class="badge badge-<?= $sisa_color ?? 'secondary' ?>" style="font-size:11px;"><?= $sisaket ?></span>
              </td>
              <td style="min-width:140px;padding:10px 12px;">
                <div style="font-weight:700;font-size:12px;">Rp <?= number_format($total_harga_m, 0, ',', '.') ?></div>
                <div style="font-size:10px;color:#999;margin-top:2px;"><?= $lama_sewa_m ?> hari</div>
                <?php
                  $has_dep_m = isset($r['jumlah_deposit']) && is_numeric($r['jumlah_deposit']);
                  $dep_val_m = $has_dep_m ? (float)$r['jumlah_deposit'] : 700000;
                  $dep_sts_m = $r['status_deposit'] ?? 'belum';
                ?>
                <div style="margin-top:4px;">
                  <?= renderDepositBadge($dep_val_m, $dep_sts_m, 10, '2px 6px') ?>
                </div>
              </td>
              <td style="min-width:120px;padding:10px 12px;">
                <div class="d-flex flex-column" style="gap:5px; align-items: flex-start;">
                  <?php $kurir_name_m = !empty($r['kurir_id']) && isset($couriers_map[(int)$r['kurir_id']]) ? $couriers_map[(int)$r['kurir_id']] : null; ?>
                  <?php if ($kurir_name_m): ?>
                    <span class="kurir-pill">
                      <i class="fas fa-motorcycle"></i><?= esc($kurir_name_m) ?>
                    </span>
                  <?php else: ?>
                    <span style="color:#cbd5e1;font-size:11px;">—</span>
                  <?php endif; ?>

                  <?php if (!empty($r['barcode'])): ?>
                    <span class="barcode-chip" title="Barcode Laptop">
                      <i class="fas fa-barcode"></i><?= esc($r['barcode']) ?>
                    </span>
                  <?php endif; ?>
                </div>
              </td>
              <td style="white-space:nowrap;min-width:140px;padding:10px 12px;">
                <div class="tbl-aksi-wrap">
                  <?= renderQuickPayBadge($r, (float) $total_harga_m, (string) $client_name, $_canChangeBayar) ?>
                  <?php if ($approve === 'approved' || $approve === 'disetujui'): ?>
                    <span class="status-box sb-primary" title="Disetujui"><i class="feather icon-user-check"></i></span>
                  <?php endif; ?>
                  <a href="<?= site_url('erp/rentals/detail/' . $r['rental_id']) ?>"
                     class="tbl-action-btn btn-detail" title="Detail">
                    <i class="fas fa-eye"></i>
                  </a>
                  <button type="button" class="tbl-action-btn btn-block-renter" data-id="<?= $r['rental_id'] ?>" data-name="<?= esc($client_name) ?>" title="Blokir Orang Ini" style="background:#fff1f2;color:#e11d48;border-color:#fecdd3;">
                    <i class="fas fa-ban"></i>
                  </button>
                  <?php if ($_canDel): ?>
                  <button class="delete-rental tbl-action-btn btn-delete" data-id="<?= $r['rental_id'] ?>" title="Hapus">
                    <i class="fas fa-trash-alt"></i>
                  </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php else:
              // Group rendering
              $total_laptops = 0;
              $total_harga_g = 0;
              $jenis = 'pribadi';
              $avatar = '';
              $rak = 0;
              $denda = 'no';

              foreach ($group as $item) {
                  $r_g = $item['rental'];
                  $total_laptops += (int)($r_g['total_laptop'] ?? 0);
                  if ($r_g['jenis_sewa'] === 'perusahaan') {
                      $jenis = 'perusahaan';
                  }
                  if (empty($avatar) && !empty($r_g['file_ktp'])) {
                      $avatar = site_url('uploads/rentals/' . $r_g['file_ktp']);
                  }
                  if ((int)($r_g['rak'] ?? 0) > 0) {
                      $rak = (int)$r_g['rak'];
                  }
                  if (($r_g['status_denda'] ?? 'no') === 'yes') {
                      $denda = 'yes';
                  }

                  $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                  if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                      $d1 = new \DateTime($r_g['invoice_date']);
                      $d2 = new \DateTime($r_g['invoice_due_date']);
                      $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                  }
                  $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                  $item_price = 0;
                  foreach ($items_g as $it_g) {
                      if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                          $item_price += (int)$it_g['total_price'];
                      } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                          $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                      }
                  }
                  if ($item_price <= 0) {
                      $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                      if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                  }
                  if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                      $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                  }
                  $total_harga_g += $item_price;
              }

              if (empty($avatar)) {
                  $avatar = base_url('assets/images/placeholder.png');
              }

              $jenisBg = $jenis === 'perusahaan' ? '#f0f9ff' : '#faf5ff';
              $jenisColor = $jenis === 'perusahaan' ? '#0284c7' : '#7c3aed';
              $jenisIcon  = $jenis === 'perusahaan' ? 'fa-building' : 'fa-user';
            ?>
            <tr class="group-row">
              <td><?= $no_masalah++; ?></td>
              <!-- ── Customer Cell (Group) ── -->
              <td style="min-width:220px;padding:10px 12px;">
                <div class="d-flex align-items-center" style="gap:10px;">
                  <div style="position:relative;flex-shrink:0;">
                    <img src="<?= $avatar ?>" onerror="this.src='<?= base_url('assets/images/placeholder.png') ?>'"
                         style="width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid #e9ecef;">
                    <?php if ($rak > 0): ?>
                    <span style="position:absolute;bottom:-4px;right:-4px;background:#4680ff;color:#fff;font-size:10px;font-weight:700;border-radius:99px;padding:1px 5px;border:2px solid #fff;line-height:1.4;"><?= $rak ?></span>
                    <?php endif; ?>
                  </div>
                  <div style="min-width:0;flex:1;">
                    <div style="font-weight:700;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:180px; display:inline-flex; align-items:center;">
                      <?= $client_key ?>
                      <span class="badge badge-primary ml-1" style="font-size:9px;">Grup</span>
                      <?= renderGroupPinnedBadge($group) ?>
                      <button class="btn btn-xs btn-link toggle-group-btn" style="padding:0; margin-left:6px; color:#4680ff;" onclick="$(this).closest('tr').toggleClass('expanded'); $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up'); event.stopPropagation();" title="Toggle Detail Unit">
                        <i class="fas fa-chevron-down" style="font-size:10px;"></i>
                      </button>
                    </div>
                    <div class="d-flex flex-wrap mt-1" style="gap:3px;align-items:center;">
                      <span style="background:<?= $jenisBg ?>;color:<?= $jenisColor ?>;font-size:9px;padding:1px 7px;border-radius:99px;font-weight:600;letter-spacing:.3px;">
                        <i class="fas <?= $jenisIcon ?>" style="font-size:8px;margin-right:2px;"></i><?= ucfirst($jenis) ?>
                      </span>
                      <?php if ($denda === 'yes'): ?>
                      <span style="background:#fef2f2;color:#ef4444;font-size:10px;padding:1px 6px;border-radius:99px;font-weight:600;">⚠ Denda</span>
                      <?php endif; ?>
                      <?php if ($rak > 0): ?>
                      <span style="background:#e0f2fe;color:#0369a1;font-size:9px;padding:1px 6px;border-radius:99px;font-weight:600;">🗄 Rak <?= $rak ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
                <div class="expanded-info mt-2 pt-2" style="border-top:1px dashed #c7d2fe;">
                  <span style="display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#4f46e5;font-weight:700;font-size:10px;padding:2px 8px;border-radius:6px;border:1px solid #c7d2fe;">
                    <i class="fas fa-layer-group" style="font-size:9px;"></i> <?= count($group) ?> Unit Sewa
                  </span>
                </div>
              </td>
              <!-- ── Sisa Hari Cell (Group) ── -->
              <td style="min-width:110px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $dueDate_first = new \DateTime(!empty($first_item['invoice_due_date']) ? $first_item['invoice_due_date'] : 'now');
                    $today_first   = new \DateTime('today');
                    $diff_first    = $today_first->diff($dueDate_first);
                    $days_first    = $diff_first->invert ? -$diff_first->days : $diff_first->days;
                    if ($days_first > 0) { $sisaket_first = $days_first . ' hari'; }
                    elseif ($days_first === 0) { $sisaket_first = 'Hari ini'; }
                    else { $sisaket_first = abs($days_first).' hari telat'; } if ((isset($multiBillingIds[(int) ($first_item['rental_id'] ?? 0)]) && strtolower((string) ($first_item['status'] ?? '')) === 'new')) { $sisaket_first = 'Sudah bayar | ' . $dueDate_first->format('d/m/Y'); }
                    $sisa_color_first = $days_first > 7 ? 'secondary' : ($days_first > 3 ? 'warning' : 'danger');
                  ?>
                  <span class="badge badge-<?= $sisa_color_first ?>" style="font-size:10px;">
                    <?= $sisaket_first ?>
                  </span>
                  <span style="font-size:9px;color:#64748b;margin-left:2px;font-weight:700;">(+<?= count($group) - 1 ?> lainnya)</span>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $dueDate = new \DateTime(!empty($r_g['invoice_due_date']) ? $r_g['invoice_due_date'] : 'now');
                      $today   = new \DateTime('today');
                      $diff    = $today->diff($dueDate);
                      $days    = $diff->invert ? -$diff->days : $diff->days;
                      if ($days > 0) { $sisaket = $days . ' hari | ' . $dueDate->format('d/m/Y'); }
                      elseif ($days === 0) { $sisaket = 'Hari ini | ' . $dueDate->format('d/m/Y'); }
                      else { $sisaket = abs($days).' hari telat | ' . $dueDate->format('d/m/Y'); } if ((isset($multiBillingIds[(int) ($r_g['rental_id'] ?? 0)]) && strtolower((string) ($r_g['status'] ?? '')) === 'new')) { $sisaket = 'Sudah bayar | ' . $dueDate->format('d/m/Y'); }
                      $sisa_color = $days > 7 ? 'secondary' : ($days > 3 ? 'warning' : 'danger');
                    ?>
                      <div class="group-item-row" style="gap:7px; justify-content: flex-start; align-items: center;">
                        <span class="badge badge-<?= $sisa_color ?>" style="font-size:10.5px;">
                          <?= $sisaket ?>
                        </span>
                        <span class="sub-unit-tag">#<?= $idx+1 ?></span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Harga Cell (Group) ── -->
              <td style="min-width:140px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <div style="font-weight:700;font-size:12px;">Rp <?= number_format($total_harga_g, 0, ',', '.') ?></div>
                  <div style="font-size:9px;color:#999;margin-top:2px;">Total (<?= count($group) ?> sewa)</div>
                  <?php
                    $g_dep_total_m = 0;
                    foreach ($group as $g_item) {
                      $g_r = $g_item['rental'];
                      if (($g_r['status_deposit'] ?? 'belum') !== 'sudah') {
                        $has_gm_dep = isset($g_r['jumlah_deposit']) && is_numeric($g_r['jumlah_deposit']);
                        $g_dep_total_m += $has_gm_dep ? (float)$g_r['jumlah_deposit'] : 700000;
                      }
                    }
                  ?>
                  <div style="margin-top:3px;">
                    <?= renderDepositBadge($g_dep_total_m, 'belum', 10, '2px 6px') ?>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                      if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                          $d1 = new \DateTime($r_g['invoice_date']);
                          $d2 = new \DateTime($r_g['invoice_due_date']);
                          $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                      }
                      $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                      $item_price = 0;
                      foreach ($items_g as $it_g) {
                          if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                              $item_price += (int)$it_g['total_price'];
                          } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                              $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                          }
                      }
                      if ($item_price <= 0) {
                          $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                          if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                      }
                      if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                          $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                      }
                      $has_um_dep = isset($r_g['jumlah_deposit']) && is_numeric($r_g['jumlah_deposit']);
                      $g_dep_unit_m = $has_um_dep ? (float)$r_g['jumlah_deposit'] : 700000;
                      $g_dep_sts_m  = $r_g['status_deposit'] ?? 'belum';
                      $g_dibayar_m = (float)($r_g['jumlah_dibayar'] ?? 0);
                      $g_sisa_m = max(0, $item_price - $g_dibayar_m);
                    ?>
                      <div class="group-item-row" style="flex-direction: column; align-items: flex-start !important; justify-content: center !important; text-align: left !important;">
                        <div style="font-weight:700;font-size:12px;color:#1e293b;">Rp <?= number_format($item_price, 0, ',', '.') ?></div>
                        <div style="font-size:10px;color:#999;margin-top:1px;"><?= $lama_sewa_g ?> hari</div>
                        <?php if (($r_g['status_pembayaran'] ?? 'belum') === 'sebagian' && $g_sisa_m > 0): ?>
                          <div style="font-size:10px;color:#ea580c;font-weight:700;margin-top:1px;">Kurang: Rp <?= number_format($g_sisa_m, 0, ',', '.') ?></div>
                        <?php endif; ?>
                        <div style="margin-top:3px;">
                          <?= renderDepositBadge($g_dep_unit_m, $g_dep_sts_m, 10, '2px 6px') ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Kurir Cell (Group) ── -->
              <td style="min-width:120px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $kurir_name_first = !empty($first_item['kurir_id']) && isset($couriers_map[(int)$first_item['kurir_id']]) ? $couriers_map[(int)$first_item['kurir_id']] : null;
                  ?>
                  <div class="d-flex align-items-center flex-wrap" style="gap:4px;">
                    <?php if ($kurir_name_first): ?>
                      <span class="kurir-pill" style="font-size:9.5px;padding:2px 6px;">
                        <i class="fas fa-motorcycle"></i><?= esc($kurir_name_first) ?>
                      </span>
                    <?php endif; ?>
                    <?php if (!empty($first_item['barcode'])): ?>
                      <span class="barcode-chip" style="font-size:9.5px;padding:2px 6px;" title="Barcode Laptop">
                        <i class="fas fa-barcode"></i><?= esc($first_item['barcode']) ?>
                      </span>
                    <?php endif; ?>
                    <?php if (!$kurir_name_first && empty($first_item['barcode'])): ?>
                      <span style="color:#cbd5e1;font-size:11px;">—</span>
                    <?php endif; ?>
                    <span style="font-size:9px;color:#94a3b8;font-weight:700;margin-left:2px;">(+<?= count($group) - 1 ?>)</span>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $kurir_name = !empty($r_g['kurir_id']) && isset($couriers_map[(int)$r_g['kurir_id']]) ? $couriers_map[(int)$r_g['kurir_id']] : null;
                    ?>
                      <div class="group-item-row" style="flex-direction: column; align-items: flex-start !important; justify-content: center !important; gap: 4px; text-align: left !important;">
                        <?php if ($kurir_name): ?>
                          <span class="kurir-pill">
                            <i class="fas fa-motorcycle"></i><?= esc($kurir_name) ?>
                          </span>
                        <?php endif; ?>
                        <?php if (!empty($r_g['barcode'])): ?>
                          <span class="barcode-chip" title="Barcode Laptop">
                            <i class="fas fa-barcode"></i><?= esc($r_g['barcode']) ?>
                          </span>
                        <?php endif; ?>
                        <?php if (!$kurir_name && empty($r_g['barcode'])): ?>
                          <span style="color:#cbd5e1;font-size:11px;">—</span>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Status Cell (Group) ── -->
              <td style="white-space:nowrap;min-width:140px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $bayar_first = $first_item['status_pembayaran'] ?? 'belum';
                    $approve_first = $first_item['status_approve'] ?? '';
                  ?>
                  <div class="d-flex align-items-center" style="gap:4px;">

                    <?php if ($bayar_first === 'sudah'): ?>
                      <span class="status-box sb-success" title="Lunas" style="padding:2px 4px;font-size:9px;"><i class="feather icon-check-circle" style="font-size:10px;"></i></span>
                    <?php elseif ($bayar_first === 'sebagian'): ?>
                      <span class="status-box" style="background:#fff7ed;color:#ea580c;border-color:#fed7aa;padding:2px 4px;font-size:9px;" title="Sebagian"><i class="feather icon-percent" style="font-size:10px;"></i></span>
                    <?php else: ?>
                      <span class="status-box sb-warning" title="Belum Bayar" style="padding:2px 4px;font-size:9px;"><i class="feather icon-clock" style="font-size:10px;"></i></span>
                    <?php endif; ?>
                    <?php if ($approve_first === 'approved' || $approve_first === 'disetujui'): ?>
                      <span class="status-box sb-primary" title="Disetujui" style="padding:2px 4px;font-size:9px;"><i class="feather icon-user-check" style="font-size:10px;"></i></span>
                    <?php endif; ?>
                    <span style="font-size:9px;color:#94a3b8;font-weight:700;margin-left:2px;">(+<?= count($group) - 1 ?>)</span>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $bayar = $r_g['status_pembayaran'] ?? 'belum';
                      $approve = $r_g['status_approve'] ?? '';

                      $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                      if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                          $d1 = new \DateTime($r_g['invoice_date']);
                          $d2 = new \DateTime($r_g['invoice_due_date']);
                          $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                      }
                      $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                      $item_price = 0;
                      foreach ($items_g as $it_g) {
                          if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                              $item_price += (int)$it_g['total_price'];
                          } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                              $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                          }
                      }
                      if ($item_price <= 0) {
                          $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                          if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                      }
                      if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                          $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                      }
                    ?>
                      <div class="group-item-row" style="align-items:center; justify-content: flex-start;">
                        <div class="tbl-aksi-wrap">
                          <?= renderQuickPayBadge($r_g, (float) $item_price, (string) $client_key, $_canChangeBayar) ?>
                          <?php if ($approve === 'approved' || $approve === 'disetujui'): ?>
                            <span class="status-box sb-primary" title="Disetujui"><i class="feather icon-user-check"></i></span>
                          <?php endif; ?>
                          <a href="<?= site_url('erp/rentals/detail/' . $r_g['rental_id']) ?>"
                             class="tbl-action-btn btn-detail" title="Detail">
                            <i class="fas fa-eye"></i>
                          </a>
                          <?php if ($_canDel): ?>
                          <button class="delete-rental tbl-action-btn btn-delete" data-id="<?= $r_g['rental_id'] ?>" title="Hapus">
                            <i class="fas fa-trash-alt"></i>
                          </button>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
            </tr>
            <?php endif;
            endforeach; ?>
                  <?php if (empty($rentals_masalah)): ?>
                  <tr><td colspan="6" class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-2x mb-2 d-block" style="opacity:.3"></i>
                    Tidak ada Client Masalah
                  </td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
          <!-- Tab: Old Client -->
          <?php endif; ?>
          <?php if ($_canTabOld): ?>
          <div class="tab-pane fade" id="tab-completed" role="tabpanel">
            <div class="box-datatable table-responsive">
              <table id="table_tab-completed" class="rental-table" style="width:100%">
                <thead style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);">
                  <tr>
                    <th style="width:44px;padding:13px 12px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#15803d;border:none;border-bottom:2px solid #86efac;text-align:center;">#</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#15803d;border:none;border-bottom:2px solid #86efac;"><i class="fas fa-user mr-1" style="opacity:.6;"></i>Customer</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#15803d;border:none;border-bottom:2px solid #86efac;"><i class="fas fa-clock mr-1" style="opacity:.6;"></i>Sisa Waktu</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#15803d;border:none;border-bottom:2px solid #86efac;"><i class="fas fa-tag mr-1" style="opacity:.6;"></i>Harga</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#15803d;border:none;border-bottom:2px solid #86efac;"><i class="fas fa-motorcycle mr-1" style="opacity:.6;"></i>Kurir/Barcode</th>
                    <th style="padding:13px 16px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#15803d;border:none;border-bottom:2px solid #86efac;"><i class="fas fa-ellipsis-h mr-1" style="opacity:.6;"></i>Aksi</th>
                  </tr>
                </thead>
                <tbody>

            <?php $no_completed = 1; foreach ($grouped_completed as $client_key => $group):
              if (count($group) === 1):
                $r = $group[0]['rental'];
                $client_name = $group[0]['client_name'];
                $cust = $group[0]['cust'];

                $lama_sewa_c = (int)($r['lama_sewa'] ?? 0);
                if ($lama_sewa_c <= 0 && !empty($r['invoice_date']) && !empty($r['invoice_due_date'])) {
                    $d1 = new \DateTime($r['invoice_date']);
                    $d2 = new \DateTime($r['invoice_due_date']);
                    $lama_sewa_c = max(1, (int)$d1->diff($d2)->days);
                }
                if (!isset($db_rl)) $db_rl = \Config\Database::connect();
                $items_c = $db_rl->table('ci_rental_items')->where('rental_id', $r['rental_id'])->get()->getResultArray();
                $total_harga_c = 0;
                foreach ($items_c as $it_c) {
                    if (!empty($it_c['total_price']) && $it_c['total_price'] > 0) {
                        $total_harga_c += (int)$it_c['total_price'];
                    } elseif (!empty($it_c['unit_price']) && $it_c['unit_price'] > 0) {
                        $total_harga_c += ($it_c['unit_price'] * ($it_c['quantity'] ?? 1) * $lama_sewa_c);
                    }
                }
                if ($total_harga_c <= 0) {
                    $inv_c = $db_rl->table('ci_invoices')->where('rental_id', $r['rental_id'])->get()->getRow();
                    if ($inv_c && $inv_c->grand_total > 0) $total_harga_c = (int)$inv_c->grand_total;
                }
                if ($total_harga_c <= 0 && !empty($r['harga_harian'])) {
                    $total_harga_c = (int)$r['harga_harian'] * max(1, (int)$r['lama_sewa']);
                }
                $fileName  = $r['file_ktp'] ?? '';
                $placeholder = base_url('assets/images/placeholder.png');
                $dueDate = new \DateTime(!empty($r['invoice_due_date']) ? $r['invoice_due_date'] : 'now');
                $today   = new \DateTime('today');
                $diff    = $today->diff($dueDate);
                $days    = $diff->invert ? -$diff->days : $diff->days;
                if ($days > 0) { $sisaket = $days . ' hari | ' . $dueDate->format('d/m/Y'); }
                elseif ($days === 0) { $sisaket = 'Hari ini | ' . $dueDate->format('d/m/Y'); }
                else { $sisaket = 'Telat '.abs($days).' hari | ' . $dueDate->format('d/m/Y'); } if ((isset($multiBillingIds[(int) ($r['rental_id'] ?? 0)]) && strtolower((string) ($r['status'] ?? '')) === 'new')) { $sisaket = 'Sudah bayar | ' . $dueDate->format('d/m/Y'); }
                $sisa_color = $days > 7 ? 'secondary' : ($days > 3 ? 'warning' : 'danger');
                $boxColor = '#333'; $boxBg = '#f8f9fa';
                $bayar   = $r['status_pembayaran'] ?? 'belum';
                $rak     = (int)($r['rak'] ?? 0);
                $approve = $r['status_approve'] ?? '';
                $denda   = $r['status_denda'] ?? 'no';
                $laptop  = (int)($r['total_laptop'] ?? 0);
                $avatar  = !empty($fileName) ? site_url('uploads/rentals/' . $fileName) : $placeholder;
            ?>
            <tr>
              <td><?= $no_completed++; ?></td>
              <td style="min-width:220px;">
                <div class="d-flex align-items-center" style="gap:10px;">
                  <div style="position:relative;flex-shrink:0;">
                    <img src="<?= $avatar ?>" onerror="this.src='<?= $placeholder ?>'"
                         style="width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid #e9ecef;">
                    <?php if ($rak > 0): ?>
                    <span style="position:absolute;bottom:-4px;right:-4px;background:#4680ff;color:#fff;font-size:10px;font-weight:700;border-radius:99px;padding:1px 5px;border:2px solid #fff;line-height:1.4;"><?= $rak ?></span>
                    <?php endif; ?>
                  </div>
                  <div style="min-width:0;">
                    <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px;"><?= $client_name ?><?= renderPinnedBadge($r['created_at'] ?? '', !empty($r['is_extend'])) ?></div>
                    <div class="d-flex flex-wrap mt-1" style="gap:3px;">
                      <?php if ($denda === 'yes'): ?><span style="background:#fef2f2;color:#ef4444;font-size:10px;padding:1px 6px;border-radius:99px;font-weight:600;">⚠ Denda</span><?php endif; ?>
                      <?php if ($rak > 0): ?><span style="background:#e0f2fe;color:#0369a1;font-size:10px;padding:1px 6px;border-radius:99px;font-weight:600;">Rak <?= $rak ?></span><?php endif; ?>
                    </div>
                  </div>
                </div>
              </td>
              <td style="min-width:110px;">
                <span class="badge badge-<?= $sisa_color ?? 'secondary' ?>" style="font-size:11px;"><?= $sisaket ?></span>
              </td>
              <td style="min-width:140px;padding:10px 12px;">
                <div style="font-weight:700;font-size:12px;">Rp <?= number_format($total_harga_c, 0, ',', '.') ?></div>
                <div style="font-size:10px;color:#999;margin-top:2px;"><?= $lama_sewa_c ?> hari</div>
                <?php
                  $has_dep_c = isset($r['jumlah_deposit']) && is_numeric($r['jumlah_deposit']);
                  $dep_val_c = $has_dep_c ? (float)$r['jumlah_deposit'] : 700000;
                  $dep_sts_c = $r['status_deposit'] ?? 'belum';
                ?>
                <div style="margin-top:4px;">
                  <?php if ($dep_val_c <= 0): ?>
                    <span class="badge badge-light-secondary" style="font-size:10px;font-weight:600;padding:2px 6px;border:1px solid #cbd5e1;background:#f8fafc;color:#64748b;" title="Tanpa Deposit (Rp 0)">
                      <i class="fas fa-file-alt mr-1 text-secondary"></i>Tanpa Deposit
                    </span>
                  <?php elseif ($dep_sts_c === 'sudah'): ?>
                    <span class="badge badge-light-success" style="font-size:10px;font-weight:600;padding:2px 6px;border:1px solid #bbf7d0;" title="Deposit sudah dikembalikan">
                      <i class="fas fa-check-circle mr-1 text-success"></i>Dep Kembali: Rp <?= number_format($dep_val_c, 0, ',', '.') ?>
                    </span>
                  <?php else: ?>
                    <span class="badge badge-light-danger" style="font-size:10px;font-weight:600;padding:2px 6px;border:1px solid #fecaca;" title="Laptop sudah kembali tapi deposit belum ditransfer">
                      <i class="fas fa-exclamation-circle mr-1 text-danger"></i>Dep Belum Kembali: Rp <?= number_format($dep_val_c, 0, ',', '.') ?>
                    </span>
                  <?php endif; ?>
                </div>
              </td>
              <td style="min-width:120px;padding:10px 12px;">
                <div class="d-flex flex-column" style="gap:5px; align-items: flex-start;">
                  <?php $kurir_name_c = !empty($r['kurir_id']) && isset($couriers_map[(int)$r['kurir_id']]) ? $couriers_map[(int)$r['kurir_id']] : null; ?>
                  <?php if ($kurir_name_c): ?>
                    <span class="kurir-pill">
                      <i class="fas fa-motorcycle"></i><?= esc($kurir_name_c) ?>
                    </span>
                  <?php else: ?>
                    <span style="color:#cbd5e1;font-size:11px;">—</span>
                  <?php endif; ?>

                  <?php if (!empty($r['barcode'])): ?>
                    <span class="barcode-chip" title="Barcode Laptop">
                      <i class="fas fa-barcode"></i><?= esc($r['barcode']) ?>
                    </span>
                  <?php endif; ?>
                </div>
              </td>
              <td style="white-space:nowrap;min-width:140px;padding:10px 12px;">
                <div class="tbl-aksi-wrap">
                  <?= renderQuickPayBadge($r, (float) $total_harga_c, (string) $client_name, $_canChangeBayar) ?>
                  <?php if ($approve === 'approved'): ?>
                    <span class="status-box sb-primary" title="Disetujui"><i class="feather icon-user-check"></i></span>
                  <?php endif; ?>
                  <a href="<?= site_url('erp/rentals/detail/' . $r['rental_id']) ?>"
                     class="tbl-action-btn btn-detail" title="Detail">
                    <i class="fas fa-eye"></i>
                  </a>
                  <button type="button" class="tbl-action-btn btn-block-renter" data-id="<?= $r['rental_id'] ?>" data-name="<?= esc($client_name) ?>" title="Blokir Orang Ini" style="background:#fff1f2;color:#e11d48;border-color:#fecdd3;">
                    <i class="fas fa-ban"></i>
                  </button>
                  <?php if ($_canDel): ?>
                  <button class="delete-rental tbl-action-btn btn-delete" data-id="<?= $r['rental_id'] ?>" title="Hapus">
                    <i class="fas fa-trash-alt"></i>
                  </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php else:
              // Group rendering
              $total_laptops = 0;
              $total_harga_g = 0;
              $jenis = 'pribadi';
              $avatar = '';
              $rak = 0;
              $denda = 'no';

              foreach ($group as $item) {
                  $r_g = $item['rental'];
                  $total_laptops += (int)($r_g['total_laptop'] ?? 0);
                  if ($r_g['jenis_sewa'] === 'perusahaan') {
                      $jenis = 'perusahaan';
                  }
                  if (empty($avatar) && !empty($r_g['file_ktp'])) {
                      $avatar = site_url('uploads/rentals/' . $r_g['file_ktp']);
                  }
                  if ((int)($r_g['rak'] ?? 0) > 0) {
                      $rak = (int)$r_g['rak'];
                  }
                  if (($r_g['status_denda'] ?? 'no') === 'yes') {
                      $denda = 'yes';
                  }

                  $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                  if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                      $d1 = new \DateTime($r_g['invoice_date']);
                      $d2 = new \DateTime($r_g['invoice_due_date']);
                      $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                  }
                  $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                  $item_price = 0;
                  foreach ($items_g as $it_g) {
                      if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                          $item_price += (int)$it_g['total_price'];
                      } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                          $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                      }
                  }
                  if ($item_price <= 0) {
                      $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                      if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                  }
                  if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                      $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                  }
                  $total_harga_g += $item_price;
              }

              if (empty($avatar)) {
                  $avatar = base_url('assets/images/placeholder.png');
              }

              $jenisBg = $jenis === 'perusahaan' ? '#f0f9ff' : '#faf5ff';
              $jenisColor = $jenis === 'perusahaan' ? '#0284c7' : '#7c3aed';
              $jenisIcon  = $jenis === 'perusahaan' ? 'fa-building' : 'fa-user';
            ?>
            <tr class="group-row">
              <td><?= $no_completed++; ?></td>
              <!-- ── Customer Cell (Group) ── -->
              <td style="min-width:220px;padding:10px 12px;">
                <div class="d-flex align-items-center" style="gap:10px;">
                  <div style="position:relative;flex-shrink:0;">
                    <img src="<?= $avatar ?>" onerror="this.src='<?= base_url('assets/images/placeholder.png') ?>'"
                         style="width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid #e9ecef;">
                    <?php if ($rak > 0): ?>
                    <span style="position:absolute;bottom:-4px;right:-4px;background:#4680ff;color:#fff;font-size:10px;font-weight:700;border-radius:99px;padding:1px 5px;border:2px solid #fff;line-height:1.4;"><?= $rak ?></span>
                    <?php endif; ?>
                  </div>
                  <div style="min-width:0;flex:1;">
                    <div style="font-weight:700;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:180px; display:inline-flex; align-items:center;">
                      <?= $client_key ?>
                      <span class="badge badge-primary ml-1" style="font-size:9px;">Grup</span>
                      <?= renderGroupPinnedBadge($group) ?>
                      <button class="btn btn-xs btn-link toggle-group-btn" style="padding:0; margin-left:6px; color:#4680ff;" onclick="$(this).closest('tr').toggleClass('expanded'); $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up'); event.stopPropagation();" title="Toggle Detail Unit">
                        <i class="fas fa-chevron-down" style="font-size:10px;"></i>
                      </button>
                    </div>
                    <div class="d-flex flex-wrap mt-1" style="gap:3px;align-items:center;">
                      <span style="background:<?= $jenisBg ?>;color:<?= $jenisColor ?>;font-size:9px;padding:1px 7px;border-radius:99px;font-weight:600;letter-spacing:.3px;">
                        <i class="fas <?= $jenisIcon ?>" style="font-size:8px;margin-right:2px;"></i><?= ucfirst($jenis) ?>
                      </span>
                      <?php if ($denda === 'yes'): ?>
                      <span style="background:#fef2f2;color:#ef4444;font-size:10px;padding:1px 6px;border-radius:99px;font-weight:600;">⚠ Denda</span>
                      <?php endif; ?>
                      <?php if ($rak > 0): ?>
                      <span style="background:#e0f2fe;color:#0369a1;font-size:10px;padding:1px 6px;border-radius:99px;font-weight:600;">Rak <?= $rak ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
                <div class="expanded-info mt-2 pt-2" style="border-top:1px dashed #c7d2fe;">
                  <span style="display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#4f46e5;font-weight:700;font-size:10px;padding:2px 8px;border-radius:6px;border:1px solid #c7d2fe;">
                    <i class="fas fa-layer-group" style="font-size:9px;"></i> <?= count($group) ?> Unit Sewa
                  </span>
                </div>
              </td>
              <!-- ── Sisa Hari Cell (Group) ── -->
              <td style="min-width:110px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $dueDate_first = new \DateTime(!empty($first_item['invoice_due_date']) ? $first_item['invoice_due_date'] : 'now');
                    $today_first   = new \DateTime('today');
                    $diff_first    = $today_first->diff($dueDate_first);
                    $days_first    = $diff_first->invert ? -$diff_first->days : $diff_first->days;
                    if ($days_first > 0) { $sisaket_first = $days_first . ' hari'; }
                    elseif ($days_first === 0) { $sisaket_first = 'Hari ini'; }
                    else { $sisaket_first = abs($days_first).' hari telat'; } if ((isset($multiBillingIds[(int) ($first_item['rental_id'] ?? 0)]) && strtolower((string) ($first_item['status'] ?? '')) === 'new')) { $sisaket_first = 'Sudah bayar | ' . $dueDate_first->format('d/m/Y'); }
                    $sisa_color_first = $days_first > 7 ? 'secondary' : ($days_first > 3 ? 'warning' : 'danger');
                  ?>
                  <span class="badge badge-<?= $sisa_color_first ?>" style="font-size:10px;">
                    <?= $sisaket_first ?>
                  </span>
                  <span style="font-size:9px;color:#64748b;margin-left:2px;font-weight:700;">(+<?= count($group) - 1 ?> lainnya)</span>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $dueDate = new \DateTime(!empty($r_g['invoice_due_date']) ? $r_g['invoice_due_date'] : 'now');
                      $today   = new \DateTime('today');
                      $diff    = $today->diff($dueDate);
                      $days    = $diff->invert ? -$diff->days : $diff->days;
                      if ($days > 0) { $sisaket = $days . ' hari | ' . $dueDate->format('d/m/Y'); }
                      elseif ($days === 0) { $sisaket = 'Hari ini | ' . $dueDate->format('d/m/Y'); }
                      else { $sisaket = abs($days).' hari telat | ' . $dueDate->format('d/m/Y'); } if ((isset($multiBillingIds[(int) ($r_g['rental_id'] ?? 0)]) && strtolower((string) ($r_g['status'] ?? '')) === 'new')) { $sisaket = 'Sudah bayar | ' . $dueDate->format('d/m/Y'); }
                      $sisa_color = $days > 7 ? 'secondary' : ($days > 3 ? 'warning' : 'danger');
                    ?>
                      <div class="group-item-row" style="gap:7px; justify-content: flex-start; align-items: center;">
                        <span class="badge badge-<?= $sisa_color ?>" style="font-size:10.5px;">
                          <?= $sisaket ?>
                        </span>
                        <span class="sub-unit-tag">#<?= $idx+1 ?></span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Harga Cell (Group) ── -->
              <td style="min-width:140px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <div style="font-weight:700;font-size:12px;">Rp <?= number_format($total_harga_g, 0, ',', '.') ?></div>
                  <div style="font-size:9px;color:#999;margin-top:2px;">Total (<?= count($group) ?> sewa)</div>
                  <?php
                    $g_dep_total_c = 0;
                    $g_has_unreturned_c = false;
                    foreach ($group as $g_item) {
                      $g_r = $g_item['rental'];
                      if (($g_r['status_deposit'] ?? 'belum') !== 'sudah') {
                        $has_gc_dep = isset($g_r['jumlah_deposit']) && is_numeric($g_r['jumlah_deposit']);
                        $g_dep_total_c += $has_gc_dep ? (float)$g_r['jumlah_deposit'] : 700000;
                        $g_has_unreturned_c = true;
                      }
                    }
                  ?>
                  <?php if ($g_has_unreturned_c && $g_dep_total_c > 0): ?>
                  <div style="margin-top:3px;">
                    <span class="badge badge-light-danger" style="font-size:10px;font-weight:600;padding:2px 6px;border:1px solid #fecaca;" title="Deposit Belum Dikembalikan">
                      <i class="fas fa-exclamation-circle mr-1 text-danger"></i>Dep Belum Kembali: Rp <?= number_format($g_dep_total_c, 0, ',', '.') ?>
                    </span>
                  </div>
                  <?php elseif ($g_has_unreturned_c && $g_dep_total_c == 0): ?>
                  <div style="margin-top:3px;">
                    <span class="badge badge-light-secondary" style="font-size:10px;font-weight:600;padding:2px 6px;border:1px solid #cbd5e1;background:#f8fafc;color:#64748b;" title="Tanpa Deposit">
                      <i class="fas fa-file-alt mr-1 text-secondary"></i>Tanpa Deposit
                    </span>
                  </div>
                  <?php else: ?>
                  <div style="margin-top:3px;">
                    <span class="badge badge-light-success" style="font-size:10px;font-weight:600;padding:2px 6px;border:1px solid #bbf7d0;" title="Semua Deposit Sudah Dikembalikan">
                      <i class="fas fa-check mr-1 text-success"></i>Dep: Dikembalikan
                    </span>
                  </div>
                  <?php endif; ?>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                      if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                          $d1 = new \DateTime($r_g['invoice_date']);
                          $d2 = new \DateTime($r_g['invoice_due_date']);
                          $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                      }
                      $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                      $item_price = 0;
                      foreach ($items_g as $it_g) {
                          if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                              $item_price += (int)$it_g['total_price'];
                          } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                              $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                          }
                      }
                      if ($item_price <= 0) {
                          $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                          if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                      }
                      if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                          $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                      }
                      $has_uc_dep   = isset($r_g['jumlah_deposit']) && is_numeric($r_g['jumlah_deposit']);
                      $g_dep_unit_c = $has_uc_dep ? (float)$r_g['jumlah_deposit'] : 700000;
                      $g_dep_sts_c  = $r_g['status_deposit'] ?? 'belum';
                      $g_dibayar_c = (float)($r_g['jumlah_dibayar'] ?? 0);
                      $g_sisa_c = max(0, $item_price - $g_dibayar_c);
                    ?>
                      <div class="group-item-row" style="flex-direction: column; align-items: flex-start !important; justify-content: center !important; text-align: left !important;">
                        <div style="font-weight:700;font-size:12px;color:#1e293b;">Rp <?= number_format($item_price, 0, ',', '.') ?></div>
                        <div style="font-size:10px;color:#999;margin-top:1px;"><?= $lama_sewa_g ?> hari</div>
                        <?php if (($r_g['status_pembayaran'] ?? 'belum') === 'sebagian' && $g_sisa_c > 0): ?>
                          <div style="font-size:10px;color:#ea580c;font-weight:700;margin-top:1px;">Kurang: Rp <?= number_format($g_sisa_c, 0, ',', '.') ?></div>
                        <?php endif; ?>
                        <div style="margin-top:3px;">
                          <?php if ($g_dep_unit_c <= 0): ?>
                            <span class="badge badge-light-secondary" style="font-size:10px;font-weight:600;padding:2px 6px;border:1px solid #cbd5e1;background:#f8fafc;color:#64748b;" title="Tanpa Deposit (Rp 0)">
                              <i class="fas fa-file-alt mr-1 text-secondary"></i>Tanpa Deposit
                            </span>
                          <?php elseif ($g_dep_sts_c === 'sudah'): ?>
                            <span class="badge badge-light-success" style="font-size:10px;font-weight:600;padding:2px 6px;border:1px solid #bbf7d0;" title="Deposit sudah dikembalikan">
                              <i class="fas fa-check-circle mr-1 text-success"></i>Dep Kembali: Rp <?= number_format($g_dep_unit_c, 0, ',', '.') ?>
                            </span>
                          <?php else: ?>
                            <span class="badge badge-light-danger" style="font-size:10px;font-weight:600;padding:2px 6px;border:1px solid #fecaca;" title="Laptop sudah kembali tapi deposit belum ditransfer">
                              <i class="fas fa-exclamation-circle mr-1 text-danger"></i>Dep Belum Kembali: Rp <?= number_format($g_dep_unit_c, 0, ',', '.') ?>
                            </span>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Kurir Cell (Group) ── -->
              <td style="min-width:120px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $kurir_name_first = !empty($first_item['kurir_id']) && isset($couriers_map[(int)$first_item['kurir_id']]) ? $couriers_map[(int)$first_item['kurir_id']] : null;
                  ?>
                  <div class="d-flex align-items-center flex-wrap" style="gap:4px;">
                    <?php if ($kurir_name_first): ?>
                      <span class="kurir-pill" style="font-size:9.5px;padding:2px 6px;">
                        <i class="fas fa-motorcycle"></i><?= esc($kurir_name_first) ?>
                      </span>
                    <?php endif; ?>
                    <?php if (!empty($first_item['barcode'])): ?>
                      <span class="barcode-chip" style="font-size:9.5px;padding:2px 6px;" title="Barcode Laptop">
                        <i class="fas fa-barcode"></i><?= esc($first_item['barcode']) ?>
                      </span>
                    <?php endif; ?>
                    <?php if (!$kurir_name_first && empty($first_item['barcode'])): ?>
                      <span style="color:#cbd5e1;font-size:11px;">—</span>
                    <?php endif; ?>
                    <span style="font-size:9px;color:#94a3b8;font-weight:700;margin-left:2px;">(+<?= count($group) - 1 ?>)</span>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $kurir_name = !empty($r_g['kurir_id']) && isset($couriers_map[(int)$r_g['kurir_id']]) ? $couriers_map[(int)$r_g['kurir_id']] : null;
                    ?>
                      <div class="group-item-row" style="flex-direction: column; align-items: flex-start !important; justify-content: center !important; gap: 4px; text-align: left !important;">
                        <?php if ($kurir_name): ?>
                          <span class="kurir-pill">
                            <i class="fas fa-motorcycle"></i><?= esc($kurir_name) ?>
                          </span>
                        <?php endif; ?>
                        <?php if (!empty($r_g['barcode'])): ?>
                          <span class="barcode-chip" title="Barcode Laptop">
                            <i class="fas fa-barcode"></i><?= esc($r_g['barcode']) ?>
                          </span>
                        <?php endif; ?>
                        <?php if (!$kurir_name && empty($r_g['barcode'])): ?>
                          <span style="color:#cbd5e1;font-size:11px;">—</span>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
              <!-- ── Status Cell (Group) ── -->
              <td style="white-space:nowrap;min-width:140px;padding:10px 12px;">
                <!-- Collapsed Info -->
                <div class="collapsed-info">
                  <?php
                    $first_item = $group[0]['rental'];
                    $bayar_first = $first_item['status_pembayaran'] ?? 'belum';
                    $approve_first = $first_item['status_approve'] ?? '';
                  ?>
                  <div class="d-flex align-items-center" style="gap:4px;">
                    <?php if ($bayar_first === 'sudah'): ?>
                      <span class="status-box sb-success" title="Lunas"><i class="feather icon-check-circle"></i></span>
                    <?php elseif ($bayar_first === 'sebagian'): ?>
                      <span class="status-box" style="background:#fff7ed;color:#ea580c;border-color:#fed7aa;" title="Sebagian"><i class="feather icon-percent"></i></span>
                    <?php else: ?>
                      <span class="status-box sb-warning" title="Belum Bayar"><i class="feather icon-clock"></i></span>
                    <?php endif; ?>
                    <?php if ($approve_first === 'approved' || $approve_first === 'disetujui'): ?>
                      <span class="status-box sb-primary" title="Disetujui"><i class="feather icon-user-check"></i></span>
                    <?php endif; ?>
                    <span style="font-size:9px;color:#94a3b8;font-weight:700;margin-left:2px;">(+<?= count($group) - 1 ?>)</span>
                  </div>
                </div>
                <!-- Expanded Info -->
                <div class="expanded-info">
                  <div class="d-flex flex-column">
                    <?php foreach ($group as $idx => $item):
                      $r_g = $item['rental'];
                      $bayar = $r_g['status_pembayaran'] ?? 'belum';
                      $approve = $r_g['status_approve'] ?? '';

                      $lama_sewa_g = (int)($r_g['lama_sewa'] ?? 0);
                      if ($lama_sewa_g <= 0 && !empty($r_g['invoice_date']) && !empty($r_g['invoice_due_date'])) {
                          $d1 = new \DateTime($r_g['invoice_date']);
                          $d2 = new \DateTime($r_g['invoice_due_date']);
                          $lama_sewa_g = max(1, (int)$d1->diff($d2)->days);
                      }
                      $items_g = $db_rl->table('ci_rental_items')->where('rental_id', $r_g['rental_id'])->get()->getResultArray();
                      $item_price = 0;
                      foreach ($items_g as $it_g) {
                          if (!empty($it_g['total_price']) && $it_g['total_price'] > 0) {
                              $item_price += (int)$it_g['total_price'];
                          } elseif (!empty($it_g['unit_price']) && $it_g['unit_price'] > 0) {
                              $item_price += ($it_g['unit_price'] * ($it_g['quantity'] ?? 1) * $lama_sewa_g);
                          }
                      }
                      if ($item_price <= 0) {
                          $inv_g = $db_rl->table('ci_invoices')->where('rental_id', $r_g['rental_id'])->get()->getRow();
                          if ($inv_g && $inv_g->grand_total > 0) $item_price = (int)$inv_g->grand_total;
                      }
                      if ($item_price <= 0 && !empty($r_g['harga_harian'])) {
                          $item_price = (int)$r_g['harga_harian'] * max(1, (int)$r_g['lama_sewa']);
                      }
                    ?>
                      <div class="group-item-row" style="align-items:center; justify-content: flex-start;">
                        <div class="tbl-aksi-wrap">
                          <?= renderQuickPayBadge($r_g, (float) $item_price, (string) $client_key, $_canChangeBayar) ?>
                          <?php if ($approve === 'approved' || $approve === 'disetujui'): ?>
                            <span class="status-box sb-primary" title="Disetujui"><i class="feather icon-user-check"></i></span>
                          <?php endif; ?>
                        </div>
                        <div class="d-flex align-items-center" style="gap:4px;">
                          <a href="<?= site_url('erp/rentals/detail/' . $r_g['rental_id']) ?>"
                             class="tbl-action-btn btn-detail" title="Detail">
                            <i class="fas fa-eye"></i>
                          </a>
                          <?php if ($_canDel): ?>
                          <button class="delete-rental tbl-action-btn btn-delete" data-id="<?= $r_g['rental_id'] ?>" title="Hapus">
                            <i class="fas fa-trash-alt"></i>
                          </button>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </td>
            </tr>
            <?php endif;
            endforeach; ?>
                  <?php if (empty($rentals_completed)): ?>
                  <tr><td colspan="6" class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-2x mb-2 d-block" style="opacity:.3"></i>
                    Tidak ada Old Client
                  </td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
          <?php endif; ?>

          <!-- ── Tab Hutang ─────────────────────────────────────────────── -->
          <?php if ($_isComp || $_uinf['user_type'] === 'staff'): ?>
          <div class="tab-pane fade" id="tab-hutang" role="tabpanel">
          <?php
            $recv_all    = $debts ?? [];
            $totalHutang = $recv_total_hutang ?? 0;
            $totalLunas  = $recv_total_lunas  ?? 0;
            $totalBelum  = $recv_total_belum  ?? 0;
            $jmlLunas    = $recv_jml_lunas    ?? 0;
            $jmlBelum    = $recv_jml_belum    ?? 0;
            $jmlTotal    = count($recv_all);
          ?>

          <!-- Summary Cards -->
          <div class="row mt-2 mb-3">
            <!-- Card 1: Total Hutang -->
            <div class="col-xl-3 col-sm-6 d-flex mb-3 mb-xl-0">
              <div class="card border shadow-none w-100 mb-0" style="border-radius: 12px; border-color: #e2e8f0 !important; background: #ffffff;">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                  <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                      <span class="text-muted font-weight-bold" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Total Hutang</span>
                      <div style="width: 34px; height: 34px; border-radius: 8px; background: #eef2ff; border: 1px solid #c7d2fe; display: flex; align-items: center; justify-content: center; color: #4f46e5; font-size: 14px;">
                        <i class="fas fa-hand-holding-usd"></i>
                      </div>
                    </div>
                    <h4 class="mb-1 font-weight-bold" style="font-size: 1.35rem; color: #0f172a;">Rp <?= number_format($totalHutang, 0, ',', '.') ?></h4>
                  </div>
                  <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;" class="d-flex justify-content-between align-items-center">
                    <small class="text-muted font-weight-600"><i class="feather icon-users mr-1"></i><?= $jmlTotal ?> debitur tercatat</small>
                  </div>
                </div>
              </div>
            </div>

            <!-- Card 2: Belum Lunas -->
            <div class="col-xl-3 col-sm-6 d-flex mb-3 mb-xl-0">
              <div class="card border shadow-none w-100 mb-0" style="border-radius: 12px; border-color: #e2e8f0 !important; background: #ffffff;">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                  <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                      <span class="text-muted font-weight-bold" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Belum Lunas</span>
                      <div style="width: 34px; height: 34px; border-radius: 8px; background: #fef2f2; border: 1px solid #fecaca; display: flex; align-items: center; justify-content: center; color: #dc2626; font-size: 14px;">
                        <i class="fas fa-exclamation-triangle"></i>
                      </div>
                    </div>
                    <h4 class="mb-1 font-weight-bold text-danger" style="font-size: 1.35rem;">Rp <?= number_format($totalBelum, 0, ',', '.') ?></h4>
                  </div>
                  <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;" class="d-flex justify-content-between align-items-center">
                    <small class="text-danger font-weight-600"><i class="feather icon-alert-circle mr-1"></i><?= $jmlBelum ?> orang menunggak</small>
                  </div>
                </div>
              </div>
            </div>

            <!-- Card 3: Sudah Lunas -->
            <div class="col-xl-3 col-sm-6 d-flex mb-3 mb-xl-0">
              <div class="card border shadow-none w-100 mb-0" style="border-radius: 12px; border-color: #e2e8f0 !important; background: #ffffff;">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                  <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                      <span class="text-muted font-weight-bold" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Sudah Lunas</span>
                      <div style="width: 34px; height: 34px; border-radius: 8px; background: #ecfdf5; border: 1px solid #d1fae5; display: flex; align-items: center; justify-content: center; color: #059669; font-size: 14px;">
                        <i class="fas fa-check-circle"></i>
                      </div>
                    </div>
                    <h4 class="mb-1 font-weight-bold text-success" style="font-size: 1.35rem;">Rp <?= number_format($totalLunas, 0, ',', '.') ?></h4>
                  </div>
                  <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;" class="d-flex justify-content-between align-items-center">
                    <small class="text-success font-weight-600"><i class="feather icon-check mr-1"></i><?= $jmlLunas ?> orang lunas</small>
                  </div>
                </div>
              </div>
            </div>

            <!-- Card 4: Recovery Rate -->
            <div class="col-xl-3 col-sm-6 d-flex mb-3 mb-xl-0">
              <div class="card border shadow-none w-100 mb-0" style="border-radius: 12px; border-color: #e2e8f0 !important; background: #ffffff;">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                  <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                      <span class="text-muted font-weight-bold" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Recovery Rate</span>
                      <div style="width: 34px; height: 34px; border-radius: 8px; background: #fffbeb; border: 1px solid #fef3c7; display: flex; align-items: center; justify-content: center; color: #d97706; font-size: 14px;">
                        <i class="fas fa-chart-pie"></i>
                      </div>
                    </div>
                    <?php $rate = $totalHutang > 0 ? round(($totalLunas / $totalHutang) * 100) : 0; ?>
                    <h4 class="mb-1 font-weight-bold" style="font-size: 1.35rem; color: #0f172a;"><?= $rate ?>%</h4>
                  </div>
                  <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;">
                    <div class="progress" style="height: 6px; border-radius: 99px; background: #f1f5f9;">
                      <div class="progress-bar bg-warning" style="width:<?= $rate ?>%; border-radius: 99px;"></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Toolbar & Aksi Pengingat Hutang -->
          <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2" style="background:#f8fafc; padding:14px 18px; border-radius:10px; border:1px solid #e2e8f0;">
            <div>
              <h6 class="mb-0 font-weight-bold text-dark"><i class="feather icon-file-text mr-1 text-primary"></i>Daftar Hutang & Tagihan Debitur</h6>
              <small class="text-muted">Kirimkan broadcast pengingat jadwal jatuh tempo cicilan (H-1) via WhatsApp</small>
            </div>
            <div>
              <button type="button" class="btn btn-success btn-sm shadow-sm d-inline-flex align-items-center" id="btn-broadcast-debt-h1" onclick="triggerDebtBroadcastH1()" style="font-weight: 600; border-radius: 8px; padding: 7px 14px; background: #16a34a; border-color: #16a34a;">
                <i class="fab fa-whatsapp mr-1"></i> Broadcast Pengingat H-1 Jatuh Tempo
              </button>
            </div>
          </div>

          <!-- Tabel Hutang -->
          <div class="box-datatable table-responsive">
            <table id="table_tab_hutang" class="rental-table" style="width:100%">
              <thead>
                <tr>
                  <th style="width:34px; text-align:center;">#</th>
                  <th>Nama Penyewa</th>
                  <th>No Invoice</th>
                  <th style="text-align:center;">Alasan</th>
                  <th style="text-align:right;">Total Hutang</th>
                  <th style="text-align:right;">Sudah Bayar</th>
                  <th style="text-align:right;">Sisa</th>
                  <th style="text-align:center;">Status</th>
                  <th style="text-align:center;">Cicilan</th>
                  <th style="width:72px; text-align:center;">Aksi</th>
                </tr>
              </thead>
              <tbody>
              <?php if (!empty($recv_all)): ?>
                <?php foreach ($recv_all as $i => $debt):
                  $totalD   = (float)($debt['total_amount'] ?? 0);
                  $paidD    = (float)($debt['paid_amount']  ?? 0);
                  $sisaD    = max(0, $totalD - $paidD);
                  $isLunas  = $debt['status'] === 'lunas';
                  $nama     = !empty($debt['nama_pribadi']) ? $debt['nama_pribadi'] : ($debt['nama_perusahaan'] ?? '-');
                  $installs = $debt['installments'] ?? [];
                  $jmlCicil = count($installs);
                  $jmlBelumCicil = count(array_filter($installs, fn($x) => $x['status'] !== 'lunas'));
                  $hasOverdue = false;
                  $nextUnpaid = null;
                  foreach ($installs as $ins) {
                      if ($ins['status'] !== 'lunas' && !$nextUnpaid) {
                          $nextUnpaid = $ins;
                      }
                      if ($ins['status'] === 'terlambat' || ($ins['status'] !== 'lunas' && !empty($ins['due_date']) && $ins['due_date'] < date('Y-m-d'))) {
                          $hasOverdue = true;
                      }
                  }
                ?>
                <tr class="<?= $hasOverdue ? 'table-danger' : '' ?>" style="<?= $hasOverdue ? 'background-color: #fef2f2 !important;' : '' ?>">
                  <td class="text-center font-weight-bold text-muted"><?= $i + 1 ?></td>
                  <td>
                    <div style="font-weight: 700; font-size: 12.5px; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= strtoupper(esc($nama)) ?>"><?= strtoupper(esc($nama)) ?></div>
                    <?php if (!empty($debt['whatsapp'])): ?>
                      <div style="font-size: 11px; color: #64748b; margin-top: 2px; white-space: nowrap;">
                        <i class="fab fa-whatsapp text-success mr-1"></i><?= esc($debt['whatsapp']) ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span style="font-family: monospace; font-weight: 600; font-size: 10.5px; color: #334155; background: #f8fafc; border: 1px solid #e2e8f0; padding: 2px 5px; border-radius: 4px; display: inline-block; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: middle;" title="<?= esc($debt['invoice_number'] ?? '-') ?>">
                      <?= esc($debt['invoice_number'] ?? '-') ?>
                    </span>
                  </td>
                  <td class="text-center">
                    <span class="badge badge-secondary" style="font-size: 10.5px; text-transform: capitalize; white-space: nowrap;">
                      <?= esc($debt['reason'] ?? '-') ?>
                    </span>
                  </td>
                  <td style="font-weight: 600; color: #334155; text-align: right; white-space: nowrap; font-size: 11.5px;">
                    Rp <?= number_format($totalD, 0, ',', '.') ?>
                  </td>
                  <td style="font-weight: 600; color: #16a34a; text-align: right; white-space: nowrap; font-size: 11.5px;">
                    Rp <?= number_format($paidD, 0, ',', '.') ?>
                  </td>
                  <td style="font-weight: 700; text-align: right; white-space: nowrap; font-size: 11.5px;" class="<?= $sisaD > 0 ? 'text-danger' : 'text-success' ?>">
                    Rp <?= number_format($sisaD, 0, ',', '.') ?>
                  </td>
                  <td class="text-center" style="white-space: nowrap;">
                    <?php if ($isLunas): ?>
                      <span class="badge badge-success" style="white-space: nowrap;"><i class="feather icon-check-circle mr-1"></i>Lunas</span>
                    <?php elseif ($hasOverdue): ?>
                      <span class="badge badge-danger" style="white-space: nowrap;"><i class="feather icon-alert-circle mr-1"></i>Overdue</span>
                    <?php else: ?>
                      <span class="badge badge-warning" style="white-space: nowrap;"><i class="feather icon-clock mr-1"></i>Aktif</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center" style="white-space: nowrap;">
                    <?php if ($jmlCicil > 0): ?>
                      <span class="badge badge-secondary" style="white-space: nowrap; font-size: 10.5px;"><?= $jmlBelumCicil ?>/<?= $jmlCicil ?> belum</span>
                    <?php else: ?>
                      <span class="text-muted" style="font-size: 11px;">-</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center" style="white-space: nowrap;">
                    <div class="tbl-aksi-wrap" style="justify-content: center;">
                      <a href="<?= site_url('erp/rentals/detail/' . ($debt['rental_id'] ?? '')) ?>"
                         class="tbl-action-btn btn-detail" title="Lihat Detail Rental" target="_blank">
                        <i class="feather icon-eye"></i>
                      </a>
                      <?php if (!$isLunas && $nextUnpaid && !empty($debt['whatsapp'])): ?>
                      <button type="button" class="tbl-action-btn btn-wa" title="Kirim Pengingat WA Cicilan ke-<?= $nextUnpaid['installment_no'] ?>"
                              onclick="sendSingleDebtReminder(<?= $nextUnpaid['installment_id'] ?>, '<?= esc($nama) ?>')">
                        <i class="fab fa-whatsapp"></i>
                      </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="10" class="text-center text-muted py-4">Belum ada data hutang.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
          </div><!-- end tab-hutang -->

          <!-- ── Tab Point (Referral System) ─────────────────────────────────── -->
          <div class="tab-pane fade" id="tab-point" role="tabpanel">
            <!-- Callout: Buka CRM Referral Lengkap -->
            <div class="alert alert-primary d-flex align-items-center justify-content-between p-3 mb-3 flex-wrap gap-2" style="border-radius:10px; background:#eff6ff; border:1px solid #bfdbfe;">
              <div class="d-flex align-items-center">
                <div style="width:40px; height:40px; border-radius:8px; background:#dbeafe; display:flex; align-items:center; justify-content:center; color:#1d4ed8; font-size:18px; margin-right:12px; flex-shrink:0;">
                  <i class="feather icon-share-2"></i>
                </div>
                <div>
                  <div style="font-weight:700; color:#1e3a8a; font-size:13.5px;">Sistem Referral Baru: Menu Referral</div>
                  <div style="font-size:12px; color:#3b82f6;">Setiap referrer memiliki Kode Unik, Link Referral, QR Code, dan tracking lead hingga transaksi sewa dan omzet.</div>
                </div>
              </div>
              <a href="<?= site_url('erp/referrals') ?>" class="btn btn-primary btn-sm" style="font-weight:600; border-radius:8px; padding:8px 16px; white-space:nowrap;">
                Buka Menu Referral <i class="feather icon-arrow-right ml-1"></i>
              </a>
            </div>

            <!-- Summary Cards -->
            <div class="row mt-2 mb-3">
              <!-- Card 1: Total Point Aktif -->
              <div class="col-md-4 d-flex mb-3 mb-md-0">
                <div class="card border shadow-none w-100 mb-0" style="border-radius: 12px; border-color: #e2e8f0 !important; background: #ffffff;">
                  <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                      <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted font-weight-bold" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Total Point Aktif</span>
                        <div style="width: 34px; height: 34px; border-radius: 8px; background: #faf5ff; border: 1px solid #e9d5ff; display: flex; align-items: center; justify-content: center; color: #9333ea; font-size: 14px;">
                          <i class="fas fa-coins"></i>
                        </div>
                      </div>
                      <h4 class="mb-1 font-weight-bold" style="font-size: 1.35rem; color: #7e22ce;">
                        <?= number_format($total_points_sum ?? 0, 0, ',', '.') ?> <span style="font-size: 13px; font-weight: 600; color: #a855f7;">Poin</span>
                      </h4>
                    </div>
                    <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;" class="d-flex justify-content-between align-items-center">
                      <small class="text-muted font-weight-600"><i class="feather icon-gift mr-1"></i>Siap ditukarkan client</small>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Card 2: Total Client Pemberi Referral -->
              <div class="col-md-4 d-flex mb-3 mb-md-0">
                <div class="card border shadow-none w-100 mb-0" style="border-radius: 12px; border-color: #e2e8f0 !important; background: #ffffff;">
                  <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                      <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted font-weight-bold" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Client Pemberi Referral</span>
                        <div style="width: 34px; height: 34px; border-radius: 8px; background: #ecfdf5; border: 1px solid #d1fae5; display: flex; align-items: center; justify-content: center; color: #059669; font-size: 14px;">
                          <i class="fas fa-users"></i>
                        </div>
                      </div>
                      <h4 class="mb-1 font-weight-bold" style="font-size: 1.35rem; color: #0f172a;">
                        <?= number_format($distinct_referrers ?? 0, 0, ',', '.') ?> <span style="font-size: 13px; font-weight: 600; color: #64748b;">Client</span>
                      </h4>
                    </div>
                    <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;" class="d-flex justify-content-between align-items-center">
                      <small class="text-success font-weight-600"><i class="feather icon-user-check mr-1"></i>Pemberi rekomendasi aktif</small>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Card 3: Total Transaksi Referral -->
              <div class="col-md-4 d-flex mb-3 mb-md-0">
                <div class="card border shadow-none w-100 mb-0" style="border-radius: 12px; border-color: #e2e8f0 !important; background: #ffffff;">
                  <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                      <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted font-weight-bold" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Transaksi Referral</span>
                        <div style="width: 34px; height: 34px; border-radius: 8px; background: #eff6ff; border: 1px solid #bfdbfe; display: flex; align-items: center; justify-content: center; color: #2563eb; font-size: 14px;">
                          <i class="fas fa-handshake"></i>
                        </div>
                      </div>
                      <h4 class="mb-1 font-weight-bold" style="font-size: 1.35rem; color: #0f172a;">
                        <?= number_format($total_referral_points_count ?? 0, 0, ',', '.') ?> <span style="font-size: 13px; font-weight: 600; color: #64748b;">Transaksi</span>
                      </h4>
                    </div>
                    <div style="border-top: 1px solid #f1f5f9; margin-top: 10px; padding-top: 8px;" class="d-flex justify-content-between align-items-center">
                      <small class="text-primary font-weight-600"><i class="feather icon-trending-up mr-1"></i>Sewa berhasil terkonversi</small>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Toolbar Point -->
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2" style="background:#f8fafc; padding:14px 18px; border-radius:10px; border:1px solid #e2e8f0;">
              <div>
                <h6 class="mb-0 font-weight-bold text-dark"><i class="feather icon-award mr-1 text-primary"></i>Daftar Point & Referral Client</h6>
                <small class="text-muted">Kelola point reward dan riwayat transaksi rekomendasi client</small>
              </div>
              <div>
                <button type="button" class="btn btn-primary btn-sm shadow-sm d-inline-flex align-items-center" style="font-weight: 600; border-radius: 8px; padding: 7px 14px;" data-toggle="modal" data-target="#addManualPointModal">
                  <i class="feather icon-plus mr-1"></i> Tambah Point Manual
                </button>
              </div>
            </div>

            <!-- Tabel Point -->
            <div class="box-datatable table-responsive">
              <table id="table_tab_point" class="rental-table" style="width:100%">
                <thead>
                  <tr>
                    <th style="width:34px; text-align:center;">#</th>
                    <th>Client Pemberi Referral</th>
                    <th style="text-align:center;">Kode Used</th>
                    <th>Client Baru (Rekomendasi)</th>
                    <th style="text-align:center;">Invoice Baru</th>
                    <th style="text-align:center;">Point</th>
                    <th style="text-align:center;">Status</th>
                    <th style="text-align:center;">Tanggal</th>
                    <th style="width:72px; text-align:center;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!empty($referrals_all)): ?>
                    <?php foreach ($referrals_all as $idx => $ref): ?>
                    <tr>
                      <td class="text-center font-weight-bold text-muted"><?= $idx + 1 ?></td>
                      <td>
                        <div style="font-weight: 700; font-size: 12.5px; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= strtoupper(esc($ref['referrer_name'])) ?>"><?= strtoupper(esc($ref['referrer_name'])) ?></div>
                        <?php if (!empty($ref['referrer_phone'])): ?>
                          <div style="font-size: 11px; color: #64748b; margin-top: 2px; white-space: nowrap;">
                            <i class="fab fa-whatsapp text-success mr-1"></i><?= esc($ref['referrer_phone']) ?>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td class="text-center">
                        <span style="font-family: monospace; font-weight: 600; font-size: 10.5px; color: #2563eb; background: #eff6ff; border: 1px solid #bfdbfe; padding: 2px 6px; border-radius: 5px; display: inline-block; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: middle;" title="<?= esc($ref['referral_code']) ?>">
                          <?= esc($ref['referral_code']) ?>
                        </span>
                      </td>
                      <td style="font-weight: 600; color: #334155; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= esc($ref['referred_client_name'] ?? $ref['new_client_name'] ?? '-') ?>">
                        <?= esc($ref['referred_client_name'] ?? $ref['new_client_name'] ?? '-') ?>
                      </td>
                      <td class="text-center">
                        <?php if (!empty($ref['invoice_number'])): ?>
                          <span style="font-family: monospace; font-weight: 600; font-size: 10.5px; color: #334155; background: #f8fafc; border: 1px solid #e2e8f0; padding: 2px 5px; border-radius: 4px; display: inline-block; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: middle;" title="<?= esc($ref['invoice_number']) ?>">
                            <?= esc($ref['invoice_number']) ?>
                          </span>
                        <?php else: ?>
                          <span class="text-muted" style="font-size: 11px;">-</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center" style="white-space: nowrap;">
                        <span class="badge badge-success" style="font-size: 10.5px; white-space: nowrap;">
                          <i class="fas fa-coins mr-1"></i>+<?= (int)$ref['points'] ?> Poin
                        </span>
                      </td>
                      <td class="text-center" style="white-space: nowrap;">
                        <?php if ($ref['status'] === 'active'): ?>
                          <span class="badge badge-success" style="white-space: nowrap;">Aktif</span>
                        <?php else: ?>
                          <span class="badge badge-secondary" style="white-space: nowrap;">Sudah Ditukar</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center" style="white-space: nowrap; font-size: 11px; color: #64748b; font-weight: 500;">
                        <?= date('d M Y, H:i', strtotime($ref['created_at'])) ?>
                      </td>
                      <td class="text-center" style="white-space: nowrap;">
                        <div class="tbl-aksi-wrap" style="justify-content: center;">
                          <button type="button" class="tbl-action-btn btn-repeat toggle-redeem-btn" data-id="<?= $ref['id'] ?>" data-status="<?= $ref['status'] ?>" title="Tukar / Ubah Status">
                            <i class="feather icon-repeat"></i>
                          </button>
                          <button type="button" class="tbl-action-btn btn-delete delete-point-btn" data-id="<?= $ref['id'] ?>" title="Hapus Point">
                            <i class="feather icon-trash-2"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data referral / point client.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div><!-- end tab-point -->

          <!-- TAB DIBLOKIR (#6026) -->
          <div class="tab-pane fade" id="tab-blocked" role="tabpanel">
            <div class="alert alert-danger d-flex align-items-center mb-3" style="border-radius:10px;font-size:12.5px;">
              <i class="fas fa-ban mr-2"></i>
              <span>Daftar penyewa yang <strong>diblokir</strong> agar tidak diproses oleh admin saat pengajuan sewa baru.</span>
            </div>
            <div class="box-datatable table-responsive">
              <table class="rental-table" style="width:100%">
                <thead style="background:linear-gradient(135deg,#fff1f2,#ffe4e6);">
                  <tr>
                    <th style="width:44px;padding:12px;text-align:center;color:#be123c;font-size:10px;font-weight:700;text-transform:uppercase;">#</th>
                    <th style="padding:12px;color:#be123c;font-size:10px;font-weight:700;text-transform:uppercase;">Nama Penyewa</th>
                    <th style="padding:12px;color:#be123c;font-size:10px;font-weight:700;text-transform:uppercase;">NIK</th>
                    <th style="padding:12px;color:#be123c;font-size:10px;font-weight:700;text-transform:uppercase;">No. WhatsApp</th>
                    <th style="padding:12px;color:#be123c;font-size:10px;font-weight:700;text-transform:uppercase;">Alasan Blokir</th>
                    <th style="padding:12px;color:#be123c;font-size:10px;font-weight:700;text-transform:uppercase;">Tanggal</th>
                    <th style="padding:12px;color:#be123c;font-size:10px;font-weight:700;text-transform:uppercase;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($blocked_list)): ?>
                  <tr>
                    <td colspan="7" class="text-center text-muted py-4">Belum ada penyewa yang diblokir.</td>
                  </tr>
                  <?php else: $no_blk = 1; foreach ($blocked_list as $bl): ?>
                  <tr>
                    <td class="text-center"><?= $no_blk++ ?></td>
                    <td><strong><?= esc($bl['nama']) ?></strong></td>
                    <td style="font-family:monospace;font-size:12px;"><?= esc($bl['nik'] ?: '-') ?></td>
                    <td style="font-family:monospace;font-size:12px;"><?= esc($bl['whatsapp'] ?: '-') ?></td>
                    <td><?= esc($bl['alasan'] ?: '-') ?></td>
                    <td style="font-size:12px;color:#64748b;"><?= !empty($bl['created_at']) ? date('d/m/Y H:i', strtotime($bl['created_at'])) : '-' ?></td>
                    <td>
                      <button type="button" class="btn btn-sm btn-outline-success btn-unblock-renter" data-id="<?= (int)$bl['id'] ?>" data-name="<?= esc($bl['nama']) ?>">
                        <i class="fas fa-unlock mr-1"></i>Buka Blokir
                      </button>
                    </td>
                  </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div><!-- end tab-blocked -->
          <?php endif; ?>



        </div><!-- end tab-content -->
      </div><!-- end card-body -->
    </div>
  </div>
</div>

<style>
.rental-status-tabs .nav-link { color: #6c757d; border: 1px solid transparent; transition: all .2s; }
.rental-status-tabs .nav-link:hover { background: #f8f9fa; border-color: #dee2e6 #dee2e6 transparent; }
.rental-status-tabs .nav-link.active { background: #fff; border-color: #dee2e6 #dee2e6 #fff; color: #1e293b; box-shadow: 0 -2px 0 0 #4680ff inset; }
</style>

<script>
  $(document).ready(function() {
    // Init DataTable untuk setiap tab
    // Fungsi helper: apply header style setelah DataTables render
    function applyRentalHeaderStyle(tableApi, gradBg, borderColor, textColor) {
      var wrapper  = $(tableApi.table().container());
      var colCount = wrapper.find('thead tr:first th').length;
      var padStyle = colCount > 6 ? '11px 6px' : '13px 16px';
      // Targetkan thead di scrollHead (cloned) dan thead asli
      wrapper.find('thead tr th, .dataTables_scrollHead thead tr th').each(function() {
        $(this).css({
          'background':     gradBg,
          'border-bottom':  '2px solid ' + borderColor,
          'border-top':     'none',
          'border-left':    'none',
          'border-right':   'none',
          'color':          textColor,
          'font-size':      '10px',
          'font-weight':    '700',
          'text-transform': 'uppercase',
          'letter-spacing': '.5px',
          'padding':        padStyle,
          'white-space':    'nowrap'
        });
      });
      wrapper.find('thead tr').css('background', gradBg);
      wrapper.find('.dataTables_scrollHead').css('background', gradBg);
    }

    var dtOpts = function(gradBg, borderColor, textColor) {
      return {
        autoWidth: false,
        language: { url: '<?= base_url() ?>/assets/json/en.json' },
        order: [],
        // "f" (native DataTables Search box) sengaja dihilangkan dari dom —
        // sudah ada pencarian global "Cari Client" di atas tab, jadi tidak perlu 2 kotak search.
        dom: '<"dt-controls-top"<"dt-left"Bl>>rt<"dt-controls-bottom"ip>',
        pageLength: 25,
        lengthMenu: [[10,25,50,100,-1],['10','25','50','100','Semua']],
        buttons: [
          {extend:'copy',  text:'<i class="feather icon-copy"></i>'},
          {extend:'csv',   text:'<i class="feather icon-file-text"></i>'},
          {extend:'excel', text:'<i class="feather icon-file"></i>'},
          {extend:'print', text:'<i class="feather icon-printer"></i>'}
        ],
        initComplete: function() {
          applyRentalHeaderStyle(this.api(), gradBg, borderColor, textColor);
        },
        drawCallback: function() {
          applyRentalHeaderStyle(this.api(), gradBg, borderColor, textColor);
        }
      };
    };

    var tableNew       = $('#table_tab_new').DataTable(dtOpts('linear-gradient(135deg,#eef2ff,#e0e7ff)', '#c7d2fe', '#4f46e5'));
    var tablePending   = $('#table_tab-pending').DataTable(dtOpts('linear-gradient(135deg,#eef2ff,#e0e7ff)', '#c7d2fe', '#4f46e5'));
    var tableMasalah   = $('#table_tab-masalah').DataTable(dtOpts('linear-gradient(135deg,#fff0f0,#ffe0e0)', '#fca5a5', '#b91c1c'));
    var tableCompleted = $('#table_tab-completed').DataTable(dtOpts('linear-gradient(135deg,#f0fdf4,#dcfce7)', '#86efac', '#15803d'));

    // Live search client across all DataTables
    function applyGlobalClientSearch(val) {
      if (typeof tableNew !== 'undefined' && tableNew) tableNew.search(val).draw();
      if (typeof tablePending !== 'undefined' && tablePending) tablePending.search(val).draw();
      if (typeof tableMasalah !== 'undefined' && tableMasalah) tableMasalah.search(val).draw();
      if (typeof tableCompleted !== 'undefined' && tableCompleted) tableCompleted.search(val).draw();
      if ($.fn.DataTable.isDataTable('#table_tab_hutang')) $('#table_tab_hutang').DataTable().search(val).draw();
      if ($.fn.DataTable.isDataTable('#table_tab_point')) $('#table_tab_point').DataTable().search(val).draw();
    }

    $('#top_client_search').on('keyup input', function() {
      applyGlobalClientSearch($(this).val());
    });

    // Init DataTable tab Hutang
    function initHutangTable() {
      if ($('#table_tab_hutang').length && !$.fn.DataTable.isDataTable('#table_tab_hutang')) {
        var opts = dtOpts('linear-gradient(135deg,#fff7ed,#ffedd5)', '#fed7aa', '#c2410c');
        opts.order = [[6, 'asc']];
        $('#table_tab_hutang').DataTable(opts);
      }
    }
    $('#tab-hutang-tab').on('shown.bs.tab', function() {
      initHutangTable();
    });

    // Init DataTable tab Point
    function initPointTable() {
      if ($('#table_tab_point').length && !$.fn.DataTable.isDataTable('#table_tab_point')) {
        var opts = dtOpts('linear-gradient(135deg,#faf5ff,#f3e8ff)', '#d8b4fe', '#7e22ce');
        opts.order = [[7, 'desc']];
        $('#table_tab_point').DataTable(opts);
      }
    }
    $('#tab-point-tab').on('shown.bs.tab', function() {
      initPointTable();
    });

    // Check if tab Hutang or Point is already active on load
    if ($('#tab-hutang').hasClass('show') || $('#tab-hutang').hasClass('active')) {
      initHutangTable();
    }
    if ($('#tab-point').hasClass('show') || $('#tab-point').hasClass('active')) {
      initPointTable();
    }

    // Adjust columns when tab becomes visible
    $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
      $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
      // Simpan tab aktif ke URL hash agar persist saat refresh
      history.replaceState(null, null, '#' + $(e.target).attr('href').replace('#', ''));
    });

    // Restore tab aktif dari URL hash saat halaman load
    var hash = window.location.hash;
    if (hash) {
      var targetTab = $('a[href="' + hash + '"][data-toggle="tab"]');
      if (targetTab.length) {
        targetTab.tab('show');
      }
    }

    // Simpan view mode
    localStorage.setItem('rental_view_mode', 'list');
  });
</script>

<!-- ══════════════════════════════════════════════════════
     FLIP PAYMENT - CSS + MODAL + JS
══════════════════════════════════════════════════════ -->
<style>
.btn-flip-pay {
  display: inline-flex; align-items: center; justify-content: center;
  width: 32px; height: 32px; margin-top: 4px;
  background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe;
  border-radius: 8px; cursor: pointer; transition: all .2s;
  padding: 0;
}
.btn-flip-pay:hover {
  background: #dbeafe; color: #1d4ed8; border-color: #bfdbfe;
  transform: translateY(-1px);
}
.btn-flip-pay:active { transform: scale(.95); }
.btn-flip-pay:disabled { opacity: .5; cursor: not-allowed; }

.status-box {
  display: inline-flex; align-items: center; justify-content: center;
  width: 32px; height: 32px; border-radius: 8px; border: 1px solid transparent;
  font-size: 15px; transition: all .2s;
}
.status-box.sb-success { background: #f0fdf4; color: #16a34a; border-color: #bbf7d0; }
.status-box.sb-warning { background: #fffbeb; color: #d97706; border-color: #fef3c7; }
.status-box.sb-primary { background: #eff6ff; color: #2563eb; border-color: #dbeafe; }
.status-box.sb-purple  { background: #faf5ff; color: #7c3aed; border-color: #f3e8ff; }
.status-box.sb-danger  { background: #fef2f2; color: #dc2626; border-color: #fee2e2; }
.status-box.sb-secondary { background: #f8fafc; color: #64748b; border-color: #e2e8f0; }

/* Modal */
#flipPayModal .modal-header {
  background: linear-gradient(135deg, #00b4d8, #0077b6);
  color: #fff; border: none; padding: 16px 20px;
}
#flipPayModal .modal-content { border-radius: 14px; overflow: hidden; border: none; }
#flipPayModal .close { color: #fff; opacity: .85; }

.flip-summary-box {
  background: #f0f9ff; border: 1px solid #bae6fd;
  border-radius: 10px; padding: 14px 16px; margin-bottom: 16px;
}
.flip-summary-row { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px; }
.flip-summary-row:last-child { margin-bottom: 0; }
.flip-summary-label { color: #64748b; }
.flip-summary-value { font-weight: 700; color: #0f172a; }
.flip-summary-value.amount { color: #0077b6; font-size: 15px; }

#flipResultBox { border-radius: 10px; padding: 12px 16px; margin-top: 12px; display: none; }
#flipResultBox.success { background: #dcfce7; border: 1px solid #86efac; color: #166534; }
#flipResultBox.error   { background: #fef2f2; border: 1px solid #fca5a5; color: #7f1d1d; }

@keyframes spin { to { transform: rotate(360deg); } }

.payment-method-selector { display: flex; gap: 12px; margin-bottom: 18px; }
.pay-method-item {
  flex: 1; position: relative; border: 1px solid #e5e7eb; border-radius: 12px;
  padding: 12px; cursor: pointer; transition: all .24s ease; background: #fff;
}
.pay-method-item:hover { border-color: #d1d5db; background: #f9fafb; }
.pay-method-item.active { border-color: #4f46e5; background: #f5f3ff; box-shadow: 0 0 0 1px #4f46e5; }
.pay-method-radio { position: absolute; top: 12px; left: 12px; margin: 0; width: 14px; height: 14px; cursor: pointer; }
.pay-method-content { margin-left: 20px; }
.pay-method-title { font-size: 13px; font-weight: 700; color: #1f2937; display: flex; align-items: center; gap: 6px; margin-bottom: 2px; }
.pay-method-desc { font-size: 10px; color: #6b7280; line-height: 1.3; }
.pay-method-title img { height: 14px; object-fit: contain; }

/* Grid for Step 2 Selection */
.payment-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 15px; }
.method-item {
  border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px;
  display: flex; align-items: center; gap: 10px; cursor: pointer;
  transition: all .2s; background: #fff; position: relative;
}
.method-item:hover { border-color: #3b82f6; background: #eff6ff; }
.method-item.selected { border-color: #2563eb; background: #eff6ff; box-shadow: 0 0 0 1px #2563eb; }
.method-item .icon-wrapper {
  width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;
  background: #f8fafc; border-radius: 6px; font-size: 16px;
}
.method-item .method-name { font-size: 12px; font-weight: 600; color: #334155; }
.method-item .check-icon {
  position: absolute; top: 5px; right: 5px; color: #2563eb; font-size: 12px; display: none;
}
.method-item.selected .check-icon { display: block; }

/* Transitions */
#flipStep1, #flipStep2 { transition: opacity 0.3s ease, transform 0.3s ease; }
.hidden-step { display: none !important; opacity: 0; transform: translateY(10px); }
.back-btn {
  font-size: 11px; font-weight: 600; color: #64748b; cursor: pointer;
  display: flex; align-items: center; gap: 4px; margin-bottom: 12px; width: fit-content;
}
.back-btn:hover { color: #334155; }
</style>

<!-- Modal Konfirmasi Flip Payment -->
<div class="modal fade" id="flipPayModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="feather icon-credit-card mr-2"></i>Buat Link Pembayaran Flip
        </h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body p-4">

        <!-- Main Method Selection -->
        <div id="flipMainView">
          <!-- Summary -->
          ...
          <div class="mb-4">
            <label style="font-size:13px;font-weight:600">Metode Pembayaran</label>
            <div class="payment-method-selector mt-2">
              <div class="pay-method-item active" onclick="selectMajorMethod('transfer')">
                <input type="radio" name="pay_method" id="method-transfer" class="pay-method-radio" checked>
                <div class="pay-method-content">
                  <div class="pay-method-title">
                    <i class="feather icon-credit-card text-primary"></i> <span style="margin-left:4px">Transfer / QRIS</span>
                  </div>
                  <div class="pay-method-desc">Virtual Account (BCA, Mandiri, dll)</div>
                </div>
              </div>
              <div class="pay-method-item" onclick="selectMajorMethod('cash')">
                <input type="radio" name="pay_method" id="method-cash" class="pay-method-radio">
                <div class="pay-method-content">
                  <div class="pay-method-title">
                    <i class="fas fa-money-bill-wave text-success"></i> <span style="margin-left:4px">Tunai (Cash)</span>
                  </div>
                  <div class="pay-method-desc">Titip ke Kurir saat laptop sampai</div>
                </div>
              </div>
            </div>

          </div>

          <div class="form-group mb-0" id="wa-section">
            <div class="d-flex align-items-center" style="gap:10px;margin-top:6px;">
              <span id="flip-wa-number" style="font-size:13px;color:#475569;font-weight:600;">—</span>
              <span class="badge badge-light-success text-success border-success" style="font-size:11px;padding:4px 8px;border-radius:6px;">
                <i class="feather icon-check-circle mr-1"></i> WhatsApp Aktif
              </span>
              <input type="hidden" id="flipSendWa" value="1">
            </div>
          </div>
        </div>


        <div id="flipResultBox"></div>

        <div class="d-flex align-items-center" style="gap:8px;margin-top:14px;">
          <i class="feather icon-shield" style="color:#0077b6;font-size:14px"></i>
          <small class="text-muted">Link dibuat via <strong>Flip for Business</strong> — aman & realtime</small>
        </div>

      </div>
      <div class="modal-footer" style="border-top:1px solid #f0f0f0;padding:12px 20px;">
        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-sm text-white" id="flipSubmitBtn"
                style="background:linear-gradient(135deg,#00b4d8,#0077b6);border:none;min-width:170px;"
                onclick="submitFlipPayment()">
          <i class="feather icon-link mr-1"></i> Buat & Kirim Link Bayar
        </button>
      </div>
    </div>
  </div>
</div>

<script>
var _flipRentalId = null;

function selectMajorMethod(method) {
  $('.pay-method-item').removeClass('active');
  if (method === 'transfer') {
    $('.pay-method-item:has(#method-transfer)').addClass('active');
    $('#method-transfer').prop('checked', true);
    $('#wa-section').fadeIn();
    $('#flipSubmitBtn').html('<i class="feather icon-link mr-1"></i> Buat & Kirim Link Bayar');
  } else {
    $('.pay-method-item:has(#method-cash)').addClass('active');
    $('#method-cash').prop('checked', true);
    $('#wa-section').fadeOut();
    $('#flipSubmitBtn').html('<i class="feather icon-check mr-1"></i> Konfirmasi Bayar Tunai');
  }
}

function selectSubMethod(el, method) {
  $('.method-item').removeClass('selected');
  $(el).addClass('selected');
}

function openFlipModal(btn) {
  var $btn     = $(btn);
  var rentalId = $btn.data('rental-id');
  var invoice  = $btn.data('invoice') || '—';
  var nama     = $btn.data('nama')    || '—';
  var total    = parseFloat($btn.data('total')) || 0;
  var wa       = $btn.data('whatsapp') || '';

  _flipRentalId = rentalId;

  // Initial Reset
  $('.pay-method-item').removeClass('active');
  $('#method-transfer').prop('checked', true);
  $('.pay-method-item:has(#method-transfer)').addClass('active');
  $('#wa-section').show();

  $('#flip-invoice').text(invoice);
  $('#flip-nama').text(nama);
  $('#flip-total').text('Rp ' + total.toLocaleString('id-ID'));
  $('#flip-wa-number').text(wa ? '📱 ' + wa : 'Tidak ada nomor WA');
  $('#flipSendWa').prop('checked', !!wa);
  $('#flipSendWa').prop('disabled', !wa);
  $('#flipResultBox').hide().removeClass('success error').html('');
  $('#flipSubmitBtn').prop('disabled', false)
    .html('<i class="feather icon-link mr-1"></i> Buat & Kirim Link Bayar');

  $('#flipPayModal').modal('show');
}

function submitFlipPayment() {
  if (!_flipRentalId) { toastr.error('Rental ID tidak ditemukan.'); return; }

  var payMethod = $('input[name="pay_method"]:checked').attr('id') === 'method-cash' ? 'cash' : 'transfer';
  var subMethod = '';
  var sendWa    = $('#flipSendWa').val(); // Always 1 based on current UI
  var $btn      = $('#flipSubmitBtn');

  $btn.prop('disabled', true)
      .html('<i class="feather icon-loader mr-1" style="animation:spin 1s linear infinite"></i> Memproses...');
  $('#flipResultBox').hide();

  $.post('<?= site_url("erp/rentals/flip-pay") ?>', {
    rental_id: _flipRentalId,
    pay_method: payMethod,
    sub_method: subMethod,
    send_wa:   sendWa,
    '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || '<?= csrf_hash() ?>'
  }, function(res) {
    if (res.success) {
      var html = '<i class="feather icon-check-circle mr-1"></i><strong>' + res.message + '</strong>';
      var linkUrl = res.payment_url || res.link_url || '';
      
      if (payMethod === 'transfer' && linkUrl) {
        html += '<br><a href="' + linkUrl + '" target="_blank" style="word-break:break-all;font-size:13px;color:#0077b6;font-weight:600;">'
              + linkUrl + '</a>';
        if (res.wa_sent) {
          html += '<br><span class="text-success" style="font-size:12px;"><i class="feather icon-check-circle mr-1"></i> Link pembayaran telah otomatis dikirim ke WhatsApp client (' + res.whatsapp + ') via Wablas!</span>';
        } else {
          html += '<br><span class="text-warning" style="font-size:12px;"><i class="feather icon-info mr-1"></i> Link pembayaran gagal dikirim otomatis via WhatsApp. Silakan bagikan link di atas secara manual.</span>';
        }
      } else if (payMethod === 'cash') {
        html += '<br><small>Status pembayaran telah diperbarui menjadi Bayar di Tempat.</small>';
      }

      $('#flipResultBox').removeClass('error').addClass('success').html(html).show();
      $btn.html('<i class="feather icon-check mr-1"></i> Selesai');
      toastr.success(res.message);
      
      // Refresh list after success
      setTimeout(function() { location.reload(); }, 2000);
    } else {
      $('#flipResultBox').removeClass('success').addClass('error')
        .html('<i class="feather icon-alert-circle mr-1"></i><strong>Gagal:</strong> ' + (res.message || 'Terjadi kesalahan.'))
        .show();
      $btn.prop('disabled', false).html(payMethod === 'cash' ? '<i class="feather icon-check mr-1"></i> Konfirmasi Bayar Tunai' : '<i class="feather icon-link mr-1"></i> Buat & Kirim Link Bayar');
      toastr.error(res.message || 'Gagal memproses pembayaran.');
    }
  }, 'json').fail(function(xhr) {
    var msg = 'Terjadi kesalahan server.';
    try { msg = JSON.parse(xhr.responseText).message || msg; } catch(e){}
    $('#flipResultBox').removeClass('success').addClass('error')
      .html('<i class="feather icon-alert-circle mr-1"></i>' + msg).show();
    $btn.prop('disabled', false).html('<i class="feather icon-link mr-1"></i> Buat & Kirim Link Bayar');
    toastr.error(msg);
  });
}

// Toggle income display — click handler only (initial state set by inline script above)
document.addEventListener('DOMContentLoaded', function() {
  var toggleBtn     = document.getElementById('toggleMoneyBtn');
  var toggleIcon    = document.getElementById('global-toggle-icon');
  var maskedIncome  = 'Rp \u2022\u2022\u2022\u2022\u2022\u2022';

  function updateIncomeDisplay(isHidden) {
    var displays = [
      { el: document.getElementById('income-amount-display'), key: 'income' },
      { el: document.getElementById('pribadi-amount-display'), key: 'pribadi' },
      { el: document.getElementById('perusahaan-amount-display'), key: 'perusahaan' },
      { el: document.getElementById('deposit-amount-display'), key: 'deposit' },
      { el: document.getElementById('deposit-pribadi-display'), key: 'pribadiDeposit' },
      { el: document.getElementById('deposit-perusahaan-display'), key: 'perusahaanDeposit' }
    ];
    displays.forEach(function(item) {
      if (item.el) {
        item.el.textContent = isHidden ? maskedIncome : item.el.dataset[item.key];
      }
    });
    if (toggleIcon) {
      toggleIcon.className = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
    }
  }

  if (toggleBtn) {
    toggleBtn.addEventListener('click', function() {
      var isHidden = localStorage.getItem('hide_income') === 'true';
      isHidden = !isHidden;
      localStorage.setItem('hide_income', isHidden);
      updateIncomeDisplay(isHidden);
    });
  }
});
</script>

<!-- Modal Tambah Point Manual -->
<div class="modal fade" id="addManualPointModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="feather icon-award text-warning mr-2"></i>Tambah Point Referral Manual</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <?= form_open('erp/rentals/add_referral_point', ['id' => 'add_manual_point_form', 'autocomplete' => 'off']); ?>
      <div class="modal-body">
        <div class="form-group">
          <label>Nama Client Pemberi Referral <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="referrer_name" placeholder="Nama Client Lama" required>
        </div>
        <div class="form-group">
          <label>Nomor WhatsApp Pemberi Referral <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="referrer_phone" placeholder="08xxxxxxxxxx" required>
        </div>
        <div class="form-group">
          <label>Kode Referral (Opsional)</label>
          <input type="text" class="form-control" name="referral_code" placeholder="Kode Referral / No. WA">
        </div>
        <div class="form-group">
          <label>Nama Client Rekomendasi (Baru)</label>
          <input type="text" class="form-control" name="referred_client_name" placeholder="Nama Client Baru yang direkomendasikan">
        </div>
        <div class="form-group">
          <label>Jumlah Poin <span class="text-danger">*</span></label>
          <input type="number" class="form-control" name="points" value="1" min="1" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Poin</button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>
</div>

<script>
$(document).ready(function(){
  // Handle Add Manual Point
  $('#add_manual_point_form').on('submit', function(e){
    e.preventDefault();
    $.ajax({
      url: $(this).attr('action'),
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function(res) {
        if(res.csrf_hash) $('input[name="<?= csrf_token() ?>"]').val(res.csrf_hash);
        if(res.error) {
          toastr.error(res.error);
        } else {
          toastr.success(res.result || 'Point berhasil ditambahkan');
          $('#addManualPointModal').modal('hide');
          location.reload();
        }
      },
      error: function() { toastr.error('Terjadi kesalahan server.'); }
    });
  });

  // Handle Toggle Redeem Status
  $(document).on('click', '.toggle-redeem-btn', function(){
    var id = $(this).data('id');
    var status = $(this).data('status');
    var confirmMsg = (status === 'active') ? 'Tandai poin ini sebagai TELAH DITUKAR?' : 'Kembalikan status poin ini menjadi AKTIF?';
    if(confirm(confirmMsg)){
      var csrfName = '<?= csrf_token() ?>';
      var csrfHash = $('input[name="' + csrfName + '"]').val() || '';
      var postData = { id: id, status: status };
      postData[csrfName] = csrfHash;

      $.ajax({
        url: '<?= site_url("erp/rentals/toggle_referral_status") ?>',
        type: 'POST',
        data: postData,
        dataType: 'json',
        success: function(res) {
          if(res.csrf_hash) $('input[name="' + csrfName + '"]').val(res.csrf_hash);
          if(res.error) {
            toastr.error(res.error);
          } else {
            toastr.success(res.result || 'Status poin diperbarui');
            location.reload();
          }
        },
        error: function() { toastr.error('Terjadi kesalahan server.'); }
      });
    }
  });

  // Handle Delete Point
  $(document).on('click', '.delete-point-btn', function(){
    var id = $(this).data('id');
    if(confirm('Hapus data poin referral ini?')){
      var csrfName = '<?= csrf_token() ?>';
      var csrfHash = $('input[name="' + csrfName + '"]').val() || '';
      var postData = { id: id };
      postData[csrfName] = csrfHash;

      $.ajax({
        url: '<?= site_url("erp/rentals/delete_referral_point") ?>',
        type: 'POST',
        data: postData,
        dataType: 'json',
        success: function(res) {
          if(res.csrf_hash) $('input[name="' + csrfName + '"]').val(res.csrf_hash);
          if(res.error) {
            toastr.error(res.error);
          } else {
            toastr.success(res.result || 'Data poin berhasil dihapus');
            location.reload();
          }
        },
        error: function() { toastr.error('Terjadi kesalahan server.'); }
      });
    }
  });
});
</script>

<script>
// ── LIVE SEARCH ALL TABS ────────────────────────────────────────────────────
$(document).ready(function() {

  // Restore active tab from GET param after form submit
  var activeTabParam = '<?= esc($request->getGet('active_tab') ?? '') ?>';
  if (activeTabParam) {
    var $targetTab = $('#rentalTabs a[href="#' + activeTabParam + '"]');
    if ($targetTab.length) {
      $targetTab.tab('show');
    }
  }

  // Save active tab to hidden input before form submit
  $('#rental-filter-form').on('submit', function() {
    var activeTab = $('#rentalTabs .nav-link.active').attr('href');
    if (activeTab) {
      $('#form_active_tab').val(activeTab.replace('#', ''));
    }
  });

  // Live search: filter semua tabel di semua tab
  var $search = $('#top_client_search');
  var tablesConfig = [
    { tableId: '#table_tab_new',       badgeSelector: '#tab-new-tab .badge',       dtId: 'table_tab_new' },
    { tableId: '#table_tab-pending',   badgeSelector: '#tab-pending-tab .badge',   dtId: 'table_tab-pending' },
    { tableId: '#table_tab-masalah',   badgeSelector: '#tab-masalah-tab .badge',   dtId: 'table_tab-masalah' },
    { tableId: '#table_tab-completed', badgeSelector: '#tab-completed-tab .badge', dtId: 'table_tab-completed' },
  ];

  var liveSearchTimer = null;

  $search.on('input', function() {
    var term = $(this).val().trim();

    clearTimeout(liveSearchTimer);
    liveSearchTimer = setTimeout(function() {
      tablesConfig.forEach(function(cfg) {
        if (!$(cfg.tableId).length) return;

        if ($.fn.DataTable.isDataTable(cfg.tableId)) {
          // Gunakan DataTable API — memfilter semua halaman, bukan hanya yang visible
          var dt = $(cfg.tableId).DataTable();
          dt.search(term).draw();

          // Update badge dari recordsDisplay
          var info = dt.page.info();
          var $badge = $(cfg.badgeSelector);
          if ($badge.length) {
            $badge.text(info.recordsDisplay);
          }
        }
      });
    }, 250);
  });

  // Trigger live search on page load jika sudah ada nilai search
  if ($search.val() !== '') {
    $search.trigger('input');
  }
});

// ── WA BROADCAST & PENGINGAT HUTANG (H-1) ──────────────────────────────────
function triggerDebtBroadcastH1() {
  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';

  Swal.fire({
    title: 'Kirim Broadcast Pengingat H-1?',
    text: 'Sistem akan mengirimkan pesan WhatsApp pengingat ke seluruh debitur yang cicilannya jatuh tempo BESOK.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#10b981',
    cancelButtonColor: '#64748b',
    confirmButtonText: '<i class="fab fa-whatsapp mr-1"></i> Ya, Kirimkan!',
    cancelButtonText: 'Batal'
  }).then(function(result) {
    if (result.isConfirmed) {
      Swal.fire({
        title: 'Memproses Pengiriman...',
        text: 'Sedang mengirim pesan via WhatsApp Gateway Wablas...',
        allowOutsideClick: false,
        didOpen: function() {
          Swal.showLoading();
        }
      });

      var postData = {};
      postData[csrfName] = csrfHash;

      $.post('<?= site_url("erp/debt/broadcast-h1") ?>', postData, function(res) {
        if (res.success) {
          Swal.fire({
            title: 'Selesai!',
            text: res.message,
            icon: 'success',
            confirmButtonColor: '#10b981'
          });
        } else {
          Swal.fire('Gagal', res.message || 'Terjadi kesalahan.', 'error');
        }
      }, 'json').fail(function() {
        Swal.fire('Error', 'Gagal menghubungi server.', 'error');
      });
    }
  });
}

function sendSingleDebtReminder(installmentId, clientName) {
  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';

  Swal.fire({
    title: 'Kirim Pengingat Cicilan?',
    text: 'Kirimkan pesan pengingat tagihan cicilan via WhatsApp ke ' + clientName + '?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#10b981',
    cancelButtonColor: '#64748b',
    confirmButtonText: '<i class="fab fa-whatsapp mr-1"></i> Kirim WhatsApp',
    cancelButtonText: 'Batal'
  }).then(function(result) {
    if (result.isConfirmed) {
      var postData = { installment_id: installmentId };
      postData[csrfName] = csrfHash;

      $.post('<?= site_url("erp/debt/send-reminder-single") ?>', postData, function(res) {
        if (res.success) {
          toastr.success(res.message);
        } else {
          toastr.error(res.message || 'Gagal mengirim pesan.');
        }
      }, 'json').fail(function() {
        toastr.error('Terjadi kesalahan koneksi server.');
      });
    }
  });
}
</script>



<!-- Modal Override Deposit Manual (Super Admin) -->
<div class="modal fade" id="depositOverrideModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-shield-alt mr-2"></i>Sesuaikan Total Deposit</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <p class="text-muted" style="font-size:13px;">
          Nilai otomatis (hasil SUM dari data rental aktif): <strong id="depositAutoValue">Rp 0</strong>
        </p>
        <div class="form-group">
          <label style="font-size:13px;font-weight:600;">Nilai Manual (Rp)</label>
          <input type="text" class="form-control" id="depositOverrideDisplay" inputmode="numeric" placeholder="0">
          <input type="hidden" id="depositOverrideInput">
        </div>
        <div id="depositOverrideStatus" style="font-size:12px;color:#64748b;"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light btn-sm" onclick="resetDepositOverride()">
          <i class="fas fa-undo mr-1"></i> Reset ke Otomatis
        </button>
        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary btn-sm" onclick="saveDepositOverride()">
          <i class="fas fa-save mr-1"></i> Simpan
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Integrasi Google Contacts (Akun Bisnis / WhatsApp Bisnis) -->
<div class="modal fade" id="googleContactsModal" tabindex="-1" role="dialog" aria-labelledby="googleContactsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 520px;">
    <div class="modal-content" style="border-radius: 14px; border: none; box-shadow: 0 12px 36px rgba(15,23,42,0.18); overflow: hidden;">
      <div class="modal-header" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #fff; border-bottom: none; padding: 18px 22px;">
        <div class="d-flex align-items-center">
          <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(255,255,255,0.12); display: flex; align-items: center; justify-content: center; margin-right: 12px;">
            <i class="fab fa-google" style="color: #60a5fa; font-size: 19px;"></i>
          </div>
          <div>
            <h5 class="modal-title font-weight-bold" id="googleContactsModalLabel" style="font-size: 15px; margin: 0; color: #fff;">
              Google Contacts Bisnis
            </h5>
            <small style="color: #94a3b8; font-size: 11px;">Sinkronisasi Otomatis Kontak ke WhatsApp Bisnis HP</small>
          </div>
        </div>
        <button type="button" class="close text-white" data-dismiss="modal" style="opacity: 0.8; outline: none;">
          <span>&times;</span>
        </button>
      </div>
      <div class="modal-body p-4" style="background: #f8fafc;">
        <!-- Loading State -->
        <div id="gc-loading" class="text-center py-4">
          <i class="fas fa-spinner fa-spin fa-2x text-primary mb-2"></i>
          <p class="text-muted mb-0" style="font-size: 12.5px;">Memuat status koneksi Google Contacts...</p>
        </div>

        <div id="gc-content" style="display: none;">
          <!-- Account Connected Card -->
          <div id="gc-connected-card" class="p-3 mb-3 bg-white" style="border-radius: 10px; border: 1px solid #e2e8f0; display: none;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <div class="d-flex align-items-center">
                <img id="gc-user-picture" src="<?= base_url('public/assets/images/user/avatar-2.jpg') ?>" alt="Google" style="width: 42px; height: 42px; border-radius: 50%; margin-right: 12px; object-fit: cover; border: 2px solid #3b82f6;">
                <div>
                  <div class="font-weight-bold text-dark" id="gc-user-name" style="font-size: 13px;">-</div>
                  <div class="text-muted" id="gc-user-email" style="font-size: 11.5px;">-</div>
                </div>
              </div>
              <span class="badge badge-success px-2 py-1" style="font-size: 10.5px; border-radius: 20px;">
                <i class="fas fa-check-circle mr-1"></i> Terhubung
              </span>
            </div>
            <div class="d-flex align-items-center justify-content-between pt-2 border-top" style="border-color: #f1f5f9 !important;">
              <small class="text-success font-weight-bold" style="font-size: 11px;">
                <i class="fas fa-bolt mr-1"></i> Auto-save penyewa baru aktif
              </small>
              <button type="button" class="btn btn-xs btn-outline-danger" onclick="disconnectGoogleAccount()" style="font-size: 10.5px; border-radius: 6px; padding: 3px 8px;">
                Putuskan
              </button>
            </div>
          </div>

          <!-- Account Disconnected Card -->
          <div id="gc-disconnected-card" class="p-4 mb-3 text-center bg-white" style="border-radius: 10px; border: 1px dashed #cbd5e1; display: none;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: #fef2f2; color: #ef4444; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
              <i class="fas fa-unlink fa-lg"></i>
            </div>
            <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13.5px;">Akun Bisnis Belum Terhubung</h6>
            <p class="text-muted mb-3" style="font-size: 11.5px; line-height: 1.5;">
              Hubungkan akun Google Bisnis Istana Komputer agar setiap pelanggan yang sewa nomor WA-nya otomatis tersimpan ke Google Contacts / WhatsApp Bisnis handphone CS/Admin.
            </p>
            <a href="<?= site_url('erp/google-contacts/connect') ?>" class="btn btn-primary btn-sm px-3" style="border-radius: 8px; font-weight: 600; font-size: 12px;">
              <i class="fab fa-google mr-1"></i> Hubungkan Akun Google Bisnis
            </a>
          </div>

          <!-- Stats Strip -->
          <div class="row mb-3" style="margin-left:-6px; margin-right:-6px;">
            <div class="col-4 px-1">
              <div class="p-2 text-center bg-white" style="border-radius: 8px; border: 1px solid #e2e8f0;">
                <div class="text-muted" style="font-size: 10px; font-weight: 600; text-transform: uppercase;">Total Rental</div>
                <div class="font-weight-bold text-dark mt-1" id="gc-stat-total" style="font-size: 16px;">0</div>
              </div>
            </div>
            <div class="col-4 px-1">
              <div class="p-2 text-center bg-white" style="border-radius: 8px; border: 1px solid #e2e8f0;">
                <div class="text-muted" style="font-size: 10px; font-weight: 600; text-transform: uppercase;">Tersimpan</div>
                <div class="font-weight-bold text-success mt-1" id="gc-stat-saved" style="font-size: 16px;">0</div>
              </div>
            </div>
            <div class="col-4 px-1">
              <div class="p-2 text-center bg-white" style="border-radius: 8px; border: 1px solid #e2e8f0;">
                <div class="text-muted" style="font-size: 10px; font-weight: 600; text-transform: uppercase;">Belum Simpan</div>
                <div class="font-weight-bold text-warning mt-1" id="gc-stat-pending" style="font-size: 16px;">0</div>
              </div>
            </div>
          </div>

          <!-- Batch Sync Box -->
          <div class="bg-white p-3" style="border-radius: 10px; border: 1px solid #e2e8f0;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <div>
                <strong style="font-size: 12.5px; color: #1e293b;">Sinkronisasi Massal</strong>
                <p class="text-muted mb-0" style="font-size: 11px;">Simpan seluruh kontak sewa yang belum tercatat ke Google Contacts.</p>
              </div>
            </div>
            <button type="button" class="btn btn-sm btn-block btn-info font-weight-bold" id="btn-sync-all-contacts" onclick="syncAllContacts()" style="border-radius: 8px; font-size: 12px; padding: 7px 12px;">
              <i class="fas fa-sync-alt mr-1"></i> Sinkronkan Sekarang (<span id="gc-sync-pending-count">0</span> Kontak)
            </button>
            <div id="gc-sync-result" class="mt-2 p-2" style="font-size: 11px; border-radius: 6px; display: none;"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer py-2 px-4 bg-white" style="border-top: 1px solid #e2e8f0;">
        <button type="button" class="btn btn-light btn-sm" data-dismiss="modal" style="border-radius: 6px; font-size: 12px;">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
function depositFormatRupiah(num) {
  num = parseInt(num, 10);
  if (isNaN(num) || num < 0) { num = 0; }
  return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
function depositUnformatRupiah(str) {
  if (str === null || str === undefined) { return 0; }
  var cleaned = String(str).replace(/\./g, '').replace(/[^0-9]/g, '');
  return cleaned === '' ? 0 : parseInt(cleaned, 10);
}

function openDepositOverrideModal(autoVal, isActive, overrideVal) {
  document.getElementById('depositAutoValue').textContent = 'Rp ' + autoVal.toLocaleString('id-ID');
  var initial = isActive ? overrideVal : 0;
  document.getElementById('depositOverrideDisplay').value = isActive ? depositFormatRupiah(initial) : '';
  document.getElementById('depositOverrideInput').value = isActive ? initial : '';
  document.getElementById('depositOverrideStatus').textContent = isActive
    ? 'Status: sedang pakai nilai MANUAL'
    : 'Status: sedang pakai nilai OTOMATIS (SUM)';
  $('#depositOverrideModal').modal('show');
}

$(document).on('input', '#depositOverrideDisplay', function(){
  var raw = depositUnformatRupiah($(this).val());
  $(this).val(depositFormatRupiah(raw));
  document.getElementById('depositOverrideInput').value = raw;
});

function saveDepositOverride() {
  var val = document.getElementById('depositOverrideInput').value;
  if (val === '' || isNaN(val)) {
    toastr.error('Masukkan angka yang valid.');
    return;
  }
  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';
  var postData = { value: val };
  postData[csrfName] = csrfHash;

  $.post('<?= site_url('erp/rentals/set-deposit-override') ?>', postData, function(res) {
    if (res.csrf_hash) $('input[name="' + csrfName + '"]').val(res.csrf_hash);
    if (res.error) {
      toastr.error(res.error);
    } else {
      toastr.success(res.result || 'Nilai deposit manual berhasil disimpan.');
      setTimeout(function(){ location.reload(); }, 800);
    }
  }, 'json').fail(function(){ toastr.error('Gagal terhubung ke server.'); });
}

function resetDepositOverride() {
  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';
  var postData = {};
  postData[csrfName] = csrfHash;

  $.post('<?= site_url('erp/rentals/reset-deposit-override') ?>', postData, function(res) {
    if (res.csrf_hash) $('input[name="' + csrfName + '"]').val(res.csrf_hash);
    if (res.error) {
      toastr.error(res.error);
    } else {
      toastr.success(res.result || 'Kembali ke nilai otomatis.');
      setTimeout(function(){ location.reload(); }, 800);
    }
  }, 'json').fail(function(){ toastr.error('Gagal terhubung ke server.'); });
}

function openGoogleContactsModal() {
  $('#googleContactsModal').modal('show');
  loadGoogleContactsStatus();
}

function loadGoogleContactsStatus() {
  $('#gc-loading').show();
  $('#gc-content').hide();

  $.get('<?= site_url('erp/google-contacts/status') ?>', function(res) {
    $('#gc-loading').hide();
    $('#gc-content').show();

    if (res.status) {
      if (res.is_connected) {
        $('#gc-connected-card').show();
        $('#gc-disconnected-card').hide();
        $('#gc-user-name').text(res.google_name || 'Google Business Account');
        $('#gc-user-email').text(res.google_email || '');
        if (res.google_picture) {
          $('#gc-user-picture').attr('src', res.google_picture);
        }
      } else {
        $('#gc-connected-card').hide();
        $('#gc-disconnected-card').show();
      }

      if (res.stats) {
        $('#gc-stat-total').text(res.stats.total || 0);
        $('#gc-stat-saved').text(res.stats.saved || 0);
        $('#gc-stat-pending').text(res.stats.pending || 0);
        $('#gc-sync-pending-count').text(res.stats.pending || 0);

        if (res.stats.pending > 0) {
          $('#badge-pending-contacts').text(res.stats.pending).show();
        } else {
          $('#badge-pending-contacts').hide();
        }
      }
    }
  }, 'json').fail(function() {
    $('#gc-loading').hide();
    toastr.error('Gagal memuat status Google Contacts.');
  });
}

function disconnectGoogleAccount() {
  if (!confirm('Putuskan sambungan akun Google Bisnis? Auto-save kontak ke WhatsApp Bisnis akan dihentikan.')) {
    return;
  }
  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';
  var postData = {};
  postData[csrfName] = csrfHash;

  $.post('<?= site_url('erp/google-contacts/disconnect') ?>', postData, function(res) {
    if (res.status) {
      toastr.success(res.message || 'Akun Google Bisnis berhasil diputuskan.');
      loadGoogleContactsStatus();
    } else {
      toastr.error(res.message || 'Gagal memutuskan sambungan.');
    }
  }, 'json').fail(function() {
    toastr.error('Gagal menghubungi server.');
  });
}

// [DIPERBAIKI] Sebelumnya 1x klik langsung minta limit:50 dan nunggu 1 request besar selesai -> gampang
// kena timeout di hosting (keliatan sebagai "Koneksi terputus saat sinkronisasi" walau sebenarnya cuma
// kelamaan, bukan koneksi internet putus). Sekarang diproses batch kecil (15 kontak) berulang otomatis
// sampai habis, dengan progress real-time, dan kalau gagal pesan errornya lebih jelas (bukan teks generik).
var gcSyncRunning = false;

function syncAllContacts() {
  if (gcSyncRunning) {
    return;
  }
  gcSyncRunning = true;

  var btn = $('#btn-sync-all-contacts');
  var origHtml = btn.html();
  btn.prop('disabled', true);
  $('#gc-sync-result').hide().removeClass('alert-success alert-danger');

  var csrfName = '<?= csrf_token() ?>';
  var BATCH_LIMIT = 15;      // kecil & aman dari timeout server, bukan 50 sekaligus
  var MAX_BATCHES = 100;     // jaring pengaman supaya tidak looping tanpa henti
  var batchCount = 0;
  var totalSuccess = 0;
  var totalFail = 0;

  function finish(success, message) {
    gcSyncRunning = false;
    btn.prop('disabled', false).html(origHtml);
    if (success) {
      toastr.success(message);
      $('#gc-sync-result').addClass('alert alert-success').html('<strong>Sukses:</strong> ' + message).show();
    } else {
      toastr.error(message);
      $('#gc-sync-result').addClass('alert alert-danger').html('<strong>Gagal:</strong> ' + message).show();
    }
    loadGoogleContactsStatus();
  }

  function runBatch() {
    batchCount++;
    var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';
    var postData = { limit: BATCH_LIMIT };
    postData[csrfName] = csrfHash;

    btn.html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyinkronkan... (' + (totalSuccess + totalFail) + ' diproses)');

    $.post('<?= site_url('erp/google-contacts/sync-all') ?>', postData, function(res) {
      if (!res.status) {
        finish(false, res.message || 'Gagal melakukan sinkronisasi.');
        return;
      }

      totalSuccess += res.success_count || 0;
      totalFail    += res.fail_count || 0;

      var remaining   = typeof res.remaining === 'number' ? res.remaining : 0;
      var madeProgress = (res.success_count || 0) > 0;

      if (remaining > 0 && madeProgress && batchCount < MAX_BATCHES) {
        // masih ada sisa & batch barusan beneran berhasil nyimpan sesuatu -> lanjut batch berikutnya
        runBatch();
      } else if (remaining > 0 && !madeProgress) {
        // batch terakhir tidak ada yang berhasil (kemungkinan nomor tidak valid dst) -> berhenti,
        // jangan diulang terus supaya tidak looping tanpa akhir di kontak yang sama
        finish(false, totalSuccess + ' berhasil, ' + totalFail + ' gagal. Berhenti karena ' + remaining + ' kontak sisanya terus gagal diproses (cek detail penyebabnya, kemungkinan nomor tidak valid).');
      } else {
        finish(true, 'Sinkronisasi selesai: ' + totalSuccess + ' berhasil, ' + totalFail + ' gagal.');
      }
    }, 'json').fail(function(xhr) {
      var reason = 'Koneksi terputus saat sinkronisasi';
      if (xhr && xhr.status) {
        reason += ' (HTTP ' + xhr.status + ')';
      }
      if (totalSuccess > 0 || totalFail > 0) {
        reason += '. Sebagian sudah tersinkron sebelum terhenti: ' + totalSuccess + ' berhasil, ' + totalFail + ' gagal.';
      }
      finish(false, reason);
    });
  }

  runBatch();
}

// Cek status pending kontak saat halaman dimuat
$(document).ready(function() {
  if (window.location.search.indexOf('open_contacts=1') !== -1) {
    openGoogleContactsModal();
  }
  $.get('<?= site_url('erp/google-contacts/status') ?>', function(res) {
    if (res && res.stats && res.stats.pending > 0) {
      $('#badge-pending-contacts').text(res.stats.pending).show();
    }
  }, 'json');
});
</script>

<!-- Modal Quick Edit Status Pembayaran dari Rent Plan List (#6013) -->
<div class="modal fade" id="quickPayStatusModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 10px 30px rgba(0,0,0,.15);overflow:hidden;">
      <div class="modal-header bg-white py-3" style="border-bottom:1px solid #e2e8f0;">
        <h5 class="modal-title font-weight-bold" style="color:#1e293b;font-size:15px;">
          <i class="feather icon-credit-card text-primary mr-2"></i>Ubah Status Pembayaran
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-4">
        <div class="p-3 mb-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0;">
          <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:13px;">
            <span style="color:#64748b;">Penyewa</span>
            <strong id="qp-client-name" style="color:#1e293b;">-</strong>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:12.5px;">
            <span style="color:#64748b;">No. Invoice</span>
            <span id="qp-invoice-num" style="font-family:monospace;font-weight:600;color:#334155;">-</span>
          </div>
          <div class="d-flex justify-content-between align-items-center" style="font-size:13px;">
            <span style="color:#64748b;">Total Tagihan</span>
            <strong id="qp-total-text" class="text-primary">Rp 0</strong>
          </div>
        </div>

        <label class="font-weight-bold mb-2" style="font-size:12.5px;color:#334155;">Pilih Status Pembayaran</label>
        <div class="d-flex" style="gap:8px;">
          <button type="button" class="btn flex-fill qp-opt-btn" data-val="belum" onclick="selectQuickPayStatus('belum')"
                  style="border:1.5px solid #e2e8f0;background:#fff;color:#64748b;font-weight:600;font-size:12.5px;border-radius:8px;padding:9px 8px;">
            <i class="feather icon-clock mr-1"></i>Belum Bayar
          </button>
          <button type="button" class="btn flex-fill qp-opt-btn" data-val="sebagian" onclick="selectQuickPayStatus('sebagian')"
                  style="border:1.5px solid #e2e8f0;background:#fff;color:#64748b;font-weight:600;font-size:12.5px;border-radius:8px;padding:9px 8px;">
            <i class="feather icon-percent mr-1"></i>Sebagian
          </button>
          <button type="button" class="btn flex-fill qp-opt-btn" data-val="sudah" onclick="selectQuickPayStatus('sudah')"
                  style="border:1.5px solid #e2e8f0;background:#fff;color:#64748b;font-weight:600;font-size:12.5px;border-radius:8px;padding:9px 8px;">
            <i class="feather icon-check-circle mr-1"></i>Lunas
          </button>
        </div>

        <div id="qp-partial-wrap" style="display:none;margin-top:14px;">
          <label for="qp-partial-display" class="font-weight-bold" style="font-size:12px;color:#334155;">Jumlah Sudah Dibayar (Rp)</label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
            <input type="text" id="qp-partial-display" class="form-control" inputmode="numeric" placeholder="Contoh: 150.000">
          </div>
          <input type="hidden" id="qp-partial-raw" value="0">
          <div class="mt-2 d-flex justify-content-between" style="font-size:12px;color:#64748b;">
            <span>Sisa tagihan:</span>
            <strong id="qp-remaining-text" style="color:#ff4d4f;">Rp 0</strong>
          </div>
        </div>

        <hr class="my-3">
        <div id="qp-duitku-section" class="p-3 rounded" style="background:#f0f9ff;border:1px solid #bae6fd;">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="font-weight-bold" style="font-size:12.5px;color:#0369a1;">
              <i class="feather icon-globe mr-1"></i>Payment Gateway Duitku
            </span>
            <span class="badge badge-info" style="font-size:10px;">Sandbox</span>
          </div>
          <div class="form-row align-items-center">
            <div class="col-7">
              <select id="qp-duitku-method" class="form-control form-control-sm">
                <option value="BC">BCA Virtual Account (BC)</option>
                <option value="M2">Mandiri Virtual Account (M2)</option>
                <option value="BR">BRI Virtual Account (BR)</option>
                <option value="I1">BNI Virtual Account (I1)</option>
                <option value="BT">Permata Virtual Account (BT)</option>
                <option value="SP">QRIS ShopeePay (SP)</option>
                <option value="NQ">QRIS Nobu (NQ)</option>
                <option value="OV">OVO (OV)</option>
                <option value="DA">DANA (DA)</option>
              </select>
            </div>
            <div class="col-5">
              <button type="button" class="btn btn-sm btn-info btn-block font-weight-bold" id="qp-duitku-btn" onclick="createDuitkuPayment()">
                <i class="feather icon-link mr-1"></i>Buat Link Bayar
              </button>
            </div>
          </div>
          <div id="qp-duitku-result" style="display:none;margin-top:10px;font-size:12px;">
            <div class="input-group input-group-sm mb-1">
              <input type="text" id="qp-duitku-url" class="form-control" readonly>
              <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary" onclick="copyDuitkuUrl()" title="Salin Link">
                  <i class="feather icon-copy"></i>
                </button>
                <a id="qp-duitku-open" href="#" target="_blank" class="btn btn-primary" title="Buka Halaman Bayar">
                  Buka
                </a>
              </div>
            </div>
            <div id="qp-duitku-va" class="text-muted" style="font-family:monospace;"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer bg-white py-3" style="border-top:1px solid #e2e8f0;">
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary font-weight-bold" id="qp-save-btn" onclick="submitQuickPayStatus()">
          <i class="feather icon-save mr-1"></i>Simpan Status
        </button>
      </div>
    </div>
  </div>
</div>

<script>
var _qpState = { rentalId: 0, total: 0, paid: 0, status: 'belum' };

function qpFormatRp(n) {
  n = parseInt(n || 0, 10);
  if (isNaN(n) || n < 0) n = 0;
  return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
function qpUnformatRp(str) {
  var c = String(str || '').replace(/\./g, '').replace(/[^0-9]/g, '');
  return c === '' ? 0 : parseInt(c, 10);
}
function updateQpRemaining() {
  var raw = parseInt($('#qp-partial-raw').val() || 0, 10) || 0;
  var rem = Math.max(0, _qpState.total - raw);
  $('#qp-remaining-text').text('Rp ' + qpFormatRp(rem));
}
function selectQuickPayStatus(val) {
  _qpState.status = val;
  $('.qp-opt-btn').css({ 'border-color': '#e2e8f0', 'background': '#fff', 'color': '#64748b' });
  var styles = {
    belum:    { 'border-color': '#ffa940', 'background': '#fffbeb', 'color': '#b45309' },
    sebagian: { 'border-color': '#ea580c', 'background': '#fff7ed', 'color': '#c2410c' },
    sudah:    { 'border-color': '#22c55e', 'background': '#f0fdf4', 'color': '#15803d' }
  };
  if (styles[val]) {
    $('.qp-opt-btn[data-val="' + val + '"]').css(styles[val]);
  }
  if (val === 'sebagian') {
    $('#qp-partial-wrap').show();
    updateQpRemaining();
  } else {
    $('#qp-partial-wrap').hide();
  }
}

$(document).on('click', '.btn-quick-pay-status', function(e) {
  e.preventDefault();
  e.stopPropagation();
  var $btn = $(this);
  _qpState.rentalId = parseInt($btn.data('rental-id') || 0, 10);
  _qpState.total    = parseInt($btn.data('total') || 0, 10);
  _qpState.paid     = parseInt($btn.data('paid') || 0, 10);
  _qpState.status   = String($btn.data('status') || 'belum');

  $('#qp-client-name').text($btn.data('client') || '-');
  $('#qp-invoice-num').text($btn.data('invoice') || '-');
  $('#qp-total-text').text('Rp ' + qpFormatRp(_qpState.total));

  var initPaid = _qpState.paid > 0 ? _qpState.paid : 0;
  $('#qp-partial-raw').val(initPaid);
  $('#qp-partial-display').val(initPaid > 0 ? qpFormatRp(initPaid) : '');
  $('#qp-duitku-result').hide();
  $('#qp-duitku-url').val('');
  $('#qp-duitku-va').text('');
  selectQuickPayStatus(_qpState.status);

  $('#quickPayStatusModal').modal('show');
});

function createDuitkuPayment() {
  if (!_qpState.rentalId) return;
  var $btn = $('#qp-duitku-btn');
  var orig = $btn.html();
  $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Proses...');

  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';
  var amt = Math.max(0, _qpState.total - _qpState.paid);
  if (amt <= 0) amt = _qpState.total;

  var postData = {
    payment_method: $('#qp-duitku-method').val() || 'BC',
    amount: amt
  };
  postData[csrfName] = csrfHash;

  $.post('<?= site_url("erp/duitku/create-payment/") ?>' + _qpState.rentalId, postData, function(res) {
    if (res && res.csrf_hash) $('input[name="' + csrfName + '"]').val(res.csrf_hash);
    if (res && res.success) {
      $('#qp-duitku-url').val(res.paymentUrl || '');
      $('#qp-duitku-open').attr('href', res.paymentUrl || '#');
      $('#qp-duitku-va').text(res.vaNumber ? ('VA: ' + res.vaNumber + ' | Ref: ' + (res.reference || '-')) : ('Ref: ' + (res.reference || '-')));
      $('#qp-duitku-result').show();
      toastr.success('Link pembayaran Duitku berhasil dibuat.');
    } else {
      toastr.error((res && res.message) || 'Gagal membuat link pembayaran Duitku.');
    }
  }, 'json').fail(function() {
    toastr.error('Gagal menghubungi server Duitku.');
  }).always(function() {
    $btn.prop('disabled', false).html(orig);
  });
}

function copyDuitkuUrl() {
  var val = $('#qp-duitku-url').val();
  if (!val) return;
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(val).then(function() { toastr.success('Link disalin.'); });
  } else {
    var el = document.getElementById('qp-duitku-url');
    el.select();
    document.execCommand('copy');
    toastr.success('Link disalin.');
  }
}

$(document).on('input', '#qp-partial-display', function() {
  var raw = qpUnformatRp($(this).val());
  $(this).val(raw > 0 ? qpFormatRp(raw) : '');
  $('#qp-partial-raw').val(raw);
  updateQpRemaining();
});

function submitQuickPayStatus() {
  if (!_qpState.rentalId) return;
  var $save = $('#qp-save-btn');
  var origHtml = $save.html();
  $save.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...');

  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';

  if (_qpState.status === 'sebagian') {
    var amt = parseInt($('#qp-partial-raw').val() || 0, 10);
    if (isNaN(amt) || amt <= 0) {
      toastr.error('Masukkan jumlah pembayaran sebagian yang valid.');
      $save.prop('disabled', false).html(origHtml);
      return;
    }
    var postPartial = { amount: amt, total_price: _qpState.total };
    postPartial[csrfName] = csrfHash;
    $.post('<?= site_url("erp/rentals/update-partial-payment/") ?>' + _qpState.rentalId, postPartial, function(res) {
      if (res.csrf_hash) $('input[name="' + csrfName + '"]').val(res.csrf_hash);
      if (res.success) {
        toastr.success(res.message || 'Status pembayaran diperbarui.');
        $('#quickPayStatusModal').modal('hide');
        setTimeout(function() { location.reload(); }, 500);
      } else {
        toastr.error(res.message || 'Gagal memperbarui status pembayaran.');
        $save.prop('disabled', false).html(origHtml);
      }
    }, 'json').fail(function() {
      toastr.error('Gagal terhubung ke server.');
      $save.prop('disabled', false).html(origHtml);
    });
    return;
  }

  var postStatus = {
    status_pembayaran: _qpState.status,
    jumlah_dibayar: _qpState.status === 'sudah' ? _qpState.total : 0
  };
  postStatus[csrfName] = csrfHash;

  $.post('<?= site_url("erp/rentals/update_status/") ?>' + _qpState.rentalId, postStatus, function(res) {
    if (res && res.csrf_hash) $('input[name="' + csrfName + '"]').val(res.csrf_hash);
    if (res && !res.error) {
      toastr.success(res.result || 'Status pembayaran berhasil diperbarui.');
      $('#quickPayStatusModal').modal('hide');
      setTimeout(function() { location.reload(); }, 500);
    } else {
      toastr.error((res && res.error) || 'Gagal memperbarui status pembayaran.');
      $save.prop('disabled', false).html(origHtml);
    }
  }, 'json').fail(function() {
    toastr.error('Gagal terhubung ke server.');
    $save.prop('disabled', false).html(origHtml);
  });
}

$(document).on('click', '.btn-block-renter', function(e) {
  e.preventDefault();
  var id = $(this).data('id');
  var name = $(this).data('name') || 'penyewa ini';
  Swal.fire({
    title: 'Blokir ' + name + '?',
    text: 'Penyewa yang diblokir akan ditandai merah dan masuk tab Diblokir agar tidak diproses admin.',
    input: 'text',
    inputPlaceholder: 'Alasan blokir (mis. data palsu / bermasalah)...',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Ya, Blokir!',
    cancelButtonText: 'Batal',
    confirmButtonColor: '#e11d48'
  }).then(function(res) {
    if (!res.isConfirmed) return;
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';
    var payload = { alasan: res.value || '' };
    payload[csrfName] = csrfHash;
    $.post('<?= site_url("erp/rentals/block-renter/") ?>' + id, payload, function(r) {
      if (r && r.csrf_hash) $('input[name="' + csrfName + '"]').val(r.csrf_hash);
      if (r && r.success) {
        toastr.success(r.message || 'Penyewa diblokir.');
        setTimeout(function() { location.reload(); }, 500);
      } else {
        toastr.error((r && r.message) || 'Gagal memblokir penyewa.');
      }
    }, 'json').fail(function() { toastr.error('Gagal terhubung ke server.'); });
  });
});

$(document).on('click', '.btn-unblock-renter', function(e) {
  e.preventDefault();
  var id = $(this).data('id');
  var name = $(this).data('name') || 'penyewa ini';
  Swal.fire({
    title: 'Buka blokir ' + name + '?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Ya, Buka Blokir',
    cancelButtonText: 'Batal'
  }).then(function(res) {
    if (!res.isConfirmed) return;
    var csrfName = '<?= csrf_token() ?>';
    var csrfHash = $('input[name="' + csrfName + '"]').val() || '<?= csrf_hash() ?>';
    var payload = {};
    payload[csrfName] = csrfHash;
    $.post('<?= site_url("erp/rentals/unblock-renter/") ?>' + id, payload, function(r) {
      if (r && r.csrf_hash) $('input[name="' + csrfName + '"]').val(r.csrf_hash);
      if (r && r.success) {
        toastr.success(r.message || 'Blokir dibuka.');
        setTimeout(function() { location.reload(); }, 500);
      } else {
        toastr.error((r && r.message) || 'Gagal membuka blokir.');
      }
    }, 'json').fail(function() { toastr.error('Gagal terhubung ke server.'); });
  });
});
</script>
