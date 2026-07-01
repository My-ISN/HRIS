<?php
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\PayrollModel;
use App\Models\ContractModel;
use App\Models\ConstantsModel;
use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\StaffdetailsModel;
use App\Models\PayallowancesModel;
use App\Models\PaycommissionsModel;
use App\Models\PayotherpaymentsModel;
use App\Models\PaystatutorydeductionsModel;
use App\Models\EmployeeOptionalDeductionsModel;

$RolesModel                     = new RolesModel();
$UsersModel                     = new UsersModel();
$SystemModel                    = new SystemModel();
$PayrollModel                   = new PayrollModel();
$ContractModel                  = new ContractModel();
$ConstantsModel                 = new ConstantsModel();
$DepartmentModel                = new DepartmentModel();
$DesignationModel               = new DesignationModel();
$StaffdetailsModel              = new StaffdetailsModel();
$PayallowancesModel             = new PayallowancesModel();
$PaycommissionsModel            = new PaycommissionsModel();
$PayotherpaymentsModel          = new PayotherpaymentsModel();
$PaystatutorydeductionsModel    = new PaystatutorydeductionsModel();
$EmployeeOptionalDeductionsModel = new EmployeeOptionalDeductionsModel();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$request    = \Config\Services::request();

$segment_id = $request->uri->getSegment(3);
$payslip_id = udecode($segment_id);
if ($usession && isset($usession['sup_user_id'])) {
    $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
} else {
    $user_info = null;
}

if ($user_info && $user_info['user_type'] == 'staff') {
    $payslip_data = $PayrollModel->where('company_id', $user_info['company_id'])->where('payslip_id', $payslip_id)->first();
    $user_data    = $UsersModel->where('company_id', $user_info['company_id'])->where('user_id', $payslip_data['staff_id'])->first();
    if ($user_data) {
        $employee_detail  = $StaffdetailsModel->where('user_id', $user_data['user_id'])->first();
        $idesignations    = $DesignationModel->where('company_id', $user_info['company_id'])->where('designation_id', $employee_detail['designation_id'])->first();
        $designation_name = $idesignations['designation_name'];
        $date_of_joining  = $employee_detail['date_of_joining'];
    } else {
        $designation_name = '--'; $date_of_joining = '--';
    }
} else {
    $payslip_data = $PayrollModel->where('payslip_id', $payslip_id)->first();
    if ($payslip_data) {
        $user_data    = $UsersModel->where('user_id', $payslip_data['staff_id'])->first();
        if ($user_data) {
            $employee_detail  = $StaffdetailsModel->where('user_id', $user_data['user_id'])->first();
            $idesignations    = $DesignationModel->where('company_id', $payslip_data['company_id'])->where('designation_id', $employee_detail['designation_id'])->first();
            $designation_name = $idesignations ? $idesignations['designation_name'] : '--';
            $date_of_joining  = $employee_detail['date_of_joining'] ?? '--';
        } else {
            $designation_name = '--'; $date_of_joining = '--';
        }
    } else {
        $user_data = null;
        $designation_name = '--'; $date_of_joining = '--';
    }
}

$pay_allowance    = $PayallowancesModel->where('payslip_id', $payslip_id)->where('staff_id', $payslip_data['staff_id'])->findAll();
$pay_commission   = $PaycommissionsModel->where('payslip_id', $payslip_id)->where('staff_id', $payslip_data['staff_id'])->findAll();
$pay_otherpayment = $PayotherpaymentsModel->where('payslip_id', $payslip_id)->where('staff_id', $payslip_data['staff_id'])->findAll();
$pay_statutory    = $PaystatutorydeductionsModel->where('payslip_id', $payslip_id)->where('staff_id', $payslip_data['staff_id'])->findAll();

$payslip_month_str = $payslip_data['salary_month'];
$english_month     = date('F', strtotime($payslip_month_str));
$month_map = [
    'January'=>'januari','February'=>'februari','March'=>'maret','April'=>'april',
    'May'=>'mei','June'=>'juni','July'=>'juli','August'=>'agustus',
    'September'=>'september','October'=>'oktober','November'=>'november','December'=>'desember'
];
$target_month = $month_map[$english_month] ?? strtolower($english_month);

$pay_optional = $EmployeeOptionalDeductionsModel
    ->where('user_id', $payslip_data['staff_id'])
    ->where('month', $target_month)
    ->findAll();

