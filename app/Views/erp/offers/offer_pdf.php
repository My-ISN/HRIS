<?php
/**
 * VIEW: erp/offers/offer_pdf.php
 * Surat Penawaran Harga (PDF / mPDF), A4 — desain informatif.
 * Variabel dari Offers::generate_pdf(): $offer, $items, $client, $company, $xin_system,
 * $ttd_nama, $ttd_jabatan.
 */

if (!function_exists('terbilang_offer')) {
    function terbilang_offer($angka)
    {
        $angka    = abs((float) $angka);
        $bilangan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        $temp = '';
        if ($angka < 12) {
            $temp = $bilangan[(int) $angka];
        } elseif ($angka < 20) {
            $temp = terbilang_offer($angka - 10) . ' belas';
        } elseif ($angka < 100) {
            $r = terbilang_offer((int) $angka % 10);
            $temp = terbilang_offer((int) ($angka / 10)) . ' puluh' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 200) {
            $r = terbilang_offer($angka - 100);
            $temp = 'seratus' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 1000) {
            $r = terbilang_offer((int) $angka % 100);
            $temp = terbilang_offer((int) ($angka / 100)) . ' ratus' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 2000) {
            $r = terbilang_offer($angka - 1000);
            $temp = 'seribu' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 1000000) {
            $r = terbilang_offer((int) $angka % 1000);
            $temp = terbilang_offer((int) ($angka / 1000)) . ' ribu' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 1000000000) {
            $r = terbilang_offer((int) $angka % 1000000);
            $temp = terbilang_offer((int) ($angka / 1000000)) . ' juta' . ($r !== '' ? " $r" : '');
        } elseif ($angka < 1000000000000) {
            $r = terbilang_offer(fmod($angka, 1000000000));
            $temp = terbilang_offer((int) ($angka / 1000000000)) . ' milyar' . ($r !== '' ? " $r" : '');
        }
        return trim($temp);
    }
}

$nama_customer = !empty($offer['customer_name_manual'])
    ? $offer['customer_name_manual']
    : ($client ? trim(($client['first_name'] ?? '') . ' ' . ($client['last_name'] ?? '')) : 'Pelanggan');
$nama_perusahaan = !empty($offer['customer_company'])
    ? $offer['customer_company']
    : ($client && !empty($client['company_name']) ? $client['company_name'] : '');
