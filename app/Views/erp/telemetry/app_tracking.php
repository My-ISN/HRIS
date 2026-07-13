<!-- Visual Dashboard: App Tracking & Telemetri -->
<?php
if (!function_exists('timeago')) {
    function timeago($time) {
        $diff = time() - $time;
        if ($diff < 5) { return lang('Telemetry.time_just_now'); }
        $sec = array(
            12 * 30 * 24 * 60 * 60 => lang('Telemetry.year'),
            30 * 24 * 60 * 60 => lang('Telemetry.month'),
            24 * 60 * 60 => lang('Telemetry.day'),
            60 * 60 => lang('Telemetry.hour'),
            60 => lang('Telemetry.minute'),
            1 => lang('Telemetry.second')
        );
        foreach ($sec as $secs => $str) {
            $d = $diff / $secs;
            if ($d >= 1) {
                $r = round($d);
                $suffix = lang('Telemetry.time_suffix_ago');
                if (service('request')->getLocale() === 'en' && $r > 1) {
                    $str .= 's';
                }
                return $r . ' ' . $str . ' ' . $suffix;
            }
        }
        return date('d-m-Y', $time);
    }
}
?>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<style>
  /* CSS Styling matching erp/bugs and premium layout */
  .exp-stat-card { 
    background:#fff; 
    border-radius:12px; 
    padding:16px 20px; 
    box-shadow:0 1px 5px rgba(0,0,0,.07); 
    border: none; 
    min-height: 105px;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  .exp-stat-label { 
    font-size:11px; 
    color:#8492a6; 
    font-weight: 600; 
    text-transform: uppercase; 
    letter-spacing: 0.5px;
  }
  .exp-stat-value { 
    font-size:22px; 
    font-weight:700; 
    margin-top:4px; 
    line-height: 1.2;
  }
  .exp-stat-sub { 
    font-size:11px; 
    color:#8492a6; 
    margin-top:2px; 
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
  .text-gradient-red {
    background: linear-gradient(135deg, #f43f5e, #e11d48);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }
  .feature-tag {
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 20px;
    background: rgba(99, 102, 241, 0.1);
    color: #4f46e5;
  }
  .crash-trace {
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

  /* Custom Tab overrides to fit the step-anchor design */
  #appTrackingTabs.step-anchor {
    display: flex;
    border-bottom: 1.5px solid #f1f5f9;
  }
  #appTrackingTabs.step-anchor .nav-item {
    flex: 1;
    text-align: center;
    transition: all 0.2s ease-in-out;
  }
  #appTrackingTabs.step-anchor .nav-link {
    border: none !important;
    border-bottom: 3px solid transparent !important;
    background: transparent !important;
    padding: 16px 12px;
    color: #64748b;
    border-radius: 0;
    transition: all 0.15s ease-in-out;
  }
  #appTrackingTabs.step-anchor .nav-link:hover {
    background: #f8fafc !important;
    color: #334155;
  }
  #appTrackingTabs.step-anchor .nav-link.active {
    color: #6366f1 !important;
    border-bottom: 3px solid #6366f1 !important;
  }
  #appTrackingTabs.step-anchor .nav-link .feather {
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
        <?= lang('Telemetry.title_app_tracking') ?>
      </h4>
    </div>
  </div>
</div>

