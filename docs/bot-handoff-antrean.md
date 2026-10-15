# Antrean notifikasi pengantaran → admin (bot WA)

Perintah Owner (15 Okt 2026): *"terkait pengantaran wajib di alihkan ke admin"* dan
*"di aplikasi android staff kasih aja notifikasi ada pesan yang harus di balas, tp khusus
staff yang punya akses menu rent plan"*.

## Kejadian yang melatarbelakangi

Pelanggan **6289654561849** (anak lomba tingkat provinsi) meminta laptopnya
**diantar jam 08.30** karena harus sudah di sekolah jam 9. Bot menjawab
"untuk jam pengantarannya nanti kami sambungkan ke admin", percakapan ditandai handoff
di `bot_paused_phones` (`paused_by='handoff'`) — **tetapi tidak ada admin yang diberi tahu**,
sebab notifikasi WA ke nomor admin memang dimatikan (`$KABARI_ADMIN_SAAT_HANDOFF = false`,
perintah Owner 13 Okt). Pelanggan lalu mengeluh *"Adminnya belum telpon saya"*.

## Aturan bot yang sekarang berlaku

| Bagian | Perilaku |
|---|---|
| Pesan soal pengantaran / jadwal antar-jemput / alamat kirim / jam kedatangan | **Selalu dialihkan ke admin.** Bot tidak menyebut jadwal apa pun. |
| Balasan bot | Tetap satu kalimat pendek: admin yang mengonfirmasi jadwal, nomor pelanggan diteruskan (`BotHandoffAntrean::balasanPengantaran()`). |
| Notifikasi WA ke nomor admin | **Tidak diubah** — tetap mengikuti setelan yang berlaku (`$KABARI_ADMIN_SAAT_HANDOFF`). |
| Eskalasi grup internal (`120363407269753786`) | Tetap jalan, dibatasi 1 pesan / 30 menit per nomor supaya tidak membanjiri grup. |
| Antrean aplikasi staff | Dibuat/diperbarui pada **setiap** pesan pengantaran (`bot_handoff_antrean`). |
| Gerbang yang sudah ada | Tidak dicabut: blok alamat/geocode, share-location, ambil-jemput saat sewa selesai, katalog, cek data, minta admin semua tetap menang lebih dulu (kecuali pada satu hal di bawah). |
| Dua gerbang pengantaran | **Gerbang DINI** (baris ~1694, di ATAS blok alamat/geocode) hanya bereaksi pada **niat jadwal** lewat `BotHandoffAntrean::alasanJadwalPengantaran()`; **gerbang AKHIR** (tepat sebelum AI) menangkap seluruh sisa pesan pengantaran lewat `alasanPengantaran()`. Keduanya memakai satu fungsi `alihkanPengantaranKeAdmin()` di `BotWA.php`, jadi balasan/antrean/jeda/eskalasi grupnya tidak pernah berbeda. |

### Celah yang ditutup: pesan "alamat + niat jadwal"

Blok alamat/geocode lama ada **di atas** gerbang pengantaran. Pesan yang menggabungkan
alamat lengkap dengan niat jadwal — contoh nyata
`"kapan antar ke alamat saya? alamat saya di Jl Melati Raya No. 10, Bekasi"` — direbut
blok itu dulu (balasannya *"Kami deteksi lokasi kakak di sekitar…"*), sehingga pesan
pelanggan baru dialihkan ke admin pada pesan **berikutnya**.

Gerbang dini menutupnya **tanpa mengubah jalur ongkir lama**:

| Kalimat | Dulu | Sekarang |
|---|---|---|
| kapan antar ke alamat saya? alamat saya di Jl Melati Raya No. 10, Bekasi | blok alamat/geocode | **admin sejak pesan pertama** |
| bisa diantar hari ini ke Jl Melati Raya No. 10, Bekasi? saya tunggu ya kak | blok alamat/geocode | **admin sejak pesan pertama** |
| alamat saya di Jl Melati Raya No. 10, Bekasi, tolong diantar jam 08.30 pagi | blok alamat/geocode | **admin sejak pesan pertama** |
| alamat saya di Jl Melati Raya No. 10, Bekasi (alamat **murni**) | jalur ongkir | **jalur ongkir (tidak berubah)** |
| sewa saya sudah selesai, tolong dijemput laptopnya | blok retrieval | **blok retrieval (tidak berubah)** |

