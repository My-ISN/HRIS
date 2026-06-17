$(function() {

  // Drag & drop DINONAKTIFKAN
  // Status task berubah otomatis berdasarkan Todo List
  // Semua todo selesai = Completed, ada yang dikerjakan = In Progress, belum ada = Not Started

  // RTL
  if ($('html').attr('dir') === 'rtl') {
    $('.kanban-board-actions .dropdown-menu').removeClass('dropdown-menu-right');
  }

});

$(document).ready(function() {
  // add
  $('.edit-modal-data').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    var task_status = button.data('task_status');
    var modal = $(this);
    $.ajax({
      url : site_url+"project/get_scrumboard_task/",
      type: "GET",
      data: 'jd=1&is_ajax=1&mode=modal&data=scrum_board&task_status='+task_status,
      success: function (response) {
        if(response) {
          $("#ajax_modal").html(response);
        }
      }
    });
  });
});
