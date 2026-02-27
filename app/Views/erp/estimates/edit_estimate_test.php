<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\ProjectsModel;
use App\Models\ConstantsModel;
use App\Models\EstimatesModel;
use App\Models\EstimatesitemsModel;

$SystemModel          = new SystemModel();
$UsersModel           = new UsersModel();
$LanguageModel        = new LanguageModel();
$ProjectsModel        = new ProjectsModel();
$ConstantsModel       = new ConstantsModel();
$EstimatesModel       = new EstimatesModel();
$EstimatesitemsModel  = new EstimatesitemsModel();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$request    = \Config\Services::request();

$segment_id  = $request->uri->getSegment(3); // encoded estimate id
$estimate_id = udecode($segment_id);         // decode ID

// Ambil info user login
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// Ambil data estimate & item terkait dari DB
if($user_info['user_type'] == 'staff'){
    $get_invoice   = $EstimatesModel->where('company_id', $user_info['company_id'])
                                    ->where('estimate_id', $estimate_id)
                                    ->first();
    $invoice_items = $EstimatesitemsModel->where('estimate_id', $estimate_id)->findAll();
} else {
    $get_invoice   = $EstimatesModel->where('company_id', $usession['sup_user_id'])
                                    ->where('estimate_id', $estimate_id)
                                    ->first();
    $invoice_items = $EstimatesitemsModel->where('estimate_id', $estimate_id)->findAll();
}

$xin_system = erp_company_settings();

$estimate_number = $get_invoice['estimate_number'] ?? '';
$estimate_date   = $get_invoice['estimate_date']   ?? '';
?>

<?php $get_animate = ''; ?>
<div class="row <?php echo $get_animate; ?>">
  <div class="col-md-12">
    <div class="card">
      <!-- Card Header -->
      <div class="card-header with-elements">
        <span class="card-header-title mr-2">
          <strong><?= lang('Main.xin_update_estimate'); ?></strong>
        </span>
      </div>
      <!-- Card Body -->
      <div class="card-body" aria-expanded="true">
        <div class="row m-b-1">
          <div class="col-md-12">
            <?php
              // Form config; gunakan hidden field "token" dan "type" agar controller tahu update record
              $attributes = [
                'name'         => 'update_invoice',
                'id'           => 'xin-form',
                'autocomplete' => 'off',
                'class'        => 'form'
              ];
              $hidden = [
                'token' => $segment_id,
                'type'  => 'add_record'
              ];
              echo form_open('erp/estimates/update_estimate', $attributes, $hidden);
            ?>
            <div class="bg-white">
              <div class="box-block">
                <!-- Row: Estimate Number & Date -->
                <div class="row">
                  <!-- Estimate Number -->
                  <div class="col-md-3">
                    <div class="form-group">
                      <label><?= lang('Main.xin_estimate_number'); ?> <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <div class="input-group-prepend">
                          <span class="input-group-text"><i class="fas fa-file-invoice"></i></span>
                        </div>
                        <input type="text"
                               class="form-control"
                               name="estimate_number"
                               placeholder="<?= lang('Main.xin_estimate_number'); ?>"
                               value="<?= $estimate_number; ?>">
                      </div>
                    </div>
                  </div>
                  <!-- Estimate Date -->
                  <div class="col-md-3">
                    <div class="form-group">
                      <label><?= lang('Main.xin_estimate_date'); ?> <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input type="text"
                               class="form-control date"
                               name="estimate_date"
                               placeholder="<?= lang('Main.xin_estimate_date'); ?>"
                               value="<?= $estimate_date; ?>">
                        <div class="input-group-append">
                          <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                        </div>
                      </div>
                    </div>
                  </div>
                  <!-- Tambahkan field lain jika diperlukan -->
                </div> <!-- /.row -->
                <hr>
                <!-- Row: Items (Existing + New) -->
                <div class="row">
                  <div class="col-md-12">
                    <div class="form-group">
                      <!-- Existing Items Container -->
                      <div class="ci-item-values">
                        <div data-repeater-list="items" id="item-list-existing">
                          <?php 
                          if(!empty($invoice_items)):
                            $i = 1;
                            foreach($invoice_items as $item):
                              $item_id   = $item['estimate_item_id'];
                              $item_name = $item['item_name'];
                          ?>
                          <div data-repeater-item="">
                            <div class="row item-row">
                              <!-- Nomor Urut -->
                              <div class="col-md-1 d-flex align-items-center justify-content-center">
                                <label class="mb-0"><?= $i; ?></label>
                              </div>
                              <!-- Input Existing Item -->
                              <div class="col-md-9">
                                <div class="form-group mb-1">
                                  <!-- Hidden untuk identifikasi item existing -->
                                  <input type="hidden"
                                         name="item[<?= $item_id; ?>]"
                                         value="<?= $item_id; ?>">
                                  <input type="text"
                                         class="form-control item_name"
                                         name="eitem_name[<?= $item_id; ?>]"
                                         placeholder="Item Name"
                                         value="<?= $item_name; ?>">
                                </div>
                              </div>
                              <!-- Tombol Hapus (misalnya, baris pertama tidak boleh dihapus) -->
                              <div class="col-md-2 d-flex align-items-center mt-2">
                                <button type="button"
                                  <?php if($i == 1){ echo 'disabled="disabled"'; } ?>
                                  class="btn icon-btn btn-sm btn-outline-danger remove-invoice-item-ol"
                                  data-repeater-delete=""
                                  data-record-id="<?= uencode($item_id); ?>">
                                  <span class="fa fa-trash"></span>
                                </button>
                              </div>
                            </div>
                          </div>
                          <?php 
                              $i++;
                            endforeach; 
                          else:
                          ?>
                          <!-- Jika tidak ada existing item, tampilkan satu baris kosong -->
                          <div data-repeater-item="">
                            <div class="row item-row">
                              <div class="col-md-1 d-flex align-items-center justify-content-center">
                                <label class="mb-0">1</label>
                              </div>
                              <div class="col-md-9">
                                <div class="form-group mb-1">
                                  <input type="text"
                                         class="form-control item_name"
                                         name="item_name[]"
                                         placeholder="Item Name">
                                </div>
                              </div>
                              <div class="col-md-2 d-flex align-items-center mt-2">
                                <button type="button"
                                        disabled="disabled"
                                        class="btn icon-btn btn-sm btn-outline-secondary"
                                        data-repeater-delete="">
                                  <span class="fa fa-trash"></span>
                                </button>
                              </div>
                            </div>
                          </div>
                          <?php endif; ?>
                        </div> <!-- /#item-list-existing -->
                      </div> <!-- /.ci-item-values -->

                      <!-- New Items Container -->
                      <div id="item-list-new"></div>

                      <!-- Tombol Add New Item -->
                      <div class="form-group overflow-hidden1 mt-3">
                        <div class="col-xs-12">
                          <button type="button"
                                  class="btn btn-sm btn-primary"
                                  id="add-invoice-item">
                            <?= lang('Invoices.xin_title_add_item'); ?>
                          </button>
                        </div>
                      </div>

                      <!-- Tombol Submit -->
                      <div class="card-footer text-right">
                        <button type="submit"
                                name="invoice_submit"
                                class="btn btn-primary pull-right my-1"
                                style="margin-right: 5px;">
                          <?= lang('Main.xin_update_estimate'); ?>
                        </button>
                      </div>
                    </div> <!-- /.form-group -->
                  </div> <!-- /.col-md-12 -->
                </div> <!-- /.row -->
              </div> <!-- /.box-block -->
            </div> <!-- /.bg-white -->
            <?php echo form_close(); ?>
          </div> <!-- /.col-md-12 -->
        </div> <!-- /.row.m-b-1 -->
      </div> <!-- /.card-body -->
    </div> <!-- /.card -->
  </div> <!-- /.col-md-12 -->
