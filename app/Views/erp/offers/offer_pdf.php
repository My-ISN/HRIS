<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Penawaran <?= $offer['offer_number']; ?></title>
<style>
    body {
        font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        color: #333333;
        font-size: 13px;
        line-height: 1.5;
    }
    .header-table {
        width: 100%;
        border-bottom: 2px solid #3b82f6;
        padding-bottom: 15px;
        margin-bottom: 25px;
    }
    .company-name {
        font-size: 22px;
        font-weight: bold;
        color: #1e3a8a;
    }
    .company-details {
        font-size: 11px;
        color: #555555;
        line-height: 1.4;
    }
    .doc-title {
        text-align: right;
        font-size: 20px;
        font-weight: bold;
        color: #3b82f6;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .doc-meta {
        text-align: right;
        font-size: 12px;
        color: #555555;
        line-height: 1.4;
    }
    .billing-table {
        width: 100%;
        margin-bottom: 25px;
    }
    .billing-col {
        width: 50%;
        vertical-align: top;
    }
    .billing-title {
        font-size: 11px;
        font-weight: bold;
        color: #777777;
        text-transform: uppercase;
        border-bottom: 1px solid #e5e7eb;
        padding-bottom: 3px;
        margin-bottom: 8px;
    }
    .billing-details {
        line-height: 1.4;
    }
    .items-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 30px;
    }
    .items-table th {
        background-color: #f3f4f6;
        color: #1f2937;
        font-size: 11px;
        font-weight: bold;
        text-transform: uppercase;
        padding: 8px 10px;
        border: 1px solid #e5e7eb;
    }
    .items-table td {
        padding: 10px;
        border: 1px solid #e5e7eb;
        vertical-align: middle;
    }
    .items-table tfoot td {
        border: 1px solid #e5e7eb;
        padding: 8px 10px;
    }
    .text-right {
        text-align: right;
    }
    .text-center {
        text-align: center;
    }
    .font-weight-bold {
        font-weight: bold;
    }
    .bg-primary {
        background-color: #3b82f6;
        color: #ffffff;
    }
    .notes-container {
        border-left: 3px solid #3b82f6;
        background-color: #f9fafb;
        padding: 10px 15px;
        margin-top: 20px;
        font-size: 12px;
    }
    .notes-title {
        font-weight: bold;
        margin-bottom: 5px;
        color: #1e3a8a;
        font-size: 11px;
        text-transform: uppercase;
    }
    .terms-box {
        margin-top: 40px;
        font-size: 10px;
        color: #777777;
        line-height: 1.4;
    }
    .sign-table {
        width: 100%;
        margin-top: 50px;
    }
    .sign-col {
        width: 50%;
        text-align: center;
        vertical-align: top;
    }
    .sign-space {
        height: 75px;
    }
