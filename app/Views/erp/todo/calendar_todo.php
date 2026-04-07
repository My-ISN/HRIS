<!-- Tab Navigasi untuk Todo List dan Todo Calendar -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item <?= (current_url() == site_url('erp/todo')) ? 'active' : '' ?>">
      <a href="<?= site_url('erp/todo'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon feather icon-list"></span>
        <?= lang('Dashboard.dashboard_to_do_list'); ?>
        <div class="text-muted small">
          <?= lang('Main.xin_set_up'); ?> <?= lang('Dashboard.dashboard_to_do_list'); ?>
        </div>
      </a>
    </li>
    <li class="nav-item clickable <?= (current_url() == site_url('erp/todo/calendar')) ? 'active' : '' ?>">
      <a href="<?= site_url('erp/todo/calendar'); ?>" class="mb-3 nav-link">
        <span class="sw-done-icon feather icon-check-circle"></span>
        <span class="sw-icon fas fa-calendar-plus"></span>
        <?= lang('Dashboard.dashboard_to_do_calendar'); ?>
        <div class="text-muted small">
          <?= lang('Dashboard.dashboard_to_do_calendar'); ?>
        </div>
      </a>
    </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<div class="card">
  <div class="card-header">
    <h5>Calendar Todo</h5>
  </div>
  <div class="card-body">
    <!-- Div tunggal untuk Calendar -->
    <div id="calendarTodo" style="min-height:600px;"></div>
  </div>
</div>
<!-- Spacer: 200px tinggi -->
<div style="height:500px;"></div>


<!-- Load CSS dan JS FullCalendar dari CDN -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>


<script>
document.addEventListener('DOMContentLoaded', function() {
  // 1) Ambil raw events yang dikirim controller
  var rawEvents = <?= json_encode($events) ?>;

  // 2) Grouping: hanya satu event per user per tanggal, kumpulkan semua deskripsi
  var grouped = {};
  rawEvents.forEach(function(e) {
    var key = e.start + '|' + e.title;
    if (!grouped[key]) {
      grouped[key] = {
        title:        e.title,        // "NamaUser (jumlah)"
        start:        e.start,        // tanggal "YYYY-MM-DD"
        color:        e.color,        // warna event
        extendedProps:{
          details:    [],             // daftar deskripsi
          owner:      e.extendedProps?.owner || e.title,
          date:       e.start
        }
      };
    }
    // tambahkan deskripsi ke array
    grouped[key].extendedProps.details.push(
      ...(e.extendedProps?.details || [ e.extendedProps?.tooltip || '' ])
    );
  });
  // konversi jadi array
  var eventsData = Object.values(grouped);

  // 3) Init FullCalendar
  var calendar = new FullCalendar.Calendar(
    document.getElementById('calendarTodo'), {
      initialView:   'dayGridMonth',
      headerToolbar: {
        left:   'prev,next today',
        center: 'title',
        right:  'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
      },
      events: eventsData,
      height: 'auto',

      // custom tooltip on hover
      eventMouseEnter: function(info) {
        var tasks = info.event.extendedProps.details || [];
        if (!tasks.length) return;
        // build HTML list
        var html = '<div><strong>' + info.event.title + '</strong><ul style="margin:4px 0 0;padding-left:1em;">';
        tasks.forEach(function(desc) {
          html += '<li style="line-height:1.2em;">' + desc + '</li>';
        });
        html += '</ul></div>';

        var tip = document.createElement('div');
        tip.className = 'fc-tooltip';
        Object.assign(tip.style, {
          position:    'absolute',
          background:  'rgba(0,0,0,0.8)',
          color:       '#fff',
          padding:     '8px',
          borderRadius:'4px',
          fontSize:    '0.85rem',
          maxWidth:    '240px',
          top:         (info.jsEvent.pageY + 10) + 'px',
          left:        (info.jsEvent.pageX + 10) + 'px',
          zIndex:      10000
        });
        tip.innerHTML = html;
        document.body.appendChild(tip);
        info.el._tooltip = tip;
      },
      eventMouseLeave: function(info) {
        if (info.el._tooltip) {
          document.body.removeChild(info.el._tooltip);
          info.el._tooltip = null;
        }
      },

      // on click, tampilkan modal dengan daftar tasks
      eventClick: function(info) {
        info.jsEvent.preventDefault();
        var tasks = info.event.extendedProps.details || [];
        var html = '<ul class="mb-0">';
        tasks.forEach(function(desc) {
          html += '<li>' + desc + '</li>';
        });
        html += '</ul>';

        var modalEl = document.getElementById('todoModal');
        modalEl.querySelector('.modal-body').innerHTML = html;
        new bootstrap.Modal(modalEl).show();
      }
  });

  calendar.render();
});
</script>

<style>
.fc-tooltip {
  pointer-events: none; /* Agar tooltip tidak mengganggu mouse event */
}
</style>
