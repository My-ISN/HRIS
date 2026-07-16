<!-- Visual Dashboard: Web Tracking & Telemetri -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<style>
  /* Premium Web Telemetry Styling */
  .web-stat-card { 
    background: #fff; 
    border-radius: 12px; 
    padding: 16px 20px; 
    box-shadow: 0 1px 5px rgba(0,0,0,.07); 
    border: none; 
    min-height: 105px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    transition: transform 0.2s, box-shadow 0.2s;
  }
  .web-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,.09);
  }
  .web-stat-label { 
    font-size: 11px; 
    color: #8492a6; 
    font-weight: 600; 
    text-transform: uppercase; 
    letter-spacing: 0.5px;
  }
  .web-stat-value { 
    font-size: 22px; 
    font-weight: 700; 
    margin-top: 4px; 
    line-height: 1.2;
  }
  .web-stat-sub { 
    font-size: 11px; 
    color: #8492a6; 
    margin-top: 2px; 
  }

  .metrics-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
    background: #fff;
    overflow: hidden;
  }
  
  .online-indicator {
    display: inline-block;
    width: 10px;
    height: 10px;
    background-color: #10b981;
    border-radius: 50%;
    margin-right: 6px;
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    animation: pulse-green 2s infinite;
  }
  @keyframes pulse-green {
    0% {
      transform: scale(0.95);
      box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    }
    70% {
      transform: scale(1);
      box-shadow: 0 0 0 8px rgba(16, 185, 129, 0);
    }
    100% {
      transform: scale(0.95);
      box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
    }
  }

  .text-gradient-purple {
    background: linear-gradient(135deg, #7e57c2, #6366f1);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }
  .text-gradient-cyan {
    background: linear-gradient(135deg, #06b6d4, #3b82f6);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }
  .text-gradient-red {
    background: linear-gradient(135deg, #f43f5e, #e11d48);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }
  .url-tag {
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 20px;
    background: rgba(99, 102, 241, 0.1);
    color: #4f46e5;
    word-break: break-all;
  }
  .browser-tag {
    font-size: 11px;
    font-weight: 500;
    padding: 2px 6px;
    border-radius: 4px;
    background: #f1f5f9;
    color: #475569;
  }
  .user-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
    border: 1.5px solid #e2e8f0;
  }
  
  .error-trace {
    font-family: monospace;
    font-size: 11px;
    background: #f8fafc;
    border-left: 3px solid #ef4444;
    padding: 10px;
    max-height: 150px;
    overflow-y: auto;
    white-space: pre-wrap;
    border-radius: 4px;
  }

  #webTrackingTabs.step-anchor {
    display: flex;
    border-bottom: 1.5px solid #f1f5f9;
  }
  #webTrackingTabs.step-anchor .nav-item {
    flex: 1;
    text-align: center;
    transition: all 0.2s ease-in-out;
  }
  #webTrackingTabs.step-anchor .nav-link {
    border: none !important;
    border-bottom: 3px solid transparent !important;
    background: transparent !important;
    padding: 16px 12px;
    color: #64748b;
    border-radius: 0;
    transition: all 0.15s ease-in-out;
  }
  #webTrackingTabs.step-anchor .nav-link:hover {
    background: #f8fafc !important;
    color: #334155;
  }
  #webTrackingTabs.step-anchor .nav-link.active {
    color: #6366f1 !important;
    border-bottom: 3px solid #6366f1 !important;
  }
  #webTrackingTabs.step-anchor .nav-link .feather {
    font-size: 15px;
    margin-right: 6px;
    vertical-align: middle;
  }
</style>

