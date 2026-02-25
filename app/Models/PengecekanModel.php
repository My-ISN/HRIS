<?php
namespace App\Models;

use CodeIgniter\Model;

class PengecekanModel extends Model {
 
    protected $table = 'ci_pengecekan';

    protected $primaryKey = 'pengecekan_id';
    
	// get all fields of table
    protected $allowedFields = ['pengecekan_id','company_id','type','pengecekan_nama','field_one','field_two','created_at','is_done'];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
?>