<?php 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\OrdersModel;
use App\Models\ConstantsModel;

$session        = \Config\Services::session();
$usession       = $session->get('sup_username');

$UsersModel     = new UsersModel();
$RolesModel     = new RolesModel();
$SystemModel    = new SystemModel();
$OrdersModel    = new OrdersModel();
$ConstantsModel = new ConstantsModel();

$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$xin_system = erp_company_settings();

if($user_info['user_type'] == 'staff' || $user_info['user_type'] == 'customer'){
	$get_invoices   = $OrdersModel->where('company_id', $user_info['company_id'])->orderBy('order_id', 'ASC')->paginate(8);
	$count_invoices = $OrdersModel->where('company_id', $user_info['company_id'])->orderBy('order_id', 'ASC')->countAllResults();
	$company_id     = $user_info['company_id'];
} else {
	$get_invoices   = $OrdersModel->where('company_id', $usession['sup_user_id'])->orderBy('order_id', 'ASC')->paginate(8);
	$count_invoices = $OrdersModel->where('company_id', $usession['sup_user_id'])->orderBy('order_id', 'ASC')->countAllResults();
	$company_id     = $usession['sup_user_id'];
}
$pager = $OrdersModel->pager;

// Hitung persentase status
$unpaid = $OrdersModel->where('company_id',$company_id)->where('status', 0)->countAllResults();
$paid   = $OrdersModel->where('company_id',$company_id)->where('status', 1)->countAllResults();

if($count_invoices < 1) {
  $unpaid = 0;
} else {
  $unpaid = ($unpaid / $count_invoices) * 100;
}
$unpaid = number_format((float)$unpaid, 1, '.', '');

if($count_invoices < 1) {
  $paid = 0;
} else {
  $paid = ($paid / $count_invoices) * 100;
}
$paid = number_format((float)$paid, 1, '.', '');
?>

<?php //if(in_array('sales_order1',staff_role_resource()) || in_array('sales_order2',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php //if(in_array('sales_order1',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item active">
      <a href="<?= site_url('erp/stock-orders');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span> 
        <span class="sw-icon feather icon-calendar"></span>
        <?= lang('Inventory.xin_sales_order');?>
        <div class="text-muted small">
          <?= lang('Main.xin_set_up');?> <?= lang('Inventory.xin_sales_order');?>
        </div>
      </a>
    </li>
    <?php //} ?>
    <?php //if(in_array('sales_order2',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable">
      <a href="<?= site_url('erp/create-order');?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span> 
        <span class="sw-icon fas fa-calendar-plus"></span>
        <?= lang('Inventory.xin_create_new_order');?>
        <div class="text-muted small">
          <?= lang('Inventory.xin_create_new_order');?>
        </div>
      </a>
    </li>
    <?php //} ?>
  </ul>
</div>
<hr class="border-light m-0 mb-3">
<?php //} ?>

