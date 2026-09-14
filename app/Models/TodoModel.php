<?php
namespace App\Models;

use CodeIgniter\Model;
	
class TodoModel extends Model {
 
    protected $table = 'ci_todo_items';

    protected $primaryKey = 'todo_item_id';
    
	// get all fields of table
    protected $allowedFields = [
        'company_id',
        'user_id',
        'description',
        'image_path',
        'is_done',
        'created_at',
        'is_recurring',
        'seen_by_company',
        'yeeted_at',
        'priority',
        'done_at',
        'completed_at',
        'approval_status',
        'rejection_reason',
    ];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
?>