Karena gerbang dini berada **sebelum** blok retrieval (~baris 2182), niat
"ambil/jemput setelah sewa selesai" diberi pengecualian eksplisit di
`niatAmbilSetelahSewa()` supaya blok retrieval lama tetap jadi penangannya.
Bukti: `php tools/uji-gerbang-dini-pengantaran.php` (menampilkan urutan baris gerbang
beserta jalur tiap kalimat) dan `php tests/unit/bot_gerbang_dini_pengantaran_test.php`.

Aturan pengenalan kalimat ada di `App\Libraries\BotHandoffAntrean::alasanPengantaran()`
(label: `antar/jemput`, `jadwal pengantaran`, `tujuan pengantaran`, `topik pengantaran`,
`batas waktu kedatangan`, `jam kedatangan`, `alamat pelanggan`, `alamat tujuan`) beserta
pengecualiannya (share-location, pesan grup, pertanyaan alamat **toko kita**). Pertanyaan
ongkir/harga tidak ikut dialihkan karena itu tarif yang sudah ada aturannya.

## Tabel `bot_handoff_antrean`

Dibuat otomatis (`CREATE TABLE IF NOT EXISTS`) oleh webhook maupun endpoint — jadi
naiknya kode tidak bergantung pada migrasi manual.

| Kolom | Isi |
|---|---|
| `phone` | nomor pelanggan (`6289654561849`) |
| `nama` | nama/judul percakapan (dari `ci_rentals` / `ci_erp_users` / push-name WhatsApp; bila tak ada → "Pelanggan WA <nomor>") |
| `jenis` | `pengantaran` atau `minta_admin` |
| `kutipan` | kutipan pesan pelanggan terakhir |
| `status` | `belum` / `sudah` |
| `ditangani_oleh`, `ditangani_pada`, `catatan_penanganan` | bukti siapa menangani kapan |
| `created_at`, `updated_at` | jam (WIB, ditulis PHP seperti `bot_paused_phones`) |

Satu nomor hanya punya **satu baris terbuka** per jenis: pesan pengantaran berikutnya
memperbarui baris itu (kutipan + jam), tidak menumpuk notifikasi. Setelah ditandai
"sudah dibalas", pesan pengantaran baru membuat baris **baru** supaya tidak tersembunyi.

## Endpoint aplikasi (lewat `MobileApi`, sama seperti `get_rent_plans`)

```bash
# daftar antrean (status: belum|sudah|semua)
GET  /HRIS/mobileapi/get_handoff_antrean?user_id=152&status=belum&limit=50

# tandai sudah dibalas
POST /HRIS/mobileapi/tandai_handoff_dibalas   user_id=152&handoff_id=1&catatan=Sudah+dihubungi
```

Balasan `get_handoff_antrean`:

```json
{"status":true,"data":{"jumlah_belum_dibalas":1,"filter_status":"belum","antrean":[
  {"id":1,"phone":"6289654561849","nama":"Pelanggan WA 6289654561849","jenis":"pengantaran",
   "kutipan":"Berarti jam 08.30 sdh diantar ke rmh saya","jam":"2026-10-15 18:32:05","jam_wib":"18:32",
   "status":"belum","sudah_dibalas":false,"ditangani_oleh":null,"penangan":null,
   "ditangani_pada":null,"catatan":null,"wa":"https://wa.me/6289654561849"}]}}
```

Kode: `400` tanpa `user_id`/`handoff_id`, `403` tanpa hak akses menu Rent Plan,
`404` bila antrean tidak ada atau sudah ditandai dibalas sebelumnya (bukti penanganan
tidak bisa tertimpa).

### Alias yang dipakai APLIKASI ANDROID (kontrak `android-iskom`)

Aplikasi (`AppConstants.baseUrl = https://istanakomputer.com/HRIS/mobileapi`) memanggil
`$baseUrl . '/bot/handoff-antrean'` dan `$baseUrl . '/bot/handoff-selesai'`, jadi
backend menyediakan **rute alias** — alamat lama di atas TETAP ada, keduanya menuju
controller yang sama.

