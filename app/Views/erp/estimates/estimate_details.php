<?php

use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\EstimatesModel;
use App\Models\ProjectsModel;
use App\Models\ConstantsModel;
use App\Models\EstimatesitemsModel;

$request = \Config\Services::request();
$SystemModel         = new SystemModel();
$UsersModel          = new UsersModel();
$EstimatesModel      = new EstimatesModel();
$ProjectsModel       = new ProjectsModel();
$ConstantsModel      = new ConstantsModel();
$EstimatesitemsModel = new EstimatesitemsModel();

// Ambil session dan data user yang login
$session   = \Config\Services::session();
$usession  = $session->get('sup_username');
$segment_id = $request->uri->getSegment(3);
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// Decode segment menjadi ID estimate
$invoice_id = udecode($segment_id);

// Ambil pengaturan sistem dan info perusahaan
$xin_system       = erp_company_settings();
$inv_company_info = $UsersModel->where('user_id', $xin_system['company_id'])->first();

// Ambil data estimate berdasarkan ID
$result = $EstimatesModel->where('estimate_id', $invoice_id)->first();

// 1) Ganti `user_id` → `client_id`
// 2) Buat sistem untuk mencari nama client berdasarkan `client_id`
$client_data = $UsersModel->where('user_id', $result['client_id'])->first();
if ($client_data) {
  $client_name = trim($client_data['first_name'] . ' ' . $client_data['last_name']);
} else {
  $client_name = '--';
}

// Ambil item-item di dalam estimate
$invoice_items = $EstimatesitemsModel->where('estimate_id', $invoice_id)->findAll();

// Ambil setting ERP
$ci_erp_settings = $SystemModel->where('setting_id', 1)->first();

// (Opsional) Siapkan data status
if ($result['status'] == 0) {
  $status = '<span class="badge badge-light-primary">' . lang('Main.xin_estimated') . '</span>';
} else if ($result['status'] == 1) {
  $status = '<span class="badge badge-light-success">' . lang('Main.xin_invoiced') . '</span>';
} else if ($result['status'] == 2) {
  $status = '<span class="badge badge-light-danger">' . lang('Projects.xin_project_cancelled') . '</span>';
}

// (Opsional) Metode pembayaran
$_payment_method = $ConstantsModel
  ->where('type', 'payment_method')
  ->where('constants_id', $result['payment_method'])
  ->first();

if ($_payment_method) {
  $ipayment_method = $_payment_method['category_name'];
} else {
  $ipayment_method = '--';
}
?>

<div class="row justify-content-md-center print-invoice">
  <div class="col-md-10">
    <div class="container">
      <div>
        <div class="card" id="printTable">
          <div class="card-header">
            <!-- Tampilkan client_id (jika diperlukan) -->
            <p>Client ID: <?= $result['client_id']; ?></p>

            <?php
            // Hitung jumlah work log (item) yang ada
            $total_logs = count($invoice_items);
            ?>
            <!-- Nama client + jumlah work log -->
            <h5>
              <?= esc($client_name); ?>
              <strong>(<?= $total_logs; ?> Work Log<?= $total_logs !== 1 ? 's' : ''; ?>)</strong>
            </h5>
          </div>

          <div class="card-body">
            <!-- 
              Bagian detail lain (logo perusahaan, dsb.) bisa dihapus atau disembunyikan 
              sesuai kebutuhan. Pastikan "view work log" tidak terhapus total.
            -->

            <!-- Bagian untuk menampilkan item (deskripsi pekerjaan atau log) -->
            <div class="table-responsive">
              <table class="table invoice-detail-table">
                <thead>
                  <tr class="thead-default">
                    <th>No</th> <!-- Kolom nomor -->
                    <th><?= lang('Main.xin_description'); ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $i = 1; // Mulai hitungan dari 1
                  foreach ($invoice_items as $item) {
                  ?>
                    <tr>
                      <td><?= $i; ?></td> <!-- Tampilkan nomor urut -->
                      <td>
                        <h6><?= $item['item_name']; ?></h6>
                      </td>
                    </tr>
                  <?php
                    $i++; // Tambahkan 1 setiap kali loop berakhir
                  }
                  ?>
                </tbody>
              </table>
            </div>

            <!-- Bagian Terms & Conditions -->
          </div><!-- /.card-body -->
        </div><!-- /.card -->
      </div><!-- /.div -->
    </div><!-- /.container -->
  </div><!-- /.col-md-10 -->
</div><!-- /.row -->