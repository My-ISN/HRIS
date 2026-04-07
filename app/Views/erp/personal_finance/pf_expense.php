<?php
date_default_timezone_set('Asia/Jakarta');
use App\Models\UsersModel;
$UsersModel     = new UsersModel();
$session        = \Config\Services::session();
$usession       = $session->get('sup_username');
$xin_system     = erp_company_settings();
$xin_com_system = erp_company_settings();
$user_info      = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$currency       = $xin_system['default_currency'] ?? 'Rp';
?>

<!-- Sub Nav -->
<div id="smartwizard-2" class="border-bottom smartwizard-example sw-main sw-theme-default mt-2">
  <ul class="nav nav-tabs step-anchor">
    <li class="nav-item clickable"><a href="<?= site_url('erp/personal-finance'); ?>" class="mb-3 nav-link"><span class="sw-icon fas fa-tachometer-alt"></span> Dashboard<div class="text-muted small">Ringkasan</div></a></li>
    <li class="nav-item clickable"><a href="<?= site_url('erp/personal-income'); ?>" class="mb-3 nav-link"><span class="sw-icon fas fa-arrow-circle-down"></span> Pemasukan<div class="text-muted small">Catat Pemasukan</div></a></li>
    <li class="nav-item active"><a href="<?= site_url('erp/personal-expense'); ?>" class="mb-3 nav-link"><span class="sw-icon fas fa-arrow-circle-up"></span> Pengeluaran<div class="text-muted small">Catat Pengeluaran</div></a></li>
    <li class="nav-item clickable"><a href="<?= site_url('erp/personal-report'); ?>" class="mb-3 nav-link"><span class="sw-icon fas fa-chart-bar"></span> Laporan<div class="text-muted small">Analisis Tahunan</div></a></li>
  </ul>
</div>
<hr class="border-light m-0 mb-3">

<!-- Form Tambah -->
<?php echo form_open('erp/personal-finance/add-expense', ['id' => 'form_add_expense', 'autocomplete' => 'off'], ['_user' => 1]); ?>
<input type="hidden" name="type" value="add_record">
<div class="row">
  <div class="col-md-8">
    <div class="card mb-3">
      <div class="card-header"><h6 class="mb-0"><i class="feather icon-plus-circle text-danger mr-1"></i> Tambah Pengeluaran</h6></div>
      <div class="card-body">
        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label>Jumlah <span class="text-danger">*</span></label>
              <div class="input-group">
                <div class="input-group-prepend"><span class="input-group-text"><?= $currency ?></span></div>
                <input type="text" id="exp_amount_display" class="form-control" placeholder="0">
                <input type="hidden" name="amount" id="exp_amount">
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Tanggal <span class="text-danger">*</span></label>
              <div class="input-group">
                <input class="form-control d_date_exp" name="expense_date" type="text" placeholder="<?= date('Y-m-d'); ?>" value="<?= date('Y-m-d'); ?>">
                <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Kategori <span class="text-danger">*</span></label>
              <select name="category" class="form-control" data-plugin="select_hrm" data-placeholder="Pilih kategori">
                <option value=""></option>
                <option>Kebutuhan Pokok</option>
                <option>Makan &amp; Minum</option>
                <option>Transportasi</option>
                <option>Kesehatan</option>
                <option>Hiburan</option>
                <option>Pendidikan</option>
                <option>Cicilan/Utang</option>
                <option>Belanja</option>
                <option>Lainnya</option>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Metode Pembayaran</label>
              <select name="payment_method" class="form-control" data-plugin="select_hrm" data-placeholder="Pilih metode">
                <option value=""></option>
                <option>Tunai</option>
                <option>Transfer Bank</option>
                <option>Kartu Kredit</option>
                <option>QRIS</option>
                <option>E-Wallet</option>
                <option>Cicilan</option>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Deskripsi</label>
              <input type="text" name="description" class="form-control" placeholder="Keterangan singkat...">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Rutin Bulanan?</label>
              <div class="mt-2">
                <div class="custom-control custom-switch">
                  <input type="checkbox" class="custom-control-input" id="exp_recurring" name="is_recurring">
                  <label class="custom-control-label" for="exp_recurring">Ya, ini pengeluaran rutin</label>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card mb-3 border-danger">
      <div class="card-body text-center">
        <p class="text-muted mb-1">Total Pengeluaran Bulan Ini</p>
        <h3 class="text-danger font-weight-bold" id="exp_monthly_total"><?= $currency ?> 0</h3>
        <hr>
        <!-- Kategori terbesar -->
        <p class="text-muted small mb-1">Terbesar bulan ini:</p>
        <div id="top_expense_cat" class="text-left" style="font-size:13px;">—</div>
        <hr>
        <button type="submit" class="btn btn-danger btn-block ladda-button" data-style="zoom-in">
          <i class="feather icon-save mr-1"></i> Simpan Pengeluaran
        </button>
        <a href="<?= site_url('erp/personal-finance'); ?>" class="btn btn-light btn-block mt-1">
          <i class="feather icon-arrow-left mr-1"></i> Kembali ke Dashboard
        </a>
      </div>
    </div>
  </div>
</div>
<?php echo form_close(); ?>

