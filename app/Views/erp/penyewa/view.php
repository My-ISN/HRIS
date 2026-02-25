<div class="card">
    <div class="card-header">
        <h3 class="card-title">Detail Penyewa</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <dl class="row">
                    <dt class="col-sm-4">Nama Instansi</dt>
                    <dd class="col-sm-8"><?= $penyewa['nama_instansi']; ?></dd>

                    <dt class="col-sm-4">Alamat</dt>
                    <dd class="col-sm-8"><?= $penyewa['alamat_instansi']; ?></dd>

                    <dt class="col-sm-4">Penanggung Jawab</dt>
                    <dd class="col-sm-8"><?= $penyewa['nama_penanggung_jawab']; ?></dd>

                    <dt class="col-sm-4">NIK</dt>
                    <dd class="col-sm-8"><?= $penyewa['NIK']; ?></dd>

                    <dt class="col-sm-4">No. Telpon</dt>
                    <dd class="col-sm-8"><?= $penyewa['no_telpon']; ?></dd>
                </dl>
            </div>
            <div class="col-md-6">
                <dl class="row">
                    <dt class="col-sm-4">Tanggal Sewa</dt>
                    <dd class="col-sm-8"><?= date('d/m/Y', strtotime($penyewa['tanggal_sewa'])); ?></dd>

                    <dt class="col-sm-4">Lama Sewa</dt>
                    <dd class="col-sm-8"><?= $penyewa['lama_sewa']; ?> Hari</dd>

                    <dt class="col-sm-4">Jumlah Unit</dt>
                    <dd class="col-sm-8"><?= $penyewa['jumlah_unit']; ?></dd>

                    <dt class="col-sm-4">Harga Sewa</dt>
                    <dd class="col-sm-8">Rp <?= number_format($penyewa['harga_sewa'], 0, ',', '.'); ?></dd>

                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge badge-<?= $penyewa['status'] == 'Aktif' ? 'success' : 'secondary'; ?>">
                            <?= $penyewa['status']; ?>
                        </span>
                    </dd>
                </dl>
            </div>
        </div>
        
        <?php if ($penyewa['gambar']) : ?>
        <div class="row mt-3">
            <div class="col-md-12">
                <h5>Dokumen Pendukung</h5>
                <img src="<?= base_url('uploads/penyewa/' . $penyewa['gambar']); ?>" 
                     class="img-fluid" 
                     style="max-height: 300px"
                     alt="Dokumen Penyewa">
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>