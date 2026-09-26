$(document).ready(function() {
    function getPageFromUrl() {
        var params = new URLSearchParams(window.location.search);
        var p = parseInt(params.get('page'), 10);
        return (!isNaN(p) && p > 0) ? p : 1;
    }

    function updateUrlPage(pageNum) {
        var url = new URL(window.location.href);
        var currentParam = parseInt(url.searchParams.get('page'), 10);
        if (currentParam === pageNum) {
            return;
        }
        if (pageNum === 1 && !url.searchParams.has('page')) {
            return;
        }
        url.searchParams.set('page', pageNum);
        window.history.pushState({ page: pageNum }, '', url.toString());
    }

    var initialPage = getPageFromUrl();
    var isReady = false;

    var xin_table = $('#xin_table').dataTable({
        "bDestroy": true,
        "displayStart": (initialPage - 1) * 10,
		"ajax": {
            url : main_url+"roles/staff_roles_list",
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
        "initComplete": function(settings, json) {
            var api = this.api();
            var p = getPageFromUrl();
            var info = api.page.info();
            if (p > 1) {
                if (p <= info.pages) {
                    if (info.page !== (p - 1)) {
                        api.page(p - 1).draw('page');
                    }
                } else if (info.pages > 0) {
                    api.page(info.pages - 1).draw('page');
                    updateUrlPage(info.pages);
                }
            }
            isReady = true;
        },
		"fnDrawCallback": function(settings){
		$('[data-toggle="tooltip"]').tooltip();          
		}
    });

    $('#xin_table').on('page.dt', function() {
        if (!isReady) return;
        var api = $('#xin_table').DataTable();
        var info = api.page.info();
        updateUrlPage(info.page + 1);
    });

    window.addEventListener('popstate', function() {
        var p = getPageFromUrl();
        var api = $('#xin_table').DataTable();
        if (api && api.page && api.page.info) {
            var info = api.page.info();
            var targetIdx = p - 1;
            if (targetIdx >= 0 && targetIdx < info.pages && info.page !== targetIdx) {
                api.page(targetIdx).draw('page');
            }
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
					}, false);		
					$('input[name="csrf_token"]').val(JSON.csrf_hash);	
					Ladda.stopAll();				
				}
			}
		});
	});
	
	// edit
	$('.edit-modal-data').on('show.bs.modal', function (event) {
		var button = $(event.relatedTarget);
		if (!button || !button.length) return;
		var field_id = button.data('field_id');
		var plain_id = button.data('role-id-plain') || button.attr('data-role-id-plain');
		if (!field_id && !plain_id) return;
		
		$(this).find('.modal-dialog').removeClass('modal-lg').addClass('modal-xl').css({'max-width': '1240px', 'width': '95vw'});
		$("#ajax_modal").html('<div class="text-center p-4"><div class="spinner-border text-primary"></div><p class="mt-2">Memuat hak akses role...</p></div>');
		
		var sendData = 'jd=1&data=role';
		if (field_id) sendData += '&field_id=' + encodeURIComponent(field_id);
		if (plain_id) sendData += '&role_id_plain=' + encodeURIComponent(plain_id);
		
		$.ajax({
			url : main_url+"roles/read_role",
			type: "GET",
			data: sendData,
			success: function (response) {
				if(response) {
					$("#ajax_modal").html(response);
				}
			}
		});
	}).on('hidden.bs.modal', function () {
		$(this).find('.modal-dialog').removeClass('modal-xl').addClass('modal-lg').css({'max-width': '', 'width': ''});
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
					}, false);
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
	$('#delete_record').attr('action',main_url+'roles/delete_role/'+$(this).data('record-id'));
});
$(document).ready(function(){
	$("#role_access").change(function(){
		var sel_val = $(this).val();
		if(sel_val=='1') {
			$('.role-checkbox').prop('checked', true);
		} else {
			$('.role-checkbox').prop("checked", false);
		}
	});
});