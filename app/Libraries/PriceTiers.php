<?php

namespace App\Libraries;

/**
 * Tabel harga sewa (mas_harga) per JENIS HARGA / jenis penyewa.
 *
 * Kolom baru: mas_harga.jenis_harga  =>  'semua' (default) | 'pribadi' | 'perusahaan'
 *  - 'semua'      : berlaku untuk semua penyewa (perilaku lama; semua data lama otomatis begini)
 *  - 'pribadi'    : hanya penyewa Pribadi
 *  - 'perusahaan' : hanya penyewa Perusahaan
 *
 * Pada group + rentang hari yang sama, harga khusus (pribadi/perusahaan) MENGGANTIKAN harga 'semua'
 * untuk jenis penyewa tersebut.
 *
 * Kolom baru: mas_harga.satuan  =>  'hari' (default) | 'bulan'
 *  - 'hari'  : periode (nama_harga..nama_harga2) dalam HARI, harga = per unit PER HARI  (perilaku lama)
 *  - 'bulan' : periode dalam BULAN,               harga = per unit PER BULAN
 * Pembaca lama yang menghitung per hari HARUS memakai tarif 'hari' saja (scope() / onlyDaily() / forJenis()).
 */
class PriceTiers
{
    public const JENIS = ['semua', 'pribadi', 'perusahaan'];

    public static function normalize($value, string $default = 'semua'): string
    {
        $v = strtolower(trim((string) $value));
        return in_array($v, self::JENIS, true) ? $v : $default;
    }

    public static function normalizeSatuan($value): string
    {
        return strtolower(trim((string) $value)) === 'bulan' ? 'bulan' : 'hari';
    }

    public static function label(string $jenis): string
    {
        return ['pribadi' => 'Pribadi', 'perusahaan' => 'Perusahaan'][self::normalize($jenis)] ?? 'Semua';
    }

    /** "1.000.000" / "Rp 1.000.000" / "1000000" -> 1000000 */
    public static function parseRupiah($value): int
    {
        return (int) preg_replace('/\D/', '', (string) $value);
    }

    public static function ensureColumn(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;
        try {
            $db = \Config\Database::connect();
            if (!$db->fieldExists('jenis_harga', 'mas_harga')) {
                $db->query("ALTER TABLE mas_harga ADD COLUMN jenis_harga VARCHAR(20) NOT NULL DEFAULT 'semua'");
            }
            if (!$db->fieldExists('satuan', 'mas_harga')) {
                $db->query("ALTER TABLE mas_harga ADD COLUMN satuan VARCHAR(10) NOT NULL DEFAULT 'hari'");
            }
        } catch (\Throwable $e) {
            log_message('error', 'PriceTiers::ensureColumn: ' . $e->getMessage());
        }
    }

