<?php

namespace App\Models;

use CodeIgniter\Model;

class BonusYearlyPaymentModel extends Model
{
    protected $table = 'ci_bonus_yearly_payments';
    protected $primaryKey = 'payment_id';

    protected $allowedFields = [
        'company_id',
        'staff_id',
        'department_id',
        'bonus_year',
        'total_points',
        'months_achieved',
        'point_rate_used',
        'suggested_amount',
        'bonus_amount',
        'payment_method',
        'status',
        'notes',
        'created_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
