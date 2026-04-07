<?php namespace App\Models;

use CodeIgniter\Model;

class RentalItemModel extends Model
{
    protected $table            = 'ci_rental_items';
    protected $primaryKey       = 'rental_item_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'rental_id',
        'product_id',
        'quantity',
        'unit_price',
    ];

    // tidak perlu timestamps di detail item
    protected $useTimestamps = false;
}
