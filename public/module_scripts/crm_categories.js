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
    $("#xin-form").submit(function(e) {
        e.preventDefault();
        var obj = $(this), action = obj.attr('name');
        $.ajax({
            url: e.target.action,
            type: "POST",
            data: obj.serialize(),
            success: function (JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    toastr.success(JSON.result);
                    // Reset form
                    obj[0].reset();
                    // Reload table
                    window.xin_table.api().ajax.reload();
                }
            }
        });
    });

    // 3. Edit Modal Loader
    $('.edit-modal-data').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        var modal = $(this);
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
    $('.delete-modal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var record_id = button.data('record-id');
        var modal = $(this);
        $('#delete_record').attr('action', main_url + 'crm-leads/delete-category');
        $('input[name="token_type"]').val(record_id);
    });

    $(document).off("submit", "#delete_record").on("submit", "#delete_record", function(e){
        e.preventDefault();
        var obj = $(this);
        $.ajax({
            type: "POST",
            url: obj.attr('action'),
            data: obj.serialize() + "&field_id=" + $('input[name="token_type"]').val(),
            success: function (JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    if (JSON.csrf_hash) {
                        $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    }
                    Ladda.stopAll();
                } else {
                    $('.delete-modal').modal('hide');
                    toastr.success(JSON.result);
                    window.xin_table.api().ajax.reload();
                    if (JSON.csrf_hash) {
                        $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    }
                    Ladda.stopAll();
                }
            },
            error: function() {
                Ladda.stopAll();
            }
        });
    });
});
