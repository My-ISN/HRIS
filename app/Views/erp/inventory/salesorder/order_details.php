<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\OrdersModel; // Ganti dengan RentalsModel jika itu model utama Anda
use App\Models\ProductsModel;
use App\Models\ConstantsModel;
use App\Models\OrderitemsModel;

// Inisialisasi Model
$request = \Config\Services::request();
$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$OrdersModel = new OrdersModel(); // Pastikan ini model yang benar untuk tabel rental/order utama
$ProductsModel = new ProductsModel();
$ConstantsModel = new ConstantsModel();
$OrderitemsModel = new OrderitemsModel();

/* Company Details view */
$session = \Config\Services::session();
$usession = $session->get('sup_username'); // Variabel sesi untuk user yang login
$segment_id = $request->uri->getSegment(3);

// Pastikan udecode berfungsi dengan baik dan mengembalikan ID yang valid
$invoice_id = udecode($segment_id);
// dd('Segment ID: ' . $segment_id, 'Decoded Invoice ID: ' . $invoice_id); // Cek ini dulu!

// --- Titik Potensi Error 1: SystemModel ---
$systemSettingsQuery = $SystemModel->where('setting_id', 1);
// dd('SQL for System Settings: ' . $systemSettingsQuery->toSql()); // Lihat query SQL yang dihasilkan
$ci_erp_settings = $systemSettingsQuery->first(); // Ini yang kemungkinan besar error

if (empty($ci_erp_settings)) {
    // dd("DEBUG: ci_erp_settings kosong. Pastikan setting_id=1 ada dan tabel 'ci_system_settings' benar.");
    $ci_erp_settings = [
        'other_logo' => 'default_logo.png',
        'invoice_terms_condition' => 'Syarat dan ketentuan berlaku.',
        'default_currency' => 'IDR'
    ];
}

// --- Titik Potensi Error 2: UsersModel (untuk company_info) ---
if (!function_exists('erp_company_settings')) {
    function erp_company_settings() {
        return ['company_id' => 1];
    }
}
$xin_system = erp_company_settings();
$companyId = $xin_system['company_id'] ?? 1;

$usersModelQuery = $UsersModel->where('user_id', $companyId);
// dd('SQL for Users Model (Company Info): ' . $usersModelQuery->toSql()); // Lihat query SQL
$inv_company_info = $usersModelQuery->first();

if (empty($inv_company_info)) {
    // dd("DEBUG: inv_company_info kosong. Pastikan user_id={$companyId} ada dan tabel 'ci_users' benar.");
    $inv_company_info = [
        'company_name' => 'ISTANA KOMPUTER',
        'address_1' => 'Kp.Makasar, Jl.Nyata,gg.Kumpu No 29 B,13570.',
        'address_2' => 'Jakarta Timur',
        'city' => 'Jakarta',
        'zipcode' => '13570',
        'email' => 'info@istanakomputer.com',
        'contact_number' => '081210846420'
    ];
}

// --- Titik Potensi Error 3: OrdersModel (untuk data rental/order utama) ---
$ordersModelQuery = $OrdersModel->where('rental_id', $invoice_id); // Periksa 'rental_id' dengan primaryKey Anda
// dd('SQL for Orders Model (Main Data): ' . $ordersModelQuery->toSql()); // Lihat query SQL
$result = $ordersModelQuery->first();

if (empty($result)) {
    // dd("DEBUG: Data rental/order dengan ID {$invoice_id} tidak ditemukan. Atau model OrdersModel salah.");
    throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Faktur tidak ditemukan.');
}

// --- Titik Potensi Error 4: ConstantsModel (untuk payment method) ---
// Pastikan $result['payment_method'] ada dan berisi nilai yang diharapkan
$paymentMethodId = $result['payment_method'] ?? 0; // Menggunakan 0 sebagai fallback jika tidak ada

$constantsModelQuery = $ConstantsModel->where('type','payment_method')->where('constants_id', $paymentMethodId);
// dd('SQL for Constants Model (Payment Method): ' . $constantsModelQuery->toSql()); // Lihat query SQL
$_payment_method = $constantsModelQuery->first();

if($_payment_method && isset($_payment_method['category_name'])){
    $ipayment_method = $_payment_method['category_name'];
} else {
    $ipayment_method = $result['payment_status'] ?? '--';
}

