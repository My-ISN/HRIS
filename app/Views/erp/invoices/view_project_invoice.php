<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\InvoicesModel;
use App\Models\ProjectsModel;
use App\Models\ConstantsModel;
use App\Models\InvoiceitemsModel;


$request = \Config\Services::request();
$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$InvoicesModel = new InvoicesModel();
$ProjectsModel = new ProjectsModel();
$ConstantsModel = new ConstantsModel();
$InvoiceitemsModel = new InvoiceitemsModel();

/* Company Details view
*/		
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$segment_id = $request->uri->getSegment(3);
/////
$invoice_id = udecode($segment_id);
$xin_system = erp_company_settings();
$inv_company_info = $UsersModel->where('user_id', $xin_system['company_id'])->first();
$result = $InvoicesModel->where('invoice_id', $invoice_id)->first();
$company_info = $UsersModel->where('user_id', $result['client_id'])->where('user_type', 'customer')->first();
if($company_info){
	$company_contact = $company_info['first_name'].' '.$company_info['last_name'];
	$address_1 = $company_info['address_1'].' '.$company_info['address_2'];
	$cemail = $company_info['email'];
	$ccontact_number = $company_info['contact_number'];
	$csz = $company_info['city'].', '.$company_info['state'].' '.$company_info['zipcode'];
} else {
	$csz = '--';
	$cemail = '--';
	$address_1 = '--';
	$ccontact_number = '--';
	$company_contact = '--';
}
$invoice_items = $InvoiceitemsModel->where('invoice_id', $invoice_id)->findAll();

$ci_erp_settings = $SystemModel->where('setting_id', 1)->first();



if($result['status'] == 0){
	$status = '<span class="badge badge-light-danger">'.lang('Invoices.xin_unpaid').'</span>';
} else if($result['status'] == 1) {
	$status = '<span class="badge badge-light-success">'.lang('Invoices.xin_paid').'</span>';
} else {
	$status = '<span class="badge badge-light-info">'.lang('Projects.xin_project_cancelled').'</span>';
}
$_payment_method = $ConstantsModel->where('type','payment_method')->where('constants_id', $result['payment_method'])->first();
if($_payment_method){
	$ipayment_method = $_payment_method['category_name'];
} else {
	$ipayment_method = '--';
}
?>
<?php<?php if (!isset($is_pdf) || !$is_pdf): ?>
<div class="row justify-content-md-center d-print-none m-b-10">
<div class="card-body">
  <div class="col-lg-12 col-md-12 invoice-btn-group text-center">
    <button type="button" class="btn btn-print-invoice waves-effect waves-light btn-success m-b-10">
    <?= lang('Invoices.xin_print_download_invoice');?>
    </button>
  </div>
  </div>
</div>
<?php endif; ?>

