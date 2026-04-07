<?php
namespace App\Models;

use CodeIgniter\Model;

class ZakatResetsModel extends Model {
    protected $table = 'ci_zakat_resets';
    protected $primaryKey = 'reset_id';
    protected $allowedFields = ['company_id', 'reset_amount', 'reset_date'];
    
    public function getTotalResets($company_id) {
        $builder = $this->db->table($this->table);
        $builder->selectSum('reset_amount', 'total_resets');
        $builder->where('company_id', $company_id);
        $query = $builder->get();
        return (float)($query->getRow()->total_resets ?? 0);
    }
}