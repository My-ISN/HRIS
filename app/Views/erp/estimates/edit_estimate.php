<style>
    /* Safety: Hide numbers if they appear before JS removes them */
    .item-number, .col-md-1.d-flex {
        display: none !important;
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

$invoice_items = $EstimatesitemsModel->where('estimate_id', $estimate_id)->findAll();
$estimate_number = $get_invoice['estimate_number'] ?? '';
$estimate_date   = $get_invoice['estimate_date']   ?? '';
?>

<div class="row">
  <div class="col-md-12">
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
                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-file-invoice"></i></span></div>
                    <input type="text" class="form-control" name="estimate_number" value="<?= $estimate_number; ?>" readonly>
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
                <div class="col-md-12">
                    <div class="form-group">
                        <label class="text-primary font-weight-bold">
                            <i class="fas fa-magic"></i> Quick Add Job Desk
                        </label>
                        <select id="quick_job_desk_selector" class="form-control" data-plugin="select_hrm">
                            <option value="">-- Select a Job Desk to Add --</option>
                            <?php if(isset($job_desks) && !empty($job_desks)): ?>
                                <?php foreach($job_desks as $job): ?>
                                    <option value="<?= $job['event_title'] ?>"><?= $job['event_title'] ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
            </div>
            <hr>

            <div class="row">
              <div class="col-md-12">
                <div class="form-group">
                  <div class="ci-item-values">
                    <div data-repeater-list="items" id="items-container">
                      
                      <?php if(!empty($invoice_items)): $i = 1; foreach($invoice_items as $item): ?>
                      <div data-repeater-item="" class="items-row existing-row">
                        <div class="row item-row">
                          
                          <div class="col-md input-column">
                            <div class="form-group mb-1">
                              <input type="hidden" name="item[<?= $item['estimate_item_id']; ?>]" value="<?= $item['estimate_item_id']; ?>">
                              <input type="text" class="form-control item_name" name="eitem_name[<?= $item['estimate_item_id']; ?>]" value="<?= $item['item_name']; ?>" placeholder="Item Name">
                            </div>
                          </div>
                          
                          <div class="col-md-2 d-flex align-items-center mt-2">
                            <button type="button" class="btn icon-btn btn-sm btn-outline-danger remove-existing-item" data-record-id="<?= uencode($item['estimate_item_id']); ?>">
                              <span class="fa fa-trash"></span>
                            </button>
                          </div>
                        </div>
                      </div>
                      <?php $i++; endforeach; endif; ?>
                      
                      <div data-repeater-item="" style="display:none;" class="items-row repeater-template">
                        <div class="row item-row">
                          
                          <div class="col-md input-column">
                            <div class="form-group mb-1">
                              <input type="text" class="form-control item_name" name="item_name[]" placeholder="Item Name" disabled>
                            </div>
                          </div>
                          
                          <div class="col-md-2 d-flex align-items-center mt-2">
                            <button type="button" class="btn icon-btn btn-sm btn-outline-danger" data-repeater-delete="">
                              <span class="fa fa-trash"></span>
                            </button>
                          </div>
                        </div>
                      </div>

                    </div>
                  </div>
                  
                  <div id="item-list"></div>

                  <div class="form-group overflow-hidden1 mt-3">
                    <button type="button" data-repeater-create="" class="btn btn-sm btn-primary" id="add-invoice-item">
                      <?= lang('Invoices.xin_title_add_item'); ?>
                    </button>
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
        <?php echo form_close(); ?>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
    
    var csrfName = '<?= csrf_token() ?>'; 
    var csrfHash = $('input[name="' + csrfName + '"]').val(); 

    // --- 1. CLEANER & FILTER FUNCTION ---
    // Handles Layout Fixes, Enabling Inputs, and Dropdown Filtering
    function maintenanceTask() {
        var usedTitles = [];

        $('#items-container [data-repeater-item]').each(function() {
            var $row = $(this);
            
            // A. LAYOUT FIX: Remove any Number Columns
            // If the repeater library injected a .col-md-1, remove it.
            var ghostCol = $row.find('.col-md-1');
            if(ghostCol.length > 0) {
                ghostCol.remove();
            }

            // B. LAYOUT FIX: Force Input Column to be Full Width
            // Replace fixed width (col-md-9/10) with auto-fill (col-md)
            var $inputCol = $row.find('.form-group').parent();
            if ($inputCol.hasClass('col-md-9') || $inputCol.hasClass('col-md-10')) {
                $inputCol.removeClass('col-md-9 col-md-10').addClass('col-md');
            }

            // C. ENABLE INPUTS & COLLECT DATA
            if ($row.is(':visible') && !$row.hasClass('repeater-template')) {
                var $input = $row.find('input.item_name');
                
                // Enable input (remove disabled attribute from template)
                if ($input.prop('disabled')) {
                    $input.prop('disabled', false);
                }

                // Collect Title for Dropdown Filter
                var val = $input.val();
                if(val && val.trim() !== '') {
                    usedTitles.push(val.trim().toLowerCase());
                }
            }
        });

        // D. UPDATE DROPDOWN
        $('#quick_job_desk_selector option').each(function() {
            var optVal = $(this).val();
            if(!optVal) return;

            if(usedTitles.includes(optVal.trim().toLowerCase())) {
                $(this).prop('disabled', true);
            } else {
                $(this).prop('disabled', false);
            }
        });

        if($.fn.select2) {
            $('#quick_job_desk_selector').trigger('change.select2');
        }
    }

    // --- 2. OBSERVER (AUTO-DETECT CHANGES) ---
    var container = document.getElementById('items-container');
    if(container) {
        var observer = new MutationObserver(function(mutations) {
            setTimeout(maintenanceTask, 50);
        });
        observer.observe(container, { childList: true, subtree: true, attributes: true });
    }

    // --- 3. FORCE FILL HELPER ---
    function forceFill($input, value) {
        // Ensure input is enabled before filling
        $input.prop('disabled', false);
        
        var fillCount = 0;
        var filler = setInterval(function() {
            if ($input.val() !== value) {
                $input.val(value).trigger('change');
            }
            fillCount++;
            if (fillCount > 15) { 
                clearInterval(filler);
                maintenanceTask();
            }
        }, 50);
    }

    // --- 4. DROPDOWN HANDLER (SMART ADD) ---
    $('#quick_job_desk_selector').on('change', function() {
        var val = $(this).val();
        $(this).val('').trigger('change.select2');

        if(!val) return;

        // STEP A: LOOK FOR EMPTY ROW
        var $emptyInput = null;
        $('.item_name:visible').each(function() {
            if ($(this).val().trim() === '') {
                $emptyInput = $(this);
                return false; 
            }
        });

        if ($emptyInput) {
            // Fill existing
            forceFill($emptyInput, val);
            if(typeof toastr !== 'undefined') toastr.success("Added: " + val);
        } else {
            // Create new
            var initialCount = $('input[name="item_name[]"]:visible').length;
            $('#add-invoice-item').trigger('click');

            var attempts = 0;
            var checker = setInterval(function() {
                var $newInputs = $('input[name="item_name[]"]:visible');
                
                if ($newInputs.length > initialCount) {
                    clearInterval(checker);
                    var $targetInput = $newInputs.last();
                    
                    // Cleanup visual classes immediately
                    $targetInput.closest('[data-repeater-item]').removeClass('repeater-template');
                    
                    forceFill($targetInput, val);
                    
                    if(typeof toastr !== 'undefined') toastr.success("Added: " + val);
                }
                attempts++;
                if (attempts > 40) clearInterval(checker);
            }, 50);
        }
    });

    // --- 5. DELETE EXISTING ITEM (AJAX) ---
    $('.remove-existing-item').on('click', function(e) {
        e.preventDefault();
        var btn = $(this);
        var row = btn.closest('[data-repeater-item]');
        var recordId = btn.data('record-id');
        
        if(confirm('Delete this item?')) {
            var dataObj = { record_id: recordId };
            dataObj[csrfName] = csrfHash; 

            $.ajax({
                url: "<?= site_url('erp/estimates/delete_estimate_items') ?>",
                type: "POST",
                data: dataObj,
                success: function(response) {
                    if(response.csrf_hash) {
                        csrfHash = response.csrf_hash;
                        $('input[name="'+csrfName+'"]').val(csrfHash);
                    }
                    row.slideUp(300, function() {
                        row.remove();
                    });
                    if(typeof toastr !== 'undefined') toastr.success('Deleted');
                }
            });
        }
    });

    // --- 6. MANUAL EVENTS ---
    $(document).on('click', '[data-repeater-delete]', function() {
        setTimeout(maintenanceTask, 600); 
    });
    
    $(document).on('input change', '.item_name', function() {
        maintenanceTask();
    });

    // --- INIT ---
    setInterval(maintenanceTask, 1000); // Check layout every second
    maintenanceTask();
});
</script>