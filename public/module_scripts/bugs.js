$(document).ready(function() {
    var is_status_page = ($('#status_table').length > 0);

    if (is_status_page) {
        // Initialize Status List Table
        var status_table = $('#status_table').DataTable({
            "bDestroy": true,
            "ajax": {
                url: main_url + "bugs/bug_status_list",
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

        // Add / Edit Status Form Submission via AJAX
        $("#add_bug_status_form").submit(function(e) {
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
                        resetStatusForm();
                        status_table.ajax.reload(null, false);
                    }
                }
            });
        });

        // Edit Bug Status button handler
        $(document).on('click', '.edit-status-btn', function() {
            var field_id = $(this).data('field_id');
            $.ajax({
                url: main_url + "bugs/read_bug_status",
                type: "GET",
                data: 'field_id=' + field_id,
                success: function(response) {
                    var data = JSON.parse(response);
                    if (data) {
                        $("#status_token").val(data.status_id_encoded);
                        $("#status_name").val(data.status_name);
                        $("#status_color").val(data.status_color);
                        
                        $("#form_title").html('<i class="feather icon-edit mr-2 text-primary"></i>Edit Bug Status');
                        $("#form_submit_btn").text("Update Status");
                        $("#add_bug_status_form").attr("action", main_url + "bugs/edit_bug_status");
                        $("#add_form").collapse('show');
                        
                        // Scroll to form
                        $('html, body').animate({
                            scrollTop: $("#add_form").offset().top - 100
                        }, 500);
                    }
                }
            });
        });

        // Delete Bug Status handler
        $(document).on('click', '.delete-status-btn', function() {
            var record_id = $(this).data('record-id');
            swal({
                title: "Are you sure?",
                text: "You will not be able to recover this record!",
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#DD6B55",
                confirmButtonText: "Yes, delete it!",
                closeOnConfirm: false
            }, function(isConfirm) {
                if (!isConfirm) return;
                $.ajax({
                    type: "POST",
                    url: main_url + 'bugs/delete_bug_status',
                    data: {
                        _token: record_id,
                        type: 'delete_record'
                    },
                    cache: false,
                    success: function(JSON) {
                        if (JSON.error != '') {
                            toastr.error(JSON.error);
                            swal("Error", JSON.error, "error");
                        } else {
                            toastr.success(JSON.result);
                            swal("Deleted!", "Record has been deleted.", "success");
                            status_table.ajax.reload(null, false);
                        }
                    }
                });
            });
        });

    } else {
        // --- Kanban Board Page ---
        
        // Initial Kanban board load
        load_kanban_board();

        // Search board handler
        $("#btn_search_board").click(function() {
            load_kanban_board();
        });

        $("#search_bugs").keypress(function(e) {
            if (e.which == 13) {
                load_kanban_board();
            }
        });

        // Reset search board handler
        $("#btn_clear_search").click(function() {
            $("#search_bugs").val('');
            $("#filter_project").val(null).trigger('change');
            load_kanban_board();
        });

        // Dynamic Milestone Loading for Inline Form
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

        // Add Bug Inline Form Submission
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
                        $('[data-plugin="select_hrm"]').val(null).trigger('change');
                        load_kanban_board(); // Reload boards instantly!
                    }
                }
            });
        });

        // Clicking on a card body to open details modal
        $(document).on('click', '.bug-kanban-card', function() {
            var field_id = $(this).data('field_id');
            show_bug_details(field_id);
        });

        // Edit Bug button handler inside cards (safeguard)
        $(document).on('click', '.edit-bug-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var field_id = $(this).data('field_id');
            show_bug_details(field_id);
        });
    }

    // Initialize select2
    $('[data-plugin="select_hrm"]').select2({ width: '100%' });
});

// Load Kanban Board dynamically
function load_kanban_board() {
    var search = $("#search_bugs").val() || '';
    var project_id = $("#filter_project").val() || '';
    
    $("#kanban_board_container").html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                <span class="sr-only">Loading...</span>
            </div>
            <p class="text-muted mt-2">Loading Kanban Board...</p>
        </div>
    `);

    $.ajax({
        url: main_url + "bugs/get_kanban_board",
        type: "GET",
        dataType: "json",
        data: {
            search: search,
            project_id: project_id
        },
        success: function(response) {
            if (response && response.html) {
                $("#kanban_board_container").html(response.html);
                
                // Update dynamic counts in headers
                $("#total_bugs_count").text(response.total_bugs || 0);
                $("#new_bugs_count").text(response.new_bugs || 0);
                $("#in_progress_bugs_count").text(response.in_progress_bugs || 0);
                $("#testing_bugs_count").text(response.testing_bugs || 0);
                $("#critical_bugs_count").text(response.critical_bugs || 0);
                
                // Initialize feather icons
                if (typeof feather !== 'undefined') {
                    feather.replace();
                }
                
                // Bind card click handlers
                $('.bug-kanban-card').off('click').on('click', function() {
                    var field_id = $(this).data('field_id');
                    show_bug_details(field_id);
                });
            } else {
                $("#kanban_board_container").html('<div class="text-center py-5 text-danger"><i class="feather icon-alert-circle" style="font-size: 32px;"></i><p class="mt-2">Error loading Kanban board</p></div>');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading Kanban board:', error);
            $("#kanban_board_container").html('<div class="text-center py-5 text-danger"><i class="feather icon-alert-circle" style="font-size: 32px;"></i><p class="mt-2">Error: ' + error + '</p></div>');
        }
    });
}

// Show Bug details in popup
function show_bug_details(field_id) {
    $.ajax({
        url: main_url + "bugs/dialog_bug",
        type: "GET",
        data: {
            field_id: field_id
        },
        success: function(response) {
            if (response && response.length > 0) {
                $("#ajax_view_modal").html(response);
                $('.view-modal-data').modal('show');
                
                // Initialize select2 for the modal
                setTimeout(function() {
                    $('[data-plugin="select_hrm"]').select2({ width: '100%' });
                }, 100);
            } else {
                toastr.error('Error loading bug details');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading bug details:', error);
            toastr.error('Failed to load bug details: ' + error);
        }
    });
}

// Reset the Status form to its default add mode
function resetStatusForm() {
    $("#status_token").val(btoa("0"));
    $("#status_name").val('');
    $("#status_color").val('#1890ff');
    $("#form_title").html('<i class="feather icon-plus mr-2 text-primary"></i>Add Bug Status');
    $("#form_submit_btn").text("Save Status");
    $("#add_bug_status_form").attr("action", main_url + "bugs/add_bug_status");
}

// Delete Bug completely
function deleteBug(element) {
    var record_id = $(element).data('record-id');
    swal({
        title: "Are you sure?",
        text: "You will not be able to recover this bug record!",
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#DD6B55",
        confirmButtonText: "Yes, delete it!",
        closeOnConfirm: false
    }, function(isConfirm) {
        if (!isConfirm) return;
        $.ajax({
            type: "POST",
            url: main_url + 'bugs/delete_bug',
            data: {
                _token: record_id,
                type: 'delete_record'
            },
            cache: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    swal("Error", JSON.error, "error");
                } else {
                    toastr.success(JSON.result);
                    swal("Deleted!", "Bug has been deleted.", "success");
                    load_kanban_board();
                }
            }
        });
    });
}
