<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\LanguageModel;
use App\Models\ConstantsModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$LanguageModel = new LanguageModel();
$ConstantsModel = new ConstantsModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$router = service('router');
$request = \Config\Services::request();
$xin_system = $SystemModel->where('setting_id', 1)->first();
$user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$locale = service('request')->getLocale();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if($user_info['user_type'] == 'company'){
	$all_tracking_types = $ConstantsModel->where('company_id',$usession['sup_user_id'])->where('type','goal_type')->orderBy('constants_id', 'ASC')->findAll();
} else {
	$all_tracking_types = $ConstantsModel->where('company_id',$user_info['company_id'])->where('type','goal_type')->orderBy('constants_id', 'ASC')->findAll();
}
$get_animate ='';
if($user_info['user_type'] == 'company'){
	$owner_staff_list = $UsersModel->where('company_id',$usession['sup_user_id'])->where('user_type','staff')->findAll();
	$all_goals_list = (new \App\Models\TrackgoalsModel())->where('company_id',$usession['sup_user_id'])->orderBy('subject','ASC')->findAll();
} else {
	$owner_staff_list = $UsersModel->where('company_id',$user_info['company_id'])->where('user_type','staff')->findAll();
	$all_goals_list = (new \App\Models\TrackgoalsModel())->where('company_id',$user_info['company_id'])->orderBy('subject','ASC')->findAll();
}
?>

