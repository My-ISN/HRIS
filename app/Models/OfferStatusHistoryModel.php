<?php
namespace App\Models;

use CodeIgniter\Model;

class OfferStatusHistoryModel extends Model {

    protected $table = 'ci_stock_offer_status_history';

    protected $primaryKey = 'history_id';

    protected $allowedFields = [
        'history_id',
        'offer_id',
        'old_status',
        'new_status',
        'notes',
        'changed_by',
        'created_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
