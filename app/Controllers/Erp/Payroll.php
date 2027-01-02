<?php
/**
 * NOTICE OF LICENSE
 *
 * This source file is subject to the TimeHRM License
 * that is bundled with this package in the file license.txt.
 * It is also available through the world-wide-web at this URL:
 * http://www.timehrm.com/license.txt
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to timehrm.official@gmail.com so we can send you a copy immediately.
 *
 * @author   TimeHRM
 * @author-email  timehrm.official@gmail.com
 * @copyright  Copyright © timehrm.com All Rights Reserved
 */
namespace App\Controllers\Erp;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\Files\UploadedFile;
use Dompdf\Dompdf;
use App\Models\MainModel;
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\PayrollModel;
use App\Models\AccountsModel;
use App\Models\ContractModel;
use App\Models\StaffdetailsModel;
use App\Models\SmstemplatesModel;
use App\Models\AdvancesalaryModel;
use App\Models\PayallowancesModel;
use App\Models\PaycommissionsModel;
use App\Models\EmailtemplatesModel;
use App\Models\PayotherpaymentsModel;
use App\Models\PaystatutorydeductionsModel;

class Payroll extends BaseController {

	public function index()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('pay1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.left_payroll').' | '.$xin_system['application_name'];
		$data['path_url'] = 'payroll';
		$data['breadcrumbs'] = lang('Dashboard.left_payroll');

