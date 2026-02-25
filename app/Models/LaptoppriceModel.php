<?php

namespace App\Models;

use CodeIgniter\Model;

class LaptoppriceModel extends Model
{
	protected $table = 'ci_laptop_prices';
	protected $primaryKey = 'price_id';

	// get all fields of table
	protected $allowedFields = ['kode_laptop', 'price_id', 'min_qty', 'max_qty', 'price_per_unit'];
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
}
