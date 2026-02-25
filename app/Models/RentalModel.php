<?php

namespace App\Models;

use CodeIgniter\Model;

class RentalModel extends Model
{
    protected $table            = 'ci_rentals';
    protected $primaryKey       = 'rental_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    // kolom‐kolom yang boleh diisi via insert/update
    protected $allowedFields = [
        'renter_id',
        'invoice_number',
        'invoice_date',
        'invoice_due_date',
        'file_ktp',
        'status',
        'notes',
        'provinsi_ktp',
        'total_laptop',
        'laptop_id',
        'jenis_sewa',
        'kabupaten_ktp',
        'kecamatan_ktp',
        'desa_ktp',
        'nama_pribadi',
        'provinsi_current',
        'kabupaten_current',
        'kecamatan_current',
        'desa_current',
        'whatsapp',
        'nik_pribadi',
        'nama_perusahaan',
        'npwp',
        'file_npwp',
        'file_po',
        'domisili',
        'jaminan_tambahan'
    ];
    // otomatis kelola timestamp created_at & updated_at
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // (opsional) soft delete jika ingin
    // protected $useSoftDeletes = true;
    // protected $deletedField  = 'deleted_at';
}
