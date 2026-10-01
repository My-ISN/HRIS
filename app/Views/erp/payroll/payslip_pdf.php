<?php 
// Data dari controller harus berisi:
/*
$dataPayslip = [
    'payslip_data' => $payslip_data,
    'user_data' => $user_data,
    'employee_detail' => $employee_detail,
    'designation_name' => $designation_name,
    'date_of_joining' => $date_of_joining,
    'xin_system' => $xin_system,
    'ci_erp_settings' => $ci_erp_settings,
    'pay_allowance' => $pay_allowance,
    'count_pay_allowance' => $count_pay_allowance,
    'pay_commission' => $pay_commission,
    'count_pay_commission' => $count_pay_commission,
    'pay_otherpayment' => $pay_otherpayment,
    'count_pay_otherpayment' => $count_pay_otherpayment,
    'pay_statutory' => $pay_statutory,
    'count_pay_statutory' => $count_pay_statutory,
    'company_info' => $company_info // Pastikan ini dikirim dari controller
];
*/
?>

<title>Payslip <?= esc($payslip_data['salary_month'] ?? '') ?></title>
<style>
    body { font-family: 'Helvetica', sans-serif; margin: 0; padding: 20px; }
    .header { border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 20px; }
    .logo { max-width: 200px; height: auto; }
    .table { width: 100%; border-collapse: collapse; margin: 10px 0; }
    .table th, .table td { padding: 8px; border: 1px solid #ddd; }
    .text-primary { color: #007bff; }
    .text-danger { color: #dc3545; }
    .text-right { text-align: right; }
    .mb-20 { margin-bottom: 20px; }
    .row { display: flex; justify-content: space-between; }
    .col-6 { width: 48%; }
</style>

<div class="header">
    <img src="<?= base_url('uploads/logo/other/'.esc($ci_erp_settings['other_logo'] ?? '')) ?>" 
            class="logo" 
            alt="Company Logo">
    <h2 style="margin-top: 10px;"><?= esc($company_info['company_name'] ?? '') ?></h2>
</div>

<div class="employee-info mb-20">
    <h3 style="color: #333; border-bottom: 1px solid #eee; padding-bottom: 5px;">
        <?= lang('Payroll.xin_employee_pay_summary') ?>
    </h3>
    <table class="table">
        <tr>
            <th width="30%"><?= lang('Dashboard.dashboard_employee') ?>:</th>
            <td><?= esc($user_data['first_name'] ?? '') ?> <?= esc($user_data['last_name'] ?? '') ?></td>
        </tr>
        <tr>
            <th><?= lang('Dashboard.left_designation') ?>:</th>
            <td><?= esc($designation_name ?? '--') ?></td>
        </tr>
        <tr>
            <th><?= lang('Employees.xin_employee_doj') ?>:</th>
            <td><?= esc($date_of_joining ?? '--') ?></td>
        </tr>
        <tr>
            <th><?= lang('Payroll.xin_pay_period') ?>:</th>
            <td><?= esc($payslip_data['salary_month'] ?? '') ?></td>
        </tr>
        <tr>
            <th><?= lang('Payroll.xin_pay_date') ?>:</th>
            <td><?= esc($payslip_data['created_at'] ?? '') ?></td>
        </tr>
    </table>
</div>

<div class="row">
    <div class="col-6">
        <h4 style="color: #333; margin-bottom: 10px;"><?= lang('Payroll.xin_earning') ?></h4>
        <table class="table">
            <thead>
                <tr style="background-color: #f8f9fa;">
                    <th><?= lang('Payroll.xin_earning') ?></th>
                    <th class="text-right"><?= lang('Main.xin_amount') ?></th>
                </tr>
            </thead>
            <tbody>
                <!-- Basic Salary -->
                <tr>
                    <td><?= lang('Employees.xin_basic_salary') ?></td>
                    <td class="text-right"><?= number_to_currency($payslip_data['basic_salary'] ?? 0, $xin_system['default_currency'] ?? 'USD') ?></td>
                </tr>
                
                <!-- Allowances -->
                <?php if($count_pay_allowance > 0): ?>
                    <?php foreach($pay_allowance as $allowance): ?>
                    <tr>
                        <td>
                            <?= esc($allowance['pay_title']) ?><br>
                            <small>
                                (<?= $allowance['is_fixed'] == 1 ? lang('Employees.xin_title_tax_fixed') : lang('Employees.xin_title_tax_percent') ?>)
                                (<?= $allowance['is_taxable'] == 0 ? lang('Employees.xin_salary_allowance_non_taxable') : 
                                    ($allowance['is_taxable'] == 2 ? lang('Employees.xin_fully_taxable') : 
                                    lang('Employees.xin_partially_taxable')) ?>)
                            </small>
                        </td>
                        <td class="text-right"><?= number_to_currency($allowance['pay_amount'], $xin_system['default_currency'] ?? 'USD') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- Commissions -->
                <?php if($count_pay_commission > 0): ?>
                    <?php foreach($pay_commission as $commission): ?>
                    <tr>
                        <td>
                            <?= esc($commission['pay_title']) ?><br>
                            <small>
                                (<?= $commission['is_fixed'] == 1 ? lang('Employees.xin_title_tax_fixed') : lang('Employees.xin_title_tax_percent') ?>)
                                (<?= $commission['is_taxable'] == 0 ? lang('Employees.xin_salary_allowance_non_taxable') : 
                                    ($commission['is_taxable'] == 2 ? lang('Employees.xin_fully_taxable') : 
                                    lang('Employees.xin_partially_taxable')) ?>)
                            </small>
                        </td>
                        <td class="text-right"><?= number_to_currency($commission['pay_amount'], $xin_system['default_currency'] ?? 'USD') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- Other Payments -->
                <?php if($count_pay_otherpayment > 0): ?>
                    <?php foreach($pay_otherpayment as $other): ?>
                    <tr>
                        <td>
                            <?= esc($other['pay_title']) ?><br>
                            <small>
                                (<?= $other['is_fixed'] == 1 ? lang('Employees.xin_title_tax_fixed') : lang('Employees.xin_title_tax_percent') ?>)
                                (<?= $other['is_taxable'] == 0 ? lang('Employees.xin_salary_allowance_non_taxable') : 
                                    ($other['is_taxable'] == 2 ? lang('Employees.xin_fully_taxable') : 
                                    lang('Employees.xin_partially_taxable')) ?>)
                            </small>
                        </td>
                        <td class="text-right"><?= number_to_currency($other['pay_amount'], $xin_system['default_currency'] ?? 'USD') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="col-6">
        <h4 style="color: #333; margin-bottom: 10px;"><?= lang('Payroll.xin_deductions') ?></h4>
        <table class="table">
            <thead>
                <tr style="background-color: #f8f9fa;">
                    <th><?= lang('Payroll.xin_deductions') ?></th>
                    <th class="text-right"><?= lang('Main.xin_amount') ?></th>
                </tr>
            </thead>
            <tbody>
                <!-- Statutory Deductions -->
                <?php if($count_pay_statutory > 0): ?>
                    <?php foreach($pay_statutory as $deduction): ?>
                    <tr>
                        <td>
                            <?= esc($deduction['pay_title']) ?><br>
                            <small>
                                (<?= $deduction['is_fixed'] == 1 ? lang('Employees.xin_title_tax_fixed') : lang('Employees.xin_title_tax_percent') ?>)
                            </small>
                        </td>
                        <td class="text-right text-danger"><?= number_to_currency($deduction['pay_amount'], $xin_system['default_currency'] ?? 'USD') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                <!-- Advance Salary / Kasbon -->
                <?php if(!empty($payslip_data['advance_salary_amount']) && (float)$payslip_data['advance_salary_amount'] > 0): ?>
                    <tr>
                        <td><?= lang('Main.xin_advance_salary') ?> (Kasbon)</td>
                        <td class="text-right text-danger"><?= number_to_currency($payslip_data['advance_salary_amount'], $xin_system['default_currency'] ?? 'USD') ?></td>
                    </tr>
                <?php endif; ?>

                <!-- Loan / Pinjaman -->
                <?php if(!empty($payslip_data['loan_amount']) && (float)$payslip_data['loan_amount'] > 0): ?>
                    <tr>
                        <td><?= lang('Main.xin_loan') ?> (Pinjaman)</td>
                        <td class="text-right text-danger"><?= number_to_currency($payslip_data['loan_amount'], $xin_system['default_currency'] ?? 'USD') ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="summary mb-20">
    <table class="table" style="width: 60%; margin-left: auto;">
        <tr>
            <th><?= lang('Payroll.xin_total_earning') ?>:</th>
            <td class="text-right"><?= number_to_currency(
                ($payslip_data['basic_salary'] ?? 0) + 
                ($payslip_data['total_allowances'] ?? 0) + 
                ($payslip_data['total_commissions'] ?? 0) + 
                ($payslip_data['total_other_payments'] ?? 0), 
                $xin_system['default_currency'] ?? 'USD'
            ) ?></td>
        </tr>
        <tr>
            <th><?= lang('Payroll.xin_total_deductions') ?>:</th>
            <td class="text-right text-danger"><?= number_to_currency(
                ($payslip_data['total_statutory_deductions'] ?? 0) + 
                ((float)($payslip_data['advance_salary_amount'] ?? 0)) + 
                ((float)($payslip_data['loan_amount'] ?? 0)), 
                $xin_system['default_currency'] ?? 'USD'
            ) ?></td>
        </tr>
        <tr style="border-top: 2px solid #333;">
            <th><?= lang('Payroll.xin_net_pay') ?>:</th>
            <td class="text-right"><strong><?= number_to_currency($payslip_data['net_salary'] ?? 0, $xin_system['default_currency'] ?? 'USD') ?></strong></td>
        </tr>
        <tr>
            <td colspan="2" style="font-style: italic;">
                <?= ucwords(convertNumberToWord($payslip_data['net_salary'] ?? 0)) ?>
            </td>
        </tr>
    </table>
</div>

<div class="footer" style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 10px;">
    <p><?= lang('Payroll.xin_payslip_comments') ?>:<br>
    <?= esc($payslip_data['pay_comments'] ?? '') ?></p>
    
    <p>Generated on: <?= date('Y-m-d H:i:s') ?><br>
    <?= esc($ci_erp_settings['application_name'] ?? '') ?></p>
</div>