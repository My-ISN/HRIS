<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use PDO;
use Throwable;

/**
 * SundayOvertime — absensi hari MINGGU otomatis masuk sebagai lembur.
 *
 * Aturan owner (Ridwan, 13 Nov 2026): setiap karyawan yang tap sidik jari
 * di hari Minggu otomatis dibuatkan satu baris pengajuan lembur di
 * `ci_timesheet_request` (reason "lembur", tarif per hari, is_approved=1)
 * supaya tidak perlu diajukan manual satu per satu. Payroll hanya menghitung
 * lembur dengan is_approved=1 (lihat Payroll.php), jadi baris ini otomatis
 * ikut ke uang lembur.
 *
 * Pintu masuk:
 *   GET /erp/rentalcron/sunday_overtime?cron=1     <- pemicu berjadwal (live)
 *   GET /erp/rentalcron/sunday_overtime?mode=dry   <- uji, tidak menulis DB
 *   GET ...?dari=2026-11-01&sampai=2026-11-30      <- batasi rentang tanggal
 *   GET ...?tarif=80000&approve=1                  <- tarif per hari & status ACC
 *
 * Sifatnya IDEMPOTEN: satu karyawan + satu tanggal hanya dibuat sekali,
 * berapa kali pun cron dijalankan.
 */
class SundayOvertime extends BaseController
{
    /** Tarif lembur per hari (Rp) bila tidak dikirim lewat parameter. */
    private const TARIF_DEFAULT = 80000;

    private const REASON = 'lembur';

