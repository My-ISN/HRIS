<?php

namespace App\Models;

use CodeIgniter\Model;

class AppOrderItemsModel extends Model
{
    protected $table            = 'ci_app_order_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'order_id',
        'product_id',
        'product_name',
        'quantity',
        'unit_price',
        'subtotal'
    ];

    protected $useTimestamps = false;
}
