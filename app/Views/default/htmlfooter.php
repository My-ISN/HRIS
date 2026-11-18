<?php

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UserRolesModel = new RolesModel();
$UsersModel = new UsersModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');

$xin_system = $SystemModel->where('setting_id', 1)->first();
$xin_com_system = erp_company_settings();
$role_user = $UserRolesModel->where('role_id', 1)->first();

if ($usession) {
	$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
} else if (!isset($user_info)) {
	$user_info = null;
}
?>
<?= view('default/vendors/modal_erp'); ?>
<script type="text/javascript">
	var xin_system = <?= json_encode($xin_system); ?>;
</script>
<!-- Core scripts -->

<!-- Required Js -->
<script src="<?= base_url(); ?>/assets/js/vendor-all.min.js"></script>
<script src="<?= base_url(); ?>/assets/plugins/jquery-ui/jquery-ui.min.js"></script>
<script src="<?= base_url(); ?>/assets/js/plugins/bootstrap.min.js"></script>
<script src="<?= base_url(); ?>/assets/js/plugins/feather.min.js"></script>
<script src="<?= base_url(); ?>/assets/js/pcoded.min.js"></script>
<script src="<?= base_url(); ?>/assets/js/plugins/clipboard.min.js"></script>
<script src="<?= base_url(); ?>/assets/js/uikit.min.js"></script>
<script src="<?= base_url(); ?>/assets/js/plugins/jquery.dataTables.min.js"></script>
<script src="<?= base_url(); ?>/assets/js/plugins/dataTables.bootstrap4.min.js"></script>
<script>
	if (typeof $.fn.dataTable !== 'undefined') {
		$.fn.dataTable.ext.errMode = 'none';
		$(document).on('error.dt', function(e, settings, techNote, message) {
			console.warn('[DataTables Error Suppressed]', 'Table ID:', settings.sTableId, 'TechNote:', techNote, message);
		});
	}
</script>
<script src="<?= base_url(); ?>/assets/js/plugins/select2.full.min.js"></script>
<script src="<?= base_url(); ?>/assets/plugins/toastr/toastr.js"></script>
<script src="<?= base_url(); ?>/assets/plugins/sweetalert2/sweetalert2@10.js"></script>
<link rel="stylesheet" href="<?= base_url(); ?>/assets/plugins/ladda/ladda.css">
<script src="<?= base_url(); ?>/assets/plugins/spin/spin.js"></script>
<script src="<?= base_url(); ?>/assets/plugins/ladda/ladda.js"></script>
<script src="<?= base_url(); ?>/assets/plugins/moment/moment.js"></script>
<script src="<?php echo base_url(); ?>/assets/plugins/bootstrap-material-datetimepicker/bootstrap-material-datetimepicker.js"></script>

<script src="<?= base_url(); ?>/assets/plugins/colorpicker/bootstrap-colorpicker.js"></script>
<link href="<?= base_url(); ?>/assets/plugins/colorpicker/bootstrap-colorpicker.css" rel="stylesheet">
<script src="<?= base_url(); ?>/assets/js/plugins/jquery.bootstrap.wizard.min.js"></script>
<script src="<?= base_url(); ?>/assets/js/plugins/jquery.barrating.min.js"></script>
<script src="<?= base_url(); ?>/assets/js/plugins/isotope.pkgd.min.js"></script>

