<?php

namespace App\Models;

use CodeIgniter\Model;

class ConstantsModel extends Model
{

	protected $table = 'ci_erp_constants';

	protected $primaryKey = 'constants_id';

	protected $allowedFields = ['constants_id', 'company_id', 'type', 'category_name', 'designation_id', 'field_one', 'field_two', 'min_km', 'max_km', 'jenis_penyewa', 'created_at'];

	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
}
