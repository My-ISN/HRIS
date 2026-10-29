<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\RentalModel;
use App\Models\UsersModel;
use App\Controllers\MobileApi;

/**
 * @property \CodeIgniter\HTTP\IncomingRequest $request
 */
class RentalCron extends BaseController
{
    /**
     * URL: domain.com/erp/rentalcron/remind_expiry
     * Task: Send push notification to Android APK & send WhatsApp reminder to renter whose rentals end tomorrow (H-1).
     */
    public function remind_expiry()
    {
        // 1. SET TIMEZONE
        date_default_timezone_set('Asia/Jakarta');
        $db = \Config\Database::connect();
        
        // 2. DATE LOGIC: Tomorrow (H-1 reminder)
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $targetIndo = date('d M Y', strtotime($tomorrow));
        
        // 3. QUERY RENTALS ENDING TOMORROW
        $builder = $db->table('ci_rentals r');
        $builder->select('r.rental_id, r.renter_id, r.invoice_number, r.invoice_due_date, r.tanggal_jemput, r.nama_pribadi, r.nama_perusahaan, r.whatsapp, r.total_laptop, r.jenis_sewa, u.first_name, u.last_name');
        $builder->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left');
        $builder->groupStart()
            ->where('r.invoice_due_date', $tomorrow)
            ->orWhere('DATE(r.tanggal_jemput)', $tomorrow)
        ->groupEnd();
        $builder->where('r.reminder_expiry_sent', 0);
        $builder->whereNotIn('r.status', ['cancelled', 'completed', 'masalah']); 
        
        $rentals = $builder->get()->getResultArray();
        
        if (empty($rentals)) {
            echo "<h3>Rental Reminder Cron</h3>";
            echo "No rentals ending on <b>$tomorrow</b> found for reminder.\n";
            return;
        }
        
        echo "<h3>Rental Reminder Cron</h3>";
        echo "Processing " . count($rentals) . " rentals ending on $tomorrow...<br><br>";

        // Pre-fetch all staff & admin FCM tokens for internal APK notification
        $staffTokensRaw = $db->table('ci_user_fcm_tokens t')
            ->select('t.fcm_token')
            ->join('ci_erp_users u', 'u.user_id = t.user_id', 'inner')
            ->whereIn('u.user_type', ['company', 'super_user', 'staff'])
            ->where('u.is_active', 1)
            ->get()->getResultArray();
        $staffFcmTokens = !empty($staffTokensRaw) ? array_unique(array_column($staffTokensRaw, 'fcm_token')) : [];

        $billingService = new \App\Libraries\RentalBillingService();
        
        $sent_count = 0;
        foreach ($rentals as $rental) {
            $user_id = (int) $rental['renter_id'];
            $invoice_no = $rental['invoice_number'] ?: ('#' . $rental['rental_id']);
            $customer_name = trim($rental['nama_pribadi'] ?: ($rental['nama_perusahaan'] ?: ($rental['first_name'] . ' ' . $rental['last_name'])));
            if (empty($customer_name)) $customer_name = "Pelanggan";
            $unitCount = max(1, (int) ($rental['total_laptop'] ?? 1));

            // A. PUSH NOTIFIKASI KE APK ANDROID (PELANGGAN)
            $custSent = false;
            if ($user_id > 0) {
                $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $user_id)->get()->getResultArray();
                if (!empty($tokens)) {
                    $fcmTokens = array_column($tokens, 'fcm_token');
                    $title = "Pengingat Masa Sewa Berakhir";
                    $body = "Halo $customer_name, masa sewa rental Anda (#$invoice_no) akan berakhir besok ($targetIndo). Silakan lakukan pengembalian atau perpanjangan.";
                    
                    $data = [
                        'type' => 'rental_expiry_reminder',
                        'rental_id' => (string) $rental['rental_id'],
                        'target_id' => (string) $rental['rental_id'],
                        'invoice_number' => (string) $invoice_no,
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK'
                    ];
                    
                    MobileApi::send_push($fcmTokens, $title, $body, $data);
                    $custSent = true;
                }
            }

            // B. PUSH NOTIFIKASI KE APK ANDROID (TIM INTERNAL / ADMIN / STAFF)
            if (!empty($staffFcmTokens)) {
                $staffTitle = "Sewa Berakhir Besok: #$invoice_no";
                $staffBody = "Sewa oleh $customer_name ($unitCount unit) berakhir besok ($targetIndo). Harap follow-up penyewa atau jadwalkan jemput unit.";
                $staffData = [
                    'type' => 'rental_expiry_staff_alert',
                    'rental_id' => (string) $rental['rental_id'],
                    'target_id' => (string) $rental['rental_id'],
                    'invoice_number' => (string) $invoice_no,
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK'
                ];
                MobileApi::send_push($staffFcmTokens, $staffTitle, $staffBody, $staffData);
            }

            // C. KIRIM PESAN WHATSAPP KE PENYEWA
            $waSent = false;
            $rawWa = $rental['whatsapp'] ?? '';
            $cleanWa = preg_replace('/\D/', '', $rawWa);
            if (!empty($cleanWa)) {
                $waMsg = "Halo Kak *$customer_name* 👋\n\n"
                    . "Kami dari *Istana Komputer* ingin menginformasikan bahwa masa sewa $unitCount unit laptop (No. Invoice: *$invoice_no*) akan berakhir *BESOK ($targetIndo)*.\n\n"
                    . "Apakah Kakak ingin memperpanjang masa sewa atau dijadwalkan untuk penjemputan unit?\n\n"
                    . "Balas *1* untuk *Perpanjang Sewa*\n"
                    . "Balas *2* untuk *Penjemputan Unit / Pengembalian*\n\n"
                    . "Terima kasih atas kepercayaannya menggunakan layanan Istana Komputer 🙏";

                $waSent = $billingService->sendWa($cleanWa, $waMsg);
            }

            // D. UPDATE SENT STATUS
            $db->table('ci_rentals')->where('rental_id', $rental['rental_id'])->update(['reminder_expiry_sent' => 1]);

            $statusText = [];
            if ($custSent) $statusText[] = "Push Pelanggan OK";
            if (!empty($staffFcmTokens)) $statusText[] = "Push Staf APK OK";
            if ($waSent) $statusText[] = "WA Pelanggan OK";
            if (empty($statusText)) $statusText[] = "Ditandai selesai (tanpa token FCM/WA)";

            echo "✅ Reminder sent to <b>$customer_name</b> (#$invoice_no): " . implode(', ', $statusText) . "<br>";
            $sent_count++;
        }
        
