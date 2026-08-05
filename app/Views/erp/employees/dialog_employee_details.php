<?php

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\ContractModel;
use App\Models\UserdocumentsModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$UsersModel = new UsersModel();
$ContractModel = new ContractModel();
$SystemModel = new SystemModel();
$UserdocumentsModel = new UserdocumentsModel();
$get_animate = '';
$xin_system = $SystemModel->where('setting_id', 1)->first();
if ($request->getGet('data') === 'user_allowance' && $request->getGet('field_id')) {
  $ifield_id = udecode($field_id);
  $result = $ContractModel->where('contract_option_id', $ifield_id)->first();
  //$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

  <div class="modal-header">
    <h5 class="modal-title">
      <?= lang('Employees.xin_edit_allowances'); ?>
      <span class="font-weight-light">
        <?= lang('Main.xin_information'); ?>
      </span> <br>
      <small class="text-muted">
        <?= lang('Main.xin_below_required_info'); ?>
      </small>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">×</span> </button>
  </div>
  <?php $attributes = array('name' => 'edit_allowance', 'id' => 'edit_allowance', 'autocomplete' => 'off', 'class' => 'm-b-1'); ?>
  <?php $hidden = array('_method' => 'EDIT', 'token' => $field_id); ?>
  <?= form_open('erp/employees/update_allowance', $attributes, $hidden); ?>
  <div class="modal-body">
    <div class="row">
      <div class="col-md-6">
        <div class="form-group">
          <label for="is_allowance_taxable">
            <?= lang('Employees.xin_allowance_option'); ?>
            <span class="text-danger">*</span></label>
          <select name="contract_tax_option" class="form-control" data-plugin="select_hrm">
            <option value="1" <?php if ($result['contract_tax_option'] == 1): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_salary_allowance_non_taxable'); ?>
            </option>
            <option value="2" <?php if ($result['contract_tax_option'] == 2): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_fully_taxable'); ?>
            </option>
            <option value="3" <?php if ($result['contract_tax_option'] == 3): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_partially_taxable'); ?>
            </option>
          </select>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="amount_option">
            <?= lang('Employees.xin_amount_option'); ?>
            <span class="text-danger">*</span></label>
          <select name="is_fixed" class="form-control" data-plugin="select_hrm">
            <option value="1" <?php if ($result['is_fixed'] == 1): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_title_tax_fixed'); ?>
            </option>
            <option value="2" <?php if ($result['is_fixed'] == 2): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_title_tax_percent'); ?>
            </option>
          </select>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="account_title">
            <?= lang('Dashboard.xin_title'); ?>
            <span class="text-danger">*</span></label>
          <input class="form-control" placeholder="<?= lang('Dashboard.xin_title'); ?>" name="option_title" type="text" value="<?= $result['option_title']; ?>">
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="account_number">
            <?= lang('Invoices.xin_amount'); ?>
            <span class="text-danger">*</span></label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text">
                <?= $xin_system['default_currency']; ?>
              </span></div>
            <input class="form-control" placeholder="<?= lang('Invoices.xin_amount'); ?>" name="contract_amount" type="text" value="<?= $result['contract_amount']; ?>">
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="month_year">Bulan (Opsional)</label>
          <select name="month_year" class="form-control" data-plugin="select_hrm">
            <option value="" <?php if (empty($result['month_year'])): ?> selected <?php endif; ?>>-- Semua Bulan (Rutin) --</option>
            <option value="januari" <?php if ($result['month_year'] === 'januari'): ?> selected <?php endif; ?>><?= lang('potongan.januari'); ?></option>
            <option value="februari" <?php if ($result['month_year'] === 'februari'): ?> selected <?php endif; ?>><?= lang('potongan.februari'); ?></option>
            <option value="maret" <?php if ($result['month_year'] === 'maret'): ?> selected <?php endif; ?>><?= lang('potongan.maret'); ?></option>
            <option value="april" <?php if ($result['month_year'] === 'april'): ?> selected <?php endif; ?>><?= lang('potongan.april'); ?></option>
            <option value="mei" <?php if ($result['month_year'] === 'mei'): ?> selected <?php endif; ?>><?= lang('potongan.mei'); ?></option>
            <option value="juni" <?php if ($result['month_year'] === 'juni'): ?> selected <?php endif; ?>><?= lang('potongan.juni'); ?></option>
            <option value="juli" <?php if ($result['month_year'] === 'juli'): ?> selected <?php endif; ?>><?= lang('potongan.juli'); ?></option>
            <option value="agustus" <?php if ($result['month_year'] === 'agustus'): ?> selected <?php endif; ?>><?= lang('potongan.agustus'); ?></option>
            <option value="september" <?php if ($result['month_year'] === 'september'): ?> selected <?php endif; ?>><?= lang('potongan.september'); ?></option>
            <option value="oktober" <?php if ($result['month_year'] === 'oktober'): ?> selected <?php endif; ?>><?= lang('potongan.oktober'); ?></option>
            <option value="november" <?php if ($result['month_year'] === 'november'): ?> selected <?php endif; ?>><?= lang('potongan.november'); ?></option>
            <option value="desember" <?php if ($result['month_year'] === 'desember'): ?> selected <?php endif; ?>><?= lang('potongan.desember'); ?></option>
          </select>
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal">
      <?= lang('Main.xin_close'); ?>
    </button>
    <button type="submit" class="btn btn-primary">
      <?= lang('Main.xin_update'); ?>
    </button>
  </div>
  <?= form_close(); ?>
  <script type="text/javascript">
    $(document).ready(function() {

      $('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
      $('[data-plugin="select_hrm"]').select2({
        width: '100%'
      });
      Ladda.bind('button[type=submit]');
      /* Edit data */
      $("#edit_allowance").submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $.ajax({
          type: "POST",
          url: e.target.action,
          data: obj.serialize() + "&is_ajax=1&type=edit_record&form=" + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
              $('input[name="csrf_token"]').val(JSON.csrf_hash);
              Ladda.stopAll();
            } else {
              // On page load: datatable
              var xin_table_allowances = $('#xin_table_all_allowances').dataTable({
                "bDestroy": true,
                "ajax": {
                  url: "<?= site_url("erp/employees/allowances_list/") . $request->getGet('uid'); ?>",
                  type: 'GET'
                },
                "language": {
                  "lengthMenu": dt_lengthMenu,
                  "zeroRecords": dt_zeroRecords,
                  "info": dt_info,
                  "infoEmpty": dt_infoEmpty,
                  "infoFiltered": dt_infoFiltered,
                  "search": dt_search,
                  "paginate": {
                    "first": dt_first,
                    "previous": dt_previous,
                    "next": dt_next,
                    "last": dt_last
                  },
                },
                "fnDrawCallback": function(settings) {
                  $('[data-toggle="tooltip"]').tooltip();
                }
              });
              xin_table_allowances.api().ajax.reload(function() {
                toastr.success(JSON.result);
                $('input[name="csrf_token"]').val(JSON.csrf_hash);
              }, true);
              $('.view-modal-data').modal('toggle');
              Ladda.stopAll();
            }
          }
        });
      });
    });
  </script>
