<style>
    .item-number, .col-md-1.d-flex {
        display: none !important;
    }
    .xin-item-row.timer-running {
        background: #f0fdf4;
        border-radius: 10px;
        border: 1.5px solid #86efac;
        transition: background .3s;
    }
    .xin-item-row.timer-running .item-timer-display {
        color: #16a34a;
        animation: timerPulse 1s ease-in-out infinite;
    }
    @keyframes timerPulse {
        0%,100% { opacity:1; }
        50%      { opacity:.55; }
    }
</style>

<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\EstimatesModel;
use App\Models\EstimatesitemsModel;

$SystemModel          = new SystemModel();
$UsersModel           = new UsersModel();
$EstimatesModel       = new EstimatesModel();
$EstimatesitemsModel  = new EstimatesitemsModel();

$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$request    = \Config\Services::request();

$segment_id  = $request->uri->getSegment(3);
$estimate_id = udecode($segment_id);

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

if($user_info['user_type'] == 'staff'){
    $get_invoice = $EstimatesModel->where('company_id', $user_info['company_id'])->where('estimate_id', $estimate_id)->first();
} else {
    $get_invoice = $EstimatesModel->where('company_id', $usession['sup_user_id'])->where('estimate_id', $estimate_id)->first();
}

$invoice_items   = $EstimatesitemsModel->where('estimate_id', $estimate_id)->findAll();
$estimate_number = $get_invoice['estimate_number'] ?? '';
$estimate_date   = $get_invoice['estimate_date']   ?? '';

// ── Timelog summary (hari ini & bulan ini) ────────────────────────────────
$ProjecttimelogsModel = new \App\Models\ProjecttimelogsModel();
$employee_id = $usession['sup_user_id'];
$today       = date('Y-m-d');
$month_start = date('Y-m-01');
$month_end   = date('Y-m-t');

$hours_today = $ProjecttimelogsModel
    ->selectSum('total_hours')
    ->where('employee_id', $employee_id)
    ->where('start_date', $today)
    ->first()['total_hours'] ?? 0;

$hours_month = $ProjecttimelogsModel
    ->selectSum('total_hours')
    ->where('employee_id', $employee_id)
    ->where('start_date >=', $month_start)
    ->where('start_date <=', $month_end)
    ->first()['total_hours'] ?? 0;

// Convert decimal hours → H jam M menit
function formatHours($decimal) {
    $h = floor($decimal);
    $m = round(($decimal - $h) * 60);
    if ($h > 0 && $m > 0) return "{$h}j {$m}m";
    if ($h > 0) return "{$h} jam";
    return "{$m} menit";
}
$today_label = formatHours((float)$hours_today);
$month_label = formatHours((float)$hours_month);
?>