    /**
     * Perbaiki kunci tabel mas_harga bila rusak: kolom id bernilai 0 / NULL / kembar, id belum AUTO_INCREMENT,
     * atau kode_harga kembar. Tanpa ini baris tsb tidak bisa diedit (id 0 = "kosong") dan kode HRG selalu sama.
     * Aman & idempoten: bila tabel sudah benar tidak melakukan apa pun. Sebelum mengubah, tabel dicadangkan
     * ke mas_harga_backup_<tanggal_jam>.
     *
     * @return array{changed:bool, backup:?string, error:?string}
     */
    public static function repairKeys(): array
    {
        static $result = null;
        if ($result !== null) {
            return $result;
        }
        $result = ['changed' => false, 'backup' => null, 'error' => null];

        try {
            $db   = \Config\Database::connect();
            $cols = [];
            foreach ($db->query('SHOW COLUMNS FROM mas_harga')->getResultArray() as $c) {
                $cols[$c['Field']] = $c;
            }
            if (!isset($cols['id'])) {
                return $result;
            }

            $isAuto = stripos((string) ($cols['id']['Extra'] ?? ''), 'auto_increment') !== false;
            $isPri  = ($cols['id']['Key'] ?? '') === 'PRI';
            $bad    = (int) ($db->query('SELECT COUNT(*) AS c FROM mas_harga WHERE id IS NULL OR id = 0')->getRow()->c ?? 0);
            $dup    = (int) ($db->query('SELECT COUNT(*) AS c FROM (SELECT id FROM mas_harga GROUP BY id HAVING COUNT(*) > 1) t')->getRow()->c ?? 0);
            $dupKd  = 0;
            if (isset($cols['kode_harga'])) {
                $dupKd = (int) ($db->query("SELECT COUNT(*) AS c FROM (SELECT kode_harga FROM mas_harga GROUP BY kode_harga HAVING COUNT(*) > 1) t")->getRow()->c ?? 0);
            }

            if ($isAuto && $isPri && $bad === 0 && $dup === 0 && $dupKd === 0) {
                return $result; // sudah benar
            }

            // 0. Cadangan
            $backup = 'mas_harga_backup_' . date('Ymd_His');
            $db->query('CREATE TABLE ' . $backup . ' AS SELECT * FROM mas_harga');
            $result['backup'] = $backup;

            // 1. id 0 / NULL / kembar -> nomori ulang 1..N (urut kode, group, periode)
            if ($bad > 0 || $dup > 0) {
                if (isset($cols['_new_id'])) {
                    $db->query('ALTER TABLE mas_harga DROP COLUMN _new_id');
                }
                $db->query('ALTER TABLE mas_harga ADD COLUMN _new_id INT UNSIGNED NULL');
                $db->query('SET @n := 0');
                $order = [];
                if (isset($cols['kode_harga'])) { $order[] = 'CAST(SUBSTRING(kode_harga, 4) AS UNSIGNED) ASC'; }
                if (isset($cols['nama_group'])) { $order[] = 'nama_group ASC'; }
                if (isset($cols['nama_harga'])) { $order[] = 'CAST(nama_harga AS UNSIGNED) ASC'; }
                $order[] = 'id ASC';
                $db->query('UPDATE mas_harga SET _new_id = (@n := @n + 1) ORDER BY ' . implode(', ', $order));
                if ($isPri) {
                    $db->query('UPDATE mas_harga SET id = _new_id + 1000000'); // hindari bentrok kunci unik sementara
                }
                $db->query('UPDATE mas_harga SET id = _new_id');
                $db->query('ALTER TABLE mas_harga DROP COLUMN _new_id');
                $result['changed'] = true;
            }

            // 2. id harus PRIMARY KEY + AUTO_INCREMENT
            if (!$isAuto || !$isPri) {
                try {
                    if (!$isPri) {
                        $db->query('ALTER TABLE mas_harga MODIFY id INT UNSIGNED NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (id)');
                    } else {
                        $db->query('ALTER TABLE mas_harga MODIFY id INT UNSIGNED NOT NULL AUTO_INCREMENT');
                    }
                } catch (\Throwable $e) {
                    // sudah ada PRIMARY KEY lain: cukup jadikan id kunci unik + AUTO_INCREMENT
                    $db->query('ALTER TABLE mas_harga MODIFY id INT UNSIGNED NOT NULL AUTO_INCREMENT, ADD UNIQUE KEY uq_mas_harga_id (id)');
                }
                $result['changed'] = true;
            }

            // 3. kode_harga kembar -> beri kode baru (yang id-nya paling kecil tetap)
            if ($dupKd > 0) {
                $rows = $db->query('SELECT id, kode_harga FROM mas_harga ORDER BY id ASC')->getResultArray();
                $max  = 0;
                foreach ($rows as $r) {
                    if (preg_match('/^HRG(\d+)$/i', trim((string) $r['kode_harga']), $m)) {
                        $max = max($max, (int) $m[1]);
                    }
                }
                $seen = [];
                foreach ($rows as $r) {
                    $k = strtoupper(trim((string) $r['kode_harga']));
                    if ($k === '' || isset($seen[$k])) {
                        $max++;
                        $new = 'HRG' . str_pad((string) $max, 3, '0', STR_PAD_LEFT);
                        $db->table('mas_harga')->where('id', $r['id'])->update(['kode_harga' => $new]);
                        $seen[$new] = true;
                    } else {
                        $seen[$k] = true;
                    }
                }
                $result['changed'] = true;
            }
        } catch (\Throwable $e) {
            $result['error'] = $e->getMessage();
            log_message('error', 'PriceTiers::repairKeys: ' . $e->getMessage());
        }
        return $result;
    }

