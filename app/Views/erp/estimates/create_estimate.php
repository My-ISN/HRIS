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
                            <span class="input-group-text"><i class="fas fa-file-invoice"></i></span>
                          </div>
                          <input class="form-control"
                                placeholder="<?= lang('Main.xin_estimate_number'); ?>"
                                name="estimate_number"
                                type="text"
                                value="<?= $inv_info; ?>">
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
                    <div class="col-md-12">
                        <div class="form-group">
                            <label class="text-primary font-weight-bold">
                                <i class="fas fa-magic"></i> Quick Add Job Desk (Click to Fill)
                            </label>
                            <select id="quick_job_desk_selector" class="form-control" data-plugin="select_hrm">
                                <option value="">-- Select a Job Desk to Add --</option>
                                <?php foreach($job_desks as $job): ?>
                                    <option value="<?= $job['event_title'] ?>"><?= $job['event_title'] ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Selecting a job desk will automatically fill the next empty item row.</small>
                        </div>
                    </div>
                </div>
                <hr>

                  <!-- Row: Items -->
                  <div class="row">
                    <div class="col-md-12">
                      <div class="form-group">
                        <!-- Data Repeater (jika dipakai) -->
                        <div class="ci-item-values">
                          <div data-repeater-list="items">
                            <div data-repeater-item="">
                              <!-- Baris pertama (nomor 1) -->
                              <div class="row item-row">
                                <!-- Nomor di kiri -->
                                <div class="col-md-1 d-flex align-items-center justify-content-center">
                                  <label class="mb-0">1</label>
                                </div>
                                <!-- Field "Item Name" -->
                                <div class="col-md-9">
                                  <div class="form-group mb-1">
                                    <input type="text" class="form-control item_name" name="item_name[]" id="item_name" placeholder="Item Name (Click for Job Desks)">
                                  </div>
                                </div>
                                <!-- Tombol Hapus (disabled di baris pertama) -->
                                <div class="col-md-2 d-flex align-items-center mt-2">
                                  <button type="button"
                                          disabled="disabled"
                                          class="btn icon-btn btn-sm btn-outline-secondary waves-effect waves-light"
                                          data-repeater-delete="">
                                    <span class="fa fa-trash"></span>
                                  </button>
                                </div>
                              </div><!-- /.row.item-row -->
                            </div><!-- /.data-repeater-item -->
                          </div><!-- /.data-repeater-list -->
                        </div><!-- /.ci-item-values -->

                        <!-- Tempat menambahkan baris item baru -->
                        <div id="item-list"></div>

                        <!-- Tombol Add Item -->
                        <div class="form-group overflow-hidden1">
                          <div class="col-xs-12">
                            <button type="button"
                                    data-repeater-create=""
                                    class="btn btn-sm btn-primary"
                                    id="add-invoice-item">
                              <?= lang('Invoices.xin_title_add_item'); ?>
                            </button>
                          </div>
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
<script>
$(document).ready(function() {
    
    // 1. MEMORIZE THE MASTER LIST (All possible Job Desks)
    var masterJobDesks = [];
    $('#quick_job_desk_selector option').each(function() {
        if($(this).val() !== '') {
            masterJobDesks.push($(this).val());
        }
    });

    // 2. MAIN FUNCTION: Rebuild the Dropdown based on what is currently on screen
    function refreshDropdown() {
        // Step A: Get a list of all Job Desks currently used in the input fields
        var usedValues = [];
        $('.item_name').each(function() {
            var val = $(this).val();
            if(val && val.trim() !== '') {
                usedValues.push(val);
            }
        });

        // Step B: Clear the dropdown
        var dropdown = $('#quick_job_desk_selector');
        dropdown.empty();
        dropdown.append(new Option('-- Select a Job Desk to Add --', ''));

        // Step C: Add back any Master Item that is NOT currently used
        masterJobDesks.forEach(function(job) {
            if (!usedValues.includes(job)) {
                dropdown.append(new Option(job, job));
            }
        });

        // Step D: Tell the UI (Select2) to update
        dropdown.trigger('change.select2');
    }

    // 3. LISTEN FOR SELECTION (Add Item)
    $('#quick_job_desk_selector').on('change', function() {
        var title = $(this).val();
        if(!title) return; 

        var added = false;

        // Try to fill first empty slot
        $('.item_name').each(function() {
            if ($(this).val().trim() === '') {
                $(this).val(title);
                added = true;
                return false; 
            }
        });

        // Or create new row
        if (!added) {
            $('#add-invoice-item').trigger('click');
            setTimeout(function() {
                $('.item_name').last().val(title);
                refreshDropdown(); // Refresh after row added
            }, 100);
        } else {
            refreshDropdown(); // Refresh immediately
        }

        // Notification
        if(typeof toastr !== 'undefined') {
            toastr.success("Added: " + title);
        }
        
        // Reset dropdown selection visually
        $(this).val('').trigger('change.select2');
    });

    // 4. LISTEN FOR DELETION (Wait for row to vanish, then refresh)
    $(document).on('click', '[data-repeater-delete]', function() {
        // Wait 500ms for the row to actually disappear from HTML
        setTimeout(refreshDropdown, 500); 
    });

    // 5. LISTEN FOR MANUAL TYPING/CLEARING
    // If user manually clears a box, put that option back in the list
    $(document).on('input change', '.item_name', function() {
        refreshDropdown();
    });

    // Initial Run
    refreshDropdown();
});
</script>
  </div><!-- /.row -->
