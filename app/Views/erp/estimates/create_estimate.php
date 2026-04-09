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

                    <!-- Jika ingin due date, buka komentar di bawah:
                    <div class="col-md-3">
                      <div class="form-group">
                        <label for="invoice_due_date">
                          <?= lang('Main.xin_estimate_due_date'); ?> <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                          <input class="form-control date"
                                placeholder="<?= lang('Main.xin_estimate_due_date'); ?>"
                                name="estimate_due_date"
                                type="text"
                                value="">
                          <div class="input-group-append">
                            <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                          </div>
                        </div>
                      </div>
                    </div>
                    -->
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
                              foreach($todos as $todo):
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
                              foreach($job_desks as $job):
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

                  <!-- Row: Items -->
                  <div class="row">
                    <div class="col-md-12">
                      <div class="form-group">
                        <!-- Data Repeater (jika dipakai) -->
                        <div id="xin-items-create">
                        <!-- Row pertama -->
                        <div class="xin-item-row d-flex align-items-center mb-2">
                          <div class="xin-num" style="width:32px;height:32px;min-width:32px;flex-shrink:0;background:linear-gradient(135deg,#6366f1,#818cf8);color:#fff;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700">1</div>
                          <input type="text" class="form-control item_name mx-2" name="item_name[]" placeholder="✏️ Deskripsi pekerjaan / todolist..." style="flex:1;min-width:0;border-color:#e2e8f0;border-radius:8px;font-size:13px">
                          <button type="button" class="xin-del-btn btn btn-sm btn-light-danger" style="width:34px;height:34px;min-width:34px;flex-shrink:0;padding:0;display:flex;align-items:center;justify-content:center;border-radius:8px;opacity:0;pointer-events:none">
                            <i class="feather icon-trash-2" style="font-size:14px"></i>
                          </button>
                        </div>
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

<script>
$(document).ready(function(){

  // ── Pills ────────────────────────────────────────────────────────────────
  $('#qjd_search').on('input', function(){
    refreshPills();
  });
  $('#jobdesk_search').on('input', function(){
    refreshPills();
  });

  $('#qjd_add_all').on('click', function(){
    addAllTodos();
  });


  function fillOrAddRow(val){
    var filled = false;
    $('.item_name').each(function(){
      if(!$(this).val().trim()){ $(this).val(val); filled=true; return false; }
    });
    if(!filled) addRow(val);
    refreshPills();
  }

  function addAllTodos(){
    $('.qjd-pill:visible').each(function(){
      var val = $(this).data('value');
      fillOrAddRow(val);
    });
  }

  function refreshPills(){
    var used = [];
    var q_todo = $('#qjd_search').val().toLowerCase();
    var q_job = $('#jobdesk_search').val().toLowerCase();
    
    $('.item_name').each(function(){ 
      if($(this).val().trim()) used.push($(this).val().trim().toLowerCase()); 
    });
    
    // Todo Pills
    $('.qjd-pill').each(function(){
      var v = $(this).data('value').trim().toLowerCase();
      var isUsed = used.some(function(u){ return u===v||u.includes(v)||v.includes(u); });
      var matchesSearch = v.includes(q_todo);
      
      if(isUsed){ $(this).hide(); } 
      else {
        if(matchesSearch) $(this).show();
        else $(this).hide();
      }
    });

    // Jobdesk Pills
    $('.jobdesk-pill').each(function(){
      var v = $(this).data('value').trim().toLowerCase();
      var isUsed = used.some(function(u){ return u===v||u.includes(v)||v.includes(u); });
      var matchesSearch = v.includes(q_job);
      
      if(isUsed){ $(this).hide(); } 
      else {
        if(matchesSearch) $(this).show();
        else $(this).hide();
      }
    }
  );
  }

  // ── Add Row ───────────────────────────────────────────────────────────────
  function addRow(val){
    var $row = $('<div>',{'class':'xin-item-row d-flex align-items-center mb-2'});
    var $num = $('<div>',{'class':'xin-num'}).css({width:'32px',height:'32px',minWidth:'32px',flexShrink:'0',background:'linear-gradient(135deg,#6366f1,#818cf8)',color:'#fff',borderRadius:'8px',display:'flex',alignItems:'center',justifyContent:'center',fontSize:'12px',fontWeight:'700'});
    var $inp = $('<input>',{type:'text','class':'form-control item_name mx-2',name:'item_name[]',placeholder:'✏️ Deskripsi pekerjaan / todolist...',value:val||''}).css({flex:'1',minWidth:'0',borderColor:'#e2e8f0',borderRadius:'8px',fontSize:'13px'});
    var $del = $('<button>',{type:'button','class':'xin-del-btn btn btn-sm btn-light-danger'}).css({width:'34px',height:'34px',minWidth:'34px',flexShrink:'0',padding:'0',display:'flex',alignItems:'center',justifyContent:'center',borderRadius:'8px'}).html('<i class="feather icon-trash-2" style="font-size:14px"></i>');
    $row.append($num,$inp,$del);
    $('#xin-items-create').append($row);
    if(!val) $inp.focus();
    renumber();
  }

  $('#xin-add-item-create').on('click', function(){ addRow(''); });

  // Input change → refresh pills
  $(document).on('input change', '.item_name', function(){ refreshPills(); });

  // Delete row listener
  $(document).on('click', '.xin-del-btn', function(){
    var $rows = $('.xin-item-row');
    if($rows.length > 1){
      $(this).closest('.xin-item-row').remove();
    } else {
      $(this).closest('.xin-item-row').find('.item_name').val('');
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

  // ── Date Change Ajax ──────────────────────────────────────────────────────
  $('input[name="estimate_date"]').on('change input', function(){
    var date = $(this).val();
    $.ajax({
      url: '<?= site_url("erp/estimates/get_completed_todos") ?>',
      type: 'POST',
      data: {
        date: date,
        <?= csrf_token() ?>: '<?= csrf_hash() ?>'
      },
      success: function(res) {
        var pillsHtml = '';
        var colors = ['#6366f1','#0ea5e9','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899','#14b8a6','#f97316','#64748b'];
        
        if (res.length > 0) {
          res.forEach(function(item, i) {
            var col = colors[i % colors.length];
            var ttl = item.description;
            pillsHtml += '<button type="button" class="qjd-pill" data-value="'+ttl+'" ' +
              'style="background:'+col+'12;border:1.5px solid '+col+'44;color:'+col+';border-radius:20px;padding:4px 12px;font-size:11.5px;font-weight:600;cursor:pointer;white-space:nowrap;outline:none" ' +
              'onmouseover="this.style.background=\''+col+'28\'" onmouseout="this.style.background=\''+col+'12\'">'+ttl+'</button> ';
          });
        }
        $('#qjd_pills').html(pillsHtml);
        refreshPills();
      }
    });
  });

  // Re-bind dynamically created pills
  $(document).on('click', '.qjd-pill', function(){
    var val = $(this).data('value');
    fillOrAddRow(val);
  });
  $(document).on('click', '.jobdesk-pill', function(){
    var val = $(this).data('value');
    fillOrAddRow(val);
  });
});
</script>
