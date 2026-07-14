$(document).ready(function() {
    // Initialize DataTable
    var xin_offers_table = $('#xin_offers_table').dataTable({
        "bDestroy": true,
        "ajax": {
            url : main_url + "offers/list",
            type : 'GET',
            data: function(d) {
                d.status = $('#filter_status').val();
                d.client_id = $('#filter_client').val();
            },
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            },
            error: function(xhr) {
                if (xhr.status === 401) {
                    window.location.href = main_url.replace('/erp/', '/erp/login');
                }
            }
        },
        "columns": [
            { "data": "offer_number" },
            { "data": "client" },
            { "data": "date" },
            { "data": "due_date" },
            { "data": "grand_total" },
            { "data": "status" },
            { "data": "action", "className": "text-center" }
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
            },
        },
        "fnDrawCallback": function(settings){
            $('[data-toggle="tooltip"]').tooltip();          
        }
    });

    // Trigger DataTable redraw when filters change
    $('.select-filter').on('change', function() {
        xin_offers_table.api().ajax.reload();
    });

    // Reset filters
    $('#reset_filters').on('click', function() {
        $('#filter_status').val('');
        $('#filter_client').val('');
        // If select2 is used, trigger change to update UI
        $('#filter_status').trigger('change');
        $('#filter_client').trigger('change');
        xin_offers_table.api().ajax.reload();
    });
});
