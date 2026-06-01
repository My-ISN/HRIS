<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Laptop</h3>
        <div class="card-tools">
            <a href="laptop/create" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Baru
            </a>
        </div>
    </div>
    <div class="card-body">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Laptop</th>
                    <th>Spesifikasi</th>
                    <th>Kondisi</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($laptops as $laptop): ?>
                <tr>
                    <td><?= $laptop['kode_laptop'] ?></td>
                    <td><?= $laptop['nama_laptop'] ?></td>
                    <td>
                        RAM: <?= $laptop['ram'] ?><br>
                        HDD: <?= $laptop['hardisk'] ?><br>
                        Processor: <?= $laptop['procesor'] ?>
                    </td>
                    <td><?= $laptop['kondisi'] ?></td>
                    <td>
                        <?php $stok = (int)($laptop['stok'] ?? 0); ?>
                        <span class="badge badge-<?= $stok > 0 ? 'success' : 'danger' ?>" style="font-size:13px;">
                            <?= $stok ?>
                        </span>
                        <?php if ($stok == 0): ?>
                            <small class="text-danger d-block">Tidak tampil di form</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="laptops/view/<?= $laptop['id'] ?>" class="btn btn-info btn-sm">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="laptops/edit/<?= $laptop['id'] ?>" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="laptop/delete/<?= $laptop['id'] ?>" class="btn btn-danger btn-sm" 
                           onclick="return confirm('Yakin ingin menghapus?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>