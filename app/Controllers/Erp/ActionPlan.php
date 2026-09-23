<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ActionPlanModel;
use App\Models\TrackgoalsModel;

class ActionPlan extends BaseController
{
    public function index()
    {
        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();
        $ActionPlanModel = new ActionPlanModel();
        $TrackgoalsModel = new TrackgoalsModel();

        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $xin_system = $SystemModel->where('setting_id', 1)->first();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $comp_id    = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        $data['title']    = 'Action Plan | ' . $xin_system['application_name'];
        $data['path_url'] = 'action_plan';

        $data['goals'] = $TrackgoalsModel->where('company_id', $comp_id)->orderBy('subject', 'ASC')->findAll();

        $staff_list = ($user_info['user_type'] == 'company')
            ? $UsersModel->where('company_id', $comp_id)->where('user_type', 'staff')->findAll()
            : $UsersModel->where('company_id', $comp_id)->where('user_type', 'staff')->findAll();
        $data['staff_list'] = $staff_list;

        $action_plans = $ActionPlanModel->where('company_id', $comp_id)->orderBy('due_date', 'ASC')->findAll();
        // lampirkan nama goal & assignee biar gampang ditampilkan
        $goal_map = [];
        foreach ($data['goals'] as $g) { $goal_map[$g['tracking_id']] = $g['subject']; }
        $staff_map = [];
        foreach ($staff_list as $s) { $staff_map[$s['user_id']] = $s['first_name'] . ' ' . $s['last_name']; }

        foreach ($action_plans as &$ap) {
            $ap['goal_title'] = $goal_map[$ap['goal_id']] ?? '--';
            $ap['assignee_name'] = $staff_map[$ap['assignee_id']] ?? '--';
        }
        unset($ap);
        $data['action_plans'] = $action_plans;

        $data['subview'] = view('erp/talent/action_plan_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function store()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Session habis.']);
        }

        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $comp_id    = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

        $ActionPlanModel = new ActionPlanModel();

        $title = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Judul action plan wajib diisi.']);
        }

        $ActionPlanModel->insert([
            'company_id'  => $comp_id,
            'goal_id'     => (int) $this->request->getPost('goal_id'),
            'title'       => $title,
            'assignee_id' => (int) $this->request->getPost('assignee_id') ?: null,
            'due_date'    => $this->request->getPost('due_date') ?: null,
            'status'      => 'pending',
            'progress'    => 0,
        ]);

        return $this->response->setJSON(['status' => 'ok', 'message' => 'Action plan berhasil ditambahkan.']);
    }

    public function update_progress()
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Session habis.']);
        }

        $ActionPlanModel = new ActionPlanModel();
        $TrackgoalsModel = new TrackgoalsModel();

        $action_id = (int) $this->request->getPost('action_id');
        $progress  = max(0, min(100, (int) $this->request->getPost('progress')));
        $status    = $progress >= 100 ? 'done' : ($progress > 0 ? 'in_progress' : 'pending');

        $ap = $ActionPlanModel->find($action_id);
        if (!$ap) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Action plan tidak ditemukan.']);
        }

        $ActionPlanModel->update($action_id, ['progress' => $progress, 'status' => $status]);

        // ── Rollup: rata-rata progress semua action plan goal ini -> goal_progress ──
        $siblings = $ActionPlanModel->where('goal_id', $ap['goal_id'])->findAll();
        $avg = 0;
        if (!empty($siblings)) {
            $sum = array_sum(array_column($siblings, 'progress'));
            $avg = round($sum / count($siblings));
        }
        $TrackgoalsModel->update($ap['goal_id'], ['goal_progress' => (string) $avg]);

        return $this->response->setJSON(['status' => 'ok', 'message' => 'Progress diperbarui.', 'goal_avg' => $avg]);
    }

    public function delete($action_id)
    {
        $session = \Config\Services::session();
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $ActionPlanModel = new ActionPlanModel();
        $ActionPlanModel->delete((int) $action_id);
        return redirect()->to(site_url('erp/action-plan'));
    }
}
