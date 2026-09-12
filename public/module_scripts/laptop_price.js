$(document).ready(function () {
	var xin_table = $('#xin_table').DataTable({
	  destroy: true,
	  ajax: {
		url: main_url + 'laptop-price/list',
		type: 'GET'
	  },
	  language: {
		lengthMenu: dt_lengthMenu,
		zeroRecords: dt_zeroRecords,
		info: dt_info,
		infoEmpty: dt_infoEmpty,
		infoFiltered: dt_infoFiltered,
		search: dt_search,
		paginate: {
		  first: dt_first,
		  previous: dt_previous,
		  next: dt_next,
		  last: dt_last
		}
	  },
	  drawCallback: function () {
		$('[data-toggle="tooltip"]').tooltip();
	  }
	});
  
	// Initialize Select2 if needed (mirroring suppliers.js)
	$('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
	$('[data-plugin="select_hrm"]').select2({ width: '100%' });
  
	// Add Record (dynamic CSRF)
	$('#xin-form').submit(function (e) {
	  e.preventDefault();
	  var $form = $(this);
	  var $csrfInput = $form.find('input[type=hidden][name^="' + '<?= csrf_token_name() ?>' + '"]');
	  var csrfName = $csrfInput.attr('name');
	  var csrfValue = $csrfInput.val();
  
	  var data = $form.serialize() + '&is_ajax=1&type=add_record&form=add_price';
  
	  $.ajax({
		url: this.action,
		type: 'POST',
		data: data,
		success: function (JSON) {
		  if (JSON.error) {
			toastr.error(JSON.error);
		  } else {
			xin_table.ajax.reload(null, false);
			toastr.success(JSON.result);
			$form[0].reset();
			$('.add-form').collapse('hide');
		  }
		  // update CSRF token
		  $csrfInput.val(JSON.csrf_hash);
		  Ladda.stopAll();
		},
		error: function () {
		  toastr.error('Terjadi error.');
		  $csrfInput.val(JSON.csrf_hash);
		  Ladda.stopAll();
		}
	  });
	});
  
	// Prepare Delete Modal (mirroring suppliers.js)
	$(document).on('click', '.delete', function () {
	  var recordId = $(this).data('record-id');
	  // set token value for form
	  $('input[name="_token"]').val(recordId);
	  // set form action URL
	  $('#delete_record').attr('action', main_url + '/laptop-price/delete');
	  // show modal
	  $('.delete-modal').modal('show');
	});
  
	// Handle Delete Form Submit
	$('#delete_record').submit(function (e) {
	  e.preventDefault();
	  var $form = $(this), action = $form.attr('name');
  
	  $.ajax({
		type: 'GET',
		url: this.action,
		data: $form.serialize() + '&is_ajax=2&type=delete_record&form=' + action,
		cache: false,
		success: function (JSON) {
		  if (JSON.error) {
			toastr.error(JSON.error);
			$('input[name="_token"]').val(JSON.csrf_hash);
			Ladda.stopAll();
		  } else {
			$('.delete-modal').modal('toggle');
			xin_table.ajax.reload(function () {
			  toastr.success(JSON.result);
			}, true);
			$('input[name="_token"]').val(JSON.csrf_hash);
			Ladda.stopAll();
		  }
		},
		error: function () {
		  toastr.error('Gagal menghapus data.');
		  $('input[name="_token"]').val(JSON.csrf_hash);
		  Ladda.stopAll();
		}
	  });
	});
  
	// Edit modal
	var lastFieldId = null;
	$(document).on('click', '[data-target=".edit-modal-data"]', function () {
	  lastFieldId = $(this).data('field_id') || $(this).closest('[data-field_id]').data('field_id');
	});

	$('.edit-modal-data').on('show.bs.modal', function (event) {
	  var button = $(event.relatedTarget);
	  var field_id = button.data('field_id') || lastFieldId;
	  $('#ajax_modal').html('<div class="p-4 text-center"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted mb-0">Memuat form edit harga...</p></div>');
	  $.get(main_url + 'laptopprice/read_laptop_price', {
		jd: 1, is_ajax: 1, mode: 'modal', data: 'laptop-price', field_id: field_id
	  }, function (response) {
		$('#ajax_modal').html(response);
	  }).fail(function () {
		// Fallback ke laptop-price/read_laptop_price
		$.get(main_url + 'laptop-price/read_laptop_price', {
		  jd: 1, is_ajax: 1, mode: 'modal', data: 'laptop-price', field_id: field_id
		}, function (response) {
		  $('#ajax_modal').html(response);
		}).fail(function () {
		  toastr.error('Gagal memuat form edit harga.');
		});
	  });
	});
  });