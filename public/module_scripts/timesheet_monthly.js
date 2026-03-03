$(document).ready(function () {
  var xin_table = $("#xin_table").DataTable({
    bDestroy: true,
    ajax: {
      url: main_url + "timesheet/monthly_attendance_list",
      type: "GET",
      data: function (d) {
        d.staff_id = $("#staff_id").val();
        d.month_year = $("#month_year").val();
      },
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
    fnDrawCallback: function (settings) {
      $('[data-toggle="tooltip"]').tooltip();
    },
  });

  $('[data-plugin="select_hrm"]').select2($(this).attr("data-options"));
  $('[data-plugin="select_hrm"]').select2({ width: "100%" });

  // Handle form submit
  $("#monthly_attendance_form").on("submit", function (e) {
    e.preventDefault();
    xin_table.ajax.reload(function () {
      if (typeof Ladda !== "undefined") {
        Ladda.stopAll();
      }
    });
  });

  // Also remove loading on datatable xhr event just in case
  xin_table.on("xhr.dt", function (e, settings, json, xhr) {
    if (typeof Ladda !== "undefined") {
      Ladda.stopAll();
    }
  });
});
