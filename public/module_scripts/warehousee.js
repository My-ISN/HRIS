$(document).ready(function() {
	// 1. Inisialisasi DataTable
	var xin_table = $('#xin_table').dataTable({
	  "bDestroy": true,
	  "ajax": {
		url: main_url + 'laptop-price/list',
		type: 'GET'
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
		}
	  },
	  "fnDrawCallback": function(settings) {
		$('[data-toggle="tooltip"]').tooltip();
	  }
	});
  
	// 2. Submit delete lewat AJAX setelah konfirmasi
	$("#delete_record").submit(function(e) {
	  e.preventDefault();
	  var $form   = $(this),
		  action  = $form.attr('name'); // pastikan name="delete_record"
	  $.ajax({
		type: "POST",
		url: e.target.action,
		data: $form.serialize() + "&is_ajax=2&type=delete_record&form=" + action,
		cache: false,
		success: function(JSON) {
		  if (JSON.error !== '') {
			toastr.error(JSON.error);
			// update CSRF token
			$form.find('input[name="<?= csrf_token_name() ?>"]').val(JSON.csrf_hash);
			Ladda.stopAll();
		  } else {
			// tutup modal
			$('.delete-modal').modal('toggle');
			// reload DataTable
			xin_table.api().ajax.reload(function() {
			  toastr.success(JSON.result);
			}, true);
			// update CSRF token
			$form.find('input[name="<?= csrf_token_name() ?>"]').val(JSON.csrf_hash);
			Ladda.stopAll();
		  }
		}
	  });
	});
  
	// 3. Buka modal & set record_id + action form
	$(document).on("click", ".delete", function() {
	  var id = $(this).data('record-id');
	  // isi hidden input record_id
	  $('input[name="record_id"]').val(id);
	  // set action URL sesuai controller delete
	  $('#delete_record').attr('action', main_url + 'laptop-price/delete');
	});
  
	// 4. Edit modal (sama seperti sebelumnya)
	$('.edit-modal-data').on('show.bs.modal', function(event) {
	  var button   = $(event.relatedTarget),
		  field_id = button.data('field_id'),
		  modal    = $(this);
	  $.ajax({
		url: main_url + "laptop-price/edit",
		type: "GET",
		data: 'jd=1&is_ajax=1&mode=modal&data=laptop-price&field_id=' + field_id,
		success: function(response) {
		  if (response) {
			$("#ajax_modal").html(response);
		  }
		}
	  });
	});
  
	// 5. Add record (sama seperti sebelumnya)
	$("#xin-form").submit(function(e) {
	  e.preventDefault();
	  var $form    = $(this),
		  action   = $form.attr('name'),
		  // ambil token name/value secara dinamis
		  $csrfIn  = $form.find('input[type=hidden][name="<?= csrf_token_name() ?>"]'),
		  data     = $form.serialize() + "&is_ajax=1&type=add_record&form=" + action;
	  $.ajax({
		url:      e.target.action,
		type:     "POST",
		data:     data,
		cache:    false,
		success:  function(JSON) {
		  if (JSON.error) {
			toastr.error(JSON.error);
		  } else {
			xin_table.api().ajax.reload(function() {
			  toastr.success(JSON.result);
			}, true);
			$form[0].reset();
			$('.add-form').removeClass('show');
		  }
		  // update CSRF token
		  $csrfIn.val(JSON.csrf_hash);
		  Ladda.stopAll();
		},
		error: function() {
		  toastr.error('Terjadi kesalahan.');
		  $csrfIn.val(JSON.csrf_hash);
		  Ladda.stopAll();
		}
	  });
	});
  });
  