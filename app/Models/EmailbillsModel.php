<?php
namespace App\Models;

use CodeIgniter\Model;

class EmailbillsModel extends Model
{
    protected $table = 'ci_email_bills';
    protected $primaryKey = 'id';
    protected $allowedFields = ['bill_name', 'due_date', 'status'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
}