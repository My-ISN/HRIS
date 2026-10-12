# Pagar & Aturan Pengubahan Kode

Tujuan: **tidak ada perubahan yang salah atau tidak perlu sampai ke produksi.**
Dokumen ini berlaku untuk agen maupun siapa pun yang bekerja di repo ini.

## 1. Pagar otomatis (mesin yang menegakkan, bukan ingatan)

| Pagar | Di mana | Menolak apa |
|---|---|---|
| Pagar sebelum push | `.git/hooks/pre-push` | berkas terlarang, sintaks PHP rusak, penanda konflik, kredensial, perubahan ≥600 baris |
| Pagar sebelum gabung | `merge_otomatis.py` (tiap 10 menit) | berkas di luar daftar izin, sintaks rusak, kredensial, perubahan berbau bisnis tanpa ACC Owner |
| Verifikasi produksi | `merge_otomatis.py` | setelah gabung, webhook produksi diuji; hanya 5xx/tidak terjawab yang dianggap bot rusak |
| Pembatalan otomatis | `merge_otomatis.py` | bot tidak sehat setelah gabung → `git revert` + push, produksi kembali sehat |
| Pemantau bot | `pantau_bot_kesehatan.py` (5 menit) | bot yang tidak menjawab terdeteksi tanpa menunggu Owner |
| Pemindai kredensial | `.github/workflows/security-check.yml` | kredensial di baris baru setiap pull request |

Daftar berkas yang boleh digabung otomatis: `app/`, `public/`, `docs/`, `tools/`,
`tests/`. Di luar itu (dependensi, konfigurasi, alur CI) **selalu** lewat ACC Owner.

## 2. Berkas yang TIDAK boleh disentuh tanpa ACC Owner

- `.env` dan semua berkas kredensial
- `.github/**` (alur CI/deploy)
- `writable/**` (log, cache, upload, sesi di server)
- `vendor/**`, `node_modules/**`
- `public/bot/bot_config.json` (konfigurasi bot di server)
- Berkas apa pun yang mengubah **aturan bisnis**: harga, diskon, denda, deposit, syarat sewa, kebijakan pengembalian

Perubahan pada berkas bisnis **wajib** melewati ACC Owner di dashboard (tab Persetujuan Agen AI).

## 3. Aturan kerja wajib

1. **Satu perubahan = satu cabang = satu tiket.** Jangan mencampur perbaikan berbeda.
2. **`php -l` dulu sebelum push.** Sisa baris seperti `];` pernah membuat bot mati ~9 jam; pagar ini menangkapnya.
3. **Jangan pernah pakai `--no-verify`** untuk melewati pagar. Kalau pagar menolak, kodenya yang salah — bukan pagarnya.
4. **Jangan mengubah berkas yang tidak diminta.** Perbaikan sebatas akar masalah; kalau menemukan masalah lain, buat tiket baru.
5. **Berkas produksi di luar repo** (mis. `~/wa-gateway/bridge.py`): salin dulu sebagai cadangan, uji, baru jalankan ulang, lalu verifikasi hasilnya.
6. **Setelah deploy, produksi diverifikasi nyata** lewat jalur asli (pesan uji ke webhook), bukan disimpulkan dari "sepertinya sudah jalan".
7. **Setiap laporan menyebut bukti**: nomor perkara, jam, baris log, atau perintah yang dijalankan.
8. **Verifikasi sebelum push, bukan sesudah.** Perubahan hanya digabung kalau ada bukti uji yang bisa diperiksa ulang.

## 4. Kalau ada yang tetap salah

1. Produksi dikembalikan ke versi sehat lebih dulu (`git revert`) supaya pelanggan terlayani.
2. Baru diagnosis — memakai alat yang menghasilkan bukti (penangkap error fatal di log bot, uji regresi, bandingkan hasil).
3. Penyebabnya dicatat di tiket yang sama, dan pagarnya ditambah supaya tidak bisa terulang.

## 5. Memasang pagar di mesin baru

```bash
cp tools/pagar-pre-push.sh .git/hooks/pre-push
chmod +x .git/hooks/pre-push
```

Folder `.git/hooks` tidak ikut `git clone`, jadi langkah ini wajib dijalankan setiap
kali repo di-clone ulang — termasuk bila pagar ini dipasang di mesin atau alur lain.

## 6. Wilayah kerja per agen (tidak boleh saling menyerobot)

Setiap perubahan otomatis wajib menyebut **agen pelaksananya** di berkas penanda.
Pagar merge memeriksa berkas yang diubah terhadap wilayah agen itu:

| Agen | Boleh menyentuh |
|---|---|
| Wafi (AGENT-DEV-01) | `app/**`, `tests/**` |
| Bot & Otomasi (AGENT-BOT-01) | `app/Controllers/Erp/BotWA.php`, `public/**` |
| Bagas (AGENT-QA-01) | `tests/**`, `docs/**` — **tidak boleh** menulis kode aplikasi |
| Ismail (AGENT-SEC-01) | `docs/**`, `tools/**` |
| Sysadmin (AGENT-SYS-01) | `tools/**`, `docs/**` |
| IT Manager (AGENT-ITM-01) | `docs/**` |
| Di luar daftar | `docs/**`, `tools/**` |

Alasannya bukan birokrasi: **penguji yang boleh mengubah kode yang ia uji berarti
tidak ada penguji.** Begitu juga Ismail dan Sysadmin — mereka menyiapkan perkakas dan
catatan, sedangkan perubahan kode diserahkan ke Wafi supaya tetap ada satu penulis kode
yang jejaknya rapi.

## 7. Pemeriksaan tambahan sebelum perubahan masuk

1. **Berkas penanda wajib lengkap**: `kategori`, `tiket`, `agen`, `ringkas`, dan `uji`.
   Tanpa `uji`, tidak ada bukti apa yang sudah diuji — dan itu yang membedakan
   "sudah dikerjakan" dari "sudah terbukti".
2. **Perubahan pada bot pelanggan (`BotWA.php`) wajib menyebut kasus nyata** di kolom
   `uji`, bukan "sudah dites".
3. **Kode berbahaya ditolak**: `eval`, `shell_exec`, `passthru`, `proc_open`, `popen`,
   `base64_decode` pada baris baru — baik saat push maupun saat merge.
4. **Batas ukuran**: lebih dari 250 baris baru dalam sekali perubahan tidak digabung
   otomatis; perubahan besar wajib ditinjau manusia.
5. **Mengubah `BotWA.php` tanpa berkas penanda tidak bisa dipush** — jejak tiket, agen,
   dan bukti ujinya wajib ikut.

## 8. Riwayat commit tidak boleh dipercaya sebagai sumber isi

Pernah terjadi: sebuah cabang digabung lalu dibatalkan otomatis, sehingga commit-nya
tetap menjadi leluhur `main` padahal isinya sudah tidak ada. Alat yang menilai dari
riwayat akan menyimpulkan "sudah selesai" (perbaikan hilang selamanya), dan alat yang
"memulihkan" dengan menyalin berkas dari cabang lama hampir menimpa `BotWA.php` dengan
versi lama. Aturannya: **yang menentukan adalah perbandingan berkas terhadap `main`**,
dibatasi ke perubahan milik cabang itu sendiri.
