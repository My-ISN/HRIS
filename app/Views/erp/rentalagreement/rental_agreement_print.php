<?php
$biayaAdmin = $biayaAdmin ?? get_rental_admin_fee($rental['company_id'] ?? null);
if (isset($totalPrice) && $biayaAdmin > 0 && ($totalPrice % 10000 === $biayaAdmin || $totalPrice % 10000 === 7000)) {
    $totalPrice -= $biayaAdmin;
}

// Fallback ambil info rak dokumen jika belum dioper controller
if (empty($rak_info) && !empty($rental['rak'])) {
    try {
        $db = \Config\Database::connect();
        $rak_info = $db->table('ci_rak_dokumen')->where('rak_id', (int)$rental['rak'])->get()->getRowArray();
    } catch (\Throwable $e) {}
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

        <table style="width:100%; border-collapse:collapse; font-size:9pt; margin-bottom:1.5mm; line-height:1.45;">
            <tr>
                <!-- Kolom Kiri (44%) -->
                <td style="width:44%; vertical-align:top; padding-right:12px;">
                    <table style="width:100%; border-collapse:collapse;">
                        <tr>
                            <td style="width:28mm; vertical-align:top; padding:1px 0;">Nomor Perjanjian</td>
                            <td style="width:3mm; vertical-align:top; padding:1px 0; text-align:center;">:</td>
                            <td style="vertical-align:top; padding:1px 0;"><strong><?= esc($rental['invoice_number']) ?></strong></td>
                        </tr>
                        <tr>
                            <td style="vertical-align:top; padding:1px 0;">Penyewa</td>
                            <td style="vertical-align:top; padding:1px 0; text-align:center;">:</td>
                            <td style="vertical-align:top; padding:1px 0;"><strong><?= esc(strtoupper($rental['nama_pribadi'] ?: ($rental['nama_perusahaan'] ?: ($renter ? $renter['first_name'].' '.$renter['last_name'] : '-')))) ?></strong></td>
                        </tr>
                        <?php if (($rental['jenis_sewa'] ?? '') === 'perusahaan' && !empty($rental['jabatan'])): ?>
                        <tr>
                            <td style="vertical-align:top; padding:1px 0;">Jabatan</td>
                            <td style="vertical-align:top; padding:1px 0; text-align:center;">:</td>
                            <td style="vertical-align:top; padding:1px 0;"><strong><?= esc($rental['jabatan']) ?></strong></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td style="vertical-align:top; padding:1px 0;">Jenis Sewa</td>
                            <td style="vertical-align:top; padding:1px 0; text-align:center;">:</td>
                            <td style="vertical-align:top; padding:1px 0;"><strong><?= ucfirst(esc($rental['jenis_sewa'] ?? 'pribadi')) ?></strong></td>
                        </tr>
                    </table>
                </td>

                <!-- Kolom Kanan (56%) -->
                <td style="width:56%; vertical-align:top;">
                    <table style="width:100%; border-collapse:collapse;">
                        <tr>
                            <td style="width:33mm; vertical-align:top; padding:1px 0; white-space:nowrap;">Tanggal Sewa</td>
                            <td style="width:3mm; vertical-align:top; padding:1px 0; text-align:center;">:</td>
                            <td style="vertical-align:top; padding:1px 0; white-space:nowrap;">
                                <?= !empty($rental['invoice_date']) ? date('d F Y', strtotime($rental['invoice_date'])) : '-' ?> s.d <?= !empty($rental['invoice_due_date']) ? date('d F Y', strtotime($rental['invoice_due_date'])) : '-' ?>
                            </td>
                        </tr>
                        <tr>
                            <td style="vertical-align:top; padding:1px 0; white-space:nowrap;">Pihak Istana Komputer</td>
                            <td style="vertical-align:top; padding:1px 0; text-align:center;">:</td>
                            <td style="vertical-align:top; padding:1px 0;"><strong>RIDWAN</strong></td>
                        </tr>
                        <tr>
                            <td style="vertical-align:top; padding:1px 0; white-space:nowrap;">Rak Dokumen</td>
                            <td style="vertical-align:top; padding:1px 0; text-align:center;">:</td>
                            <td style="vertical-align:top; padding:1px 0;"><strong><?= !empty($rak_info) ? esc($rak_info['nama_rak']) . (!empty($rak_info['warna']) ? ' (' . esc(ucfirst($rak_info['warna'])) . ')' : '') : '-' ?></strong></td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <hr class="tipis">

        <p class="intro">Penyewa dengan ini sepakat untuk menyewa laptop dari <strong>Istana Komputer / PT. ISKOM SARANA NUSANTARA</strong> dengan Obyek Sewa, Waktu Sewa dan Biaya Sewa sebagai berikut:</p>

        <!-- Grouped Detail Layout using a table for print compatibility -->
        <table style="width:100%; border-collapse:collapse; margin-bottom:2mm; table-layout:fixed;">
            <tr>
                <!-- Left: Obyek & Detail Sewa -->
                <td style="width:58%; vertical-align:top; padding-right:16px;">
                    <table class="detail" style="width:100%;">
                        <tr>
                            <td class="lbl" style="width:28mm;">Jenis / Merek</td><td class="sep">:</td>
                            <td><?= esc($laptopNames[$rental['laptop_id']] ?? 'Laptop') ?></td>
                        </tr>
                        <tr>
                            <td class="lbl">Qty / Lama Sewa</td><td class="sep">:</td>
                            <?php
                            // Kalau jumlah hari cocok PERSIS dengan N bulan penuh dari tanggal mulai (rental ini dulu
                            // dibuat/diedit lewat pilihan "N Bulan"), tampilkan sebagai bulan supaya lebih pas & mudah
                            // dibaca — bukan angka hari mentah seperti "182 hari".
                            $__lamaLabel = $totalHari . ' hari';
                            if (!empty($rental['invoice_date']) && $totalHari > 0) {
                                $__start = new \DateTime($rental['invoice_date']);
                                for ($__n = 1; $__n <= 12; $__n++) {
                                    $__end = (clone $__start)->modify("+{$__n} month");
                                    $__diff = (int) $__start->diff($__end)->days;
                                    if ($__diff === (int) $totalHari) {
                                        $__lamaLabel = $__n . ' Bulan';
                                        break;
                                    }
                                }
                            }
                            ?>
                            <td><?= $qty ?> Unit / <?= esc($__lamaLabel) ?></td>
                        </tr>
                        <tr>
                            <td class="lbl">Tipe Pengiriman</td><td class="sep">:</td>
                            <td><?= esc($rental['tipe_pengiriman'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="lbl">Barcode / SN</td><td class="sep">:</td>
                            <td style="font-size:8.5pt;"><?= esc($rental['barcode'] ?: '-') ?> / <?= esc($serialNumber ?? '-') ?></td>
                        </tr>
                        <?php if (!empty($accessoriesNames)): ?>
                        <tr>
                            <td class="lbl">Aksesoris</td><td class="sep">:</td>
                            <td style="white-space:normal;"><?= esc(implode(', ', $accessoriesNames)) ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($jaminanNames)): ?>
                        <tr>
                            <td class="lbl">Jaminan</td><td class="sep">:</td>
                            <td style="white-space:normal;"><?= esc(implode(', ', $jaminanNames)) ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php
                        $__cadangan = json_decode($rental['laptop_cadangan'] ?? '[]', true) ?: [];
                        $__cadanganTxt = implode(', ', array_map(fn($c) => ($c['qty'] ?? 0) . 'x ' . ($c['nama_laptop'] ?? '-'), $__cadangan));
                        ?>
                        <?php if (!empty($__cadanganTxt)): ?>
                        <tr>
                            <td class="lbl">Laptop Cadangan</td><td class="sep">:</td>
                            <td style="white-space:normal;"><?= esc($__cadanganTxt) ?> <span style="font-size:8pt;color:#666;">(tanpa biaya sewa)</span></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="lbl">Rak Dokumen</td><td class="sep">:</td>
                            <td><?= !empty($rak_info) ? esc($rak_info['nama_rak']) . (!empty($rak_info['warna']) ? ' <span style="font-size:8pt;color:#666;">(' . esc(ucfirst($rak_info['warna'])) . ')</span>' : '') : '-' ?></td>
                        </tr>
                        <?php if (($rental['jenis_sewa'] ?? '') !== 'perusahaan' && !empty($deposit)): ?>
                        <tr>
                            <td class="lbl">Deposit</td><td class="sep">:</td>
                            <td>Rp. <?= number_format($deposit, 0, ',', '.') ?> <span style="font-size:8pt;color:#666;">(dikembalikan saat laptop dikembalikan)</span></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </td>

                <!-- Right: Rincian Biaya Group -->
                <td style="width:42%; vertical-align:top;">
                    <div style="background:#fafafa; border:1px solid #cbd5e1; padding:10px 14px; border-radius:6px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                        <div style="font-weight:bold; border-bottom:1.5px solid #000; padding-bottom:4px; margin-bottom:8px; text-transform:uppercase; font-size:8.5pt; letter-spacing:0.5px; color:#1e293b;">Rincian Biaya</div>
                        <table style="width:100%; border-collapse:collapse; font-size:9pt; color:#334155;">
                            <tr style="height:22px;">
                                <td style="padding:2px 0;">Harga Sewa</td>
                                <td style="text-align:right; padding:2px 0; font-weight:bold; color:#0f172a;">Rp. <?= number_format($totalPrice, 0, ',', '.') ?></td>
                            </tr>
                            <tr style="height:22px;">
                                <td style="padding:2px 0;">Biaya Kirim</td>
                                <td style="text-align:right; padding:2px 0;">Rp. <?= number_format($biayaKirim ?? 0, 0, ',', '.') ?></td>
                            </tr>
                            <tr style="height:22px;">
                                <td style="padding:2px 0;">Biaya Admin</td>
                                <td style="text-align:right; padding:2px 0;">Rp. <?= number_format($biayaAdmin ?? 7000, 0, ',', '.') ?></td>
                            </tr>
                            <?php if (!empty($accessoriesNames) && isset($accessoriesTotal) && $accessoriesTotal > 0): ?>
                            <tr style="height:22px;">
                                <td style="padding:2px 0;">Biaya Aksesoris</td>
                                <td style="text-align:right; padding:2px 0;">Rp. <?= number_format($accessoriesTotal, 0, ',', '.') ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if (($rental['jenis_sewa'] ?? '') !== 'perusahaan' && !empty($deposit)): ?>
                            <tr style="height:22px;">
                                <td style="padding:2px 0;">Deposit</td>
                                <td style="text-align:right; padding:2px 0;">Rp. <?= number_format($deposit, 0, ',', '.') ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr style="border-top:1.5px double #000; font-weight:bold; height:28px;">
                                <td style="padding:6px 0 0; color:#0f172a; font-size:9.5pt;">Total Bayar</td>
                                <td style="text-align:right; padding:6px 0 0; font-size:10.5pt; color:#0f172a;">Rp. <?= number_format($grandTotal ?? $totalPrice, 0, ',', '.') ?></td>
                            </tr>
                        </table>
                    </div>
                </td>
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
                <?php if (($rental['jenis_sewa'] ?? '') === 'perusahaan' && !empty($rental['jabatan'])): ?>
                <div style="font-size:8pt;">(<?= esc($rental['jabatan']) ?>)</div>
                <?php endif; ?>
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