// --- Titik Potensi Error 5: OrderitemsModel (untuk item detail) ---
$invoice_items = [];
if (!empty($result['kodep_laptop']) && !empty($result['total_laptop'])) {
    $invoice_items[] = [
        'item_id' => $result['kodep_laptop'],
        'description' => $result['kodep_laptop'],
        'item_qty' => 1,
        'item_unit_price' => $result['total_laptop'],
        'item_sub_total' => $result['total_laptop'],
    ];
} else {
    $orderItemsModelQuery = $OrderitemsModel->where('order_id', $invoice_id); // Pastikan 'order_id' benar
    // dd('SQL for Orderitems Model: ' . $orderItemsModelQuery->toSql()); // Lihat query SQL
    $invoice_items = $orderItemsModelQuery->findAll();
}

if (empty($invoice_items)) {
    // dd("DEBUG: Tidak ada item faktur ditemukan untuk ID {$invoice_id}.");
    $invoice_items[] = [
        'item_id' => 'Tidak Ada Data Produk',
        'description' => 'Tidak Ada Data Produk',
        'item_qty' => 0,
        'item_unit_price' => 0,
        'item_sub_total' => 0,
    ];
}

// 6. Mapping status
// Pastikan ini sesuai dengan ENUM 'status' di tabel Anda: 'pending', 'confirmed', 'cancelled', 'completed'
$status = '';
if($result['status'] == 'pending'){
    $status = '<span class="badge badge-light-warning">Pending</span>';
} else if($result['status'] == 'confirmed') {
    $status = '<span class="badge badge-light-primary">Dikonfirmasi</span>';
} else if($result['status'] == 'cancelled') {
    $status = '<span class="badge badge badge-light-danger">Dibatalkan</span>';
} else if($result['status'] == 'completed') {
    $status = '<span class="badge badge-light-success">Selesai</span>';
} else {
    $status = '<span class="badge badge-light-info">Status Tidak Diketahui</span>';
}

// 7. Payment Status
// Ambil langsung dari kolom 'payment_status'
$_payment_method = $ConstantsModel->where('type','payment_method')->where('constants_id', $result['payment_method'] ?? 0)->first(); // Tambahkan fallback 0 jika payment_method tidak ada
if($_payment_method && isset($_payment_method['category_name'])){
    $ipayment_method = $_payment_method['category_name'];
} else {
    $ipayment_method = $result['payment_status'] ?? '--'; // Jika tidak ditemukan, gunakan kolom payment_status langsung
}

// --- START HTML UNTUK TAMPILAN FAKTUR ---
?>

