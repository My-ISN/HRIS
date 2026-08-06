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
}

