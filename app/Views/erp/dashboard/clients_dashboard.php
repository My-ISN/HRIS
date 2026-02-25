<?php
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\TasksModel;
use App\Models\SystemModel;
use App\Models\InvoicesModel;
use App\Models\ProjectsModel;
use App\Models\ConstantsModel;
use App\Models\RentalModel;
use App\Models\ProductsssModel;
use App\Models\RentalItemModel;

$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$TasksModel = new TasksModel();
$SystemModel = new SystemModel();
$ProjectsModel = new ProjectsModel();
$InvoicesModel = new InvoicesModel();
$ConstantsModel = new ConstantsModel();
$RentalModel = new RentalModel();
$ProductsModel = new ProductsssModel();
$RentalItemModel = new RentalItemModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$xin_system = erp_company_settings();

// Perbaikan: ambil data yang diperlukan
$rental_items = $RentalItemModel->where('rental_id', $usession['sup_user_id'])->findAll();
$RentalModels = $RentalModel->where('renter_id', $usession['sup_user_id'])->findAll();
$RentalItems = $rental_items; // untuk konsistensi dengan HTML
$products = $ProductsModel->findAll();

$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$get_projects = $ProjectsModel->where('client_id',$usession['sup_user_id'])->findAll();
$completed_projects = $ProjectsModel->where('client_id',$usession['sup_user_id'])->where('status',2)->countAllResults();
$total_invoices = $InvoicesModel->where('client_id',$usession['sup_user_id'])->countAllResults();
$total_projects = $ProjectsModel->where('client_id',$usession['sup_user_id'])->countAllResults();

$total_tasks = 0;
foreach($get_projects as $_project){
	$total_tasks += $TasksModel->where('project_id',$_project['project_id'])->countAllResults();
}
?>