<?php if (isset($is_pdf) && $is_pdf): ?>
<style>
    body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 11px; }
    .table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    .table th, .table td { padding: 8px; vertical-align: top; }
    .invoice-detail-table th { background: #f8fafc; border-bottom: 2px solid #e2e8f0; text-align: left; }
    .invoice-detail-table td { border-bottom: 1px solid #f1f5f9; }
    .text-right { text-align: right; }
    .nowrap { white-space: nowrap; }
    .invoice-total { width: 300px; margin-left: auto; }
    
    @page {
        margin-top: 10mm;
        margin-bottom: 20mm;
        margin-header: 5mm;
        margin-footer: 5mm;
        footer: html_ProjectFooter;
    }
    .inv-foot { background:#f8fafc; border-top:1px solid #e2e8f0; padding:12px 30px; font-size:10px; color:#94a3b8; }
</style>
<?php endif; ?>

<?php
if (isset($is_pdf) && $is_pdf) {
    $_logo = FCPATH . 'uploads/logo/other/' . $ci_erp_settings['other_logo'];
    if (!file_exists($_logo)) {
        $_logo = '';
    }
} else {
    $_logo = base_url() . '/uploads/logo/other/' . $ci_erp_settings['other_logo'];
}
?>

<div class="row justify-content-md-center print-invoice"> 
  <!-- [ basic-alert ] start -->
  <div class="col-md-10"> 
    <!-- [ Invoice ] start -->
    <div class="container">
      <div>
        <div class="card" id="printTable">
        <div class="card-header">
            <h5>
              <?= lang('Invoices.xin_view_invoice').' #'.$result['invoice_number'];?>
            </h5>
          </div>
          <div class="card-body">
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
                <tr>
                    <td style="width: 70%;">
                        <div class="invoice-box">
                            <?php if ($_logo): ?>
                            <img class="img-fluid" width="171" height="30" src="<?= $_logo ?>" alt="<?= $inv_company_info['company_name'];?>">
                            <?php endif; ?>
                            <div style="margin-top: 10px;">
                                <strong><?= $inv_company_info['company_name'];?></strong><br>
                                <?= $inv_company_info['address_1'];?>, <?= $inv_company_info['address_2'];?><br>
                                <?= $inv_company_info['email'];?><br>
                                <?= $inv_company_info['contact_number'];?>
                            </div>
                        </div>
                    </td>
                    <td style="width: 30%; text-align: right; vertical-align: top;">
                        <h6 class="m-b-20">
                            <?= lang('Invoices.xin_invoice_number');?>
                            <span>#<?= $result['invoice_number'];?></span>
                        </h6>
                        <h6 class="text-uppercase text-primary">
                            <?= lang('Main.xin_total');?>: 
                            <span class="nowrap"><?= number_to_currency($result['grand_total'],$xin_system['default_currency'],null,0);?></span>
                        </h6>
                    </td>
                </tr>
            </table>

            <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
                <tr>
                    <td style="width: 33%; vertical-align: top;">
                        <h6><?= lang('Main.xin_client_info');?>:</h6>
                        <strong><?= $company_contact;?></strong><br>
                        <?= $address_1;?><br>
                        <?= $csz;?><br>
                        <?= $ccontact_number;?><br>
                        <?= $cemail;?>
                    </td>
                    <td style="width: 33%; vertical-align: top;">
                        <h6><?= lang('Main.xin_order_info');?>:</h6>
                        <table class="table table-borderless" style="margin: 0; padding: 0;">
                            <tr>
                                <th style="padding: 2px 0;"><?= lang('Main.xin_e_details_date');?>:</th>
                                <td style="padding: 2px 0;"><?= $result['created_at'];?></td>
                            </tr>
                            <tr>
                                <th style="padding: 2px 0;"><?= lang('Main.dashboard_xin_status');?>:</th>
                                <td style="padding: 2px 0;"><?= $status;?></td>
                            </tr>
                            <?php if($result['status'] == 1) { ?>
                            <tr>
                                <th style="padding: 2px 0;"><?= lang('Invoices.xin_payment');?>:</th>
                                <td style="padding: 2px 0;"><?= $ipayment_method;?></td>
                            </tr>
                            <?php } ?>
                        </table>
                    </td>
                    <td style="width: 33%;"></td>
                </tr>
            </table>

            <div class="row">
              <div class="col-sm-12">
                <div class="table-responsive">
                  <table class="table invoice-detail-table">
                    <thead>
                      <tr class="thead-default">
                        <th style="width: 50%;"><?= lang('Main.xin_description');?></th>
                        <th style="width: 10%;" class="text-right"><?= lang('Main.xin_qty');?></th>
                        <th style="width: 20%;" class="text-right"><?= lang('Invoices.xin_amount');?></th>
                        <th style="width: 20%;" class="text-right"><?= lang('Main.xin_total');?></th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach($invoice_items as $item){?>
                      <tr>
                        <td>
                            <strong><?= $item['item_name'];?></strong>
                        </td>
                        <td class="text-right"><?= $item['item_qty'];?></td>
                        <td class="text-right nowrap"><?= number_to_currency($item['item_unit_price'],$xin_system['default_currency'],null,0);?></td>
                        <td class="text-right nowrap"><?= number_to_currency($item['item_sub_total'],$xin_system['default_currency'],null,0);?></td>
                      </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-sm-12">
                <table class="table invoice-total" style="width: 300px; float: right;">
                  <tbody>
                    <tr>
                      <th class="text-right"><?= lang('Invoices.xin_subtotal');?>:</th>
                      <td class="text-right nowrap"><?= number_to_currency($result['sub_total_amount'],$xin_system['default_currency'],null,0);?></td>
                    </tr>
                    <tr>
                      <th class="text-right"><?= lang('Invoices.xin_tax');?> (0%):</th>
                      <td class="text-right nowrap"><?= number_to_currency($result['total_tax'],$xin_system['default_currency'],null,0);?></td>
                    </tr>
                    <tr>
                      <th class="text-right"><?= lang('Invoices.xin_discount');?> (0%):</th>
                      <td class="text-right nowrap"><?= number_to_currency($result['total_discount'],$xin_system['default_currency'],null,0);?></td>
                    </tr>
                    <tr class="text-info">
                      <th class="text-right" style="border-top: 2px solid #1e3a5f;">
                        <h5 class="text-primary"><?= lang('Main.xin_total');?>:</h5>
                      </th>
                      <td class="text-right nowrap" style="border-top: 2px solid #1e3a5f;">
                        <h5 class="text-primary"><?= number_to_currency($result['grand_total'],$xin_system['default_currency'],null,0);?></h5>
                      </td>
                    </tr>
                  </tbody>
                </table>
                <div style="clear: both;"></div>
              </div>
            </div>
            <div class="row" style="margin-top: 20px;">
              <div class="col-sm-12">
                <h6><?= lang('Invoices.xin_terms_condition');?>:</h6>
                <p><?= $xin_system['invoice_terms_condition'];?></p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- [ Invoice ] end --> 
  </div>
</div>

<?php if (isset($is_pdf) && $is_pdf): ?>
<htmlpagefooter name="ProjectFooter">
    <div class="inv-foot">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="width:70%;"><?= $inv_company_info['company_name'];?> | <?= $inv_company_info['email'];?> | <?= $inv_company_info['contact_number'];?></td>
                <td style="width:30%; text-align:right;">Invoice #<?= $result['invoice_number'];?></td>
            </tr>
        </table>
    </div>
</htmlpagefooter>
<?php endif; ?>
</div>
