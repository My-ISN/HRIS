<?php

namespace App\Libraries;

use PDO;
use Throwable;

// Dipakai juga dari CLI (tools/) & uji tanpa framework: pastikan kelas pesan ada.
require_once __DIR__ . '/SewaHabisH1Pesan.php';

/**
 * SewaHabisH1Reminder — pengingat "masa sewa berakhir H-1" (modul BARU).
 *
 * TIDAK mengubah modul broadcast/jatuh tempo yang sudah jalan (Broadcast.php,
 * Debt.php). Modul ini berdiri sendiri supaya pengiriman nyata hanya aktif
 * setelah Owner menyalakan flag-nya.
 *
 * Sumber data : ci_rentals (sewa), ci_broadcast_config (setelan+template),
 *               ci_broadcast_log (anti-dobel), bot_wa_pending (opsi balas cepat).
 * Tanggal selesai: tanggal_jemput bila sudah terisi (tanggal unit dijemput),
 *               kalau belum -> invoice_due_date (kolom yang dipakai bot & UI:
 *               invoice_date + lama_sewa). Opsi hitung ulang dari
 *               tanggal_kirim + lama_sewa tersedia lewat flag
 *               `pakai_tanggal_kirim` (default MATI, menunggu ACC Owner).
 *
 * PENTING: kelas ini murni PDO + string. Tidak memanggil WAHA/Wablas/Fonnte.
 * Pengiriman nyata dilakukan lewat callback yang disuntikkan pemanggil
 * (controller) sehingga mode uji tidak pernah bisa mengirim pesan.
 */
class SewaHabisH1Reminder
{
    /** Kunci baris setelan di ci_broadcast_config */
    public const KEY = 'sewa_habis_h1';

    /** Nama broadcast untuk kolom broadcast_name */
    public const NAMA = 'Pengingat Sewa Berakhir H-1';

    /** Opsi balas cepat yang disiapkan untuk ditangkap bot (belum diuji) */
    public const OPSI_BALAS = [
        '1' => 'perpanjang',
        '2' => 'jemput',
    ];

    /** Status sewa yang TIDAK boleh diingatkan */
    public const STATUS_TERLARANG = ['completed', 'cancelled', 'masalah'];

    /** Template bawaan modul (dimiliki SewaHabisH1Pesan). */
    public const TEMPLATE_BAWAAN = SewaHabisH1Pesan::TEMPLATE_BAWAAN;

    private ?PDO $pdo;
    private array $cfg;

    public function __construct(?PDO $pdo = null, array $cfg = [])
    {
        $this->pdo = $pdo;
        $this->cfg = array_merge(self::defaultConfig(), $cfg);
    }

    // ═══════════════════════════════════════════════════════════════
    //  SETELAN + FLAG (pengiriman nyata baru aktif kalau dinyalakan)
    // ═══════════════════════════════════════════════════════════════

    /**
     * Nilai bawaan flag. Semua jalur pengiriman nyata MATI sampai Owner
     * menyalakannya: `enabled` = 0 dan `dry_run` = 1.
     */
    public static function defaultConfig(): array
    {
        return [
            'enabled'              => false,   // saklar induk pengiriman nyata (WAJIB 1 untuk benar-benar kirim)
            'dry_run'              => true,    // mode uji: hanya daftar + pesan, tanpa WAHA
            'jam_mulai'            => '07:00', // batas jam kirim wajar (hindari tengah malam)
            'jam_selesai'          => '20:00',
            'maks_kirim_per_run'   => 25,      // pembatas laju: jangan borongan sampai kena throttle
            'jeda_detik'           => 8,       // jeda antar pesan (detik)
            'jeda_jitter_detik'    => 3,       // variasi jeda supaya tidak seperti robot spam
            'wajib_disetujui'      => false,   // kalau 1: hanya status_approve = disetujui
            'pakai_tanggal_kirim'  => false,   // kalau 1: tanggal selesai = tanggal_kirim + lama_sewa
            'lewati_pelanggan_masalah' => true,
            'simpan_opsi_balasan'  => true,    // tulis opsi balas 1/2 ke bot_wa_pending (untuk bot)
            'tulis_riwayat_bot'    => true,    // catat pesan terkirim ke bot_wa_history
            'coba_ulang_gagal'     => false,   // kalau 1: percobaan gagal hari ini boleh dicoba lagi
            'hari_sebelum'         => 1,       // H-1
        ];
    }

