<?php
namespace App\Controllers\Erp;
use App\Controllers\BaseController;
use App\Models\UsersModel;

class NotifDebug extends BaseController
{
    public function index()
    {
        $usession  = session()->get('sup_username');
        if (!$usession) return $this->response->setJSON(['error'=>'no session']);
        
        $uid = $usession['sup_user_id'];
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $uid)->first();
        if (!$user_info) return $this->response->setJSON(['error'=>'no user']);
        
        $db  = \Config\Database::connect();
        $cid = $user_info['user_type'] === 'staff' ? $user_info['company_id'] : $uid;
        
        $result = [
            'uid'       => $uid,
            'cid'       => $cid,
            'user_type' => $user_info['user_type'],
            'tables'    => [],
            'errors'    => [],
            'data'      => [],
        ];
        
        // Cek tabel-tabel
        $tables = ['ci_complaints','ci_todo_items','ci_events','ci_tasks','ci_notes','ci_note_share','ci_notifications','ci_notification_reads'];
        foreach ($tables as $t) {
            try {
                $cnt = $db->query("SELECT COUNT(*) as c FROM $t")->getRow()->c;
                $result['tables'][$t] = "OK ($cnt rows)";
            } catch (\Throwable $e) {
                $result['tables'][$t] = "ERROR: ".$e->getMessage();
            }
        }
        
        // Test query 1: ideas
        try {
            $r = $db->query("SELECT complaint_id, title, created_at FROM ci_complaints WHERE company_id=? AND status=1 AND complaint_from=? LIMIT 3",[$cid,$uid])->getResultArray();
            $result['data']['ideas'] = $r;
        } catch (\Throwable $e) { $result['errors']['ideas'] = $e->getMessage(); }
        
        // Test query 2: todo
        try {
            $r = $db->query("SELECT todo_item_id, description, created_at FROM ci_todo_items WHERE user_id=? AND is_done=0 LIMIT 3",[$uid])->getResultArray();
            $result['data']['todos'] = $r;
        } catch (\Throwable $e) { $result['errors']['todos'] = $e->getMessage(); }
        
        // Test query 3: tasks
        try {
            $r = $db->query("SELECT task_id, task_name, assigned_to, created_at FROM ci_tasks WHERE company_id=? AND assigned_to=? LIMIT 3",[$cid,$uid])->getResultArray();
            $result['data']['tasks'] = $r;
        } catch (\Throwable $e) { $result['errors']['tasks'] = $e->getMessage(); }
        
        // Test query 4: notifications
        try {
            $r = $db->query("SELECT notification_id, subject, created_at FROM ci_notifications WHERE company_id=? LIMIT 3",[$cid])->getResultArray();
            $result['data']['notifications'] = $r;
        } catch (\Throwable $e) { $result['errors']['notifications'] = $e->getMessage(); }
        
        // Test route fetch langsung
        $result['fetch_url'] = site_url('erp/notifications/fetch');
        $result['index_url'] = site_url('erp/notifications');
        
        return $this->response->setJSON($result);
    }
}
