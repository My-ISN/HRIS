    <?php
  use App\Models\SystemModel;
  use App\Models\UsersModel;
  use App\Models\LanguageModel;
  use App\Models\ProjectsModel;
  use App\Models\ConstantsModel;

  $SystemModel   = new SystemModel();
  $UsersModel    = new UsersModel();
  $LanguageModel = new LanguageModel();
  $ProjectsModel = new ProjectsModel();
  $ConstantsModel= new ConstantsModel();

  $session   = \Config\Services::session();
  $usession  = $session->get('sup_username');
  $router    = service('router');
  $xin_system= erp_company_settings();
  $user      = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
  $locale    = service('request')->getLocale();

  $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
  if($user_info['user_type'] == 'staff'){
    $tax_types = $ConstantsModel->where('company_id', $user_info['company_id'])
                                ->where('type','tax_type')
                                ->findAll();
  } else {
    $tax_types = $ConstantsModel->where('company_id', $usession['sup_user_id'])
                                ->where('type','tax_type')
                                ->findAll();
  }
  $xin_system = erp_company_settings();

  // Generate nomor invoice/estimate acak
  $inv_info = generate_random_employeeid();
  $jdc = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316', '#64748b'];
  ?>

  <?php $get_animate = ''; ?>
  <div class="row <?php echo $get_animate; ?>">
    <div class="col-md-12">
      <div class="card">
        <!-- Header -->
        <div class="card-header with-elements">
          <span class="card-header-title mr-2">
            <strong><?= lang('Main.xin_create_new_estimate'); ?></strong>
          </span>
        </div>

        <!-- Body -->
        <div class="card-body" aria-expanded="true" style="">
          <div class="row m-b-1">
            <div class="col-md-12">
              <?php
              // Form
              $attributes = array('name' => 'create_invoice', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form');
              $hidden     = array('user_id' => 0);
              echo form_open('erp/estimates/create_new_estimate', $attributes, $hidden);
              ?>
              <div class="bg-white">
                <div class="box-block">
                  <!-- Row: Estimate Number & Date -->
                  <div class="row">
                    <!-- Estimate Number -->
                    <div class="col-md-3">
                      <div class="form-group">
                        <label for="invoice_date">
                          <?= lang('Main.xin_estimate_number'); ?> <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                          <div class="input-group-prepend">
                            <span class="input-group-text" style="background:#f1f5f9;border-color:#e2e8f0"><i class="fas fa-hashtag" style="color:#6366f1"></i></span>
                          </div>
                          <input class="form-control" name="estimate_number" type="text" value="<?= $inv_info; ?>" readonly style="background:#f8fafc;color:#64748b;cursor:not-allowed;font-weight:600;border-color:#e2e8f0">
                          <div class="input-group-append"><span class="input-group-text" style="background:#f1f5f9;border-color:#e2e8f0;font-size:10px;color:#94a3b8">READ ONLY</span></div>
                        </div>
                      </div>
                    </div>

                    <!-- Estimate Date -->
                    <div class="col-md-3">
                      <div class="form-group">
                        <label for="invoice_date">
                          <?= lang('Main.xin_estimate_date'); ?> <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                          <input class="form-control date"
                                placeholder="<?= lang('Main.xin_estimate_date'); ?>"
                                name="estimate_date"
                                type="text"
                                value="<?= date("Y-m-d") ?>">
                          <div class="input-group-append">
                            <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="row">
                    
                    <!-- Column: Quick Add Job Desk -->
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
                              if(isset($job_desks) && !empty($job_desks)):
                              foreach($job_desks as $job):
                                $col=$jdc[$ci%count($jdc)];$ci++;
                                $ttl=htmlspecialchars($job['event_title']);
                            ?>
                            <button type="button" class="jobdesk-pill" data-value="<?=$ttl?>"
                              style="background:<?=$col?>12;border:1.5px solid <?=$col?>44;color:<?=$col?>;border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;cursor:pointer;white-space:nowrap;outline:none"
                              onmouseover="this.style.background='<?=$col?>28'" onmouseout="this.style.background='<?=$col?>12'"><?=$ttl?></button>
                            <?php endforeach; endif; ?>
                          </div>
                        </div>
                    </div>
                </div>
                <hr>

                  <!-- Row: Items -->
                  <div class="row">
                    <div class="col-md-12">
                      <div class="form-group">

                        <!-- Legend / Header Columns -->
                        <div class="d-flex align-items-center mb-2 px-1" style="font-size:11px;font-weight:700;color:#94a3b8;letter-spacing:.4px;text-transform:uppercase;">
                          <div style="width:32px;min-width:32px;flex-shrink:0;text-align:center">#</div>
                          <div class="mx-2" style="flex:1">Deskripsi Pekerjaan</div>
                          <div style="width:90px;min-width:90px;text-align:center">Durasi</div>
                          <div style="width:72px;min-width:72px;text-align:center">Timer</div>
                          <div style="width:34px;min-width:34px"></div>
                        </div>

                        <!-- Data Repeater -->
                        <div id="xin-items-create">
                        <?php if(!empty($todos)): ?>
                          <?php $i=1; foreach($todos as $todo): ?>
                          <div class="xin-item-row d-flex align-items-center mb-2">
                            <div class="xin-num" style="width:32px;height:32px;min-width:32px;flex-shrink:0;background:linear-gradient(135deg,#6366f1,#818cf8);color:#fff;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700"><?=$i?></div>
                            <input type="text" class="form-control item_name mx-2" name="item_name[]" value="<?=htmlspecialchars($todo['description'])?>" placeholder="✏️ Deskripsi pekerjaan / todolist..." style="flex:1;min-width:0;border-color:#e2e8f0;border-radius:8px;font-size:13px">
                            <input type="hidden" class="item_duration_seconds" name="item_duration_seconds[]" value="0">
                            <div class="item-timer-display" style="width:90px;min-width:90px;text-align:center;font-size:13px;font-weight:700;font-family:monospace;color:#334155;letter-spacing:.5px">00:00:00</div>
                            <div class="item-timer-btns d-flex gap-1" style="width:72px;min-width:72px;display:flex!important;gap:4px;justify-content:center">
                              <button type="button" class="btn-timer-play btn btn-sm btn-success" title="Mulai timer" style="width:30px;height:30px;padding:0;display:flex;align-items:center;justify-content:center;border-radius:7px;font-size:13px">
                                <i class="feather icon-play"></i>
                              </button>
                              <button type="button" class="btn-timer-stop btn btn-sm btn-danger" title="Stop timer" style="width:30px;height:30px;padding:0;display:flex;align-items:center;justify-content:center;border-radius:7px;font-size:13px;display:none!important">
                                <i class="feather icon-square"></i>
                              </button>
                            </div>
                            <button type="button" class="xin-del-btn btn btn-sm btn-light-danger ml-1" style="width:34px;height:34px;min-width:34px;flex-shrink:0;padding:0;display:flex;align-items:center;justify-content:center;border-radius:8px">
                              <i class="feather icon-trash-2" style="font-size:14px"></i>
                            </button>
                          </div>
                          <?php $i++; endforeach; ?>
                        <?php else: ?>
                          <div class="xin-item-row d-flex align-items-center mb-2">
                            <div class="xin-num" style="width:32px;height:32px;min-width:32px;flex-shrink:0;background:linear-gradient(135deg,#6366f1,#818cf8);color:#fff;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700">1</div>
                            <input type="text" class="form-control item_name mx-2" name="item_name[]" placeholder="✏️ Deskripsi pekerjaan / todolist..." style="flex:1;min-width:0;border-color:#e2e8f0;border-radius:8px;font-size:13px">
                            <input type="hidden" class="item_duration_seconds" name="item_duration_seconds[]" value="0">
                            <div class="item-timer-display" style="width:90px;min-width:90px;text-align:center;font-size:13px;font-weight:700;font-family:monospace;color:#334155;letter-spacing:.5px">00:00:00</div>
                            <div class="item-timer-btns d-flex gap-1" style="width:72px;min-width:72px;display:flex!important;gap:4px;justify-content:center">
                              <button type="button" class="btn-timer-play btn btn-sm btn-success" title="Mulai timer" style="width:30px;height:30px;padding:0;display:flex;align-items:center;justify-content:center;border-radius:7px;font-size:13px">
                                <i class="feather icon-play"></i>
                              </button>
                              <button type="button" class="btn-timer-stop btn btn-sm btn-danger" title="Stop timer" style="width:30px;height:30px;padding:0;display:flex;align-items:center;justify-content:center;border-radius:7px;font-size:13px;display:none!important">
                                <i class="feather icon-square"></i>
                              </button>
                            </div>
                            <button type="button" class="xin-del-btn btn btn-sm btn-light-danger ml-1" style="width:34px;height:34px;min-width:34px;flex-shrink:0;padding:0;display:flex;align-items:center;justify-content:center;border-radius:8px;opacity:0;pointer-events:none">
                              <i class="feather icon-trash-2" style="font-size:14px"></i>
                            </button>
                          </div>
                        <?php endif; ?>
                        </div>
                      <div class="mt-2">
                        <button type="button" class="btn btn-sm btn-primary" id="xin-add-item-create">
                          <i class="feather icon-plus mr-1"></i> <?= lang('Invoices.xin_title_add_item') ?>
                        </button>
                      </div>

                      <!-- Tombol Submit -->
                        <div class="card-footer text-right">
                          <button type="submit"
                                  name="invoice_submit"
                                  class="btn btn-primary pull-right my-1"
                                  style="margin-right: 5px;">
                            <?= lang('Main.xin_create_new_estimate'); ?>
                          </button>
                        </div>
                      </div><!-- /.form-group -->
                    </div><!-- /.col-md-12 -->
                  </div><!-- /.row -->
                </div><!-- /.box-block -->
              </div><!-- /.bg-white -->
              <?php echo form_close(); ?>
            </div><!-- /.col-md-12 -->
          </div><!-- /.row.m-b-1 -->
        </div><!-- /.card-body -->
      </div><!-- /.card -->
    </div><!-- /.col-md-12 -->

  </div><!-- /.row -->

<style>
/* Timer running state: pulse green border on row */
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
/* btn-timer-stop hidden by default via display:none, shown via JS */
</style>

<script>
$(document).ready(function(){

  // ── CSRF (always use latest hash) ─────────────────────────────────────────
  var csrfName = '<?= csrf_token() ?>';
  var csrfHash = '<?= csrf_hash() ?>';
  function getCsrfData() { var d = {}; d[csrfName] = csrfHash; return d; }
  function updateCsrf(res) { if (res && res.csrf_hash) { csrfHash = res.csrf_hash; } }

  // ── GLOBAL TIMER STATE ────────────────────────────────────────────────────
  // Only one timer can run at a time (like a stopwatch per row)
  // activeTimer = { $row, intervalId, startTimestamp, accumulatedSeconds }
  var activeTimer = null;

  // ── FORMAT SECONDS → HH:MM:SS ─────────────────────────────────────────────
  function formatDuration(totalSeconds) {
    var h = Math.floor(totalSeconds / 3600);
    var m = Math.floor((totalSeconds % 3600) / 60);
    var s = totalSeconds % 60;
    return ('0'+h).slice(-2) + ':' + ('0'+m).slice(-2) + ':' + ('0'+s).slice(-2);
  }

  // ── START TIMER FOR A ROW ─────────────────────────────────────────────────
  function startTimer($row) {
    // Stop any running timer first
    if (activeTimer) {
      stopTimer(activeTimer.$row, false);
    }

    var accumulated = parseInt($row.find('.item_duration_seconds').val()) || 0;
    var startTs = Date.now();

    $row.addClass('timer-running');
    $row.find('.btn-timer-play').hide();
    $row.find('.btn-timer-stop').css('display','flex');

    var interval = setInterval(function(){
      var elapsed = Math.floor((Date.now() - startTs) / 1000);
      var total = accumulated + elapsed;
      $row.find('.item-timer-display').text(formatDuration(total));
    }, 1000);

    activeTimer = {
      $row: $row,
      intervalId: interval,
      startTimestamp: startTs,
      accumulatedSeconds: accumulated
    };
  }

  // ── STOP TIMER FOR A ROW ─────────────────────────────────────────────────
  function stopTimer($row, isManual) {
    if (!activeTimer || activeTimer.$row[0] !== $row[0]) return;

    clearInterval(activeTimer.intervalId);

    var elapsed = Math.floor((Date.now() - activeTimer.startTimestamp) / 1000);
    var total = activeTimer.accumulatedSeconds + elapsed;

    // Persist accumulated time in hidden input
    $row.find('.item_duration_seconds').val(total);
    $row.find('.item-timer-display').text(formatDuration(total));

    $row.removeClass('timer-running');
    $row.find('.btn-timer-stop').hide();
    $row.find('.btn-timer-play').show();

    activeTimer = null;

    // Save to server silently (fire-and-forget)
    if (total > 0) {
      saveTimelog($row, total);
    }
  }

  // ── SAVE TIMELOG TO SERVER ────────────────────────────────────────────────
  function saveTimelog($row, totalSeconds) {
    var taskName = $row.find('.item_name').val().trim();
    if (!taskName) return; // skip if description empty

    var estimateDate = $('input[name="estimate_date"]').val() || '<?= date("Y-m-d") ?>';

    $.ajax({
      url: '<?= site_url("erp/estimates/save_task_timelog") ?>',
      type: 'POST',
      data: $.extend({ task_name: taskName, total_seconds: totalSeconds, estimate_date: estimateDate }, getCsrfData()),
      success: function(res) {
        updateCsrf(res);
        if (res && res.result) {
          // subtle indicator: flash the timer green once
          $row.find('.item-timer-display').css('color','#16a34a');
          setTimeout(function(){ $row.find('.item-timer-display').css('color',''); }, 1500);
        }
      }
    });
  }

  // ── PLAY BUTTON CLICK ────────────────────────────────────────────────────
  $(document).on('click', '.btn-timer-play', function(){
    var $row = $(this).closest('.xin-item-row');
    startTimer($row);
  });

  // ── STOP BUTTON CLICK ────────────────────────────────────────────────────
  $(document).on('click', '.btn-timer-stop', function(){
    var $row = $(this).closest('.xin-item-row');
    stopTimer($row, true);
  });

  // ── STOP ACTIVE TIMER WHEN FORM SUBMITS ──────────────────────────────────
  $('#xin-form').on('submit', function(){
    if (activeTimer) {
      stopTimer(activeTimer.$row, false);
    }
  });

  // ── Pills ────────────────────────────────────────────────────────────────
  $('#jobdesk_search').on('input', function(){ refreshPills(); });

  function fillOrAddRow(val){
    var filled = false;
    $('.item_name').each(function(){
      if(!$(this).val().trim()){ $(this).val(val); filled=true; return false; }
    });
    if(!filled) addRow(val);
    refreshPills();
  }

  function refreshPills(){
    var used = [];
    var q_job = $('#jobdesk_search').val().toLowerCase();
    
    $('.item_name').each(function(){ 
      if($(this).val().trim()) used.push($(this).val().trim().toLowerCase()); 
    });
    
    // Jobdesk Pills
    $('.jobdesk-pill').each(function(){
      var v = $(this).data('value').trim().toLowerCase();
      var isUsed = used.some(function(u){ return u===v||u.includes(v)||v.includes(u); });
      $(this).toggle(!isUsed && v.includes(q_job));
    });
  }

  // ── Add Row ───────────────────────────────────────────────────────────────
  function addRow(val){
    var $row = $('<div>',{'class':'xin-item-row d-flex align-items-center mb-2'});
    var $num = $('<div>',{'class':'xin-num'}).css({width:'32px',height:'32px',minWidth:'32px',flexShrink:'0',background:'linear-gradient(135deg,#6366f1,#818cf8)',color:'#fff',borderRadius:'8px',display:'flex',alignItems:'center',justifyContent:'center',fontSize:'12px',fontWeight:'700'});
    var $inp = $('<input>',{type:'text','class':'form-control item_name mx-2',name:'item_name[]',placeholder:'✏️ Deskripsi pekerjaan / todolist...',value:val||''}).css({flex:'1',minWidth:'0',borderColor:'#e2e8f0',borderRadius:'8px',fontSize:'13px'});
    var $hiddenSec = $('<input>',{type:'hidden','class':'item_duration_seconds',name:'item_duration_seconds[]',value:'0'});
    var $timerDisplay = $('<div>',{'class':'item-timer-display'}).css({width:'90px',minWidth:'90px',textAlign:'center',fontSize:'13px',fontWeight:'700',fontFamily:'monospace',color:'#334155',letterSpacing:'.5px'}).text('00:00:00');
    var $timerBtns = $('<div>',{'class':'item-timer-btns d-flex'}).css({width:'72px',minWidth:'72px',display:'flex',gap:'4px',justifyContent:'center'});
    var $playBtn = $('<button>',{type:'button','class':'btn-timer-play btn btn-sm btn-success',title:'Mulai timer'}).css({width:'30px',height:'30px',padding:'0',display:'flex',alignItems:'center',justifyContent:'center',borderRadius:'7px',fontSize:'13px'}).html('<i class="feather icon-play"></i>');
    var $stopBtn = $('<button>',{type:'button','class':'btn-timer-stop btn btn-sm btn-danger',title:'Stop timer'}).css({width:'30px',height:'30px',padding:'0',display:'none',alignItems:'center',justifyContent:'center',borderRadius:'7px',fontSize:'13px'}).html('<i class="feather icon-square"></i>');
    $timerBtns.append($playBtn, $stopBtn);
    var $del = $('<button>',{type:'button','class':'xin-del-btn btn btn-sm btn-light-danger ml-1'}).css({width:'34px',height:'34px',minWidth:'34px',flexShrink:'0',padding:'0',display:'flex',alignItems:'center',justifyContent:'center',borderRadius:'8px'}).html('<i class="feather icon-trash-2" style="font-size:14px"></i>');
    $row.append($num, $inp, $hiddenSec, $timerDisplay, $timerBtns, $del);
    $('#xin-items-create').append($row);
    if(!val) $inp.focus();
    renumber();
  }

  $('#xin-add-item-create').on('click', function(){ addRow(''); });

  // Input change → refresh pills
  $(document).on('input change', '.item_name', function(){ refreshPills(); });

  // Delete row listener — stop timer if running on this row
  $(document).on('click', '.xin-del-btn', function(){
    var $row = $(this).closest('.xin-item-row');
    if (activeTimer && activeTimer.$row[0] === $row[0]) {
      stopTimer($row, false);
    }
    var $rows = $('.xin-item-row');
    if($rows.length > 1){
      $row.remove();
    } else {
      $row.find('.item_name').val('');
      $row.find('.item_duration_seconds').val('0');
      $row.find('.item-timer-display').text('00:00:00');
    }
    renumber();
    refreshPills();
  });

  // ── Renumber ──────────────────────────────────────────────────────────────
  function renumber(){
    var $rows = $('.xin-item-row');
    $rows.each(function(i){
      var n = i + 1;
      $(this).find('.xin-num').text(n);
      var $del = $(this).find('.xin-del-btn');
      $del.css({opacity:'1','pointer-events':'auto'});
    });
  }

  renumber();
  refreshPills();

  $(document).on('click', '.jobdesk-pill', function(){
    var val = $(this).data('value');
    fillOrAddRow(val);
  });

  // ── Autofill todos saat tanggal diubah ────────────────────────────────────
  $('input[name="estimate_date"]').on('change', function(){
    var selectedDate = $(this).val();
    if (!selectedDate) return;

    // Cek apakah ada baris yang sudah diisi
    var hasExistingData = false;
    $('.item_name').each(function(){
      if ($(this).val().trim()) { hasExistingData = true; return false; }
    });

    if (hasExistingData) {
      var ok = confirm('Tanggal diubah ke ' + selectedDate + '.\nMuat ulang todo yang sudah selesai pada tanggal tersebut?\n(Baris yang sudah diisi akan diganti)');
      if (!ok) return;
    }

    $.ajax({
      url: '<?= site_url("erp/estimates/get_completed_todos") ?>',
      type: 'POST',
      data: $.extend({ date: selectedDate }, getCsrfData()),
      success: function(res) {
        updateCsrf(res);
        // Kosongkan semua baris yang ada
        $('#xin-items-create').empty();

        if (res && res.length > 0) {
          $.each(res, function(i, todo) {
            addRow(todo.description || '');
          });
        } else {
          // Tidak ada todo pada tanggal ini — tambah 1 baris kosong
          addRow('');
        }
        renumber();
        refreshPills();
      },
      error: function() {
        // Jika AJAX gagal, tetap tambah baris kosong
        addRow('');
        renumber();
      }
    });
  });
});
</script>