<!-- <script src="<?= base_url(); ?>/assets/js/plugins/jquery.barrating.min.js"></script> -->
<?php if ($router->controllerName() == '\App\Controllers\Erp\Todos' || $router->methodName() == 'training_details' || $router->methodName() == 'ticket_details') { ?>
	<script src="<?= base_url(); ?>/assets/js/pages/todo.js"></script>
<?php } ?>
<?php if ($router->methodName() == 'events_calendar' || $router->methodName() == 'meetings_calendar' || $router->methodName() == 'leave_calendar' || $router->methodName() == 'invoice_calendar' || $router->methodName() == 'projects_calendar' || $router->methodName() == 'tasks_calendar' || $router->methodName() == 'goals_calendar' || $router->methodName() == 'training_calendar' || $router->methodName() == 'travel_calendar' || $router->methodName() == 'holidays_calendar' || $router->controllerName() == '\App\Controllers\Erp\Dashboard' || $router->methodName() == 'erp_calendar' || $router->methodName() == 'client_invoice_calendar' || $router->methodName() == 'estimates_calendar') { ?>
	<script src="<?= base_url(); ?>/assets/js/plugins/moment.js"></script>
	<script src="<?= base_url(); ?>/assets/js/plugins/fullcalendar.min.js"></script>
	<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.10.2/locale-all.js"></script>
<?php } ?>
<?php if ($router->methodName() == 'goal_details' || $router->methodName() == 'task_details' || $router->methodName() == 'project_details') { ?>
	<script type="text/javascript" src="<?= base_url(); ?>/assets/plugins/ion.rangeSlider/js/ion.rangeSlider.min.js"></script>
	<script src="<?= base_url('module_scripts/finance_deposit.js') ?>"></script>
	<script type="text/javascript">
		$(document).ready(function() {
			var range_grid = $("#range_grid");
			var is_disabled = range_grid.data('disable') === true;
			range_grid.ionRangeSlider({
				type: "single",
				min: 0,
				max: 100,
				from: '<?php echo $progress; ?>',
				grid: true,
				force_edges: true,
				animate: true,
				block: is_disabled,
				onChange: function(data) {
					$('#progres_val').val(data.from);
				}
			});
		});
	</script>
<?php } ?>
<script>
	// Init datepicker per elemen: elemen boleh minta tombol pintasan "Hari ini"
	// lewat atribut data-nowbutton="1" (+ opsional data-nowtext="...").
	$('.date').each(function() {
		var __opt = {
			weekStart: 0,
			time: false,
			clearButton: false,
			format: '<?= js_set_date_format(); ?>',
			lang: '<?= $xin_com_system['datepicker_locale']; ?>'
		};
		var __el = $(this);
		if (__el.data('nowbutton')) {
			__opt.nowButton = true;
			__opt.nowText = __el.data('nowtext') || 'Hari ini';
		}
		__el.bootstrapMaterialDatePicker(__opt);
	});
	$('.timepicker').bootstrapMaterialDatePicker({
		date: false,
		shortTime: true,
		format: 'HH:mm',
		lang: '<?= $xin_com_system['datepicker_locale']; ?>'
	});
	$('.hr_month_year').datepicker({
		changeMonth: true,
		changeYear: true,
		showButtonPanel: true,
		dateFormat: 'yy-mm',
		yearRange: '1950:' + (new Date().getFullYear() + 15),
		beforeShow: function(input) {
			$(input).datepicker("widget").addClass('hide-calendar');
			var datestr = $(input).val();
			if (datestr.length > 0) {
				var year = datestr.substring(0, 4);
				var month = datestr.substring(5, 7);
				$(input).datepicker('option', 'defaultDate', new Date(year, month - 1, 1));
				$(input).datepicker('setDate', new Date(year, month - 1, 1));
			}
		},
		onClose: function(dateText, inst) {
			var month = $("#ui-datepicker-div .ui-datepicker-month :selected").val();
			var year = $("#ui-datepicker-div .ui-datepicker-year :selected").val();
			if (month !== undefined && year !== undefined) {
				$(this).datepicker('setDate', new Date(year, month, 1));
			}
			$(this).datepicker('widget').removeClass('hide-calendar');
			$(this).datepicker('widget').hide();
			$(this).trigger('change');
			var $form = $(this).closest('form');
			if ($form.length > 0) {
				$form.submit();
			}
		}

	});
</script>
<script>
	$(function() {
		$('#ex20a').on('click', function(e) {
			$('#ex20a')
				.parent()
				.find(' >.well')
				.toggle()
				.find('input')
				.slider('relayout');
			e.preventDefault();
		});
	});
	// [ rating-fontawesome ]
	$('.star-rating').barrating({
		theme: 'fontawesome-stars',
		showSelectedRating: false
	});
	$('.bar-rating').barrating('show', {
		theme: 'bars-1to10',
	});
	var currentRating = $('#demo-fontawesome-o').data('current-rating');
	$('#demo-fontawesome-o').barrating({
		theme: 'fontawesome-stars-o',
		showSelectedRating: false,
		initialRating: $('#demo-fontawesome-o').data('current-rating'),
		hoverState: false,
		readonly: false,
		clickState: false,
	});
	// init Isotope
	var $grid = $('.grid').isotope({
		itemSelector: '.element-item',
		layoutMode: 'fitRows',
		getSortData: {
			name: '.name',
			symbol: '.symbol',
			number: '.number parseInt',
			category: '[data-category]',
		}
	});

	// bind filter button click
	$('#filters').on('click', 'button', function() {
		var filterValue = $(this).attr('data-filter');
		$grid.isotope({
			filter: filterValue
		});
	});
	$('#filters-side').on('click', 'button', function() {
		var filterValue = $(this).attr('data-filter');
		$grid.isotope({
			filter: filterValue
		});
	});
	// change active class on buttons
	$('.button-group').each(function(i, buttonGroup) {
		var $buttonGroup = $(buttonGroup);
		$buttonGroup.on('click', 'button', function() {
			$buttonGroup.find('.active').removeClass('active');
			$(this).addClass('active');
		});
	});
