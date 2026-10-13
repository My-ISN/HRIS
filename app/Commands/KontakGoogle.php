<?php

namespace App\Commands;

use App\Libraries\GoogleContactsService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Perkakas Google Contacts penyewa (jalur CLI / cron hosting).
 *
 * Contoh pemakaian:
 *   php spark kontak:google sync --max=200          # sinkron penyewa yang belum tersimpan
 *   php spark kontak:google bersihkan               # UJI (dry-run): hitung kontak lama ber-penanda [IK]
 *   php spark kontak:google bersihkan --apply       # benar-benar merapikan nama di Google
 *
 * Catatan: cron harian 00:00 WIB di VPS memakai jalur HTTP bertoken
 * (/erp/google-contacts/cron-sync) supaya tidak bergantung pada CLI hosting.
 */
class KontakGoogle extends BaseCommand
{
    protected $group       = 'Kontak';
    protected $name        = 'kontak:google';
    protected $description = 'Sinkron/rapikan kontak penyewa di Google Contacts (nama apa adanya, tanpa penanda).';
    protected $usage       = 'kontak:google sync [--max=200] [--company=2] | kontak:google bersihkan [--apply] [--company=2]';
    protected $arguments   = ['aksi' => 'sync (bawaan) atau bersihkan'];

    public function run(array $params)
    {
        $aksi    = strtolower((string) ($params[0] ?? 'sync'));
        $max     = (int) (CLI::getOption('max') ?: 200);
        $company = (int) (CLI::getOption('company') ?: 2);
        $layanan = new GoogleContactsService();

        if ($aksi === 'bersihkan') {
            $apply   = (bool) CLI::getOption('apply');
            $laporan = $layanan->perbaikiPenandaKontak($company, !$apply);

            CLI::write($laporan['message'], $laporan['status'] ? 'green' : 'red');
            CLI::write('Kontak diperiksa : ' . $laporan['total_diperiksa']);
            CLI::write('Perlu dirapikan  : ' . $laporan['total_diubah']);
            CLI::write('Sudah bersih     : ' . $laporan['total_sudah_bersih']);
            CLI::write('Tanpa nama       : ' . $laporan['total_tanpa_nama']);

            if (!empty($laporan['contoh'])) {
                CLI::write('Contoh perubahan:');
                foreach ($laporan['contoh'] as $c) {
                    CLI::write('  - ' . $c['nama_lama'] . '  =>  ' . $c['nama_baru']);
                }
            }

            if ($apply) {
                CLI::write('Ditulis ke Google: ' . $laporan['berhasil'] . ' berhasil, ' . $laporan['gagal'] . ' gagal');
                foreach ((array) $laporan['pesan_gagal'] as $p) {
                    CLI::write('  gagal: ' . $p, 'yellow');
                }
            } else {
                CLI::write('Mode UJI: tidak ada yang ditulis ke Google. Tambahkan --apply untuk merapikan.');
            }

            return $laporan['status'] ? 0 : 1;
        }

        try {
            $hasil = $layanan->syncSemuaPending($company, $max);
        } catch (\Throwable $e) {
            CLI::error('Sinkron kontak gagal: ' . $e->getMessage());
            return 1;
        }

        CLI::write($hasil['message'], 'green');
        foreach ((array) $hasil['details'] as $d) {
            CLI::write('  ' . $d);
        }

        return 0;
    }
}