<!-- Statistics Overview Cards (Style matching erp/bugs) -->
<div class="row mb-4">
  <div class="col-xl col-md-6 mb-2">
    <div class="exp-stat-card" style="border-left: 3px solid #10b981;">
      <div class="exp-stat-label"><?= lang('Telemetry.online_users') ?></div>
      <div class="exp-stat-value text-success" id="live-online-count"><?= $online_users ?></div>
      <div class="exp-stat-sub"><?= lang('Telemetry.active_3_mins') ?></div>
    </div>
  </div>
  <div class="col-xl col-md-6 mb-2">
    <div class="exp-stat-card" style="border-left: 3px solid #6366f1;">
      <div class="exp-stat-label"><?= lang('Telemetry.sessions_created') ?></div>
      <div class="exp-stat-value text-primary"><?= number_format($total_sessions) ?></div>
      <div class="exp-stat-sub"><?= lang('Telemetry.app_open_sub') ?></div>
    </div>
  </div>
  <div class="col-xl col-md-6 mb-2">
    <div class="exp-stat-card" style="border-left: 3px solid #06b6d4;">
      <div class="exp-stat-label"><?= lang('Telemetry.avg_session_duration') ?></div>
      <div class="exp-stat-value text-info"><?= $avg_session_duration_min ?> <span style="font-size: 13px; font-weight: normal;"><?= lang('Telemetry.minute') ?></span></div>
      <div class="exp-stat-sub"><?= lang('Telemetry.interactions_per_session') ?></div>
    </div>
  </div>
  <div class="col-xl col-md-6 mb-2">
    <div class="exp-stat-card" style="border-left: 3px solid #ef4444;">
      <div class="exp-stat-label"><?= lang('Telemetry.crash_rate') ?></div>
      <div class="exp-stat-value text-danger"><?= $crash_rate ?>%</div>
      <div class="exp-stat-sub"><?= lang('Telemetry.crashes_detected_sub', [$total_crashes]) ?></div>
    </div>
  </div>
</div>

<!-- Tabbed Sub-Navigation Container -->
<div class="row mb-3">
  <div class="col-12">
    <div class="card" style="border-radius:12px; border:none; box-shadow:0 1px 4px rgba(0,0,0,.06);">
      <div class="card-body p-0">
        <ul class="nav nav-tabs step-anchor" id="appTrackingTabs" role="tablist" style="border:none;">
          <li class="nav-item">
            <a class="nav-link active" id="realtime-tab" data-toggle="tab" href="#realtime" role="tab" aria-controls="realtime" aria-selected="true">
              <i class="feather icon-radio" style="color: #10b981;"></i>
              <strong><?= lang('Telemetry.realtime_location') ?></strong>
              <div class="text-muted small" style="font-size:10px; margin-top:2px;"><?= lang('Telemetry.online_users_active_screens') ?></div>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="engagement-tab" data-toggle="tab" href="#engagement" role="tab" aria-controls="engagement" aria-selected="false">
              <i class="feather icon-trending-up" style="color: #6366f1;"></i>
              <strong><?= lang('Telemetry.trends_downloads') ?></strong>
              <div class="text-muted small" style="font-size:10px; margin-top:2px;"><?= lang('Telemetry.engagement_downloads') ?></div>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="health-tab" data-toggle="tab" href="#health" role="tab" aria-controls="health" aria-selected="false">
              <i class="feather icon-activity" style="color: #e11d48;"></i>
              <strong><?= lang('Telemetry.health_crash_logs') ?></strong>
              <div class="text-muted small" style="font-size:10px; margin-top:2px;"><?= lang('Telemetry.crash_stack_traces') ?></div>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </div>
</div>