</div> <!-- /.row -->




<!-- //edit_estimate
    public function edit_estimate()
    {
        $session = \Config\Services::session();
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        
        // [1] LOAD MODELS
        $EventsModel = new \App\Models\EventsModel();
        $StaffdetailsModel = new \App\Models\StaffdetailsModel();
        
        $usession = $session->get('sup_username');
        $EstimatesModel = new EstimatesModel();
        $request = \Config\Services::request();
        
        // Validation & Permissions
        $ifield_id = udecode($request->uri->getSegment(3));
        $isegment_val = $EstimatesModel->where('estimate_id', $ifield_id)->first();
        if (!$isegment_val) {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }
        
        // Permission Checks
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        if ($user_info['user_type'] != 'company') {
            if (!in_array('estimate4', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        // [2] FETCH JOB DESKS (MOVED UP - MUST BE BEFORE RETURN)
        $job_desks = [];
        if ($user_info['user_type'] == 'company') {
            $job_desks = $EventsModel->where('company_id', $usession['sup_user_id'])->findAll();
        } else {
            $staff_details = $StaffdetailsModel->where('user_id', $usession['sup_user_id'])->first();
            if ($staff_details) {
                $job_desks = $EventsModel->where('designation_id', $staff_details['designation_id'])->findAll();
            }
        }
        $data['job_desks'] = $job_desks; // Now this is actually passed to the view

        // [3] PREPARE VIEW
        $data['title'] = lang('Main.xin_edit_estimate') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'create_estimates';
        $data['breadcrumbs'] = lang('Main.xin_edit_estimate');

        $data['subview'] = view('erp/estimates/edit_estimate', $data);
        
        // FINAL RETURN (This must be the LAST line)
        return view('erp/layout/layout_main', $data); 
    } -->