<!-- Title Header -->
<div class="row mb-3">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h4 class="mb-0" style="font-weight:700;color:#1a202c;">
        <?= lang('Telemetry.title_web_tracking') ?>
      </h4>
    </div>
  </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
  <div class="col-xl col-md-6 mb-2">
    <div class="web-stat-card" style="border-left: 3px solid #10b981;">
      <div class="web-stat-label"><?= lang('Telemetry.online_users_web') ?></div>
      <div class="web-stat-value text-success" id="live-online-count"><?= $online_users ?></div>
      <div class="web-stat-sub"><?= lang('Telemetry.active_3_mins') ?></div>
    </div>
  </div>
  <div class="col-xl col-md-6 mb-2">
    <div class="web-stat-card" style="border-left: 3px solid #6366f1;">
      <div class="web-stat-label"><?= lang('Telemetry.total_web_sessions') ?></div>
      <div class="web-stat-value text-primary"><?= number_format($total_sessions) ?></div>
      <div class="web-stat-sub"><?= lang('Telemetry.total_sessions_sub') ?></div>
    </div>
  </div>
  <div class="col-xl col-md-6 mb-2">
    <div class="web-stat-card" style="border-left: 3px solid #3b82f6;">
      <div class="web-stat-label"><?= lang('Telemetry.avg_session_duration') ?></div>
      <div class="web-stat-value text-info"><?= $avg_session_duration_min ?> <span style="font-size: 13px; font-weight: normal;"><?= lang('Telemetry.minute') ?></span></div>
      <div class="web-stat-sub"><?= lang('Telemetry.user_activity_sub') ?></div>
    </div>
  </div>
  <div class="col-xl col-md-6 mb-2">
    <div class="web-stat-card" style="border-left: 3px solid #06b6d4;">
      <div class="web-stat-label"><?= lang('Telemetry.avg_page_load') ?></div>
      <div class="web-stat-value text-gradient-cyan"><?= number_format($avg_page_load_ms) ?> <span style="font-size: 13px; font-weight: normal;">ms</span></div>
      <div class="web-stat-sub"><?= lang('Telemetry.page_load_sub') ?></div>
    </div>
  </div>
  <div class="col-xl col-md-6 mb-2">
    <div class="web-stat-card" style="border-left: 3px solid #ef4444;">
      <div class="web-stat-label"><?= lang('Telemetry.js_errors_detected') ?></div>
      <div class="web-stat-value text-danger"><?= $total_errors ?></div>
      <div class="web-stat-sub"><?= lang('Telemetry.js_errors_sub') ?></div>
    </div>
  </div>
</div>

<!-- Navigation Tabs -->
<div class="row mb-3">
  <div class="col-12">
    <div class="card" style="border-radius:12px; border:none; box-shadow:0 1px 4px rgba(0,0,0,.06);">
      <div class="card-body p-0">
        <ul class="nav nav-tabs step-anchor" id="webTrackingTabs" role="tablist" style="border:none;">
          <li class="nav-item">
            <a class="nav-link active" id="realtime-tab" data-toggle="tab" href="#realtime" role="tab" aria-controls="realtime" aria-selected="true">
              <i class="feather icon-radio" style="color: #10b981;"></i>
              <strong><?= lang('Telemetry.realtime_activity') ?></strong>
              <div class="text-muted small" style="font-size:10px; margin-top:2px;"><?= lang('Telemetry.online_users_active_pages') ?></div>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="performance-tab" data-toggle="tab" href="#performance" role="tab" aria-controls="performance" aria-selected="false">
              <i class="feather icon-trending-up" style="color: #06b6d4;"></i>
              <strong><?= lang('Telemetry.trends_performance') ?></strong>
              <div class="text-muted small" style="font-size:10px; margin-top:2px;"><?= lang('Telemetry.load_times_slowest') ?></div>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="health-tab" data-toggle="tab" href="#health" role="tab" aria-controls="health" aria-selected="false">
              <i class="feather icon-activity" style="color: #e11d48;"></i>
              <strong><?= lang('Telemetry.js_error_log') ?></strong>
              <div class="text-muted small" style="font-size:10px; margin-top:2px;"><?= lang('Telemetry.frontend_crashes') ?></div>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </div>
</div>

