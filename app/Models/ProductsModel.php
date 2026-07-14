<?php
namespace App\Models;

use CodeIgniter\Model;
	
class ProductsModel extends Model {
 
    protected $table = 'mas_laptop'; // Changed to Iskom table
    protected $primaryKey = 'id';    // Changed to Iskom primary key

    // Updated to match mas_laptop columns exactly
    protected $allowedFields = [
        'kode_laptop', 
        'nama_laptop', 
        'ram', 
        'hardisk', 
        'procesor', 
        'stok', 
        'catatan', 
        'kode_pengecekan', 
        'kondisi', 
        'uid', 
        'gambar',
        'price_group'
    ];
	
	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
}
?>