<div class="row justify-content-md-center print-invoice">
    <div class="col-md-10">
        <div class="container">
            <div>
                <div class="card" id="printTable">
                    <div class="card-header">
                        <h5>
                            <?= lang('Invoices.xin_view_invoice').' #'.($result['invoice_number'] ?? $result['rental_id']);?>
                        </h5>
                        <div class="card-header-right">
                            <a href="<?= site_url('erp/print-order/').$segment_id;?>" target="_blank" class="collapsed btn btn-sm waves-effect waves-light btn-success m-0">
                                <?= lang('Invoices.xin_print_download_invoice');?>
                            </a>
                            <?php if(isset($user_info['user_type']) && $user_info['user_type'] != 'customer'){ ?>
                                <?php if($result['status'] == 'pending') { // Asumsi 0 adalah pending ?>
                                    <?php if( (isset($user_info['user_type']) && $user_info['user_type'] == 'company') || (function_exists('staff_role_resource') && in_array('invoice4',staff_role_resource())) ) { ?>
                                        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-invoice_id="<?php echo $segment_id; ?>" data-status="invoice_pay" data-target=".view-modal-data">
                                            <?= lang('Invoices.xin_pay_invoice');?>
                                        </button>
                                        <a href="<?= site_url('erp/edit-order/').$segment_id;?>" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
                                            <?= lang('Main.xin_edit');?>
                                        </a>
                                    <?php } ?>
                                <?php } ?>
                                <?php if($result['status'] == 'confirmed') { // Asumsi 1 adalah paid/confirmed ?>
                                    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-invoice_id="<?php echo $segment_id; ?>" data-status="packed" data-target=".view-modal-data">
                                        <?= lang('Inventory.xin_packing_status');?>
                                    </button>
                                <?php } ?>
                                <?php if($result['status'] == 'packed') { // Asumsi 3 adalah packed ?>
                                    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-invoice_id="<?php echo $segment_id; ?>" data-status="delivery" data-target=".view-modal-data">
                                        <?= lang('Inventory.xin_delivery_status');?>
                                    </button>
                                <?php } ?>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8 invoice-contact">
                                <div class="invoice-box row">
                                    <div class="col-sm-12">
                                        <img class="img-fluid" width="171" height="30" src="<?= base_url();?>/uploads/logo/other/<?= $ci_erp_settings['other_logo'];?>" alt="<?= $inv_company_info['company_name'];?>">
                                        <br><br>
                                        <strong>ISTANA KOMPUTER</strong><br>
                                        <?= $inv_company_info['address_1'];?><br>
                                        <?= $inv_company_info['address_2'];?><br>
                                        <?= $inv_company_info['city'].', '.$inv_company_info['zipcode'];?><br>
                                        <?= $inv_company_info['contact_number'];?><br>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-right">
                                <p class="m-0"><strong>DATE</strong> <?= date('d/m/Y', strtotime($result['invoice_date'] ?? $result['created_at']));?></p>
                                <p class="m-0"><strong>INVOICE NO :</strong> <?= $result['invoice_number'] ?? 'IV/IK/01/03/2022/1';?></p>
                                <h1 class="text-uppercase text-right" style="color: #c00;">INVOICE</h1>
                            </div>
                        </div>

                        <hr style="border-top: 1px solid #c00;">

                        <div class="row invoive-info">
                            <div class="col-sm-12">
                                <p class="m-0"><strong>DITUJUKAN KEPADA</strong></p>
                                <p class="m-0"><strong><?= $company_name_receiver;?></strong></p>
                                <p class="m-0"><strong><?= $person_contact_receiver;?> / HP <?= $contact_number_receiver;?></strong></p>
                                <p class="m-0"><?= $address_receiver;?></p>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="table-responsive">
                                    <table class="table invoice-detail-table table-bordered">
                                        <thead>
                                            <tr style="background-color: #c00; color: white;">
                                                <th>DESCRIPTION</th>
                                                <th>QTY</th>
                                                <th>UNIT PRICE</th>
                                                <th>TOTAL</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $total_sub_items = 0; // Untuk menghitung subtotal dari semua item
                                            foreach($invoice_items as $item){
                                                $description_item = $item['description'] ?? ($item['item_name'] ?? $item['item_id']); // Coba ambil dari description, item_name, atau item_id
                                                $qty = $item['item_qty'] ?? 1;
                                                $unit_price = $item['item_unit_price'] ?? 0;
                                                $item_sub_total = $item['item_sub_total'] ?? ($qty * $unit_price);
                                                $total_sub_items += $item_sub_total; // Tambahkan ke subtotal keseluruhan
                                            ?>
                                                <tr>
                                                    <td><?= $description_item;?></td>
                                                    <td><?= $qty;?></td>
                                                    <td>Rp. <?= number_format($unit_price, 0, ',', '.');?>/bulan</td>
                                                    <td>Rp. <?= number_format($item_sub_total, 0, ',', '.');?></td>
                                                </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <p>REK BNI : 0429168311 a/n : RIDWAN</p>
                                <p>Periode : <?= date('d F Y', strtotime($result['created_at']));?> – <?= date('d F Y', strtotime($result['invoice_due_date'] ?? $result['created_at']));?></p>
                            </div>
                            <div class="col-sm-6">
                                <table class="table table-responsive invoice-table invoice-total text-right">
                                    <tbody>
                                        <tr>
                                            <th>SUBTOTAL</th>
                                            <td>Rp. <?= number_format($total_sub_items, 0, ',', '.');?></td>
                                        </tr>
                                        <tr>
                                            <th>DISCOUNT</th>
                                            <td>0</td>
                                        </tr>
                                        <tr>
                                            <th>TAX RATE</th>
                                            <td>0.00%</td>
                                        </tr>
                                        <tr>
                                            <th>TOTAL TAX</th>
                                            <td>0</td>
                                        </tr>
                                        <tr>
                                            <th>SHIPPING/HANDLING</th>
                                            <td>0</td>
                                        </tr>
                                        <tr class="text-info">
                                            <td><hr />
                                                <h5 class="text-primary m-r-10">Total</h5></td>
                                            <td><hr />
                                                <h5 class="text-primary">Rp. <?= number_format($total_sub_items, 0, ',', '.');?></h5></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-12 text-center">
                                <br><br>
                                <p>Hormat Kami</p>
                                <br><br>
                                <p><strong>RIDWAN</strong></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>