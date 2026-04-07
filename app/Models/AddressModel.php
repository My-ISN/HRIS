<?php
namespace App\Models;

use CodeIgniter\Model;

class AddressModel extends Model {
	protected $table = 'ci_address';
	protected $primaryKey = 'id';

	protected $allowedFields = [
		'address_name',
		'address_code',
	];
}