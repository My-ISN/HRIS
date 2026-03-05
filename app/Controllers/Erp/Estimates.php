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

use App\Models\EventsModel;
use App\Models\DesignationModel;
use App\Controllers\BaseController;

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\ConstantsModel;
use App\Models\UsersModel;
use App\Models\ProjectsModel;
use App\Models\EstimatesModel;
use App\Models\InvoicesModel;
use App\Models\InvoiceitemsModel;
use App\Models\EstimatesitemsModel;
use App\Models\UsersDetailsModel;

class Estimates extends BaseController
{

	/**
	 * Normalisasi format tanggal ke Y-m-d
	 * Handle: d-m-Y (04-03-2026), d/m/Y, Y-m-d
	 */
	private function normalizeDate(string $date): string
	{
		if (empty($date)) return $date;
		$parsed = date_create_from_format('d-m-Y', $date)
			?? date_create_from_format('d/m/Y', $date)
			?? date_create_from_format('Y-m-d', $date);
		return $parsed ? $parsed->format('Y-m-d') : $date;
	}

public function project_estimates()
    {
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $EstimatesModel = new EstimatesModel();
        
        // We don't need to load all these models if we use the builder efficiently
        $DesignationModel = new \App\Models\DesignationModel(); 

        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');

        // Check Login
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'company') ? $usession['sup_user_id'] : $user_info['company_id'];

        // 1. Fetch Common Data (Lightweight)
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data['designations'] = $DesignationModel->where('company_id', $company_id)->orderBy('designation_name', 'ASC')->findAll();
        
        // Get Filters
        $designation_id = $request->getGet('designation_id');
        $search = $request->getGet("search");

		
				// $role_resources_ids = explode(',', $UsersModel->where('user_id', $usession['sup_user_id'])->first()['user_role_id'] ?? '');
		// $company_id = $user_info['user_type'] == 'company' ? $usession['sup_user_id'] : $user_info['company_id'];
		// $search = $request->getGet("search");

		// $builder = $EstimatesModel
		// 	->select('ci_estimates.*')
		// 	->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
		// 	->where('ci_estimates.company_id', $company_id);

		// // Pencarian
		// if (!empty($search)) {
		// 	$builder->groupStart()
		// 		->like('ci_estimates.estimate_date', $search)
		// 		->orLike('ci_estimates_items.item_name', $search)
		// 		->groupEnd();
		// }

		// // Filter berdasarkan role
		// if ($user_info['user_type'] == 'staff') {
		// 	if (!in_array('estimate8', staff_role_resource())) {
		// 		$builder->where('ci_estimates.client_id', $user_info['user_id']);
		// 	} else {
		// 		// estimate8: bisa lihat 1 departemen
		// 		$user_detail = $UsersDetailsModel->where('user_id', $usession['sup_user_id'])->first();
		// 		$department_id = $user_detail['department_id'] ?? null;

		// 		if ($department_id) {
		// 			$dept_users = $UsersDetailsModel->where('department_id', $department_id)->findAll();
		// 			$dept_user_ids = array_column($dept_users, 'user_id');
		// 			$builder->whereIn('ci_estimates.client_id', $dept_user_ids);
		// 		} else {
		// 			// jika tidak punya departemen
		// 			$builder->where('ci_estimates.client_id', $user_info['user_id']);
		// 		}
		// 	}
		// }

		// // Pagination aktif
		// $estimates = $builder->groupBy('ci_estimates.estimate_id')->orderBy('ci_estimates.estimate_id', 'DESC')->paginate(9);
		// $pager = $EstimatesModel->pager;

