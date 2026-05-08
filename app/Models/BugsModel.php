<?php
namespace App\Models;

use CodeIgniter\Model;

class BugsModel extends Model {
 
    protected $table = 'ci_bugs';

    protected $primaryKey = 'bug_id';
    
    protected $allowedFields = [
        'bug_id', 'company_id', 'project_id', 'milestone_id', 'bug_title', 
        'description', 'priority', 'severity', 'steps_to_reproduce', 
        'expected_behavior', 'actual_behavior', 'environment', 
        'assigned_to', 'status', 'created_by', 'created_at'
    ];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
