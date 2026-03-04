<?php

namespace App\Models;

use CodeIgniter\Model;

class AIAssistantModel extends Model
{
    protected $table      = 'ci_ai_logs';
    protected $primaryKey = 'id';

    protected $allowedFields = ['user_id', 'prompt', 'response', 'template_used', 'worklog_id', 'created_at'];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = ''; // Kosong karena tidak pakai updated_at
}