<?php } else if ($request->getGet('data') === 'user_commission' && $request->getGet('field_id')) {
  $ifield_id = udecode($field_id);
  $result = $ContractModel->where('contract_option_id', $ifield_id)->first();
  //$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
  <div class="modal-header">
    <h5 class="modal-title">
      <?= lang('Employees.xin_edit_commissions'); ?>
      <span class="font-weight-light">
        <?= lang('Main.xin_information'); ?>
      </span> <br>
      <small class="text-muted">
        <?= lang('Main.xin_below_required_info'); ?>
      </small>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">×</span> </button>
  </div>
  <?php $attributes = array('name' => 'edit_commission', 'id' => 'edit_commission', 'autocomplete' => 'off', 'class' => 'm-b-1'); ?>
  <?php $hidden = array('_method' => 'EDIT', 'token' => $field_id); ?>
  <?= form_open('erp/employees/update_commission', $attributes, $hidden); ?>
  <div class="modal-body">
    <div class="row">
      <div class="col-md-6">
        <div class="form-group">
          <label for="is_allowance_taxable">
            <?= lang('Employees.xin_salary_commission_options'); ?>
            <span class="text-danger">*</span></label>
          <select name="contract_tax_option" class="form-control" data-plugin="select_hrm">
            <option value="1" <?php if ($result['contract_tax_option'] == 1): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_salary_allowance_non_taxable'); ?>
            </option>
            <option value="2" <?php if ($result['contract_tax_option'] == 2): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_fully_taxable'); ?>
            </option>
            <option value="3" <?php if ($result['contract_tax_option'] == 3): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_partially_taxable'); ?>
            </option>
          </select>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="amount_option">
            <?= lang('Employees.xin_amount_option'); ?>
            <span class="text-danger">*</span></label>
          <select name="is_fixed" class="form-control" data-plugin="select_hrm">
            <option value="1" <?php if ($result['is_fixed'] == 1): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_title_tax_fixed'); ?>
            </option>
            <option value="2" <?php if ($result['is_fixed'] == 2): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_title_tax_percent'); ?>
            </option>
          </select>
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label for="account_title">
            <?= lang('Dashboard.xin_title'); ?>
            <span class="text-danger">*</span></label>
          <input class="form-control" placeholder="<?= lang('Dashboard.xin_title'); ?>" name="option_title" type="text" value="<?= $result['option_title']; ?>">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label for="month_year">
            <?= lang('Employees.xin_award_month_year'); ?> (Bulan/Tahun)
          </label>
          <input class="form-control d_month_year" placeholder="<?= lang('Employees.xin_award_month_year'); ?>" name="month_year" type="text" value="<?= esc($result['month_year']); ?>">
        </div>
      </div>
      <div class="col-md-4">
        <div class="form-group">
          <label for="account_number">
            <?= lang('Invoices.xin_amount'); ?>
            <span class="text-danger">*</span></label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text">
                <?= $xin_system['default_currency']; ?>
              </span></div>
            <input class="form-control" placeholder="<?= lang('Invoices.xin_amount'); ?>" name="contract_amount" type="text" value="<?= $result['contract_amount']; ?>">
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal">
      <?= lang('Main.xin_close'); ?>
    </button>
    <button type="submit" class="btn btn-primary">
      <?= lang('Main.xin_update'); ?>
    </button>
  </div>
  <?= form_close(); ?>
  <script type="text/javascript">
    $(document).ready(function() {

      $('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
      $('[data-plugin="select_hrm"]').select2({
        width: '100%'
      });
      Ladda.bind('button[type=submit]');
      /* Edit data */
      $("#edit_commission").submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $.ajax({
          type: "POST",
          url: e.target.action,
          data: obj.serialize() + "&is_ajax=1&type=edit_record&form=" + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
              $('input[name="csrf_token"]').val(JSON.csrf_hash);
              Ladda.stopAll();
            } else {
              // On page load: datatable
              var xin_table_commissions = $('#xin_table_all_commissions').dataTable({
                "bDestroy": true,
                "ajax": {
                  url: "<?= site_url("erp/employees/commissions_list/") . $request->getGet('uid'); ?>",
                  type: 'GET'
                },
                "language": {
                  "lengthMenu": dt_lengthMenu,
                  "zeroRecords": dt_zeroRecords,
                  "info": dt_info,
                  "infoEmpty": dt_infoEmpty,
                  "infoFiltered": dt_infoFiltered,
                  "search": dt_search,
                  "paginate": {
                    "first": dt_first,
                    "previous": dt_previous,
                    "next": dt_next,
                    "last": dt_last
                  },
                },
                "fnDrawCallback": function(settings) {
                  $('[data-toggle="tooltip"]').tooltip();
                }
              });
              xin_table_commissions.api().ajax.reload(function() {
                toastr.success(JSON.result);
                $('input[name="csrf_token"]').val(JSON.csrf_hash);
              }, true);
              $('.view-modal-data').modal('toggle');
              Ladda.stopAll();
            }
          }
        });
      });
    });
  </script>
