<?php

namespace App\Controllers;

/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 *
 * @package CodeIgniter
 * @property \CodeIgniter\HTTP\IncomingRequest $request
 * @property \CodeIgniter\HTTP\ResponseInterface $response
 */

use CodeIgniter\Controller;

class BaseController extends Controller
{

	/**
	 * An array of helpers to be loaded automatically upon
	 * class instantiation. These helpers will be available
	 * to all other controllers that extend BaseController.
	 *
	 * @var array
	 */
	protected $helpers = ['form', 'html', 'inflector', 'number', 'security', 'text', 'url', 'string', 'main', 'filesystem', 'encrypt', 'timehr', 'activity_log'];

	/**
	 * Constructor.
	 */
	public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
	{
		parent::initController($request, $response, $logger);

		$session = \Config\Services::session();
		$locale = $session->get('lang') ?? 'en';
		$this->request->setLocale($locale);
		$usession = $session->get('sup_username');
		$language = \Config\Services::language();

		$UsersModel = new \App\Models\UsersModel();
		$SystemModel = new \App\Models\SystemModel();

		if (!empty($usession) && isset($usession['user_id'])) {
			$user_info = $UsersModel->where('user_id', $usession['user_id'])->first();

			if ($user_info) {
				if ($user_info['user_type'] == 'super_user') {
					$xin_system = $SystemModel->where('setting_id', 1)->first();
				} else {
					if (!function_exists('erp_company_settings')) {
						die('Fungsi erp_company_settings tidak ditemukan. Pastikan helper sudah di-load.');
					}
					$xin_system = erp_company_settings();
				}

				if (isset($xin_system['default_language'])) {
					$language->setLocale($xin_system['default_language']);
				}
				if (isset($xin_system['system_timezone'])) {
					date_default_timezone_set($xin_system['system_timezone']);
				}

				// Session lang overrides system default (use get() for CI4 compatibility)
				$sessionLang = $session->get('lang');
				if (!empty($sessionLang)) {
					$language->setLocale($sessionLang);
					$this->request->setLocale($sessionLang);
				}

				$user_info['activity_ranking'] = $UsersModel->getUserActivityRanking($user_info['user_id']);
				view()->setVar('user', $user_info);
			} else {
				log_message('error', 'User ID ' . $usession['user_id'] . ' tidak ditemukan di database.');
			}
		}
	}


	/*Function to set JSON output*/
	public function output($Return = array())
	{
		/*Set response header*/
		header("Access-Control-Allow-Origin: *");
		header("Content-Type: application/json; charset=UTF-8");
		/*Final JSON response*/
		exit(json_encode($Return));
	}
}
