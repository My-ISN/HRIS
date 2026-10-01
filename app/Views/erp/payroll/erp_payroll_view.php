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

$adv_sal   = !empty($payslip_data['advance_salary_amount']) ? (float)$payslip_data['advance_salary_amount'] : (float)($payslip_data['advance_salary'] ?? 0);
$loan_amt  = (float)($payslip_data['loan_amount'] ?? 0);
$total_earning   = $payslip_data['basic_salary'] + $allowance_amount + $commission_amount + $otherpayment_amount;
$total_deduction = $statutory_amount + $optional_amount + $adv_sal + $loan_amt;

// Employee Name
$emp_name = $user_data ? trim($user_data['first_name'] . ' ' . $user_data['last_name']) : lang('Users.xin_user_data_removed');

// Period label
$bulan_id = [
    '01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
    '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
    '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'
];
$period_parts = explode('-', $payslip_data['salary_month']);
$period_label = ($bulan_id[$period_parts[1] ?? ''] ?? '') . ' ' . ($period_parts[0] ?? '');

// Invoice-style logo
$_isn_logo = base_url('uploads/logo/favicon/isn_logo.png');

if (!function_exists('terbilang_id')) {
    function terbilang_id($angka) {
        $angka = abs((float)$angka);
        $baca  = array('', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas');
        $temp  = '';
        if ($angka < 12) {
            $temp = ' ' . $baca[(int)$angka];
        } else if ($angka < 20) {
            $temp = terbilang_id($angka - 10) . ' belas';
        } else if ($angka < 100) {
            $temp = terbilang_id($angka / 10) . ' puluh' . terbilang_id((int)$angka % 10);
        } else if ($angka < 200) {
            $temp = ' seratus' . terbilang_id($angka - 100);
        } else if ($angka < 1000) {
            $temp = terbilang_id($angka / 100) . ' ratus' . terbilang_id((int)$angka % 100);
        } else if ($angka < 2000) {
            $temp = ' seribu' . terbilang_id($angka - 1000);
        } else if ($angka < 1000000) {
            $temp = terbilang_id($angka / 1000) . ' ribu' . terbilang_id((int)$angka % 1000);
        } else if ($angka < 1000000000) {
            $temp = terbilang_id($angka / 1000000) . ' juta' . terbilang_id(fmod($angka, 1000000));
        } else if ($angka < 1000000000000) {
            $temp = terbilang_id($angka / 1000000000) . ' milyar' . terbilang_id(fmod($angka, 1000000000));
        }
        return trim($temp);
    }
}
?>

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
/* ── Payslip Container ───────────────────────────────────── */
#slip-wrap {
  max-width: 860px;
  margin: 20px auto 40px;
  font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  color: #1e293b;
}

#printTable {
  background: #ffffff;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 10px 40px -10px rgba(15, 23, 42, 0.08);
  border: 1px solid #e2e8f0;
}

/* ── Top Section (Solid White, Invoice-style Logo, No Avatar) ── */
.slip-top-section {
  background: #ffffff;
  padding: 32px 36px 28px;
  border-bottom: 1px solid #e2e8f0;
}

.slip-brand-group {
  display: flex;
  align-items: center;
  gap: 12px;
}

.slip-company-logo {
  height: 44px;
  width: auto;
  object-fit: contain;
}

.slip-brand-text {
  font-size: 13px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: .4px;
  text-transform: uppercase;
  line-height: 1.2;
}

.slip-doc-type {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 2px;
  text-transform: uppercase;
  color: #64748b;
}

.slip-period-name {
  font-size: 26px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -.5px;
}

.slip-meta-id {
  font-size: 12px;
  color: #64748b;
  font-weight: 600;
}

.slip-header-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.slip-header-divider {
  height: 1px;
  background: #f1f5f9;
  margin: 24px 0;
}

/* Connected Employee Row (No Profile Photo) */
.slip-emp-connected-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
}

.slip-emp-name-title {
  font-size: 20px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -.3px;
}

.slip-emp-badges {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 6px;
  flex-wrap: wrap;
}

