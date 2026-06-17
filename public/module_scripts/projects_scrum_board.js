$(function() {

  // Drag & drop DINONAKTIFKAN
  // Status task berubah otomatis berdasarkan Todo List

  // RTL
  if ($('html').attr('dir') === 'rtl') {
    $('.kanban-board-actions .dropdown-menu').removeClass('dropdown-menu-right');
  }

});

$(document).ready(function() {
  // add
  $('.edit-modal-data').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    var project_status = button.data('project_status');
    var modal = $(this);
    $.ajax({
      url : site_url+"project/get_scrumboard_project/",
      type: "GET",
      data: 'jd=1&is_ajax=1&mode=modal&data=scrum_board&project_status='+project_status,
      success: function (response) {
        if(response) {
          $("#ajax_modal").html(response);
        }
      }
    });
  });
});