		$data['subview'] = view('erp/payroll/erp_payroll', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function advance_salary()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('advance_salary1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Main.xin_advance_salary').' | '.$xin_system['application_name'];
		$data['path_url'] = 'advance_salary';
		$data['breadcrumbs'] = lang('Main.xin_advance_salary');

		$data['subview'] = view('erp/payroll/key_advance_salary', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function request_loan()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('loan1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Main.xin_request_loan').' | '.$xin_system['application_name'];
		$data['path_url'] = 'loan';
		$data['breadcrumbs'] = lang('Main.xin_request_loan');

		$data['subview'] = view('erp/payroll/key_loan', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function payroll_history()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('pay_history',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_payslip_history').' | '.$xin_system['application_name'];
		$data['path_url'] = 'payslip_history';
		$data['breadcrumbs'] = lang('Dashboard.xin_payslip_history');

		$data['subview'] = view('erp/payroll/payslip_history', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function payroll_view()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		
		$PayrollModel = new PayrollModel();
		$request = \Config\Services::request();
		$ifield_id = udecode($request->uri->getSegment(3));
		$isegment_val = $PayrollModel->where('payslip_id', $ifield_id)->first();
		if(!$isegment_val){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			return redirect()->to(site_url('erp/desk'));
		}
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Payroll.xin_view_payslip').' | '.$xin_system['application_name'];
		$data['path_url'] = 'payroll';
		$data['breadcrumbs'] = lang('Payroll.xin_view_payslip');

		$data['subview'] = view('erp/payroll/erp_payroll_view', $data);
		return view('erp/layout/pre_layout_main', $data); //page load
	}
	
	// list
	public function payslip_list() {
		// PREVENT TIMEOUTS
		ini_set('memory_limit', '-1');
		set_time_limit(0);

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$UsersModel = new UsersModel();
		$RolesModel = new RolesModel();
		$SystemModel = new SystemModel();
		$ContractModel = new ContractModel();
		$MainModel = new MainModel();
		$PayrollModel = new PayrollModel();
		$StaffdetailsModel = new StaffdetailsModel();
		$AdvancesalaryModel = new AdvancesalaryModel();

		$payment_date = $this->request->getVar('payment_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
		if (empty($payment_date)) {
			// Pembayaran payroll selalu tanggal 1 untuk bulan sebelumnya (misal 1 Oktober bayar gaji September)
			$payment_date = ((int)date('j') <= 10) ? date('Y-m', strtotime('first day of last month')) : date('Y-m');
		}
		$employee_id = (int)$this->request->getVar('staff_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$user_info) { return; }

		if ($user_info['user_type'] == 'staff') {
			$company_id = $user_info['company_id'];
		} else if (!empty($user_info['company_id']) && $user_info['company_id'] > 0) {
			$company_id = $user_info['company_id'];
		} else {
			$company_id = $usession['sup_user_id'];
		}
		
		if($employee_id == 0){
			// Ambil staff yang departemennya "ISKOM SARANA NUSANTARA"
			$db_payroll = \Config\Database::connect();
			$iskom_user_ids = $db_payroll->table('ci_erp_users_details ud')
				->select('ud.user_id')
				->join('ci_departments d', 'd.department_id = ud.department_id', 'left')
				->where('d.department_name IS NOT NULL')
				->like('d.department_name', 'ISKOM', 'both')
				->get()->getResultArray();

			$iskom_ids = array_column($iskom_user_ids, 'user_id');

			if (!empty($iskom_ids)) {
				$staff = $UsersModel
					->whereIn('user_id', $iskom_ids)
					->where('user_type', 'staff')
					->orderBy('user_id', 'ASC')
					->findAll();
			} else {
				// Fallback: filter by company_id
				$staff = $UsersModel->groupStart()
					->where('company_id', $company_id)
					->orWhere('company_id', $usession['sup_user_id'])
					->groupEnd()
					->where('user_type','staff')
					->orderBy('user_id', 'ASC')
					->findAll();
			}
		} else {
			$staff = $UsersModel->where('user_id', $employee_id)->findAll();
		}

		$xin_system = erp_company_settings();
		$data = array();
		
		foreach($staff as $r) {
			try {
				$user_detail = $StaffdetailsModel->where('user_id', $r['user_id'])->first();

				if (!$user_detail) {
					continue;
				}

				$uname = $r['first_name'].' '.$r['last_name'];
				$ibasic_salary = (float)($user_detail['basic_salary'] ?? 0);

	
			if (isset($user_detail['salay_type']) && $user_detail['salay_type'] == 1) {
					$wages_type = lang('Membership.xin_per_month');
				} else if (isset($user_detail['salay_type']) && $user_detail['salay_type'] == 2) {
					$wages_type = lang('Membership.xin_per_hour');
				} else {
					// Payslip type tidak diset, lewati karyawan ini
					continue;
				}

				// Initialize Vars
				$deduct_salary = 0.00; $lo_deduct_salary = 0.00;
				$allowance_amount = 0; $commissions_amount = 0;
				$other_payments_amount = 0; $statutory_deductions_amount = 0;
				$optional_deductions_amount = 0;

				// Salary Options from ContractModel
				$salary_allowances = $ContractModel->where('user_id', $r['user_id'])->where('salay_type', 'allowances')->findAll();
				foreach($salary_allowances as $sl) {
					$allowance_amount += (float)($sl['contract_amount'] ?? 0);
				}

				$salary_commissions = $ContractModel->where('user_id', $r['user_id'])->where('salay_type', 'commissions')->findAll();
				foreach($salary_commissions as $sl) {
					$commissions_amount += (float)($sl['contract_amount'] ?? 0);
				}

				$other_payments = $ContractModel->where('user_id', $r['user_id'])->where('salay_type', 'other_payments')->findAll();
				foreach($other_payments as $sl) {
					$other_payments_amount += (float)($sl['contract_amount'] ?? 0);
				}

				$statutory_deductions = $ContractModel->where('user_id', $r['user_id'])->where('salay_type', 'statutory')->findAll();
				foreach($statutory_deductions as $sl) {
					$statutory_deductions_amount += (float)($sl['contract_amount'] ?? 0);
				}

				// Optional Deductions
				$EmployeeOptionalDeductionsModel = new \App\Models\EmployeeOptionalDeductionsModel();
				$month_name_id = [
					'January' => 'januari', 'February' => 'februari', 'March' => 'maret',
					'April' => 'april', 'May' => 'mei', 'June' => 'juni',
					'July' => 'juli', 'August' => 'agustus', 'September' => 'september',
					'October' => 'oktober', 'November' => 'november', 'December' => 'desember'
				][date('F', strtotime($payment_date))] ?? strtolower(date('F', strtotime($payment_date)));

				$optional_deductions = $EmployeeOptionalDeductionsModel
					->where('user_id', $r['user_id'])
					->where('month', $month_name_id)
					->findAll();

				foreach($optional_deductions as $sl) {
					$optional_deductions_amount += (float)($sl['contract_amount'] ?? 0);
				}

				$payroll_count = $PayrollModel->where('company_id',$company_id)->where('staff_id',$r['user_id'])->where('salary_month',$payment_date)->countAllResults();
				
				// Advance Salary
				$advance_salary = $AdvancesalaryModel->where('employee_id',$r['user_id'])->where('status',1)->where('salary_type','advance')->countAllResults();
				if($advance_salary > 0) {
					$fadvance_salary = $AdvancesalaryModel->where('employee_id',$r['user_id'])->where('status',1)->where('salary_type','advance')->first();
					if($fadvance_salary && $fadvance_salary['advance_amount']!= $fadvance_salary['total_paid']){
						$monthly_installment = $fadvance_salary['monthly_installment'];
						$re_amount = $fadvance_salary['advance_amount'] - $fadvance_salary['total_paid'];
						$deduct_salary = ($fadvance_salary['one_time_deduct']==1 || (float)$monthly_installment <= 0) ? $re_amount : ($monthly_installment > $re_amount ? $re_amount : $monthly_installment);
					}
				} 

				// Loan Request
				$lo_advance_salary = $AdvancesalaryModel->where('employee_id',$r['user_id'])->where('status',1)->where('salary_type','loan')->countAllResults();
				if($lo_advance_salary > 0) {
					$flo_advance_salary = $AdvancesalaryModel->where('employee_id',$r['user_id'])->where('status',1)->where('salary_type','loan')->first();
					if($flo_advance_salary && $flo_advance_salary['advance_amount']!= $flo_advance_salary['total_paid']){
						$lo_monthly_installment = $flo_advance_salary['monthly_installment'];
						$lo_re_amount = $flo_advance_salary['advance_amount'] - $flo_advance_salary['total_paid'];
						$lo_deduct_salary = ($flo_advance_salary['one_time_deduct']==1 || (float)$lo_monthly_installment <= 0) ? $lo_re_amount : ($lo_monthly_installment > $lo_re_amount ? $lo_re_amount : $lo_monthly_installment);
					}
				}
				
				$payroll_link = $PayrollModel->where('company_id',$company_id)->where('staff_id',$r['user_id'])->where('salary_month',$payment_date)->first();			

				if(!empty($payroll_link)){		
					$pay_salary = '';
					$delete = (in_array('pay3',staff_role_resource()) || $user_info['user_type'] == 'company') ? '<span data-toggle="tooltip" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($payroll_link['payslip_id']) . '"><i class="feather icon-trash-2"></i></button></span>' : '';
					$view = '<span data-toggle="tooltip" title="'.lang('Payroll.xin_view_payslip').'"><a target="_blank" href="'.site_url('erp/payroll-view').'/'.uencode($payroll_link['payslip_id']).'"><button type="button" class="btn icon-btn btn-sm btn-light-primary"><i class="feather icon-arrow-right"></i></button></a></span>';
					$combhr = $pay_salary.$view.$delete;
					$status = '<span class="badge badge-light-success">'.lang('Invoices.xin_paid').'</span>';
					$inet_salary = (float)$payroll_link['net_salary'];
					$ibasic_salary = (float)($payroll_link['basic_salary'] ?? $ibasic_salary);
				} else {
					$pay_salary = (in_array('pay2',staff_role_resource()) || $user_info['user_type'] == 'company') ? '<span data-toggle="tooltip" title="'.lang('Payroll.xin_payroll_make_payment').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary" data-toggle="modal" data-target=".payroll-modal-data" data-field_id="'. uencode($r['user_id']) . '" data-payment_date='.uencode($payment_date).' data-advance_salary='.$deduct_salary.' data-loan='.$lo_deduct_salary.'><i class="feather icon-credit-card"></i></button></span>' : '';
					$view = ''; $delete = '';
					$combhr = $pay_salary.$view.$delete;
					$status = '<span class="badge badge-light-danger">'.lang('Invoices.xin_unpaid').'</span>';

					// Ongkir Kurir — prioritaskan hitung dari ci_kurir_delivery_logs (25rb kirim, 30rb jemput), fallback ke ci_rentals
					$total_ongkir = 0;
					$db_ongkir_staff = \Config\Database::connect();
					$ongkir_month = date('Y-m', strtotime($payment_date));
					if ($db_ongkir_staff->tableExists('ci_kurir_delivery_logs')) {
						$log_rows = $db_ongkir_staff->table('ci_kurir_delivery_logs')
							->where('kurir_id', $r['user_id'])
							->like('tanggal', $ongkir_month, 'after')
							->get()->getResultArray();
						if (!empty($log_rows)) {
							foreach ($log_rows as $lr) {
								$total_ongkir += (int)($lr['ongkir'] ?? 0);
							}
						}
					}
					if ($total_ongkir === 0) {
						$ongkir_rows = $db_ongkir_staff->table('ci_rentals')
							->where('kurir_id', $r['user_id'])
							->groupStart()
								->where('status', 'completed')
								->orWhere('status', 'Completed')
								->orWhere('status', 'COMPLETED')
							->groupEnd()
							->like('invoice_date', $ongkir_month, 'after')
							// Ambil sendiri di toko = tanpa pengantaran, jadi tanpa ongkir kurir.
							->groupStart()
								->where('tipe_pengiriman IS NULL', null, false)
								->orNotLike('tipe_pengiriman', 'Ambil Sendiri')
							->groupEnd()
							->get()->getResultArray();
						foreach ($ongkir_rows as $or) {
							$total_ongkir += (int)($or['biaya_kirim'] ?? 0);
						}
					}
					$allowance_amount += $total_ongkir;

					// Uang Lembur (Overtime Request) dari ci_timesheet_request is_approved=1
					$total_overtime = 0;
					$db_ot_staff = \Config\Database::connect();
					if ($db_ot_staff->tableExists('ci_timesheet_request')) {
						$ot_rows = $db_ot_staff->table('ci_timesheet_request')
							->where('staff_id', $r['user_id'])
							->where('is_approved', 1)
							->where('overtime_amount >', 0)
							->groupStart()
								->like('request_date', $ongkir_month, 'after')
								->orWhere('request_month', $ongkir_month)
							->groupEnd()
							->get()->getResultArray();
						if (!empty($ot_rows)) {
							foreach ($ot_rows as $otr) {
								$total_overtime += (float)($otr['overtime_amount'] ?? 0);
							}
						}
					}
					$allowance_amount += $total_overtime;

					// Uang Makan & Potongan Absensi
					$UANG_MAKAN_PER_HARI = 20000;
					$POTONGAN_PER_HARI_ALPHA = 70000;
					$meal_month_start = $ongkir_month . '-01';
					$meal_month_end   = date('Y-m-t', strtotime($meal_month_start));
					$office_shift_id  = $user_detail['office_shift_id'] ?? null;
					$hari_hadir = 0;
					$potongan_absensi_total = 0;
					if (!empty($office_shift_id)) {
						$db_shift = \Config\Database::connect();
						$shift_row = $db_shift->table('ci_office_shifts')->where('office_shift_id', $office_shift_id)->get()->getRowArray();
						if ($shift_row) {
							$day_field_map = [
								'Monday'    => ['monday_in_time', 'monday_out_time'],
								'Tuesday'   => ['tuesday_in_time', 'tuesday_out_time'],
								'Wednesday' => ['wednesday_in_time', 'wednesday_out_time'],
								'Thursday'  => ['thursday_in_time', 'thursday_out_time'],
								'Friday'    => ['friday_in_time', 'friday_out_time'],
								'Saturday'  => ['saturday_in_time', 'saturday_out_time'],
								'Sunday'    => ['sunday_in_time', 'sunday_out_time'],
							];
							$HolidaysModel = new \App\Models\HolidaysModel();
							$holidays = $HolidaysModel->where('company_id', $company_id)
													   ->where('is_publish', 1)
													   ->where('start_date <=', $meal_month_end)
													   ->where('end_date >=', $meal_month_start)
													   ->findAll();
							$holiday_dates = [];
							foreach ($holidays as $h) {
								$h_period = new \DatePeriod(new \DateTime($h['start_date']), new \DateInterval('P1D'), (new \DateTime($h['end_date']))->modify('+1 day'));
								foreach ($h_period as $h_dt) { $holiday_dates[] = $h_dt->format('Y-m-d'); }
							}
							$period = new \DatePeriod(new \DateTime($meal_month_start), new \DateInterval('P1D'), (new \DateTime($meal_month_end))->modify('+1 day'));
							$jadwal_per_tanggal = [];
							$hari_kerja_wajib = 0;
							foreach ($period as $dt) {
								$day_name = $dt->format('l');
								[$in_field, $out_field] = $day_field_map[$day_name];
								if (!empty($shift_row[$in_field]) && !empty($shift_row[$out_field])) {
									$date_str = $dt->format('Y-m-d');
									if (in_array($date_str, $holiday_dates)) continue;
									$hari_kerja_wajib++;
									$jadwal_per_tanggal[$date_str] = true;
								}
							}
							$att_rows = $db_shift->table('ci_timesheet')
								->where('employee_id', $r['user_id'])
								->where('attendance_date >=', $meal_month_start)
								->where('attendance_date <=', $meal_month_end)
								->get()->getResultArray();
							foreach ($att_rows as $att) {
								if (!empty($att['clock_in']) || !empty($att['clock_out'])) {
									if (!in_array($att['attendance_date'], $holiday_dates)) {
										$hari_hadir++;
									}
								}
							}
							// Cap hari_hadir ke hari_kerja_wajib
							if ($hari_kerja_wajib > 0) {
								$hari_hadir = min($hari_hadir, $hari_kerja_wajib);
								$hari_tidak_masuk = max(0, $hari_kerja_wajib - $hari_hadir);
								$potongan_absensi_total = $hari_tidak_masuk * $POTONGAN_PER_HARI_ALPHA;
							}
						}
					}
				// Uang makan hanya untuk shift OFFICE HOUR ISN (hari hadir + hari lembur)
				$uang_makan_total = 0;
				$shift_nama = $shift_row['shift_name'] ?? '';
				$cnt_ot = !empty($ot_rows) ? count($ot_rows) : 0;
				$total_hari_uang_makan = $hari_hadir + $cnt_ot;
				if (stripos($shift_nama, 'ISN') !== false) {
					$uang_makan_total = $total_hari_uang_makan * $UANG_MAKAN_PER_HARI;
				}
				$allowance_amount += $uang_makan_total;

					$inet_salary = $ibasic_salary + $allowance_amount + $commissions_amount + $other_payments_amount - $statutory_deductions_amount - $deduct_salary - $lo_deduct_salary - $optional_deductions_amount - $potongan_absensi_total;
				}
				
				$net_salary = '<h6 class="text-success">'.number_to_currency($inet_salary, $xin_system['default_currency'],null,0).'</h6>';
				$basic_salary = '<h6 class="text-primary">'.number_to_currency($ibasic_salary, $xin_system['default_currency'],null,0).'</h6>';
				
				$links = $uname . '<div class="overlay-edit">' . $combhr . '</div>';
															  
				$data[] = array(
					$links,
					$wages_type,
					$basic_salary,
					$net_salary,
					$status
				);
			} catch (\Throwable $e) {
				continue; 
			}
		} 

		$output = array( "data" => $data );
		echo json_encode($output);
		exit();
	}
	// record list
	public function advance_salary_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$AdvancesalaryModel = new AdvancesalaryModel();
		//$ConstantsModel = new ConstantsModel();
		$xin_system = erp_company_settings();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$get_data = $AdvancesalaryModel->where('employee_id',$user_info['user_id'])->where('salary_type','advance')->orderBy('advance_salary_id', 'ASC')->findAll();
		} else {
			$get_data = $AdvancesalaryModel->where('company_id',$usession['sup_user_id'])->where('salary_type','advance')->orderBy('advance_salary_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($get_data as $r) {						
		  			
				if(in_array('advance_salary4',staff_role_resource()) || $user_info['user_type'] == 'company') { //delete
					$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['advance_salary_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
				} else {
					$delete = '';
				}
				if(in_array('advance_salary3',staff_role_resource()) || $user_info['user_type'] == 'company') {
					$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['advance_salary_id']) . '"><i class="feather icon-edit"></i></button></span>';
				} else {
					$edit = '';
				}
			// awards month year
			$d = explode('-',$r['month_year']);
			$get_month = date('F', mktime(0, 0, 0, $d[1], 10));
			$month_year = $get_month.', '.$d[0];
			// user info
			$iuser_info = $UsersModel->where('user_id', $r['employee_id'])->first();
			
			if($r['one_time_deduct']==1): $onetime = lang('Main.xin_yes'); else: $onetime = lang('Main.xin_no'); endif;	
			if($r['status'] == 0){
				$app_status = '<span class="badge badge-light-warning">'.lang('Main.xin_pending').'</span>';
			} else if($r['status'] == 1){
				$app_status = '<span class="badge badge-light-success">'.lang('Main.xin_accepted').'</span>';
			} else if($r['status'] == 2){
				$app_status = '<span class="badge badge-light-danger">'.lang('Main.xin_rejected').'</span>';
			}
			$created_at = set_date_format($r['created_at']);
			// advance_amount
			$advance_amount = number_to_currency($r['advance_amount'], $xin_system['default_currency'],null,0);
			$monthly_installment = number_to_currency($r['monthly_installment'], $xin_system['default_currency'],null,0);
			$total_paid = number_to_currency($r['total_paid'], $xin_system['default_currency'],null,0);
			$itotal_paid = $advance_amount.'<br>'.lang('Invoices.xin_paid').': '.$total_paid;
			$iapp_status = $created_at.'<br>'.$app_status;
			//'xin_paid' => 'Paid',
			if($iuser_info){
				$employee_name = $iuser_info['first_name'].' '.$iuser_info['last_name'];
				$uname = '<div class="d-inline-block align-middle">
					<img src="'.base_url().'/uploads/users/thumb/'.$iuser_info['profile_photo'].'" alt="" class="img-radius align-top m-r-15" style="width:40px;">
					<div class="d-inline-block">
						<h6 class="m-b-0">'.$employee_name.'</h6>
						<p class="m-b-0">'.$iuser_info['email'].'</p>
					</div>
				</div>';
				$combhr = $edit.$delete;
			} else {
				$uname = lang('Users.xin_user_data_removed');
				$combhr = $delete;
			}
			if(in_array('advance_salary3',staff_role_resource()) || in_array('advance_salary4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$icname = '
				'.$uname.'
				<div class="overlay-edit">
					'.$combhr.'
				</div>';	 			  				
			} else {
				$icname = $uname;
			}
			
			$data[] = array(
				$icname,
				$itotal_paid,
				$month_year,
				$onetime,
				$monthly_installment,
				$iapp_status,
			);
			
		}
          $output = array(
               //"draw" => $draw,
			   "data" => $data
            );
          echo json_encode($output);
          exit();
     }
	// record list
	public function loan_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$AdvancesalaryModel = new AdvancesalaryModel();
		//$ConstantsModel = new ConstantsModel();
		$xin_system = erp_company_settings();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$get_data = $AdvancesalaryModel->where('employee_id',$user_info['user_id'])->where('salary_type','loan')->orderBy('advance_salary_id', 'ASC')->findAll();
		} else {
			$get_data = $AdvancesalaryModel->where('company_id',$usession['sup_user_id'])->where('salary_type','loan')->orderBy('advance_salary_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($get_data as $r) {						
		  			
				if(in_array('advance_salary4',staff_role_resource()) || $user_info['user_type'] == 'company') { //delete
					$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['advance_salary_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
				} else {
					$delete = '';
				}
				if(in_array('advance_salary3',staff_role_resource()) || $user_info['user_type'] == 'company') {
					$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['advance_salary_id']) . '"><i class="feather icon-edit"></i></button></span>';
				} else {
					$edit = '';
				}
			// awards month year
			$d = explode('-',$r['month_year']);
			$get_month = date('F', mktime(0, 0, 0, $d[1], 10));
			$month_year = $get_month.', '.$d[0];
			// user info
			$iuser_info = $UsersModel->where('user_id', $r['employee_id'])->first();
			
			if($r['one_time_deduct']==1): $onetime = lang('Main.xin_yes'); else: $onetime = lang('Main.xin_no'); endif;	
			if($r['status'] == 0){
				$app_status = '<span class="badge badge-light-warning">'.lang('Main.xin_pending').'</span>';
			} else if($r['status'] == 1){
				$app_status = '<span class="badge badge-light-success">'.lang('Main.xin_accepted').'</span>';
			} else if($r['status'] == 2){
				$app_status = '<span class="badge badge-light-danger">'.lang('Main.xin_rejected').'</span>';
			}
			$created_at = set_date_format($r['created_at']);
			// advance_amount
			$advance_amount = number_to_currency($r['advance_amount'], $xin_system['default_currency'],null,0);
			$monthly_installment = number_to_currency($r['monthly_installment'], $xin_system['default_currency'],null,0);
			$total_paid = number_to_currency($r['total_paid'], $xin_system['default_currency'],null,0);
			$itotal_paid = $advance_amount.'<br>'.lang('Invoices.xin_paid').': '.$total_paid;
			$iapp_status = $created_at.'<br>'.$app_status;
			//'xin_paid' => 'Paid',
			if($iuser_info){
				$employee_name = $iuser_info['first_name'].' '.$iuser_info['last_name'];
				$uname = '<div class="d-inline-block align-middle">
					<img src="'.base_url().'/uploads/users/thumb/'.$iuser_info['profile_photo'].'" alt="user image" class="img-radius align-top m-r-15" style="width:40px;">
					<div class="d-inline-block">
						<h6 class="m-b-0">'.$employee_name.'</h6>
						<p class="m-b-0">'.$iuser_info['email'].'</p>
					</div>
				</div>';
				$combhr = $edit.$delete;
			} else {
				$uname = lang('Users.xin_user_data_removed');
				$combhr = $delete;
			}
			if(in_array('advance_salary3',staff_role_resource()) || in_array('advance_salary4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$icname = '
				'.$uname.'
				<div class="overlay-edit">
					'.$combhr.'
				</div>';	 			  				
			} else {
				$icname = $uname;
			}
			
			$data[] = array(
				$icname,
				$itotal_paid,
				$month_year,
				$onetime,
				$monthly_installment,
				$iapp_status,
			);
			
		}
          $output = array(
               //"draw" => $draw,
			   "data" => $data
            );
          echo json_encode($output);
          exit();
     }
	 // list
	 public function payslip_history_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$UsersModel = new UsersModel();
		$config         = new \Config\Encryption();
		$config->key    = 'aBigsecret_ofAtleast32Characters';
		$config->driver = 'OpenSSL';
		
		$encrypter = \Config\Services::encrypter($config);
		$RolesModel = new RolesModel();
		$SystemModel = new SystemModel();
		$ContractModel = new ContractModel();
		$MainModel = new MainModel();
		$PayrollModel = new PayrollModel();
		$StaffdetailsModel = new StaffdetailsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$payslip = $PayrollModel->where('company_id',$user_info['company_id'])->where('staff_id',$usession['sup_user_id'])->orderBy('payslip_id', 'ASC')->findAll();
			$company_id = $user_info['company_id'];
		} else {
			$payslip = $PayrollModel->where('company_id',$usession['sup_user_id'])->orderBy('payslip_id', 'ASC')->findAll();
			$company_id = $usession['sup_user_id'];
		}
		$xin_system = erp_company_settings();
		$data = array();
		
          foreach($payslip as $r) {						
		  			
					
				$user_detail = $UsersModel->where('user_id', $r['staff_id'])->first();
				$wages_type = lang('Membership.xin_per_month');
				
				$name = $user_detail['first_name'].' '.$user_detail['last_name'];
				$uname = '<div class="d-inline-block align-middle">
					<img src="'.base_url().'/uploads/users/thumb/'.$user_detail['profile_photo'].'" alt="user image" class="img-radius align-top m-r-15" style="width:40px;">
					<div class="d-inline-block">
						<h6 class="m-b-0">'.$name.'</h6>
						<p class="m-b-0">'.$user_detail['email'].'</p>
					</div>
				</div>';
				// Salary Options //
				$view = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Payroll.xin_view_payslip').'"><a target="_blank" href="'.site_url('erp/payroll-view').'/'.uencode($r['payslip_id']).'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><i class="feather icon-arrow-right"></i></button></a></span>';
				
				// net salary
				$inet_salary = $r['net_salary'];
				$smonth = strtotime($r['salary_month']);
				$smonth = date('F, Y',$smonth);
				$salary_month = set_date_format($r['salary_month']);
				$net_salary = '<h6 class="text-success">'.number_to_currency($inet_salary, $xin_system['default_currency'],null,0).'</h6>';
				$combhr = $view;
				$links = '
					'.$uname.'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';  				
				$data[] = array(
					$links,
					$net_salary,
					$smonth,
					$salary_month
				);
			}
          $output = array(
               //"draw" => $draw,
			   "data" => $data
            );
          echo json_encode($output);
          exit();
     }
	// |||add record|||
	public function add_advance_salary() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'month_year' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'advance_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'one_time_deduct' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'reason' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "month_year" => $validation->getError('month_year'),
					"advance_amount" => $validation->getError('advance_amount'),
					"one_time_deduct" => $validation->getError('one_time_deduct'),
					"reason" => $validation->getError('reason')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$month_year = $this->request->getPost('month_year',FILTER_SANITIZE_STRING);
				$advance_amount = $this->request->getPost('advance_amount',FILTER_SANITIZE_STRING);
				$one_time_deduct = $this->request->getPost('one_time_deduct',FILTER_SANITIZE_STRING);
				$reason = $this->request->getPost('reason',FILTER_SANITIZE_STRING);
				// get one time value
				if($one_time_deduct==1){
					$emi_amount = $advance_amount;
				} else {
					$iemi_amount = $this->request->getPost('emi_amount',FILTER_SANITIZE_STRING);
					if($iemi_amount == ''){
						$emi_amount = 0;
					} else {
						$emi_amount = $this->request->getPost('emi_amount',FILTER_SANITIZE_STRING);
					}
				}
							
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$staff_id = $usession['sup_user_id'];
					$company_id = $user_info['company_id'];
				} else {
					$assigned_ids = $this->request->getPost('employee_id',FILTER_SANITIZE_STRING);
					$staff_id = $assigned_ids;
					$company_id = $usession['sup_user_id'];
				}
				$payment_method = $this->request->getPost('payment_method', FILTER_SANITIZE_STRING) ?? 'cash';
				// Validasi plafon pengajuan kasbon maksimal 50% dari gaji pokok (#5981)
				$StaffdetailsModel = new StaffdetailsModel();
				$staff_detail = $StaffdetailsModel->where('user_id', $staff_id)->first();
				$basic_salary = (float)($staff_detail['basic_salary'] ?? 0);
				if ($basic_salary > 0) {
					$max_allowed = $basic_salary * 0.50;
					if ((float)$advance_amount > $max_allowed) {
						$Return['error'] = 'Plafon pengajuan kasbon maksimal 50% dari gaji pokok (Maks. Rp ' . number_format($max_allowed, 0, ',', '.') . ').';
						$this->output($Return);
						exit;
					}
				}

				// Validasi batas maksimal akumulasi sisa cicilan kasbon aktif per karyawan (#5989)
				$AdvancesalaryModel = new AdvancesalaryModel();
				$active_advances = $AdvancesalaryModel
					->where('employee_id', $staff_id)
					->where('status', 1)
					->where('salary_type', 'advance')
					->findAll();
				$total_outstanding = 0;
				foreach ($active_advances as $adv) {
					$total_outstanding += max(0, (float)$adv['advance_amount'] - (float)$adv['total_paid']);
				}
				if ($basic_salary > 0 && ($total_outstanding + (float)$advance_amount) > $basic_salary) {
					$Return['error'] = 'Gagal: Total sisa kasbon aktif berjalan Anda (Rp ' . number_format($total_outstanding, 0, ',', '.') . ') ditambah pengajuan baru melebihi batas 1 bulan gaji pokok (Rp ' . number_format($basic_salary, 0, ',', '.') . ').';
					$this->output($Return);
					exit;
				}
				$data = [
					'company_id'  => $company_id,
					'employee_id' => $staff_id,
					'month_year'  => $month_year,
					'salary_type' => 'advance',
					'payment_method' => $payment_method,
					'advance_amount'  => $advance_amount,
					'one_time_deduct'  => $one_time_deduct,
					'monthly_installment'  => $emi_amount,
					'total_paid'  => 0,
					'reason'  => $reason,
					'status'  => 0,
					'is_deducted_from_salary'  => 0,
					'created_at' => date('d-m-Y h:i:s')
				];
				$AdvancesalaryModel = new AdvancesalaryModel();
				$result = $AdvancesalaryModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_advance_salary_created__msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	} 
	// |||update record|||
	public function edit_advance_salary() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'month_year' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'advance_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'one_time_deduct' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'reason' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "month_year" => $validation->getError('month_year'),
					"advance_amount" => $validation->getError('advance_amount'),
					"one_time_deduct" => $validation->getError('one_time_deduct'),
					"reason" => $validation->getError('reason')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$month_year = $this->request->getPost('month_year',FILTER_SANITIZE_STRING);
				$advance_amount = $this->request->getPost('advance_amount',FILTER_SANITIZE_STRING);
				$one_time_deduct = $this->request->getPost('one_time_deduct',FILTER_SANITIZE_STRING);
				$reason = $this->request->getPost('reason',FILTER_SANITIZE_STRING);
				$status = $this->request->getPost('status',FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
				// get one time value
				if($one_time_deduct==1){
					$emi_amount = $advance_amount;
				} else {
					$iemi_amount = $this->request->getPost('emi_amount',FILTER_SANITIZE_STRING);
					if($iemi_amount == '' || (float)$iemi_amount <= 0){
						$emi_amount = $advance_amount;
					} else {
						$emi_amount = $this->request->getPost('emi_amount',FILTER_SANITIZE_STRING);
					}
				}
							
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$staff_id = $usession['sup_user_id'];
					$company_id = $user_info['company_id'];
				} else {
					$assigned_ids = $this->request->getPost('employee_id',FILTER_SANITIZE_STRING);
					$staff_id = $assigned_ids;
					$company_id = $usession['sup_user_id'];
				}

				$AdvancesalaryModel = new AdvancesalaryModel();
				$oldRecord = $AdvancesalaryModel->find($id);
				$wasApproved = ($oldRecord && (int)$oldRecord['status'] === 1);
				$currentTotalPaid = $oldRecord ? ($oldRecord['total_paid'] ?? 0) : 0;
				$currentCreatedAt = $oldRecord && !empty($oldRecord['created_at']) ? $oldRecord['created_at'] : date('d-m-Y h:i:s');

				$payment_method = $this->request->getPost('payment_method', FILTER_SANITIZE_STRING) ?: ($oldRecord['payment_method'] ?? 'cash');

				$data = [
					'company_id'  => $company_id,
					'employee_id' => $staff_id,
					'month_year'  => $month_year,
					'salary_type' => 'advance',
					'payment_method' => $payment_method,
					'advance_amount'  => $advance_amount,
					'one_time_deduct'  => $one_time_deduct,
					'monthly_installment'  => $emi_amount,
					'total_paid'  => $currentTotalPaid,
					'reason'  => $reason,
					'status'  => $status,
					'is_deducted_from_salary'  => 0,
					'created_at' => $currentCreatedAt
				];
				
				if ($status == 1 && !$wasApproved && $payment_method !== 'cash') {
					// Fetch employee details from ci_staff_details
					$StaffdetailsModel = new \App\Models\StaffdetailsModel();
					$staff_detail = $StaffdetailsModel->where('user_id', $staff_id)->first();
					
					if (!$staff_detail || empty($staff_detail['account_number']) || empty($staff_detail['bank_name'])) {
						$Return['error'] = 'Gagal: Data rekening bank karyawan belum lengkap di profil mereka.';
						$this->output($Return);
						exit;
					}

					// Get staff name
					$staff_user = $UsersModel->where('user_id', $staff_id)->first();
					$staff_name = $staff_user ? ($staff_user['first_name'] . ' ' . $staff_user['last_name']) : 'Karyawan';

					$FlipService = new \App\Libraries\FlipService();
					$bank_code = $FlipService->getBankCode($staff_detail['bank_name']);
					if (!$bank_code) {
						$Return['error'] = 'Gagal: Bank "' . $staff_detail['bank_name'] . '" tidak dikenali oleh Flip.';
						$this->output($Return);
						exit;
					}

					$account_number = preg_replace('/[^0-9]/', '', $staff_detail['account_number']);
					$remark = 'Kasbon ' . substr($staff_name, 0, 10);

					// Call Flip API to disburse
					$flipResponse = $FlipService->createDisbursement($bank_code, $account_number, $advance_amount, $remark);

					if (!$flipResponse || !isset($flipResponse->id)) {
						$msg = 'Gagal transfer via Flip.';
						if (isset($flipResponse->errors)) {
							$msg .= ' ' . json_encode($flipResponse->errors);
						}
						$Return['error'] = $msg;
						$this->output($Return);
						exit;
					}

					// Check if Flip response status is FAILED or CANCELLED
					$flipStatus = isset($flipResponse->status) ? strtoupper($flipResponse->status) : '';
					if ($flipStatus === 'FAILED' || $flipStatus === 'CANCELLED') {
						$reason = $flipResponse->reason ?? 'Transfer gagal di Flip';
						$friendlyMsg = $reason;
						if ($reason === 'RECIPIENT_ACCOUNT_NOT_FOUND' || $reason === 'INVALID_RECIPIENT_ACCOUNT') {
							$friendlyMsg = 'Nomor rekening tidak ditemukan atau salah';
						} elseif ($reason === 'INSUFFICIENT_BALANCE') {
							$friendlyMsg = 'Saldo Flip tidak mencukupi';
						} elseif ($reason === 'INVALID_RECIPIENT_CHARACTERS') {
							$friendlyMsg = 'Nama rekening mengandung karakter tidak valid';
						}
						$Return['error'] = 'Transfer gagal: ' . $friendlyMsg . ' (' . $reason . ')';
						$this->output($Return);
						exit;
					}

					// Log activity
					try {
						$db = \Config\Database::connect();
						$db->table('ci_user_activity_logs')->insert([
							'user_id'     => $usession['sup_user_id'] ?? 0,
							'action'      => 'APPROVE_ADVANCE_SALARY',
							'table_name'  => 'ci_advance_salary',
							'record_id'   => $id,
							'description' => "Kasbon sebesar Rp " . number_format($advance_amount, 0, ',', '.') . " disetujui dan ditransfer ke {$staff_detail['bank_name']} - {$account_number} a.n. {$staff_name} | Flip ID: {$flipResponse->id}",
							'created_at'  => date('Y-m-d H:i:s'),
						]);
					} catch (\Throwable $e) {}
				} elseif ($status == 1 && !$wasApproved && $payment_method === 'cash') {
					// Cash disbursement: Log activity without calling Flip
					try {
						$staff_user = $UsersModel->where('user_id', $staff_id)->first();
						$staff_name = $staff_user ? ($staff_user['first_name'] . ' ' . $staff_user['last_name']) : 'Karyawan';
						$db = \Config\Database::connect();
						$db->table('ci_user_activity_logs')->insert([
							'user_id'     => $usession['sup_user_id'] ?? 0,
							'action'      => 'APPROVE_ADVANCE_SALARY_CASH',
							'table_name'  => 'ci_advance_salary',
							'record_id'   => $id,
							'description' => "Kasbon sebesar Rp " . number_format($advance_amount, 0, ',', '.') . " disetujui dan diserahkan secara TUNAI (Cash) kepada {$staff_name}",
							'created_at'  => date('Y-m-d H:i:s'),
						]);
					} catch (\Throwable $e) {}
				}

				$result = $AdvancesalaryModel->update($id,$data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_advance_salary_updated_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	} 
	// |||add record|||
	public function add_loan() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'month_year' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'advance_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'one_time_deduct' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'reason' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "month_year" => $validation->getError('month_year'),
					"advance_amount" => $validation->getError('advance_amount'),
					"one_time_deduct" => $validation->getError('one_time_deduct'),
					"reason" => $validation->getError('reason')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$month_year = $this->request->getPost('month_year',FILTER_SANITIZE_STRING);
				$advance_amount = $this->request->getPost('advance_amount',FILTER_SANITIZE_STRING);
				$one_time_deduct = $this->request->getPost('one_time_deduct',FILTER_SANITIZE_STRING);
				$reason = $this->request->getPost('reason',FILTER_SANITIZE_STRING);
				// get one time value
				if($one_time_deduct==1){
					$emi_amount = $advance_amount;
				} else {
					$iemi_amount = $this->request->getPost('emi_amount',FILTER_SANITIZE_STRING);
					if($iemi_amount == ''){
						$emi_amount = 0;
					} else {
						$emi_amount = $this->request->getPost('emi_amount',FILTER_SANITIZE_STRING);
					}
				}
							
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$staff_id = $usession['sup_user_id'];
					$company_id = $user_info['company_id'];
				} else {
					$assigned_ids = $this->request->getPost('employee_id',FILTER_SANITIZE_STRING);
					$staff_id = $assigned_ids;
					$company_id = $usession['sup_user_id'];
				}
				// Validasi plafon pengajuan pinjaman maksimal 50% dari gaji pokok (#5981)
				$StaffdetailsModel = new StaffdetailsModel();
				$staff_detail = $StaffdetailsModel->where('user_id', $staff_id)->first();
				$basic_salary = (float)($staff_detail['basic_salary'] ?? 0);
				if ($basic_salary > 0) {
					$max_allowed = $basic_salary * 0.50;
					if ((float)$advance_amount > $max_allowed) {
						$Return['error'] = 'Plafon pengajuan pinjaman maksimal 50% dari gaji pokok (Maks. Rp ' . number_format($max_allowed, 0, ',', '.') . ').';
						$this->output($Return);
						exit;
					}
				}
				$data = [
					'company_id'  => $company_id,
					'employee_id' => $staff_id,
					'month_year'  => $month_year,
					'advance_amount'  => $advance_amount,
					'one_time_deduct'  => $one_time_deduct,
					'monthly_installment'  => $emi_amount,
					'salary_type'  => 'loan',
					'total_paid'  => 0,
					'reason'  => $reason,
					'status'  => 0,
					'is_deducted_from_salary'  => 0,
					'created_at' => date('d-m-Y h:i:s')
				];
				$AdvancesalaryModel = new AdvancesalaryModel();
				$result = $AdvancesalaryModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_loan_created__msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	} 
	// |||update record|||
	public function edit_loan() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'month_year' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'advance_amount' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'one_time_deduct' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'reason' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "month_year" => $validation->getError('month_year'),
					"advance_amount" => $validation->getError('advance_amount'),
					"one_time_deduct" => $validation->getError('one_time_deduct'),
					"reason" => $validation->getError('reason')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$month_year = $this->request->getPost('month_year',FILTER_SANITIZE_STRING);
				$advance_amount = $this->request->getPost('advance_amount',FILTER_SANITIZE_STRING);
				$one_time_deduct = $this->request->getPost('one_time_deduct',FILTER_SANITIZE_STRING);
				$reason = $this->request->getPost('reason',FILTER_SANITIZE_STRING);
				$status = $this->request->getPost('status',FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
				// get one time value
				if($one_time_deduct==1){
					$emi_amount = $advance_amount;
				} else {
					$iemi_amount = $this->request->getPost('emi_amount',FILTER_SANITIZE_STRING);
					if($iemi_amount == ''){
						$emi_amount = 0;
					} else {
						$emi_amount = $this->request->getPost('emi_amount',FILTER_SANITIZE_STRING);
					}
				}
							
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$staff_id = $usession['sup_user_id'];
					$company_id = $user_info['company_id'];
				} else {
					$assigned_ids = $this->request->getPost('employee_id',FILTER_SANITIZE_STRING);
					$staff_id = $assigned_ids;
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'employee_id' => $staff_id,
					'month_year'  => $month_year,
					'advance_amount'  => $advance_amount,
					'one_time_deduct'  => $one_time_deduct,
					'monthly_installment'  => $emi_amount,
					'salary_type'  => 'loan',
					'total_paid'  => 0,
					'reason'  => $reason,
					'status'  => $status,
					'is_deducted_from_salary'  => 0,
					'created_at' => date('d-m-Y h:i:s')
				];
				$AdvancesalaryModel = new AdvancesalaryModel();
				$result = $AdvancesalaryModel->update($id,$data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_loan_updated_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	} 
	public function add_pay_monthly() {
        
        $validation =  \Config\Services::validation();
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');
        if(!$session->has('sup_username')){ 
            return redirect()->to(site_url('erp/login'));
        }   

        if ($this->request->getPost('type') === 'add_monthly_payment') {
            
            $Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
            $Return['csrf_hash'] = csrf_hash();
            
            // 1. DATA PREPARATION 
            $id = udecode($this->request->getPost('token', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
            $salary_month = udecode($this->request->getPost('token2', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
            
            // Load System Settings (For Currency)
            $SystemModel = new SystemModel();
            $xin_system = $SystemModel->where('setting_id', 1)->first();

            $MainModel = new MainModel();
            $ContractModel = new ContractModel();
            $AdvancesalaryModel = new AdvancesalaryModel();
            $StaffdetailsModel = new StaffdetailsModel();
            $UsersModel = new UsersModel();
            $PayrollModel = new PayrollModel();
            $AccountsModel = new AccountsModel();

            // Validasi backend pencegahan double generate slip gaji staff pada periode bulan yang sama (#5986)
            $existing_payslip = $PayrollModel->where('staff_id', $id)->where('salary_month', $salary_month)->first();
            if ($existing_payslip) {
                $Return['error'] = 'Gagal: Slip gaji karyawan ini untuk periode bulan ' . $salary_month . ' sudah pernah digenerate sebelumnya.';
                $this->output($Return); exit;
            }

            // Fetch User Details & Bank Info
            $user_detail = $StaffdetailsModel->where('user_id', $id)->first();
            $payment_method_choice = strtolower(trim((string)($this->request->getPost('payment_method') ?? 'flip')));
            if (!in_array($payment_method_choice, ['flip', 'cash'], true)) {
                $payment_method_choice = 'flip';
            }
            
            if($payment_method_choice !== 'cash' && (empty($user_detail['account_number']) || empty($user_detail['bank_name']))){
                $Return['error'] = 'Gagal: Nama Bank atau Nomor Rekening karyawan kosong.';
                $this->output($Return); exit;
            }

            // --- Calculation Logic ---
            $raw = str_replace(['Rp', ' '], '', $user_detail['basic_salary']);
            if (strpos($raw, ',') !== false) { $raw = str_replace('.', '', $raw); $raw = str_replace(',', '.', $raw); } 
            elseif (!preg_match('/\.[0-9]{2}$/', $raw)) { $raw = str_replace('.', '', $raw); }
            $ibasic_salary = (float)$raw;

            // [Advance Salary]
            $deduct_salary = 0; $is_advance_deducted = 0;
            $fadvance_salary = $AdvancesalaryModel->where('employee_id',$id)->where('status',1)->where('salary_type','advance')->first();
            if($fadvance_salary && $fadvance_salary['advance_amount'] != $fadvance_salary['total_paid']){
                $monthly_installment = $fadvance_salary['monthly_installment'];
                $re_amount = $fadvance_salary['advance_amount'] - $fadvance_salary['total_paid'];
                $deduct_salary = ($fadvance_salary['one_time_deduct'] == 1 || (float)$monthly_installment <= 0) ? $re_amount : ($monthly_installment > $re_amount ? $re_amount : $monthly_installment);
                $is_advance_deducted = 1;
            }

            // [Loan]
            $lo_deduct_salary = 0; $lo_is_advance_deducted = 0;
            $flo_advance_salary = $AdvancesalaryModel->where('employee_id',$id)->where('status',1)->where('salary_type','loan')->first();
            if($flo_advance_salary && $flo_advance_salary['advance_amount'] != $flo_advance_salary['total_paid']){
                $lo_monthly_installment = $flo_advance_salary['monthly_installment'];
                $lo_re_amount = $flo_advance_salary['advance_amount'] - $flo_advance_salary['total_paid'];
                $lo_deduct_salary = ($flo_advance_salary['one_time_deduct'] == 1 || (float)$lo_monthly_installment <= 0) ? $lo_re_amount : ($lo_monthly_installment > $lo_re_amount ? $lo_re_amount : $lo_monthly_installment);
                $lo_is_advance_deducted = 1;
            }

            // [Translate Month for Optional Deductions, Allowances & Reimbursements]
            $english_month = date('F', strtotime($salary_month));
            $month_map = [
                'January' => 'januari', 'February' => 'februari', 'March' => 'maret', 'April' => 'april', 
                'May' => 'mei', 'June' => 'juni', 'July' => 'juli', 'August' => 'agustus', 
                'September' => 'september', 'October' => 'oktober', 'November' => 'november', 'December' => 'desember'
            ];
            $target_month = isset($month_map[$english_month]) ? $month_map[$english_month] : strtolower($english_month);

            // [Allowances & Deductions]
            $allowance_amount = 0;
            $salary_allowances = $ContractModel->where('user_id',$id)
                ->where('salay_type','allowances')
                ->groupStart()
                    ->where('month_year', null)
                    ->orWhere('month_year', '')
                    ->orWhere('month_year', $target_month)
                ->groupEnd()
                ->findAll();
            foreach($salary_allowances as $sl) { $allowance_amount += $sl['contract_amount']; }
            
            $commissions_amount = 0;
            $salary_commissions = $ContractModel->where('user_id',$id)->where('salay_type','commissions')->findAll();
            foreach($salary_commissions as $sl) { $commissions_amount += $sl['contract_amount']; }
            
            $other_payments_amount = 0;
            $other_payments = $ContractModel->where('user_id',$id)
                ->where('salay_type','other_payments')
                ->groupStart()
                    ->where('month_year', null)
                    ->orWhere('month_year', '')
                    ->orWhere('month_year', $target_month)
                ->groupEnd()
                ->findAll();
            foreach($other_payments as $sl) { $other_payments_amount += $sl['contract_amount']; }
            
            $statutory_deductions_amount = 0;
            $statutory_deductions = $ContractModel->where('user_id',$id)->where('salay_type','statutory')->findAll();
            foreach($statutory_deductions as $sl) { $statutory_deductions_amount += $sl['contract_amount']; }

            // [Optional Deductions]
            $EmployeeOptionalDeductionsModel = new \App\Models\EmployeeOptionalDeductionsModel();
            $optional_deductions = $EmployeeOptionalDeductionsModel->where('user_id', $id)->where('month', $target_month)->findAll();
            $optional_deductions_amount = 0;
            foreach($optional_deductions as $sl) { $optional_deductions_amount += $sl['contract_amount']; }

            // [Ongkir Kurir — prioritaskan dari ci_kurir_delivery_logs (25rb kirim, 30rb jemput), fallback ci_rentals]
            $total_ongkir = 0;
            $db_ongkir_staff = \Config\Database::connect();
            $ongkir_month = date('Y-m', strtotime($salary_month));
            if ($db_ongkir_staff->tableExists('ci_kurir_delivery_logs')) {
                $log_rows = $db_ongkir_staff->table('ci_kurir_delivery_logs')
                    ->where('kurir_id', $id)
                    ->like('tanggal', $ongkir_month, 'after')
                    ->get()->getResultArray();
                if (!empty($log_rows)) {
                    foreach ($log_rows as $lr) {
                        $total_ongkir += (int)($lr['ongkir'] ?? 0);
                    }
                }
            }
            if ($total_ongkir === 0) {
                $ongkir_rows = $db_ongkir_staff->table('ci_rentals')
                    ->where('kurir_id', $id)
                    ->groupStart()
                        ->where('status', 'completed')
                        ->orWhere('status', 'Completed')
                        ->orWhere('status', 'COMPLETED')
                    ->groupEnd()
                    ->like('invoice_date', $ongkir_month, 'after')
                    // Ambil sendiri di toko = tanpa pengantaran, jadi tanpa ongkir kurir.
                    ->groupStart()
                        ->where('tipe_pengiriman IS NULL', null, false)
                        ->orNotLike('tipe_pengiriman', 'Ambil Sendiri')
                    ->groupEnd()
                    ->get()->getResultArray();
                    
                foreach ($ongkir_rows as $or) {
                    $total_ongkir += (int)($or['biaya_kirim'] ?? 0);
                }
            }
            $allowance_amount += $total_ongkir;

            // [Uang Lembur (Overtime Request) dari ci_timesheet_request is_approved=1]
            $total_overtime = 0;
            $ot_rows = [];
            $db_ot = \Config\Database::connect();
            $salary_month_date = date('Y-m', strtotime($salary_month));
            if ($db_ot->tableExists('ci_timesheet_request')) {
                $ot_rows = $db_ot->table('ci_timesheet_request')
                    ->where('staff_id', $id)
                    ->where('is_approved', 1)
                    ->where('overtime_amount >', 0)
                    ->groupStart()
                        ->like('request_date', $salary_month_date, 'after')
                        ->orWhere('request_month', $salary_month_date)
                    ->groupEnd()
                    ->orderBy('request_date', 'ASC')
                    ->get()->getResultArray();
                foreach ($ot_rows as $otr) {
                    $total_overtime += (float)($otr['overtime_amount'] ?? 0);
                }
            }
            $allowance_amount += $total_overtime;

            // [Office Shift & Attendance & Uang Makan & Potongan Absensi]
            $UANG_MAKAN_PER_HARI = 20000;
            $POTONGAN_PER_HARI_ALPHA = 70000;
            $db_meal = \Config\Database::connect();
            $salary_month_date = date('Y-m', strtotime($salary_month));
            $meal_month_start  = $salary_month_date . '-01';
            $meal_month_end    = date('Y-m-t', strtotime($meal_month_start));

            $hari_kerja_wajib = 0;
            $hari_tidak_masuk = 0;
            $potongan_absensi_total = 0;
            $shift_belum_diset = true;
            $hari_hadir = 0;
            $absent_dates_str = '';

            $day_field_map = [
                'Monday'    => ['monday_in_time', 'monday_out_time'],
                'Tuesday'   => ['tuesday_in_time', 'tuesday_out_time'],
                'Wednesday' => ['wednesday_in_time', 'wednesday_out_time'],
                'Thursday'  => ['thursday_in_time', 'thursday_out_time'],
                'Friday'    => ['friday_in_time', 'friday_out_time'],
                'Saturday'  => ['saturday_in_time', 'saturday_out_time'],
                'Sunday'    => ['sunday_in_time', 'sunday_out_time'],
            ];

            // Ambil tanggal merah / hari libur dari calendar
            $HolidaysModel = new \App\Models\HolidaysModel();
            $logged_in_user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $emp_company_id = ($logged_in_user['user_type'] == 'staff') ? $logged_in_user['company_id'] : $usession['sup_user_id'];
            $holidays = $HolidaysModel->where('company_id', $emp_company_id)
                                       ->where('is_publish', 1)
                                       ->where('start_date <=', $meal_month_end)
                                       ->where('end_date >=', $meal_month_start)
                                       ->findAll();
            $holiday_dates = [];
            foreach ($holidays as $h) {
                $h_period = new \DatePeriod(
                    new \DateTime($h['start_date']),
                    new \DateInterval('P1D'),
                    (new \DateTime($h['end_date']))->modify('+1 day')
                );
                foreach ($h_period as $h_dt) {
                    $holiday_dates[] = $h_dt->format('Y-m-d');
                }
            }

            $office_shift_id = $user_detail['office_shift_id'] ?? null;
            if (!empty($office_shift_id)) {
                $db_shift = \Config\Database::connect();
                $shift_row = $db_shift->table('ci_office_shifts')
                    ->where('office_shift_id', $office_shift_id)
                    ->get()->getRowArray();

                if ($shift_row) {
                    $shift_belum_diset = false;
                    $period = new \DatePeriod(
                        new \DateTime($meal_month_start),
                        new \DateInterval('P1D'),
                        (new \DateTime($meal_month_end))->modify('+1 day')
                    );
                    $jadwal_per_tanggal = [];
                    foreach ($period as $dt) {
                        $day_name = $dt->format('l');
                        [$in_field, $out_field] = $day_field_map[$day_name];
                        if (!empty($shift_row[$in_field]) && !empty($shift_row[$out_field])) {
                            $date_str = $dt->format('Y-m-d');
                            if (in_array($date_str, $holiday_dates)) {
                                continue; // Tanggal merah, lewati
                            }
                            $hari_kerja_wajib++;
                            $jadwal_per_tanggal[$date_str] = true;
                        }
                    }

                    // Ambil record timesheet
                    $att_rows = $db_shift->table('ci_timesheet')
                        ->where('employee_id', $id)
                        ->where('attendance_date >=', $meal_month_start)
                        ->where('attendance_date <=', $meal_month_end)
                        ->get()->getResultArray();
                    
                    $present_dates = [];
                    foreach ($att_rows as $att) {
                        $tgl = $att['attendance_date'];
                        if (isset($jadwal_per_tanggal[$tgl])) {
                            if (!empty($att['clock_in']) || !empty($att['clock_out'])) {
                                $hari_hadir++;
                                $present_dates[] = $tgl;
                            }
                        }
                    }

                    if ($hari_kerja_wajib > 0) {
                        $hari_tidak_masuk = max(0, $hari_kerja_wajib - $hari_hadir);
                        $potongan_absensi_total = $hari_tidak_masuk * $POTONGAN_PER_HARI_ALPHA;

                        $absent_dates = [];
                        foreach (array_keys($jadwal_per_tanggal) as $scheduled_date) {
                            if (!in_array($scheduled_date, $present_dates)) {
                                $absent_dates[] = $scheduled_date;
                            }
                        }
                        sort($absent_dates);
                        
                        $formatted_absent_dates = [];
                        foreach ($absent_dates as $ad) {
                            $formatted_absent_dates[] = date('j', strtotime($ad));
                        }
                        if (count($formatted_absent_dates) > 0) {
                            $absent_dates_str = 'tgl ' . implode(', ', $formatted_absent_dates);
                        }
                    }
                }
            }

            // Hitung Uang Makan & Update Allowance (hari hadir + hari lembur)
            $cnt_ot = !empty($ot_rows) ? count($ot_rows) : 0;
            $total_hari_uang_makan = $hari_hadir + $cnt_ot;
            $uang_makan_total = $total_hari_uang_makan * $UANG_MAKAN_PER_HARI;
            $allowance_amount += $uang_makan_total;

            if ($shift_belum_diset) {
                $Return['error'] = 'Gagal: Office Shift belum diset untuk karyawan ini. Mohon lengkapi Office Shift terlebih dahulu sebelum membuat slip gaji.';
                $this->output($Return); exit;
            }

            // [Final Calculation]
            $inet_salary = $ibasic_salary + $allowance_amount + $commissions_amount + $other_payments_amount - $statutory_deductions_amount - $deduct_salary - $lo_deduct_salary - $optional_deductions_amount - $potongan_absensi_total;

            if($inet_salary <= 0) {
                $Return['error'] = 'Gagal: Nominal gaji bersih 0 atau minus.';
                $this->output($Return); exit;
            }

            // --------------------------------------------------------
            // FLIP INTEGRATION / CASH PAYMENT
            // --------------------------------------------------------
            $flip_transaction_id = null;
            if ($payment_method_choice !== 'cash') {
                $FlipService = new \App\Libraries\FlipService();
                $bank_code = $FlipService->getBankCode($user_detail['bank_name']);
                
                if(!$bank_code) {
                    $Return['error'] = 'Bank tidak dikenali Flip: ' . $user_detail['bank_name'];
                    $this->output($Return); exit;
                }

                $account_number = preg_replace('/[^0-9]/', '', $user_detail['account_number']);
                $remark = 'Gaji ' . $salary_month;

                $flipResponse = $FlipService->createDisbursement($bank_code, $account_number, $inet_salary, $remark);

                if (!$flipResponse || !isset($flipResponse->id)) {
                    $msg = 'Gagal koneksi ke Flip.';
                    if(isset($flipResponse->errors)) { $msg .= ' ' . json_encode($flipResponse->errors); }
                    $Return['error'] = $msg;
                    $this->output($Return); exit;
                }
                $flip_transaction_id = $flipResponse->id;
            }


            // --- DATA SAVING ---
            if($is_advance_deducted == 1) {
                $MainModel->update_advance_salary_record(['total_paid' => $fadvance_salary['total_paid'] + $deduct_salary], $id, 'advance');
            }
            if($lo_is_advance_deducted == 1) {
                $MainModel->update_advance_salary_record(['total_paid' => $flo_advance_salary['total_paid'] + $lo_deduct_salary], $id, 'loan');
            }

            $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
            $payslip_comments = $this->request->getPost('payslip_comments', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '';
            $account_id = $this->request->getPost('account_id', FILTER_SANITIZE_NUMBER_INT);

            $payment_note = ($payment_method_choice === 'cash')
                ? " [Metode: Cash]"
                : " [Flip ID: $flip_transaction_id]";

            $data = [
                'payslip_key'                => uencode(generate_random_employeeid()),
                'company_id'                 => $company_id,
                'staff_id'                   => $id,
                'salary_month'               => $salary_month,
                'wages_type'                 => $user_detail['salay_type'],
                'payslip_type'               => 'full_monthly',
                'year_to_date'               => date('d-m-Y'),
                'basic_salary'               => $ibasic_salary,
                'daily_wages'                => 0,
                'hours_worked'               => 0,
                'total_allowances'           => $allowance_amount,
                'total_commissions'          => $commissions_amount,
                'total_statutory_deductions' => $statutory_deductions_amount,
                'total_other_payments'       => $other_payments_amount,
                'net_salary'                 => $inet_salary,
                'payment_method'             => ($payment_method_choice === 'cash') ? 2 : 1,
                'pay_comments'               => $payslip_comments . ($hari_tidak_masuk > 0 ? " [Potongan Absensi: $hari_tidak_masuk hari" . (!empty($absent_dates_str) ? " ($absent_dates_str)" : "") . " x Rp " . number_format($POTONGAN_PER_HARI_ALPHA,0,',','.') . "]" : "") . $payment_note,
                'is_payment'                 => 1,
                'is_advance_salary_deduct'   => $is_advance_deducted,
                'advance_salary_amount'      => $deduct_salary,
                'is_loan_deduct'             => $lo_is_advance_deducted,
                'loan_amount'                => $lo_deduct_salary,
                'status'                     => ($payment_method_choice === 'cash') ? 1 : 0,
                'account_id'                 => $account_id,
                'created_at'                 => date('d-m-Y')
            ];
            
            $result = $PayrollModel->insert($data);
            $payroll_id = $PayrollModel->insertID();
            
            if ($result == TRUE) {
                $AccountsModel->addExpense($company_id, $account_id, $inet_salary);

				// --- TRACKER ---
    			log_user_action('Generate Payslip', 'ci_payslips', $payroll_id, 'Membuat slip gaji bulan ' . $salary_month . ' (' . ($payment_method_choice === 'cash' ? 'Cash' : 'Flip') . ') untuk staff ID: ' . $id);
                
                $db = \Config\Database::connect();
                $trans_data = [
                    'account_id'         => $account_id,
                    'company_id'         => $company_id,
                    'staff_id'           => $id,
                    'transaction_date'   => date('Y-m-d'),
                    'transaction_type'   => 'expense',
                    'entity_id'          => $id,
                    'entity_type'        => 'staff',
                    'description'        => 'Payroll Payment: ' . $salary_month . ($payment_method_choice === 'cash' ? ' (Cash)' : ' (Flip Transfer)'),
                    'amount'             => $inet_salary,
                    'dr_cr'              => 'dr',
                    'payment_method_id'  => ($payment_method_choice === 'cash') ? 2 : 1, 
                    'reference'          => 'PAYROLL-' . $payroll_id,
                    'created_at'         => date('Y-m-d H:i:s')
                ];
                $db->table('ci_finance_transactions')->insert($trans_data);

                // Insert Details
                $PayallowancesModel = new PayallowancesModel();
                foreach($salary_allowances as $sl) {
                    $PayallowancesModel->insert([ 'payslip_id' => $payroll_id, 'staff_id' => $id, 'salary_month' => date('Y-m', strtotime($salary_month)), 'pay_title' => $sl['option_title'], 'pay_amount' => $sl['contract_amount'], 'is_taxable' => $sl['contract_tax_option'], 'is_fixed' => $sl['is_fixed'], 'created_at' => date('d-m-Y h:i:s') ]);
                }
                // Insert Uang Makan otomatis dari data kehadiran & lembur
                if ($uang_makan_total > 0) {
                    $makan_title = 'Uang Makan (' . $total_hari_uang_makan . ' hari ' . ($cnt_ot > 0 ? '[lembur ' . $cnt_ot . ' hari] ' : '') . '× Rp ' . number_format($UANG_MAKAN_PER_HARI, 0, ',', '.') . ')';
                    $PayallowancesModel->insert([
                        'payslip_id'   => $payroll_id,
                        'staff_id'     => $id,
                        'salary_month' => date('Y-m', strtotime($salary_month)),
                        'pay_title'    => $makan_title,
                        'pay_amount'   => $uang_makan_total,
                        'is_taxable'   => 0,
                        'is_fixed'     => 0,
                        'created_at'   => date('d-m-Y h:i:s'),
                    ]);
                }
                // Insert Ongkir Kurir otomatis dari data log kurir / rental selesai
                if ($total_ongkir > 0) {
                    $cnt_ongkir = !empty($log_rows) ? count($log_rows) : (!empty($ongkir_rows) ? count($ongkir_rows) : 0);
                    $PayallowancesModel->insert([
                        'payslip_id'   => $payroll_id,
                        'staff_id'     => $id,
                        'salary_month' => date('Y-m', strtotime($salary_month)),
                        'pay_title'    => 'Ongkir Kurir (' . $cnt_ongkir . 'x pengiriman/penjemputan)',
                        'pay_amount'   => $total_ongkir,
                        'is_taxable'   => 0,
                        'is_fixed'     => 0,
                        'created_at'   => date('d-m-Y h:i:s'),
                    ]);
                }
                // Insert Uang Lembur otomatis dari data ci_timesheet_request
                if ($total_overtime > 0 && !empty($ot_rows)) {
                    foreach ($ot_rows as $otr) {
                        $ot_date_formatted = date('d/m/Y', strtotime($otr['request_date']));
                        $ot_hours = !empty($otr['total_hours']) ? $otr['total_hours'] . ' jam' : '';
                        $ot_reason = !empty($otr['request_reason']) ? ' - ' . $otr['request_reason'] : '';
                        $ot_title = 'Uang Lembur (' . $ot_date_formatted . ($ot_hours ? ' ' . $ot_hours : '') . $ot_reason . ')';
                        
                        $PayallowancesModel->insert([
                            'payslip_id'   => $payroll_id,
                            'staff_id'     => $id,
                            'salary_month' => date('Y-m', strtotime($salary_month)),
                            'pay_title'    => $ot_title,
                            'pay_amount'   => (float)$otr['overtime_amount'],
                            'is_taxable'   => 0,
                            'is_fixed'     => 0,
                            'created_at'   => date('d-m-Y h:i:s'),
                        ]);
                    }
                }
                $PaycommissionsModel = new PaycommissionsModel();
                foreach($salary_commissions as $sl) {
                    $PaycommissionsModel->insert([ 'payslip_id' => $payroll_id, 'staff_id' => $id, 'salary_month' => date('Y-m'), 'pay_title' => $sl['option_title'], 'pay_amount' => $sl['contract_amount'], 'is_taxable' => $sl['contract_tax_option'], 'is_fixed' => $sl['is_fixed'], 'created_at' => date('d-m-Y h:i:s') ]);
                }
                $PayotherpaymentsModel = new PayotherpaymentsModel();
                foreach($other_payments as $sl) {
                    $PayotherpaymentsModel->insert([ 'payslip_id' => $payroll_id, 'staff_id' => $id, 'salary_month' => date('Y-m'), 'pay_title' => $sl['option_title'], 'pay_amount' => $sl['contract_amount'], 'is_taxable' => $sl['contract_tax_option'], 'is_fixed' => $sl['is_fixed'], 'created_at' => date('d-m-Y h:i:s') ]);
                }
                $PaystatutorydeductionsModel = new PaystatutorydeductionsModel();
                foreach($statutory_deductions as $sl) {
                    $PaystatutorydeductionsModel->insert([ 'payslip_id' => $payroll_id, 'staff_id' => $id, 'salary_month' => date('Y-m'), 'pay_title' => $sl['option_title'], 'pay_amount' => $sl['contract_amount'], 'is_fixed' => $sl['is_fixed'], 'created_at' => date('d-m-Y h:i:s') ]);
                }
                // Insert Potongan Absensi otomatis dari data kehadiran vs Office Shift
                if ($hari_tidak_masuk > 0) {
                    $PaystatutorydeductionsModel->insert([
                        'payslip_id'   => $payroll_id,
                        'staff_id'     => $id,
                        'salary_month' => date('Y-m'),
                        'pay_title'    => 'Potongan Absensi (' . $hari_tidak_masuk . ' hari x Rp ' . number_format($POTONGAN_PER_HARI_ALPHA, 0, ',', '.') . ')',
                        'pay_amount'   => $potongan_absensi_total,
                        'is_fixed'     => 0,
                        'created_at'   => date('d-m-Y h:i:s'),
                    ]);
                }
                
                // -----------------------------------------------------------
                // 3. MYISN PUSH NOTIFICATION & IN-APP NOTIFICATION
                // -----------------------------------------------------------
                try {
                    $formatted_salary_notif = number_to_currency($inet_salary, $xin_system['default_currency'], null, 0);

                    // Insert to ci_notifications
                    $NotificationsModel = new \App\Models\NotificationsModel();
                    $StaffdetailsModel = new \App\Models\StaffdetailsModel();
                    $staff_det = $StaffdetailsModel->where('user_id', $id)->first();
                    $NotificationsModel->insert([
                        'company_id'            => $company_id,
                        'subject'               => 'Gaji Periode ' . $salary_month . ' Telah Dibayarkan',
                        'notification_code'     => 'PAYROLL-' . $payroll_id,
                        'department_id'         => $staff_det['department_id'] ?? 0,
                        'employee_id'           => $id,
                        'notification_priority' => 3,
                        'description'           => 'Gaji bulan ' . $salary_month . ' sebesar ' . $formatted_salary_notif . ' telah berhasil dibayarkan.',
                        'notification_status'   => 1,
                        'created_by'            => $usession['sup_user_id'] ?? 1,
                        'created_at'            => date('Y-m-d H:i:s')
                    ]);

                    // Send FCM Push Notification to MyISN
                    $db = \Config\Database::connect();
                    $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $id)->get()->getResultArray();
                    if (!empty($tokens)) {
                        $fcmTokens = array_column($tokens, 'fcm_token');
                        $notifTitle = "💰 Gaji Telah Dibayarkan!";
                        $notifBody = "Gaji Anda untuk periode " . $salary_month . " sebesar " . $formatted_salary_notif . " telah berhasil ditransfer. Cek slip gaji Anda di MyISN!";
                        
                        \App\Controllers\MobileApi::send_push($fcmTokens, $notifTitle, $notifBody, [
                            'type'         => 'payroll',
                            'target_id'    => (string)$payroll_id,
                            'payslip_id'   => (string)$payroll_id,
                            'salary_month' => (string)$salary_month,
                        ]);
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'MyISN Push Payroll Notification Error: ' . $e->getMessage());
                }
                // -----------------------------------------------------------

                // Clean Success Message
                $Return['result'] = 'Sukses: Pembayaran gaji berhasil diproses, Notifikasi MyISN terkirim.';
            
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }
            
            header('Content-Type: application/json');
            echo json_encode($Return);
            exit;
            
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
            header('Content-Type: application/json');
            echo json_encode($Return);
            exit;
        }
    }
	
	public function payroll_chart() {
		
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		session_write_close();		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$ConstantsModel = new ConstantsModel();
		//$InvoicesModel = new InvoicesModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$company_id = $user_info['company_id'];
		} else {
			$company_id = $usession['sup_user_id'];
		}
		
		/* Define return | here result is used to return user data and error for error message *///
		$Return = array('payslip_month'=>'', 'paid_inv_label'=>'','payroll_amount'=>'');
		$payslip_month = array();
		$paid_payroll = array();
		$someArray = array();
		$j=0;
		for ($i = 11; $i >= 0; $i--) 
		{
		   $months = date("Y-m", strtotime( date( 'Y-m-01' )." -$i months"));		   
		   $paid_amount = erp_payroll($months);
		   $paid_payroll[] = (float)$paid_amount;
		   $payslip_month[] = date("M Y",strtotime($months));		   
		}
		$strtotime = $payslip_month;
		$Return['payslip_month'] = $strtotime;
		$Return['paid_inv_label'] = lang('Dashboard.left_payroll');
		$Return['payroll_amount'] = $paid_payroll;
		$this->output($Return);
		exit;
	}
	public function staff_payroll_chart() {
		
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$ConstantsModel = new ConstantsModel();
		//$InvoicesModel = new InvoicesModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$company_id = $user_info['company_id'];
			$staff_id = $usession['sup_user_id'];
		} else {
			$company_id = $usession['sup_user_id'];
			$staff_id = $usession['sup_user_id'];
		}
		
		/* Define return | here result is used to return user data and error for error message *///
		$Return = array('payslip_month'=>'', 'paid_inv_label'=>'','payroll_amount'=>'');
		$payslip_month = array();
		$paid_payroll = array();
		$someArray = array();
		$j=0;
		for ($i = 11; $i >= 0; $i--) 
		{
		   $months = date("Y-m", strtotime( date( 'Y-m-01' )." -$i months"));		   
		   $paid_amount = staff_payroll($months,$staff_id);
		   $paid_payroll[] = (float)$paid_amount;
		   $payslip_month[] = date("M Y",strtotime($months));		   
		}
		$strtotime = $payslip_month;
		$Return['payslip_month'] = $strtotime;
		$Return['paid_inv_label'] = lang('Dashboard.left_payroll');
		$Return['payroll_amount'] = $paid_payroll;
		$this->output($Return);
		exit;
	}
	// read record
	public function read_advance_salary()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->getGet('field_id');
		$data = [
				'field_id' => $id,
			];
		if($session->has('sup_username')){
			return view('erp/payroll/dialog_advance_salary', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_loan()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->getGet('field_id');
		$data = [
				'field_id' => $id,
			];
		if($session->has('sup_username')){
			return view('erp/payroll/dialog_loan', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	 // read record
	public function read_payroll()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->getGet('field_id');
		$data = [
				'field_id' => $id,
			];
		if($session->has('sup_username')){
			return view('erp/payroll/dialog_make_payment', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// delete record
	public function delete_advance_salary() {
		
		if($this->request->getPost('type')=='delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token',FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$AdvancesalaryModel = new AdvancesalaryModel();
			$result = $AdvancesalaryModel->where('advance_salary_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_advance_salary_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_loan() {
		
		if($this->request->getPost('type')=='delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token',FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$AdvancesalaryModel = new AdvancesalaryModel();
			$result = $AdvancesalaryModel->where('advance_salary_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_loan_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
	public function delete_payslip() {
		if($this->request->getPost('type') == 'delete_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			
            // FIX: Replaced Deprecated Filter
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
			$Return['csrf_hash'] = csrf_hash();
			$PayrollModel = new PayrollModel();
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if($user_info['user_type'] == 'staff'){
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			
			$payslip = $PayrollModel->where('payslip_id', $id)->where('company_id', $company_id)->first();
			if(!$payslip) {
				$Return['error'] = 'Payslip tidak ditemukan.';
				$this->output($Return); exit;
			}
			
			$account_id = $payslip['account_id'];
			$net_salary = $payslip['net_salary'];
			
			$result = $PayrollModel->where('payslip_id', $id)->where('company_id', $company_id)->delete();
								   
			if ($result == TRUE) {
				$AccountsModel = new AccountsModel();
				$AccountsModel->addDeposit($company_id, $account_id, $net_salary);

				// --- TRACKER ---
    			log_user_action('Delete Payslip', 'ci_payslips', $id, 'Menghapus slip gaji beserta transaksi keuangannya.');

                // ---------------------------------------------------
                // [NEW CODE] RESTORE NET PROFIT
                // ---------------------------------------------------
                $db = \Config\Database::connect();
                $db->table('ci_finance_transactions')->where('reference', 'PAYROLL-' . $id)->delete();
                // ---------------------------------------------------

				$Return['result'] = lang('Payroll.xin_payroll_deleted');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}

    private function getWablasConfig()
    {
        // 1. Cek dari DB ci_bot_wa_config
        try {
            $db  = \Config\Database::connect();
            $row = $db->table('ci_bot_wa_config')->get()->getRowArray();
            if ($row && !empty($row['config_json'])) {
                $cfg = json_decode($row['config_json'], true);
                if (!empty($cfg['wablas_token'])) {
                    return [
                        'token' => trim($cfg['wablas_token']),
                        'url'   => rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')
                    ];
                }
            }
        } catch (\Throwable $e) {}

        // 2. Cek dari bot_config.json
        $configPaths = [
            FCPATH . 'bot/bot_config.json',
            FCPATH . '../../bot/bot_config.json',
            APPPATH . '../public/bot/bot_config.json'
        ];
        foreach ($configPaths as $cp) {
            if (file_exists($cp)) {
                $content = file_get_contents($cp);
                $cfg = json_decode($content, true);
                if (!empty($cfg['wablas_token'])) {
                    return [
                        'token' => trim($cfg['wablas_token']),
                        'url'   => rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')
                    ];
                }
            }
        }

        return [
            'token' => 'KE0xdOhEfgx0CqAobkuYex7eRnUFSclI51xWpTcJ9mvZA1LS2nZqaRx',
            'url'   => 'https://sby.wablas.com'
        ];
    }

    private function sendWablasMessage($phone, $message)
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }

        $wablas = $this->getWablasConfig();
        $token  = $wablas['token'];
        $url    = $wablas['url'] . '/api/send-message';

        if (empty($token)) {
            log_message('error', 'Wablas: Token is empty');
            return false;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'phone' => $phone,
                'message' => $message
            ]),
            CURLOPT_HTTPHEADER => ["Authorization: $token"],
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 15
        ]);

        $result = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            log_message('error', "Wablas Message CURL Error: $err");
            return false;
        }

        return $result;
    }

    private function sendWablasImage($phone, $imageUrl, $caption = '')
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }

        $wablas = $this->getWablasConfig();
        $token  = $wablas['token'];
        $url    = $wablas['url'] . '/api/send-image';

        if (empty($token) || empty($imageUrl)) {
            return false;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'phone'   => $phone,
                'image'   => $imageUrl,
                'caption' => $caption
            ]),
            CURLOPT_HTTPHEADER => ["Authorization: $token"],
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 20
        ]);

        $result = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            log_message('error', "Wablas Image CURL Error: $err");
            return false;
        }

        return $result;
    }

    private function sendWablasDocument($phone, $documentUrl, $caption = '')
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }

        $wablas = $this->getWablasConfig();
        $token  = $wablas['token'];
        $url    = $wablas['url'] . '/api/send-document';

        if (empty($token) || empty($documentUrl)) {
            return false;
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'phone'    => $phone,
                'document' => $documentUrl,
                'caption'  => $caption
            ]),
            CURLOPT_HTTPHEADER => ["Authorization: $token"],
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 20
        ]);