<!-- <!-- Tab Contents -->
<div class="tab-content" id="appTrackingTabContent">
  
  <!-- TAB 1: REALTIME & LOKASI -->
  <div class="tab-pane fade show active" id="realtime" role="tabpanel" aria-labelledby="realtime-tab">
     <div class="row">
       <!-- Left side: Live Features & Live Users Table -->
       <div class="col-lg-8">
         
         <!-- Live Features -->
         <div class="card metrics-card mb-4">
           <div class="card-header bg-white py-3 border-bottom-0">
             <h6 class="m-0 font-weight-bold text-primary"><span class="online-indicator"></span><?= lang('Telemetry.popular_features_live') ?></h6>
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
                         <th><?= lang('Telemetry.feature_screen') ?></th>
                         <th class="text-right"><?= lang('Telemetry.users_accessing') ?></th>
                       </tr>
                     </thead>
                     <tbody id="live-features-tbody">
                       <?php foreach ($current_features as $cf): ?>
                         <tr>
                           <td><span class="feature-tag"><?= esc($cf['current_feature']) ?></span></td>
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

         <!-- Live Users List -->
         <div class="card metrics-card mb-4">
           <div class="card-header bg-white py-3 border-bottom-0">
             <h6 class="m-0 font-weight-bold text-primary"><?= lang('Telemetry.online_app_users_detail') ?></h6>
           </div>
           <div class="card-body">
             <div class="table-responsive">
               <table class="table table-hover align-middle" id="online-users-table">
                 <thead class="thead-light">
                   <tr>
                     <th><?= lang('Telemetry.user') ?></th>
                     <th><?= lang('Telemetry.device_os') ?></th>
                     <th><?= lang('Telemetry.app_version_label') ?></th>
                     <th><?= lang('Telemetry.ip_location') ?></th>
                     <th><?= lang('Telemetry.current_screen') ?></th>
                     <th><?= lang('Telemetry.battery') ?></th>
                     <th><?= lang('Telemetry.last_ping') ?></th>
                   </tr>
                 </thead>
                 <tbody id="online-users-tbody">
                   <?php if (empty($online_users_list)): ?>
                     <tr>
                       <td colspan="7" class="text-center text-muted py-4"><?= lang('Telemetry.no_online_users') ?></td>
                     </tr>
                   <?php else: ?>
                     <?php foreach ($online_users_list as $user): ?>
                       <tr>
                         <td>
                           <strong><?= $user['first_name'] ? esc($user['first_name'] . ' ' . $user['last_name']) : 'Guest' ?></strong>
                           <div class="text-xs text-muted">@<?= esc($user['username'] ?: 'guest') ?></div>
                         </td>
                         <td>
                           <?= esc($user['device_model']) ?>
                           <div class="text-xs text-secondary"><?= esc($user['os_name']) ?> v<?= esc($user['os_version']) ?></div>
                         </td>
                         <td><span class="badge badge-light-primary"><?= esc($user['app_version']) ?></span></td>
                         <td>
                           <?= esc($user['ip_address']) ?>
                           <div class="text-xs text-muted"><?= esc($user['location_city']) ? esc($user['location_city'] . ', ' . $user['location_country']) : 'Unknown' ?></div>
                         </td>
                         <td><span class="feature-tag"><?= esc($user['current_feature'] ?: 'Dashboard') ?></span></td>
                         <td>
                           <?php if ($user['battery_end'] !== null): ?>
                             <div class="d-flex align-items-center">
                               <span class="mr-1"><?= $user['battery_end'] ?>%</span>
                               <i class="feather icon-battery text-<?= $user['battery_end'] < 20 ? 'danger' : 'success' ?>" style="font-size: 14px;"></i>
                             </div>
                           <?php else: ?>
                             -
                           <?php endif; ?>
                         </td>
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

       <!-- Right side: Live Access Locations -->
       <div class="col-lg-4">
         <div class="card metrics-card mb-4">
           <div class="card-header bg-white py-3 border-bottom-0">
             <h6 class="m-0 font-weight-bold text-primary"><?= lang('Telemetry.live_user_location') ?></h6>
           </div>
           <div class="card-body">
             <div class="table-responsive">
               <table class="table table-sm table-borderless table-striped">
                 <thead>
                   <tr>
                     <th><?= lang('Telemetry.city_country') ?></th>
                     <th class="text-right"><?= lang('Telemetry.access_count') ?></th>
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

  <!-- TAB 2: TREN & ENGAGEMENT -->
  <div class="tab-pane fade" id="engagement" role="tabpanel" aria-labelledby="engagement-tab">
    <div class="row">
      <!-- DAU & Download Line Chart -->
      <div class="col-xl-8 col-lg-7">
        <div class="card metrics-card mb-4">
          <div class="card-header bg-white py-3 border-bottom-0">
            <h6 class="m-0 font-weight-bold text-primary"><?= lang('Telemetry.dau_downloads_trend') ?></h6>
          </div>
          <div class="card-body">
            <div id="activity-trend-chart" style="height: 320px;"></div>
          </div>
        </div>
      </div>

      <!-- APK Downloads distribution -->
      <div class="col-xl-4 col-lg-5">
        <div class="card metrics-card mb-4">
          <div class="card-header bg-white py-3 border-bottom-0">
            <h6 class="m-0 font-weight-bold text-primary"><?= lang('Telemetry.apk_downloads_per_version') ?></h6>
          </div>
          <div class="card-body">
            <?php if (empty($version_downloads)): ?>
              <div class="text-center py-5 text-muted"><?= lang('Telemetry.no_apk_downloads') ?></div>
            <?php else: ?>
              <div id="downloads-donut-chart" style="height: 250px;"></div>
              <div class="mt-2 text-center text-xs">
                <?php foreach ($version_downloads as $vd): ?>
                  <span class="mr-2"><i class="fas fa-circle text-primary"></i> v<?= esc($vd['version']) ?> (<?= $vd['total'] ?>)</span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 3: KESEHATAN & LOG CRASH -->
  <div class="tab-pane fade" id="health" role="tabpanel" aria-labelledby="health-tab">
    
    <!-- Secondary Small Stats Row -->
    <div class="row mb-3">
      <div class="col-md-4 mb-2">
        <div class="exp-stat-card" style="border-left: 3px solid #7e57c2; border-radius: 8px;">
          <div class="exp-stat-label"><?= lang('Telemetry.avg_boot_time') ?></div>
          <div class="exp-stat-value text-gradient-purple"><?= $avg_loading_time_ms ?> ms</div>
          <div class="exp-stat-sub"><?= lang('Telemetry.startup_load_sub') ?></div>
        </div>
      </div>
      <div class="col-md-4 mb-2">
        <div class="exp-stat-card" style="border-left: 3px solid #06b6d4; border-radius: 8px;">
          <div class="exp-stat-label"><?= lang('Telemetry.avg_rss_memory') ?></div>
          <div class="exp-stat-value text-info"><?= $avg_memory_used_mb ?> MB</div>
          <div class="exp-stat-sub"><?= lang('Telemetry.ram_usage_sub') ?></div>
        </div>
      </div>
      <div class="col-md-4 mb-2">
        <div class="exp-stat-card" style="border-left: 3px solid #ef4444; border-radius: 8px;">
          <div class="exp-stat-label"><?= lang('Telemetry.total_crashes') ?></div>
          <div class="exp-stat-value text-danger"><?= $total_crashes ?></div>
          <div class="exp-stat-sub"><?= lang('Telemetry.crashes_count_sub') ?></div>
        </div>
      </div>
    </div>

    <div class="row">
      <!-- Crash Logs list accordion (like system_logs.php accordion) -->
      <div class="col-lg-7">
        <div class="card metrics-card mb-4 border-left-danger">
          <div class="card-header bg-white py-3 border-bottom-0">
            <h6 class="m-0 font-weight-bold text-danger"><i class="feather icon-alert-octagon mr-2"></i><?= lang('Telemetry.recent_crashes_title') ?></h6>
          </div>
          <div class="card-body">
            <?php if (empty($recent_crashes)): ?>
              <div class="text-center py-5 text-muted"><?= lang('Telemetry.no_crashes_desc') ?></div>
            <?php else: ?>
              <div class="accordion" id="crashAccordion">
                <?php foreach ($recent_crashes as $index => $crash): ?>
                  <div class="card mb-2 border" style="border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                    <div class="card-header p-3 bg-light" id="heading-<?= $index ?>">
                      <h6 class="mb-0 d-flex justify-content-between align-items-center">
                        <button class="btn btn-link text-left text-danger font-weight-bold p-0 collapsed" type="button" data-toggle="collapse" data-target="#collapse-<?= $index ?>" aria-expanded="false" aria-controls="collapse-<?= $index ?>" style="text-decoration: none;">
                          <i class="feather icon-chevron-right mr-2"></i><?= esc(substr($crash['message'], 0, 70)) ?><?= strlen($crash['message']) > 70 ? '...' : '' ?>
                        </button>
                        <span class="badge badge-danger" style="font-size: 10px;"><?= date('d M Y, H:i', strtotime($crash['created_at'])) ?></span>
                      </h6>
                      <div class="text-xs text-muted mt-1">
                        User: <?= $crash['first_name'] ? esc($crash['first_name'] . ' ' . $crash['last_name']) : 'Guest' ?> | 
                        Device: <?= esc($crash['device_model']) ?> (<?= esc($crash['os_name']) ?> v<?= esc($crash['os_version']) ?>)
                      </div>
                    </div>

                    <div id="collapse-<?= $index ?>" class="collapse" aria-labelledby="heading-<?= $index ?>" data-parent="#crashAccordion">
                      <div class="card-body">
                        <p class="font-weight-bold text-dark mb-1" style="font-size: 11px;">Message:</p>
                        <div class="alert alert-warning text-xs mb-3" style="font-size: 11px; padding: 10px; border-radius: 6px;"><?= esc($crash['message']) ?></div>
                        
                        <?php if (!empty($crash['stack_trace'])): ?>
                          <p class="font-weight-bold text-dark mb-1" style="font-size: 11px;">Stack Trace:</p>
                          <div class="crash-trace"><?= esc($crash['stack_trace']) ?></div>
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

      <!-- Feature Usage Statistics (Engagement) -->
      <div class="col-lg-5">
        <div class="card metrics-card mb-4" style="min-height: 350px;">
          <div class="card-header bg-white py-3 border-bottom-0">
            <h6 class="m-0 font-weight-bold text-primary"><?= lang('Telemetry.most_used_features') ?></h6>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-sm table-borderless table-hover">
                <tbody>
                  <?php if (empty($favorite_features)): ?>
                    <tr><td class="text-center text-muted py-5"><?= lang('Telemetry.no_features_log') ?></td></tr>
                  <?php else: ?>
                    <?php foreach ($favorite_features as $ff): ?>
                      <tr>
                        <td><i class="feather icon-check-circle text-success mr-2"></i><?= esc($ff['event_name']) ?></td>
                        <td class="text-right font-weight-bold"><?= number_format($ff['count']) ?> kali</td>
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
</div>

