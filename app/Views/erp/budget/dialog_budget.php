<!-- Modal Add/Edit Budget -->
<div class="modal fade" id="modalBudget" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f1f5f9;padding:18px 24px;">
        <h5 class="modal-title" id="budget-modal-title" style="font-weight:700;color:#1a202c;">
          <i data-feather="briefcase" style="width:18px;height:18px;color:#6366f1;margin-right:8px;"></i>Add Budget
        </h5>
        <button type="button" class="close" data-dismiss="modal">
          <span>&times;</span>
        </button>
      </div>
      <form id="form-add-budget">
        <input type="hidden" id="edit-budget-id" value="">
        <div class="modal-body" style="padding:24px;">
          <div class="row">
            <!-- Project -->
            <div class="col-md-6 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Project <span class="text-danger">*</span></label>
              <select class="form-control" id="bgt-project" name="project_id" required>
                <option value="">-- Select Project --</option>
                <?php foreach ($projects as $p): ?>
                  <option value="<?= $p['project_id'] ?>"><?= esc($p['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <!-- Category -->
            <div class="col-md-6 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Category</label>
              <select class="form-control" id="bgt-category" name="category">
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= esc($c['name']) ?>"><?= esc($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <!-- Total Budget -->
            <div class="col-md-6 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Total Budget (Rp) <span class="text-danger">*</span></label>
              <div class="input-group">
                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                <input type="text" class="form-control rupiah-input" id="bgt-total" name="total_budget" placeholder="0" required>
              </div>
            </div>
            <!-- Period Type -->
            <div class="col-md-6 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Period Type</label>
              <select class="form-control" id="bgt-period" name="period_type">
                <option value="monthly">Monthly</option>
                <option value="quarterly">Quarterly</option>
                <option value="yearly">Yearly</option>
                <option value="custom">Custom</option>
              </select>
            </div>
            <!-- Start Date -->
            <div class="col-md-6 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Start Date</label>
              <input type="date" class="form-control" id="bgt-start" name="start_date">
            </div>
            <!-- End Date -->
            <div class="col-md-6 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">End Date</label>
              <input type="date" class="form-control" id="bgt-end" name="end_date">
            </div>
            <!-- Description -->
            <div class="col-12 mb-0">
              <label class="form-label" style="font-weight:600;font-size:13px;">Description</label>
              <textarea class="form-control" id="bgt-desc" name="description" rows="3" placeholder="Budget notes or description..."></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f1f5f9;padding:14px 24px;">
          <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" style="font-weight:600;border-radius:8px;">
            <i data-feather="save" style="width:14px;height:14px;margin-right:4px;"></i>Save Budget
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
