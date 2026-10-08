<?php
namespace App\Models;

use CodeIgniter\Model;

class CrmChatTemplatesModel extends Model {
    protected $table            = 'ci_crm_chat_templates';
    protected $primaryKey       = 'template_id';
    protected $allowedFields    = [
        'template_id',
        'company_id',
        'staff_user_id',
        'template_name',
        'template_content',
        'is_default',
        'created_at',
        'updated_at'
    ];
}