<?php } else if ($request->getGet('data') === 'user_statutory' && $request->getGet('field_id')) {
  $ifield_id = udecode($field_id);
  $result = $ContractModel->where('contract_option_id', $ifield_id)->first();
  //$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
  <div class="modal-header">
    <h5 class="modal-title">
      <?= lang('Employees.xin_edit_satatutory_deductions'); ?>
      <span class="font-weight-light">
        <?= lang('Main.xin_information'); ?>
      </span> <br>
      <small class="text-muted">
        <?= lang('Main.xin_below_required_info'); ?>
      </small>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">×</span> </button>
  </div>
  <?php $attributes = array('name' => 'edit_statutory', 'id' => 'edit_statutory', 'autocomplete' => 'off', 'class' => 'm-b-1'); ?>
  <?php $hidden = array('_method' => 'EDIT', 'token' => $field_id); ?>
  <?= form_open('erp/employees/update_statutory', $attributes, $hidden); ?>
  <div class="modal-body">
    <div class="row">
      <div class="col-md-6">
        <div class="form-group">
          <label for="amount_option">
            <?= lang('Employees.xin_salary_sd_options'); ?>
            <span class="text-danger">*</span></label>
          <select name="is_fixed" class="form-control" data-plugin="select_hrm">
            <option value="1" <?php if ($result['is_fixed'] == 1): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_title_tax_fixed'); ?>
            </option>
            <option value="2" <?php if ($result['is_fixed'] == 2): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_title_tax_percent'); ?>
            </option>
          </select>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="account_title">
            <?= lang('Dashboard.xin_title'); ?>
            <span class="text-danger">*</span></label>
          <input class="form-control" placeholder="<?= lang('Dashboard.xin_title'); ?>" name="option_title" type="text" value="<?= $result['option_title']; ?>">
        </div>
      </div>
      <div class="col-md-12">
        <div class="form-group">
          <label for="account_number">
            <?= lang('Invoices.xin_amount'); ?>
            <span class="text-danger">*</span></label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text">
                <?= $xin_system['default_currency']; ?>
              </span></div>
            <input class="form-control" placeholder="<?= lang('Invoices.xin_amount'); ?>" name="contract_amount" type="text" value="<?= $result['contract_amount']; ?>">
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal">
      <?= lang('Main.xin_close'); ?>
    </button>
    <button type="submit" class="btn btn-primary">
      <?= lang('Main.xin_update'); ?>
    </button>
  </div>
  <?= form_close(); ?>
  <script type="text/javascript">
    $(document).ready(function() {

      $('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
      $('[data-plugin="select_hrm"]').select2({
        width: '100%'
      });
      Ladda.bind('button[type=submit]');
      /* Edit data */
      $("#edit_statutory").submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $.ajax({
          type: "POST",
          url: e.target.action,
          data: obj.serialize() + "&is_ajax=1&type=edit_record&form=" + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
              $('input[name="csrf_token"]').val(JSON.csrf_hash);
              Ladda.stopAll();
            } else {
              // On page load: datatable
              var xin_table_all_statutory = $('#xin_table_all_statutory_deductions').dataTable({
                "bDestroy": true,
                "ajax": {
                  url: "<?= site_url("erp/employees/statutory_list/") . $request->getGet('uid'); ?>",
                  type: 'GET'
                },
                "language": {
                  "lengthMenu": dt_lengthMenu,
                  "zeroRecords": dt_zeroRecords,
                  "info": dt_info,
                  "infoEmpty": dt_infoEmpty,
                  "infoFiltered": dt_infoFiltered,
                  "search": dt_search,
                  "paginate": {
                    "first": dt_first,
                    "previous": dt_previous,
                    "next": dt_next,
                    "last": dt_last
                  },
                },
                "fnDrawCallback": function(settings) {
                  $('[data-toggle="tooltip"]').tooltip();
                }
              });
              xin_table_all_statutory.api().ajax.reload(function() {
                toastr.success(JSON.result);
                $('input[name="csrf_token"]').val(JSON.csrf_hash);
              }, true);
              $('.view-modal-data').modal('toggle');
              Ladda.stopAll();
            }
          }
        });
      });
    });
  </script>
