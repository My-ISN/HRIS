<?php
namespace App\Models;

use CodeIgniter\Model;

class CrmCompetitorLogsModel extends Model {
 
    protected $table = 'ci_crm_competitor_logs';
    protected $primaryKey = 'log_id';
    
    protected $allowedFields = [
        'log_id',
        'competitor_id',
        'company_id',
        'user_id',
        'log_type',
        'notes',
        'created_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
