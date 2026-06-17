$(document).ready(function () {
  // On page load > documents
  var xin_table_document = $("#xin_table_document").dataTable({
    bDestroy: true,
    ajax: {
      url: main_url + "documents/system_documents_list/did/" + $("#depval").val(),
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
    fnDrawCallback: function (settings) {
      $('[data-toggle="tooltip"]').tooltip();
    },
  });

  /* Add data */
  $("#system_document").submit(function (e) {
    var fd = new FormData(this);
    var obj = $(this), action = obj.attr("name");
    fd.append("is_ajax", 1);
    fd.append("type", "add_record");
    fd.append("form", action);
    var dep_id = $("#depval").val();
    e.preventDefault();
    $.ajax({
      url: e.target.action,
      type: "POST",
      data: fd,
      contentType: false,
      cache: false,
      processData: false,
      success: function (JSON) {
        if (JSON.error != "") {
          toastr.error(JSON.error);
          $('input[name="csrf_token"]').val(JSON.csrf_hash);
          Ladda.stopAll();
        } else {
          var xin_table_document2 = $("#xin_table_document").dataTable({
            bDestroy: true,
            ajax: {
              url: main_url + "documents/system_documents_list/did/" + dep_id,
              type: "GET",
            },
            fnDrawCallback: function (settings) {
              $('[data-toggle="tooltip"]').tooltip();
            },
          });
          xin_table_document2.api().ajax.reload(function () {
            toastr.success(JSON.result);
          }, true);
          $('input[name="csrf_token"]').val(JSON.csrf_hash);
          $("#system_document")[0].reset();
          $(".add-form").removeClass("show");
          Ladda.stopAll();
        }
      },
      error: function () {
        toastr.error(JSON.error);
        $('input[name="csrf_token"]').val(JSON.csrf_hash);
        Ladda.stopAll();
      },
    });
  });

  // get department files
  $(".department-file").click(function () {
    var dep_id = $(this).data("department-id");
    var xin_table_documents = $("#xin_table_document").dataTable({
      bDestroy: true,
      ajax: {
        url: main_url + "documents/system_documents_list/did/" + dep_id,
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
      fnDrawCallback: function (settings) {
        $('[data-toggle="tooltip"]').tooltip();
      },
    });
  });

  /* Delete data */
  $("#delete_record").submit(function (e) {
    e.preventDefault();
    var obj = $(this), action = obj.attr("name");
    $.ajax({
      type: "POST",
      url: e.target.action,
      data: obj.serialize() + "&is_ajax=2&type=delete_record&form=" + action,
      cache: false,
      success: function (JSON) {
        if (JSON.error != "") {
          toastr.error(JSON.error);
          $('input[name="csrf_token"]').val(JSON.csrf_hash);
          Ladda.stopAll();
        } else {
          $(".delete-modal").modal("toggle");
          xin_table_document.api().ajax.reload(function () {
            toastr.success(JSON.result);
          }, true);
          $('input[name="csrf_token"]').val(JSON.csrf_hash);
          Ladda.stopAll();
        }
      },
    });
  });

  // view
  $(".view-modal-data").on("show.bs.modal", function (event) {
    var button = $(event.relatedTarget);
    var field_id = button.data("field_id");
    var modal = $(this);
    $.ajax({
      url: main_url + "documents/read_document",
      type: "GET",
      data: "jd=1&data=document&field_id=" + field_id,
      success: function (response) {
        if (response) {
          $("#ajax_view_modal").html(response);
        }
      },
    });
  });

  // Handler untuk view-doc-btn
  $(document).on("click", ".view-doc-btn", function () {
    const docUrl = $(this).data("docurl");
    const docName = $(this).data("docname");
    const department = $(this).data("department");
    const description = $(this).data("description");
    const hasFile = $(this).data("hasfile");

    $("#doc-department").text(department || "-");
    $("#doc-name").text(docName || "-");
    $("#viewModalLabel").text("Dokumen: " + docName);

    // Decode HTML entities (bisa triple-encoded dari DB)
    function decodeHTMLEntities(str) {
      var el = document.createElement("div");
      var decoded = str;
      for (var i = 0; i < 3; i++) {
        el.innerHTML = decoded;
        var next = el.textContent || el.innerText || "";
        if (next === decoded) break;
        decoded = next;
      }
      return decoded;
    }

    // Render description sebagai HTML
    var decodedDesc = decodeHTMLEntities(description || "");
    $("#doc-description").html(decodedDesc).css({
      "max-height": "400px",
      "overflow-y": "auto",
      "padding": "12px",
      "border": "1px solid #e9ecef",
      "border-radius": "6px",
      "background": "#fafafa",
      "margin-top": "10px"
    });

    // Preview file dengan loading indicator
    var contentHtml = "";
    if (hasFile === "yes" && docUrl) {
      var urlPart = docUrl.split("?")[0].split("#")[0];
      var lastDot = urlPart.lastIndexOf(".");
      var ext = lastDot !== -1 ? urlPart.substring(lastDot + 1).toLowerCase().trim() : "";

      var loadingHtml = '<div style="text-align:center;padding:30px;"><div style="border:4px solid #f3f3f3;border-top:4px solid #5e72e4;border-radius:50%;width:40px;height:40px;animation:spin 1s linear infinite;margin:0 auto;"></div><p class="mt-3 text-muted">Memuat dokumen...</p></div><style>@keyframes spin{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}</style>';

      if (["jpg","jpeg","png","gif","webp"].includes(ext)) {
        contentHtml = '<div class="loading-indicator">' + loadingHtml + '</div><img src="' + docUrl + '" style="max-width:100%;display:none;border-radius:8px;" onload="this.previousElementSibling.remove();this.style.display=\'block\'">';
      } else if (ext === "pdf") {
        contentHtml = loadingHtml + '<iframe src="' + docUrl + '" width="100%" height="500px" style="border:none;border-radius:8px;display:none;" onload="this.previousElementSibling.remove();this.style.display=\'block\';"></iframe>';
      } else if (["xls","xlsx","doc","docx"].includes(ext)) {
        var officeUrl = "https://view.officeapps.live.com/op/embed.aspx?src=" + encodeURIComponent(docUrl);
        contentHtml = loadingHtml + '<iframe src="' + officeUrl + '" width="100%" height="500px" style="border:none;border-radius:8px;display:none;" onload="this.previousElementSibling.remove();this.style.display=\'block\';"></iframe>';
      } else {
        contentHtml = '<div class="alert alert-info">File: <strong>' + urlPart.split("/").pop() + '</strong> <a href="' + docUrl + '" target="_blank" class="btn btn-sm btn-primary ml-2"><i class="fa fa-download"></i> Download</a></div>';
      }
    } else {
      contentHtml = '<div class="text-muted text-center p-4"><i class="feather icon-folder" style="font-size:32px;"></i><p class="mt-2">Dokumen belum tersedia atau belum diunggah.</p></div>';
    }

    $("#doc-view-content").html(contentHtml);
    $("#viewModal").modal("show");
  });
});

$(document).on("click", ".delete", function () {
  $("input[name=_token]").val($(this).data("record-id"));
  $("#delete_record").attr("action", main_url + "documents/delete_document");
});
