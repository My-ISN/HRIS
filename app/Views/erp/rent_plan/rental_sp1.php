<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>SP-1 - <?= esc($rental['invoice_number']) ?></title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { background:#e8e8e8; font-family:'Times New Roman',Times,serif; font-size:12pt; color:#000; line-height:1.6; }

.page { width:210mm; min-height:297mm; margin:16px auto; background:#fff; box-shadow:0 0 16px rgba(0,0,0,.2); padding:0; }

/* KOP 5cm */
.kop { height:5cm; border-bottom:3px double #000; position:relative; }
.kop-hint { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#ccc; font-size:9pt; font-style:italic; }

.content { padding:10mm 20mm 8mm; }

/* Judul */
.judul { text-align:center; margin-bottom:6mm; }
.judul h1 { font-size:14pt; font-weight:bold; text-transform:uppercase; letter-spacing:1px; }
.judul .nomor { font-size:11pt; margin-top:2mm; }

hr.garis { border:none; border-top:1.5px solid #000; margin:4mm 0; }
hr.tipis  { border:none; border-top:0.5px solid #000; margin:3mm 0; }

/* Info penerima */
.penerima { margin-bottom:5mm; font-size:11.5pt; }
.penerima table { border-collapse:collapse; }
.penerima td { padding:1px 6px; vertical-align:top; }
.penerima td:first-child { width:38mm; font-weight:normal; }
.penerima td:nth-child(2) { width:6mm; }

/* Pembuka */
.pembuka { font-size:11.5pt; text-align:justify; margin-bottom:5mm; }

/* Tabel perangkat */
.tbl-perangkat { width:100%; border-collapse:collapse; margin:4mm 0 5mm; font-size:11pt; }
.tbl-perangkat th { background:#1e293b; color:#fff; padding:8px 12px; text-align:left; font-size:10.5pt; }
.tbl-perangkat td { padding:8px 12px; border-bottom:1px solid #ddd; vertical-align:top; }
.tbl-perangkat tr:last-child td { border-bottom:2px solid #000; }

/* Instruksi */
.instruksi { font-size:11.5pt; text-align:justify; margin-bottom:4mm; }
.instruksi ol { padding-left:6mm; }
.instruksi ol li { margin-bottom:2mm; }

/* Penutup */
.penutup { font-size:11.5pt; text-align:justify; margin-bottom:6mm; }

/* TTD */
.ttd-section { display:flex; justify-content:flex-end; margin-top:6mm; }
.ttd-box { text-align:center; width:70mm; font-size:11pt; }
.ttd-space { height:25mm; }
.ttd-name { font-weight:bold; border-bottom:1px solid #000; display:inline-block; min-width:60mm; padding-bottom:1px; }

/* Footer 5cm */
.footer-area { height:5cm; border-top:3px double #000; position:relative; }
.footer-hint { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#ccc; font-size:9pt; font-style:italic; }

/* Tembusan */
.tembusan { font-size:10.5pt; margin-top:3mm; }

.toolbar { width:210mm; margin:0 auto; padding:10px 0; display:flex; gap:8px; }
.toolbar button { padding:7px 18px; border-radius:6px; font-size:12px; cursor:pointer; border:1px solid #ccc; background:#fff; }
.toolbar .primary { background:#dc2626; color:#fff; border-color:#dc2626; }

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
        $namaCustomer = $rental['jenis_sewa'] === 'perusahaan'
            ? ($rental['nama_perusahaan'] ?? '-')
            : ($rental['nama_pribadi'] ?? '-');
        $nikCustomer  = $rental['jenis_sewa'] === 'perusahaan'
            ? ($rental['npwp'] ?? '-')
            : ($rental['nik_pribadi'] ?? '-');
        $nikLabel     = $rental['jenis_sewa'] === 'perusahaan' ? 'NPWP' : 'NIK / ID';

        // Hitung denda (hari telat x harga harian)
        $today    = new DateTime();
        $dueDate  = new DateTime($rental['invoice_due_date']);
        $telat    = max(0, (int)$today->diff($dueDate)->days * ($today > $dueDate ? 1 : 0));
        $denda    = $telat * (int)($rental['harga_harian'] ?? 0);

        $laptopName = $laptopNames[$rental['laptop_id']] ?? 'Laptop / Notebook';
        $spNumber   = 'USR' . $rental['renter_id'] . '/SP-1/ISN/' . strtoupper(date('m/Y', strtotime($rental['invoice_due_date'])));
        ?>

        <div class="judul">
            <h1>Surat Peringatan Pertama (SP-1)</h1>
            <div class="nomor">Nomor: <?= esc($spNumber) ?></div>
        </div>

        <div class="penerima">
            <table>
                <tr><td>Kepada Yth.</td><td>:</td><td><strong><?= esc($namaCustomer) ?></strong></td></tr>
                <tr><td><?= $nikLabel ?></td><td>:</td><td><?= esc($nikCustomer) ?></td></tr>
                <tr><td>No. Telp</td><td>:</td><td><?= esc($rental['whatsapp'] ?? '-') ?></td></tr>
                <tr><td>Perihal</td><td>:</td><td>Teguran Keras atas Keterlambatan Pengembalian Aset &amp; Pelunasan Sewa</td></tr>
            </table>
        </div>

        <hr class="tipis">

        <p class="pembuka">
            Dengan hormat,<br><br>
            Berdasarkan catatan kami, Saudara/i telah melakukan wanprestasi terhadap kesepakatan sewa.
            Kami belum menerima pengembalian unit serta pelunasan biaya sewa yang telah melewati batas jatuh tempo.
        </p>

        <table class="tbl-perangkat">
            <thead>
                <tr>
                    <th>Deskripsi Perangkat</th>
                    <th>Tanggal Sewa</th>
                    <th>Batas Jatuh Tempo</th>
                    <?php if ($denda > 0): ?><th>Estimasi Denda</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong><?= esc($laptopName) ?></strong></td>
                    <td><?= !empty($rental['invoice_date']) ? date('d F Y', strtotime($rental['invoice_date'])) : '-' ?></td>
                    <td><?= !empty($rental['invoice_due_date']) ? date('d F Y', strtotime($rental['invoice_due_date'])) : '-' ?></td>
                    <?php if ($denda > 0): ?><td><strong>Rp <?= number_format($denda, 0, ',', '.') ?>/hari × <?= $telat ?> hari</strong></td><?php endif; ?>
                </tr>
            </tbody>
        </table>

        <div class="instruksi">
            <p style="margin-bottom:3mm;">Kami instruksikan agar Saudara/i segera:</p>
            <ol>
                <li>Mengembalikan unit aset paling lambat <strong>1 × 24 Jam</strong> setelah surat ini diterima.</li>
                <li>Melunasi seluruh biaya sewa serta denda keterlambatan yang berlaku.</li>
            </ol>
        </div>

        <p class="penutup">
            Kegagalan tindak lanjut akan memaksa kami menerbitkan <strong>SP-2</strong> serta mengambil langkah hukum yang diperlukan.
            <br><br>
            Demikian surat ini untuk segera dilaksanakan.
        </p>

        <div class="ttd-section">
            <div class="ttd-box">
                <div>Hormat kami,</div>
                <div style="margin-bottom:2mm;"><strong>PT ISKOM SARANA NUSANTARA</strong></div>
                <div style="font-size:10pt;color:#555;margin-bottom:4mm;"><?= date('d F Y') ?></div>
                <div class="ttd-space"></div>
                <div class="ttd-name">RIDWAN</div>
                <div style="font-size:10pt;">Kepala Penagihan &amp; Legal</div>
            </div>
        </div>

        <div class="tembusan">
            <strong>Tembusan:</strong> 1. Direksi; 2. Bagian Legal; 3. Arsip Internal
        </div>

    </div>

    <div class="footer-area"><div class="footer-hint">[ Area Footer / Stempel — 5 cm ]</div></div>

</div>
</body>
</html>
