<div class="modal-header bg-dark text-white">
  <h5 class="modal-title text-white">
    <i class="feather icon-user-check mr-2 text-success"></i> 
    Detail Customer & Log Follow-up Rutin (3 Bulan)
  </h5>
  <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
    <span aria-hidden="true">&times;</span>
  </button>
</div>

<div class="modal-body bg-light">
  <!-- Customer Information Card -->
  <div class="card mb-3 shadow-sm border-0" style="border-radius: 8px;">
    <div class="card-body">
      <div class="row align-items-center">
        <div class="col-md-7 border-right">
          <h5 class="font-weight-bold mb-1 text-primary">
            [<?= esc($customer['customer_type']) ?>] <?= esc($customer['client_name']) ?>
          </h5>
          <?php if (!empty($customer['company_name'])): ?>
            <p class="text-muted mb-2 font-weight-bold"><i class="feather icon-briefcase mr-1"></i><?= esc($customer['company_name']) ?></p>
          <?php endif; ?>
          
          <table class="table table-borderless table-sm mb-0 text-sm">
            <tr>
              <td class="font-weight-bold" style="width:140px;">Nomor HP / WA</td>
              <td>: <?= esc($customer['contact_number']) ?> 
                <?php 
                  $cleanPhone = preg_replace('/[^0-9]/', '', $customer['contact_number']);
                  if (substr($cleanPhone, 0, 1) === '0') $cleanPhone = '62' . substr($cleanPhone, 1);
                ?>
                <a href="https://api.whatsapp.com/send?phone=<?= $cleanPhone ?>" target="_blank" class="btn btn-xs btn-success ml-2 py-0 px-2">
                  <i class="fab fa-whatsapp mr-1"></i> Chat WA
                </a>
              </td>
            </tr>
            <tr>
              <td class="font-weight-bold">Email</td>
              <td>: <?= esc($customer['email'] ?: '-') ?></td>
            </tr>
            <tr>
              <td class="font-weight-bold">Kota & Alamat</td>
              <td>: <?= esc($customer['city'] ?: '-') ?> | <?= esc($customer['address'] ?: '-') ?></td>
            </tr>
            <tr>
              <td class="font-weight-bold">Catatan Customer</td>
              <td>: <?= esc($customer['notes'] ?: '-') ?></td>
            </tr>
          </table>
        </div>
        
        <div class="col-md-5">
          <div class="p-2 bg-white rounded border">
            <h6 class="font-weight-bold text-dark border-bottom pb-2 mb-2"><i class="feather icon-clock mr-1 text-warning"></i> Status Follow-Up Rutin</h6>
            <div class="d-flex justify-content-between mb-1 text-sm">
              <span class="text-muted">Periode Rutin:</span>
              <span class="font-weight-bold">Setiap <?= intval($customer['followup_period_months']?:3) ?> Bulan</span>
            </div>
            <div class="d-flex justify-content-between mb-1 text-sm">
              <span class="text-muted">Terakhir Follow Up:</span>
              <span class="font-weight-bold"><?= $customer['last_followup'] ? date('d M Y', strtotime($customer['last_followup'])) : 'Belum Pernah' ?></span>
            </div>
            <div class="d-flex justify-content-between mb-1 text-sm">
              <span class="text-muted">Jadwal Berikutnya:</span>
              <span>
                <?php if ($customer['next_followup']): ?>
                  <?php if ($customer['next_followup'] <= date('Y-m-d')): ?>
                    <span class="badge badge-danger"><?= date('d M Y', strtotime($customer['next_followup'])) ?> (Waktunya Follow Up!)</span>
                  <?php else: ?>
                    <span class="badge badge-success"><?= date('d M Y', strtotime($customer['next_followup'])) ?></span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
              </span>
            </div>
            <div class="d-flex justify-content-between text-sm mt-2 pt-2 border-top">
              <span class="text-muted">Status Customer:</span>
              <span class="badge badge-primary"><?= esc($customer['status']) ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Form Log Follow Up Baru -->
  <div class="card mb-3 shadow-sm border-0" style="border-radius: 8px;">
    <div class="card-header bg-white py-2">
      <h6 class="m-0 font-weight-bold text-dark"><i class="feather icon-plus-circle mr-1 text-primary"></i> Catat Hasil Follow-Up Baru</h6>
    </div>
    <div class="card-body py-3">
      <?php $attributes = array('id' => 'xin-add-customer-followup', 'autocomplete' => 'off');?>
      <?= form_open('erp/crm-customers/add-followup', $attributes);?>
      <input type="hidden" name="customer_id" value="<?= $customer['customer_id'] ?>">
      
      <div class="row">
        <div class="col-md-7">
          <div class="form-group mb-2">
            <label class="font-weight-bold text-xs">Catatan Hasil Follow Up / Tanggapan Customer <span class="text-danger">*</span></label>
            <textarea class="form-control" name="notes" placeholder="Contoh: Menanyakan kabar sewa laptop, unit berjalan lancar, customer minta penawaran 5 unit tambahan bulan depan." rows="2" required></textarea>
          </div>
        </div>
        <div class="col-md-5">
          <div class="form-group mb-2">
            <label class="font-weight-bold text-xs">Status Hasil Interaction</label>
            <select class="form-control form-control-sm" name="status">
              <option value="Sudah WhatsApp" selected>Sudah WhatsApp</option>
              <option value="Selesai Follow Up">Selesai Follow Up</option>
              <option value="Aktif">Aktif</option>
              <option value="Nonaktif">Nonaktif</option>
            </select>
          </div>
          <div class="form-group mb-2">
            <label class="font-weight-bold text-xs">Atur Manual Next Follow Up (Opsional)</label>
            <input class="form-control form-control-sm" name="next_followup" type="date" placeholder="Kosongkan untuk otomatis +<?= intval($customer['followup_period_months']?:3) ?> Bulan">
            <small class="text-muted" style="font-size: 75%;">Kosongkan agar otomatis +<?= intval($customer['followup_period_months']?:3) ?> bulan dari hari ini.</small>
          </div>
        </div>
      </div>
      <div class="text-right mt-2">
        <button type="submit" class="btn btn-sm btn-primary">
          <i class="feather icon-check-circle mr-1"></i> Simpan Follow Up & Majukan Jadwal +<?= intval($customer['followup_period_months']?:3) ?> Bulan
        </button>
      </div>
      <?= form_close(); ?>
    </div>
  </div>

  <!-- Riwayat Log Follow Up -->
  <div class="card shadow-sm border-0" style="border-radius: 8px;">
    <div class="card-header bg-white py-2">
      <h6 class="m-0 font-weight-bold text-dark"><i class="feather icon-list mr-1 text-info"></i> Riwayat Interaction & Follow Up Customer</h6>
    </div>
    <div class="card-body p-0">
      <?php if (empty($followup_logs)): ?>
        <div class="p-4 text-center text-muted">
          <i class="feather icon-info display-4 d-block mb-2 text-muted"></i>
          Belum ada catatan follow-up rutin untuk customer ini.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover table-striped mb-0 text-sm">
            <thead class="thead-light">
              <tr>
                <th style="width: 140px;">Tanggal</th>
                <th>Hasil Follow Up</th>
                <th>Next Schedule</th>
                <th style="width: 150px;">Oleh Staff</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($followup_logs as $log): ?>
                <tr>
                  <td class="font-weight-bold text-primary">
                    <i class="feather icon-calendar mr-1"></i><?= date('d M Y', strtotime($log['followup_date'])) ?>
                  </td>
                  <td><?= nl2br(esc($log['notes'])) ?></td>
                  <td>
                    <?php if (!empty($log['next_followup'])): ?>
                      <span class="badge badge-light-success">+ <?= date('d M Y', strtotime($log['next_followup'])) ?></span>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <i class="feather icon-user mr-1 text-muted"></i>
                    <?= esc(trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) ?: 'System / Admin') ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="modal-footer">
  <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
</div>

<script>
$(document).ready(function() {
    var _folSubmitting = false;
    $('#xin-add-customer-followup').on('submit', function(e) {
        e.preventDefault();
        if (_folSubmitting) return;

        var form = $(this);
        if (form[0].checkValidity && !form[0].checkValidity()) {
            form[0].reportValidity();
            return;
        }

        _folSubmitting = true;
        $.ajax({
            url: form.attr('action'),
            type: "POST",
            data: form.serialize(),
            success: function (res) {
                _folSubmitting = false;
                if (res.error) {
                    toastr.error(res.error);
                } else {
                    toastr.success(res.result);
                    $('#viewModal').modal('hide');
                    if (window.xin_table) {
                        window.xin_table.api().ajax.reload();
                    }
                }
            },
            error: function() {
                _folSubmitting = false;
                toastr.error("Terjadi kesalahan koneksi server.");
            }
        });
    });
});
</script>
