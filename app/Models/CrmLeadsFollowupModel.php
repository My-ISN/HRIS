<?php
namespace App\Models;

use CodeIgniter\Model;
	
class CrmLeadsFollowupModel extends Model {
 
    protected $table = 'ci_crm_leads_followup';

    protected $primaryKey = 'followup_id';
    
    protected $allowedFields = ['followup_id', 'lead_id', 'company_id', 'notes', 'status_updated', 'next_followup', 'created_at', 'created_by'];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
?>
