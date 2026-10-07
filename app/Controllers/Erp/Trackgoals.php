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
 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\ConstantsModel;
use App\Models\TrackgoalsModel;

class Trackgoals extends BaseController {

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
			if(!in_array('tracking1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_hr_goal_tracking').' | '.$xin_system['application_name'];
		$data['path_url'] = 'trackgoals';
		$data['breadcrumbs'] = lang('Dashboard.xin_hr_goal_tracking');

		$data['subview'] = view('erp/talent/goal_tracking', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function goal_details()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$TrackgoalsModel = new TrackgoalsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$request = \Config\Services::request();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			return redirect()->to(site_url('erp/desk'));
		}
		$usession = $session->get('sup_username');
		
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$segment_id = $request->uri->getSegment(3);
		$ifield_id = udecode($segment_id);
		$isegment_val = $TrackgoalsModel->where('tracking_id', $ifield_id)->first();
		if(!$isegment_val){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] == 'staff'){
            $track_data = $TrackgoalsModel->where('company_id',$user_info['company_id'])->where('tracking_id',$ifield_id)->first();
        } else {
            $track_data = $TrackgoalsModel->where('company_id',$usession['sup_user_id'])->where('tracking_id', $ifield_id)->first();
        }

        // [FIX] Check if data exists before using it
        if(!$track_data){
            $session->setFlashdata('error', lang('Main.xin_error_msg'));
            return redirect()->to(site_url('erp/trackgoals'));
        }

        $data['progress'] = $track_data['goal_progress'];
		$data['title'] = lang('Performance.xin_goal_details').' | '.$xin_system['application_name'];
		$data['path_url'] = 'trackgoal_details';
		$data['breadcrumbs'] = lang('Performance.xin_goal_details');

