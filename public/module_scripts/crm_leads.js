$(document).ready(function() {
    // 1. Initialize DataTable
    window.xin_table = $('#xin_table').dataTable({
        "bDestroy": true,
        "ajax": {
            url : main_url + "crm-leads/get-leads",
            type : 'GET',
            data: function(d) {
                d.category_id = $('#filter_category_id').val();
                d.status = $('#filter_status').val();
                d.city = $('#filter_city').val();
            }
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

    // Update statistics cards automatically when DataTable AJAX loads
    $('#xin_table').on('xhr.dt', function(e, settings, json, xhr) {
        if (json) {
            if (json.total_leads !== undefined) $('#stat_total_leads').text(json.total_leads);
            if (json.new_leads !== undefined) $('#stat_new_leads').text(json.new_leads);
            if (json.uncontacted_leads !== undefined) $('#stat_uncontacted_leads').text(json.uncontacted_leads);
            if (json.today_followups !== undefined) $('#stat_today_followups').text(json.today_followups);
            if (json.deal_leads !== undefined) $('#stat_deal_leads').text(json.deal_leads);
        }
    });

    // 2. Filter bindings
    $('#apply_filters').click(function() {
        window.xin_table.api().ajax.reload();
        toastr.success("Filter berhasil diterapkan.");
    });

    $('#reset_filters').click(function() {
        $('#filter_category_id').val('');
        $('#filter_status').val('');
        $('#filter_city').val('');
        window.xin_table.api().ajax.reload();
        toastr.info("Filter berhasil di-reset.");
    });

    // 3. Add Lead AJAX Form Submission
    // Use button click (not form submit) to avoid double-firing with global Ladda.bind()
    var _leadSubmitting = false;
    $(document).off('click', '#xin-form button[type=submit]').on('click', '#xin-form button[type=submit]', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (_leadSubmitting) return;

        var form = $('#xin-form');
        // Trigger HTML5 validation check
        if (form[0].checkValidity && !form[0].checkValidity()) {
            form[0].reportValidity();
            return;
        }

        _leadSubmitting = true;
        Ladda.stopAll();
        var laddaBtn = Ladda.create(this);
        laddaBtn.start();

        $.ajax({
            url: form.attr('action'),
            type: "POST",
            data: form.serialize(),
            success: function (res) {
                _leadSubmitting = false;
                laddaBtn.stop();
                if (res.error) {
                    toastr.error(res.error);
                    if (res.csrf_hash) {
                        $('input[name="csrf_token"]').val(res.csrf_hash);
                    }
                } else {
                    toastr.success(res.result);
                    form[0].reset();
                    $('#add_form').collapse('hide');
                    window.xin_table.api().ajax.reload();
                    if (res.csrf_hash) {
                        $('input[name="csrf_token"]').val(res.csrf_hash);
                    }
                }
            },
            error: function() {
                _leadSubmitting = false;
                laddaBtn.stop();
                toastr.error("Terjadi kesalahan pada server.");
            }
        });
    });

    // 4. Edit Modal Loader
    $('.edit-modal-data').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        var modal = $(this);
        $.ajax({
            url : main_url + "crm-leads/read-lead",
            type: "GET",
            data: 'type=edit&field_id=' + field_id,
            success: function (response) {
                if(response) {
                    $("#ajax_modal").html(response);
                }
            }
        });
    });

    // 5. View Modal Loader (Details & Timeline)
    $('.view-modal-data').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        var modal = $(this);
        $.ajax({
            url : main_url + "crm-leads/read-lead",
            type: "GET",
            data: 'type=view&field_id=' + field_id,
            success: function (response) {
                if(response) {
                    $("#ajax_view_modal").html(response);
                }
            }
        });
    });

    // 6. Delete Confirm & Action
    var _deleteSubmitting = false;
    $('.delete-modal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var record_id = button.data('record-id');
        var modal = $(this);
        $('#delete_record').attr('action', main_url + 'crm-leads/delete-lead');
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


    // 7. Client-side CSV/Excel Sample Template Generator
    $('#download_sample_excel').click(function() {
        window.location.href = main_url + 'crm-leads/download-template';
        toastr.info("Menyiapkan unduhan template Excel...");
    });

    // Update custom file label when a file is selected
    $('#file_excel').on('change', function() {
        var fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass("selected").html(fileName ? fileName : "Pilih berkas...");
    });

    // 8. Instant status badge update when clicking WA Chat button + auto-reload on tab focus
    var _waChatClicked = false;
    $(document).on('click', 'a[href*="send-wa"]', function() {
        _waChatClicked = true;
        var row = $(this).closest('tr');
        if (row.length) {
            row.find('.badge-light-primary, .badge-light-warning, .badge-light-secondary, .badge-light-dark').each(function() {
                var txt = $.trim($(this).text());
                if (txt === 'Lead Baru' || txt === 'Follow Up' || txt === 'Menunggu Balasan') {
                    $(this).removeClass('badge-light-primary badge-light-warning badge-light-secondary badge-light-dark')
                           .addClass('badge-light-info')
                           .text('Sudah WhatsApp');
                }
            });
        }
    });

    $(window).off('focus.crmLeadsWa').on('focus.crmLeadsWa', function() {
        if (_waChatClicked) {
            _waChatClicked = false;
            setTimeout(function() {
                if (typeof window.xin_table !== 'undefined' && window.xin_table.api) {
                    window.xin_table.api().ajax.reload(null, false);
                }
            }, 300);
        }
    });
});
