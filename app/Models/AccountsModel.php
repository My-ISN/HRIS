<?php

namespace App\Models;

use CodeIgniter\Model;

class AccountsModel extends Model
{

    protected $table = 'ci_finance_accounts';
    protected $primaryKey = 'account_id';

    protected $allowedFields = [
        'account_id',
        'company_id',
        'account_name',
        'account_balance',
        'account_opening_balance',
        'account_number',
        'branch_code',
        'bank_branch',
        'nama_rekening',
        'nomor_kartu',
        'nomor_rekening',
        'bank',
        'created_at'
    ];

    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;

    // Menambahkan deposit ke akun
    public function addDeposit($company_id, $account_id, $amount)
    {
        if ($amount < 0) {
            return false; // Validasi jumlah tidak boleh negatif
        }
        if ($amount == 0) {
            return true; // Tidak ada perubahan saldo, tapi bukan error
        }

        return $this->where('account_id', $account_id)
            ->where('company_id', $company_id)
            ->set('account_balance', "account_balance + $amount", false)
            ->update();
    }

    public function addExpense($company_id, $account_id, $amount)
    {
        if ($amount < 0) {
            return false; // Validasi jumlah tidak boleh negatif
        }
        if ($amount == 0) {
            return true; // Tidak ada perubahan saldo, tapi bukan error
        }

        return $this->where('account_id', $account_id)
            ->where('company_id', $company_id)
            ->set('account_balance', "account_balance - $amount", false)
            ->update();
    }

    // Mengurangi saldo (kebalikan dari addDeposit)
    public function subDeposit($company_id, $account_id, $amount)
    {
        return $this->where('account_id', $account_id)
            ->where('company_id', $company_id)
            ->set('account_balance', "account_balance - $amount", false)
            ->update();
    }

    // Menambah kembali saldo (kebalikan dari addExpense)
    public function subExpense($company_id, $account_id, $amount)
    {
        return $this->where('account_id', $account_id)
            ->where('company_id', $company_id)
            ->set('account_balance', "account_balance + $amount", false)
            ->update();
    }
}
