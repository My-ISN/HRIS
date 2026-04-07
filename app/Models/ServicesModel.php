<?php
namespace App\Models;

use CodeIgniter\Model;

class ServicesModel extends Model
{
    protected $table            = 'services';
    protected $primaryKey       = 'id_service'; // IMPORTANT: Matches your DB
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    // IMPORTANT: Matches your DB columns exactly
    protected $allowedFields    = ['id_acc', 'name', 'type'];
    protected $useTimestamps    = false;
}