<?php
namespace App\Models;

use CodeIgniter\Model;

class ProjecttodosModel extends Model {
 
    protected $table = 'ci_projects_todo_items';

    protected $primaryKey = 'project_todo_id';
    
    protected $allowedFields = [
        'project_todo_id',
        'project_id',
        'task_id',
        'company_id',
        'employee_id',
        'todo_text',
        'assigned_to',
        'is_completed',
        'completed_by',
        'completed_at',
        'created_at'
    ];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
}
?>