<?php } else if ($request->getGet('data') === 'user_other_payments' && $request->getGet('field_id')) {
  $ifield_id = udecode($field_id);
  $result = $ContractModel->where('contract_option_id', $ifield_id)->first();
  //$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
  <div class="modal-header">
    <h5 class="modal-title">
      <?= lang('Employees.xin_edit_reimbursements'); ?>
      <span class="font-weight-light">
        <?= lang('Main.xin_information'); ?>
      </span> <br>
      <small class="text-muted">
        <?= lang('Main.xin_below_required_info'); ?>
      </small>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">×</span> </button>
  </div>
  <?php $attributes = array('name' => 'edit_other_payments', 'id' => 'edit_other_payments', 'autocomplete' => 'off', 'class' => 'm-b-1'); ?>
  <?php $hidden = array('_method' => 'EDIT', 'token' => $field_id); ?>
  <?= form_open('erp/employees/update_other_payments', $attributes, $hidden); ?>
  <div class="modal-body">
    <div class="row">
      <div class="col-md-6">
        <div class="form-group">
          <label for="is_allowance_taxable">
            <?= lang('Employees.xin_reimbursements_option'); ?>
            <span class="text-danger">*</span></label>
          <select name="contract_tax_option" class="form-control" data-plugin="select_hrm">
            <option value="1" <?php if ($result['contract_tax_option'] == 1): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_salary_allowance_non_taxable'); ?>
            </option>
            <option value="2" <?php if ($result['contract_tax_option'] == 2): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_fully_taxable'); ?>
            </option>
            <option value="3" <?php if ($result['contract_tax_option'] == 3): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_partially_taxable'); ?>
            </option>
          </select>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="amount_option">
            <?= lang('Employees.xin_amount_option'); ?>
            <span class="text-danger">*</span></label>
          <select name="is_fixed" class="form-control" data-plugin="select_hrm">
            <option value="1" <?php if ($result['is_fixed'] == 1): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_title_tax_fixed'); ?>
            </option>
            <option value="2" <?php if ($result['is_fixed'] == 2): ?> selected="selected" <?php endif; ?>>
              <?= lang('Employees.xin_title_tax_percent'); ?>
            </option>
          </select>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="account_title">
            <?= lang('Dashboard.xin_title'); ?>
            <span class="text-danger">*</span></label>
          <input class="form-control" placeholder="<?= lang('Dashboard.xin_title'); ?>" name="option_title" type="text" value="<?= $result['option_title']; ?>">
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="account_number">
            <?= lang('Invoices.xin_amount'); ?>
            <span class="text-danger">*</span></label>
          <div class="input-group">
            <div class="input-group-prepend"><span class="input-group-text">
                <?= $xin_system['default_currency']; ?>
              </span></div>
            <input class="form-control" placeholder="<?= lang('Invoices.xin_amount'); ?>" name="contract_amount" type="text" value="<?= $result['contract_amount']; ?>">
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label for="month_year">Bulan (Opsional)</label>
          <select name="month_year" class="form-control" data-plugin="select_hrm">
            <option value="" <?php if (empty($result['month_year'])): ?> selected <?php endif; ?>>-- Semua Bulan (Rutin) --</option>
            <option value="januari" <?php if ($result['month_year'] === 'januari'): ?> selected <?php endif; ?>><?= lang('potongan.januari'); ?></option>
            <option value="februari" <?php if ($result['month_year'] === 'februari'): ?> selected <?php endif; ?>><?= lang('potongan.februari'); ?></option>
            <option value="maret" <?php if ($result['month_year'] === 'maret'): ?> selected <?php endif; ?>><?= lang('potongan.maret'); ?></option>
            <option value="april" <?php if ($result['month_year'] === 'april'): ?> selected <?php endif; ?>><?= lang('potongan.april'); ?></option>
            <option value="mei" <?php if ($result['month_year'] === 'mei'): ?> selected <?php endif; ?>><?= lang('potongan.mei'); ?></option>
            <option value="juni" <?php if ($result['month_year'] === 'juni'): ?> selected <?php endif; ?>><?= lang('potongan.juni'); ?></option>
            <option value="juli" <?php if ($result['month_year'] === 'juli'): ?> selected <?php endif; ?>><?= lang('potongan.juli'); ?></option>
            <option value="agustus" <?php if ($result['month_year'] === 'agustus'): ?> selected <?php endif; ?>><?= lang('potongan.agustus'); ?></option>
            <option value="september" <?php if ($result['month_year'] === 'september'): ?> selected <?php endif; ?>><?= lang('potongan.september'); ?></option>
            <option value="oktober" <?php if ($result['month_year'] === 'oktober'): ?> selected <?php endif; ?>><?= lang('potongan.oktober'); ?></option>
            <option value="november" <?php if ($result['month_year'] === 'november'): ?> selected <?php endif; ?>><?= lang('potongan.november'); ?></option>
            <option value="desember" <?php if ($result['month_year'] === 'desember'): ?> selected <?php endif; ?>><?= lang('potongan.desember'); ?></option>
          </select>
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal">
      <?= lang('Main.xin_close'); ?>
    </button>
    <button type="submit" class="btn btn-primary">
      <?= lang('Main.xin_update'); ?>
    </button>
  </div>
  <?= form_close(); ?>
  <script type="text/javascript">
    $(document).ready(function() {

      $('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
      $('[data-plugin="select_hrm"]').select2({
        width: '100%'
      });
      Ladda.bind('button[type=submit]');
      /* Edit data */
      $("#edit_other_payments").submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $.ajax({
          type: "POST",
          url: e.target.action,
          data: obj.serialize() + "&is_ajax=1&type=edit_record&form=" + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
              $('input[name="csrf_token"]').val(JSON.csrf_hash);
              Ladda.stopAll();
            } else {
              // On page load: datatable
              var xin_table_all_other_payments = $('#xin_table_all_other_payments').dataTable({
                "bDestroy": true,
                "ajax": {
                  url: "<?= site_url("erp/employees/other_payments_list/") . $request->getGet('uid'); ?>",
                  type: 'GET'
                },
                "language": {
                  "lengthMenu": dt_lengthMenu,
                  "zeroRecords": dt_zeroRecords,
                  "info": dt_info,
                  "infoEmpty": dt_infoEmpty,
                  "infoFiltered": dt_infoFiltered,
                  "search": dt_search,
                  "paginate": {
                    "first": dt_first,
                    "previous": dt_previous,
                    "next": dt_next,
                    "last": dt_last
                  },
                },
                "fnDrawCallback": function(settings) {
                  $('[data-toggle="tooltip"]').tooltip();
                }
              });
              xin_table_all_other_payments.api().ajax.reload(function() {
                toastr.success(JSON.result);
                $('input[name="csrf_token"]').val(JSON.csrf_hash);
              }, true);
              $('.view-modal-data').modal('toggle');
              Ladda.stopAll();
            }
          }
        });
      });
    });
  </script>
