# SOP PENGANTARAN UNIT & LARANGAN AMBIL DI TOKO BAGI PENYEWA BARU

## Latar Belakang & Prinsip Bisnis
PT ISKOM SARANA NUSANTARA (CV ISKOM) menerapkan standar keamanan aset dan verifikasi ketat bagi seluruh pelanggan rental laptop:
1. **Penyewa Baru (Sewa Pertama / Baru)**:
   - Seluruh unit **WAJIB diantar langsung** oleh kurir internal perusahaan ke alamat domisili pemesan.
   - Bertujuan untuk verifikasi fisik keberadaan penyewa, kebenaran alamat, kesesuaian dokumen jaminan asli, dan penandatanganan surat perjanjian sewa di lokasi.
   - Penyewa baru **TIDAK BISA / DILARANG** mengambil unit langsung di toko / gudang.
2. **Jarak di Luar Jangkauan (> 35 km untuk Pribadi / > 50 km untuk Perusahaan)**:
   - Jika alamat penyewa baru berada di luar jangkauan operasional pengantaran kurir (> 35 km dari Makasar, Jakarta Timur), pesanan dinyatakan **belum dapat dilayani**.
   - Bot WA dilarang keras menawarkan opsi alternatif "bisa ambil langsung di toko", karena penyewa baru tetap tidak memenuhi syarat ambil di tempat.

## Implementasi pada Bot WA (`BotWA.php`)
- **System Prompt**: Menegaskan larangan penyewa baru mengambil di toko. Jika pelanggan bertanya apakah bisa ambil sendiri, bot menjawab tegas dan sopan bahwa penyewa baru wajib pengantaran untuk verifikasi domisili.
- **Lokasi & Ongkir**:
  - Jarak > 35 km (Pribadi): Menyampaikan permohonan maaf bahwa lokasi berada di luar jangkauan operasional pengantaran, tanpa menawarkan opsi ambil ke toko.
  - Alur konfirmasi alamat dan share location tidak lagi menyelipkan teks "jika sewa < 2 minggu/1 bulan bisa ambil di toko".
- **Pengecualian Alur**:
  - Niat penjemputan/pengembalian unit setelah sewa selesai (`retrievalKeywords`) tetap berjalan normal untuk pelanggan aktif yang masa sewanya telah berakhir.
