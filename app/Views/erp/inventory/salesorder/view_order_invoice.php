<?php
use App\Models\SystemModel;
use App\Models\ProductsssModel;
use App\Models\RentalModel;

$request = \Config\Services::request();
$session = \Config\Services::session();
$usession = $session->get('sup_username');

$rental_id = udecode($request->uri->getSegment(3));

// Inisialisasi model
$RentalModel = new RentalModel();
$ProductsssModel = new ProductsssModel();

// Ambil data rental
$rental = $RentalModel->where('rental_id', $rental_id)->first();
if (!$rental) {
  echo "<div style='color:red; text-align:center; margin-top:40px;'>Invoice tidak ditemukan.</div>";
  return;
}

// Ambil data laptop/produk
$product = $ProductsssModel->where('product_id', $rental['laptop_id'])->first();
$purchase_price = $product['purchase_price'] ?? 0;
$qty = $rental['total_laptop'] ?? 1;
$total = $purchase_price * $qty;

// Ambil setting sistem
$xin_system = erp_company_settings();

// Format nama penyewa dan alamat
$client_name = $rental['nama_pribadi'] ?? $rental['nama_perusahaan'] ?? 'Tidak Diketahui';
$alamat_ktp = $rental['desa_ktp'].', '.$rental['kecamatan_ktp'].', '.$rental['kabupaten_ktp'].', '.$rental['provinsi_ktp'];
$alamat_domisili = $rental['desa_current'].', '.$rental['kecamatan_current'].', '.$rental['kabupaten_current'].', '.$rental['provinsi_current'];
$kontak = $rental['whatsapp'] ?? '-';
?>

<style>
  .invoice-container { font-family: Arial; color: #000; margin: 20px; }
  .invoice-header { text-align: center; margin-top: 10px; }
  .invoice-header h2 { color: red; font-weight: bold; }
  .company-info, .invoice-meta { font-size: 13px; }
  .company-info { float: left; width: 60%; }
  .invoice-meta { float: right; width: 35%; text-align: right; }
  .clearfix::after { content: ""; display: table; clear: both; }
  .invoice-details { margin-top: 30px; font-size: 14px; }
  .invoice-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 14px; }
  .invoice-table th, .invoice-table td { border: 1px solid #000; padding: 8px; text-align: left; }
  .invoice-summary td { padding: 5px 8px; font-size: 14px; }
  .text-right { text-align: right; }
  .btn-print { display: inline-block; margin: 10px 0; padding: 8px 16px; background-color: green; color: #fff; border: none; cursor: pointer; }
  @media print { .btn-print { display: none; } }
</style>

<div class="invoice-container">
  <div class="text-right">
    <button onclick="window.print()" class="btn-print">Print</button>
  </div>

  <div class="invoice-header">
    <h2>INVOICE</h2>
  </div>

  <div class="clearfix">
    <div class="company-info">
      <strong>ISTANA KOMPUTER</strong><br>
      Kp. Makasar, Jl. Nyata, gg. Kumpi No 29 B, 13570<br>
      Jakarta Timur<br>
      081210846420
    </div>
    <div class="invoice-meta">
      <img src="<?= base_url(); ?>/uploads/logo/Foxgeen_Logo.png" width="120"><br><br>
      <strong>DATE:</strong> <?= date('d/m/Y', strtotime($rental['created_at'])); ?><br>
      <strong>INVOICE NO:</strong> <?= $rental['invoice_number']; ?>
    </div>
  </div>

  <div class="invoice-details">
    <div class="to">
      <strong>DITUJUKAN KEPADA:</strong><br>
      <strong>Nama:</strong> <?= $client_name; ?><br>
      <strong>WhatsApp:</strong> <?= $kontak; ?><br>
      <strong>Alamat KTP:</strong> <?= $alamat_ktp; ?><br>
      <strong>Alamat Sekarang:</strong> <?= $alamat_domisili; ?>
    </div>

    <table class="invoice-table">
      <thead>
        <tr>
          <th>LAPTOP</th>
          <th>QTY</th>
          <th>UNIT PRICE</th>
          <th>TOTAL</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><?= $product['product_name'] ?? '-'; ?></td>
          <td><?= $qty; ?></td>
          <td><?= number_to_currency($purchase_price, $xin_system['default_currency'], null, 0); ?>/bulan</td>
          <td><?= number_to_currency($total, $xin_system['default_currency'], null, 0); ?></td>
        </tr>
      </tbody>
    </table>

    <div style="margin-top: 10px;">
      <strong>REK BNI:</strong> 0246918341 a/n: RIDWAN<br>
      <strong>Periode:</strong> <?= date('d F Y', strtotime($rental['invoice_date'])); ?> - <?= date('d F Y', strtotime($rental['invoice_due_date'])); ?>
    </div>

    <table class="invoice-summary" style="width: 100%; margin-top: 20px;">
      <tr>
        <td style="width: 70%"></td>
        <td>
          <table style="width: 100%;">
            <tr>
              <td>SUBTOTAL:</td>
              <td class="text-right"><?= number_to_currency($total, $xin_system['default_currency'], null, 0); ?></td>
            </tr>
            <tr>
              <td>TAX RATE:</td>
              <td class="text-right">0%</td>
            </tr>
            <tr>
              <td>DISCOUNT:</td>
              <td class="text-right">0%</td>
            </tr>
            <tr>
              <td>SHIPPING:</td>
              <td class="text-right">0</td>
            </tr>
            <tr style="font-weight: bold;">
              <td>Total:</td>
              <td class="text-right"><?= number_to_currency($total, $xin_system['default_currency'], null, 0); ?></td>
            </tr>
          </table>
        </td>
      </tr>
    </table>

    <div style="margin-top: 40px;">
      Hormat Kami,
      <br><br>
      <br><br>
      <br><br>
      <strong>RIDWAN</strong>
    </div>
  </div>
</div>