        // 2. OPTIMIZED BUILDER
        // Select specific fields to reduce memory usage
        $builder = $EstimatesModel->select('
                ci_estimates.estimate_id,
                ci_estimates.estimate_number,
                ci_estimates.estimate_date,
                ci_estimates.client_id,
                ci_estimates.status,
                ci_estimates.created_at
            ')
            ->where('ci_estimates.company_id', $company_id);

        // 3. Apply Role Filter (Using CORRECTED table name)
        if (!empty($designation_id)) {
            // UPDATED: ci_staff_details -> ci_erp_users_details
            $builder->join('ci_erp_users_details', 'ci_erp_users_details.user_id = ci_estimates.client_id', 'inner');
            $builder->where('ci_erp_users_details.designation_id', $designation_id);
        }

        // 4. Apply Search (Optimized with EXISTS)
        if (!empty($search)) {
            $builder->groupStart()
                ->like('ci_estimates.estimate_date', $search)
                // Efficient subquery search
                ->orWhere("EXISTS (SELECT 1 FROM ci_estimates_items WHERE ci_estimates_items.estimate_id = ci_estimates.estimate_id AND ci_estimates_items.item_name LIKE '%" . $EstimatesModel->db->escapeLikeString($search) . "%')")
                ->groupEnd();
        }

        // 5. User Visibility Rules
        if ($user_info['user_type'] == 'staff') {
            $builder->where('ci_estimates.client_id', $user_info['user_id']);
        } 

        // 6. Pagination
        $data['get_invoices'] = $builder->orderBy('ci_estimates.estimate_date', 'DESC')
                                        ->orderBy('ci_estimates.estimate_id', 'DESC')
                                        ->paginate(12, 'default');
        $data['pager'] = $EstimatesModel->pager;

        // 7. Worklog Stats — hitung jumlah item (setiap item = 1 worklog)
        $db = \Config\Database::connect();

        $completed_worklogs = (int)($db->table('ci_estimates')
            ->select('COUNT(ci_estimates_items.estimate_item_id) as total_items')
            ->join('ci_estimates_items', 'ci_estimates_items.estimate_id = ci_estimates.estimate_id', 'left')
            ->where('ci_estimates.client_id', $user_info['user_id'])
            ->where('MONTH(ci_estimates.estimate_date)', date('m'))
            ->where('YEAR(ci_estimates.estimate_date)', date('Y'))
            ->get()->getRowArray()['total_items'] ?? 0);
        $target_query = $db->table('ci_erp_users_details')
                           ->select('worklog')
                           ->where('user_id', $user_info['user_id'])
                           ->get()
                           ->getRowArray();
                           
        $target_worklogs = $target_query['worklog'] ?? 0;

        // Pass Data
        $data['title'] = lang('Dashboard.xin_estimates') . ' | ' . $xin_system['application_name'];
        $data['xin_system'] = $xin_system;
        $data['user_info'] = $user_info;
        $data['completed_worklogs'] = $completed_worklogs;
        $data['target_worklogs'] = $target_worklogs;
        $data['selected_designation'] = $designation_id;
        $data['search'] = $search;

        $data['path_url'] = 'estimates';
        $data['breadcrumbs'] = lang('Dashboard.xin_estimates');
        $data['subview'] = view('erp/estimates/estimate_project_list', $data);

        return view('erp/layout/layout_main', $data);
    }

