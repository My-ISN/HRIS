<?php
namespace App\Models;

use CodeIgniter\Model;
	
class OfferitemsModel extends Model {
 
    protected $table = 'ci_stock_offer_items';

    protected $primaryKey = 'offer_item_id';
    
	// get all fields of table
    protected $allowedFields = ['offer_item_id','offer_id','item_id','item_qty','item_unit_price','item_sub_total','created_at'];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
?>