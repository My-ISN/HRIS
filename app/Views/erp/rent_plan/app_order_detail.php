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
                                    <?php 
                                        $os = $order['order_status'];
                                        $os_badge = 'bg-secondary';
                                        if($os=='completed') $os_badge = 'bg-success';
                                        if($os=='pending') $os_badge = 'bg-warning text-dark';
                                        if($os=='processed') $os_badge = 'bg-info';
                                        if($os=='shipping') $os_badge = 'bg-primary';
                                    ?>
                                    <span class="badge <?= $os_badge ?>"><?= ucfirst($os) ?></span>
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

                <h6 class="text-uppercase text-muted fw-bold mb-3 mt-4">Daftar Produk</h6>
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
