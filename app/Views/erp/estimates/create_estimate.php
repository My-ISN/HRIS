<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\ProjectsModel;
use App\Models\ConstantsModel;

$SystemModel   = new SystemModel();
$UsersModel    = new UsersModel();
$LanguageModel = new LanguageModel();
$ProjectsModel = new ProjectsModel();
$ConstantsModel= new ConstantsModel();

$session   = \Config\Services::session();
$usession  = $session->get('sup_username');
$router    = service('router');
$xin_system= erp_company_settings();
$user      = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$locale    = service('request')->getLocale();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if($user_info['user_type'] == 'staff'){
  $tax_types = $ConstantsModel->where('company_id', $user_info['company_id'])
                              ->where('type','tax_type')
                              ->findAll();
} else {
  $tax_types = $ConstantsModel->where('company_id', $usession['sup_user_id'])
                              ->where('type','tax_type')
                              ->findAll();
}
$xin_system = erp_company_settings();

// Generate nomor invoice/estimate acak
$inv_info = generate_random_employeeid();
?>

<?php $get_animate = ''; ?>
<div class="row <?php echo $get_animate; ?>">
  <div class="col-md-12">
    <div class="card">
      <!-- Header -->
      <div class="card-header with-elements">
        <span class="card-header-title mr-2">
          <strong><?= lang('Main.xin_create_new_estimate'); ?></strong>
        </span>
      </div>

      <!-- Body -->
      <div class="card-body" aria-expanded="true" style="">
        <div class="row m-b-1">
          <div class="col-md-12">
            <?php
            // Form
            $attributes = array('name' => 'create_invoice', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form');
            $hidden     = array('user_id' => 0);
            echo form_open('erp/estimates/create_new_estimate', $attributes, $hidden);
            ?>
            <div class="bg-white">
              <div class="box-block">
                <!-- Row: Estimate Number & Date -->
                <div class="row">
                  <!-- Estimate Number -->
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="invoice_date">
                        <?= lang('Main.xin_estimate_number'); ?> <span class="text-danger">*</span>
                      </label>
                      <div class="input-group">
                        <div class="input-group-prepend">
                          <span class="input-group-text"><i class="fas fa-file-invoice"></i></span>
                        </div>
                        <input class="form-control"
                               placeholder="<?= lang('Main.xin_estimate_number'); ?>"
                               name="estimate_number"
                               type="text"
                               value="<?= $inv_info; ?>">
                      </div>
                    </div>
                  </div>

                  <!-- Estimate Date -->
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="invoice_date">
                        <?= lang('Main.xin_estimate_date'); ?> <span class="text-danger">*</span>
                      </label>
                      <div class="input-group">
                        <input class="form-control date"
                               placeholder="<?= lang('Main.xin_estimate_date'); ?>"
                               name="estimate_date"
                               type="text"
                               value="<?= date("Y-m-d") ?>">
                        <div class="input-group-append">
                          <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Jika ingin due date, buka komentar di bawah:
                  <div class="col-md-3">
                    <div class="form-group">
                      <label for="invoice_due_date">
                        <?= lang('Main.xin_estimate_due_date'); ?> <span class="text-danger">*</span>
                      </label>
                      <div class="input-group">
                        <input class="form-control date"
                               placeholder="<?= lang('Main.xin_estimate_due_date'); ?>"
                               name="estimate_due_date"
                               type="text"
                               value="">
                        <div class="input-group-append">
                          <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                        </div>
                      </div>
                    </div>
                  </div>
                  -->
                </div>
                <hr>

                <!-- Row: Items -->
                <div class="row">
                  <div class="col-md-12">
                    <div class="form-group">
                      <!-- Data Repeater (jika dipakai) -->
                      <div class="ci-item-values">
                        <div data-repeater-list="items">
                          <div data-repeater-item="">
                            <!-- Baris pertama (nomor 1) -->
                            <div class="row item-row">
                              <!-- Nomor di kiri -->
                              <div class="col-md-1 d-flex align-items-center justify-content-center">
                                <label class="mb-0">1</label>
                              </div>
                              <!-- Field "Item Name" -->
                              <div class="col-md-9">
                                <div class="form-group mb-1">
                                  <input type="text"
                                         class="form-control item_name"
                                         name="item_name[]"
                                         id="item_name"
                                         placeholder="Item Name">
                                </div>
                              </div>
                              <!-- Tombol Hapus (disabled di baris pertama) -->
                              <div class="col-md-2 d-flex align-items-center mt-2">
                                <button type="button"
                                        disabled="disabled"
                                        class="btn icon-btn btn-sm btn-outline-secondary waves-effect waves-light"
                                        data-repeater-delete="">
                                  <span class="fa fa-trash"></span>
                                </button>
                              </div>
                            </div><!-- /.row.item-row -->
                          </div><!-- /.data-repeater-item -->
                        </div><!-- /.data-repeater-list -->
                      </div><!-- /.ci-item-values -->

                      <!-- Tempat menambahkan baris item baru -->
                      <div id="item-list"></div>

                      <!-- Tombol Add Item -->
                      <div class="form-group overflow-hidden1">
                        <div class="col-xs-12">
                          <button type="button"
                                  data-repeater-create=""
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
                          <?= lang('Main.xin_create_new_estimate'); ?>
                        </button>
                      </div>
                    </div><!-- /.form-group -->
                  </div><!-- /.col-md-12 -->
                </div><!-- /.row -->
              </div><!-- /.box-block -->
            </div><!-- /.bg-white -->
            <?php echo form_close(); ?>
          </div><!-- /.col-md-12 -->
        </div><!-- /.row.m-b-1 -->
      </div><!-- /.card-body -->
    </div><!-- /.card -->
  </div><!-- /.col-md-12 -->
</div><!-- /.row -->
