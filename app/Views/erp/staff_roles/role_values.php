<?php

use App\Models\SystemModel;
use App\Models\SuperroleModel;
use App\Models\UsersModel;
use App\Models\MembershipModel;
use App\Models\CompanymembershipModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$SuperroleModel = new SuperroleModel();
$MembershipModel = new MembershipModel();
$CompanymembershipModel = new CompanymembershipModel();
$session = \Config\Services::session();
$router = service('router');
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

if (!function_exists('get_role_check')) {
	function get_role_check($value, $role_resources_ids = null) {
		if (!empty($role_resources_ids) && is_array($role_resources_ids)) {
			return in_array($value, $role_resources_ids) ? 'checked' : '';
		}
		return '';
	}
}
?>
<script type="text/javascript">
	//$(document).ready(function(){
	jQuery("#treeview_r1").kendoTreeView({
		checkboxes: {
			checkChildren: true,
			template: "<label class='custom-control custom-checkbox' ><input type='checkbox' #= item.check# class='#= item.class #' name='role_resources[]' value='#= item.value #'><span class='custom-control-label'>#= item.text #</span></label>"
		},
		check: onCheck,
		dataSource: [
			<?php 
			$role_class_prefix = 'role-checkbox';
			$role_resources_ids = $role_resources_ids ?? [];
			include __DIR__ . '/categories/staff_apps.php'; 
			?>
		]
	});

	jQuery("#treeview_r2").kendoTreeView({
		checkboxes: {
			checkChildren: true,
			template: "<label class='custom-control custom-checkbox'><input type='checkbox' #= item.check# class='#= item.class #' name='role_resources[]' value='#= item.value #'><span class='custom-control-label'>#= item.text #</span></label>"
		},
		check: onCheck,
		dataSource: [
			<?php 
			$role_class_prefix = 'role-checkbox';
			$role_resources_ids = $role_resources_ids ?? [];
			include __DIR__ . '/categories/company_apps.php'; 
			?>
		]
	});

	jQuery("#treeview_r3").kendoTreeView({
		checkboxes: {
			checkChildren: true,
			template: "<label class='custom-control custom-checkbox'><input type='checkbox' #= item.check# class='#= item.class #' name='role_resources[]' value='#= item.value #'><span class='custom-control-label'>#= item.text #</span></label>"
		},
		check: onCheck,
		dataSource: [
			<?php 
			$role_class_prefix = 'role-checkbox-modal';
			$role_resources_ids = $role_resources_ids ?? [];
			include __DIR__ . '/categories/mobile_apps.php'; 
			?>
		]
	});
	//});

	// show checked node IDs on datasource change
	function onCheck() {
		var checkedNodes = [],
			treeView = jQuery("#treeview2").data("kendoTreeView"),
			message;
		jQuery("#result").html(message);
	}
</script>