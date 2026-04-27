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

$session   = \Config\Services::session();
$usession  = $session->get('sup_username');
$segment_id = $request->uri->getSegment(3);
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

$invoice_id = udecode($segment_id);

$xin_system       = erp_company_settings();
$inv_company_info = $UsersModel->where('user_id', $xin_system['company_id'])->first();

$result = $EstimatesModel->where('estimate_id', $invoice_id)->first();

$client_data = $UsersModel->where('user_id', $result['client_id'])->first();
$client_name = $client_data ? trim($client_data['first_name'] . ' ' . $client_data['last_name']) : '--';

$invoice_items = $EstimatesitemsModel->where('estimate_id', $invoice_id)->findAll();

$ci_erp_settings = $SystemModel->where('setting_id', 1)->first();

if ($result['status'] == 0) {
  $status = '<span class="badge badge-light-primary">' . lang('Main.xin_estimated') . '</span>';
} else if ($result['status'] == 1) {
  $status = '<span class="badge badge-light-success">' . lang('Main.xin_invoiced') . '</span>';
} else if ($result['status'] == 2) {
  $status = '<span class="badge badge-light-danger">' . lang('Projects.xin_project_cancelled') . '</span>';
}

$_payment_method = $ConstantsModel->where('type','payment_method')->where('constants_id',$result['payment_method'])->first();
$ipayment_method = $_payment_method ? $_payment_method['category_name'] : '--';

// ── Timelog summary (hari ini & bulan ini) ────────────────────────────────
$ProjecttimelogsModel = new \App\Models\ProjecttimelogsModel();
$employee_id = $usession['sup_user_id'];
$today       = date('Y-m-d');
$month_start = date('Y-m-01');
$month_end   = date('Y-m-t');

$hours_today = $ProjecttimelogsModel
    ->selectSum('total_hours')
    ->where('employee_id', $employee_id)
    ->where('start_date', $today)
    ->first()['total_hours'] ?? 0;

$hours_month = $ProjecttimelogsModel
    ->selectSum('total_hours')
    ->where('employee_id', $employee_id)
    ->where('start_date >=', $month_start)
    ->where('start_date <=', $month_end)
    ->first()['total_hours'] ?? 0;

function formatHoursDetail($decimal) {
    $h = floor($decimal);
    $m = round(($decimal - $h) * 60);
    if ($h > 0 && $m > 0) return "{$h}j {$m}m";
    if ($h > 0) return "{$h} jam";
    return "{$m} menit";
}
$today_label = formatHoursDetail((float)$hours_today);
$month_label = formatHoursDetail((float)$hours_month);
?>

<div class="row justify-content-md-center print-invoice">
  <div class="col-md-10">
    <div class="container">

      <!-- ── Summary Jam Produktif ──────────────────────────────────────── -->
      <div class="row mb-3">
        <div class="col-md-4 col-sm-6 mb-2">
          <div class="card" style="border-left:4px solid #6366f1;border-radius:10px">
            <div class="card-body py-3 px-3">
              <div style="font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px">
                <i class="feather icon-clock mr-1" style="color:#6366f1"></i> Jam Produktif Hari Ini
              </div>
              <div id="summary-today" style="font-size:24px;font-weight:800;color:#6366f1"><?= $today_label ?></div>
              <div style="font-size:11px;color:#94a3b8"><?= date('d M Y') ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-4 col-sm-6 mb-2">
          <div class="card" style="border-left:4px solid #10b981;border-radius:10px">
            <div class="card-body py-3 px-3">
              <div style="font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px">
                <i class="feather icon-calendar mr-1" style="color:#10b981"></i> Jam Produktif Bulan Ini
              </div>
              <div id="summary-month" style="font-size:24px;font-weight:800;color:#10b981"><?= $month_label ?></div>
              <div style="font-size:11px;color:#94a3b8"><?= date('M Y') ?></div>
            </div>
          </div>
        </div>
        <div class="col-md-4 col-sm-6 mb-2">
          <div class="card" style="border-left:4px solid #f59e0b;border-radius:10px">
            <div class="card-body py-3 px-3">
              <div style="font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px">
                <i class="feather icon-list mr-1" style="color:#f59e0b"></i> Total Task Work Log Ini
              </div>
              <div style="font-size:24px;font-weight:800;color:#f59e0b"><?= count($invoice_items) ?></div>
              <div style="font-size:11px;color:#94a3b8">task</div>
            </div>
          </div>
        </div>
      </div>
      <!-- ── End Summary ───────────────────────────────────────────────── -->

      <div>
        <div class="card" id="printTable">
          <div class="card-header">
            <p>Client ID: <?= $result['client_id']; ?></p>
            <?php $total_logs = count($invoice_items); ?>
            <h5>
              <?= esc($client_name); ?>
              <strong>(<?= $total_logs; ?> Work Log<?= $total_logs !== 1 ? 's' : ''; ?>)</strong>
            </h5>
          </div>

          <div class="card-body">
            <div class="table-responsive">
              <table class="table invoice-detail-table">
                <thead>
                  <tr class="thead-default">
                    <th>No</th>
                    <th><?= lang('Main.xin_description'); ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php $i = 1; foreach ($invoice_items as $item): ?>
                    <tr>
                      <td><?= $i; ?></td>
                      <td><h6><?= $item['item_name']; ?></h6></td>
                    </tr>
                  <?php $i++; endforeach; ?>
                </tbody>
              </table>
            </div>
          </div><!-- /.card-body -->
        </div><!-- /.card -->
      </div>
    </div><!-- /.container -->
  </div><!-- /.col-md-10 -->
</div><!-- /.row -->