<div class="row"> 
  <div class="col-xl-12 col-lg-12 filter-bar invoice-list">
    <nav class="navbar m-b-30 p-10">
      <ul class="nav">
        <li class="nav-item f-text active">
          <?= lang('Main.xin_list_all');?> <?= lang('Dashboard.xin_invoices_title');?>
        </li>
      </ul>
      <?php //if(in_array('sales_order2',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
      <div class="nav-item nav-grid f-view">
        <a href="<?= site_url().'erp/create-order';?>" class="btn waves-effect waves-light btn-primary btn-sm m-0">
          <i data-feather="plus"></i> <?= lang('Inventory.xin_create_new_order');?>
        </a>
      </div>
      <?php //} ?>
    </nav>

    <!-- <div class="card user-profile-list">
    <div class="card-body">
        <div class="row invoive-info d-pdrint-inline-flex justify-content-md-between mb-4">
          <div class="col-md-4">
            <label><?= lang('Main.xin_filter');?> :</label>
            <select class="form-control">
              <option value="all"><?= lang('Main.xin_all');?></option>
            </select>
          </div>
          <div class="col-md-4">
            <label><?= lang('Main.xin_select_month');?> :</label>
            <input type="month" class="form-control" value="<?= date('Y-m'); ?>">
          </div>
          <div class="col-md-4 text-right">
            <h6 class="text-primary text-uppercase">
              <?= lang('Main.xin_information');?>: <?= date('Y-m'); ?>
            </h6>
          </div>
        </div>
        </div>
        </div> -->

    <div class="card user-profile-list">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-striped">
            <thead class="text-primary">
              <tr class="text-uppercase">
                <th><?= lang('Invoices.xin_invoice_no');?></th>
                <th><?= lang('Dashboard.dashboard_employee');?></th>
                <th><?= lang('Invoices.xin_created');?></th>
                <th><?= lang('Invoices.xin_due');?></th>
                <th><?= lang('Invoices.xin_amount');?></th>
                <th><?= lang('Main.xin_status');?></th>
                <th><?= lang('Main.xin_actions');?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($get_invoices as $r): 
                $invoice_date     = set_date_format($r['invoice_date']);
                $invoice_due_date = set_date_format($r['invoice_due_date']);
                
                // Status badge
                if($r['status'] == 0){
                  $status = '<span class="badge badge-light-warning">'.lang('Invoices.xin_unpaid').'</span>';
                } else if($r['status'] == 1) {
                  $status = '<span class="badge badge-light-primary">'.lang('Invoices.xin_paid').'</span>';
                } else if($r['status'] == 2) {
                  $status = '<span class="badge badge-light-danger">'.lang('Projects.xin_project_cancelled').'</span>';
                } else if($r['status'] == 3) {
                  $status = '<span class="badge badge-light-info">'.lang('Inventory.xin_packed_orders_text').'</span>';
                } else {
                  $status = '<span class="badge badge-light-success">'.lang('Inventory.xin_delivered_orders_text').'</span>';
                }
                
                // Total
                $invoice_total = number_to_currency($r['grand_total'], $xin_system['default_currency'], null, 2);
                
                // Client info
                $client_info = $UsersModel->where('user_id', $r['customer_id'])->where('user_type','customer')->first();
                $iclient_info = $client_info ? $client_info['first_name'].' '.$client_info['last_name'] : '--';
              ?>
              <tr>
                <td><?= $r['order_number']; ?></td>
                <td><?= $iclient_info; ?></td>
                <td><?= $invoice_date; ?></td>
                <td><?= $invoice_due_date; ?></td>
                <td><?= $invoice_total; ?></td>
                <td><?= $status; ?></td>
                <td>
                  <div class="d-inline-block">
                    <!-- Tombol View -->
                    <a href="<?= site_url().'erp/order-detail/'.uencode($r['order_id']);?>" 
                       class="btn btn-primary btn-sm" 
                       data-toggle="tooltip" data-placement="top" 
                       title="<?= lang('Main.xin_view');?>">
                      <i class="fas fa-eye m-0"></i>
                    </a>
                    <!-- Dropdown Aksi Lain -->
                    <div class="btn-group">
                      <button type="button" 
                              class="btn btn-primary btn-sm dropdown-toggle" 
                              data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-bars"></i>
                      </button>
                      <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item" 
                           href="<?= site_url().'erp/print-order/'.uencode($r['order_id']);?>">
                          <i class="fas fa-download mr-2"></i> <?= lang('Invoices.xin_download_invoice');?>
                        </a>
                        <div class="dropdown-divider"></div>
                        <?php if($r['status']==0){ ?>
                          <?php if(in_array('invoice4',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                          <a class="dropdown-item" 
                             href="<?= site_url().'erp/edit-order/'.uencode($r['order_id']);?>">
                            <i class="fas fa-edit mr-2"></i> <?= lang('Invoices.xin_edit_invoice');?>
                          </a>
                          <?php } ?>
                        <?php } ?>
                        <?php if(in_array('invoice5',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                        <a href="#!" class="dropdown-item delete" 
                           data-toggle="modal" data-target=".delete-modal" 
                           data-record-id="<?= uencode($r['order_id']);?>">
                          <i class="feather icon-trash-2"></i> <?= lang('Invoices.xin_remove_invoice');?>
                        </a>
                        <?php } ?>
                      </div>
                    </div>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div> 

        <!-- Pagination -->
        <hr>
        <div class="p-2">
          <?= $pager->links(); ?>
        </div>
        </div>
      </div>
    </div>
    </div>
    
  </div>
  <!-- [ invoice-list ] end --> 
</div>