<div class="row">
  <div class="col-md-12">

    <!-- ── Summary Jam Produktif ──────────────────────────────────────── -->
    <div class="row mb-3">
      <div class="col-md-3 col-sm-6 mb-2">
        <div class="card" style="border-left:4px solid #6366f1;border-radius:10px">
          <div class="card-body py-3 px-3">
            <div style="font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px">
              <i class="feather icon-clock mr-1" style="color:#6366f1"></i> Jam Produktif Hari Ini
            </div>
            <div style="font-size:22px;font-weight:800;color:#6366f1"><?= $today_label ?></div>
            <div style="font-size:11px;color:#94a3b8"><?= date('d M Y') ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6 mb-2">
        <div class="card" style="border-left:4px solid #10b981;border-radius:10px">
          <div class="card-body py-3 px-3">
            <div style="font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px">
              <i class="feather icon-calendar mr-1" style="color:#10b981"></i> Jam Produktif Bulan Ini
            </div>
            <div style="font-size:22px;font-weight:800;color:#10b981"><?= $month_label ?></div>
            <div style="font-size:11px;color:#94a3b8"><?= date('M Y') ?></div>
          </div>
        </div>
      </div>
    </div>
    <!-- ── End Summary ───────────────────────────────────────────────── -->

    <div class="card">
      <div class="card-header with-elements">
        <span class="card-header-title mr-2"><strong><?= lang('Main.xin_update_estimate'); ?></strong></span>
      </div>
      <div class="card-body">
        <?php
        $attributes = ['name' => 'update_invoice', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form'];
        $hidden = ['token' => $segment_id, 'type' => 'add_record'];
        echo form_open('erp/estimates/update_estimate', $attributes, $hidden);
        ?>
        <div class="bg-white">
          <div class="box-block">
            <div class="row">
              <div class="col-md-3">
                <div class="form-group">
                  <label><?= lang('Main.xin_estimate_number'); ?> <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text" style="background:#f1f5f9;border-color:#e2e8f0"><i class="fas fa-hashtag" style="color:#6366f1"></i></span></div>
                    <input type="text" class="form-control" name="estimate_number" value="<?= $estimate_number; ?>" readonly style="background:#f8fafc;color:#64748b;cursor:not-allowed;font-weight:600;border-color:#e2e8f0">
                    <div class="input-group-append"><span class="input-group-text" style="background:#f1f5f9;border-color:#e2e8f0;font-size:10px;color:#94a3b8">READ ONLY</span></div>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label><?= lang('Main.xin_estimate_date'); ?> <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input type="text" class="form-control date" name="estimate_date" value="<?= $estimate_date; ?>">
                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                  </div>
                </div>
              </div>
            </div>

            <div class="row">
                <!-- Column 1: Quick Add Todolist -->
                <div class="col-md-6" style="border-right: 1px dashed #e2e8f0;">
                    <div class="form-group mb-2">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                          <label class="mb-0" style="font-size:12px;font-weight:700;color:#6366f1;letter-spacing:.5px;text-transform:uppercase"><i class="fas fa-magic mr-1"></i> Quick Add Todolist</label>
                          <span style="font-size:11px;color:#94a3b8">Klik untuk isi baris kosong</span>
                        </div>
                        <div class="input-group input-group-sm mb-2" style="max-width:320px">
                          <div class="input-group-prepend"><span class="input-group-text" style="background:#f8fafc;border-color:#e2e8f0"><i class="feather icon-search" style="font-size:12px;color:#94a3b8"></i></span></div>
                          <input type="text" id="qjd_search" class="form-control form-control-sm" placeholder="Cari todolist..." style="border-color:#e2e8f0;font-size:12px">
                          <div class="input-group-append">
                            <button type="button" id="qjd_add_all" class="btn btn-sm btn-light-primary" title="Masukkan semua hasil pencarian" style="border-color:#e2e8f0;border-left:none;display:flex;align-items:center;gap:4px;font-size:11px;font-weight:700">
                              <i class="feather icon-plus-circle" style="font-size:14px"></i> ALL
                            </button>
                          </div>
                        </div>
                        <div id="qjd_pills" style="display:flex;flex-wrap:wrap;gap:6px;max-height:140px;overflow-y:auto;padding:4px 0">
                          <?php
                            $jdc=['#6366f1','#0ea5e9','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899','#14b8a6','#f97316','#64748b'];
                            $ci=0;
                            if(isset($todos)&&!empty($todos)) foreach($todos as $todo):
                              $col=$jdc[$ci%count($jdc)];$ci++;
                              $ttl=htmlspecialchars($todo['description']);
                          ?>
                          <button type="button" class="qjd-pill" data-value="<?=$ttl?>"
                            style="background:<?=$col?>12;border:1.5px solid <?=$col?>44;color:<?=$col?>;border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;cursor:pointer;white-space:nowrap;outline:none"
                            onmouseover="this.style.background='<?=$col?>28'" onmouseout="this.style.background='<?=$col?>12'"><?=$ttl?></button>
                          <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Column 2: Quick Add Job Desk -->
                <div class="col-md-6">
                    <div class="form-group mb-2">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                          <label class="mb-0" style="font-size:12px;font-weight:700;color:#10b981;letter-spacing:.5px;text-transform:uppercase"><i class="fas fa-briefcase mr-1"></i> Quick Add Jobdesk</label>
                        </div>
                        <div class="input-group input-group-sm mb-2" style="max-width:320px">
                          <div class="input-group-prepend"><span class="input-group-text" style="background:#f8fafc;border-color:#e2e8f0"><i class="feather icon-search" style="font-size:12px;color:#94a3b8"></i></span></div>
                          <input type="text" id="jobdesk_search" class="form-control form-control-sm" placeholder="Cari jobdesk..." style="border-color:#e2e8f0;font-size:12px">
                        </div>
                        <div id="jobdesk_pills" style="display:flex;flex-wrap:wrap;gap:6px;max-height:140px;overflow-y:auto;padding:4px 0">
                          <?php
                            $ci=0;
                            if(isset($job_desks)&&!empty($job_desks)) foreach($job_desks as $job):
                              $col=$jdc[$ci%count($jdc)];$ci++;
                              $ttl=htmlspecialchars($job['event_title']);
                          ?>
                          <button type="button" class="jobdesk-pill" data-value="<?=$ttl?>"
                            style="background:<?=$col?>12;border:1.5px solid <?=$col?>44;color:<?=$col?>;border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;cursor:pointer;white-space:nowrap;outline:none"
                            onmouseover="this.style.background='<?=$col?>28'" onmouseout="this.style.background='<?=$col?>12'"><?=$ttl?></button>
                          <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <hr>

            <div class="row">
              <div class="col-md-12">
                <div class="form-group">

                  <!-- Header kolom -->
                  <div class="d-flex align-items-center mb-2 px-1" style="font-size:11px;font-weight:700;color:#94a3b8;letter-spacing:.4px;text-transform:uppercase;">
                    <div style="width:32px;min-width:32px;flex-shrink:0;text-align:center">#</div>
                    <div class="mx-2" style="flex:1">Deskripsi Pekerjaan</div>
                    <div style="width:90px;min-width:90px;text-align:center">Durasi</div>
                    <div style="width:72px;min-width:72px;text-align:center">Timer</div>
                    <div style="width:34px;min-width:34px"></div>
                  </div>

                  <div class="ci-item-values">
                    <div id="items-container">
                      
                      <?php if(!empty($invoice_items)): $i=1; foreach($invoice_items as $item): ?>
                      <div class="xin-item-row d-flex align-items-center mb-2" data-item-id="<?= $item['estimate_item_id'] ?>">
                        <div class="xin-num" style="width:32px;height:32px;min-width:32px;flex-shrink:0;background:linear-gradient(135deg,#6366f1,#818cf8);color:#fff;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700"><?= $i ?></div>
                        <input type="hidden" name="item[<?= $item['estimate_item_id'] ?>]" value="<?= $item['estimate_item_id'] ?>">
                        <input type="text" class="form-control item_name mx-2" name="eitem_name[<?= $item['estimate_item_id'] ?>]" value="<?= $item['item_name'] ?>" placeholder="✏️ Deskripsi pekerjaan / todolist..." style="flex:1;min-width:0;border-color:#e2e8f0;border-radius:8px;font-size:13px">
                        <!-- Hidden duration -->
                        <input type="hidden" class="item_duration_seconds" value="0">
                        <!-- Timer display -->
                        <div class="item-timer-display" style="width:90px;min-width:90px;text-align:center;font-size:13px;font-weight:700;font-family:monospace;color:#334155;letter-spacing:.5px">00:00:00</div>
                        <!-- Play / Stop -->
                        <div class="item-timer-btns d-flex" style="width:72px;min-width:72px;gap:4px;justify-content:center">
                          <button type="button" class="btn-timer-play btn btn-sm btn-success" title="Mulai timer" style="width:30px;height:30px;padding:0;display:flex;align-items:center;justify-content:center;border-radius:7px;font-size:13px">
                            <i class="feather icon-play"></i>
                          </button>
                          <button type="button" class="btn-timer-stop btn btn-sm btn-danger" title="Stop timer" style="width:30px;height:30px;padding:0;display:none;align-items:center;justify-content:center;border-radius:7px;font-size:13px">
                            <i class="feather icon-square"></i>
                          </button>
                        </div>
                        <button type="button" class="btn btn-sm btn-light-danger remove-existing-item ml-1" data-record-id="<?= uencode($item['estimate_item_id']) ?>" style="width:34px;height:34px;min-width:34px;flex-shrink:0;padding:0;display:flex;align-items:center;justify-content:center;border-radius:8px">
                          <i class="feather icon-trash-2" style="font-size:14px"></i>
                        </button>
                      </div>
                      <?php $i++; endforeach; endif; ?>
                      
                      <!-- New items added via JS -->
                      <div id="xin-new-items"></div>
                      <div class="mt-3">
                        <button type="button" class="btn btn-sm btn-primary" id="xin-add-item">
                          <i class="feather icon-plus mr-1"></i> Add Item
                        </button>
                      </div>
                    </div>

                    <div class="card-footer text-right">
                      <button type="submit" class="btn btn-primary">
                        <?= lang('Main.xin_update_estimate'); ?>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php echo form_close(); ?>
      </div>
    </div>
  </div>
</div>


<script>
$(document).ready(function(){
  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = $('input[name="'+csrfName+'"]').val() || '<?= csrf_hash() ?>';
  function getCsrfData() { var d = {}; d[csrfName] = csrfHash; return d; }
  function updateCsrf(res) { if (res && res.csrf_hash) { csrfHash = res.csrf_hash; } }

  // ── GLOBAL TIMER STATE ────────────────────────────────────────────────────
  var activeTimer = null;

  function formatDuration(totalSeconds) {
    var h = Math.floor(totalSeconds / 3600);
    var m = Math.floor((totalSeconds % 3600) / 60);
    var s = totalSeconds % 60;
    return ('0'+h).slice(-2) + ':' + ('0'+m).slice(-2) + ':' + ('0'+s).slice(-2);
  }

  function startTimer($row) {
    if (activeTimer) stopTimer(activeTimer.$row, false);
    var accumulated = parseInt($row.find('.item_duration_seconds').val()) || 0;
    var startTs = Date.now();
    $row.addClass('timer-running');
    $row.find('.btn-timer-play').hide();
    $row.find('.btn-timer-stop').css('display','flex');
    var interval = setInterval(function(){
      var elapsed = Math.floor((Date.now() - startTs) / 1000);
      $row.find('.item-timer-display').text(formatDuration(accumulated + elapsed));
    }, 1000);
    activeTimer = { $row: $row, intervalId: interval, startTimestamp: startTs, accumulatedSeconds: accumulated };
  }

  function stopTimer($row, isManual) {
    if (!activeTimer || activeTimer.$row[0] !== $row[0]) return;
    clearInterval(activeTimer.intervalId);
    var elapsed = Math.floor((Date.now() - activeTimer.startTimestamp) / 1000);
    var total = activeTimer.accumulatedSeconds + elapsed;
    $row.find('.item_duration_seconds').val(total);
    $row.find('.item-timer-display').text(formatDuration(total));
    $row.removeClass('timer-running');
    $row.find('.btn-timer-stop').hide();
    $row.find('.btn-timer-play').show();
    activeTimer = null;
    if (total > 0) saveTimelog($row, total);
  }

  function saveTimelog($row, totalSeconds) {
    var taskName = $row.find('.item_name').val().trim();
    if (!taskName) return;
    var estimateDate = $('input[name="estimate_date"]').val() || '<?= date("Y-m-d") ?>';
    $.ajax({
      url: '<?= site_url("erp/estimates/save_task_timelog") ?>',
      type: 'POST',
      data: $.extend({ task_name: taskName, total_seconds: totalSeconds, estimate_date: estimateDate }, getCsrfData()),
      success: function(res) {
        updateCsrf(res);
        if (res && res.result) {
          loadTimeSummary();
        }
      }
    });
  }

  // Refresh summary jam produktif via AJAX
  function loadTimeSummary() {
    $.ajax({
      url: '<?= site_url("erp/estimates/get_time_summary") ?>',
      type: 'POST',
      data: getCsrfData(),
      success: function(res) {
        if (res) {
          $('#summary-today').text(res.today_label);
          $('#summary-month').text(res.month_label);
        }
      }
    });
  }

  $(document).on('click', '.btn-timer-play', function(){
    startTimer($(this).closest('.xin-item-row'));
  });
  $(document).on('click', '.btn-timer-stop', function(){
    stopTimer($(this).closest('.xin-item-row'), true);
  });
  $('#xin-form').on('submit', function(){
    if (activeTimer) stopTimer(activeTimer.$row, false);
  });

  // ── Pills ─────────────────────────────────────────────────────────────────
  $('#qjd_search').on('input', refreshPills);
  $('#jobdesk_search').on('input', refreshPills);
  $('#qjd_add_all').on('click', addAllTodos);

  function fillOrAddRow(val){
    var filled = false;
    $('.item_name:visible').each(function(){
      if(!$(this).val().trim()){ $(this).val(val); filled=true; return false; }
    });
    if(!filled) addNewRow(val);
    refreshPills();
  }

  function addAllTodos(){
    $('.qjd-pill:visible').each(function(){ fillOrAddRow($(this).data('value')); });
  }

  function refreshPills(){
    var used = [];
    var q_todo = $('#qjd_search').val().toLowerCase();
    var q_job  = $('#jobdesk_search').val().toLowerCase();
    $('.item_name:visible').each(function(){ if($(this).val().trim()) used.push($(this).val().trim().toLowerCase()); });
    $('.qjd-pill').each(function(){
      var v = $(this).data('value').trim().toLowerCase();
      var isUsed = used.some(function(u){ return u===v||u.includes(v)||v.includes(u); });
      $(this).toggle(!isUsed && v.includes(q_todo));
    });
    $('.jobdesk-pill').each(function(){
      var v = $(this).data('value').trim().toLowerCase();
      var isUsed = used.some(function(u){ return u===v||u.includes(v)||v.includes(u); });
      $(this).toggle(!isUsed && v.includes(q_job));
    });
  }

  // ── Add Item ──────────────────────────────────────────────────────────────
  function addNewRow(val){
    var num = getAllRows().length + 1;
    var $row = $('<div>',{'class':'xin-item-row d-flex align-items-center mb-2','data-new':'1'});
    var $num = $('<div>',{'class':'xin-num','text':num}).css({width:'32px',height:'32px',minWidth:'32px',flexShrink:'0',background:'linear-gradient(135deg,#6366f1,#818cf8)',color:'#fff',borderRadius:'8px',display:'flex',alignItems:'center',justifyContent:'center',fontSize:'12px',fontWeight:'700'});
    var $inp = $('<input>',{type:'text','class':'form-control item_name mx-2',name:'item_name[]',placeholder:'✏️ Deskripsi pekerjaan / todolist...',value:val||''}).css({flex:'1',minWidth:'0',borderColor:'#e2e8f0',borderRadius:'8px',fontSize:'13px'});
    var $hiddenSec = $('<input>',{type:'hidden','class':'item_duration_seconds',value:'0'});
    var $timerDisplay = $('<div>',{'class':'item-timer-display'}).css({width:'90px',minWidth:'90px',textAlign:'center',fontSize:'13px',fontWeight:'700',fontFamily:'monospace',color:'#334155',letterSpacing:'.5px'}).text('00:00:00');
    var $timerBtns = $('<div>',{'class':'item-timer-btns d-flex'}).css({width:'72px',minWidth:'72px',display:'flex',gap:'4px',justifyContent:'center'});
    var $playBtn = $('<button>',{type:'button','class':'btn-timer-play btn btn-sm btn-success',title:'Mulai timer'}).css({width:'30px',height:'30px',padding:'0',display:'flex',alignItems:'center',justifyContent:'center',borderRadius:'7px'}).html('<i class="feather icon-play"></i>');
    var $stopBtn = $('<button>',{type:'button','class':'btn-timer-stop btn btn-sm btn-danger',title:'Stop timer'}).css({width:'30px',height:'30px',padding:'0',display:'none',alignItems:'center',justifyContent:'center',borderRadius:'7px'}).html('<i class="feather icon-square"></i>');
    $timerBtns.append($playBtn, $stopBtn);
    var $del = $('<button>',{type:'button','class':'btn btn-sm btn-light-danger xin-del-btn ml-1'}).css({width:'34px',height:'34px',minWidth:'34px',flexShrink:'0',padding:'0',display:'flex',alignItems:'center',justifyContent:'center',borderRadius:'8px'}).html('<i class="feather icon-trash-2" style="font-size:14px"></i>');
    $row.append($num,$inp,$hiddenSec,$timerDisplay,$timerBtns,$del);
    $('#xin-new-items').append($row);
    if(!val) $inp.focus();
    renumber();
  }

  $('#xin-add-item').on('click', function(){ addNewRow(''); });
  $(document).on('input change', '.item_name', refreshPills);

  function getAllRows(){ return $('.xin-item-row:visible'); }
  function renumber(){
    getAllRows().each(function(i){
      $(this).find('.xin-num').text(i+1);
      $(this).find('.btn-light-danger').css({opacity:'1','pointer-events':'auto'});
    });
  }

  // ── Delete existing (AJAX) ────────────────────────────────────────────────
  $(document).on('click','.remove-existing-item',function(e){
    e.preventDefault();
    var $btn=$(this), $row=$btn.closest('.xin-item-row'), rid=$btn.data('record-id');
    if(!confirm('Delete this item?')) return;
    if (activeTimer && activeTimer.$row[0] === $row[0]) stopTimer($row, false);
    var d = $.extend({ record_id: rid }, getCsrfData());
    $.ajax({
      url:'<?= site_url("erp/estimates/delete_estimate_items") ?>',
      type:'POST', data:d,
      success:function(r){
        updateCsrf(r);
        $row.slideUp(300,function(){ $row.remove(); renumber(); });
        if(typeof toastr!=='undefined') toastr.success('Deleted');
      }
    });
  });

  $(document).on('click', '.xin-del-btn', function(){
    var $row = $(this).closest('.xin-item-row');
    if (activeTimer && activeTimer.$row[0] === $row[0]) stopTimer($row, false);
    if(getAllRows().length > 1){ $row.remove(); } else { $row.find('.item_name').val(''); $row.find('.item_duration_seconds').val('0'); $row.find('.item-timer-display').text('00:00:00'); }
    renumber(); refreshPills();
  });

  renumber();
  refreshPills();

  // ── Date Change Ajax ──────────────────────────────────────────────────────
  $('input[name="estimate_date"]').on('change input', function(){
    var date = $(this).val();
    $.ajax({
      url: '<?= site_url("erp/estimates/get_completed_todos") ?>',
      type: 'POST',
      data: $.extend({ date: date }, getCsrfData()),
      success: function(res) {
        var pillsHtml = '';
        var colors = ['#6366f1','#0ea5e9','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899','#14b8a6','#f97316','#64748b'];
        res.forEach(function(item, i) {
          var col = colors[i % colors.length];
          pillsHtml += '<button type="button" class="qjd-pill" data-value="'+item.description+'" style="background:'+col+'12;border:1.5px solid '+col+'44;color:'+col+';border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;cursor:pointer;white-space:nowrap;outline:none" onmouseover="this.style.background=\''+col+'28\'" onmouseout="this.style.background=\''+col+'12\'">'+item.description+'</button> ';
        });
        $('#qjd_pills').html(pillsHtml);
        updateCsrf(res);
        refreshPills();
      }
    });
  });

  $(document).on('click', '.qjd-pill', function(){ fillOrAddRow($(this).data('value')); });
  $(document).on('click', '.jobdesk-pill', function(){ fillOrAddRow($(this).data('value')); });
});
</script>
