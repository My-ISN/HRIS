<?php

namespace App\Models;

use CodeIgniter\Model;

class AssetBorrowingModel extends Model
{

    protected $table = 'ci_erp_asset_borrowing';

    protected $primaryKey = 'borrowing_id';

    protected $allowedFields = ['borrowing_id', 'company_id', 'employee_id', 'asset_id', 'start_date', 'end_date', 'description', 'status', 'approved_by', 'approved_at', 'created_at'];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
