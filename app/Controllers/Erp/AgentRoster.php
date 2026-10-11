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
        $staf = (array) $this->request->getPost('staff');
        $jabatan = (array) $this->request->getPost('role');
        $divisi = (array) $this->request->getPost('division');
        $atasan = (array) $this->request->getPost('atasan');

        $db = Database::connect();
        $ubah = 0;

        // Nama staf yang dipilih diambil sekali saja (satu query, bukan per baris).
        $id_staf = [];
        foreach ($staf as $nilai) {
            $n = (int) $nilai;
            if ($n > 0) {
                $id_staf[$n] = true;
            }
        }
        $nama_staf = [];
        if ($id_staf !== []) {
            $rows = $db->table('ci_erp_users')
                ->select('user_id, first_name, last_name')
                ->whereIn('user_id', array_keys($id_staf))
                ->get()->getResultArray();
            foreach ($rows as $r) {
                $nama_staf[(int) $r['user_id']] = [
                    'nama'  => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')),
                    'pendek' => trim((string) ($r['first_name'] ?? '')),
                ];
            }
        }

        foreach ($nama as $id => $nilai) {
            // kunci hanya boleh berisi huruf/angka/tanda hubung — cegah sisipan liar
            $id = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $id);
            if ($id === '') {
                continue;
            }
            $pilihan_staf = (int) ($staf[$id] ?? 0);
            $dari_staf = $nama_staf[$pilihan_staf] ?? null;

            // Bila staf dipilih, nama agen mengikuti data staf (satu sumber, tidak bisa
            // berbeda dengan daftar kepegawaian). Bila tidak, nama bebas yang dipakai.
            $bersih = $dari_staf !== null ? $dari_staf['nama'] : trim((string) $nilai);
            if ($bersih === '') {
                continue; // nama tidak boleh dikosongkan
            }
            $pendek_final = trim((string) ($pendek[$id] ?? ''));
            if ($pendek_final === '') {
                $pendek_final = $dari_staf !== null ? $dari_staf['pendek'] : $bersih;
            }

            $db->table('ci_agent_roster')->where('agent_id', $id)->update([
                'staff_id' => $pilihan_staf > 0 ? $pilihan_staf : null,
                'name'     => mb_substr($bersih, 0, 64),
                'short_name' => mb_substr($pendek_final, 0, 32),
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
