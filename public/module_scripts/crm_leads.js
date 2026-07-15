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
        var headers = ["Nama Client", "Nama Perusahaan", "Kategori", "Alamat", "Kota", "Nomor HP", "Email", "Website", "Catatan"];
        var rows = [
            ["Budi Santoso", "Event Organizer Megah", "Event Organizer (EO)", "Jl. Melati No. 45", "Surabaya", "081234567890", "budi@eomegah.com", "www.eomegah.com", "Butuh rental 10 laptop Core i5 untuk event akhir bulan"],
            ["Siti Aminah", "SMA Negeri 1", "Sekolah", "Jl. Pendidikan No. 1", "Sidoarjo", "087766554433", "info@sman1.sch.id", "www.sman1.sch.id", "Tanya penawaran pengadaan lab komputer baru"],
            ["Hendra Wijaya", "PT Telkom Indonesia", "BUMN", "Jl. Pahlawan No. 10", "Jakarta", "082199887766", "hendra@telkom.co.id", "www.telkom.co.id", "Kebutuhan sewa tahunan 50 unit laptop i7 untuk karyawan baru"]
        ];

        // Format content as CSV
        var csvContent = "data:text/csv;charset=utf-8,";
        
        // Add header
        csvContent += headers.map(function(h) { return '"' + h.replace(/"/g, '""') + '"'; }).join(",") + "\r\n";
        
        // Add rows
        rows.forEach(function(rowArray) {
            var row = rowArray.map(function(val) { return '"' + val.replace(/"/g, '""') + '"'; }).join(",");
            csvContent += row + "\r\n";
        });

        // Trigger browser download
        var encodedUri = encodeURI(csvContent);
        var link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", "template_import_prospek.csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        toastr.info("Template CSV berhasil diunduh. Silakan isi dan simpan format ini sebelum di-import.");
    });
});