		$data['subview'] = view('erp/talent/goal_details', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function goals_calendar()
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
			if(!in_array('track_calendar',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Performance.xin_goals_calendar').' | '.$xin_system['application_name'];
		$data['path_url'] = 'trackgoals';
		$data['breadcrumbs'] = lang('Performance.xin_goals_calendar');

		$data['subview'] = view('erp/talent/calendar_goals', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	// record list
	public function goals_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$TrackgoalsModel = new TrackgoalsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$get_data = $TrackgoalsModel->where('company_id',$user_info['company_id'])->orderBy('tracking_id', 'ASC')->findAll();
		} else {
			$get_data = $TrackgoalsModel->where('company_id',$usession['sup_user_id'])->orderBy('tracking_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($get_data as $r) {
			  
			$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_view_details').'"><a href="'.site_url('erp/goal-details/'.uencode($r['tracking_id'])).'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><span class="fa fa-arrow-circle-right"></span></button></a></span>';
			if(in_array('tracking4',staff_role_resource()) || $user_info['user_type'] == 'company') { //delete
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['tracking_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$start_date = set_date_format($r['start_date']);
			$end_date = set_date_format($r['end_date']);
			
			//goal_progress
			if($r['goal_progress'] <= 20) {
				$progress_class = 'bg-danger';
			} else if($r['goal_progress'] > 20 && $r['goal_progress'] <= 50){
				$progress_class = 'bg-warning';
			} else if($r['goal_progress'] > 50 && $r['goal_progress'] <= 75){
				$progress_class = 'bg-info';
			} else {
				$progress_class = 'bg-success';
			}			
			$pbar = '<div class="progress" style="height: 10px;"><div class="progress-bar '.$progress_class.' progress-bar-striped" role="progressbar" style="width: '.$r['goal_progress'].'%;" aria-valuenow="'.$r['goal_progress'].'" aria-valuemin="0" aria-valuemax="100">'.$r['goal_progress'].'%</div></div>';
			$rating_val = $r['goal_rating'];
			$total_stars = '<span class="overall-stars">';
			for ( $i = 1; $i <= 5; $i++ ) {
				if ( round( $rating_val - .49 ) >= $i ) {
					$total_stars .= "<i class='fa fa-star'></i>"; //fas fa-star for v5
				} elseif ( round( $rating_val + .49 ) >= $i ) {
					$total_stars .= "<i class='fas fa-star-half-alt'></i>"; //fas fa-star-half-alt for v5
				} else {
					$total_stars .= "<i class='far fa-star'></i>"; //far fa-star for v5
				}
			}
			$total_stars .= '</span> '.$rating_val;
			$combhr = $edit.$delete;
			
			$subject_col = '
			'.$r['subject'].'
			<div class="overlay-edit">
				'.$combhr.'
			</div>';
			
			$data[] = array(
				$subject_col,
				$start_date,
				$end_date,
				$total_stars,
				$pbar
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
	public function add_tracking() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'subject' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'target_achiement' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'start_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' =>lang('Main.xin_error_field_text')
					]
				],
				'end_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "tracking_type" => $validation->getError('tracking_type'),
					"subject" => $validation->getError('subject'),
					"target_achiement" => $validation->getError('target_achiement'),
					"start_date" => $validation->getError('start_date'),
					"end_date" => $validation->getError('end_date'),
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$tracking_type = $this->request->getPost('tracking_type',FILTER_SANITIZE_STRING);
				$subject = $this->request->getPost('subject',FILTER_SANITIZE_STRING);
				$target_achiement = $this->request->getPost('target_achiement',FILTER_SANITIZE_STRING);
				$start_date = $this->request->getPost('start_date',FILTER_SANITIZE_STRING);
				$end_date = $this->request->getPost('end_date',FILTER_SANITIZE_STRING);
				$description = $this->request->getPost('description',FILTER_SANITIZE_STRING);

				// ── field baru (Tahap 2) ──
				$perspective = $this->request->getPost('perspective', FILTER_SANITIZE_STRING);
				$level = $this->request->getPost('level', FILTER_SANITIZE_STRING) ?: 'individu';
				$direction = $this->request->getPost('direction', FILTER_SANITIZE_STRING) ?: 'high';
				$calculation_method = $this->request->getPost('calculation_method', FILTER_SANITIZE_STRING) ?: 'average';
				$unit = $this->request->getPost('unit', FILTER_SANITIZE_STRING);

				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'tracking_type_id' => $tracking_type,
					'start_date'  => $start_date,
					'end_date'  => $end_date,
					'subject'  => $subject,
					'target_achiement'  => $target_achiement,
					'description'  => $description,
					'goal_progress'  => '',
					'goal_status'  => 0,
					'goal_rating'  => 0,
					'created_at' => date('d-m-Y h:i:s'),
					'perspective' => $perspective ?: null,
					'level' => $level,
					'direction' => $direction,
					'calculation_method' => $calculation_method,
					'unit' => $unit ?: null,
				];
				$TrackgoalsModel = new TrackgoalsModel();
				$result = $TrackgoalsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_goal_added_msg');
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
	public function update_goal_tracking() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'subject' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'target_achiement' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'start_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'end_date' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "tracking_type" => $validation->getError('tracking_type'),
					"subject" => $validation->getError('subject'),
					"target_achiement" => $validation->getError('target_achiement'),
					"start_date" => $validation->getError('start_date'),
					"end_date" => $validation->getError('end_date'),
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$tracking_type = $this->request->getPost('tracking_type',FILTER_SANITIZE_STRING);
				$subject = $this->request->getPost('subject',FILTER_SANITIZE_STRING);
				$target_achiement = $this->request->getPost('target_achiement',FILTER_SANITIZE_STRING);
				$start_date = $this->request->getPost('start_date',FILTER_SANITIZE_STRING);
				$end_date = $this->request->getPost('end_date',FILTER_SANITIZE_STRING);
				$description = $this->request->getPost('description',FILTER_SANITIZE_STRING);
				$status = $this->request->getPost('status',FILTER_SANITIZE_STRING);
				$progres_val = $this->request->getPost('progres_val',FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));

				// ── field baru (Tahap 2) ──
				$perspective = $this->request->getPost('perspective', FILTER_SANITIZE_STRING);
				$level = $this->request->getPost('level', FILTER_SANITIZE_STRING) ?: 'individu';
				$direction = $this->request->getPost('direction', FILTER_SANITIZE_STRING) ?: 'high';
				$calculation_method = $this->request->getPost('calculation_method', FILTER_SANITIZE_STRING) ?: 'average';
				$unit = $this->request->getPost('unit', FILTER_SANITIZE_STRING);

				$data = [
					'tracking_type_id' => $tracking_type,
					'start_date'  => $start_date,
					'end_date'  => $end_date,
					'subject'  => $subject,
					'target_achiement'  => $target_achiement,
					'description'  => $description,
					'goal_progress'  => $progres_val,
					'goal_status'  => $status,
					'perspective' => $perspective ?: null,
					'level' => $level,
					'direction' => $direction,
					'calculation_method' => $calculation_method,
					'unit' => $unit ?: null,
				];
				$TrackgoalsModel = new TrackgoalsModel();
				$result = $TrackgoalsModel->update($id,$data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_goal_updated_msg');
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
	public function update_rating() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'goal_rating' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "goal_rating" => $validation->getError('goal_rating'),
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$goal_rating = $this->request->getPost('goal_rating',FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
				$data = [
					'goal_rating' => $goal_rating,
				];
				$TrackgoalsModel = new TrackgoalsModel();
				$result = $TrackgoalsModel->update($id,$data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_goal_rating_updated_msg');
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
	// |||add work for goal|||
	public function add_work() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			
			$goal_work = $this->request->getPost('goal_work',FILTER_SANITIZE_STRING);	
			//$goal_work = implode(',',$this->request->getPost('goal_work'));
			$goal_work = serialize($goal_work);
			$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));	
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			
			$data = [
				'goal_work' => $goal_work,
			];
			$TrackgoalsModel = new TrackgoalsModel();
			$result = $TrackgoalsModel->update($id,$data);	
			$Return['csrf_hash'] = csrf_hash();	
			if ($result == TRUE) {
				$Return['result'] = lang('Main.xin_add_work_updated');
			} else {
				$Return['error'] = lang('Main.xin_error_msg').$goal_work;
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// delete record
	public function delete_goal() {
		
		if($this->request->getPost('type')=='delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token',FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$TrackgoalsModel = new TrackgoalsModel();
			$result = $TrackgoalsModel->where('tracking_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_goal_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}

	// ── Tahap 3: Team KPI — rollup pencapaian goal individu per departemen/tim ──
	public function team_kpi() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){
			return redirect()->to(site_url('erp/login'));
		}
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$xin_system = $SystemModel->where('setting_id', 1)->first();

		$comp_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		$year = (int) date('Y');

		$db = \Config\Database::connect();

		// Semua assignment goal_owner untuk goal level individu company ini,
		// join ke department staff pemiliknya
		$rows = $db->table('ci_goal_owner go')
			->select('go.tracking_id, go.owner_id, tg.subject, tg.direction, tg.calculation_method, tg.level, u.first_name, u.last_name, d.department_name, d.department_head')
			->join('ci_track_goals tg', 'tg.tracking_id = go.tracking_id')
			->join('ci_erp_users_details ud', 'ud.user_id = go.owner_id', 'left')
			->join('ci_departments d', 'd.department_id = ud.department_id', 'left')
			->join('ci_erp_users u', 'u.user_id = go.owner_id', 'left')
			->where('tg.company_id', $comp_id)
			->get()->getResultArray();

		$GoalMonthlyModel = new \App\Models\GoalMonthlyModel();
		$teams = [];

		foreach ($rows as $r) {
			$ach = $this->calc_year_achievement($r['tracking_id'], $r['owner_id'], $year, $r['direction'], $r['calculation_method']);

			$team_name = $r['department_name'] ?: 'Belum Ada Tim';
			if (!isset($teams[$team_name])) {
				$teams[$team_name] = ['members' => [], 'total_progress' => 0, 'count' => 0];
			}
			$owner_name = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: '--';
			$role = ($r['department_head'] == $r['owner_id']) ? 'Leader' : 'Member';

			if (!isset($teams[$team_name]['members'][$r['owner_id']])) {
				$teams[$team_name]['members'][$r['owner_id']] = [
					'name' => $owner_name,
					'role' => $role,
					'total_kpi' => 0,
					'progress_sum' => 0,
					'goals' => []
				];
			}
			
			// Hitung total target & actual setahun untuk KPI ini (hanya untuk tampilan)
			$monthly = $GoalMonthlyModel->where('tracking_id', $r['tracking_id'])->where('owner_id', $r['owner_id'])->where('year', $year)->findAll();
			$sum_target = 0; $sum_actual = 0;
			foreach($monthly as $m) {
				$sum_target += (float)$m['target_value'];
				$sum_actual += (float)$m['actual_value'];
			}

			$teams[$team_name]['members'][$r['owner_id']]['total_kpi']++;
			$teams[$team_name]['members'][$r['owner_id']]['progress_sum'] += $ach;
			$teams[$team_name]['members'][$r['owner_id']]['goals'][] = [
				'subject' => $r['subject'],
				'kpi' => $r['subject'], // If you have a separate KPI name field, use it. Usually subject = KPI.
				'target' => $sum_target,
				'actual' => $sum_actual,
				'achievement' => $ach,
				'level' => $r['level'] ?? 'Individu'
			];

			$teams[$team_name]['total_progress'] += $ach;
			$teams[$team_name]['count']++;
		}

		$data['title'] = 'Team KPI | ' . $xin_system['application_name'];
		$data['path_url'] = 'team_kpi';
		$data['teams'] = $teams;

		$data['subview'] = view('erp/talent/team_kpi', $data);
		return view('erp/layout/layout_main', $data);
	}

	// ── Hitung Achievement setahun untuk 1 kombinasi goal+owner ──
	private function calc_year_achievement($tracking_id, $owner_id, $year, $direction, $calculation_method) {
		$GoalMonthlyModel = new \App\Models\GoalMonthlyModel();
		$monthly = $GoalMonthlyModel->where('tracking_id', $tracking_id)->where('owner_id', $owner_id)->where('year', $year)->findAll();

		$achievements = [];
		$sum_target = 0; $sum_actual = 0;

		foreach ($monthly as $m) {
			if ($m['target_value'] === null || (float) $m['target_value'] == 0 || $m['actual_value'] === null) continue;
			$target = (float) $m['target_value'];
			$actual = (float) $m['actual_value'];

			if ($direction === 'low') {
				$ach = ($target / $actual) * 100;
			} elseif ($direction === 'same') {
				$ach = max(0, 100 - (abs($actual - $target) / $target * 100));
			} else { 
				$ach = ($actual / $target) * 100;
			}
			$achievements[] = $ach;
			$sum_target += $target;
			$sum_actual += $actual;
		}

		if (empty($achievements)) return 0;

		if ($calculation_method === 'accumulation' && $sum_target != 0) {
			return round($direction === 'low' ? ($sum_target / $sum_actual * 100) : ($sum_actual / $sum_target * 100), 2);
		}
		return round(array_sum($achievements) / count($achievements), 2);
	}

	public function get_all_goals_json() {
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){
			return $this->response->setJSON(['status' => 'error', 'message' => 'Not logged in']);
		}
		$UsersModel = new UsersModel();
		$TrackgoalsModel = new \App\Models\TrackgoalsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		
		if($user_info['user_type'] == 'company'){
			$all_goals_list = $TrackgoalsModel->where('company_id',$usession['sup_user_id'])->orderBy('subject','ASC')->findAll();
		} else {
			$all_goals_list = $TrackgoalsModel->where('company_id',$user_info['company_id'])->orderBy('subject','ASC')->findAll();
		}
		
		return $this->response->setJSON([
			'status' => 'ok',
			'goals' => $all_goals_list
		]);
	}

	// ── Tahap 7: My KPI — sekarang per Owner (1 goal bisa banyak owner) ──
	public function my_kpi() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){
			return redirect()->to(site_url('erp/login'));
		}
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$GoalMonthlyModel = new \App\Models\GoalMonthlyModel();
		$GoalOwnerModel = new \App\Models\GoalOwnerModel();
		$TrackgoalsModel = new TrackgoalsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$xin_system = $SystemModel->where('setting_id', 1)->first();

		$my_id = $usession['sup_user_id'];
		$year  = (int) ($this->request->getGet('year') ?: date('Y'));

		$assignments = $GoalOwnerModel->where('owner_id', $my_id)->findAll();
		$bulan_label = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

		$goals = [];
		foreach ($assignments as $asg) {
			$g = $TrackgoalsModel->find($asg['tracking_id']);
			if (!$g) continue;
			$g['frequency'] = $asg['frequency'];
			$g['owner_id'] = $my_id;

			$monthly = $GoalMonthlyModel->where('tracking_id', $g['tracking_id'])->where('owner_id', $my_id)->where('year', $year)->findAll();
			$by_month = [];
			foreach ($monthly as $m) { $by_month[(int) $m['month']] = $m; }

			$g['months'] = [];
			$achievements = [];
			$sum_target = 0; $sum_actual = 0;

			for ($i = 1; $i <= 12; $i++) {
				$row = $by_month[$i] ?? null;
				$target = $row['target_value'] ?? null;
				$actual = $row['actual_value'] ?? null;

				$ach = null;
				if ($target !== null && (float) $target != 0 && $actual !== null) {
					if ($g['direction'] === 'low') {
						$ach = ((float) $target / (float) $actual) * 100;
					} elseif ($g['direction'] === 'same') {
						$ach = max(0, 100 - (abs((float) $actual - (float) $target) / (float) $target * 100));
					} else {
						$ach = ((float) $actual / (float) $target) * 100;
					}
					$achievements[] = $ach;
					$sum_target += (float) $target;
					$sum_actual += (float) $actual;
				}

				$g['months'][$i] = [
					'label'  => $bulan_label[$i-1],
					'target' => $target,
					'actual' => $actual,
					'achievement' => $ach !== null ? round($ach, 2) : null,
				];
			}

			if ($g['calculation_method'] === 'accumulation' && $sum_target != 0) {
				$g['total_achievement'] = round(
					$g['direction'] === 'low' ? ($sum_target / $sum_actual * 100) : ($sum_actual / $sum_target * 100),
					2
				);
			} elseif (!empty($achievements)) {
				$g['total_achievement'] = round(array_sum($achievements) / count($achievements), 2);
			} else {
				$g['total_achievement'] = 0;
			}

			$goals[] = $g;
		}

		$data['title'] = 'My KPI | ' . $xin_system['application_name'];
		$data['path_url'] = 'my_kpi';
		$data['goals'] = $goals;
		$data['year'] = $year;

		$data['subview'] = view('erp/talent/my_kpi', $data);
		return view('erp/layout/layout_main', $data);
	}

	public function save_monthly_actual() {
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){
			return $this->response->setStatusCode(401)->setJSON(['status'=>'error','message'=>'Session habis.']);
		}

		$GoalMonthlyModel = new \App\Models\GoalMonthlyModel();

		$tracking_id = (int) $this->request->getPost('tracking_id');
		$owner_id    = $usession['sup_user_id'];
		$year        = (int) $this->request->getPost('year');
		$month       = (int) $this->request->getPost('month');
		$actual      = $this->request->getPost('actual_value');
		$target      = $this->request->getPost('target_value');

		$exist = $GoalMonthlyModel->where('tracking_id', $tracking_id)
			->where('owner_id', $owner_id)
			->where('year', $year)->where('month', $month)->first();

		$payload = [
			'tracking_id'  => $tracking_id,
			'owner_id'     => $owner_id,
			'year'         => $year,
			'month'        => $month,
			'actual_value' => is_numeric($actual) ? $actual : null,
			'target_value' => is_numeric($target) ? $target : null,
		];

		if ($exist) {
			$GoalMonthlyModel->update($exist['id'], [
				'actual_value' => is_numeric($actual) ? $actual : null
			]);
		} else {
			$GoalMonthlyModel->insert($payload);
		}

		return $this->response->setJSON(['status'=>'ok','message'=>'Progress bulan ini tersimpan.']);
	}

	// ── Tahap 7: Assign Owner ke Goal (multi-owner, target 12 bulan, frequency sendiri) ──
	public function assign_owner() {
		$session = \Config\Services::session();
		if(!$session->has('sup_username')){
			return $this->response->setStatusCode(401)->setJSON(['status'=>'error','message'=>'Session habis.']);
		}

		$GoalOwnerModel = new \App\Models\GoalOwnerModel();
		$GoalMonthlyModel = new \App\Models\GoalMonthlyModel();

		$tracking_id = (int) $this->request->getPost('tracking_id');
		$owner_id    = (int) $this->request->getPost('owner_id');
		$frequency   = $this->request->getPost('frequency') ?: 'monthly';
		$year        = (int) $this->request->getPost('year');
		$targets     = $this->request->getPost('targets'); // array 1..12
		$daily_targets = $this->request->getPost('daily_targets');

		if (!$tracking_id || !$owner_id) {
			return $this->response->setJSON(['status'=>'error','message'=>'Goal dan Owner wajib dipilih.']);
		}

		$exist_owner = $GoalOwnerModel->where('tracking_id', $tracking_id)->where('owner_id', $owner_id)->first();
		if ($exist_owner) {
			$GoalOwnerModel->update($exist_owner['id'], ['frequency' => $frequency]);
		} else {
			$GoalOwnerModel->insert(['tracking_id' => $tracking_id, 'owner_id' => $owner_id, 'frequency' => $frequency]);
		}
		
		$GoalDailyActualModel = new \App\Models\GoalDailyActualModel();

		if ($frequency === 'daily' && is_array($daily_targets)) {
			foreach ($daily_targets as $m => $days) {
				$month_sum = 0;
				foreach ($days as $d => $target_val) {
					if ($target_val === '') continue;
					$actual_date = sprintf('%04d-%02d-%02d', $year, $m, $d);
					
					$exist_daily = $GoalDailyActualModel->where('tracking_id', $tracking_id)
						->where('owner_id', $owner_id)->where('actual_date', $actual_date)->first();
						
					if ($exist_daily) {
						$GoalDailyActualModel->update($exist_daily['id'], ['target_value' => $target_val]);
					} else {
						$GoalDailyActualModel->insert([
							'tracking_id' => $tracking_id,
							'owner_id' => $owner_id,
							'actual_date' => $actual_date,
							'target_value' => $target_val
						]);
					}
					$month_sum += (float) $target_val;
				}
				
				if ($month_sum > 0) {
					$exist_monthly = $GoalMonthlyModel->where('tracking_id', $tracking_id)
						->where('owner_id', $owner_id)->where('year', $year)->where('month', $m)->first();
					if ($exist_monthly) {
						$GoalMonthlyModel->update($exist_monthly['id'], ['target_value' => $month_sum]);
					} else {
						$GoalMonthlyModel->insert(['tracking_id' => $tracking_id, 'owner_id' => $owner_id, 'year' => $year, 'month' => $m, 'target_value' => $month_sum]);
					}
				}
			}
		} elseif (is_array($targets)) {
			for ($m = 1; $m <= 12; $m++) {
				if (!isset($targets[$m]) || $targets[$m] === '') continue;
				$exist = $GoalMonthlyModel->where('tracking_id', $tracking_id)
					->where('owner_id', $owner_id)->where('year', $year)->where('month', $m)->first();
				$payload = ['tracking_id' => $tracking_id, 'owner_id' => $owner_id, 'year' => $year, 'month' => $m, 'target_value' => $targets[$m]];
				if ($exist) {
					$GoalMonthlyModel->update($exist['id'], $payload);
				} else {
					$GoalMonthlyModel->insert($payload);
				}
			}
		}

		return $this->response->setJSON(['status'=>'ok','message'=>'Owner & target berhasil disimpan.']);
	}

	public function get_owners_for_goal() {
		$session = \Config\Services::session();
		if(!$session->has('sup_username')){
			return $this->response->setStatusCode(401)->setJSON(['status'=>'error']);
		}
		$GoalOwnerModel = new \App\Models\GoalOwnerModel();
		$UsersModel = new UsersModel();

		$tracking_id = (int) $this->request->getGet('tracking_id');
		$rows = $GoalOwnerModel->where('tracking_id', $tracking_id)->findAll();

		foreach ($rows as &$r) {
			$u = $UsersModel->find($r['owner_id']);
			$r['owner_name'] = $u ? trim($u['first_name'] . ' ' . $u['last_name']) : '--';
		}
		unset($r);

		return $this->response->setJSON(['status'=>'ok','owners'=>$rows]);
	}

	public function delete_owner($id) {
		$session = \Config\Services::session();
		if(!$session->has('sup_username')){
			return redirect()->to(site_url('erp/login'));
		}
		$GoalOwnerModel = new \App\Models\GoalOwnerModel();
		$row = $GoalOwnerModel->find((int) $id);
		if ($row) {
			$GoalOwnerModel->delete((int) $id);
			// bersihin juga data actual bulanan/harian punya owner ini di goal ini
			$db = \Config\Database::connect();
			$db->table('ci_goal_monthly_actual')->where('tracking_id', $row['tracking_id'])->where('owner_id', $row['owner_id'])->delete();
			$db->table('ci_goal_daily_actual')->where('tracking_id', $row['tracking_id'])->where('owner_id', $row['owner_id'])->delete();
		}
		return redirect()->to(site_url('erp/track-goals'));
	}

	public function get_user_shift_days() {
		$user_id = (int) $this->request->getGet('user_id');
		if (!$user_id) return $this->response->setJSON(['status'=>'error']);
		
		$StaffdetailsModel = new \App\Models\StaffdetailsModel();
		$ShiftModel = new \App\Models\ShiftModel();
		
		$details = $StaffdetailsModel->where('user_id', $user_id)->first();
		$shift_id = $details ? $details['office_shift_id'] : 0;
		$shift = $ShiftModel->find($shift_id);
		
		$off_days = [];
		if (!$shift) {
			$off_days = [0]; // Sunday only
		} else {
			if (empty($shift['sunday_in_time'])) $off_days[] = 0;
			if (empty($shift['monday_in_time'])) $off_days[] = 1;
			if (empty($shift['tuesday_in_time'])) $off_days[] = 2;
			if (empty($shift['wednesday_in_time'])) $off_days[] = 3;
			if (empty($shift['thursday_in_time'])) $off_days[] = 4;
			if (empty($shift['friday_in_time'])) $off_days[] = 5;
			// if (empty($shift['saturday_in_time'])) $off_days[] = 6;
		}
		
		return $this->response->setJSON(['status'=>'ok', 'off_days'=>$off_days]);
	}

	// ── Tahap 7: Input Actual Harian (Bulk per bulan) ──
	public function get_daily_actuals_by_month() {
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){
			return $this->response->setStatusCode(401)->setJSON(['status'=>'error']);
		}
		
		$tracking_id = (int) $this->request->getGet('tracking_id');
		$month       = (int) $this->request->getGet('month');
		$year        = (int) $this->request->getGet('year');
		$owner_id    = $usession['sup_user_id'];
		
		$TrackgoalsModel = new \App\Models\TrackgoalsModel();
		$goal = $TrackgoalsModel->find($tracking_id);
		if (!$goal) return $this->response->setJSON(['status'=>'error','message'=>'Goal tidak ditemukan.']);
		
		$GoalDailyActualModel = new \App\Models\GoalDailyActualModel();
		$monthStr = sprintf('%02d', $month);
		$dailies = $GoalDailyActualModel->where('tracking_id', $tracking_id)
			->where('owner_id', $owner_id)
			->like('actual_date', "$year-$monthStr-", 'after')
			->findAll();
			
		$days_data = [];
		foreach ($dailies as $d) {
			$day = (int) date('d', strtotime($d['actual_date']));
			$days_data[$day] = [
				'target' => $d['target_value'] !== null ? (float)$d['target_value'] : null,
				'actual' => $d['actual_value'] !== null ? (float)$d['actual_value'] : null,
			];
		}
		
		// Fetch dynamic off days for the user
		$StaffdetailsModel = new \App\Models\StaffdetailsModel();
		$ShiftModel = new \App\Models\ShiftModel();
		$details = $StaffdetailsModel->where('user_id', $owner_id)->first();
		$office_shift_id = $details ? $details['office_shift_id'] : 0;
		$shift = $ShiftModel->find($office_shift_id);
		$off_days = [];
		if (!$shift) {
			$off_days = [0]; // Sunday only
		} else {
			if (empty($shift['sunday_in_time'])) $off_days[] = 0;
			if (empty($shift['monday_in_time'])) $off_days[] = 1;
			if (empty($shift['tuesday_in_time'])) $off_days[] = 2;
			if (empty($shift['wednesday_in_time'])) $off_days[] = 3;
			if (empty($shift['thursday_in_time'])) $off_days[] = 4;
			if (empty($shift['friday_in_time'])) $off_days[] = 5;
			// if (empty($shift['saturday_in_time'])) $off_days[] = 6;
		}

		return $this->response->setJSON([
			'status' => 'ok',
			'start_date' => $goal['start_date'],
			'end_date' => $goal['end_date'],
			'days' => $days_data,
			'off_days' => $off_days
		]);
	}

	public function save_daily_actuals_bulk() {
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){
			return $this->response->setStatusCode(401)->setJSON(['status'=>'error','message'=>'Session habis.']);
		}

		$GoalDailyActualModel = new \App\Models\GoalDailyActualModel();
		$GoalMonthlyModel = new \App\Models\GoalMonthlyModel();

		$tracking_id = (int) $this->request->getPost('tracking_id');
		$month       = (int) $this->request->getPost('month');
		$year        = (int) $this->request->getPost('year');
		$actuals     = $this->request->getPost('actuals'); // array [day] => value
		$owner_id    = $usession['sup_user_id'];

		if (!$tracking_id || !$month || !$year || !is_array($actuals)) {
			return $this->response->setJSON(['status'=>'error','message'=>'Data tidak lengkap.']);
		}

		$total_actual = 0;
		
		foreach ($actuals as $d => $val) {
			if ($val === '') {
				$val = null; // biarkan kosong
			}
			$actual_date = sprintf('%04d-%02d-%02d', $year, $month, $d);
			
			$exist = $GoalDailyActualModel->where('tracking_id', $tracking_id)
				->where('owner_id', $owner_id)->where('actual_date', $actual_date)->first();

			if ($exist) {
				// Cuma update actual_value, JANGAN sentuh target_value
				$GoalDailyActualModel->update($exist['id'], ['actual_value' => $val]);
			} else {
				$GoalDailyActualModel->insert([
					'tracking_id' => $tracking_id,
					'owner_id' => $owner_id,
					'actual_date' => $actual_date,
					'actual_value' => $val,
					'target_value' => null
				]);
			}
		}

		// Hitung ulang total aktual bulan ini
		$monthStr = sprintf('%02d', $month);
		$all_daily = $GoalDailyActualModel->where('tracking_id', $tracking_id)
			->where('owner_id', $owner_id)
			->like('actual_date', "$year-$monthStr-", 'after')
			->findAll();
			
		foreach($all_daily as $d) {
			if ($d['actual_value'] !== null) {
				$total_actual += (float)$d['actual_value'];
			}
		}

		// Update ke tabel monthly (hanya actual)
		$exist_monthly = $GoalMonthlyModel->where('tracking_id', $tracking_id)
			->where('owner_id', $owner_id)->where('month', $month)->where('year', $year)->first();
			
		if ($exist_monthly) {
			$GoalMonthlyModel->update($exist_monthly['id'], ['actual_value' => $total_actual]);
		} else {
			$GoalMonthlyModel->insert([
				'tracking_id' => $tracking_id,
				'owner_id' => $owner_id,
				'month' => $month,
				'year' => $year,
				'actual_value' => $total_actual
			]);
		}

		// Do recalculation for bonus (disabled due to private method and signature mismatch)
		// $BonusController = new \App\Controllers\Erp\Bonus();
		// $BonusController->do_recalc($owner_id, $year, $month);

		return $this->response->setJSON(['status'=>'ok','message'=>'Data harian berhasil disimpan.']);
	}

	// ── KPI Template Library ──
	public function kpi_template_functions() {
		$session = \Config\Services::session();
		if(!$session->has('sup_username')){
			return $this->response->setStatusCode(401)->setJSON(['status'=>'error']);
		}
		$KpiTemplateModel = new \App\Models\KpiTemplateModel();
		$db = \Config\Database::connect();
		$rows = $db->table('ci_kpi_template')->select('function_name')->distinct()->orderBy('function_name','ASC')->get()->getResultArray();
		return $this->response->setJSON(['status'=>'ok','functions'=>array_column($rows,'function_name')]);
	}

	public function kpi_template_list() {
		$session = \Config\Services::session();
		if(!$session->has('sup_username')){
			return $this->response->setStatusCode(401)->setJSON(['status'=>'error']);
		}
		$KpiTemplateModel = new \App\Models\KpiTemplateModel();
		$function_name = $this->request->getGet('function_name');
		$list = $KpiTemplateModel->where('function_name', $function_name)->orderBy('kpi_name','ASC')->findAll();
		return $this->response->setJSON(['status'=>'ok','list'=>$list]);
	}
}
