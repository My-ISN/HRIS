<?php

namespace App\Models;

use CodeIgniter\Model;

class AppOrdersModel extends Model
{
    protected $table            = 'ci_app_orders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'order_number',
        'user_id',
        'order_type',
        'rental_id',
        'subtotal_amount',
        'shipping_amount',
        'admin_fee',
        'grand_total',
        'payment_method',
        'payment_status',
        'order_status',
        'shipping_address',
        'shipping_village',
        'shipping_district',
        'shipping_city',
        'shipping_state',
        'shipping_zipcode',
        'notes',
        'created_at',
        'updated_at'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
