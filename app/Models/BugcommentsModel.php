<?php
namespace App\Models;

use CodeIgniter\Model;

class BugcommentsModel extends Model {
 
    protected $table = 'ci_bug_comments';

    protected $primaryKey = 'comment_id';
    
    protected $allowedFields = ['comment_id', 'bug_id', 'user_id', 'comment', 'created_at'];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
