<?php
namespace App\Models;

use CodeIgniter\Model;

class SubscriptionCategoriesModel extends Model {
    protected $table      = 'ci_subscription_categories';
    protected $primaryKey = 'category_id';

    protected $useAutoIncrement = true;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'company_id',
        'category_name',
        'created_at'
    ];

    protected $useTimestamps = false;
}
