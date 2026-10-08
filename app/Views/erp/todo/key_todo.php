  <?php

  use App\Models\SystemModel;
  use App\Models\RolesModel;
  use App\Models\UsersModel;
  use App\Models\TodoModel;

  $session  = \Config\Services::session();
  $usession = $session->get('sup_username');
  // Variabel $user_info, $employees, $selected_employee, $employee_todos, $todo sudah disiapkan di controller

  // Helper: waktu relatif sejak task dibuat
  if (!function_exists('todoTimeAgo')) {
    function todoTimeAgo($datetime) {
      if (empty($datetime)) return '';
      $now   = new DateTime();
      $past  = new DateTime($datetime);
      $diff  = $now->diff($past);
      if ($diff->days >= 30) {
        $bulan = floor($diff->days / 30);
        return $bulan . ' bln lalu';
      } elseif ($diff->days >= 1) {
        return $diff->days . ' hr lalu';
      } elseif ($diff->h >= 1) {
        return $diff->h . ' jam lalu';
      } elseif ($diff->i >= 1) {
        return $diff->i . ' mnt lalu';
      }
      return 'baru saja';
    }
  }

  // Warna badge berdasarkan umur task
  if (!function_exists('todoAgeBadgeStyle')) {
    function todoAgeBadgeStyle($datetime, $isDone) {
      if ($isDone) return 'background:#f1f5f9;color:#94a3b8;';
      if (empty($datetime)) return 'background:#f1f5f9;color:#94a3b8;';
      $days = (new DateTime())->diff(new DateTime($datetime))->days;
      if ($days >= 7)  return 'background:#fef2f2;color:#ef4444;'; // merah > 7 hari
      if ($days >= 3)  return 'background:#fff7ed;color:#f59e0b;'; // kuning 3-7 hari
      return 'background:#f0fdf4;color:#22c55e;';                  // hijau < 3 hari
    }
  }

  // Pisahkan todo menjadi regular dan recurring
  $regular_todos = [];
  $recurring_todos = [];
  if (!empty($todo)) {
    foreach ($todo as $task) {
      if (isset($task['is_recurring']) && $task['is_recurring'] == 1) {
        $recurring_todos[] = $task;
      } else {
        $regular_todos[] = $task;
      }
    }
  }
  ?>
