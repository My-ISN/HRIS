<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Tabel baru `app_versi` — riwayat versi aplikasi Android.
 * Satu baris = satu kali simpan; id terbesar dianggap versi terbaru/aktif.
 * Tabel lama (ci_app_versions) tidak diubah.
 */
class AppVersiModel extends Model
{
    protected $table         = 'app_versi';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['versi', 'build', 'wajib', 'catatan', 'tautan', 'diubah', 'oleh'];
    protected $useTimestamps = false;
    protected $returnType    = 'array';
}
