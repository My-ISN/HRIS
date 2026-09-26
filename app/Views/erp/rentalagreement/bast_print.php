<?php
// Nomor BAST turunan dari nomor invoice/perjanjian, supaya mudah dilacak balik ke transaksinya
$nomorBast = 'BAST-' . ($rental['invoice_number'] ?? $rental['rental_id']);
$namaPenyewa = strtoupper($rental['nama_pribadi'] ?: ($rental['nama_perusahaan'] ?: ($renter ? trim(($renter['first_name'] ?? '') . ' ' . ($renter['last_name'] ?? '')) : '-')));
$isPerusahaan = ($rental['jenis_sewa'] ?? '') === 'perusahaan';
$tanggalBast = $tanggalBast ?? date('Y-m-d');
$tanggalBastFmt = date('d F Y', strtotime($tanggalBast));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Surat Jalan / BAST</title>
    <meta charset="utf-8">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#e8e8e8; font-family:'Times New Roman',Times,serif; font-size:10pt; color:#000; line-height:1.45; }

        .page { width:210mm; min-height:297mm; margin:16px auto; background:#fff; box-shadow:0 0 16px rgba(0,0,0,.2); page-break-after:always; }
        .page:last-of-type { page-break-after:auto; }

        .kop    { height:5cm; border-bottom:2.5px double #000; position:relative; }
        .hint   { position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#ccc;font-size:8pt;font-style:italic; }

        .content { padding:5mm 14mm; }

        .judul { text-align:center; margin-bottom:1mm; }
        .judul h1 { font-size:13pt; font-weight:bold; text-transform:uppercase; letter-spacing:1px; }
        .judul .sub { font-size:9pt; color:#444; }

        hr.garis { border:none; border-top:1pt solid #000; margin:2.5mm 0; }
        hr.tipis  { border:none; border-top:.5pt solid #000; margin:2mm 0; }

        .detail { width:100%; border-collapse:collapse; font-size:9pt; margin-bottom:2mm; }
        .detail td { padding:1px 3px; vertical-align:top; }
        .detail .lbl { width:32mm; white-space:nowrap; }
        .detail .sep { width:3mm; text-align:center; }

        .intro { font-size:9.5pt; text-align:justify; margin:3mm 0 2mm; }

        .party-table { width:100%; border-collapse:collapse; font-size:9pt; margin-bottom:3mm; }
        .party-table td { vertical-align:top; padding:2mm; border:1px solid #999; }
        .party-table .party-label { font-size:8pt; font-weight:bold; text-transform:uppercase; color:#555; margin-bottom:1.5mm; letter-spacing:0.5px; }

        .item-table { width:100%; border-collapse:collapse; font-size:9pt; margin-bottom:3mm; }
        .item-table th, .item-table td { border:1px solid #000; padding:2mm 2mm; vertical-align:top; }
        .item-table th { background:#f0f0f0; font-size:8.5pt; text-transform:uppercase; text-align:center; }
        .item-table td.center { text-align:center; }
        .item-table .badge-cadangan { font-size:7.5pt; color:#666; font-style:italic; }

        .statement { font-size:9.5pt; text-align:justify; margin:2mm 0 4mm; }

        .ttd { display:flex; justify-content:space-between; margin-top:6mm; padding:0 10mm; }
        .ttd-box { text-align:center; font-size:9pt; width:45%; }
        .ttd-role { font-weight:bold; margin-bottom:1mm; }
        .ttd-space { height:22mm; position:relative; }
        .ttd-img { display:none; position:absolute; bottom:0; left:50%; transform:translateX(-50%); width:40mm; }
        .ttd-shown .ttd-img { display:block; }
        .ttd-name { font-weight:bold; border-bottom:1px solid #000; display:inline-block; min-width:52mm; padding-bottom:1px; }
        .ttd-note { font-size:7.5pt; color:#666; margin-top:1mm; }

        .toolbar { width:210mm; margin:0 auto; padding:8px 0; display:flex; gap:8px; }
        .toolbar button { padding:5px 14px; border-radius:5px; font-size:11px; cursor:pointer; border:1px solid #999; background:#fff; }
        .toolbar .primary { background:#000; color:#fff; border-color:#000; }

        @media print {
            body { background:#fff; }
            .toolbar { display:none !important; }
            .page { margin:0; box-shadow:none; width:100%; min-height:auto; page-break-after:avoid; }
            .kop { height:3.5cm !important; }
            .hint { display:none; }
            @page { size:A4; margin:0; }
        }
    </style>
</head>
<body>

<div class="toolbar" style="align-items:center;">
    <button class="primary" onclick="window.print()">🖨️ Print / PDF</button>
    <button onclick="toggleTTD()" id="btn-ttd">✍️ Tampilkan TTD</button>
    <button onclick="window.close()">✕ Tutup</button>
    <label style="display:flex; align-items:center; gap:5px; font-size:11px; font-family:Arial,sans-serif; margin-left:8px;">
        Tanggal Serah Terima:
        <input type="date" id="tgl-bast" value="<?= esc($tanggalBast) ?>" style="padding:4px 6px; border:1px solid #999; border-radius:5px; font-size:11px;">
        <button onclick="gantiTanggalBast()" style="padding:5px 10px; border-radius:5px; font-size:11px; cursor:pointer; border:1px solid #999; background:#fff;">Terapkan</button>
    </label>
</div>

<div class="page">
    <div class="kop"><div class="hint">[ Kop Surat — 5 cm ]</div></div>

    <div class="content">

        <div class="judul">
            <h1>Surat Jalan / Berita Acara Serah Terima</h1>
            <div class="sub">(BAST Unit Sewa Laptop)</div>
        </div>

        <hr class="tipis">

        <table class="detail">
            <tr>
                <td class="lbl">Nomor BAST</td><td class="sep">:</td>
                <td><strong><?= esc($nomorBast) ?></strong></td>
                <td class="lbl" style="width:32mm;">Referensi Perjanjian</td><td class="sep">:</td>
                <td><strong><?= esc($rental['invoice_number'] ?? '-') ?></strong></td>
            </tr>
            <tr>
                <td class="lbl">Tanggal Serah Terima</td><td class="sep">:</td>
                <td><?= esc($tanggalBastFmt) ?></td>
                <td class="lbl">Periode Sewa</td><td class="sep">:</td>
                <td>
                    <?= !empty($rental['invoice_date']) ? date('d M Y', strtotime($rental['invoice_date'])) : '-' ?>
                    s.d
                    <?= !empty($rental['invoice_due_date']) ? date('d M Y', strtotime($rental['invoice_due_date'])) : '-' ?>
                </td>
            </tr>
        </table>

        <div class="intro">
            Pada hari ini, <?= esc($tanggalBastFmt) ?>, kami yang bertanda tangan di bawah ini telah melaksanakan serah terima unit
            sebagaimana disebutkan dalam Surat Perjanjian Sewa Nomor <strong><?= esc($rental['invoice_number'] ?? '-') ?></strong>,
            dengan rincian sebagai berikut:
        </div>

        <table class="party-table">
            <tr>
                <td style="width:50%;">
                    <div class="party-label">Pihak Pertama (Penyedia Jasa)</div>
                    <strong>PT. ISKOM SARANA NUSANTARA</strong><br>
                    Jl. Bukti No. 29 B, RT/RW. 11/01, Kp. Makasar, Jakarta Timur, 13570<br>
                    Diwakili oleh: <strong>RIDWAN</strong>
                </td>
                <td style="width:50%;">
                    <div class="party-label">Pihak Kedua (Penerima)</div>
                    <strong><?= esc($namaPenyewa) ?></strong><br>
                    <?php if ($isPerusahaan && !empty($rental['jabatan'])): ?>
                        Jabatan: <?= esc($rental['jabatan']) ?><br>
                    <?php endif; ?>
                    <?php if (!empty($rental['whatsapp'])): ?>
                        WA/Telp: <?= esc($rental['whatsapp']) ?>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <div class="statement">
            Pihak Pertama telah menyerahkan, dan Pihak Kedua telah menerima serta memeriksa, unit-unit di bawah ini dalam
            keadaan baik, lengkap, dan berfungsi normal:
        </div>

        <table class="item-table">
            <thead>
                <tr>
                    <th style="width:6%;">No</th>
                    <th>Nama Unit</th>
                    <th style="width:14%;">Qty</th>
                    <th style="width:20%;">Barcode / SN</th>
                    <th style="width:20%;">Kondisi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($items as $it): ?>
                <tr>
                    <td class="center"><?= $no++ ?></td>
                    <td><?= esc($laptopNames[$it['laptop_id'] ?? ($rental['laptop_id'] ?? '')] ?? ($rental['laptop_id'] ?? '-')) ?></td>
                    <td class="center"><?= (int)($it['quantity'] ?? 1) ?> Unit</td>
                    <td class="center"><?= esc($serialNumber ?: '-') ?></td>
                    <td class="center">Baik</td>
                </tr>
                <?php endforeach; ?>
                <?php foreach ($laptopCadangan as $c): ?>
                <tr>
                    <td class="center"><?= $no++ ?></td>
                    <td><?= esc($c['nama_laptop'] ?? '-') ?> <span class="badge-cadangan">(Cadangan — tanpa biaya sewa)</span></td>
                    <td class="center"><?= (int)($c['qty'] ?? 0) ?> Unit</td>
                    <td class="center">-</td>
                    <td class="center">Baik</td>
                </tr>
                <?php endforeach; ?>
                <?php if (!empty($accessoriesNames)): ?>
                <tr>
                    <td class="center"><?= $no++ ?></td>
                    <td>Kelengkapan / Aksesoris: <?= esc(implode(', ', $accessoriesNames)) ?></td>
                    <td class="center">-</td>
                    <td class="center">-</td>
                    <td class="center">Baik</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="statement">
            Dengan ditandatanganinya Berita Acara ini, kedua belah pihak menyatakan bahwa serah terima di atas telah
            dilakukan dengan sebenar-benarnya. Pihak Kedua bertanggung jawab penuh atas unit-unit tersebut sejak
            Berita Acara ini ditandatangani, sesuai dengan Syarat dan Ketentuan pada Surat Perjanjian Sewa Nomor
            <?= esc($rental['invoice_number'] ?? '-') ?>. Berita Acara ini dibuat rangkap 2 (dua), masing-masing
            memiliki kekuatan hukum yang sama.
        </div>

        <div class="ttd">
            <div class="ttd-box">
                <div class="ttd-role">Yang Menyerahkan</div>
                <div>Pihak Pertama</div>
                <div class="ttd-space" id="sig-penyedia">
                    <img class="ttd-img" src="<?= base_url('uploads/signatures/ridwan_ttd.png') ?>" alt="TTD">
                </div>
                <div class="ttd-name">RIDWAN</div>
                <div class="ttd-note">PT. Iskom Sarana Nusantara</div>
            </div>
            <div class="ttd-box">
                <div class="ttd-role">Yang Menerima</div>
                <div>Pihak Kedua</div>
                <div class="ttd-space"></div>
                <div class="ttd-name"><?= esc($namaPenyewa) ?></div>
                <?php if ($isPerusahaan && !empty($rental['jabatan'])): ?>
                <div class="ttd-note">(<?= esc($rental['jabatan']) ?>)</div>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<script>
function gantiTanggalBast() {
    var v = document.getElementById('tgl-bast').value;
    if (!v) return;
    var url = new URL(window.location.href);
    url.searchParams.set('tanggal', v);
    window.location.href = url.toString();
}

function toggleTTD() {
    var box = document.getElementById('sig-penyedia');
    box.classList.toggle('ttd-shown');
    document.getElementById('btn-ttd').textContent =
        box.classList.contains('ttd-shown') ? '✍️ Sembunyikan TTD' : '✍️ Tampilkan TTD';
}
</script>
</body>
</html>
