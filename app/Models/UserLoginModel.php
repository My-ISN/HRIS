<?php namespace App\Models;

use CodeIgniter\Model;

class UserLoginModel extends Model
{
    protected $table = 'ci_user_login';
    protected $primaryKey = 'login_id';

    protected $allowedFields = ['user_id', 'login_date'];
    protected $useTimestamps = false;
}
