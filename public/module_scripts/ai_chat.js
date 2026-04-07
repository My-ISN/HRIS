$(document).ready(function () {
  // -- Init DataTable untuk Knowledge Base (Standard ERP Style) --
  if ($("#xin_table").length > 0) {
    var xin_table = $("#xin_table").dataTable({
      bDestroy: true,
      language: {
        lengthMenu:
          typeof dt_lengthMenu !== "undefined"
            ? dt_lengthMenu
            : "_MENU_ entries",
        zeroRecords:
          typeof dt_zeroRecords !== "undefined"
            ? dt_zeroRecords
            : "No matching records found",
        info:
          typeof dt_info !== "undefined"
            ? dt_info
            : "Showing _START_ to _END_ of _TOTAL_ entries",
        infoEmpty:
          typeof dt_infoEmpty !== "undefined"
            ? dt_infoEmpty
            : "Showing 0 to 0 of 0 entries",
        infoFiltered:
          typeof dt_infoFiltered !== "undefined"
            ? dt_infoFiltered
            : "(filtered from _MAX_ total entries)",
        search: typeof dt_search !== "undefined" ? dt_search : "Search:",
        paginate: {
          first: typeof dt_first !== "undefined" ? dt_first : "First",
          previous:
            typeof dt_previous !== "undefined" ? dt_previous : "Previous",
          next: typeof dt_next !== "undefined" ? dt_next : "Next",
          last: typeof dt_last !== "undefined" ? dt_last : "Last",
        },
      },
      fnDrawCallback: function (settings) {
        $('[data-toggle="tooltip"]').tooltip();
      },
    });
  }

  // -- Update Breadcrumb & Active Tab saat Pindah Tab --
  $('a[data-toggle="tab"]').on("shown.bs.tab", function (e) {
    let tabText = $(e.target)
      .contents()
      .filter(function () {
        return this.nodeType === 3; // text nodes
      })
      .text()
      .trim();

    if (!tabText) {
      const href = $(e.target).attr("href");
      if (href === "#tab-chat") tabText = "Chat AI";
      if (href === "#tab-teach") tabText = "Ngajarin AI";
      if (href === "#tab-knowledge") tabText = "Knowledge Base";
    }

    let breadcrumbItem = $(
      ".page-header .breadcrumb li.breadcrumb-item:last-child",
    );
    if (breadcrumbItem.length > 0) {
      breadcrumbItem.text(tabText);
    }

    // update state tab AdminLTE styles
    $("#smartwizard-2 li.nav-item").removeClass("active");
    $(e.target).closest("li.nav-item").addClass("active");
  });
});
