$(document).ready(function() {
    // Inisialisasi variabel
    var xin_table;
    var csrfName = $('input[name="csrf_token"]').attr('name');
    var csrfHash = $('input[name="csrf_token"]').val();
    
    // Fungsi format angka dengan pemisah ribuan
    function formatNumber(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    // Inisialisasi DataTable
    function initDataTable() {
        xin_table = $('#xin_table').DataTable({
            "bDestroy": true,
            "ajax": {
                url: main_url + "finance/deposit_list",
                type: 'GET',
                data: function(d) {
                    d.category_id = $('#filter_category_id').val();
                },
                dataSrc: 'data'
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
            "columns": [
                { data: '0' },
                { data: '1' },
                { data: '2' },
                { data: '3' },
                { data: '4' },
                { data: '5' }
            ],
            "fnDrawCallback": function(settings) {
                $('[data-toggle="tooltip"]').tooltip();
            }
        });
    }

    // Inisialisasi pertama kali
    initDataTable();

    // Handle form submit deposit
    $('#xin-form').submit(function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.append(csrfName, csrfHash);
        fd.append("type", "add_record");
        
        $.ajax({
            url: $(this).attr('action'),
            type: "POST",
            data: fd,
            contentType: false,
            processData: false,
            success: function(response) {
                if(response.error) {
                    toastr.error(response.error);
                } else {
                    toastr.success(response.result);
                    xin_table.ajax.reload();
                    $('#xin-form')[0].reset();
                    $('.add-form').collapse('hide');
                }
                csrfHash = response.csrf_hash;
                $('input[name="csrf_token"]').val(csrfHash);
            },
            error: function() {
                toastr.error("Terjadi kesalahan saat menyimpan data");
            }
        });
    });

    /* Delete data */
    $(document).off("click", ".delete").on("click", ".delete", function() {
        $('input[name=_token]').val($(this).data('record-id'));
        $('#delete_record').attr('action', main_url + 'finance/delete_transaction');
    });
    
    // Dan untuk form submit handler:
    $("#delete_record").off("submit").submit(function(e){
        /*Form Submit*/
        e.preventDefault();
        var obj = $(this), action = obj.attr('name');
        $.ajax({
            type: "POST",
            url: e.target.action,
            data: obj.serialize() + "&is_ajax=2&type=delete_record&form=" + action,
            cache: false,
            success: function (JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);
                    Ladda.stopAll();
                } else {
                    $('.delete-modal').modal('toggle');
                    xin_table.ajax.reload(function(){ 
                        toastr.success(JSON.result);
                    }, true);		
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);	
                    Ladda.stopAll();				
                }
            }
        });
    });

    // edit
    $('.edit-modal-data').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        
        $.ajax({
            url: main_url + "finance/read_transactions",
            type: "GET",
            data: {
                jd: 1,
                data: 'deposit',
                field_id: field_id
            },
            success: function(response) {
                if(response) {
                    $("#ajax_modal").html(response);
                }
            }
        });
    });

    // Fungsi view dari kode sebelumnya
    $('.view-modal-data').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var field_id = button.data('field_id');
        
        $.ajax({
            url: main_url + "finance/read_transactions",
            type: "GET",
            data: {
                jd: 1,
                type: 'view_award',
                field_id: field_id
            },
            success: function(response) {
                if(response) {
                    $("#ajax_view_modal").html(response);
                }
            }
        });
    });

    // Handle filter category change
    $('#filter_category_id').on('change', function() {
        xin_table.ajax.reload();
    });

    // Handle reset filter button click
    $('#btn-reset-filter').on('click', function() {
        $('#filter_category_id').val('').trigger('change');
    });
});