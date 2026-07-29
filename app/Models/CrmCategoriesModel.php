<?php
namespace App\Models;

use CodeIgniter\Model;
	
class CrmCategoriesModel extends Model {
 
    protected $table = 'ci_crm_categories';

    protected $primaryKey = 'category_id';
    
    protected $allowedFields = ['category_id', 'company_id', 'name', 'template_wa', 'created_at'];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
?>
