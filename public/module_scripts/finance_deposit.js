$(document).ready(function() {
    // Inisialisasi variabel
    var xin_table;
    var currentTotalZakat = 0;
    var csrfName = $('input[name="csrf_token"]').attr('name');
    var csrfHash = $('input[name="csrf_token"]').val();
    
    // Fungsi format angka dengan pemisah ribuan
    function formatNumber(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    // Fungsi update total zakat dari server
    function updateTotalZakat(callback) {
        $.ajax({
            url: main_url + "finance/get_total_zakat",
            type: "GET",
            dataType: "json",
            success: function(response) {
                if (response.total_zakat !== undefined) {
                    currentTotalZakat = parseFloat(response.total_zakat);
                    let zakatFormatted = formatNumber(currentTotalZakat);
                    $("#total-zakat-display").html(xin_system.default_currency + " " + zakatFormatted);
                }
                if (callback) callback();
            },
            error: function() {
                toastr.error("Gagal memuat total zakat");
            }
        });
    }

    // Inisialisasi DataTable
    function initDataTable() {
        xin_table = $('#xin_table').DataTable({
            "bDestroy": true,
            "ajax": {
                url: main_url + "finance/deposit_list",
                type: 'GET',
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
                updateTotalZakat(); // Update zakat setiap kali tabel di-reload
            }
        });
    }

    // Inisialisasi pertama kali
    initDataTable();
    updateTotalZakat();

    // Event Handler untuk tombol reset
    $(document).on('click', '#reset-zakat-btn', function(e) {
        e.preventDefault();
        updateTotalZakat(function() {
            $('#reset_amount_input').val(formatNumber(currentTotalZakat));
            $('#resetZakatModal').modal('show');
        });
    });

    // Format input reset amount
    $(document).on('input', '#reset_amount_input', function() {
        let value = $(this).val().replace(/\./g, '');
        if(value === '') value = '0';
        $(this).val(formatNumber(value));
    });

    // Submit reset zakat
    $(document).on('click', '#submit-reset-zakat', function(e) {
        e.preventDefault();
        let rawValue = $('#reset_amount_input').val().replace(/\./g, '');
        let deduction = parseFloat(rawValue);

        // Validasi input
        if(isNaN(deduction) || deduction <= 0) {
            toastr.error("Masukkan jumlah yang valid");
            return;
        }

        if(deduction > currentTotalZakat) {
            toastr.error("Jumlah reset melebihi total zakat");
            return;
        }

        // Kirim permintaan reset
        $.ajax({
            url: main_url + "finance/reset_zakat",
            type: "POST",
            dataType: "json",
            data: {
                [csrfName]: csrfHash,
                reset_amount: deduction
            },
            success: function(response) {
                if(response.success) {
                    toastr.success(response.message);
                    $('#resetZakatModal').modal('hide');
                    updateTotalZakat();
                    xin_table.ajax.reload();
                    $('input[name="csrf_token"]').val(response.csrf_hash);
                } else {
                    toastr.error(response.message);
                }
            },
            error: function() {
                toastr.error("Terjadi kesalahan saat memproses reset");
            }
        });
    });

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
});