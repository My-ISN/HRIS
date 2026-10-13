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

use CodeIgniter\I18n\Time;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\ProductsssModel;
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\MembershipModel;
use App\Models\CompanymembershipModel;

class Dashboard extends BaseController
{

	public function index()
	{
		$SystemModel = new SystemModel();
		$UsersModel = new UsersModel();
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$ProductModel = new ProductsssModel();
		try {
			$data['products'] = $ProductModel->findAll();
		} catch (\Exception $e) {
			log_message('error', 'Error fetching products: ' . $e->getMessage());
			$data['products'] = [];
		}

		$data['title'] = lang('Dashboard.dashboard_title') . ' | ' . $xin_system['application_name'];
		$data['path_url'] = 'dashboard';
		$MembershipModel = new MembershipModel();
		$CompanymembershipModel = new CompanymembershipModel();
		// check company membership plan expiry date
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		// [13 Okt 2026] Layout dashboard (khususnya layout_main_company -> default/header.php)
		// butuh $xin_system/$user_info; dulu tidak dikirim sehingga dashboard error 500.
		$data['xin_system'] = $xin_system;
		$data['user_info']  = $user_info;
		$data['subview'] = view('erp/dashboard/index', $data);
		return view('erp/layout/layout_main', $data); //page load
	}

	// set new language
	public function language($real_language = "")
	{
		$session = session();

		if (empty($_SERVER['HTTP_REFERER'])) {
			$session->setFlashdata('unauthorized_module', lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}

		$session->remove('lang');
		$session->set('lang', $real_language);

		// Set the actual locale in the request
		service('request')->setLocale($real_language);

		return redirect()->to($_SERVER['HTTP_REFERER']);
	}

	public function view($id = null)
	{
		$ProductModel = new ProductsssModel();
		$data['product'] = $ProductModel->find($id);
		return view('erp/dashboard/product_detail_modal', $data);
	}
}
