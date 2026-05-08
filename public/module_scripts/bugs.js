$(document).ready(function() {
    var xin_table = $('#xin_table').DataTable({
        "bDestroy": true,
        "ajax": {
            url: main_url + "bugs/bugs_list",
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
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        }
    });

    // Milestone loading
    $(document).off('change', '#project_id').on('change', '#project_id', function() {
        var project_id = $(this).val();
        if (project_id != '') {
            $.ajax({
                url: main_url + "bugs/get_milestones",
                type: "GET",
                data: 'project_id=' + project_id,
                success: function(response) {
                    $("#milestone_id").html(response);
                }
            });
        } else {
            $("#milestone_id").html('<option value="0">No Milestone</option>');
        }
    });

    // Initialize select2 for inline form
    $('[data-plugin="select_hrm"]').select2({ width:'100%' });

    // Inline Form Submission (Delegated)
    $(document).off("submit", "#add_bug_inline").on("submit", "#add_bug_inline", function(e) {
        e.preventDefault();
        var obj = $(this);
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: obj.serialize(),
            cache: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                } else {
                    toastr.success(JSON.result);
                    $('input[name="csrf_hash"]').val(JSON.csrf_hash);
                    $('#add_form').collapse('hide');
                    obj[0].reset();
                    // Reset select2 if any
                    $('[data-plugin="select_hrm"]').val(null).trigger('change');
                    xin_table.ajax.reload(null, false);
                }
            }
        });
    });

    // Delete record
    $(document).off("click", ".delete").on("click", ".delete", function() {
        $('input[name="_token"]').val($(this).data('record-id'));
        $('#delete_record').attr('action', main_url + 'bugs/delete_bug');
    });

    // Modal data loading (for editing)
    $(document).off('show.bs.modal', '.view-modal-data').on('show.bs.modal', '.view-modal-data', function(event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        $.ajax({
            url: main_url + "bugs/dialog_bug",
            type: "GET",
            data: 'data=bug&field_id=' + field_id,
            success: function(response) {
                if (response) {
                    $("#ajax_view_modal").html(response);
                }
            }
        });
    });
});