```bash
# badge & daftar "pesan perlu dibalas"
GET  /HRIS/mobileapi/bot/handoff-antrean?user_id=152&limit=1&offset=0

# tandai sudah dibalas (nama parameter `id`, bukan `handoff_id`)
POST /HRIS/mobileapi/bot/handoff-selesai   user_id=152&id=1&catatan=Sudah+dihubungi
```

Balasan `bot/handoff-antrean` (bentuk yang dibaca aplikasi — `data` berupa DAFTAR):

```json
{"status":true,"akses":true,"jumlah":1,"data":[
  {"id":"1","nomor":"6289654561849","nama":"Pelanggan WA 6289654561849",
   "pesan":"Berarti jam 08.30 sdh diantar ke rmh saya","waktu":"2026-10-15 18:32:05",
   "belum_dibalas":1,"jenis":"pengantaran"}]}
```

`jumlah` = jumlah **seluruh** antrean belum dibalas, bukan panjang halaman — aplikasi
memanggil `limit=1` hanya untuk badge, jadi angkanya tetap benar.
Yang tidak berhak: HTTP `403` dengan `"status":true,"akses":false,"jumlah":0,"data":[]`
supaya aplikasi bisa membedakan "ditolak server" dari "server tidak menjawab".

## Siapa yang boleh menerima (hak akses menu Rent Plan)

Diperiksa dari `ci_staff_roles` — mekanisme yang sama dengan
`BaseMobileController::check_mobile_resource()` yang dipakai aplikasi:
`role_resources` memuat `rent_plan` (menu web) atau `mobile_rent_plan_enable` (menu di
aplikasi), atau `role_access = '1'` / `role_resources = 'all'` (akses semua menu).
Pelanggan tidak pernah lolos.

Daftar penerima dari DB produksi (15 Okt 2026), dibuktikan ulang oleh
`tools/uji-antre-pengantaran-nyata.php`:

| user_id | Nama | Role | Alasan |
|---|---|---|---|
| 128 | ADMIMINISTRATOR Master | (tanpa role) | `user_type = super_user` |
| 276 | FABIAN RIZKY PRATAMA | SUPER ADMIN | role punya menu `rent_plan` |
| 272 | KHOIRI RAFI | ADMIN | role punya menu `rent_plan` |
| 152 | RIDWAN | STRATEGIC | role punya menu `rent_plan` |
| 184 | FAISHAL FAKHRY | COURIER | role punya menu `rent_plan` |
| 239 | RIAS | COURIER | role punya menu `rent_plan` |

Contoh yang **ditolak** (terbukti 403): I KOMANG & rekan (BL PROJECT), BAGAS (IT STAFF),
semua pelanggan, dan permintaan tanpa `user_id`.

## Uji

```bash
php tests/unit/bot_handoff_antrean_test.php                 # logika + SQLite, tanpa DB
php tests/unit/bot_gerbang_dini_pengantaran_test.php        # gerbang dini: bentuk kode + kalimat campuran
php tests/unit/handoff_notif_endpoint_test.php              # endpoint lama + alias aplikasi: 400/403/404/200
php tools/uji-gerbang-dini-pengantaran.php                  # dry-run jalur tiap kalimat (tanpa DB)
php tools/uji-antre-pengantaran-nyata.php                   # data nyata produksi (BACA-SAJA) + daftar penerima
```

`tools/uji-antre-pengantaran-nyata.php` hanya membaca produksi (SELECT) dan tidak pernah
mengirim pesan WhatsApp; antreannya dijalankan di SQLite lokal.

## Yang di luar perubahan ini

- Sisi aplikasi Android (`android-iskom`, cabang `feat/pesan-perlu-dibalas`): tampilan
  badge/tombol "sudah dibalas" — repo terpisah; kontraknya sudah diselaraskan di sini
  lewat rute alias `bot/handoff-antrean` + `bot/handoff-selesai`.
- Setelan `$KABARI_ADMIN_SAAT_HANDOFF` sengaja tidak diubah (notifikasi WA ke nomor admin
  tetap mengikuti setelan berjalan).
