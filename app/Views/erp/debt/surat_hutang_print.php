<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Perjanjian Pengakuan Hutang - <?= esc($rental['invoice_number'] ?? '') ?></title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { background:#e8e8e8; font-family:'Times New Roman',Times,serif; font-size:11pt; color:#000; line-height:1.5; }

.toolbar { width:210mm; margin:10px auto 0; padding:5px 0; display:flex; gap:8px; }
.toolbar button { padding:7px 18px; border-radius:6px; font-size:12px; cursor:pointer; border:1px solid #ccc; background:#fff; font-weight:600; }
.toolbar .primary { background:#dc2626; color:#fff; border-color:#dc2626; }

.page { width:210mm; min-height:297mm; margin:12px auto; background:#fff; box-shadow:0 0 16px rgba(0,0,0,.15); padding:18mm 20mm 15mm; }

.judul { text-align:center; margin-bottom:6mm; }
.judul h1 { font-size:12.5pt; font-weight:bold; text-transform:uppercase; letter-spacing:0.5px; line-height:1.3; }
.judul .nomor { font-size:11pt; margin-top:2mm; }

.pasal-title { font-weight:bold; font-size:11pt; margin-top:4mm; margin-bottom:1.5mm; text-transform:uppercase; }
.sub-title { font-weight:bold; font-size:10.5pt; margin-top:2mm; margin-bottom:1mm; text-transform:uppercase; }

.table-identitas { width:100%; border-collapse:collapse; margin-bottom:3mm; font-size:11pt; }
.table-identitas td { padding:1px 3px; vertical-align:top; }
.table-identitas td.label { width:36mm; }
.table-identitas td.colon { width:4mm; text-align:center; }

.table-pasal3 { width:100%; border-collapse:collapse; margin:2mm 0 3mm; font-size:11pt; }
.table-pasal3 td { padding:2px 3px; vertical-align:top; }
.table-pasal3 td.label { width:58mm; }
.table-pasal3 td.colon { width:4mm; text-align:center; }

p.body-text { font-size:11pt; text-align:justify; margin-bottom:2mm; }
ul.list-jam { padding-left:6mm; margin-bottom:2mm; }
ul.list-jam li { margin-bottom:1mm; }

.ttd-section { display:flex; justify-content:space-between; margin-top:10mm; padding:0 5mm; }
.ttd-box { text-align:center; width:65mm; font-size:11pt; }
.ttd-space { height:22mm; }
.ttd-name { font-weight:bold; }

@media print {
    body { background:#fff; }
    .toolbar { display:none !important; }
    .page { margin:0; box-shadow:none; width:100%; min-height:auto; padding:12mm 15mm; }
    @page { size:A4; margin:0; }
}
</style>
</head>
<body>

<div class="toolbar">
    <button class="primary" onclick="window.print()">🖨️ Print / PDF</button>
    <button onclick="window.close()">✕ Tutup</button>
</div>

<div class="page">
    <?php
    // Formatting variables
    $nomorSurat = 'SPH/ISN/' . sprintf('%03d', $debt['debt_id'] ?? $rental['rental_id']) . '/' . date('m/Y', strtotime($debt['created_at'] ?? 'now'));
    
    $namaPenyewa = $rental['jenis_sewa'] === 'perusahaan'
        ? ($rental['nama_perusahaan'] ?? '-')
        : ($rental['nama_pribadi'] ?? (!empty($renter) ? trim(($renter['first_name'] ?? '') . ' ' . ($renter['last_name'] ?? '')) : '-'));
    if (empty($namaPenyewa)) { $namaPenyewa = '-'; }

    $nikPenyewa = $rental['jenis_sewa'] === 'perusahaan'
        ? ($rental['npwp'] ?? '-')
        : ($rental['nik_pribadi'] ?? '-');
    if (empty($nikPenyewa)) { $nikPenyewa = '-'; }

    $ttlPenyewa = $rental['ttl'] ?? $renter['date_of_birth'] ?? '-';
    if (empty($ttlPenyewa)) { $ttlPenyewa = '-'; }

    $pekerjaanPenyewa = $rental['pekerjaan'] ?? $renter['job_title'] ?? '-';
    if (empty($pekerjaanPenyewa)) { $pekerjaanPenyewa = '-'; }

    $alamatKtpArr = array_filter([
        $rental['alamat_ktp'] ?? '',
        $rental['desa_ktp'] ?? '',
        $rental['kecamatan_ktp'] ?? '',
        $rental['kabupaten_ktp'] ?? '',
        $rental['provinsi_ktp'] ?? '',
    ]);
    $alamatKTP = !empty($alamatKtpArr) ? implode(', ', $alamatKtpArr) : ($renter['address_1'] ?? '-');

    $alamatDomArr = array_filter([
        $rental['domisili'] ?? '',
        $rental['desa_current'] ?? '',
        $rental['kecamatan_current'] ?? '',
        $rental['kabupaten_current'] ?? '',
        $rental['provinsi_current'] ?? '',
    ]);
    $alamatDomisili = !empty($alamatDomArr) ? implode(', ', $alamatDomArr) : ($renter['address_2'] ?? $alamatKTP);

    $noHPPenyewa = $rental['whatsapp'] ?? $renter['contact_number'] ?? '-';

    $totalHutang    = (float)($debt['total_amount'] ?? 0);
    $biayaGantiRugi = (float)($debt['ganti_rugi'] ?? 0);
    if ($biayaGantiRugi > 0 && $biayaGantiRugi <= $totalHutang) {
        $biayaSewa = max(0, $totalHutang - $biayaGantiRugi);
    } else {
        $biayaSewa   = (float)($rental['harga_harian'] ?? 0) * (int)($rental['lama_sewa'] ?? 0);
        if ($biayaSewa > $totalHutang || $biayaSewa <= 0) {
            $biayaSewa = 0;
        }
        $biayaGantiRugi = max(0, $totalHutang - $biayaSewa);
    }

    ?>

    <div class="judul">
        <h1>SURAT PERJANJIAN PENGAKUAN HUTANG DAN KESEPAKATAN PEMBAYARAN CICILAN</h1>
        <div class="nomor">Nomor : <?= esc($nomorSurat) ?></div>
    </div>

    <div class="pasal-title">PASAL 1 - IDENTITAS PARA PIHAK</div>

    <div class="sub-title">PIHAK PERTAMA</div>
    <table class="table-identitas">
        <tr>
            <td style="width:100%" colspan="3">Divisi Penagihan – Istana Komputer</td>
        </tr>
        <tr>
            <td class="label">Penanggung Jawab</td>
            <td class="colon">:</td>
            <td>Ridwan</td>
        </tr>
        <tr>
            <td class="label">No HP</td>
            <td class="colon">:</td>
            <td>0895-3843-14416</td>
        </tr>
    </table>

    <div class="sub-title">PIHAK KEDUA</div>
    <table class="table-identitas">
        <tr>
            <td class="label">Nama</td>
            <td class="colon">:</td>
            <td><strong><?= esc($namaPenyewa) ?></strong></td>
        </tr>
        <tr>
            <td class="label">NIK</td>
            <td class="colon">:</td>
            <td><?= esc($nikPenyewa) ?></td>
        </tr>
        <tr>
            <td class="label">TTL</td>
            <td class="colon">:</td>
            <td><?= esc($ttlPenyewa) ?></td>
        </tr>
        <tr>
            <td class="label">Pekerjaan</td>
            <td class="colon">:</td>
            <td><?= esc($pekerjaanPenyewa) ?></td>
        </tr>
        <tr>
            <td class="label">Alamat KTP</td>
            <td class="colon">:</td>
            <td><?= esc($alamatKTP) ?></td>
        </tr>
        <tr>
            <td class="label">Alamat Domisili</td>
            <td class="colon">:</td>
            <td><?= esc($alamatDomisili) ?></td>
        </tr>
        <tr>
            <td class="label">No HP</td>
            <td class="colon">:</td>
            <td><?= esc($noHPPenyewa) ?></td>
        </tr>
    </table>

    <div class="pasal-title">PASAL 2</div>
    <p class="body-text">
        PIHAK KEDUA telah menyewa laptop milik PIHAK PERTAMA.<br>
        Selama masa sewa, laptop mengalami kehilangan dan/atau kondisi lain yang mengakibatkan PIHAK KEDUA berkewajiban memberikan ganti rugi atas perangkat tersebut.
    </p>

    <div class="pasal-title">PASAL 3</div>
    <table class="table-pasal3">
        <tr>
            <td class="label">Biaya Penggantian Laptop</td>
            <td class="colon">:</td>
            <td>Rp <?= number_format($biayaGantiRugi, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td class="label">Pelunasan Biaya Sewa Laptop</td>
            <td class="colon">:</td>
            <td>Rp <?= number_format($biayaSewa, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td class="label"><strong>TOTAL HUTANG</strong></td>
            <td class="colon">:</td>
            <td><strong>Rp <?= number_format($totalHutang, 0, ',', '.') ?></strong></td>
        </tr>
    </table>

    <div class="pasal-title">PASAL 4</div>
    <p class="body-text">
        Pembayaran dilakukan secara cicilan sesuai data pada Menu Hutang.<br>
        Pembayaran hanya ke:<br>
        <strong>Bank Jago Syariah</strong><br>
        No. Rekening: <strong>504635198827</strong><br>
        a.n. <strong>Ayu Suci Lestari</strong>
    </p>

    <div class="pasal-title">PASAL 5</div>
    <p class="body-text">Jaminan yang telah diterima:</p>
    <ul class="list-jam">
        <li>KTP</li>
        <?php if (!empty($rental['jaminan_tambahan'])): ?>
            <li><?= esc($rental['jaminan_tambahan']) ?></li>
        <?php else: ?>
            <li>Ijazah Madrasah Aliyah</li>
            <li>Akta Kelahiran</li>
        <?php endif; ?>
    </ul>
    <p class="body-text">Seluruh dokumen dikembalikan setelah pembayaran lunas.</p>

    <div class="pasal-title">PASAL 6</div>
    <p class="body-text">Wanprestasi apabila tidak memenuhi kewajiban pembayaran atau memberikan data tidak benar.</p>

    <div class="pasal-title">PASAL 7</div>
    <p class="body-text">Perubahan cicilan hanya berdasarkan kesepakatan dan dicatat pada sistem.</p>

    <div class="pasal-title">PASAL 8</div>
    <p class="body-text">Perjanjian berlaku sampai seluruh kewajiban dinyatakan lunas.</p>

    <div class="ttd-section">
        <div class="ttd-box">
            <div>PIHAK PERTAMA</div>
            <div class="ttd-space"></div>
            <div class="ttd-name">Ridwan</div>
        </div>
        <div class="ttd-box">
            <div>PIHAK KEDUA</div>
            <div class="ttd-space"></div>
            <div class="ttd-name"><?= esc($namaPenyewa) ?></div>
        </div>
    </div>
</div>

</body>
</html>
