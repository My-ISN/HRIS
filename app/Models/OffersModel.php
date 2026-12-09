<?php
namespace App\Models;

use CodeIgniter\Model;
	
class OffersModel extends Model {
 
    protected $table = 'ci_stock_offers';

    protected $primaryKey = 'offer_id';
    
	// get all fields of table
    protected $allowedFields = ['offer_id','offer_number','company_id','customer_id','customer_name_manual','customer_company','customer_address','invoice_month','invoice_date','invoice_due_date','sub_total_amount','discount_type','discount_figure','total_tax','tax_type','total_discount','grand_total','invoice_note','status','payment_method','created_at'];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
?>