</style>
</head>
<body>

    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td>
                <div class="company-name">ISTANA KOMPUTER</div>
                <div class="company-details">
                    Jl. H. Asmawi No.14, Beji, Kecamatan Beji,<br>
                    Kota Depok, Jawa Barat 16421<br>
                    Telp: 0812-9655-5552 | Email: info@istanakomputer.com
                </div>
            </td>
            <td style="vertical-align: top;">
                <div class="doc-title">Surat Penawaran Harga</div>
                <table class="doc-meta" style="float: right;">
                    <tr>
                        <td class="font-weight-bold" style="padding-right: 10px;">Nomor Penawaran:</td>
                        <td><?= $offer['offer_number']; ?></td>
                    </tr>
                    <tr>
                        <td class="font-weight-bold" style="padding-right: 10px;">Tanggal:</td>
                        <td><?= date('d F Y', strtotime($offer['invoice_date'])); ?></td>
                    </tr>
                    <tr>
                        <td class="font-weight-bold" style="padding-right: 10px;">Berlaku S.D:</td>
                        <td><?= date('d F Y', strtotime($offer['invoice_due_date'])); ?></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Billing/Customer Section -->
    <table class="billing-table">
        <tr>
            <td class="billing-col" style="padding-right: 20px;">
                <div class="billing-title">Ditujukan Kepada:</div>
                <div class="billing-details">
                    <strong><?= !empty($offer['customer_name_manual']) ? esc($offer['customer_name_manual']) : ($client ? esc($client['first_name'] . ' ' . $client['last_name']) : 'Pelanggan'); ?></strong><br>
                    <?php 
                    $disp_company = !empty($offer['customer_company']) ? $offer['customer_company'] : ($client && !empty($client['company_name']) ? $client['company_name'] : '');
                    if (!empty($disp_company)): ?>
                        <?= esc($disp_company); ?><br>
                    <?php endif; ?>
                    <?php if ($client && !empty($client['address_1'])): ?>
                        <?= esc($client['address_1']); ?><br>
                    <?php endif; ?>
                    <?php if ($client && !empty($client['city'])): ?>
                        <?= esc($client['city']); ?><br>
                    <?php endif; ?>
                    <?php if ($client && !empty($client['contact_number'])): ?>
                        Telp: <?= esc($client['contact_number']); ?>
                    <?php endif; ?>
                </div>
            </td>
            <td class="billing-col" style="padding-left: 20px;">
                <div class="billing-title">Keterangan:</div>
                <div class="billing-details" style="font-size: 12px; color: #555555;">
                    Dengan hormat,<br>
                    Bersama ini kami sampaikan penawaran harga untuk produk/layanan jasa sewa sebagaimana tertera di bawah ini.
                </div>
            </td>
        </tr>
    </table>

    <!-- Item List Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th>Deskripsi Produk / Layanan Jasa</th>
                <th class="text-center" width="50px">Qty</th>
                <th class="text-right" width="130px">Harga Satuan</th>
                <th class="text-right" width="150px">Jumlah (IDR)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= esc($item['item_name']); ?></td>
                    <td class="text-center"><?= $item['item_qty']; ?></td>
                    <td class="text-right">Rp <?= number_format($item['item_unit_price'], 0, ',', '.'); ?></td>
                    <td class="text-right font-weight-bold">Rp <?= number_format($item['item_sub_total'], 0, ',', '.'); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-right font-weight-bold">Subtotal</td>
                <td class="text-right font-weight-bold">Rp <?= number_format($offer['sub_total_amount'], 0, ',', '.'); ?></td>
            </tr>
            <?php if ($offer['total_discount'] > 0): ?>
                <tr>
                  <td colspan="3" class="text-right text-success font-weight-bold">
                    Diskon <?= $offer['discount_type'] == '2' ? '(' . floatval($offer['discount_figure']) . '%)' : ''; ?>
                  </td>
                  <td class="text-right font-weight-bold">- Rp <?= number_format($offer['total_discount'], 0, ',', '.'); ?></td>
                </tr>
            <?php endif; ?>
            <?php if ($offer['total_tax'] > 0): ?>
                <tr>
                  <td colspan="3" class="text-right font-weight-bold">
                    Pajak PPN (<?= floatval($offer['tax_type']); ?>%)
                  </td>
                  <td class="text-right font-weight-bold">Rp <?= number_format($offer['total_tax'], 0, ',', '.'); ?></td>
                </tr>
            <?php endif; ?>
            <tr class="bg-primary">
                <td colspan="3" class="text-right font-weight-bold" style="font-size: 14px; border-color: #3b82f6;">Grand Total</td>
                <td class="text-right font-weight-bold" style="font-size: 14px; border-color: #3b82f6;">Rp <?= number_format($offer['grand_total'], 0, ',', '.'); ?></td>
            </tr>
        </tfoot>
    </table>

    <!-- Notes Section -->
    <?php if (!empty($offer['invoice_note'])): ?>
        <div class="notes-container">
            <div class="notes-title">Catatan Syarat & Ketentuan:</div>
            <div style="white-space: pre-line; line-height: 1.4; color: #555555;"><?= esc($offer['invoice_note']); ?></div>
        </div>
    <?php endif; ?>

    <!-- Signature Section -->
    <table class="sign-table">
        <tr>
            <td class="sign-col">
                <div>Penerima / Pelanggan</div>
                <div class="sign-space"></div>
                <div style="text-decoration: underline; font-weight: bold;">( ____________________ )</div>
                <div style="font-size: 10px; color: #777777; margin-top: 3px;">Tanda Tangan & Stempel</div>
            </td>
            <td class="sign-col">
                <div>Hormat Kami,</div>
                <div class="company-name" style="font-size: 13px; margin-top: 5px;">Istana Komputer</div>
                <div class="sign-space"></div>
                <div style="text-decoration: underline; font-weight: bold;"><?= esc($ttd_nama ?? ($company ? trim($company['first_name'] . ' ' . $company['last_name']) : 'Ridwan')); ?></div>
                <div style="font-size: 10px; color: #777777; margin-top: 3px;"><?= esc($ttd_jabatan ?? 'Marketing Leader'); ?></div>
            </td>
        </tr>
    </table>

    <!-- Generic Terms -->
    <div class="terms-box">
        <strong>Syarat & Ketentuan Umum:</strong>
        <ol style="margin-top: 4px; padding-left: 15px;">
            <li>Harga penawaran di atas bersifat mengikat selama masa berlaku penawaran masih aktif.</li>
            <li>Pembayaran dapat dilakukan melalui transfer bank resmi ke rekening perusahaan Istana Komputer.</li>
            <li>Barang/jasa sewa yang telah dipesan akan disiapkan setelah penandatanganan PO atau kontrak penawaran ini.</li>
        </ol>
    </div>

</body>
</html>
