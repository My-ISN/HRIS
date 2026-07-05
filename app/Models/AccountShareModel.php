<?php
namespace App\Models;

use CodeIgniter\Model;

class AccountShareModel extends Model
{
    protected $table            = 'account_shares';
    protected $primaryKey       = 'id_share';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_acc', 'user_id', 'shared_by'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = '';

    public function getSharedUsers($id_acc)
    {
        return $this->select('account_shares.*, ci_erp_users.first_name, ci_erp_users.last_name, ci_erp_users.profile_photo')
                    ->join('ci_erp_users', 'ci_erp_users.user_id = account_shares.user_id', 'left')
                    ->where('id_acc', $id_acc)
                    ->findAll();
    }

    public function hasAccess($id_acc, $user_id)
    {
        return $this->where('id_acc', $id_acc)->where('user_id', $user_id)->first();
    }

    public function getSharedAccountIds($user_id)
    {
        $rows = $this->select('id_acc')->where('user_id', $user_id)->findAll();
        return array_column($rows, 'id_acc');
    }
}
