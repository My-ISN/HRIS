$(document).ready(function () {
  var xin_table = $("#xin_table").dataTable({
    bDestroy: true,
    ajax: {
      url: main_url + "rentplan/rent_plan_list",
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
  $(document)
    .off("submit", "#xin-form")
    .on("submit", "#xin-form", function (e) {
      e.preventDefault();
      /* Check jaminan count */
      var jaminan = $(this).find('select[name="jaminan[]"]').val() || [];
      if (jaminan.length !== 3) {
        toastr.error("Anda harus memilih tepat 3 jaminan.");
        Ladda.stopAll();
        return false;
      }

      var fd = new FormData(this);
      var obj = $(this),
        action = obj.attr("name");
      fd.append("is_ajax", 1);
      fd.append("type", "add_record");
      fd.append("form", action);

      $.ajax({
        url: e.target.action,
        type: "POST",
        data: fd,
        contentType: false,
        cache: false,
        processData: false,
        success: function (res) {
          if (res.error != "") {
            toastr.error(res.error);
            $('input[name="csrf_token"]').val(res.csrf_hash);
            Ladda.stopAll();
          } else {
            xin_table.api().ajax.reload(function () {
              toastr.success(res.result);
            }, true);
            $('input[name="csrf_token"]').val(res.csrf_hash);
            $("#xin-form")[0].reset();
            $(".add-form").removeClass("show");
            Ladda.stopAll();
          }
        },
        error: function (xhr) {
          var raw = xhr.responseText || xhr.statusText || "Unknown error";
          var stripped = raw
            .replace(/<[^>]*>/g, " ")
            .replace(/\s+/g, " ")
            .trim();
          var msg =
            "Server Error (" + xhr.status + "): " + stripped.substring(0, 500);
          toastr.error(msg);
          console.error("Full server response:", xhr.responseText);
          Ladda.stopAll();
        },
      });
    });

  /* Delete data */
  $(document).on("submit", "#delete_record", function (e) {
    e.preventDefault();
    var obj = $(this),
      action = obj.attr("name");
    $.ajax({
      type: "POST",
      url: e.target.action,
      data: obj.serialize() + "&is_ajax=2&type=delete_record&form=" + action,
      cache: false,
      success: function (res) {
        if (res.error != "") {
          toastr.error(res.error);
          $('input[name="csrf_token"]').val(res.csrf_hash);
          Ladda.stopAll();
        } else {
          $(".delete-modal").modal("toggle");
          xin_table.api().ajax.reload(function () {
            toastr.success(res.result);
          }, true);
          $('input[name="csrf_token"]').val(res.csrf_hash);
          Ladda.stopAll();
        }
      },
      error: function (xhr) {
        var raw = xhr.responseText || xhr.statusText || "Unknown error";
        var stripped = raw
          .replace(/<[^>]*>/g, " ")
          .replace(/\s+/g, " ")
          .trim();
        var msg =
          "Server Error (" + xhr.status + "): " + stripped.substring(0, 500);
        console.error("Delete Error:", xhr.responseText);
        toastr.error(msg);
        Ladda.stopAll();
      },
    });
  });
});

$(document).on("click", ".delete", function () {
  $("input[name=_token]").val($(this).data("record-id"));
  $("#delete_record").attr("action", main_url + "rentplan/delete_rent_plan");
});

/* ============================================
   Cascading Location Dropdowns (Emsifa API)
   ============================================ */
(function () {
  const API_BASE = "https://www.emsifa.com/api-wilayah-indonesia/api";

  function populateSelect(selectEl, data, currentVal) {
    const $sel = $(selectEl);
    $sel.find("option:not(:first)").remove();
    $.each(data, function (i, item) {
      const selected =
        currentVal && item.name.toUpperCase() === currentVal.toUpperCase()
          ? " selected"
          : "";
      $sel.append(
        `<option value="${item.name}" data-id="${item.id}"${selected}>${item.name}</option>`,
      );
    });
    $sel.prop("disabled", false);
  }

  function resetSelects(selects) {
    $.each(selects, function (i, sel) {
      $(sel).find("option:not(:first)").remove();
      $(sel).prop("disabled", true).val("");
    });
  }

  function getSelectedId($sel) {
    return $sel.find("option:selected").data("id");
  }

  function setupCascade(prefix) {
    const $prov = $(`#${prefix}_provinsi`);
    const $kab = $(`#${prefix}_kabupaten`);
    const $kec = $(`#${prefix}_kecamatan`);
    const $desa = $(`#${prefix}_desa`);

    if ($prov.length === 0) return;

    // Local state for initial load
    let pre = {
      provinsi: $prov.attr("data-current") || "",
      kabupaten: $kab.attr("data-current") || "",
      kecamatan: $kec.attr("data-current") || "",
      desa: $desa.attr("data-current") || "",
    };

    // 1. Load Provinces
    fetch(`${API_BASE}/provinces.json`)
      .then((res) => res.json())
      .then((data) => {
        populateSelect($prov, data, pre.provinsi);
        if (pre.provinsi) {
          $prov.trigger("change");
        }
      })
      .catch((err) => console.error("Error loading provinces:", err));

    // 2. Province Change
    $prov.on("change", function () {
      resetSelects([$kab, $kec, $desa]);
      const provId = getSelectedId($prov);
      const targetKab = pre.kabupaten || "";

      // Clear preselection for this level after usage
      pre.provinsi = "";

      if (provId) {
        fetch(`${API_BASE}/regencies/${provId}.json`)
          .then((res) => res.json())
          .then((data) => {
            populateSelect($kab, data, targetKab);
            if (targetKab) $kab.trigger("change");
          });
      }
    });

    // 3. Regency Change
    $kab.on("change", function () {
      resetSelects([$kec, $desa]);
      const kabId = getSelectedId($kab);
      const targetKec = pre.kecamatan || "";

      pre.kabupaten = "";

      if (kabId) {
        fetch(`${API_BASE}/districts/${kabId}.json`)
          .then((res) => res.json())
          .then((data) => {
            populateSelect($kec, data, targetKec);
            if (targetKec) $kec.trigger("change");
          });
      }
    });

    // 4. District Change
    $kec.on("change", function () {
      resetSelects([$desa]);
      const kecId = getSelectedId($kec);
      const targetDesa = pre.desa || "";

      pre.kecamatan = "";

      if (kecId) {
        fetch(`${API_BASE}/villages/${kecId}.json`)
          .then((res) => res.json())
          .then((data) => {
            populateSelect($desa, data, targetDesa);
            pre.desa = "";
          });
      }
    });
  }

  $(document).ready(function () {
    setupCascade("add");
    setupCascade("edit");
  });
})();
