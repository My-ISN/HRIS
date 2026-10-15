# Geocoding dibatasi wilayah layanan (perbaikan salah-cocok nama tempat)

Tiket: `rental-public/calculate-shipping` salah memilih kandidat geocode saat kueri
hanya menyebut NAMA TEMPAT tanpa wilayah (laporan IT Manager, 15 Okt 2026).

## Akar masalah

Endpoint publik punya jalur geocode sendiri: satu kueri, `limit=1` Nominatim
(`cariLokasi`), lalu dipilih kandidat dengan skor tertinggi yang diberi **bobot
tingkat wilayah tanpa syarat** — jadi kandidat "kelurahan" mana pun mendapat skor
meski tidak ada satu kata alamat pun yang cocok. Akibat nyata:

| alamat | SEBELUM (produksi) | SESUDAH (uji lokal, jalur sama) |
|---|---|---|
| `Cibubur, Jakarta Timur` | 12,2 km · 1 - 20 km · **tidak** luar | 12,2 km · 1 - 20 km · tidak luar |
| `Cikarang` | **121,5 km** · 29 - 35 km · luar | 37,1 km · 29 - 35 km · luar |
| `Bekasi` | 44,4 km · 29 - 35 km · luar | 19,5 km · 1 - 20 km · tidak luar |
| `Depok` | **528,8 km** · 29 - 35 km · luar | 20,6 km · 29 - 35 km · luar ₍₁₎ |
| `Tangerang` | 39,0 km · 29 - 35 km · luar | 39,0 km · 29 - 35 km · luar |
| `Bandung` | 178,1 km · 29 - 35 km · luar | 157,2 km · 29 - 35 km · luar |
| `indomart lantai 1` | status gagal | status gagal (tetap ditolak) |
| *(kosong)* | status gagal | status gagal |

Jarak SESUDAH = `GeocoderAlamat::geocode()` + rute OSRM dari kantor (jalur yang sama
dengan `calculate-shipping`); jarak SEBELUM = respons endpoint produksi. Rentang tier
dibaca dari produksi (`1 - 20 km`, `21 - 28 km`, `29 - 35 km`; di atas 35 km tetap
tier terakhir dengan `is_out_of_range = true`). Rumus tarif tidak diubah sama sekali.

## Aturan baru (satu logika: `app/Libraries/GeocoderAlamat.php`)

1. **Bias wilayah.** Kueri tanpa nama wilayah dicari dengan `countrycodes=id` +
   `viewbox` kotak Jabodetabek + `bounded=0`; hasil di luar kotak **ditolak**.
   Kueri yang menyebut wilayah lain eksplisit (`Bandung`, `Jawa Timur`, `Medan`, …)
   dicari tanpa pembatasan kotak dan hasil aslinya dipakai.
2. **Tolak yang tidak masuk akal.** Kecocokan lemah (skor < 4, sama dengan bot WA)
   dan kandidat di luar kotak / di luar ~100 km untuk kueri tanpa wilayah dibuang.
3. **Pilih kandidat terdekat yang wajar.** Wilayah layanan diutamakan; di antara
   skor yang sepadan (selisih ≤ 2) dipilih yang terdekat — bukan kandidat pertama.
   Perlu karena poligon "Kab Bekasi" (skor 6, 32,7 km) mengalahkan kota "Bekasi"
   (skor 4, 13,6 km).
4. **Gagal yang jelas.** Tidak ada kandidat wajar → status gagal dengan alasan
   (`luar_wilayah_layanan` / `tidak_ditemukan`), bukan tier ongkir dari angka jauh.

Catatan: kandidat Cikarang yang benar memang jatuh **37,1 km**, sedikit di atas batas
layanan 35 km — jadi `is_out_of_range = true` kini berasal dari jarak yang benar,
bukan dari kandidat salah 121,5 km. Bila Cikarang ingin dilayani, itu keputusan
batas/tarif (di luar perubahan ini).

₍₁₎ Temuan lain, **bukan** dari perubahan geocoding ini: baris tarif `biaya_kirim`
punya celah antara `1 - 20 km` (maks 20) dan `21 - 28 km` (min 21), sehingga jarak
20,1–21,0 km jatuh ke tier terakhir dengan `is_out_of_range = true`. Dibuktikan
dengan memanggil endpoint memakai `lat`/`lng` langsung (geocode dilewati):
`?lat=-6.2664&lng=106.9983` → 20,5 km, tier `29 - 35 km`, `is_out_of_range=true`.
Perbaikan celah tier itu menyentuh tarif, jadi tidak dikerjakan di sini — perlu
tiket sendiri.

## Uji

```bash
php tests/unit/geocode_wilayah_test.php          # 33 pemeriksaan, tanpa jaringan
php tests/unit/geocode_wilayah_test.php --live   # uji lapangan Nominatim/Photon/OSRM
```