<?php } else if ($request->getGet('data') === 'user_document' && $request->getGet('field_id')) {
  $ifield_id = udecode($field_id);
  $result = $UserdocumentsModel->where('document_id', $ifield_id)->first();
  //$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
  <div class="modal-header">
    <h5 class="modal-title">
      <?= lang('Employees.xin_edit_documents'); ?>
      <span class="font-weight-light">
        <?= lang('Main.xin_information'); ?>
      </span> <br>
      <small class="text-muted">
        <?= lang('Main.xin_below_required_info'); ?>
      </small>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">×</span> </button>
  </div>
  <?php $attributes = array('name' => 'edit_document', 'id' => 'edit_document', 'autocomplete' => 'off', 'class' => 'm-b-1'); ?>
  <?php $hidden = array('_method' => 'EDIT', 'token' => $field_id); ?>
  <?= form_open_multipart('erp/employees/update_document', $attributes, $hidden); ?>
  <div class="modal-body">
    <div class="row">
      <div class="col-sm-6">
        <div class="form-group">
          <label for="date_of_expiry" class="control-label">
            <?= lang('Employees.xin_document_name'); ?>
            <span class="text-danger">*</span></label>
          <input class="form-control" placeholder="<?= lang('Employees.xin_document_name'); ?>" name="document_name" type="text" value="<?= $result['document_name']; ?>">
        </div>
      </div>
      <div class="col-sm-6">
        <div class="form-group">
          <label for="title" class="control-label">
            <?= lang('Employees.xin_document_type'); ?>
            <span class="text-danger">*</span></label>
          <input class="form-control" placeholder="<?= lang('Employees.xin_document_eg_payslip_etc'); ?>" name="document_type" type="text" value="<?= $result['document_type']; ?>">
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-md-12">
        <div class="form-group">
          <label for="logo">
            <?= lang('Employees.xin_document_file'); ?>
            <span class="text-danger">*</span> </label>
          <div class="custom-file">
            <input type="file" class="custom-file-input" name="document_file">
            <label class="custom-file-label">
              <?= lang('Main.xin_choose_file'); ?>
            </label>
            <small>
              <?= lang('Employees.xin_e_details_d_type_file'); ?>
            </small>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal">
      <?= lang('Main.xin_close'); ?>
    </button>
    <button type="submit" class="btn btn-primary">
      <?= lang('Main.xin_update'); ?>
    </button>
  </div>
  <?= form_close(); ?>
  <script type="text/javascript">
    $(document).ready(function() {

      $('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
      $('[data-plugin="select_hrm"]').select2({
        width: '100%'
      });
      Ladda.bind('button[type=submit]');
      /* Edit data */
      $("#edit_document").submit(function(e) {
        var fd = new FormData(this);
        var obj = $(this),
          action = obj.attr('name');
        fd.append("is_ajax", 1);
        fd.append("type", 'edit_record');
        fd.append("form", action);
        e.preventDefault();
        $.ajax({
          url: e.target.action,
          type: "POST",
          data: fd,
          contentType: false,
          cache: false,
          processData: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
              $('input[name="csrf_token"]').val(JSON.csrf_hash);
              Ladda.stopAll();
            } else {
              // On page load: datatable
              var xin_table_document = $('#xin_table_document').dataTable({
                "bDestroy": true,
                "ajax": {
                  url: "<?= site_url("erp/employees/user_documents_list/") . $request->getGet('uid'); ?>",
                  type: 'GET'
                },
                "language": {
                  "lengthMenu": dt_lengthMenu,
                  "zeroRecords": dt_zeroRecords,
                  "info": dt_info,
                  "infoEmpty": dt_infoEmpty,
                  "infoFiltered": dt_infoFiltered,
                  "search": dt_search,
                  "paginate": {
                    "first": dt_first,
                    "previous": dt_previous,
                    "next": dt_next,
                    "last": dt_last
                  },
                },
                "fnDrawCallback": function(settings) {
                  $('[data-toggle="tooltip"]').tooltip();
                }
              });
              xin_table_document.api().ajax.reload(function() {
                toastr.success(JSON.result);
              }, true);
              $('input[name="csrf_token"]').val(JSON.csrf_hash);
              $('.view-modal-data').modal('toggle');
              Ladda.stopAll();
            }
          },
          error: function() {
            toastr.error(JSON.error);
            $('input[name="csrf_token"]').val(JSON.csrf_hash);
            Ladda.stopAll();
          }
        });
      });
    });
  </script>
