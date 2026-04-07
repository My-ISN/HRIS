<?php
use App\Models\UsersModel;
$UsersModel  = new UsersModel();
$is_paid     = false;
$title_label = $is_paid ? 'Invoice Paid' : 'Invoice Unpaid';
$badge_class = $is_paid ? 'badge-success' : 'badge-warning';
$badge_label = $is_paid ? 'Paid' : 'Unpaid';
$tbl_id      = $is_paid ? 'tbl-invoice-paid' : 'tbl-invoice-unpaid';
$_canDel     = in_array('rent_plan', staff_role_resource()) || $user_info['user_type'] == 'company';
?>
<div class="row">
  <div class="col-12">
    <div class="card" style="border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.07);border:none;">
      <div class="card-header d-flex justify-content-between align-items-center" style="background:#f8fafc;border-radius:12px 12px 0 0;border-bottom:1px solid #e9ecef;padding:14px 20px;">
        <h5 style="font-size:14px;font-weight:700;color:#334155;margin:0;">
          <i class="feather icon-file-text mr-2 text-primary"></i><?= $title_label ?> — Rental
        </h5>
        <span class="badge <?= $badge_class ?>"><?= count($invoices ?? []) ?> invoice</span>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-striped table-bordered datatables-demo" id="<?= $tbl_id ?>">
            <thead>
              <tr>
                <th>Invoice #</th><th>Nama Customer</th><th>Tgl Invoice</th>
                <th>Jatuh Tempo</th><th>Total</th><th>Status</th><th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($invoices)): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">
                <i class="fas fa-inbox fa-2x mb-2 d-block" style="opacity:.3"></i>Tidak ada data
              </td></tr>
              <?php endif; ?>
              <?php foreach ($invoices ?? [] as $inv):
                $client = !empty($inv['client_id']) ? $UsersModel->find($inv['client_id']) : null;
                $cname  = $client ? esc($client['first_name'].' '.$client['last_name']) : '-';
              ?>
              <tr>
                <td><strong><?= esc($inv['invoice_number']) ?></strong></td>
                <td><?= $cname ?></td>
                <td><?= !empty($inv['invoice_date'])     ? date('d M Y', strtotime($inv['invoice_date']))     : '-' ?></td>
                <td><?= !empty($inv['invoice_due_date']) ? date('d M Y', strtotime($inv['invoice_due_date'])) : '-' ?></td>
                <td><strong>Rp <?= number_format($inv['grand_total'] ?? 0, 0, ',', '.') ?></strong></td>
                <td><span class="badge <?= $badge_class ?>"><?= $badge_label ?></span></td>
                <td>
                  <div class="d-flex" style="gap:4px;">
                    <?php if (!empty($inv['rental_id'])): ?>
                    <a href="<?= site_url('erp/rentals/detail/'.$inv['rental_id']) ?>"
                       style="width:30px;height:30px;border-radius:7px;background:#eff6ff;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;border:1px solid #bfdbfe;" title="Detail">
                      <i class="fas fa-eye" style="font-size:11px;"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($_canDel): ?>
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
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
  var dt = $('#<?= $tbl_id ?>').DataTable({
    order:[], dom:'Blfrtip', pageLength:25,
    lengthMenu:[[10,25,50,100,-1],['10','25','50','100','Semua']],
    language:{url:'<?= base_url() ?>/assets/json/en.json'},
    buttons:[
      {extend:'copy',text:'<i class="feather icon-copy"></i>'},
      {extend:'csv',text:'<i class="feather icon-file-text"></i>'},
      {extend:'excel',text:'<i class="feather icon-file"></i>'},
      {extend:'print',text:'<i class="feather icon-printer"></i>'}
    ]
  });

  $(document).on('click', '.btn-del-invoice', function() {
    if (!confirm('Yakin hapus invoice ini?')) return;
    var id  = $(this).data('id');
    var row = $(this).closest('tr');
    $.post('<?= site_url("erp/delete_invoice") ?>', {
      type: 'delete_record',
      _token: id,
      '<?= csrf_token() ?>': $('input[name="<?= csrf_token() ?>"]').val() || '<?= csrf_hash() ?>'
    }, function(res) {
      if (res.result) {
        toastr.success(res.result);
        dt.row(row).remove().draw();
      } else {
        toastr.error(res.error || 'Gagal menghapus.');
      }
    }, 'json').fail(function() { toastr.error('Gagal menghapus.'); });
  });
});
</script>
