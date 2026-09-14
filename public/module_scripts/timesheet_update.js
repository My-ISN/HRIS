$(document).ready(function() {
	var initial_date = $('#attendance_date').val() || '';
	var initial_user = $('#employee_id').val() || '';
	var initial_url = main_url + "timesheet/update_attendance_list";
	var init_params = [];
	if (initial_date) init_params.push('date=' + encodeURIComponent(initial_date));
	if (initial_user && initial_user !== 'all') init_params.push('user=' + encodeURIComponent(initial_user));
	if (init_params.length) initial_url += '?' + init_params.join('&');

	var xin_table = $('#xin_table').dataTable({
		"bDestroy": true,
		"order": [],
		"ajax": {
			url : initial_url,
			type : 'GET'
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
	
	$('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
	$('[data-plugin="select_hrm"]').select2({ width:'100%' }); 
	
	/* Filter Form Submit */
	$("#xin-form").submit(function(e){
		e.preventDefault();
		var user = $('#employee_id').val() || '';
		var attendance_date = $('#attendance_date').val() || '';
		var params = [];
		if (attendance_date) params.push('date=' + encodeURIComponent(attendance_date));
		if (user && user !== 'all') params.push('user=' + encodeURIComponent(user));
		var target_url = main_url + "timesheet/update_attendance_list" + (params.length ? '?' + params.join('&') : '');

		if ($.fn.dataTable && $.fn.dataTable.isDataTable('#xin_table')) {
			$('#xin_table').DataTable().ajax.url(target_url).load();
		} else {
			xin_table.api().ajax.url(target_url).load();
		}
	});	
	/* Delete data */
	$("#delete_record").submit(function(e){
	/*Form Submit*/
	e.preventDefault();
		var obj = $(this), action = obj.attr('name');
		$.ajax({
			type: "POST",
			url: e.target.action,
			data: obj.serialize()+"&is_ajax=true&type=delete_record&form="+action,
			cache: false,
			success: function (JSON) {
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
				} else {
					$('.delete-modal').modal('hide');
					$('.modal-backdrop').remove();
					$('body').removeClass('modal-open');
					if ($.fn.dataTable && $.fn.dataTable.isDataTable('#xin_table')) {
						$('#xin_table').DataTable().ajax.reload(function(){ 
							toastr.success(JSON.result);
						}, false);
					}
					$('input[name="csrf_token"]').val(JSON.csrf_hash);	
					Ladda.stopAll();					
				}
			}
		});
	});
	
	// add attendance
	$('.view-modal-data').on('show.bs.modal', function (event) {
		var selected_emp = $('#employee_id').val() || '';
		var selected_date = $('#attendance_date').val() || '';
		var modal_query = 'jd=1&is_ajax=9&mode=modal&data=add_attendance&type=add_attendance&field_id=1';
		if (selected_emp && selected_emp !== 'all') {
			modal_query += '&staff_id=' + encodeURIComponent(selected_emp);
		}
		if (selected_date) {
			modal_query += '&date=' + encodeURIComponent(selected_date);
		}
		$.ajax({
			url: main_url+'timesheet/update_attendance_add',
			type: "GET",
			data: modal_query,
			success: function (response) {
				if(response) {
					$("#ajax_view_modal").html(response);
				}
			}
		});
	});

// edit
$('.edit-modal-data').on('show.bs.modal', function (event) {
	var button = $(event.relatedTarget);
	var field_id = button.data('field_id');
	var modal = $(this);
$.ajax({
	url : main_url+"timesheet/update_attendance_add",
	type: "GET",
	data: 'jd=1&is_ajax=1&mode=modal&data=edit_attendance&type=edit_attendance&field_id='+field_id,
	success: function (response) {
		if(response) {
			$("#ajax_modal").html(response);
		}
	}
	});
});
});
$( document ).on( "click", ".delete", function() {
$('input[name=_token]').val($(this).data('record-id'));
$('#delete_record').attr('action',main_url+'timesheet/delete_attendance');
});

// Approve or Reject Attendance Handler
$(document).on("click", ".btn-acc-attendance", function(e) {
	e.preventDefault();
	e.stopPropagation();
	var btn = $(this).closest('.btn-acc-attendance');
	var recordId = btn.attr('data-id') || btn.data('id');
	var actionType = btn.attr('data-action') || btn.data('action'); // 'approve' or 'reject'
	var actionText = (actionType === 'approve') ? 'menyetujui (ACC)' : 'menolak';

	if (btn.tooltip) {
		btn.tooltip('hide');
	}

	var executeApproval = function() {
		btn.prop('disabled', true);
		$.ajax({
			type: "POST",
			url: main_url + "timesheet/approve_attendance",
			data: {
				id: recordId,
				action: actionType,
				is_ajax: 1,
				csrf_token: $('input[name="csrf_token"]').val() || ''
			},
			dataType: "json",
			cache: false,
			success: function (JSON) {
				btn.prop('disabled', false);
				if (JSON.csrf_hash) {
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
				}
				if (JSON.error != '') {
					toastr.error(JSON.error);
				} else {
					toastr.success(JSON.result);
					if (typeof Swal !== 'undefined' && typeof Swal.fire === 'function') {
						Swal.fire({
							icon: 'success',
							title: 'Berhasil!',
							text: JSON.result,
							timer: 1500,
							showConfirmButton: false
						});
					}
					if ($.fn.dataTable && $.fn.dataTable.isDataTable('#xin_table')) {
						$('#xin_table').DataTable().ajax.reload(null, false);
					}
				}
			},
			error: function(xhr, status, error) {
				btn.prop('disabled', false);
				toastr.error("Terjadi kesalahan koneksi/server.");
			}
		});
	};

	if (typeof Swal !== 'undefined' && typeof Swal.fire === 'function') {
		Swal.fire({
			title: "Konfirmasi",
			text: "Apakah Anda yakin ingin " + actionText + " pengajuan absensi ini?",
			icon: (actionType === 'approve') ? "question" : "warning",
			showCancelButton: true,
			confirmButtonColor: (actionType === 'approve') ? "#28a745" : "#dc3545",
			confirmButtonText: (actionType === 'approve') ? "Ya, ACC" : "Ya, Tolak",
			cancelButtonText: "Batal"
		}).then((result) => {
			if (result.isConfirmed) {
				executeApproval();
			}
		});
	} else if (typeof swal === 'function') {
		var res = swal({
			title: "Konfirmasi",
			text: "Apakah Anda yakin ingin " + actionText + " pengajuan absensi ini?",
			type: (actionType === 'approve') ? "info" : "warning",
			showCancelButton: true,
			confirmButtonColor: (actionType === 'approve') ? "#28a745" : "#dc3545",
			confirmButtonText: (actionType === 'approve') ? "Ya, ACC" : "Ya, Tolak",
			cancelButtonText: "Batal"
		}, function(isConfirm) {
			if (isConfirm) {
				executeApproval();
			}
		});
		if (res && typeof res.then === 'function') {
			res.then(function(result) {
				if (result && (result.isConfirmed || result === true || result.value)) {
					executeApproval();
				}
			});
		}
	} else {
		if (confirm("Apakah Anda yakin ingin " + actionText + " pengajuan absensi ini?")) {
			executeApproval();
		}
	}
});