    public function config(): array
    {
        return $this->cfg;
    }

    public function setConfig(array $patch): void
    {
        $this->cfg = array_merge($this->cfg, $patch);
    }

    /**
     * Baca baris setelan dari ci_broadcast_config (tanpa menulis apa pun).
     * Return: ['ada' => bool, 'is_active' => int, 'template' => string,
     *          'jam_kirim' => string, 'cfg' => array]
     */
    public function muatSetelan(): array
    {
        $hasil = [
            'ada'       => false,
            'is_active' => 0,
            'template'  => self::TEMPLATE_BAWAAN,
            'jam_kirim' => '08:00',
            'cfg'       => self::defaultConfig(),
        ];
        if (!$this->pdo) return $hasil;

        try {
            $st = $this->pdo->prepare(
                "SELECT is_active, template, jam_kirim, extra_config FROM ci_broadcast_config
                 WHERE broadcast_key = ? LIMIT 1"
            );
            $st->execute([self::KEY]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return $hasil;
        }
        if (!$row) return $hasil;

        $extra = [];
        if (!empty($row['extra_config'])) {
            $decoded = json_decode((string) $row['extra_config'], true);
            if (is_array($decoded)) $extra = $decoded;
        }

        $hasil['ada']       = true;
        $hasil['is_active'] = (int) $row['is_active'];
        $hasil['template']  = !empty($row['template']) ? (string) $row['template'] : self::TEMPLATE_BAWAAN;
        $hasil['jam_kirim'] = (string) ($row['jam_kirim'] ?? '08:00');
        $hasil['cfg']       = array_merge(self::defaultConfig(), $extra);
        $this->cfg          = $hasil['cfg'];

        return $hasil;
    }

    /** Setelan bawaan template untuk kolom ci_broadcast_config.template */
    public function templateAktif(array $setelan): string
    {
        return !empty($setelan['template']) ? (string) $setelan['template'] : self::TEMPLATE_BAWAAN;
    }

    /**
     * Siapkan baris setelan kalau belum ada — is_active = 0 (MATI) dan
     * dry_run = 1, jadi tidak ada pengiriman nyata sampai Owner menyalakan.
     */
    public function pastikanSetelan(int $companyId = 1): int
    {
        if (!$this->pdo) return 0;
        $setelan = $this->muatSetelan();
        if ($setelan['ada']) return 0;

        $st = $this->pdo->prepare(
            "INSERT INTO ci_broadcast_config
             (company_id, broadcast_key, broadcast_name, is_active, template, jam_kirim, penerima_type, extra_config)
             VALUES (?,?,?,0,?,?,?,?)"
        );
        $st->execute([
            $companyId, self::KEY, self::NAMA, self::TEMPLATE_BAWAAN, '08:00', 'customer',
            json_encode(self::defaultConfig(), JSON_UNESCAPED_UNICODE),
        ]);
        return 1;
    }

    /** Simpan flag (dari halaman admin). Hanya menyentuh baris key modul ini. */
    public function simpanSetelan(array $patch, ?string $template = null): bool
    {
        if (!$this->pdo) return false;
        $setelan = $this->muatSetelan();
        if (!$setelan['ada']) $this->pastikanSetelan();

        $updatedAt = date('Y-m-d H:i:s');
        if ($template !== null) {
            $st = $this->pdo->prepare(
                "UPDATE ci_broadcast_config SET template = ?, updated_at = ? WHERE broadcast_key = ?"
            );
            $st->execute([$template, $updatedAt, self::KEY]);
        }
        $st = $this->pdo->prepare(
            "UPDATE ci_broadcast_config SET extra_config = ?, updated_at = ? WHERE broadcast_key = ?"
        );
        return $st->execute([json_encode($this->cfg, JSON_UNESCAPED_UNICODE), $updatedAt, self::KEY]);
    }

    // ═══════════════════════════════════════════════════════════════
    //  NOMOR WHATSAPP
    // ═══════════════════════════════════════════════════════════════

    public function normalisasiNomor(?string $raw): string
    {
        $no = preg_replace('/\D/', '', (string) $raw);
        if ($no === '') return '';
        if (str_starts_with($no, '62')) return $no;
        return '62' . ltrim($no, '0');
    }

    /**
     * Nomor dianggap valid hanya kalau setelah normalisasi berbentuk
     * 62 + 8xxxxxxxxx (nomor seluler Indonesia). Data nyata di ci_rentals
     * memuat nomor dummy seperti '+62' / '2345...' yang harus dilewati.
     */
    public function nomorValid(?string $raw): bool
    {
        $no = $this->normalisasiNomor($raw);
        if (!preg_match('/^628\d{7,12}$/', $no)) return false;
        if (preg_match('/^6280{6,}/', $no)) return false; // 62800000... = nomor uji/dummy
        return true;
    }

    /** 9 digit terakhir (bagian unik pelanggan) untuk membandingkan nomor antar baris */
    public function ekorNomor(?string $raw): string
    {
        $no = $this->normalisasiNomor($raw);
        return strlen($no) >= 9 ? substr($no, -9) : $no;
    }

    // ═══════════════════════════════════════════════════════════════
    //  TANGGAL SELESAI + PESERTA
    // ═══════════════════════════════════════════════════════════════

    /**
     * Tanggal masa sewa berakhir untuk satu baris ci_rentals.
     * Urutan: (opsional) tanggal_kirim + lama_sewa  ->  tanggal_jemput  ->  invoice_due_date.
     */
    public function tanggalSelesai(array $row): ?string
    {
        if (!empty($this->cfg['pakai_tanggal_kirim'])
            && !empty($row['tanggal_kirim']) && (int) ($row['lama_sewa'] ?? 0) > 0) {
            $hitung = date('Y-m-d', strtotime((string) $row['tanggal_kirim'] . ' +' . (int) $row['lama_sewa'] . ' days'));
            $dasar  = $row['invoice_due_date'] ?? null;
            return ($dasar && $dasar > $hitung) ? $dasar : $hitung;
        }
        foreach (['tanggal_jemput', 'invoice_due_date'] as $kolom) {
            $tgl = trim((string) ($row[$kolom] ?? ''));
            if ($tgl !== '' && $tgl !== '0000-00-00') return substr($tgl, 0, 10);
        }
        return null;
    }

    /**
     * Semua sewa yang masa sewanya berakhir pada $targetDate.
     * Query sempit (hanya kandidat), penyaringan detail ada di saring().
     */
    public function calon(string $targetDate): array
    {
        if (!$this->pdo) return [];
        $sql = "SELECT r.rental_id, r.invoice_number, r.jenis_sewa, r.nama_pribadi, r.nama_perusahaan,
                       r.nama_penanggung_jawab, r.jabatan, r.whatsapp, r.total_laptop, r.lama_sewa,
                       r.tanggal_kirim, r.tanggal_jemput, r.invoice_date, r.invoice_due_date,
                       r.status, r.status_approve, r.payment_status, r.status_deposit, r.created_at
                FROM ci_rentals r
                WHERE COALESCE(r.status, '') NOT IN ('completed', 'cancelled', 'masalah')
                  AND COALESCE(r.jenis_sewa, '') <> 'sale'
                  AND COALESCE(r.invoice_number, '') <> ''
                  AND (DATE(r.tanggal_jemput) = ?
                       OR DATE(r.invoice_due_date) = ?
                       OR DATE(DATE_ADD(r.tanggal_kirim, INTERVAL r.lama_sewa DAY)) = ?)
                ORDER BY r.rental_id ASC";
        $st = $this->pdo->prepare($sql);
        $st->execute([$targetDate, $targetDate, $targetDate]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** Ambil satu sewa untuk pratinjau (mode uji manual per rental_id). */
    public function satuSewa(int $rentalId): ?array
    {
        if (!$this->pdo) return null;
        $st = $this->pdo->prepare(
            "SELECT rental_id, invoice_number, jenis_sewa, nama_pribadi, nama_perusahaan,
                    nama_penanggung_jawab, jabatan, whatsapp, total_laptop, lama_sewa,
                    tanggal_kirim, tanggal_jemput, invoice_date, invoice_due_date,
                    status, status_approve, payment_status, status_deposit, created_at
             FROM ci_rentals WHERE rental_id = ? LIMIT 1"
        );
        $st->execute([$rentalId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Sudah ada pengajuan sewa/perpanjangan yang lebih baru untuk nomor yang sama? */
    public function sudahMintaPerpanjang(array $row): bool
    {
        if (!$this->pdo) return false;
        $ekor = $this->ekorNomor($row['whatsapp'] ?? '');
        if ($ekor === '' || strlen($ekor) < 9) return false;

        $st = $this->pdo->prepare(
            "SELECT rental_id, invoice_number FROM ci_rentals
             WHERE rental_id <> ?
               AND created_at >= ?
               AND COALESCE(status, '') <> 'cancelled'
               AND REPLACE(REPLACE(REPLACE(COALESCE(whatsapp,''), '+', ''), '-', ''), ' ', '') LIKE ?
             LIMIT 1"
        );
        $st->execute([(int) $row['rental_id'], $row['created_at'] ?? '1000-01-01 00:00:00', '%' . $ekor]);
        return (bool) $st->fetch(PDO::FETCH_ASSOC);
    }

    /** Pelanggan (nomor ini) sedang bermasalah pada sewa mana pun? */
    public function pelangganMasalah(array $row): bool
    {
        if (!$this->pdo) return false;
        $ekor = $this->ekorNomor($row['whatsapp'] ?? '');
        if (strlen($ekor) < 9) return false;
        $st = $this->pdo->prepare(
            "SELECT rental_id FROM ci_rentals
             WHERE status = 'masalah'
               AND REPLACE(REPLACE(REPLACE(COALESCE(whatsapp,''), '+', ''), '-', ''), ' ', '') LIKE ?
             LIMIT 1"
        );
        $st->execute(['%' . $ekor]);
        return (bool) $st->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Aturan lewati. Return ['boleh' => bool, 'alasan' => string].
     * Alasan dibedakan supaya laporan mode uji bisa menjelaskan kenapa dilewati.
     */
    public function saring(array $row): array
    {
        $status = strtolower(trim((string) ($row['status'] ?? '')));
        if (in_array($status, self::STATUS_TERLARANG, true)) {
            return ['boleh' => false, 'alasan' => "status sewa '{$status}' (selesai/batal/masalah)"];
        }
        if (!empty($this->cfg['wajib_disetujui'])
            && strtolower(trim((string) ($row['status_approve'] ?? ''))) !== 'disetujui') {
            return ['boleh' => false, 'alasan' => "status_approve '{$row['status_approve']}' (flag wajib_disetujui menyala)"];
        }
        if (!$this->nomorValid($row['whatsapp'] ?? '')) {
            return ['boleh' => false, 'alasan' => 'nomor WhatsApp tidak valid / kosong'];
        }
        if (!empty($this->cfg['lewati_pelanggan_masalah'])) {
            if (strtolower(trim((string) ($row['status'] ?? ''))) === 'masalah' || $this->pelangganMasalah($row)) {
                return ['boleh' => false, 'alasan' => 'pelanggan berstatus masalah'];
            }
        }
        if ($this->sudahMintaPerpanjang($row)) {
            return ['boleh' => false, 'alasan' => 'sudah ada permintaan perpanjangan/sewa baru untuk nomor ini'];
        }
        return ['boleh' => true, 'alasan' => ''];
    }

    // ═══════════════════════════════════════════════════════════════
    //  ANTI-DOBEL (ci_broadcast_log)
    // ═══════════════════════════════════════════════════════════════

    /** Satu sewa satu tanggal satu baris: broadcast_key memuat rental_id. */
    public function kunci(PDO|array $rowOrId): string
    {
        $id = is_array($rowOrId) ? (int) ($rowOrId['rental_id'] ?? 0) : (int) $rowOrId;
        return self::KEY . ':sewa_' . $id;
    }

    /**
     * Sudah ada PERCOBAAN kirim untuk sewa ini pada tanggal itu?
     * Dipakai sebagai anti-dobel: satu baris per sewa per tanggal, jadi
     * percobaan kedua di hari yang sama tidak dikirim ulang.
     *
     * Catatan penting (hasil pemeriksaan database nyata):
     *  1. kolom `status` di ci_broadcast_log adalah enum('success','failed') —
     *     tidak boleh diisi 'pending'/'skip' (nilainya jadi kosong di MariaDB),
     *     jadi penanda "sedang dikirim" ditulis di kolom `response` (awalan PENDING);
     *  2. tanggal pembanding memakai CURDATE() (jam database, sama seperti
     *     penulisan sent_at) mengikuti pola Debt.php. Jam database server
     *     (UTC) berbeda 7 jam dari WIB, jadi jam kirim wajar sebaiknya tetap
     *     >= 07:00 WIB supaya satu jalur kirim tidak terbelah dua tanggal.
     */
    public function sudahDicobaHariIni(array $row, bool $suksesSaja = false): bool
    {
        if (!$this->pdo) return false;
        $sql = "SELECT id FROM ci_broadcast_log
                WHERE broadcast_key = ? AND phone = ? AND DATE(sent_at) = CURDATE()";
        if ($suksesSaja) {
            $sql .= " AND status = 'success'";
        } elseif (!empty($this->cfg['coba_ulang_gagal'])) {
            $sql .= " AND (status = 'success' OR response LIKE 'PENDING%')";
        }
        $st = $this->pdo->prepare($sql . " LIMIT 1");
        $st->execute([$this->kunci($row), $this->normalisasiNomor($row['whatsapp'] ?? '')]);
        return (bool) $st->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Tulis penanda "sedang dikirim" SEBELUM menembak penyedia WA, supaya
     * proses yang mati di tengah jalan tidak mengirim dobel pada hari yang sama.
     * Return id baris log (0 kalau gagal menulis).
     */
    public function mulaiKirim(array $row): int
    {
        if (!$this->pdo) return 0;
        try {
            $st = $this->pdo->prepare(
                "INSERT INTO ci_broadcast_log (broadcast_key, phone, nama, status, response, sent_at)
                 VALUES (?,?,?,?,?, NOW())"
            );
            $st->execute([
                $this->kunci($row),
                $this->normalisasiNomor($row['whatsapp'] ?? ''),
                $this->namaUntukLog($row),
                'failed',
                'PENDING dikirim ' . date('Y-m-d H:i:s'),
            ]);
            return (int) $this->pdo->lastInsertId();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /** Tutup baris log: sukses atau gagal, beserta respons penyedia WA. */
    public function akhiriKirim(int $id, bool $sukses, string $respons = ''): bool
    {
        if (!$this->pdo || $id <= 0) return false;
        try {
            $st = $this->pdo->prepare("UPDATE ci_broadcast_log SET status = ?, response = ? WHERE id = ?");
            return $st->execute([$sukses ? 'success' : 'failed', mb_substr($respons, 0, 500), $id]);
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Catat hasil kirim sekali jalan (untuk laporan/uji manual tanpa penyedia WA).
     */
    public function catat(array $row, bool $sukses, string $respons = ''): int
    {
        $id = $this->mulaiKirim($row);
        if ($id > 0) $this->akhiriKirim($id, $sukses, $respons);
        return $id;
    }

    /** Tulis pesan yang sudah terkirim ke riwayat bot, agar bot tahu konteks. */
    public function tulisRiwayatBot(string $phone, string $pesan): bool
    {
        if (!$this->pdo || $phone === '' || empty($this->cfg['tulis_riwayat_bot'])) return false;
        try {
            $st = $this->pdo->prepare(
                "INSERT INTO bot_wa_history (phone, role, content) VALUES (?, 'assistant', ?)"
            );
            return $st->execute([$phone, $pesan]);
        } catch (Throwable $e) {
            return false;
        }
    }

    /** Riwayat terakhir modul ini (untuk halaman admin / laporan). */
    public function logTerakhir(int $limit = 20): array
    {
        if (!$this->pdo) return [];
        $st = $this->pdo->prepare(
            "SELECT broadcast_key, phone, nama, status, sent_at FROM ci_broadcast_log
             WHERE broadcast_key LIKE ? ORDER BY sent_at DESC LIMIT ?"
        );
        $st->bindValue(1, self::KEY . '%');
        $st->bindValue(2, $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

}
