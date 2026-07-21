<?php
$biayaAdmin = $biayaAdmin ?? 7000;
if (isset($totalPrice) && ($totalPrice % 10000 === 7000 || $totalPrice % 1000 === 700)) {
    $totalPrice -= $biayaAdmin;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Surat Perjanjian Sewa Laptop</title>
    <meta charset="utf-8">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#e8e8e8; font-family:'Times New Roman',Times,serif; font-size:10pt; color:#000; line-height:1.45; }

        .page { width:210mm; min-height:297mm; margin:16px auto; background:#fff; box-shadow:0 0 16px rgba(0,0,0,.2); page-break-after:always; }
        .page:last-of-type { page-break-after:auto; }

        .kop    { height:5cm; border-bottom:2.5px double #000; position:relative; }
        .footer { height:5cm; border-top:2.5px double #000; position:relative; }
        .hint   { position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#ccc;font-size:8pt;font-style:italic; }

        .content { padding:4mm 14mm 3mm; }

        /* Judul */
        .judul { text-align:center; margin-bottom:2.5mm; }
        .judul h1 { font-size:12pt; font-weight:bold; text-transform:uppercase; letter-spacing:1px; }

        /* Info baris 2 kolom */
        .info-row { display:flex; gap:0; font-size:9pt; margin-bottom:1mm; }
        .info-col { flex:1; }
        .info-col .lbl { display:inline-block; min-width:36mm; }

        hr.garis { border:none; border-top:1pt solid #000; margin:2.5mm 0; }
        hr.tipis  { border:none; border-top:.5pt solid #000; margin:1.5mm 0; }

        .intro { font-size:9pt; text-align:justify; margin-bottom:2mm; }

        /* Detail 3 kolom */
        .detail { width:100%; border-collapse:collapse; font-size:9pt; margin-bottom:2mm; }
        .detail td { padding:0.8px 3px; vertical-align:top; }
        .detail .lbl { width:28mm; white-space:nowrap; }
        .detail .sep { width:3mm; text-align:center; }
        .detail .val { width:26mm; white-space:nowrap; }
        .detail .gap { width:3mm; }

        /* Pasal */
        .pasal-list { font-size:9pt; }
        .pasal-list ol { padding-left:7mm; }
        .pasal-list ol li { text-align:justify; margin-bottom:0.5mm; line-height:1.35; }

        /* TTD */
        .ttd { display:flex; justify-content:space-between; margin-top:4mm; padding:0 10mm; }
        .ttd-box { text-align:center; font-size:9pt; }
        .ttd-space { height:20mm; position:relative; }
        .ttd-img { display:none; position:absolute; bottom:0; left:50%; transform:translateX(-50%); width:40mm; }
        .ttd-shown .ttd-img { display:block; }
        .ttd-name { font-weight:bold; border-bottom:1px solid #000; display:inline-block; min-width:48mm; padding-bottom:1px; }

        /* Toolbar */
        .toolbar { width:210mm; margin:0 auto; padding:8px 0; display:flex; gap:8px; }
        .toolbar button { padding:5px 14px; border-radius:5px; font-size:11px; cursor:pointer; border:1px solid #999; background:#fff; }
        .toolbar .primary { background:#000; color:#fff; border-color:#000; }

        @media print {
            body { background:#fff; }
            .toolbar { display:none !important; }
            .page { margin:0; box-shadow:none; width:100%; min-height:auto; page-break-after:avoid; }
            .kop { height:3.5cm !important; }
            .footer { height:2cm !important; }
            .hint { display:none; }
            @page { size:A4; margin:0; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <button class="primary" onclick="window.print()">🖨️ Print / PDF</button>
    <button onclick="toggleTTD()" id="btn-ttd">✍️ Tampilkan TTD</button>
    <button onclick="window.close()">✕ Tutup</button>
</div>

<div class="page">
    <div class="kop"><div class="hint">[ Kop Surat — 5 cm ]</div></div>

    <div class="content">

        <div class="judul"><h1>Surat Perjanjian Sewa Laptop</h1></div>

        <hr class="tipis">

        <div class="info-row">
            <div class="info-col"><span class="lbl">Nomor Perjanjian</span>: <strong><?= esc($rental['invoice_number']) ?></strong></div>
            <div class="info-col"><span class="lbl">Tanggal Sewa</span>: <?= !empty($rental['invoice_date']) ? date('d F Y', strtotime($rental['invoice_date'])) : '-' ?> s.d <?= !empty($rental['invoice_due_date']) ? date('d F Y', strtotime($rental['invoice_due_date'])) : '-' ?></div>
        </div>
        <div class="info-row">
            <div class="info-col"><span class="lbl">Penyewa</span>: <strong><?= esc(strtoupper($rental['nama_pribadi'] ?: ($rental['nama_perusahaan'] ?: ($renter ? $renter['first_name'].' '.$renter['last_name'] : '-')))) ?></strong></div>
            <div class="info-col"><span class="lbl">Pihak Istana Komputer</span>: <strong>RIDWAN</strong></div>
        </div>

        <hr class="tipis">

        <p class="intro">Penyewa dengan ini sepakat untuk menyewa laptop dari <strong>Istana Komputer / PT. ISKOM SARANA NUSANTARA</strong> dengan Obyek Sewa, Waktu Sewa dan Biaya Sewa sebagai berikut:</p>

        <!-- Detail 3 kolom per baris -->
        <table class="detail">
            <tr>
                <td class="lbl" style="white-space:nowrap">Jenis / Merek</td><td class="sep">:</td>
                <td class="val"><?= esc($laptopNames[$rental['laptop_id']] ?? 'Laptop') ?></td>
                <td class="gap"></td>
                <td class="lbl" style="white-space:nowrap">Jumlah Unit</td><td class="sep">:</td>
                <td class="val" style="white-space:nowrap"><?= $qty ?> Unit</td>
                <td class="gap"></td>
                <td class="lbl" style="white-space:nowrap">Lama Sewa</td><td class="sep">:</td>
                <td style="white-space:nowrap"><?= $totalHari ?> hari</td>
            </tr>
            <tr>
                <td class="lbl" style="white-space:nowrap">Harga Sewa</td><td class="sep">:</td>
                <td class="val" style="white-space:nowrap"><strong>Rp. <?= number_format($totalPrice, 0, ',', '.') ?></strong></td>
                <td class="gap"></td>
                <td class="lbl" style="white-space:nowrap">Biaya Kirim</td><td class="sep">:</td>
                <td class="val" style="white-space:nowrap">Rp. <?= number_format($biayaKirim ?? 0, 0, ',', '.') ?></td>
                <td class="gap"></td>
                <td class="lbl" style="white-space:nowrap">Biaya Admin</td><td class="sep">:</td>
                <td class="val" style="white-space:nowrap">Rp. <?= number_format($biayaAdmin ?? 7000, 0, ',', '.') ?></td>
            </tr>
            <tr>
                <td class="lbl" style="white-space:nowrap">Tipe Pengiriman</td><td class="sep">:</td>
                <td class="val" style="white-space:nowrap"><?= esc($rental['tipe_pengiriman'] ?? '-') ?></td>
                <td class="gap"></td>
                <td class="lbl" style="white-space:nowrap"><strong>Total Bayar</strong></td><td class="sep">:</td>
                <td class="val" style="white-space:nowrap"><strong>Rp. <?= number_format($grandTotal ?? $totalPrice, 0, ',', '.') ?></strong></td>
                <td class="gap"></td>
                <?php if (!empty($jaminanNames)): ?>
                <td class="lbl" style="white-space:nowrap">Jaminan</td><td class="sep">:</td>
                <td class="val"><?= esc(implode(', ', $jaminanNames)) ?></td>
                <?php else: ?>
                <td colspan="3"></td>
                <?php endif; ?>
            </tr>
            <tr>
                <td class="lbl" style="white-space:nowrap">Barcode Unit</td><td class="sep">:</td>
                <td colspan="3"><?= esc($rental['barcode'] ?: '-') ?></td>
                <td class="gap"></td>
                <td class="lbl" style="white-space:nowrap">No. Seri (SN)</td><td class="sep">:</td>
                <td colspan="3"><?= esc($serialNumber ?? '-') ?></td>
            </tr>
            <?php if (!empty($accessoriesNames)): ?>
            <tr>
                <td class="lbl" style="white-space:nowrap">Aksesoris</td><td class="sep">:</td>
                <td colspan="3"><?= esc(implode(', ', $accessoriesNames)) ?></td>
                <td class="gap"></td>
                <td class="lbl" style="white-space:nowrap">Biaya Aksesoris</td><td class="sep">:</td>
                <td colspan="3">Rp. <?= number_format($accessoriesTotal ?? 0, 0, ',', '.') ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td class="lbl" style="white-space:nowrap">Deposit</td><td class="sep">:</td>
                <td colspan="9">Rp. 700.000 <span style="font-size:8pt;color:#666;">(dikembalikan saat laptop dikembalikan)</span></td>
            </tr>
        </table>

        <hr class="tipis">

        <!-- Pasal -->
        <div class="pasal-list">
            <ol>
                <?php if (!empty($agreementPoints)): ?>
                    <?php foreach ($agreementPoints as $point): ?>
                    <li><?= nl2br(html_entity_decode(esc($point['description']))) ?></li>
                    <?php endforeach; ?>
                <?php else: ?>
                <li>Syarat dan ketentuan belum diatur melalui menu Agreement List.</li>
                <?php endif; ?>
            </ol>
        </div>

        <!-- TTD -->
        <div class="ttd">
            <div class="ttd-box">
                <div style="margin-bottom:1mm;">Penyewa</div>
                <div class="ttd-space"></div>
                <div class="ttd-name"><?= esc($rental['nama_pribadi'] ?: ($rental['nama_perusahaan'] ?: '......................')) ?></div>
            </div>
            <div class="ttd-box" id="sig-penyedia">
                <div style="margin-bottom:1mm;">Pihak Istana Komputer</div>
                <div class="ttd-space">
                    <img class="ttd-img" src="<?= base_url('uploads/signatures/ridwan_ttd.png') ?>" alt="TTD">
                </div>
                <div class="ttd-name">RIDWAN</div>
            </div>
        </div>

    </div>

</div>

<script>
function toggleTTD() {
    var box = document.getElementById('sig-penyedia');
    box.classList.toggle('ttd-shown');
    document.getElementById('btn-ttd').textContent =
        box.classList.contains('ttd-shown') ? '✍️ Sembunyikan TTD' : '✍️ Tampilkan TTD';
}
</script>
</body>
</html>