<script>
$(document).ready(function() {
  // ── CHARTS INITIALIZATION ──
  
  // 1. Line Chart: Trend keaktifan DAU & Download
  var trendDates = [];
  var dauData = [];
  var downloadData = [];

  <?php 
    $mapped_trends = [];
    foreach ($dau_trend as $dt) {
        $mapped_trends[$dt['date']]['dau'] = (int)$dt['total'];
    }
    foreach ($download_trend as $dwt) {
        $mapped_trends[$dwt['date']]['download'] = (int)$dwt['total'];
    }
    
    ksort($mapped_trends);
    foreach ($mapped_trends as $date => $vals) {
        $formatted_date = date('d M', strtotime($date));
        $dau = $vals['dau'] ?? 0;
        $dl = $vals['download'] ?? 0;
        echo "trendDates.push('$formatted_date');";
        echo "dauData.push($dau);";
        echo "downloadData.push($dl);";
    }
  ?>

  var trendOptions = {
    series: [
      { name: 'Pengguna Aktif (DAU)', data: dauData },
      { name: 'Unduhan APK', data: downloadData }
    ],
    chart: {
      type: 'area',
      height: 300,
      toolbar: { show: false },
      zoom: { enabled: false }
    },
    colors: ['#6366f1', '#10b981'],
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 2 },
    fill: {
      type: 'gradient',
      gradient: {
        shadeIntensity: 1,
        opacityFrom: 0.35,
        opacityTo: 0.05,
        stops: [0, 90, 100]
      }
    },
    xaxis: { categories: trendDates },
    tooltip: { x: { format: 'dd MMM' } }
  };

  var trendChart = new ApexCharts(document.querySelector("#activity-trend-chart"), trendOptions);
  trendChart.render();

  // 2. Donut Chart: Download per Version
  var donutChart;
  <?php if (!empty($version_downloads)): ?>
    var donutLabels = [];
    var donutSeries = [];
    <?php foreach ($version_downloads as $vd): ?>
      donutLabels.push('v<?= esc($vd['version']) ?>');
      donutSeries.push(<?= (int)$vd['total'] ?>);
    <?php endforeach; ?>

    var donutOptions = {
      series: donutSeries,
      chart: { type: 'donut', height: 250 },
      labels: donutLabels,
      colors: ['#6366f1', '#ffc107', '#20c997', '#e11d48', '#fd7e14'],
      legend: { show: false },
      dataLabels: { enabled: true }
    };

    donutChart = new ApexCharts(document.querySelector("#downloads-donut-chart"), donutOptions);
    donutChart.render();
  <?php endif; ?>

  // ── FIX APEXCHARTS DIMENSIONS ON TAB SHOWN ──
  // Force ApexCharts to resize and fit container correctly when the tab changes
  $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
    window.dispatchEvent(new Event('resize'));
  });

  // ── REALTIME AJAX POLLING ──
  setInterval(function() {
    $.ajax({
      url: '<?= site_url("erp/app-tracking/realtime-data") ?>',
      type: 'GET',
      dataType: 'json',
      success: function(data) {
        i        // Update counts
        $('#live-online-count').text(data.online_users);

        // Update popular features table
        var featuresTbody = $('#live-features-tbody');
        if (data.current_features.length === 0) {
          $('#live-features-container').html('<p class="text-center text-muted py-5"><?= lang('Telemetry.no_active_users') ?></p>');
        } else {
          var tbodyContent = '';
          $.each(data.current_features, function(i, cf) {
            tbodyContent += '<tr>' +
              '<td><span class="feature-tag">' + escapeHtml(cf.current_feature) + '</span></td>' +
              '<td class="text-right font-weight-bold">' + cf.count + ' User</td>' +
              '</tr>';
          });
          
          if (featuresTbody.length) {
            featuresTbody.html(tbodyContent);
          } else {
            var tableHTML = '<div class="table-responsive"><table class="table table-borderless table-striped"><thead><tr><th><?= lang('Telemetry.feature_screen') ?></th><th class="text-right"><?= lang('Telemetry.users_accessing') ?></th></tr></thead><tbody id="live-features-tbody">' + tbodyContent + '</tbody></table></div>';
            $('#live-features-container').html(tableHTML);
          }
        }

        // Update active locations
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

        // Update Online Users List Table
        var usersTbody = $('#online-users-tbody');
        if (data.online_users_list.length === 0) {
          usersTbody.html('<tr><td colspan="7" class="text-center text-muted py-4"><?= lang('Telemetry.no_online_users') ?></td></tr>');
        } else {
          var usersContent = '';
          $.each(data.online_users_list, function(i, u) {
            var location = u.location_city ? (u.location_city + ', ' + u.location_country) : 'Unknown';
            var battery = u.battery_end !== null ? ('<div class="d-flex align-items-center"><span class="mr-1">' + u.battery_end + '%</span><i class="feather icon-battery text-' + (u.battery_end < 20 ? 'danger' : 'success') + '" style="font-size:14px;"></i></div>') : '-';
            var current_feat = u.current_feature ? u.current_feature : 'Dashboard';

            usersContent += '<tr>' +
              '<td><strong>' + escapeHtml(u.name) + '</strong><div class="text-xs text-muted">@' + escapeHtml(u.username || 'guest') + '</div></td>' +
              '<td>' + escapeHtml(u.device_model) + '<div class="text-xs text-secondary">' + escapeHtml(u.os_name) + ' v' + escapeHtml(u.os_version) + '</div></td>' +
              '<td><span class="badge badge-light-primary">' + escapeHtml(u.app_version) + '</span></td>' +
              '<td>' + escapeHtml(u.ip_address) + '<div class="text-xs text-muted">' + escapeHtml(location) + '</div></td>' +
              '<td><span class="feature-tag">' + escapeHtml(current_feat) + '</span></td>' +
              '<td>' + battery + '</td>' +
              '<td id="ping-' + u.session_id + '" data-timestamp="' + Math.floor(new Date(u.last_ping).getTime() / 1000) + '">' + u.time_ago + '</td>' +
              '</tr>';
          });
          usersTbody.html(usersContent);
        }
      }
    });
  }, 15000);

  // Helper function to escape HTML special characters
  function escapeHtml(text) {
    if (!text) return '';
    return text
         .replace(/&/g, "&amp;")
         .replace(/</g, "&lt;")
         .replace(/>/g, "&gt;")
         .replace(/"/g, "&quot;")
         .replace(/'/g, "&#039;");
  }

  // Update "time ago" string client side dynamically every 10 seconds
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
