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
use CodeIgniter\I18n\Time;
 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\LeadsModel;
use App\Models\CountryModel;
use App\Models\LeadsfollowupModel;
use App\Models\EmailtemplatesModel;
use CodeIgniter\Config\Services;

class Clients extends BaseController {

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
			if(!in_array('client1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Projects.xin_manage_clients').' | '.$xin_system['application_name'];
		$data['path_url'] = 'clients';
		$data['breadcrumbs'] = lang('Projects.xin_manage_clients');

		$data['subview'] = view('erp/clients/clients_list', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function leads_index()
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
			if(!in_array('leads1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_leads').' | '.$xin_system['application_name'];
		$data['path_url'] = 'leads';
		$data['breadcrumbs'] = lang('Dashboard.xin_leads');
		$data['user_info'] = $user_info;

		// FETCH ACCOUNTS AND COUNT PASSWORDS
        $AccountModel = new \App\Models\AccountModel();
        $AccountShareModel = new \App\Models\AccountShareModel();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

        if ($user_info['user_type'] == 'company') {
            // Company: tampilkan semua akun miliknya
            $all_accounts = $AccountModel->where('company_id', $company_id)->orderBy('name', 'ASC')->findAll();
        } else {
            // Staff: hanya tampilkan akun yang di-share ke dia
            $shared_ids = $AccountShareModel->getSharedAccountIds($user_info['user_id']);
            if (!empty($shared_ids)) {
                $all_accounts = $AccountModel->whereIn('id_acc', $shared_ids)->orderBy('name', 'ASC')->findAll();
            } else {
                $all_accounts = [];
            }
        }

        $db = \Config\Database::connect();
        foreach ($all_accounts as &$acc) {
            $count = $db->table('saved_passwords')->where('id_acc', $acc['id_acc'])->countAllResults();
            $acc['total_passwords'] = $count;

            // Fetch shared staff names
            $shared_users = $AccountShareModel->getSharedUsers($acc['id_acc']);
            $staff_names = [];
            foreach ($shared_users as $su) {
                $staff_names[] = $su['first_name'] . ' ' . $su['last_name'];
            }
            $acc['shared_to_staff'] = $staff_names;
        }
        $data['all_accounts'] = $all_accounts;

        $data['subview'] = view('erp/clients/leads_list', $data);
        return view('erp/layout/layout_main', $data);
	}
	public function clients_grid()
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
			if(!in_array('client1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Projects.xin_manage_clients').' | '.$xin_system['application_name'];
		$data['path_url'] = 'clients_grid';
		$data['breadcrumbs'] = lang('Projects.xin_manage_clients');

		$data['subview'] = view('erp/clients/clients_grid', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function client_details()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$request = \Config\Services::request();
		$ifield_id = udecode($request->uri->getSegment(3));
		$isegment_val = $UsersModel->where('user_id', $ifield_id)->first();
		if(!$isegment_val){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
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
			if(!in_array('client1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Main.xin_client_details').' | '.$xin_system['application_name'];
		$data['path_url'] = 'client_details';
		$data['breadcrumbs'] = lang('Main.xin_client_details');

		$data['subview'] = view('erp/clients/client_details', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function lead_details()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$request = \Config\Services::request();
		$ifield_id = udecode($request->uri->getSegment(3));
		$isegment_val = $UsersModel->where('user_id', $ifield_id)->first();
		if(!$isegment_val){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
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
			if(!in_array('client1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Main.xin_lead_details').' | '.$xin_system['application_name'];
		$data['path_url'] = 'lead_details';
		$data['breadcrumbs'] = lang('Main.xin_lead_details');

		$data['subview'] = view('erp/clients/lead_details', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

   // list
    public function clients_list()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        
        $UsersModel  = new \App\Models\UsersModel();
        $SystemModel = new \App\Models\SystemModel();
        $CountryModel = new \App\Models\CountryModel();
        
        // Ambil data user yang sedang login (staff)
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        
        // Jika staff, tampilkan customer dengan company_id yang sama
        if ($user_info['user_type'] == 'staff') {
            $clients = $UsersModel->where('company_id', $user_info['company_id'])
                                  ->where('user_type', 'customer')
                                  ->orderBy('user_id', 'ASC')
                                  ->findAll();
        } else {
            // Jika bukan staff, gunakan sup_user_id sebagai company_id
            $clients = $UsersModel->where('company_id', $usession['sup_user_id'])
                                  ->where('user_type', 'customer')
                                  ->orderBy('user_id', 'ASC')
                                  ->findAll();
        }
        
        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $data = [];
        
        foreach ($clients as $r) {
            // Cek akses edit
            if (function_exists('staff_role_resource') && (in_array('client3', staff_role_resource()) || $user_info['user_type'] == 'company')) {
                $edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="' 
                        . lang('Main.xin_view_details') . '">
                            <a href="' . site_url('erp/view-client-info') . '/' . uencode($r['user_id']) . '">
                                <button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light">
                                    <i class="feather icon-arrow-right"></i>
                                </button>
                            </a>
                         </span>';
            } else {
                $edit = '';
            }
            
            // Cek akses delete
            if (function_exists('staff_role_resource') && (in_array('client4', staff_role_resource()) || $user_info['user_type'] == 'company')) {
                $delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="' 
                          . lang('Main.xin_delete') . '">
                              <button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" 
                              data-toggle="modal" data-target=".delete-modal" data-record-id="' . uencode($r['user_id']) . '">
                                  <i class="feather icon-trash-2"></i>
                              </button>
                          </span>';
            } else {
                $delete = '';
            }
            
            // Tentukan status aktif/inaktif
            if ($r['is_active'] == 1) {
                $status = '<span class="badge badge-light-success">' . lang('Main.xin_employees_active') . '</span>';
            } else if ($r['is_active'] == 2) {
                $status = '<span class="badge badge-light-danger">' . lang('Main.xin_employees_inactive') . '</span>';
            } else {
                $status = '<span class="badge badge-light-secondary">Unknown</span>';
            }
            
            $genderText = ($r['gender'] == 1) ? lang('Main.xin_gender_male') : lang('Main.xin_gender_female');
            $country_info = $CountryModel->where('country_id', $r['country'])->first();
            $country_name = $country_info['country_name'] ?? '--';
            $name = $r['first_name'] . ' ' . $r['last_name'];
            // Tanggal pembuatan akun (created_at) — untuk sortir di daftar client
            $created_raw = trim((string) ($r['created_at'] ?? ''));
            $created_ts  = $created_raw !== '' ? strtotime($created_raw) : false;
            $tgl_daftar  = $created_ts
                ? '<span data-order="' . $created_ts . '">' . date('d-m-Y H:i', $created_ts) . '</span>'
                : '<span data-order="0">--</span>';
            
            // --- THE GOOGLE-STYLE AVATAR FIX ---
            $pfp_variable = trim($r['profile_photo']); 
            
            // 1. Check if the profile picture is missing or default
            if (empty($pfp_variable) || $pfp_variable === 'default.png' || strpos($pfp_variable, 'perbaiki_profilmu2.jpg') !== false) {
                
                // 2. Extract Initials (e.g., "Nenen Rohaeti" -> "NR")
                $words = array_filter(explode(' ', trim($name)));
                $initials = '';
                if (count($words) >= 1) {
                    $initials .= strtoupper(substr(array_values($words)[0], 0, 1));
                }
                if (count($words) >= 2) {
                    $initials .= strtoupper(substr(array_values($words)[1], 0, 1));
                }
                if (empty($initials)) { $initials = 'U'; } // Fallback if name is empty

                // 3. Generate a consistent, pretty background color based on their name!
                $colors = ['#1abc9c', '#2ecc71', '#3498db', '#9b59b6', '#34495e', '#16a085', '#27ae60', '#2980b9', '#8e44ad', '#2c3e50', '#e67e22', '#e74c3c', '#e84393', '#f39c12', '#d35400', '#c0392b'];
                $bgColor = $colors[abs(crc32($name)) % count($colors)];

                // 4. Build the Circular Text Avatar
                $profile_element = '<div class="d-inline-block text-center align-top m-r-15" style="width:40px; height:40px; line-height:40px; border-radius:50%; background-color:' . $bgColor . '; color:white; font-weight:bold; font-size:16px;">' . $initials . '</div>';
            
            } else {
                // If they actually uploaded a picture, use it!
                if (stripos($pfp_variable, 'http') === 0) {
                    $profile_photo = $pfp_variable;
                } else {
                    $profile_photo = base_url('uploads/clients/' . $pfp_variable);
                }
                $placeholder = base_url('uploads/users/default/perbaiki_profilmu2.jpg');
                $profile_element = '<img src="' . $profile_photo . '" onerror="this.src=\'' . $placeholder . '\'" alt="client image" class="img-radius align-top m-r-15" style="width:40px; height:40px; object-fit:cover; border-radius:50%;">';
            }
            
            // Assemble the final column HTML
            $uname = '<div class="d-inline-block align-middle">
                        ' . $profile_element . '
                        <div class="d-inline-block">
                            <h6 class="m-b-0">' . $name . '</h6>
                            <p class="m-b-0">' . $r['email'] . '</p>
                        </div>
                      </div>';
            // ----------------------------------------
            
            // Tombol "Lihat Tampilan Klien" (intip akun) — hanya Super Admin/Owner,
            // jalur yang sama dengan tombol di detail Rent Plan (erp/impersonate/<id>).
            // Dibuka di tab baru supaya daftar client tetap terbuka.
            $preview = '';
            $bolehIntip = (($user_info['user_type'] ?? '') === 'company')
                || in_array((int) ($user_info['user_role_id'] ?? 0), [1, 42], true)
                || in_array((int) $user_info['user_id'], [2, 152], true);
            if ($bolehIntip) {
                $preview = '<span data-toggle="tooltip" data-placement="top" title="Lihat tampilan klien (masuk sebagai akun ini)">'
                    . '<a href="' . site_url('erp/impersonate/' . (int) $r['user_id']) . '" target="_blank" rel="noopener"'
                    . ' class="btn icon-btn btn-sm btn-light-info waves-effect waves-light">'
                    . '<i class="feather icon-eye"></i>'
                    . '</a>'
                    . '</span>';
            }

            $combhr = $preview . $edit . $delete;
            if ($preview !== '' || (function_exists('staff_role_resource') && 
                (in_array('client3', staff_role_resource()) || in_array('client4', staff_role_resource()) || $user_info['user_type'] == 'company'))) {
                $links = $uname . '<div class="overlay-edit">' . $combhr . '</div>';
            } else {
                $links = $uname;
            }
            
            $data[] = [
                $links,
                $r['username'],
                $r['contact_number'],
                $genderText,
                $country_name,
                $tgl_daftar,
                $status
            ];
        }
        
        $output = ["data" => $data];
        echo json_encode($output);
        exit();
    }

	// list
	 public function leads_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){
			return redirect()->to(site_url('erp/login'));
		}       
		$UsersModel   = new UsersModel();
		$LeadsModel   = new LeadsModel();
		$RolesModel   = new RolesModel();
		$SystemModel  = new SystemModel();
		$CountryModel = new CountryModel();
		$user_info    = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		
		if($user_info['user_type'] == 'staff'){
			$staff = $LeadsModel->where('company_id', $user_info['company_id'])->orderBy('lead_id', 'ASC')->findAll();
		} else {
			$staff = $LeadsModel->where('company_id', $usession['sup_user_id'])->orderBy('lead_id', 'ASC')->findAll();
		}
		
		$data = array();
		
		foreach($staff as $r) {

			// Tombol View
			$view = '<span data-toggle="tooltip" data-placement="top" title="'.lang('Main.xin_view_details').'">
						<button type="button" class="btn icon-btn btn-sm btn-light-info waves-effect waves-light" 
							data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['lead_id']) .'">
							<i class="feather icon-eye"></i>
						</button>
					</span>';
			// Tombol Edit
			if(in_array('leads3', staff_role_resource()) || $user_info['user_type'] == 'company'){
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'">
							<button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" 
								data-toggle="modal" data-target=".edit-modal-data" data-field_id="'. uencode($r['lead_id']) . '">
								<i class="feather icon-edit"></i>
							</button>
						 </span>';
			} else {
				$edit = '';
			}
			// Tombol Delete
			if(in_array('leads4', staff_role_resource()) || $user_info['user_type'] == 'company'){
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'">
							   <button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" 
									data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['lead_id']) . '">
									<i class="feather icon-trash-2"></i>
							   </button>
						   </span>';
			} else {
				$delete = '';
			}
			// Gabungkan tombol-tombol edit dan delete
			$combhr = $view . $edit . $delete;
			
			// Buat kolom yang menggabungkan account name dengan overlay edit
			$iaccount_name = '
				'.$r['account_name'].'
				<div class="overlay-edit">
					'.$combhr.'
				</div>';
			
			$data[] = array(
				$iaccount_name,
				$r['description'],
				$r['username'],
				$r['contact_number'],
				$r['bank'],
				$r['pin']
			);
		}
		
		$output = array(
			 "data" => $data
		);
		echo json_encode($output);
		exit();
	}	

	public function view_lead() {
		$field_id = udecode($this->request->getGet('field_id'));
		$LeadsModel = new LeadsModel();
		$lead = $LeadsModel->where('lead_id', $field_id)->first();
		if($lead){
		   // Misalnya, load view 'erp/clients/view_lead' dan kirim data lead
		   $data = ['lead' => $lead];
		   echo view('erp/clients/view_lead', $data);
		}
	}
	
	  // list
	public function leads_followup_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$UsersModel = new UsersModel();
		$LeadsfollowupModel = new LeadsfollowupModel();
		$RolesModel = new RolesModel();
		$SystemModel = new SystemModel();
		$CountryModel = new CountryModel();
		
		$lead_id = udecode($this->request->getVar('xlead_id',FILTER_SANITIZE_STRING));
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$followup = $LeadsfollowupModel->where('company_id',$user_info['company_id'])->where('lead_id',$lead_id)->orderBy('followup_id', 'ASC')->findAll();
		} else {
			$followup = $LeadsfollowupModel->where('company_id',$usession['sup_user_id'])->where('lead_id',$lead_id)->orderBy('followup_id', 'ASC')->findAll();
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		
		$data = array();
		
          foreach($followup as $r) {
					
			$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['followup_id']) . '"><i class="feather icon-edit"></i></button></span>';
		
			$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['followup_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
					
			$combhr = $edit.$delete;
			$created_at = set_date_format($r['created_at']);
			$next_followup = set_date_format($r['next_followup']);
			$inext_followup = '
			'.$next_followup.'
			<div class="overlay-edit">
				'.$combhr.'
			</div>';
			
									 			  				
			$data[] = array(
				$inext_followup,
				$r['description'],
				$created_at,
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
	public function add_followup() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'next_follow_up' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'description' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "next_follow_up" => $validation->getError('next_follow_up'),
					 "description" => $validation->getError('description')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$lead_id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
				$next_follow_up = $this->request->getPost('next_follow_up',FILTER_SANITIZE_STRING);	
				$description = $this->request->getPost('description',FILTER_SANITIZE_STRING);		
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'lead_id'  => $lead_id,
					'company_id' => $company_id,
					'next_followup'  => $next_follow_up,
					'description'  => $description,
					'created_at' => date('d-m-Y h:i:s')
				];
				$LeadsfollowupModel = new LeadsfollowupModel();
				$result = $LeadsfollowupModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_lead_followup_added_msg');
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
	public function update_followup() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'next_follow_up' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'description' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "next_follow_up" => $validation->getError('next_follow_up'),
					 "description" => $validation->getError('description')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
				$next_follow_up = $this->request->getPost('next_follow_up',FILTER_SANITIZE_STRING);	
				$description = $this->request->getPost('description',FILTER_SANITIZE_STRING);
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				$data = [
					'next_followup'  => $next_follow_up,
					'description'  => $description,
				];
				$LeadsfollowupModel = new LeadsfollowupModel();
				$result = $LeadsfollowupModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_lead_followup_updated_msg');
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
	public function add_client() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules([
					'first_name' => 'required',
					'last_name' => 'required',
					// 'email' => 'required|valid_email|is_unique[ci_erp_users.email]',
					'username' => 'required|min_length[6]|is_unique[ci_erp_users.username]',
					'password' => 'required|min_length[6]',
					'contact_number' => 'required'
				],
				[   // Errors
					'first_name' => [
						'required' => lang('Main.xin_employee_error_first_name'),
					],
					'last_name' => [
						'required' => lang('Main.xin_employee_error_last_name'),
					],
					// 'email' => [
					// 	'required' => lang('Main.xin_employee_error_email'),
					// 	'valid_email' => lang('Main.xin_employee_error_invalid_email'),
					// 	'is_unique' => lang('Main.xin_already_exist_error_email'),
					// ],
					'username' => [
						'required' => lang('Main.xin_employee_error_username'),
						'min_length' => lang('Main.xin_min_error_username'),
						'is_unique' => lang('Main.xin_already_exist_error_username')
					],
					'password' => [
						'required' => lang('Main.xin_employee_error_password'),
						'min_length' => lang('Login.xin_min_error_password')
					],
					'contact_number' => [
						'required' => lang('Main.xin_error_contact_field'),
					]
				]
			);
			
			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('first_name')) {
				$Return['error'] = $validation->getError('first_name');
			} elseif($validation->hasError('last_name')){
				$Return['error'] = $validation->getError('last_name');
			// } elseif($validation->hasError('email')){
			// 	$Return['error'] = $validation->getError('email');
			} elseif($validation->hasError('username')){
				$Return['error'] = $validation->getError('username');
			} elseif($validation->hasError('password')){
				$Return['error'] = $validation->getError('password');
			} elseif($validation->hasError('contact_number')){
				$Return['error'] = $validation->getError('contact_number');
			}
			if($Return['error']!=''){
				$this->output($Return);
			}
			$image = \Config\Services::image();
			$validated = $this->validate([
				'file' => [
					'uploaded[file]',
					'mime_in[file,image/jpg,image/jpeg,image/gif,image/png]',
					'max_size[file,4096]',
				],
			]);
			if (!$validated) {
				$Return['error'] = lang('Employees.xin_staff_picture_field_error');
			} else {
				//$image = service('image');
				$avatar = $this->request->getFile('file');
				$file_name = $avatar->getName();
				$avatar->move('uploads/clients/');
				$image->withFile(filecsrc($file_name))
				->fit(100, 100, 'center')
				->save('uploads/clients/thumb/'.$file_name);
			}
			if($Return['error']!=''){
				$this->output($Return);
			}
			$first_name = $this->request->getPost('first_name',FILTER_SANITIZE_STRING);
			$last_name = $this->request->getPost('last_name',FILTER_SANITIZE_STRING);
			// $email = $this->request->getPost('email',FILTER_SANITIZE_STRING);
			$username = $this->request->getPost('username',FILTER_SANITIZE_STRING);
			$password = $this->request->getPost('password',FILTER_SANITIZE_STRING);
			$contact_number = $this->request->getPost('contact_number',FILTER_SANITIZE_STRING);
			$gender = $this->request->getPost('gender',FILTER_SANITIZE_STRING);
			$options = array('cost' => 12);
			$password_hash = password_hash($password, PASSWORD_BCRYPT, $options);
			
			$UsersModel = new UsersModel();
			$SystemModel = new SystemModel();
			$EmailtemplatesModel = new EmailtemplatesModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if($user_info['user_type'] == 'staff'){
				$company_id = $user_info['company_id'];
				$iuser_info = $UsersModel->where('company_id', $company_id)->first();
			} else {
				$company_id = $usession['sup_user_id'];
				$iuser_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			}
			$xin_system = $SystemModel->where('setting_id', 1)->first();
			$data = [
				'first_name' => $first_name,
				'last_name'  => $last_name,
				// 'email'  => $email,
				'user_type'  => 'customer',
				'username'  => $username,
				'password'  => $password_hash,
				'contact_number'  => $contact_number,
				'country'  => 0,
				'user_role_id' => 0,
				'address_1'  => '',
				'address_2'  => '',
				'city'  =>'',
				'profile_photo'  => $file_name,
				'state'  => '',
				'zipcode' => '',
				'gender' => $gender,
				'company_name' => $iuser_info['company_name'],
				'trading_name' => '',
				'registration_no' => '',
				'government_tax' => '',
				'company_type_id'  => 0,
				'last_login_date' => '0',
				'last_logout_date' => '0',
				'last_login_ip' => '0',
				'is_logged_in' => '0',
				'is_active'  => 1,
				'company_id'  => $company_id,
				'created_at' => date('d-m-Y h:i:s')
			];
			$result = $UsersModel->insert($data);			
			$Return['csrf_hash'] = csrf_hash();	
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_client_added_msg');
				if($xin_system['enable_email_notification'] == 1){
					// Send mail start
					$itemplate = $EmailtemplatesModel->where('template_id', 5)->first();
					$isubject = $itemplate['subject'];
					$ibody = html_entity_decode($itemplate['message']);
					$fbody = str_replace(array("{site_name}","{user_password}","{user_username}","{site_url}"),array($xin_system['company_name'],$password,$username,site_url()),$ibody);
					// timehrm_mail_data($xin_system['email'],$xin_system['company_name'],$email,$isubject,$fbody);
					// Send mail end
				}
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
	// |||add record|||
    public function add_lead() {
        $validation = Services::validation();
        $session    = Services::session();
        $request    = Services::request();
        $usession   = $session->get('sup_username');
    
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }	
    
        if ($this->request->getPost('type') === 'add_record') {
            $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
            
            // Validasi: hanya account_name dan description wajib; username, password, contact_number opsional.
            $validation->setRules([
                'account_name'   => 'required',
                'description'    => 'permit_empty',
                'username'       => 'permit_empty',
                'password'       => 'permit_empty',
                'contact_number' => 'permit_empty',
				'email'          => 'permit_empty'
            ], [
                'account_name' => ['required' => lang('Success.xin_account_field_error')],
                // 'description'  => ['required' => lang('Success.xin_description_field_error')]
            ]);
    
            $validation->withRequest($this->request)->run();
    
            if ($validation->hasError('account_name')) {
                $Return['error'] = $validation->getError('account_name');
            } elseif ($validation->hasError('description')) {
                $Return['error'] = $validation->getError('description');
            }
            if ($Return['error'] != '') {
                $this->output($Return);
                exit();
            }
    
            // Ambil nilai dari form
            $account_name   = $this->request->getPost('account_name', FILTER_SANITIZE_STRING);
            $description    = $this->request->getPost('description', FILTER_SANITIZE_STRING);
            $username       = $this->request->getPost('username', FILTER_SANITIZE_STRING);
            $password       = $this->request->getPost('password', FILTER_SANITIZE_STRING);
            $contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_STRING);
			$email          = $this->request->getPost('email', FILTER_SANITIZE_STRING);
            $bank           = $this->request->getPost('bank', FILTER_SANITIZE_STRING);
            $pin            = $this->request->getPost('pin', FILTER_SANITIZE_STRING);
    
            // Jika username diisi, cek manual untuk duplikat
            $LeadsModel = new LeadsModel();
            if (!empty($username)) {
                $existing = $LeadsModel->where('username', $username)->first();
                if ($existing) {
                    $Return['error'] = lang('Main.xin_already_exist_error_username');
                    $this->output($Return);
                    exit();
                }
            }
    
            // Proses upload profile picture
            $image  = Services::image();
            $avatar = $this->request->getFile('file');
            if ($avatar && $avatar->isValid() && !$avatar->hasMoved()){
                $file_name = $avatar->getName();
                $avatar->move('uploads/clients/');
                $image->withFile(filecsrc($file_name))
                      ->fit(100, 100, 'center')
                      ->save('uploads/clients/thumb/'.$file_name);
            } else {
                $file_name = 'default.png';
            }
    
            // Proses password: jika diisi, hash; jika tidak, kosong
            $password_hashed = !empty($password) ? password_hash($password, PASSWORD_DEFAULT) : '';
    
            // Dapatkan company_id
            $UsersModel = new UsersModel();
            $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
            $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
    
            $data = [
                'company_id'    => $company_id,
                'account_name'  => $account_name,
                'description'   => $description,
                'username'      => $username,
                'password'      => $password_hashed,
                'contact_number'=> $contact_number,
				'email'         => $email,
                'bank'          => $bank,
                'pin'           => $pin,
                'profile_photo' => $file_name,
                'created_at'    => date('d-m-Y h:i:s')
            ];
    
            $result = $LeadsModel->insert($data);
            $Return['csrf_hash'] = csrf_hash();
            if ($result == TRUE) {
                $Return['result'] = lang('Success.ci_lead_added_msg');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }
            $this->output($Return);
            exit();
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
            $this->output($Return);
            exit();
        }
    }
	
	// update record
    public function update_lead() {
        $validation = Services::validation();
        $session    = Services::session();
        $request    = Services::request();
        $usession   = $session->get('sup_username');
        
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        
        if ($this->request->getPost('type') === 'edit_record') {
            $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
            
            // Validasi: hanya account_name dan description wajib
            $validation->setRules([
                'account_name' => 'required',
                // 'description'  => 'required'
            ], [
                'account_name' => ['required' => lang('Main.xin_account_name_error')],
                // 'description'  => ['required' => lang('Success.xin_description_field_error')]
            ]);
            
            $validation->withRequest($this->request)->run();
            if ($validation->hasError('account_name')) {
                $Return['error'] = $validation->getError('account_name');
            // } elseif ($validation->hasError('description')) {
            //     $Return['error'] = $validation->getError('description');
            }
            if ($Return['error'] != '') {
                $this->output($Return);
                exit();
            }
            
            // Ambil data input
            $account_name   = $this->request->getPost('account_name', FILTER_SANITIZE_STRING);
            $description    = $this->request->getPost('description', FILTER_SANITIZE_STRING);
            $username       = $this->request->getPost('username', FILTER_SANITIZE_STRING);
            $password       = $this->request->getPost('password', FILTER_SANITIZE_STRING);
            $contact_number = $this->request->getPost('contact_number', FILTER_SANITIZE_STRING);
			$email          = $this->request->getPost('email', FILTER_SANITIZE_STRING);
            $bank           = $this->request->getPost('bank', FILTER_SANITIZE_STRING);
            $pin            = $this->request->getPost('pin', FILTER_SANITIZE_STRING);
            
            // Proses upload file jika ada
            $image = Services::image();
            $file  = $this->request->getFile('file');
            if ($file && $file->isValid() && !$file->hasMoved()){
                $file_name = $file->getName();
                $file->move('uploads/clients/');
                $image->withFile('uploads/clients/'.$file_name)
                      ->fit(100, 100, 'center')
                      ->save('uploads/clients/thumb/'.$file_name);
            } else {
                $file_name = $this->request->getPost('profile_photo_hidden', FILTER_SANITIZE_STRING);
            }
            
            // Proses password: jika diisi, hash; jika tidak, gunakan password lama
            if (!empty($password)) {
                $password_hashed = password_hash($password, PASSWORD_DEFAULT);
            } else {
                $LeadsModel = new LeadsModel();
                $id_temp    = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
                $current    = $LeadsModel->find($id_temp);
                $password_hashed = $current['password'];
            }
            
            $id = udecode($this->request->getPost('token', FILTER_SANITIZE_STRING));
            $data = [
                'account_name'   => $account_name,
                'description'    => $description,
                'username'       => $username,
                'password'       => $password_hashed,
                'contact_number' => $contact_number,
				'email'          => $email,
                'bank'           => $bank,
                'pin'            => $pin,
                'profile_photo'  => $file_name
            ];
            
            $LeadsModel = new LeadsModel();
            $result = $LeadsModel->update($id, $data);
            $Return['csrf_hash'] = csrf_hash();
            if ($result === TRUE) {
                $Return['result'] = lang('Success.ci_lead_updated_msg');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }
            $this->output($Return);
            exit();
        } else {
            $Return['error'] = lang('Main.xin_error_msg');
            $this->output($Return);
            exit();
        }
    }

	// update record
	public function update_client() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules([
					'first_name' => 'required',
					'last_name' => 'required',
					// 'email' => 'required|valid_email',
					'username' => 'required|min_length[6]',
					'contact_number' => 'required',
					'country' => 'required',
					'status' => 'required'
				],
				[   // Errors
					'first_name' => [
						'required' => lang('Main.xin_employee_error_first_name'),
					],
					'last_name' => [
						'required' => lang('Main.xin_employee_error_last_name'),
					],
					// 'email' => [
					// 	'required' => lang('Main.xin_employee_error_email'),
					// 	'valid_email' => lang('Main.xin_employee_error_invalid_email')
					// ],
					'username' => [
						'required' => lang('Main.xin_employee_error_username'),
						'min_length' => lang('Main.xin_min_error_username')
					],
					'contact_number' => [
						'required' => lang('Main.xin_error_subscription_field'),
					],
					'country' => [
						'required' => lang('Main.xin_error_country_field'),
					],
					'status' => [
						'required' => lang('Main.xin_error_field_text'),
					]
				]
			);
			
			$validation->withRequest($this->request)->run();
			//check error
			if ($validation->hasError('first_name')) {
				$Return['error'] = $validation->getError('first_name');
			} elseif($validation->hasError('last_name')){
				$Return['error'] = $validation->getError('last_name');
			// } elseif($validation->hasError('email')){
			// 	$Return['error'] = $validation->getError('email');
			} elseif($validation->hasError('username')){
				$Return['error'] = $validation->getError('username');
			} elseif($validation->hasError('status')){
				$Return['error'] = $validation->getError('status');
			} elseif($validation->hasError('contact_number')){
				$Return['error'] = $validation->getError('contact_number');
			} elseif($validation->hasError('country')){
				$Return['error'] = $validation->getError('country');
			} 
			if($Return['error']!=''){
				$this->output($Return);
			}

			$first_name = $this->request->getPost('first_name',FILTER_SANITIZE_STRING);
			$last_name = $this->request->getPost('last_name',FILTER_SANITIZE_STRING);
			// $email = $this->request->getPost('email',FILTER_SANITIZE_STRING);
			$username = $this->request->getPost('username',FILTER_SANITIZE_STRING);
			$contact_number = $this->request->getPost('contact_number',FILTER_SANITIZE_STRING);
			$country = $this->request->getPost('country',FILTER_SANITIZE_STRING);
			$gender = $this->request->getPost('gender',FILTER_SANITIZE_STRING);
			$address_1 = $this->request->getPost('address_1',FILTER_SANITIZE_STRING);
			$address_2 = $this->request->getPost('address_2',FILTER_SANITIZE_STRING);
			$city = $this->request->getPost('city',FILTER_SANITIZE_STRING);
			$state = $this->request->getPost('state',FILTER_SANITIZE_STRING);
			$zipcode = $this->request->getPost('zipcode',FILTER_SANITIZE_STRING);
			$status = $this->request->getPost('status',FILTER_SANITIZE_STRING);
			$role = $this->request->getPost('role', FILTER_SANITIZE_STRING);
			$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));	
			$data = [
				'first_name' => $first_name,
				'last_name'  => $last_name,
				// 'email'  => $email,
				'username'  => $username,
				'contact_number'  => $contact_number,
				'country'  => $country,
				'user_role_id' => $role ?? 0,
				'address_1'  => $address_1,
				'address_2'  => $address_2,
				'city'  => $city,
				'state'  => $state,
				'zipcode' => $zipcode,
				'gender' => $gender,
				'is_active'  => $status,
			];
			$UsersModel = new UsersModel();
			$result = $UsersModel->update($id, $data);	
			$Return['csrf_hash'] = csrf_hash();	
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_client_updated_msg');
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
	// update record
	public function update_client_status() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules([
					'status' => 'required'
				],
				[   // Errors
					'status' => [
						'required' => lang('Main.xin_error_field_text'),
					]
				]
			);
			
			$validation->withRequest($this->request)->run();
			//check error
			if($validation->hasError('status')){
				$Return['error'] = $validation->getError('status');
			}
			if($Return['error']!=''){
				$this->output($Return);
			}
			$status = $this->request->getPost('status',FILTER_SANITIZE_STRING);
			$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));	
			$data = [
				'is_active'  => $status,
			];
			$UsersModel = new UsersModel();
			$result = $UsersModel->update($id, $data);	
			$Return['csrf_hash'] = csrf_hash();	
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_client_status_updated_msg');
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
	// update record
	public function update_profile_photo() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			$image = service('image');
			// set rules
			$validated = $this->validate([
				'file' => [
					'uploaded[file]',
					'mime_in[file,image/jpg,image/jpeg,image/gif,image/png]',
					'max_size[file,4096]',
				],
			]);
			if (!$validated) {
				$Return['error'] = lang('Main.xin_error_profile_picture_field');
			} else {
				$avatar = $this->request->getFile('file');
				$file_name = $avatar->getName();
				$avatar->move('uploads/clients/');
				$image->withFile(filesrc($file_name))
				->fit(100, 100, 'center')
				->save('uploads/clients/thumb/'.$file_name);
			}
			if($Return['error']!=''){
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
			if ($validated) {
				$UsersModel = new UsersModel();
				$Return['result'] = lang('Main.xin_profile_picture_success_updated');
				$data = [
					'profile_photo'  => $file_name
				];
				$result = $UsersModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();	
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
	// update record
	public function update_lead_profile_photo() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			$image = service('image');
			// set rules
			$validated = $this->validate([
				'file' => [
					'uploaded[file]',
					'mime_in[file,image/jpg,image/jpeg,image/gif,image/png]',
					'max_size[file,4096]',
				],
			]);
			if (!$validated) {
				$Return['error'] = lang('Main.xin_error_profile_picture_field');
			} else {
				$avatar = $this->request->getFile('file');
				$file_name = $avatar->getName();
				$avatar->move('uploads/clients/');
				$image->withFile(filesrc($file_name))
				->fit(100, 100, 'center')
				->save('uploads/clients/thumb/'.$file_name);
			}
			if($Return['error']!=''){
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
			if ($validated) {
				$LeadsModel = new LeadsModel();
				$Return['result'] = lang('Main.xin_profile_picture_success_updated');
				$data = [
					'profile_photo'  => $file_name
				];
				$result = $LeadsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();	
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
	// update record
	public function update_password_opt() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules([
					//'current_password' => 'required|is_not_unique[xin_users.password]',
					'new_password' => 'required|min_length[6]',
					'confirm_password' => 'required|matches[new_password]',
				],
				[   // Errors
					'new_password' => [
						'required' => lang('Main.xin_error_new_password_field'),
						'min_length' => lang('Main.xin_error_new_password_short_field'),
					],
					'confirm_password' => [
						'required' => lang('Main.xin_error_confirm_password_field'),
						'matches' => lang('Main.xin_error_confirm_password_matches_field'),
					]
				]
			);
			$UsersModel = new UsersModel();
			$validation->withRequest($this->request)->run();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			//check error
			$new_password = $this->request->getPost('new_password',FILTER_SANITIZE_STRING);
			if($validation->hasError('new_password')){
				$Return['error'] = $validation->getError('new_password');
			} elseif($validation->hasError('confirm_password')){
				$Return['error'] = $validation->getError('confirm_password');
			}
			if($Return['error']!=''){
				$this->output($Return);
			}
			
			
			$options = array('cost' => 12);
			$password_hash = password_hash($new_password, PASSWORD_BCRYPT, $options);
			$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
			$data = [
				'password' => $password_hash,
			];
			
			$result = $UsersModel->update($id, $data);	
			$Return['csrf_hash'] = csrf_hash();	
			if ($result == TRUE) {
				$Return['result'] = lang('Main.xin_success_new_password_field');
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
	// update record
	public function update_password() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$validation->setRules([
					//'current_password' => 'required|is_not_unique[xin_users.password]',
					'new_password' => 'required|min_length[6]',
					'confirm_password' => 'required|matches[new_password]',
				],
				[   // Errors
					'new_password' => [
						'required' => lang('Main.xin_error_new_password_field'),
						'min_length' => lang('Main.xin_error_new_password_short_field'),
					],
					'confirm_password' => [
						'required' => lang('Main.xin_error_confirm_password_field'),
						'matches' => lang('Main.xin_error_confirm_password_matches_field'),
					]
				]
			);
			$UsersModel = new UsersModel();
			$validation->withRequest($this->request)->run();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			//check error
			$new_password = $this->request->getPost('new_password',FILTER_SANITIZE_STRING);
			if($validation->hasError('new_password')){
				$Return['error'] = $validation->getError('new_password');
			} elseif($validation->hasError('confirm_password')){
				$Return['error'] = $validation->getError('confirm_password');
			}
			if($Return['error']!=''){
				$this->output($Return);
			}
			
			
			$options = array('cost' => 12);
			$password_hash = password_hash($new_password, PASSWORD_BCRYPT, $options);
			$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
			$data = [
				'password' => $password_hash,
			];
			
			$result = $UsersModel->update($id, $data);	
			$Return['csrf_hash'] = csrf_hash();	
			if ($result == TRUE) {
				$Return['result'] = lang('Main.xin_success_user_password_field');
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
	
	// |||add record|||
	public function convert_lead() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type',FILTER_SANITIZE_STRING) === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();	
			$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
			$data = [
				'status'  => 2,
			];
			$UsersModel = new UsersModel();
			$LeadsModel = new LeadsModel();
			$result = $LeadsModel->update($id,$data);	
			$lead_info = $LeadsModel->where('lead_id', $id)->first();
			// $iusername = explode('@',$lead_info['email']);
			$username = $iusername[0];
			$options = array('cost' => 12);
			$password_hash = password_hash($username, PASSWORD_BCRYPT, $options);
			$Return['csrf_hash'] = csrf_hash();	
			if ($result == TRUE) {
				$data2 = [
					'first_name' => $lead_info['first_name'],
					'last_name'  => $lead_info['last_name'],
					// 'email'  => $lead_info['email'],
					'user_type'  => 'customer',
					'username'  => $username,
					'password'  => $password_hash,
					'contact_number'  => $lead_info['contact_number'],
					'country'  => $lead_info['country'],
					'user_role_id' => 0,
					'address_1'  => $lead_info['address_1'],
					'address_2'  => $lead_info['address_2'],
					'city'  =>$lead_info['city'],
					'profile_photo'  => $lead_info['profile_photo'],
					'state'  => $lead_info['state'],
					'zipcode' => $lead_info['zipcode'],
					'gender' => $lead_info['gender'],
					'company_name' => '',
					'trading_name' => '',
					'registration_no' => '',
					'government_tax' => '',
					'company_type_id'  => 0,
					'last_login_date' => '0',
					'last_logout_date' => '0',
					'last_login_ip' => '0',
					'is_logged_in' => '0',
					'is_active'  => 1,
					'company_id'  => $lead_info['company_id'],
					'created_at' => date('d-m-Y h:i:s')
				];
				$result = $UsersModel->insert($data2);
				$Return['result'] = lang('Success.ci_lead_changed_to_client_msg');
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
	// read record
	public function read_followup()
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
			return view('erp/clients/dialog_followup', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
    public function read_lead() {
        $session = Services::session();
        $request = Services::request();
        if(!$session->has('sup_username')){
            return redirect()->to(site_url('erp/login'));
        }
        
        $field_id = $request->getGet('field_id', FILTER_SANITIZE_STRING);
        $id = udecode($field_id);
        
        $LeadsModel = new LeadsModel();
        $lead = $LeadsModel->find($id);
        if(!$lead){
            echo lang('Main.xin_error_msg');
            exit();
        }
        
        $data = ['lead' => $lead];
        return view('erp/clients/dialog_edit_lead', $data);
    }
	
	// delete record
	public function delete_client() {
		
		if($this->request->getPost('type')=='delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token',FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$UsersModel = new UsersModel();
			$result = $UsersModel->where('user_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_client_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	// delete record
    public function delete_lead() {
        if ($this->request->getPost('type') == 'delete_record') {
            $Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
            $session  = Services::session();
            $request  = Services::request();
            $usession = $session->get('sup_username');
            $id = udecode($this->request->getPost('_token', FILTER_SANITIZE_STRING));
            $LeadsModel = new LeadsModel();
            $result = $LeadsModel->where('lead_id', $id)->delete($id);
            if ($result == TRUE) {
                $Return['result'] = lang('Success.ci_lead_deleted_msg');
            } else {
                $Return['error'] = lang('Main.xin_error_msg');
            }
            $this->output($Return);
        }
    }
	// delete record
	public function delete_lead_followup() {
		
		if($this->request->getPost('type')=='delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token',FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$LeadsfollowupModel = new LeadsfollowupModel();
			$result = $LeadsfollowupModel->where('followup_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_lead_followup_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
}