$count_pay_allowance    = count($pay_allowance);
$count_pay_commission   = count($pay_commission);
$count_pay_otherpayment = count($pay_otherpayment);
$count_pay_statutory    = count($pay_statutory);
$count_pay_optional     = count($pay_optional);

$xin_system      = erp_company_settings();
$ci_erp_settings = $SystemModel->where('setting_id', 1)->first();

// Calculate totals
$allowance_amount   = array_sum(array_column($pay_allowance,    'pay_amount'));
$commission_amount  = array_sum(array_column($pay_commission,   'pay_amount'));
$otherpayment_amount= array_sum(array_column($pay_otherpayment, 'pay_amount'));
$statutory_amount   = array_sum(array_column($pay_statutory,    'pay_amount'));
$optional_amount    = array_sum(array_column($pay_optional,     'contract_amount'));

$adv_sal   = $payslip_data['advance_salary'] ?? 0;
$loan_amt  = $payslip_data['loan_amount']    ?? 0;
$total_earning   = $payslip_data['basic_salary'] + $allowance_amount + $commission_amount + $otherpayment_amount;
$total_deduction = $statutory_amount + $optional_amount;

// Avatar initials
$emp_name = $user_data ? trim($user_data['first_name'] . ' ' . $user_data['last_name']) : lang('Users.xin_user_data_removed');
$initials  = '';
foreach (explode(' ', $emp_name) as $w) $initials .= strtoupper(substr($w, 0, 1));
$initials  = substr($initials, 0, 2);

// Period label
$bulan_id = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
    '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
    '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'
];
$period_parts = explode('-', $payslip_data['salary_month']);
$period_label = ($bulan_id[$period_parts[1] ?? ''] ?? '') . ' ' . ($period_parts[0] ?? '');
?>

<style>
/* ── Variables ─────────────────────────────────────────── */
:root {
  --slip-accent:   #1a56db;
  --slip-accent2:  #0e3fa0;
  --slip-green:    #057a55;
  --slip-red:      #c81e1e;
  --slip-gray:     #6b7280;
  --slip-light:    #f3f7ff;
  --slip-border:   #e5e7eb;
  --slip-radius:   12px;
}

/* ── Wrapper ───────────────────────────────────────────── */
#slip-wrap {
  max-width: 860px;
  margin: 0 auto 32px;
  font-family: 'Segoe UI', system-ui, sans-serif;
  color: #111827;
}

/* ── Card ──────────────────────────────────────────────── */
#printTable {
  border-radius: var(--slip-radius);
  overflow: hidden;
  box-shadow: 0 4px 24px rgba(0,0,0,.10);
  border: none !important;
}

/* ── Header band ───────────────────────────────────────── */
.slip-header {
  background: linear-gradient(135deg, var(--slip-accent2) 0%, var(--slip-accent) 100%);
  padding: 28px 32px 24px;
  color: #fff;
  position: relative;
  overflow: hidden;
}
.slip-header::after {
  content: '';
  position: absolute;
  right: -40px; top: -40px;
  width: 200px; height: 200px;
  border-radius: 50%;
  background: rgba(255,255,255,.06);
}
.slip-header::before {
  content: '';
  position: absolute;
  right: 60px; bottom: -60px;
  width: 140px; height: 140px;
  border-radius: 50%;
  background: rgba(255,255,255,.04);
}

.slip-logo img { height: 34px; filter: brightness(0) invert(1); }
.slip-logo-text {
  font-size: 20px; font-weight: 700; letter-spacing: .5px; color: #fff;
}
.slip-title {
  font-size: 12px; font-weight: 600; letter-spacing: 2px;
  text-transform: uppercase; opacity: .75; margin-bottom: 4px;
}
.slip-period {
  font-size: 26px; font-weight: 700; letter-spacing: -.5px;
}
.slip-id {
  font-size: 11px; opacity: .6; margin-top: 2px; letter-spacing: .5px;
}

/* ── Employee strip ────────────────────────────────────── */
.slip-emp {
  background: #fff;
  padding: 20px 32px;
  border-bottom: 1px solid var(--slip-border);
  display: flex;
  align-items: center;
  gap: 16px;
}
.slip-avatar {
  width: 52px; height: 52px; border-radius: 50%;
  background: var(--slip-light);
  border: 2px solid var(--slip-accent);
  display: flex; align-items: center; justify-content: center;
  font-size: 18px; font-weight: 700; color: var(--slip-accent);
  flex-shrink: 0;
  overflow: hidden;
}
.slip-avatar img { width: 100%; height: 100%; object-fit: cover; }
.slip-emp-name  { font-size: 17px; font-weight: 700; line-height: 1.2; }
.slip-emp-meta  { font-size: 12px; color: var(--slip-gray); margin-top: 2px; }
.slip-emp-meta span { margin-right: 12px; }
.slip-emp-meta i { margin-right: 3px; font-size: 11px; }