<?php if(in_array('indicator1',staff_role_resource()) || in_array('appraisal1',staff_role_resource()) || in_array('competency1',staff_role_resource()) || in_array('tracking1',staff_role_resource()) || in_array('track_type1',staff_role_resource()) || in_array('track_calendar',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <?php if(in_array('indicator1',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/performance-indicator-list');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-aperture"></span>
      <?= lang('Dashboard.left_performance_indicator');?>
      <div class="text-muted small">
        <?= lang('Main.xin_set_up');?> <?= lang('Dashboard.left_performance_xindicator');?>
      </div>
      </a> </li>
    <?php } ?>
	<?php if(in_array('appraisal1',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/performance-appraisal-list');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-slack"></span>
      <?= lang('Dashboard.left_performance_appraisal');?>
      <div class="text-muted small">
        <?= lang('Main.xin_set_up');?> <?= lang('Dashboard.left_performance_xappraisal');?>
      </div>
      </a> </li>
    <?php } ?>
	<?php if(in_array('tracking1',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item active"> <a href="<?= site_url('erp/track-goals');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-target"></span>
      <?= lang('Dashboard.xin_hr_goal_tracking');?>
      <div class="text-muted small">
        <?= lang('Performance.xin_set_up_goals');?>
      </div>
      </a> </li>
    <?php } ?>
	<?php if(in_array('track_calendar',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/goals-calendar');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon feather icon-calendar"></span>
      <?= lang('Dashboard.xin_acc_calendar');?>
      <div class="text-muted small">
        <?= lang('Performance.xin_goals_calendar');?>
      </div>
      </a> </li>
    <?php } ?>
	<?php if(in_array('competency1',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <li class="nav-item clickable"> <a href="<?= site_url('erp/competencies');?>" class="mb-3 nav-link"> <span class="sw-done-icon feather icon-check-circle"></span> <span class="sw-icon fas fa-sliders-h"></span>
      <?= lang('Performance.xin_competencies');?>
      <div class="text-muted small">
        <?= lang('Main.xin_add');?>
        <?= lang('Performance.xin_competencies');?>
      </div>
      </a> </li>
    <?php } ?>

  </ul>
</div>
<hr class="border-light m-0 mb-3">
<?php } ?>
<?php if(in_array('tracking2',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div id="add_form" class="collapse add-form <?php echo $get_animate;?>" data-parent="#accordion" style="">
      <div class="card">
        <div id="accordion">
          <div class="card-header">
            <h5>
              <?= lang('Main.xin_add_new');?>
              <?= lang('Performance.xin_goal');?>
            </h5>
            <div class="card-header-right">
              <button type="button" class="btn btn-sm btn-outline-primary m-0 mr-2" id="btn-open-kpi-template">
                <i data-feather="list" style="width:14px;height:14px;"></i> Pilih dari Template
              </button>
              <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0"> <i data-feather="minus"></i>
              <?= lang('Main.xin_hide');?>
              </a> </div>
          </div>

          <!-- Modal KPI Template -->
          <div class="modal fade" id="kpiTemplateModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <div class="modal-header" style="background:#4680ff;color:#fff;">
                  <h5 class="modal-title">Select KPI</h5>
                  <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                  <label class="font-weight-bold">Function</label>
                  <select id="kpi-template-function" class="form-control mb-3"></select>
                  <div id="kpi-template-list" style="max-height:350px;overflow-y:auto;"></div>
                </div>
              </div>
            </div>
          </div>
          <script>
          (function () {
            var baseUrl = '<?= site_url('') ?>';
            var funcSelect = document.getElementById('kpi-template-function');
            var listWrap = document.getElementById('kpi-template-list');

            function loadFunctions() {
              fetch(baseUrl + 'erp/trackgoals/kpi_template_functions')
                .then(function (r) { return r.json(); })
                .then(function (data) {
                  funcSelect.innerHTML = '';
                  data.functions.forEach(function (f) {
                    var opt = document.createElement('option');
                    opt.value = f; opt.textContent = f;
                    funcSelect.appendChild(opt);
                  });
                  if (data.functions.length) loadList(data.functions[0]);
                });
            }

            function loadList(functionName) {
              listWrap.innerHTML = '<div class="text-center text-muted py-3">Memuat...</div>';
              fetch(baseUrl + 'erp/trackgoals/kpi_template_list?function_name=' + encodeURIComponent(functionName))
                .then(function (r) { return r.json(); })
                .then(function (data) {
                  listWrap.innerHTML = '';
                  data.list.forEach(function (item) {
                    var row = document.createElement('div');
                    row.className = 'p-3 border-bottom kpi-template-item';
                    row.style.cursor = 'pointer';
                    row.textContent = item.kpi_name;
                    row.addEventListener('click', function () {
                      document.querySelector('input[name="subject"]').value = item.kpi_name;
                      document.querySelector('input[name="unit"]').value = item.suggested_unit || '';
                      document.querySelector('select[name="direction"]').value = item.suggested_direction || 'high';
                      var pDropdown = document.querySelector('select[name="perspective"]');
                      $('#kpiTemplateModal').modal('hide');
                      $('#add_form').collapse('show');
                    });
                    row.addEventListener('mouseenter', function () { this.style.background = '#f1f5f9'; });
                    row.addEventListener('mouseleave', function () { this.style.background = ''; });
                    listWrap.appendChild(row);
                  });
                });
            }

            funcSelect.addEventListener('change', function () { loadList(this.value); });
            document.getElementById('btn-open-kpi-template').addEventListener('click', function () {
              loadFunctions();
              $('#kpiTemplateModal').modal('show');
            });
          })();
          </script>
          <?php $attributes = array('name' => 'add_tracking', 'id' => 'xin-form', 'autocomplete' => 'off');?>
          <?php $hidden = array('_user' => 1);?>
          <?php echo form_open('erp/trackgoals/add_tracking', $attributes, $hidden);?>
          <div class="card-body">
            <div class="row">
              <input type="hidden" name="tracking_type" value="0">
              <div class="col-md-4">
                <div class="form-group">
                  <label for="xin_subject"><?php echo lang('Main.xin_subject');?> <span class="text-danger">*</span></label>
                  <input class="form-control" placeholder="<?php echo lang('Main.xin_subject');?>" name="subject" type="text" value="">
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label for="target_achiement"><?php echo lang('Performance.xin_hr_target_achiement');?> <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-vector-square"></i></span></div>
                    <input class="form-control" placeholder="<?php echo lang('Performance.xin_hr_target_achiement');?>" name="target_achiement" type="text" value="">
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label for="start_date"><?php echo lang('Projects.xin_start_date');?> <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input class="form-control date" placeholder="<?php echo lang('Projects.xin_start_date');?>" name="start_date" type="text" value="">
                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label for="end_date"><?php echo lang('Projects.xin_end_date');?> <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input class="form-control date" placeholder="<?php echo lang('Projects.xin_end_date');?>" name="end_date" type="text" value="">
                    <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                  </div>
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label for="description"><?php echo lang('Main.xin_description');?></label>
                  <textarea class="form-control editor" placeholder="<?php echo lang('Main.xin_description');?>" name="description" rows="3" id="description"></textarea>
                </div>
              </div>
              <hr class="w-100 mx-3">
              <div class="col-md-3">
                <div class="form-group">
                  <label>Perspective (BSC)</label>
                  <select class="form-control" name="perspective">
                    <option value="">-- pilih --</option>
                    <option value="finance">Finance</option>
                    <option value="customer">Customer</option>
                    <option value="internal_process">Internal Process</option>
                    <option value="learn_growth">Learn &amp; Growth</option>
                  </select>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label>Level</label>
                  <select class="form-control" name="level">
                    <option value="individu" selected>Individu</option>
                    <option value="division">Division</option>
                    <option value="corporate">Corporate</option>
                  </select>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label>Direction</label>
                  <select class="form-control" name="direction">
                    <option value="high" selected>High is better</option>
                    <option value="low">Low is better</option>
                    <option value="same">Same is better</option>
                  </select>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label>Calculation Method</label>
                  <select class="form-control" name="calculation_method">
                    <option value="average" selected>Average</option>
                    <option value="accumulation">Accumulation</option>
                  </select>
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label>Unit</label>
                  <input class="form-control" placeholder="Barang / Orang / Rupiah / dll" name="unit" type="text" value="">
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="reset" class="btn btn-light" href="#add_form" data-toggle="collapse" aria-expanded="true"><?php echo lang('Main.xin_reset');?></button>
            &nbsp;
            <button type="submit" class="btn btn-primary"><?php echo lang('Main.xin_save');?></button>
          </div>
        </div>
        <?php echo form_close(); ?> </div>
    </div>
  </div>
</div>
<?php } ?>
<div class="card user-profile-list">
  <div class="card-header">
    <h5>
      <?= lang('Main.xin_list_all');?>
      <?= lang('Dashboard.xin_hr_goal_tracking');?>
    </h5>
    <?php if(in_array('tracking2',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
    <div class="card-header-right"> <a  data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn waves-effect waves-light btn-primary btn-sm m-0"> <i data-feather="plus"></i>
      <?= lang('Main.xin_add_new');?>
      </a> </div>
    <?php } ?>
  </div>
  <div class="card-body">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table">
        <thead>
          <tr>
            <th><?php echo lang('Main.xin_subject');?></th>
            <th><i class="fa fa-calendar"></i> <?php echo lang('Projects.xin_start_date');?></th>
            <th><i class="fa fa-calendar"></i> <?php echo lang('Projects.xin_end_date');?></th>
            <th><?php echo lang('Performance.xin_goal_rating');?></th>
            <th><?php echo lang('Projects.dashboard_xin_progress');?></th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>

<!-- ═══════════ Tahap 7: Assign Owner ke Goal ═══════════ -->
<div class="card mt-3">
  <div class="card-header">
    <h5><i data-feather="users"></i> Assign Owner ke Goal</h5>
  </div>
  <div class="card-body">
    <div id="ao-alert"></div>
    <div class="form-row">
      <div class="col-md-4">
        <label class="small text-muted mb-1">Goal</label>
        <select id="ao-goal" class="form-control" data-plugin="select_hrm" data-placeholder="-- pilih goal --">
          <option value="">-- pilih goal --</option>
          <?php foreach ($all_goals_list as $gl): ?>
            <option value="<?= $gl['tracking_id'] ?>" data-start="<?= $gl['start_date'] ?>" data-end="<?= $gl['end_date'] ?>"><?= esc($gl['subject']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="small text-muted mb-1">Owner (staff)</label>
        <select id="ao-owner" class="form-control" data-plugin="select_hrm" data-placeholder="-- pilih staff --">
          <option value="">-- pilih staff --</option>
          <?php foreach ($owner_staff_list as $s): ?>
            <option value="<?= $s['user_id'] ?>"><?= esc($s['first_name'].' '.$s['last_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="small text-muted mb-1">Frequency</label>
        <select id="ao-frequency" class="form-control">
          <option value="daily">Daily</option>
          <option value="monthly" selected>Monthly</option>
          <option value="quarterly">Quarterly</option>
          <option value="semi_annual">Semi Annual</option>
          <option value="annual">Annual</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="small text-muted mb-1">Year</label>
        <input type="number" id="ao-year" class="form-control" value="<?= date('Y') ?>">
      </div>
    </div>

    <div id="ao-target-section">
      <hr>
      <div class="form-row">
        <div class="col-md-4">
          <label class="font-weight-bold">Target (isi 1x, otomatis ngisi semua form aktif)</label>
          <input type="text" id="ao-target-master" class="form-control rupiah-format" placeholder="Misal 10.000">
          <small class="text-muted">Tiap kolom tetap bisa diedit manual kalau ada yang beda.</small>
        </div>
        <div class="col-md-4" id="ao-total-container">
          <label class="font-weight-bold">Total Target Accumulation</label>
          <input type="text" id="ao-target-total" class="form-control" disabled placeholder="0">
        </div>
      </div>

      <!-- MONTHLY UI -->
      <div id="ao-monthly-ui">
        <label class="font-weight-bold mt-3" id="ao-monthly-label">Target per Bulan</label>
        <div class="row" id="ao-month-container">
          <?php $bulan = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']; ?>
          <?php foreach ($bulan as $idx => $bl): ?>
            <div class="col-md-2 mb-2 ao-month-block" id="ao-month-block-<?= $idx+1 ?>">
              <label class="small text-muted mb-1"><?= $bl ?></label>
              <input type="text" class="form-control ao-target-month rupiah-format" data-month="<?= $idx+1 ?>" placeholder="0">
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- DAILY UI -->
      <div id="ao-daily-ui" style="display:none;">
        <label class="font-weight-bold mt-3">Target Harian</label>
        <div id="ao-daily-container"></div>
      </div>
    </div>

    <button type="button" id="ao-save-btn" class="btn btn-primary mt-2">Simpan Assignment</button>

    <hr>
    <label class="font-weight-bold">Owner yang Sudah Di-assign</label>
    <div id="ao-current-owners"><span class="text-muted">Pilih goal dulu di atas.</span></div>
  </div>
</div>

  </div>
</div>

<script>
(function () {
  var csrfTokenName = '<?= csrf_token() ?>';
  var csrfHash      = '<?= csrf_hash() ?>';

  // ── Format angka ala Rupiah: 10000000 -> "10.000.000" ──
  function formatRupiah(value) {
    var raw = String(value).replace(/[^0-9]/g, '');
    if (raw === '') return '';
    return raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }
  function unformatRupiah(value) {
    return String(value).replace(/[^0-9]/g, '');
  }

  // pasang format otomatis ke semua input ber-class rupiah-format (termasuk yang nanti ditambah)
  document.addEventListener('input', function (e) {
    if (e.target.classList && e.target.classList.contains('rupiah-format')) {
      var cursorFromEnd = e.target.value.length - e.target.selectionStart;
      e.target.value = formatRupiah(e.target.value);
      var pos = e.target.value.length - cursorFromEnd;
      e.target.setSelectionRange(pos, pos);
    }
  });

  function recalcTotal() {
    var total = 0;
    var freq = document.getElementById('ao-frequency').value;
    var selector = freq === 'daily' ? '.ao-target-daily' : '.ao-target-month';
    
    document.querySelectorAll(selector).forEach(function (inp) {
      if (inp.closest('.ao-month-block') && inp.closest('.ao-month-block').style.display === 'none') return;
      total += parseInt(unformatRupiah(inp.value) || '0', 10);
    });
    document.getElementById('ao-target-total').value = formatRupiah(total);
  }

  // ketik di Target master -> otomatis ngisi semua aktif
  document.getElementById('ao-target-master').addEventListener('input', function () {
    var val = this.value;
    var freq = document.getElementById('ao-frequency').value;
    var selector = freq === 'daily' ? '.ao-target-daily:not([disabled])' : '.ao-target-month';

    document.querySelectorAll(selector).forEach(function (inp) {
      if (freq === 'daily') {
        if (inp.getAttribute('data-weekend') === '1') {
          inp.value = ''; // jangan isi otomatis untuk weekend
        } else {
          inp.value = unformatRupiah(val);
        }
      } else if (inp.closest('.ao-month-block') && inp.closest('.ao-month-block').style.display !== 'none') {
        inp.value = val;
      }
    });
    recalcTotal();
  });

  // kalau salah satu diedit manual, total ikut update
  document.addEventListener('input', function (e) {
    if (e.target.classList && (e.target.classList.contains('ao-target-month') || e.target.classList.contains('ao-target-daily'))) {
      recalcTotal();
    }
  });

  window.currentOffDays = [0, 6];
  
  function showAlert(type, message) {
    var cls = type === 'ok' ? 'alert-success' : 'alert-danger';
    document.getElementById('ao-alert').innerHTML = '<div class="alert ' + cls + '">' + message + '</div>';
  }

  function loadOwners(trackingId) {
    var wrap = document.getElementById('ao-current-owners');
    if (!trackingId) { wrap.innerHTML = '<span class="text-muted">Pilih goal dulu di atas.</span>'; return; }
    wrap.innerHTML = '<span class="text-muted">Memuat...</span>';
    fetch('<?= site_url('erp/trackgoals/get_owners_for_goal') ?>?tracking_id=' + trackingId)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.owners.length) { wrap.innerHTML = '<span class="text-muted">Belum ada owner di-assign.</span>'; return; }
        var html = '<table class="table table-sm"><thead><tr><th>Staff</th><th>Frequency</th><th></th></tr></thead><tbody>';
        data.owners.forEach(function (o) {
          html += '<tr><td>' + o.owner_name + '</td><td>' + o.frequency + '</td><td><a href="<?= site_url('erp/trackgoals/delete_owner') ?>/' + o.id + '" class="text-danger" onclick="return confirm(\'Hapus owner ini dari goal? Semua data target/actual miliknya di goal ini ikut terhapus.\')">Hapus</a></td></tr>';
        });
        html += '</tbody></table>';
        wrap.innerHTML = html;
      });
  }

  function updateMonthVisibility() {
    var goalSelect = document.getElementById('ao-goal');
    if (!goalSelect.value) {
      document.querySelectorAll('.ao-month-block').forEach(function(el) { el.style.display = 'block'; });
      return;
    }
    
    var opt = goalSelect.options[goalSelect.selectedIndex];
    var startStr = opt.getAttribute('data-start');
    var endStr = opt.getAttribute('data-end');
    
    var selYear = parseInt(document.getElementById('ao-year').value, 10) || new Date().getFullYear();
    var freq = document.getElementById('ao-frequency').value;

    var startParts = startStr.split('-');
    var startYear = parseInt(startParts[0], 10);
    var startMonth = parseInt(startParts[1], 10);
    var startDay = parseInt(startParts[2], 10);
    
    var endParts = endStr.split('-');
    var endYear = parseInt(endParts[0], 10);
    var endMonth = parseInt(endParts[1], 10);
    var endDay = parseInt(endParts[2], 10);
    
    var monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    var activeMonths = [];

    document.querySelectorAll('.ao-month-block').forEach(function(el) {
      var m = parseInt(el.querySelector('input').getAttribute('data-month'), 10);
      var show = false;
      
      if (selYear > startYear && selYear < endYear) {
        show = true;
      } else if (selYear === startYear && selYear === endYear) {
        if (m >= startMonth && m <= endMonth) show = true;
      } else if (selYear === startYear && selYear < endYear) {
        if (m >= startMonth) show = true;
      } else if (selYear > startYear && selYear === endYear) {
        if (m <= endMonth) show = true;
      }
      
      if (show) {
        el.style.display = 'block';
        activeMonths.push(m);
      } else {
        el.style.display = 'none';
        el.querySelector('input').value = '';
      }
    });
    
    if (freq === 'daily') {
      document.getElementById('ao-monthly-ui').style.display = 'none';
      document.getElementById('ao-daily-ui').style.display = 'block';
      
      var dailyHtml = '';
      activeMonths.forEach(function(m) {
        dailyHtml += '<h6 class="mt-2 border-bottom pb-1">' + monthNames[m-1] + ' ' + selYear + '</h6><div class="row">';
        var daysInMonth = new Date(selYear, m, 0).getDate();
        for (var d = 1; d <= daysInMonth; d++) {
           var currentDate = new Date(selYear, m - 1, d);
           var dayOfWeek = currentDate.getDay();
           var isWeekend = window.currentOffDays.includes(dayOfWeek);
           
           var isBeforeStart = (selYear < startYear) || (selYear === startYear && m < startMonth) || (selYear === startYear && m === startMonth && d < startDay);
           var isAfterEnd = (selYear > endYear) || (selYear === endYear && m > endMonth) || (selYear === endYear && m === endMonth && d > endDay);
           var isDisabled = isBeforeStart || isAfterEnd;
           
           var disabledAttr = isDisabled ? 'disabled title="Di luar rentang goal"' : '';
           var labelClass = isWeekend ? 'small font-weight-bold text-danger mb-0' : 'small text-muted mb-0';
           var inputClass = isWeekend ? 'bg-light text-danger' : '';
           var weekendAttr = isWeekend ? 'data-weekend="1"' : 'data-weekend="0"';
           var titleAttr = isWeekend ? (isDisabled ? disabledAttr : 'title="Weekend (Hari Libur)"') : disabledAttr;
           
           dailyHtml += '<div class="col-md-1 col-2 mb-2"><label class="' + labelClass + '" ' + titleAttr + '>' + d + '</label><input type="number" class="form-control form-control-sm ao-target-daily p-1 text-center ' + inputClass + '" data-month="'+m+'" data-day="'+d+'" ' + weekendAttr + ' ' + disabledAttr + ' placeholder="0"></div>';
        }
        dailyHtml += '</div>';
      });
      document.getElementById('ao-daily-container').innerHTML = dailyHtml;
    } else {
      document.getElementById('ao-monthly-ui').style.display = 'block';
      document.getElementById('ao-daily-ui').style.display = 'none';
      document.getElementById('ao-monthly-label').textContent = 'Target per Bulan';
    }
    
    recalcTotal();
  }

  $('#ao-goal').on('change', function () { 
    updateMonthVisibility();
    loadOwners(this.value); 
  });
  
  $('#ao-owner').on('change', function () {
    var userId = this.value;
    if (!userId) return;
    fetch('<?= site_url('erp/trackgoals/get_user_shift_days') ?>?user_id=' + userId + '&_t=' + Date.now())
      .then(function(r) { return r.json(); })
      .then(function(data) {
         if(data.status === 'ok') {
            window.currentOffDays = data.off_days;
            updateMonthVisibility();
         }
      });
  });
  
  $('#ao-year').on('input change', updateMonthVisibility);
  $('#ao-frequency').on('change', updateMonthVisibility);
  
  updateMonthVisibility(); // run on load

  document.getElementById('ao-save-btn').addEventListener('click', function () {
    var goalId = document.getElementById('ao-goal').value;
    var ownerId = document.getElementById('ao-owner').value;
    if (!goalId || !ownerId) { showAlert('error', 'Pilih Goal dan Owner dulu.'); return; }

    var payload = new URLSearchParams();
    payload.set('tracking_id', goalId);
    payload.set('owner_id', ownerId);
    var freq = document.getElementById('ao-frequency').value;
    payload.set('frequency', freq);
    payload.set('year', document.getElementById('ao-year').value);
    
    if (freq === 'daily') {
      document.querySelectorAll('.ao-target-daily').forEach(function (inp) {
        if (inp.value !== '') {
          var m = inp.dataset.month;
          var d = inp.dataset.day;
          payload.set('daily_targets[' + m + '][' + d + ']', unformatRupiah(inp.value));
        }
      });
    } else {
      document.querySelectorAll('.ao-target-month').forEach(function (inp) {
        if (inp.value !== '' && inp.closest('.ao-month-block').style.display !== 'none') {
           payload.set('targets[' + inp.dataset.month + ']', unformatRupiah(inp.value));
        }
      });
    }
    payload.set(csrfTokenName, csrfHash);

    fetch('<?= site_url('erp/trackgoals/assign_owner') ?>', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
      body: payload.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        showAlert(data.status, data.message);
        if (data.status === 'ok') loadOwners(goalId);
      });
  });
  // ── Auto Reload Dropdown Goal setelah Insert (Listen ke Datatable) ──
  $('#xin_table').on('draw.dt', function () {
    fetch('<?= site_url('erp/trackgoals/get_all_goals_json') ?>')
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if(data.status === 'ok') {
          var goalSelect = document.getElementById('ao-goal');
          var currentVal = goalSelect.value;
          goalSelect.innerHTML = '<option value="">-- pilih goal --</option>';
          data.goals.forEach(function(g) {
            var opt = document.createElement('option');
            opt.value = g.tracking_id;
            opt.dataset.start = g.start_date;
            opt.dataset.end = g.end_date;
            opt.textContent = g.subject;
            goalSelect.appendChild(opt);
          });
          goalSelect.value = currentVal;
          if ($(goalSelect).hasClass('select2-hidden-accessible')) {
             $(goalSelect).trigger('change.select2'); 
          }
        }
      });
  });

})();
</script>
