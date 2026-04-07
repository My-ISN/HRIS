<?php

namespace App\Models;

use CodeIgniter\Model;

class WilayahModel extends Model
{
    protected $table = 'ci_provinces';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public function getProvinces()
    {
        return $this->orderBy('name', 'ASC')->findAll();
    }

    public function getAllRegencies()
    {
        return $this->db->table('ci_regencies')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getAllDistricts()
    {
        return $this->db->table('ci_districts')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getAllVillages()
    {
        return $this->db->table('ci_villages')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }
}
