<?php 
namespace App\Models;

use CodeIgniter\Model;

class NotificationsModel extends Model
{
    protected $table = 'ci_notifications';
    protected $primaryKey = 'notification_id';
    protected $allowedFields = [
        'company_id',
        'subject',
        'notification_code',
        'department_id',
        'employee_id',
        'notification_priority',
        'description',
        'notification_status',
        'created_by',
        'created_at'
    ];
}
