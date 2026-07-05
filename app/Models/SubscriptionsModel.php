<?php
namespace App\Models;

use CodeIgniter\Model;

class SubscriptionsModel extends Model {
    protected $table      = 'ci_subscriptions';
    protected $primaryKey = 'subscription_id';

    protected $useAutoIncrement = true;

    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'company_id',
        'title',
        'category',
        'price',
        'start_date',
        'end_date',
        'description',
        'created_at',
        'updated_at'
    ];

    protected $useTimestamps = false;
}
