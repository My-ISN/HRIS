<?php
namespace App\Models;

use CodeIgniter\Model;
	
class CompanysettingsModel extends Model {
 
    protected $table = 'ci_erp_company_settings';

    protected $primaryKey = 'setting_id';
    
    protected $allowedFields = ['setting_id','company_id','default_currency','default_currency_symbol','notification_position','notification_close_btn','notification_bar','date_format_xi','default_language','system_timezone','paypal_email','paypal_sandbox','paypal_active','stripe_secret_key','stripe_publishable_key','stripe_active','invoice_terms_condition','setup_modules','header_background','calendar_locale','datepicker_locale','login_page','login_page_text','updated_at','flip_api_key','rental_admin_fee','rental_deposit_ktp','rental_deposit_standar'];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
?>