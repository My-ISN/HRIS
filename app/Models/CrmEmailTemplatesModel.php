<?php
namespace App\Models;
use CodeIgniter\Model;
class CrmEmailTemplatesModel extends Model {
    protected $table            = 'ci_crm_email_templates';
    protected $primaryKey       = 'template_id';
    protected $allowedFields    = [
        'template_id','company_id','template_name','subject','template_content','is_default',
        'attachment_path','attachment_name','created_at','updated_at'
    ];
}