<!-- KEY_TODO_V5_<?= date('His') ?> -->

  <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
      <li class="nav-item <?= (current_url() == site_url('erp/todo')) ? 'active' : '' ?>">
        <a href="<?= site_url('erp/todo'); ?>" class="mb-3 nav-link">
          <span class="sw-done-icon feather icon-check-circle"></span>
          <span class="sw-icon feather icon-list"></span>
          <?= lang('Dashboard.dashboard_to_do_list'); ?>
          <div class="text-muted small"><?= lang('Main.xin_set_up'); ?> <?= lang('Dashboard.dashboard_to_do_list'); ?></div>
        </a>
      </li>
      <li class="nav-item clickable <?= (current_url() == site_url('erp/todo/calendar')) ? 'active' : '' ?>">
        <a href="<?= site_url('erp/todo/calendar'); ?>" class="mb-3 nav-link">
          <span class="sw-done-icon feather icon-check-circle"></span>
          <span class="sw-icon fas fa-calendar-plus"></span>
          <?= lang('Dashboard.dashboard_to_do_calendar'); ?>
          <div class="text-muted small"><?= lang('Dashboard.dashboard_to_do_calendar'); ?></div>
        </a>
      </li>
    </ul>
  </div>
  <hr class="border-light m-0 mb-3">

  <div class="row justify-content-md-center">
    <div class="col-xl-12">
      <?php if (!empty($is_admin) || $user_info['user_type'] == 'company' || in_array('todo_ist', staff_role_resource())): ?>
        <div class="card">
          <div class="card-header" style="flex-direction:column;align-items:flex-start;gap:10px;">
            <div class="d-flex w-100 align-items-center justify-content-between flex-wrap" style="gap:8px;">
              <h5 class="mb-0"><?= lang('Dashboard.dashboard_to_do_list'); ?></h5>
              <?php if ((!empty($is_admin) || $user_info['user_type'] == 'company') && !empty($employees)): ?>
                <div>
                  <form method="get" action="<?= site_url('erp/todo') ?>">
                    <select name="employee_id" id="employee_select" class="form-control-sm">
                      <option value=""><?= lang('Main.xin_choose_an_employee') ?></option>
                      <?php foreach ($employees as $emp): ?>
                        <option value="<?= $emp['user_id'] ?>"
                          <?= (isset($selected_employee) && $emp['user_id'] == $selected_employee['user_id']) ? 'selected' : '' ?>>
                          <?= $emp['first_name'] . ' ' . $emp['last_name'] ?> [<?= $emp['incomplete_todo'] ?> tasks]
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                </div>
              <?php endif; ?>
            </div>

            <?php if ((!empty($is_admin) || $user_info['user_type'] == 'company') && !empty($shortcut_employees)): ?>
              <div class="d-flex align-items-center flex-wrap" style="gap:6px;margin-top:4px;">
                <span style="font-size:11px;font-weight:600;color:#94a3b8;letter-spacing:.06em;text-transform:uppercase;margin-right:4px;">Shortcut:</span>
                <?php foreach ($shortcut_employees as $sc): ?>
                  <?php
                    $isActive = isset($selected_employee) && $selected_employee['user_id'] == $sc['user_id'];
                    $badgeBg  = $isActive ? '#4680ff' : '#f1f5f9';
                    $badgeClr = $isActive ? '#fff'    : '#475569';
                    $name     = strtoupper($sc['first_name'] . (isset($sc['last_name']) ? ' ' . $sc['last_name'] : ''));
                  ?>
                  <a href="<?= site_url('erp/todo?employee_id=' . $sc['user_id']) ?>"
                     title="<?= esc($name) ?> | Terakhir dikirim: <?= $sc['last_sent'] ?>"
                     style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:99px;font-size:11px;font-weight:600;background:<?= $badgeBg ?>;color:<?= $badgeClr ?>;text-decoration:none;transition:all .18s;white-space:nowrap;border:1.5px solid <?= $isActive ? '#4680ff' : '#e2e8f0' ?>;">
                    <?= esc($name) ?>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="card-body">
            <?php if (session()->getFlashdata('error')): ?>
              <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('success')): ?>
              <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
            <?php endif; ?>

            <?php
              // Hitung statistik dari $todo (semua item halaman ini)
              // Untuk total keseluruhan pakai $todo_stats dari controller jika ada
              $all_todos   = $todo ?? [];
              $total_all        = $todo_total      ?? count($all_todos);
              $total_done       = $todo_done       ?? count(array_filter($all_todos, fn($t) => $t['is_done'] == 1));
              $total_todo       = $todo_pending    ?? ($total_all - $total_done);
              $total_done_today    = $todo_done_today ?? 0;
              $total_created_today = $todo_created_today ?? 0;
              $pct_done    = $total_all > 0 ? round(($total_done / $total_all) * 100) : 0;
              $bar_color   = $pct_done >= 100 ? '#22c55e' : ($pct_done >= 50 ? '#f59e0b' : '#4680ff');
            ?>
            <!-- Modern Responsive KPI Stats Strip -->
            <style>
              .todo-kpi-container {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 14px;
                padding: 12px;
                margin-bottom: 22px;
              }
              .todo-kpi-grid {
                display: grid;
                grid-template-columns: repeat(5, minmax(0, 1fr)) 1.4fr;
                gap: 10px;
                align-items: stretch;
              }
              .todo-kpi-card {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 10px 12px;
                display: flex;
                align-items: center;
                gap: 10px;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
                transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
              }
              .todo-kpi-card:hover {
                box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
                border-color: #cbd5e1;
              }
              .todo-kpi-icon-box {
                width: 38px;
                height: 38px;
                min-width: 38px;
                border-radius: 9px;
                display: flex;
                align-items: center;
                justify-content: center;
              }
              .todo-kpi-value {
                font-size: 19px;
                font-weight: 700;
                line-height: 1.15;
              }
              .todo-kpi-label {
                font-size: 11px;
                font-weight: 500;
                color: #64748b;
                white-space: nowrap;
                margin-top: 1px;
              }
              .todo-kpi-progress-card {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 10px 14px;
                display: flex;
                flex-direction: column;
                justify-content: center;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
              }
              @media (max-width: 1200px) {
                .todo-kpi-grid {
                  grid-template-columns: repeat(3, minmax(0, 1fr));
                }
              }
              @media (max-width: 768px) {
                .todo-kpi-grid {
                  grid-template-columns: repeat(2, minmax(0, 1fr));
                }
              }
              @media (max-width: 480px) {
                .todo-kpi-grid {
                  grid-template-columns: 1fr;
                }
              }
            </style>

            <div class="todo-kpi-container">
              <div class="todo-kpi-grid">
                <!-- 1. Total Task -->
                <div class="todo-kpi-card">
                  <div class="todo-kpi-icon-box" style="background:#eff6ff; color:#3b82f6;">
                    <i class="feather icon-list" style="font-size:17px;"></i>
                  </div>
                  <div style="overflow:hidden;">
                    <div class="todo-kpi-value" style="color:#1e293b;"><?= number_format($total_all) ?></div>
                    <div class="todo-kpi-label">Total Task</div>
                  </div>
                </div>

                <!-- 2. Belum Selesai (Pending) -->
                <div class="todo-kpi-card">
                  <div class="todo-kpi-icon-box" style="background:#fff7ed; color:#f59e0b;">
                    <i class="feather icon-clock" style="font-size:17px;"></i>
                  </div>
                  <div style="overflow:hidden;">
                    <div class="todo-kpi-value" style="color:#d97706;"><?= number_format($total_todo) ?></div>
                    <div class="todo-kpi-label">Belum Selesai</div>
                  </div>
                </div>

                <!-- 3. Selesai (Done) -->
                <div class="todo-kpi-card">
                  <div class="todo-kpi-icon-box" style="background:#f0fdf4; color:#10b981;">
                    <i class="feather icon-check-circle" style="font-size:17px;"></i>
                  </div>
                  <div style="overflow:hidden;">
                    <div class="todo-kpi-value" style="color:#059669;"><?= number_format($total_done) ?></div>
                    <div class="todo-kpi-label">Selesai</div>
                  </div>
                </div>

                <!-- 4. Ditambahkan Hari Ini -->
                <div class="todo-kpi-card">
                  <div class="todo-kpi-icon-box" style="background:#f0f9ff; color:#0284c7;">
                    <i class="feather icon-plus-circle" style="font-size:17px;"></i>
                  </div>
                  <div style="overflow:hidden;">
                    <div class="todo-kpi-value" style="color:#0284c7;"><?= number_format($total_created_today) ?></div>
                    <div class="todo-kpi-label">Ditambahkan Hari Ini</div>
                  </div>
                </div>

                <!-- 5. Selesai Hari Ini -->
                <div class="todo-kpi-card">
                  <div class="todo-kpi-icon-box" style="background:#fdf4ff; color:#a855f7;">
                    <i class="feather icon-star" style="font-size:17px;"></i>
                  </div>
                  <div style="overflow:hidden;">
                    <div class="todo-kpi-value" style="color:#9333ea;"><?= number_format($total_done_today) ?></div>
                    <div class="todo-kpi-label">Selesai Hari Ini</div>
                  </div>
                </div>

                <!-- 6. Progress Card -->
                <div class="todo-kpi-progress-card">
                  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <span style="font-size:11px; font-weight:600; color:#64748b;">Progress Selesai</span>
                    <span style="font-size:11px; font-weight:700; color:<?= $bar_color ?>; background:rgba(0,0,0,0.04); padding:1px 6px; border-radius:4px;">
                      <?= $pct_done ?>%
                    </span>
                  </div>
                  <div style="height:7px; background:#f1f5f9; border-radius:10px; overflow:hidden;">
                    <div style="width:<?= $pct_done ?>%; background:<?= $bar_color ?>; height:100%; border-radius:10px; transition:width 0.4s ease;"></div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Top Controls (Show Entries & Search) -->
            <div class="row mb-4 mt-5 pt-2 align-items-center">
              <div class="col-md-6 col-sm-12 mb-2 mb-md-0">
                <form method="get" class="d-flex align-items-center">
                  <div class="input-group input-group-sm w-auto">
                    <div class="input-group-prepend">
                      <span class="input-group-text bg-white border-right-0" style="color:#64748b;font-weight:500;">Show</span>
                    </div>
                    <select name="perPage" class="form-control form-control-sm border-left-0" style="width:70px;border-radius:0 4px 4px 0;" onchange="this.form.submit()">
                      <?php foreach ([5, 10, 25, 50] as $option): ?>
                        <option value="<?= $option ?>" <?= $perPage == $option ? 'selected' : '' ?>><?= $option ?></option>
                      <?php endforeach; ?>
                    </select>
                    <span class="ml-2 text-muted" style="font-size:13px;line-height:31px;">entries</span>
                  </div>
                  <?php if (!empty($selected_employee)): ?>
                    <input type="hidden" name="employee_id" value="<?= $selected_employee['user_id'] ?>">
                  <?php endif; ?>
                  <?php if ($search): ?>
                    <input type="hidden" name="search" value="<?= esc($search) ?>">
                  <?php endif; ?>
                </form>
              </div>
              <div class="col-md-6 col-sm-12">
                <form method="get" class="d-flex justify-content-md-end">
                  <div class="input-group input-group-sm" style="max-width:280px;">
                    <div class="input-group-prepend">
                      <span class="input-group-text bg-white border-right-0"><i class="feather icon-search" style="color:#94a3b8;"></i></span>
                    </div>
                    <input type="search" name="search" class="form-control form-control-sm border-left-0" placeholder="Cari tugas..." value="<?= esc($search) ?>" onchange="this.form.submit()">
                    <?php if (!empty($selected_employee)): ?>
                      <input type="hidden" name="employee_id" value="<?= $selected_employee['user_id'] ?>">
                    <?php endif; ?>
                    <input type="hidden" name="perPage" value="<?= $perPage ?>">
                  </div>
                </form>
              </div>
            </div>

            <?php if ((!empty($is_admin) || $user_info['user_type'] == 'company') && isset($selected_employee) && $selected_employee): ?>
              <div class="alert alert-info border-0 shadow-none d-flex align-items-center mb-4" style="background:rgba(70,128,255,0.08);border-radius:8px;">
                <i class="feather icon-info h4 mb-0 mr-3 text-primary"></i>
                <div>
                  <div class="small font-weight-bold text-primary mb-0"><?= lang('Dashboard.dashboard_viewing_todo_for') ?></div>
                  <div class="h6 mb-0"><?= $selected_employee['first_name'] . ' ' . $selected_employee['last_name'] ?></div>
                </div>
              </div>

              <?= form_open('erp/todo/add_todo', ['name' => 'add_todo_other', 'autocomplete' => 'off', 'id' => 'add_todo_other_form', 'enctype' => 'multipart/form-data']) ?>
              <input type="hidden" name="type" value="add_regular">
              <input type="hidden" name="employee_id" value="<?= $selected_employee['user_id'] ?>">
              <input type="file" name="todo_image" id="todo_image_input_other" accept="image/*" style="display:none;">
              <div class="input-group mb-1 shadow-sm" style="border-radius:8px;overflow:hidden;background:#fff;border:1px solid #e2e8f0;">
                <input type="text" name="regular_task_description" id="regular_task_description_other" class="form-control border-0 py-4 px-3" placeholder="<?= lang('Dashboard.dashboard_create_todo') ?>... (bisa paste gambar / klik tombol gambar)" required style="height:50px;background:transparent;">
                <div class="input-group-append">
                  <button type="button" class="btn btn-light border-0 px-3" id="btn_pick_image_other" title="Pilih / Upload Gambar" style="background:#f1f5f9;color:#475569;display:flex;align-items:center;justify-content:center;cursor:pointer;">
                    <i class="feather icon-image" style="font-size:17px;"></i>
                  </button>
                  <button type="submit" class="btn btn-primary px-4 font-weight-bold"><i class="fa fa-plus mr-1"></i> TUGASKAN</button>
                </div>
              </div>
              <div id="todo_image_preview_box_other" style="display:none;margin-top:6px;margin-bottom:14px;">
                <div style="position:relative;display:inline-block;">
                  <img id="todo_image_preview_other" src="" style="max-height:75px;border-radius:8px;border:1px solid #e2e8f0;">
                  <span onclick="removeTodoImagePreviewOther()" style="position:absolute;top:-8px;right:-8px;background:#ef4444;color:#fff;width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:12px;box-shadow:0 1px 3px rgba(0,0,0,.3);">&times;</span>
                </div>
                <div style="font-size:11px;color:#94a3b8;margin-top:2px;">Gambar terpilih akan disertakan saat tugas dibuat</div>
              </div>
              <?= form_close() ?>
              <hr class="mb-4">
              <?php if (!empty($employee_todos)): ?>
                <?php foreach ($employee_todos as $etodo): ?>
                  <div class="d-flex justify-content-between align-items-center todo-item-row mb-1 p-2">
                    <form method="POST" action="<?= site_url('erp/todo/update_item/' . $etodo['todo_item_id']) ?>" class="w-100">
                      <?= csrf_field() ?>
                      <label class="custom-control custom-checkbox mb-0 w-100 <?= $etodo['is_done'] ? 'done-task' : '' ?>">
                        <input type="checkbox" class="custom-control-input todo-checkbox" <?= $etodo['is_done'] ? 'checked' : '' ?>>
                        <span class="custom-control-label"><?= $etodo['description'] ?>
                          <?php if (!empty($etodo['image_path'])): ?>
                            <a href="#!" onclick="event.preventDefault(); openTodoImageModal('<?= esc(base_url($etodo['image_path'])) ?>');" title="Lihat gambar" style="display:inline-flex;vertical-align:middle;margin-left:6px;">
                              <img src="<?= esc(base_url($etodo['image_path'])) ?>" style="width:22px;height:22px;object-fit:cover;border-radius:4px;border:1px solid #cbd5e1;cursor:pointer;">
                            </a>
                          <?php endif; ?>
                          <?php if (isset($etodo['is_recurring']) && $etodo['is_recurring'] == 1): ?>
                            <span class="badge badge-info ml-2"><?= lang('Dashboard.xin_recurring') ?></span>
                          <?php endif; ?>
                          <?php if (!empty($etodo['created_at'])): ?>
                            <span style="font-size:10px;padding:1px 7px;border-radius:99px;margin-left:6px;font-weight:500;<?= todoAgeBadgeStyle($etodo['created_at'], $etodo['is_done']) ?>"><?= todoTimeAgo($etodo['created_at']) ?></span>
                          <?php endif; ?>
                        </span>
                      </label>
                    </form>

                    <div class="overlay-edit d-flex align-items-center">

                      <a href="#!" class="btn btn-sm btn-icon btn-light-success mr-1" onclick="openEditModal('<?= $etodo['todo_item_id'] ?>', '<?= addslashes($etodo['description']); ?>');" title="Edit"><i class="feather icon-edit"></i></a>
                      
                      <?php if (!empty($is_admin) || $user_info['user_type'] == 'company'): ?>
                        <a href="#!" class="btn btn-sm btn-icon btn-light-warning mr-1" onclick="openTransferModal('<?= $etodo['todo_item_id'] ?>');" title="Transfer"><i class="feather icon-shuffle"></i></a>
                      <?php endif; ?>

                      <form method="POST" action="<?= site_url('erp/todo/delete_todo') ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_method" value="DELETE">
                        <input type="hidden" name="employee_id" value="<?= $selected_employee['user_id'] ?>">
                        <input type="hidden" name="field_id" value="<?= $etodo['todo_item_id'] ?>">
                        <input type="hidden" name="page_default" value="<?= $pager ? $pager->getCurrentPage('default') : 1 ?>">
                        <input type="hidden" name="page_employee" value="<?= $employee_pager ? $employee_pager->getCurrentPage('employee') : 1 ?>">
                        <button type="submit" class="btn btn-sm btn-icon btn-light-danger" onclick="return confirm('<?= lang('Main.xin_confirm_delete') ?>')" title="Delete"><i class="feather icon-trash-2"></i></button>
                      </form>
                    </div>

                    <?php $ep=(int)($etodo['priority']??2);$epc=[1=>'#ef4444',2=>'#f59e0b',3=>'#94a3b8'];$epl=[1=>'Tinggi',2=>'Normal',3=>'Rendah']; ?>
                    <div class="d-flex align-items-center ml-2" style="gap:6px;flex-shrink:0;">
                      <div class="dropdown">
                        <span class="priority-dot-btn" data-toggle="dropdown" id="dot-<?= $etodo['todo_item_id'] ?>" data-item-id="<?= $etodo['todo_item_id'] ?>" title="<?= $epl[$ep] ?>" style="width:14px;height:14px;border-radius:50%;background:<?= $epc[$ep] ?> !important;display:inline-block;cursor:pointer;box-shadow:0 0 0 2px rgba(0,0,0,.12);flex-shrink:0;"></span>
                        <div class="dropdown-menu dropdown-menu-left shadow-sm py-1" style="min-width:110px;font-size:12px;">
                          <h6 class="dropdown-header py-1 px-2" style="font-size:10px;text-transform:uppercase;">Prioritas</h6>
                          <a class="dropdown-item d-flex align-items-center py-1 priority-item" href="#" data-item-id="<?= $etodo['todo_item_id'] ?>" data-priority="1"><span style="width:8px;height:8px;border-radius:50%;background:#ef4444;display:inline-block;margin-right:6px;"></span>Tinggi</a>
                          <a class="dropdown-item d-flex align-items-center py-1 priority-item" href="#" data-item-id="<?= $etodo['todo_item_id'] ?>" data-priority="2"><span style="width:8px;height:8px;border-radius:50%;background:#f59e0b;display:inline-block;margin-right:6px;"></span>Normal</a>
                          <a class="dropdown-item d-flex align-items-center py-1 priority-item" href="#" data-item-id="<?= $etodo['todo_item_id'] ?>" data-priority="3"><span style="width:8px;height:8px;border-radius:50%;background:#94a3b8;display:inline-block;margin-right:6px;"></span>Rendah</a>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="alert alert-light"><?= lang('Dashboard.dashboard_no_todo_found') ?></div>
              <?php endif; ?>

              <?php if (!empty($employee_pager)): 
                $currentPage_e = $employee_pager->getCurrentPage('employee');
                $total_e = $employee_pager->getTotal('employee');
                $start_e = ($currentPage_e - 1) * $perPage + 1;
                $end_e = min($currentPage_e * $perPage, $total_e);
              ?>
                <div class="row align-items-center mt-3">
                  <div class="col-md-6 text-muted" style="font-size: 13px;">
                    Showing <?= $start_e ?> to <?= $end_e ?> of <?= $total_e ?> entries
                  </div>
                  <div class="col-md-6 d-flex justify-content-end">
                    <?= $employee_pager->links('employee', 'datatables_pagination') ?>
                  </div>
                </div>
              <?php endif; ?>

            <?php endif; ?>
            <div class="my-4" style="height:1px;background:linear-gradient(to right, #e2e8f0, transparent);"></div>
            <h5 class="mb-3 mt-4"><?= lang('Dashboard.dashboard_your_todos') ?></h5>
            
            <?= form_open('erp/todo/add_todo', ['name' => 'add_todo_regular', 'id' => 'add_todo_regular_form', 'autocomplete' => 'off', 'enctype' => 'multipart/form-data']) ?>
            <input type="hidden" name="type" value="add_regular">
            <input type="file" name="todo_image" id="todo_image_input_self" accept="image/*" style="display:none;">
            <div class="input-group mb-1 shadow-sm" style="border-radius:8px;overflow:hidden;background:#fff;border:1px solid #e2e8f0;">
              <input type="text" name="regular_task_description" id="regular_task_description_self" class="form-control border-0 py-4 px-3" placeholder="<?= lang('Dashboard.dashboard_create_todo') ?>... (bisa paste gambar / klik tombol gambar)" required style="height:50px;background:transparent;">
              <div class="input-group-append">
                <button type="button" class="btn btn-light border-0 px-3" id="btn_pick_image_self" title="Pilih / Upload Gambar" style="background:#f1f5f9;color:#475569;display:flex;align-items:center;justify-content:center;cursor:pointer;">
                  <i class="feather icon-image" style="font-size:17px;"></i>
                </button>
                <button type="submit" class="btn btn-primary px-4 font-weight-bold"><i class="fa fa-plus mr-1"></i> <?= lang('Main.xin_add') ?></button>
              </div>
            </div>
            <div id="todo_image_preview_box_self" style="display:none;margin-top:6px;margin-bottom:14px;">
              <div style="position:relative;display:inline-block;">
                <img id="todo_image_preview_self" src="" style="max-height:75px;border-radius:8px;border:1px solid #e2e8f0;">
                <span onclick="removeTodoImagePreviewSelf()" style="position:absolute;top:-8px;right:-8px;background:#ef4444;color:#fff;width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:12px;box-shadow:0 1px 3px rgba(0,0,0,.3);">&times;</span>
              </div>
              <div style="font-size:11px;color:#94a3b8;margin-top:2px;">Gambar terpilih akan disertakan saat tugas dibuat</div>
            </div>
            <?= form_close() ?>

            <div class="d-flex align-items-center mb-4">
              <button type="button" id="toggleRecurringForm" class="btn btn-link btn-sm text-info p-0 font-weight-bold" style="text-decoration:none;">
                <i id="toggleIcon" class="fa fa-plus-circle mr-1"></i> Tipe Recurring Task?
              </button>
            </div>
            <div id="recurringForm" style="display: none;">
              <?= form_open('erp/todo/add_todo', ['name' => 'add_todo_recurring', 'autocomplete' => 'off']) ?>
              <input type="hidden" name="type" value="add_recurring">
              <div class="form-group">
                <label>Create Recurring Task</label>
                <input type="text" name="recurring_task_description" class="form-control" placeholder="Enter recurring task description" required>
              </div>
              <div class="form-group">
                <label>Pilih Tipe Recurring</label>
                <select name="recurring_type" id="recurring_type" class="form-control" required>
                  <option value="">-- Select Recurring Type --</option>
                  <option value="by_day">Recurring by Day (SeninMinggu)</option>
                  <option value="by_date">Recurring by Date (131)</option>
                </select>
              </div>
              <div class="form-group">
                <label>Recurring Day (SeninMinggu)</label>
                <select name="recurring_day" id="recurring_day" class="form-control" disabled>
                  <option value="">-- Select Day --</option>
                  <option value="Monday"><?= lang('Dashboard.xin_monday') ?></option>
                  <option value="Tuesday"><?= lang('Dashboard.xin_tuesday') ?></option>
                  <option value="Wednesday"><?= lang('Dashboard.xin_wednesday') ?></option>
                  <option value="Thursday"><?= lang('Dashboard.xin_thursday') ?></option>
                  <option value="Friday"><?= lang('Dashboard.xin_friday') ?></option>
                  <option value="Saturday"><?= lang('Dashboard.xin_saturday') ?></option>
                  <option value="Sunday"><?= lang('Dashboard.xin_sunday') ?></option>
                </select>
              </div>
              <div class="form-group">
                <label>Recurring Date (131)</label>
                <input type="number" name="recurring_date" id="recurring_date" class="form-control" placeholder="Enter date (1-31)" min="1" max="31" disabled>
              </div>
              <div class="form-group">
                <label for="recurring_end_date">
                  <?= lang('Dashboard.xin_recurring_end_date') ?> <span class="text-danger">*</span>
                </label>

                <div
                  id="recurringDatePicker"
                  class="input-group"
                  data-wrap="true">
                  <input
                    data-input
                    id="recurring_end_date"
                    name="recurring_end_date"
                    type="text"
                    class="form-control"
                    placeholder="<?= lang('Dashboard.xin_recurring_end_date') ?>"
                    autocomplete="off"
                    required />

                  <div class="input-group-append" data-toggle>
                    <span class="input-group-text">
                      <i class="fas fa-calendar-alt"></i>
                    </span>
                  </div>
                </div>
              </div>
              <div class="form-group">
                <label><?= lang('Dashboard.xin_assign_to_users') ?></label>
                <select name="user_ids[]" id="recurring_user_ids" class="form-control" multiple required>
                  <?php if (isset($all_users) && !empty($all_users)): ?>
                    <?php foreach ($all_users as $user): ?>
                      <option value="<?= $user['user_id'] ?>"><?= $user['first_name'] . ' ' . $user['last_name'] ?></option>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </select>
              </div>
              <button type="submit" class="btn btn-secondary"><i class="fa fa-plus"></i> <?= lang('Main.xin_add') ?></button>
              <?= form_close() ?>
            </div>
            <div class="my-4" style="height:1px;background:linear-gradient(to right, #e2e8f0, transparent);"></div>
            <?php if (!empty($todo)): ?>
              <?php if (!empty($regular_todos)): ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <h6 class="mb-0"><?= lang('Dashboard.dashboard_regular_todos'); ?></h6>
                  
                  <div>
                      <button type="button" id="uncheckAllRegularBtn" class="btn btn-warning btn-sm">
                        <i class="fas fa-undo"></i> Uncheck All
                      </button>
                  </div>
                </div>

                <div id="regular-todos-list-container">
                  <?php foreach ($regular_todos as $items): ?> 
                    <div class="d-flex justify-content-between align-items-center todo-item-row mb-1 p-2">
                      <form method="POST" action="<?= site_url('erp/todo/update_item/' . $items['todo_item_id']) ?>" class="w-100">
                        <?= csrf_field() ?>
                        <label class="custom-control custom-checkbox mb-0 w-100 <?= $items['is_done'] ? 'done-task' : '' ?>">
                          <input type="checkbox" class="custom-control-input todo-checkbox" <?= $items['is_done'] ? 'checked' : '' ?>>
                          <span class="custom-control-label">
                          <?= $items['description'] ?>
                          <?php if (!empty($items['image_path'])): ?>
                            <a href="#!" onclick="event.preventDefault(); openTodoImageModal('<?= esc(base_url($items['image_path'])) ?>');" title="Lihat gambar" style="display:inline-flex;vertical-align:middle;margin-left:6px;">
                              <img src="<?= esc(base_url($items['image_path'])) ?>" style="width:22px;height:22px;object-fit:cover;border-radius:4px;border:1px solid #cbd5e1;cursor:pointer;">
                            </a>
                          <?php endif; ?>
                          <?php if (!empty($items['created_at'])): ?>
                          <span style="font-size:10px;padding:1px 7px;border-radius:99px;margin-left:6px;font-weight:500;<?= todoAgeBadgeStyle($items['created_at'], $items['is_done']) ?>"><?= todoTimeAgo($items['created_at']) ?></span>
                          <?php endif; ?>
                        </span>
                        </label>
                      </form>

                      <div class="overlay-edit d-flex align-items-center">

                        <a href="#!" class="btn btn-sm btn-icon btn-light-success mr-1" onclick="openEditModal('<?= $items['todo_item_id'] ?>', '<?= addslashes($items['description']); ?>');" title="Edit"><i class="feather icon-edit"></i></a>
                        <a href="#!" class="btn btn-sm btn-icon btn-light-info mr-1" onclick="copyText(this, '<?= addslashes($items['description']); ?>');" title="Copy"><i class="feather icon-copy"></i></a>
                        
                        <form method="POST" action="<?= site_url('erp/todo/delete_todo') ?>" class="d-inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="_method" value="DELETE">
                          <input type="hidden" name="field_id" value="<?= $items['todo_item_id'] ?>">
                          <input type="hidden" name="page_default" value="<?= $pager ? $pager->getCurrentPage('default') : 1 ?>">
                          <input type="hidden" name="page_employee" value="<?= $employee_pager ? $employee_pager->getCurrentPage('employee') : 1 ?>">
                          <button type="submit" class="btn btn-sm btn-icon btn-light-danger" onclick="return confirm('<?= lang('Main.xin_confirm_delete') ?>')" title="Delete"><i class="feather icon-trash-2"></i></button>
                        </form>
                      </div>

                      <div class="d-flex align-items-center ml-2" style="gap:6px;flex-shrink:0;">
                        <?php $p=(int)($items['priority']??2);$pc=[1=>'#ef4444',2=>'#f59e0b',3=>'#94a3b8'];$pl=[1=>'Tinggi',2=>'Normal',3=>'Rendah']; ?>
                        <div class="dropdown">
                          <span class="priority-dot-btn" data-toggle="dropdown" id="dot-<?= $items['todo_item_id'] ?>" data-item-id="<?= $items['todo_item_id'] ?>" title="<?= $pl[$p] ?>" style="width:14px;height:14px;border-radius:50%;background:<?= $pc[$p] ?> !important;display:inline-block;cursor:pointer;box-shadow:0 0 0 2px rgba(0,0,0,.12);flex-shrink:0;"></span>
                          <div class="dropdown-menu dropdown-menu-left shadow-sm py-1" style="min-width:110px;font-size:12px;">
                            <h6 class="dropdown-header py-1 px-2" style="font-size:10px;text-transform:uppercase;">Prioritas</h6>
                            <a class="dropdown-item d-flex align-items-center py-1 priority-item" href="#" data-item-id="<?= $items['todo_item_id'] ?>" data-priority="1"><span style="width:8px;height:8px;border-radius:50%;background:#ef4444;display:inline-block;margin-right:6px;"></span>Tinggi</a>
                            <a class="dropdown-item d-flex align-items-center py-1 priority-item" href="#" data-item-id="<?= $items['todo_item_id'] ?>" data-priority="2"><span style="width:8px;height:8px;border-radius:50%;background:#f59e0b;display:inline-block;margin-right:6px;"></span>Normal</a>
                            <a class="dropdown-item d-flex align-items-center py-1 priority-item" href="#" data-item-id="<?= $items['todo_item_id'] ?>" data-priority="3"><span style="width:8px;height:8px;border-radius:50%;background:#94a3b8;display:inline-block;margin-right:6px;"></span>Rendah</a>
                          </div>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if (!empty($recurring_todos)): ?>
                <h6 class="mb-2"><?= lang('Dashboard.dashboard_recurring_todos'); ?></h6>
                <?php foreach ($recurring_todos as $items): ?>
                  <div class="d-flex justify-content-between align-items-center todo-item-row mb-1 p-2">
                    <form method="POST" action="<?= site_url('erp/todo/update_item/' . $items['todo_item_id']) ?>" class="w-100">
                      <?= csrf_field() ?>
                      <label class="custom-control custom-checkbox mb-0 w-100 <?= $items['is_done'] ? 'done-task' : '' ?>">
                        <input type="checkbox" class="custom-control-input todo-checkbox" <?= $items['is_done'] ? 'checked' : '' ?>>
                        <span class="custom-control-label">
                          <?= $items['description'] ?>
                          <?php if (!empty($items['image_path'])): ?>
                            <a href="#!" onclick="event.preventDefault(); openTodoImageModal('<?= esc(base_url($items['image_path'])) ?>');" title="Lihat gambar" style="display:inline-flex;vertical-align:middle;margin-left:6px;">
                              <img src="<?= esc(base_url($items['image_path'])) ?>" style="width:22px;height:22px;object-fit:cover;border-radius:4px;border:1px solid #cbd5e1;cursor:pointer;">
                            </a>
                          <?php endif; ?>
                          <span class="badge badge-info ml-2"><?= lang('Dashboard.xin_recurring') ?></span>
                          <?php if (!empty($items['created_at'])): ?>
                          <span style="font-size:10px;padding:1px 7px;border-radius:99px;margin-left:4px;font-weight:500;<?= todoAgeBadgeStyle($items['created_at'], $items['is_done']) ?>"><?= todoTimeAgo($items['created_at']) ?></span>
                          <?php endif; ?>
                        </span>
                      </label>
                    </form>

                    <div class="overlay-edit d-flex align-items-center">

                      <a href="#!" class="btn btn-sm btn-icon btn-light-success mr-1" onclick="openEditModal('<?= $items['todo_item_id'] ?>', '<?= addslashes($items['description']); ?>');" title="Edit"><i class="feather icon-edit"></i></a>
                      <a href="#!" class="btn btn-sm btn-icon btn-light-info mr-1" onclick="copyText(this, '<?= addslashes($items['description']); ?>');" title="Copy"><i class="feather icon-copy"></i></a>
                      
                      <form method="POST" action="<?= site_url('erp/todo/delete_todo') ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_method" value="DELETE">
                        <input type="hidden" name="field_id" value="<?= $items['todo_item_id'] ?>">
                        <input type="hidden" name="page_default" value="<?= $pager ? $pager->getCurrentPage('default') : 1 ?>">
                        <input type="hidden" name="page_employee" value="<?= $employee_pager ? $employee_pager->getCurrentPage('employee') : 1 ?>">
                        <button type="submit" class="btn btn-sm btn-icon btn-light-danger" onclick="return confirm('<?= lang('Main.xin_confirm_delete') ?>')" title="Delete"><i class="feather icon-trash-2"></i></button>
                      </form>
                    </div>

                    <div class="d-flex align-items-center ml-2" style="gap:6px;flex-shrink:0;">
                      <?php $p=(int)($items['priority']??2);$pc=[1=>'#ef4444',2=>'#f59e0b',3=>'#94a3b8'];$pl=[1=>'Tinggi',2=>'Normal',3=>'Rendah']; ?>
                      <div class="dropdown">
                        <span class="priority-dot-btn" data-toggle="dropdown" id="dot-<?= $items['todo_item_id'] ?>" data-item-id="<?= $items['todo_item_id'] ?>" title="<?= $pl[$p] ?>" style="width:14px;height:14px;border-radius:50%;background:<?= $pc[$p] ?> !important;display:inline-block;cursor:pointer;box-shadow:0 0 0 2px rgba(0,0,0,.12);flex-shrink:0;"></span>
                        <div class="dropdown-menu dropdown-menu-left shadow-sm py-1" style="min-width:110px;font-size:12px;">
                          <h6 class="dropdown-header py-1 px-2" style="font-size:10px;text-transform:uppercase;">Prioritas</h6>
                          <a class="dropdown-item d-flex align-items-center py-1 priority-item" href="#" data-item-id="<?= $items['todo_item_id'] ?>" data-priority="1"><span style="width:8px;height:8px;border-radius:50%;background:#ef4444;display:inline-block;margin-right:6px;"></span>Tinggi</a>
                          <a class="dropdown-item d-flex align-items-center py-1 priority-item" href="#" data-item-id="<?= $items['todo_item_id'] ?>" data-priority="2"><span style="width:8px;height:8px;border-radius:50%;background:#f59e0b;display:inline-block;margin-right:6px;"></span>Normal</a>
                          <a class="dropdown-item d-flex align-items-center py-1 priority-item" href="#" data-item-id="<?= $items['todo_item_id'] ?>" data-priority="3"><span style="width:8px;height:8px;border-radius:50%;background:#94a3b8;display:inline-block;margin-right:6px;"></span>Rendah</a>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>

              <?php if ($pager->getPageCount() > 0): 
                $currentPage = $pager->getCurrentPage('default');
                $total = $todo_total;
                $start = ($currentPage - 1) * $perPage + 1;
                $end = min($currentPage * $perPage, $total);
              ?>
                <div class="row align-items-center mt-4">
                  <div class="col-md-6 text-muted" style="font-size: 13px;">
                    Showing <?= $start ?> to <?= $end ?> of <?= $total ?> entries
                  </div>
                  <div class="col-md-6 d-flex justify-content-end">
                    <?= $pager->links('default', 'datatables_pagination') ?>
                  </div>
                </div>
              <?php endif; ?>
            <?php else: ?>
              <div class="alert alert-light"><?= lang('Dashboard.dashboard_no_tasks') ?></div>
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="alert alert-warning mt-3"><?= lang('Dashboard.xin_error_unauthorized_module') ?></div>
      <?php endif; ?>
    </div>
  </div>

  <style>
    .done-task {
      opacity: 0.6;
      text-decoration: line-through;
    }

    .custom-control-input:checked~.custom-control-label::before {
      background-color: #28a745;
      border-color: #28a745;
    }

    .custom-control-label {
      cursor: pointer;
    }

    .copy-btn {
      background: none;
      color: #94a3b8;
      border: none;
      padding: 2px 4px;
      border-radius: 50%;
      width: 26px;
      height: 26px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: color .2s, background .2s;
      font-size: 13px;
    }

    .copy-btn:hover, .copy-btn:active {
      background: #f1f5f9;
      color: #4680ff;
    }

    .transfer-btn {
      background: none;
      color: #94a3b8;
      border: none;
      padding: 2px 4px;
      border-radius: 50%;
      width: 26px;
      height: 26px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: color .2s, background .2s;
      font-size: 13px;
      margin-right: 0 !important;
    }

    .transfer-btn:hover, .transfer-btn:active {
      background: #f1f5f9;
      color: #f59e0b;
    }

    .edit-todo-btn {
      background: none;
      color: #94a3b8;
      border: none;
      padding: 2px 4px;
      border-radius: 50%;
      width: 26px;
      height: 26px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: color .2s, background .2s;
      font-size: 12px;
    }
    .edit-todo-btn:hover, .edit-todo-btn:active {
      background: #f1f5f9;
      color: #4680ff;
    }

    /* Hover Action Styles */
    .todo-item-row {
      position: relative;
      transition: all 0.2s ease;
      border-radius: 6px;
    }
    .todo-item-row:hover {
      background-color: #f8fafc;
    }
    .overlay-edit {
      opacity: 0;
      visibility: hidden;
      transition: all 0.2s ease;
    }
    .todo-item-row:hover .overlay-edit {
      opacity: 1 !important;
      visibility: visible !important;
    }
    .btn-light-primary { background: #eef2ff; color: #4680ff; border: none; }
    .btn-light-success { background: #f0fdf4; color: #22c55e; border: none; }
    .btn-light-danger { background: #fef2f2; color: #ef4444; border: none; }
    .btn-light-info { background: #f0f9ff; color: #00b8d9; border: none; }
    .btn-light-warning { background: #fffbeb; color: #f59e0b; border: none; }
    .btn-icon { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; padding: 0; }
  </style>
  <style>
    .priority-dot-btn {
      transition: background .2s ease !important;
      background-color: unset !important;
      border: none !important;
      display: inline-block !important;
      flex-shrink: 0 !important;
    }
  </style>

  <!-- Modal Edit Todo -->
  <div class="modal fade" id="editTodoModal" tabindex="-1" aria-labelledby="editTodoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editTodoModalLabel"><i class="fa fa-pencil-alt mr-2 text-primary"></i> Edit Todo</h5>
          <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="edit_todo_id">
          <div class="form-group mb-0">
            <label class="font-weight-bold">Deskripsi</label>
            <textarea id="edit_todo_desc" class="form-control" rows="3" placeholder="Tulis deskripsi todo..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-primary" id="saveEditTodoBtn">
            <i class="fa fa-save mr-1"></i> Simpan
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="transferModal" tabindex="-1" aria-labelledby="transferModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="transferForm" action="<?= site_url('erp/todo/transfer_todo') ?>" method="POST">
          <?= csrf_field() ?>
          <div class="modal-header">
            <h5 class="modal-title" id="transferModalLabel">Transfer Todo</h5>
          </div>
          <div class="modal-body">
            <input type="hidden" name="employee_id" value="<?= isset($selected_employee['user_id']) ? $selected_employee['user_id'] : '' ?>">
            <input type="hidden" name="todo_item_id" id="transfer_todo_item_id" value="">
            <input type="hidden" name="page_default" value="<?= $pager ? $pager->getCurrentPage('default') : 1 ?>">
            <input type="hidden" name="page_employee" value="<?= $employee_pager ? $employee_pager->getCurrentPage('employee') : 1 ?>">
            <div class="mb-3">
              <label for="transfer_user_id" class="form-label">Pilih User</label>
              <select name="transfer_user_id" id="transfer_user_id" class="form-select" required>
                <?php foreach ($employees as $emp): ?>
                  <option value="<?= $emp['user_id'] ?>"><?= $emp['first_name'] . ' ' . $emp['last_name'] ?>[<?= $emp['incomplete_todo'] ?> tasks]</option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary">Transfer</button>
            <button type="button" id="transferCancelBtn" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" />
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> 
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

  <script>
  // ==========================================================
  // 1. DEFINISI FUNGSI GLOBAL (Biarkan fungsi ini di luar document.ready)
  // ==========================================================

  function uncheck_all_my_regular_todos() {
    if (!confirm('Are you sure you want to uncheck all completed regular tasks?')) {
      return;
    }

    const todoIds = [];

    $('#regular-todos-list-container form[action*="update_item"]').each(function() {
      const form = $(this);
      const checkbox = form.find('.custom-control-input:checked');

      if (checkbox.length > 0) {
        const parts = form.attr('action').split('/');
        const todoId = parts[parts.length - 1];
        todoIds.push(todoId);
      }
    });

    if (todoIds.length === 0) {
      alert('No completed regular tasks found to uncheck.');
      return;
    }

    const ajaxUrl = '<?= site_url("erp/todo/uncheck_all_my_regular_todos") ?>';

    $.ajax({
      url: ajaxUrl,
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      },
      data: {
        todo_ids: todoIds,
        <?= csrf_token() ?>: '<?= csrf_hash() ?>'
      },
      dataType: 'json',
      beforeSend: function() {
        $('#uncheckAllRegularBtn')
          .prop('disabled', true)
          .html('<i class="fas fa-spinner fa-spin"></i> Unchecking...');
      },
      success: function(response) {
        if (response.success) {
          alert(response.message);
          location.reload();
        } else {
          alert('Error: ' + response.message);
        }
      },
      error: function(xhr) {
        console.error(xhr.responseText);
        alert('AJAX Error (' + xhr.status + ')');
      },
      complete: function() {
        $('#uncheckAllRegularBtn')
          .prop('disabled', false)
          .html('<i class="fas fa-undo"></i> Uncheck All Completed Regular Tasks');
      }
    });
  }

  function openEditModal(todoId, description) {
    document.getElementById('edit_todo_id').value   = todoId;
    document.getElementById('edit_todo_desc').value = description;
    $('#editTodoModal').modal('show');
    setTimeout(function() { document.getElementById('edit_todo_desc').focus(); }, 400);
  }

  function copyText(btn, text) {
    var temp = document.createElement('input');
    temp.value = text;
    document.body.appendChild(temp);
    temp.select();
    document.execCommand('copy');
    document.body.removeChild(temp);
    btn.style.backgroundColor = 'rgb(0, 187, 255)';
    setTimeout(function() {
      btn.style.backgroundColor = 'rgb(0, 119, 237)';
    }, 1000);
    var alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-success';
    alertDiv.style.position = 'fixed';
    alertDiv.style.top = '10px';
    alertDiv.style.left = '50%';
    alertDiv.style.transform = 'translateX(-50%)';
    alertDiv.style.zIndex = '9999';
    alertDiv.textContent = 'Copied!';
    document.body.appendChild(alertDiv);
    setTimeout(function() {
      alertDiv.style.transition = 'opacity 0.5s';
      alertDiv.style.opacity = '0';
      setTimeout(function() {
        if (alertDiv.parentNode) {
          alertDiv.parentNode.removeChild(alertDiv);
        }
      }, 500);
    }, 2000);
  }

  function openTransferModal(todoId) {
    document.getElementById('transfer_todo_item_id').value = todoId;
    var transferModal = new bootstrap.Modal(document.getElementById('transferModal'));
    transferModal.show();
  }

  window.addEventListener("beforeunload", function() {
    sessionStorage.setItem("scrollPos", window.pageYOffset);
  });


  // ==========================================================
  // 2. JQUERY READY BLOK (Script utama berjalan di sini)
  // ==========================================================

  $(document).ready(function() {
    // Existing Logic
    $('#uncheckAllRegularBtn').on('click', uncheck_all_my_regular_todos);

    $('#employee_select').select2({
      placeholder: '<?= lang("Main.xin_choose_an_employee") ?>',
      allowClear: true,
      width: 'resolve'
    }).on('change', function() {
      this.form.submit();
    });
    $('#regular_user_ids').select2({
      placeholder: '<?= lang("Dashboard.xin_select_users") ?>',
      width: '100%'
    });
    $('#recurring_user_ids').select2({
      placeholder: '<?= lang("Dashboard.xin_select_users") ?>',
      width: '100%'
    });
    $('#transfer_user_id').select2({
      placeholder: 'Search for user...',
      width: '100%'
    });

    $('#toggleRecurringForm').click(function() {
      $('#recurringForm').slideToggle("fast", function() {
        var icon = $('#toggleIcon');
        if (icon.hasClass('fa-plus')) {
          icon.removeClass('fa-plus').addClass('fa-minus');
        } else {
          icon.removeClass('fa-minus').addClass('fa-plus');
        }
      });
    });

    const transferModalEl = document.getElementById('transferModal');
    if (transferModalEl) {
      const dismissButtons = transferModalEl.querySelectorAll('[data-bs-dismiss="modal"]');
      dismissButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
          if (btn.hasAttribute('data-bs-dismiss')) {
            new bootstrap.Modal(transferModalEl).hide();
          }
        });
      });
    }

    const recurringType = document.getElementById('recurring_type');
    const recurringDay = document.getElementById('recurring_day');
    const recurringDate = document.getElementById('recurring_date');

    function updateRecurringFields() {
      const selected = recurringType.value;
      if (selected === 'by_day') {
        recurringDay.disabled = false;
        recurringDate.disabled = true;
        recurringDate.value = '';
      } else if (selected === 'by_date') {
        recurringDate.disabled = false;
        recurringDay.disabled = true;
        recurringDay.value = '';
      } else {
        recurringDay.disabled = true;
        recurringDate.disabled = true;
        recurringDay.value = '';
        recurringDate.value = '';
      }
    }
    recurringType.addEventListener('change', updateRecurringFields);

    document.querySelector('form[name="add_todo_recurring"]').addEventListener('submit', function() {
      const selected = recurringType.value;
      if (selected === 'by_day') {
        recurringDay.disabled = false;
      } else if (selected === 'by_date') {
        recurringDate.disabled = false;
      }
    });

    flatpickr('#recurring_end_date', {
      dateFormat: 'Y-m-d',
      allowInput: true,
      defaultDate: null,
    });

    var scrollPos = sessionStorage.getItem("scrollPos");
    if (scrollPos) {
      window.scrollTo(0, parseInt(scrollPos));
      sessionStorage.removeItem("scrollPos");
    }

    // ========================================================
    // [NEW] FIX FOR DOUBLE CLICK / DEBOUNCE (0.5s JEDA)
    // ========================================================
    $(document).on('change', '.todo-checkbox', function(e) {
      e.preventDefault();

      var checkbox = $(this);
      var form = checkbox.closest('form');
      var url = form.attr('action');
      var label = checkbox.closest('label');

      // Prevent rapid double clicks within 0.5s (500ms)
      if (checkbox.data('processing') || checkbox.is(':disabled')) {
        return false;
      }

      // Lock checkbox & label for 0.5s
      checkbox.data('processing', true).prop('disabled', true);
      label.css('pointer-events', 'none');

      // Visual update immediately (feels faster)
      if (checkbox.is(':checked')) {
        label.addClass('done-task');
      } else {
        label.removeClass('done-task');
      }

      $.ajax({
        url: url,
        type: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function(response) {
          if (response.success) {
            toastr.success(response.message);
            // Reload gently after 0.5s
            setTimeout(function() {
              location.reload();
            }, 500);
          } else {
            toastr.error(response.message || "Error updating task");
            // Revert checkbox if failed
            checkbox.prop('checked', !checkbox.is(':checked'));
            if (checkbox.is(':checked')) {
              label.addClass('done-task');
            } else {
              label.removeClass('done-task');
            }
            setTimeout(function() {
              checkbox.data('processing', false).prop('disabled', false);
              label.css('pointer-events', 'auto');
            }, 500);
          }
        },
        error: function() {
          toastr.error("An error occurred");
          checkbox.prop('checked', !checkbox.is(':checked'));
          if (checkbox.is(':checked')) {
            label.addClass('done-task');
          } else {
            label.removeClass('done-task');
          }
          setTimeout(function() {
            checkbox.data('processing', false).prop('disabled', false);
            label.css('pointer-events', 'auto');
          }, 500);
        }
      });
    });
    // ========================================================

    // ── Priority dot dropdown ─────────────────────────────────────
    $(document).on('click', '.priority-item', function(e) {
      e.preventDefault();
      var itemId   = $(this).data('item-id');
      var priority = parseInt($(this).data('priority'));
      var colors   = {1: '#ef4444', 2: '#f59e0b', 3: '#94a3b8'};
      var labels   = {1: 'Tinggi', 2: 'Normal', 3: 'Rendah'};

      // Ambil CSRF token fresh - sistem pakai nama 'csrf_token'
      var csrfToken = $('input[name="csrf_token"]').first().val()
                   || '<?= csrf_hash() ?>';

      $.post('<?= site_url("erp/todo/update_priority") ?>', {
        item_id:    itemId,
        priority:   priority,
        csrf_token: csrfToken
      }, function(res) {
        // Update semua CSRF field di halaman
        $('input[name="csrf_token"]').val(res.csrf_hash);

        if (res.success) {
          var dot = $('#dot-' + itemId);
          dot.attr('style', dot.attr('style').replace(/background:[^;]+/, 'background:' + colors[priority] + ' !important'));
          dot.attr('title', labels[priority]);
          toastr.success('Prioritas: ' + labels[priority]);
        } else {
          toastr.error('Gagal update prioritas');
        }
      }, 'json').fail(function(xhr) {
        toastr.error('Error ' + xhr.status + ': ' + xhr.statusText);
      });
    });
    // ────────────────────────────────────────────────────────────────

    // ── EDIT TODO ────────────────────────────────────────────────────
    document.getElementById('saveEditTodoBtn').addEventListener('click', function() {
      var todoId = document.getElementById('edit_todo_id').value;
      var desc   = document.getElementById('edit_todo_desc').value.trim();
      if (!desc) { toastr.warning('Deskripsi tidak boleh kosong.'); return; }

      var btn = this;
      btn.disabled = true;
      btn.innerHTML = '<i class="fa fa-spinner fa-spin mr-1"></i> Menyimpan...';

      var fd = new FormData();
      fd.append('todo_item_id', todoId);
      fd.append('description',  desc);
      var csrfName = '<?= csrf_token() ?>';
      var csrfVal  = $('input[name="' + csrfName + '"]').first().val() || '<?= csrf_hash() ?>';
      fd.append(csrfName, csrfVal);

      fetch('<?= site_url('erp/todo/edit_todo') ?>', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(function(data) {
          btn.disabled = false;
          btn.innerHTML = '<i class="fa fa-save mr-1"></i> Simpan';
          if (data.success) {
            toastr.success(data.message);
            $('#editTodoModal').modal('hide');
            // Update teks di DOM langsung tanpa reload
            document.querySelectorAll('[onclick*="openEditModal(\'' + todoId + '\'"]').forEach(function(el) {
              el.setAttribute('onclick', "openEditModal('" + todoId + "', '" + data.description.replace(/'/g, "\\'") + "')");
            });
            // Update label teks
            var form = document.querySelector('form[action*="update_item/' + todoId + '"]');
            if (form) {
              var label = form.querySelector('.custom-control-label');
              if (label) { label.childNodes[0].textContent = data.description + ' '; }
            }
          } else {
            toastr.error(data.message);
          }
        })
        .catch(function() {
          btn.disabled = false;
          btn.innerHTML = '<i class="fa fa-save mr-1"></i> Simpan';
          toastr.error('Terjadi kesalahan.');
        });
    });

    // Simpan juga pakai Ctrl+Enter di textarea
    document.getElementById('edit_todo_desc').addEventListener('keydown', function(e) {
      if (e.ctrlKey && e.key === 'Enter') document.getElementById('saveEditTodoBtn').click();
    });
    // ── END EDIT TODO ────────────────────────────────────────────────

  });

  // ── HELPER SETUP IMAGE UPLOAD & PASTE ───────────────────────────────────
  function setupTodoImageUpload(fileInputId, descInputId, pickBtnId, previewBoxId, previewImgId) {
    var fileInput  = document.getElementById(fileInputId);
    var descInput  = document.getElementById(descInputId);
    var pickBtn    = document.getElementById(pickBtnId);
    var previewBox = document.getElementById(previewBoxId);
    var previewImg = document.getElementById(previewImgId);

    if (!fileInput || !descInput) return;

    // Klik tombol Image Picker
    if (pickBtn) {
      pickBtn.addEventListener('click', function(e) {
        e.preventDefault();
        fileInput.click();
      });
    }

    // File terpilih via dialog file picker
    fileInput.addEventListener('change', function(e) {
      if (this.files && this.files[0]) {
        var file = this.files[0];
        var reader = new FileReader();
        reader.onload = function(ev) {
          if (previewImg) previewImg.src = ev.target.result;
          if (previewBox) previewBox.style.display = 'block';
        };
        reader.readAsDataURL(file);
      }
    });

    // Paste gambar clipboard langsung di input teks
    descInput.addEventListener('paste', function(e) {
      var items = (e.clipboardData || window.clipboardData).items;
      if (!items) return;
      for (var i = 0; i < items.length; i++) {
        if (items[i].type.indexOf('image') !== -1) {
          var blob = items[i].getAsFile();
          var dt = new DataTransfer();
          dt.items.add(new File([blob], 'pasted-image-' + Date.now() + '.png', { type: blob.type }));
          fileInput.files = dt.files;

          var reader = new FileReader();
          reader.onload = function(ev) {
            if (previewImg) previewImg.src = ev.target.result;
            if (previewBox) previewBox.style.display = 'block';
          };
          reader.readAsDataURL(blob);

          if (typeof toastr !== 'undefined') {
            toastr.info('Gambar berhasil ditempel!');
          }
          break;
        }
      }
    });
  }

  // Inisialisasi untuk form penugasan orang lain & form tugas sendiri
  setupTodoImageUpload('todo_image_input_other', 'regular_task_description_other', 'btn_pick_image_other', 'todo_image_preview_box_other', 'todo_image_preview_other');
  setupTodoImageUpload('todo_image_input_self', 'regular_task_description_self', 'btn_pick_image_self', 'todo_image_preview_box_self', 'todo_image_preview_self');

  function removeTodoImagePreviewOther() {
    var fi = document.getElementById('todo_image_input_other');
    if (fi) fi.value = '';
    var box = document.getElementById('todo_image_preview_box_other');
    if (box) box.style.display = 'none';
    var img = document.getElementById('todo_image_preview_other');
    if (img) img.src = '';
  }

  function removeTodoImagePreviewSelf() {
    var fi = document.getElementById('todo_image_input_self');
    if (fi) fi.value = '';
    var box = document.getElementById('todo_image_preview_box_self');
    if (box) box.style.display = 'none';
    var img = document.getElementById('todo_image_preview_self');
    if (img) img.src = '';
  }

  // ── POPUP GAMBAR TODO (FULL VIEW) ───────────────────────────────────
  function openTodoImageModal(url) {
    var modalHtml = '<div id="todoImageModal" onclick="closeTodoImageModal()" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.85);z-index:9999;display:flex;align-items:center;justify-content:center;cursor:zoom-out;">' +
      '<img src="' + url + '" style="max-width:90%;max-height:90%;border-radius:8px;box-shadow:0 4px 30px rgba(0,0,0,.5);">' +
      '<span onclick="closeTodoImageModal()" style="position:absolute;top:20px;right:30px;color:#fff;font-size:32px;cursor:pointer;">&times;</span>' +
      '</div>';
    var div = document.createElement('div');
    div.innerHTML = modalHtml;
    document.body.appendChild(div.firstChild);
  }
  function closeTodoImageModal() {
    var m = document.getElementById('todoImageModal');
    if (m) m.remove();
  }
</script>