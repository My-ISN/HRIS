<?php
namespace App\Models;

use CodeIgniter\Model;

class CrmCompetitorsModel extends Model {
 
    protected $table = 'ci_crm_competitors';
    protected $primaryKey = 'competitor_id';
    
    protected $allowedFields = [
        'competitor_id',
        'company_id',
        'name',
        'type_category',
        'business_category',
        'address',
        'city',
        'latitude',
        'longitude',
        'google_rating',
        'google_reviews_count',
        'operating_hours',
        'photo_url',
        'description',
        'status',
        'pic_user_id',
        'website',
        'google_maps_url',
        'whatsapp',
        'instagram',
        'facebook',
        'tiktok',
        'linkedin',
        'youtube',
        'shopee',
        'tokopedia',
        'other_marketplace',
        'other_links',
        'created_at',
        'updated_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}
