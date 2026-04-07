<?php
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\ConstantsModel;
use App\Models\EstimatesModel;
use App\Models\EstimatesitemsModel;

$SystemModel         = new SystemModel();
$RolesModel          = new RolesModel();
$UsersModel          = new UsersModel();
$ConstantsModel      = new ConstantsModel();
$EstimatesModel      = new EstimatesModel();
$EstimatesitemsModel = new EstimatesitemsModel();

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$request  = \Config\Services::request();

// Ambil data user login
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// Ambil data estimates sesuai user_type
if($user_info['user_type'] == 'staff'){
  $cancelled = $EstimatesModel
    ->where('company_id',$user_info['company_id'])
    ->where('status', 2)
    ->orderBy('estimate_id', 'ASC')
    ->findAll();
  $invoiced = $EstimatesModel
    ->where('company_id',$user_info['company_id'])
    ->where('status', 1)
    ->orderBy('estimate_id', 'ASC')
    ->findAll();
  $estimated = $EstimatesModel
    ->where('company_id',$user_info['company_id'])
    ->where('status', 0)
    ->orderBy('estimate_id', 'ASC')
    ->findAll();
} else {
  $cancelled = $EstimatesModel
    ->where('company_id',$usession['sup_user_id'])
    ->where('status', 2)
    ->orderBy('estimate_id', 'ASC')
    ->findAll();
  $invoiced = $EstimatesModel
    ->where('company_id',$usession['sup_user_id'])
    ->where('status', 1)
    ->orderBy('estimate_id', 'ASC')
    ->findAll();
  $estimated = $EstimatesModel
    ->where('company_id',$usession['sup_user_id'])
    ->where('status', 0)
    ->orderBy('estimate_id', 'ASC')
    ->findAll();
}

$xin_com_system = erp_company_settings();
$events_date    = date('Y-m');
?>
<script type="text/javascript">
$(document).ready(function(){

  $('#calendar_hr').fullCalendar({
    header: {
      left:   'prev,next today',
      center: 'title',
      right:  'month,agendaWeek,agendaDay,listWeek'
    },
    locale: '<?= $xin_com_system['calendar_locale'];?>',

    // Agar HTML (bold, warna merah) bisa tampil di judul event
    eventRender: function(event, element) {
      // element.attr('title', event.title).tooltip();
      element.attr('href', event.urllink);
      // Ganti .fc-title dengan HTML di event.title
      element.find(".fc-title").html(event.title);
    },

    dayClick: function(date, jsEvent, view) {
      date_last_clicked = $(this);
      var event_date    = date.format();
      $('#exact_date').val(event_date);
      var eventInfo     = $("#module-opt");
      var mousex        = jsEvent.pageX + 20;
      var mousey        = jsEvent.pageY + 20;
      var tipWidth      = eventInfo.width();
      var tipHeight     = eventInfo.height();

      var tipVisX = $(window).width() - (mousex + tipWidth);
      var tipVisY = $(window).height() - (mousey + tipHeight);

      if (tipVisX < 20) {
        mousex = jsEvent.pageX - tipWidth - 20;
      }
      if (tipVisY < 20) {
        mousey = jsEvent.pageY - tipHeight - 20;
      }
      eventInfo.css({ top: mousey, left: mousex });
      eventInfo.show();
    },

    defaultDate: '<?= $events_date;?>',
    eventLimit: true,
    navLinks:   true,
    selectable: true,

    events: [
      // 1) INVOICED
      <?php foreach($invoiced as $cinvoice):
        // Ambil nama depan klien
        $client_info = $UsersModel->where('user_id', $cinvoice['client_id'])->first();
        $client_name = $client_info ? $client_info['first_name'] : 'No Name';

        // Hitung total item
        $item_count = $EstimatesitemsModel
          ->where('estimate_id', $cinvoice['estimate_id'])
          ->countAllResults();

        // Buat title: "<b>Nama</b> | <b style='color:red;'>Jumlah</b>"
        $calendar_title = '<b>'.$client_name.'</b> | <b style="color:red;">'.$item_count.'</b>';
      ?>
      {
        event_id:  '<?= $cinvoice['estimate_number']?>',
        unq:       '0',
        title:     '<?= $calendar_title?>',
        start:     '<?= $cinvoice['estimate_date']?>',
        end:       '<?= $cinvoice['estimate_date']?>',
        urllink:   '<?= site_url().'erp/estimate-detail/'.uencode($cinvoice['estimate_id']);?>',
        color:     '#1de9b6 !important'
      },
      <?php endforeach;?>

      // 2) ESTIMATED
      <?php foreach($estimated as $pinvoice):
        $client_info = $UsersModel->where('user_id', $pinvoice['client_id'])->first();
        $client_name = $client_info ? $client_info['first_name'] : 'No Name';
        $item_count  = $EstimatesitemsModel
          ->where('estimate_id', $pinvoice['estimate_id'])
          ->countAllResults();

        $calendar_title = '<b>'.$client_name.'</b> | <b style="color:red;">'.$item_count.'</b>';
      ?>
      {
        event_id:  '<?= $pinvoice['estimate_number']?>',
        unq:       '0',
        title:     '<?= $calendar_title?>',
        start:     '<?= $pinvoice['estimate_date']?>',
        end:       '<?= $pinvoice['estimate_date']?>',
        urllink:   '<?= site_url().'erp/estimate-detail/'.uencode($pinvoice['estimate_id']);?>',
        color:     '#f4c22b !important'
      },
      <?php endforeach;?>

      // 3) CANCELLED
      <?php foreach($cancelled as $cinvoice):
        $client_info = $UsersModel->where('user_id', $cinvoice['client_id'])->first();
        $client_name = $client_info ? $client_info['first_name'] : 'No Name';
        $item_count  = $EstimatesitemsModel
          ->where('estimate_id', $cinvoice['estimate_id'])
          ->countAllResults();

        $calendar_title = '<b>'.$client_name.'</b> | <b style="color:red;">'.$item_count.'</b>';
      ?>
      {
        event_id:  '<?= $cinvoice['estimate_number']?>',
        unq:       '0',
        title:     '<?= $calendar_title?>',
        start:     '<?= $cinvoice['estimate_date']?>',
        end:       '<?= $cinvoice['estimate_date']?>',
        urllink:   '<?= site_url().'erp/estimate-detail/'.uencode($cinvoice['estimate_id']);?>',
        color:     '#f9cdcd !important'
      },
      <?php endforeach;?>
    ]
  });

  // Inisialisasi external events (opsional)
  $('#external-events .fc-event').each(function() {
    $(this).css({
      'backgroundColor': $(this).data('color'),
      'borderColor':     $(this).data('color')
    });
    $(this).data('event', {
      title: $.trim($(this).text()),
      color: $(this).data('color'),
      stick: true
    });
  });

});
</script>
