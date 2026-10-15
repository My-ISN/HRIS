# Gerbang GRUP WhatsApp — bot tidak menjawab/mengerjakan sendiri

Perbaikan ini menanggapi kejadian **15 Okt 2026 ~14:51–14:52 WIB** di grup
**ISTANA KOMPUTER** (`120363416419584492`) dan aturan baru Owner:

> "bila ada orang mengajukan permintaan di GRUP, bot TIDAK boleh menjawab atau
> mengerjakan sendiri — bot harus melaporkan dulu ke Owner … bot juga tidak boleh
> mengarang harga, penawaran, stok, atau dokumen bisnis dalam bentuk apa pun."

## Bukti jalur yang bertanggung jawab

`wa-gateway/bridge.log` (baris 5064–5069), 15 Okt 2026:

```
2026-10-15 14:51:38 | MANAGER IT RESPON: Tanto (Operasional & Pengiriman) -> DELIVERY_PLAN_DRAFTED_PENDING_REVIEW
2026-10-15 14:51:39 | MASUK text dari 6289673481398 -> HRIS HTTP 200
2026-10-15 14:51:39 | OPERATOR (admin dari HP) ke 120363416419584492 -> HRIS HTTP 200
2026-10-15 14:52:09 | MANAGER IT RESPON: Sales & Rental Agent -> QUOTATION_ISSUED
2026-10-15 14:52:10 | MASUK text dari 6289673481398 -> HRIS HTTP 200
2026-10-15 14:52:10 | OPERATOR (admin dari HP) ke 120363416419584492 -> HRIS HTTP 200
```

Jalurnya: WAHA → `wa-gateway/bridge.py` `do_POST` `/waha` (baris 363–373 versi
lama: `kena_it = payload.get("isGroup") or …` → `kirim_ke_manager_it`) →
`POST http://127.0.0.1:8080/api/internal/wa-incoming` (agent-dashboard
`handle_wa_incoming`) → orkestrator memilih agen → **balasan agen dikirim ke grup**
oleh jembatan. Balasan itulah yang berbunyi "rencana pengiriman" dan
"Surat Penawaran Resmi … #QUO/ISKOM/… Estimasi Total: Rp …/bulan … Status Stok:
Terverifikasi di gudang" (teks penawaran disusun di
`agent-dashboard/agents/sales_agent.py`, blok `QUOTATION_ISSUED`).

Bot HRIS (`BotWA.php`) jalur keduanya: karena `120363416419584492` terdaftar di
`agenGrupWa()`, agen "Bagas" juga BISA menjawab di grup bila namanya dipanggil.

## Aturan yang sekarang ditegakkan

Berlaku untuk **semua** permintaan dari grup:

1. Balas **tepat satu baris tetap** saat permintaan masuk:
   `Baik Pak, segera saya instruksikan ke tim terkait untuk perbaikan.`
2. Setelah itu bot **tidak mengerjakan/meneruskan apa pun sendiri** — buat laporan
   ke **Owner lewat chat pribadi (Telegram DM)** berisi *siapa, apa (kutipan pesan),
   jam, nomor grup* + **tiket antrean ACC yang sudah ada**
   (`POST /api/internal/approval`, kategori `PERMINTAAN_GRUP`).
3. Tidak pernah memuat **harga, penawaran/dokumen `QUO/…`, stok, atau estimasi biaya**
   — dan tidak menyusun rencana/menjanjikan jadwal.
4. Cukup **satu** balasan per permintaan; pesan menyusul **tidak** dibalas.
5. Selama menunggu ACC Owner bot **diam**.
6. Setelah pekerjaan **selesai & terverifikasi**, boleh **satu** baris tetap:
   `Silahkan di cek kembali pak, sudah di betulkan tim.`

Kedua templat itu **konfigurasi**, bukan kode:
`wa-gateway/templates_grup.json` (`terima`, `selesai`) — boleh diubah Owner, juga
dapat ditimpa lewat `BRIDGE_GRUP_TEMPLATE_TERIMA` / `BRIDGE_GRUP_TEMPLATE_SELESAI`.

## Perubahan

### A. `wa-gateway/bridge.py` — gerbang di jembatan (jalur yang menjawab grup)

Berkas ini **di luar repo** (aturan `docs/PAGAR-EDIT.md` §3.5: disalin sebagai
cadangan, diuji, baru dijalankan ulang). Cadangan:
`bridge.py.bak-gerbang-grup-YYYYmmdd-HHMMSS`.

- `/waha` (pesan masuk): bila `payload["isGroup"]` **dan** gerbang aktif
  (`BRIDGE_GERBANG_GRUP`, bawaan aktif) → `tangani_grup(payload)` lalu **berhenti**:
  tidak pernah memanggil `kirim_ke_manager_it`, jadi tidak ada agen yang menjawab
  grup. Pesan tetap dikirim ke HRIS dengan penanda `gerbangGrup: true` **hanya
  untuk dicatat** (jejak diskusi grup tetap ada).
- `tangani_grup()`: kunci per grup (`data/gerbang_grup.json`, mode 600).
  Permintaan pertama → balas **satu** baris `terima` + tiket ACC + Telegram DM ke
  Owner. Permintaan berikutnya selama menunggu ACC → **diam**, kutipannya
  ditambahkan ke laporan. Tidak ada harga/penawaran/rencana di mana pun.
- `lapor_owner_grup()`: memakai jalur notifikasi yang **sudah ada** —
  `hermes send -t telegram` (sama seperti `teruskan_laporan.py`).
- `POST /grup-selesai?token=…` (bertoken): setelah pekerjaan selesai &
  terverifikasi, kirim **satu** baris `selesai` dan buka gerbang untuk permintaan
  berikutnya. `{"dry_run": true}` = hanya mengembalikan teks templat (untuk uji).

### B. `app/Controllers/Erp/BotWA.php` — gerbang di bot HRIS (jalur kedua)

Blok `if ($isGroup && $agenGrup)` sekarang selalu **mencatat lalu berhenti**
(`$gerbangGrup = true`), jadi bot HRIS tidak pernah membalas permintaan grup —
termasuk saat nama agennya dipanggil. Menghormati penanda `gerbangGrup` dari
jembatan. Jalur lama tidak dihapus, hanya tidak dilewati selama gerbang aktif.

## Uji

- Uji gerbang jembatan (payload grup **tiruan**, semua pengirim nyata diganti
  pencatat di memori — tidak ada pesan yang benar-benar dikirim):
  `13 lulus / 0 gagal`, termasuk: balasan **identik** templat, pesan menyusul
  **tidak** dibalas, tiket ACC + DM Owner dibuat, **tidak ada** pola
  harga/penawaran/`QUO/`/stok/rencana, dan **sebelum** (gerbang mati) agen memang
  menjawab sendiri di grup (`QUOTATION_ISSUED`) sebagai bukti bug.
- `php -l app/Controllers/Erp/BotWA.php` → *No syntax errors detected*.

## Batas

Belum di-merge, belum di-deploy, dan layanan WA **belum** dijalankan ulang —
butuh ACC Owner. Setelah ACC: salin `bridge.py` ke produksi, `pm2 restart
wa-bridge`, lalu uji nyata dengan nomor uji lebih dulu.
