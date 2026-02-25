$(document).ready(function() {
	let table = $("#xin_table").dataTable({
		"bDestroy": true,
		"ajax": {
			url : main_url+"address/list",
			type : 'GET'
		},
		columns: [
			{data: "address_name"},
			{data: "address_code"},
		],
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
	})
	
	$('.edit-modal').on('show.bs.modal', function(event) {
		let button = $(event.relatedTarget);
		let id = button.data('id');
		let action = button.data('action');
		$.ajax({
			url: main_url + `address/dialog_${action}/${id}`,
			success: function(response) {
				if (response) {
					$("#modal_view").html(response);
				}
			}
		})
	})
})