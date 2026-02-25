<?php

use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\ShiftModel;
use App\Models\ConstantsModel;
use App\Models\SystemModel;

$DepartmentModel = new DepartmentModel();
$DesignationModel = new DesignationModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$ConstantsModel = new ConstantsModel();
$ShiftModel = new ShiftModel();
$SystemModel = new SystemModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
    $departments = $DepartmentModel->where('company_id', $user_info['company_id'])->orderBy('department_id', 'ASC')->findAll();
    $designations = $DesignationModel->where('company_id', $user_info['company_id'])->orderBy('designation_id', 'ASC')->findAll();
    $office_shifts = $ShiftModel->where('company_id', $user_info['company_id'])->orderBy('office_shift_id', 'ASC')->findAll();
    $leave_types = $ConstantsModel->where('company_id', $user_info['company_id'])->where('type', 'leave_type')->orderBy('constants_id', 'ASC')->findAll();
    $roles = $RolesModel->where('company_id', $user_info['company_id'])->orderBy('role_id', 'ASC')->findAll();
} else {
    $departments = $DepartmentModel->where('company_id', $usession['sup_user_id'])->orderBy('department_id', 'ASC')->findAll();
    $designations = $DesignationModel->where('company_id', $usession['sup_user_id'])->orderBy('designation_id', 'ASC')->findAll();
    $office_shifts = $ShiftModel->where('company_id', $usession['sup_user_id'])->orderBy('office_shift_id', 'ASC')->findAll();
    $leave_types = $ConstantsModel->where('company_id', $usession['sup_user_id'])->where('type', 'leave_type')->orderBy('constants_id', 'ASC')->findAll();
    $roles = $RolesModel->where('company_id', $usession['sup_user_id'])->orderBy('role_id', 'ASC')->findAll();
}


$xin_system = $SystemModel->where('setting_id', 1)->first();
$employee_id = generate_random_employeeid();
$get_animate = '';
?>

<div class="card user-profile-list">
    <div class="card-header">
        <h5>
            <?= lang('Main.xin_list_all'); ?>
            <?= lang('Dashboard.dashboard_employees'); ?>
        </h5>
    </div>
    <div class="card-body">
        <div class="box-datatable table-responsive">
            <table class="datatables-demo table table-striped table-bordered" id="coinsTable">
                <thead>
                    <tr>
                        <th><?= lang('Main.xin_name'); ?></th>
                        <th><?= lang('Main.xin_total_coins'); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#coinsTable').DataTable({
            "processing": true,
            "serverSide": false,
            "ajax": "<?= site_url('erp/coins/list') ?>",
            "columns": [{
                    "data": "name"
                },
                {
                    "data": "coins"
                }
            ],
            "order": [
                [0, "asc"]
            ]
        });
    });
</script>