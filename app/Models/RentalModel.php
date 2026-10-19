<?php

namespace App\Models;

use CodeIgniter\Model;

class RentalModel extends Model
{
    protected $table            = 'ci_rentals';
    protected $primaryKey       = 'rental_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    // Status enum constants
    public const STATUS_NEW          = 'new';
    public const STATUS_PENDING      = 'pending';
    public const STATUS_CONFIRMED    = 'confirmed';
    public const STATUS_COMPLETED    = 'completed';
    public const STATUS_MASALAH      = 'masalah';
    public const STATUS_PENGEMBALIAN = 'pengembalian';
    public const STATUS_CANCELLED    = 'cancelled';

    // kolom‐kolom yang boleh diisi via insert/update
    protected $allowedFields = [
        'renter_id',
        'id_customer_native',
        'invoice_number',
        'invoice_date',
        'invoice_due_date',
        'file_ktp',
        'status',
        'notes',
        'provinsi_ktp',
        'kabupaten_ktp',
        'kecamatan_ktp',
        'desa_ktp',
        'provinsi_current',
        'kabupaten_current',
        'kecamatan_current',
        'desa_current',
        'provinsi',
        'kabupaten',
        'kecamatan',
        'desa',
        'total_laptop',
        'laptop_id',
        'barcode',
        'jenis_sewa',
        'nama_pribadi',
        'whatsapp',
        'nik_pribadi',
        'nama_perusahaan',
        'nama_penanggung_jawab',
        'npwp',
        'file_npwp',
        'file_po',
        'domisili',
        'file_ktp_pimpinan',
        'keperluan',
        'lama_sewa',
        'tanggal_kirim',
        'tanggal_jemput',
        'tau_dari',
        'kesesuaian_admin',
        'masukan_admin',
        'lokasi',
        'foto_jaminan1',
        'foto_jaminan2',
        'foto_jaminan3',
        'foto_jaminan4',
        'rak',
        'selisih',
        'kelengkapan',
        'status_approve',
        'status_pembayaran',
        'jumlah_dibayar',
        'metode_pembayaran',
        'status_denda',
        'jaminan_tambahan',
        'accessories',
        'nama_bank',
        'nomor_rekening',
        'nama_rekening',
        'jumlah_deposit',
        'status_deposit',
        'potong_deposit_ongkir',
        'harga_harian',
        'biaya_kirim',
        'tipe_pengiriman',
        'payment_status',
        'rental_status',
        'progress_day',
        'reminder_expiry_sent',
        'flip_bill_id',
        'flip_transaction_id',
        'gdrive_folder_id',
        'gdrive_ktp_id',
        'gdrive_npwp_id',
        'gdrive_po_id',
        'gdrive_domisili_id',
        'gdrive_jaminan1_id',
        'gdrive_jaminan2_id',
        'gdrive_jaminan3_id',
        'emergency_contact_number',
        'foto_pengembalian_client',
        'gdrive_foto_pengembalian_id',
        'foto_tiba_gudang',
        'foto_kirim',
        'video_kirim',
        'foto_pengembalian',
        'video_pengembalian',
        'gdrive_foto_tiba_gudang_id',
        'kurir_id',
        'kurir_jemput_id',
        'jabatan',
        'laptop_cadangan',
        'stok',
        'google_contact_saved',
        'google_contact_resource_name',
        'google_contact_saved_at',
    ];
    // otomatis kelola timestamp created_at & updated_at
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // (opsional) soft delete jika ingin
    // protected $useSoftDeletes = true;
    // protected $deletedField  = 'deleted_at';
}
