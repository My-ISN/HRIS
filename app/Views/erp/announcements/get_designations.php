<?php

use App\Models\DesignationModel;
use App\Models\UsersModel;

$DesignationModel = new DesignationModel();
$UsersModel = new UsersModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

if (!empty($department_id)) {
    $designations = $DesignationModel->where('company_id', $company_id)->whereIn('department_id', $department_id)->orderBy('designation_id', 'ASC')->findAll();
} else {
    $designations = [];
}
?>
<div class="form-group">
    <input type="hidden" value="0" name="designation_id[]" />
    <label for="designation" class="control-label">
        <?= lang('Dashboard.left_designation'); ?>
    </label>
    <select class="form-control" multiple="multiple" name="designation_id[]" data-plugin="select_hrm" data-placeholder="<?= lang('Dashboard.left_designation'); ?>">
        <option value="">
            <?= lang('Dashboard.left_designation'); ?>
        </option>
        <?php foreach ($designations as $idesignation) { ?>
            <option value="<?= $idesignation['designation_id'] ?>" <?php foreach (explode(',', $selected_designations ?? '') as $selected) {
                                                                        if ($selected == $idesignation['designation_id']) echo 'selected';
                                                                    } ?>>
                <?= $idesignation['designation_name'] ?>
            </option>
        <?php } ?>
    </select>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        $('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
        $('[data-plugin="select_hrm"]').select2({
            width: '100%'
        });
    });
</script>