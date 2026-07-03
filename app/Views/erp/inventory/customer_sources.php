<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$xin_system = $SystemModel->where('setting_id', 1)->first();
?>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <strong>Berhasil!</strong> <?= session()->getFlashdata('success') ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong>Gagal!</strong> <?= session()->getFlashdata('error') ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Form Tambah -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Tambah Sumber Informasi</h5>
            </div>
            <div class="card-body">
                <form action="<?= site_url('erp/inventory/add_customer_source') ?>" method="POST" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="category_name" class="form-label">Nama Sumber <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="category_name" name="category_name" placeholder="Contoh: TikTok, Google, Teman" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block mt-3">
                        <i class="feather icon-plus"></i> Simpan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5>Daftar Sumber Informasi</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama Sumber</th>
                                <th>Tanggal Dibuat</th>
                                <th class="text-center" style="width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($sources)): ?>
                                <?php $no = 1; foreach ($sources as $source): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><strong><?= esc($source['category_name']) ?></strong></td>
                                        <td><?= esc($source['created_at']) ?></td>
                                        <td class="text-center">
                                            <a href="<?= site_url('erp/inventory/delete_customer_source/' . $source['constants_id']) ?>" 
                                               class="btn btn-danger btn-sm" 
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus sumber informasi ini?')">
                                                <i class="feather icon-trash-2"></i> Hapus
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Belum ada data sumber informasi.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
