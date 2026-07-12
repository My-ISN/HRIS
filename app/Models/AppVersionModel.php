<?php

namespace App\Models;

use CodeIgniter\Model;

class AppVersionModel extends Model
{
    protected $table = 'ci_app_versions';
    protected $primaryKey = 'id';
    protected $allowedFields = ['version', 'link', 'force_update', 'app_size', 'notes', 'scheduled_at', 'gdrive_file_id', 'created_at', 'updated_at'];
    protected $useTimestamps = true;
}
