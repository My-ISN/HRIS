<?php
namespace App\Models;

use CodeIgniter\Model;

class TransactionsModel extends Model {
 
    protected $table = 'ci_finance_transactions';

    protected $primaryKey = 'transaction_id';
    
    // get all fields of table
    protected $allowedFields = [
        'transaction_id',
        'account_id',
        'company_id',
        'staff_id',
        'transaction_date',
        'transaction_type',
        'entity_id',
        'entity_type',
        'entity_category_id',
        'description',
        'amount',
        'zakat_penghasilan',
        'dr_cr',
        'payment_method_id',
        'reference',
        'attachment_file',
        'created_at'
    ];
    
    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
    
    /**
     * Mendapatkan total zakat penghasilan (setelah dikurangi total reset) untuk suatu company.
     */
    public function getTotalZakat($company_id) {
        try {
            // Total zakat dari transaksi
            $builder = $this->db->table($this->table);
            $builder->selectSum('zakat_penghasilan', 'total_zakat');
            $builder->where('company_id', $company_id);
            $builder->where('transaction_type', 'income');
            $query = $builder->get();
            $totalZakat = (float)($query->getRow()->total_zakat ?? 0);
    
            // Total reset
            $ZakatResetsModel = new \App\Models\ZakatResetsModel();
            $totalResets = $ZakatResetsModel->getTotalResets($company_id);
    
            // Hitung total akhir
            $finalTotal = $totalZakat - $totalResets;
            return $finalTotal > 0 ? $finalTotal : 0;
    
        } catch (\Exception $e) {
            log_message('error', '[TransactionsModel] Error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Mendapatkan total zakat penghasilan setelah reset (menggunakan reset_time).
     */
    public function getTotalZakatAfterReset($company_id, $reset_time)
    {
        try {
            // Konversi reset_time (timestamp) ke format datetime
            $reset_date = date('Y-m-d H:i:s', $reset_time);
            
            $builder = $this->db->table($this->table);
            $builder->selectSum('zakat_penghasilan', 'total_zakat');
            $builder->where('company_id', $company_id);
            $builder->where('transaction_type', 'income');
            // Hanya ambil transaksi yang dibuat setelah reset
            $builder->where('created_at >', $reset_date);
            
            $query = $builder->get();
            $result = $query->getRow();
            return (float)($result->total_zakat ?? 0.00);
        } catch (\Exception $e) {
            log_message('error', '[TransactionsModel] Error in getTotalZakatAfterReset: ' . $e->getMessage());
            return 0.00;
        }
    }
    
    /**
     * Mengambil total deposit (income) untuk bulan berjalan.
     */
    public function monthlyDeposit(int $company_id, ?string $month = null): float
    {
        $month = $month ?: date('Y-m');
        $start_date = $month . '-01';
        $end_date   = date('Y-m-t', strtotime($start_date));

        $builder = $this->db->table($this->table . ' t');
        $builder->select("COALESCE(SUM(t.amount - COALESCE(r.biaya_kirim, 0)), 0) as total_amount", false)
                ->join('ci_rentals r', 't.reference = r.invoice_number', 'left')
                ->where('t.company_id', $company_id)
                ->where('t.transaction_type', 'income')
                ->where("DATE(t.transaction_date) >=", $start_date)
                ->where("DATE(t.transaction_date) <=", $end_date);

        $query = $builder->get();
        $row   = $query->getRow();
        return (float) ($row->total_amount ?? 0);
    }
    
    /**
     * Mengambil total expense (pengeluaran) untuk bulan berjalan.
     */
    public function monthlyExpense(int $company_id, ?string $month = null): float
    {
        $month = $month ?: date('Y-m');
        $start_date = $month . '-01';
        $end_date   = date('Y-m-t', strtotime($start_date));

        $builder = $this->db->table($this->table);
        $builder->selectSum('amount', 'total_amount')
                ->where('company_id', $company_id)
                ->where('transaction_type', 'expense')
                ->where("DATE(transaction_date) >=", $start_date)
                ->where("DATE(transaction_date) <=", $end_date);

        $query = $builder->get();
        $row   = $query->getRow();
        return (float) ($row->total_amount ?? 0);
    }
    
    /**
     * Menghitung keuntungan bersih bulanan = deposit bulanan - expense bulanan.
     */
    public function monthlyNetIncome($company_id): float
    {
        return $this->monthlyDeposit($company_id) - $this->monthlyExpense($company_id);
    }
}
?>