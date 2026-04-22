<?php
use App\Models\SystemModel;
use App\Models\UsersModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$xin_system = $SystemModel->where('setting_id', 1)->first();
$session = \Config\Services::session();
$usession = $session->get('sup_username');

$user_info_raw = $UsersModel->find($usession['sup_user_id']);
$user_info = is_object($user_info_raw) ? (array)$user_info_raw : $user_info_raw;

?>
<div class="row">
    <div class="col-sm-12">
        <div class="card mb-4">
            <div class="card-header border-bottom">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="feather icon-shopping-cart text-primary mr-2"></i> Detail Order #<?= htmlspecialchars($order['order_number']) ?>
                    </h5>
                    <a href="<?= site_url('erp/orders-history') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="feather icon-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <h6 class="text-uppercase text-muted fw-bold mb-3">Detail Pesanan</h6>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td style="width: 150px">Nomor Order</td>
                                <td>: <strong><?= htmlspecialchars($order['order_number']) ?></strong></td>
                            </tr>
                            <tr>
                                <td>Tanggal</td>
                                <td>: <?= date('d M Y, H:i', strtotime($order['created_at'])) ?></td>
                            </tr>
                            <tr>
                                <td>Tipe</td>
                                <td>: <span class="badge bg-success">Pembelian</span></td>
                            </tr>
                            <tr>
                                <td>Status Order</td>
                                <td>: 
                                    <div id="order-status-display">
                                        <?php 
                                            $os = $order['order_status'];
                                            $os_badge = 'bg-secondary';
                                            if($os=='completed') $os_badge = 'bg-success';
                                            if($os=='pending') $os_badge = 'bg-warning text-dark';
                                            if($os=='processed') $os_badge = 'bg-info';
                                            if($os=='shipping') $os_badge = 'bg-primary';
                                        ?>
                                        <span class="badge <?= $os_badge ?>"><?= ucfirst($os) ?></span>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <h6 class="text-uppercase text-muted fw-bold mb-3">Detail Pembayaran</h6>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td style="width: 150px">Metode</td>
                                <td>: <?= strtoupper($order['payment_method']) ?></td>
                            </tr>
                            <tr>
                                <td>Status</td>
                                <td>: 
                                    <?php 
                                        $ps = $order['payment_status'];
                                        $ps_badge = 'bg-secondary';
                                        if($ps=='paid') $ps_badge = 'bg-success';
                                        if($ps=='unpaid') $ps_badge = 'bg-warning text-dark';
                                    ?>
                                    <span class="badge <?= $ps_badge ?>"><?= ucfirst($ps) ?></span>
                                </td>
                            </tr>
                            <tr>
                                <td>Total Bayar</td>
                                <td>: <strong class="text-primary" style="font-size: 1.1em;">Rp <?= number_format($order['grand_total'], 0, ',', '.') ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr class="my-4">

                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <h6 class="text-uppercase text-muted fw-bold mb-3">Informasi Pelanggan</h6>
                        <p class="mb-1"><strong><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></strong></p>
                        <p class="mb-1 text-muted"><i class="feather icon-mail mr-1"></i> <?= htmlspecialchars($customer['email']) ?></p>
                        <p class="mb-0 text-muted"><i class="feather icon-phone mr-1"></i> <?= htmlspecialchars($customer['contact_number']) ?></p>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <h6 class="text-uppercase text-muted fw-bold mb-3">Alamat Pengiriman</h6>
                        <p class="mb-1">
                            <?php if(!empty($order['shipping_address'])): ?>
                                <?= nl2br(htmlspecialchars($order['shipping_address'])) ?><br>
                            <?php endif; ?>
                            
                            <?php
                                $loc = array_filter([
                                    $order['shipping_village'] ?? '',
                                    $order['shipping_district'] ?? '',
                                    $order['shipping_city'] ?? '',
                                    $order['shipping_state'] ?? '',
                                    $order['shipping_zipcode'] ?? ''
                                ]);
                                echo implode(', ', $loc);
                            ?>
                        </p>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Editable Status Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h6 class="text-uppercase text-muted fw-bold mb-3">Status Management</h6>
                        
                        <style>
                            .sc-wrap { display:flex; gap:12px; flex-wrap:wrap; }
                            .sc-card { background:#f8f9fa; border-radius:12px; padding:16px; min-width:200px; }
                            .sc-label { font-size:12px; color:#6b7280; margin-bottom:8px; font-weight:600; }
                            .sc-options { display:flex; gap:6px; flex-wrap:wrap; }
                            .sc-btn { padding:6px 12px; border-radius:8px; font-size:11px; font-weight:600; cursor:pointer; border:1px solid transparent; transition:all .2s; }
                            .sc-btn:hover { transform:translateY(-1px); box-shadow:0 2px 8px rgba(0,0,0,.1); }
                            .sc-green { background:#10b981; color:white; border-color:#10b981; }
                            .sc-yellow { background:#f59e0b; color:white; border-color:#f59e0b; }
                            .sc-blue { background:#3b82f6; color:white; border-color:#3b82f6; }
                            .sc-red { background:#ef4444; color:white; border-color:#ef4444; }
                            .sc-purple { background:#8b5cf6; color:white; border-color:#8b5cf6; }
                            .sc-gray { background:#6b7280; color:white; border-color:#6b7280; }
                            .sc-save { padding:4px 8px; font-size:10px; border-radius:6px; background:#22c55e; color:white; }
                        </style>

                        <?php
                        $_bayar   = $order['payment_status'] ?? 'unpaid';
                        $_sts     = $order['order_status'] ?? 'pending';
                        ?>
                        <div class="sc-wrap">

                            <!-- Pembayaran -->
                            <div class="sc-card">
                                <div class="sc-label"><i class="feather icon-credit-card" style="width:12px;height:12px;"></i> Status Pembayaran</div>
                                <div class="sc-options" id="sg-pembayaran">
                                    <div class="sc-btn <?= $_bayar === 'unpaid' ? 'sc-yellow' : '' ?>"
                                        onclick="autoSaveSg('pembayaran','unpaid',this,'sc-yellow')">
                                        <i class="feather icon-clock" style="width:12px;height:12px;"></i> Belum Bayar
                                    </div>
                                    <div class="sc-btn <?= $_bayar === 'paid' ? 'sc-green' : '' ?>"
                                        onclick="autoSaveSg('pembayaran','paid',this,'sc-green')">
                                        <i class="feather icon-check-circle" style="width:12px;height:12px;"></i> Lunas
                                    </div>
                                </div>
                            </div>

                            <!-- Status Order -->
                            <div class="sc-card">
                                <div class="sc-label"><i class="feather icon-tag" style="width:12px;height:12px;"></i> Status Order</div>
                                <div class="sc-options" id="sg-status" style="flex-wrap:wrap;">
                                    <div class="sc-btn <?= $_sts === 'pending' ? 'sc-yellow' : '' ?>" onclick="autoSaveSg('status','pending',this,'sc-yellow')" style="flex:none;min-width:80px;">
                                        <i class="feather icon-clock" style="width:12px;height:12px;"></i> Pending
                                    </div>
                                    <div class="sc-btn <?= $_sts === 'processed' ? 'sc-blue' : '' ?>" onclick="autoSaveSg('status','processed',this,'sc-blue')" style="flex:none;min-width:80px;">
                                        <i class="feather icon-cog" style="width:12px;height:12px;"></i> Proses
                                    </div>
                                    <div class="sc-btn <?= $_sts === 'shipping' ? 'sc-purple' : '' ?>" onclick="autoSaveSg('status','shipping',this,'sc-purple')" style="flex:none;min-width:80px;">
                                        <i class="feather icon-truck" style="width:12px;height:12px;"></i> Dikirim
                                    </div>
                                    <div class="sc-btn <?= $_sts === 'completed' ? 'sc-green' : '' ?>" onclick="autoSaveSg('status','completed',this,'sc-green')" style="flex:none;min-width:80px;">
                                        <i class="feather icon-check" style="width:12px;height:12px;"></i> Selesai
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <h6 class="text-uppercase text-muted fw-bold mb-3">Daftar Produk</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="bg-light">
                            <tr>
                                <th>Produk</th>
                                <th class="text-center">Harga</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($items as $i): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($i['product_name']) ?></strong>
                                </td>
                                <td class="text-center align-middle">Rp <?= number_format($i['unit_price'] ?? 0, 0, ',', '.') ?></td>
                                <td class="text-center align-middle"><?= $i['quantity'] ?></td>
                                <td class="text-end text-right align-middle">Rp <?= number_format($i['subtotal'] ?? 0, 0, ',', '.') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-end text-right fw-bold">Subtotal Produk</td>
                                <td class="text-end text-right fw-bold">Rp <?= number_format($order['subtotal_amount'] ?? 0, 0, ',', '.') ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end text-right fw-bold">Ongkos Kirim</td>
                                <td class="text-end text-right text-muted">+ Rp <?= number_format($order['shipping_amount'] ?? 0, 0, ',', '.') ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end text-right fw-bold" style="font-size: 1.1em;">Grand Total</td>
                                <td class="text-end text-right fw-bold text-primary" style="font-size: 1.1em;">Rp <?= number_format($order['grand_total'], 0, ',', '.') ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    var _sgState = {
        pembayaran: '<?= $_bayar ?>',
        status: '<?= $_sts ?>'
    };
    var _orderId = '<?= $order["id"] ?>';

    function autoSaveSg(field, val, el, cls) {
        // Reset all btn - remove active color class
        var ac = ['sc-green', 'sc-red', 'sc-blue', 'sc-yellow', 'sc-purple', 'sc-gray'];
        el.closest('.sc-options').querySelectorAll('.sc-btn').forEach(function(b) {
            ac.forEach(function(a) {
                b.classList.remove(a);
            });
        });
        el.classList.add(cls);
        _sgState[field] = val;

        // Show saving
        var saveEl = document.getElementById('save-' + field);
        if (saveEl) {
            saveEl.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
        }

        // AJAX save
        var data = {
            order_status: _sgState.status,
            payment_status: _sgState.pembayaran
        };
        data[$('input[name="<?= csrf_token() ?>"]').attr('name') || 'csrf_token'] =
            $('input[name="<?= csrf_token() ?>"]').val() || '<?= csrf_hash() ?>';

        $.post('<?= site_url("erp/orders/update_status/" . $order["id"]) ?>',
            data,
            function(res) {
                if (res.success) {
                    // Update display
                    if (field === 'status') {
                        var statusDisplay = document.getElementById('order-status-display');
                        if (statusDisplay) {
                            var badgeClass = 'bg-secondary';
                            if (val === 'completed') badgeClass = 'bg-success';
                            if (val === 'pending') badgeClass = 'bg-warning text-dark';
                            if (val === 'processed') badgeClass = 'bg-info';
                            if (val === 'shipping') badgeClass = 'bg-primary';
                            statusDisplay.innerHTML = '<span class="badge ' + badgeClass + '">' + val.charAt(0).toUpperCase() + val.slice(1) + '</span>';
                        }
                    }
                    
                    // Show success
                    if (saveEl) {
                        saveEl.innerHTML = '<i class="fas fa-check mr-1"></i> Tersimpan';
                        setTimeout(function() {
                            saveEl.innerHTML = '';
                        }, 2000);
                    }
                } else {
                    alert('Error: ' + (res.message || 'Gagal menyimpan status'));
                }
            },
            'json'
        ).fail(function() {
            alert('Error: Gagal menghubungi server');
        });
    }
</script>
