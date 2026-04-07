<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\UserStatusModel;
use App\Models\StaffdetailsModel;

class UserStatus extends BaseController
{
    protected $userStatusModel;

    public function __construct()
    {
        $this->userStatusModel = new UserStatusModel();
    }

    public function index()
    {
        $data['users'] = $this->userStatusModel->getUsersWithStatus();
        return view('erp/user_activity/user_status', $data);
    }

    // public function getStatusBadge($status)
    // {
    //     $badges = [
    //         'online' => '<span class="badge bg-success">Online</span>',
    //         'away' => '<span class="badge bg-warning">Away</span>',
    //         'offline' => '<span class="badge bg-secondary">Offline</span>'
    //     ];
    //     return $badges[$status] ?? '';
    // }
    public function api()
    {
        $user_details_model = new StaffdetailsModel();
        $users_model = new UsersModel();

        $users = $this->userStatusModel->getUsersWithStatus();

        foreach ($users as $index => $user) {
            $user_detail = $user_details_model->where("user_id", $user["user_id"])->first();

            if ($user_detail == null) {
                $users[$index]["is_birthday"] = false;
                continue;
            }

            $users[$index]["is_birthday"] = (preg_replace("/^(.*?).-/", "", $user_detail["date_of_birth"]) == date("m-d"));
            
            // Fetch real activity ranking from users table
            $user_info = $users_model->find($user["user_id"]);
            $users[$index]["activity_ranking"] = $user_info['activity_ranking'] ?? null;
        }

        return $this->response->setJSON($users);
    }
}
