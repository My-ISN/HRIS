<?php
use CodeIgniter\I18n\Time;

if (!function_exists('terbilang')) {
    function terbilang($angka) {
        $angka = abs((float)$angka);
        $bilangan = array(
            '',
            'satu',
            'dua',
            'tiga',
            'empat',
            'lima',
            'enam',
            'tujuh',
            'delapan',
            'sembilan',
            'sepuluh',
            'sebelas'
        );

        $temp = "";
        if ($angka < 12) {
            $temp = $bilangan[(int)$angka];
        } else if ($angka < 20) {
            $temp = terbilang($angka - 10) . " belas";
        } else if ($angka < 100) {
            $r = terbilang((int)$angka % 10);
            $temp = terbilang((int)($angka / 10)) . " puluh" . ($r !== '' ? " $r" : '');
        } else if ($angka < 200) {
            $r = terbilang($angka - 100);
            $temp = "seratus" . ($r !== '' ? " $r" : '');
        } else if ($angka < 1000) {
            $r = terbilang((int)$angka % 100);
            $temp = terbilang((int)($angka / 100)) . " ratus" . ($r !== '' ? " $r" : '');
        } else if ($angka < 2000) {
            $r = terbilang($angka - 1000);
            $temp = "seribu" . ($r !== '' ? " $r" : '');
        } else if ($angka < 1000000) {
            $r = terbilang((int)$angka % 1000);
            $temp = terbilang((int)($angka / 1000)) . " ribu" . ($r !== '' ? " $r" : '');
        } else if ($angka < 1000000000) {
            $r = terbilang((int)$angka % 1000000);
            $temp = terbilang((int)($angka / 1000000)) . " juta" . ($r !== '' ? " $r" : '');
        } else if ($angka < 1000000000000) {
            $r = terbilang(fmod($angka, 1000000000));
            $temp = terbilang((int)($angka / 1000000000)) . " milyar" . ($r !== '' ? " $r" : '');
        } else if ($angka < 1000000000000000) {
            $r = terbilang(fmod($angka, 1000000000000));
            $temp = terbilang((int)($angka / 1000000000000)) . " triliun" . ($r !== '' ? " $r" : '');
        }

        return trim($temp);
    }
}

$_isPaid       = ($rental['status_pembayaran'] ?? '') === 'sudah';
$_namaCustomer = $rental['jenis_sewa'] === 'perusahaan'
    ? ($rental['nama_perusahaan'] ?? '-')
    : ($rental['nama_pribadi'] ?? '-');
$_qty    = (int)($rental['total_laptop'] ?? 1);
$_laptop = $laptopNames[$rental['laptop_id']] ?? 'Laptop / Notebook';

$_is_pdf = isset($is_pdf) && $is_pdf;

$_has_metode = !empty($rental['metode_pembayaran']);
$_col_width  = $_has_metode ? '33%' : '50%';
$_col3_width = $_has_metode ? '34%' : '50%';

$biayaAdmin = $biayaAdmin ?? get_rental_admin_fee($rental['company_id'] ?? null);
$actualSubTotal = $subTotal - $biayaAdmin;
if ($actualSubTotal < 0) {
    $actualSubTotal = $subTotal;
    $biayaAdmin = 0;
}

