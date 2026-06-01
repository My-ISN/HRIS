<div class="card">
    <div class="card-header">
        <h3 class="card-title"><?= $title ?></h3>
    </div>
    <div class="card-body">
        <form method="post" action="<?= site_url($form_url) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            
            <div class="form-group">
                <label>Kode Laptop</label>
                <input type="text" name="kode_laptop" class="form-control" 
                       value="<?= old('kode_laptop', $laptop['kode_laptop'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Nama Laptop</label>
                <input type="text" name="nama_laptop" class="form-control" 
                       value="<?= old('nama_laptop', $laptop['nama_laptop'] ?? '') ?>" required>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>RAM</label>
                        <input type="text" name="ram" class="form-control" 
                               value="<?= old('ram', $laptop['ram'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Hard Disk</label>
                        <input type="text" name="hardisk" class="form-control" 
                               value="<?= old('hardisk', $laptop['hardisk'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Processor</label>
                        <input type="text" name="procesor" class="form-control" 
                               value="<?= old('procesor', $laptop['procesor'] ?? '') ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4">
                    <label for="kode_pengecekan">Kode Pengecekan</label>
                    <input type="text" class="form-control" name="kode_pengecekan" value="<?= old('kode_pengecekan', $laptop['kode_pengecekan'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label for="kondisi">Kondisi</label>
                    <input type="text" class="form-control" name="kondisi" value="<?= old('kondisi', $laptop['kondisi'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label for="uid">UID</label>
                    <input type="text" class="form-control" name="uid" value="<?= old('uid', $laptop['uid'] ?? '') ?>">
                </div>
            </div>

            <div class="row mt-3">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="stok"><strong>Jumlah Stok</strong> <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="stok" id="stok" min="0"
                               value="<?= old('stok', $laptop['stok'] ?? 1) ?>" required>
                        <small class="text-muted">Stok 0 = tidak tampil di form sewa publik & bot WA</small>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <label for="catatan">Catatan</label>
                    <textarea name="catatan" id="catatan" class="form-control"><?= old('catatan', $laptop['catatan'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-group">
                <label>Gambar</label>
                <input type="file" name="gambar" class="form-control-file">
                <?php if(isset($laptop['gambar']) && $laptop['gambar']): ?>
                    <img src="<?= base_url() ?>/uploads/laptops/<?= $laptop['gambar'] ?>" class="img-thumbnail mt-2" width="200">
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary">Simpan</button>
        </form>
    </div>
</div>