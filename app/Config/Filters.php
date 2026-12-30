<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\Honeypot;
use App\Filters\CheckLogin;
use App\Filters\Noauth;
use App\Filters\SuperAuth;
use App\Filters\CompanyAuth;
use App\Filters\LanguageFilter;

class Filters extends BaseConfig
{
	/**
	 * Configures aliases for Filter classes to
	 * make reading things nicer and simpler.
	 *
	 * @var array
	 */
	public $aliases = [
		'csrf'     => CSRF::class,
		'toolbar'  => DebugToolbar::class,
		'honeypot' => Honeypot::class,
		'checklogin' => CheckLogin::class,
		'noauth' => Noauth::class,
		'superauth' => SuperAuth::class,
		'companyauth' => CompanyAuth::class,
		'languagefilter' => \App\Filters\LanguageFilter::class,
		'mobile_maintenance' => \App\Filters\MobileMaintenance::class,
		'throttle' => \App\Filters\Throttle::class,
	];

	/**
	 * List of filter aliases that are always
	 * applied before and after every request.
	 *
	 * @var array
	 */
	public $globals = [
		'before' => [
			'honeypot',
			'csrf' => ['except' => ['api/*', 'mobileapi/*', 'erp/ai/*', 'erp/crm-leads/*', 'erp/todo/*', 'erp/reminders/*', 'rental-public/submit', 'rental-public/duitku-pay', 'rental-public/perpanjang/*', 'rental-public/edit/*', 'rental-public/calculate-shipping', 'erp/rental/calculate-shipping', 'rental-review/submit', 'erp/rentals/delete/*', 'erp/rentals/return-deposit/*', 'erp/update-header-color', 'iclock/*', 'erp/finger-sync/*', 'erp/budget/*', 'erp/bugs/*', 'erp/rental-reviews/*', 'webhook-wa', 'webhook-wa/process-batch', 'webhook-wa/*', 'erp/creative_ideas/quick_update_status', 'erp/bonus/*', 'erp/tasks/toggle_pin', 'flip/callback', 'duitku/callback', 'erp/hutang/*', 'erp/piutang/*', 'erp/referrals/*', 'erp/agent-approval/*', 'erp/kurir/*']],
			'languagefilter',
		],
		'after'  => [
			'toolbar',
			'honeypot'
		],
	];

	/**
	 * List of filter aliases that works on a
	 * particular HTTP method (GET, POST, etc.).
	 *
	 * Example:
	 * 'post' => ['csrf', 'throttle']
	 *
	 * @var array
	 */
	public $methods = [];

	/**
	 * List of filter aliases that should run on any
	 * before or after URI patterns.
	 *
	 * Example:
	 * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
	 *
	 * @var array
	 */
	public $filters = [
		'mobile_maintenance' => ['before' => ['mobileapi/*']],
		'throttle'           => ['before' => ['erp/login*', 'erp/auth*', 'mobileapi/login*', 'api/*']]
	];
}