<!-- Tab Contents -->
<div class="tab-content" id="webTrackingTabContent">

  <!-- TAB 1: REALTIME & AKTIVITAS -->
  <div class="tab-pane fade show active" id="realtime" role="tabpanel" aria-labelledby="realtime-tab">
    <div class="row">
      <!-- Left column: Live URL list & Online Users Detail Table -->
      <div class="col-lg-8">
        
        <!-- Popular URLs (Live) -->
        <div class="card metrics-card mb-4">
          <div class="card-header bg-white py-3 border-bottom-0">
            <h6 class="m-0 font-weight-bold text-primary"><span class="online-indicator"></span><?= lang('Telemetry.live_opened_pages') ?></h6>
          </div>
          <div class="card-body py-1">
            <div id="live-features-container">
              <?php if (empty($current_features)): ?>
                <p class="text-center text-muted py-5"><?= lang('Telemetry.no_active_users') ?></p>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table table-borderless table-striped">
                    <thead>
                      <tr>
                        <th><?= lang('Telemetry.url_page') ?></th>
                        <th class="text-right"><?= lang('Telemetry.active_users') ?></th>
                      </tr>
                    </thead>
                    <tbody id="live-features-tbody">
                      <?php foreach ($current_features as $cf): ?>
                        <tr>
                          <td><span class="url-tag"><?= esc($cf['current_url']) ?></span></td>
                          <td class="text-right font-weight-bold"><?= $cf['count'] ?> User</td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Online Users Detail Table -->
        <div class="card metrics-card mb-4">
          <div class="card-header bg-white py-3 border-bottom-0">
            <h6 class="m-0 font-weight-bold text-primary"><?= lang('Telemetry.online_users_list_detail') ?></h6>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-middle" id="online-users-table">
                <thead class="thead-light">
                  <tr>
                    <th><?= lang('Telemetry.user') ?></th>
                    <th><?= lang('Telemetry.browser_os') ?></th>
                    <th><?= lang('Telemetry.staff_client') ?></th>
                    <th><?= lang('Telemetry.ip_location') ?></th>
                    <th><?= lang('Telemetry.last_url') ?></th>
                    <th><?= lang('Telemetry.last_ping') ?></th>
                  </tr>
                </thead>
                <tbody id="online-users-tbody">
                  <?php if (empty($online_users_list)): ?>
                    <tr>
                      <td colspan="6" class="text-center text-muted py-4"><?= lang('Telemetry.no_online_users') ?></td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($online_users_list as $user): ?>
                      <?php
                        $role = empty($user['user_id']) ? 'Guest' : (($user['user_type'] === 'customer') ? 'Client' : 'Staff');
                        $badge_class = 'badge-light-secondary';
                        if ($role === 'Staff') {
                            $badge_class = 'badge-light-success';
                        } elseif ($role === 'Client') {
                            $badge_class = 'badge-light-info';
                        }
                      ?>
                      <tr>
                        <td>
                          <div class="d-flex align-items-center">
                            <img class="user-avatar mr-2" src="<?= !empty($user['profile_photo']) ? base_url().'/uploads/users/thumb/'.$user['profile_photo'] : base_url().'/assets/images/user/avatar-1.jpg' ?>" alt="Avatar" onerror="this.onerror=null;this.src='<?= base_url() ?>/assets/images/user/avatar-1.jpg'">
                            <div>
                              <div class="font-weight-bold" style="line-height: 1.2;"><?= $user['first_name'] ? esc($user['first_name'] . ' ' . $user['last_name']) : 'Guest' ?></div>
                              <div class="text-xs text-muted">@<?= esc($user['username'] ?: 'guest') ?></div>
                            </div>
                          </div>
                        </td>
                        <td>
                          <span class="browser-tag"><?= esc($user['browser_name']) ?> v<?= esc($user['browser_version']) ?></span>
                          <div class="text-xs text-secondary mt-1"><?= esc($user['os_name']) ?></div>
                        </td>
                        <td><span class="badge <?= $badge_class ?>"><?= $role ?></span></td>
                        <td>
                          <?= esc($user['ip_address']) ?>
                          <div class="text-xs text-muted"><?= esc($user['location_city']) ? esc($user['location_city'] . ', ' . $user['location_country']) : 'Unknown' ?></div>
                        </td>
                        <td><span class="url-tag"><?= esc($user['current_url'] ?: '/') ?></span></td>
                        <td id="ping-<?= esc($user['session_id']) ?>" data-timestamp="<?= strtotime($user['last_ping']) ?>">
                          <?= timeago(strtotime($user['last_ping'])) ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </div>

      <!-- Right column: Access Locations -->
      <div class="col-lg-4">
        <div class="card metrics-card mb-4">
          <div class="card-header bg-white py-3 border-bottom-0">
            <h6 class="m-0 font-weight-bold text-primary"><?= lang('Telemetry.user_location_live') ?></h6>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-sm table-borderless table-striped">
                <thead>
                  <tr>
                    <th><?= lang('Telemetry.city_country') ?></th>
                    <th class="text-right"><?= lang('Telemetry.sessions') ?></th>
                  </tr>
                </thead>
                <tbody id="live-locations-tbody">
                  <?php if (empty($current_locations)): ?>
                    <tr>
                      <td colspan="2" class="text-center text-muted py-5"><?= lang('Telemetry.no_location_data') ?></td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($current_locations as $loc): ?>
                      <tr>
                        <td>
                          <strong><?= esc($loc['location_city'] ?: 'Unknown') ?></strong>
                           <div class="text-xs text-muted"><?= esc($loc['location_country'] ?: 'Unknown') ?></div>
                        </td>
                        <td class="text-right font-weight-bold text-gradient-purple" style="font-size: 14px;"><?= $loc['count'] ?> <?= lang('Telemetry.sessions') ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 2: TREN & KINERJA HALAMAN -->
  <div class="tab-pane fade" id="performance" role="tabpanel" aria-labelledby="performance-tab">
    <div class="row">
      <!-- DAU and Load Time Charts -->
      <div class="col-xl-8 col-lg-7">
        <div class="card metrics-card mb-4">
          <div class="card-header bg-white py-3 border-bottom-0">
            <h6 class="m-0 font-weight-bold text-primary"><?= lang('Telemetry.dau_trend_title') ?></h6>
          </div>
          <div class="card-body">
            <div id="performance-trend-chart" style="height: 320px;"></div>
          </div>
        </div>
      </div>

      <!-- Slowest Pages List -->
      <div class="col-xl-4 col-lg-5">
        <div class="card metrics-card mb-4" style="min-height: 382px;">
          <div class="card-header bg-white py-3 border-bottom-0">
            <h6 class="m-0 font-weight-bold text-danger"><i class="feather icon-clock mr-2"></i><?= lang('Telemetry.slowest_pages_title') ?></h6>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover table-striped mb-0">
                <thead>
                  <tr class="thead-light">
                    <th><?= lang('Telemetry.url_page') ?></th>
                    <th class="text-right"><?= lang('Telemetry.avg_load') ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($slowest_pages)): ?>
                    <tr><td colspan="2" class="text-center text-muted py-5"><?= lang('Telemetry.no_performance_log') ?></td></tr>
                  <?php else: ?>
                    <?php foreach ($slowest_pages as $sp): ?>
                      <tr>
                        <td>
                          <span class="url-tag text-danger" style="background: rgba(239, 68, 68, 0.05); color: #ef4444;">
                            <?= esc($sp['current_url']) ?>
                          </span>
                          <div class="text-xs text-muted mt-1"><?= lang('Telemetry.views') ?> <?= $sp['load_count'] ?> kali</div>
                        </td>
                        <td class="text-right font-weight-bold text-danger"><?= number_format($sp['avg_load']) ?> ms</td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 3: KESEHATAN & LOG ERROR JS -->
  <div class="tab-pane fade" id="health" role="tabpanel" aria-labelledby="health-tab">
    <div class="row">
      <!-- JS Error Logs Accordion -->
      <div class="col-12">
        <div class="card metrics-card border-left-danger mb-4">
          <div class="card-header bg-white py-3 border-bottom-0">
            <h6 class="m-0 font-weight-bold text-danger"><i class="feather icon-alert-triangle mr-2"></i><?= lang('Telemetry.recent_js_errors') ?></h6>
          </div>
          <div class="card-body">
            <?php if (empty($recent_errors)): ?>
              <div class="text-center py-5 text-muted"><?= lang('Telemetry.no_js_errors_desc') ?></div>
            <?php else: ?>
              <div class="accordion" id="errorAccordion">
                <?php foreach ($recent_errors as $idx => $err): ?>
                  <div class="card mb-2 border" style="border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                    <div class="card-header p-3 bg-light" id="heading-err-<?= $idx ?>">
                      <h6 class="mb-0 d-flex justify-content-between align-items-center">
                        <button class="btn btn-link text-left text-danger font-weight-bold p-0 collapsed" type="button" data-toggle="collapse" data-target="#collapse-err-<?= $idx ?>" aria-expanded="false" aria-controls="collapse-err-<?= $idx ?>" style="text-decoration: none; font-size: 13px; line-height: 1.4;">
                          <i class="feather icon-chevron-right mr-2"></i><?= esc(substr($err['message'], 0, 95)) ?><?= strlen($err['message']) > 95 ? '...' : '' ?>
                        </button>
                        <span class="badge badge-danger" style="font-size: 10px;"><?= date('d M Y, H:i:s', strtotime($err['created_at'])) ?></span>
                      </h6>
                      <div class="text-xs text-muted mt-2 d-flex justify-content-between flex-wrap gap-2">
                        <div>
                          <strong>User:</strong> <?= $err['first_name'] ? esc($err['first_name'] . ' ' . $err['last_name']) : 'Guest' ?> | 
                          <strong>Browser:</strong> <?= esc($err['browser_name']) ?> v<?= esc($err['browser_version']) ?> (<?= esc($err['os_name']) ?>)
                        </div>
                        <div>
                          <strong>Halaman:</strong> <span class="url-tag py-0" style="font-size: 10px;"><?= esc($err['current_url']) ?></span>
                        </div>
                      </div>
                    </div>

                    <div id="collapse-err-<?= $idx ?>" class="collapse" aria-labelledby="heading-err-<?= $idx ?>" data-parent="#errorAccordion">
                      <div class="card-body">
                        <p class="font-weight-bold text-dark mb-1" style="font-size: 11px;"><?= lang('Telemetry.error_message') ?></p>
                        <div class="alert alert-danger text-xs mb-3" style="font-size: 11px; padding: 10px; border-radius: 6px;"><?= esc($err['message']) ?></div>
                        
                        <?php if (!empty($err['stack_trace'])): ?>
                          <p class="font-weight-bold text-dark mb-1" style="font-size: 11px;"><?= lang('Telemetry.stack_trace') ?></p>
                          <div class="error-trace"><?= esc($err['stack_trace']) ?></div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
