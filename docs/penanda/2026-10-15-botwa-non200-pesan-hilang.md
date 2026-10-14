# Penanda: pesan pelanggan hilang saat HRIS membalas non-200 (14 Okt 2026)

- **tanggal**: 2026-10-15 05:15 WIB (pemantau harian galat bot WA — Pak Hendry)
- **kategori**: `bisnis` (menyentuh pelanggan yang tidak dibalas) — walau jalur bot, jangan merge sendiri
- **cabang**: `fix/botwa-non200-pesan-hilang` (dibuat dari `origin/main`, HANYA berisi berkas penanda ini — belum ada perubahan kode)
- **temuan**: pesan masuk dari WhatsApp yang dijawab HRIS dengan status non-2xx (HTTP 0 / 500) dilepas oleh jembatan tanpa percobaan ulang, sehingga pelanggan tidak pernah menerima balasan bot.
- **bukti** (`/home/ridwan404/wa-gateway/bridge.log`, cap waktu WIB):
  - `2026-10-14 10:15:17/10:15:19/10:15:48 | KELUAR ke 6281188889110 & 628118981778 -> WAHA 0`
  - `2026-10-14 10:15:31 | MASUK text dari 628118981778 -> HRIS HTTP 0`
  - `2026-10-14 10:15:31 | MASUK text dari 6281188889110 -> HRIS HTTP 0`
  - `2026-10-14 10:42:02 | MASUK text dari 6282273008396 -> HRIS HTTP 500`
  - `2026-10-14 10:49:03 | MASUK text dari 6285692483635 -> HRIS HTTP 500`
  - `2026-10-14 13:25:49 | MASUK text dari 6285286955536 -> HRIS HTTP 500`
  - `2026-10-14 13:29:23 | MASUK text dari 6285286955536 -> HRIS HTTP 500`
- **dampak**: 4 nomor pelanggan tanpa balasan (628118981778 "Dokumennya apa aja?", 6282273008396, 6285692483635 "Yg harga 50rb per hari ga ada kak?", 6285286955536). Riwayat DB menandai 6285692483635 & 628118981778 sebagai TIDAK_DIBALAS.
- **dugaan**:
  1. HTTP 0 + WAHA 0 pada menit yang sama (10:15 WIB) = gangguan sesaat VPS↔HRIS/WAHA (jaringan/CPU), bukan bug kode.
  2. HTTP 500 (10:42, 10:49, 13:25, 13:29 WIB) = galat fatal PHP di HRIS produksi; akar pasti belum diketahui → **perlu penelusuran lanjut** dengan log CI4 produksi `writable/logs/log-2026-10-14.log` (unduh FTP).
- **uji yang sudah dijalankan**: `grep -nE "HRIS HTTP (0|500|502|503)" bridge.log` (9 baris 2 hari); hitung pola `^(ERROR|CRITICAL)` pada log CI4 **lokal** = 97 baris, semuanya pukul 04:51–04:52 UTC (SQLite3, `no such table: ci_erp_company_settings`, `ensureKurirLogTable`, `get_rental_admin_fee`, cache tak bisa ditulis) → **dari satu jalan uji lokal berbasis SQLite, bukan produksi**; tidak ada galat jam lain.
- **usul**:
  1. Unduh log CI4 produksi 14 Okt lewat FTP → cari fatal di jam 03:42/03:49/06:25/06:29 UTC untuk memastikan akar HTTP 500.
  2. Rute masuk jembatan menyimpan pesan yang gagal (non-2xx dari HRIS) ke antrean coba-ulang, bukan melepasnya (butuh penjaga anti-duplikat).
  3. Keempat nomor di atas dijawab **manusia** lebih dulu (jangan menunggu perbaikan kode); bot boleh tetap jalan.
- **status**: perlu penelusuran lanjut; `main` tidak disentuh; belum ada perubahan kode/berkas lain.