<?php } else if ($request->getGet('data') === 'experience' && $request->getGet('field_id')) {
  $ifield_id = udecode($field_id);
  $ExperienceModel = new \App\Models\ExperienceModel();
  $result = $ExperienceModel->where('experience_id', $ifield_id)->first();
?>
  <div class="modal-header">
    <h5 class="modal-title"><?= lang('Main.xin_edit'); ?> <?= lang('Main.xin_work_experience'); ?><br>
      <small class="text-muted"><?= lang('Main.xin_below_required_info'); ?></small>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
  </div>
  <?php $attributes = ['name' => 'edit_experience', 'id' => 'edit_experience', 'autocomplete' => 'off'];
  $hidden = ['_method' => 'EDIT', 'token' => $field_id]; ?>
  <?= form_open('erp/employees/update_experience', $attributes, $hidden); ?>
  <div class="modal-body">
    <div class="row">
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_company_name'); ?> <span class="text-danger">*</span></label>
          <input class="form-control" name="company_name" type="text" value="<?= $result['company_name']; ?>">
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_post'); ?> <span class="text-danger">*</span></label>
          <input class="form-control" name="post" type="text" value="<?= $result['post']; ?>">
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_from_date'); ?> <span class="text-danger">*</span></label>
          <div class="input-group"><input class="form-control date" name="from_date" type="text" value="<?= $result['from_date']; ?>">
            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_to_date'); ?> <span class="text-danger">*</span></label>
          <div class="input-group"><input class="form-control date" name="to_date" type="text" value="<?= $result['to_date']; ?>">
            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
          </div>
        </div>
      </div>
      <div class="col-md-12">
        <div class="form-group"><label><?= lang('Main.xin_description'); ?></label>
          <textarea class="form-control" name="description" rows="3"><?= $result['description']; ?></textarea>
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
    <button type="submit" class="btn btn-primary"><?= lang('Main.xin_update'); ?></button>
  </div>
  <?= form_close(); ?>
  <script type="text/javascript">
    $(document).ready(function() {
      Ladda.bind('button[type=submit]');
      $('.date').bootstrapMaterialDatePicker({
        weekStart: 0,
        time: false,
        clearButton: false,
        format: 'YYYY-MM-DD'
      });
      $('#edit_experience').submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $.ajax({
          type: 'POST',
          url: e.target.action,
          data: obj.serialize() + '&is_ajax=1&type=edit_record&form=' + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
            } else {
              toastr.success(JSON.result);
              $('.view-modal-data').modal('toggle');
              xin_table_experience.ajax.reload(null, false);
            }
            $('input[name="csrf_token"]').val(JSON.csrf_hash);
            Ladda.stopAll();
          }
        });
      });
    });
  </script>