$(document).ready(function() {
  // ── CHARTS INITIALIZATION ──
  
  var dates = [];
  var dauData = [];
  var speedData = [];

  <?php 
    // Map dates for charts
    $mapped_data = [];
    foreach ($dau_trend as $dt) {
        $mapped_data[$dt['date']]['dau'] = (int)$dt['total'];
    }
    foreach ($speed_trend as $st) {
        $mapped_data[$st['date']]['speed'] = round((float)$st['avg_load'], 0);
    }
    
    ksort($mapped_data);
    foreach ($mapped_data as $date => $vals) {
        $formatted_date = date('d M', strtotime($date));
        $dau = $vals['dau'] ?? 0;
        $speed = $vals['speed'] ?? 0;
        echo "dates.push('$formatted_date');";
        echo "dauData.push($dau);";
        echo "speedData.push($speed);";
    }
  ?>

  var trendOptions = {
    series: [
      { name: 'Pengguna Aktif (DAU)', type: 'column', data: dauData },
      { name: 'Kecepatan Load Halaman (ms)', type: 'line', data: speedData }
    ],
    chart: {
      height: 300,
      type: 'line',
      stacked: false,
      toolbar: { show: false }
    },
    stroke: {
      width: [0, 3],
      curve: 'smooth'
    },
    colors: ['#6366f1', '#06b6d4'],
    plotOptions: {
      bar: {
        columnWidth: '40%',
        borderRadius: 4
      }
    },
    dataLabels: {
      enabled: false
    },
    xaxis: {
      categories: dates
    },
    yaxis: [
      {
        title: { text: "DAU (Jumlah User)" },
        labels: { formatter: function(val) { return Math.round(val); } }
      },
      {
        opposite: true,
        title: { text: "Kecepatan Load (milidetik)" },
        labels: { formatter: function(val) { return Math.round(val) + " ms"; } }
      }
    ],
    tooltip: {
      shared: true,
      intersect: false,
      y: {
        formatter: function (y) {
          if (typeof y !== "undefined") {
            return y;
          }
          return y;
        }
      }
    }
  };

  var trendChart = new ApexCharts(document.querySelector("#performance-trend-chart"), trendOptions);
  trendChart.render();

  // Force chart to fit when switching tabs
  $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
    window.dispatchEvent(new Event('resize'));
  });

  // ── REALTIME AJAX POLLING ──
  setInterval(function() {
    $.ajax({
      url: '<?= site_url("erp/web-tracking/realtime-data") ?>',
      type: 'GET',
      dataType: 'json',
      success: function(data) {
        if (data.error) return;

        // Update online count
        $('#live-online-count').text(data.online_users);

        // Update popular pages list
        var featuresTbody = $('#live-features-tbody');
        if (data.current_features.length === 0) {
          $('#live-features-container').html('<p class="text-center text-muted py-5"><?= lang('Telemetry.no_active_users') ?></p>');
        } else {
          var tbodyContent = '';
          $.each(data.current_features, function(i, cf) {
            tbodyContent += '<tr>' +
              '<td><span class="url-tag">' + escapeHtml(cf.current_url) + '</span></td>' +
              '<td class="text-right font-weight-bold">' + cf.count + ' User</td>' +
              '</tr>';
          });
          
          if (featuresTbody.length) {
            featuresTbody.html(tbodyContent);
          } else {
            var tableHTML = '<div class="table-responsive"><table class="table table-borderless table-striped"><thead><tr><th><?= lang('Telemetry.url_page') ?></th><th class="text-right"><?= lang('Telemetry.active_users') ?></th></tr></thead><tbody id="live-features-tbody">' + tbodyContent + '</tbody></table></div>';
            $('#live-features-container').html(tableHTML);
          }
        }

        // Update locations
        var locationsTbody = $('#live-locations-tbody');
        if (data.current_locations.length === 0) {
          locationsTbody.html('<tr><td colspan="2" class="text-center text-muted py-5"><?= lang('Telemetry.no_location_data') ?></td></tr>');
        } else {
          var locationsContent = '';
          $.each(data.current_locations, function(i, l) {
            var city = l.location_city ? l.location_city : 'Unknown';
            var country = l.location_country ? l.location_country : 'Unknown';
            locationsContent += '<tr>' +
              '<td><strong>' + escapeHtml(city) + '</strong><div class="text-xs text-muted">' + escapeHtml(country) + '</div></td>' +
              '<td class="text-right font-weight-bold text-gradient-purple" style="font-size: 14px;">' + l.count + ' <?= lang('Telemetry.sessions') ?></td>' +
              '</tr>';
          });
          locationsTbody.html(locationsContent);
        }

        // Update User Online List
        var usersTbody = $('#online-users-tbody');
        if (data.online_users_list.length === 0) {
          usersTbody.html('<tr><td colspan="6" class="text-center text-muted py-4"><?= lang('Telemetry.no_online_users') ?></td></tr>');
        } else {
          var usersContent = '';
          $.each(data.online_users_list, function(i, u) {
            var location = u.location_city ? (u.location_city + ', ' + u.location_country) : 'Unknown';
            var current_url = u.current_url ? u.current_url : '/';
            
            var role = u.user_role_label ? u.user_role_label : 'Guest';
            var badgeClass = 'badge-light-secondary';
            if (role === 'Staff') {
              badgeClass = 'badge-light-success';
            } else if (role === 'Client') {
              badgeClass = 'badge-light-info';
            }
            var roleBadge = '<span class="badge ' + badgeClass + '">' + role + '</span>';

            var avatarUrl = u.profile_photo ? '<?= base_url() ?>/uploads/users/thumb/' + u.profile_photo : '<?= base_url() ?>/assets/images/user/avatar-1.jpg';
            usersContent += '<tr>' +
              '<td>' +
                '<div class="d-flex align-items-center">' +
                  '<img class="user-avatar mr-2" src="' + avatarUrl + '" alt="Avatar" onerror="this.onerror=null;this.src=\'<?= base_url() ?>/assets/images/user/avatar-1.jpg\'">' +
                  '<div>' +
                    '<div class="font-weight-bold" style="line-height: 1.2;">' + escapeHtml(u.name) + '</div>' +
                    '<div class="text-xs text-muted">@' + escapeHtml(u.username || 'guest') + '</div>' +
                  '</div>' +
                '</div>' +
              '</td>' +
              '<td><span class="browser-tag">' + escapeHtml(u.browser_name) + ' v' + escapeHtml(u.browser_version) + '</span><div class="text-xs text-secondary mt-1">' + escapeHtml(u.os_name) + '</div></td>' +
              '<td>' + roleBadge + '</td>' +
              '<td>' + escapeHtml(u.ip_address) + '<div class="text-xs text-muted">' + escapeHtml(location) + '</div></td>' +
              '<td><span class="url-tag">' + escapeHtml(current_url) + '</span></td>' +
              '<td id="ping-' + u.session_id + '" data-timestamp="' + Math.floor(new Date(u.last_ping).getTime() / 1000) + '">' + u.time_ago + '</td>' +
              '</tr>';
          });
          usersTbody.html(usersContent);
        }
      }
    });
  }, 15000);

  // Helper to escape HTML characters
  function escapeHtml(text) {
    if (!text) return '';
    return text
         .replace(/&/g, "&amp;")
         .replace(/</g, "&lt;")
         .replace(/>/g, "&gt;")
         .replace(/"/g, "&quot;")
         .replace(/'/g, "&#039;");
  }

  // Update ping "time ago" string client side dynamically every 10 seconds
  setInterval(function() {
    $('[id^="ping-"]').each(function() {
      var ts = $(this).data('timestamp');
      if (ts) {
        $(this).text(timeAgoJs(ts));
      }
    });
  }, 10000);

  function timeAgoJs(timestamp) {
    var diff = Math.floor(Date.now() / 1000) - timestamp;
    if (diff < 5) return '<?= lang('Telemetry.time_just_now') ?>';
    var sec = [
      [12 * 30 * 24 * 60 * 60, '<?= lang('Telemetry.year') ?>'],
      [30 * 24 * 60 * 60, '<?= lang('Telemetry.month') ?>'],
      [24 * 60 * 60, '<?= lang('Telemetry.day') ?>'],
      [60 * 60, '<?= lang('Telemetry.hour') ?>'],
      [60, '<?= lang('Telemetry.minute') ?>'],
      [1, '<?= lang('Telemetry.second') ?>']
    ];
    for (var i = 0; i < sec.length; i++) {
      var secs = sec[i][0];
      var str = sec[i][1];
      var d = diff / secs;
      if (d >= 1) {
        var r = Math.round(d);
        var suffix = '<?= lang('Telemetry.time_suffix_ago') ?>';
        if ('<?= service('request')->getLocale() ?>' === 'en' && r > 1) {
          str += 's';
        }
        return r + ' ' + str + ' ' + suffix;
      }
    }
    return '<?= lang('Telemetry.time_just_now') ?>';
  }
});
</script>
