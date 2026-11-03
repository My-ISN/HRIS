<?php
use CodeIgniter\I18n\Time;

$_isBilling    = !empty($billing);
$_isPaid       = isset($statusPembayaran)
    ? ($statusPembayaran === 'sudah')
    : (($rental['status_pembayaran'] ?? '') === 'sudah');
$_namaCustomer = ($rental['jenis_sewa'] ?? '') === 'perusahaan'
    ? ($rental['nama_perusahaan'] ?? '-')
    : ($rental['nama_pribadi'] ?? '-');
$_qty    = (int)($rental['total_laptop'] ?? 1);
$_laptop = $laptopNames[$rental['laptop_id']] ?? 'Laptop / Notebook';

$_is_pdf = isset($is_pdf) && $is_pdf;

$_invNumber = !empty($billingInvoiceNumber) ? $billingInvoiceNumber : ($rental['invoice_number'] ?? '-');
$_invDate   = !empty($invoiceDate) ? $invoiceDate : ($rental['invoice_date'] ?? '');
$_dueDate   = !empty($invoiceDueDate) ? $invoiceDueDate : ($rental['invoice_due_date'] ?? '');

$biayaAdmin = isset($biayaAdmin) ? (int)$biayaAdmin : 7000;
if (!$_isBilling) {
    $actualSubTotal = $subTotal - $biayaAdmin;
    if ($actualSubTotal < 0) {
        $actualSubTotal = $subTotal;
        $biayaAdmin = 0;
    }
} else {
    $actualSubTotal = $subTotal;
}

