<?php
$session = \Config\Services::session();
?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable"> 
        <a href="<?= site_url('erp/rentals-list'); ?>" class="mb-3 nav-link"> 
            <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-layers"></span>
            List Rentals
        </a> 
    </li>
    <li class="nav-item active"> 
        <a href="<?= site_url('erp/rentals/calendar'); ?>" class="mb-3 nav-link"> 
            <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
            Rent Calendar
        </a> 
    </li>
    <li class="nav-item clickable"> 
        <a href="<?= site_url('erp/rental-kanban'); ?>" class="mb-3 nav-link"> 
            <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-tasks"></span>
            Kanban Board
        </a> 
    </li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<div class="card">
  <div class="card-body">
    <div class="row">
      <div class="col-xl-2 col-md-12">
        <div id="external-events" class="external-events">
          <h4>Status Rental</h4>
          <div class="fc-event" style="background-color:#f4c22b;border-color:#f4c22b;color:#fff; cursor:default;">
            Pending
          </div>
          <div class="fc-event" style="background-color:#3ebfea;border-color:#3ebfea;color:#fff; cursor:default;">
            Confirmed
          </div>
          <div class="fc-event" style="background-color:#1de9b6;border-color:#1de9b6;color:#fff; cursor:default;">
            Completed
          </div>
          <div class="fc-event" style="background-color:#f44236;border-color:#f44236;color:#fff; cursor:default;">
            Cancelled
          </div>
        </div>
      </div>
      <div class="col-xl-10 col-md-12">
        <div id='rental_calendar'></div>
      </div>
    </div>
  </div>
</div>

<link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('rental_calendar');
    
    // Convert PHP Data to Javascript Events
    var eventsData = [
        <?php foreach($rentals as $r): 
            // Matching colors from legend
            $statusColor = '#f4c22b'; 
            if($r['status'] == 'confirmed') $statusColor = '#3ebfea'; 
            if($r['status'] == 'completed') $statusColor = '#1de9b6'; 
            if($r['status'] == 'cancelled') $statusColor = '#f44236'; 
            
            $title = ($r['jenis_sewa'] == 'pribadi') ? $r['nama_pribadi'] : $r['nama_perusahaan'];
            
            // Fix: Fullcalendar end dates are exclusive, so we must add 1 day to the Due Date for it to display correctly!
            $endDate = date('Y-m-d', strtotime($r['invoice_due_date'] . ' +1 day'));
        ?>
        {
            title: '<?= esc($title) ?> (<?= esc($r['total_laptop']) ?> Unit)',
            start: '<?= esc($r['invoice_date']) ?>',
            end: '<?= esc($endDate) ?>',
            color: '<?= $statusColor ?>',
            url: '<?= site_url("erp/rentals/detail/".$r['rental_id']) ?>'
        },
        <?php endforeach; ?>
    ];

    var calendar = new FullCalendar.Calendar(calendarEl, {
      initialView: 'dayGridMonth',
      headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'dayGridMonth,timeGridWeek'
      },
      events: eventsData,
      eventClick: function(info) {
        if(info.event.url) {
            window.open(info.event.url, "_self"); // Opens the detail page!
            info.jsEvent.preventDefault(); // Prevents default link behavior
        }
      }
    });
    calendar.render();
  });
</script>