<?php } else if ($request->getGet('data') === 'education' && $request->getGet('field_id')) {
  $ifield_id = udecode($field_id);
  $EducationModel = new \App\Models\EducationModel();
  $result = $EducationModel->where('education_id', $ifield_id)->first();
?>
  <div class="modal-header">
    <h5 class="modal-title"><?= lang('Main.xin_edit'); ?> <?= lang('Main.xin_education'); ?><br>
      <small class="text-muted"><?= lang('Main.xin_below_required_info'); ?></small>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
  </div>
  <?php $attributes = ['name' => 'edit_education', 'id' => 'edit_education', 'autocomplete' => 'off'];
  $hidden = ['_method' => 'EDIT', 'token' => $field_id]; ?>
  <?= form_open('erp/employees/update_education', $attributes, $hidden); ?>
  <div class="modal-body">
    <div class="row">
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_school_university'); ?> <span class="text-danger">*</span></label>
          <input class="form-control" name="school_university" type="text" value="<?= $result['school_university']; ?>">
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_degree'); ?> <span class="text-danger">*</span></label>
          <input class="form-control" name="degree" type="text" value="<?= $result['degree']; ?>">
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_from_year'); ?> <span class="text-danger">*</span></label>
          <div class="input-group"><input class="form-control date" name="from_year" type="text" value="<?= $result['from_year']; ?>">
            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_to_year'); ?> <span class="text-danger">*</span></label>
          <div class="input-group"><input class="form-control date" name="to_year" type="text" value="<?= $result['to_year']; ?>">
            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
          </div>
        </div>
      </div>
      <div class="col-md-12">
        <div class="form-group"><label><?= lang('Main.xin_description'); ?></label>
          <textarea class="form-control" name="description" rows="3"><?= $result['description']; ?></textarea>
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
    <button type="submit" class="btn btn-primary"><?= lang('Main.xin_update'); ?></button>
  </div>
  <?= form_close(); ?>
  <script type="text/javascript">
    $(document).ready(function() {
      Ladda.bind('button[type=submit]');
      $('.date').bootstrapMaterialDatePicker({
        weekStart: 0,
        time: false,
        clearButton: false,
        format: 'YYYY-MM-DD'
      });
      $('#edit_education').submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $.ajax({
          type: 'POST',
          url: e.target.action,
          data: obj.serialize() + '&is_ajax=1&type=edit_record&form=' + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
            } else {
              toastr.success(JSON.result);
              $('.view-modal-data').modal('toggle');
              xin_table_education.ajax.reload(null, false);
            }
            $('input[name="csrf_token"]').val(JSON.csrf_hash);
            Ladda.stopAll();
          }
        });
      });
    });
  </script>
<?php } else if ($request->getGet('data') === 'family' && $request->getGet('field_id')) {
  $ifield_id = udecode($field_id);
  $FamilyModel = new \App\Models\FamilyModel();
  $result = $FamilyModel->where('family_id', $ifield_id)->first();
?>
  <div class="modal-header">
    <h5 class="modal-title"><?= lang('Main.xin_edit'); ?> <?= lang('Main.xin_family_info'); ?><br>
      <small class="text-muted"><?= lang('Main.xin_below_required_info'); ?></small>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
  </div>
  <?php $attributes = ['name' => 'edit_family', 'id' => 'edit_family', 'autocomplete' => 'off'];
  $hidden = ['_method' => 'EDIT', 'token' => $field_id]; ?>
  <?= form_open('erp/employees/update_family', $attributes, $hidden); ?>
  <div class="modal-body">
    <div class="row">
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_member_name'); ?> <span class="text-danger">*</span></label>
          <input class="form-control" name="member_name" type="text" value="<?= $result['member_name']; ?>">
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_relation'); ?> <span class="text-danger">*</span></label>
          <select class="form-control" name="relation">
            <option value="1" <?= ($result['relation'] == 1) ? 'selected' : ''; ?>><?= lang('Employees.xin_husband'); ?></option>
            <option value="2" <?= ($result['relation'] == 2) ? 'selected' : ''; ?>><?= lang('Employees.xin_wife'); ?></option>
            <option value="3" <?= ($result['relation'] == 3) ? 'selected' : ''; ?>><?= lang('Employees.xin_child'); ?></option>
            <option value="4" <?= ($result['relation'] == 4) ? 'selected' : ''; ?>><?= lang('Employees.xin_parent'); ?></option>
            <option value="5" <?= ($result['relation'] == 5) ? 'selected' : ''; ?>><?= lang('Employees.xin_sibling'); ?></option>
          </select>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_date_of_birth'); ?> <span class="text-danger">*</span></label>
          <div class="input-group"><input class="form-control date" name="date_of_birth" type="text" value="<?= $result['date_of_birth']; ?>">
            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_occupation'); ?></label>
          <input class="form-control" name="occupation" type="text" value="<?= $result['occupation']; ?>">
        </div>
      </div>
      <div class="col-md-12">
        <div class="form-group"><label><?= lang('Employees.xin_phone_number'); ?></label>
          <input class="form-control" name="phone_number" type="text" value="<?= $result['phone_number']; ?>">
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
    <button type="submit" class="btn btn-primary"><?= lang('Main.xin_update'); ?></button>
  </div>
  <?= form_close(); ?>
  <script type="text/javascript">
    $(document).ready(function() {
      Ladda.bind('button[type=submit]');
      $('.date').bootstrapMaterialDatePicker({
        weekStart: 0,
        time: false,
        clearButton: false,
        format: 'YYYY-MM-DD'
      });
      $('#edit_family').submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $.ajax({
          type: 'POST',
          url: e.target.action,
          data: obj.serialize() + '&is_ajax=1&type=edit_record&form=' + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
            } else {
              toastr.success(JSON.result);
              $('.view-modal-data').modal('toggle');
              xin_table_family.ajax.reload(null, false);
            }
            $('input[name="csrf_token"]').val(JSON.csrf_hash);
            Ladda.stopAll();
          }
        });
      });
    });
  </script>
