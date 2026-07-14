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
                    // Reset form & collapse
                    obj[0].reset();
                    $('#add_form').collapse('hide');
                    // Reload table
                    window.xin_table.api().ajax.reload();
                }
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
    $('.delete-modal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var record_id = button.data('record-id');
        var modal = $(this);
        $('#delete_record').attr('action', main_url + 'crm-leads/delete-lead');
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