// Resolving images for PDF using FCPATH
if ($_is_pdf) {
    try {
        $SystemModel = new \App\Models\SystemModel();
        $sys_row = $SystemModel->where('setting_id', 1)->first();
        $_logo_file = ($sys_row && !empty($sys_row['other_logo'])) 
            ? 'uploads/logo/other/' . $sys_row['other_logo'] 
            : 'uploads/logo/favicon/isn_logo.png';
        
        $_logo = FCPATH . $_logo_file;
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
<title>Kwitansi <?= esc($rental['invoice_number']) ?></title>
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
.toolbar button, .toolbar a.btn { padding:7px 20px; border-radius:6px; font-size:12px; cursor:pointer; border:1px solid #999; background:#fff; text-decoration:none; color:#222; display:inline-block; line-height:1.2; }
.toolbar .primary { background:#1e3a5f; color:#fff; border-color:#1e3a5f; }

.inv { 
    max-width:850px; 
    margin:<?= $_is_pdf ? '0' : '0 auto 40px' ?>; 
    background:#fff; 
    box-shadow:<?= $_is_pdf ? 'none' : '0 2px 16px rgba(0,0,0,.10)' ?>; 
}

/* Header mPDF specific */
@page {
    margin-top: 10mm;
    margin-bottom: 20mm;
    margin-header: 5mm;
    margin-footer: 5mm;
    footer: html_MyFooter;
}

/* ── HEADER ── */
.inv-head { background:#fff; border-bottom:4px solid #1e3a5f; padding:20px 30px; }
.inv-head .brand img { height:50px; }
.inv-head .brand .tagline { font-size:11px; color:#1e3a5f; margin-top:4px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; }
.inv-head .inv-id { text-align:right; }
.inv-head .inv-id h1 { font-size:24px; font-weight:800; letter-spacing:2px; color:#1e3a5f; margin:0; }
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
.info-box { border:1px solid #e2e8f0; border-radius:6px; padding:12px 15px; background:#fcfcfc; }
.info-box .lbl { font-size:9px; font-weight:700; text-transform:uppercase; color:#64748b; margin-bottom:5px; }
.info-box p { font-size:12px; color:#334155; }
.info-box strong { color:#0f172a; font-size:13px; display:block; margin-bottom:2px; }

/* Date row */
.date-table { width:100%; border-collapse:collapse; margin-bottom:20px; }
.date-box { border-left:4px solid #1e3a5f; padding:5px 0 5px 15px; }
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
    <button class="primary" onclick="window.print()">🖨️ Print / Save PDF</button>
    <a href="<?= site_url('erp/rentals/download-kwitansi/' . $rental['rental_id']) ?>" class="btn btn-secondary">📥 Download PDF</a>
    <button onclick="window.close()">✕ Tutup</button>
</div>
<?php endif; ?>

<div class="inv">

    <!-- Header -->
    <div class="inv-head">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="width:65%; vertical-align:middle;">
                    <div class="brand">
                        <?php if (!empty($_logo)): ?>
                        <img src="<?= $_logo ?>" height="40" alt="Logo">
                        <?php else: ?>
                        <img src="https://via.placeholder.com/150x50?text=ISN+LOGO" height="40">
                        <?php endif; ?>
                        <div class="tagline">PT. ISKOM SARANA NUSANTARA</div>
                    </div>
                </td>
                <td style="width:35%; text-align:right; vertical-align:middle;">
                    <div class="inv-id">
                        <h1>KWITANSI</h1>
                        <span>#<?= esc($rental['invoice_number']) ?></span>
                    </div>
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
                    <div class="info-box">
                        <div class="lbl">Dari</div>
                        <strong>PT. ISKOM SARANA NUSANTARA</strong>
                        <p>Jl. Bukti No 29 B, Rt 11, Rw 01, Kp. Makasar, Jakarta Timur<br>iskomsarananusantara@gmail.com<br>WA: 081210846420</p>
                    </div>
                </td>
                <td style="width:50%; vertical-align:top;">
                    <div class="info-box">
                        <div class="lbl">Diterima Dari / Kepada</div>
                        <strong><?= esc($_namaCustomer) ?></strong>
                        <p>
                             <?php if (!empty($rental['whatsapp'])): ?>WA: <?= esc($rental['whatsapp']) ?><br><?php endif; ?>
                            <?= esc($rental['provinsi_current'] ?? '') ?><?= !empty($rental['kabupaten_current']) ? ', '.esc($rental['kabupaten_current']) : '' ?>
                        </p>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Dates -->
        <table class="date-table" style="width:100%;">
            <tr>
                <td style="width:<?= $_col_width ?>; vertical-align:top;">
                    <div class="date-box">
                        <div class="lbl">Tanggal Kwitansi</div>
                        <div class="val"><?= !empty($rental['invoice_date']) ? date('d M Y', strtotime($rental['invoice_date'])) : '-' ?></div>
                    </div>
                </td>
                <?php if ($_has_metode): ?>
                <td style="width:<?= $_col_width ?>; vertical-align:top;">
                    <div class="date-box">
                        <div class="lbl">Metode Pembayaran</div>
                        <div class="val"><?= esc($rental['metode_pembayaran']) ?></div>
                    </div>
                </td>
                <?php endif; ?>
                <td style="width:<?= $_col3_width ?>; vertical-align:top;">
                    <div class="date-box" style="border-left-color:<?= $_isPaid ? '#16a34a' : '#b45309' ?>">
                        <div class="lbl">Durasi Sewa</div>
                        <div class="val" style="color:<?= $_isPaid ? '#16a34a' : '#b45309' ?>"><?= $totalHari ?> Hari</div>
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
                    <th style="width:15%;" class="text-right">Harga/H</th>
                    <th style="width:17%;" class="text-right">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>
                        <strong style="color:#1e3a5f;"><?= esc($_laptop) ?></strong><br>
                        <span style="font-size:10px;color:#64748b;">Sewa Laptop — <?= ucfirst($rental['jenis_sewa'] ?? 'pribadi') ?></span>
                    </td>
                    <td class="text-right nowrap"><?= $_qty ?> unit</td>
                    <td class="text-right nowrap"><?= $totalHari ?> hari</td>
                    <td class="text-right nowrap">Rp <?= number_format($_qty > 0 && $totalHari > 0 ? $actualSubTotal / $_qty / $totalHari : 0, 0, ',', '.') ?></td>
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

        <!-- Terbilang -->
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px 15px; margin-bottom:20px;">
            <span style="font-size:9px; font-weight:700; text-transform:uppercase; color:#64748b; display:block; margin-bottom:4px;">Terbilang</span>
            <span style="font-size:13px; font-weight:700; color:#1e3a5f; font-style:italic;">
                "<?= ucwords(terbilang($totalPrice)) ?> Rupiah"
            </span>
        </div>

        <!-- Payment Status -->
        <div class="pay-note">
            <div class="title"><?= $_isPaid ? 'Pembayaran Telah Dikonfirmasi' : 'Menunggu Pembayaran' ?></div>
            <p><?= $_isPaid ? 'Terima kasih! Transaksi sewa Anda telah selesai.' : 'Silakan lakukan pembayaran sebelum tanggal jatuh tempo.' ?></p>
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
                    <div class="sig-box">
                        <div class="lbl">Hormat Kami,</div>
                        <div class="city"><?= date('d M Y') ?></div>
                        <div class="space">
                            <?php if (!empty($_ttd)): ?>
                            <img src="<?= $_ttd ?>" alt="Signature">
                            <?php endif; ?>
                        </div>
                        <div class="name">RIDWAN</div>
                        <div class="role">PT. ISKOM SARANA NUSANTARA</div>
                    </div>
                </td>
            </tr>
        </table>

    </div><!-- end body -->

</div>

<?php if ($_is_pdf): ?>
<htmlpagefooter name="MyFooter">
    <div class="inv-foot">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="width:70%;">PT. ISKOM SARANA NUSANTARA | Jakarta Timur | WA: 081210846420</td>
                <td style="width:30%; text-align:right;">Kwitansi #<?= esc($rental['invoice_number']) ?></td>
            </tr>
        </table>
    </div>
</htmlpagefooter>
<?php else: ?>
    <!-- Footer regular web -->
    <div class="inv-foot">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="width:70%;">PT. ISKOM SARANA NUSANTARA | Jakarta Timur | WA: 081210846420</td>
                <td style="width:30%; text-align:right;">Kwitansi #<?= esc($rental['invoice_number']) ?></td>
            </tr>
        </table>
    </div>
<?php endif; ?>

</body>
</html>
