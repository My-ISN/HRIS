<?php
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;
use App\Models\TasksModel;
//$encrypter = \Config\Services::encrypter();
$SystemModel = new SystemModel();
$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$ConstantsModel = new ConstantsModel();
$TasksModel = new TasksModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$UsersDetailsModel = new \App\Models\UsersDetailsModel();
$user_detail = $UsersDetailsModel->where('user_id', $user_info['user_id'])->first();

$dept_filter = $request->getGet('department_filter');
$project_filter = $request->getGet('project_filter');
$staff_filter = $request->getGet('staff_filter');

$cid = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

// Base Query
$tasks_query = $TasksModel->where('company_id', $cid);

if (!empty($project_filter)) {
    $tasks_query->where('project_id', $project_filter);
}
if (!empty($dept_filter)) {
    $ProjectssModel = new \App\Models\ProjectssModel();
    $projects_in_dept = $ProjectssModel->where('department_id', $dept_filter)->findAll();
    $project_ids = array_column($projects_in_dept, 'project_id');
    if (!empty($project_ids)) {
        $tasks_query->whereIn('project_id', $project_ids);
    } else {
        $tasks_query->where('task_id', -1);
    }
}

$all_tasks = $tasks_query->findAll();
$filtered_tasks = [];

if ($user_info['user_type'] == 'staff') {
    $department_id    = $user_detail['department_id'] ?? 0;
    $has_task9_access = in_array('task9', staff_role_resource());

    if ($has_task9_access && $department_id != 0) {
        $dept_users_details = $UsersDetailsModel->where('department_id', $department_id)->findAll();
        $staff_user_ids     = array_column($dept_users_details, 'user_id');
    } else {
        $staff_user_ids = [$user_info['user_id']];
    }

    $ProjectssModel = new \App\Models\ProjectssModel();
    $dept_project_ids = [];
    if ($department_id != 0) {
        $dept_projs       = $ProjectssModel->where('company_id', $cid)->where('department_id', $department_id)->findAll();
        $dept_project_ids = array_column($dept_projs, 'project_id');
    }

    foreach ($all_tasks as $task) {
        $assigned_ids = array_map('trim', explode(',', $task['assigned_to'] ?? ''));

        if ($has_task9_access && $department_id != 0) {
            if (!in_array($task['project_id'], $dept_project_ids)) continue;
            if (!array_intersect($assigned_ids, $staff_user_ids)) continue;
        } else {
            if ($department_id != 0 && !empty($dept_project_ids)) {
                if (!in_array($task['project_id'], $dept_project_ids)) continue;
            }
            if (!in_array((string)$user_info['user_id'], $assigned_ids)) continue;
        }
        $filtered_tasks[] = $task;
    }
} else {
    // Company — filter by staff jika ada
    foreach ($all_tasks as $task) {
        if (!empty($staff_filter)) {
            $assigned_ids = array_map('trim', explode(',', $task['assigned_to'] ?? ''));
            if (!in_array((string)$staff_filter, $assigned_ids)) continue;
        }
        $filtered_tasks[] = $task;
    }
}

// Split into status arrays for view
$not_started_tasks = [];
$inprogress_tasks = [];
$completed_tasks = [];
$cancelled_tasks = [];
$hold_tasks = [];

