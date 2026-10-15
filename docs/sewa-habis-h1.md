# Pengingat "Masa Sewa Berakhir H-1" (modul baru)

Tujuan: sehari sebelum masa sewa habis, pelanggan otomatis ditanya lewat WhatsApp
apakah mau **perpanjang** atau **unitnya dijemput**. Contoh isi yang diminta Owner:
*"masa sewa selesai besok kak, apakah mau perpanjang atau tidak?"*

Modul ini **tidak menimpa** modul broadcast/jatuh tempo yang sudah jalan
(`Broadcast.php`, `Debt.php`, `RentalCron.php`). Semua pengiriman nyata **MATI**
sampai Owner menyalakan flag-nya.

## Berkas

| Berkas | Isi |
|---|---|
| `app/Libraries/SewaHabisH1Reminder.php` | logika: peserta, aturan lewati, tanggal selesai, render pesan, anti-dobel, pembatas laju |
| `app/Controllers/Erp/SewaHabisReminder.php` | pemantik `?cron=1`, mode uji, halaman admin, simpan flag |
| `app/Views/erp/rental_reminder/sewa_habis_h1.php` | halaman admin (flag + mode uji + riwayat) |
| `tools/sewa_habis_h1_dryrun.php` | mode uji dari terminal (hanya SELECT, tidak kirim) |
| `tests/unit/sewa_habis_h1_test.php` | uji logika tanpa database (46 pemeriksaan) |
| `app/Config/Routes.php` | 3 baris rute baru (tidak mengubah rute lama) |

## Rute

| Rute | Kegunaan |
|---|---|
| `GET/POST /erp/rentalcron/remind_sewa_h1?cron=1` | pemicu berjadwal (cron Hostinger). Tanpa login, mengikuti pola `remind_debt_h1` |
| `GET /erp/rentalcron/remind_sewa_h1?mode=dry&tanggal=YYYY-MM-DD&tampil=text` | mode uji manual dari browser/terminal (butuh login) |
| `GET /erp/rentalcron/remind_sewa_h1?pratinjau=<rental_id>` | lihat pesan untuk satu sewa tertentu |
| `GET /erp/reminder-sewa-h1` | halaman admin: flag, mode uji, riwayat pengiriman |
| `POST /erp/reminder-sewa-h1/setelan` | simpan flag/template (hanya admin login) |

Cron yang disarankan (Hostinger), sekali sehari pagi:

```
0 8 * * *  curl -s "https://istanakomputer.com/HRIS/index.php/erp/rentalcron/remind_sewa_h1?cron=1" >/dev/null 2>&1
```

## Sumber tanggal "masa sewa berakhir"

1. `tanggal_jemput` (terisi kalau unit memang sudah dijemput),
2. kalau belum: `invoice_due_date` — kolom yang juga dipakai bot (`BotWA.php`) dan
   UI (`invoice_date + lama_sewa`), jadi tanggal yang disebut ke pelanggan konsisten,
3. opsional (flag `pakai_tanggal_kirim`): hitung ulang `tanggal_kirim + lama_sewa`,
   dipakai kalau lebih lambat dari `invoice_due_date`.

## Aturan lewati

- status sewa `completed`, `cancelled`, atau `masalah`
- `status_approve` bukan `disetujui` — hanya kalau flag `wajib_disetujui` dinyalakan
- nomor WhatsApp kosong/tidak valid (di data nyata ada 6 sewa aktif tanpa nomor dan
  nomor dummy `+62`, `2345…`, `62800000…`)
- pelanggan sedang bermasalah (ada sewa lain berstatus `masalah` pada nomor yang sama)
- sudah ada permintaan perpanjangan/sewa baru dari nomor yang sama (heuristic: baris
  `ci_rentals` yang lebih baru dengan 9 digit ekor nomor sama)
- sudah tercatat terkirim hari ini di `ci_broadcast_log` (anti-dobel)

## Anti-dobel

Satu baris per sewa per tanggal: `broadcast_key = sewa_habis_h1:sewa_<rental_id>`.
Sebelum menembak WA, baris `pending` ditulis lebih dulu supaya proses yang mati di
tengah jalan tidak mengirim dobel; setelah respons, baris itu ditutup `success`/`failed`.
Status `test`/`skip` **tidak pernah** memblokir pengiriman berikutnya.

## Pembatas laju + jam kirim

- maksimum `maks_kirim_per_run` (bawaan 25) pesan per jalan
- jeda `jeda_detik` (bawaan 8 detik) + variasi acak `jeda_jitter_detik` (bawaan 3 detik)
- hanya boleh kirim di antara `jam_mulai` dan `jam_selesai` (bawaan 07:00–20:00 WIB)
  supaya tidak ada pesan tengah malam; `?paksa_jam=1` hanya untuk keperluan mendesak

## Flag (semua di `ci_broadcast_config`, key `sewa_habis_h1`)

| Flag | Bawaan | Arti |
|---|---|---|
| `is_active` (kolom) | 0 | saklar baris setelan; ikut nyala hanya kalau `enabled=1` |
| `enabled` | 0 | **saklar induk pengiriman nyata** |
| `dry_run` | 1 | kalau nyala, tidak ada pesan yang boleh keluar |
| `jam_mulai` / `jam_selesai` | 07:00 / 20:00 | jam kirim wajar |
| `maks_kirim_per_run` | 25 | pembatas laju |
| `jeda_detik` / `jeda_jitter_detik` | 8 / 3 | jeda antar pesan |
| `wajib_disetujui` | 0 | hanya sewa `status_approve = disetujui` |
| `pakai_tanggal_kirim` | 0 | hitung ulang tanggal selesai dari `tanggal_kirim + lama_sewa` |
| `lewati_pelanggan_masalah` | 1 | lewati kalau ada sewa bermasalah |
| `simpan_opsi_balasan` | 1 | tulis opsi balas 1/2 ke `bot_wa_pending` |

Pengiriman nyata hanya jalan kalau **`enabled=1` DAN `dry_run=0` DAN `is_active=1`**
dan jam sekarang ada di dalam jam kirim.

## Opsi balas cepat (disiapkan, BELUM disambung ke bot)

Pesan yang dikirim memuat:

```
Balas *1* kalau mau *perpanjang sewa*
Balas *2* kalau sudah selesai dan minta kami *jadwalkan penjemputan unit*
```

Saat pengiriman nyata, satu baris ditulis ke `bot_wa_pending`:

- `phone` = nomor pelanggan (62…)
- `pending_key` = `sewa_h1_reply`
- `payload` = `{"rental_id":881,"invoice_number":"…","tanggal_selesai":"2026-10-17","kode":"sewa_habis_h1","opsi":{"1":"perpanjang","2":"jemput"},"berlaku_sampai":"…"}`

Yang **belum** dikerjakan (butuh perubahan `BotWA.php`, di luar ruang lingkup tiket ini):
`BotWA.php` belum membaca `pending_key = sewa_h1_reply`; jadi balasan "1"/"2" saat ini
masih diproses seperti pesan biasa. Penyambungannya diusulkan sebagai tiket terpisah.

## Uji ulang

```bash
php -l app/Libraries/SewaHabisH1Reminder.php
php tests/unit/sewa_habis_h1_test.php          # 46 pemeriksaan, tanpa database
php tools/sewa_habis_h1_dryrun.php             # H-1 = besok
php tools/sewa_habis_h1_dryrun.php --tanggal=2026-10-17
php tools/sewa_habis_h1_dryrun.php --pratinjau=881
```
