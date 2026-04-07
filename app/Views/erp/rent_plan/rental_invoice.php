<?php
use CodeIgniter\I18n\Time;

$_isPaid       = ($rental['status_pembayaran'] ?? '') === 'sudah';
$_namaCustomer = $rental['jenis_sewa'] === 'perusahaan'
    ? ($rental['nama_perusahaan'] ?? '-')
    : ($rental['nama_pribadi'] ?? '-');
$_qty    = (int)($rental['total_laptop'] ?? 1);
$_laptop = $laptopNames[$rental['laptop_id']] ?? 'Laptop / Notebook';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Invoice <?= esc($rental['invoice_number']) ?></title>
<?php
// Ambil logo dari ci_erp_settings setting_id=1
try {
    $SystemModel = new \App\Models\SystemModel();
    $sys_row = $SystemModel->where('setting_id', 1)->first();
    $_logo = ($sys_row && !empty($sys_row['other_logo']))
        ? base_url('uploads/logo/other/'.$sys_row['other_logo'])
        : '';
} catch (\Throwable $e) {
    $_logo = '';
}
?>
<style>
* { box-sizing:border-box; margin:0; padding:0; }
body { background:#f4f4f4; font-family:'Segoe UI',Arial,sans-serif; font-size:13px; color:#222; }

.toolbar { max-width:820px; margin:0 auto; padding:12px 0; display:flex; gap:8px; }
.toolbar button { padding:7px 20px; border-radius:6px; font-size:12px; cursor:pointer; border:1px solid #999; background:#fff; }
.toolbar .primary { background:#1e3a5f; color:#fff; border-color:#1e3a5f; }

.inv { max-width:820px; margin:0 auto 40px; background:#fff; box-shadow:0 2px 16px rgba(0,0,0,.10); }

/* ── HEADER ── */
.inv-head { background:#fff; border-bottom:4px solid #1e3a5f; padding:24px 36px; display:flex; justify-content:space-between; align-items:center; }
.inv-head .brand img { height:52px; }
.inv-head .brand .tagline { font-size:12px; color:#1e3a5f; margin-top:5px; letter-spacing:.5px; font-weight:600; }
.inv-head .inv-id { text-align:right; }
.inv-head .inv-id h1 { font-size:26px; font-weight:800; letter-spacing:3px; color:#1e3a5f; }
.inv-head .inv-id span { font-size:11px; color:#64748b; display:block; margin-top:2px; }

/* ── STATUS STRIPE ── */
.status-stripe {
    background: <?= $_isPaid ? '#16a34a' : '#b45309' ?>;
    color:#fff; padding:8px 36px; font-size:12px; font-weight:700;
    letter-spacing:1.5px; text-transform:uppercase; display:flex; align-items:center; gap:8px;
}
.status-stripe .dot { width:8px; height:8px; background:#fff; border-radius:50%; opacity:.7; }

/* ── BODY ── */
.inv-body { padding:28px 36px; }

/* Info grid */
.info-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px; }
.info-box { border:1px solid #e0e0e0; border-radius:6px; padding:14px 16px; }
.info-box .lbl { font-size:9px; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#888; margin-bottom:8px; }
.info-box p { font-size:12.5px; line-height:1.7; color:#444; }
.info-box strong { color:#1e3a5f; font-size:13.5px; display:block; margin-bottom:2px; }

/* Date row */
.date-row { display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px; margin-bottom:24px; }
.date-box { border-left:3px solid #1e3a5f; padding:6px 12px; }
.date-box .lbl { font-size:9px; color:#888; text-transform:uppercase; letter-spacing:1px; margin-bottom:3px; }
.date-box .val { font-size:13px; font-weight:700; color:#1e3a5f; }

/* Table */
.inv-table { width:100%; border-collapse:collapse; margin-bottom:20px; font-size:12.5px; }
.inv-table thead tr { background:#1e3a5f; color:#fff; }
.inv-table thead th { padding:10px 14px; text-align:left; font-size:10px; text-transform:uppercase; letter-spacing:.8px; font-weight:700; }
.inv-table thead th:last-child { text-align:right; }
.inv-table tbody td { padding:12px 14px; border-bottom:1px solid #f0f0f0; color:#444; vertical-align:top; }
.inv-table tbody td:last-child { text-align:right; font-weight:700; color:#1e3a5f; }
.inv-table tfoot td { padding:8px 14px; font-size:12px; }
.inv-table tfoot .subtotal { color:#666; border-top:1px solid #e8e8e8; }
.inv-table tfoot .ongkir { color:#666; }
.inv-table tfoot .grand { background:#f7f9fc; font-size:14px; font-weight:800; color:#1e3a5f; border-top:2px solid #1e3a5f; }
.inv-table tfoot td:last-child { text-align:right; }

/* Payment note */
.pay-note { border:1px solid <?= $_isPaid ? '#86efac' : '#fed7aa' ?>; background:<?= $_isPaid ? '#f0fdf4' : '#fffbeb' ?>; border-radius:6px; padding:14px 18px; margin-bottom:20px; display:flex; align-items:center; gap:14px; }
.pay-note .icon { width:38px; height:38px; background:<?= $_isPaid ? '#16a34a' : '#b45309' ?>; color:#fff; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:18px; font-weight:800; flex-shrink:0; }
.pay-note .text h5 { font-size:13px; font-weight:700; color:<?= $_isPaid ? '#15803d' : '#92400e' ?>; }
.pay-note .text p { font-size:11.5px; color:#666; margin-top:2px; }

/* Digital signature */
.sig-section { display:flex; justify-content:flex-end; margin-top:20px; }
.sig-box { text-align:center; width:260px; }
.sig-box .lbl { font-size:11px; color:#888; margin-bottom:4px; }
.sig-box .city { font-size:12px; color:#444; margin-bottom:2px; }
.sig-box .space { height:110px; display:flex; align-items:center; justify-content:center; }
.sig-box .space img { max-height:110px; max-width:220px; }
.sig-box .name { font-weight:700; font-size:15px; color:#1e3a5f; border-top:1.5px solid #ccc; padding-top:6px; }
.sig-box .role { font-size:12px; color:#888; margin-top:2px; }

/* Footer */
.inv-foot { background:#f7f9fc; border-top:1px solid #e8e8e8; padding:14px 36px; display:flex; justify-content:space-between; align-items:center; font-size:10.5px; color:#888; }

@media print {
    body { background:#fff; }
    .toolbar { display:none !important; }
    .inv { box-shadow:none; max-width:100%; }
    @page { margin:10mm; }
}
</style>
</head>
<body>

<div class="toolbar">
    <button class="primary" onclick="window.print()">🖨️ Print / Save PDF</button>
    <button onclick="window.close()">✕ Tutup</button>
</div>

<div class="inv">

    <!-- Header -->
    <div class="inv-head">
        <div class="brand">
            <?php if (!empty($_logo)): ?>
            <img src="<?= $_logo ?>" alt="Logo">
            <?php else: ?>
            <img src="<?= base_url('uploads/logo/other/isn_logo.png') ?>" alt="ISN Logo" onerror="this.style.display='none'">
            <?php endif; ?>
            <div class="tagline">PT. ISKOM SARANA NUSANTARA</div>
        </div>
        <div class="inv-id">
            <h1>INVOICE</h1>
            <span><?= esc($rental['invoice_number']) ?></span>
        </div>
    </div>

    <!-- Status -->
    <div class="status-stripe">
        <div class="dot"></div>
        <?= $_isPaid ? '✓ LUNAS / PAID' : '⚠ BELUM LUNAS / UNPAID' ?>
    </div>

    <div class="inv-body">

        <!-- Info -->
        <div class="info-grid">
            <div class="info-box">
                <div class="lbl">Dari</div>
                <strong>PT. ISKOM SARANA NUSANTARA</strong>
                <p>Jl. Bukti No 29 B, Rt 11, Rw 01, Kp. Makasar, Jakarta Timur<br>iskomsarananusantara@gmail.com<br>WA: 081210846420</p>
            </div>
            <div class="info-box">
                <div class="lbl">Tagihan Kepada</div>
                <strong><?= esc($_namaCustomer) ?></strong>
                <p>
                    <?php if (!empty($rental['whatsapp'])): ?>WA: <?= esc($rental['whatsapp']) ?><br><?php endif; ?>
                    <?= esc($rental['provinsi_current'] ?? '') ?><?= !empty($rental['kabupaten_current']) ? ', '.esc($rental['kabupaten_current']) : '' ?>
                </p>
            </div>
        </div>

        <!-- Dates -->
        <div class="date-row">
            <div class="date-box">
                <div class="lbl">Tanggal Invoice</div>
                <div class="val"><?= !empty($rental['invoice_date']) ? date('d M Y', strtotime($rental['invoice_date'])) : '-' ?></div>
            </div>
            <div class="date-box">
                <div class="lbl">Jatuh Tempo</div>
                <div class="val"><?= !empty($rental['invoice_due_date']) ? date('d M Y', strtotime($rental['invoice_due_date'])) : '-' ?></div>
            </div>
            <div class="date-box" style="border-left-color:<?= $_isPaid ? '#16a34a' : '#b45309' ?>">
                <div class="lbl">Durasi Sewa</div>
                <div class="val" style="color:<?= $_isPaid ? '#16a34a' : '#b45309' ?>"><?= $totalHari ?> Hari</div>
            </div>
        </div>

        <!-- Items Table -->
        <table class="inv-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Deskripsi</th>
                    <th>Qty</th>
                    <th>Durasi</th>
                    <th>Harga/Hari</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>
                        <strong style="color:#1e3a5f;"><?= esc($_laptop) ?></strong><br>
                        <span style="font-size:11px;color:#888;">Sewa Laptop — <?= ucfirst($rental['jenis_sewa'] ?? 'pribadi') ?></span>
                    </td>
                    <td><?= $_qty ?> unit</td>
                    <td><?= $totalHari ?> hari</td>
                    <td>Rp <?= number_format($_qty > 0 && $totalHari > 0 ? $subTotal / $_qty / $totalHari : 0, 0, ',', '.') ?></td>
                    <td>Rp <?= number_format($subTotal, 0, ',', '.') ?></td>
                </tr>
                <?php if ($biayaKirim > 0): ?>
                <tr>
                    <td>2</td>
                    <td>
                        <strong style="color:#1e3a5f;">Biaya Pengiriman</strong><br>
                        <span style="font-size:11px;color:#888;"><?= esc($tipePengiriman ?: 'Ongkos Kirim') ?></span>
                    </td>
                    <td>1</td>
                    <td>—</td>
                    <td>Rp <?= number_format($biayaKirim, 0, ',', '.') ?></td>
                    <td>Rp <?= number_format($biayaKirim, 0, ',', '.') ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="subtotal">
                    <td colspan="5">Subtotal</td>
                    <td>Rp <?= number_format($subTotal, 0, ',', '.') ?></td>
                </tr>
                <?php if ($biayaKirim > 0): ?>
                <tr class="ongkir">
                    <td colspan="5">Biaya Pengiriman</td>
                    <td>Rp <?= number_format($biayaKirim, 0, ',', '.') ?></td>
                </tr>
                <?php endif; ?>
                <tr class="grand">
                    <td colspan="5">TOTAL</td>
                    <td>Rp <?= number_format($totalPrice, 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- Payment Status -->
        <div class="pay-note">
            <div class="icon"><?= $_isPaid ? '✓' : '!' ?></div>
            <div class="text">
                <h5><?= $_isPaid ? 'Pembayaran Telah Dikonfirmasi' : 'Menunggu Pembayaran' ?></h5>
                <p><?= $_isPaid ? 'Terima kasih! Transaksi sewa Anda telah selesai.' : 'Silakan lakukan pembayaran sebelum tanggal jatuh tempo.' ?></p>
            </div>
        </div>

        <?php if (!empty($rental['notes'])): ?>
        <div style="background:#f8fafc;border:1px solid #e0e0e0;border-radius:6px;padding:12px 16px;margin-bottom:16px;font-size:12px;color:#555;">
            <strong style="font-size:10px;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Catatan</strong>
            <?= esc($rental['notes']) ?>
        </div>
        <?php endif; ?>

        <!-- TTD Digital -->
        <div class="sig-section">
            <div class="sig-box">
                <div class="lbl">Hormat Kami,</div>
                <div class="city"><?= date('d M Y') ?></div>
                <div class="space">
                    <img src="<?= base_url('uploads/signatures/ridwan_ttd.png') ?>" alt="" onerror="this.style.display='none'">
                </div>
                <div class="name">RIDWAN</div>
                <div class="role">PT. ISKOM SARANA NUSANTARA</div>
            </div>
        </div>

    </div><!-- end body -->

    <!-- Footer -->
    <div class="inv-foot">
        <span>PT. ISKOM SARANA NUSANTARA &nbsp;|&nbsp; Jl. Bukti No 29 B, Kp. Makasar, Jakarta Timur &nbsp;|&nbsp; WA: 081210846420</span>
        <span>Invoice #<?= esc($rental['invoice_number']) ?></span>
    </div>

</div>

</body>
</html>
