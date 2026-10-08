<?php
namespace App\Models;

use CodeIgniter\Model;
	
class CrmLeadsModel extends Model {
 
    protected $table = 'ci_crm_leads';

    protected $primaryKey = 'lead_id';
    
    protected $allowedFields = [
        'lead_id',
        'company_id',
        'created_by',
        'client_name',
        'company_name', 
        'category_id', 
        'address', 
        'city', 
        'contact_number', 
        'email', 
        'website', 
        'notes', 
        'status', 
        'last_followup', 
        'next_followup', 
        'whatsapp_status', 
        'ai_draft_message',
        'ai_summary',
        'lead_score',
        'lead_source',
        'source_place_id',
        'wa_clicked_by',
        'wa_clicked_at',
        'created_at',
        'updated_at'
    ];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
?>
