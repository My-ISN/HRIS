<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationReadsModel extends Model
{
    protected $table = 'ci_notification_reads';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'notification_id',
        'user_id',
        'read_at'
    ];
}
