<?php
namespace App\Models;

use CodeIgniter\Model;

class ChecklistTemplateItemModel extends Model
{
    protected $table = 'ci_checklist_template_items';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'template_id',
        'indicator_id',
        'urutan',
        'is_required',
        'catatan_petunjuk'
    ];
}
