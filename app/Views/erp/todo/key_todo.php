  <?php

  use App\Models\SystemModel;
  use App\Models\RolesModel;
  use App\Models\UsersModel;
  use App\Models\TodoModel;

  $session  = \Config\Services::session();
  $usession = $session->get('sup_username');
  // Variabel $user_info, $employees, $selected_employee, $employee_todos, $todo sudah disiapkan di controller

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
      <?php if ($user_info['user_type'] == 'company' || in_array('todo_ist', staff_role_resource())): ?>
        <div class="card">
          <div class="card-header">
            <h5><?= lang('Dashboard.dashboard_to_do_list'); ?></h5>
            <?php if ($user_info['user_type'] == 'company' && !empty($employees)): ?>
              <div class="float-right">
                <form method="get" action="<?= site_url('erp/todo') ?>">
                  <select name="employee_id" id="employee_select" class="form-control-sm">
                    <option value=""><?= lang('Dashboard.dashboard_view_employee_todo') ?></option>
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

          <div class="card-body">
            <?php if (session()->getFlashdata('error')): ?>
              <div class="alert alert-danger"><?= session()->getFlashdata('error') ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('success')): ?>
              <div class="alert alert-success"><?= session()->getFlashdata('success') ?></div>
            <?php endif; ?>

            <?php if ($user_info['user_type'] == 'company' && isset($selected_employee) && $selected_employee): ?>
              <h6 class="text-muted mb-3">
                <?= lang('Dashboard.dashboard_viewing_todo_for') ?>
                <strong><?= $selected_employee['first_name'] . ' ' . $selected_employee['last_name'] ?></strong>
              </h6>
              <h6 class="mb-3"><?= lang('Dashboard.dashboard_create_todo'); ?> (Create Task List)</h6>
              <?= form_open('erp/todo/add_todo', ['name' => 'add_todo_other', 'autocomplete' => 'off']) ?>
              <input type="hidden" name="type" value="add_regular">
              <input type="hidden" name="employee_id" value="<?= $selected_employee['user_id'] ?>">
              <div class="input-group mb-3">
                <input type="text" name="regular_task_description" class="form-control" placeholder="<?= lang('Dashboard.dashboard_create_todo') ?>..." required>
                <div class="input-group-append">
                  <button type="submit" class="btn btn-secondary"><i class="fa fa-plus"></i> <?= lang('Main.xin_add') ?></button>
                </div>
              </div>
              <?= form_close() ?>
              <hr>
              <?php if (!empty($employee_todos)): ?>
                <?php foreach ($employee_todos as $etodo): ?>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <form method="POST" action="<?= site_url('erp/todo/update_item/' . $etodo['todo_item_id']) ?>" class="w-100">
                      <?= csrf_field() ?>
                      <label class="custom-control custom-checkbox mb-0 w-100 <?= $etodo['is_done'] ? 'done-task' : '' ?>">
                        <input type="checkbox" class="custom-control-input todo-checkbox" <?= $etodo['is_done'] ? 'checked' : '' ?>>
                        <span class="custom-control-label"><?= $etodo['description'] ?>
                          <?php if (isset($etodo['is_recurring']) && $etodo['is_recurring'] == 1): ?>
                            <span class="badge badge-info ml-2"><?= lang('Dashboard.xin_recurring') ?></span>
                          <?php endif; ?>
                        </span>
                      </label>
                    </form>

                    <button type="button" class="btn copy-btn mr-2" onclick="copyText(this, '<?= addslashes($etodo['description']); ?>');"><i class="fa fa-copy"></i></button>

                    <?php if ($user_info['user_type'] == 'company'): ?>
                      <button type="button" class="btn transfer-btn mr-2" onclick="openTransferModal('<?= $etodo['todo_item_id'] ?>');"><i class="fa fa-exchange-alt"></i></button>
                    <?php endif; ?>

                    <form method="POST" action="<?= site_url('erp/todo/delete_todo') ?>" class="ml-2">
                      <?= csrf_field() ?>
                      <input type="hidden" name="_method" value="DELETE">
                      <input type="hidden" name="employee_id" value="<?= $selected_employee['user_id'] ?>">
                      <input type="hidden" name="field_id" value="<?= $etodo['todo_item_id'] ?>">
                      <button type="submit" class="btn btn-link text-danger p-0" onclick="return confirm('<?= lang('Main.xin_confirm_delete') ?>')"><i class="far fa-trash-alt"></i></button>
                    </form>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="alert alert-light"><?= lang('Dashboard.dashboard_no_todo_found') ?></div>
              <?php endif; ?>
            <?php endif; ?> <hr>
            <h5 class="mb-3"><?= lang('Dashboard.dashboard_your_todos') ?></h5>
            <h6 class="mb-3"><?= lang('Dashboard.dashboard_create_todo'); ?> (Create Task List)</h6>
            <?= form_open('erp/todo/add_todo', ['name' => 'add_todo_regular', 'autocomplete' => 'off']) ?>
            <input type="hidden" name="type" value="add_regular">
            <div class="input-group mb-3">
              <input type="text" name="regular_task_description" class="form-control" placeholder="<?= lang('Dashboard.dashboard_create_todo') ?>..." required>
              <div class="input-group-append">
                <button type="submit" class="btn btn-secondary"><i class="fa fa-plus"></i> <?= lang('Main.xin_add') ?></button>
              </div>
            </div>
            <?= form_close() ?>

            <button type="button" id="toggleRecurringForm" class="btn btn-info btn-sm mb-3">
              <i id="toggleIcon" class="fa fa-plus"></i>
            </button>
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
            <hr>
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
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <form method="POST" action="<?= site_url('erp/todo/update_item/' . $items['todo_item_id']) ?>" class="w-100">
                        <?= csrf_field() ?>
                        <label class="custom-control custom-checkbox mb-0 w-100 <?= $items['is_done'] ? 'done-task' : '' ?>">
                          <input type="checkbox" class="custom-control-input todo-checkbox" <?= $items['is_done'] ? 'checked' : '' ?>>
                          <span class="custom-control-label"><?= $items['description'] ?></span>
                        </label>
                      </form>
                      <div class="ml-2 d-flex align-items-center">
                        <button type="button" class="btn copy-btn mr-2" onclick="copyText(this, '<?= addslashes($items['description']); ?>');">
                          <i class="fa fa-copy"></i>
                        </button>
                        <form method="POST" action="<?= site_url('erp/todo/delete_todo') ?>" class="ml-2">
                          <?= csrf_field() ?>
                          <input type="hidden" name="_method" value="DELETE">
                          <input type="hidden" name="field_id" value="<?= $items['todo_item_id'] ?>">
                          <button type="submit" class="btn btn-link text-danger p-0" onclick="return confirm('<?= lang('Main.xin_confirm_delete') ?>')">
                            <i class="far fa-trash-alt"></i>
                          </button>
                        </form>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if (!empty($recurring_todos)): ?>
                <h6 class="mb-2"><?= lang('Dashboard.dashboard_recurring_todos'); ?></h6>
                <?php foreach ($recurring_todos as $items): ?>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <form method="POST" action="<?= site_url('erp/todo/update_item/' . $items['todo_item_id']) ?>" class="w-100">
                      <?= csrf_field() ?>
                      <label class="custom-control custom-checkbox mb-0 w-100 <?= $items['is_done'] ? 'done-task' : '' ?>">
                        <input type="checkbox" class="custom-control-input todo-checkbox" <?= $items['is_done'] ? 'checked' : '' ?>>
                        <span class="custom-control-label"><?= $items['description'] ?>
                          <span class="badge badge-info ml-2"><?= lang('Dashboard.xin_recurring') ?></span>
                        </span>
                      </label>
                    </form>
                    <div class="ml-2 d-flex align-items-center">
                      <button type="button" class="btn copy-btn mr-2" onclick="copyText(this, '<?= addslashes($items['description']); ?>');">
                        <i class="fa fa-copy"></i>
                      </button>
                      <form method="POST" action="<?= site_url('erp/todo/delete_todo') ?>" class="ml-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_method" value="DELETE">
                        <input type="hidden" name="field_id" value="<?= $items['todo_item_id'] ?>">
                        <button type="submit" class="btn btn-link text-danger p-0" onclick="return confirm('<?= lang('Main.xin_confirm_delete') ?>')">
                          <i class="far fa-trash-alt"></i>
                        </button>
                      </form>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
              <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-2">
                <form method="get" class="d-flex align-items-center gap-2">
                  <label for="perPage" class="form-label mb-0 me-2">Items per page: </label>
                  <select name="perPage" id="perPage" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    <?php foreach ([5, 10, 25, 50] as $option): ?>
                      <option value="<?= $option ?>" <?= $perPage == $option ? 'selected' : '' ?>>
                        <?= $option ?>
                      </option>
                    <?php endforeach; ?>
                  </select>

                  <?php if (!empty($query['employee_id'])): ?>
                    <input type="hidden" name="employee_id" value="<?= esc($query['employee_id']) ?>">
                  <?php endif; ?>
                </form>
              </div>

              <div class="mt-4 d-flex justify-content-center">
                <?= $pager->links('default', 'custom_pagination') ?>
              </div>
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
      background-color: rgb(0, 119, 237);
      color: #ffffff;
      border: none;
      padding: 0.4rem 0.6rem;
      border-radius: 0.25rem;
      transition: background-color 0.3s;
    }

    .copy-btn:hover,
    .copy-btn:active {
      background-color: rgb(0, 187, 255);
      color: #ffffff;
    }

    .transfer-btn {
      background-color: #ffc107;
      color: #212529;
      border: none;
      padding: 0.4rem 0.6rem;
      border-radius: 0.25rem;
      transition: background-color 0.3s;
    }

    .transfer-btn:hover,
    .transfer-btn:active {
      background-color: #e0a800;
      color: #212529;
    }
  </style>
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
            <button type="button" id="transferCancelBtn" class="btn btn-secondary" data-dismiss="modal">Batal</button>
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
    // [NEW] FIX FOR BLACK SCREEN (AJAX CHECKBOX)
    // ========================================================
    $('.todo-checkbox').on('change', function(e) {
      e.preventDefault();

      var checkbox = $(this);
      var form = checkbox.closest('form');
      var url = form.attr('action');
      var label = checkbox.closest('label');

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
            // Optional: Reload gently if you need to update counts/stats
            setTimeout(function() {
              location.reload();
            }, 500);
          } else {
            toastr.error(response.message || "Error updating task");
            // Revert checkbox if failed
            checkbox.prop('checked', !checkbox.is(':checked'));
          }
        },
        error: function() {
          toastr.error("An error occurred");
          checkbox.prop('checked', !checkbox.is(':checked'));
        }
      });
    });
    // ========================================================

  });
</script>