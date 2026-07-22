<?php
namespace App\Models;

use CodeIgniter\Model;

class RentalAgreementModel extends Model
{
    protected $table = 'ci_rental_agreement';

    protected $primaryKey = 'agreement_id';

    protected $allowedFields = [
        'agreement_id',
        'company_id',
        'jenis_sewa',
        'title',
        'description',
        'attachment',
        'added_by',
        'created_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
?>
