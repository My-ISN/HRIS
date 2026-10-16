<?php
use App\Models\UsersModel;
$UsersModel = new UsersModel();
$_canDel    = in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company';

$inv_tabs = [
  'paid'   => ['label' => 'Paid',   'badge_class' => 'badge-success', 'invoices' => $invoices_paid   ?? [], 'tbl_id' => 'tbl-invoice-paid'],
  'unpaid' => ['label' => 'Unpaid', 'badge_class' => 'badge-warning', 'invoices' => $invoices_unpaid ?? [], 'tbl_id' => 'tbl-invoice-unpaid'],
];
?>
<div class="row">
  <div class="col-12">
    <div class="card" style="border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.07);border:none;">
      <div class="card-header d-flex justify-content-between align-items-center" style="background:#f8fafc;border-radius:12px 12px 0 0;border-bottom:1px solid #e9ecef;padding:14px 20px;">
        <h5 style="font-size:14px;font-weight:700;color:#334155;margin:0;">
          <i class="feather icon-file-text mr-2 text-primary"></i>Invoice — Rental
        </h5>
      </div>
      <div class="card-body">
        <ul class="nav nav-tabs mb-3" id="invoiceTabs" role="tablist">
          <?php $inv_first = true; foreach ($inv_tabs as $ikey => $it): ?>
          <li class="nav-item">
            <a class="nav-link <?= $inv_first ? 'active' : '' ?>" data-toggle="tab" href="#invtab-<?= $ikey ?>" role="tab">
              <?= $it['label'] ?> <span class="badge <?= $it['badge_class'] ?> ml-1"><?= count($it['invoices']) ?></span>
            </a>
          </li>
          <?php $inv_first = false; endforeach; ?>
        </ul>

        <div class="tab-content">
          <?php $inv_first = true; foreach ($inv_tabs as $ikey => $it): ?>
          <div class="tab-pane fade <?= $inv_first ? 'show active' : '' ?>" id="invtab-<?= $ikey ?>" role="tabpanel">
            <div class="d-flex align-items-center mb-2" style="gap:8px;">
              <label class="mb-0" style="font-size:12.5px;color:#64748b;font-weight:600;">Tipe Penyewa:</label>
              <select class="form-control form-control-sm inv-filter-tipe" data-target-table="<?= $it['tbl_id'] ?>" style="width:auto;font-size:12.5px;">
                <option value="">Semua</option>
                <option value="Pribadi">Pribadi</option>
                <option value="Perusahaan">Perusahaan</option>
              </select>
            </div>
            <div class="table-responsive">
              <table class="table table-striped table-bordered datatables-demo" id="<?= $it['tbl_id'] ?>">
                <thead>
                  <tr>
                    <th>Invoice #</th><th>Nama Customer</th><th>Tipe</th><th>Tgl Invoice</th>
                    <th>Jatuh Tempo</th><th>Total</th><th>Status</th><th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($it['invoices'])): ?>
                  <tr><td colspan="8" class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-2x mb-2 d-block" style="opacity:.3"></i>Tidak ada data
                  </td></tr>
                  <?php endif; ?>
                  <?php foreach ($it['invoices'] as $inv):
                    $renter_name = trim($inv['renter_name'] ?? '');
                    if ($renter_name === '') {
                      $client      = !empty($inv['client_id']) ? $UsersModel->find($inv['client_id']) : null;
                      $renter_name = $client ? esc($client['first_name'].' '.$client['last_name']) : '-';
                    } else {
                      $renter_name = esc($renter_name);
                    }
                    $tipe_penyewa = ($inv['jenis_sewa'] ?? null) === 'perusahaan' ? 'Perusahaan' : (($inv['jenis_sewa'] ?? null) === 'pribadi' ? 'Pribadi' : '-');
                    $tipe_badge   = $tipe_penyewa === 'Perusahaan' ? 'badge-info' : ($tipe_penyewa === 'Pribadi' ? 'badge-secondary' : 'badge-light');
                  ?>
                    <td>
                      <strong><?= esc($inv['invoice_number']) ?><?= !empty($inv['period_no']) ? ('-M' . $inv['period_no']) : '' ?></strong>
                      <?php if (!empty($inv['period_no']) && !empty($inv['period_total'])): ?>
                        <br><small class="text-muted">Sewa bulan ke-<?= $inv['period_no'] ?>/<?= $inv['period_total'] ?></small>
                      <?php endif; ?>
                    </td>
                    <td><?= $renter_name ?></td>
                    <td><span class="badge <?= $tipe_badge ?>"><?= $tipe_penyewa ?></span></td>
                    <td><?= !empty($inv['invoice_date'])     ? date('d M Y', strtotime($inv['invoice_date']))     : '-' ?></td>
                    <td><?= !empty($inv['invoice_due_date']) ? date('d M Y', strtotime($inv['invoice_due_date'])) : '-' ?></td>
                    <td><strong>Rp <?= number_format($inv['grand_total'] ?? 0, 0, ',', '.') ?></strong></td>
                    <td><span class="badge <?= $it['badge_class'] ?>"><?= $it['label'] ?></span></td>
                    <td>
                      <div class="d-flex" style="gap:4px;">
                        <?php if (!empty($inv['rental_id'])): ?>
                        <a href="<?= site_url('erp/rentals/invoice/'.$inv['rental_id'] . (!empty($inv['billing_id']) ? ('/'.$inv['billing_id']) : '')) ?>"
                           target="_blank"
                           style="width:30px;height:30px;border-radius:7px;background:#f0fdf4;color:#16a34a;display:inline-flex;align-items:center;justify-content:center;border:1px solid #bbf7d0;" title="Lihat Invoice">
                          <i class="fas fa-file-invoice" style="font-size:11px;"></i>
                        </a>
                        <a href="<?= site_url('erp/rentals/detail/'.$inv['rental_id'] . (!empty($inv['billing_id']) ? '?tab=tagihan' : '')) ?>"
                           style="width:30px;height:30px;border-radius:7px;background:#eff6ff;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;border:1px solid #bfdbfe;" title="Detail Rental">
                          <i class="fas fa-eye" style="font-size:11px;"></i>
                        </a>
                        <?php endif; ?>
                        <?php if ($_canDel && empty($inv['billing_id'])): ?>
                        <button class="btn-del-invoice" data-id="<?= uencode($inv['invoice_id']) ?>"
                           style="width:30px;height:30px;border-radius:7px;background:#fef2f2;color:#ef4444;display:inline-flex;align-items:center;justify-content:center;border:1px solid #fecaca;cursor:pointer;" title="Hapus">
                          <i class="fas fa-trash-alt" style="font-size:11px;"></i>
                        </button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
          <?php $inv_first = false; endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
  var invoiceDataTables = {};

  function initInvoiceTable(tblId) {
    if (invoiceDataTables[tblId]) return invoiceDataTables[tblId];
    var dt = $('#' + tblId).DataTable({
      order: [], dom: 'Blfrtip', pageLength: 25,
      lengthMenu: [[10,25,50,100,-1],['10','25','50','100','Semua']],
      language: { url: '<?= base_url() ?>/assets/json/en.json' },
      buttons: [
        {extend:'copy',text:'<i class="feather icon-copy"></i>'},
        {extend:'csv',text:'<i class="feather icon-file-text"></i>'},
        {extend:'excel',text:'<i class="feather icon-file"></i>'},
        {extend:'print',text:'<i class="feather icon-printer"></i>'}
      ]
    });
    invoiceDataTables[tblId] = dt;
    return dt;
  }

  // init tabel di tab yang aktif duluan
  initInvoiceTable('<?= $inv_tabs[array_key_first($inv_tabs)]['tbl_id'] ?>');

  // init/redraw tabel tab lain begitu tab-nya baru dibuka (DataTables perlu container yang visible)
  $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
    var target = $($(e.target).attr('href'));
    var tblId  = target.find('table').attr('id');
    if (tblId) {
      var dt = initInvoiceTable(tblId);
      dt.columns.adjust().draw(false);
    }
  });

  // Filter Tipe Penyewa (Pribadi / Perusahaan) — kolom index 2 ("Tipe")
  var TIPE_COL_INDEX = 2;
  $(document).on('change', '.inv-filter-tipe', function() {
    var tblId = $(this).data('target-table');
    var val   = $(this).val();
    var dt    = initInvoiceTable(tblId);
    dt.column(TIPE_COL_INDEX).search(val ? '^' + val + '$' : '', true, false).draw();
  });

  $(document).on('click', '.btn-del-invoice', function() {
    if (!confirm('Yakin hapus invoice ini?')) return;
    var id  = $(this).data('id');
    var row = $(this).closest('tr');
    var tbl = $(this).closest('table');
    $.post('<?= site_url("erp/delete_invoice") ?>', {
      type: 'delete_record',
      _token: id,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || '<?= csrf_hash() ?>'
    }, function(res) {
      if (res.result) {
        toastr.success(res.result);
        tbl.DataTable().row(row).remove().draw();
      } else {
        toastr.error(res.error || 'Gagal menghapus.');
      }
    }, 'json').fail(function() { toastr.error('Gagal menghapus.'); });
  });
});
</script>
