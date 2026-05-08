<?php
namespace App\Models;

use CodeIgniter\Model;

class BugattachmentsModel extends Model {
 
    protected $table = 'ci_bug_attachments';

    protected $primaryKey = 'attachment_id';
    
    protected $allowedFields = ['attachment_id', 'bug_id', 'user_id', 'attachment_file', 'file_name', 'file_size', 'created_at'];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
