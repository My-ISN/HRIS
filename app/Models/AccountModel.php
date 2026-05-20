<?php
namespace App\Models;

use CodeIgniter\Model;

class AccountModel extends Model
{
    protected $table            = 'account';
    protected $primaryKey       = 'id_acc'; // IMPORTANT: Matches your DB
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['name', 'company_id'];
    protected $useTimestamps    = false; // Assuming you don't have created_at/updated_at columns
}