<?php

namespace App\Models;

use CodeIgniter\Model;

class CompetencyModel extends Model
{
    protected $table      = 'ci_competencies'; // ← ganti nama tabel di sini
    protected $primaryKey = 'competency_id';

    protected $allowedFields = ['name', 'description', 'created_at', 'updated_at'];
}