<div class="row">
  <div class="col-xl-6 col-md-12">
    <div class="row">
      <div class="col-xl-12 col-md-12">
        <div class="row">
          <div class="col-sm-6">
            <div class="card prod-p-card background-pattern">
              <div class="card-body">
                <div class="row align-items-center m-b-0">
                    <div class="col">
                    <h6 class="m-b-5">
                      <?= lang('Dashboard.xin_sisa_hari_sewa'); ?>
                    </h6>
                    <h3 class="m-b-0 mt-2">
                      <?php
                      $total_remaining_days = 0;
                      $rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->findAll();
                      foreach ($rentals as $rental) {
                        if (!empty($rental['invoice_due_date'])) {
                          $return_date = new \DateTime($rental['invoice_due_date']);
                          $today = new \DateTime();
                          $interval = $today->diff($return_date);
                          if ($return_date >= $today) {
                            $total_remaining_days += $interval->days;
                          }
                        }
                      }
                      echo $total_remaining_days;
                      ?>
                    </h3>
                    </div>
                  <div class="col-auto"> <i class="fas fa-money-bill-alt text-primary"></i> </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="card prod-p-card bg-primary background-pattern-white">
              <div class="card-body">
                <div class="row align-items-center m-b-0">
                  <div class="col">
                    <h6 class="m-b-5 text-white">
                      <?= lang('Dashboard.xin_jumlah_unit_disewa');?>
                    </h6>
                    <h3 class="m-b-0 text-white">
                      <?= $total_tasks;?>
                    </h3>
                  </div>
                  <div class="col-auto"> <i class="fas fa-database text-white"></i> </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="card prod-p-card bg-success background-pattern-white">
              <div class="card-body">
                <div class="row align-items-center m-b-0">
                  <div class="col">
                    <h6 class="m-b-5 text-white">
                      <?= lang('Projects.xin_total_invoices');?>
                    </h6>
                    <h3 class="m-b-0 text-white">
                      <?= $total_invoices;?>
                    </h3>
                  </div>
                  <div class="col-auto"> <i class="fas fa-dollar-sign text-white"></i> </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="card prod-p-card background-pattern">
              <div class="card-body">
                <div class="row align-items-center m-b-0">
                  <div class="col">
                    <h6 class="m-b-5">
                      <?= lang('Dashboard.xin_hari_pengembalian');?>
                    </h6>
                    <h3 class="m-b-0">
                      <?= $completed_projects;?>
                    </h3>
                  </div>
                  <div class="col-auto"> <i class="fas fa-tags text-primary"></i> </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="card">
  <div class="card-body">
    <h6><?= lang('Dashboard.xin_produk_tersedia'); ?></h6>
    <div class="table-responsive">
      <table class="table table-bordered">
        <thead>
          <tr>
            <th><?= lang('Dashboard.xin_product_name'); ?></th>
            <th><?= lang('Dashboard.xin_action'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if(!empty($products)): ?>
            <?php foreach ($products as $product): ?>
            <tr>
              <td><?= esc($product['product_name'] ?? 'N/A'); ?></td>
              <td>
                <button type="button" class="btn btn-primary btn-sm" 
                  data-toggle="modal" 
                  data-target="#productModal<?= $product['product_id']; ?>">
                  <?= lang('Dashboard.xin_view_details'); ?>
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="2" class="text-center"><?= lang('Dashboard.xin_no_products_available'); ?></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modals -->
<?php foreach ($products as $product): ?>
<div class="modal fade" id="productModal<?= $product['product_id']; ?>" tabindex="-1" aria-labelledby="productModalLabel<?= $product['product_id']; ?>" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="productModalLabel<?= $product['product_id']; ?>">
          <?= esc($product['product_name'] ?? 'Product Details'); ?>
        </h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity:1;">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-4 mb-3">
            <div class="product-image-container">
              <?php
                $img_path = FCPATH . 'uploads/products/' . ($product['product_image'] ?? '');
                if (!empty($product['product_image']) && file_exists($img_path)):
              ?>
                <img src="<?= base_url('uploads/products/' . $product['product_image']); ?>"
                    class="img-fluid rounded-3"
                    alt="<?= esc($product['product_name']); ?>">
              <?php else: ?>
                <img src="<?= base_url('assets/images/no-image.png'); ?>"
                    class="img-fluid rounded-3"
                    alt="No Image">
              <?php endif; ?>
            </div>
          </div>
          <div class="col-md-8">
            <div class="table-responsive">
              <table class="table table-hover table-striped">
                <tbody>
                  <?php if (isset($product['product_qty'])): ?>
                  <tr>
                    <th class="w-40"><?= lang('Dashboard.xin_quantity'); ?></th>
                    <td><?= $product['product_qty']; ?> Unit</td>
                  </tr>
                  <?php endif; ?>
                  
                  <?php if (isset($product['ram'])): ?>
                    <?php
                      // Ambil nama kategori RAM dari database berdasarkan constants_id
                      $categoryModel = new \App\Models\ConstantsModel();
                      $category = $categoryModel->where('constants_id', $product['ram'])->first();
                    ?>
                    <tr>
                      <th><?= lang('Dashboard.xin_ram'); ?></th>
                      <td><?= esc($category['category_name'] ?? '-'); ?></td>
                    </tr>
                  <?php endif; ?>
                  
                  <?php if (isset($product['storage'])): ?>
                    <?php
                      // Ambil nama kategori Storage dari database berdasarkan constants_id
                      $categoryModel = new \App\Models\ConstantsModel();
                      $category = $categoryModel->where('constants_id', $product['storage'])->first();
                    ?>
                    <tr>
                      <th><?= lang('Dashboard.xin_storage'); ?></th>
                      <td><?= esc($category['category_name'] ?? '-'); ?></td>
                    </tr>
                  <?php endif; ?>
                  
                  <?php if (isset($product['screen_size'])): ?>
                  <?php
                      // Ambil nama kategori RAM dari database berdasarkan constants_id
                      $categoryModel = new \App\Models\ConstantsModel();
                      $category = $categoryModel->where('constants_id', $product['screen_size'])->first();
                    ?>
                    <tr>
                      <th><?= lang('Dashboard.xin_screen_size'); ?></th>
                      <td><?= esc($category['category_name'] ?? '-'); ?></td>
                    </tr>
                  <?php endif; ?>
                  
                  <?php if (isset($product['retail_price'])): ?>
                  <tr>
                    <th><?= lang('Dashboard.xin_retail_price'); ?></th>
                    <td>
                      <?= number_to_currency(
                        $product['retail_price'], 
                        $xin_system['default_currency'], 
                        null, 
                        2
                      ); ?>
                    </td>
                  </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        
        <?php if (!empty($product['product_description'])): ?>
        <div class="mt-4">
          <h6 class="text-primary"><?= lang('Dashboard.xin_description'); ?></h6>
          <p class="text-muted"><?= nl2br(esc($product['product_description'])); ?></p>
        </div>
        <?php endif; ?>
        <button type="button" class="btn btn-secondary" data-dismiss="modal" align="right">
          <?= lang('Dashboard.xin_close'); ?>
        </button>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>

        <div class="row">
          <div class="col-xl-12 col-md-12">
            <div class="card table-card">
              <div class="card-header">
                <h5>
                  <?= lang('Dashboard.client_history');?>
                </h5>
              </div>
              <div class="card-body">
                <div class="table-responsive">
                  <div class="sale-scroll" style="height:220px;position:relative;">
                    <table class="table table-hover">
                      <thead>
                        <tr>
                          <th><?= lang('Dashboard.xin_no');?></th>
                          <th><?= lang('Projects.xin_laptop_name');?></th>
                          <th><?= lang('Invoices.xin_due_date');?></th>
                          <th><?= lang('Main.dashboard_xin_status');?></th>
                          <th><?= lang('Main.dashboard_xin_note');?></th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php $i = 1; foreach($RentalItems as $r): ?>
                        <tr>
                          <td><?= $i++; ?></td>
                          <td><?= esc($r['product_name']); ?></td>
                          <td><?= esc($r['invoice_due_date']); ?></td>
                        <?php endforeach;?>
                        <?php foreach($RentalModels as $r): ?>
                          <td>
                            <?php
                              if (isset($r['status'])) {
                                if ($r['status'] == 'pending') {
                                  echo '<span class="badge badge-warning">Pending</span>';
                                } elseif ($r['status'] == 'confirmed') {
                                  echo '<span class="badge badge-primary">Confirmed</span>';
                                } elseif ($r['status'] == 'cancelled') {
                                  echo '<span class="badge badge-danger">Canceled</span>';
                                } else {
                                  echo '<span class="badge badge-success">Completed</span>';
                                }
                              } else {
                                echo '-';
                              }
                            ?>
                          </td>
                          <td><?= esc($r['notes'] ?? '-'); ?></td>
                        </tr>
                          <?php if (empty($rent_history)): ?>
                          <tr>
                            <td colspan="5" class="text-center"><?= lang('Dashboard.dashboard_no_rent_history'); ?></td>
                          </tr>
                          <?php endif; ?>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-6 col-md-12">
    <div class="card">
      <div class="card-header">
        <h5>
          <?= lang('Dashboard.xin_acc_invoice_payments');?>
        </h5>
      </div>
      <div class="card-body">
        <div class="row pb-2">
          <div class="col-auto m-b-10">
            <h3 class="mb-1">
              <?= number_to_currency(client_total_paid_invoices(), $xin_system['default_currency'],null,0);?>
            </h3>
            <span>
            <?= lang('Invoices.xin_total_paid');?>
            </span> </div>
          <div class="col-auto m-b-10">
            <h3 class="mb-1">
              <?= number_to_currency(client_total_unpaid_invoices(), $xin_system['default_currency'],null,0);?>
            </h3>
            <span>
            <?= lang('Invoices.xin_total_unpaid');?>
            </span> </div>
        </div>
        <div id="client-paid-invoice-chart"></div>
      </div>
    </div>
    <div class="card">
      <div class="card-body">
        <h6>
          <?= lang('Projects.xin_projects_status');?>
        </h6>
        <div class="row d-flex justify-content-center align-items-center">
          <div class="col">
            <div id="client-project-status-chart"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
