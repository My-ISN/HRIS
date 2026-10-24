# SOP Penolakan Nego Harga & Pagar Pengantaran Bot WA

## Latar Belakang & Akar Masalah (24 Okt 2026)
Pelanggan menawar harga sewa: `"Ga bs ka 100rb yg i3 udah anter jmpt?"`.
Sistem sebelumnya keliru memicu `BotHandoffAntrean::alasanJadwalPengantaran` karena frasa `"anter"` dan `"jmpt"` cocok dengan pola `antar/jemput`. Akibatnya, bot membalas bahwa pesan diteruskan ke admin pengantaran dan menahan nomor, padahal pelanggan sedang menawar harga di bawah tarif resmi.

## Ketentuan SOP Perusahaan (Arahan Owner)
1. **Harga NETT/Pas**: Semua tarif sewa laptop, biaya ongkos kirim/antar-jemput, dan deposit di Istana Komputer berstatus NETT/PAS dan **TIDAK BISA DITAWAR / DINEGO APAPUN**.
2. **Tolak Langsung Secara Mandiri**: Bot dilarang melempar penawaran/nego harga ke admin seolah-olah bisa dipertimbangkan. Bot wajib menjawab langsung dan ramah bahwa harga nett dan tidak bisa dinego.
3. **Pagar Ketat (No Regression)**: Pengenalan pesan jadwal pengantaran murni (ongkir, jam sampai, jadwal antar) dan alur customer service lainnya tidak boleh terganggu.

## Implementasi Teknis & Guardrails
1. **Pustaka `BotHandoffAntrean`**:
   - Menambahkan filter `BotHandoffAntrean::isNego($text)`.
   - Mengecualikan pesan nego dari `alasanPengantaran()` dan `alasanJadwalPengantaran()` agar return `null`.
   - Menyediakan `balasanTolakNego()` standar: *"Mohon maaf kak, untuk harga sewa dan ongkir di Istana Komputer sudah harga nett/pas dan tidak bisa dinego ya kak 🙏 Semua tarif sudah sesuai dengan ketentuan resmi kami."*
2. **Gerbang `BotWA.php`**:
   - Menempatkan gerbang dini penolakan nego sebelum handoff pengantaran agar diproses seketika tanpa pause bot.
   - Menambahkan penegasan instruksi SOP HARGA NETT pada system prompt AI DeepSeek.
3. **Verifikasi**:
   - Unit test `tests/unit/bot_nego_harga_test.php` (59 kasus uji).
   - Seluruh rangkaian unit test (`bot_gerbang_dini_pengantaran_test.php`, `bot_handoff_antrean_test.php`, dll.) tetap 100% lulus.
