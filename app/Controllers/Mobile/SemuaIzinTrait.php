<?php

namespace App\Controllers\Mobile;

/**
 * Daftar izin NYATA untuk Administrator (user_role_id = 0).
 *
 * Dulu Administrator menerima string 'all'. Aplikasi Android memeriksa izin dengan
 * `role_resources.split(',').contains('<nama izin>')`, sehingga nilai 'all' TIDAK
 * PERNAH cocok dan seluruh menu ber-izin (mis. Unit Laptop + Scan Barcode) hilang
 * untuk Administrator — padahal Administrator harus bisa membuka semua menu
 * (arahan Owner 15 Okt 2026: "super admin bisa akses semua menu").
 *
 * Karena itu dikirim daftar nama izin yang NYATA: gabungan seluruh role_resources
 * dari semua jabatan di halaman Set Roles, ditambah izin inti aplikasi.
 *
 * Dipakai bersama oleh AuthController (login, login_biometric, google_login) dan
 * DashboardController (penyegaran data dashboard) supaya keduanya konsisten —
 * dulu DashboardController masih mengirim 'all' sehingga Administrator yang baru
 * menyegarkan dashboard kehilangan izin yang sudah didapat saat login.
 */
trait SemuaIzinTrait
{
    /**
     * Izin inti aplikasi. Administrator harus selalu bisa membukanya, jadi izin ini
     * disertakan walau belum ada jabatan yang mencentangnya di halaman Set Roles.
     */
    protected static $semuaIzinInti = [
        'mobile_laptop_unit_enable',
        'mobile_laptop_unit_view',
        'mobile_laptop_unit_add',
    ];

    /**
     * CADANGAN KESELAMATAN: kalau ci_staff_roles kosong / kuerinya gagal / hasil
     * akhirnya kosong atau kehilangan izin inti, kembalikan 'all' (perilaku LAMA)
     * agar Administrator tidak kehilangan akses sama sekali — sebagian pemeriksa
     * izin lama (mis. BaseMobileController::check_mobile_resource) memang mengenal
     * 'all'. Kejadian ini selalu dicatat ke log supaya bisa ditindak.
     */
    protected function _semuaResource($db): string
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $kumpulan = [];
        $gagal    = false;
        try {
            foreach ($db->table('ci_staff_roles')->select('role_resources')->get()->getResultArray() as $r) {
                foreach (explode(',', (string) ($r['role_resources'] ?? '')) as $izin) {
                    $izin = trim($izin);
                    if ($izin !== '') {
                        $kumpulan[$izin] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            $gagal = true;
            log_message('error', '[mobile-auth] gagal menyusun daftar izin Administrator: ' . $e->getMessage());
        }

        $nyata       = array_keys($kumpulan); // izin yang benar-benar ada di jabatan
        $akhir       = array_values(array_unique(array_merge($nyata, self::$semuaIzinInti)));

        if ($this->_butuhCadanganKeselamatan($gagal, $nyata, $akhir)) {
            log_message('error', sprintf(
                '[mobile-auth] daftar izin Administrator kosong/kurang dari izin inti (kueri gagal=%s, izin jabatan=%d) → fallback perilaku lama "all"',
                $gagal ? 'ya' : 'tidak',
                count($nyata)
            ));
            $cache = 'all';
            return $cache;
        }

        $cache = implode(',', $akhir);
        return $cache;
    }

    /**
     * Penentu cadangan keselamatan (dipisah supaya bisa diuji langsung):
     * true bila izin NYATA tak terkumpul (kueri gagal / tabel kosong) atau hasil
     * akhir kosong / kehilangan salah satu izin inti.
     */
    protected function _butuhCadanganKeselamatan(bool $gagal, array $nyata, array $akhir): bool
    {
        if ($gagal || $nyata === [] || $akhir === []) {
            return true;
        }
        return count(array_intersect(self::$semuaIzinInti, $akhir)) < count(self::$semuaIzinInti);
    }
}