.slip-badge-role {
  background: #f1f5f9;
  color: #334155;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 11.5px;
  font-weight: 700;
}

.slip-badge-joined {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  color: #64748b;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 11.5px;
  font-weight: 600;
}

.slip-badge-approved {
  background: #dcfce7;
  color: #166534;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 11.5px;
  font-weight: 700;
}

/* Net Salary Hero (Solid Emerald, No Gradient) */
.slip-net-hero-solid {
  background: #ecfdf5;
  border: 1.5px solid #a7f3d0;
  border-radius: 16px;
  padding: 16px 24px;
  text-align: right;
  flex-shrink: 0;
  min-width: 240px;
}
.slip-net-hero-solid .lbl {
  font-size: 10px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 1.2px;
  color: #047857;
}
.slip-net-hero-solid .amt {
  font-size: 28px;
  font-weight: 800;
  color: #065f46;
  letter-spacing: -.5px;
  line-height: 1.1;
  margin-top: 2px;
}
.slip-net-hero-solid .words {
  font-size: 11px;
  color: #047857;
  font-style: italic;
  margin-top: 2px;
}

/* ── Info Chips Row ──────────────────────────────────────── */
.slip-chips-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  padding: 14px 36px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}
.slip-chip-item {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 20px;
  padding: 5px 14px;
  font-size: 12px;
  color: #334155;
  display: flex;
  align-items: center;
  gap: 6px;
}
.slip-chip-item i { color: #4f46e5; }
.slip-chip-item strong { color: #0f172a; font-weight: 700; }

/* ── Financial Breakdown Grid ────────────────────────────── */
.slip-body-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  padding: 28px 36px 16px;
  background: #ffffff;
}

.slip-col-card {
  border-radius: 16px;
  padding: 18px 20px;
  border: 1.5px solid #e2e8f0;
  background: #ffffff;
}
.slip-col-card.earnings {
  border-color: #a7f3d0;
  background: #f0fdf4;
}
.slip-col-card.deductions {
  border-color: #fecdd3;
  background: #fff1f2;
}

.slip-col-header {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 1.2px;
  text-transform: uppercase;
  padding-bottom: 10px;
  margin-bottom: 10px;
  border-bottom: 1.5px solid;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.slip-col-card.earnings .slip-col-header { color: #047857; border-color: #a7f3d0; }
.slip-col-card.deductions .slip-col-header { color: #be123c; border-color: #fecdd3; }

.slip-row-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 0;
  font-size: 13px;
  border-bottom: 1px dashed rgba(0,0,0,0.06);
}
.slip-row-item:last-child { border-bottom: none; }
.slip-row-item .item-title { color: #334155; font-weight: 500; display: flex; align-items: center; gap: 6px; }
.slip-row-item .item-title i { font-size: 10px; color: #94a3b8; }
.slip-row-item .item-val { font-weight: 700; }
.slip-row-item .item-val.earn { color: #059669; }
.slip-row-item .item-val.dedu { color: #e11d48; }

/* ── Summary & Footer Bar (Solid White) ───────────────────── */
.slip-summary-footer {
  margin: 16px 36px 24px;
  background: #ffffff;
  border: 1.5px solid #e2e8f0;
  color: #1e293b;
  border-radius: 16px;
  padding: 18px 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
}
.slip-sum-box { display: flex; flex-direction: column; }
.slip-sum-box .lbl { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #64748b; font-weight: 700; }
.slip-sum-box .val { font-size: 18px; font-weight: 800; color: #0f172a; margin-top: 2px; }

.slip-callout-terbilang {
  margin: 0 36px 20px;
  padding: 12px 18px;
  background: #ecfdf5;
  border-left: 4px solid #10b981;
  border-radius: 0 12px 12px 0;
  font-size: 12.5px;
  color: #047857;
}

.slip-callout-catatan {
  margin: 0 36px 20px;
  padding: 12px 18px;
  background: #fefce8;
  border-left: 4px solid #eab308;
  border-radius: 0 12px 12px 0;
  font-size: 12.5px;
  color: #854d0e;
}

.slip-footer-strip {
  padding: 16px 36px;
  background: #f8fafc;
  border-top: 1px solid #e2e8f0;
  font-size: 12px;
  color: #64748b;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

/* ── Action Buttons ──────────────────────────────────────── */
.slip-action-buttons {
  display: flex;
  gap: 12px;
  justify-content: center;
  margin-top: 24px;
}

@media (max-width: 680px) {
  .slip-body-grid { grid-template-columns: 1fr; }
  .slip-emp-connected-row { flex-direction: column; align-items: flex-start; }
  .slip-net-hero-solid { width: 100%; text-align: left; margin-top: 12px; }
  .slip-top-section, .slip-chips-bar, .slip-body-grid,
  .slip-summary-footer, .slip-callout-terbilang, .slip-callout-catatan, .slip-footer-strip {
    padding-left: 20px; padding-right: 20px;
  }
}

@media print {
  @page {
    size: A4 portrait;
    margin: 0;
  }
  html, body {
    background: #ffffff !important;
    margin: 0 !important;
    padding: 0 !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  #slip-wrap {
    max-width: 100% !important;
    width: 100% !important;
    margin: 0 !important;
    padding: 10mm 12mm !important;
    box-sizing: border-box !important;
  }
  #printTable {
    box-shadow: none !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 12px !important;
  }
  .slip-action-buttons, .d-print-none {
    display: none !important;
  }
  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
}
</style>

<div id="slip-wrap">
  <div id="printTable">

    <!-- ═══ 1. SOLID HEADER WITH INVOICE-STYLE LOGO (NO AVATAR/FOTO PROFIL) ═══ -->
    <div class="slip-top-section">
      
      <!-- Top Row: Logo Invoice & Document Title -->
      <div class="slip-header-row">
        <div>
          <div class="slip-brand-group">
            <img src="<?= $_isn_logo ?>" alt="ISN Logo" class="slip-company-logo">
            <div class="slip-brand-text">PT. ISKOM SARANA NUSANTARA</div>
          </div>
        </div>

        <div class="text-right">
          <div class="slip-doc-type">SLIP GAJI / PAYSLIP</div>
          <div class="slip-period-name"><?= $period_label ?></div>
          <div class="slip-meta-id">ID Payslip: #<?= esc($payslip_id) ?> · Tgl: <?= date('d M Y', strtotime($payslip_data['created_at'])) ?></div>
        </div>
      </div>

      <div class="slip-header-divider"></div>

      <!-- Second Row: Employee Info (WITHOUT PROFILE PHOTO) + Net Salary Hero -->
      <div class="slip-emp-connected-row">
        <div>
          <div class="slip-emp-name-title"><?= esc($emp_name) ?></div>
          <div class="slip-emp-badges">
            <span class="slip-badge-role"><i class="feather icon-briefcase mr-1"></i><?= esc($designation_name) ?></span>
            <span class="slip-badge-joined"><i class="feather icon-calendar mr-1"></i>Bergabung: <?= esc($date_of_joining) ?></span>
            <span class="slip-badge-approved"><i class="feather icon-check-circle mr-1"></i><?= strtoupper($payslip_data['payroll_status'] ?? 'Approved') ?></span>
          </div>
        </div>

        <!-- Net Salary Hero Box (Solid Emerald) -->
        <div class="slip-net-hero-solid">
          <div class="lbl">GAJI BERSIH (NET PAY)</div>
          <div class="amt"><?= number_to_currency($payslip_data['net_salary'], $xin_system['default_currency'], null, 0) ?></div>
          <div class="words"><?= ucwords(terbilang_id($payslip_data['net_salary'])) ?> Rupiah</div>
        </div>
      </div>

    </div><!-- /.slip-top-section -->

    <!-- ═══ 2. QUICK CHIPS BAR ══════════════════════════════════ -->
    <div class="slip-chips-bar">
      <div class="slip-chip-item"><i class="feather icon-calendar"></i><span>Periode Gaji: <strong><?= esc($payslip_data['salary_month']) ?></strong></span></div>
      <div class="slip-chip-item"><i class="feather icon-arrow-up-circle text-success"></i><span>Total Pendapatan: <strong class="text-success"><?= number_to_currency($total_earning, $xin_system['default_currency'], null, 0) ?></strong></span></div>
      <div class="slip-chip-item"><i class="feather icon-arrow-down-circle text-danger"></i><span>Total Potongan: <strong class="text-danger"><?= number_to_currency($total_deduction, $xin_system['default_currency'], null, 0) ?></strong></span></div>
    </div>

    <!-- ═══ 3. FINANCIAL BREAKDOWN GRID ═════════════════════════ -->
    <div class="slip-body-grid">

      <!-- Left Column: Pendapatan -->
      <div class="slip-col-card earnings">
        <div class="slip-col-header">
          <span><i class="feather icon-arrow-up-circle mr-1"></i> Rincian Pendapatan</span>
          <span>+ <?= number_to_currency($total_earning, $xin_system['default_currency'], null, 0) ?></span>
        </div>

        <div class="slip-row-item">
          <span class="item-title"><i class="feather icon-star"></i><?= lang('Employees.xin_basic_salary') ?></span>
          <span class="item-val earn"><?= number_to_currency($payslip_data['basic_salary'], $xin_system['default_currency'], null, 0) ?></span>
        </div>

        <?php if ($count_pay_allowance > 0): ?>
          <?php foreach ($pay_allowance as $_a): ?>
          <?php
            $a_icon = 'feather icon-corner-down-right';
            if (stripos($_a['pay_title'], 'lembur') !== false) {
                $a_icon = 'feather icon-clock text-primary';
            } elseif (stripos($_a['pay_title'], 'makan') !== false) {
                $a_icon = 'feather icon-coffee text-success';
            } elseif (stripos($_a['pay_title'], 'ongkir') !== false) {
                $a_icon = 'feather icon-truck text-info';
            }
          ?>
          <div class="slip-row-item">
            <span class="item-title"><i class="<?= $a_icon ?> mr-1"></i><?= esc($_a['pay_title']) ?></span>
            <span class="item-val earn">+ <?= number_to_currency($_a['pay_amount'], $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($count_pay_commission > 0): ?>
          <?php foreach ($pay_commission as $_c): ?>
          <div class="slip-row-item">
            <span class="item-title"><i class="feather icon-corner-down-right"></i><?= esc($_c['pay_title']) ?></span>
            <span class="item-val earn">+ <?= number_to_currency($_c['pay_amount'], $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($count_pay_otherpayment > 0): ?>
          <?php foreach ($pay_otherpayment as $_o): ?>
          <div class="slip-row-item">
            <span class="item-title"><i class="feather icon-corner-down-right"></i><?= esc($_o['pay_title']) ?></span>
            <span class="item-val earn">+ <?= number_to_currency($_o['pay_amount'], $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

      </div>

      <!-- Right Column: Potongan -->
      <div class="slip-col-card deductions">
        <div class="slip-col-header">
          <span><i class="feather icon-arrow-down-circle mr-1"></i> Rincian Potongan</span>
          <span>- <?= number_to_currency($total_deduction, $xin_system['default_currency'], null, 0) ?></span>
        </div>

        <?php if ($count_pay_statutory > 0): ?>
          <?php foreach ($pay_statutory as $_s): ?>
          <div class="slip-row-item">
            <span class="item-title"><i class="feather icon-corner-down-right"></i><?= esc($_s['pay_title']) ?></span>
            <span class="item-val dedu">- <?= number_to_currency($_s['pay_amount'], $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($count_pay_optional > 0): ?>
          <?php foreach ($pay_optional as $_op): ?>
          <div class="slip-row-item">
            <span class="item-title"><i class="feather icon-corner-down-right"></i><?= esc($_op['option_title']) ?></span>
            <span class="item-val dedu">- <?= number_to_currency($_op['contract_amount'], $xin_system['default_currency'], null, 0) ?></span>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($adv_sal > 0): ?>
          <div class="slip-row-item">
            <span class="item-title"><i class="feather icon-corner-down-right"></i><?= lang('Main.xin_advance_salary') ?> (Kasbon)</span>
            <span class="item-val dedu">- <?= number_to_currency($adv_sal, $xin_system['default_currency'], null, 0) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($loan_amt > 0): ?>
          <div class="slip-row-item">
            <span class="item-title"><i class="feather icon-corner-down-right"></i><?= lang('Main.xin_loan') ?> (Pinjaman)</span>
            <span class="item-val dedu">- <?= number_to_currency($loan_amt, $xin_system['default_currency'], null, 0) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($count_pay_statutory === 0 && $count_pay_optional === 0 && $adv_sal <= 0 && $loan_amt <= 0): ?>
          <div style="padding: 24px 0; text-align: center; color: #94a3b8; font-size: 13px;">
            <i class="feather icon-check-circle d-block mb-1" style="font-size: 26px; color: #10b981;"></i>
            Tidak Ada Potongan
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- ═══ 4. SUMMARY FOOTER ═══════════════════════════════════ -->
    <div class="slip-summary-footer">
      <div class="slip-sum-box">
        <span class="lbl">Total Pendapatan</span>
        <span class="val" style="color:#059669;"><?= number_to_currency($total_earning, $xin_system['default_currency'], null, 0) ?></span>
      </div>
      <div class="slip-sum-box">
        <span class="lbl">Total Potongan</span>
        <span class="val" style="color:#dc2626;"><?= number_to_currency($total_deduction, $xin_system['default_currency'], null, 0) ?></span>
      </div>
      <div class="slip-sum-box" style="text-align:right;">
        <span class="lbl" style="color:#4f46e5;">Net Salary (Diterima)</span>
        <span class="val" style="font-size:22px;color:#4f46e5;"><?= number_to_currency($payslip_data['net_salary'], $xin_system['default_currency'], null, 0) ?></span>
      </div>
    </div>

    <!-- ═══ 5. TERBILANG ════════════════════════════════════════ -->
    <div class="slip-callout-terbilang">
      <i class="feather icon-file-text mr-1"></i>
      <strong>Terbilang:</strong> <em><?= ucwords(terbilang_id($payslip_data['net_salary'])) ?> Rupiah</em>
    </div>

    <!-- ═══ 6. CATATAN ══════════════════════════════════════════ -->
    <?php if (!empty($payslip_data['pay_comments'])): ?>
    <div class="slip-callout-catatan">
      <div style="font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:1px;margin-bottom:3px;"><i class="feather icon-message-circle mr-1"></i>Catatan Tambahan</div>
      <?= esc($payslip_data['pay_comments']) ?>
    </div>
    <?php endif; ?>

    <!-- ═══ 7. FOOTER STRIP ═════════════════════════════════════ -->
    <div class="slip-footer-strip">
      <div>
        <i class="feather icon-shield mr-1" style="color:#4f46e5;"></i>
        Dokumen ini dibuat secara resmi dan otomatis oleh Sistem HRIS.
      </div>
      <div style="font-weight:700;color:#0f172a;">
        PT. ISKOM SARANA NUSANTARA
      </div>
    </div>

  </div><!-- /#printTable -->

  <?php if (!isset($is_pdf) || !$is_pdf): ?>
  <!-- ═══ ACTION BUTTONS ══════════════════════════════════════════ -->
  <div class="slip-action-buttons d-print-none">
    <button type="button" class="btn btn-primary btn-lg px-4 style-btn" onclick="window.print()" style="border-radius:12px;font-weight:700;box-shadow:0 4px 14px rgba(79,70,229,.3);">
      <i class="feather icon-printer mr-2"></i>Cetak Slip Gaji
    </button>
    <button type="button" class="btn btn-light btn-lg px-4" onclick="history.back()" style="border-radius:12px;font-weight:600;">
      <i class="feather icon-arrow-left mr-2"></i>Kembali
    </button>
  </div>
  <?php endif; ?>

</div><!-- /#slip-wrap -->
