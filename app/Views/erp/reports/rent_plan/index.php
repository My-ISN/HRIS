<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><?= lang('Inventory.xin_rent_plan'); ?></h5>
            </div>
            <div class="card-body">
                <div class="box-datatable table-responsive">
                    <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                        <thead>
                            <tr>
                                <th>ID Customer</th>
                                <th>Nama Instansi</th>
                                <th>Penanggung Jawab</th>
                                <th>No. Telpon</th>
                                <th>Unit</th>
                                <th>Laptop</th>
                                <th>Tgl Sewa</th>
                                <th>Tgl Selesai</th>
                                <th>Status</th>
                                <th>Jenis</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($get_data as $r) { ?>
                                <tr>
                                    <td><?= $r['id_customer'] ?></td>
                                    <td><?= $r['nama_instansi'] ?></td>
                                    <td><?= $r['nama_penanggung_jawab'] ?></td>
                                    <td><?= $r['no_telpon'] ?></td>
                                    <td><?= $r['jumlah_unit'] ?></td>
                                    <td><?= $r['kode_laptop'] ?></td>
                                    <td><?= $r['tanggal_sewa'] ?></td>
                                    <td><?= $r['tanggal_selesai'] ?></td>
                                    <td>
                                        <?php if ($r['status'] == 'selesai') { ?>
                                            <span class="badge badge-light-success">Selesai</span>
                                        <?php } else { ?>
                                            <span class="badge badge-light-warning"><?= $r['status'] ?></span>
                                        <?php } ?>
                                    </td>
                                    <td><?= $r['jenis'] ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>