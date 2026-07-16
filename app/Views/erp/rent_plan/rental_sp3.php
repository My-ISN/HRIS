<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>SP-3 / Somasi - <?= esc($rental['invoice_number']) ?></title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { background:#e8e8e8; font-family:'Times New Roman',Times,serif; font-size:11.5pt; color:#000; line-height:1.7; }
.page { width:210mm; min-height:297mm; margin:16px auto; background:#fff; box-shadow:0 0 16px rgba(0,0,0,.2); }
.kop { height:5cm; border-bottom:3px double #000; position:relative; }
.kop-hint { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#ccc; font-size:9pt; font-style:italic; }
.content { padding:8mm 20mm 6mm; }
.judul { text-align:center; margin-bottom:5mm; }
.judul h1 { font-size:13pt; font-weight:bold; text-transform:uppercase; letter-spacing:1px; }
.judul .nomor { font-size:11pt; margin-top:2mm; }
hr.tipis { border:none; border-top:0.5px solid #000; margin:3mm 0; }
hr.tebal { border:none; border-top:1.5px solid #000; margin:3mm 0; }
.penerima table { border-collapse:collapse; font-size:11pt; }
.penerima td { padding:1px 5px; vertical-align:top; }
.penerima td:first-child { width:35mm; }
.penerima td:nth-child(2) { width:5mm; }
.section-title { font-weight:bold; text-decoration:underline; font-size:11.5pt; margin:4mm 0 2mm; }
.box-klausul { border:2px solid #000; padding:4mm 6mm; margin:4mm 0; font-size:11pt; text-align:justify; }
p.body { font-size:11pt; text-align:justify; margin-bottom:3mm; }
ol.legal { padding-left:7mm; font-size:11pt; }
ol.legal li { margin-bottom:2mm; text-align:justify; }
.field-line { border-bottom:1px solid #000; display:inline-block; min-width:60mm; margin-left:2mm; }
.ttd-section { display:flex; justify-content:space-between; margin-top:6mm; padding:0 5mm; }
.ttd-box { text-align:center; width:70mm; font-size:11pt; }
.ttd-space { height:22mm; }
.ttd-name { font-weight:bold; border-top:1px solid #000; display:block; padding-top:3px; }
.footer-area { height:5cm; border-top:3px double #000; position:relative; }
.footer-hint { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#ccc; font-size:9pt; font-style:italic; }
.toolbar { width:210mm; margin:0 auto; padding:10px 0; display:flex; gap:8px; }
.toolbar button { padding:7px 18px; border-radius:6px; font-size:12px; cursor:pointer; border:1px solid #ccc; background:#fff; }
.toolbar .primary { background:#7c3aed; color:#fff; border-color:#7c3aed; }
@media print {
    body { background:#fff; }
    .toolbar { display:none !important; }
    .page { margin:0; box-shadow:none; width:100%; min-height:auto; }
    .kop-hint, .footer-hint { display:none; }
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
    <div class="kop"><div class="kop-hint">[ Kop Surat — 5 cm ]</div></div>
    <div class="content">
    <?php
    $namaCustomer = $rental['jenis_sewa'] === 'perusahaan' ? ($rental['nama_perusahaan'] ?? '-') : ($rental['nama_pribadi'] ?? '-');
    $nikCustomer  = $rental['jenis_sewa'] === 'perusahaan' ? ($rental['npwp'] ?? '-') : ($rental['nik_pribadi'] ?? '-');
    $laptopName   = $laptopNames[$rental['laptop_id']] ?? 'Laptop / Notebook';
    $spNumber     = 'USR'.$rental['renter_id'].'/SP-3/ISN/'.strtoupper(date('m/Y', strtotime($rental['invoice_due_date'])));
    $today        = new DateTime();
    $dueDate      = new DateTime($rental['invoice_due_date']);
    $telat        = max(0,(int)$today->diff($dueDate)->days*($today>$dueDate?1:0));
    $totalBayar   = (int)($rental['harga_harian']??0) * $telat;
    ?>
    <div class="judul">
        <h1>Surat Peringatan Terakhir / Somasi Final</h1>
        <div class="nomor">Nomor: <?= esc($spNumber) ?></div>
    </div>
    <hr class="tipis">
    <div class="penerima" style="margin-bottom:4mm;">
        <table>
            <tr><td>Kepada Yth.</td><td>:</td><td><strong>Sdr/i. <?= esc($namaCustomer) ?></strong></td></tr>
            <tr><td>NIK / ID</td><td>:</td><td><?= esc($nikCustomer) ?></td></tr>
            <tr><td>Alamat</td><td>:</td><td>Sesuai Data Identitas Terlampir</td></tr>
            <tr><td>Perihal</td><td>:</td><td><strong>Teguran Hukum Atas Wanprestasi dan Dugaan Tindak Pidana Penggelapan</strong></td></tr>
        </table>
    </div>
    <hr class="tipis">
    <p class="body">
        Dengan hormat,<br>
        Bertindak untuk dan atas nama <strong>PT ISKOM SARANA NUSANTARA</strong>, melalui surat ini kami menyampaikan pemberitahuan hukum terakhir (Somasi Final) sehubungan dengan kewajiban hukum Saudara/i yang belum terpenuhi berdasarkan Perjanjian Sewa-Menyewa yang telah disepakati sebelumnya.
    </p>
    <p class="body">
        Berdasarkan catatan administrasi kami, Saudara/i telah melakukan <strong>wanprestasi (ingkar janji)</strong> dengan tidak menyerahkan kembali objek sewa serta tidak melakukan pembayaran sisa tagihan atas unit sebagai berikut:
    </p>
    <div style="border:1px solid #ccc;border-radius:4px;padding:4mm 6mm;margin:3mm 0 4mm;font-size:11pt;">
        <div><strong>Objek Sewa :</strong> <?= esc($laptopName) ?></div>
        <div><strong>Status Kewajiban :</strong> Terlampaui Masa Jatuh Tempo (Overdue) dan unit belum dikembalikan.</div>
        <div><strong>Masa Sewa Berakhir :</strong> <?= !empty($rental['invoice_due_date']) ? date('d F Y', strtotime($rental['invoice_due_date'])) : '' ?></div>
        <div><strong>Total Kewajiban :</strong> <?= $totalBayar > 0 ? 'Rp '.number_format($totalBayar,0,',','.') : '<span style="border-bottom:1px solid #000;display:inline-block;min-width:50mm;">&nbsp;</span>' ?></div>
        <div><strong>Batas Janji Pelunasan :</strong> <span style="border-bottom:1px solid #000;display:inline-block;min-width:50mm;">&nbsp;</span></div>
    </div>
    <div class="box-klausul">
        <strong>KLAUSUL TEGAS:</strong> Bahwa dengan diterbitkannya surat ini, maka segala bentuk negosiasi atau permohonan dispensasi tambahan dinyatakan <strong>DITOLAK</strong>. Apabila dalam waktu yang ditentukan Saudara/i gagal memenuhi kewajiban, kami akan segera melimpahkan berkas perkara ini kepada Kuasa Hukum perusahaan untuk diproses melalui jalur <strong>Perdata maupun Pidana</strong>.
    </div>
    <p class="body">Tindakan Saudara/i yang menguasai barang milik orang lain secara melawan hukum merupakan unsur materiil dalam tindak pidana yang sangat serius.</p>
    <div class="section-title">II. DASAR HUKUM DAN KONSEKUENSI YURIDIS</div>
    <ol class="legal">
        <li><strong>Pasal 372 KUHP (Penggelapan):</strong> Barang siapa dengan sengaja memiliki barang yang seluruhnya atau sebagian kepunyaan orang lain diancam dengan pidana penjara paling lama 4 (empat) tahun.</li>
        <li><strong>Pasal 1243 KUHPerdata:</strong> Saudara/i diwajibkan memberikan penggantian biaya, kerugian, dan bunga atas kelalaian dalam memenuhi perikatan.</li>
        <li><strong>Sanksi Sosial &amp; BI Checking:</strong> Data Saudara/i akan dimasukkan ke dalam basis data penyewa bermasalah.</li>
    </ol>
    <div class="section-title">III. TUNTUTAN HUKUM (PETITUM)</div>
    <p class="body">Kami memberikan kesempatan terakhir sesuai batas janji pelunasan:</p>
    <ol class="legal">
        <li>Melakukan pelunasan seluruh tunggakan biaya sewa beserta denda secara tunai.</li>
        <li>Menyerahkan kembali Objek Sewa dalam keadaan fisik baik di kantor PT ISKOM SARANA NUSANTARA.</li>
    </ol>
    <div class="section-title">IV. PENUTUP</div>
    <p class="body">Apabila Saudara/i tidak mengindahkan Somasi Final ini, maka kami akan menganggap Saudara/i telah melepaskan hak hukum untuk menyelesaikan masalah ini secara kekeluargaan.</p>
    <p class="body">Demikian somasi ini kami sampaikan untuk segera ditindaklanjuti.</p>
    <div style="text-align:right;font-size:11pt;margin:3mm 0;">Jakarta, <?= date('d F Y') ?></div>
    <div class="ttd-section">
        <div class="ttd-box">
            <div><strong>PT ISKOM SARANA NUSANTARA</strong></div>
            <div class="ttd-space"></div>
            <span class="ttd-name">( KEPALA PENAGIHAN )</span>
        </div>
        <div class="ttd-box">
            <div>Pihak Penerima / Penyewa,</div>
            <div class="ttd-space"></div>
            <span class="ttd-name">( <?= esc(strtoupper($namaCustomer)) ?> )</span>
        </div>
    </div>
    <div style="font-size:10.5pt;margin-top:4mm;">
        <strong>Tembusan Resmi:</strong><br>
        Arsip Departemen Legal Perusahaan; Pihak Berwajib/Kepolisian Sektor Setempat; Daftar Hitam Asosiasi Persewaan Indonesia.
    </div>
    </div>
    <div class="footer-area"><div class="footer-hint">[ Area Footer / Stempel — 5 cm ]</div></div>
</div>
</body>
</html>