        $result = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            log_message('error', "Wablas Document CURL Error: $err");
            return false;
        }

        return $result;
    }

    public function download_payslip_public($encoded_id)
    {
        $RolesModel = new \App\Models\RolesModel();
        $UsersModel = new \App\Models\UsersModel();
        $SystemModel = new \App\Models\SystemModel();
        $PayrollModel = new \App\Models\PayrollModel();
        $ContractModel = new \App\Models\ContractModel();
        $ConstantsModel = new \App\Models\ConstantsModel();
        $DepartmentModel = new \App\Models\DepartmentModel();
        $DesignationModel = new \App\Models\DesignationModel();
        $StaffdetailsModel = new \App\Models\StaffdetailsModel();
        $PayallowancesModel = new \App\Models\PayallowancesModel();
        $PaycommissionsModel = new \App\Models\PaycommissionsModel();
        $PayotherpaymentsModel = new \App\Models\PayotherpaymentsModel();
        $PaystatutorydeductionsModel = new \App\Models\PaystatutorydeductionsModel();
        $EmployeeOptionalDeductionsModel = new \App\Models\EmployeeOptionalDeductionsModel();

        $payslip_id = udecode($encoded_id);
        $payslip_data = $PayrollModel->where('payslip_id', $payslip_id)->first();
        if (!$payslip_data) {
            return "Payslip tidak ditemukan.";
        }

        $user_data = $UsersModel->where('user_id', $payslip_data['staff_id'])->first();
        if (!$user_data) {
            return "Karyawan tidak ditemukan.";
        }

        $data = [
            'is_pdf' => true,
            'title' => 'Payslip',
            'path_url' => 'payroll',
            'breadcrumbs' => 'Payslip'
        ];

        $html = view('erp/payroll/erp_payroll_view', $data);

        if (ob_get_length()) {
            ob_clean();
        }

        $mpdf = new \Mpdf\Mpdf([
            'tempDir' => WRITEPATH . 'cache',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 10,
            'format' => 'A4'
        ]);

        $mpdf->SetTitle('Payslip-' . $payslip_data['payslip_key']);
        $mpdf->WriteHTML($html);

        return $this->response->setHeader('Content-Type', 'application/pdf')
                              ->setHeader('Content-Disposition', 'inline; filename="Payslip-'.$payslip_data['payslip_key'].'.pdf"')
                              ->setBody($mpdf->Output('', 'S'));
    }
}
