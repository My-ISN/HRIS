<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductsssModel extends Model
{

	protected $table = 'ci_stock_products'; // Updated to singular table per user request

	protected $primaryKey = 'product_id';

	// get all fields of table
	protected $allowedFields = ['product_id', 'company_id', 'product_name', 'product_qty', 'reorder_stock', 'warehouse_id', 'category_id', 'ram', 'storage', 'screen_size', 'product_sku', 'product_serial_number', 'purchase_price', 'retail_price', 'expiration_date', 'product_image', 'product_description', 'product_rating', 'total_sold', 'added_by', 'created_at', 'status', 'gtin', 'reference_price', 'sales_start_date', 'weight', 'length', 'width', 'height', 'product_code', 'sku_type', 'spu_number'];

	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;

	public function getAllWithSpecs()
	{
		$builder = $this->db->table($this->table);
		$builder->select('
        ci_stock_products2.product_id,
        ci_stock_products2.product_name,
        ci_stock_products2.product_sku,
        ci_stock_products2.retail_price,
        ram_constants.category_name AS ram_name,
        storage_constants.category_name AS storage_name,
        lcd_constants.category_name AS lcd_name
    ');

		$builder->join('ci_erp_constants AS ram_constants', 'ram_constants.constants_id = ci_stock_products2.ram', 'left');
		$builder->join('ci_erp_constants AS storage_constants', 'storage_constants.constants_id = ci_stock_products2.storage', 'left');
		$builder->join('ci_erp_constants AS lcd_constants', 'lcd_constants.constants_id = ci_stock_products2.screen_size', 'left');

		// if ($companyId !== null) {
		// 	$builder->where('ci_stock_products2.company_id', $companyId);
		// }

		return $builder->get()->getResultArray();
	}
}
