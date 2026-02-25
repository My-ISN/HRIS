$(document).ready(function() {
    var xin_table = $('#xin_table').DataTable({
        "bDestroy": true,
        "ajax": {
            url : main_url + "clients/leads_list",
            type : 'GET'
        },
        "columns": [
            { data: 0 },
            { data: 1 },
            { data: 2 },
            { data: 3 },
            { data: 4 },
            { data: 5 }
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
            }
        },
        "fnDrawCallback": function(settings) {
            $('[data-toggle="tooltip"]').tooltip();
        }
    });

    /* Delete data */
    $(document).on("submit", "#delete_record", function(e) {
        e.preventDefault();
        var obj = $(this);
        $.ajax({
            type: "POST",
            url: main_url + "clients/delete_lead",
            data: obj.serialize() + "&is_ajax=2&type=delete_record",
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                } else {
                    $('.delete-modal').modal('toggle');
                    xin_table.ajax.reload(function() {
                        toastr.success(JSON.result);
                    }, true);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                }
            }
        });
    });

    /* Edit modal data */
    $('.edit-modal-data').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        $.ajax({
            url: main_url + "clients/read_lead",  // Pastikan URL ini benar
            type: "GET",
            data: { jd: 1, type: "edit_lead", field_id: field_id },
            success: function(response) {
                if(response) {
                    $("#ajax_edit_modal").html(response);
                }
            }
        });
    });

    /* View modal data */
    $('.view-modal-data').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        $.ajax({
            url: main_url + "clients/view_lead",
            type: "GET",
            data: { jd: 1, type: "view_lead", field_id: field_id },
            success: function(response) {
                if(response) {
                    $("#ajax_view_modal").html(response);
                }
            }
        });
    });

    /* Add data */
    $(document).on("submit", "#xin-form-add", function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.append("is_ajax", 1);
        fd.append("type", "add_record");
        
        $.ajax({
            url: main_url + "clients/add_lead",
            type: "POST",
            data: fd,
            contentType: false,
            cache: false,
            processData: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                } else {
                    xin_table.ajax.reload(function() {
                        toastr.success(JSON.result);
                    }, true);
                    $('#xin-form-add')[0].reset();
                    $('.add-form').removeClass('show');
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                }
            },
            error: function() {
                toastr.error("Error submitting form");
                $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
            }
        });
    });

    $(document).on("submit", "#xin-form-edit", function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        // Tambahkan parameter untuk AJAX
        fd.append("is_ajax", 1);
        fd.append("type", "edit_record");
        
        $.ajax({
            url: e.target.action,
            type: "POST",
            data: fd,
            contentType: false,
            cache: false,
            processData: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                } else {
                    $("#editModal").modal("hide");
                    xin_table.ajax.reload(function() {
                        toastr.success(JSON.result);
                    }, true);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                }
            },
            error: function() {
                toastr.error("Error updating record");
                $('input[name="csrf_token"]').val(JSON.csrf_hash);
                Ladda.stopAll();
            }
        });
    });

    /* Delete button handler */
    $(document).on("click", ".delete", function() {
        var record_id = $(this).data('record-id');
        $('#delete_record').find('input[name="_token"]').val(record_id);
    });
});