/* ── Net pay hero ──────────────────────────────────────── */
.slip-netpay {
  margin-left: auto;
  text-align: right;
  flex-shrink: 0;
}
.slip-netpay-label { font-size: 11px; text-transform: uppercase; letter-spacing: 1.5px; color: var(--slip-gray); }
.slip-netpay-amount {
  font-size: 28px; font-weight: 800; color: var(--slip-accent);
  letter-spacing: -.5px; line-height: 1.1;
}
.slip-netpay-words {
  font-size: 11px; color: var(--slip-gray);
  max-width: 220px; text-align: right; margin-top: 2px;
}

/* ── Info chips row ────────────────────────────────────── */
.slip-chips {
  display: flex; flex-wrap: wrap; gap: 8px;
  padding: 14px 32px;
  background: var(--slip-light);
  border-bottom: 1px solid var(--slip-border);
}
.slip-chip {
  background: #fff;
  border: 1px solid var(--slip-border);
  border-radius: 20px;
  padding: 4px 14px;
  font-size: 12px; color: #374151;
  display: flex; align-items: center; gap: 5px;
}
.slip-chip i { font-size: 11px; color: var(--slip-accent); }
.slip-chip strong { color: #111; }

/* ── Body columns ──────────────────────────────────────── */
.slip-body { padding: 24px 32px 8px; background: #fff; }
.slip-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

.slip-col-head {
  font-size: 11px; font-weight: 700; letter-spacing: 1.5px;
  text-transform: uppercase; padding: 8px 0 10px;
  border-bottom: 2px solid;
  margin-bottom: 4px;
  display: flex; align-items: center; gap: 6px;
}
.slip-col-head.earn { color: var(--slip-green); border-color: var(--slip-green); }
.slip-col-head.dedu { color: var(--slip-red);   border-color: var(--slip-red);   }

/* Section label inside column */
.slip-section-lbl {
  font-size: 10px; font-weight: 700; letter-spacing: 1px;
  text-transform: uppercase; color: var(--slip-gray);
  padding: 12px 0 4px;
}

/* Row item */
.slip-row {
  display: flex; justify-content: space-between; align-items: center;
  padding: 5px 0;
  border-bottom: 1px dashed #f0f0f0;
  font-size: 13px;
}
.slip-row:last-child { border-bottom: none; }
.slip-row-label { color: #374151; display: flex; align-items: center; gap: 5px; }
.slip-row-label i { font-size: 10px; color: #d1d5db; }
.slip-row-val { font-weight: 600; font-size: 13px; }
.slip-row-val.earn { color: var(--slip-green); }
.slip-row-val.dedu { color: var(--slip-red);   }
.slip-row-val.base { color: var(--slip-accent); }

/* ── Summary footer ────────────────────────────────────── */
.slip-summary {
  margin: 20px 32px 24px;
  background: var(--slip-light);
  border: 1px solid var(--slip-border);
  border-radius: var(--slip-radius);
  overflow: hidden;
}
.slip-summary-row {
  display: flex; justify-content: space-between;
  padding: 11px 20px; font-size: 13px;
  border-bottom: 1px solid var(--slip-border);
}
.slip-summary-row:last-child { border-bottom: none; }
.slip-summary-row.total {
  background: var(--slip-accent);
  color: #fff; font-weight: 700; font-size: 15px;
}
.slip-summary-row.total .slip-sum-val { color: #fff; }
.slip-sum-lbl { color: var(--slip-gray); font-weight: 600; }
.slip-summary-row.total .slip-sum-lbl { color: rgba(255,255,255,.8); }
.slip-sum-val { font-weight: 700; color: #111; }

/* ── Words terbilang ───────────────────────────────────── */
.slip-terbilang {
  margin: 0 32px 20px;
  padding: 10px 16px;
  background: #f0fdf4;
  border-left: 3px solid var(--slip-green);
  border-radius: 0 8px 8px 0;
  font-size: 12px; color: var(--slip-green); font-style: italic;
}

/* ── Comments ──────────────────────────────────────────── */
.slip-comments {
  margin: 0 32px 24px;
  padding: 12px 16px;
  background: #fefce8;
  border-left: 3px solid #ca8a04;
  border-radius: 0 8px 8px 0;
  font-size: 13px; color: #713f12;
}
.slip-comments-lbl { font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }

/* ── Footer strip ──────────────────────────────────────── */
.slip-foot {
  padding: 14px 32px;
  background: #f9fafb;
  border-top: 1px solid var(--slip-border);
  font-size: 11px; color: var(--slip-gray);
  display: flex; justify-content: space-between; align-items: center;
}
.slip-foot-badge {
  background: var(--slip-light);
  border: 1px solid var(--slip-border);
  border-radius: 20px; padding: 3px 12px;
  font-size: 11px; color: var(--slip-accent); font-weight: 600;
}

/* ── Print buttons ─────────────────────────────────────── */
.slip-actions {
  display: flex; gap: 10px; justify-content: center;
  margin-top: 20px;
}

/* ── Responsive ────────────────────────────────────────── */
@media (max-width: 600px) {
  .slip-cols { grid-template-columns: 1fr; }
  .slip-emp  { flex-direction: column; align-items: flex-start; }
  .slip-netpay { margin-left: 0; text-align: left; }
  .slip-header, .slip-emp, .slip-body, .slip-summary,
  .slip-terbilang, .slip-comments, .slip-foot { padding-left: 16px; padding-right: 16px; }
  .slip-chips { padding: 12px 16px; }
}

/* ── Print overrides ───────────────────────────────────── */
@media print {
  body { background: #fff !important; }
  #slip-wrap { max-width: 100%; margin: 0; }
  #printTable { box-shadow: none !important; }
  .slip-actions { display: none !important; }
  .slip-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .slip-summary-row.total { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>

<div id="slip-wrap">
  <div id="printTable">

    <!-- ═══ HEADER ═══════════════════════════════════════════════ -->
    <div class="slip-header">
      <div class="d-flex justify-content-between align-items-start" style="position:relative;z-index:1;">
        <div>
          <?php if ($ci_erp_settings['other_logo']): ?>
          <div class="slip-logo mb-3">
            <?php 
            $_logo_src = base_url() . '/uploads/logo/other/' . $ci_erp_settings['other_logo'];
            if (isset($is_pdf) && $is_pdf) {
                $_logo_path = FCPATH . 'uploads/logo/other/' . $ci_erp_settings['other_logo'];
                if (file_exists($_logo_path)) {
                    $_logo_src = $_logo_path;
                }
            }
            ?>
            <img src="<?= $_logo_src ?>" alt="Logo">
          </div>
          <?php else: ?>
          <div class="slip-logo-text mb-3"><?= esc($ci_erp_settings['application_name'] ?? 'HRIS') ?></div>
          <?php endif; ?>
          <div class="slip-title">Slip Gaji / Payslip</div>
          <div class="slip-period"><?= $period_label ?></div>
          <div class="slip-id">ID: <?= esc($payslip_id) ?></div>
        </div>
        <div style="text-align:right;">
          <div style="font-size:11px;opacity:.7;text-transform:uppercase;letter-spacing:1px;">Tanggal Dibuat</div>
          <div style="font-size:15px;font-weight:700;"><?= date('d M Y', strtotime($payslip_data['created_at'])) ?></div>
          <div style="margin-top:10px;">
            <span style="background:rgba(255,255,255,.15);border-radius:20px;padding:4px 12px;font-size:12px;font-weight:600;">
              <i class="feather icon-check-circle mr-1"></i>
              <?= strtoupper($payslip_data['payroll_status'] ?? 'Approved') ?>
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══ EMPLOYEE INFO ════════════════════════════════════════ -->
    <div class="slip-emp">
      <div class="slip-avatar">
        <?php
        $photo_path = !empty($employee_detail['profile_photo'])
            ? base_url('uploads/profiles/' . $employee_detail['profile_photo'])
            : '';
        ?>
        <?php if ($photo_path): ?>
          <img src="<?= $photo_path ?>" alt="<?= esc($emp_name) ?>">
        <?php else: ?>
          <?= esc($initials) ?>
        <?php endif; ?>
      </div>
      <div>
        <div class="slip-emp-name"><?= esc($emp_name) ?></div>
        <div class="slip-emp-meta">
          <span><i class="feather icon-briefcase"></i><?= esc($designation_name) ?></span>
          <span><i class="feather icon-calendar"></i>Bergabung: <?= esc($date_of_joining) ?></span>
        </div>
      </div>
      <div class="slip-netpay">
        <div class="slip-netpay-label">Gaji Bersih</div>
        <div class="slip-netpay-amount">
          <?= number_to_currency($payslip_data['net_salary'], $xin_system['default_currency'], null, 0) ?>
        </div>
        <div class="slip-netpay-words">
          <?= ucwords(convertNumberToWord($payslip_data['net_salary'])) ?>
        </div>
      </div>
    </div>

    <!-- ═══ INFO CHIPS ════════════════════════════════════════════ -->
    <div class="slip-chips">
      <div class="slip-chip"><i class="feather icon-calendar"></i><span>Periode: <strong><?= esc($payslip_data['salary_month']) ?></strong></span></div>
      <div class="slip-chip"><i class="feather icon-trending-up"></i><span>Total Pendapatan: <strong><?= number_to_currency($total_earning, $xin_system['default_currency'], null, 0) ?></strong></span></div>
      <div class="slip-chip"><i class="feather icon-trending-down"></i><span>Total Potongan: <strong><?= number_to_currency($total_deduction, $xin_system['default_currency'], null, 0) ?></strong></span></div>
    </div>

    <!-- ═══ EARNINGS & DEDUCTIONS ═════════════════════════════════ -->
    <div class="slip-body">
      <div class="slip-cols">

        <!-- ── EARNINGS ─────────────────────────────────── -->
        <div>
          <div class="slip-col-head earn">
            <i class="feather icon-arrow-up-circle"></i> Pendapatan
          </div>

          <!-- Gaji Pokok -->
          <div class="slip-row">
            <span class="slip-row-label"><i class="feather icon-star"></i><?= lang('Employees.xin_basic_salary') ?></span>
            <span class="slip-row-val base"><?= number_to_currency($payslip_data['basic_salary'], $xin_system['default_currency'], null, 0) ?></span>
          </div>

          <?php if ($count_pay_allowance > 0): ?>
          <div class="slip-section-lbl"><?= lang('Employees.xin_allowances') ?></div>
          <?php foreach ($pay_allowance as $_a): ?>
          <div class="slip-row">
            <span class="slip-row-label"><i class="feather icon-corner-down-right"></i><?= esc($_a['pay_title']) ?></span>
            <span class="slip-row-val earn">+ <?= number_to_currency($_a['pay_amount'], $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endforeach; endif; ?>

          <?php if ($count_pay_commission > 0): ?>
          <div class="slip-section-lbl"><?= lang('Employees.xin_commissions') ?></div>
          <?php foreach ($pay_commission as $_c): ?>
          <div class="slip-row">
            <span class="slip-row-label"><i class="feather icon-corner-down-right"></i><?= esc($_c['pay_title']) ?></span>
            <span class="slip-row-val earn">+ <?= number_to_currency($_c['pay_amount'], $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endforeach; endif; ?>

          <?php if ($count_pay_otherpayment > 0): ?>
          <div class="slip-section-lbl"><?= lang('Employees.xin_reimbursements') ?></div>
          <?php foreach ($pay_otherpayment as $_o): ?>
          <div class="slip-row">
            <span class="slip-row-label"><i class="feather icon-corner-down-right"></i><?= esc($_o['pay_title']) ?></span>
            <span class="slip-row-val earn">+ <?= number_to_currency($_o['pay_amount'], $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endforeach; endif; ?>

          <?php if ($adv_sal > 0): ?>
          <div class="slip-section-lbl"><?= lang('Main.xin_miscellaneous') ?></div>
          <div class="slip-row">
            <span class="slip-row-label"><i class="feather icon-corner-down-right"></i><?= lang('Main.xin_advance_salary') ?></span>
            <span class="slip-row-val earn">+ <?= number_to_currency($adv_sal, $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endif; ?>
          <?php if ($loan_amt > 0): ?>
          <div class="slip-row">
            <span class="slip-row-label"><i class="feather icon-corner-down-right"></i><?= lang('Main.xin_loan') ?></span>
            <span class="slip-row-val earn">+ <?= number_to_currency($loan_amt, $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endif; ?>
        </div>

        <!-- ── DEDUCTIONS ────────────────────────────────── -->
        <div>
          <div class="slip-col-head dedu">
            <i class="feather icon-arrow-down-circle"></i> Potongan
          </div>

          <?php if ($count_pay_statutory > 0): ?>
          <div class="slip-section-lbl"><?= lang('Employees.xin_satatutory_deductions') ?></div>
          <?php foreach ($pay_statutory as $_s): ?>
          <div class="slip-row">
            <span class="slip-row-label"><i class="feather icon-corner-down-right"></i><?= esc($_s['pay_title']) ?></span>
            <span class="slip-row-val dedu">- <?= number_to_currency($_s['pay_amount'], $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endforeach; endif; ?>

          <?php if ($count_pay_optional > 0): ?>
          <div class="slip-section-lbl">Potongan Opsional (<?= esc($target_month) ?>)</div>
          <?php foreach ($pay_optional as $_op): ?>
          <div class="slip-row">
            <span class="slip-row-label"><i class="feather icon-corner-down-right"></i><?= esc($_op['option_title']) ?></span>
            <span class="slip-row-val dedu">- <?= number_to_currency($_op['contract_amount'], $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endforeach; endif; ?>

          <?php if ($count_pay_statutory === 0 && $count_pay_optional === 0): ?>
          <div style="padding:20px 0;text-align:center;color:#d1d5db;font-size:13px;">
            <i class="feather icon-check-circle d-block mb-1" style="font-size:24px;"></i>
            Tidak ada potongan
          </div>
          <?php endif; ?>
        </div>

      </div>
    </div>

    <!-- ═══ SUMMARY ══════════════════════════════════════════════ -->
    <div class="slip-summary">
      <div class="slip-summary-row">
        <span class="slip-sum-lbl"><i class="feather icon-plus-circle mr-2 text-success"></i><?= lang('Payroll.xin_total_earning') ?></span>
        <span class="slip-sum-val" style="color:var(--slip-green);"><?= number_to_currency($total_earning, $xin_system['default_currency'], null, 0) ?></span>
      </div>
      <div class="slip-summary-row">
        <span class="slip-sum-lbl"><i class="feather icon-minus-circle mr-2 text-danger"></i><?= lang('Payroll.xin_total_deductions') ?></span>
        <span class="slip-sum-val" style="color:var(--slip-red);"><?= number_to_currency($total_deduction, $xin_system['default_currency'], null, 0) ?></span>
      </div>
      <div class="slip-summary-row total">
        <span class="slip-sum-lbl"><i class="feather icon-award mr-2"></i><?= lang('Payroll.xin_net_pay') ?></span>
        <span class="slip-sum-val"><?= number_to_currency($payslip_data['net_salary'], $xin_system['default_currency'], null, 0) ?></span>
      </div>
    </div>

    <!-- ═══ TERBILANG ════════════════════════════════════════════ -->
    <div class="slip-terbilang">
      <i class="feather icon-file-text mr-1"></i>
      Terbilang: <em><?= ucwords(convertNumberToWord($payslip_data['net_salary'])) ?> Rupiah</em>
    </div>

    <!-- ═══ COMMENTS ════════════════════════════════════════════ -->
    <?php if (!empty($payslip_data['pay_comments'])): ?>
    <div class="slip-comments">
      <div class="slip-comments-lbl"><i class="feather icon-message-circle mr-1"></i>Catatan</div>
      <?= esc($payslip_data['pay_comments']) ?>
    </div>
    <?php endif; ?>

    <!-- ═══ FOOTER ════════════════════════════════════════════════ -->
    <div class="slip-foot">
      <div>
        <i class="feather icon-shield mr-1"></i>
        Dokumen ini digenerate secara otomatis oleh sistem HRIS
      </div>
      <div class="slip-foot-badge">
        <?= esc($ci_erp_settings['application_name'] ?? 'HRIS') ?>
      </div>
    </div>

  </div><!-- /#printTable -->

  <?php if (!isset($is_pdf) || !$is_pdf): ?>
  <!-- ═══ ACTION BUTTONS ══════════════════════════════════════════ -->
  <div class="slip-actions d-print-none">
    <button type="button" class="btn btn-primary waves-effect waves-light"
            onclick="window.print()">
      <i class="feather icon-printer mr-2"></i><?= lang('Main.xin_print') ?>
    </button>
    <button type="button" class="btn btn-light waves-effect"
            onclick="history.back()">
      <i class="feather icon-arrow-left mr-2"></i><?= lang('Main.xin_cancel') ?>
    </button>
  </div>
  <?php endif; ?>

</div><!-- /#slip-wrap -->
