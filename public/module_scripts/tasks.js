$(document).ready(function() {
	var xin_table = $('#xin_table').dataTable({
		"bDestroy": true,
		"order": [],
		"ajax": {
			url : main_url+"tasks/tasks_list",
			type : 'GET',
			data: function(d) {
				d.department_filter = $('#filter-department').val();
			}
		},
		"language": {
			"lengthMenu": dt_lengthMenu,
			"zeroRecords": dt_zeroRecords,
			"info": dt_info,
			"infoEmpty": dt_infoEmpty,
			"infoFiltered": dt_infoFiltered,
			"search": dt_search,
			"paginate": {
				"first": dt_first,
				"previous": dt_previous,
				"next": dt_next,
				"last": dt_last
			},
		},
		"fnDrawCallback": function(settings){
		$('[data-toggle="tooltip"]').tooltip();          
		}
	});

	// Handle Department Filter Pills
	$(document).on('click', '.dept-pill', function() {
		$('.dept-pill').removeClass('active-pill');
		$(this).addClass('active-pill');
		
		var deptId = $(this).attr('data-dept-id');
		$('#filter-department').val(deptId);
		
		// Reset select if a pill is clicked
		if($('#filter-department-select').length) {
			$('#filter-department-select').val('');
		}
		
		reload_tasks_data();
	});

	// Handle Department Select (Lainnya)
	$(document).on('change', '#filter-department-select', function() {
		var deptId = $(this).val();
		$('.dept-pill').removeClass('active-pill');
		
		// If "Lainnya" is reset, highlight "Semua"
		if (deptId === "" || deptId === null) {
			$('.dept-pill[data-dept-id=""]').addClass('active-pill');
		}
		
		$('#filter-department').val(deptId);
		reload_tasks_data();
	});

	function reload_tasks_data() {
		xin_table.api().ajax.reload();
		update_tasks_stats();
	}

	function update_tasks_stats() {
		// Add subtle loading effect
		$('.feed-card h2').addClass('stat-updating');
		
		$.ajax({
			url: main_url + "tasks/tasks_stats",
			type: "GET",
			data: { 
				department_filter: $('#filter-department').val()
			},
			success: function(JSON) {
				if(JSON.completed !== undefined) {
					$('#stat-completed').text(JSON.completed);
					$('#stat-in-progress').text(JSON.in_progress);
					$('#stat-not-started').text(JSON.not_started);
					$('#stat-hold').text(JSON.hold);
				}
				$('.feed-card h2').removeClass('stat-updating');
			}
		});
	}
		
	$('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
	$('[data-plugin="select_hrm"]').select2({ width:'100%' });
	
	/* Delete data */
	$("#delete_record").submit(function(e){
	/*Form Submit*/
	e.preventDefault();
		var obj = $(this), action = obj.attr('name');
		$.ajax({
			type: "POST",
			url: e.target.action,
			data: obj.serialize()+"&is_ajax=2&type=delete_record&form="+action,
			cache: false,
			success: function (JSON) {
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
				} else {
					$('.delete-modal').modal('toggle');
					xin_table.api().ajax.reload(function(){ 
						toastr.success(JSON.result);
					}, true);		
					$('input[name="csrf_token"]').val(JSON.csrf_hash);	
					Ladda.stopAll();				
				}
			}
		});
	});
	/* Add data */ /*Form Submit*/
	$("#xin-form").submit(function(e){
		var fd = new FormData(this);
		var obj = $(this), action = obj.attr('name');
		fd.append("is_ajax", 1);
		fd.append("type", 'add_record');
		fd.append("form", action);
		e.preventDefault();		
		$.ajax({
			url: e.target.action,
			type: "POST",
			data:  fd,
			contentType: false,
			cache: false,
			processData:false,
			success: function(JSON)
			{
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
				} else {
					xin_table.api().ajax.reload(function(){ 
						toastr.success(JSON.result);
					}, true);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					$('#xin-form')[0].reset(); // To reset form fields
					$('.add-form').removeClass('show');
					Ladda.stopAll();
				}
			},
			error: function() 
			{
				toastr.error(JSON.error);
				$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
			} 	        
	   });
	});
});
$( document ).on( "click", ".delete", function() {
	$('input[name=_token]').val($(this).data('record-id'));
	$('#delete_record').attr('action',main_url+'tasks/delete_task');
});

// Handle Pin Task
$(document).on('click', '.toggle-task-pin', function(e) {
	e.preventDefault();
	e.stopPropagation();
	var btn = $(this);
	var taskId = btn.data('task-id');
	btn.prop('disabled', true);

	$.ajax({
		url: main_url + 'tasks/toggle_pin',
		type: 'POST',
		data: {
			task_id: taskId,
			csrf_token: $('input[name="csrf_token"]').val()
		},
		dataType: 'json',
		success: function(response) {
			btn.prop('disabled', false);
			if (response.csrf_hash) {
				$('input[name="csrf_token"]').val(response.csrf_hash);
			}
			if (response.status === 'ok') {
				toastr.success(response.message);
				$('#xin_table').DataTable().ajax.reload(null, false);
			} else {
				toastr.error(response.message || 'Gagal mengubah status pin.');
			}
		},
		error: function(xhr) {
			btn.prop('disabled', false);
			toastr.error('Terjadi kesalahan saat memproses pin.');
		}
	});
});