<?php } else if ($request->getGet('data') === 'borrowing' && $request->getGet('field_id')) {
  $ifield_id = udecode($field_id);
  $AssetBorrowingModel = new \App\Models\AssetBorrowingModel();
  $AssetsModel = new \App\Models\AssetsModel();
  $result = $AssetBorrowingModel->where('borrowing_id', $ifield_id)->first();
  $all_assets = $AssetsModel->findAll();
?>
  <div class="modal-header">
    <h5 class="modal-title"><?= lang('Main.xin_edit'); ?> <?= lang('Employees.xin_borrowing_asset'); ?><br>
      <small class="text-muted"><?= lang('Main.xin_below_required_info'); ?></small>
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
  </div>
  <?php $attributes = ['name' => 'edit_borrowing', 'id' => 'edit_borrowing', 'autocomplete' => 'off'];
  $hidden = ['_method' => 'EDIT', 'token' => $field_id]; ?>
  <?= form_open('erp/employees/update_borrowing_asset', $attributes, $hidden); ?>
  <div class="modal-body">
    <div class="row">
      <div class="col-md-12">
        <div class="form-group"><label><?= lang('Employees.xin_asset_name'); ?> <span class="text-danger">*</span></label>
          <select class="form-control" name="asset_id" data-plugin="select_hrm">
            <?php foreach ($all_assets as $asset): ?>
              <option value="<?= $asset['assets_id']; ?>" <?= ($result['asset_id'] == $asset['assets_id']) ? 'selected' : ''; ?>><?= $asset['name']; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_start_date'); ?> <span class="text-danger">*</span></label>
          <div class="input-group"><input class="form-control date" name="start_date" type="text" value="<?= $result['start_date']; ?>">
            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group"><label><?= lang('Employees.xin_end_date'); ?> <span class="text-danger">*</span></label>
          <div class="input-group"><input class="form-control date" name="end_date" type="text" value="<?= $result['end_date']; ?>">
            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
          </div>
        </div>
      </div>
      <div class="col-md-12">
        <div class="form-group"><label><?= lang('Main.xin_description'); ?></label>
          <textarea class="form-control" name="description" rows="3"><?= $result['description']; ?></textarea>
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
    <button type="submit" class="btn btn-primary"><?= lang('Main.xin_update'); ?></button>
  </div>
  <?= form_close(); ?>
  <script type="text/javascript">
    $(document).ready(function() {
      $('[data-plugin="select_hrm"]').select2({
        width: '100%'
      });
      Ladda.bind('button[type=submit]');
      $('.date').bootstrapMaterialDatePicker({
        weekStart: 0,
        time: false,
        clearButton: false,
        format: 'YYYY-MM-DD'
      });
      $('#edit_borrowing').submit(function(e) {
        e.preventDefault();
        var obj = $(this),
          action = obj.attr('name');
        $.ajax({
          type: 'POST',
          url: e.target.action,
          data: obj.serialize() + '&is_ajax=1&type=edit_record&form=' + action,
          cache: false,
          success: function(JSON) {
            if (JSON.error != '') {
              toastr.error(JSON.error);
            } else {
              toastr.success(JSON.result);
              $('.view-modal-data').modal('toggle');
              xin_table_borrowing.ajax.reload(null, false);
            }
            $('input[name="csrf_token"]').val(JSON.csrf_hash);
            Ladda.stopAll();
          }
        });
      });
    });
  </script>
<?php } ?>