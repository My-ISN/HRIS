  <?php
  use App\Models\SystemModel;
  use App\Models\RolesModel;
  use App\Models\UsersModel;
  use App\Models\ContractModel;
  use App\Models\StaffdetailsModel;
  use App\Models\AccountsModel;

  // --- PASTE DEBUG CODE HERE ---
$session = \Config\Services::session();
$request = \Config\Services::request();
$field_id = $request->getGet('field_id'); // Ensure this variable exists

// Only run debug if we have an ID
// if($field_id){
//     $debugModel = new \App\Models\EmployeeOptionalDeductionsModel();
//     $debugData = $debugModel->where('user_id', udecode($field_id))->findAll();
//     $debugDate = udecode($request->getGet('payment_date'));
//     $debugTarget = date('F', strtotime($debugDate));

//     echo "<div style='background:yellow; padding:10px; border:2px solid red; font-size:12px; margin-bottom:15px;'>";
//     echo "<strong>DEBUG INFO:</strong><br>";
//     echo "Target Date from URL: " . $debugDate . "<br>";
//     echo "Target Month (We are looking for): <strong>[" . $debugTarget . "]</strong><br>";
//     echo "<hr><strong>DATABASE RECORDS FOUND for User ".udecode($field_id).":</strong><br>";
//     if(empty($debugData)) {
//         echo "No records found in 'ci_employee_optional_deductions' table for this user.<br>";
//     }
//     foreach($debugData as $row) {
//         echo "ID: " . $row['id'] . " | Month in DB: <strong>[" . $row['month'] . "]</strong> | Amount: " . $row['contract_amount'] . "<br>";
//     }
//     echo "</div>";
// }

  $session = \Config\Services::session();
  $usession = $session->get('sup_username');
  $request = \Config\Services::request();
  $UsersModel = new UsersModel();		
  $ContractModel = new ContractModel();	
  $SystemModel = new SystemModel();
  $StaffdetailsModel = new StaffdetailsModel();

  $xin_system = erp_company_settings();
  /* Assets view */
  $get_animate = '';
  if($request->getGet('data') === 'payroll' && $request->getGet('field_id')){
      $user_id = udecode($field_id);
      $payment_date = $request->getGet('payment_date');
      $advance_salary = $request->getGet('advance_salary');
      $loan = $request->getGet('loan');
      $user_info = $UsersModel->where('user_id', $user_id)->first();
      $user_detail = $StaffdetailsModel->where('user_id', $user_info['user_id'])->first();
      $ibasic_salary = $user_detail['basic_salary'];

      
      // Salary Options //
      // 1. Allowances
      $count_allowances = $ContractModel->where('user_id', $user_id)->where('salay_type', 'allowances')->countAllResults();
      $salary_allowances = $ContractModel->where('user_id', $user_id)->where('salay_type', 'allowances')->findAll();
      $allowance_amount = 0;
      if($count_allowances > 0) {
          foreach($salary_allowances as $sl_allowances) {
              $allowance_amount += $sl_allowances['contract_amount'];
          }
      } else {
          $allowance_amount = 0;
      }
      // 2. Commissions
      $count_commissions = $ContractModel->where('user_id', $user_id)->where('salay_type', 'commissions')->countAllResults();
      $salary_commissions = $ContractModel->where('user_id', $user_id)->where('salay_type', 'commissions')->findAll();
      $commissions_amount = 0;
      if($count_commissions > 0) {
          foreach($salary_commissions as $sl_salary_commissions) {
              $commissions_amount += $sl_salary_commissions['contract_amount'];
          }
      } else {
          $commissions_amount = 0;
      }
      // 3. Other Payments
      $count_other_payments = $ContractModel->where('user_id', $user_id)->where('salay_type', 'other_payments')->countAllResults();
      $other_payments = $ContractModel->where('user_id', $user_id)->where('salay_type', 'other_payments')->findAll();
      $other_payments_amount = 0;
      if($count_other_payments > 0) {
          foreach($other_payments as $sl_other_payments) {
              $other_payments_amount += $sl_other_payments['contract_amount'];
          }
      } else {
          $other_payments_amount = 0;
      }
      // 4. Statutory Deductions
      $count_statutory_deductions = $ContractModel->where('user_id', $user_id)->where('salay_type', 'statutory')->countAllResults();
      $statutory_deductions = $ContractModel->where('user_id', $user_id)->where('salay_type', 'statutory')->findAll();  
      $statutory_deductions_amount = 0;
      if($count_statutory_deductions > 0) {
          foreach($statutory_deductions as $sl_salary_statutory_deductions) {
              $statutory_deductions_amount += $sl_salary_statutory_deductions['contract_amount'];
          }
      } else {
          $statutory_deductions_amount = 0;
      }

    // 5. Optional Deductions (FIXED: Translate Month to Indonesian)
    $EmployeeOptionalDeductionsModel = new \App\Models\EmployeeOptionalDeductionsModel();
    
    // 1. Get English Month from URL
    $decoded_date = udecode($payment_date); // "2026-02"
    $english_month = date('F', strtotime($decoded_date)); // "February"
    
    // 2. Translate to Indonesian (Lowercase) to match Database
    $month_map = [
        'January' => 'januari', 'February' => 'februari', 'March' => 'maret',
        'April' => 'april', 'May' => 'mei', 'June' => 'juni',
        'July' => 'juli', 'August' => 'agustus', 'September' => 'september',
        'October' => 'oktober', 'November' => 'november', 'December' => 'desember'
    ];
    $target_month = isset($month_map[$english_month]) ? $month_map[$english_month] : strtolower($english_month);
    
    $optional_deductions = $EmployeeOptionalDeductionsModel
        ->where('user_id', $user_id)
        ->where('month', $target_month)
        ->findAll();
        
    $optional_deductions_amount = 0;
    foreach($optional_deductions as $sl_optional) {
        $optional_deductions_amount += $sl_optional['contract_amount'];
    }
    $count_optional_deductions = count($optional_deductions);
      
      // [Uang Makan — hitung dari ci_timesheet bulan payment]
      $UANG_MAKAN_PER_HARI = 20000;
      $db_meal = \Config\Database::connect();
      $meal_month     = date('Y-m', strtotime(udecode($payment_date)));
      $meal_month_start = $meal_month . '-01';
      $meal_month_end   = date('Y-m-t', strtotime($meal_month_start));
      $meal_row = $db_meal->query(
          "SELECT COUNT(DISTINCT attendance_date) as hari_hadir FROM ci_timesheet
           WHERE employee_id = ? AND attendance_date BETWEEN ? AND ?
           AND (
               (clock_in  IS NOT NULL AND clock_in  != '') OR
               (clock_out IS NOT NULL AND clock_out != '')
           )",
          [$user_id, $meal_month_start, $meal_month_end]
      )->getRow();
      $hari_hadir       = $meal_row ? (int)$meal_row->hari_hadir : 0;
      $uang_makan_total = $hari_hadir * $UANG_MAKAN_PER_HARI;
      $allowance_amount += $uang_makan_total;

      // net salary
      $inet_salary = $ibasic_salary + $allowance_amount + $commissions_amount + $other_payments_amount + $advance_salary + $loan - $statutory_deductions_amount - $optional_deductions_amount;
  ?>
<div class="modal-header">
  <h5 class="modal-title">
    <?= lang('Payroll.xin_payroll_make_payment');?> 
  </h5>
  <button type="button" class="close" data-dismiss="modal" aria-label="<?= lang('Main.xin_close');?>">
    <span aria-hidden="true">×</span>
  </button>
</div>
  <?php 
  $attributes = array('name' => 'pay_monthly', 'id' => 'pay_monthly', 'autocomplete' => 'off', 'class' => 'm-b-1');
  $hidden = array('token' => $field_id, 'token2' => $payment_date);
  ?>
  <?= form_open('erp/payroll/add_pay_monthly', $attributes, $hidden); ?>
  <div class="modal-body" style="overflow:auto;">
    <h6 class="m-b-15 text-primary">
      <?= lang('Employees.xin_basic_salary');?>
    </h6>
    <div class="row">
      <div class="col-md-12">
        <div class="form-group">
          <div class="input-group mb-3">
            <span class="input-group-prepend">
              <label class="input-group-text"><i class="fas fa-money-check"></i></label>
            </span>
            <input type="text" class="form-control" placeholder="<?= lang('Employees.xin_basic_salary');?>"
                  readonly="readonly" value="<?= number_format($ibasic_salary, 0, ',', '.'); ?>">
          </div>
        </div>
      </div>
    </div>
    
    <ul class="list-group list-group-flush">
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Employees.xin_allowances');?></p></td>
                <td class="text-right">
                    <strong><?= number_to_currency($allowance_amount, $xin_system['default_currency'], null, 0);?></strong>
                </td>
              </tr>
              
              <?php if($count_allowances > 0): ?>
                  <?php foreach($salary_allowances as $sl_allowance): ?>
                  <tr style="background-color: #f8f9fa;">
                      <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                          <i class="feather icon-corner-down-right mr-2"></i> <?= $sl_allowance['option_title']; ?>
                      </td>
                      <td class="text-right text-success" style="font-size: 0.85rem;">
                          + <?= number_to_currency($sl_allowance['contract_amount'], $xin_system['default_currency'], null, 0);?>
                      </td>
                  </tr>
                  <?php endforeach; ?>
              <?php endif; ?>
              <?php if($uang_makan_total > 0): ?>
              <tr style="background-color: #f0fdf4;">
                  <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                      <i class="feather icon-corner-down-right mr-2"></i>
                      🍱 Uang Makan (<?= $hari_hadir ?> hari × Rp <?= number_format($UANG_MAKAN_PER_HARI, 0, ',', '.') ?>)
                  </td>
                  <td class="text-right text-success" style="font-size: 0.85rem;">
                      + <?= number_to_currency($uang_makan_total, $xin_system['default_currency'], null, 0);?>
                  </td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Employees.xin_commissions');?></p></td>
                <td class="text-right">
                    <strong><?= number_to_currency($commissions_amount, $xin_system['default_currency'], null, 0);?></strong>
                </td>
              </tr>

              <?php if($count_commissions > 0): ?>
                  <?php foreach($salary_commissions as $sl_commission): ?>
                  <tr style="background-color: #f8f9fa;">
                      <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                          <i class="feather icon-corner-down-right mr-2"></i> <?= $sl_commission['option_title']; ?>
                      </td>
                      <td class="text-right text-success" style="font-size: 0.85rem;">
                          + <?= number_to_currency($sl_commission['contract_amount'], $xin_system['default_currency'], null, 0);?>
                      </td>
                  </tr>
                  <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Employees.xin_reimbursements');?></p></td>
                <td class="text-right">
                    <strong><?= number_to_currency($other_payments_amount, $xin_system['default_currency'], null, 0);?></strong>
                </td>
              </tr>

              <?php if($count_other_payments > 0): ?>
                  <?php foreach($other_payments as $sl_other_payment): ?>
                  <tr style="background-color: #f8f9fa;">
                      <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                          <i class="feather icon-corner-down-right mr-2"></i> <?= $sl_other_payment['option_title']; ?>
                      </td>
                      <td class="text-right text-success" style="font-size: 0.85rem;">
                          + <?= number_to_currency($sl_other_payment['contract_amount'], $xin_system['default_currency'], null, 0);?>
                      </td>
                  </tr>
                  <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Employees.xin_satatutory_deductions');?></p></td>
                <td class="text-right">
                    <strong><?= number_to_currency($statutory_deductions_amount, $xin_system['default_currency'], null, 0);?></strong>
                </td>
              </tr>

              <?php if($count_statutory_deductions > 0): ?>
                  <?php foreach($statutory_deductions as $sl_deduction): ?>
                  <tr style="background-color: #fff5f5;"> <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                          <i class="feather icon-corner-down-right mr-2"></i> <?= $sl_deduction['option_title']; ?>
                      </td>
                      <td class="text-right text-danger" style="font-size: 0.85rem;">
                          - <?= number_to_currency($sl_deduction['contract_amount'], $xin_system['default_currency'], null, 0);?>
                      </td>
                  </tr>
                  <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </li>
    <li class="list-group-item py-0" style="border:0">
      <div class="table-responsive">
        <table class="table table-borderless mb-0">
          <tbody>
            <tr>
              <td><p class="m-0 d-inline-block align-middle">Optional Deductions (<?= $target_month ?>)</p></td>
              <td class="text-right">
                  <strong><?= number_to_currency($optional_deductions_amount, $xin_system['default_currency'], null, 0);?></strong>
              </td>
            </tr>

            <?php if($count_optional_deductions > 0): ?>
                <?php foreach($optional_deductions as $sl_opt): ?>
                <tr style="background-color: #fff5f5;"> 
                    <td class="pl-4 text-muted" style="font-size: 0.85rem;">
                        <i class="feather icon-corner-down-right mr-2"></i> <?= $sl_opt['option_title']; ?>
                    </td>
                    <td class="text-right text-danger" style="font-size: 0.85rem;">
                        - <?= number_to_currency($sl_opt['contract_amount'], $xin_system['default_currency'], null, 0);?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Main.xin_advance_salary');?></p></td>  
                <td class="text-right"><?= number_to_currency($advance_salary, $xin_system['default_currency'], null, 0);?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td><p class="m-0 d-inline-block align-middle"><?= lang('Main.xin_loan');?></p></td>
                <td class="text-right"><?= number_to_currency($loan, $xin_system['default_currency'], null, 0);?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </li>
      <li class="list-group-item py-0" style="border:0">
        <div class="table-responsive">
          <table class="table table-borderless mb-0">
            <tbody>
              <tr>
                <td>
                  <p class="m-0 d-inline-block align-middle">
                    <strong class="text-primary"><?= lang('Employees.xin_payroll_net_salary');?></strong>
                  </p>
                </td>
                <td class="text-right">
                  <strong class="text-primary"><?= number_to_currency($inet_salary, $xin_system['default_currency'], null, 0);?></strong>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </li>
    </ul>
    
    <div class="row">
      <div class="col-md-12">
        <div class="form-group">
          <label for="description"><?= lang('Payroll.xin_payslip_comments');?></label>
          <textarea class="form-control textarea" placeholder="<?= lang('Payroll.xin_payslip_comments');?>" 
                    name="payslip_comments" cols="30" rows="3"></textarea>
        </div>
      </div>
    </div>

    <!-- Account Details -->
    <div class="row">
      <div class="col-md-12">
        <div class="form-group">
          <label>Account Details</label>
          <div>
            <p>
              <strong>Bank Name:</strong> <?= !empty($user_detail['bank_name']) ? $user_detail['bank_name'] : ''; ?> <br>
              <strong>Account Number:</strong> <?= !empty($user_detail['account_number']) ? $user_detail['account_number'] : ''; ?>
            </p>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Dropdown Pilih Akun Rekening -->
    <?php
    // Ambil data user untuk menentukan company_id
    $current_user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    if($current_user['user_type'] == 'staff'){
        $company_id = $current_user['company_id'];
    } else {
        $company_id = $usession['sup_user_id'];
    }
    $AccountsModel = new AccountsModel();
    $accounts = $AccountsModel->where('company_id', $company_id)->findAll();
    ?>

    <div class="row">
      <div class="col-md-12">
        <div class="form-group">
          <label for="account_id">Pilih Akun Rekening</label>
          <select name="account_id" id="account_id" class="form-control">
            <?php if(count($accounts) > 0): ?>
              <?php foreach($accounts as $index => $account): ?>
                <option value="<?= $account['account_id']; ?>"
                  <?= $index == 0 ? 'selected' : ''; ?>>
                  <?= $account['account_name']; ?> (<?= number_to_currency($account['account_balance'], $xin_system['default_currency'], null, 0); ?>)
                </option>
              <?php endforeach; ?>
            <?php else: ?>
              <option value="">Tidak ada akun yang tersedia</option>
            <?php endif; ?>
          </select>
        </div>
      </div>
    </div>
    
  </div>
  <div class="modal-footer">
    <!-- Tampilkan tombol Make Payment hanya jika net salary > 0 dan account_number tidak kosong -->
    <?php if($inet_salary > 0 && !empty($user_detail['account_number'])) { ?>
      <button type="submit" class="btn btn-success"><?= lang('Payroll.xin_payroll_make_payment');?></button>
    <?php } elseif(empty($user_detail['account_number'])) { ?>
      <div class="alert alert-danger" role="alert">
        <?= 'Account number belum terisi. Mohon lengkapi data karyawan sebelum melakukan pembayaran.'; ?>
      </div>
    <?php } else { ?>
      <div class="alert alert-danger" role="alert">
        <?= lang('Success.ci_payslip_updated_0salary_error_msg'); ?>
      </div>
    <?php } ?>
  </div>
  <?= form_close(); ?>
  </div>
  <script type="text/javascript">
  $(document).ready(function(){
    $('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
    $('[data-plugin="select_hrm"]').select2({ width:'100%' });
    Ladda.bind('button[type=submit]');
    // Submit form via AJAX
    $("#pay_monthly").submit(function(e){
      e.preventDefault();
      var obj = $(this), action = obj.attr('name');
      $.ajax({
        type: "POST",
        url: e.target.action,
        data: obj.serialize()+"&is_ajax=11&data=monthly&type=add_monthly_payment&form="+action,
        cache: false,
        success: function (JSON) {
          if (JSON.error != '') {
            toastr.error(JSON.error);
            $('input[name="csrf_token"]').val(JSON.csrf_hash);
            $('.save').prop('disabled', false);
            Ladda.stopAll();
          } else {
            $('.payroll-modal-data').modal('toggle');
            var xin_table = $('#xin_table').dataTable({
              "bDestroy": true,
              "ajax": {
                url : "<?php echo site_url("erp/payroll/payslip_list") ?>?staff_id=0&payment_date=<?= udecode($payment_date);?>",
                type : 'GET'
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
                }
              },
              "fnDrawCallback": function(settings){
                $('[data-toggle="tooltip"]').tooltip();          
              }
            });
            xin_table.api().ajax.reload(function(){ 
              toastr.success(JSON.result);
            }, true);
            $('input[name="csrf_token"]').val(JSON.csrf_hash);
            Ladda.stopAll();
            $('.save').prop('disabled', false);
          }
        }
      });
    });
  });
  </script>
  <?php } ?>
