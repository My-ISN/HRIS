<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model riwayat serah terima pemegang aset (#5996).
 */
class AssetHandoverModel extends Model
{
    protected $table         = 'ci_asset_handovers';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'id',
        'company_id',
        'asset_id',
        'unit_id',
        'barcode',
        'from_employee_id',
        'to_employee_id',
        'handover_date',
        'condition_note',
        'notes',
        'status',
        'handled_by',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = false;
    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