</script>
<script>
	$('.chk-indeterminate').prop('indeterminate', true);
</script>
<script type="application/javascript">
	$(document).ready(function() {
		$('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
		$('[data-plugin="select_hrm"]').select2({
			width: '100%'
		});
		$('.demo-movie').barrating('show', {
			theme: 'bars-movie'
		});
		$('.hr_color').colorpicker({
			format: 'auto'
		});
		//Ladda.bind('button[type=submit]');
		toastr.options.closeButton = <?= $xin_system['notification_close_btn']; ?>;
		toastr.options.progressBar = <?= $xin_system['notification_bar']; ?>;
		toastr.options.timeOut = 3000;
		toastr.options.preventDuplicates = true;
		toastr.options.positionClass = "<?= $xin_system['notification_position']; ?>";

		// Global handler for #btn-confirm-delete to submit #delete_record form (fixes 58+ modules)
		$(document).on('click', '#btn-confirm-delete', function(e) {
			var form = $('#delete_record');
			if (form.length) {
				form.submit();
			}
		});

		// Task #5972: Global SweetAlert2 confirmation dialog before delete action
		$(document).on('click', '.delete-confirm, [data-confirm-delete]', function(e) {
			e.preventDefault();
			var targetUrl = $(this).attr('href');
			var formId = $(this).data('form');
			if (typeof Swal !== 'undefined') {
				Swal.fire({
					title: 'Apakah Anda yakin?',
					text: 'Data yang dihapus tidak dapat dikembalikan!',
					icon: 'warning',
					showCancelButton: true,
					confirmButtonColor: '#e11d48',
					cancelButtonColor: '#64748b',
					confirmButtonText: 'Ya, Hapus!',
					cancelButtonText: 'Batal',
					reverseButtons: true
				}).then(function(result) {
					if (result.isConfirmed) {
						if (formId && $('#' + formId).length) {
							$('#' + formId).submit();
						} else if (targetUrl && targetUrl !== '#' && targetUrl !== 'javascript:void(0);') {
							window.location.href = targetUrl;
						}
					}
				});
			} else {
				if (confirm('Apakah Anda yakin ingin menghapus data ini?')) {
					if (formId && $('#' + formId).length) {
						$('#' + formId).submit();
					} else if (targetUrl && targetUrl !== '#' && targetUrl !== 'javascript:void(0);') {
						window.location.href = targetUrl;
					}
				}
			}
		});

		// Task #5967: Standarisasi icon header tabel HRIS menggunakan Feather Icons yang seragam
		function standardizeTableHeaderIcons() {
			$('thead th i, .table th i').each(function() {
				var $i = $(this);
				var cls = $i.attr('class') || '';
				if (cls.indexOf('feather') !== -1) return; // sudah feather icon

				if (cls.indexOf('fa-calendar') !== -1) {
					$i.attr('class', 'feather icon-calendar mr-1');
				} else if (cls.indexOf('fa-user') !== -1) {
					$i.attr('class', 'feather icon-user mr-1');
				} else if (cls.indexOf('fa-clock') !== -1) {
					$i.attr('class', 'feather icon-clock mr-1');
				} else if (cls.indexOf('fa-check') !== -1) {
					$i.attr('class', 'feather icon-check-circle mr-1');
				} else if (cls.indexOf('fa-trash') !== -1) {
					$i.attr('class', 'feather icon-trash-2 mr-1');
				} else if (cls.indexOf('fa-edit') !== -1) {
					$i.attr('class', 'feather icon-edit mr-1');
				} else if (cls.indexOf('fa-file') !== -1) {
					$i.attr('class', 'feather icon-file-text mr-1');
				} else if (cls.indexOf('fa-tag') !== -1) {
					$i.attr('class', 'feather icon-tag mr-1');
				} else if (cls.indexOf('fa-filter') !== -1) {
					$i.attr('class', 'feather icon-filter mr-1');
				}
			});
		}
		standardizeTableHeaderIcons();
		$(document).ajaxComplete(function() {
			standardizeTableHeaderIcons();
		});
	});
</script>
<?php if ($router->methodName() != 'reports'): ?>
	<script type="application/javascript">
		$(document).ready(function() {
			Ladda.bind('button[type=submit]');
		});
	</script>
<?php endif; ?>
<?php if ($router->controllerName() == '\App\Controllers\Erp\Dashboard' || $router->methodName() == 'helpdesk_dashboard' || $router->methodName() == 'projects_dashboard' || $router->methodName() == 'timesheet_dashboard' || $router->methodName() == 'invoice_dashboard' || $router->methodName() == 'leave_status' || $router->methodName() == 'tasks_summary' || $router->methodName() == 'corehr_dashboard' || $router->methodName() == 'staff_dashboard' || $router->methodName() == 'client_details' || $router->methodName() == 'recruitment_dashboard' || $router->methodName() == 'tickets_page' || $router->methodName() == 'recruitment_dashboard' || $router->controllerName() == '\App\Controllers\Erp\Leave' || $router->methodName() == 'project_invoices' || $router->methodName() == 'jobs') { ?>

	<script src="<?= base_url(); ?>/assets/js/plugins/apexcharts.min.js"></script>
	<script src="<?= base_url(); ?>/assets/js/plugins/jquery.peity.min.js"></script>
<?php } ?>
<?php if ($router->methodName() == 'tasks_scrum_board' || $router->methodName() == 'projects_scrum_board') { ?>
	<script src="<?php echo base_url(); ?>/assets/plugins/dragula/dragula.js"></script>
<?php } ?>

<script type="text/javascript">
	var desk_url = '<?php echo site_url('erp/desk'); ?>';
	var processing_request = '<?= lang('Login.xin_processing_request'); ?>';
</script>
<script type="text/javascript">
	var dt_lengthMenu = '<?= lang('Datatables.xin_dt_lengthMenu'); ?>';
</script>
<script type="text/javascript">
	var dt_zeroRecords = '<?= lang('Datatables.xin_dt_zeroRecords'); ?>';
</script>
<script type="text/javascript">
	var dt_info = '<?= lang('Datatables.xin_dt_info'); ?>';
</script>
<script type="text/javascript">
	var dt_infoEmpty = '<?= lang('Datatables.xin_dt_infoEmpty'); ?>';
</script>
<script type="text/javascript">
	var dt_infoFiltered = '<?= lang('Datatables.xin_dt_infoFiltered'); ?>';
</script>
<script type="text/javascript">
	var dt_search = '<?= lang('Datatables.xin_dt_search'); ?>';
</script>
<script type="text/javascript">
	var dt_first = '<?= lang('Datatables.dt_first'); ?>';
</script>
<script type="text/javascript">
	var dt_previous = '<?= lang('Datatables.dt_previous'); ?>';
</script>
<script type="text/javascript">
	var dt_next = '<?= lang('Datatables.dt_next'); ?>';
</script>
<script type="text/javascript">
	var dt_last = '<?= lang('Datatables.dt_last'); ?>';
</script>
<script type="text/javascript">
	var main_url = '<?= site_url('erp/'); ?>';
</script>
<script type="text/javascript">
	var processing_request = '<?= lang('Login.xin_processing_request'); ?>';
</script>
<script type="text/javascript">
	var request_submitted = '<?= lang('Dashboard.xin_hr_request_submitted'); ?>';
</script>

<script type="text/javascript" src="<?php echo base_url(); ?>/assets/plugins/kendo/kendo.all.min.js"></script>
<script src="<?php echo base_url(); ?>/assets/plugins/kendo/kendo.timezones.min.js"></script>
<?php if (isset($path_url) && !empty($path_url)): ?>
	<script type="application/javascript" src="<?= base_url() . '/module_scripts/' . $path_url . '.js?v=' . time(); ?>"></script>
<?php endif; ?>
<?php if ($router->controllerName() == '\App\Controllers\Erp\Dashboard') { ?>
	<?php if ($user_info && $user_info['user_type'] == 'staff') { ?>
		<?php if ($xin_system['is_ssl_available'] == 1) { ?>
			<script type="text/javascript" src="<?= base_url() . '/module_scripts/staff/set_clocking_ssl.js'; ?>"></script>
		<?php } else { ?>
			<script type="text/javascript" src="<?= base_url() . '/module_scripts/staff/set_clocking_non_ssl.js'; ?>"></script>
		<?php } ?>
	<?php } ?>
<?php } ?>
<?php if ($router->controllerName() == '\App\Controllers\Erp\Settings' && $router->methodName() == 'index') { ?>
	<script src="<?php echo base_url(); ?>/assets/js/plugins/ekko-lightbox.min.js"></script>
	<script src="<?php echo base_url(); ?>/assets/js/plugins/lightbox.min.js"></script>
	<script src="<?php echo base_url(); ?>/assets/js/pages/ac-lightbox.js"></script>
<?php } ?>

<?php if ($router->methodName() == 'leave_status' || $router->methodName() == 'invoice_dashboard' || $router->methodName() == 'tickets_page' || $router->methodName() == 'recruitment_dashboard' || $router->methodName() == 'tasks_summary' || $router->methodName() == 'projects_dashboard' || $router->controllerName() == '\App\Controllers\Erp\Dashboard' || $router->controllerName() == '\App\Controllers\Erp\Leave' || $router->methodName() == 'project_invoices' || $router->methodName() == 'jobs') { ?>
	<script type="text/javascript" src="<?= base_url() . '/module_scripts/dashboard/leave_status.js?v=' . filemtime(FCPATH . 'module_scripts/dashboard/leave_status.js'); ?>"></script>
<?php } ?>
<script>
	$(".editor").kendoEditor({
		resizable: {
			content: true,
			toolbar: true
		}
	});
</script>
<?php if ($router->controllerName() == '\App\Controllers\Erp\Roles') { ?>
	<?php /*?><script type="text/javascript" src="<?= base_url();?>/assets/plugins/kendo/kendo.all.min.js"></script><?php */ ?>

	<?= view('erp/staff_roles/role_values'); ?>
<?php } ?>
<?php if ($router->methodName() == 'org_chart') { ?>
	<?= view('default/vendors/org_chart'); ?>
<?php } ?>
<?php if ($router->methodName() == 'events_calendar') { ?>
	<?= view('default/vendors/events_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'meetings_calendar') { ?>
	<?= view('default/vendors/meetings_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'leave_calendar') { ?>
	<?= view('default/vendors/leave_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'invoice_calendar') { ?>
	<?= view('default/vendors/invoice_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'estimates_calendar') { ?>
	<?= view('default/vendors/estimates_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'client_invoice_calendar') { ?>
	<?= view('default/vendors/client_invoice_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'projects_calendar') { ?>
	<?= view('default/vendors/projects_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'tasks_calendar') { ?>
	<?= view('default/vendors/tasks_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'goals_calendar') { ?>
	<?= view('default/vendors/goals_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'training_calendar') { ?>
	<?= view('default/vendors/training_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'travel_calendar') { ?>
	<?= view('default/vendors/travel_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'holidays_calendar') { ?>
	<?= view('default/vendors/holidays_calendar'); ?>
<?php } ?>
<?php if ($router->methodName() == 'erp_calendar') { ?>
	<?= view('default/vendors/full_hr_calendar'); ?>
<?php } ?>
<script>
	$('.btn-print-invoice').on('click', function() {
		var link2 = document.createElement('link');
		link2.innerHTML =
			'<style>@media print{*,::after,::before{text-shadow:none!important;box-shadow:none!important}a:not(.btn){text-decoration:underline}abbr[title]::after{content:" ("attr(title) ")"}pre{white-space:pre-wrap!important}blockquote,pre{border:1px solid #adb5bd;page-break-inside:avoid}thead{display:table-header-group}img,tr{page-break-inside:avoid}h2,h3,p{orphans:3;widows:3}h2,h3{page-break-after:avoid}@page{size:a3}body{min-width:992px!important}.container{min-width:992px!important}.navbar{display:none}.badge{border:1px solid #000}.table{border-collapse:collapse!important}.table td,.table th{background-color:#fff!important}.table-bordered td,.table-bordered th{border:1px solid #dee2e6!important}.table-dark{color:inherit}.table-dark tbody+tbody,.table-dark td,.table-dark th,.table-dark thead th{border-color:#dee2e6}.table .thead-dark th{color:inherit;border-color:#dee2e6}}.page-header{display:none;}</style>';

		document.getElementsByTagName('head')[0].appendChild(link2);
		window.print();
	});
</script>


<?php if ($router->methodName() == 'upgrade_subscription') { ?>
	<script type="text/javascript" src="https://js.stripe.com/v2/"></script>
	<script type="text/javascript">
		//set your publishable key
		Stripe.setPublishableKey('<?= $xin_system['stripe_publishable_key']; ?>');
		//callback to handle the response from stripe
		function stripeResponseHandler(status, response) {
			if (response.error) {
				//enable the submit button
				$('#payBtn').removeAttr("disabled");
				//display the errors on the form
				$(".payment-errors").html('<div class="alert alert-danger">' + response.error.message + '</div>');
				$("#payBtn").removeAttr("data-loading");
			} else {
				var form$ = $("#stripe_payment");
				//get token id
				var token = response['id'];
				//insert the token into the form
				form$.append("<input type='hidden' name='stripeToken' value='" + token + "' />");
				//submit form to the server
				form$.get(0).submit();
			}
		}
		$(document).ready(function() {
			//on form submit
			$("#stripe_payment").submit(function(event) {
				//disable the submit button to prevent repeated clicks
				$('#payBtn').attr("disabled", "disabled");

				//create single-use token to charge the user
				Stripe.createToken({
					number: $('.card-number').val(),
					cvc: $('.card-cvc').val(),
					exp_month: $('.card-expiry-month').val(),
					exp_year: $('.card-expiry-year').val()
				}, stripeResponseHandler);

				//submit from callback
				return false;
			});
		});
	</script>
	<script>
		$('#basicTable').DataTable();
	</script>

<?php } ?>


<?php if ($user_info && $user_info["user_type"] == "company") { ?>
	<script type="text/javascript">
		function notifyUnseenTodos() {
			fetch("<?= site_url('erp/todo/get_unseen_by_company') ?>?mark_as_seen_after=true")
				.then(response => response.json())
				.then(json => {
					json.forEach((item, idx) => {
						let name = (item.user_first_name + " " + item.user_last_name).trim()

						if (item.yeeted_at != null) {
							toastr.warning(item.description, `<?= lang('Main.xin_todo_yeeted') ?> (${name})`);
							return;
						}

						if (item.is_done === 1) {
							toastr.info(item.description, `<?= lang('Main.xin_todo_completed') ?> (${name})`);
							return;
						}

						toastr.info(item.description, `<?= lang('Main.xin_new_todo') ?> (${name})`);
					})
				})

			setTimeout(notifyUnseenTodos, 60000);
		}

		notifyUnseenTodos();
	</script>
<?php } ?>
<!-- Bubble Chat Scripts -->
<script>
	<?php if ($router->controllerName() != '\App\Controllers\Erp\Chat') { ?>
		let isGlobalChatInitialized = false;
		let lastGlobalMessageId = 0;

		function checkGlobalUnreadMessages() {
			fetch("<?= site_url('erp/chat/list/all/unread') ?>?mark_as_read_after=false", {
					method: "get"
				})
				.then(response => response.json())
				.then(json => {
					if (json.length > 0) {
						// The 'json' array contains unread messages.
						// We filter ONLY messages not sent by the current user.
						const unreadMessages = json.filter(msg => msg.user_id != "<?= ($usession['sup_user_id'] ?? 0) ?>");

						if (unreadMessages.length > 0) {
							// get the maximum ID from the unread messages
							let maxId = Math.max(...unreadMessages.map(msg => parseInt(msg.id)));

							if (isGlobalChatInitialized && maxId > lastGlobalMessageId) {
								// We have a new message! Let's play the sound.
								let audio = new Audio("<?= site_url('assets/audio') ?>/<?= $xin_system['ringtone'] ?>");
								audio.play().catch(error => {
									// Browser might block autoplay if no user interaction occurred
									console.log("Audio play failed, waiting for user interaction:", error);
								});
							}

							// Update the tracked ID
							if (maxId > lastGlobalMessageId) {
								lastGlobalMessageId = maxId;
							}
						}
					}

					// Mark as initialized after the first fetch so subsequent new messages trigger the audio
					isGlobalChatInitialized = true;
				})
				.catch(err => console.error("Error polling global chat:", err));

			setTimeout(checkGlobalUnreadMessages, 10000);
		}

		checkGlobalUnreadMessages();
	<?php } ?>
</script>

<?php if ($user_info && $user_info["user_type"] == "staff") { ?>
	<!-- Announcement Popup Modal -->
	<div class="modal fade" id="announcementPopupModal" tabindex="-1" role="dialog" aria-labelledby="announcementPopupModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
		<div class="modal-dialog modal-dialog-centered modal-lg" role="document">
			<div class="modal-content">
				<div class="modal-header bg-primary text-white">
					<h5 class="modal-title font-weight-bold text-white" id="announcementPopupModalLabel">
						<i class="feather icon-bell mr-2"></i><span id="ap_title">Announcement Title</span>
					</h5>
					<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body p-4">
					<div class="d-flex justify-content-between text-muted mb-3 border-bottom pb-2">
						<small><i class="feather icon-calendar mr-1"></i> <span id="ap_date">Date</span></small>
						<small><i class="feather icon-user mr-1"></i> <span id="ap_publisher">Publisher</span></small>
					</div>
					<p class="font-weight-medium lead mb-2" id="ap_summary">Summary</p>
					<div class="mt-3 text-justify" id="ap_description">
						Description
					</div>
				</div>
				<div class="modal-footer bg-light">
					<button type="button" class="btn btn-primary" data-dismiss="modal">Tutup & Mengerti</button>
				</div>
			</div>
		</div>
	</div>

	<script>
		$(document).ready(function() {
			// Function to check for unseen announcements
			function checkUnseenAnnouncements() {
				$.ajax({
					url: main_url + "announcements/check_unseen",
					type: "GET",
					dataType: "json",
					success: function(response) {
						if (response.status === 'success' && response.data) {
							// Populate modal
							$('#ap_title').text(response.data.title);
							$('#ap_date').text(response.data.start_date + ' to ' + response.data.end_date);
							// Set publisher (Optional, if you want real name, it might need to be resolved. We just put a placeholder or remove it).
							$('#ap_publisher').text("Core HR");
							$('#ap_summary').text(response.data.summary);
							$('#ap_description').html(response.data.description);

							// Store announcement ID to mark as seen later
							$('#announcementPopupModal').data('announcement-id', response.data.announcement_id);

							// Show modal
							$('#announcementPopupModal').modal('show');
						}
					}
				});
			}

			// Trigger mark as seen when modal is completely hidden
			$('#announcementPopupModal').on('hidden.bs.modal', function() {
				let announcement_id = $(this).data('announcement-id');
				if (announcement_id) {
					$.ajax({
						url: main_url + "announcements/mark_seen",
						type: "GET",
						data: {
							announcement_id: announcement_id
						},
						success: function() {
							// Modal closed and marked as seen.
						}
					});
				}
			});

			// Check for unseen announcements after page load
			setTimeout(checkUnseenAnnouncements, 1500);
		});
	</script>
<?php } ?>
<!-- ── Chat Button Override ── -->
<style>
#chat-toggle-btn {
  width: 40px !important;
  height: 40px !important;
  min-width: 40px !important;
  min-height: 40px !important;
  font-size: 15px !important;
  cursor: grab !important;
}
#chat-toggle-btn img,
#chat-toggle-btn svg,
#chat-toggle-btn i {
  width: 18px !important;
  height: 18px !important;
  font-size: 15px !important;
}
</style>
<script>
window.addEventListener('load', function() {
  var btn = document.getElementById('chat-toggle-btn');
  if (!btn) return;
  var drag=false, mv=false, sx,sy,sr,sb;
  btn.addEventListener('mousedown', function(e) {
    if (e.button!==0) return;
    drag=true; mv=false;
    var r=btn.getBoundingClientRect();
    sx=e.clientX; sy=e.clientY;
    sr=window.innerWidth-r.right; sb=window.innerHeight-r.bottom;
    e.preventDefault();
  });
  document.addEventListener('mousemove', function(e) {
    if (!drag) return; mv=true;
    btn.style.right  = Math.max(8,Math.min(window.innerWidth-48, sr-(e.clientX-sx)))+'px';
    btn.style.bottom = Math.max(8,Math.min(window.innerHeight-48,sb+(e.clientY-sy)))+'px';
    localStorage.setItem('_cbr', btn.style.right);
    localStorage.setItem('_cbb', btn.style.bottom);
  });
  document.addEventListener('mouseup', function() { drag=false; });
  var cr=localStorage.getItem('_cbr'), cb=localStorage.getItem('_cbb');
  if (cr) btn.style.right=cr;
  if (cb) btn.style.bottom=cb;
});
</script>
<!-- ── End Chat Button Override ── -->

<!-- ── Web Tracking & Telemetry Script ── -->
<?php if ($usession): ?>
<script type="text/javascript">
(function() {
    // 1. Establish unique session ID per tab/session storage
    var sessionId = sessionStorage.getItem('hris_web_session_id');
    if (!sessionId) {
        sessionId = 'ws_' + Math.random().toString(36).substring(2, 15) + '_' + Date.now().toString(36);
        sessionStorage.setItem('hris_web_session_id', sessionId);
    }

    // 2. Parse basic Browser & OS info
    function getBrowserInfo() {
        var ua = navigator.userAgent, tem,
        M = ua.match(/(opera|chrome|safari|firefox|msie|trident(?=\/))\/?\s*(\d+)/i) || [];
        if(/trident/i.test(M[1])){
            tem = /\brv[ :]+(\d+)/g.exec(ua) || [];
            return { name: 'IE', version: (tem[1] || '') };
        }
        if(M[1]=== 'Chrome'){
            tem = ua.match(/\b(OPR|Edge|Edg)\/(\d+)/);
            if(tem!= null) return { name: tem[1].replace('OPR', 'Opera').replace('Edg', 'Edge'), version: tem[2] };
        }
        M = M[2]? [M[1], M[2]]: [navigator.appName, navigator.appVersion, '-?'];
        if((tem = ua.match(/version\/(\d+)/i))!= null) M.splice(1, 1, tem[1]);
        return { name: M[0], version: M[1] };
    }

    var browser = getBrowserInfo();
    var os = (function() {
        var ua = navigator.userAgent;
        if (ua.indexOf("Win") != -1) return "Windows";
        if (ua.indexOf("Mac") != -1) return "macOS";
        if (ua.indexOf("X11") != -1) return "UNIX";
        if (ua.indexOf("Linux") != -1) return "Linux";
        if (/Android/.test(ua)) return "Android";
        if (/iPhone|iPad|iPod/.test(ua)) return "iOS";
        return "Unknown";
    })();
    // 3. Telemetry Ping Function (Throttled & Only when tab is visible)
    function sendPing() {
        if (document.hidden) return; // Do not spam when tab is inactive
        $.ajax({
            url: '<?= site_url("api/web-tracking/ping") ?>',
            type: 'POST',
            data: {
                session_id: sessionId,
                browser_name: browser.name,
                browser_version: browser.version,
                os_name: os,
                os_version: 'Unknown',
                current_url: window.location.pathname
            },
            dataType: 'json',
            success: function() {},
            error: function() {}
        });
    }

    // Initial ping and start interval (every 45 seconds when tab is active)
    sendPing();
    setInterval(sendPing, 45000);

    // 4. Measure Page Load Speed
    window.addEventListener('load', function() {
        setTimeout(function() {
            var performance = window.performance || window.webkitPerformance || window.msPerformance || window.mozPerformance;
            if (performance && performance.timing) {
                var t = performance.timing;
                var pageLoadTime = t.loadEventEnd - t.navigationStart;
                if (pageLoadTime > 0 && pageLoadTime < 30000) { // filter out buggy numbers
                    $.ajax({
                        url: '<?= site_url("api/web-tracking/log-health") ?>',
                        type: 'POST',
                        data: {
                            session_id: sessionId,
                            log_type: 'performance',
                            message: 'Page load speed: ' + pageLoadTime + 'ms',
                            page_load_time_ms: pageLoadTime,
                            current_url: window.location.pathname
                        }
                    });
                }
            }
        }, 500);
    });

    // 5. Global Javascript Error Logger (Rate-limited to prevent request storms)
    var errorReportCount = 0;
    var maxErrorReports = 3;

    window.addEventListener('error', function(e) {
        if (errorReportCount >= maxErrorReports) return;
        var message = e.message || 'Error occurred';
        var source = e.filename || 'Unknown source';
        var lineno = e.lineno || 0;
        var colno = e.colno || 0;
        var errorObj = e.error;
        var stack = errorObj ? errorObj.stack : '';

        // Prevent loops on telemetry or common non-critical errors
        if (source.indexOf('web-tracking') > -1 || (source.indexOf('jquery') > -1 && message.indexOf('ajax') > -1)) return;

        errorReportCount++;
        $.ajax({
            url: '<?= site_url("api/web-tracking/log-health") ?>',
            type: 'POST',
            data: {
                session_id: sessionId,
                log_type: 'js_error',
                message: message + ' at ' + source + ':' + lineno + ':' + colno,
                stack_trace: stack,
                current_url: window.location.pathname
            }
        });
    });

    window.addEventListener('unhandledrejection', function(e) {
        if (errorReportCount >= maxErrorReports) return;
        var message = e.reason ? (e.reason.message || String(e.reason)) : 'Unhandled promise rejection';
        var stack = (e.reason && e.reason.stack) ? e.reason.stack : '';

        if (message.indexOf('web-tracking') > -1) return;

        errorReportCount++;
        $.ajax({
            url: '<?= site_url("api/web-tracking/log-health") ?>',
            type: 'POST',
            data: {
                session_id: sessionId,
                log_type: 'js_error',
                message: 'Unhandled Promise Rejection: ' + message,
                stack_trace: stack,
                current_url: window.location.pathname
            }
        });
    });
})();
</script>
<?php endif; ?>
<!-- ── End Web Tracking & Telemetry Script ── -->

