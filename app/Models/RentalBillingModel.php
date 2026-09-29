<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Jadwal tagihan bulanan untuk sewa multi-bulan (tabel ci_rental_billings).
 *
 * Aturan:
 *  - Sewa >1 bulan dipecah jadi N tagihan (1 per bulan).
 *  - Tagihan #1 terbit saat sewa dibuat (jatuh tempo = tanggal mulai sewa) dan membawa ongkir + biaya admin.
 *  - Tagihan #2..N terbit otomatis (cron) pada tanggal & jam yang diatur di menu "Pengaturan Tagihan"
 *    (default tanggal 1 pukul 08:00); jatuh tempo pada tanggal yang diatur di sana juga (default tanggal 15).
 *  - Rental lama / sewa harian TIDAK punya baris di tabel ini, jadi alur lama tidak berubah.
 *
 * status: scheduled (belum terbit) | issued (terbit, belum dibayar) | paid
 */
class RentalBillingModel extends Model
{
    // Default tanggal terbit (yang berlaku = pengaturan di RentalBillingSettings)
    public const BILLING_DAY = 1;

    // Pilihan lama sewa (bulan) yang diizinkan
    public const ALLOWED_MONTHS = [1, 2, 3, 6, 12];

    protected $table            = 'ci_rental_billings';
    protected $primaryKey       = 'billing_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'rental_id', 'period_no', 'period_total',
        'period_start', 'period_end', 'issue_date', 'due_date',
        'amount', 'status',
        'flip_bill_id', 'payment_url',
        'issued_at', 'wa_sent_at',
        'paid_at', 'paid_method', 'paid_by',
        'created_at',
    ];

    private static bool $tableChecked = false;

    /** Buat tabel bila belum ada (pola yang sama dengan _ensureGantiRugiColumn di DebtModel). */
    public function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        try {
            $this->db->query("CREATE TABLE IF NOT EXISTS ci_rental_billings (
                billing_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
                rental_id     INT UNSIGNED NOT NULL,
                period_no     TINYINT UNSIGNED NOT NULL,
                period_total  TINYINT UNSIGNED NOT NULL,
                period_start  DATE NOT NULL,
                period_end    DATE NOT NULL,
                issue_date    DATE NOT NULL,
                due_date      DATE NOT NULL,
                amount        DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                status        VARCHAR(20) NOT NULL DEFAULT 'scheduled',
                flip_bill_id  VARCHAR(100) NULL,
                payment_url   VARCHAR(500) NULL,
                issued_at     DATETIME NULL,
                wa_sent_at    DATETIME NULL,
                paid_at       DATETIME NULL,
                paid_method   VARCHAR(60) NULL,
                paid_by       INT NULL,
                created_at    DATETIME NULL,
                PRIMARY KEY (billing_id),
                UNIQUE KEY uq_rental_period (rental_id, period_no),
                KEY idx_status_issue (status, issue_date),
                KEY idx_flip (flip_bill_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (\Throwable $e) {
            log_message('error', 'RentalBillingModel::ensureTable: ' . $e->getMessage());
        }
        self::$tableChecked = true;
    }

    // ─────────────────────────────────────────────────────────────
    // Helper tanggal
    // ─────────────────────────────────────────────────────────────

    /** Tambah N bulan tanpa "meluap" ke bulan berikutnya (31 Jan + 1 bln = 28/29 Feb). */
    public static function addMonths(\DateTime $d, int $months): \DateTime
    {
        $r   = clone $d;
        $day = (int) $d->format('j');
        $r->modify('first day of this month')->modify('+' . $months . ' month');
        $r->setDate((int) $r->format('Y'), (int) $r->format('n'), min($day, (int) $r->format('t')));
        return $r;
    }

    /** Jumlah hari untuk sewa N bulan mulai $startDate (dipakai untuk harga tier per-hari). */
    public static function daysForMonths(string $startDate, int $months): int
    {
        $start = new \DateTime($startDate);
        return (int) $start->diff(self::addMonths($start, $months))->days;
    }

    /** Bagi total sewa ke N bulan (bulat, sisa masuk bulan terakhir). @return int[] */
    public static function splitAmount(int $total, int $months): array
    {
        $base  = intdiv($total, $months);
        $parts = array_fill(0, $months, $base);
        $parts[$months - 1] += $total - ($base * $months);
        return $parts;
    }

    // ─────────────────────────────────────────────────────────────
    // Generate jadwal
    // ─────────────────────────────────────────────────────────────

    /**
     * @param int    $rentalId
     * @param string $startDate  tanggal mulai sewa (Y-m-d)
     * @param int    $months     jumlah bulan (>1)
     * @param int    $rentTotal  total sewa + aksesoris seluruh periode
     * @param int    $firstExtra biaya sekali bayar (ongkir + admin) -> masuk tagihan #1
     */
    public function generateSchedule(int $rentalId, string $startDate, int $months, int $rentTotal, int $firstExtra): void
    {
        $this->ensureTable();
        if ($months < 2) {
            return;
        }
        if ($this->where('rental_id', $rentalId)->countAllResults() > 0) {
            return; // sudah pernah dibuat
        }

        $start  = new \DateTime($startDate);
        $parts  = self::splitAmount($rentTotal, $months);
        $today  = date('Y-m-d');

        for ($k = 1; $k <= $months; $k++) {
            $pStart = self::addMonths($start, $k - 1);
            $pEnd   = self::addMonths($start, $k)->modify('-1 day');

            if ($k === 1) {
                $issue = $start->format('Y-m-d');
                $due   = \App\Libraries\RentalBillingConfig::dueDateForIssue($issue);
                $amt   = $parts[0] + $firstExtra;
            } else {
                // Terbit pada tanggal yang diatur di menu "Pengaturan Tagihan" (jam diatur di sana juga)
                $issue = \App\Libraries\RentalBillingConfig::issueDateForPeriodStart($pStart);
                // Jatuh tempo pada tanggal yang diatur (mis. terbit tgl 1, jatuh tempo tgl 15)
                $due   = \App\Libraries\RentalBillingConfig::dueDateForIssue($issue);
                $amt   = $parts[$k - 1];
            }

            $this->insert([
                'rental_id'    => $rentalId,
                'period_no'    => $k,
                'period_total' => $months,
                'period_start' => $pStart->format('Y-m-d'),
                'period_end'   => $pEnd->format('Y-m-d'),
                'issue_date'   => $issue,
                'due_date'     => $due,
                'amount'       => $amt,
                'status'       => ($k === 1) ? 'issued' : 'scheduled',
                'issued_at'    => ($k === 1) ? date('Y-m-d H:i:s') : null,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Query
    // ─────────────────────────────────────────────────────────────

    public function getByRental(int $rentalId): array
    {
        $this->ensureTable();
        return $this->where('rental_id', $rentalId)->orderBy('period_no', 'ASC')->findAll();
    }

    /** Tagihan yang sedang harus dibayar (terbit & belum lunas, paling awal). */
    public function currentPayable(int $rentalId): ?array
    {
        $this->ensureTable();
        return $this->where('rental_id', $rentalId)
                    ->where('status', 'issued')
                    ->orderBy('period_no', 'ASC')
                    ->first() ?: null;
    }

    public function findByFlipBill(string $flipBillId): ?array
    {
        if ($flipBillId === '') {
            return null;
        }
        $this->ensureTable();
        return $this->where('flip_bill_id', $flipBillId)->first() ?: null;
    }

    /**
     * Tagihan bulanan yang sudah TERBIT / LUNAS untuk ditampilkan di halaman Invoice (erp/my-invoices-list).
     *
     * @param string $scope 'company' (semua invoice perusahaan) | 'client' (invoice milik satu penyewa)
     * @param int    $id    company_id atau client_id sesuai $scope
     */
    public function getInvoiceRows(string $scope, int $id): array
    {
        $this->ensureTable();
        $b = $this->db->table('ci_rental_billings b')
            ->select('b.*, r.invoice_number AS rental_invoice_number, r.renter_id, r.whatsapp, i.client_id, i.company_id')
            ->join('ci_rentals r', 'r.rental_id = b.rental_id', 'inner')
            ->join('ci_invoices i', 'i.rental_id = b.rental_id', 'left')
            ->whereIn('b.status', ['issued', 'paid']);

        if ($scope === 'client') {
            $b->groupStart()->where('i.client_id', $id)->orWhere('r.renter_id', $id)->groupEnd();
        } else {
            $b->where('i.company_id', $id);
        }

        return $b->orderBy('b.issued_at', 'DESC')->orderBy('b.period_no', 'DESC')->get()->getResultArray();
    }

    /** Tagihan terjadwal yang sudah waktunya terbit (untuk cron). */
    public function getDueToIssue(string $today, ?int $rentalId = null, ?string $nowTime = null): array
    {
        $this->ensureTable();
        $builder = $this->db->table('ci_rental_billings b')
            ->select('b.*, r.renter_id, r.invoice_number, r.whatsapp, r.nama_pribadi, r.nama_perusahaan, r.jenis_sewa, r.status AS rental_status')
            ->join('ci_rentals r', 'r.rental_id = b.rental_id', 'inner')
            ->where('b.status', 'scheduled')
            ->where('b.issue_date <=', $today)
            ->groupStart()
                ->where('r.status IS NULL')
                ->orWhereNotIn('r.status', ['cancelled', 'completed', 'pengembalian', 'selesai'])
            ->groupEnd()
            ->orderBy('b.rental_id', 'ASC')->orderBy('b.period_no', 'ASC');

        if ($rentalId) {
            $builder->where('b.rental_id', $rentalId); // mode uji: batasi ke satu rental
        }
        $rows = $builder->get()->getResultArray();

        // Gerbang jam: tagihan yang tanggal terbitnya HARI INI baru terbit setelah jam yang diatur.
        // (tanggal terbit yang sudah lewat langsung terbit / dikejar)
        if ($nowTime !== null) {
            $time = \App\Libraries\RentalBillingConfig::get()['billing_time'];
            $rows = array_values(array_filter($rows, function ($r) use ($today, $nowTime, $time) {
                return $r['issue_date'] < $today || $nowTime >= $time;
            }));
        }
        return $rows;
    }

    /** Jadwal terbit berikutnya (untuk halaman Pengaturan Tagihan). */
    public function getUpcoming(int $limit = 10): array
    {
        $this->ensureTable();
        return $this->db->table('ci_rental_billings b')
            ->select('b.*, r.invoice_number, r.nama_pribadi, r.nama_perusahaan, r.jenis_sewa')
            ->join('ci_rentals r', 'r.rental_id = b.rental_id', 'inner')
            ->where('b.status', 'scheduled')
            ->orderBy('b.issue_date', 'ASC')->orderBy('b.rental_id', 'ASC')->orderBy('b.period_no', 'ASC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    /**
     * Hitung ulang tanggal terbit/jatuh tempo semua tagihan (dipanggil saat pengaturan diubah).
     * @return int jumlah tagihan yang tanggal terbitnya berubah
     */
    public function rescheduleScheduled(): int
    {
        $this->ensureTable();
        $n = 0;
        foreach ($this->where('status', 'scheduled')->findAll() as $r) {
            $issue = \App\Libraries\RentalBillingConfig::issueDateForPeriodStart(new \DateTime($r['period_start']));
            $due   = \App\Libraries\RentalBillingConfig::dueDateForIssue($issue);
            if ($issue !== $r['issue_date'] || $due !== $r['due_date']) {
                $this->update((int) $r['billing_id'], ['issue_date' => $issue, 'due_date' => $due]);
                $n++;
            }
        }
        foreach ($this->where('status', 'issued')->findAll() as $r) {
            $due = \App\Libraries\RentalBillingConfig::dueDateForIssue($r['issue_date']);
            if ($due !== $r['due_date']) {
                $this->update((int) $r['billing_id'], ['due_date' => $due]);
                // Sinkronkan juga ke ci_invoices jika tagihan ini aktif
                $this->db->table('ci_invoices')->where('rental_id', $r['rental_id'])->where('status', 0)->update(['invoice_due_date' => $due]);
                $n++;
            }
        }
        return $n;
    }

    // ─────────────────────────────────────────────────────────────
    // Pembayaran
    // ─────────────────────────────────────────────────────────────

    /**
     * Tandai satu tagihan lunas + sinkron status rental / invoice induk.
     * - Tagihan pertama lunas  -> rental.status_pembayaran = 'sudah' (proses operasional boleh lanjut)
     * - Semua tagihan lunas    -> ci_invoices.status = 1 dan rental.payment_status = 'paid'
     *
     * @return array|null baris tagihan (setelah lunas) + flag 'all_paid'; null bila tidak ditemukan / sudah lunas
     */
    public function settle(int $billingId, string $method, ?int $paidBy = null): ?array
    {
        $this->ensureTable();
        $billing = $this->find($billingId);
        if (!$billing || $billing['status'] === 'paid') {
            return null;
        }

        $this->update($billingId, [
            'status'      => 'paid',
            'paid_at'     => date('Y-m-d H:i:s'),
            'paid_method' => $method,
            'paid_by'     => $paidBy,
        ]);

        $rentalId = (int) $billing['rental_id'];
        $db       = $this->db;

        // Rental: tagihan pertama lunas => dianggap sudah bayar (sama seperti alur bayar lama)
        $rental = $db->table('ci_rentals')->where('rental_id', $rentalId)->get()->getRowArray();
        if ($rental && ($rental['status_pembayaran'] ?? 'belum') === 'belum') {
            $db->table('ci_rentals')->where('rental_id', $rentalId)->update([
                'status_pembayaran' => 'sudah',
                'metode_pembayaran' => $method,
                'updated_at'        => date('Y-m-d H:i:s'),
            ]);
            try {
                $db->table('ci_mobile_orders')->where('rental_id', $rentalId)->update([
                    'order_status' => 'waiting',
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) {
            }
        }

        $unpaid  = $this->where('rental_id', $rentalId)->where('status !=', 'paid')->countAllResults();
        $allPaid = ($unpaid === 0);
        if ($allPaid) {
            $db->table('ci_invoices')->where('rental_id', $rentalId)->update(['status' => 1]);
            $db->table('ci_rentals')->where('rental_id', $rentalId)->update(['payment_status' => 'paid']);
        }

        $billing = $this->find($billingId);
        $billing['all_paid'] = $allPaid;
        return $billing;
    }
}
