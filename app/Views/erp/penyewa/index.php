<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Penyewa</h3>
        <div class="card-tools">
            <a href="penyewa/create" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Baru
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="basicTable" class="table table-bordered dt-bootstrap4">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Nama Instansi</th>
                        <th>Alamat Instansi</th>
                        <th>Kode Laptop</th>
                        <th>Kode Kelengkapan</th>
                        <th>Keperluan</th>
                        <th>Lama sewa</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($penyewa as $penyewa_item): ?>
                        <tr>
                            <td>
                                <?php
                                $users_model = new App\Models\UsersModel();
                                $penyewa_info = $users_model->where('user_id', $penyewa_item['id_customer'])->first();

                                if ($penyewa_info == null) {
                                    echo "??";
                                } else {
                                    echo $penyewa_info["first_name"] . " " . ($penyewa_info["last_name"] ?? "");
                                }
                                ?>
                            </td>
                            <td><?= $penyewa_item["nama_instansi"] ?></td>
                            <td><?= (strlen($penyewa_item["alamat_instansi"]) > 50) ? substr($penyewa_item["alamat_instansi"], 0, 47) . "..." : $penyewa_item["alamat_instansi"] ?></td>
                            <td><?= $penyewa_item["kode_laptop"] ?></td>
                            <td><?= $penyewa_item["kode_kelengkapan"] ?></td>
                            <td><?= $penyewa_item["keperluan"] ?></td>
                            <td><?= $penyewa_item["lama_sewa"] ?></td>
                            <td>
                                <a href="penyewa/view/<?= $penyewa_item['id'] ?>" class="btn btn-info btn-sm">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="penyewa/edit/<?= $penyewa_item['id'] ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="penyewa/delete/<?= $penyewa_item['id'] ?>" class="btn btn-danger btn-sm"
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
</div>
