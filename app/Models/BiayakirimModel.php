<?php
namespace App\Models;

use CodeIgniter\Model;

class ConstantsModel extends Model {
 
    protected $table = 'ci_shipping_cost';

    protected $primaryKey = 'shipping_id';
    
	// get all fields of table
    protected $allowedFields = ['shipping_id','location','cost'];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
?>