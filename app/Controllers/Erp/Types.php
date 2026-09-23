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
use App\Models\ConstantsModel;
class Types extends BaseController {

	public function asset_category()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('asset_cat1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_assets_category';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_assets_category', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function product_category()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('product_category1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_product_category';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_product_category', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	public function ukuran_layar()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('product_category1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_ukuran_layar';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_ukuran_layar', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	
	public function biaya_kirim()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('rental_shipping',staff_role_resource()) && !in_array('product_category1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		\App\Libraries\ShippingTiers::ensureColumn(); // kolom jenis_penyewa (pribadi/perusahaan)
		$data['title'] = 'Rent Plan - Biaya Kirim / Ongkir | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_biaya_kirim';
		$data['breadcrumbs'] = 'Rent Plan - Biaya Kirim / Ongkir';

		$data['subview'] = view('erp/constants/key_biaya_kirim', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	public function storage()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff'){
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('product_category1', staff_role_resource())) {
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		
		$data['title'] = lang('Dashboard.xin_storage').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_storage';
		$data['breadcrumbs'] = lang('Dashboard.xin_storage');
	
		$data['subview'] = view('erp/constants/key_storage_category', $data);
		return view('erp/layout/layout_main', $data); // page load
		}

		public function ram()
		{		
			$RolesModel = new RolesModel();
			$UsersModel = new UsersModel();
			$SystemModel = new SystemModel();
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');	
			$xin_system = $SystemModel->where('setting_id', 1)->first();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			
			if(!$session->has('sup_username')){ 
				$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
				return redirect()->to(site_url('erp/login'));
			}
			if($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff'){
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
			if($user_info['user_type'] != 'company'){
				if(!in_array('product_category1', staff_role_resource())) {
					$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
					return redirect()->to(site_url('erp/desk'));
				}
			}
			
			$data['title'] = lang('Inventory.xin_ram').' | '.$xin_system['application_name'];
			$data['path_url'] = 'cons_ram';
			$data['breadcrumbs'] = lang('Inventory.xin_ram');
		
			$data['subview'] = view('erp/constants/key_ram', $data);
			return view('erp/layout/layout_main', $data); // page load
		}

		public function memory()
		{		
			$RolesModel = new RolesModel();
			$UsersModel = new UsersModel();
			$SystemModel = new SystemModel();
			$session = \Config\Services::session();
			$usession = $session->get('sup_username');	
			$xin_system = $SystemModel->where('setting_id', 1)->first();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			
			if(!$session->has('sup_username')){ 
				$session->setFlashdata('err_not_logged_in', lang('Dashboard.err_not_logged_in'));
				return redirect()->to(site_url('erp/login'));
			}
			if($user_info['user_type'] != 'company' && $user_info['user_type'] != 'staff'){
				$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
			if($user_info['user_type'] != 'company'){
				if(!in_array('product_category1', staff_role_resource())) {
					$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
					return redirect()->to(site_url('erp/desk'));
				}
			}
			
			$data['title'] = lang('Dashboard.xin_memory').' | '.$xin_system['application_name'];
			$data['path_url'] = 'cons_memory';
			$data['breadcrumbs'] = lang('Dashboard.xin_memory');
		
			$data['subview'] = view('erp/constants/key_memory_category', $data);
			return view('erp/layout/layout_main', $data); // page load
			}
	

	public function guarantees()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('product_category1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Inventory.xin_guarantee').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_guarantees';
		$data['breadcrumbs'] = lang('Inventory.xin_guarantee');

		$data['subview'] = view('erp/constants/key_guarantees', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	public function cheapest()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('product_category1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Inventory.xin_cheapest').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_cheapest';
		$data['breadcrumbs'] = lang('Inventory.xin_cheapest');

		$data['subview'] = view('erp/constants/key_cheapest', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function asset_brand()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('asset_brand1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_assets_brand';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_assets_brand', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function leave_type()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('leave_type1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_leave_type';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_leave_type', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function award_type()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('award_type1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_award_type';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_award_type', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function arrangement_type()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('travel_type1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_arrangement_type';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_arrangement_type', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function exit_type()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('exit_type1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_exit_type';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_exit_type', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function income_type()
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
			if(!in_array('dep_cat1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_income_type';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_income_type', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function expense_type()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('exp_cat1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_expense_type';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_expense_type', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function competencies()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('competency1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_competencies';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_competencies', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function goal_type()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('track_type1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_goal_type';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_goal_type', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function training_type()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('training_skill1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_training_type';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_training_type', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function case_type()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('case_type1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_case_type';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_case_type', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function tax_type()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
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
			if(!in_array('tax_type1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_tax_type';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_tax_type', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function jobs_categories()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_jobs_categories';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_jobs_categories', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function customers_group()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		//$AssetsModel = new AssetsModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Dashboard.xin_category').' | '.$xin_system['application_name'];
		$data['path_url'] = 'cons_customers_group';
		$data['breadcrumbs'] = lang('Dashboard.xin_category');

		$data['subview'] = view('erp/constants/key_customers_group', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	// record list
	public function assets_category_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','assets_category')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','assets_category')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('asset_cat3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('asset_cat4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('asset_cat3',staff_role_resource()) || in_array('asset_cat4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function products_category_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','product_category')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','product_category')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('product_category3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('product_category4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('product_category3',staff_role_resource()) || in_array('product_category4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
			);	
			
		}
          $output = array(
               //"draw" => $draw,
			   "data" => $data
            );
          echo json_encode($output);
          exit();
    }

	public function ukuran_layar_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','ukuran_layar')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','ukuran_layar')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('product_category3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('product_category4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('product_category3',staff_role_resource()) || in_array('product_category4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
			);	
			
		}
          $output = array(
               //"draw" => $draw,
			   "data" => $data
            );
          echo json_encode($output);
          exit();
    }
	public function biaya_kirim_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$UsersModel = new UsersModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
		\App\Libraries\ShippingTiers::ensureColumn();
		$category = $ConstantsModel->where('company_id', $company_id)
			->where('type', 'biaya_kirim')
			->orderBy('min_km', 'ASC')
			->orderBy('constants_id', 'ASC')
			->findAll();

		$data = array();
		
		foreach($category as $r) {
			$can_edit = (in_array('product_category3', staff_role_resource()) || in_array('rental_shipping', staff_role_resource()) || $user_info['user_type'] == 'company');
			$can_delete = (in_array('product_category4', staff_role_resource()) || in_array('rental_shipping', staff_role_resource()) || $user_info['user_type'] == 'company');

			$edit = $can_edit ? '<button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light btn-edit-biaya mr-1" title="'.lang('Main.xin_edit').'" data-field_id="'. uencode($r['constants_id']) . '" data-min_km="'.(float)$r['min_km'].'" data-max_km="'.(float)$r['max_km'].'" data-name="'.esc($r['category_name']).'" data-cost1="'.(int)$r['field_one'].'" data-cost2="'.(int)$r['field_two'].'" data-jenis="'.\App\Libraries\ShippingTiers::normalize($r['jenis_penyewa'] ?? 'semua').'"><i class="feather icon-edit"></i></button>' : '';

			$delete = $can_delete ? '<button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" title="'.lang('Main.xin_delete').'" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button>' : '';

			$combhr = $edit . $delete;

			$minKm = (float)($r['min_km'] ?? 0);
			$maxKm = (float)($r['max_km'] ?? 0);
			$label = !empty($r['category_name']) ? esc($r['category_name']) : "{$minKm} - {$maxKm} km";

			$range_badge = '<div class="d-flex align-items-center">'
				. '<span class="badge badge-light-primary mr-2" style="font-size:12px;font-weight:600;padding:5px 8px;"><i class="feather icon-navigation mr-1"></i>' . $minKm . ' - ' . $maxKm . ' km</span>'
				. '<span class="font-weight-bold text-dark">' . $label . '</span>'
				. '</div>';

			$cost_antar = '<span class="text-primary font-weight-bold" style="font-size:13px;"><i class="feather icon-arrow-right-circle mr-1"></i>' . ((int)$r['field_one'] > 0 ? 'Rp ' . number_format((int)$r['field_one'], 0, ',', '.') : 'Gratis (Rp 0)') . '</span>';
			$cost_jemput = '<span class="text-success font-weight-bold" style="font-size:13px;"><i class="feather icon-repeat mr-1"></i>' . ((int)$r['field_two'] > 0 ? 'Rp ' . number_format((int)$r['field_two'], 0, ',', '.') : 'Gratis (Rp 0)') . '</span>';

			$jenisR = \App\Libraries\ShippingTiers::normalize($r['jenis_penyewa'] ?? 'semua');
			$jenisBadges = [
				'semua'      => '<span class="badge badge-light-secondary" style="font-size:12px;padding:5px 8px;"><i class="feather icon-users mr-1"></i>Semua</span>',
				'pribadi'    => '<span class="badge badge-light-info" style="font-size:12px;padding:5px 8px;"><i class="feather icon-user mr-1"></i>Pribadi</span>',
				'perusahaan' => '<span class="badge badge-light-warning" style="font-size:12px;padding:5px 8px;"><i class="feather icon-briefcase mr-1"></i>Perusahaan</span>',
			];
			$jenis_badge = $jenisBadges[$jenisR];

			$data[] = array(
				$range_badge,
				$jenis_badge,
				$cost_antar,
				$cost_jemput,
				$combhr
			);
		}
		$output = array(
			"data" => $data
		);
		echo json_encode($output);
		exit();
	}

	public function storage_list() {

        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if(!$session->has('sup_username')){
            return redirect()->to(site_url('erp/login'));
        }		
        $RolesModel = new RolesModel();
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        $ConstantsModel = new ConstantsModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if($user_info['user_type'] == 'staff'){
            $category = $ConstantsModel->where('company_id', $user_info['company_id'])
                ->where('type', 'storage')
                ->orderBy('constants_id', 'ASC')
                ->findAll();
        } else {
            $category = $ConstantsModel->where('company_id', $usession['sup_user_id'])
                ->where('type', 'storage')
                ->orderBy('constants_id', 'ASC')
                ->findAll();
        }
        $data = array();
        foreach($category as $r) {
            if(in_array('product_category3', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'">
                    <button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" 
                        data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '">
                        <i class="feather icon-edit"></i>
                    </button></span>';
            } else {
                $edit = '';
            }
            if(in_array('product_category4', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'">
                    <button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" 
                        data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '">
                        <i class="feather icon-trash-2"></i>
                    </button></span>';
            } else {
                $delete = '';
            }
            
            $created_at = set_date_format($r['created_at']);
            $combhr = $edit.$delete;
            if(in_array('product_category3', staff_role_resource()) || in_array('product_category4', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $category_name = '
                    '.$r['category_name'].'
                    <div class="overlay-edit">
                        '.$combhr.'
                    </div>
                ';
            } else {
                $category_name = $r['category_name'];
            }
            $data[] = array(
                $category_name,
                $created_at
            );	
        }
        $output = array(
            "data" => $data
        );
        echo json_encode($output);
        exit();
    }

	public function ram_list() {

        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if(!$session->has('sup_username')){
            return redirect()->to(site_url('erp/login'));
        }		
        $RolesModel = new RolesModel();
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        $ConstantsModel = new ConstantsModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if($user_info['user_type'] == 'staff'){
            $category = $ConstantsModel->where('company_id', $user_info['company_id'])
                ->where('type', 'ram')
                ->orderBy('constants_id', 'ASC')
                ->findAll();
        } else {
            $category = $ConstantsModel->where('company_id', $usession['sup_user_id'])
                ->where('type', 'ram')
                ->orderBy('constants_id', 'ASC')
                ->findAll();
        }
        $data = array();
        foreach($category as $r) {
            if(in_array('product_category3', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'">
                    <button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" 
                        data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '">
                        <i class="feather icon-edit"></i>
                    </button></span>';
            } else {
                $edit = '';
            }
            if(in_array('product_category4', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'">
                    <button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" 
                        data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '">
                        <i class="feather icon-trash-2"></i>
                    </button></span>';
            } else {
                $delete = '';
            }
            
            $created_at = set_date_format($r['created_at']);
            $combhr = $edit.$delete;
            if(in_array('product_category3', staff_role_resource()) || in_array('product_category4', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $category_name = '
                    '.$r['category_name'].'
                    <div class="overlay-edit">
                        '.$combhr.'
                    </div>
                ';
            } else {
                $category_name = $r['category_name'];
            }
            $data[] = array(
                $category_name,
                $created_at
            );	
        }
        $output = array(
            "data" => $data
        );
        echo json_encode($output);
        exit();
    }

	public function memory_list() {

        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if(!$session->has('sup_username')){
            return redirect()->to(site_url('erp/login'));
        }		
        $RolesModel = new RolesModel();
        $UsersModel = new UsersModel();
        $SystemModel = new SystemModel();
        $ConstantsModel = new ConstantsModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if($user_info['user_type'] == 'staff'){
            $category = $ConstantsModel->where('company_id', $user_info['company_id'])
                ->where('type', 'memory')
                ->orderBy('constants_id', 'ASC')
                ->findAll();
        } else {
            $category = $ConstantsModel->where('company_id', $usession['sup_user_id'])
                ->where('type', 'memory')
                ->orderBy('constants_id', 'ASC')
                ->findAll();
        }
        $data = array();
        foreach($category as $r) {
            if(in_array('product_category3', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'">
                    <button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" 
                        data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '">
                        <i class="feather icon-edit"></i>
                    </button></span>';
            } else {
                $edit = '';
            }
            if(in_array('product_category4', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'">
                    <button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" 
                        data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '">
                        <i class="feather icon-trash-2"></i>
                    </button></span>';
            } else {
                $delete = '';
            }
            
            $created_at = set_date_format($r['created_at']);
            $combhr = $edit.$delete;
            if(in_array('product_category3', staff_role_resource()) || in_array('product_category4', staff_role_resource()) || $user_info['user_type'] == 'company') {
                $category_name = '
                    '.$r['category_name'].'
                    <div class="overlay-edit">
                        '.$combhr.'
                    </div>
                ';
            } else {
                $category_name = $r['category_name'];
            }
            $data[] = array(
                $category_name,
                $created_at
            );	
        }
        $output = array(
            "data" => $data
        );
        echo json_encode($output);
        exit();
    }

	public function guarantees_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','guarantee')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','guarantee')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('product_category3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('product_category4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			$raw_type = trim($r['field_one']);
			if ($raw_type === '' || strtolower($raw_type) === 'null') {
				$type_display = '';
			} else {
				$type_display = $raw_type;
			}

			// Status Jaminan (field_two: wajib / opsional)
			$raw_status = strtolower(trim($r['field_two'] ?? ''));
			if ($raw_status === 'wajib') {
				$status_badge = '<span class="badge badge-light-danger">Wajib</span>';
			} elseif ($raw_status === 'opsional') {
				$status_badge = '<span class="badge badge-light-success">Opsional</span>';
			} else {
				$status_badge = '<span class="badge badge-light-secondary">-</span>';
			}

			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('product_category3',staff_role_resource()) || in_array('product_category4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$type_display,
				$status_badge,
				$created_at
			);	
			
		}
          $output = array(
               //"draw" => $draw,
			   "data" => $data
            );
          echo json_encode($output);
          exit();
    }

	public function cheapest_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','cheapest')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','cheapest')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('product_category3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('product_category4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			$raw_type = trim($r['field_one']);
			if ($raw_type === '' || strtolower($raw_type) === 'null') {
				$type_display = '';
			} else {
				$type_display = $raw_type;
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('product_category3',staff_role_resource()) || in_array('product_category4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$type_display,
				$created_at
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
	public function arrangement_type_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','travel_type')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','travel_type')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('travel_type3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('travel_type4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('travel_type3',staff_role_resource()) || in_array('travel_type4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function exit_type_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','exit_type')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','exit_type')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('exit_type3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('exit_type4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('exit_type3',staff_role_resource()) || in_array('exit_type4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function income_type_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','income_type')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','income_type')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('dep_cat3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('dep_cat4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('dep_cat3',staff_role_resource()) || in_array('dep_cat4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function expense_type_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','expense_type')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','expense_type')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('exp_cat3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('exp_cat4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('exp_cat3',staff_role_resource()) || in_array('exp_cat4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function competencies_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$DesignationModel = new \App\Models\DesignationModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','competencies')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','competencies')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('competency3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '" data-comp_option="competencies"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('competency4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}

			// Designation bisa single ID, comma-separated, atau JSON array (multiple)
			$desigRaw = $r['designation_id'] ?? '';
			$desigIds = [];
			if (!empty($desigRaw)) {
				$decoded = json_decode($desigRaw, true);
				if (is_array($decoded)) {
					$desigIds = array_map('intval', $decoded);
				} elseif (strpos($desigRaw, ',') !== false) {
					$desigIds = array_filter(array_map('intval', explode(',', $desigRaw)));
				} else {
					$val = (int)$desigRaw;
					if ($val > 0) {
						$desigIds = [$val];
					}
				}
			}
			$desigBadges = '';
			foreach ($desigIds as $did) {
				if ($did <= 0) continue;
				$d = $DesignationModel->where('designation_id', (int)$did)->first();
				if ($d) {
					$desigBadges .= '<span style="display:inline-block;background:#EEF2FF;color:#3730A3;border:1px solid #C7D2FE;border-radius:4px;font-size:11px;padding:2px 7px;margin:1px 2px;">'
						. esc($d['designation_name']) . '</span>';
				}
			}
			if (!$desigBadges) $desigBadges = '<span class="text-muted">—</span>';

			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('competency3',staff_role_resource()) || in_array('competency4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				// Overlay-edit di kolom Designation (bukan Category)
				$designation_col = '
					<div style="position:relative;">
						'.$desigBadges.'
						<div class="overlay-edit">
							'.$combhr.'
						</div>
					</div>
				';
			} else {
				$designation_col = $desigBadges;
			}
			$data[] = array(
				$designation_col,
				$r['category_name']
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
	public function org_competencies_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$DesignationModel = new \App\Models\DesignationModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','competencies2')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','competencies2')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('competency3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '" data-comp_option="competencies2"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('competency4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$desigRaw2 = $r['designation_id'] ?? '';
			$desigIds2 = [];
			if (!empty($desigRaw2)) {
				$decoded2 = json_decode($desigRaw2, true);
				if (is_array($decoded2)) {
					$desigIds2 = array_map('intval', $decoded2);
				} elseif (strpos($desigRaw2, ',') !== false) {
					$desigIds2 = array_filter(array_map('intval', explode(',', $desigRaw2)));
				} else {
					$val2 = (int)$desigRaw2;
					if ($val2 > 0) {
						$desigIds2 = [$val2];
					}
				}
			}
			$desigBadges2 = '';
			foreach ($desigIds2 as $did2) {
				if ($did2 <= 0) continue;
				$d2 = $DesignationModel->where('designation_id', (int)$did2)->first();
				if ($d2) {
					$desigBadges2 .= '<span style="display:inline-block;background:#EEF2FF;color:#3730A3;border:1px solid #C7D2FE;border-radius:4px;font-size:11px;padding:2px 7px;margin:1px 2px;">'
						. esc($d2['designation_name']) . '</span>';
				}
			}
			if (!$desigBadges2) $desigBadges2 = '<span class="text-muted">—</span>';

			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('competency3',staff_role_resource()) || in_array('competency4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$designation_col2 = '
					<div style="position:relative;">
						'.$desigBadges2.'
						<div class="overlay-edit">
							'.$combhr.'
						</div>
					</div>
				';
			} else {
				$designation_col2 = $desigBadges2;
			}
			$data[] = array(
				$designation_col2,
				$r['category_name']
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
	public function goal_type_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','goal_type')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','goal_type')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('track_type3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('track_type4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('track_type3',staff_role_resource()) || in_array('track_type4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function training_type_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','training_type')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','training_type')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('training_skill3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('training_skill4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('training_skill3',staff_role_resource()) || in_array('training_skill4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function case_type_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','warning_type')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','warning_type')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('case_type3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('case_type4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('case_type3',staff_role_resource()) || in_array('case_type4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function tax_type_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','tax_type')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','tax_type')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('tax_type3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('tax_type4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$field_one = number_to_currency($r['field_one'], $xin_system['default_currency'],null,0);
			if($r['field_two']=='fixed'){
				$_type = lang('Employees.xin_title_tax_fixed');
			} else {
				$_type = lang('Employees.xin_title_tax_percent');
			}
			$combhr = $edit.$delete;
			if(in_array('tax_type3',staff_role_resource()) || in_array('tax_type4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$field_one,
				$_type,
				$created_at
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
	public function jobs_categories_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','jobs_categories')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','jobs_categories')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('erp9',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('erp10',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('erp9',staff_role_resource()) || in_array('erp10',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function customers_group_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','customers_group')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','customers_group')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('erp9',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('erp10',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('erp9',staff_role_resource()) || in_array('erp10',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function leave_type_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','leave_type')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','leave_type')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('leave_type3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('leave_type4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			if($r['field_two'] == 1){
				$is_require = lang('Main.xin_yes');
			} else {
				$is_require = lang('Main.xin_no');
			}
			$combhr = $edit.$delete;
			if(in_array('leave_type3',staff_role_resource()) || in_array('leave_type4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$r['field_one'],
				$is_require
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
	public function award_type_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','award_type')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','award_type')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('award_type3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('award_type4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('award_type3',staff_role_resource()) || in_array('award_type4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			//$combhr = $edit.$delete;	
			$data[] = array(
				$category_name,
				$created_at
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
	public function assets_brand_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ConstantsModel = new ConstantsModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$category = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','assets_brand')->orderBy('constants_id', 'ASC')->findAll();
		} else {
			$category = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','assets_brand')->orderBy('constants_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($category as $r) {
			  
			if(in_array('asset_brand3',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_edit').'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" data-toggle="modal" data-target=".view-modal-data" data-field_id="'. uencode($r['constants_id']) . '"><i class="feather icon-edit"></i></button></span>';
			} else {
				$edit = '';
			}
			if(in_array('asset_brand4',staff_role_resource()) || $user_info['user_type'] == 'company') { //edit
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['constants_id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
			$created_at = set_date_format($r['created_at']);
			$combhr = $edit.$delete;
			if(in_array('asset_brand3',staff_role_resource()) || in_array('asset_brand4',staff_role_resource()) || $user_info['user_type'] == 'company') {
				$category_name = '
					'.$r['category_name'].'
					<div class="overlay-edit">
						'.$combhr.'
					</div>
				';
					 			  				
			} else {
				$category_name = $r['category_name'];
			}
			$data[] = array(
				$category_name,
				$created_at
			);	
			
		}
          $output = array(
               //"draw" => $draw,
			   "data" => $data
            );
          echo json_encode($output);
          exit();
    }
	// read record
	public function read_asset_category()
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
			return view('erp/constants/dialog_assets_category', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_product_category()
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
			return view('erp/constants/dialog_product_category', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}

	public function read_ukuran_layar()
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
			return view('erp/constants/dialog_product_category', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}

public function read_biaya_kirim()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->getGet('field_id');
		if ($request->getGet('format') === 'json') {
			$ConstantsModel = new ConstantsModel();
			$row = $ConstantsModel->where('constants_id', udecode($id))->first();
			if ($row) {
				return $this->response->setJSON([
					'status' => true,
					'data'   => [
						'constants_id' => uencode($row['constants_id']),
						'name'         => $row['category_name'],
						'min_km'       => (float)($row['min_km'] ?? 0),
						'max_km'       => (float)($row['max_km'] ?? 0),
						'field_one'    => (int)($row['field_one'] ?? 0),
						'field_two'    => (int)($row['field_two'] ?? 0)
					]
				]);
			}
			return $this->response->setJSON(['status' => false, 'error' => 'Data tidak ditemukan']);
		}
		$data = [
			'field_id' => $id,
		];
		return view('erp/constants/dialog_biaya_kirim', $data);
	}


	public function read_storage()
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
            return view('erp/constants/dialog_storage_category', $data);
        } else {
            return redirect()->to(site_url('erp/login'));
        }
    }

	public function read_ram()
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
            return view('erp/constants/dialog_ram', $data);
        } else {
            return redirect()->to(site_url('erp/login'));
        }
    }

	public function read_memory()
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
            return view('erp/constants/dialog_memory', $data);
        } else {
            return redirect()->to(site_url('erp/login'));
        }
    }


	public function read_guarantees()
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
			return view('erp/constants/dialog_guarantees', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}

	public function read_cheapest()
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
			return view('erp/constants/dialog_cheapest', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_leave_type()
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
			return view('erp/constants/dialog_leave_type', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_award_type()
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
			return view('erp/constants/dialog_award_type', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_asset_brand()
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
			return view('erp/constants/dialog_assets_brand', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_arrangement_type()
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
			return view('erp/constants/dialog_arrangement_type', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_exit_type()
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
			return view('erp/constants/dialog_exit_type', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_income_type()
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
			return view('erp/constants/dialog_income_type', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_expense_type()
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
			return view('erp/constants/dialog_expense_type', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_competencies()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		$id          = $request->getGet('field_id');
		$data_option = $request->getGet('data_option') ?? 'competencies';
		$data = [
			'field_id'    => $id,
			'data_option' => $data_option,
		];
		return view('erp/constants/dialog_competencies', $data);
	}
	// read record
	public function read_goal_type()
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
			return view('erp/constants/dialog_goal_type', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_training_type()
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
			return view('erp/constants/dialog_training_type', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_case_type()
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
			return view('erp/constants/dialog_case_type', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_tax_type()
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
			return view('erp/constants/dialog_tax_type', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_jobs_categories()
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
			return view('erp/constants/dialog_jobs_categories', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// read record
	public function read_customers_group()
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
			return view('erp/constants/dialog_customers_group', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// |||add record|||
	public function add_category() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$ConstantsModel = new ConstantsModel();
				
				// Validate unique category name for the company
				$check = $ConstantsModel->where('company_id', $company_id)
				                        ->where('type', 'assets_category')
				                        ->where('category_name', $name)
				                        ->first();
				if ($check) {
					$Return['error'] = 'Nama kategori sudah terdaftar.';
					$this->output($Return);
					exit;
				}

				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'assets_category',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Asset.xin_success_assets_category_added');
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
	public function add_product_category() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'product_category',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Asset.ci_product_category_added_msg');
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

	public function add_ukuran_layar() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'ukuran_layar',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Asset.ci_product_category_added_msg');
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

	public function add_biaya_kirim() {
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();

			$min_km = (float)str_replace(',', '.', $this->request->getPost('min_km') ?? 0);
			$max_km = (float)str_replace(',', '.', $this->request->getPost('max_km') ?? 0);
			$name   = trim($this->request->getPost('name', FILTER_SANITIZE_STRING) ?? '');
			$cost_antar  = (int)str_replace(['.', ','], '', $this->request->getPost('field_one') ?? 0);
			$cost_jemput = (int)str_replace(['.', ','], '', $this->request->getPost('field_two') ?? 0);
			$jenis_penyewa = \App\Libraries\ShippingTiers::normalize($this->request->getPost('jenis_penyewa'));
			// Tarif boleh 0 (gratis), tetapi tidak boleh kosong / negatif
			$rawAntar   = trim((string)$this->request->getPost('field_one'));
			$rawJemput  = trim((string)$this->request->getPost('field_two'));

			if ($max_km <= 0 || $max_km < $min_km) {
				$Return['error'] = 'Batas jarak maksimal (km) harus lebih besar atau sama dengan jarak minimal.';
				$this->output($Return);
				exit;
			}
			if ($rawAntar === '' || $cost_antar < 0) {
				$Return['error'] = 'Tarif Antar Saja wajib diisi (isi 0 jika gratis).';
				$this->output($Return);
				exit;
			}
			if ($rawJemput === '' || $cost_jemput < 0) {
				$Return['error'] = 'Tarif Antar & Jemput wajib diisi (isi 0 jika gratis).';
				$this->output($Return);
				exit;
			}
			if (empty($name)) {
				$name = $min_km . ' - ' . $max_km . ' km';
			}

			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

			$data = [
				'company_id'    => $company_id,
				'category_name' => $name,
				'type'          => 'biaya_kirim',
				'field_one'     => (string)$cost_antar,
				'field_two'     => (string)$cost_jemput,
				'min_km'        => $min_km,
				'max_km'        => $max_km,
				'jenis_penyewa' => $jenis_penyewa,
				'created_at'    => date('d-m-Y H:i:s')
			];
			\App\Libraries\ShippingTiers::ensureColumn();
			$ConstantsModel = new ConstantsModel();
			$result = $ConstantsModel->insert($data);	
			$Return['csrf_hash'] = csrf_hash();	
			if ($result) {
				$Return['result'] = 'Biaya kirim berhasil ditambahkan.';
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

	public function update_biaya_kirim() {
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if (!$session->has('sup_username')) {
			return redirect()->to(site_url('erp/login'));
		}
		$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
		$Return['csrf_hash'] = csrf_hash();

		$id = udecode($this->request->getPost('token'));
		$min_km = (float)str_replace(',', '.', $this->request->getPost('min_km') ?? 0);
		$max_km = (float)str_replace(',', '.', $this->request->getPost('max_km') ?? 0);
		$name   = trim($this->request->getPost('name', FILTER_SANITIZE_STRING) ?? '');
		$cost_antar  = (int)str_replace(['.', ','], '', $this->request->getPost('field_one') ?? 0);
		$cost_jemput = (int)str_replace(['.', ','], '', $this->request->getPost('field_two') ?? 0);
		$jenis_penyewa = \App\Libraries\ShippingTiers::normalize($this->request->getPost('jenis_penyewa'));
		// Tarif boleh 0 (gratis), tetapi tidak boleh kosong / negatif
		$rawAntar   = trim((string)$this->request->getPost('field_one'));
		$rawJemput  = trim((string)$this->request->getPost('field_two'));

		if ($max_km <= 0 || $max_km < $min_km) {
			$Return['error'] = 'Batas jarak maksimal (km) harus lebih besar atau sama dengan jarak minimal.';
			$this->output($Return);
			exit;
		}
		if ($rawAntar === '' || $cost_antar < 0) {
			$Return['error'] = 'Tarif Antar Saja wajib diisi (isi 0 jika gratis).';
			$this->output($Return);
			exit;
		}
		if ($rawJemput === '' || $cost_jemput < 0) {
			$Return['error'] = 'Tarif Antar & Jemput wajib diisi (isi 0 jika gratis).';
			$this->output($Return);
			exit;
		}
		if (empty($name)) {
			$name = $min_km . ' - ' . $max_km . ' km';
		}

		$data = [
			'category_name' => $name,
			'field_one'     => (string)$cost_antar,
			'field_two'     => (string)$cost_jemput,
			'min_km'        => $min_km,
			'max_km'        => $max_km,
			'jenis_penyewa' => $jenis_penyewa,
		];
		\App\Libraries\ShippingTiers::ensureColumn();
		$ConstantsModel = new ConstantsModel();
		$ConstantsModel->update($id, $data);
		$Return['csrf_hash'] = csrf_hash();
		$Return['result'] = 'Biaya kirim berhasil diperbarui.';
		$this->output($Return);
		exit;
	}


	public function add_storage() {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');	
        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
            $Return['csrf_hash'] = csrf_hash();
            // Set rules
            $rules = [
                'name' => [
                    'rules'  => 'required',
                    'errors' => [
                        'required' => lang('Asset.xin_error_cat_name_field')
                    ]
                ]
            ];
            if(!$this->validate($rules)){
                $ruleErrors = [
                    "name" => $validation->getError('name')
                ];
                foreach($ruleErrors as $err){
                    $Return['error'] = $err;
                    if($Return['error'] != ''){
                        $this->output($Return);
                    }
                }
            } else {
                $name = $this->request->getPost('name', FILTER_SANITIZE_STRING);			
                $UsersModel = new UsersModel();
                $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
                if($user_info['user_type'] == 'staff'){
                    $company_id = $user_info['company_id'];
                } else {
                    $company_id = $usession['sup_user_id'];
                }
                $data = [
                    'company_id'   => $company_id,
                    'category_name' => $name,
                    'type'         => 'storage',
                    'field_one'    => 'Null',
                    'field_two'    => 'Null',
                    'created_at'   => date('d-m-Y h:i:s')
                ];
                $ConstantsModel = new ConstantsModel();
                $result = $ConstantsModel->insert($data);	
                $Return['csrf_hash'] = csrf_hash();	
                if ($result == TRUE) {
                    $Return['result'] = lang('Asset.ci_storage_added_msg');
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

	public function add_ram() {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');	
        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
            $Return['csrf_hash'] = csrf_hash();
            // Set rules
            $rules = [
                'name' => [
                    'rules'  => 'required',
                    'errors' => [
                        'required' => lang('Asset.xin_error_cat_name_field')
                    ]
                ]
            ];
            if(!$this->validate($rules)){
                $ruleErrors = [
                    "name" => $validation->getError('name')
                ];
                foreach($ruleErrors as $err){
                    $Return['error'] = $err;
                    if($Return['error'] != ''){
                        $this->output($Return);
                    }
                }
            } else {
                $name = $this->request->getPost('name', FILTER_SANITIZE_STRING);			
                $UsersModel = new UsersModel();
                $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
                if($user_info['user_type'] == 'staff'){
                    $company_id = $user_info['company_id'];
                } else {
                    $company_id = $usession['sup_user_id'];
                }
                $data = [
                    'company_id'   => $company_id,
                    'category_name' => $name,
                    'type'         => 'ram',
                    'field_one'    => 'Null',
                    'field_two'    => 'Null',
                    'created_at'   => date('d-m-Y h:i:s')
                ];
                $ConstantsModel = new ConstantsModel();
                $result = $ConstantsModel->insert($data);	
                $Return['csrf_hash'] = csrf_hash();	
                if ($result == TRUE) {
                    $Return['result'] = lang('Asset.ci_storage_added_msg');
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

	public function add_memory() {
        $validation = \Config\Services::validation();
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        $usession = $session->get('sup_username');	
        if ($this->request->getPost('type') === 'add_record') {
            $Return = array('result' => '', 'error' => '', 'csrf_hash' => '');
            $Return['csrf_hash'] = csrf_hash();
            // Set rules
            $rules = [
                'name' => [
                    'rules'  => 'required',
                    'errors' => [
                        'required' => lang('Asset.xin_error_cat_name_field')
                    ]
                ]
            ];
            if(!$this->validate($rules)){
                $ruleErrors = [
                    "name" => $validation->getError('name')
                ];
                foreach($ruleErrors as $err){
                    $Return['error'] = $err;
                    if($Return['error'] != ''){
                        $this->output($Return);
                    }
                }
            } else {
                $name = $this->request->getPost('name', FILTER_SANITIZE_STRING);			
                $UsersModel = new UsersModel();
                $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
                if($user_info['user_type'] == 'staff'){
                    $company_id = $user_info['company_id'];
                } else {
                    $company_id = $usession['sup_user_id'];
                }
                $data = [
                    'company_id'   => $company_id,
                    'category_name' => $name,
                    'type'         => 'memory',
                    'field_one'    => 'Null',
                    'field_two'    => 'Null',
                    'created_at'   => date('d-m-Y h:i:s')
                ];
                $ConstantsModel = new ConstantsModel();
                $result = $ConstantsModel->insert($data);	
                $Return['csrf_hash'] = csrf_hash();	
                if ($result == TRUE) {
                    $Return['result'] = lang('Asset.ci_memory_added_msg');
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


	public function add_guarantees() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);		
				$field_one = $this->request->getPost('field_one', FILTER_SANITIZE_STRING);	
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$status_jaminan = $this->request->getPost('status_jaminan', FILTER_SANITIZE_STRING);
				$data = [
					'company_id'    => $company_id,
					'category_name' => $name,
					'type'          => 'guarantee',
					'field_one'     => $field_one,
					'field_two'     => in_array($status_jaminan, ['wajib','opsional']) ? $status_jaminan : 'opsional',
					'created_at'    => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Asset.xin_success_guarantee_added');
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

	public function add_cheapest() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);		
				$field_one = $this->request->getPost('field_one', FILTER_SANITIZE_STRING);	
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'cheapest',
					'field_one'  => $field_one,
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Asset.xin_success_product_added');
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
	public function add_award_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_award_type_field_error')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'award_type',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_award_type_added_msg');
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
	public function add_brand() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_brand_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$ConstantsModel = new ConstantsModel();
				
				// Validate unique brand name for the company
				$check = $ConstantsModel->where('company_id', $company_id)
				                        ->where('type', 'assets_brand')
				                        ->where('category_name', $name)
				                        ->first();
				if ($check) {
					$Return['error'] = 'Nama brand sudah terdaftar.';
					$this->output($Return);
					exit;
				}

				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'assets_brand',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_brand_added_msg');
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
	public function add_leave_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_leave_type_field_error')
					]
				],
				'days_per_year' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name'),
					"days_per_year" => $validation->getError('days_per_year')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);		
				$days_per_year = $this->request->getPost('days_per_year',FILTER_SANITIZE_STRING);	
				$requires_approval = $this->request->getPost('requires_approval',FILTER_SANITIZE_STRING);		
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'leave_type',
					'field_one'  => $days_per_year,
					'field_two'  => $requires_approval,
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_leave_type_added_msg');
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
	public function add_arrangement_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_arrangement_type_field_error')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'travel_type',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_arrangement_type_added_msg');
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
	public function add_income_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'income_type',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_category_added_msg');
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
	public function add_expense_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'expense_type',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_category_added_msg');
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
	public function add_competencies() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);	
				// Multiple designation — simpan sebagai JSON array
				$desigArr = $this->request->getPost('designation_id') ?? [];
				if (!is_array($desigArr)) $desigArr = !empty($desigArr) ? [$desigArr] : [];
				$cleanDesig = array_values(array_filter(array_map('intval', $desigArr), function($id) { return $id > 0; }));
				$designation_id = !empty($cleanDesig) ? json_encode($cleanDesig) : null;
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$weight = $this->request->getPost('weight', FILTER_SANITIZE_STRING);
				$weight = (is_numeric($weight) && $weight > 0) ? (string) $weight : '1';
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'competencies',
					'designation_id' => $designation_id,
					'field_one'  => 'Null',
					'field_two'  => $weight,
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_category_added_msg');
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
	public function add_competencies2() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$desigArr2 = $this->request->getPost('designation_id') ?? [];
				if (!is_array($desigArr2)) $desigArr2 = !empty($desigArr2) ? [$desigArr2] : [];
				$cleanDesig2 = array_values(array_filter(array_map('intval', $desigArr2), function($id) { return $id > 0; }));
				$designation_id2 = !empty($cleanDesig2) ? json_encode($cleanDesig2) : null;
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$weight2 = $this->request->getPost('weight', FILTER_SANITIZE_STRING);
				$weight2 = (is_numeric($weight2) && $weight2 > 0) ? (string) $weight2 : '1';
				$data = [
					'company_id'     => $company_id,
					'category_name'  => $name,
					'type'           => 'competencies2',
					'designation_id' => $designation_id2,
					'field_one'      => 'Null',
					'field_two'      => $weight2,
					'created_at'     => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_category_added_msg');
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
	public function add_goal_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_goal_type_field_error')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'goal_type',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_goal_type_added_msg');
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
	public function add_training_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_training_skills_field_error')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'training_type',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_training_skills_added_msg');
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
	public function add_case_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_case_type_field_error')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'warning_type',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_case_type_added_msg');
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
	public function add_jobs_categories() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'jobs_categories',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Asset.xin_success_assets_category_added');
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
	public function add_tax_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_tax_name_field_error')
					]
				],
				'fieldone' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_tax_rate_field_error')
					]
				],
				'fieldtwo' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_tax_type_field_error')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name'),
					"fieldone" => $validation->getError('fieldone'),
					"fieldtwo" => $validation->getError('fieldtwo')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);	
				$fieldone = $this->request->getPost('fieldone',FILTER_SANITIZE_STRING);	
				$fieldtwo = $this->request->getPost('fieldtwo',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'tax_type',
					'field_one'  => $fieldone,
					'field_two'  => $fieldtwo,
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_tax_type_added_msg');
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
	public function add_customers_group() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'customers_group',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Asset.xin_success_assets_category_added');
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
	public function add_exit_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_exit_type_field_error')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);			
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'company_id'  => $company_id,
					'category_name' => $name,
					'type'  => 'exit_type',
					'field_one'  => 'Null',
					'field_two'  => 'Null',
					'created_at' => date('d-m-Y h:i:s')
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_exit_type_added_msg');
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
	public function update_constants_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Asset.xin_error_cat_name_field')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);	
				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));	
				$field_one = $this->request->getPost('field_one', FILTER_SANITIZE_STRING);
				// designation_id handling
				$is_competency = $this->request->getPost('is_competency');
				$desigPost = $this->request->getPost('designation_id');
				if ($is_competency) {
					if (is_array($desigPost)) {
						$cleanDesig = array_values(array_filter(array_map('intval', $desigPost), function($id) { return $id > 0; }));
						$designation_id = !empty($cleanDesig) ? json_encode($cleanDesig) : null;
					} elseif (!empty($desigPost) && (int)$desigPost > 0) {
						$designation_id = json_encode([(int)$desigPost]);
					} else {
						$designation_id = null;
					}
				} elseif ($desigPost !== null) {
					if (is_array($desigPost)) {
						$cleanDesig = array_values(array_filter(array_map('intval', $desigPost), function($id) { return $id > 0; }));
						$designation_id = !empty($cleanDesig) ? json_encode($cleanDesig) : null;
					} else {
						$designation_id = $desigPost;
					}
				}
				$erp_constant = udecode($this->request->getPost('erp_constant',FILTER_SANITIZE_STRING));
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$status_jaminan = $this->request->getPost('status_jaminan', FILTER_SANITIZE_STRING);
				if ($is_competency) {
					// Kompetensi pakai field_two buat simpan Bobot (%), bukan status_jaminan
					$weight_edit = $this->request->getPost('weight', FILTER_SANITIZE_STRING);
					$field_two_val = (is_numeric($weight_edit) && $weight_edit > 0) ? (string) $weight_edit : '1';
				} else {
					$field_two_val = in_array($status_jaminan, ['wajib','opsional']) ? $status_jaminan : null;
				}
				$data = [
					'category_name'  => $name,
					'company_id'     => $company_id,
					'field_one'      => $field_one,
					'field_two'      => $field_two_val,
				];
				if ($is_competency || $desigPost !== null) {
					$data['designation_id'] = $designation_id;
				}
				$ConstantsModel = new ConstantsModel();
				
				// Validate unique brand name for the company when updating
				$existing_constant = $ConstantsModel->where('constants_id', $id)->first();
				if ($existing_constant && $existing_constant['type'] === 'assets_brand') {
					$check = $ConstantsModel->where('company_id', $company_id)
					                        ->where('type', 'assets_brand')
					                        ->where('category_name', $name)
					                        ->where('constants_id !=', $id)
					                        ->first();
					if ($check) {
						$Return['error'] = 'Nama brand sudah terdaftar.';
						$this->output($Return);
						exit;
					}
				}
				
				// Validate unique category name for the company when updating
				if ($existing_constant && $existing_constant['type'] === 'assets_category') {
					$check = $ConstantsModel->where('company_id', $company_id)
					                        ->where('type', 'assets_category')
					                        ->where('category_name', $name)
					                        ->where('constants_id !=', $id)
					                        ->first();
					if ($check) {
						$Return['error'] = 'Nama kategori sudah terdaftar.';
						$this->output($Return);
						exit;
					}
				}

				$result = $ConstantsModel->update($id,$data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_data_updated_msg');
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
	public function update_tax_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_tax_name_field_error')
					]
				],
				'fieldone' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_tax_rate_field_error')
					]
				],
				'fieldtwo' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_tax_type_field_error')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name'),
					"fieldone" => $validation->getError('fieldone'),
					"fieldtwo" => $validation->getError('fieldtwo')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);
				$fieldone = $this->request->getPost('fieldone',FILTER_SANITIZE_STRING);
				$fieldtwo = $this->request->getPost('fieldtwo',FILTER_SANITIZE_STRING);	
				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));	
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'category_name' => $name,
					'field_one'  => $fieldone,
					'field_two'  => $fieldtwo
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->update($id,$data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_tax_type_updated_msg');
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
	public function update_leave_type() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Success.xin_leave_type_field_error')
					]
				],
				'days_per_year' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name'),
					"days_per_year" => $validation->getError('days_per_year')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);
				$days_per_year = $this->request->getPost('days_per_year',FILTER_SANITIZE_STRING);	
				$requires_approval = $this->request->getPost('requires_approval',FILTER_SANITIZE_STRING);	
				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));	
				$UsersModel = new UsersModel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
				} else {
					$company_id = $usession['sup_user_id'];
				}
				$data = [
					'category_name' => $name,
					'field_one'  => $days_per_year,
					'field_two'  => $requires_approval,
				];
				$ConstantsModel = new ConstantsModel();
				$result = $ConstantsModel->update($id,$data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_leave_type_updated_msg');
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
	// delete record
	public function delete_type($token = null) {

		// Handle GET request — hapus langsung dari URL
		if ($this->request->getMethod() !== 'post' && $this->request->getMethod() !== 'delete') {
			if (!$token) return redirect()->to(site_url('erp/goal-type'));

			$session    = \Config\Services::session();
			$usession   = $session->get('sup_username');
			$UsersModel = new UsersModel();
			$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

			$id = udecode($token);
			$ConstantsModel = new ConstantsModel();
			$ConstantsModel->where('constants_id', $id)->where('company_id', $company_id)->delete($id);

			// Redirect ke halaman sebelumnya
			return redirect()->back();
		}

		if($this->request->getPost('type')=='delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token',FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$ConstantsModel = new ConstantsModel();
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if($user_info['user_type'] == 'staff'){
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$result = $ConstantsModel->where('constants_id', $id)->where('company_id', $company_id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_data_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
}