foreach ($filtered_tasks as $t) {
    switch ((int)$t['task_status']) {
        case 0: $not_started_tasks[] = $t; break;
        case 1: $inprogress_tasks[] = $t; break;
        case 2: $completed_tasks[] = $t; break;
        case 3: $cancelled_tasks[] = $t; break;
        case 4: $hold_tasks[] = $t; break;
    }
}
$xin_com_system = erp_company_settings();
?>
<?php
$events_date = date('Y-m');
?>
<script type="text/javascript">
$(document).ready(function(){
	
	/* initialize the calendar
	-----------------------------------------------------------------*/
	$('#calendar_hr').fullCalendar({
		header: {
			left: 'prev,next today',
			center: 'title',
			right: 'month,agendaWeek,agendaDay,listWeek'
		},
		locale: '<?= $xin_com_system['calendar_locale'];?>',
		/*views: {
			listDay: { buttonText: 'list day' },
			listWeek: { buttonText: 'list week' }
		  },*/
		//defaultView: 'agendaWeek',
		themeSystem: 'bootstrap4',
		/*bootstrapFontAwesome: {
		  close: ' ion ion-md-close',
		  prev: ' ion ion-ios-arrow-back scaleX--1-rtl',
		  next: ' ion ion-ios-arrow-forward scaleX--1-rtl',
		  prevYear: ' ion ion-ios-arrow-dropleft-circle scaleX--1-rtl',
		  nextYear: ' ion ion-ios-arrow-dropright-circle scaleX--1-rtl'
		},*/
		  
		eventRender: function(event, element) {
		element.attr('title',event.title).tooltip();
		element.attr('href', event.urllink);
		
		},
		dayClick: function(date, jsEvent, view) {
        date_last_clicked = $(this);
			var event_date = date.format();
			$('#exact_date').val(event_date);
			var eventInfo = $("#module-opt");
            var mousex = jsEvent.pageX + 20; //Get X coodrinates
            var mousey = jsEvent.pageY + 20; //Get Y coordinates
            var tipWidth = eventInfo.width(); //Find width of tooltip
            var tipHeight = eventInfo.height(); //Find height of tooltip

            //Distance of element from the right edge of viewport
            var tipVisX = $(window).width() - (mousex + tipWidth);
            //Distance of element from the bottom of viewport
            var tipVisY = $(window).height() - (mousey + tipHeight);

            if (tipVisX < 20) { //If tooltip exceeds the X coordinate of viewport
                mousex = jsEvent.pageX - tipWidth - 20;
            } if (tipVisY < 20) { //If tooltip exceeds the Y coordinate of viewport
                mousey = jsEvent.pageY - tipHeight - 20;
            }
            //Absolute position the tooltip according to mouse position
            eventInfo.css({ top: mousey, left: mousex });
            eventInfo.show(); //Show tool tip
		},
		defaultDate: '<?php echo $events_date;?>',
		eventLimit: true, // allow "more" link when too many events
		navLinks: true, // can click day/week names to navigate views
		selectable: true,
		events: [
			<?php foreach($not_started_tasks as $nttasks):?>
			{
				event_id: '<?php echo $nttasks['task_id']?>',
				unq: '0',
				title: '<?php echo $nttasks['task_name']?>',
				start: '<?php echo $nttasks['start_date']?>',
				end: '<?php echo $nttasks['end_date']?>',
				urllink: '<?php echo site_url().'erp/task-detail/'.uencode($nttasks['task_id']);?>',
				color: '#3ebfea !important'
			},
			<?php endforeach;?>
			<?php foreach($inprogress_tasks as $intasks):?>
			{
				event_id: '<?php echo $intasks['task_id']?>',
				unq: '0',
				title: '<?php echo $intasks['task_name']?>',
				start: '<?php echo $intasks['start_date']?>',
				end: '<?php echo $intasks['end_date']?>',
				urllink: '<?php echo site_url().'erp/task-detail/'.uencode($intasks['task_id']);?>',
				color: '#7267EF !important'
			},
			<?php endforeach;?>
			<?php foreach($completed_tasks as $ctasks):?>
			{
				event_id: '<?php echo $ctasks['task_id']?>',
				unq: '0',
				title: '<?php echo $ctasks['task_name']?>',
				start: '<?php echo $ctasks['start_date']?>',
				end: '<?php echo $ctasks['end_date']?>',
				urllink: '<?php echo site_url().'erp/task-detail/'.uencode($ctasks['task_id']);?>',
				color: '#1de9b6 !important'
			},
			<?php endforeach;?>
			<?php foreach($cancelled_tasks as $cntasks):?>
			{
				event_id: '<?php echo $cntasks['task_id']?>',
				unq: '0',
				title: '<?php echo $cntasks['task_name']?>',
				start: '<?php echo $cntasks['start_date']?>',
				end: '<?php echo $cntasks['end_date']?>',
				urllink: '<?php echo site_url().'erp/task-detail/'.uencode($cntasks['task_id']);?>',
				color: '#f44236 !important'
			},
			<?php endforeach;?>
			<?php foreach($hold_tasks as $hltasks):?>
			{
				event_id: '<?php echo $hltasks['task_id']?>',
				unq: '0',
				title: '<?php echo $hltasks['task_name']?>',
				start: '<?php echo $hltasks['start_date']?>',
				end: '<?php echo $hltasks['end_date']?>',
				urllink: '<?php echo site_url().'erp/task-detail/'.uencode($hltasks['task_id']);?>',
				color: '#f4c22b !important'
			},
			<?php endforeach;?>
		]
	});	
	/* initialize the external events
	-----------------------------------------------------------------*/

	$('#external-events .fc-event').each(function() {

		// Different colors for events
        $(this).css({'backgroundColor': $(this).data('color'), 'borderColor': $(this).data('color')});

		// store data so the calendar knows to render an event upon drop
		$(this).data('event', {
			title: $.trim($(this).text()), // use the element's text as the event title
			color: $(this).data('color'),
			stick: true // maintain when user navigates (see docs on the renderEvent method)
		});

	});


});
</script>