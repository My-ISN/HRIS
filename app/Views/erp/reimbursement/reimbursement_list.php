<?php
use App\Models\UsersModel;
use App\Models\SystemModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$UsersModel = new UsersModel();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$is_admin = ($user_info['user_type'] === 'company' || $user_info['user_type'] === 'super_user' || ($user_info['user_type'] === 'staff' && $user_info['user_role_id'] == 1));

// Jika admin, siapkan daftar karyawan
$staff_list = [];
if ($is_admin) {
    $company_id = ($user_info['user_type'] == 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
    $staff_list = $UsersModel->where('user_type', 'staff')
        ->groupStart()
            ->where('company_id', $company_id)
            ->orWhere('company_id', $usession['sup_user_id'])
        ->groupEnd()
        ->orderBy('first_name', 'ASC')
        ->findAll();
}
?>

<div class="row">
  <div class="col-md-12">
    <div class="card user-profile-list">
      <div class="card-header d-flex align-items-center justify-content-between pb-3">
        <div>
          <h4 class="card-title mb-1 font-weight-bold" style="color:#1e293b;">
            <i class="feather icon-pocket mr-2 text-primary"></i> Daftar Pengajuan Reimburse
          </h4>
          <p class="text-muted mb-0" style="font-size: 13px;">
            Kelola pengajuan reimbursement biaya/klaim staf dengan persetujuan Super Admin.
          </p>
        </div>
        <div>
          <button type="button" class="btn btn-primary shadow-sm" data-toggle="modal" data-target="#modal_add_reimbursement">
            <i class="feather icon-plus mr-1"></i> Ajukan Reimburse Baru
          </button>
        </div>
      </div>

      <div class="card-body">
        <div class="box-datatable table-responsive">
          <table class="table table-striped table-bordered dataTable" id="table_reimbursements" style="width:100%;">
            <thead>
              <tr class="bg-light text-dark">
                <th>Karyawan</th>
                <th>Judul (Title)</th>
                <th>Nominal (Amount)</th>
                <th>Opsi Pajak</th>
                <th>Opsi Nominal</th>
                <th>Bulan</th>
                <th>Status</th>
                <th>Tgl Diajukan</th>
                <th style="width: 140px; text-align: center;">Aksi</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- MODAL TAMBAH REIMBURSEMENT -->
<div class="modal fade" id="modal_add_reimbursement" tabindex="-1" role="dialog" aria-labelledby="modalAddLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title font-weight-bold text-white" id="modalAddLabel">
          <i class="feather icon-file-plus mr-1"></i> Form Pengajuan Reimburse
        </h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <?= form_open('erp/reimbursement/add', ['id' => 'form_add_reimbursement', 'autocomplete' => 'off']); ?>
      <div class="modal-body p-4">
        
        <?php if ($is_admin): ?>
        <div class="form-group mb-3">
          <label class="font-weight-bold text-dark">Karyawan <span class="text-danger">*</span></label>
          <select name="employee_id" class="form-control select2" required style="width:100%;">
            <option value="">-- Pilih Karyawan --</option>
            <?php foreach ($staff_list as $st): ?>
              <option value="<?= $st['user_id']; ?>" <?= ($st['user_id'] == $usession['sup_user_id']) ? 'selected' : ''; ?>>
                <?= esc($st['first_name'] . ' ' . $st['last_name']); ?> (<?= esc($st['email'] ?? '-'); ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="font-weight-bold text-dark">Reimbursement Option <span class="text-danger">*</span></label>
            <select name="contract_tax_option" class="form-control" required>
              <option value="1">Non Taxable</option>
              <option value="2">Fully Taxable</option>
              <option value="3">Partially Taxable</option>
            </select>
          </div>

          <div class="col-md-6 mb-3">
            <label class="font-weight-bold text-dark">Amount Option <span class="text-danger">*</span></label>
            <select name="is_fixed" class="form-control" required>
              <option value="1">Fixed</option>
              <option value="2">Percentage</option>
            </select>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="font-weight-bold text-dark">Title <span class="text-danger">*</span></label>
            <input type="text" name="option_title" class="form-control" placeholder="Contoh: Beli Bensin / Nota Parkir" required>
          </div>

          <div class="col-md-6 mb-3">
            <label class="font-weight-bold text-dark">Amount <span class="text-danger">*</span></label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text font-weight-bold">IDR</span>
              </div>
              <input type="text" name="contract_amount" id="input_contract_amount" class="form-control" placeholder="Contoh: 1.234" required>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="font-weight-bold text-dark">Bulan (Opsional)</label>
            <select name="month_year" class="form-control">
              <option value="">-- Semua Bulan (Rutin) --</option>
              <option value="januari">Januari</option>
              <option value="februari">Februari</option>
              <option value="maret">Maret</option>
              <option value="april">April</option>
              <option value="mei">Mei</option>
              <option value="juni">Juni</option>
              <option value="juli">Juli</option>
              <option value="agustus">Agustus</option>
              <option value="september">September</option>
              <option value="oktober">Oktober</option>
              <option value="november">November</option>
              <option value="desember">Desember</option>
            </select>
            <small class="form-text text-muted">Pilih bulan tertentu jika klaim ini hanya berlaku untuk penggajian 1 bulan tersebut.</small>
          </div>

          <div class="col-md-6 mb-3">
            <label class="font-weight-bold text-dark">Catatan / Alasan (Opsional)</label>
            <textarea name="reason" class="form-control" rows="2" placeholder="Keterangan tambahan atau rincian klaim..."></textarea>
          </div>
        </div>

        <div class="alert alert-info py-2 px-3 mb-0" style="font-size: 13px;">
          <i class="feather icon-info mr-1"></i>
          Pengajuan reimbursement ini akan berstatus <strong>Pending</strong> dan membutuhkan <strong>Persetujuan Super Admin (ACC)</strong> sebelum otomatis dimasukkan ke slip gaji.
        </div>

      </div>

      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary" id="btn_submit_reimburse">
          <i class="feather icon-send mr-1"></i> Kirim Pengajuan
        </button>
      </div>
      <?= form_close(); ?>

    </div>
  </div>
</div>

<script>
$(document).ready(function() {
  // Format input amount IDR
  $('#input_contract_amount').on('keyup', function() {
    var val = $(this).val().replace(/[^0-9]/g, '');
    if (val) {
      $(this).val(parseInt(val, 10).toLocaleString('id-ID'));
    } else {
      $(this).val('');
    }
  });

  // Initialize DataTable
  var table = $('#table_reimbursements').DataTable({
    ajax: "<?= site_url('erp/reimbursement/list'); ?>",
    order: [[0, 'desc']],
    columns: [
      { data: 'staff_name' },
      { data: 'option_title' },
      { data: 'contract_amount' },
      { data: 'contract_tax_option' },
      { data: 'is_fixed' },
      { data: 'month_year' },
      { data: 'status' },
      { data: 'created_at' },
      { data: 'actions', className: 'text-center' }
    ],
    language: {
      url: "//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json"
    }
  });

  // Submit Form
  $('#form_add_reimbursement').on('submit', function(e) {
    e.preventDefault();
    var $btn = $('#btn_submit_reimburse');
    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim...');

    $.ajax({
      url: $(this).attr('action'),
      type: "POST",
      data: $(this).serialize(),
      dataType: "json",
      success: function(res) {
        $btn.prop('disabled', false).html('<i class="feather icon-send mr-1"></i> Kirim Pengajuan');
        if (res.result) {
          toastr.success(res.result);
          $('#modal_add_reimbursement').modal('hide');
          $('#form_add_reimbursement')[0].reset();
          table.ajax.reload(null, false);
        } else if (res.error) {
          toastr.error(res.error);
        }
      },
      error: function() {
        $btn.prop('disabled', false).html('<i class="feather icon-send mr-1"></i> Kirim Pengajuan');
        toastr.error('Terjadi kesalahan koneksi server.');
      }
    });
  });

  // Approve Handler
  $(document).on('click', '.btn-approve-reimburse', function() {
    var id = $(this).data('id');
    if (!confirm('Apakah Anda yakin ingin menyetujui (ACC) reimbursement ini? Data akan langsung dimasukkan ke rincian gaji staf.')) return;

    $.ajax({
      url: "<?= site_url('erp/reimbursement/update_status'); ?>",
      type: "POST",
      data: { reimbursement_id: id, status: 1 },
      dataType: "json",
      success: function(res) {
        if (res.result) {
          toastr.success(res.result);
          table.ajax.reload(null, false);
        } else {
          toastr.error(res.error || 'Gagal menyetujui');
        }
      }
    });
  });

  // Reject Handler
  $(document).on('click', '.btn-reject-reimburse', function() {
    var id = $(this).data('id');
    if (!confirm('Apakah Anda yakin ingin menolak pengajuan reimbursement ini?')) return;

    $.ajax({
      url: "<?= site_url('erp/reimbursement/update_status'); ?>",
      type: "POST",
      data: { reimbursement_id: id, status: 2 },
      dataType: "json",
      success: function(res) {
        if (res.result) {
          toastr.info(res.result);
          table.ajax.reload(null, false);
        } else {
          toastr.error(res.error || 'Gagal menolak');
        }
      }
    });
  });

  // Delete Handler
  $(document).on('click', '.btn-delete-reimburse', function() {
    var id = $(this).data('id');
    if (!confirm('Apakah Anda yakin ingin menghapus data pengajuan reimbursement ini?')) return;

    $.ajax({
      url: "<?= site_url('erp/reimbursement/delete'); ?>",
      type: "POST",
      data: { reimbursement_id: id },
      dataType: "json",
      success: function(res) {
        if (res.result) {
          toastr.success(res.result);
          table.ajax.reload(null, false);
        } else {
          toastr.error(res.error || 'Gagal menghapus');
        }
      }
    });
  });
});
</script>
