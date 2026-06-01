<!-- Modal Add/Edit Expense -->
<div class="modal fade" id="modalExpense" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f1f5f9;padding:18px 24px;">
        <h5 class="modal-title" id="expense-modal-title" style="font-weight:700;color:#1a202c;">
          <i data-feather="credit-card" style="width:18px;height:18px;color:#6366f1;margin-right:8px;"></i>Add Expense
        </h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form id="form-add-expense">
        <input type="hidden" id="edit-expense-id" value="">
        <div class="modal-body" style="padding:24px;">
          <div class="row">
            <!-- Project -->
            <div class="col-md-6 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Project <span class="text-danger">*</span></label>
              <select class="form-control" id="exp-project" name="project_id" required>
                <option value="">-- Select Project --</option>
                <?php foreach ($projects as $p): ?>
                  <option value="<?= $p['project_id'] ?>"><?= esc($p['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <!-- Budget Category (dynamic) -->
            <div class="col-md-6 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Budget Category</label>
              <select class="form-control" id="exp-budget" name="budget_id">
                <option value="">-- Select Budget Category --</option>
              </select>
            </div>
            <!-- Task (dynamic) -->
            <div class="col-md-6 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Task</label>
              <select class="form-control" id="exp-task" name="task_id">
                <option value="">-- Select Task (optional) --</option>
              </select>
            </div>
            <!-- Category -->
            <div class="col-md-6 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Category</label>
              <select class="form-control" id="exp-category" name="category_id">
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= $c['category_id'] ?>"><?= esc($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <!-- Title -->
            <div class="col-md-8 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Title <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="exp-title" name="title" placeholder="Expense title..." required>
            </div>
            <!-- Amount -->
            <div class="col-md-4 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Amount (Rp) <span class="text-danger">*</span></label>
              <div class="input-group">
                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                <input type="text" class="form-control rupiah-input" id="exp-amount" name="amount" placeholder="0" required>
              </div>
            </div>
            <!-- Date -->
            <div class="col-md-4 mb-3">
              <label class="form-label" style="font-weight:600;font-size:13px;">Date <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="exp-date" name="expense_date" required>
            </div>
            <!-- Description -->
            <div class="col-md-8 mb-0">
              <label class="form-label" style="font-weight:600;font-size:13px;">Description</label>
              <textarea class="form-control" id="exp-desc" name="description" rows="3" placeholder="Expense notes..."></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f1f5f9;padding:14px 24px;">
          <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" style="font-weight:600;border-radius:8px;">
            <i data-feather="save" style="width:14px;height:14px;margin-right:4px;"></i>Save Expense
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
