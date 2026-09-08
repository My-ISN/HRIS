$(document).ready(function() {
    var xin_table = $('#xin_table').dataTable({
        "bDestroy": true,
        "ajax": {
            url : main_url + "finance/transaction_list",
            type : 'GET',
            cache: false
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
        }
    });

    /* Delete data */
    $("#delete_record").submit(function(e){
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
                    xin_table.api().ajax.reload(function(){ 
                        toastr.success(JSON.result);
                    }, true);		
                    $('input[name="csrf_token"]').val(JSON.csrf_hash);	
                    Ladda.stopAll();				
                }
            }
        });
    });
    
    $(document).on("click", ".delete", function() {
        $('input[name=_token]').val($(this).data('record-id'));
        $('#delete_record').attr('action', main_url + 'finance/delete_transaction');
    });
});
