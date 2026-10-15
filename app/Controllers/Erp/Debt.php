<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\RentalModel;
use App\Models\DebtModel;
use App\Models\DebtInstallmentModel;

class Debt extends BaseController
{
    // ─────────────────────────────────────────────────────────────
    // Helper: auth check
    // ─────────────────────────────────────────────────────────────
    private function _auth(): array
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            redirect()->to(site_url('erp/login'))->send();
            exit;
        }
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        return [$usession, $user_info];
    }

    // ─────────────────────────────────────────────────────────────
    // GET  /erp/rentals/debt/{rental_id}
    // Tab hutang untuk modal/tab di rental_detail
    // ─────────────────────────────────────────────────────────────
    public function index(int $rentalId)
    {
        [$usession, $user_info] = $this->_auth();

        $DebtModel        = new DebtModel();
        $InstallmentModel = new DebtInstallmentModel();
        $RentalModel      = new RentalModel();

        // Update status terlambat setiap kali halaman dibuka
        $InstallmentModel->updateOverdue();

        $rental       = $RentalModel->find($rentalId);
        $debt         = $DebtModel->getByRental($rentalId);
        $installments = $debt ? $InstallmentModel->getByDebt($debt['debt_id']) : [];

        $data = [
            'rental'       => $rental,
            'debt'         => $debt,
            'installments' => $installments,
            'csrf_hash'    => csrf_hash(),
        ];

        return $this->response->setJSON($data);
    }

    // ─────────────────────────────────────────────────────────────
    // POST /erp/rentals/debt/store
    // Tambah hutang baru + generate jadwal cicilan
    // ─────────────────────────────────────────────────────────────
    public function store()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $post = $this->request->getPost();

            if (($post['type'] ?? '') !== 'add_debt') {
                $Return['error'] = 'Request tidak valid.';
                return $this->response->setJSON($Return);
            }

            $rentalId      = (int)($post['rental_id']         ?? 0);
            $sewaAmount    = (float)str_replace(['.', ','], ['', '.'], $post['total_amount']      ?? 0);
            $gantiRugi     = (float)str_replace(['.', ','], ['', '.'], $post['ganti_rugi']         ?? 0);
            $totalAmount   = $sewaAmount + $gantiRugi;
            $cicilanPerBln = (float)str_replace(['.', ','], ['', '.'], $post['cicilan_per_bulan'] ?? 0);
            $dayOfMonth    = (int)($post['day_of_month']       ?? 1);
            $reason        = trim($post['reason']              ?? 'kabur');
            $keterangan    = trim($post['keterangan']          ?? '');
            $mulaiDate     = $post['mulai_date']               ?? date('Y-m-d');

            if ($rentalId <= 0 || $totalAmount <= 0 || $cicilanPerBln <= 0) {
                $Return['error'] = 'Isi nominal hutang (Sewa / Ganti Rugi Laptop) dan cicilan per bulan dengan benar.';
                return $this->response->setJSON($Return);
            }

            // Hitung otomatis jumlah bulan dari cicilan per bulan
            $jumlahBulan = (int)ceil($totalAmount / $cicilanPerBln);

            if ($jumlahBulan <= 0) {
                $Return['error'] = 'Cicilan per bulan terlalu besar dari total hutang.';
                return $this->response->setJSON($Return);
            }

            $DebtModel = new DebtModel();
            $DebtModel->_ensureGantiRugiColumn();

            // Cek sudah ada hutang untuk rental ini?
            $existing = $DebtModel->getByRental($rentalId);
            if ($existing) {
                $Return['error'] = 'Rental ini sudah memiliki data hutang. Hapus dulu jika ingin membuat baru.';
                return $this->response->setJSON($Return);
            }

            $company_id = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

            $debtId = $DebtModel->insert([
                'rental_id'    => $rentalId,
                'company_id'   => $company_id,
                'total_amount' => $totalAmount,
                'ganti_rugi'   => $gantiRugi,
                'paid_amount'  => 0,
                'reason'       => $reason,
                'keterangan'   => $keterangan,
                'status'       => 'aktif',
                'created_by'   => $usession['sup_user_id'],
                'created_at'   => date('Y-m-d H:i:s'),
            ]);


            if (!$debtId) {
                $Return['error'] = 'Gagal menyimpan data hutang.';
                return $this->response->setJSON($Return);
            }

            // Generate jadwal cicilan otomatis berdasarkan cicilan per bulan
            $InstallmentModel = new DebtInstallmentModel();
            $InstallmentModel->generateSchedule($debtId, $totalAmount, $jumlahBulan, $mulaiDate, $dayOfMonth, $cicilanPerBln);

            // Hitung cicilan terakhir (selisih)
            $sisaAkhir   = $totalAmount - ($cicilanPerBln * ($jumlahBulan - 1));
            $selisihInfo = '';
            if (abs($sisaAkhir - $cicilanPerBln) > 0.01) {
                $selisihInfo = ' (cicilan terakhir Rp ' . number_format($sisaAkhir, 0, ',', '.') . ')';
            }

            $Return['result']    = 'Data hutang berhasil disimpan. ' . $jumlahBulan . ' cicilan @ Rp '
                . number_format($cicilanPerBln, 0, ',', '.') . '/bulan telah dibuat' . $selisihInfo . '.';
            $Return['csrf_hash'] = csrf_hash();

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    // ─────────────────────────────────────────────────────────────
    // POST /erp/rentals/debt/pay
    // Bayar cicilan — bisa lunas penuh atau sebagian
    // Jika sebagian: sisa otomatis jadi cicilan baru bulan depan
    // ─────────────────────────────────────────────────────────────
    public function pay()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $post          = $this->request->getPost();
            $installmentId = (int)($post['installment_id'] ?? 0);
            $bayarAmount   = (float)str_replace(['.', ','], ['', '.'], $post['bayar_amount'] ?? 0);
            $catatan       = trim($post['catatan'] ?? '');
            $paidDate      = trim($post['paid_date'] ?? '');

            if ($installmentId <= 0 || $bayarAmount <= 0) {
                $Return['error'] = 'Isi nominal pembayaran dengan benar.';
                return $this->response->setJSON($Return);
            }

            // Handle file upload bukti bayar
            $proofFile = null;
            $file = $this->request->getFile('payment_proof');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $newName  = 'proof_' . time() . '_' . $file->getRandomName();
                $uploadTo = FCPATH . 'uploads/debt_proofs/';
                if (!is_dir($uploadTo)) mkdir($uploadTo, 0775, true);
                $file->move($uploadTo, $newName);
                $proofFile = $newName;
            }

            $InstallmentModel = new DebtInstallmentModel();
            $result = $InstallmentModel->processPayment(
                $installmentId,
                $bayarAmount,
                $usession['sup_user_id'],
                $catatan,
                $proofFile,
                $paidDate
            );

            if (isset($result['error'])) {
                $Return['error'] = $result['error'];
                return $this->response->setJSON($Return);
            }

            // Sync paid_amount di tabel debt induk
            $installment = $InstallmentModel->find($installmentId);
            $DebtModel   = new DebtModel();
            $DebtModel->syncPaidAmount($installment['debt_id']);

            if ($result['status'] === 'lunas') {
                $Return['result'] = 'Cicilan berhasil dilunasi. Terima kasih!';
            } else {
                $sisa = number_format($result['sisa'], 0, ',', '.');
                $Return['result'] = 'Pembayaran Rp ' . number_format($bayarAmount, 0, ',', '.') . ' tercatat. '
                    . 'Sisa Rp ' . $sisa . ' otomatis dijadwalkan ke cicilan berikutnya.';
            }

            $Return['payment_status'] = $result['status'];
            $Return['sisa']           = $result['sisa'];
            $Return['csrf_hash']      = csrf_hash();

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    // ─────────────────────────────────────────────────────────────
    // POST /erp/rentals/debt/delete
    // Hapus seluruh data hutang + cicilan (hanya company)
    // ─────────────────────────────────────────────────────────────
    public function delete()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            if ($user_info['user_type'] !== 'company') {
                $Return['error'] = 'Hanya company yang bisa menghapus data hutang.';
                return $this->response->setJSON($Return);
            }

            $debtId    = (int)($this->request->getPost('debt_id') ?? 0);
            $DebtModel = new DebtModel();
            $debt      = $DebtModel->find($debtId);

            if (!$debt) {
                $Return['error'] = 'Data hutang tidak ditemukan.';
                return $this->response->setJSON($Return);
            }

            $db = \Config\Database::connect();
            $db->table('ci_debt_installments')->where('debt_id', $debtId)->delete();
            $DebtModel->delete($debtId);

            $Return['result']    = 'Data hutang berhasil dihapus.';
            $Return['csrf_hash'] = csrf_hash();

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    // ─────────────────────────────────────────────────────────────
    // POST /erp/rentals/debt/edit_installment
    // Edit nominal & due_date cicilan yang belum lunas
    // ─────────────────────────────────────────────────────────────
    public function editInstallment()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $installmentId = (int)($this->request->getPost('installment_id') ?? 0);
            $amount        = (float)str_replace(['.', ','], ['', '.'], $this->request->getPost('amount') ?? 0);
            $dueDate       = trim($this->request->getPost('due_date')          ?? '');
            $paidDate      = $this->request->getPost('paid_date');

            if ($paidDate === '') {
                $paidDate = null;
            }

            if ($installmentId <= 0 || $amount <= 0 || empty($dueDate)) {
                $Return['error'] = 'Isi semua field dengan benar.';
                return $this->response->setJSON($Return);
            }

            $InstallmentModel = new DebtInstallmentModel();
            $installment      = $InstallmentModel->find($installmentId);

            if (!$installment) {
                $Return['error'] = 'Cicilan tidak ditemukan.';
                return $this->response->setJSON($Return);
            }

            // Hitung selisih perubahan nominal untuk update remaining
            $selisih     = $amount - (float)$installment['amount'];
            $newRemaining = max(0, (float)$installment['remaining_amount'] + $selisih);

            $InstallmentModel->update($installmentId, [
                'amount'           => $amount,
                'remaining_amount' => $newRemaining,
                'due_date'         => $dueDate,
                'paid_date'        => $paidDate,
            ]);

            // Jika nominal berubah, update juga total_amount di tabel debt
            if ($selisih != 0) {
                $DebtModel = new DebtModel();
                $debt      = $DebtModel->find($installment['debt_id']);
                if ($debt) {
                    $newTotal = max(0, (float)$debt['total_amount'] + $selisih);
                    $DebtModel->update($installment['debt_id'], [
                        'total_amount' => $newTotal,
                        'updated_at'   => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            $Return['result']    = 'Cicilan #' . $installment['installment_no'] . ' berhasil diperbarui.';
            $Return['csrf_hash'] = csrf_hash();

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    // ─────────────────────────────────────────────────────────────
    // POST /erp/rentals/debt/add_installment
    // Tambah 1 cicilan manual ke hutang yang sudah ada
    // ─────────────────────────────────────────────────────────────
    public function addInstallment()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $debtId  = (int)($this->request->getPost('debt_id')  ?? 0);
            $amount  = (float)str_replace(['.', ','], ['', '.'], $this->request->getPost('amount') ?? 0);
            $dueDate = trim($this->request->getPost('due_date')  ?? '');

            if ($debtId <= 0 || $amount <= 0 || empty($dueDate)) {
                $Return['error'] = 'Isi semua field dengan benar.';
                return $this->response->setJSON($Return);
            }

            $InstallmentModel = new DebtInstallmentModel();

            // Cari nomor urut terakhir
            $db      = \Config\Database::connect();
            $lastNo  = $db->table('ci_debt_installments')
                          ->where('debt_id', $debtId)
                          ->selectMax('installment_no')
                          ->get()->getRow()->installment_no ?? 0;

            $InstallmentModel->insert([
                'debt_id'        => $debtId,
                'installment_no' => $lastNo + 1,
                'amount'         => $amount,
                'due_date'       => $dueDate,
                'status'         => 'belum',
                'created_at'     => date('Y-m-d H:i:s'),
            ]);

            // Update total_amount di tabel debt
            $DebtModel  = new DebtModel();
            $debt       = $DebtModel->find($debtId);
            if ($debt) {
                $newTotal = (float)$debt['total_amount'] + $amount;
                $DebtModel->update($debtId, ['total_amount' => $newTotal, 'updated_at' => date('Y-m-d H:i:s')]);
            }

            $Return['result']    = 'Cicilan manual berhasil ditambahkan.';
            $Return['csrf_hash'] = csrf_hash();

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    // ─────────────────────────────────────────────────────────────
    // POST /erp/rentals/debt/delete_installment
    // Hapus satu cicilan + kurangi total_amount di debt induk
    // ─────────────────────────────────────────────────────────────
    public function deleteInstallment()
    {
        $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
        [$usession, $user_info] = $this->_auth();

        try {
            $installmentId = (int)($this->request->getPost('installment_id') ?? 0);
            if ($installmentId <= 0) {
                $Return['error'] = 'ID cicilan tidak valid.';
                return $this->response->setJSON($Return);
            }

            $InstallmentModel = new DebtInstallmentModel();
            $installment      = $InstallmentModel->find($installmentId);

            if (!$installment) {
                $Return['error'] = 'Cicilan tidak ditemukan.';
                return $this->response->setJSON($Return);
            }

            if ($installment['status'] === 'lunas') {
                $Return['error'] = 'Cicilan yang sudah lunas tidak bisa dihapus.';
                return $this->response->setJSON($Return);
            }

            $debtId  = $installment['debt_id'];
            $amount  = (float)$installment['amount'];

            // Hapus cicilan
            $InstallmentModel->delete($installmentId);

            // Kurangi total_amount di debt induk
            $db = \Config\Database::connect();
            $db->table('ci_rental_debts')
               ->where('debt_id', $debtId)
               ->set('total_amount', "GREATEST(0, total_amount - {$amount})", false)
               ->update();

            // Sync paid_amount
            $DebtModel = new DebtModel();
            $DebtModel->syncPaidAmount($debtId);

            $Return['result']    = 'Cicilan #' . $installment['installment_no'] . ' berhasil dihapus.';
            $Return['csrf_hash'] = csrf_hash();

        } catch (\Throwable $e) {
            $Return['error'] = 'Server error: ' . $e->getMessage();
        }

        return $this->response->setJSON($Return);
    }

    // ─────────────────────────────────────────────────────────────
    // GET  /erp/rentals/debt/kwitansi/{installment_id}
    // Tampilkan kwitansi pembayaran cicilan hutang
    // ─────────────────────────────────────────────────────────────
    public function kwitansiCicilan(int $installmentId)
    {
        [$usession, $user_info] = $this->_auth();

        $db               = \Config\Database::connect();
        $InstallmentModel = new DebtInstallmentModel();
        $DebtModel        = new DebtModel();
        $RentalModel      = new RentalModel();
        $UsersModel       = new UsersModel();

        $installment = $InstallmentModel->find($installmentId);
        if (!$installment) {
            return redirect()->back()->with('error', 'Cicilan tidak ditemukan.');
        }

        $debt   = $DebtModel->find($installment['debt_id']);
        $rental = $RentalModel->find($debt['rental_id'] ?? 0);
        $renter = $UsersModel->where('user_id', $rental['renter_id'] ?? 0)->first();

        // Hitung total cicilan hutang
        $allInstallments = $InstallmentModel->getByDebt($installment['debt_id']);
        $totalCicilan    = count($allInstallments);

        return view('erp/debt/kwitansi_cicilan', [
            'installment'  => $installment,
            'debt'         => $debt,
            'rental'       => $rental,
            'renter'       => $renter,
            'totalCicilan' => $totalCicilan,
            'is_pdf'       => false,
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // GET  /erp/rentals/debt/download-kwitansi/{installment_id}
    // Download PDF kwitansi pembayaran cicilan hutang
    // ─────────────────────────────────────────────────────────────
    public function downloadKwitansiCicilan(int $installmentId)
    {
        require_once ROOTPATH . 'vendor/autoload.php';
        [$usession, $user_info] = $this->_auth();

        $db               = \Config\Database::connect();
        $InstallmentModel = new DebtInstallmentModel();
        $DebtModel        = new DebtModel();
        $RentalModel      = new RentalModel();
        $UsersModel       = new UsersModel();

        $installment = $InstallmentModel->find($installmentId);
        if (!$installment) {
            return redirect()->back()->with('error', 'Cicilan tidak ditemukan.');
        }

        $debt   = $DebtModel->find($installment['debt_id']);
        $rental = $RentalModel->find($debt['rental_id'] ?? 0);
        $renter = $UsersModel->where('user_id', $rental['renter_id'] ?? 0)->first();
        $allInstallments = $InstallmentModel->getByDebt($installment['debt_id']);
        $totalCicilan    = count($allInstallments);

        $data = [
            'installment'  => $installment,
            'debt'         => $debt,
            'rental'       => $rental,
            'renter'       => $renter,
            'totalCicilan' => $totalCicilan,
            'is_pdf'       => true,
        ];

        $html = view('erp/debt/kwitansi_cicilan', $data);

        $mpdf = new \Mpdf\Mpdf([
            'tempDir'       => WRITEPATH . 'cache',
            'margin_left'   => 0,
            'margin_right'  => 0,
            'margin_top'    => 0,
            'margin_bottom' => 0,
            'format'        => 'A5',
        ]);
        $mpdf->SetTitle('Kwitansi Cicilan #' . $installment['installment_no'] . ' - ' . ($rental['invoice_number'] ?? $installmentId));
        $mpdf->WriteHTML($html);

        $filename = 'Kwitansi-Cicilan-' . $installment['installment_no'] . '-' . ($rental['invoice_number'] ?? $installmentId) . '.pdf';
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($mpdf->Output('', 'S'));
    }

    // ─────────────────────────────────────────────────────────────
    // GET  /erp/debt/due-today
    // API untuk notifikasi dashboard: cicilan jatuh tempo hari ini
    // ─────────────────────────────────────────────────────────────
    public function dueToday()
    {
        [$usession, $user_info] = $this->_auth();

        $InstallmentModel = new DebtInstallmentModel();
        $InstallmentModel->updateOverdue();

        $list = $InstallmentModel->getDueTodayWithRental();

        return $this->response->setJSON([
            'count' => count($list),
            'data'  => $list,
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // GET  /erp/rentals/debt/surat/{rental_id}
    // Tampilkan Surat Perjanjian Pengakuan Hutang & Pembayaran Cicilan
    // ─────────────────────────────────────────────────────────────
    public function printSuratHutang(int $rentalId)
    {
        [$usession, $user_info] = $this->_auth();

        $DebtModel   = new DebtModel();
        $RentalModel = new RentalModel();
        $UsersModel  = new UsersModel();

        $rental = $RentalModel->find($rentalId);
        if (!$rental) {
            return redirect()->back()->with('error', 'Rental tidak ditemukan.');
        }

        $debt = $DebtModel->getByRental($rentalId);
        if (!$debt) {
            return redirect()->back()->with('error', 'Data hutang belum dibuat untuk rental ini.');
        }

        $renter = !empty($rental['renter_id']) ? $UsersModel->find($rental['renter_id']) : null;

        return view('erp/debt/surat_hutang_print', [
            'rental' => $rental,
            'debt'   => $debt,
            'renter' => $renter,
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // HELPER: WhatsApp Config dari bot/bot_config.json
    // ─────────────────────────────────────────────────────────────
    private static function _getWaConfig(): array
    {
        $botConfigPath = FCPATH . '../../bot/bot_config.json';
        $defaults = ['provider' => 'wablas', 'token' => '', 'url' => 'https://sby.wablas.com/api/send-message'];
        if (!file_exists($botConfigPath)) return $defaults;

        $cfg      = json_decode(file_get_contents($botConfigPath), true) ?? [];
        $provider = $cfg['wa_provider'] ?? 'wablas';

        if ($provider === 'fonnte') {
            return ['provider' => 'fonnte', 'token' => $cfg['fonnte_token'] ?? '', 'url' => 'https://api.fonnte.com/send'];
        }
        if ($provider === 'whatsapp_cloud') {
            return ['provider' => 'whatsapp_cloud', 'token' => $cfg['wa_cloud_token'] ?? '',
                    'url' => 'https://graph.facebook.com/v17.0/' . ($cfg['wa_phone_number_id'] ?? '') . '/messages'];
        }
        return ['provider' => 'wablas', 'token' => $cfg['wablas_token'] ?? '',
                'url' => rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/') . '/api/send-message'];
    }

    private static function _normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62' . $phone;
        }
        return $phone;
    }

    private static function _sendWa(array $wa, string $phone, string $pesan, string $key, string $nama, bool $force = false): bool
    {
        if (empty($wa['token']) || empty($phone)) {
            return false;
        }

        $db = \Config\Database::connect();

        // Cek log agar tidak double kirim hari ini (jika bukan force manual)
        if (!$force) {
            $cek = $db->query(
                "SELECT id FROM ci_broadcast_log
                 WHERE broadcast_key = ? AND phone = ? AND status = 'success'
                   AND DATE(sent_at) = CURDATE()
                 LIMIT 1",
                [$key, $phone]
            )->getRowArray();

            if ($cek) return true;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $wa['url'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['phone' => $phone, 'message' => $pesan]),
            CURLOPT_HTTPHEADER     => ["Authorization: " . $wa['token']],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ]);
        $response = curl_exec($curl);
        $err      = curl_error($curl);
        curl_close($curl);

        $is_success = !$err;
        if ($is_success && !empty($response)) {
            $res_arr = json_decode($response, true);
            if ($res_arr !== null) {
                if (isset($res_arr['status']) && $res_arr['status'] === false) {
                    $is_success = false;
                }
                if (isset($res_arr['error'])) {
                    $is_success = false;
                }
            }
        }

        try {
            $db->query(
                "INSERT INTO ci_broadcast_log (broadcast_key, phone, nama, status, response) VALUES (?,?,?,?,?)",
                [$key, $phone, $nama, $is_success ? 'success' : 'failed', $err ?: $response]
            );
        } catch (\Throwable $e) {}

        if ($is_success) {
            try {
                $db->query(
                    "INSERT INTO bot_wa_history (phone, role, content) VALUES (?, 'assistant', ?)",
                    [$phone, $pesan]
                );
            } catch (\Throwable $e) {}
            return true;
        }
        return false;
    }

    // ─────────────────────────────────────────────────────────────
    // POST /erp/rentals/debt/broadcast-h1
    // Kirim broadcast pengingat H-1 ke seluruh debitur yang jatuh tempo besok
    // ─────────────────────────────────────────────────────────────
    public function broadcastH1Reminders()
    {
        // Permintaan diambil lewat service (Services::request()), BUKAN lewat
        // $this->request: $this->request hanya diisi initController() saat ada
        // permintaan web, jadi mengambilnya lewat service membuat method ini tetap
        // benar walau dipanggil tanpa initController().
        $req    = \Config\Services::request();
        $isCron = (string) $req->getGet('cron') === '1';
        $kering = (string) $req->getGet('kering') === '1';

        // Jika bukan cron, cek login
        if (!$isCron && !\Config\Services::session()->has('sup_username')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $targetDate = (string) ($req->getPost('target_date') ?: $req->getGet('target_date'));

        $hasil = self::broadcastH1RemindersCore($isCron, $targetDate, [], $kering);

        // Mode cron: baris teks sudah dicetak oleh inti; jangan balas JSON.
        if ($isCron) {
            return;
        }
        if (!$hasil['success']) {
            return $this->response->setJSON(['success' => false, 'message' => $hasil['message']]);
        }

        return $this->response->setJSON([
            'success'     => true,
            'sent_count'  => $hasil['sent_count'],
            'total_found' => $hasil['total_found'],
            'target_date' => $hasil['target_date'],
            'details'     => $hasil['details'],
            'message'     => $hasil['message'],
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // Inti pengingat hutang H-1 — BEBAS permintaan web & sesi.
    //
    // Satu inti, dua pintu (pola sama dengan App\Commands\WaOutboxDrain::kuras()):
    //   - HTTP : POST/GET /erp/debt/broadcast-h1          -> broadcastH1Reminders()
    //   - cron : GET      /erp/rentalcron/remind_debt_h1  -> RentalCron::remind_debt_h1()
    //
    // Sebab inti ini ada: dulu RentalCron::remind_debt_h1() membuat `new Debt()`
    // lalu memanggil broadcastH1Reminders(), yang menyentuh $this->request->getGet();
    // $this->request bernilai null di luar konteks web (initController() tak pernah
    // jalan), sehingga cron gagal TERUS ("Call to a member function getGet() on
    // null", 60x dalam satu jam, 15 Okt 2026) dan pengingat H-1 tak pernah terkirim.
    // Inti yang tidak menyentuh permintaan membuat jalur cron aman dari mana saja.
    //
    // @param bool          $isCron     true = cetak baris teks untuk log cron
    // @param string        $targetDate Y-m-d; kosong = besok
    // @param array         $wa         paksa konfigurasi WA (token/url) — untuk uji;
    //                                  kosong = baca dari bot/bot_config.json
    // @param bool          $kering     true = mode kering: hitung & susun saja, TIDAK kirim
    // @param callable|null $cetak      fn(string $baris) untuk baris teks cron; null = echo
    //
    // @return array{success:bool,sent_count:int,total_found:int,target_date:string,details:array,message:string}
    // ─────────────────────────────────────────────────────────────
    public static function broadcastH1RemindersCore(
        bool $isCron = false,
        string $targetDate = '',
        array $wa = [],
        bool $kering = false,
        ?callable $cetak = null
    ): array {
        $tulis = $cetak ?? static function (string $baris): void {
            echo $baris . "\n";
        };

        date_default_timezone_set('Asia/Jakarta');
        $InstallmentModel = new DebtInstallmentModel();
        $InstallmentModel->updateOverdue();

        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        if ($targetDate === '') {
            $targetDate = $tomorrow;
        }

        $installments = $InstallmentModel->getDueByDateWithRental($targetDate);
        if (empty($installments)) {
            $msg = 'Tidak ada cicilan hutang yang jatuh tempo pada ' . date('d/m/Y', strtotime($targetDate)) . '.';
            if ($isCron) {
                $tulis("[CRON] Pengingat Hutang H-1 (" . date('Y-m-d H:i:s') . ")");
                $tulis("Hasil: " . $msg);
            }
            return [
                'success'     => true,
                'sent_count'  => 0,
                'total_found' => 0,
                'target_date' => $targetDate,
                'details'     => [],
                'message'     => $msg,
            ];
        }

        $wa = $wa !== [] ? $wa : self::_getWaConfig();
        if (empty($wa['token'])) {
            $msg = 'Konfigurasi token WhatsApp / Wablas tidak ditemukan.';
            if ($isCron) {
                $tulis("[CRON] Error: " . $msg);
            }
            return [
                'success'     => false,
                'sent_count'  => 0,
                'total_found' => count($installments),
                'target_date' => $targetDate,
                'details'     => [],
                'message'     => $msg,
            ];
        }

        $sentCount = 0;
        $details = [];

        foreach ($installments as $ins) {
            $phone = self::_normalizePhone($ins['whatsapp'] ?? '');
            $nama  = !empty($ins['nama_pribadi']) ? $ins['nama_pribadi'] : (!empty($ins['nama_perusahaan']) ? $ins['nama_perusahaan'] : 'Pelanggan');
            $inv   = $ins['invoice_number'] ?? '-';
            $instNo = $ins['installment_no'];
            $nominal = (float)($ins['remaining_amount'] > 0 ? $ins['remaining_amount'] : $ins['amount']);
            $sisaHutang = max(0, (float)($ins['debt_total'] ?? 0) - (float)($ins['debt_paid'] ?? 0));
            $tglJatuhTempo = date('d F Y', strtotime($ins['due_date']));

            if (!$phone) {
                $details[] = ['nama' => $nama, 'status' => 'skipped', 'reason' => 'Nomor WhatsApp tidak valid'];
                continue;
            }

            $pesan = "Halo Kak *{$nama}*,\n\n"
                   . "Kami dari *Istana Komputer* ingin menginformasikan bahwa jadwal cicilan hutang rental Anda akan jatuh tempo *BESOK* ({$tglJatuhTempo}).\n\n"
                   . "📋 *Rincian Tagihan Cicilan:*\n"
                   . "• No. Invoice: *#{$inv}*\n"
                   . "• Cicilan Ke: *#{$instNo}*\n"
                   . "• Nominal Cicilan: *Rp " . number_format($nominal, 0, ',', '.') . "*\n"
                   . "• Sisa Total Hutang: *Rp " . number_format($sisaHutang, 0, ',', '.') . "*\n"
                   . "• Tanggal Jatuh Tempo: *{$tglJatuhTempo}*\n\n"
                   . "Mohon dapat melakukan pembayaran sebelum atau pada tanggal jatuh tempo.\n"
                   . "Jika sudah melakukan pembayaran, silakan kirimkan foto/bukti transfer ke chat ini untuk konfirmasi.\n\n"
                   . "Terima kasih banyak atas kerja samanya 🙏\n"
                   . "*Istana Komputer*";

            $key = "debt_remind_h1_{$ins['installment_id']}";

            // Mode kering: susun & hitung saja, TIDAK menyentuh gateway WA.
            $ok = $kering ? true : self::_sendWa($wa, $phone, $pesan, $key, $nama);

            if ($ok) {
                $sentCount++;
                $details[] = ['nama' => $nama, 'phone' => $phone, 'status' => $kering ? 'dry_run_would_send' : 'success', 'amount' => $nominal];
            } else {
                $details[] = ['nama' => $nama, 'phone' => $phone, 'status' => 'failed_or_already_sent'];
            }
        }

        if ($isCron) {
            $tulis("[CRON] Pengingat Hutang H-1 Selesai (" . date('Y-m-d H:i:s') . ")");
            $tulis("Target Tanggal: {$targetDate}");
            $tulis("Ditemukan: " . count($installments) . " debitur");
            $tulis("Berhasil Terkirim: {$sentCount} pesan WhatsApp" . ($kering ? ' (mode kering)' : ''));
            foreach ($details as $det) {
                $tulis("- {$det['nama']}: {$det['status']}");
            }
        }

        return [
            'success'     => true,
            'sent_count'  => $sentCount,
            'total_found' => count($installments),
            'target_date' => $targetDate,
            'details'     => $details,
            'message'     => "Berhasil memproses pengingat hutang. Terkirim: {$sentCount} dari " . count($installments) . " debitur.",
        ];
    }

    // ─────────────────────────────────────────────────────────────
    // POST /erp/rentals/debt/send-reminder-single
    // Kirim pengingat manual untuk satu cicilan tertentu
    // ─────────────────────────────────────────────────────────────
    public function sendSingleReminder()
    {
        [$usession, $user_info] = $this->_auth();

        $installmentId = (int)$this->request->getPost('installment_id');
        if ($installmentId <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'ID Cicilan tidak valid.']);
        }

        $db = \Config\Database::connect();
        $ins = $db->table('ci_debt_installments i')
            ->select('i.*, d.rental_id, d.total_amount as debt_total, d.paid_amount as debt_paid, r.invoice_number, r.nama_pribadi, r.nama_perusahaan, r.whatsapp')
            ->join('ci_rental_debts d', 'd.debt_id = i.debt_id', 'inner')
            ->join('ci_rentals r', 'r.rental_id = d.rental_id', 'inner')
            ->where('i.installment_id', $installmentId)
            ->get()->getRowArray();

        if (!$ins) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data cicilan tidak ditemukan.']);
        }

        $phone = self::_normalizePhone($ins['whatsapp'] ?? '');
        if (!$phone) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nomor WhatsApp penyewa tidak tersedia.']);
        }

        $wa = self::_getWaConfig();
        if (empty($wa['token'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Konfigurasi token WhatsApp belum diatur.']);
        }

        $nama   = !empty($ins['nama_pribadi']) ? $ins['nama_pribadi'] : (!empty($ins['nama_perusahaan']) ? $ins['nama_perusahaan'] : 'Pelanggan');
        $inv    = $ins['invoice_number'] ?? '-';
        $instNo = $ins['installment_no'];
        $nominal = (float)($ins['remaining_amount'] > 0 ? $ins['remaining_amount'] : $ins['amount']);
        $sisaHutang = max(0, (float)($ins['debt_total'] ?? 0) - (float)($ins['debt_paid'] ?? 0));
        $tglJatuhTempo = date('d F Y', strtotime($ins['due_date']));

        $pesan = "Halo Kak *{$nama}*,\n\n"
               . "Kami dari *Istana Komputer* ingin mengonfirmasi jadwal cicilan hutang rental Anda:\n\n"
               . "📋 *Rincian Tagihan Cicilan:*\n"
               . "• No. Invoice: *#{$inv}*\n"
               . "• Cicilan Ke: *#{$instNo}*\n"
               . "• Nominal Tagihan: *Rp " . number_format($nominal, 0, ',', '.') . "*\n"
               . "• Sisa Total Hutang: *Rp " . number_format($sisaHutang, 0, ',', '.') . "*\n"
               . "• Tanggal Jatuh Tempo: *{$tglJatuhTempo}*\n\n"
               . "Mohon dapat melakukan pembayaran sebelum atau pada tanggal jatuh tempo.\n"
               . "Jika sudah melakukan transfer, silakan kirimkan bukti pembayaran ke nomor ini.\n\n"
               . "Terima kasih atas kerja samanya 🙏\n"
               . "*Istana Komputer*";

        $key = "debt_remind_manual_{$installmentId}_" . date('Ymd');
        $ok  = self::_sendWa($wa, $phone, $pesan, $key, $nama, true); // force send

        if ($ok) {
            return $this->response->setJSON([
                'success' => true,
                'message' => "Pesan pengingat cicilan berhasil dikirim ke WhatsApp {$nama} ({$phone})."
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => "Gagal mengirim pesan WhatsApp. Silakan cek koneksi gateway Wablas."
            ]);
        }
    }
}

