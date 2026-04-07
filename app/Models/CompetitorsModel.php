<?php namespace App\Models;

use CodeIgniter\Model;

class CompetitorsModel extends Model
{
    protected $table = 'ci_competitors';
    protected $primaryKey = 'competitor_id';
    protected $allowedFields = ['nama_kompetitor', 'link_toko', 'keterangan'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}