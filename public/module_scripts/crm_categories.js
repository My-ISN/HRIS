$(document).ready(function() {
    // 1. Initialize DataTable
    window.xin_table = $('#xin_table').dataTable({
        "bDestroy": true,
        "ajax": {
            url : main_url + "crm-leads/get-categories",
            type : 'GET'
        },
        "language": {
            "lengthMenu": dt_lengthMenu || "Show _MENU_ entries",
            "zeroRecords": dt_zeroRecords || "No matching records found",
            "info": dt_info || "Showing _START_ to _END_ of _TOTAL_ entries",
            "infoEmpty": dt_infoEmpty || "Showing 0 to 0 of 0 entries",
            "infoFiltered": dt_infoFiltered || "(filtered from _MAX_ total entries)",
            "search": dt_search || "Search:",
            "paginate": {
                "first": dt_first || "First",
                "previous": dt_previous || "Previous",
                "next": dt_next || "Next",
                "last": dt_last || "Last"
            },
        },
        "fnDrawCallback": function(settings){
            $('[data-toggle="tooltip"]').tooltip();
        }
    });

    // 2. Add Category AJAX Form Submission
    // Use button click (not form submit) to avoid double-firing with global Ladda.bind()
    var _catSubmitting = false;
    $(document).off('click', '#xin-form button[type=submit]').on('click', '#xin-form button[type=submit]', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (_catSubmitting) return;

        var form = $('#xin-form');
        // Trigger HTML5 validation check
        if (form[0].checkValidity && !form[0].checkValidity()) {
            form[0].reportValidity();
            return;
        }

        _catSubmitting = true;
        Ladda.stopAll();
        var laddaBtn = Ladda.create(this);
        laddaBtn.start();

        $.ajax({
            url: form.attr('action'),
            type: "POST",
            data: form.serialize(),
            success: function (res) {
                _catSubmitting = false;
                laddaBtn.stop();
                if (res.error) {
                    toastr.error(res.error);
                    if (res.csrf_hash) {
                        $('input[name="csrf_token"]').val(res.csrf_hash);
                    }
                } else {
                    toastr.success(res.result);
                    form[0].reset();
                    window.xin_table.api().ajax.reload();
                    if (res.csrf_hash) {
                        $('input[name="csrf_token"]').val(res.csrf_hash);
                    }
                }
            },
            error: function() {
                _catSubmitting = false;
                laddaBtn.stop();
                toastr.error("Terjadi kesalahan pada server.");
            }
        });
    });

    // 3. Edit Modal Loader
    $('.edit-modal-data').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        $.ajax({
            url : main_url + "crm-leads/read-category",
            type: "GET",
            data: 'field_id=' + field_id,
            success: function (response) {
                if(response) {
                    $("#ajax_modal").html(response);
                }
            }
        });
    });

    // 4. Delete Confirm & Action
    var _deleteSubmitting = false;
    $('.delete-modal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var record_id = button.data('record-id');
        $('#delete_record').attr('action', main_url + 'crm-leads/delete-category');
        $('input[name="token_type"]').val(record_id);
        _deleteSubmitting = false; // reset flag setiap modal dibuka
    });

    // Gunakan click (bukan submit) karena button sudah diubah ke type="button"
    // sehingga Ladda.bind() tidak menangkapnya lagi
    $(document).off('click', '#btn-confirm-delete').on('click', '#btn-confirm-delete', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (_deleteSubmitting) return;
        _deleteSubmitting = true;

        var form = $('#delete_record');
        $.ajax({
            type: "POST",
            url: form.attr('action'),
            data: form.serialize() + "&field_id=" + $('input[name="token_type"]').val(),
            success: function (res) {
                _deleteSubmitting = false;
                if (res.error) {
                    toastr.error(res.error);
                    if (res.csrf_hash) {
                        $('input[name="csrf_token"]').val(res.csrf_hash);
                    }
                } else {
                    $('#delete-confirm-modal').modal('hide');
                    toastr.success(res.result);
                    window.xin_table.api().ajax.reload();
                    if (res.csrf_hash) {
                        $('input[name="csrf_token"]').val(res.csrf_hash);
                    }
                }
            },
            error: function() {
                _deleteSubmitting = false;
                toastr.error("Terjadi kesalahan pada server.");
            }
        });
    });
});
