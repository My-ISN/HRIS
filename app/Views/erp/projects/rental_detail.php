    <?php

    use CodeIgniter\I18n\Time;
    use App\Models\SystemModel;
    use App\Models\UsersModel;
    use App\Models\TasksModel;
    use App\Models\LanguageModel;
    use App\Models\RentalModel;
    use App\Models\ConstantsModel;
    use App\Models\ProjectsModel;
    use App\Models\TasknotesModel;
    use App\Models\TaskfilesModel;
    use App\Models\TrackgoalsModel;
    use App\Models\TaskdiscussionModel;
    use App\Models\ProductsssModel;

    $SystemModel = new SystemModel();
    $UsersModel = new UsersModel();
    $TasksModel = new TasksModel();
    $LanguageModel = new LanguageModel();
    $ProjectsModel = new ProjectsModel();
    $TasknotesModel = new TasknotesModel();
    $ConstantsModel = new ConstantsModel();
    $TaskfilesModel = new TaskfilesModel();
    $RentalModel = new RentalModel();
    $TrackgoalsModel = new TrackgoalsModel();
    $TaskdiscussionModel = new TaskdiscussionModel();
    $ProductsssModel = new ProductsssModel();

    $session = \Config\Services::session();
    $usession = $session->get('sup_username');
    $router = service('router');
    $request = \Config\Services::request();
    $xin_system = $SystemModel->where('setting_id', 1)->first();
    $user = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    $locale = service('request')->getLocale();
    $request = \Config\Services::request();

    $segment_id = $request->uri->getSegment(3);
    $task_id = udecode($segment_id);
    $user_info  = $UsersModel->find($usession['sup_user_id']);

    // Get rental data
    if ($user_info['user_type'] == 'staff') {
        $rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->paginate(9);
        $total_rentals = $RentalModel->where('renter_id', $usession['sup_user_id'])->countAllResults();
        $pending = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'pending')->countAllResults();
        $confirmed = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'confirmed')->countAllResults();
        $completed = $RentalModel->where('renter_id', $usession['sup_user_id'])->where('status', 'completed')->countAllResults();
        $users = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type', 'staff')->findAll();
    } else {
        $rentals = $RentalModel->paginate(9);
        $total_rentals = $RentalModel->countAllResults();
        $pending = $RentalModel->where('status', 'pending')->countAllResults();
        $confirmed = $RentalModel->where('status', 'confirmed')->countAllResults();
        $completed = $RentalModel->where('status', 'completed')->countAllResults();
        $users = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type', 'staff')->findAll();
    }

    $products = $ProductsssModel->orderBy('product_id', 'ASC')->findAll();

    $laptops = $products;

    // Paths for file_ktp uploads
    $thumbPath   = FCPATH . 'uploads/rentals/';
    $thumbUrl    = base_url('uploads/rentals/');
    $placeholder = base_url('assets/images/placeholder.png');

    // dd($rental);
    $laptop_id = $rental['laptop_id'] ?? null;
    $db = \Config\Database::connect();

    $laptop_info = null;
    if ($laptop_id) {
        try {
            // Try the new table first
            $laptop_info = $db->table('mas_laptop')
                ->where('kode_laptop', $laptop_id)
                ->orWhere('id', $laptop_id)
                ->get()
                ->getRowArray();
        } catch (\Throwable $e) {
        }
    }

    // Fallback to the old table for older rent plans
    if (!$laptop_info) {
        $laptop_info = $ProductsssModel->where('product_id', $laptop_id)->first();
    }

    // Create a crash-proof display name
    $safe_laptop_name = $laptop_info['nama_laptop'] ?? $laptop_info['product_name'] ?? 'Unknown Laptop / Deleted';


    // List jaminan - modified to filter by field_one based on tenant type
    $jaminan_pribadi = $ConstantsModel
        ->where('company_id', $user_info['user_type'] === 'staff' ? $user_info['company_id'] : $usession['sup_user_id'])
        ->where('type', 'guarantee')
        ->where('field_one', 'pribadi')
        ->orderBy('constants_id', 'ASC')
        ->findAll();

    $jaminan_perusahaan = $ConstantsModel
        ->where('company_id', $user_info['user_type'] === 'staff' ? $user_info['company_id'] : $usession['sup_user_id'])
        ->where('type', 'guarantee')
        ->where('field_one', 'perusahaan')
        ->orderBy('constants_id', 'ASC')
        ->findAll();

    $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    if ($user_info['user_type'] == 'staff') {
        $projects = $ProjectsModel->where('company_id', $user_info['company_id'])->findAll();
        $task_data = $TasksModel->where('company_id', $user_info['company_id'])->where('task_id', $task_id)->first();
        $staff_info = $UsersModel->where('company_id', $user_info['company_id'])->where('user_type', 'staff')->findAll();
        $track_goals = $TrackgoalsModel->where('company_id', $user_info['company_id'])->orderBy('tracking_id', 'ASC')->findAll();
    } else {
        $projects = $ProjectsModel->where('company_id', $usession['sup_user_id'])->findAll();
        $task_data = $TasksModel->where('company_id', $usession['sup_user_id'])->where('task_id', $task_id)->first();
        $staff_info = $UsersModel->where('company_id', $usession['sup_user_id'])->where('user_type', 'staff')->findAll();
        $track_goals = $TrackgoalsModel->where('company_id', $usession['sup_user_id'])->orderBy('tracking_id', 'ASC')->findAll();
    }

    $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

    ?>

    <div class="row">
        <div class="col-lg-4">
            <div class="card hdd-right-inner">
                <div class="card-header">
                    <h5>
                        Rental Details
                    </h5>
                </div>
                <form action="<?= site_url('erp/rentals/update_status/' . $rental['rental_id']) ?>"
                    name="update_rental_status"
                    id="update_rental_status"
                    autocomplete="off"
                    method="post"
                    accept-charset="utf-8">

                    <?= csrf_field() ?>
                    <div class="card-body">
                        <div class="row justify-content-md-center">
                            <!-- <div class="col-md-12">
                            <div class="form-group">
                                <label for="status">Progress</label>
                                <input type="hidden" id="progres_val" name="progres_val" value="0">
                                <span class="irs js-irs-0 irs-with-grid"><span class="irs"><span class="irs-line" tabindex="-1"><span class="irs-line-left"></span><span class="irs-line-mid"></span><span class="irs-line-right"></span></span><span class="irs-min" style="visibility: hidden;">0</span><span class="irs-max" style="visibility: visible;">100</span><span class="irs-from" style="visibility: hidden;">0</span><span class="irs-to" style="visibility: hidden;">0</span><span class="irs-single" style="left: 0%;">0</span></span><span class="irs-grid" style="width: 95.3351%; left: 2.23247%;"><span class="irs-grid-pol" style="left: 0%"></span><span class="irs-grid-text js-grid-text-0" style="left: 0%; margin-left: -1.69469%;">0</span><span class="irs-grid-pol small" style="left: 20%"></span><span class="irs-grid-pol small" style="left: 15%"></span><span class="irs-grid-pol small" style="left: 10%"></span><span class="irs-grid-pol small" style="left: 5%"></span><span class="irs-grid-pol" style="left: 25%"></span><span class="irs-grid-text js-grid-text-1" style="left: 25%; visibility: visible; margin-left: -2.46686%;">25</span><span class="irs-grid-pol small" style="left: 45%"></span><span class="irs-grid-pol small" style="left: 40%"></span><span class="irs-grid-pol small" style="left: 35%"></span><span class="irs-grid-pol small" style="left: 30%"></span><span class="irs-grid-pol" style="left: 50%"></span><span class="irs-grid-text js-grid-text-2" style="left: 50%; visibility: visible; margin-left: -2.4942%;">50</span><span class="irs-grid-pol small" style="left: 70%"></span><span class="irs-grid-pol small" style="left: 65%"></span><span class="irs-grid-pol small" style="left: 60%"></span><span class="irs-grid-pol small" style="left: 55%"></span><span class="irs-grid-pol" style="left: 75%"></span><span class="irs-grid-text js-grid-text-3" style="left: 75%; visibility: visible; margin-left: -2.40991%;">75</span><span class="irs-grid-pol small" style="left: 95%"></span><span class="irs-grid-pol small" style="left: 90%"></span><span class="irs-grid-pol small" style="left: 85%"></span><span class="irs-grid-pol small" style="left: 80%"></span><span class="irs-grid-pol" style="left: 100%"></span><span class="irs-grid-text js-grid-text-4" style="left: 100%; margin-left: -4.01782%;">100</span></span><span class="irs-bar" style="left: 2.33247%; width: 0%;"></span><span class="irs-bar-edge"></span><span class="irs-shadow shadow-single" style="display: none;"></span><span class="irs-slider single" style="left: 0%;"></span></span><input type="text" id="range_grid" class="irs-hidden-input" readonly="">
                            </div>
                        </div> -->
                            <div class="col-md-12">
                                <div class="form-group task-status">
                                    <label for="status">
                                        <?= lang('Main.dashboard_xin_status'); ?>
                                        <span class="text-danger">*</span> </label>
                                    <?php
                                    $statusOptions = [
                                        'pending' => 'Pending',
                                        'confirmed' => 'Confirmed',
                                        'cancelled' => 'Cancelled',
                                        'completed' => 'Completed'
                                    ];
                                    ?>
                                    <select class="form-control demo-movie" name="status" required>
                                        <?php foreach ($statusOptions as $value => $label): ?>
                                            <option value="<?= $value ?>" <?= (isset($rental['status']) && $rental['status'] === $value) ? 'selected' : '' ?>>
                                                <?= $label ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer text-right">
                        <button type="submit" class="btn btn-primary">
                            Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="bg-light card mb-2">
                <div class="card-body">
                    <ul class="nav nav-pills mb-0">
                        <li class="nav-item m-r-5"> <a href="#pills-overview" data-toggle="tab" aria-expanded="false" class="active">
                                <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                                    Overview
                                </button>
                            </a>
                        </li>
                        <li class="nav-item m-r-5">
                            <a href="#pills-edit" data-toggle="tab" aria-expanded="false" class="">
                                <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                                    Edit
                                </button>
                            </a>
                        </li>
                        <li class="nav-item m-r-5">
                            <a href="#pills-extend" data-toggle="tab" aria-expanded="false" class="">
                                <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                                    Rental Extend
                                </button>
                            </a>
                        </li>
                        <li class="nav-item m-r-5">
                            <a href="<?= site_url('erp/rentals/invoice/' . $rental['rental_id']) ?>">
                                <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                                    Invoice </button>
                            </a>
                        </li>
                        <li class="nav-item m-r-5"> <a target="_blank" href="<?= site_url('erp/rentals/ktp/' . $rental['rental_id']) ?>">
                                <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                                    View Data KTP</button>
                            </a> </li>
                        </a>
                        </li>
                        <li class="nav-item m-r-5">
                            <a href="<?= site_url('erp/rentals/handover/' . $rental['rental_id']) ?>">
                                <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                                    Handover
                                </button>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="card">
                <!-- <div class="card-header">
                <h5>Nama Pelanggan: <?= esc(($rental['first_name'] ?? '') . ' ' . ($rental['last_name'] ?? '')) ?></h5>
            </div> -->
                <div class="tab-content" id="pills-tabContent">
                    <div class="tab-pane fade active show" id="pills-overview" role="tabpanel" aria-labelledby="pills-overview-tab">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table m-b-0 f-14 b-solid requid-table">
                                    <tbody class="text-muted">
                                        <tr>
                                            <td>
                                                <?= $rental['jenis_sewa'] === 'pribadi' ? 'Nama Pelanggan' : 'Nama Perusahaan' ?>
                                            </td>
                                            <td>
                                                <?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nama_pribadi'] : $rental['nama_perusahaan']) ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Invoice Number</td>
                                            <td><?= esc($rental['invoice_number']) ?></td>
                                        </tr>
                                        <tr>
                                            <td>Invoice Date</td>
                                            <td><i class="far fa-calendar-alt"></i> <?= esc($rental['invoice_date']) ?></td>
                                        </tr>
                                        <tr>
                                            <td>Due Date</td>
                                            <td><i class="far fa-calendar-alt"></i> <?= esc($rental['invoice_due_date']) ?></td>
                                        </tr>
                                        <tr>
                                            <td>WhatsApp Number</td>
                                            <td><?= esc($rental['whatsapp']) ?></td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <?= $rental['jenis_sewa'] === 'pribadi' ? 'NIK' : 'NPWP' ?>
                                            </td>
                                            <td>
                                                <?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nik_pribadi'] : $rental['npwp']) ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>KTP Address</td>
                                            <td>
                                                <?= esc($rental['provinsi_ktp']) ?> , <?= esc($rental['kabupaten_ktp']) ?><br>
                                                <?= esc($rental['kecamatan_ktp']) ?> , <?= esc($rental['desa_ktp']) ?>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td>Current Address</td>
                                            <td>
                                                <?= esc($rental['provinsi_current']) ?> , <?= esc($rental['kabupaten_current']) ?><br>
                                                <?= esc($rental['kecamatan_current']) ?>, <?= esc($rental['desa_current']) ?>
                                            </td>
                                        </tr>
                                        <tr>


                                            <td>
                                                Laptop
                                            </td>
                                            <td>
                                                <?= esc($safe_laptop_name) ?>
                                            </td>


                                        </tr>
                                        <tr>
                                            <td>Total Laptop</td>
                                            <td><?= esc($rental['total_laptop']) ?> unit</td>
                                        </tr>
                                        <tr>
                                            <td>Total Hari Rental</td>
                                            <?php
                                            $startDate = new Time($rental['invoice_date']);
                                            $endDate = new Time($rental['invoice_due_date']);
                                            $totalHari = $startDate->difference($endDate)->getDays();
                                            ?>
                                            <td><?= esc($totalHari) ?> hari</td>
                                        </tr>
                                        <tr>
                                            <td>Total Harga</td>
                                            <td>Rp <?= number_format($totalPrice, 0, ',', '.') ?></td>
                                        </tr>



                                        <tr>
                                            <td>Jaminan</td>
                                            <td><?= esc(implode(', ', $jaminanNames)) ?></td>

                                        </tr>
                                        <tr>
                                            <td>Jenis Sewa</td>
                                            <td style="text-transform: capitalize;"><?= esc($rental['jenis_sewa']) ?></td>

                                        </tr>
                                        <tr>
                                            <td>Status</td>
                                            <td style="text-transform: capitalize;"><?= esc($rental['status']) ?></td>
                                        </tr>
                                        <tr>
                                            <td>Notes</td>
                                            <td><?= esc($rental['notes']) ?></td>
                                        </tr>
                                        <!-- Add more fields as needed -->
                                    </tbody>
                                </table>
                            </div>
                            <br>
                            <div class="">
                                <a href="<?= site_url('erp/rentals/agreement/' . $rental['rental_id']) ?>" target="_blank">
                                    <button type="button" class="btn btn-shadow btn-secondary text-uppercase">
                                        Perjanjian Sewa
                                    </button>
                                </a>
                            </div>
                        </div>
                    </div>

                    <?php if (session('errors')): ?>
                        <div class="alert alert-danger">
                            <?php foreach (session('errors') as $error): ?>
                                <?= $error ?><br>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>

                    <?php if (session('error')): ?>
                        <div class="alert alert-danger">
                            <?= session('error') ?>
                        </div>
                    <?php endif ?>

                    <div class="tab-pane fade" id="pills-edit" role="tabpanel" aria-labelledby="pills-edit-tab">
                        <form action="<?= site_url('erp/rentals/update/' . $rental['rental_id']) ?>" name="update_rental" id="update_rental" method="post" autocomplete="off" accept-charset="utf-8">
                            <input type="hidden" name="csrf_token" value="<?= csrf_hash() ?>">
                            <input type="hidden" name="rental_id" value="<?= esc($rental['rental_id']) ?>">

                            <div class="card-body">
                                <div class="row">
                                    <!-- Invoice Information -->
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="order_number">Invoice Number<span class="text-danger">*</span></label>
                                            <input class="form-control" placeholder="Order Number" name="order_number" type="text" readonly value="<?= esc($rental['invoice_number']) ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="invoice_date">Invoice Date <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input class="form-control date" placeholder="Invoice Date" name="invoice_date" type="text" value="<?= esc($rental['invoice_date']) ?>" data-dtp="dtp_invoice_date">
                                                <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="invoice_due_date">Due Date <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input class="form-control date" placeholder="Due Date" name="invoice_due_date" type="text" value="<?= esc($rental['invoice_due_date']) ?>" data-dtp="dtp_due_date">
                                                <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="nama_input">
                                                <?= $rental['jenis_sewa'] === 'pribadi' ? 'Nama Pelanggan' : 'Nama Perusahaan' ?>
                                            </label>
                                            <input
                                                class="form-control"
                                                name="<?= $rental['jenis_sewa'] === 'pribadi' ? 'nama_pribadi' : 'nama_perusahaan' ?>"
                                                id="nama_input"
                                                type="text"
                                                value="<?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nama_pribadi'] : $rental['nama_perusahaan']) ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="identitas_input">
                                                <?= $rental['jenis_sewa'] === 'pribadi' ? 'NIK Pelanggan' : 'NPWP' ?>
                                            </label>
                                            <input
                                                class="form-control"
                                                name="<?= $rental['jenis_sewa'] === 'pribadi' ? 'nik_pribadi' : 'npwp' ?>"
                                                id="identitas_input"
                                                type="<?= $rental['jenis_sewa'] === 'pribadi' ? 'number' : 'text' ?>"
                                                value="<?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nik_pribadi'] : $rental['npwp']) ?>"
                                                <?= $rental['jenis_sewa'] === 'pribadi'
                                                    ? 'maxlength="16" inputmode="numeric" pattern="\\d*" oninput="this.value = this.value.replace(/\\D/g, \'\').slice(0, 16);" placeholder="Masukkan 16 digit NIK"'
                                                    : 'placeholder="Masukkan NPWP perusahaan"' ?>
                                                required>
                                        </div>
                                    </div>

                                    <!-- Add this after the Due Date field -->
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="extend_days">Extend Rental By (Days)</label>
                                            <input class="form-control" placeholder="Additional days" name="extend_days" type="number" min="0" id="extend_days">
                                        </div>
                                    </div>

                                    <script>
                                        document.addEventListener('DOMContentLoaded', function() {
                                            const extendDaysInput = document.getElementById('extend_days');
                                            const dueDateInput = document.querySelector('input[name="invoice_due_date"]');

                                            // When extend days changes, update the due date
                                            extendDaysInput.addEventListener('change', function() {
                                                if (this.value && parseInt(this.value) > 0) {
                                                    const originalDueDate = new Date('<?= esc($rental['invoice_due_date']) ?>');
                                                    const extendedDueDate = new Date(originalDueDate);
                                                    extendedDueDate.setDate(originalDueDate.getDate() + parseInt(this.value));

                                                    // Format the date as YYYY-MM-DD (or your preferred format)
                                                    const formattedDate = extendedDueDate.toISOString().split('T')[0];
                                                    dueDateInput.value = formattedDate;
                                                } else {
                                                    // Reset to original due date if extend days is 0 or empty
                                                    dueDateInput.value = '<?= esc($rental['invoice_due_date']) ?>';
                                                }
                                            });
                                        });
                                    </script>

                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label>Pilih Laptop <span class="text-danger">*</span></label>
                                            <select name="kode_laptop" class="form-control item-select" required>
                                                <?php
                                                $db = \Config\Database::connect();
                                                $edit_laptops = $db->table('mas_laptop')->orderBy('id', 'ASC')->get()->getResultArray();
                                                foreach ($edit_laptops as $laptop):
                                                ?>
                                                    <option
                                                        value="<?= esc($laptop['kode_laptop']) ?>"
                                                        data-product-id="<?= esc($laptop['id']) ?>"
                                                        <?= ($rental['laptop_id'] == $laptop['kode_laptop']) ? 'selected' : '' ?>>
                                                        <?= esc($laptop['nama_laptop']) ?>
                                                        (Processor: <?= esc($laptop['procesor'] ?? '-') ?> | Ram: <?= esc($laptop['ram'] ?? '-') ?> | Storage: <?= esc($laptop['hardisk'] ?? '-') ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>


                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Quantity <span class="text-danger">*</span></label>
                                            <input type="number" name="total_laptop" class="form-control" value="<?= esc($rental['total_laptop']) ?>" min="1" required>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Harga Per Hari / Unit (Rp) <span class="text-danger">*</span></label>
                                            <input type="number" name="harga_per_hari" class="form-control" value="<?= esc($unitPrice) ?>" min="0" required>
                                        </div>
                                    </div>

                                    <!-- Contact Information -->

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="whatsapp">WhatsApp Number <span class="text-danger">*</span></label>
                                            <input class="form-control" placeholder="WhatsApp Number" name="whatsapp" type="text" value="<?= esc($rental['whatsapp']) ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="status">Status <span class="text-danger">*</span></label>
                                            <select class="form-control" name="status">
                                                <option value="pending" <?= $rental['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="active" <?= $rental['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                                <option value="completed" <?= $rental['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                                                <option value="cancelled" <?= $rental['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                        </div>
                                    </div>


                                    <!-- KTP Address -->

                                    <!-- Alamat KTP -->
                                    <div class="col-12">
                                        <h5>Alamat KTP</h5>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Current Provinsi : <?= esc($rental['provinsi_ktp']) ?></label>
                                            <select name="province_ktp_id" id="province_ktp" class="form-control">
                                                <option value="">Pilih Provinsi</option>

                                            </select>
                                            <input type="hidden" name="province_ktp_name" id="province_ktp_name" value="<?= esc($rental['provinsi_ktp'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Current Kabupaten : <?= esc($rental['kabupaten_ktp']) ?></label>
                                            <select name="regency_ktp_id" id="regency_ktp" class="form-control">
                                                <option value="">Pilih Kabupaten</option>

                                            </select>
                                            <input type="hidden" name="regency_ktp_name" id="regency_ktp_name" value="<?= esc($rental['kabupaten_ktp'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Current Kecamatan : <?= esc($rental['kecamatan_ktp']) ?></label>
                                            <select name="district_ktp_id" id="district_ktp" class="form-control">
                                                <option value="">Pilih Kecamatan</option>

                                            </select>
                                            <input type="hidden" name="district_ktp_name" id="district_ktp_name" value="<?= esc($rental['kecamatan_ktp'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Current Desa : <?= esc($rental['desa_ktp']) ?></label>
                                            <select name="village_ktp_id" id="village_ktp" class="form-control">
                                                <option value="">Pilih Desa</option>

                                            </select>
                                            <input type="hidden" name="village_ktp_name" id="village_ktp_name" value="<?= esc($rental['desa_ktp'] ?? '') ?>">
                                        </div>
                                    </div>


                                    <!-- Alamat Domisili Saat Ini -->
                                    <div class="col-12">
                                        <h5>Alamat Domisili Saat Ini</h5>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Current Provinsi : <?= esc($rental['provinsi_current']) ?></label>
                                            <select name="province_current_id" id="province_current" class="form-control">
                                                <option value="">Pilih Provinsi</option>

                                            </select>
                                            <input type="hidden" name="province_current_name" id="province_current_name" value="<?= esc($rental['provinsi_current'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Current Kabupaten : <?= esc($rental['kabupaten_current']) ?></label>
                                            <select name="regency_current_id" id="regency_current" class="form-control">
                                                <option value="">Pilih Kabupaten</option>

                                            </select>
                                            <input type="hidden" name="regency_current_name" id="regency_current_name" value="<?= esc($rental['kabupaten_current'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Current Kecamatan : <?= esc($rental['kecamatan_current']) ?></label>
                                            <select name="district_current_id" id="district_current" class="form-control">
                                                <option value="">Pilih Kecamatan</option>

                                            </select>
                                            <input type="hidden" name="district_current_name" id="district_current_name" value="<?= esc($rental['kecamatan_current'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Current Desa : <?= esc($rental['desa_current']) ?></label>
                                            <select name="village_current_id" id="village_current" class="form-control">
                                                <option value="">Pilih Desa</option>
                                            </select>
                                            <input type="hidden" name="village_current_name" id="village_current_name" value="<?= esc($rental['desa_current'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Tipe Penyewa <span class="text-danger">*</span></label>
                                            <select id="tipe_penyewa" name="jenis_sewa" class="form-control" required>
                                                <option value="pribadi" <?= ($rental['jenis_sewa'] == 'pribadi') ? 'selected' : '' ?>>Pribadi</option>
                                                <option value="perusahaan" <?= ($rental['jenis_sewa'] == 'perusahaan') ? 'selected' : '' ?>>Perusahaan</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group jaminan-group" id="jaminan-pribadi-group" style="display: none;">
                                            <label>Jaminan (Pribadi)</label>
                                            <select name="jaminan_pribadi[]" class="form-control select2 jaminan-select" multiple>
                                                <?php foreach ($jaminan_pribadi as $j): ?>
                                                    <option value="<?= esc($j['constants_id']) ?>"
                                                        <?= in_array($j['constants_id'], $selectedJaminanIds ?? []) ? 'selected' : '' ?>>
                                                        <?= esc($j['category_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="form-group jaminan-group" id="jaminan-perusahaan-group" style="display: none;">
                                            <label>Jaminan (Perusahaan)</label>
                                            <select name="jaminan_perusahaan[]" class="form-control select2 jaminan-select" multiple>
                                                <?php foreach ($jaminan_perusahaan as $j): ?>
                                                    <option value="<?= esc($j['constants_id']) ?>"
                                                        <?= in_array($j['constants_id'], $selectedJaminanIds ?? []) ? 'selected' : '' ?>>
                                                        <?= esc($j['category_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>


                                    <script>
                                        $(document).ready(function() {
                                            const $tipePenyewa = $('#tipe_penyewa');
                                            const $jaminanPribadi = $('#jaminan-pribadi-group');
                                            const $jaminanPerusahaan = $('#jaminan-perusahaan-group');
                                            const $submitBtn = $('button[type="submit"]');

                                            // Initialize Select2
                                            $('.jaminan-select').select2({
                                                placeholder: "Pilih jaminan"
                                            });

                                            function toggleJaminanGroups() {
                                                const tipe = $tipePenyewa.val();
                                                if (tipe === 'pribadi') {
                                                    $jaminanPribadi.show();
                                                    $jaminanPerusahaan.hide();
                                                } else {
                                                    $jaminanPribadi.hide();
                                                    $jaminanPerusahaan.show();
                                                }
                                                validateJaminan();
                                            }

                                            function validateJaminan() {
                                                const tipe = $tipePenyewa.val();
                                                const minRequired = tipe === 'pribadi' ? 3 : 1;
                                                const $activeSelect = tipe === 'pribadi' ?
                                                    $jaminanPribadi.find('select') :
                                                    $jaminanPerusahaan.find('select');

                                                const selectedCount = $activeSelect.val()?.length || 0;
                                                const isValid = selectedCount >= minRequired;

                                                $('.jaminan-group').removeClass('has-error has-success').find('.help-block').remove();

                                                const group = tipe === 'pribadi' ? $jaminanPribadi : $jaminanPerusahaan;
                                                if (!isValid) {
                                                    group.addClass('has-error');
                                                    group.append(`<span class="help-block text-danger">Pilih minimal ${minRequired} jaminan</span>`);
                                                } else {
                                                    group.addClass('has-success');
                                                }

                                                $submitBtn.prop('disabled', !isValid);
                                                return isValid;
                                            }

                                            // Event handlers
                                            $tipePenyewa.on('change', toggleJaminanGroups);
                                            $('.jaminan-select').on('change', validateJaminan);

                                            $('form').on('submit', function(e) {
                                                if (!validateJaminan()) {
                                                    e.preventDefault();
                                                    alert('Silakan lengkapi jaminan sesuai tipe penyewa.');
                                                }
                                            });

                                            // Initial setup
                                            toggleJaminanGroups();
                                        });
                                    </script>


                                    <!-- Notes -->
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="notes">Notes</label>
                                            <textarea class="form-control" placeholder="Notes" name="notes" cols="30" rows="3"><?= esc($rental['notes']) ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer text-right">
                                <button type="submit" class="btn btn-primary ladda-button" data-style="expand-right">
                                    <span class="ladda-label">Update Rental</span>
                                    <span class="ladda-spinner"></span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="pills-extend" role="tabpanel" aria-labelledby="pills-extend-tab">
                        <?= form_open_multipart('erp/rentals/extend', [
                            'id' => 'update_rental', // sama seperti id sebelumnya
                            'name' => 'update_rental', // bisa ditambahkan jika perlu
                            'autocomplete' => 'off',
                            'accept-charset' => 'utf-8',
                            'class' => 'form'
                        ]) ?>



                        <div class="card-body">
                            <div class="row">
                                <!-- Invoice Information -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="order_number">Invoice Number<span class="text-danger">*</span></label>
                                        <input class="form-control" placeholder="Order Number" name="order_number" type="text" readonly value="<?= esc($rental['invoice_number']) ?>">
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="invoice_date">Invoice Date <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input class="form-control date" placeholder="Invoice Date" name="invoice_date" type="text" value="<?= esc($rental['invoice_date']) ?>" data-dtp="dtp_invoice_date">
                                            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="invoice_due_date">Due Date <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input class="form-control date" placeholder="Due Date" name="invoice_due_date" type="text" value="<?= esc($rental['invoice_due_date']) ?>" data-dtp="dtp_due_date">
                                            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="nama_input">
                                            <?= $rental['jenis_sewa'] === 'pribadi' ? 'Nama Pelanggan' : 'Nama Perusahaan' ?>
                                        </label>
                                        <input
                                            class="form-control"
                                            name="<?= $rental['jenis_sewa'] === 'pribadi' ? 'nama_pribadi' : 'nama_perusahaan' ?>"
                                            id="nama_input"
                                            type="text"
                                            value="<?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nama_pribadi'] : $rental['nama_perusahaan']) ?>">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="identitas_input">
                                            <?= $rental['jenis_sewa'] === 'pribadi' ? 'NIK Pelanggan' : 'NPWP' ?>
                                        </label>
                                        <input
                                            class="form-control"
                                            name="<?= $rental['jenis_sewa'] === 'pribadi' ? 'nik_pribadi' : 'npwp' ?>"
                                            id="identitas_input"
                                            type="<?= $rental['jenis_sewa'] === 'pribadi' ? 'number' : 'text' ?>"
                                            value="<?= esc($rental['jenis_sewa'] === 'pribadi' ? $rental['nik_pribadi'] : $rental['npwp']) ?>"
                                            <?= $rental['jenis_sewa'] === 'pribadi'
                                                ? 'maxlength="16" inputmode="numeric" pattern="\\d*" oninput="this.value = this.value.replace(/\\D/g, \'\').slice(0, 16);" placeholder="Masukkan 16 digit NIK"'
                                                : 'placeholder="Masukkan NPWP perusahaan"' ?>
                                            required>
                                    </div>
                                </div>



                                <!-- Add this after the Due Date field -->
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="extend_days">Extend Rental By (Days)</label>
                                        <input class="form-control" placeholder="Additional days" name="extend_days" type="number" min="0" id="extend_days">
                                    </div>
                                </div>

                                <script>
                                    document.addEventListener('DOMContentLoaded', function() {
                                        const extendDaysInput = document.getElementById('extend_days');
                                        const dueDateInput = document.querySelector('input[name="invoice_due_date"]');

                                        // When extend days changes, update the due date
                                        extendDaysInput.addEventListener('change', function() {
                                            if (this.value && parseInt(this.value) > 0) {
                                                const originalDueDate = new Date('<?= esc($rental['invoice_due_date']) ?>');
                                                const extendedDueDate = new Date(originalDueDate);
                                                extendedDueDate.setDate(originalDueDate.getDate() + parseInt(this.value));

                                                // Format the date as YYYY-MM-DD (or your preferred format)
                                                const formattedDate = extendedDueDate.toISOString().split('T')[0];
                                                dueDateInput.value = formattedDate;
                                            } else {
                                                // Reset to original due date if extend days is 0 or empty
                                                dueDateInput.value = '<?= esc($rental['invoice_due_date']) ?>';
                                            }
                                        });
                                    });
                                </script>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="total_laptop">Total Laptop<span class="text-danger">*</span></label>
                                        <input class="form-control" name="total_laptop" type="number" min="1" value="<?= esc($rental['total_laptop']) ?>">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="kode_laptop">Model Laptop <span class="text-danger">*</span></label>
                                        <select name="kode_laptop" class="form-control item-select" required>
                                            <?php foreach ($laptops as $laptop): ?>
                                                <option
                                                    value="<?= esc($laptop['product_sku']) ?>"
                                                    data-product-id="<?= esc($laptop['product_id']) ?>"
                                                    data-price="<?= esc($laptop['retail_price']) ?>"
                                                    <?= ($rental['laptop_id'] == $laptop['product_sku']) ? 'selected' : '' ?>>
                                                    <?= esc($laptop['product_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                    </div>
                                </div>

                                <!-- Contact Information -->

                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="whatsapp">WhatsApp Number <span class="text-danger">*</span></label>
                                        <input class="form-control" placeholder="WhatsApp Number" name="whatsapp" type="text" value="<?= esc($rental['whatsapp']) ?>">
                                    </div>
                                </div>

                                <!-- KTP Address -->

                                <!-- Alamat KTP -->
                                <div class="col-12">
                                    <h5>Alamat KTP</h5>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Current Provinsi : <?= esc($rental['provinsi_ktp']) ?></label>
                                        <input class="form-control" type="text" name="province_ktp_name" id="province_ktp_name" value="<?= esc($rental['provinsi_ktp'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Current Kabupaten : <?= esc($rental['kabupaten_ktp']) ?></label>
                                        <input class="form-control" type="text" name="regency_ktp_name" id="regency_ktp_name" value="<?= esc($rental['kabupaten_ktp'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Current Kecamatan : <?= esc($rental['kecamatan_ktp']) ?></label>
                                        <input class="form-control" type="text" name="district_ktp_name" id="district_ktp_name" value="<?= esc($rental['kecamatan_ktp'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Current Desa : <?= esc($rental['desa_ktp']) ?></label>
                                        <input class="form-control" type="text" name="village_ktp_name" id="village_ktp_name" value="<?= esc($rental['desa_ktp'] ?? '') ?>">
                                    </div>
                                </div>


                                <!-- Alamat Domisili Saat Ini -->
                                <div class="col-12">
                                    <h5>Alamat Domisili Saat Ini</h5>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Current Provinsi : <?= esc($rental['provinsi_current']) ?></label>
                                        <input class="form-control" type="text" name="province_current_name" id="province_current_name" value="<?= esc($rental['provinsi_current'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Current Kabupaten : <?= esc($rental['kabupaten_current']) ?></label>
                                        <input class="form-control" type="text" name="regency_current_name" id="regency_current_name" value="<?= esc($rental['kabupaten_current'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Current Kecamatan : <?= esc($rental['kecamatan_current']) ?></label>
                                        <input class="form-control" type="text" name="district_current_name" id="district_current_name" value="<?= esc($rental['kecamatan_current'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Current Desa : <?= esc($rental['desa_current']) ?></label>
                                        <input class="form-control" type="text" name="village_current_name" id="village_current_name" value="<?= esc($rental['desa_current'] ?? '') ?>">
                                    </div>
                                </div>


                                <script>
                                    document.addEventListener('DOMContentLoaded', function() {
                                        function loadWilayah(provinceId, regencyId, districtId, villageId, preset = {}) {
                                            const provinceEl = document.getElementById(provinceId);
                                            const regencyEl = document.getElementById(regencyId);
                                            const districtEl = document.getElementById(districtId);
                                            const villageEl = document.getElementById(villageId);

                                            const setText = (el, nameId) => {
                                                const nameInput = document.getElementById(nameId);
                                                if (nameInput && el.selectedIndex >= 0) {
                                                    nameInput.value = el.options[el.selectedIndex].text;
                                                }
                                            };

                                            // Load Provinsi
                                            fetch('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json')
                                                .then(res => res.json())
                                                .then(provinces => {
                                                    // Clear and populate province options
                                                    provinceEl.innerHTML = '<option value="">Pilih Provinsi</option>';
                                                    provinces.forEach(province => {
                                                        provinceEl.innerHTML += `<option value="${province.id}">${province.name}</option>`;
                                                    });

                                                    // Set the selected province AFTER options are loaded
                                                    if (preset.province) {
                                                        provinceEl.value = preset.province;
                                                        setText(provinceEl, provinceId + '_name');

                                                        // Now load child regions
                                                        loadChildRegions();
                                                    }
                                                });

                                            function loadChildRegions() {
                                                if (preset.regency) {
                                                    fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/regencies/${preset.province}.json`)
                                                        .then(res => res.json())
                                                        .then(regencies => {
                                                            regencyEl.innerHTML = '<option value="">Pilih Kabupaten</option>';
                                                            regencies.forEach(regency => {
                                                                const selected = preset.regency == regency.id ? 'selected' : '';
                                                                regencyEl.innerHTML += `<option value="${regency.id}" ${selected}>${regency.name}</option>`;
                                                            });
                                                            setText(regencyEl, regencyId + '_name');

                                                            if (preset.district) {
                                                                fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/districts/${preset.regency}.json`)
                                                                    .then(res => res.json())
                                                                    .then(districts => {
                                                                        districtEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
                                                                        districts.forEach(district => {
                                                                            const selected = preset.district == district.id ? 'selected' : '';
                                                                            districtEl.innerHTML += `<option value="${district.id}" ${selected}>${district.name}</option>`;
                                                                        });
                                                                        setText(districtEl, districtId + '_name');

                                                                        if (preset.village) {
                                                                            fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/villages/${preset.district}.json`)
                                                                                .then(res => res.json())
                                                                                .then(villages => {
                                                                                    villageEl.innerHTML = '<option value="">Pilih Desa</option>';
                                                                                    villages.forEach(village => {
                                                                                        const selected = preset.village == village.id ? 'selected' : '';
                                                                                        villageEl.innerHTML += `<option value="${village.id}" ${selected}>${village.name}</option>`;
                                                                                    });
                                                                                    setText(villageEl, villageId + '_name');
                                                                                });
                                                                        }
                                                                    });
                                                            }
                                                        });
                                                }
                                            }

                                            // Rest of your event listeners remain the same...
                                            provinceEl.addEventListener('change', function() {
                                                setText(this, provinceId + '_name');
                                                regencyEl.innerHTML = '<option value="">Pilih Kabupaten</option>';
                                                districtEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
                                                villageEl.innerHTML = '<option value="">Pilih Desa</option>';

                                                if (this.value) {
                                                    fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/regencies/${this.value}.json`)
                                                        .then(res => res.json())
                                                        .then(data => {
                                                            data.forEach(item => {
                                                                regencyEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                                                            });
                                                        });
                                                }
                                            });

                                            regencyEl.addEventListener('change', function() {
                                                setText(this, regencyId + '_name');
                                                districtEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
                                                villageEl.innerHTML = '<option value="">Pilih Desa</option>';

                                                if (this.value) {
                                                    fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/districts/${this.value}.json`)
                                                        .then(res => res.json())
                                                        .then(data => {
                                                            data.forEach(item => {
                                                                districtEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                                                            });
                                                        });
                                                }
                                            });

                                            districtEl.addEventListener('change', function() {
                                                setText(this, districtId + '_name');
                                                villageEl.innerHTML = '<option value="">Pilih Desa</option>';

                                                if (this.value) {
                                                    fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/villages/${this.value}.json`)
                                                        .then(res => res.json())
                                                        .then(data => {
                                                            data.forEach(item => {
                                                                villageEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
                                                            });
                                                        });
                                                }
                                            });

                                            villageEl.addEventListener('change', function() {
                                                setText(this, villageId + '_name');
                                            });
                                        }

                                        // Initialize with your preset data
                                        loadWilayah('province_ktp', 'regency_ktp', 'district_ktp', 'village_ktp', {
                                            province: '<?= $region_data["ktp"]["province_id"] ?? "" ?>',
                                            regency: '<?= $region_data["ktp"]["regency_id"] ?? "" ?>',
                                            district: '<?= $region_data["ktp"]["district_id"] ?? "" ?>',
                                            village: '<?= $region_data["ktp"]["village_id"] ?? "" ?>',
                                        });

                                        loadWilayah('province_current', 'regency_current', 'district_current', 'village_current', {
                                            province: '<?= $region_data["current"]["province_id"] ?? "" ?>',
                                            regency: '<?= $region_data["current"]["regency_id"] ?? "" ?>',
                                            district: '<?= $region_data["current"]["district_id"] ?? "" ?>',
                                            village: '<?= $region_data["current"]["village_id"] ?? "" ?>',
                                        });


                                    });
                                </script>


                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tipe Penyewa <span class="text-danger">*</span></label>
                                        <select id="tipe_penyewa" name="jenis_sewa" class="form-control" required>
                                            <option value="pribadi" <?= ($rental['jenis_sewa'] == 'pribadi') ? 'selected' : '' ?>>Pribadi</option>
                                            <option value="perusahaan" <?= ($rental['jenis_sewa'] == 'perusahaan') ? 'selected' : '' ?>>Perusahaan</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Jaminan</label>
                                        <select name="jaminan_pribadi[]" class="form-control select2" multiple>
                                            <?php
                                            // Ambil opsi berdasarkan tipe penyewa
                                            $options = ($tipe_penyewa == 'pribadi') ? $jaminan_pribadi : $jaminan_perusahaan;

                                            foreach ($options as $j):
                                                $selected = in_array($j['constants_id'], $selectedJaminanIds) ? 'selected' : '';
                                            ?>
                                                <option value="<?= esc($j['constants_id']) ?>" <?= $selected ?>>
                                                    <?= esc($j['category_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                    </div>
                                </div>

                                <script>
                                    $(document).ready(function() {
                                        // 1. Define your options first
                                        const jaminanOptions = {
                                            pribadi: [
                                                <?php foreach ($jaminan_pribadi as $j): ?> {
                                                        id: '<?= $j['constants_id'] ?>',
                                                        text: '<?= $j['category_name'] ?>'
                                                    },
                                                <?php endforeach; ?>
                                            ],
                                            perusahaan: [
                                                <?php foreach ($jaminan_perusahaan as $j): ?> {
                                                        id: '<?= $j['constants_id'] ?>',
                                                        text: '<?= $j['category_name'] ?>'
                                                    },
                                                <?php endforeach; ?>
                                            ]
                                        };

                                        // 2. Get selected IDs
                                        const selectedJaminanIds = <?= json_encode($selectedJaminanIds ?? []) ?>;
                                        const $jaminanSelect = $('select[name="jaminan_pribadi[]"]');
                                        const $tenantType = $('#tipe_penyewa');

                                        // 3. Initialize Select2 just once
                                        function initializeSelect2() {
                                            const tenantType = $tenantType.val();
                                            const options = tenantType === 'pribadi' ? jaminanOptions.pribadi : jaminanOptions.perusahaan;
                                            const minSelection = tenantType === 'pribadi' ? 3 : 1;

                                            // Clear and initialize with current options
                                            $jaminanSelect.empty().select2({
                                                placeholder: `Pilih jaminan ${tenantType}`,
                                                data: options,
                                                minimumSelectionLength: minSelection
                                            });

                                            // Set selected values if they exist in current options
                                            const validSelections = selectedJaminanIds.filter(id =>
                                                options.some(opt => opt.id == id)
                                            );
                                            $jaminanSelect.val(validSelections).trigger('change');
                                        }

                                        // 4. Validation function
                                        function validateSelection() {
                                            const tenantType = $tenantType.val();
                                            const requiredMin = tenantType === 'pribadi' ? 3 : 1;
                                            const selectedCount = $jaminanSelect.val()?.length || 0;
                                            const isValid = selectedCount >= requiredMin;
                                            const formGroup = $jaminanSelect.closest('.form-group');

                                            formGroup.toggleClass('has-error', !isValid);
                                            formGroup.find('.help-block').remove();

                                            if (!isValid) {
                                                const remaining = requiredMin - selectedCount;
                                                formGroup.append(
                                                    `<span class="help-block text-danger">Pilih ${remaining} jaminan lagi</span>`
                                                );
                                            }

                                            $('button[type="submit"]').prop('disabled', !isValid);
                                            return isValid;
                                        }

                                        // 5. Event handlers
                                        $tenantType.on('change', function() {
                                            initializeSelect2();
                                            validateSelection();
                                        });

                                        $jaminanSelect.on('change', validateSelection);

                                        $('form').on('submit', function(e) {
                                            if (!validateSelection()) {
                                                e.preventDefault();
                                                alert($tenantType.val() === 'pribadi' ?
                                                    'Anda harus memilih minimal 3 jaminan pribadi' :
                                                    'Anda harus memilih minimal 1 jaminan perusahaan');
                                            }
                                        });

                                        // 6. Initial setup
                                        initializeSelect2();
                                        validateSelection();
                                    });
                                </script>

                                <!-- Notes -->
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="notes">Notes</label>
                                        <textarea class="form-control" placeholder="Notes" name="notes" cols="30" rows="3"><?= esc($rental['notes']) ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer text-right">
                            <button type="submit" class="btn btn-primary ladda-button" data-style="expand-right">
                                <span class="ladda-label">Update Rental</span>
                                <span class="ladda-spinner"></span>
                            </button>
                        </div>
                        </form>
                    </div>


                    <div class="tab-pane fade" id="pills-discussion" role="tabpanel" aria-labelledby="pills-discussion-tab">
                        <div class="card-body task-comment">
                            <ul class="media-list p-0">
                            </ul>
                            <form action="https://istanakomputer.com/HRIS/erp/tasks/add_discussion" name="add_discussion" id="add_discussion" autocomplete="off" method="post" accept-charset="utf-8">
                                <input type="hidden" name="csrf_token" value="64ae142b91487a756f8dd7b291711640">
                                <input type="hidden" name="token" value="G5GVfJt-UiAVDgGfWiYufzFRwqaMVWiBnAX5a0UWzyM">
                                <div class="input-group mb-3">
                                    <table cellspacing="0" cellpadding="0" class="k-widget k-editor k-editor-widget k-resizable" role="presentation" data-role="resizable">
                                        <tbody>
                                            <tr role="presentation">
                                                <td class="k-editor-toolbar-wrap" role="presentation">
                                                    <ul class="k-toolbar k-editor-toolbar k-toolbar-resizable" role="toolbar" data-role="editortoolbar">
                                                        <li class="k-tool-group" role="presentation"><span class="k-editor-dropdown k-group-start k-group-end"><span title="Format" class="k-widget k-dropdown k-editor-widget" unselectable="on" role="listbox" aria-haspopup="listbox" aria-expanded="false" tabindex="0" aria-owns="f9d77b89-830b-4ea8-9991-ead6c9aeca9a_listbox" aria-controls="f9d77b89-830b-4ea8-9991-ead6c9aeca9a_listbox" aria-label="Format" aria-live="polite" aria-disabled="false" aria-readonly="false" aria-busy="false" style="width: 112px;" aria-activedescendant="d4e4c32f-77b7-46f6-abb4-f680473547a0"><span unselectable="on" class="k-dropdown-wrap k-state-default"><span id="d4e4c32f-77b7-46f6-abb4-f680473547a0" unselectable="on" role="option" aria-selected="true" class="k-input">Format</span><span unselectable="on" class="k-select" aria-label="select"><span class="k-icon k-i-arrow-60-down" unselectable="on"></span></span></span><select title="Format" aria-label="Format" class="k-formatting k-decorated" data-role="selectbox" unselectable="on" style="width: 112px; display: none;">
                                                                        <option value="p">Paragraph</option>
                                                                        <option value="blockquote">Quotation</option>
                                                                        <option value="h1">Heading 1</option>
                                                                        <option value="h2">Heading 2</option>
                                                                        <option value="h3">Heading 3</option>
                                                                        <option value="h4">Heading 4</option>
                                                                        <option value="h5">Heading 5</option>
                                                                        <option value="h6">Heading 6</option>
                                                                    </select></span></span></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start" title="Bold" aria-label="Bold" unselectable="on" aria-pressed="false"><span class="k-icon k-i-bold"></span><span class="k-tool-text k-button-text">Bold</span></button><button tabindex="0" role="button" class="k-button k-tool" title="Italic" aria-label="Italic" unselectable="on" aria-pressed="false"><span class="k-icon k-i-italic"></span><span class="k-tool-text k-button-text">Italic</span></button><button tabindex="0" role="button" class="k-button k-tool k-group-end" title="Underline" aria-label="Underline" unselectable="on" aria-pressed="false"><span class="k-icon k-i-underline"></span><span class="k-tool-text k-button-text">Underline</span></button></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start" title="Align text left" aria-label="Align text left" unselectable="on" aria-pressed="false"><span class="k-icon k-i-align-left"></span><span class="k-tool-text k-button-text">Justify Left</span></button><button tabindex="0" role="button" class="k-button k-tool" title="Center text" aria-label="Center text" unselectable="on" aria-pressed="false"><span class="k-icon k-i-align-center"></span><span class="k-tool-text k-button-text">Justify Center</span></button><button tabindex="0" role="button" class="k-button k-tool k-group-end" title="Align text right" aria-label="Align text right" unselectable="on" aria-pressed="false"><span class="k-icon k-i-align-right"></span><span class="k-tool-text k-button-text">Justify Right</span></button></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start" title="Copy format" aria-label="Copy format" unselectable="on"><span class="k-icon k-i-copy-format"></span><span class="k-tool-text k-button-text">Copy format</span></button><button tabindex="0" role="button" class="k-button k-tool k-group-end" title="Apply format" aria-label="Apply format" unselectable="on"><span class="k-icon k-i-apply-format"></span><span class="k-tool-text k-button-text">Apply format</span></button></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start" title="Insert unordered list" aria-label="Insert unordered list" unselectable="on" aria-pressed="false"><span class="k-icon k-i-list-unordered"></span><span class="k-tool-text k-button-text">Insert unordered list</span></button><button tabindex="0" role="button" class="k-button k-tool" title="Insert ordered list" aria-label="Insert ordered list" unselectable="on" aria-pressed="false"><span class="k-icon k-i-list-ordered"></span><span class="k-tool-text k-button-text">Insert ordered list</span></button><button tabindex="0" role="button" class="k-button k-tool" title="Indent" aria-label="Indent" unselectable="on"><span class="k-icon k-i-indent-increase"></span><span class="k-tool-text k-button-text">Indent</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-end" title="Outdent" aria-label="Outdent" unselectable="on"><span class="k-icon k-i-indent-decrease"></span><span class="k-tool-text k-button-text">Outdent</span></button></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start" title="Insert hyperlink" aria-label="Insert hyperlink" unselectable="on"><span class="k-icon k-i-link-horizontal"></span><span class="k-tool-text k-button-text">Create Link</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Remove hyperlink" aria-label="Remove hyperlink" unselectable="on"><span class="k-icon k-i-unlink-horizontal"></span><span class="k-tool-text k-button-text">Remove Link</span></button><button tabindex="0" role="button" class="k-button k-tool k-group-end" title="Insert image" aria-label="Insert image" unselectable="on"><span class="k-icon k-i-image"></span><span class="k-tool-text k-button-text">Insert Image</span></button></li>
                                                        <li class="k-tool-group k-button-group k-hidden k-state-disabled" role="presentation" style=""><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-start k-group-end" title="Table Wizard" aria-label="Table Wizard" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-properties"></span><span class="k-tool-text k-button-text">Table Wizard</span></button></li>
                                                        <li class="k-tool-group k-button-group" role="presentation"><button tabindex="0" role="button" class="k-button k-tool k-group-start k-group-end" data-popup="" title="Create a table" aria-label="Create a table" unselectable="on"><span class="k-icon k-i-table-insert"></span><span class="k-tool-text k-button-text">Create table</span></button></li>
                                                        <li class="k-tool-group k-button-group k-hidden k-state-disabled" role="presentation" style=""><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-start" title="Add column on the left" aria-label="Add column on the left" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-column-insert-left"></span><span class="k-tool-text k-button-text">Add column on the left</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Add column on the right" aria-label="Add column on the right" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-column-insert-right"></span><span class="k-tool-text k-button-text">Add column on the right</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Add row above" aria-label="Add row above" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-row-insert-above"></span><span class="k-tool-text k-button-text">Add row above</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Add row below" aria-label="Add row below" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-row-insert-below"></span><span class="k-tool-text k-button-text">Add row below</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Delete row" aria-label="Delete row" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-row-delete"></span><span class="k-tool-text k-button-text">Delete row</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-end" title="Delete column" aria-label="Delete column" unselectable="on" disabled="disabled"><span class="k-icon k-i-table-column-delete"></span><span class="k-tool-text k-button-text">Delete column</span></button></li>
                                                        <li class="k-tool-group k-button-group k-hidden k-state-disabled" role="presentation" style=""><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-start" title="Merge cells horizontally" aria-label="Merge cells horizontally" unselectable="on" disabled="disabled"><span class="k-icon k-i-cells-merge-horizontally"></span><span class="k-tool-text k-button-text">Merge Cell Right</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Merge cells vertically" aria-label="Merge cells vertically" unselectable="on" disabled="disabled"><span class="k-icon k-i-cells-merge-vertically"></span><span class="k-tool-text k-button-text">Merge Cell Down</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Split cells horizontally" aria-label="Split cells horizontally" unselectable="on" disabled="disabled"><span class="k-icon k-i-cell-split-horizontally"></span><span class="k-tool-text k-button-text">Split Cell</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-end" title="Split cells vertically" aria-label="Split cells vertically" unselectable="on" disabled="disabled"><span class="k-icon k-i-cell-split-vertically"></span><span class="k-tool-text k-button-text">Split Cell</span></button></li>
                                                        <li class="k-tool-group k-button-group k-hidden k-state-disabled" role="presentation" style=""><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-start" title="Table Align Left" aria-label="Table Align Left" unselectable="on" disabled="disabled" aria-pressed="false"><span class="k-icon k-i-table-position-left"></span><span class="k-tool-text k-button-text">Table Align Left</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled" title="Table Align Center" aria-label="Table Align Center" unselectable="on" disabled="disabled" aria-pressed="false"><span class="k-icon k-i-table-position-center"></span><span class="k-tool-text k-button-text">Table Align Center</span></button><button tabindex="0" role="button" class="k-button k-tool k-state-disabled k-group-end" title="Table Align Right" aria-label="Table Align Right" unselectable="on" disabled="disabled" aria-pressed="false"><span class="k-icon k-i-table-position-right"></span><span class="k-tool-text k-button-text">Table Align Left</span></button></li>
                                                        <li class="k-overflow-tools" style="visibility: hidden;"><button tabindex="0" role="button" class="k-button k-tool k-overflow-anchor" data-popup="" title="More tools" aria-label="More tools" aria-haspopup="true" aria-expanded="false"><span class="k-icon k-i-more-vertical"></span></button></li>
                                                    </ul>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="k-editable-area"><iframe title="Editable area. Press F10 for toolbar." frameborder="0" class="k-content" tabindex="0" src=""></iframe><textarea class="form-control editor k-content k-raw-content" name="description" data-role="editor" autocomplete="off" style="display: none;">Enter a discussion message...</textarea>
                                                    <div class="k-resize-handle" data-role="draggable"><span class="k-icon k-i-arrow-45-down-right"></span></div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="card-footer text-right">
                                    <button type="submit" class="btn btn-primary ladda-button" data-style="expand-right"><span class="ladda-label">
                                            Add </span><span class="ladda-spinner"></span></button>
                                </div>
                                <div style="display:none"><label>Bot Will Fill This Field</label><input type="text" name="ciapp_check" value=""></div>
                                <?= form_close() ?>

                        </div>
                    </div>
                    <div class="tab-pane fade" id="pills-notes" role="tabpanel" aria-labelledby="pills-notes-tab">
                        <div class="card-body task-comment">
                            <ul class="media-list p-0">
                            </ul>
                            <form action="https://istanakomputer.com/HRIS/erp/tasks/add_note" name="add_note" id="add_note" autocomplete="off" method="post" accept-charset="utf-8">
                                <input type="hidden" name="csrf_token" value="64ae142b91487a756f8dd7b291711640">
                                <input type="hidden" name="token" value="G5GVfJt-UiAVDgGfWiYufzFRwqaMVWiBnAX5a0UWzyM">
                                <div class="input-group mb-3">
                                    <input type="text" name="description" class="form-control" placeholder="Post a Note...">
                                    <div class="input-group-append">
                                        <button class="btn waves-effect waves-light btn-primary btn-icon ladda-button" type="submit" data-style="expand-right"><span class="ladda-label"><i class="fa fa-plus"></i></span><span class="ladda-spinner"></span></button>
                                    </div>
                                </div>
                                <div style="display:none"><label>Bot Will Fill This Field</label><input type="text" name="ciapp_check" value=""></div>
                            </form>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="pills-files" role="tabpanel" aria-labelledby="pills-files-tab">
                        <div class="card-body">
                            <div class="list-group list-group-flush list-pills border-bottom">
                            </div>
                            <form action="https://istanakomputer.com/HRIS/erp/tasks/add_attachment" name="add_attachment" id="add_attachment" autocomplete="off" method="post" accept-charset="utf-8">
                                <input type="hidden" name="csrf_token" value="64ae142b91487a756f8dd7b291711640">
                                <input type="hidden" name="token" value="G5GVfJt-UiAVDgGfWiYufzFRwqaMVWiBnAX5a0UWzyM">
                                <div class="bg-white">
                                    <div class="row mt-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="task_name">Title <span class="text-danger">*</span></label>
                                                <input class="form-control" placeholder="Title" name="file_name" type="text" value="">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <fieldset class="form-group">
                                                    <label for="logo">Attachment <span class="text-danger">*</span></label>
                                                    <input type="file" class="form-control-file" id="attachment_file" name="attachment_file">
                                                    <small>
                                                        Upload files only: gif,png,jpg,jpeg </small>
                                                </fieldset>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-footer text-right">
                            <button type="submit" class="btn btn-primary ladda-button" data-style="expand-right"><span class="ladda-label">
                                    Add File </span><span class="ladda-spinner"></span></button>
                        </div>
                        <div style="display:none"><label>Bot Will Fill This Field</label><input type="text" name="ciapp_check" value=""></div>
                    </div>
                </div>
            </div>
        </div>
    </div>