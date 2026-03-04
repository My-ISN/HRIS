<?php

namespace App\Models;

use CodeIgniter\Model;

class AnnouncementSeenModel extends Model
{
    protected $table = 'ci_announcements_seen';
    protected $primaryKey = 'seen_id';
    protected $allowedFields = ['seen_id', 'announcement_id', 'user_id', 'viewed_at'];
    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
