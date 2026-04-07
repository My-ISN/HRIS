$(document).ready(function () {
  // Inisialisasi DataTable
  var xin_table = $("#xin_table").DataTable({
    bDestroy: true,
    ajax: {
      url: main_url + "rentalagreement/agreement_list", // sesuaikan route
      type: "GET",
    },
    language: {
      lengthMenu: dt_lengthMenu,
      zeroRecords: dt_zeroRecords,
      info: dt_info,
      infoEmpty: dt_infoEmpty,
      infoFiltered: dt_infoFiltered,
      search: dt_search,
      paginate: {
        first: dt_first,
        previous: dt_previous,
        next: dt_next,
        last: dt_last,
      },
    },
    fnDrawCallback: function () {
      $('[data-toggle="tooltip"]').tooltip();
    },
  });

  // Delete data
  $("#delete_record").submit(function (e) {
    e.preventDefault();
    var form = $(this);
    var actionUrl = form.attr("action");

    $.ajax({
      type: "POST",
      url: actionUrl,
      data:
        form.serialize() +
        "&is_ajax=2&type=delete_record&form=" +
        form.attr("name"),
      cache: false,
      success: function (response) {
        if (response.error && response.error !== "") {
          toastr.error(response.error);
          $('input[name="csrf_token"]').val(response.csrf_hash);
          Ladda.stopAll();
        } else {
          $(".delete-modal").modal("hide");
          xin_table.ajax.reload(null, false); // reload tanpa reset pagination
          toastr.success(response.result);
          $('input[name="csrf_token"]').val(response.csrf_hash);
          Ladda.stopAll();
        }
      },
      error: function () {
        toastr.error("Terjadi kesalahan server");
        Ladda.stopAll();
      },
    });
  });

  // Set action URL dan token saat tombol delete diklik
  $(document).on("click", ".delete", function () {
    var recordId = $(this).data("record-id");
    $("input[name=_token]").val(recordId);
    // Pastikan URL ini sesuai controller method delete
    $("#delete_record").attr(
      "action",
      main_url + "rentalagreement/delete_agreement"
    );
  });

  // Load data ke modal edit
  $(".edit-modal-data").on("show.bs.modal", function (event) {
    var button = $(event.relatedTarget);
    var field_id = button.data("field_id");
    var modal = $(this);
    $.ajax({
      url: main_url + "rentalagreement/read_agreement",
      type: "GET",
      data: {
        jd: 1,
        data: "policy",
        field_id: field_id,
      },
      success: function (response) {
        $("#ajax_modal").html(response);
      },
      error: function () {
        toastr.error("Gagal load data edit");
      },
    });
  });

  // Submit add agreement form
  $("#xin-form").submit(function (e) {
    e.preventDefault();
    var formData = new FormData(this);
    formData.append("is_ajax", 1);
    formData.append("type", "add_record");
    formData.append("form", $(this).attr("name"));

    $.ajax({
      url: $(this).attr("action"),
      type: "POST",
      data: formData,
      contentType: false,
      processData: false,
      cache: false,
      success: function (response) {
        if (response.error && response.error !== "") {
          toastr.error(response.error);
          $('input[name="csrf_token"]').val(response.csrf_hash);
          Ladda.stopAll();
        } else {
          xin_table.ajax.reload(null, false);
          toastr.success(response.result);
          $('input[name="csrf_token"]').val(response.csrf_hash);
          $("#xin-form")[0].reset();
          $(".add-form").removeClass("show");
          Ladda.stopAll();
        }
      },
      error: function () {
        toastr.error("Terjadi kesalahan server saat submit form");
        Ladda.stopAll();
      },
    });
  });
});