    /**
     * Pastikan kolom harga & nama_group cukup lebar (mis. harga 1.000.000 dan nama group panjang).
     * Hanya melebarkan kolom yang terlalu kecil; kolom yang sudah cukup tidak disentuh.
     */
    public static function ensureWideColumns(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            $db = \Config\Database::connect();
            $by = [];
            foreach ($db->query('SHOW COLUMNS FROM mas_harga')->getResultArray() as $c) {
                $by[$c['Field']] = $c;
            }
            $nullDef = function (array $c) use ($db): string {
                $s = (($c['Null'] ?? 'YES') === 'NO') ? ' NOT NULL' : ' NULL';
                if (array_key_exists('Default', $c) && $c['Default'] !== null) {
                    $s .= ' DEFAULT ' . $db->escape($c['Default']);
                }
                return $s;
            };

            // harga: tinyint/smallint/mediumint atau DECIMAL kecil tidak muat 1.000.000
            if (isset($by['harga'])) {
                $t = strtolower((string) $by['harga']['Type']);
                if (preg_match('/^(tiny|small|medium)int/', $t)) {
                    $uns = strpos($t, 'unsigned') !== false ? ' UNSIGNED' : '';
                    $db->query('ALTER TABLE mas_harga MODIFY harga BIGINT' . $uns . $nullDef($by['harga']));
                } elseif (preg_match('/^decimal\((\d+),\s*(\d+)\)/', $t, $m) && ((int) $m[1] - (int) $m[2]) < 12) {
                    $uns = strpos($t, 'unsigned') !== false ? ' UNSIGNED' : '';
                    $db->query('ALTER TABLE mas_harga MODIFY harga DECIMAL(15,' . (int) $m[2] . ')' . $uns . $nullDef($by['harga']));
                }
            }

            // nama_group: varchar pendek tidak muat nama seperti "Core i3 Perusahaan"
            if (isset($by['nama_group'])) {
                $t = strtolower((string) $by['nama_group']['Type']);
                if (preg_match('/^(var)?char\((\d+)\)/', $t, $m) && (int) $m[2] < 100) {
                    $db->query('ALTER TABLE mas_harga MODIFY nama_group VARCHAR(100)' . $nullDef($by['nama_group']));
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'PriceTiers::ensureWideColumns: ' . $e->getMessage());
        }
    }

    /**
     * Batasi query builder ke harga yang berlaku untuk $jenis: 'semua' + jenis tsb,
     * dengan harga khusus diurutkan lebih dulu (dipakai bersama ->get(1) / first()).
     * $jenis kosong / tidak dikenal => hanya harga 'semua' (sama seperti perilaku lama).
     */
    public static function scope($builder, ?string $jenis, ?string $satuan = 'hari')
    {
        self::ensureColumn();
        if ($satuan !== null) {
            $builder->where('satuan', self::normalizeSatuan($satuan)); // default: hanya tarif per HARI
        }
        $j = self::normalize($jenis, '');
        if ($j === '' || $j === 'semua') {
            $builder->where('jenis_harga', 'semua');
            return $builder;
        }
        $builder->groupStart()->where('jenis_harga', 'semua')->orWhere('jenis_harga', $j)->groupEnd();
        $builder->orderBy("(jenis_harga = '" . $j . "')", 'DESC', false); // $j sudah tervalidasi
        return $builder;
    }

    /** Batasi query builder ke tarif per HARI saja (untuk pembaca lama yang menghitung per hari). */
    public static function onlyDaily($builder)
    {
        self::ensureColumn();
        return $builder->where('satuan', 'hari');
    }

    /**
     * Filter baris hasil query (di PHP) untuk $jenis. Aman walau kolom belum ada.
     * @param array[] $rows baris mas_harga
     */
    public static function forJenis(array $rows, ?string $jenis, string $satuan = 'hari'): array
    {
        $jenis  = self::normalize($jenis, '');
        $satuan = self::normalizeSatuan($satuan);
        // hanya tarif dengan satuan yang diminta (default 'hari'); baris lama tanpa kolom satuan = 'hari'
        $rows   = array_values(array_filter($rows, fn($r) => self::normalizeSatuan($r['satuan'] ?? 'hari') === $satuan));
        $key    = fn($r) => strtolower(trim((string) ($r['nama_group'] ?? ''))) . '|' . (int) ($r['nama_harga'] ?? 0) . '|' . (string) ($r['nama_harga2'] ?? '');

        $specific = [];
        if ($jenis !== '' && $jenis !== 'semua') {
            foreach ($rows as $r) {
                if (self::normalize($r['jenis_harga'] ?? 'semua') === $jenis) {
                    $specific[$key($r)] = true;
                }
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $rj = self::normalize($r['jenis_harga'] ?? 'semua');
            if ($rj === 'semua') {
                if (isset($specific[$key($r)])) {
                    continue;
                }
                $out[] = $r;
            } elseif ($rj === $jenis) {
                $out[] = $r;
            }
        }
        return $out;
    }
}
