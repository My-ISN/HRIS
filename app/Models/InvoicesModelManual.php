<?php
namespace App\Models;

use CodeIgniter\Model;
	
class InvoicesModelManual extends Model { 
 
    // Ubah bagian ini (Hapus huruf 'l' pada 'cli')
    protected $table = 'ci_invoices_manual';

    protected $primaryKey = 'invoice_id';

	// get all fields of table
	protected $allowedFields = [
		'invoice_id',
		'invoice_number',
		'company_id',
		'client_id',
		'client_name',
		'project_id',
		'rental_id',
		'order_id',
		'invoice_month',
		'invoice_date',
		'invoice_due_date',
		'sub_total_amount',
		'discount_type',
		'discount_figure',
		'total_tax',
		'tax_type',
		'total_discount',
		'grand_total',
		'invoice_note',
		'status',
		'payment_method',
		'account_id',
		'created_at'
	];

	protected $validationRules = [];
	protected $validationMessages = [];
	protected $skipValidation = false;
	
}
?>