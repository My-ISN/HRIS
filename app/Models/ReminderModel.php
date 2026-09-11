<?php
namespace App\Models;

use CodeIgniter\Model;

class ReminderModel extends Model {

    protected $table = 'ci_reminders';
    protected $primaryKey = 'reminder_id';

    protected $allowedFields = [
        'company_id',
        'user_id',
        'title',
        'reminder_date',
        'reminder_time',
        'zoom_url',
        'is_done',
        'is_notified',
        'completed_at',
        'created_at',
        'updated_at',
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
