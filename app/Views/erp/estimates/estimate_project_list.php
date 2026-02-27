<?php
use App\Models\UsersModel;
use App\Models\ConstantsModel;
use App\Models\EstimatesitemsModel;

// Helper models for display logic only
$UsersModel = new UsersModel();
$ConstantsModel = new ConstantsModel();
$EstimatesitemsModel = new EstimatesitemsModel();
?>

<?php if (in_array('invoice2', staff_role_resource()) || in_array('invoice_calendar', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
  <div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
    <ul class="nav nav-tabs step-anchor">
      <li class="nav-item active">
        <a href="<?= site_url('erp/estimates-list'); ?>" class="mb-3 nav-link">
          <span class="sw-done-icon feather icon-check-circle"></span>
          <span class="sw-icon feather icon-calendar"></span>
          <?= lang('Dashboard.xin_estimates'); ?>
        </a>
      </li>
      <li class="nav-item clickable">
        <a href="<?= site_url('erp/estimates-calendar'); ?>" class="mb-3 nav-link">
          <span class="sw-done-icon feather icon-check-circle"></span>
          <span class="sw-icon fas fa-calendar-plus"></span>
          <?= lang('Dashboard.xin_quote_calendar'); ?>
        </a>
      </li>
    </ul>
  </div>
  <hr class="border-light m-0 mb-3">
<?php } ?>

<div class="card" style="border:1px solid #ccc; padding:20px; border-radius:10px; background:#f9f9f9;">
  <h4 style="margin-bottom:10px;">📊 Worklog Bulan Ini</h4>
  <div style="margin-bottom:8px;">✅ <strong>Dikerjakan:</strong> <?= $completed_worklogs; ?></div>
  <div>🎯 <strong>Target Bulanan:</strong> <?= $target_worklogs; ?></div>
  <div style="margin-top:10px;">
    <progress value="<?= $completed_worklogs; ?>" max="<?= $target_worklogs; ?>" style="width:100%; height:20px;"></progress>
  </div>
</div>

<div class="row">
  <div class="col-xl-12 col-lg-12 filter-bar invoice-list">
    <nav class="navbar m-b-30 p-10">
      <ul class="nav">
        <li class="nav-item f-text active"><?= lang('Main.xin_list_all'); ?> <?= lang('Dashboard.xin_estimates'); ?></li>
      </ul>
      
      <div class="nav-item nav-grid f-view d-flex">
        <?php if (in_array('estimate3', staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
          <a href="<?= site_url() . 'erp/create-new-estimate'; ?>" class="btn waves-effect waves-light btn-primary btn-sm m-0 text-nowrap mr-1">
            <i data-feather="plus"></i> <?= lang('Main.xin_create_new_estimate'); ?>
          </a>
        <?php } ?>

        <?php if ($user_info['user_type'] == 'company'): ?>
          <select id="designation_select" class="form-control form-control-sm mr-2" style="width: 200px;">
            <option value="">Filter by Role (All)</option>
            <?php foreach ($designations as $des): ?>
              <option value="<?= $des['designation_id'] ?>" <?= ($des['designation_id'] == $selected_designation) ? "selected" : "" ?>>
                <?= $des['designation_name'] ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>

      <div class="nav-item nav-grid f-view d-flex">
        <?php if (!empty($search)): ?>
          <a href="<?= site_url('erp/estimates-list'); ?>" class="btn btn-outline-secondary mr-1" title="Reset"><i class="fas fa-times"></i></a>
        <?php endif; ?>
        <form method="get" action="<?= site_url('erp/estimates-list'); ?>" class="w-100">
          <?php if(!empty($selected_designation)): ?><input type="hidden" name="designation_id" value="<?= $selected_designation ?>"><?php endif; ?>
          <div class="d-flex align-items-center" style="gap: 0.5rem;">
            <input type="text" name="search" class="form-control form-control-sm" value="<?= esc($search) ?>" placeholder="Search..." style="max-width: 250px;">
            <button class="btn btn-sm btn-primary" type="submit">Search</button>
          </div>
        </form>
      </div>
    </nav>
  </div>

  <div class="container-fluid">
    <div class="row">
      <?php foreach ($get_invoices as $r): ?>
        <?php
        $invoice_date = isset($r['estimate_date']) ? date('d-m-Y', strtotime($r['estimate_date'])) : '--';
        $client_info = $UsersModel->where('user_id', $r['client_id'])->first();
        $client_name = ($client_info) ? trim($client_info['first_name'] . ' ' . $client_info['last_name']) : lang('Main.xin_client_not_found');
        
        // Status Logic
        if ($r['status'] == 1) {
            $status = '<span class="badge badge-light-success">Invoiced</span>';
        } elseif ($r['status'] == 2) {
            $status = '<span class="badge badge-light-danger">Cancelled</span>';
        } else {
            $status = '<span class="badge badge-light-primary">Estimated</span>';
        }
        ?>
        <div class="col-lg-4 col-md-12">
          <div class="card card-border-c-blue">
            <div class="card-body">
              <div class="mb-0">
                <h5 class="d-inline-block m-b-10"><?= htmlspecialchars($client_name); ?></h5>
                <div class="float-right"><?= $status; ?></div>
              </div>
              <div class="m-t-0">
                <div class="task-list-table">
                  <p class="task-due"><strong class="label label-primary" style="font-size: 25px; padding: 2px 6px;"><?= $invoice_date; ?></strong></p>
                </div>
                <div class="task-board m-0 float-right">
                  <a href="<?= site_url('erp/estimate-detail/' . uencode($r['estimate_id'])); ?>" class="btn btn-primary"><i class="fas fa-eye m-0"></i></a>
                  
                  <div class="dropdown-secondary dropdown d-inline">
                    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown"><i class="fas fa-bars"></i></button>
                    <div class="dropdown-menu dropdown-menu-right">
                      
                      <?php if ($r['status'] == 0 && (in_array('estimate4', staff_role_resource()) || $user_info['user_type'] == 'company')): ?>
                        <a class="dropdown-item" href="<?= site_url('erp/edit-estimate/' . uencode($r['estimate_id'])); ?>">
                            <i class="fas fa-edit mr-2"></i> <?= lang('Main.xin_edit_estimate'); ?>
                        </a>
                      <?php endif; ?>

                      <a class="dropdown-item" href="<?= site_url('erp/print-estimate/' . uencode($r['estimate_id'])); ?>">
                          <i class="fas fa-download mr-2"></i> Download
                      </a>
                      
                      <a class="dropdown-item delete" href="#!" data-toggle="modal" data-target=".delete-modal" data-record-id="<?= uencode($r['estimate_id']); ?>">
                          <i class="feather icon-trash-2"></i> Remove
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php if (isset($pager)): ?>
  <div class="d-flex justify-content-center mt-3"><?= $pager->links('default', 'bootstrap_full'); ?></div>
<?php endif; ?>
</div>
<hr>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
  $(document).ready(function() {
    $('#designation_select').select2({ placeholder: 'Filter by Role', allowClear: true });
    
    // Auto-Reload when Role is changed
    $('#designation_select').on('change', function() {
      let url = new URL(window.location.href);
      if ($(this).val()) {
        url.searchParams.set('designation_id', $(this).val());
      } else {
        url.searchParams.delete('designation_id');
      }
      window.location.href = url.toString();
    });
  });
</script>