// Resolving images for PDF using FCPATH
if ($_is_pdf) {
    try {
        // Selalu pakai logo yang sama dengan tampilan web (isn_logo.png, merah-oranye-kuning).
        // Sebelumnya PDF mengecek $sys_row['other_logo'] dulu — logo itu ternyata beda (logo biru lama),
        // sehingga PDF & web menampilkan logo berbeda. Disamakan supaya konsisten.
        $_logo = FCPATH . 'uploads/logo/favicon/isn_logo.png';
        $_ttd  = FCPATH . 'uploads/signatures/ridwan_ttd.png';

        // Cek file eksistensi untuk menghindari error mPDF
        if (!file_exists($_logo)) { $_logo = ''; }
        if (!file_exists($_ttd)) { $_ttd = ''; }
    } catch (\Throwable $e) {
        $_logo = '';
        $_ttd = '';
    }
} else {
    $_logo = base_url('uploads/logo/favicon/isn_logo.png');
    $_ttd = base_url('uploads/signatures/ridwan_ttd.png');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Invoice <?= esc($_invNumber) ?></title>
<style>
/* Reset & Base */
* { box-sizing:border-box; margin:0; padding:0; }
body { 
    background:<?= $_is_pdf ? '#fff' : '#f4f4f4' ?>; 
    font-family: 'Helvetica', 'Arial', sans-serif; 
    font-size:12px; 
    color:#222; 
    line-height: 1.4;
}

.toolbar { max-width:850px; margin:0 auto; padding:12px 0; display:flex; gap:8px; }
.toolbar button, .toolbar a { padding:7px 20px; border-radius:6px; font-size:12px; cursor:pointer; border:1px solid #999; background:#fff; text-decoration:none; display:inline-block; }
.toolbar .primary { background:#1e3a5f; color:#fff; border-color:#1e3a5f; }

.inv { 
    max-width:850px; 
    margin:<?= $_is_pdf ? '0' : '0 auto 40px' ?>; 
    background:#fff; 
    box-shadow:<?= $_is_pdf ? 'none' : '0 4px 24px rgba(30,58,95,.12)' ?>; 
    border-radius:<?= $_is_pdf ? '0' : '10px' ?>;
    overflow:hidden;
}

/* Header mPDF specific */
@page {
    margin-top: 10mm;
    margin-bottom: 20mm;
    margin-header: 5mm;
    margin-footer: 5mm;
    footer: html_MyFooter;
}

/* ── BRAND STRIPE (mengikuti kop surat resmi: merah → oranye → kuning) ── */
.brand-stripe-top {
    height:7px;
    background: linear-gradient(90deg, #c81e2c 0%, #e8641f 45%, #f3a02c 75%, #f7c948 100%);
}
.brand-stripe-bottom {
    height:9px;
    background: linear-gradient(90deg, #f7c948 0%, #f3a02c 25%, #e8641f 55%, #c81e2c 100%);
}

/* ── HEADER ── */
.inv-head { background:#fff; border-bottom:1px solid #e2e8f0; padding:22px 30px 18px; }
.inv-head .brand img { height:46px; }
.inv-head .brand .company-name { font-size:15px; color:#1e3a5f; margin-top:8px; font-weight:800; letter-spacing:0.3px; }
.inv-head .brand .tagline { font-size:10px; color:#e8641f; font-weight:700; font-style:italic; text-transform:uppercase; letter-spacing:0.8px; margin-bottom:1px; }
.inv-head .brand .addr { font-size:9.5px; color:#64748b; margin-top:5px; line-height:1.5; }
.inv-head .inv-id { text-align:right; }
.inv-head .inv-id h1 { font-size:26px; font-weight:800; letter-spacing:3px; color:#1e3a5f; margin:0; }
.inv-head .inv-id span { font-size:11px; color:#64748b; font-weight:700; }

/* ── STATUS STRIPE ── */
.status-stripe {
    background: <?= $_isPaid ? '#16a34a' : '#b45309' ?>;
    color:#fff; padding:8px 30px; font-size:11px; font-weight:700;
    letter-spacing:1px; text-transform:uppercase; 
}

/* ── BODY ── */
.inv-body { padding:25px 30px; }

/* Info grid / tables */
.info-table { width:100%; border-collapse:collapse; margin-bottom:20px; }
.info-box { border:1px solid #e2e8f0; border-top:3px solid #1e3a5f; border-radius:6px; padding:12px 15px; background:#fcfcfc; }
.info-box.to { border-top-color:#e8641f; }
.info-box .lbl { font-size:9px; font-weight:700; text-transform:uppercase; color:#64748b; margin-bottom:5px; }
.info-box p { font-size:12px; color:#334155; }
.info-box strong { color:#0f172a; font-size:13px; display:block; margin-bottom:2px; }

/* Date row */
.date-table { width:100%; border-collapse:collapse; margin-bottom:20px; }
.date-box { border-left:4px solid #1e3a5f; padding:4px 0 4px 20px; }
.date-box .lbl { font-size:9px; color:#64748b; text-transform:uppercase; font-weight:700; margin-bottom:2px; }
.date-box .val { font-size:12px; font-weight:700; color:#1e3a5f; }

/* Table */
.inv-table { width:100%; border-collapse:collapse; margin-bottom:20px; }
.inv-table thead tr { background:#1e3a5f; color:#fff; }
.inv-table thead th { padding:10px 12px; text-align:left; font-size:10px; text-transform:uppercase; font-weight:700; }
.inv-table tbody td { padding:12px; border-bottom:1px solid #f1f5f9; color:#334155; vertical-align:top; font-size:12px; }
.inv-table .text-right { text-align:right; }
.inv-table .nowrap { white-space:nowrap; }

.inv-table tfoot td { padding:8px 12px; font-size:12px; }
.inv-table tfoot .subtotal { color:#475569; border-top:1px solid #e2e8f0; }
.inv-table tfoot .grand { background:#f8fafc; font-size:14px; font-weight:800; color:#1e3a5f; border-top:2px solid #1e3a5f; }

/* Payment note */
.pay-note { border:1px solid <?= $_isPaid ? '#bbf7d0' : '#fef3c7' ?>; background:<?= $_isPaid ? '#f0fdf4' : '#fffbeb' ?>; border-radius:6px; padding:12px 15px; margin-bottom:20px; }
.pay-note .title { font-size:12px; font-weight:700; color:<?= $_isPaid ? '#166534' : '#92400e' ?>; margin-bottom:2px; }
.pay-note p { font-size:11px; color:#475569; }

/* Digital signature */
.sig-section { margin-top:15px; text-align:right; }
.sig-box { display:inline-block; text-align:center; width:220px; }
.sig-box .lbl { font-size:11px; color:#64748b; margin-bottom:4px; }
.sig-box .city { font-size:11px; color:#334155; margin-bottom:2px; }
.sig-box .space { height:90px; }
.sig-box .space img { max-height:85px; max-width:180px; }
.sig-box .name { font-weight:700; font-size:14px; color:#1e3a5f; border-top:1px solid #cbd5e1; padding-top:5px; margin-top:5px; text-transform:uppercase; }
.sig-box .role { font-size:10px; color:#64748b; margin-top:2px; }

/* Footer */
.inv-foot { background:#f8fafc; border-top:1px solid #e2e8f0; padding:12px 30px; font-size:10px; color:#94a3b8; }

@media print {
    body { background:#fff; }
    .toolbar { display:none !important; }
    .inv { box-shadow:none; max-width:100%; border:none; }
    @page { margin:0; }
}
</style>
</head>
<body>

<?php if (!$_is_pdf): ?>
<div class="toolbar d-print-none">
    <?php
        $downloadUrl = site_url('erp/rentals/download-invoice/' . ($rental['rental_id'] ?? ''))
            . (!empty($billing) ? ('/' . (int)$billing['billing_id']) : '');
    ?>
    <a class="primary" href="<?= $downloadUrl ?>">⬇️ Download Invoice (PDF)</a>
    <button onclick="window.print()">🖨️ Print</button>
    <button onclick="window.close()">✕ Tutup</button>
</div>
<?php endif; ?>

<div class="inv">

    <!-- Garis brand (mengikuti kop surat resmi) -->
    <div class="brand-stripe-top"></div>

    <!-- Header -->
    <div class="inv-head">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="width:65%; vertical-align:middle;">
                    <?php if (!empty($_logo)): ?>
                    <img src="<?= $_logo ?>" height="46" alt="Logo">
                    <?php else: ?>
                    <img src="https://via.placeholder.com/150x50?text=ISN+LOGO" height="46">
                    <?php endif; ?>
                    <div style="font-size:10px; color:#e8641f; font-weight:700; font-style:italic; text-transform:uppercase; letter-spacing:0.8px; margin:6px 0 1px;">Growing the Future</div>
                    <div style="font-size:15px; color:#1e3a5f; font-weight:800; letter-spacing:0.3px;">PT. ISKOM SARANA NUSANTARA</div>
                    <div style="font-size:9.5px; color:#64748b; margin-top:5px; line-height:1.5;">Jl. Bukti No. 29 B, RT/RW. 11/01, Kp. Makasar, Jakarta Timur, 13570<br>0812-1084-6420 &nbsp;|&nbsp; www.istanakomputer.com</div>
                </td>
                <td style="width:35%; text-align:right; vertical-align:middle;">
                    <h1 style="font-size:26px; font-weight:800; letter-spacing:3px; color:#1e3a5f; margin:0;">INVOICE</h1>
                    <span style="font-size:11px; color:#64748b; font-weight:700;">#<?= esc($_invNumber) ?></span>
                    <?php if (!empty($billing)): ?>
                        <div style="font-size:10px; color:#e8641f; font-weight:700; margin-top:2px;">
                            Sewa Bulan ke-<?= (int)$billing['period_no'] ?> dari <?= (int)$billing['period_total'] ?>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>

    <!-- Status -->
    <div class="status-stripe">
        <?= $_isPaid ? 'LUNAS / PAID' : 'BELUM LUNAS / UNPAID' ?>
    </div>

    <div class="inv-body">

        <!-- Info Grid -->
        <table class="info-table" style="width:100%;">
            <tr>
                <td style="width:49%; padding-right:1%; vertical-align:top;">
                    <table style="width:100%; border-collapse:collapse; background:#fcfcfc;"><tr><td style="border:1px solid #e2e8f0; border-top:3px solid #1e3a5f; padding:12px 15px;">
                        <div style="font-size:9px; font-weight:700; text-transform:uppercase; color:#64748b; margin-bottom:5px;">Dari</div>
                        <strong style="color:#0f172a; font-size:13px; display:block; margin-bottom:2px;">PT. ISKOM SARANA NUSANTARA</strong>
                        <p style="font-size:12px; color:#334155;">Jl. Bukti No. 29 B, RT/RW. 11/01, Kp. Makasar, Jakarta Timur, 13570<br>iskomsarananusantara@gmail.com &nbsp;|&nbsp; www.istanakomputer.com<br>WA/Telp: 0812-1084-6420</p>
                    </td></tr></table>
                </td>
                <td style="width:50%; vertical-align:top;">
                    <table style="width:100%; border-collapse:collapse; background:#fcfcfc;"><tr><td style="border:1px solid #e2e8f0; border-top:3px solid #e8641f; padding:12px 15px;">
                        <div style="font-size:9px; font-weight:700; text-transform:uppercase; color:#64748b; margin-bottom:5px;">Tagihan Kepada</div>
                        <?php if ($rental['jenis_sewa'] === 'perusahaan'): ?>
                        <strong style="color:#0f172a; font-size:13px; display:block; margin-bottom:2px;"><?= esc($rental['nama_pribadi'] ?? '-') ?> <span style="font-weight:400; color:#475569;">dari (<?= esc($rental['nama_perusahaan'] ?? '-') ?>)</span></strong>
                        <?php else: ?>
                        <strong style="color:#0f172a; font-size:13px; display:block; margin-bottom:2px;"><?= esc($_namaCustomer) ?></strong>
                        <?php endif; ?>
                        <p style="font-size:12px; color:#334155;">
                            <?php if (!empty($rental['whatsapp'])): ?>WA: <?= esc($rental['whatsapp']) ?><br><?php endif; ?>
                            <?= esc($rental['provinsi_current'] ?? '') ?><?= !empty($rental['kabupaten_current']) ? ', '.esc($rental['kabupaten_current']) : '' ?>
                        </p>
                    </td></tr></table>
                </td>
            </tr>
        </table>

        <!-- Dates -->
        <table class="date-table" style="width:100%;">
            <tr>
                <td style="width:33%; vertical-align:top;">
                    <div style="border-left:4px solid #1e3a5f; padding:4px 0 4px 20px;">
                        <div style="font-size:9px; color:#64748b; text-transform:uppercase; font-weight:700; margin-bottom:2px;">Tanggal Invoice</div>
                        <div style="font-size:12px; font-weight:700; color:#1e3a5f;"><?= !empty($_invDate) ? date('d M Y', strtotime($_invDate)) : '-' ?></div>
                    </div>
                </td>
                <td style="width:33%; vertical-align:top;">
                    <div style="border-left:4px solid #1e3a5f; padding:4px 0 4px 20px;">
                        <div style="font-size:9px; color:#64748b; text-transform:uppercase; font-weight:700; margin-bottom:2px;">Jatuh Tempo</div>
                        <div style="font-size:12px; font-weight:700; color:<?= $_isPaid ? '#1e3a5f' : '#c81e2c' ?>;"><?= !empty($_dueDate) ? date('d M Y', strtotime($_dueDate)) : '-' ?></div>
                    </div>
                </td>
                <td style="width:34%; vertical-align:top;">
                    <div style="border-left:4px solid <?= $_isPaid ? '#16a34a' : '#b45309' ?>; padding:4px 0 4px 20px;">
                        <div style="font-size:9px; color:#64748b; text-transform:uppercase; font-weight:700; margin-bottom:2px;"><?= !empty($billing) ? 'Periode Tagihan' : 'Durasi Sewa' ?></div>
                        <?php if (!empty($billing)): ?>
                            <div style="font-size:12px; font-weight:700; color:<?= $_isPaid ? '#16a34a' : '#b45309' ?>">
                                Bulan ke-<?= (int)$billing['period_no'] ?> / <?= (int)$billing['period_total'] ?>
                            </div>
                            <div style="font-size:10px; color:#64748b; margin-top:1px;">
                                <?= date('d M Y', strtotime($billing['period_start'])) ?> &ndash; <?= date('d M Y', strtotime($billing['period_end'])) ?>
                            </div>
                        <?php else: ?>
                            <div style="font-size:12px; font-weight:700; color:<?= $_isPaid ? '#16a34a' : '#b45309' ?>"><?= $totalHari ?> Hari</div>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Items Table -->
        <table class="inv-table">
            <thead>
                <tr>
                    <th style="width:5%;">#</th>
                    <th style="width:43%;">Deskripsi</th>
                    <th style="width:10%;" class="text-right">Qty</th>
                    <th style="width:10%;" class="text-right">Durasi</th>
                    <th style="width:15%;" class="text-right"><?= !empty($billing) ? 'Tarif/Unit' : 'Harga/H' ?></th>
                    <th style="width:17%;" class="text-right">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>
                        <strong style="color:#1e3a5f;"><?= esc($_laptop) ?></strong><br>
                        <?php if (!empty($billing)): ?>
                            <span style="font-size:10px;color:#64748b;">
                                Sewa Laptop — <?= ucfirst($rental['jenis_sewa'] ?? 'pribadi') ?>
                                (Bulan ke-<?= (int)$billing['period_no'] ?>/<?= (int)$billing['period_total'] ?> &middot; <?= date('d M', strtotime($billing['period_start'])) ?> &ndash; <?= date('d M Y', strtotime($billing['period_end'])) ?>)
                            </span>
                        <?php else: ?>
                            <span style="font-size:10px;color:#64748b;">Sewa Laptop — <?= ucfirst($rental['jenis_sewa'] ?? 'pribadi') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-right nowrap"><?= $_qty ?> unit</td>
                    <td class="text-right nowrap"><?= !empty($billing) ? '1 bulan' : ($totalHari . ' hari') ?></td>
                    <td class="text-right nowrap">
                        <?php if (!empty($billing)): ?>
                            Rp <?= number_format($_qty > 0 ? $actualSubTotal / $_qty : 0, 0, ',', '.') ?>
                        <?php else: ?>
                            Rp <?= number_format($_qty > 0 && $totalHari > 0 ? $actualSubTotal / $_qty / $totalHari : 0, 0, ',', '.') ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-right nowrap">Rp <?= number_format($actualSubTotal, 0, ',', '.') ?></td>
                </tr>
                <?php if ($biayaKirim > 0): ?>
                <tr>
                    <td>2</td>
                    <td>
                        <strong style="color:#1e3a5f;">Biaya Pengiriman</strong><br>
                        <span style="font-size:10px;color:#64748b;"><?= esc($tipePengiriman ?: 'Ongkos Kirim') ?></span>
                    </td>
                    <td class="text-right nowrap">1</td>
                    <td class="text-right nowrap">—</td>
                    <td class="text-right nowrap">Rp <?= number_format($biayaKirim, 0, ',', '.') ?></td>
                    <td class="text-right nowrap">Rp <?= number_format($biayaKirim, 0, ',', '.') ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="subtotal">
                    <td colspan="5" class="text-right">Subtotal</td>
                    <td class="text-right nowrap">Rp <?= number_format($actualSubTotal, 0, ',', '.') ?></td>
                </tr>
                <?php if ($biayaAdmin > 0): ?>
                <tr class="admin-fee">
                    <td colspan="5" class="text-right">Biaya Administrasi</td>
                    <td class="text-right nowrap">Rp <?= number_format($biayaAdmin, 0, ',', '.') ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($biayaKirim > 0): ?>
                <tr class="ongkir">
                    <td colspan="5" class="text-right">Biaya Pengiriman</td>
                    <td class="text-right nowrap">Rp <?= number_format($biayaKirim, 0, ',', '.') ?></td>
                </tr>
                <?php endif; ?>
                <tr class="grand">
                    <td colspan="5" class="text-right">TOTAL</td>
                    <td class="text-right nowrap">Rp <?= number_format($totalPrice, 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>

        <?php
        $__cadangan = json_decode($rental['laptop_cadangan'] ?? '[]', true) ?: [];
        $__cadanganTxt = implode(', ', array_map(fn($c) => ($c['qty'] ?? 0) . 'x ' . ($c['nama_laptop'] ?? '-'), $__cadangan));
        ?>
        <?php if (!empty($__cadanganTxt)): ?>
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:10px 15px;margin-bottom:15px;font-size:11px;color:#475569;">
            <strong style="font-size:9px;text-transform:uppercase;color:#94a3b8;display:block;margin-bottom:3px;">Laptop Cadangan (Tanpa Biaya)</strong>
            <?= esc($__cadanganTxt) ?>
        </div>
        <?php endif; ?>

        <!-- Payment Status -->
        <div class="pay-note">
            <div class="title"><?= $_isPaid ? 'Pembayaran Telah Dikonfirmasi' : 'Menunggu Pembayaran' ?></div>
            <p>
                <?php if ($_isPaid): ?>
                    Terima kasih, pembayaran Anda telah kami terima dan transaksi sewa ini telah selesai.
                <?php else: ?>
                    Mohon lakukan pembayaran sebelum tanggal jatuh tempo agar layanan sewa Anda tetap berjalan lancar.
                    Pembayaran dilakukan dengan <strong>transfer bank</strong> ke rekening resmi kami:<br>
                    <strong>Bank: <?= esc(\App\Libraries\RentalBillingService::BANK['bank']) ?></strong><br>
                    No. Rekening: <strong><?= esc(\App\Libraries\RentalBillingService::BANK['nomor']) ?></strong><br>
                    Atas Nama: <strong><?= esc(\App\Libraries\RentalBillingService::BANK['nama']) ?></strong><br>
                    Mohon kirimkan bukti transfer ke admin kami. Jika ada pertanyaan seputar tagihan ini,
                    silakan hubungi kami melalui kontak yang tertera di atas.
                <?php endif; ?>
            </p>
        </div>

        <?php if (!empty($rental['notes'])): ?>
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:10px 15px;margin-bottom:15px;font-size:11px;color:#475569;">
            <strong style="font-size:9px;text-transform:uppercase;color:#94a3b8;display:block;margin-bottom:3px;">Catatan</strong>
            <?= esc($rental['notes']) ?>
        </div>
        <?php endif; ?>

        <!-- TTD -->
        <table style="width:100%; margin-top:10px;">
            <tr>
                <td style="width:60%;"></td>
                <td style="width:40%; text-align:center;">
                    <div style="display:inline-block; text-align:center; width:220px;">
                        <div style="font-size:11px; color:#64748b; margin-bottom:4px;">Hormat Kami,</div>
                        <div style="font-size:11px; color:#334155; margin-bottom:2px;"><?= date('d M Y') ?></div>
                        <div style="height:90px;">
                            <?php if (!empty($_ttd)): ?>
                            <img src="<?= $_ttd ?>" alt="Signature" style="max-height:85px; max-width:180px;">
                            <?php endif; ?>
                        </div>
                        <div style="font-weight:700; font-size:14px; color:#1e3a5f; border-top:1px solid #cbd5e1; padding-top:5px; margin-top:5px; text-transform:uppercase;">RIDWAN</div>
                        <div style="font-size:10px; color:#64748b; margin-top:2px;">Marketing Manager</div>
                    </div>
                </td>
            </tr>
        </table>

    </div><!-- end body -->

    <?php if (!$_is_pdf): ?>
    <div class="brand-stripe-bottom"></div>
    <?php endif; ?>

</div>

<?php if ($_is_pdf): ?>
<htmlpagefooter name="MyFooter">
    <div class="brand-stripe-bottom" style="height:4px;"></div>
    <div class="inv-foot">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="width:70%;">PT. ISKOM SARANA NUSANTARA &nbsp;|&nbsp; Jl. Bukti No. 29 B, Kp. Makasar, Jakarta Timur &nbsp;|&nbsp; 0812-1084-6420</td>
                <td style="width:30%; text-align:right;">Invoice #<?= esc($_invNumber) ?></td>
            </tr>
        </table>
    </div>
</htmlpagefooter>
<?php else: ?>
    <!-- Footer regular web -->
    <div class="inv-foot">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="width:70%;">PT. ISKOM SARANA NUSANTARA &nbsp;|&nbsp; Jl. Bukti No. 29 B, Kp. Makasar, Jakarta Timur &nbsp;|&nbsp; 0812-1084-6420</td>
                <td style="width:30%; text-align:right;">Invoice #<?= esc($_invNumber) ?></td>
            </tr>
        </table>
    </div>
<?php endif; ?>

</body>
</html>