<!-- Filter + Tabel -->
<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between">
    <h6 class="mb-0"><i class="feather icon-list text-danger mr-1"></i> Riwayat Pengeluaran</h6>
    <div class="d-flex">
      <input type="month" id="exp_filter_month" class="form-control form-control-sm mr-2" value="<?= date('Y-m'); ?>">
      <select id="exp_filter_cat" class="form-control form-control-sm">
        <option value="">Semua Kategori</option>
        <option>Kebutuhan Pokok</option><option>Makan &amp; Minum</option>
        <option>Transportasi</option><option>Kesehatan</option>
        <option>Hiburan</option><option>Pendidikan</option>
        <option>Cicilan/Utang</option><option>Belanja</option><option>Lainnya</option>
      </select>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="box-datatable table-responsive">
      <table class="datatables-demo table table-striped table-bordered" id="xin_table_expense">
        <thead>
          <tr>
            <th>Tanggal</th><th>Kategori</th><th>Deskripsi</th>
            <th>Jumlah</th><th>Metode</th><th>Aksi</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade edit-expense-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div id="edit_expense_content">
        <div class="modal-body text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i></div>
      </div>
    </div>
  </div>
</div>

<!-- Delete Modal -->
<div class="modal fade delete-expense-modal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title text-danger">Hapus Pengeluaran?</h5>
        <button type="button" class="close" data-dismiss="modal"><span>×</span></button>
      </div>
      <div class="modal-body"><p>Tindakan ini tidak dapat dibatalkan.</p></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="confirm_delete_expense">Ya, Hapus</button>
      </div>
    </div>
  </div>
</div>

<input type="hidden" id="csrf_token_pf" value="<?= csrf_hash(); ?>">

<script>
const PF_CURRENCY = '<?= $currency ?>';
let deleteExpenseId = null;
let expTable = null;

function formatRp(num) {
  return PF_CURRENCY + ' ' + Math.round(num).toLocaleString('id-ID');
}

function loadExpenseTable() {
  const month = document.getElementById('exp_filter_month').value;
  const cat   = document.getElementById('exp_filter_cat').value;
  if (expTable) { expTable.destroy(); expTable = null; }

  expTable = $('#xin_table_expense').DataTable({
    ajax: {
      url: '<?= site_url('erp/personal-finance/expense-list'); ?>',
      type: 'GET',
      data: { month: month, category: cat }
    },
    language: { zeroRecords: 'Belum ada data pengeluaran.', search: 'Cari:' },
    columnDefs: [{ orderable: false, targets: 5 }],
    order: [[0, 'desc']],
    drawCallback: function() {
      $(document).off('click', '.delete-expense').on('click', '.delete-expense', function() {
        deleteExpenseId = $(this).data('id');
        $('.delete-expense-modal').modal('show');
      });
      $(document).off('click', '.pf-edit-expense').on('click', '.pf-edit-expense', function() {
        const id = $(this).data('id');
        $('#edit_expense_content').html('<div class="modal-body text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i></div>');
        $('.edit-expense-modal').modal('show');
        $.get('<?= site_url('erp/personal-finance/read-expense'); ?>', { field_id: id }, function(html) {
          $('#edit_expense_content').html(html);
          $('[data-plugin="select_hrm"]').select2({ width: '100%' });
          $('.d_date_edit').bootstrapMaterialDatePicker({ weekStart: 0, time: false, clearButton: false, format: '<?= js_set_date_format(); ?>', lang: '<?= $xin_com_system['datepicker_locale']; ?>' });
        });
      });
    }
  });

  // Summary
  fetch('<?= site_url('erp/personal-finance/dashboard-data'); ?>?month=' + month)
    .then(r => r.json())
    .then(d => {
      document.getElementById('exp_monthly_total').innerText = formatRp(d.total_expense);
      if (d.expense_by_cat && d.expense_by_cat.length > 0) {
        let html = d.expense_by_cat.slice(0, 3).map(c =>
          `<div class="d-flex justify-content-between"><span>${c.category}</span><strong class="text-danger">${formatRp(c.total)}</strong></div>`
        ).join('');
        document.getElementById('top_expense_cat').innerHTML = html;
      }
    });
}

document.getElementById('exp_filter_month').addEventListener('change', loadExpenseTable);
document.getElementById('exp_filter_cat').addEventListener('change', loadExpenseTable);

document.getElementById('confirm_delete_expense').addEventListener('click', function() {
  const fd = new FormData();
  fd.append('type', 'delete_record');
  fd.append('_token', deleteExpenseId);
  fd.append('csrf_token', document.getElementById('csrf_token_pf').value);
  fetch('<?= site_url('erp/personal-finance/delete-expense'); ?>', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if (data.result) { toastr.success(data.result); $('.delete-expense-modal').modal('hide'); loadExpenseTable(); }
      else { toastr.error(data.error); }
      document.getElementById('csrf_token_pf').value = data.csrf_hash;
    });
});

document.getElementById('exp_amount_display').addEventListener('input', function() {
  let v = this.value.replace(/\D/g, '');
  this.value = v.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  document.getElementById('exp_amount').value = v;
});

document.getElementById('form_add_expense').addEventListener('submit', function(e) {
  e.preventDefault();
  const btn = this.querySelector('button[type=submit]');
  btn.disabled = true;
  const fd = new FormData(this);
  fd.set('csrf_token', document.getElementById('csrf_token_pf').value);
  fetch(this.action, { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      btn.disabled = false;
      if (data.result) {
        toastr.success(data.result);
        this.reset();
        document.getElementById('exp_amount_display').value = '';
        document.getElementById('exp_amount').value = '';
        loadExpenseTable();
      } else { toastr.error(data.error); }
      document.getElementById('csrf_token_pf').value = data.csrf_hash;
    });
});

$(document).ready(function() {
  $('[data-plugin="select_hrm"]').select2({ width: '100%' });
  $('.d_date_exp').bootstrapMaterialDatePicker({ weekStart: 0, time: false, clearButton: false, format: '<?= js_set_date_format(); ?>', lang: '<?= $xin_com_system['datepicker_locale']; ?>' });
  Ladda.bind('button[type=submit]');
  loadExpenseTable();
});
</script>