        echo "<br><b>Finished.</b> Total reminders triggered: $sent_count\n";
    }

    /**
     * URL: domain.com/erp/rentalcron/remind_expiry_today
     * Task: Send push notification to Android APK & send WhatsApp reminder to renter whose rentals end TODAY (H-0).
     */
    public function remind_expiry_today()
    {
        // 1. SET TIMEZONE
        date_default_timezone_set('Asia/Jakarta');
        $db = \Config\Database::connect();
        
        $req = \Config\Services::request();
        $force = (string) $req->getGet('force') === '1';
        $filterRentalId = (int) $req->getGet('rental_id');
        
        // 2. DATE LOGIC: Today (H-0 reminder)
        $today = date('Y-m-d');
        $targetIndo = date('d M Y', strtotime($today));
        
        // 3. QUERY RENTALS ENDING TODAY
        $builder = $db->table('ci_rentals r');
        $builder->select('r.rental_id, r.renter_id, r.invoice_number, r.invoice_due_date, r.tanggal_jemput, r.nama_pribadi, r.nama_perusahaan, r.whatsapp, r.total_laptop, r.jenis_sewa, u.first_name, u.last_name');
        $builder->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left');
        
        if ($filterRentalId > 0) {
            $builder->where('r.rental_id', $filterRentalId);
        } else {
            $builder->groupStart()
                ->where('r.invoice_due_date', $today)
                ->orWhere('DATE(r.tanggal_jemput)', $today)
            ->groupEnd();
            if (!$force) {
                $builder->where('r.reminder_expiry_today_sent', 0);
            }
            $builder->whereNotIn('r.status', ['cancelled', 'completed', 'masalah']);
        }
        
        $rentals = $builder->get()->getResultArray();
        
        if (empty($rentals)) {
            echo "<h3>Rental Reminder Today Cron</h3>";
            echo "No rentals ending today <b>$today</b> found for reminder.\n";
            return;
        }
        
        echo "<h3>Rental Reminder Today Cron</h3>";
        echo "Processing " . count($rentals) . " rentals ending today $today...<br><br>";

        // Pre-fetch all staff & admin FCM tokens for internal APK notification
        $staffTokensRaw = $db->table('ci_user_fcm_tokens t')
            ->select('t.fcm_token')
            ->join('ci_erp_users u', 'u.user_id = t.user_id', 'inner')
            ->whereIn('u.user_type', ['company', 'super_user', 'staff'])
            ->where('u.is_active', 1)
            ->get()->getResultArray();
        $staffFcmTokens = !empty($staffTokensRaw) ? array_unique(array_column($staffTokensRaw, 'fcm_token')) : [];

        $billingService = new \App\Libraries\RentalBillingService();
        
        $sent_count = 0;
        foreach ($rentals as $rental) {
            $user_id = (int) $rental['renter_id'];
            $invoice_no = $rental['invoice_number'] ?: ('#' . $rental['rental_id']);
            $customer_name = trim($rental['nama_pribadi'] ?: ($rental['nama_perusahaan'] ?: ($rental['first_name'] . ' ' . $rental['last_name'])));
            if (empty($customer_name)) $customer_name = "Pelanggan";
            $unitCount = max(1, (int) ($rental['total_laptop'] ?? 1));

            // A. PUSH NOTIFIKASI KE APK ANDROID (PELANGGAN)
            $custSent = false;
            if ($user_id > 0) {
                $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $user_id)->get()->getResultArray();
                if (!empty($tokens)) {
                    $fcmTokens = array_column($tokens, 'fcm_token');
                    $title = "Masa Sewa Berakhir Hari Ini!";
                    $body = "Halo $customer_name, masa sewa rental Anda (#$invoice_no) berakhir HARI INI ($targetIndo). Mohon segera konfirmasi perpanjangan atau penjemputan unit.";
                    
                    $data = [
                        'type' => 'rental_expiry_today',
                        'rental_id' => (string) $rental['rental_id'],
                        'target_id' => (string) $rental['rental_id'],
                        'invoice_number' => (string) $invoice_no,
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK'
                    ];
                    
                    MobileApi::send_push($fcmTokens, $title, $body, $data);
                    $custSent = true;
                }
            }

            // B. PUSH NOTIFIKASI KE APK ANDROID (TIM INTERNAL / ADMIN / STAFF)
            if (!empty($staffFcmTokens)) {
                $staffTitle = "⚠️ Sewa Berakhir Hari Ini: #$invoice_no";
                $staffBody = "Sewa oleh $customer_name ($unitCount unit) berakhir HARI INI ($targetIndo). Harap follow-up penyewa atau jadwalkan jemput unit.";
                $staffData = [
                    'type' => 'rental_expiry_today',
                    'rental_id' => (string) $rental['rental_id'],
                    'target_id' => (string) $rental['rental_id'],
                    'invoice_number' => (string) $invoice_no,
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK'
                ];
                MobileApi::send_push($staffFcmTokens, $staffTitle, $staffBody, $staffData);
            }

            // C. KIRIM PESAN WHATSAPP KE PENYEWA
            $waSent = false;
            $rawWa = $rental['whatsapp'] ?? '';
            $cleanWa = preg_replace('/\D/', '', $rawWa);
            if (!empty($cleanWa)) {
                $waMsg = "Halo Kak *$customer_name* 👋\n\n"
                    . "Kami dari *Istana Komputer* ingin menginformasikan bahwa masa sewa $unitCount unit laptop (No. Invoice: *$invoice_no*) berakhir *HARI INI ($targetIndo)*.\n\n"
                    . "Mohon kesediaannya untuk konfirmasi:\n"
                    . "Balas *1* untuk *Perpanjang Sewa*\n"
                    . "Balas *2* untuk *Penjemputan Unit / Pengembalian*\n\n"
                    . "Terima kasih atas kepercayaannya menggunakan layanan Istana Komputer 🙏";

                $waSent = $billingService->sendWa($cleanWa, $waMsg);
            }

            // D. UPDATE SENT STATUS
            $db->table('ci_rentals')->where('rental_id', $rental['rental_id'])->update(['reminder_expiry_today_sent' => 1]);

            $statusText = [];
            if ($custSent) $statusText[] = "Push Pelanggan OK";
            if (!empty($staffFcmTokens)) $statusText[] = "Push Staf APK OK (" . count($staffFcmTokens) . " perangkat)";
            if ($waSent) $statusText[] = "WA Pelanggan OK";
            if (empty($statusText)) $statusText[] = "Ditandai selesai (tanpa token FCM/WA)";

            echo "✅ Reminder sent to <b>$customer_name</b> (#$invoice_no): " . implode(', ', $statusText) . "<br>";
            $sent_count++;
        }
        
        echo "<br><b>Finished.</b> Total reminders triggered: $sent_count\n";
    }

    /**
     * Utility for manual testing with specific rental ID
     *
     * @param int|string $id
     */
    public function test_remind_by_id($id)
    {
        $db = \Config\Database::connect();
        $builder = $db->table('ci_rentals r');
        $builder->select('r.rental_id, r.renter_id, r.invoice_number, r.invoice_due_date, u.first_name, u.last_name');
        $builder->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left');
        $builder->where('r.rental_id', $id);
        
        $rental = $builder->get()->getRowArray();
        
        if (!$rental) {
            return "Rental ID $id not found.";
        }
        
        $user_id = $rental['renter_id'];
        $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $user_id)->get()->getResultArray();
        
        if (empty($tokens)) {
            return "No tokens found for user ID $user_id";
        }
        
        $fcmTokens = array_column($tokens, 'fcm_token');
        $title = "[TEST] Pengingat Rental Berakhir";
        $body = "Halo " . $rental['first_name'] . ", ini adalah tes pengingat rental berakhir untuk #" . $rental['invoice_number'];
        
        $data = [
            'type' => 'rental_expiry_reminder',
            'rental_id' => $rental['rental_id'],
            'invoice_number' => $rental['invoice_number']
        ];
        
        $results = MobileApi::send_push($fcmTokens, $title, $body, $data);
        return "Test sent. Response: " . json_encode($results);
    }

    /**
     * URL: domain.com/erp/rentalcron/remind_debt_h1
     * Task: Send WhatsApp broadcast reminder to clients whose debt installments are due tomorrow (H-1).
     *
     * Memanggil INTI pengingat yang BEBAS permintaan web (Debt::broadcastH1RemindersCore).
     * JANGAN `new Debt()` lalu `->broadcastH1Reminders()`: method itu menyentuh
     * $this->request yang bernilai null di luar konteks web (initController() tidak
     * jalan), sehingga cron gagal SETIAP kali — "Call to a member function getGet()
     * on null" (60x dalam satu jam, 15 Okt 2026) — dan pengingat H-1 tak pernah terkirim.
     * Inti statis ini dipanggil langsung, sama seperti RentalCron::outbox() memanggil
     * App\Commands\WaOutboxDrain::kuras().
     */
    public function remind_debt_h1()
    {
        return \App\Controllers\Erp\Debt::broadcastH1RemindersCore(true, '');
    }

    /**
     * URL: domain.com/erp/rentalcron/issue_monthly_billings
     * Task: terbitkan tagihan bulanan sewa multi-bulan. Tanggal & jam terbit diatur di menu "Pengaturan Tagihan".
     * Jadwalkan cron tiap 15 menit (crontab: setiap menit ke-15 dari jam): tagihan terbit pada tanggal & jam yang diatur (pemanggilan
     * pertama setelah jam tsb), tanggal yang terlewat langsung dikejar. Tagihan yang diterbitkan akan:
     *   1) dibuatkan link bayar Flip, 2) dikirim via WhatsApp, 3) dikirim push notif ke aplikasi.
     * Aman dipanggil berulang: tagihan yang sudah terbit tidak diproses lagi.
     *
     * MODE UJI (wajib login sebagai company/super_user, supaya tidak bisa dipanggil sembarang orang):
     *   ?date=2026-10-01   -> anggap "hari ini" = tanggal tsb (uji penerbitan tanpa menunggu; gerbang jam dilewati)
     *   ?rental_id=123     -> hanya proses satu rental
     *   ?no_wa=1           -> jangan kirim WhatsApp / push ke penyewa
     * Contoh: /erp/rentalcron/issue_monthly_billings?date=2026-10-01&rental_id=123&no_wa=1
     */
    public function issue_monthly_billings()
    {
        date_default_timezone_set('Asia/Jakarta');

        $req      = \Config\Services::request();
        $today    = date('Y-m-d');
        $rentalId = null;
        $notify   = true;
        $testMode = false;

        $nowTime = date('H:i');
        $qDate   = trim((string) $req->getGet('date'));
        $qRental = (int) $req->getGet('rental_id');
        $qNoWa   = (string) $req->getGet('no_wa') === '1';

        if ($qDate !== '' || $qRental > 0 || $qNoWa) {
            $usession = \Config\Services::session()->get('sup_username');
            $user     = !empty($usession['sup_user_id']) ? (new UsersModel())->find($usession['sup_user_id']) : null;
            if (!$user || !in_array($user['user_type'] ?? '', ['company', 'super_user'], true)) {
                echo "Mode uji hanya untuk admin. Silakan login dulu.";
                return;
            }
            $testMode = true;

            if ($qDate !== '') {
                $p = explode('-', $qDate);
                if (count($p) !== 3 || !checkdate((int) $p[1], (int) $p[2], (int) $p[0])) {
                    echo "Format date harus YYYY-MM-DD, contoh 2026-10-01.";
                    return;
                }
                $today   = sprintf('%04d-%02d-%02d', $p[0], $p[1], $p[2]);
                $nowTime = '23:59'; // tanggal simulasi: lewati gerbang jam
            }
            if ($qRental > 0) {
                $rentalId = $qRental;
            }
            if ($qNoWa) {
                $notify = false;
            }
        }

        $model   = new \App\Models\RentalBillingModel();
        $service = new \App\Libraries\RentalBillingService();

        $cfg = \App\Libraries\RentalBillingConfig::get();
        echo "<h3>Tagihan Bulanan Sewa</h3>";
        echo "<p>Jadwal terbit: tanggal <b>{$cfg['billing_day']}</b> pukul <b>{$cfg['billing_time']}</b> WIB (sekarang $today $nowTime).</p>";
        if ($testMode) {
            echo "<p><b>MODE UJI</b> — tanggal dianggap <b>$today</b>"
                . ($rentalId ? ", hanya rental #$rentalId" : '')
                . ($notify ? '' : ', tanpa kirim WA/push') . ".</p>";
        }

        $rows = $model->getDueToIssue($today, $rentalId, $nowTime);
        if (empty($rows)) {
            echo "Tidak ada tagihan yang perlu diterbitkan saat ini.\n";
            return;
        }

        echo "Memproses " . count($rows) . " tagihan...<br><br>";

        $issued = 0;
        foreach ($rows as $row) {
            // $row berisi kolom tagihan (b.*) + data rental (renter_id, invoice_number, whatsapp, nama_*)
            $res   = $service->issue($row, $row, $notify);
            $label = '#' . ($row['invoice_number'] ?? $row['rental_id']) . ' bulan ke ' . $row['period_no'] . '/' . $row['period_total'];
            if (!empty($res['ok'])) {
                $issued++;
                $wa = !$notify ? 'WA dilewati (mode uji)' : ($res['wa_sent'] ? 'WA terkirim' : 'WA tidak terkirim');
                echo "✅ $label — $wa" . ($res['payment_url'] ? '' : ' (link Flip gagal)') . "<br>";
            } else {
                echo "⚠️ $label — " . esc($res['message'] ?? 'gagal') . "<br>";
            }
        }

        echo "<br><b>Selesai.</b> Tagihan terbit: $issued\n";
    }

    /**
     * URL: domain.com/erp/rentalcron/send_review_requests
     * Task: kirim link kuesioner via WhatsApp ke penyewa yang laptopnya sudah dikembalikan, lalu kirim
     * SATU pengingat bila belum diisi setelah N hari (diatur di menu Kelola Pertanyaan).
     * Jadwalkan tiap 15–60 menit. Aman dipanggil berulang.
     * Hanya rental yang dikembalikan SETELAH cron ini pertama kali berjalan yang dikirimi (tidak membanjiri data lama).
     */
    public function send_review_requests()
    {
        date_default_timezone_set('Asia/Jakarta');
        \App\Libraries\ReviewSetup::ensure();

        echo "<h3>Kuesioner Pelanggan</h3>";
        if (\App\Libraries\ReviewSetup::get('auto_send') !== '1') {
            echo "Pengiriman otomatis dinonaktifkan (menu Kelola Pertanyaan).\n";
            return;
        }

        $liveSince = \App\Libraries\ReviewSetup::get('live_since');
        if ($liveSince === '') {
            $liveSince = date('Y-m-d H:i:s');
            \App\Libraries\ReviewSetup::set('live_since', $liveSince);
            echo "Cron pertama: pengiriman dimulai untuk rental yang dikembalikan setelah <b>$liveSince</b>.<br>";
        }

        $db  = \Config\Database::connect();
        $svc = new \App\Libraries\ReviewRequestService();

        // 1. Rental yang baru dikembalikan & belum punya permintaan / review
        $rows = $db->table('ci_rentals r')
            ->select('r.*')
            ->join('ci_rental_review_requests q', 'q.rental_id = r.rental_id', 'left')
            ->join('rental_reviews rv', 'rv.rental_id = r.rental_id', 'left')
            ->whereIn('r.status', \App\Libraries\ReviewSetup::RETURNED_STATUSES)
            ->where('r.updated_at >=', $liveSince)
            ->where('q.request_id IS NULL', null, false)
            ->where('rv.id IS NULL', null, false)
            ->orderBy('r.rental_id', 'ASC')->limit(50)
            ->get()->getResultArray();

        $sent = 0;
        foreach ($rows as $rental) {
            $req = $svc->ensureRequest((int) $rental['rental_id']);
            $ok  = $svc->send($req, $rental, false);
            echo ($ok ? '✅' : '⚠️') . ' #' . esc($rental['invoice_number']) . ($ok ? ' link terkirim' : ' WA gagal / nomor kosong (link tetap dibuat)') . '<br>';
            $sent += $ok ? 1 : 0;
        }

        // 2. Pengingat (sekali) untuk yang belum mengisi
        $days = max(1, (int) \App\Libraries\ReviewSetup::get('reminder_days', '2'));
        $due  = $db->table('ci_rental_review_requests q')
            ->select('q.*')
            ->where('q.sent_at IS NOT NULL', null, false)
            ->where('q.reminder_at IS NULL', null, false)
            ->where('q.review_id IS NULL', null, false)
            ->where('q.sent_at <=', date('Y-m-d H:i:s', strtotime("-$days days")))
            ->limit(50)->get()->getResultArray();

        $reminded = 0;
        foreach ($due as $req) {
            $rental = (new \App\Models\RentalModel())->find($req['rental_id']);
            if (!$rental || $db->table('rental_reviews')->where('rental_id', $req['rental_id'])->countAllResults() > 0) {
                continue;
            }
            $ok = $svc->send($req, $rental, true);
            echo ($ok ? '🔔' : '⚠️') . ' pengingat #' . esc($rental['invoice_number']) . '<br>';
            $reminded += $ok ? 1 : 0;
        }

        echo "<br><b>Selesai.</b> Link terkirim: $sent, pengingat: $reminded\n";
    }

    /**
     * URL: domain.com/erp/rentalcron/outbox?cron=1&k=<kunci>
     * Task: penguras antrean tindak lanjut WhatsApp — menjalankan perintah
     * `wa:outbox` (`App\Commands\WaOutboxDrain`) yang sudah punya batas percobaan,
     * jeda makin panjang, dan pemutus arus. Rute HANYA sebagai pemicu berjadwal,
     * supaya antrean `ci_wa_outbox` tidak menumpuk tanpa ada yang menguras.
     *
     * Kenapa pakai kunci rahasia, bukan cukup `?cron=1` (pola lama): rute ini
     * MENYEBABKAN pengiriman WhatsApp nyata ke pelanggan. `?cron=1` cuma penanda,
     * siapa pun yang menebak alamatnya bisa memicunya. Kuncinya disimpan di
     * berkas `.env` server (`outboxcron.kunci=...`) — tidak ada di kode, tidak
     * ikut Git, dan TIDAK PERNAH dicetak di jawaban.
     *
     * Selama kunci di server masih kosong, rute ini menjawab 503 dan tidak
     * menjalankan apa pun (pintu tertutup, bukan terbuka).
     *
     * Param tambahan:
     *   &limit=20    -> jumlah baris per jalan (bawaan setelan: 10, paling banyak 50)
     *   &kering=1    -> mode laporan: `--dry-run`, tidak mengirim apa pun
     *   &laporan=1   -> ringkasan antrean saja (`--laporan`), tidak mengirim apa pun
     */
    public function outbox()
    {
        date_default_timezone_set('Asia/Jakarta');

        $req     = \Config\Services::request();
        $setelan = new \Config\OutboxCron();
        $kunci   = trim((string) $setelan->kunci);
        $diminta = (string) $req->getGet('k');

        // Kunci belum dipasang di server -> TUTUP. Jangan pernah "terbuka tanpa kunci".
        if ($kunci === '') {
            return $this->teks(503, "Pemicu penguras antrean belum disiapkan di server (kunci kosong).\n");
        }
        // Bandingkan dengan waktu tetap; kunci tidak pernah ikut tercetak.
        if ($diminta === '' || ! hash_equals($kunci, $diminta)) {
            usleep(300000);   // perlambat percobaan menebak
            return $this->teks(403, "Ditolak.\n");
        }

        $limit = (int) $req->getGet('limit');
        if ($limit < 1 || $limit > 50) {
            $limit = (int) $setelan->limit;
        }
        if ($limit < 1 || $limit > 50) {
            $limit = 10;
        }

        $kering  = (string) $req->getGet('kering') === '1';
        $laporan = (string) $req->getGet('laporan') === '1';

        $sebelum = \App\Libraries\WaOutbox::ringkas();
        $awal    = $sebelum === [] ? '(tidak terbaca)' : json_encode($sebelum);

        // Inti penguras yang SAMA dengan `php spark wa:outbox`, dipanggil langsung.
        //
        // JANGAN diganti memakai pendaftar perintah CodeIgniter
        // (`service('commands')->run('wa:outbox', ...)`). Kejadian nyata 15 Okt 2026
        // (HTTP 500 berulang, jejaknya di writable/logs): pada CodeIgniter 4.1.3,
        // `Commands::discoverCommands()` ikut menyertakan
        // `system/Commands/Server/rewrite.php`; di luar CLI berkas itu menjalankan
        // `require_once $_SERVER['DOCUMENT_ROOT'] . 'index.php'`. Dokument root
        // hosting ini berisi **WordPress**, jadi `wp-includes/link-template.php`
        // terpanggil dan `site_url()` WP bentrok dengan helper CI4 milik HRIS ->
        // "Cannot redeclare site_url()" -> HTTP 500. Memanggil inti penguras
        // langsung tidak menyentuh mesin CLI sama sekali.
        $baris = [];
        $hasil = \App\Commands\WaOutboxDrain::kuras(
            $limit,
            $kering,
            $laporan,
            static function (string $teks, string $warna = '') use (&$baris): void {
                $baris[] = $teks;
            }
        );
        $keluaran = implode("\n", $baris);

        $judul   = 'Pemicu penguras antrean WA — ' . date('Y-m-d H:i:s') . " WIB (limit=$limit)\n"
            . 'Antrean sebelum: ' . $awal . "\n\n";
        $ringkas = 'Hasil: ' . json_encode([
            'terkirim'       => $hasil['terkirim'],
            'gagal'          => $hasil['gagal'],
            'ditahan'        => $hasil['ditahan'],
            'gagal_permanen' => $hasil['gagal_permanen'],
            'alasan'         => $hasil['alasan'],
        ]) . "\n";

        if ($hasil['alasan'] === 'tanpa database') {
            // Tanpa basis data penguras tidak bisa berbuat apa pun. Diberi 500 supaya
            // cron bisa menandai kegagalan; sebabnya ada di badan jawaban (bukan
            // halaman 500 kosong tanpa penjelasan).
            return $this->teks(500, $judul . "Penguras antrean GAGAL dijalankan.\n" . $ringkas . "\n" . $keluaran . "\n");
        }

        return $this->teks(200, $judul . $keluaran . "\n" . $ringkas);
    }

    /** Balas teks biasa (tanpa HTML) — dipakai pemicu berjadwal. */
    private function teks(int $kode, string $isi)
    {
        return $this->response
            ->setStatusCode($kode)
            ->setContentType('text/plain; charset=utf-8')
            ->setBody($isi);
    }
}