$alamat_customer = $offer['customer_address'] ?? '';
$terbilang = terbilang_offer($offer['grand_total']);
$ada_ppn = (float) $offer['total_tax'] > 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Penawaran <?= $offer['offer_number']; ?></title>
<style>
    body {
        font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        color: #1f2937;
        font-size: 12px;
        line-height: 1.5;
    }
    .topbar { background-color: #1e3a8a; height: 6px; }
    .header-table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    .company-name { font-size: 19px; font-weight: bold; color: #1e3a8a; letter-spacing: 0.3px; }
    .company-tagline { font-size: 10px; color: #3b82f6; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
    .company-details { font-size: 10px; color: #555555; line-height: 1.45; margin-top: 4px; }
    .doc-box { border: 1.5px solid #1e3a8a; border-radius: 6px; padding: 10px 12px; }
    .doc-title { font-size: 13px; font-weight: bold; color: #1e3a8a; text-transform: uppercase; letter-spacing: 1px; }
    .doc-meta { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-top: 4px; }
    .doc-meta td { padding: 1px 0; }
    .doc-meta .lbl { color: #6b7280; }
    .doc-meta .val { font-weight: bold; color: #111827; text-align: right; }
    .section-title {
        font-size: 10px; font-weight: bold; color: #1e3a8a; text-transform: uppercase;
        letter-spacing: 0.8px; line-height: 1.6; padding-bottom: 4px;
    }
    .party-table { width: 100%; border-collapse: collapse; margin-top: 18px; }
    .party-box { border: 1px solid #e5e7eb; border-left: 4px solid #3b82f6; background-color: #f9fafb; padding: 10px 12px; }
    .party-name { font-size: 13px; font-weight: bold; color: #111827; }
    .party-line { font-size: 11px; color: #374151; }
    .items-table { width: 100%; border-collapse: collapse; margin-top: 18px; }
    .items-table th {
        background-color: #1e3a8a; color: #ffffff; font-size: 10px; font-weight: bold;
        text-transform: uppercase; letter-spacing: 0.5px; padding: 8px 8px; border: 1px solid #1e3a8a;
    }
    .items-table td { padding: 8px 8px; border: 1px solid #e5e7eb; vertical-align: top; font-size: 11px; }
    .items-table tr.alt td { background-color: #f9fafb; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .bold { font-weight: bold; }
    .sum-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .sum-table td { padding: 4px 8px; font-size: 11px; border: 1px solid #e5e7eb; }
    .sum-label { text-align: right; width: 75%; background-color: #f9fafb; }
    .sum-val { text-align: right; font-weight: bold; width: 25%; }
    .grand-row td { background-color: #1e3a8a; color: #ffffff; font-size: 13px; font-weight: bold; border-color: #1e3a8a; }
    .terbilang { margin-top: 8px; border: 1px solid #e5e7eb; background-color: #eff6ff; padding: 8px 10px; font-size: 10.5px; }
    .terbilang .lbl { font-weight: bold; color: #1e3a8a; }
    .notes-container { border-left: 4px solid #3b82f6; background-color: #f8fafc; padding: 10px 12px; margin-top: 16px; font-size: 11px; }
    .notes-title { font-weight: bold; color: #1e3a8a; font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 4px; }
    .terms-box { margin-top: 14px; font-size: 9.5px; color: #6b7280; background-color: #f9fafb; border: 1px solid #e5e7eb; padding: 8px 12px; }
    .terms-box ol { margin: 4px 0 0 0; padding-left: 16px; }
    .terms-box li { margin-bottom: 2px; }
    .contact-box { margin-top: 14px; border: 1px solid #e5e7eb; padding: 8px 12px; font-size: 10px; color: #374151; }
    .contact-box .bold { color: #1e3a8a; }
    .sign-table { width: 100%; margin-top: 22px; }
    .sign-col { width: 50%; text-align: center; vertical-align: top; }
    .sign-space { height: 62px; }
    .sign-name { text-decoration: underline; font-weight: bold; font-size: 12px; }
    .sign-role { font-size: 9.5px; color: #6b7280; margin-top: 2px; }
    .footer { margin-top: 18px; border-top: 1px solid #e5e7eb; padding-top: 6px; font-size: 8.5px; color: #9ca3af; text-align: center; }
</style>
</head>
<body>

<div class="topbar"></div>

<!-- KOP -->
<table class="header-table">
    <tr>
        <td style="vertical-align: top; width: 58%;">
            <div class="company-name">PT. ISKOM SARANA NUSANTARA</div>
            <div class="company-tagline">Sewa Laptop &amp; Solusi IT</div>
            <div class="company-details">
                Jl. Bukti No. 29 B, RT 11 / RW 01, Kp. Makasar, Jakarta Timur<br>
                Telp/WA: 0812-1084-6420 &nbsp;|&nbsp; Email: info@istanakomputer.com<br>
                Website: istanakomputer.com
            </div>
        </td>
        <td style="vertical-align: top; width: 42%;">
            <div class="doc-box">
                <div class="doc-title">Surat Penawaran Harga</div>
                <table class="doc-meta">
                    <tr><td class="lbl">Nomor</td><td class="val"><?= $offer['offer_number']; ?></td></tr>
                    <tr><td class="lbl">Tanggal</td><td class="val"><?= date('d F Y', strtotime($offer['invoice_date'])); ?></td></tr>
                    <tr><td class="lbl">Berlaku s.d.</td><td class="val"><?= date('d F Y', strtotime($offer['invoice_due_date'])); ?></td></tr>
                </table>
            </div>
        </td>
    </tr>
</table>

<!-- KEPADA + RINGKASAN -->
<table class="party-table">
    <tr>
        <td style="width: 60%; padding-right: 12px; vertical-align: top;">
            <div class="party-box">
                <div style="font-size:3px; line-height:6px;">&nbsp;</div>
                <div class="section-title">Ditunjukkan Kepada</div>
                <div style="font-size:3px; line-height:7px;">&nbsp;</div>
                <div class="party-name"><?= esc($nama_customer); ?></div>
                <?php if ($nama_perusahaan !== ''): ?>
                    <div class="party-line"><?= esc($nama_perusahaan); ?></div>
                <?php endif; ?>
                <?php if ($alamat_customer !== ''): ?>
                    <div class="party-line" style="color:#6b7280;">Alamat: <?= esc($alamat_customer); ?></div>
                <?php endif; ?>
            </div>
        </td>
        <td style="width: 40%; vertical-align: top;">
            <div class="party-box" style="border-left-color: #1e3a8a;">
                <div style="font-size:3px; line-height:6px;">&nbsp;</div>
                <div class="section-title">Ringkasan Penawaran</div>
                <div style="font-size:3px; line-height:7px;">&nbsp;</div>
                <div class="party-line">Nilai penawaran: <span class="bold">Rp <?= number_format($offer['grand_total'], 0, ',', '.'); ?></span></div>
                <div class="party-line">Pajak: <span class="bold"><?= $ada_ppn ? 'PPN ' . floatval($offer['tax_type']) . '%' : 'Tidak termasuk PPN'; ?></span></div>
                <div class="party-line">Jumlah item: <span class="bold"><?= count($items); ?> baris</span></div>
            </div>
        </td>
    </tr>
</table>

<!-- ITEM -->
<table class="items-table">
    <thead>
        <tr>
            <th class="text-center" width="26px">No</th>
            <th>Deskripsi Produk / Layanan Jasa</th>
            <th class="text-center" width="46px">Qty</th>
            <th class="text-right" width="105px">Harga Satuan</th>
            <th class="text-right" width="120px">Jumlah (IDR)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $i => $item): ?>
            <tr class="<?= $i % 2 === 1 ? 'alt' : ''; ?>">
                <td class="text-center"><?= $i + 1; ?></td>
                <td><?= esc($item['item_name']); ?></td>
                <td class="text-center"><?= esc($item['item_qty']); ?></td>
                <td class="text-right">Rp <?= number_format($item['item_unit_price'], 0, ',', '.'); ?></td>
                <td class="text-right bold">Rp <?= number_format($item['item_sub_total'], 0, ',', '.'); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- TOTAL -->
<table class="sum-table">
    <tr>
        <td class="sum-label">Subtotal</td>
        <td class="sum-val">Rp <?= number_format($offer['sub_total_amount'], 0, ',', '.'); ?></td>
    </tr>
    <?php if ($offer['total_discount'] > 0): ?>
        <tr>
            <td class="sum-label">Diskon <?= $offer['discount_type'] == '2' ? '(' . floatval($offer['discount_figure']) . '%)' : ''; ?></td>
            <td class="sum-val">- Rp <?= number_format($offer['total_discount'], 0, ',', '.'); ?></td>
        </tr>
    <?php endif; ?>
    <?php if ($ada_ppn): ?>
        <tr>
            <td class="sum-label">Pajak PPN (<?= floatval($offer['tax_type']); ?>%)</td>
            <td class="sum-val">Rp <?= number_format($offer['total_tax'], 0, ',', '.'); ?></td>
        </tr>
    <?php endif; ?>
    <tr class="grand-row">
        <td class="sum-label" style="background-color:#1e3a8a; color:#ffffff; border-color:#1e3a8a;">GRAND TOTAL</td>
        <td class="sum-val" style="border-color:#1e3a8a;">Rp <?= number_format($offer['grand_total'], 0, ',', '.'); ?></td>
    </tr>
</table>

<div class="terbilang">
    <span class="lbl">Terbilang:</span> <?= ucfirst($terbilang); ?> Rupiah
</div>

<?php if (!empty($offer['invoice_note'])): ?>
    <div class="notes-container">
        <div class="notes-title">Catatan &amp; Ketentuan Sewa</div>
        <div style="white-space: pre-line; color: #374151;"><?= esc($offer['invoice_note']); ?></div>
    </div>
<?php endif; ?>

<div class="terms-box">
    <strong style="color:#374151;">Syarat &amp; Ketentuan Umum:</strong>
    <ol>
        <li>Harga penawaran di atas bersifat mengikat selama masa berlaku penawaran masih aktif.</li>
        <li>Pembayaran dapat dilakukan melalui transfer bank resmi ke rekening perusahaan Istana Komputer.</li>
        <li>Pengiriman dan pengambilan unit laptop dijadwalkan setelah pembayaran dikonfirmasi.</li>
    </ol>
</div>

<div class="contact-box">
    <span class="bold">Butuh bantuan?</span> Hubungi tim kami di <span class="bold">WA 0812-1084-6420</span>
    atau email <span class="bold">info@istanakomputer.com</span> — siap membantu penjadwalan dan pengiriman unit laptop Anda.
</div>

<!-- TANDA TANGAN -->
<table class="sign-table">
    <tr>
        <td style="width: 55%;"></td>
        <td class="sign-col">
            <div>Hormat Kami,</div>
            <div class="company-name" style="font-size: 12px; margin-top: 4px;">PT. ISKOM SARANA NUSANTARA</div>
            <div class="sign-space"></div>
            <div class="sign-name"><?= esc($ttd_nama ?? ($company ? trim(($company['first_name'] ?? '') . ' ' . ($company['last_name'] ?? '')) : 'Ridwan')); ?></div>
            <div class="sign-role"><?= esc($ttd_jabatan ?? 'Marketing Leader'); ?></div>
        </td>
    </tr>
</table>

<div class="footer">
    Dokumen ini dibuat otomatis oleh sistem ERP PT. ISKOM SARANA NUSANTARA &nbsp;|&nbsp; <?= $offer['offer_number']; ?>
</div>

</body>
</html>