    public function run()
    {
        $isCron = (string) ($this->request->getGet('cron') ?? '') === '1';

        if (!$isCron) {
            $session = \Config\Services::session();
            if (!$session->has('sup_username')) {
                return $this->response->setStatusCode(401)
                    ->setJSON(['success' => false, 'message' => 'Unauthorized']);
            }
        }

        $mode = strtolower((string) ($this->request->getGet('mode') ?? ''));
        $mode = $mode !== '' ? $mode : ($isCron ? 'live' : 'dry');

        $dari   = $this->tanggalValid((string) ($this->request->getGet('dari') ?? '')) ?: date('Y-m-01');
        $sampai = $this->tanggalValid((string) ($this->request->getGet('sampai') ?? '')) ?: date('Y-m-d');

        $tarif   = (int) ($this->request->getGet('tarif') ?? self::TARIF_DEFAULT);
        if ($tarif <= 0) {
            $tarif = self::TARIF_DEFAULT;
        }
        // approve=1 -> langsung dihitung payroll (bawaan); 0 -> masuk sebagai menunggu ACC.
        $approve = (string) ($this->request->getGet('approve') ?? '1') === '0' ? 0 : 1;

        $pdo = $this->pdo();
        if (!$pdo) {
            return $this->balas($isCron, ['success' => false, 'message' => 'Koneksi database tidak tersedia.']);
        }

        try {
            $sql = "SELECT t.employee_id, t.company_id, t.attendance_date, t.clock_in, t.clock_out,
                           t.attendance_status, u.first_name, u.last_name
                    FROM ci_timesheet t
                    INNER JOIN ci_erp_users u ON u.user_id = t.employee_id
                    WHERE DAYOFWEEK(t.attendance_date) = 1
                      AND t.attendance_date BETWEEN :dari AND :sampai
                      AND t.clock_in IS NOT NULL AND t.clock_in <> ''
                      AND t.clock_out IS NOT NULL AND t.clock_out <> ''
                      AND (t.attendance_status IS NULL
                           OR LOWER(t.attendance_status) NOT IN ('absent', 'on leave', 'leave'))
                    ORDER BY t.attendance_date ASC, t.employee_id ASC";
            $st = $pdo->prepare($sql);
            $st->execute([':dari' => $dari, ':sampai' => $sampai]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);

            $cek = $pdo->prepare("SELECT COUNT(*) FROM ci_timesheet_request
                                  WHERE staff_id = :staff AND request_date = :tgl");
            $ins = $pdo->prepare("INSERT INTO ci_timesheet_request
                    (company_id, staff_id, request_date, request_month, clock_in, clock_out,
                     total_hours, overtime_amount, request_reason, is_approved, created_at)
                    VALUES (:company_id, :staff_id, :request_date, :request_month, :clock_in, :clock_out,
                            :total_hours, :overtime_amount, :request_reason, :is_approved, :created_at)");
        } catch (Throwable $e) {
            log_message('error', '[sunday_overtime] query gagal: ' . $e->getMessage());
            return $this->balas($isCron, ['success' => false, 'message' => 'Query gagal: ' . $e->getMessage()]);
        }

        $dibuat  = [];
        $dilewati = [];
        $gagal   = [];

        foreach ($rows as $r) {
            $staff = (int) $r['employee_id'];
            $tgl   = (string) $r['attendance_date'];
            $nama  = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
            $label = ($nama !== '' ? $nama : 'user#' . $staff) . ' @ ' . $tgl;

            $in  = strtotime((string) $r['clock_in']);
            $out = strtotime((string) $r['clock_out']);
            if ($in === false || $out === false || $out <= $in) {
                $dilewati[] = $label . ' (jam masuk/keluar tidak wajar)';
                continue;
            }

            $menit      = (int) round(($out - $in) / 60);
            $totalJam   = sprintf('%d:%02d', intdiv($menit, 60), $menit % 60);

            try {
                $cek->execute([':staff' => $staff, ':tgl' => $tgl]);
                if ((int) $cek->fetchColumn() > 0) {
                    $dilewati[] = $label . ' (sudah ada pengajuan lembur)';
                    continue;
                }

                if ($mode !== 'live') {
                    $dibuat[] = $label . ' [' . $totalJam . ', Rp' . number_format($tarif, 0, ',', '.') . '] (uji)';
                    continue;
                }

                $ins->execute([
                    ':company_id'      => (int) ($r['company_id'] ?? 2),
                    ':staff_id'        => $staff,
                    ':request_date'    => $tgl,
                    ':request_month'   => date('Y-m', strtotime($tgl)),
                    ':clock_in'        => date('Y-m-d H:i:s', $in),
                    ':clock_out'       => date('Y-m-d H:i:s', $out),
                    ':total_hours'     => $totalJam,
                    ':overtime_amount' => $tarif,
                    ':request_reason'  => self::REASON,
                    ':is_approved'     => $approve,
                    ':created_at'      => date('d-m-Y h:i:s'),
                ]);
                $dibuat[] = $label . ' [' . $totalJam . ', Rp' . number_format($tarif, 0, ',', '.') . ']';
            } catch (Throwable $e) {
                log_message('error', '[sunday_overtime] insert gagal ' . $label . ': ' . $e->getMessage());
                $gagal[] = $label . ' (' . $e->getMessage() . ')';
            }
        }

        return $this->balas($isCron, [
            'success'    => true,
            'mode'       => $mode,
            'dari'       => $dari,
            'sampai'     => $sampai,
            'tarif'      => $tarif,
            'approve'    => $approve,
            'dibuat'     => $dibuat,
            'dilewati'   => $dilewati,
            'gagal'      => $gagal,
            'jumlah_absensi_minggu' => count($rows),
        ]);
    }

    /** Tanggal Y-m-d yang valid, selain itu string kosong. */
    private function tanggalValid(string $s): string
    {
        $s = trim($s);
        if ($s === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            return '';
        }
        [$y, $m, $d] = array_map('intval', explode('-', $s));
        return checkdate($m, $d, $y) ? $s : '';
    }

    /** PDO dari konfigurasi database CodeIgniter (kredensial tidak pernah dicetak). */
    private function pdo(): ?PDO
    {
        try {
            $cfg = config('Database')->default;
            return new PDO(
                'mysql:host=' . $cfg['hostname'] . ';port=' . ($cfg['port'] ?? 3306)
                . ';dbname=' . $cfg['database'] . ';charset=utf8mb4',
                $cfg['username'],
                $cfg['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch (Throwable $e) {
            log_message('error', '[sunday_overtime] koneksi database gagal: ' . $e->getMessage());
            return null;
        }
    }

    /** Jawaban: teks polos untuk cron, JSON untuk pemakaian manual. */
    private function balas(bool $isCron, array $ringkas)
    {
        if (!$isCron) {
            return $this->response->setJSON($ringkas);
        }

        $baris   = [];
        $baris[] = '[CRON] Lembur Minggu — ' . date('Y-m-d H:i:s');
        if (!empty($ringkas['message'])) {
            $baris[] = 'GAGAL: ' . $ringkas['message'];
            return $this->response->setHeader('Content-Type', 'text/plain; charset=utf-8')
                ->setBody(implode("\n", $baris) . "\n");
        }
        $baris[] = 'Rentang: ' . $ringkas['dari'] . ' s/d ' . $ringkas['sampai']
            . ' | mode: ' . $ringkas['mode']
            . ' | tarif: Rp' . number_format((int) $ringkas['tarif'], 0, ',', '.')
            . ' | approve: ' . $ringkas['approve'];
        $baris[] = 'Absensi Minggu ditemukan: ' . $ringkas['jumlah_absensi_minggu']
            . ' | dibuat: ' . count($ringkas['dibuat'])
            . ' | dilewati: ' . count($ringkas['dilewati'])
            . ' | gagal: ' . count($ringkas['gagal']);
        foreach ($ringkas['dibuat'] as $x)   { $baris[] = '  + ' . $x; }
        foreach ($ringkas['dilewati'] as $x) { $baris[] = '  = LEWAT ' . $x; }
        foreach ($ringkas['gagal'] as $x)    { $baris[] = '  ! GAGAL ' . $x; }

        return $this->response->setHeader('Content-Type', 'text/plain; charset=utf-8')
            ->setBody(implode("\n", $baris) . "\n");
    }
}
