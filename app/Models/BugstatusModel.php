<?php
namespace App\Models;

use CodeIgniter\Model;

class BugstatusModel extends Model {
 
    protected $table = 'ci_bug_status';

    protected $primaryKey = 'status_id';
    
    protected $allowedFields = ['status_id', 'company_id', 'status_name', 'status_color', 'created_at'];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
