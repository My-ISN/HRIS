<?php

namespace Config;

// Create a new instance of our RouteCollection class.

$routes = Services::routes();

// ── PUBLIC ROUTES (tanpa login) ──
$routes->get('live', 'Live::index', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('rental-public', 'RentalPublic::form', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('rental-public/form', 'RentalPublic::form', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('sewa', 'RentalPublic::form', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('sewa-laptop', 'RentalPublic::form', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('ref/(:any)', 'RentalPublic::refRedirect/$1', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('r/(:any)', 'RentalPublic::refRedirect/$1', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('referral', 'Referrals::public_page', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('program-referral', 'Referrals::public_page', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('mitra-referral', 'Referrals::public_page', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('erp/my-referrals', 'Referrals::my_referrals', ['namespace' => 'App\\Controllers\\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'rental-public/calculate-shipping', 'RentalPublic::calculateShipping', ['namespace' => 'App\\Controllers\\Erp']);
$routes->match(['get', 'post'], 'erp/rental/calculate-shipping', 'RentalPublic::calculateShipping', ['namespace' => 'App\\Controllers\\Erp']);
$routes->post('rental-public/submit', 'RentalPublic::submit', ['namespace' => 'App\\Controllers\\Erp']);
$routes->post('rental-public/duitku-pay', 'RentalPublic::duitkuPay', ['namespace' => 'App\\Controllers\\Erp']);
// Perpanjangan sewa: klien lama cukup masukkan nomor HP (permintaan Owner, 13 Nov 2026)
$routes->get('rental-public/perpanjang', 'RentalPublic::formPerpanjang', ['namespace' => 'App\\Controllers\\Erp']);
$routes->post('rental-public/perpanjang/lookup', 'RentalPublic::lookupPerpanjang', ['namespace' => 'App\\Controllers\\Erp']);
$routes->post('rental-public/perpanjang/submit', 'RentalPublic::submitPerpanjangan', ['namespace' => 'App\\Controllers\\Erp']);
// Edit data penyewa mandiri setelah input nomor HP (Task #6012)
$routes->get('rental-public/edit', 'RentalPublic::formEdit', ['namespace' => 'App\\Controllers\\Erp']);
$routes->post('rental-public/edit/lookup', 'RentalPublic::lookupEdit', ['namespace' => 'App\\Controllers\\Erp']);
$routes->post('rental-public/edit/update', 'RentalPublic::updateEdit', ['namespace' => 'App\\Controllers\\Erp']);
$routes->match(['get', 'post'], 'rental-public/check-nik', 'RentalPublic::checkNik', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('rental-public/getPriceByDuration', 'RentalPublic::getPriceByDuration', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('writable/uploads/(:any)/(:any)', 'RentalPublic::serveFile/$1/$2', ['namespace' => 'App\\Controllers\\Erp']);
// Review / Feedback Pelanggan (PUBLIC)
$routes->get('rental-review', 'RentalReview::form', ['namespace' => 'App\\Controllers\\Erp']);
$routes->post('rental-review/submit', 'RentalReview::submit', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('rental-review/t/(:segment)', 'RentalReview::token_form/$1', ['namespace' => 'App\\Controllers\\Erp']);
$routes->post('rental-review/t-submit', 'RentalReview::token_submit', ['namespace' => 'App\\Controllers\\Erp']);
$routes->match(['get', 'post'], 'webhook-wa', 'BotWA::webhook', ['namespace' => 'App\\Controllers\\Erp']);
$routes->post('webhook-wa/process-batch', 'BotWA::processBatch', ['namespace' => 'App\\Controllers\\Erp']);
$routes->match(['get', 'post'], 'erp/debt/broadcast-h1', 'Debt::broadcastH1Reminders', ['namespace' => 'App\\Controllers\\Erp']);
$routes->match(['get', 'post'], 'erp/debt/send-reminder-single', 'Debt::sendSingleReminder', ['namespace' => 'App\\Controllers\\Erp']);
$routes->match(['get', 'post'], 'erp/rentalcron/remind_debt_h1', 'RentalCron::remind_debt_h1', ['namespace' => 'App\\Controllers\\Erp']);
// Pengingat masa sewa berakhir H-1 (modul baru, mode uji bawaan). Pemicu cron: ?cron=1
$routes->match(['get', 'post'], 'erp/rentalcron/remind_sewa_h1', 'SewaHabisReminder::run', ['namespace' => 'App\\Controllers\\Erp']);
// Absensi hari MINGGU otomatis masuk sebagai lembur (permintaan Owner, 13 Nov 2026).
// Pemicu cron: ?cron=1 ; uji tanpa menulis: ?mode=dry
$routes->match(['get', 'post'], 'erp/rentalcron/sunday_overtime', 'SundayOvertime::run', ['namespace' => 'App\\Controllers\\Erp']);
$routes->match(['get', 'post'], 'erp/rentalcron/remind_expiry', 'RentalCron::remind_expiry', ['namespace' => 'App\\Controllers\\Erp']);
$routes->match(['get', 'post'], 'erp/rentalcron/remind_expiry_today', 'RentalCron::remind_expiry_today', ['namespace' => 'App\\Controllers\\Erp']);
// Pemicu penguras antrean WA (`wa:outbox`) — berjadwal, tiap 5 menit.
// WAJIB memakai kunci rahasia (?k=...) yang disimpan di `.env` server
// (outboxcron.kunci=...); kunci kosong = rute tertutup (503). Tanpa kunci ini
// rute TIDAK bisa memicu pengiriman WhatsApp nyata.
$routes->get('erp/rentalcron/outbox', 'RentalCron::outbox', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('erp/reminder-sewa-h1', 'SewaHabisReminder::index', ['namespace' => 'App\\Controllers\\Erp', 'filter' => 'checklogin']);
$routes->post('erp/reminder-sewa-h1/setelan', 'SewaHabisReminder::setelan', ['namespace' => 'App\\Controllers\\Erp', 'filter' => 'checklogin']);

// TV Display - Rental List Monitoring (#6009)
$routes->get('rental-list', 'RentalList::index', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('rental-list/data', 'RentalList::get_data', ['namespace' => 'App\\Controllers\\Erp']);


// Load the system's routing file first, so that the app and ENVIRONMENT
// can override as needed.
if (file_exists(SYSTEMPATH . 'Config/Routes.php')) {
	require SYSTEMPATH . 'Config/Routes.php';
}


$routes->post('erp/rentals/delete-deposit/(:num)', 'RentalController::delete_deposit/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/update-partial-payment/(:num)', 'RentalController::update_partial_payment/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// CRM Sales Dashboard Routes (#5812)
$routes->get('erp/crm-dashboard', 'Crm::crm_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/crm-sales-dashboard', 'Crm::crm_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/crm/get-dashboard-data', 'Crm::get_dashboard_data', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);


/**
 * --------------------------------------------------------------------
 * Router Setup
 * --------------------------------------------------------------------
 */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Home');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(true);

$routes->match(['get', 'post'], 'mobileapi/get_reminders', 'Mobile\ReminderController::get_reminders');
$routes->match(['get', 'post'], 'mobileapi/add_reminder', 'Mobile\ReminderController::add_reminder');
$routes->match(['get', 'post'], 'mobileapi/update_reminder', 'Mobile\ReminderController::update_reminder');
$routes->match(['get', 'post'], 'mobileapi/toggle_reminder', 'Mobile\ReminderController::toggle_reminder');
$routes->match(['get', 'post'], 'mobileapi/delete_reminder', 'Mobile\ReminderController::delete_reminder');
$routes->match(['get', 'post'], 'mobileapi/check_due_reminders', 'Mobile\ReminderController::check_due_reminders');

// ── Mobile Approval Hub (Pusat Persetujuan Super Admin) ──
$routes->get('mobileapi/get_agent_approvals', 'Mobile\ApprovalController::get_agent_approvals');
$routes->post('mobileapi/decide_agent_approval', 'Mobile\ApprovalController::decide_agent_approval');
$routes->get('mobileapi/notify_approval_test', 'Mobile\ApprovalController::notify_approval_test');
$routes->match(['get', 'post'], 'mobileapi/trigger_approval_push', 'Mobile\ApprovalController::trigger_approval_push');

// ── KPI TEMPLATES MASTER ──
$routes->get('erp/master-kpi-templates', 'MasterKpiTemplates::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/master-kpi-templates/list', 'MasterKpiTemplates::list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/master-kpi-templates/add', 'MasterKpiTemplates::add', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/master-kpi-templates/update', 'MasterKpiTemplates::update', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/master-kpi-templates/delete', 'MasterKpiTemplates::delete', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/master-kpi-templates/read', 'MasterKpiTemplates::read', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// ERP Reminders & Google Calendar Integration
$routes->get('erp/reminders', 'Erp\Reminders::index');
$routes->get('erp/reminders/google_auth', 'Erp\Reminders::google_auth');
$routes->get('erp/reminders/google-auth', 'Erp\Reminders::google_auth');
$routes->get('erp/reminders/google_callback', 'Erp\Reminders::google_callback');
$routes->get('erp/reminders/google-callback', 'Erp\Reminders::google_callback');
$routes->match(['get', 'post'], 'erp/reminders/google_disconnect', 'Erp\Reminders::google_disconnect');
$routes->match(['get', 'post'], 'erp/reminders/google-disconnect', 'Erp\Reminders::google_disconnect');
$routes->get('erp/reminders/google_status', 'Erp\Reminders::google_status');
$routes->get('erp/reminders/google-status', 'Erp\Reminders::google_status');
$routes->match(['get', 'post'], 'erp/reminders/sync_google', 'Erp\Reminders::sync_google');
$routes->match(['get', 'post'], 'erp/reminders/sync-google', 'Erp\Reminders::sync_google');

$routes->post('erp/creative_ideas/quick_update_status', 'Creative_ideas::quick_update_status', ['namespace' => 'App\Controllers\Erp']);
$routes->post('erp/creative-ideas/quick_update_status', 'Creative_ideas::quick_update_status', ['namespace' => 'App\Controllers\Erp']);

// Review Dashboard (Admin)
$routes->get('erp/rental-reviews', 'RentalReview::dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rental-reviews/questions', 'RentalReview::questions_index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rental-reviews/add-question', 'RentalReview::add_question', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rental-reviews/delete-question', 'RentalReview::delete_question', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rental-reviews/get-details/(:num)', 'RentalReview::get_details/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rental-reviews/analytics', 'RentalReview::analytics', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rental-reviews/update-question', 'RentalReview::update_question', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rental-reviews/toggle-question', 'RentalReview::toggle_question', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rental-reviews/move-question', 'RentalReview::move_question', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rental-reviews/seed-defaults', 'RentalReview::seed_defaults', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rental-reviews/save-settings', 'RentalReview::save_settings', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// Kuesioner client
$routes->get('erp/my-questionnaires', 'RentalReview::my_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/my-questionnaires/fill/(:num)', 'RentalReview::my_fill/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/my-questionnaires/submit', 'RentalReview::my_submit', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/my-questionnaires/send-link', 'RentalReview::send_link', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// ── LAPTOP CHECKLIST TEMPLATES & INSPECTIONS ──
$routes->get('erp/checklist-templates', 'LaptopChecklist::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/checklist-templates/detail/(:num)', 'LaptopChecklist::template_detail/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/checklist-templates/save_template', 'LaptopChecklist::save_template', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/checklist-templates/delete_template', 'LaptopChecklist::delete_template', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/checklist-templates/save_template_indicators', 'LaptopChecklist::save_template_indicators', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/checklist-templates/save_indicator', 'LaptopChecklist::save_indicator', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/checklist-templates/delete_indicator', 'LaptopChecklist::delete_indicator', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/checklist-inspections', 'LaptopChecklist::inspections', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/checklist-templates/inspection_detail/(:num)', 'LaptopChecklist::inspection_detail/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

$routes->get( 'erp/rentals/debt/(:num)',        'Debt::index/$1',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/debt/store',         'Debt::store',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/debt/pay',           'Debt::pay',               ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/debt/delete_installment', 'Debt::deleteInstallment', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/debt/delete',        'Debt::delete',            ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/debt/edit_installment', 'Debt::editInstallment', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/debt/add_installment','Debt::addInstallment',   ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/rentals/debt/kwitansi/(:num)',         'Debt::kwitansiCicilan/$1',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/rentals/debt/download-kwitansi/(:num)','Debt::downloadKwitansiCicilan/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/rentals/debt/surat/(:num)',         'Debt::printSuratHutang/$1',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/debt/due-today',             'Debt::dueToday',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// ── CRM CUSTOMER ─────────────────────────────────────────────────────────────
$routes->get('erp/crm-customers',                      'CrmCustomers::index',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/crm-customers/get-customers',        'CrmCustomers::get_customers',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/crm-customers/add-customer',        'CrmCustomers::add_customer',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/crm-customers/update-customer',     'CrmCustomers::update_customer',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/crm-customers/delete-customer',     'CrmCustomers::delete_customer',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/crm-customers/read-customer',        'CrmCustomers::read_customer',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/crm-customers/add-followup',        'CrmCustomers::add_followup',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/crm-customers/import-lead/(:num)',   'CrmCustomers::import_from_lead/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/crm-customers/sync-rentals', 'CrmCustomers::sync_rentals', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// ── CRM REFERRALS ─────────────────────────────────────────────────────────
$routes->get('erp/referrals',                         'Referrals::index',              ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/crm-referrals',                     'Referrals::index',              ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/referral',                  'Referrals::index',              ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/create_referrer',        'Referrals::create_referrer',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/referrals/get_referrer/(:num)',     'Referrals::get_referrer/$1',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/update_referrer',        'Referrals::update_referrer',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/delete_referrer',        'Referrals::delete_referrer',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/toggle_status',          'Referrals::toggle_status',      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/update_commission',      'Referrals::update_commission',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/delete_point',           'Referrals::delete_point',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/add_point',              'Referrals::add_point',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/my-referrals',                      'Referrals::my_referrals',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/referrals/my_referral',             'Referrals::my_referrals',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/referrals/my_referrals',            'Referrals::my_referrals',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/update-my-bank',         'Referrals::update_my_bank',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/update_my_bank',         'Referrals::update_my_bank',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/request_payout',         'Referrals::request_payout',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/request-payout',         'Referrals::request_payout',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/approve_payout',         'Referrals::approve_payout',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/approve-payout',         'Referrals::approve_payout',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/reject_payout',          'Referrals::reject_payout',      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/referrals/reject-payout',          'Referrals::reject_payout',      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Hutang Perusahaan
$routes->get( 'erp/hutang',              'Hutang::index',        ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/hutang/list',         'Hutang::list',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/hutang/stats',        'Hutang::stats',        ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/hutang/detail',       'Hutang::detail',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/hutang/add',          'Hutang::add',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/hutang/update',       'Hutang::update',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/hutang/delete',       'Hutang::delete',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/hutang/add_bayar',    'Hutang::add_bayar',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/hutang/add-bayar',    'Hutang::add_bayar',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/hutang/add_tambah',   'Hutang::add_tambah',   ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/hutang/add-tambah',   'Hutang::add_tambah',   ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/hutang/delete_bayar', 'Hutang::delete_bayar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/hutang/delete-bayar', 'Hutang::delete_bayar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Piutang Perusahaan (modul sendiri, terpisah dari Hutang — tabel ci_piutang / ci_piutang_terima)
$routes->get( 'erp/piutang',               'Piutang::index',        ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/piutang/list',          'Piutang::list',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/piutang/stats',         'Piutang::stats',        ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/piutang/detail',        'Piutang::detail',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/piutang/add',           'Piutang::add',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/piutang/update',        'Piutang::update',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/piutang/delete',        'Piutang::delete',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/piutang/add_terima',    'Piutang::add_terima',   ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/piutang/add_tambah',    'Piutang::add_tambah',   ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/piutang/delete_terima', 'Piutang::delete_terima',['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Kurir — Laporan Pengantaran
$routes->get( 'erp/kurir',                  'Kurir::index',            ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/kurir/list',             'Kurir::list',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/kurir/stats',            'Kurir::stats',            ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/kurir/kurir_list',       'Kurir::kurir_list',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/kurir/tracking',         'Kurir::tracking',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/kurir/tracking_live',    'Kurir::tracking_live',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/kurir/tracking_route',   'Kurir::tracking_route',   ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/kurir/create_trip_link', 'Kurir::create_trip_link', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/kurir/driver',           'Kurir::driver',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/kurir/driver_start',     'Kurir::driver_start',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/kurir/driver_ping',      'Kurir::driver_ping',      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/kurir/driver_end',       'Kurir::driver_end',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Public Courier Tracking (Link untuk Penyewa)
$routes->get('track/(:segment)/status', 'PublicTracking::status/$1');
$routes->get('track/(:segment)',        'PublicTracking::index/$1');


// Masa Aktif Langganan
$routes->get('erp/subscriptions', 'Subscriptions::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/subscriptions/add_subscription', 'Subscriptions::add_subscription', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/subscriptions/edit_subscription', 'Subscriptions::edit_subscription', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Chat AI ISN (Super Admin Only)
$routes->get('erp/ai-chat-isn', 'AIChatISN::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/ai-chat-isn/send', 'AIChatISN::send', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/ai-chat-isn/clear', 'AIChatISN::clearHistory', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/subscriptions/delete_subscription', 'Subscriptions::delete_subscription', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/subscriptions/read_subscription', 'Subscriptions::read_subscription', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/subscriptions/dialog_subscription', 'Subscriptions::dialog_subscription', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/subscriptions/renew_dialog', 'Subscriptions::renew_dialog', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/subscriptions/renew', 'Subscriptions::renew', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Report & Accounting (Profit & Loss, Balance Sheet, Cash Flow)
$routes->get('erp/profit-loss', 'ProfitLoss::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/reports/profit-loss', 'ProfitLoss::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/profit-loss/print', 'ProfitLoss::print_statement', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/profit-loss/get-statement', 'ProfitLoss::get_statement_ajax', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

$routes->get('erp/balance-sheet', 'BalanceSheet::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/reports/balance-sheet', 'BalanceSheet::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/balance-sheet/print', 'BalanceSheet::print_statement', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/balance-sheet/get-snapshot', 'BalanceSheet::get_snapshot_ajax', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

$routes->get('erp/cash-flow', 'CashFlow::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/reports/cash-flow', 'CashFlow::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/cash-flow/print', 'CashFlow::print_statement', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/cash-flow/get-statement', 'CashFlow::get_cashflow_ajax', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Kategori Langganan
$routes->get('erp/subscriptions/categories', 'Subscriptions::categories', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/subscriptions/add_category', 'Subscriptions::add_category', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/subscriptions/edit_category', 'Subscriptions::edit_category', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/subscriptions/delete_category', 'Subscriptions::delete_category', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/subscriptions/read_category', 'Subscriptions::read_category', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/subscriptions/dialog_category', 'Subscriptions::dialog_category', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);


/**
 * --------------------------------------------------------------------
 * Route Definitions
 * --------------------------------------------------------------------
 */
 // ── Reimbursement (Klaim Biaya) ─────────────────────────────────
$routes->get('erp/reimbursement-list',          'Reimbursement::index',              ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/reimbursement/list',          'Reimbursement::reimbursement_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/reimbursement/add',          'Reimbursement::add_reimbursement',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/reimbursement/update_status','Reimbursement::update_status',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/reimbursement/delete',       'Reimbursement::delete_reimbursement',['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// ── Diskon Rental ─────────────────────────────────────────────
$routes->get( 'erp/diskon',        'Discount::index',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/diskon/list',   'Discount::list',   ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/diskon/store',  'Discount::store',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/diskon/update', 'Discount::update', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/diskon/delete', 'Discount::delete', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/diskon/aktif',  'Discount::aktif',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// ── Software Download List ─────────────────────────────────────
$routes->get('erp/software', 'Software::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/software/add', 'Software::add', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/software/get_detail/(:num)', 'Software::get_detail/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/software/update', 'Software::update', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/software/delete', 'Software::delete', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

$routes->get('sync/bigseller', 'Sync::bigseller');
// ── Mind Map ──────────────────────────────────────────────────
$routes->get( 'erp/mindmap',              'Mindmap::index',   ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/mindmap/editor/(:any)', 'Mindmap::editor/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/mindmap/save',         'Mindmap::save',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/mindmap/delete',       'Mindmap::delete',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// ── Bagi Hasil Investor ──────────────────────────────────────────────────────
$routes->get( 'erp/bagi-hasil',                        'BagiHasil::index',                  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/bagi-hasil/investor-list',          'BagiHasil::investor_list',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/bagi-hasil/investor-stats',         'BagiHasil::investor_stats',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/bagi-hasil/get-investor',           'BagiHasil::get_investor',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bagi-hasil/add-investor',           'BagiHasil::add_investor',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bagi-hasil/update-investor',        'BagiHasil::update_investor',        ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bagi-hasil/delete-investor',        'BagiHasil::delete_investor',        ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/bagi-hasil/modal-history',          'BagiHasil::modal_history',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bagi-hasil/add-modal-transaction',  'BagiHasil::add_modal_transaction',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/bagi-hasil/periode-list',           'BagiHasil::periode_list',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/bagi-hasil/get-periode-detail',     'BagiHasil::get_periode_detail',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bagi-hasil/create-periode',         'BagiHasil::create_periode',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bagi-hasil/recalculate-periode',    'BagiHasil::recalculate_periode',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bagi-hasil/close-periode',          'BagiHasil::close_periode',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bagi-hasil/delete-periode',         'BagiHasil::delete_periode',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bagi-hasil/update-payment-status',  'BagiHasil::update_payment_status',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

 
 
$routes->get('roles/preview_login/(:num)', 'Erp\Roles::preview_login/$1');
$routes->get('roles/preview_enter/(:any)',  'Erp\Roles::preview_enter/$1');
$routes->get('roles/preview_exit',          'Erp\Roles::preview_exit');



/*email auth*/
$routes->get('erp/auth/google-login',    'Erp\Auth::google_login');
$routes->get('erp/auth/google-callback', 'Erp\Auth::google_callback');


$routes->post('employees/bulk_update', 'Erp\Employees::bulk_update');
$routes->post('estimates/worklog_ai_summary', 'Erp\Estimates::worklog_ai_summary');

$routes->post(
	'erp/todo/uncheck_all_my_regular_todos',
	'Todo::uncheck_all_my_regular_todos',
	['namespace' => 'App\Controllers\Erp']
);

// Rent Plan detail route
$routes->get('erp/rent-plan/detail/(:num)', 'RentPlan::detail/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->post('settings/toggle_ip_restriction', 'Erp\Settings::toggle_ip_restriction');
// We get a performance increase by specifying the default
// route since we don't have to scan directories.

// ERP|TimeHRM
///$routes->get('erp/{locale}/dashboard', 'Dashboard::language', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/', 'Home::index', ['namespace' => 'App\Controllers']);
$routes->match(['get', 'post'], 'erp/auth/login/', 'Auth::login', ['namespace' => 'App\Controllers\Erp']);
$routes->match(['get', 'post'], '/register', 'Auth::register', ['as' => 'register', 'namespace' => 'App\Controllers\Erp']);

// API for fingerscan(localhost)
// ── ADMS Routes — ZKTeco X100C Push Protocol ─────────────────────────────
$routes->get('iclock/cdata',      'Adms::cdata_get',  ['namespace' => 'App\Controllers\Erp']);
$routes->post('iclock/cdata',     'Adms::cdata_post', ['namespace' => 'App\Controllers\Erp']);
$routes->get('iclock/getrequest', 'Adms::getrequest', ['namespace' => 'App\Controllers\Erp']);
$routes->post('iclock/devicecmd', 'Adms::devicecmd',  ['namespace' => 'App\Controllers\Erp']);
$routes->get('iclock/debug',      'Adms::debug',      ['namespace' => 'App\Controllers\Erp']);
$routes->post('api/login', 'Api::login');

$routes->get('erp/privacy', 'Privacy::index', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/terms', 'Privacy::terms', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/terms-of-service', 'Privacy::terms', ['namespace' => 'App\Controllers\Erp']);

// Finger Sync — endpoint untuk push data absensi dari lokal ke online
$routes->match(['get', 'post'], 'erp/finger-sync/push',       'FingerSync::push',       ['namespace' => 'App\Controllers\Erp']);
$routes->match(['get', 'post'], 'erp/finger-sync/push-batch', 'FingerSync::push_batch', ['namespace' => 'App\Controllers\Erp']);


//cron job broadcast
$routes->group('broadcast', function($routes) {
    $routes->get('/', 'Erp\Broadcast::index');
    $routes->get('list', 'Erp\Broadcast::list');
    $routes->post('toggle', 'Erp\Broadcast::toggle');
    $routes->post('update', 'Erp\Broadcast::update');
    $routes->get('logs', 'Erp\Broadcast::logs');
    $routes->post('send_now', 'Erp\Broadcast::send_now');
    $routes->get('cron', 'Erp\Broadcast::cron');
    $routes->get('debug_response', 'Erp\Broadcast::debug_response');
});

// demo
// $routes->get('erp/demo-ranking', 'Auth::demoRanking', ['namespace' => 'App\Controllers\Erp']);

$routes->get('erp/test-activity-ranking', 'Auth::testActivityRanking', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentalcron/remind_expiry', 'RentalCron::remind_expiry', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentalcron/issue_monthly_billings', 'RentalCron::issue_monthly_billings', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentalcron/send_review_requests', 'RentalCron::send_review_requests', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentalcron/test_remind_by_id/(:num)', 'RentalCron::test_remind_by_id/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/desk', 'Dashboard::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// Tab "Persetujuan Agen AI" pada Pusat Persetujuan: membaca & memutuskan antrean
// ACC agen ISKOM AI-OS (VPS) dari dashboard ERP.
$routes->match(['get', 'post'], 'erp/agent-approval/pending', 'AgentApproval::pending', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// Panel "Kinerja Agen AI (hari ini)" pada halaman Worklog: peringkat agen
// berdasarkan tugas yang selesai (paling banyak di atas).
$routes->match(['get', 'post'], 'erp/agent-approval/worklog', 'AgentApproval::worklog', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/agent-approval/decide', 'AgentApproval::decide', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Modul AI Assistant & Knowledge Training
$routes->get('erp/ai', 'AIAssistant::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/ai/send', 'AIAssistant::send', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/ai/knowledge/save', 'AIAssistant::saveKnowledge', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/ai/knowledge/update', 'AIAssistant::updateKnowledge', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/ai/knowledge/delete/(:num)', 'AIAssistant::deleteKnowledge/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/ai/chat/clear', 'AIAssistant::clearChat', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Modul Chat AI ISN (Super Admin Chat)
$routes->get('erp/ai-chat-isn', 'AIChatISN::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/ai-chat-isn/send', 'AIChatISN::send', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

$routes->get('erp/set-language/(:any)', 'Dashboard::language/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/forgot-password/', 'Auth::forgot_password', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/verified-password/', 'Auth::verified_password', ['namespace' => 'App\Controllers\Erp']);
$routes->match(['get', 'post'], 'erp/auth/unlock/', 'Auth::unlock', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/impersonate/(:num)', 'Auth::impersonate/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/leave-impersonate', 'Auth::leave_impersonate', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/my-profile/', 'Profile::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/system-logout/', 'Logout::index', ['namespace' => 'App\Controllers\Erp']);
/////Super User Modules
//4: Languages
$routes->get('erp/all-languages/', 'Languages::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/languages/add_language/', 'Languages::add_language', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/languages/delete_language/', 'Languages::delete_language', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/languages/language_status/', 'Languages::language_status', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
// Notifications
$routes->get('erp/notifications/mark-read', 'Notifications::mark_notifications_read', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->get('erp/notifications/fetch', 'Notifications::fetch_notifications', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->get('erp/notifications/total-count', 'Notifications::total_notification_count', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/notifications/count-unread', 'Notifications::count_unread_notifications', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/notifications/mark-single-read', 'Notifications::mark_single_read', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

//7: System||Settings|| STD
$routes->get('erp/currency-converter/', 'Settings::currency_converter', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
//STD
$routes->get('erp/system-settings/', 'Settings::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/update-header-color', 'Settings::updateHeaderColor', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/flip-balance', 'Settings::flipBalance', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/settings/system_info/', 'Settings::system_info', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/add_logo/', 'Settings::add_logo', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/add_favicon/', 'Settings::add_favicon', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/add_singin_logo/', 'Settings::add_singin_logo', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/update_payment_gateway/', 'Settings::update_payment_gateway', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/email_info/', 'Settings::email_info', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/notification_position_info/', 'Settings::notification_position_info', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
//8: System||Constants
$routes->get('erp/system-constants/', 'Settings::constants', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/settings/company_type_info/', 'Settings::company_type_info', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/settings/update_company_type/', 'Settings::update_company_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/delete_company_type/', 'Settings::delete_company_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/currency_type_info/', 'Settings::currency_type_info', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/update_currency_type/', 'Settings::update_currency_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/delete_currency_type/', 'Settings::delete_currency_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
//9: System||Database Backup
$routes->get('erp/system-backup/', 'Settings::database_backup', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/create_database_backup/', 'Settings::create_database_backup', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/delete_db_backup/', 'Settings::delete_db_backup', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/delete_dbsingle_backup/', 'Settings::delete_dbsingle_backup', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
//10: System||Email Templates
$routes->get('erp/email-templates/', 'Settings::email_templates', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/update_template/', 'Settings::update_template', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->get('erp/sms-templates/', 'Settings::sms_templates', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);
$routes->match(['get', 'post'], 'erp/settings/update_sms_template/', 'Settings::update_template', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin',]);

/***************************************************************************************************************/
/***************************************************************************************************************/
/***************************************************************************************************************/

/////Company|Staff Modules
//1: Staff Roles
$routes->get('erp/set-roles/', 'Roles::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/roles/add_role/', 'Roles::add_role', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/roles/update_role/', 'Roles::update_role', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/roles/delete_role/', 'Roles::delete_role', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/roles/read_role', 'Roles::read_role', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/roles/staff_roles_list', 'Roles::staff_roles_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
//2: Assets
$routes->get('erp/roles/get_presets', 'Roles::get_presets', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/roles/save_preset', 'Roles::save_preset', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/roles/delete_preset', 'Roles::delete_preset', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/roles/update_preset', 'Roles::update_preset', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/users/roles_list', 'Users::roles_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/assets-list/', 'Assets::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/asset-view/(:segment)', 'Assets::asset_view', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/assets/assets_list/', 'Assets::assets_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/assets/read_asset/', 'Assets::read_asset', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/assets/add_asset/', 'Assets::add_asset', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/assets/update_asset/', 'Assets::update_asset', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/assets/delete_asset/', 'Assets::delete_asset', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/assets/get_categories_brands', 'Assets::get_categories_brands', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/borrowing-goods', 'Assets::borrowing_goods', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/borrowing/borrowing_list', 'Assets::borrowing_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/assets/add_borrowing', 'Assets::add_borrowing', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);


// module types
$routes->get('erp/assets-category/', 'Types::asset_category', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/assets-brand/', 'Types::asset_brand', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/leave-type/', 'Types::leave_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/award-type/', 'Types::award_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/arrangement-type/', 'Types::arrangement_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/exit-type/', 'Types::exit_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/income-type/', 'Types::income_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/expense-type/', 'Types::expense_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/competencies/', 'Types::competencies', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/goal-type/', 'Types::goal_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/training-skills/', 'Types::training_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/case-type/', 'Types::case_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/tax-type/', 'Types::tax_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/tax-type-aja/', 'Typess::tax_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/types/delete_type/(:segment)', 'Types::delete_type/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/types/delete_type', 'Types::delete_type', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/jobs-categories/', 'Types::jobs_categories', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/customers-group/', 'Types::customers_group', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/products-category/', 'Types::product_category', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/products-category-aja/', 'Typess::product_category', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/ukuran-layar/', 'Types::ukuran_layar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/biaya-kirim/', 'Types::biaya_kirim', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rental-billing-settings', 'RentalBillingSettings::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rental-billing-settings/save', 'RentalBillingSettings::save', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/storage/', 'Types::storage', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/processor/', 'Types::processor', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/guarantees/', 'Types::guarantees', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/cheapest/', 'Types::cheapest', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/shop/', 'Typess::shop', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bundling/', 'Typess::bundling', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/ram/', 'Types::ram', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// -- AI Assistant Routes --------------------------------------------------
$routes->get('erp/ai',                      'Erp\AIAssistant::index');
$routes->post('erp/ai/send',                'Erp\AIAssistant::send');
$routes->post('erp/ai/knowledge/save',      'Erp\AIAssistant::saveKnowledge');
$routes->post('erp/ai/knowledge/update',    'Erp\AIAssistant::updateKnowledge');



$routes->post('erp/ai/knowledge/delete',    'Erp\AIAssistant::deleteKnowledge');
$routes->get('erp/ai/knowledge/list',       'Erp\AIAssistant::knowledgeList');
$routes->post('erp/ai/clear',               'Erp\AIAssistant::clearHistory');

// Coins
$routes->get('erp/view_coins', 'Coins::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/coins/list', 'Coins::coins_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Log User
$routes->get('erp/userlogs', 'UserLogs::index', ['namespace' => 'App\Controllers\Erp', 'filter'    => 'checklogin']);
// core hr dashboard
$routes->get('erp/corehr-dashboard/', 'Department::corehr_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// department
$routes->get('erp/departments-list/', 'Department::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// designation
$routes->get('erp/designation-list/', 'Designation::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// announcements
$routes->get('erp/news-list/', 'Announcements::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/announcements/get_designations', 'Announcements::get_designations', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/announcements/check_unseen', 'Announcements::check_unseen', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/announcements/mark_seen', 'Announcements::mark_seen', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/announcement-view/(:segment)', 'Announcements::announcement_view', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// policies
$routes->get('erp/policies-list/', 'Policies::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/all-policies/', 'Policies::staff_policies_all', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// rentals agreement
$routes->get('erp/agreement-list', 'RentalAgreement::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentalagreement/agreement_list', 'RentalAgreement::agreement_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/read_agreement', 'RentalAgreement::read_agreement', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('read_agreement', 'RentalAgreement::read_agreement', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/delete_agreement', 'RentalAgreement::delete_agreement', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rent-plan', 'RentPlan::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/flip-pay', 'RentalController::flip_pay', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentplan/rent_plan_list', 'RentPlan::rent_plan_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/rentplan/add_rent_plan', 'RentPlan::add_rent_plan', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/rentplan/edit_rent_plan', 'RentPlan::edit_rent_plan', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post', 'delete'], 'erp/rentplan/delete_rent_plan', 'RentPlan::delete_rent_plan', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentplan/read_rent_plan', 'RentPlan::read_rent_plan', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/add_agreement', 'RentalAgreement::add_agreement', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/update_agreement', 'RentalAgreement::update_agreement', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/update_admin_fee', 'RentalAgreement::update_admin_fee', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/agreement/update-admin-fee', 'RentalAgreement::update_admin_fee', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/update_deposit', 'RentalAgreement::update_deposit', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/agreement/update-deposit', 'RentalAgreement::update_deposit', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/all-agreement/', 'RentalAgreement::rental_agreement_all', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// staff
$routes->get('erp/staff-list/', 'Employees::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/staff-grid/', 'Employees::staff_grid', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/staff-dashboard/', 'Employees::staff_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/organization-chart/', 'Employees::staff_chart', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/employee-details/(:segment)', 'Employees::staff_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/employees/sign_contract', 'Employees::sign_contract', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/employees/print_contract/(:any)', 'Employees::print_contract', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// awards
$routes->get('erp/awards-list/', 'Awards::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/award-view/(:segment)', 'Awards::award_view', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// travel
$routes->get('erp/business-travel/', 'Travel::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/travel-calendar/', 'Travel::travel_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/view-travel-info/(:segment)', 'Travel::travel_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// ==============================================================================
// CREATIVE IDEAS ROUTES
// ==============================================================================
// 1. Menu Link (Hyphen)
$routes->get('erp/creative-ideas', 'Creative_ideas::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// 2. Action Links (Underscore - Needed for Add/Edit/Delete to work)
$routes->get('erp/creative_ideas/complaints_list', 'Creative_ideas::complaints_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/creative_ideas/read_complaints', 'Creative_ideas::read_complaints', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/creative_ideas/add_complaint', 'Creative_ideas::add_complaint', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/creative_ideas/update_complaint', 'Creative_ideas::update_complaint', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/creative_ideas/delete_complaint', 'Creative_ideas::delete_complaint', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// ==============================================================================
// complaints
$routes->get('erp/complaints-list/', 'Complaints::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// resignation
$routes->get('erp/resignation-list/', 'Resignation::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// transfer
$routes->get('erp/transfers-list/', 'Transfers::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// employee exit
$routes->get('erp/employee-exit/', 'Leaving::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// documents || upload files, official and expired documents
$routes->get('erp/upload-files/', 'Documents::upload_files', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/official-documents/', 'Documents::official_documents', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/expired-documents/', 'Documents::expired_documents', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/documents/system_documents_list/(:any)', 'Documents::system_documents_list/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/documents/system_documents_list', 'Documents::system_documents_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/documents/official_documents_list', 'Documents::official_documents_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/documents/read_document', 'Documents::read_document', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/documents/read_official_document', 'Documents::read_official_document', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get','post'], 'erp/documents/add_document', 'Documents::add_document', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get','post'], 'erp/documents/update_document', 'Documents::update_document', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get','post'], 'erp/documents/delete_document', 'Documents::delete_document', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get','post'], 'erp/documents/add_official_document', 'Documents::add_official_document', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get','post'], 'erp/documents/update_official_document', 'Documents::update_official_document', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get','post'], 'erp/documents/delete_official_document', 'Documents::delete_official_document', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// warning
$routes->get('erp/disciplinary-cases/', 'Warning::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// tickets
$routes->get('erp/support-tickets/', 'Tickets::tickets_page', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/create-ticket/', 'Tickets::create_ticket', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/helpdesk-dashboard/', 'Tickets::helpdesk_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/ticket-view/(:segment)', 'Tickets::ticket_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// training
$routes->get('erp/training-sessions/', 'Training::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/training-details/(:segment)', 'Training::training_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/training-calendar/', 'Training::training_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// trainers
$routes->get('erp/trainers-list/', 'Trainers::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// events
$routes->get('erp/events-list/', 'Events::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/events-calendar/', 'Events::events_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// meetings
$routes->get('erp/meeting-list/', 'Conference::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/meetings-calendar/', 'Conference::meetings_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// leave
$routes->get('erp/leave-list/', 'Leave::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/leave-status/', 'Leave::leave_status', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/view-leave-info/(:segment)', 'Leave::view_leave', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/leave-calendar/', 'Leave::leave_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// holidays
$routes->get('erp/holidays-list/', 'Holidays::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/holidays-calendar/', 'Holidays::holidays_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// officeshifts
$routes->get('erp/office-shifts/', 'Officeshifts::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// tasks||Staff
$routes->get('erp/tasks-list/', 'Tasks::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/tasks-grid/', 'Tasks::tasks_grid', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/task-detail/(:segment)', 'Tasks::task_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/tasks-summary/', 'Tasks::tasks_summary', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/tasks-calendar/', 'Tasks::tasks_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/tasks-scrum-board/', 'Tasks::tasks_scrum_board', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// tasks||Clients
$routes->get('erp/my-tasks-list/', 'Tasks::task_client', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/task-details/(:segment)', 'Tasks::client_task_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// clients
$routes->get('erp/clients-list/', 'Clients::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/clients-grid/', 'Clients::clients_grid', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/view-client-info/(:segment)', 'Clients::client_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// leads
$routes->get('erp/leads-list/', 'Clients::leads_index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/view-lead-info/(:segment)', 'Clients::lead_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/clients/read_lead', 'Clients::read_lead', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/add_lead', 'Clients::add_lead', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/update_lead', 'Clients::update_lead', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/delete_lead', 'Clients::delete_lead', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// CRM Lead Management Routes
$routes->group('erp/crm-leads', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin'], function($routes) {
    $routes->get('/', 'CrmLeads::index');
    $routes->get('categories', 'CrmLeads::categories');
    $routes->get('get-leads', 'CrmLeads::get_leads');
    $routes->get('get-categories', 'CrmLeads::get_categories');
    $routes->get('read-lead', 'CrmLeads::read_lead');
    $routes->get('read-category', 'CrmLeads::read_category');
    
    $routes->post('add-lead', 'CrmLeads::add_lead');
    $routes->post('edit-lead', 'CrmLeads::edit_lead');
    $routes->match(['post', 'delete'], 'delete-lead', 'CrmLeads::delete_lead');
    
    $routes->post('add-category', 'CrmLeads::add_category');
    $routes->post('edit-category', 'CrmLeads::edit_category');
    $routes->match(['post', 'delete'], 'delete-category', 'CrmLeads::delete_category');
    
    $routes->post('import-excel', 'CrmLeads::import_excel');
    $routes->get('download-template', 'CrmLeads::download_template');
    $routes->post('add-followup', 'CrmLeads::add_followup');
    $routes->get('send-wa/(:num)', 'CrmLeads::send_wa/$1');
    $routes->post('ai-generate-draft', 'CrmLeads::ai_generate_draft');
    $routes->post('ai-generate-score', 'CrmLeads::ai_generate_score');
    $routes->post('save-wa-draft', 'CrmLeads::save_wa_draft');
    $routes->post('ai-generate-bulk-drafts', 'CrmLeads::ai_generate_bulk_drafts');
    $routes->post('bulk-update-wa-status', 'CrmLeads::bulk_update_wa_status');
    $routes->get('sales-deals', 'CrmLeads::sales_deals');
    
    // Chat Templates Routes
    $routes->get('chat-templates', 'CrmLeads::chat_templates');
    $routes->get('get-chat-templates', 'CrmLeads::get_chat_templates');
    $routes->get('read-chat-template', 'CrmLeads::read_chat_template');
    $routes->post('add-chat-template', 'CrmLeads::add_chat_template');
    $routes->post('edit-chat-template', 'CrmLeads::edit_chat_template');
    $routes->match(['post', 'delete'], 'delete-chat-template', 'CrmLeads::delete_chat_template');
    $routes->post('set-default-chat-template', 'CrmLeads::set_default_chat_template');

    // Email Templates Routes
    $routes->get('email-templates', 'CrmLeads::email_templates');
    $routes->get('get-email-templates', 'CrmLeads::get_email_templates');
    $routes->get('read-email-template', 'CrmLeads::read_email_template');
    $routes->post('add-email-template', 'CrmLeads::add_email_template');
    $routes->post('edit-email-template', 'CrmLeads::edit_email_template');
    $routes->match(['post', 'delete'], 'delete-email-template', 'CrmLeads::delete_email_template');
    $routes->post('set-default-email-template', 'CrmLeads::set_default_email_template');
    $routes->post('render-email-draft', 'CrmLeads::render_email_draft');
    $routes->post('send-email', 'CrmLeads::send_lead_email');

    // AI Lead Loss & Rejection Analysis Routes
    $routes->get('ai-analysis', 'CrmLeads::ai_analysis');
    $routes->post('ai-run-analysis', 'CrmLeads::ai_run_analysis');
});

// Competitor Intelligence Map Routes
$routes->group('erp/competitor-map', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin'], function($routes) {
    $routes->get('/', 'CrmCompetitors::index');
    $routes->get('get-markers', 'CrmCompetitors::get_markers');
    $routes->get('read/(:num)', 'CrmCompetitors::read/$1');
    $routes->post('store', 'CrmCompetitors::store');
    $routes->post('update/(:num)', 'CrmCompetitors::update/$1');
    $routes->match(['post', 'delete'], 'delete/(:num)', 'CrmCompetitors::delete/$1');
    $routes->post('add-log', 'CrmCompetitors::add_log');
    $routes->post('import-excel', 'CrmCompetitors::import_excel');
});
$routes->get('erp/competitor-list', 'CrmCompetitors::list_view', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);


// Offers Management Routes
$routes->group('erp/offers', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin'], function($routes) {
    $routes->get('/', 'Offers::index');
    $routes->get('list', 'Offers::offers_list');
    $routes->get('client_offers_list', 'Offers::client_offers_list');
    $routes->get('create', 'Offers::create');
    $routes->post('store', 'Offers::store');
    $routes->get('edit/(:num)', 'Offers::edit/$1');
    $routes->post('update/(:num)', 'Offers::update/$1');
    $routes->get('view/(:num)', 'Offers::view/$1');
    $routes->post('update_status', 'Offers::update_status');
    $routes->get('duplicate/(:num)', 'Offers::duplicate/$1');
    $routes->get('revise/(:num)', 'Offers::revise/$1');
    $routes->get('generate_pdf/(:num)', 'Offers::generate_pdf/$1');
    $routes->get('get_items', 'Offers::get_items');
    $routes->match(['post', 'delete'], 'delete', 'Offers::delete_offer');
});

// Public reminder cron route for Offers (no auth required)
$routes->get('erp/offers/check_reminders', 'Offers::check_reminders', ['namespace' => 'App\Controllers\Erp']);

// performance
$routes->get('erp/performance-indicator-list', 'Talent::performance_indicator', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/kpi-details/(:segment)', 'Talent::indicator_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/performance-appraisal-list', 'Talent::performance_appraisal', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/kpa-details/(:segment)', 'Talent::appraisal_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/track-goals', 'Trackgoals::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/goal-details/(:segment)', 'Trackgoals::goal_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/goals-calendar/', 'Trackgoals::goals_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/my-kpi', 'Trackgoals::my_kpi', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/team-kpi', 'Trackgoals::team_kpi', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/pms-dashboard', 'PmsDashboard::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/performance-weight', 'PerformanceWeightSettings::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/performance-weight/store', 'PerformanceWeightSettings::store', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// visitors
$routes->get('erp/receivable-list/', 'Receivable::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/receivable', 'Receivable::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/receivable/receivable_list', 'Receivable::receivable_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

$routes->get('erp/visitors-list/', 'Visitors::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/visitors/visitors_list', 'Visitors::visitors_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/visitors/read_visitor', 'Visitors::read_visitor', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get','post'], 'erp/visitors/add_visitor', 'Visitors::add_visitor', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get','post'], 'erp/visitors/update_visitor', 'Visitors::update_visitor', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get','post'], 'erp/visitors/delete_visitor', 'Visitors::delete_visitor', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// todo
$routes->get('erp/todo-list/', 'Todo::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/todo/calendar', 'Todo::calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/todo',          'Todo::index',      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/add',                'Todo::add_todo',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/delete/(:num)',      'Todo::delete_todo/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/transfer',           'Todo::transfer_todo',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/bulk_delete',        'Todo::bulk_delete',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/update_item/(:num)', 'Todo::update_item/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/todo/get_undone',          'Todo::get_undone',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/todo/get_unseen_by_company/(:num)', 'Todo::get_unseen_by_company/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/delete_todo',        'Todo::delete_todo',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/edit_todo',          'Todo::edit_todo',      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/update_priority',    'Todo::update_priority',['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/edit_todo',          'Todo::edit_todo',      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/transfer_todo',      'Todo::transfer_todo',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/add_todo',           'Todo::add_todo',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);


// Password Manager Routes
$routes->get('erp/password-account-list', 'PasswordManager::accounts_index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/services-list', 'PasswordManager::services_index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/add-account', 'PasswordManager::add_account', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/add-service', 'PasswordManager::add_service', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/update-account', 'PasswordManager::update_account', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/update-service', 'PasswordManager::update_service', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/delete-account', 'PasswordManager::delete_account', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/delete-service', 'PasswordManager::delete_service', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/update-password-entry', 'PasswordManager::update_password_entry', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/delete-password-entry', 'PasswordManager::delete_password_entry', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/password-detail/(:num)', 'PasswordManager::password_detail/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// Route for AJAX to fetch service fields based on Account ID
$routes->get('erp/get-service-fields/(:num)', 'PasswordManager::get_service_fields/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// Route to actually save the form
$routes->post('erp/save-password-entry', 'PasswordManager::save_password_entry', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// Share account to staff
$routes->get('erp/password/get-share-list/(:num)', 'PasswordManager::get_share_list/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/password/share-account', 'PasswordManager::share_account', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/password/revoke-share/(:num)/(:num)', 'PasswordManager::revoke_share/$1/$2', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// AI
$routes->post('erp/ai/handle', 'AIAssistant::handle', ['namespace' => 'App\Controllers\Erp']);

// WhatsApp Bot
$routes->get('erp/bot-wa',          'BotWA::index',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bot-wa/save',    'BotWA::save',      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bot-wa/toggle',  'BotWA::toggle',    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bot-wa/savetrial', 'BotWA::savetrial', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// organization chart
$routes->get('erp/chart/', 'Application::org_chart', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// struktur agen AI (dipelihara dari halaman bagan organisasi)
$routes->post('erp/agent-roster/save', 'AgentRoster::save', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// subscription
$routes->get('erp/my-subscription/', 'Subscription::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/subscription-expired/', 'Subscription::subscription_expired', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/upgrade-subscription/(:segment)', 'Subscription::upgrade_subscription', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/subscription-list/', 'Subscription::more_subscriptions', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// payment history
$routes->get('erp/my-payment-history/', 'Paymenthistory::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/payment-details/(:segment)', 'Paymenthistory::billing_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// contact support
$routes->get('erp/contact-support/', 'Contact::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// payroll
$routes->get('erp/payroll-list', 'Payroll::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/payroll-list/', 'Payroll::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/payroll/payslip_list', 'Payroll::payslip_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/payroll/set_salary_details', 'Payroll::set_salary_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/payroll-view/(:segment)', 'Payroll::payroll_view', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/employees/delete_courier_delivery', 'Employees::delete_courier_delivery', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('payroll/pdf/(:segment)', 'Payroll::download_payslip_public/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/payslip-history/', 'Payroll::payroll_history', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/advance-salary/', 'Payroll::advance_salary', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/loan-request/', 'Payroll::request_loan', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// thr
$routes->get('erp/thr-list/', 'Thr::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/thr/thr_list', 'Thr::thr_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/thr/pay_thr', 'Thr::pay_thr', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/thr/delete_thr', 'Thr::delete_thr', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// bonus
$routes->get('erp/bonus-list/', 'Bonus::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bonus/indicator_list', 'Bonus::indicator_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bonus/save_indicator', 'Bonus::save_indicator', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bonus/delete_indicator', 'Bonus::delete_indicator', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bonus/save_point_rate', 'Bonus::save_point_rate', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bonus/get_point_rate', 'Bonus::get_point_rate', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bonus-monthly/', 'Bonus::monthly', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bonus/monthly_list', 'Bonus::monthly_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bonus/recalc_month', 'Bonus::recalc_month', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bonus/staff_month_detail', 'Bonus::staff_month_detail', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bonus/save_manual_record', 'Bonus::save_manual_record', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bonus-yearly/', 'Bonus::yearly', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bonus/yearly_list', 'Bonus::yearly_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bonus/pay_bonus', 'Bonus::pay_bonus', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bonus/delete_payment', 'Bonus::delete_payment', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// invoices || Staff
$routes->get('erp/invoices-list/', 'Invoices::project_invoices', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/invoice-dashboard/', 'Invoices::invoice_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/invoice-payments-list/', 'Invoices::project_invoice_payment', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/create-new-invoice/', 'Invoices::create_invoice', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/invoice-calendar/', 'Invoices::invoice_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/invoice-detail/(:any)', 'Invoices::invoice_details/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/invoices/pay-flip/(:any)', 'Invoices::pay_with_flip/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/edit-invoice/(:segment)', 'Invoices::edit_invoice', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/print-invoice/(:segment)', 'Invoices::view_project_invoice', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// manual invoices (menu 'Buat Invoice Manual') || Staff
$routes->get('erp/manual-invoices-list', 'InvoicesManual::project_invoices', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/create-manual-invoice', 'InvoicesManual::create_invoice', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/create-manual-invoice/store', 'InvoicesManual::create_new_invoice', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/edit-manual-invoice/(:any)', 'InvoicesManual::edit_invoice/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/edit-manual-invoice/store', 'InvoicesManual::update_invoice', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/manual-invoice-detail/(:any)', 'InvoicesManual::invoice_details/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/print-manual-invoice/(:any)', 'InvoicesManual::download_pdf/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/delete-manual-invoice', 'InvoicesManual::delete_invoice', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// estimates || Staff
$routes->get('erp/rutin-harian', 'RutinHarian::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/rutin-harian/status-hari-ini', 'RutinHarian::status_hari_ini', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/estimates-list/', 'Estimates::project_estimates', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/create-new-estimate/', 'Estimates::create_estimate', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/estimates-calendar/', 'Estimates::estimates_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/estimate-detail/(:segment)', 'Estimates::estimate_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/edit-estimate/(:segment)', 'Estimates::edit_estimate', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/print-estimate/(:segment)', 'Estimates::view_project_estimate', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/estimates/get_completed_todos', 'Estimates::get_completed_todos', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// pengecekan || idk
$routes->get('erp/pengecekan-list/', 'Pengecekan::pengecekan', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/create-new-estimate/', 'Estimates::create_estimate', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/estimates-calendar/', 'Estimates::estimates_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/estimate-detail/(:segment)', 'Estimates::estimate_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/edit-estimate/(:segment)', 'Estimates::edit_estimate', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/print-estimate/(:segment)', 'Estimates::view_project_estimate', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// invoices || Clients
$routes->get('erp/my-invoices-list/', 'Invoices::invoices_client', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/my-invoice-payments-list/', 'RentalController::client_invoice_payment', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/my-invoices-calendar/', 'Invoices::client_invoice_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// staff attendance

$routes->get('erp/attendance_list', 'Timesheet::attendance_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/attendance/attendance_list', 'Timesheet::attendance_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/timesheet/attendance_list', 'Timesheet::attendance_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/timesheet/update_attendance_list', 'Timesheet::update_attendance_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/timesheet/update_attendance_list', 'Timesheet::update_attendance_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/timesheet/overtime_request_list', 'Timesheet::overtime_request_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/timesheet/approve_attendance', 'Timesheet::approve_attendance', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/todo/quick_approve_todo', 'Todo::quick_approve_todo', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/assets/approve_borrowing', 'Assets::approve_borrowing', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/leave/quick_approve_leave', 'Leave::quick_approve_leave', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);


$routes->get('erp/timesheet-dashboard/', 'Timesheet::timesheet_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/attendance-list/', 'Timesheet::attendance', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/attendance-info/(:segment)/(:segment)', 'Timesheet::attendance_view', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/manual-list/', 'Timesheet::update_attendance', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/manual-attendance/', 'Timesheet::update_attendance', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/monthly-attendance-view/', 'Timesheet::monthly_timesheet', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/monthly-attendance/', 'Timesheet::monthly_timesheet_filter', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/timesheet/monthly_attendance_list', 'Timesheet::monthly_attendance_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/timesheet-calendar/', 'Timesheet::timesheet_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// overtime request
$routes->get('erp/overtime-request/', 'Timesheet::overtime_request', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// custom fields
$routes->get('erp/custom-fields/', 'Customfields::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// Finance
$routes->get('erp/finance-dashboard/', 'Finance::finance_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/payees-list/', 'Finance::payees', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/payers-list/', 'Finance::payers', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/accounts-list/', 'Finance::bank_cash', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/deposit-list/', 'Finance::deposit', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/finance/bigseller_deposit', 'Finance::bigseller_deposit', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/expense-list/', 'Finance::expense', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/transfer-list/', 'Finance::transfer', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/account-ledger/(:segment)', 'Finance::account_ledger', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/transactions-list/', 'Finance::transactions', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/transaction-details/(:segment)', 'Finance::transaction_details', ['namespace' => 'App\Controllers\Erp']);
$routes->post('erp/delete-transaction/', 'Finance::delete_transaction', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/get-total-zakat', 'Finance::get_total_zakat', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/reset-zakat', 'Finance::reset_zakat', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// Simpanan Koperasi
$routes->get('erp/koperasi', 'Koperasi::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/koperasi/koperasi_list', 'Koperasi::koperasi_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/koperasi/add_request', 'Koperasi::add_request', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/koperasi/update_status', 'Koperasi::update_status', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/koperasi/add_saving', 'Koperasi::add_saving', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/koperasi/read_request', 'Koperasi::read_request', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/koperasi/delete_request', 'Koperasi::delete_request', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/koperasi/get_total_balance', 'Koperasi::get_total_balance', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// HR System
$routes->get('erp/system-reports', 'WorklogReport::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/system-reports/', 'WorklogReport::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/reports/worklog', 'WorklogReport::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/reports/worklog_report', 'WorklogReport::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/worklog-report', 'WorklogReport::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/attendance-report/', 'Reports::attendance_report', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/payroll-report/', 'Reports::payroll_report', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/project-report/', 'Reports::project_report', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/task-report/', 'Reports::task_report', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/invoice-report/', 'Reports::invoice_report', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/leave-report/', 'Reports::leave_report', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/training-report/', 'Reports::training_report', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/account-statement/', 'Reports::account_statement', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/purchases-report/', 'Reports::purchases_report', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/sales-order-report/', 'Reports::salesorder_report', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->group('erp', ['namespace' => 'App\Controllers\Erp'], function ($routes) {
	// Route untuk melihat estimate (tugas) berdasarkan bulan (format: YYYY-MM)
	$routes->get('estimate-report/month/(:any)', 'EstimateReport::viewTasks/$1');
});
$routes->get('erp/system-import/', 'Application::import', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/system-calendar/', 'Application::erp_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/company-settings/', 'Application::company_settings', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/company-constants/', 'Application::company_constants', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// recruitment
$routes->get('erp/jobs-dashboard/', 'Recruitment::recruitment_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/jobs-list/', 'Recruitment::jobs', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/view-job/(:segment)', 'Recruitment::job_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/candidates-list/', 'Recruitment::candidates', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/jobs-interviews/', 'Recruitment::interviews', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/promotion-list/', 'Recruitment::promotions', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/create-new-job/', 'Recruitment::create_job', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/edit-a-job/(:segment)', 'Recruitment::edit_job', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// projects||Staff
$routes->get('erp/projects-dashboard/', 'Projects::projects_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/projects-list/', 'Projects::projects', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/projects-calendar/', 'Projects::projects_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/projects-scrum-board/', 'Projects::projects_scrum_board', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/project-detail/(:segment)', 'Projects::project_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/projects-grid/', 'Projects::projects_grid', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/projects/get_project_members', 'Projectss::get_project_members', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// projects||Clients
$routes->get('erp/my-projects-list/', 'Projects::projects_client', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/project-details/(:segment)', 'Projects::client_project_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// projects||Staff
$routes->get('erp/projects-dashboard-aja/', 'Projectss::projects_dashboard', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/projects-list-aja/', 'Projectss::projects', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/projects-calendar-aja/', 'Projectss::projects_calendar', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/projects-scrum-board-aja/', 'Projectss::projects_scrum_board', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/project-detail-aja/(:segment)', 'Projectss::project_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/projects-grid-aja/', 'Projectss::projects_grid', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// projects||Clients
$routes->get('erp/my-projects-list-aja/', 'Projectss::projects_client', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// $routes->get('erp/project-details-aja/(:segment)', 'Projectss::client_project_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// rentals
$routes->get('erp/get-client-invoice-payment', 'RentalController::get_client_invoice_payment', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/ktp/(:num)', 'RentalController::ktp/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals/download-invoice/(:num)', 'RentalController::download_invoice/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals/download-invoice/(:num)/(:num)', 'RentalController::download_invoice/$1/$2', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals/invoice/(:num)', 'RentalController::invoice/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals/invoice/(:num)/(:num)', 'RentalController::invoice/$1/$2', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals/download-kwitansi/(:num)', 'RentalController::download_kwitansi/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals/kwitansi/(:num)', 'RentalController::kwitansi/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/invoices/download-pdf/(:any)', 'Invoices::download_pdf/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/detail/(:num)', 'RentalController::detail/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/delete/(:num)', 'RentalController::deleteRental/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/block-renter/(:num)', 'RentalController::blockRenter/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/unblock-renter/(:num)', 'RentalController::unblockRenter/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/return-deposit/(:num)', 'RentalController::returnDeposit/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/upload-foto-pengembalian/(:num)', 'RentalController::upload_foto_pengembalian/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/upload-foto-gudang/(:num)',       'RentalController::upload_foto_gudang/$1',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/upload-foto-serah-terima/(:num)', 'RentalController::upload_foto_serah_terima/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/handover/(:num)', 'RentalController::handover/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals/agreement/(:num)', 'RentalController::agreement/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals/bast/(:num)', 'RentalController::bast/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals/sp1/(:num)', 'RentalController::sp1/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals/sp3/(:num)', 'RentalController::sp3/$1', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/rentals-list/', 'RentalController::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals-list', 'RentalController::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['get', 'post'], 'duitku/callback', 'DuitkuController::callback', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/duitku/methods', 'DuitkuController::methods', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/duitku/create-payment/(:num)', 'DuitkuController::createPayment/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/export-excel', 'RentalController::export_excel', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/orders-history/', 'RentalController::transactions_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/orders-history', 'RentalController::transactions_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/app-orders/detail/(:num)', 'Orders::app_order_detail/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

$routes->get('erp/rentals/create', 'RentalController::create', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/edit/(:num)', 'RentalController::edit/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/update/(:num)', 'RentalController::update/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/store',  'RentalController::store', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/billing/mark-paid', 'RentalController::billing_mark_paid', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/billing/send',      'RentalController::billing_send',      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/extend',  'RentalController::extend', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/ajax_list', 'Erp\RentalsController::ajax_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/rental_list', 'RentalController::rental_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals-grid', 'RentalController::grid', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/delete/(:num)', 'RentalController::delete/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/updatePaymentStatus', 'RentalController::updatePaymentStatus', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/update_status/(:num)', 'RentalController::update_status/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/rentals/update_documents/(:num)', 'RentalController::update_documents/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/getPriceByDuration', 'RentalController::getPriceByDuration', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/rentals/calendar', 'Erp\RentalController::calendar');

// Google Contacts Sync (Akun Bisnis / WhatsApp Bisnis)
$routes->get('erp/google-contacts/status',               'GoogleContacts::status',                 ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/google-contacts/connect',              'GoogleContacts::connect',                ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/google-contacts/callback',             'GoogleContacts::callback',               ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/google-contacts/disconnect',          'GoogleContacts::disconnect',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/google-contacts/save-contact/(:num)', 'GoogleContacts::save_contact/$1',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/google-contacts/sync-all',            'GoogleContacts::sync_all',               ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// Sinkron kontak otomatis tiap hari 00:00 WIB oleh cron sistem (tanpa sesi login).
// Dilindungi token rahasia: setelan ci_agent_settings.api_token (cadangan: env server).
// Sengaja di luar filter checklogin karena dipanggil cron, bukan browser.
$routes->get('erp/google-contacts/cron-sync',            'GoogleContacts::cron_sync',              ['namespace' => 'App\Controllers\Erp']);

// Pembayaran Otomatis Flip (Disbursement)
$routes->get('erp/auto-payments',                     'AutoPayments::index',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/auto-payments/save',               'AutoPayments::save',            ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/auto-payments/delete/(:num)',      'AutoPayments::delete/$1',       ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/auto-payments/toggle/(:num)',      'AutoPayments::toggle_status/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/auto-payments/inquire',            'AutoPayments::inquire_account', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/auto-payments/execute-now/(:num)', 'AutoPayments::execute_now/$1',  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/auto-payments/cron',                'AutoPayments::cron_process',    ['namespace' => 'App\Controllers\Erp']);
$routes->post('erp/auto-payments/webhook',            'AutoPayments::webhook',         ['namespace' => 'App\Controllers\Erp']);
$routes->post('flip/disbursement-callback',           'AutoPayments::webhook',         ['namespace' => 'App\Controllers\Erp']);

// Graph Menu Route
$routes->get('erp/inventory/source_graph', 'Laptop::source_graph', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/inventory/customer_sources', 'Laptop::customer_sources', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/inventory/add_customer_source', 'Laptop::add_customer_source', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/inventory/delete_customer_source/(:num)', 'Laptop::delete_customer_source/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Assets & Borrowing
$routes->get('erp/borrowing-goods', 'Assets::borrowing_goods', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/borrowing/borrowing_list', 'Assets::borrowing_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);


/***************************************************************************************************************/
/***************************************************************************************************************/
// INVENTORY
$routes->get('erp/suppliers-list/', 'Suppliers::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/warehouse-list/', 'Warehouse::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/product-list/', 'Products::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/product-view/(:segment)', 'Products::product_view', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/out-of-stock-products/', 'Products::out_of_stock', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/expired-products/', 'Products::expired_stock', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// laptop units
$routes->get('erp/laptop-units', 'LaptopUnits::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptop-units/list', 'LaptopUnits::unit_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptop-units/track-record', 'LaptopUnits::track_record_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptop-units/track-record-stats', 'LaptopUnits::track_record_stats', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/laptop-units/store', 'LaptopUnits::store', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptop-units/read', 'LaptopUnits::read_unit', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/laptop-units/update', 'LaptopUnits::update', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->match(['post', 'delete'], 'erp/laptop-units/delete', 'LaptopUnits::delete', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// real inventory frfr
$routes->get('erp/suppliers-list-aja/', 'Supplierss::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/warehouse-list-aja', 'Warehousee::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/warehouse-list-aja-json', 'Warehousee::warehouse_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/product-list-aja/', 'Productss::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/product-view-aja/(:segment)', 'Productss::product_view', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/out-of-stock-products-aja/', 'Productss::out_of_stock', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/expired-products-aja/', 'Productss::expired_stock', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/add-product/', 'Productss::add_product', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/productss/edit_voucher/(:num)', 'Productss::edit_voucher/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/productss/update_voucher/(:num)', 'Productss::update_voucher/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/productss/delete_voucher/(:num)', 'Productss::delete_voucher/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/productss/product_list', 'Productss::product_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/productss/out_of_stock_list', 'Productss::out_of_stock_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/productss/expired_product_list', 'Productss::expired_product_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// purchases
$routes->get('erp/create-purchase/', 'Purchases::create_purchase', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/stock-purchases/', 'Purchases::stock_purchases', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/purchase-detail/(:segment)', 'Purchases::purchase_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/edit-purchase/(:segment)', 'Purchases::edit_purchase', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/print-purchase/(:segment)', 'Purchases::view_purchase_invoice', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// orders
$routes->get('erp/create-order/', 'Orders::create_order', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/stock-orders/', 'Orders::stock_orders', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/paid-orders/', 'Orders::paid_orders', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/unpaid-orders/', 'Orders::unpaid_orders', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/invoice-orders/', 'Orders::invoice_orders', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/delete_invoice', 'Orders::delete_invoice', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/packed-orders/', 'Orders::packed_orders', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/delivered-orders/', 'Orders::delivered_orders', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/cancelled-orders/', 'Orders::cancelled_orders', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/order-detail/(:segment)', 'Orders::order_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/edit-order/(:segment)', 'Orders::edit_order', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/print-order/(:segment)', 'Orders::view_order_invoice', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// offer
$routes->get('erp/price-offers/', 'Orders::price_offers', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/create-offer/', 'Orders::create_offer', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// Order quotes
$routes->get('erp/create-quote/', 'Orderquotes::create_quote', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/order-quotes/', 'Orderquotes::stock_quoteorders', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/quote-detail/(:segment)', 'Orderquotes::quote_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/edit-quote/(:segment)', 'Orderquotes::edit_quote', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/print-quote/(:segment)', 'Orderquotes::view_quote_order', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// email bills
$routes->get('erp/bills', 'BillController::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bills/create', 'BillController::create', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bills/store', 'BillController::store', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// account status
$routes->get('erp/user-status/api', 'UserStatus::api', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/user-status/agen-cek', 'UserStatus::api_agen_cek', ['namespace' => 'App\\Controllers\\Erp']);
$routes->get('erp/user-status', 'UserStatus::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/user_activity', 'UserStatus::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/user_status', 'UserStatus::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/user_status', 'UserStatus::getStatusBadge', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// companies list
$routes->get('erp/companies-list', 'Companies::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/company-detail/(:segment)', 'Companies::company_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// membership list
$routes->get('erp/membership-list', 'Membership::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/membership-detail/(:segment)', 'Membership::membership_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// staff users
$routes->get('erp/super-users', 'Users::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/users-role', 'Users::role', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/user-detail/(:segment)', 'Users::user_details', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// notes
$routes->group('erp/notes/', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin'], function ($routes) {
	$routes->get('/', 'Notes::index');
	$routes->get('create', 'Notes::create');
	$routes->post('store', 'Notes::store');
	$routes->post('update/(:num)', 'Notes::update/$1');
	$routes->get('delete/(:num)', 'Notes::delete/$1');

	// ==============================
	// ðŸ‘¥ SHARE / COLLABORATION ROUTES
	// ==============================
	$routes->post('share', 'Notes::share');
	$routes->get('collaborators/(:num)', 'Notes::collaborators/$1');
	$routes->post('unshare', 'Notes::unshare');
	$routes->post('pin/(:num)', 'Notes::pin/$1');
});

// laptop crud
$routes->get('erp/laptops', 'Laptop::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptops/create', 'Laptop::create', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptops/view/(:num)', 'Laptop::view/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptops/edit/(:num)', 'Laptop::edit/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// penyewa crud
$routes->get('erp/penyewa', 'Penyewa::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/penyewa/create', 'Penyewa::create', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/penyewa/view/(:num)', 'Penyewa::view/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/penyewa/edit/(:num)', 'Penyewa::edit/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// chat
$routes->get('erp/chat', 'Chat::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/chat/(:num)', 'Chat::index/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// get rental price
// $routes->get('erp/rental/getLaptopPrice/(:segment)', 'RentalController::getLaptopPrice/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// rental price
// Rental Accessories
$routes->get( 'erp/accessories',               'RentalAccessory::index',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/accessories/list',          'RentalAccessory::list',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/accessories/read',          'RentalAccessory::read',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/accessories/store',         'RentalAccessory::store',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/accessories/update',        'RentalAccessory::update',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/accessories/toggle-publish','RentalAccessory::toggle_publish', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get( 'erp/accessories/delete',        'RentalAccessory::delete',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

$routes->get('erp/laptop-price', 'Laptopprice::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptop-price/list', 'Laptopprice::price_list', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptop-price/read_laptop_price', 'Laptopprice::read_laptop_price', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptopprice/read_laptop_price', 'Laptopprice::read_laptop_price', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptop-price/edit', 'Laptopprice::read_laptop_price', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/laptopprice/update_laptop_price', 'Laptopprice::update_laptop_price', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/laptop-price/update_laptop_price', 'Laptopprice::update_laptop_price', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/laptop-price/update', 'Laptopprice::update_laptop_price', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/laptop-price/add-price', 'Laptopprice::add_price', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptop-price/delete', 'Laptopprice::delete', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/laptopprice/delete', 'Laptopprice::delete', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);


// wilayah
$routes->get('erp/wilayah/regencies/(:num)', 'WilayahController::getRegencies/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/wilayah/districts/(:num)', 'WilayahController::getDistricts/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/wilayah/villages/(:num)', 'WilayahController::getVillages/$1', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// Add this to your Routes.php
$routes->post('flip/callback', 'FlipCallback::index', ['namespace' => 'App\Controllers\Erp']);
// ── Reminders (Sync MyISN) ──────────────────────────────────────────
$routes->get(  'erp/reminders',                    'Reminders::index',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get(  'erp/reminders/get_reminders',      'Reminders::get_reminders',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post( 'erp/reminders/add',                'Reminders::add_reminder',      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post( 'erp/reminders/update/(:num)',      'Reminders::update_reminder/$1',['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post( 'erp/reminders/toggle/(:num)',      'Reminders::toggle_reminder/$1',['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post( 'erp/reminders/delete/(:num)',      'Reminders::delete_reminder/$1',['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
// ────────────────────────────────────────────────────────────────────
$routes->post('erp/rentals/extend', 'RentalController::extend', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

$routes->get('erp/download', 'Download::index', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/app-version', 'App_version::index', ['namespace' => 'App\Controllers\Erp']);
$routes->post('erp/app-version/simpan', 'App_version::simpan', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/app-version/buat-tabel', 'App_version::buatTabel', ['namespace' => 'App\Controllers\Erp']);
$routes->get('erp/app-version/kelola', 'App_version::kelola', ['namespace' => 'App\Controllers\Erp']);
$routes->post('erp/app-version/add_version', 'App_version::add_version', ['namespace' => 'App\Controllers\Erp']);
$routes->match(['post', 'delete'], 'erp/app-version/delete_version', 'App_version::delete_version', ['namespace' => 'App\Controllers\Erp']);

// ============================================================
// BUDGET & EXPENSES MODULE
// ============================================================
$routes->get('erp/budget-dashboard',              'Budget::budget_dashboard',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budgets',                       'Budget::budgets',                  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/budget_grid_list',       'Budget::budget_grid_list',         ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/budget_stats',           'Budget::budget_stats',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/read_budget',            'Budget::read_budget',              ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/budget/add_budget',            'Budget::add_budget',               ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/budget/update_budget',         'Budget::update_budget',            ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/budget/delete_budget',         'Budget::delete_budget',            ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/expenses',                      'Budget::expenses',                 ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/expense_grid_list',      'Budget::expense_grid_list',        ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/expense_stats',          'Budget::expense_stats',            ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/read_expense',           'Budget::read_expense',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/budget/add_expense',           'Budget::add_expense',              ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/budget/update_expense',        'Budget::update_expense',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/budget/delete_expense',        'Budget::delete_expense',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/expense-approvals',             'Budget::expense_approvals',        ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/approval_list',          'Budget::approval_list',            ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/approval_stats',         'Budget::approval_stats',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/budget/approve_expense',       'Budget::approve_expense',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/budget/reject_expense',        'Budget::reject_expense',           ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/dashboard_stats',        'Budget::dashboard_stats',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/get_budgets_by_project', 'Budget::get_budgets_by_project',   ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/budget/get_tasks_by_project',   'Budget::get_tasks_by_project',     ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// ============================================================
// BUGS MODULE
// ============================================================
$routes->get('erp/bugs',                            'Bugs::index',                      ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bugs/bugs_list',                  'Bugs::bugs_list',                  ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bugs/add_bug',                   'Bugs::add_bug',                    ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bugs/read_bug',                   'Bugs::read_bug',                   ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bugs/dialog_bug',                 'Bugs::dialog_bug',                 ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bugs/delete_bug',                'Bugs::delete_bug',                 ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bugs/add_comment',               'Bugs::add_comment',                ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bugs/delete_comment',            'Bugs::delete_comment',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bugs/add_attachment',            'Bugs::add_attachment',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bugs/delete_attachment',         'Bugs::delete_attachment',          ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bugs/get_milestones',             'Bugs::get_milestones',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bug-status',                      'Bugs::bug_status',                 ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bugs/bug_status_list',            'Bugs::bug_status_list',            ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('erp/bugs/add_bug_status',            'Bugs::add_bug_status',             ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/bugs/create_tables',              'Bugs::create_tables',              ['namespace' => 'App\Controllers\Erp']);

$routes->get('erp/app-tracking', 'AppTracking::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/app-tracking/realtime-data', 'AppTracking::get_realtime_data', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/app-version/download/(:any)', 'App_version::download/$1', ['namespace' => 'App\Controllers\Erp']);

$routes->get('erp/web-tracking', 'WebTracking::index', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->get('erp/web-tracking/realtime-data', 'WebTracking::get_realtime_data', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('api/web-tracking/ping', 'WebTracking::ping', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);
$routes->post('api/web-tracking/log-health', 'WebTracking::log_health', ['namespace' => 'App\Controllers\Erp', 'filter' => 'checklogin']);

// ╔════════════════════════════════════════════════════════════════════════════╗
// ║               FOXGEEN MOBILE API ROUTES (Bypass Auth Filter)               ║
// ╚════════════════════════════════════════════════════════════════════════════╝
$routes->group('mobileapi', ['filter' => 'mobile_maintenance'], function ($routes) {
	$routes->post('login', 'MobileApi::login');
	
	// Password Manager Routes
	$routes->get('get_passwords', 'MobileApi::get_passwords');
	$routes->get('get_password_details', 'MobileApi::get_password_details');
	$routes->get('get_password_share_list', 'MobileApi::get_password_share_list');
	$routes->post('share_password_account', 'MobileApi::share_password_account');
	$routes->post('revoke_password_share', 'MobileApi::revoke_password_share');
	$routes->post('save_password_entry', 'MobileApi::save_password_entry');
	$routes->post('delete_password_entry', 'MobileApi::delete_password_entry');
	$routes->post('register', 'MobileApi::register');
	$routes->post('send_otp', 'MobileApi::send_otp');
	$routes->post('verify_otp', 'MobileApi::verify_otp');
	$routes->post('register_biometric', 'MobileApi::register_biometric');
	$routes->post('login_biometric', 'MobileApi::login_biometric');
	$routes->get('get_dashboard_data', 'MobileApi::get_dashboard_data');
	$routes->get('get_reports_data', 'MobileApi::get_reports_data');
	$routes->get('get_profile_details', 'MobileApi::get_profile_details');
	$routes->get('get_provinces', 'MobileApi::get_provinces');
	$routes->get('get_regencies', 'MobileApi::get_regencies');
	$routes->post('delete_biometric', 'MobileApi::delete_biometric');
	$routes->post('update_biometric_status', 'MobileApi::update_biometric_status');
	$routes->post('google_login', 'MobileApi::google_login');
	$routes->post('update_profile', 'MobileApi::update_profile');
	$routes->get('get_announcements', 'MobileApi::get_announcements');
	$routes->get('get_announcement_details', 'MobileApi::get_announcement_details');
	$routes->get('get_unread_announcements_count', 'MobileApi::get_unread_announcements_count');
	$routes->post('mark_announcement_seen', 'MobileApi::mark_announcement_seen');
	$routes->post('mark_all_announcements_seen', 'MobileApi::mark_all_announcements_seen');
	$routes->post('clear_seen_announcements', 'MobileApi::clear_seen_announcements');
	$routes->post('save_fcm_token', 'MobileApi::save_fcm_token');
	$routes->get('test_push_direct', 'MobileApi::test_push_direct');
	$routes->get('fcm_diagnostics', 'MobileApi::fcm_diagnostics');
	$routes->get('get_unread_todos_count', 'MobileApi::get_unread_todos_count');
	$routes->post('mark_todo_seen', 'MobileApi::mark_todo_seen');
	$routes->get('get_attendance', 'MobileApi::get_attendance');
	$routes->post('clock_in', 'MobileApi::clock_in');
	$routes->post('clock_break', 'MobileApi::clock_break');
	$routes->post('clock_out', 'MobileApi::clock_out');
	$routes->get('status', 'MobileApi::status');
	$routes->post('heartbeat', 'MobileApi::heartbeat');
	$routes->post('track_session', 'MobileApi::track_session');
	$routes->post('track_events_batch', 'MobileApi::track_events_batch');
	$routes->get('get_maintenance_settings', 'MobileApi::get_maintenance_settings');
	$routes->post('update_maintenance_settings', 'MobileApi::update_maintenance_settings');
	$routes->get('display_gdrive_file/(:any)', 'MobileApi::display_gdrive_file/$1');
	$routes->get('app_version', 'MobileApi::app_version');
	$routes->get('get_employees', 'MobileApi::get_employees');
	$routes->post('get_employee_detail', 'MobileApi::get_employee_detail');
	$routes->post('update_employee', 'MobileApi::update_employee');
	$routes->get('get_departments', 'MobileApi::get_departments');
	$routes->get('get_clients', 'MobileApi::get_clients');
	$routes->get('get_designations', 'MobileApi::get_designations');
	$routes->get('get_shifts', 'MobileApi::get_shifts');
	$routes->get('get_religions', 'MobileApi::get_religions');
	$routes->post('delete_employee', 'MobileApi::delete_employee');
	$routes->match(['get', 'post'], 'get_todos', 'MobileApi::get_todos');
	$routes->match(['get', 'post'], 'get_jobdesks', 'MobileApi::get_jobdesks');
	$routes->post('save_jobdesk', 'MobileApi::save_jobdesk');
	$routes->post('delete_jobdesk', 'MobileApi::delete_jobdesk');
	$routes->post('add_todo', 'MobileApi::add_todo_mobile');
	$routes->post('toggle_todo', 'MobileApi::toggle_todo');
	$routes->post('delete_todo', 'MobileApi::delete_todo_mobile');
	$routes->post('edit_todo', 'MobileApi::edit_todo_mobile');
	$routes->post('delete_account', 'MobileApi::delete_account');

	// Projects & Tasks
	$routes->get('get_projects', 'MobileApi::get_projects');
	$routes->get('get_project_stats', 'MobileApi::get_project_stats');
	$routes->get('get_project_details', 'MobileApi::get_project_details');
	$routes->post('add_project', 'MobileApi::add_project');
	$routes->post('update_project_details', 'MobileApi::update_project_details');
	$routes->post('delete_project', 'MobileApi::delete_project');
	$routes->get('get_tasks', 'MobileApi::get_tasks');
	$routes->get('get_task_details', 'MobileApi::get_task_details');
	$routes->post('add_task', 'MobileApi::add_task');
	$routes->post('update_task_status', 'MobileApi::update_task_status');
	$routes->post('delete_task', 'MobileApi::delete_task');
	$routes->get('get_all_projects', 'MobileApi::get_all_projects');
	$routes->post('update_task_details', 'MobileApi::update_task_details');
	$routes->get('get_task_discussions', 'MobileApi::get_task_discussions');
	$routes->post('add_task_discussion', 'MobileApi::add_task_discussion');
	$routes->post('delete_task_discussion', 'MobileApi::delete_task_discussion');
	$routes->get('get_task_notes', 'MobileApi::get_task_notes');
	$routes->post('add_task_note', 'MobileApi::add_task_note');
	$routes->post('delete_task_note', 'MobileApi::delete_task_note');
	$routes->get('get_task_files', 'MobileApi::get_task_files');
	$routes->post('upload_task_file', 'MobileApi::upload_task_file');
	$routes->post('delete_task_file', 'MobileApi::delete_task_file');
	$routes->get('get_project_todos', 'MobileApi::get_project_todos');
	$routes->post('add_project_todo', 'MobileApi::add_project_todo');
	$routes->post('edit_project_todo', 'MobileApi::edit_project_todo');
	$routes->post('toggle_project_todo', 'MobileApi::toggle_project_todo');
	$routes->post('delete_project_todo', 'MobileApi::delete_project_todo');

	// Helpdesk
	$routes->post('get_tickets', 'MobileApi::get_tickets');
	$routes->get('get_helpdesk_stats', 'MobileApi::get_helpdesk_stats');
	$routes->post('create_ticket', 'MobileApi::create_ticket');
	$routes->get('get_ticket_details', 'MobileApi::get_ticket_details');
	$routes->post('add_ticket_reply', 'MobileApi::add_ticket_reply');
	$routes->post('delete_ticket', 'MobileApi::delete_ticket');
	
	// Employee Form & Add Employee
	$routes->post('get_employee_form_data', 'MobileApi::get_employee_form_data');
	$routes->post('add_employee', 'MobileApi::add_employee');
	
	// Employee Profile Edit endpoints
	$routes->post('add_experience', 'MobileApi::add_experience');
	$routes->post('delete_experience', 'MobileApi::delete_experience');
	$routes->post('add_education', 'MobileApi::add_education');
	$routes->post('delete_education', 'MobileApi::delete_education');
	$routes->post('add_user_document', 'MobileApi::add_user_document');
	$routes->post('delete_user_document', 'MobileApi::delete_user_document');

	// Worklog
	$routes->get('get_worklog_stats', 'MobileApi::get_worklog_stats');
	$routes->get('get_worklog_list', 'MobileApi::get_worklog_list');
	$routes->get('get_worklog_details', 'MobileApi::get_worklog_details');
	$routes->get('get_job_desk_list', 'MobileApi::get_job_desk_list');
	$routes->post('save_worklog', 'MobileApi::save_worklog');
	$routes->post('delete_worklog', 'MobileApi::delete_worklog');

	// Payroll
	$routes->get('get_payroll_staff_list', 'MobileApi::get_payroll_staff_list');
	$routes->get('get_payroll_accounts', 'MobileApi::get_payroll_accounts');
	$routes->get('get_payroll_preview', 'MobileApi::get_payroll_preview');
	$routes->get('get_payroll_history', 'MobileApi::get_payroll_history');
	$routes->get('get_payslip_details', 'MobileApi::get_payslip_details');
	$routes->post('execute_payroll_payment', 'MobileApi::execute_payroll_payment');

	// Rent Plan
	$routes->get('get_rent_plans', 'MobileApi::get_rent_plans');
	$routes->get('get_order_history', 'MobileApi::get_order_history');

	// Notifikasi "ada pesan yang harus dibalas" (pengantaran/admin) — hanya
	// untuk staff ber-menu Rent Plan, lihat HandoffNotifController.
	$routes->get('get_handoff_antrean', 'MobileApi::get_handoff_antrean');
	$routes->post('tandai_handoff_dibalas', 'MobileApi::tandai_handoff_dibalas');

	// ALIAS — kontrak yang dipakai APLIKASI ANDROID (repo android-iskom, cabang
	// feat/pesan-perlu-dibalas): $baseUrl . '/bot/handoff-antrean' dan
	// $baseUrl . '/bot/handoff-selesai'. Alamat lama di atas TETAP ada supaya
	// pemakai lamanya tidak rusak; keduanya menuju controller yang sama.
	$routes->get('bot/handoff-antrean', 'MobileApi::bot_handoff_antrean');
	$routes->post('bot/handoff-selesai', 'MobileApi::bot_handoff_selesai');
	$routes->get('get_rent_plan_detail', 'MobileApi::get_rent_plan_detail');
	$routes->get('get_rentals_summary', 'MobileApi::get_rentals_summary');
	$routes->get('get_rental_extensions', 'MobileApi::get_rental_extensions');
	$routes->get('get_rental_deposits', 'MobileApi::get_rental_deposits');
	$routes->get('get_leave_quota', 'MobileApi::get_leave_quota');
	$routes->get('get_monthly_attendance_summary', 'MobileApi::get_monthly_attendance_summary');
	$routes->get('get_payslip_history', 'MobileApi::get_payslip_history');
	$routes->post('request_advance_salary', 'MobileApi::request_advance_salary');
	$routes->post('update_rent_plan_status', 'MobileApi::update_rent_plan_status');
	$routes->post('update_rent_plan_detail', 'MobileApi::update_rent_plan_detail');
	$routes->get('get_customer_dashboard', 'MobileApi::get_customer_dashboard');
	
	// Add Rent Plan
	$routes->get('get_rent_form_data', 'MobileApi::get_rent_form_data');
	$routes->get('get_customer_info', 'MobileApi::get_customer_info');
	$routes->get('get_districts', 'MobileApi::get_districts');
	$routes->get('get_villages', 'MobileApi::get_villages');
	$routes->post('store_rent_plan', 'MobileApi::store_rent_plan');
	$routes->post('save_debt', 'MobileApi::save_debt');
	$routes->post('pay_installment', 'MobileApi::pay_installment');
	$routes->post('process_rental_payment', 'MobilePaymentApi::process_payment');
	$routes->post('delete_debt', 'MobileApi::delete_debt');

	// Helpdesk
	$routes->post('get_tickets', 'MobileApi::get_tickets');
	$routes->get('get_helpdesk_stats', 'MobileApi::get_helpdesk_stats');
	$routes->post('create_ticket', 'MobileApi::create_ticket');
	$routes->get('get_ticket_details', 'MobileApi::get_ticket_details');
	$routes->post('add_ticket_reply', 'MobileApi::add_ticket_reply');
	$routes->post('delete_ticket', 'MobileApi::delete_ticket');
	$routes->post('extend_rental', 'MobileApi::extend_rental');
	$routes->post('delete_rent_plan', 'MobileApi::delete_rent_plan');

	// Aset, Inventaris & Maintenance
	$routes->get('get_my_assets', 'MobileApi::get_my_assets');
	$routes->post('report_asset_damage', 'MobileApi::report_asset_damage');
	$routes->post('handover_asset', 'MobileApi::handover_asset');
	$routes->get('get_asset_handover_history', 'MobileApi::get_asset_handover_history');

	// Finance
	$routes->get('get_finance_meta', 'MobileApi::get_finance_meta');
	$routes->get('get_finance_dashboard', 'MobileApi::get_finance_dashboard');
	$routes->get('get_finance_accounts', 'MobileApi::get_finance_accounts');
	$routes->get('get_finance_transactions', 'MobileApi::get_finance_transactions');
	$routes->post('store_finance_account', 'MobileApi::store_finance_account');
	$routes->post('store_finance_transaction', 'MobileApi::store_finance_transaction');
	$routes->post('update_finance_account', 'MobileApi::update_finance_account');
	$routes->post('update_finance_transaction', 'MobileApi::update_finance_transaction');
	$routes->post('delete_finance_account', 'MobileApi::delete_finance_account');
	$routes->post('delete_finance_transaction', 'MobileApi::delete_finance_transaction');

	// Creative Ideas
	$routes->get('get_creative_leaderboard', 'MobileApi::get_creative_leaderboard');
	$routes->get('get_creative_ideas', 'MobileApi::get_creative_ideas');
	$routes->post('submit_creative_idea', 'MobileApi::submit_creative_idea');
	$routes->post('update_creative_idea', 'MobileApi::update_creative_idea');
	$routes->post('delete_creative_idea', 'MobileApi::delete_creative_idea');


	// Maintenance Settings (Developer Mode)
	$routes->get('get_maintenance_settings', 'MobileApi::get_maintenance_settings');
	$routes->post('update_maintenance_settings', 'MobileApi::update_maintenance_settings');

	// AI Knowledge Base
	$routes->get('get_ai_knowledge', 'MobileApi::get_ai_knowledge');
	$routes->post('save_ai_knowledge', 'MobileApi::save_ai_knowledge');
	$routes->post('delete_ai_knowledge', 'MobileApi::delete_ai_knowledge');

	// Chat AI ISN (Super Admin Only)
	$routes->get('ai_chat_isn/history', 'MobileApi::ai_chat_isn_history');
	$routes->post('ai_chat_isn/send', 'MobileApi::ai_chat_isn_send');
	$routes->post('ai_chat_isn/clear', 'MobileApi::ai_chat_isn_clear');


	// Rental Plan Barcode Scan Update
	$routes->post('update_rental_barcode', 'MobileApi::update_rental_barcode');
	$routes->get('get_laptop_unit_by_barcode', 'MobileApi::get_laptop_unit_by_barcode');
	$routes->get('get_active_rental_by_barcode', 'MobileApi::get_active_rental_by_barcode');
	$routes->post('receive_rental_laptop', 'MobileApi::receive_rental_laptop');
	$routes->post('send_rental_laptop', 'MobileApi::send_rental_laptop');

	// Laptop Unit Management (Mobile)
	$routes->get('mobile_laptop_units', 'MobileApi::mobile_laptop_units');
	$routes->post('verify_laptop_barcode', 'MobileApi::verify_laptop_barcode');
	$routes->post('create_laptop_unit_from_scan', 'MobileApi::create_laptop_unit_from_scan');
	$routes->match(['get', 'post'], 'get_laptop_detail_scan', 'MobileApi::get_laptop_detail_scan');
	$routes->post('update_laptop_damage_notes', 'MobileApi::update_laptop_damage_notes');
	$routes->match(['get', 'post'], 'get_checklist_templates', 'MobileApi::get_checklist_templates');
	$routes->match(['get', 'post'], 'get_template_indicators', 'MobileApi::get_template_indicators');
	$routes->post('submit_laptop_inspection', 'MobileApi::submit_laptop_inspection');
	$routes->match(['get', 'post'], 'get_laptop_inspection_history', 'MobileApi::get_laptop_inspection_history');

	// Reminder
	$routes->get('get_reminders',    'MobileApi::get_reminders');
	$routes->post('add_reminder',    'MobileApi::add_reminder');
	$routes->post('update_reminder', 'MobileApi::update_reminder');
	$routes->post('toggle_reminder', 'MobileApi::toggle_reminder');
	$routes->post('delete_reminder', 'MobileApi::delete_reminder');

	// CRM Mobile Endpoints
	$routes->match(['get', 'post'], 'get_crm_categories', 'MobileApi::get_crm_categories');
	$routes->match(['get', 'post'], 'get_crm_leads', 'MobileApi::get_crm_leads');
	$routes->match(['get', 'post'], 'get_crm_lead_detail', 'MobileApi::get_crm_lead_detail');
	$routes->match(['get', 'post'], 'crm_lead_wa', 'MobileApi::crm_lead_wa');
	$routes->post('save_crm_lead', 'MobileApi::save_crm_lead');
	$routes->post('delete_crm_lead', 'MobileApi::delete_crm_lead');
	$routes->post('add_crm_lead_followup', 'MobileApi::add_crm_lead_followup');
	$routes->match(['get', 'post'], 'get_crm_customers', 'MobileApi::get_crm_customers');
	$routes->match(['get', 'post'], 'get_crm_customer_detail', 'MobileApi::get_crm_customer_detail');
	$routes->post('save_crm_customer', 'MobileApi::save_crm_customer');
	$routes->post('delete_crm_customer', 'MobileApi::delete_crm_customer');
	$routes->post('add_crm_customer_followup', 'MobileApi::add_crm_customer_followup');
	$routes->match(['get', 'post'], 'get_crm_competitors', 'MobileApi::get_crm_competitors');
	$routes->match(['get', 'post'], 'get_crm_competitor_detail', 'MobileApi::get_crm_competitor_detail');
	$routes->post('save_crm_competitor', 'MobileApi::save_crm_competitor');
	$routes->post('delete_crm_competitor', 'MobileApi::delete_crm_competitor');

	// Notes Mobile API
	$routes->get('get_notes', 'MobileApi::get_notes');
	$routes->post('save_note', 'MobileApi::save_note');
	$routes->post('delete_note', 'MobileApi::delete_note');
	$routes->post('toggle_note_pin', 'MobileApi::toggle_note_pin');

	// Pusat Persetujuan Agen AI (Approval Hub Super Admin)
	$routes->get('get_agent_approvals', 'Mobile\ApprovalController::get_agent_approvals');
	$routes->post('decide_agent_approval', 'Mobile\ApprovalController::decide_agent_approval');
	$routes->get('notify_approval_test', 'Mobile\ApprovalController::notify_approval_test');
	$routes->match(['get', 'post'], 'trigger_approval_push', 'Mobile\ApprovalController::trigger_approval_push');

	// Intercom Suara Kantor (Super Admin, rate-limited)
	$routes->match(['get', 'post'], 'intercom_say', 'Mobile\IntercomController::say');

	// Courier Live GPS Tracking
	$routes->post('kurir/start_trip',    'Mobile\KurirController::start_trip');
	$routes->post('kurir/ping_location', 'Mobile\KurirController::ping_location');
	$routes->post('kurir/end_trip',      'Mobile\KurirController::end_trip');
	$routes->get( 'kurir/active_trip',   'Mobile\KurirController::active_trip');
}); // ── END OF MOBILE API ROUTES ──────────────────────────────────────────────────

// CRM Customers Routes
$routes->get('erp/crm-customers', 'Erp\CrmCustomers::index', ['filter' => 'checklogin']);
$routes->get('erp/crm-customers/get-customers', 'Erp\CrmCustomers::get_customers', ['filter' => 'checklogin']);
$routes->post('erp/crm-customers/add-customer', 'Erp\CrmCustomers::add_customer', ['filter' => 'checklogin']);
$routes->post('erp/crm-customers/update-customer', 'Erp\CrmCustomers::update_customer', ['filter' => 'checklogin']);
$routes->match(['get', 'post', 'delete'], 'erp/crm-customers/delete-customer', 'Erp\CrmCustomers::delete_customer', ['filter' => 'checklogin']);
$routes->get('erp/crm-customers/read-customer', 'Erp\CrmCustomers::read_customer', ['filter' => 'checklogin']);
$routes->post('erp/crm-customers/add-followup', 'Erp\CrmCustomers::add_followup', ['filter' => 'checklogin']);
$routes->get('erp/crm-customers/import-lead/(:any)', 'Erp\CrmCustomers::import_lead/$1', ['filter' => 'checklogin']);
$routes->get('erp/crm-customers/send-wa/(:num)', 'Erp\CrmCustomers::send_wa/$1', ['filter' => 'checklogin']);
$routes->match(['get', 'post'], 'erp/crm-customers/sync-rentals', 'Erp\CrmCustomers::sync_rentals', ['filter' => 'checklogin']);

// ── CORE HR LEAVE / CUTI ROUTES ──
$routes->get('erp/leave-list', 'Erp\Leave::index', ['filter' => 'checklogin']);
$routes->get('erp/leave-status', 'Erp\Leave::leave_status', ['filter' => 'checklogin']);
$routes->get('erp/leave-calendar', 'Erp\Leave::leave_calendar', ['filter' => 'checklogin']);
$routes->get('erp/view-leave-info/(:any)', 'Erp\Leave::view_leave/$1', ['filter' => 'checklogin']);
$routes->get('erp/leave/leave_list', 'Erp\Leave::leave_list', ['filter' => 'checklogin']);
$routes->get('erp/leave/read_leave', 'Erp\Leave::read_leave', ['filter' => 'checklogin']);
$routes->get('erp/leave/get_employee_assigned_leave_types', 'Erp\Leave::get_employee_assigned_leave_types', ['filter' => 'checklogin']);
$routes->post('erp/leave/add_leave', 'Erp\Leave::add_leave', ['filter' => 'checklogin']);
$routes->post('erp/leave/update_leave_status', 'Erp\Leave::update_leave_status', ['filter' => 'checklogin']);
$routes->post('erp/leave/delete_leave', 'Erp\Leave::delete_leave', ['filter' => 'checklogin']);

// ── LEAVE POLICY SETTINGS (KEBIJAKAN CUTI) ──
$routes->get('erp/leave-policy', 'Erp\LeavePolicySettings::index', ['filter' => 'checklogin']);
$routes->get('erp/leave-policy/', 'Erp\LeavePolicySettings::index', ['filter' => 'checklogin']);
$routes->post('erp/leave-policy/store', 'Erp\LeavePolicySettings::store', ['filter' => 'checklogin']);
$routes->match(['get', 'post', 'delete'], 'erp/leave-policy/delete/(:num)', 'Erp\LeavePolicySettings::delete/$1', ['filter' => 'checklogin']);

// ── PROFIT & LOSS STATEMENT (LABA / RUGI) ──
$routes->get('erp/profit-loss', 'Erp\ProfitLoss::index', ['filter' => 'checklogin']);
$routes->get('erp/reports/profit-loss', 'Erp\ProfitLoss::index', ['filter' => 'checklogin']);
$routes->post('erp/profit-loss/get-statement', 'Erp\ProfitLoss::get_statement_ajax', ['filter' => 'checklogin']);
$routes->get('erp/profit-loss/print', 'Erp\ProfitLoss::print_statement', ['filter' => 'checklogin']);

/**
 * --------------------------------------------------------------------
 * Additional Routing
 * --------------------------------------------------------------------
 *
 * There will often be times that you need additional routing and you
 * need it to be able to override any defaults in this file. Environment
 * based routes is one such time. require() additional route files here
 * to make that happen.
 *
 * You will have access to the $routes object within that file without
 * needing to reload it.
 */
if (file_exists(APPPATH . 'Config/MobileRoutes.php')) {
	require APPPATH . 'Config/MobileRoutes.php';
}

if (file_exists(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php')) {
	require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}