	//create_estimate
    public function create_estimate()
    {
        $session = \Config\Services::session();
        $SystemModel = new SystemModel();
        $UsersModel = new UsersModel();
        $EventsModel = new \App\Models\EventsModel(); // Load Events
        $StaffdetailsModel = new \App\Models\StaffdetailsModel(); // Load Staff Details

        $usession = $session->get('sup_username');
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

        // 1. Check Login & Permissions
        if (!$session->has('sup_username')) {
            $session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }
        if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
            $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        if ($user_info['user_type'] != 'company') {
            if (!in_array('estimate3', staff_role_resource())) {
                $session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }

        // 2. Fetch Job Desks based on Role
        $job_desks = [];
        
        if ($user_info['user_type'] == 'company') {
            // Company sees ALL Job Desks
            $job_desks = $EventsModel->where('company_id', $usession['sup_user_id'])->findAll();
        } else {
            // Staff sees Job Desks for their Designation ONLY
            $staff_details = $StaffdetailsModel->where('user_id', $usession['sup_user_id'])->first();
            if ($staff_details) {
                $designation_id = $staff_details['designation_id'];
                $job_desks = $EventsModel->where('designation_id', $designation_id)->findAll();
            }
        }
        
        $data['job_desks'] = $job_desks; // Pass to View
        // ------------------------------------------------

        $data['title'] = lang('Main.xin_create_new_estimate') . ' | ' . $xin_system['application_name'];
        $data['path_url'] = 'create_estimates';
        $data['breadcrumbs'] = lang('Main.xin_create_new_estimate');

        $data['subview'] = view('erp/estimates/create_estimate', $data);
        return view('erp/layout/layout_main', $data); 
    }
	//estimate_details
	public function estimate_details()
	{
		$session = \Config\Services::session();
		$SystemModel = new SystemModel();
		$UsersModel = new UsersModel();
		//$SuperroleModel = new SuperroleModel();
		$usession = $session->get('sup_username');
		$EstimatesModel = new EstimatesModel();
		$request = \Config\Services::request();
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
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff' && $user_info['user_type'] != 'customer') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'customer') {
			if (!in_array('estimate2', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Main.xin_view_estimate') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'estimate_details';
		$data['breadcrumbs'] = lang('Main.xin_view_estimate');

		$data['subview'] = view('erp/estimates/estimate_details', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	//edit_estimate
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
    }
	//view_project_estimate
	public function view_project_estimate()
	{
		$session = \Config\Services::session();
		$SystemModel = new SystemModel();
		$UsersModel = new UsersModel();
		//$SuperroleModel = new SuperroleModel();
		$usession = $session->get('sup_username');
		$EstimatesModel = new EstimatesModel();
		$request = \Config\Services::request();
		$ifield_id = udecode($request->uri->getSegment(3));
		$isegment_val = $EstimatesModel->where('estimate_id', $ifield_id)->first();
		if (!$isegment_val) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Main.xin_print_estimate') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'invoice_details';
		$data['breadcrumbs'] = lang('Main.xin_print_estimate');

		$data['subview'] = view('erp/estimates/view_project_estimate', $data);
		return view('erp/layout/pre_layout_main', $data); //page load
	}
	// |||add record|||
	//-------------------------------------------------------------------------------------------------------------------------------
	public function fixEstimateClient($estimateId, $newClientId)
	{
		$EstimatesModel = new \App\Models\EstimatesModel();

		// Update baris estimate tertentu
		$data = [
			'client_id' => $newClientId
		];
		$EstimatesModel->update($estimateId, $data);

		// Cek apakah update berhasil
		if ($EstimatesModel->db->affectedRows() > 0) {
			echo "Berhasil memperbarui client_id untuk estimate_id = $estimateId";
		} else {
			echo "Gagal atau tidak ada perubahan data.";
		}
	}

	//------------------------------------------------------------
	public function create_new_estimate()
	{
		$validation = \Config\Services::validation();
		$session    = \Config\Services::session();
		$request    = \Config\Services::request();
		$usession   = $session->get('sup_username');

		if ($this->request->getPost('type') === 'add_record') {
			$Return = [
				'result'    => '',
				'error'     => '',
				'csrf_hash' => csrf_hash()
			];


			// --- [1] ONE LOG PER DAY CHECK (START) ---
            $estimate_date = $this->normalizeDate($this->request->getPost('estimate_date', FILTER_SANITIZE_STRING));
            $client_id = $usession['sup_user_id']; 
            
            $EstimatesModel = new \App\Models\EstimatesModel();
            
            // Check if ANY estimate exists for this user on this date
            $existing_log = $EstimatesModel->where('client_id', $client_id)
                                           ->where('estimate_date', $estimate_date)
                                           ->countAllResults();

            if ($existing_log > 0) {
                $Return['error'] = "⚠️ You have already created a Work Log for " . $estimate_date . ". You can only create 1 per day.";
                $this->output($Return);
                exit;
            }
            // --- [1] ONE LOG PER DAY CHECK (END) ---

			// Validasi: estimate_number dan estimate_date harus ada
			$rules = [
				'estimate_number' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Main.xin_error_field_text')]
				],
				'estimate_date' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Main.xin_error_field_text')]
				]
			];

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"estimate_number" => $validation->getError('estimate_number'),
					"estimate_date"   => $validation->getError('estimate_date')
				];
				foreach ($ruleErrors as $err) {
					if ($err) {
						$Return['error'] = $err;
						$this->output($Return);
					}
				}
			} else {
				// Ambil data dari form
				$estimate_number = $this->request->getPost('estimate_number', FILTER_SANITIZE_STRING);
				$estimate_date   = $this->normalizeDate($this->request->getPost('estimate_date', FILTER_SANITIZE_STRING));

				// Validasi item (harus ada dan tidak kosong)
				$item_names = $this->request->getPost('item_name', FILTER_SANITIZE_STRING);
				if (!is_array($item_names) || empty($item_names)) {
					$Return['error'] = lang('Success.xin_item_field_field_error');
					$this->output($Return);
				}
				foreach ($item_names as $iname) {
					if (trim($iname) === '') {
						$Return['error'] = lang('Success.xin_item_field_field_error');
						$this->output($Return);
					}
				}

				// Ambil info user yang login
				$UsersModel = new \App\Models\UsersModel();
				$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

				// Tentukan company_id:
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}

				// Untuk semua tipe user, client_id diisi dengan user id yang login
				$client_id = $usession['sup_user_id'];

				// Susun data untuk disimpan ke tabel ci_estimates
				$data = [
					'estimate_number' => $estimate_number,
					'company_id'      => $company_id,
					'client_id'       => $client_id, // client_id diset otomatis dari user login
					'estimate_date'   => $estimate_date,
					'created_at'      => date('Y-m-d H:i:s')
				];

				$EstimatesModel = new \App\Models\EstimatesModel();
				$result = $EstimatesModel->insert($data);
				$estimate_id = $EstimatesModel->insertID();
				$Return['csrf_hash'] = csrf_hash();

				if ($result == true) {
					// Simpan masing-masing item
					$EstimatesitemsModel = new \App\Models\EstimatesitemsModel();
					foreach ($item_names as $iname) {
						$data2 = [
							'estimate_id' => $estimate_id,
							'item_name'   => $iname,
							'created_at'  => date('Y-m-d H:i:s')
						];
						$EstimatesitemsModel->insert($data2);
					}
					$Return['result'] = lang('Success.ci_estimate_created__msg');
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
		// Get Job Desks (Events) based on Designation
		public function get_job_desks() {
			$request = \Config\Services::request();
			$designation_id = $request->getPost('designation_id');
			
			$EventsModel = new EventsModel();
			
			// Fetch events linked to this designation
			$job_desks = $EventsModel->where('designation_id', $designation_id)->findAll();
			
			// Return simple list of titles
			$data = [];
			foreach($job_desks as $job) {
				$data[] = $job['event_title'];
			}
			
			return $this->response->setJSON($data);
		}
	

	// |||update record|||
	public function update_estimate()
	{
		$validation = \Config\Services::validation();
		$session    = \Config\Services::session();
		$request    = \Config\Services::request();
		$usession   = $session->get('sup_username');

		// Pastikan form mengirim tipe update_record
		if ($this->request->getPost('type') === 'add_record') {
			$Return = [
				'result'    => '',
				'error'     => '',
				'csrf_hash' => csrf_hash()
			];

			// Validasi field yang diperlukan
			$rules = [
				'estimate_number' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Main.xin_error_field_text')]
				],
				'estimate_date' => [
					'rules'  => 'required',
					'errors' => ['required' => lang('Main.xin_error_field_text')]
				]
			];

			if (!$this->validate($rules)) {
				$ruleErrors = [
					"estimate_number" => $validation->getError('estimate_number'),
					"estimate_date"   => $validation->getError('estimate_date')
				];
				foreach ($ruleErrors as $err) {
					if ($err) {
						$Return['error'] = $err;
						$this->output($Return);
					}
				}
			} else {
				// Ambil data dari form update
				$estimate_number = $this->request->getPost('estimate_number', FILTER_SANITIZE_STRING);
				$estimate_date   = $this->normalizeDate($this->request->getPost('estimate_date', FILTER_SANITIZE_STRING));
				$token           = $this->request->getPost('token', FILTER_SANITIZE_STRING);
				$estimate_id     = udecode($token);  // Pastikan fungsi udecode() tersedia

				// Update item yang sudah ada (jika ada)
				$existing_items = $this->request->getPost('item', FILTER_SANITIZE_STRING);
				if (is_array($existing_items)) {
					foreach ($existing_items as $eitem_id => $val) {
						$item_names = $this->request->getPost('eitem_name', FILTER_SANITIZE_STRING);
						$iname = $item_names[$eitem_id];
						if (trim($iname) === '') {
							$Return['error'] = lang('Success.xin_item_field_field_error');
							$this->output($Return);
						}
						$EstimatesitemsModel = new \App\Models\EstimatesitemsModel();
						$EstimatesitemsModel->update($eitem_id, ['item_name' => $iname]);
					}
				}

				// Validasi item baru (jika ada)
				$new_item_names = $this->request->getPost('item_name', FILTER_SANITIZE_STRING);
				if (is_array($new_item_names)) {
					foreach ($new_item_names as $iname) {
						if (trim($iname) === '') {
							$Return['error'] = lang('Success.xin_item_field_field_error');
							$this->output($Return);
						}
					}
				}

				// Ambil info user yang login untuk menentukan company_id dan client_id
				$UsersModel = new \App\Models\UsersModel();
				$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if ($user_info['user_type'] == 'staff') {
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				// Untuk update, client_id diisi dengan user id yang login (atau sesuai logika bisnis Anda)
				$client_id = $usession['sup_user_id'];

				// Susun data untuk update estimate
				$data = [
					'estimate_number' => $estimate_number,
					'company_id'      => $company_id,
					'client_id'       => $client_id,
					'estimate_date'   => $estimate_date
				];

				$EstimatesModel = new \App\Models\EstimatesModel();
				$result = $EstimatesModel->update($estimate_id, $data);

				if ($result) {
					// Simpan item baru jika ada
					if (is_array($new_item_names)) {
						foreach ($new_item_names as $iname) {
							$data3 = [
								'estimate_id' => $estimate_id,
								'item_name'   => $iname,
								'created_at'  => date('Y-m-d H:i:s')
							];
							$EstimatesitemsModel = new \App\Models\EstimatesitemsModel();
							$EstimatesitemsModel->insert($data3);
						}
					}
					$Return['result'] = lang('Success.ci_estimate_updated_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$Return['csrf_hash'] = csrf_hash();
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = 'mmmmmmmlkdjsafkljdfljfakdajdlfjlk' . $this->request->getPost('type');
			$this->output($Return);
			exit;
		}
	}

	///estimates_calendar
	public function estimates_calendar()
	{
		$SystemModel = new SystemModel();
		$UsersModel = new UsersModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if (!$session->has('sup_username')) {
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if ($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff') {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if ($user_info['user_type'] != 'company') {
			if (!in_array('invoice_calendar', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_quote_calendar') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'estimates';
		$data['breadcrumbs'] = lang('Dashboard.xin_quote_calendar');

		$data['subview'] = view('erp/estimates/calendar_estimates', $data);
		return view('erp/layout/layout_main', $data); //page load

	}
	public function client_invoice_calendar()
	{
		$SystemModel = new SystemModel();
		$UsersModel = new UsersModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_invoice_calendar') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'invoices';
		$data['breadcrumbs'] = lang('Dashboard.xin_invoice_calendar');

		$data['subview'] = view('erp/invoices/calendar_client_invoices', $data);
		return view('erp/layout/layout_main', $data); //page load

	}
	// delete record
	public function delete_estimate_items()
	{

		if ($this->request->getVar('record_id')) {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$record_id = udecode($this->request->getVar('record_id', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$EstimatesitemsModel = new EstimatesitemsModel();
			$result = $EstimatesitemsModel->where('estimate_item_id', $record_id)->delete($record_id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_estimate_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// read record
	public function read_estimate_data()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->getGet('field_id');
		$data = [
			'field_id' => $id,
		];
		if ($session->has('sup_username')) {
			return view('erp/estimates/update_estimate', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// |||update cancel_estimate_record|||
	public function cancel_estimate_record()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'cancel_estimate_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$data = [
				'status'  => 2
			];
			$EstimatesModel = new EstimatesModel();
			$result = $EstimatesModel->update($id, $data);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_estimate_cancelled_success_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||update convert_estimate_record|||
	public function convert_estimate_record()
	{

		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if ($this->request->getPost('type') === 'convert_estimate_record') {
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$UsersModel = new UsersModel();
			$EstimatesModel = new EstimatesModel();
			$EstimatesitemsModel = new EstimatesitemsModel();
			$id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
			$result = $EstimatesModel->where('estimate_id', $id)->first();

			$data = [
				'invoice_number'  => $result['estimate_number'],
				'company_id' => $result['company_id'],
				'client_id' => $result['client_id'],
				'project_id'  => $result['project_id'],
				'invoice_month'  => $result['estimate_month'],
				'invoice_date'  => $result['estimate_date'],
				'invoice_due_date'  => $result['estimate_due_date'],
				'sub_total_amount'  => $result['sub_total_amount'],
				'discount_type'  => $result['discount_type'],
				'discount_figure'  => $result['discount_figure'],
				'total_tax'  => $result['total_tax'],
				'tax_type'  => $result['tax_type'],
				'total_discount'  => $result['total_discount'],
				'grand_total'  => $result['grand_total'],
				'status'  => 0,
				'payment_method'  => 0,
				'invoice_note'  => $result['estimate_note'],
				'created_at' => date('d-m-Y h:i:s')
			];
			$InvoicesModel = new InvoicesModel();
			$result = $InvoicesModel->insert($data);
			$invoice_id = $InvoicesModel->insertID();
			$invoice_items = $EstimatesitemsModel->where('estimate_id', $id)->findAll();
			foreach ($invoice_items as $item) {
				$data2 = array(
					'invoice_id' => $invoice_id,
					'project_id' => $item['project_id'],
					'item_name' => $item['item_name'],
					'created_at' => date('d-m-Y H:i:s')
				);
				$InvoiceitemsModel = new InvoiceitemsModel();
				$InvoiceitemsModel->insert($data2);
			}
			$data3 = [
				'status'  => 1
			];
			$EstimatesModel = new EstimatesModel();
			$result = $EstimatesModel->update($id, $data3);
			$Return['csrf_hash'] = csrf_hash();
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_estimate_convert_to_invoice_success_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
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
	public function delete_estimate()
	{

		if ($this->request->getPost('type') == 'delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$EstimatesModel = new EstimatesModel();
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if ($user_info['user_type'] == 'staff') {
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$result = $EstimatesModel->where('estimate_id', $id)->where('company_id', $company_id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_estimate_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
}
