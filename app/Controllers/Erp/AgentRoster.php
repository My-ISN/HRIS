<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use Config\Database;

/**
 * Class AgentRoster
 *
 * Menyimpan perubahan struktur Agen AI (nama, jabatan, divisi, atasan) yang
 * diubah Owner dari halaman Bagan Organisasi (erp/chart).
 *
 * Tabel ci_agent_roster adalah sumber kebenaran roster: ISKOM AI-OS di VPS
 * membacanya saat menampilkan kantor dan daftar agen, jadi mengubah nama di sini
 * langsung berlaku tanpa deploy ulang.
 */
class AgentRoster extends BaseController
{
    /** Halaman bagan yang memuat daftar agen (dipakai untuk kembali setelah simpan). */
    private const HALAMAN = 'erp/chart';

    public function save()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $nama = (array) $this->request->getPost('name');
        $pendek = (array) $this->request->getPost('short');
        $jabatan = (array) $this->request->getPost('role');
        $divisi = (array) $this->request->getPost('division');
        $atasan = (array) $this->request->getPost('atasan');

        $db = Database::connect();
        $ubah = 0;

        foreach ($nama as $id => $nilai) {
            // kunci hanya boleh berisi huruf/angka/tanda hubung — cegah sisipan liar
            $id = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $id);
            if ($id === '') {
                continue;
            }
            $bersih = trim((string) $nilai);
            if ($bersih === '') {
                continue; // nama tidak boleh dikosongkan
            }
            $db->table('ci_agent_roster')->where('agent_id', $id)->update([
                'name'     => mb_substr($bersih, 0, 64),
                'short_name' => mb_substr(trim((string) ($pendek[$id] ?? '')) ?: $bersih, 0, 32),
                'role'     => mb_substr(trim((string) ($jabatan[$id] ?? '')), 0, 96),
                'division' => mb_substr(trim((string) ($divisi[$id] ?? '')), 0, 48),
                'atasan'   => mb_substr(trim((string) ($atasan[$id] ?? '')), 0, 64),
            ]);
            $ubah++;
        }

        $session->setFlashdata(
            'sukses_agen',
            "Struktur Agen AI diperbarui: {$ubah} agen. Kantor AI di dashboard VPS membaca data ini, "
            . "jadi nama barunya muncul saat halaman kantor dimuat ulang."
        );

        return redirect()->to(site_url(self::HALAMAN));
    }
}
