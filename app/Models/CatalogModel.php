<?php
namespace App\Models;

use CodeIgniter\Model;

class CatalogModel extends Model
{
    protected $table = 'ci_items_catalog';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'item_code',
        'item_name',
        'category_id',
        'description',
        'image',
        'stock',
        'is_rental',
        'rental_price_daily',
        'rental_price_monthly',
        'is_purchase',
        'purchase_price',
        'status',
        'company_id'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [];
}
