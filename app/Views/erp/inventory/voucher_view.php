<?php 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');

$UsersModel = new UsersModel();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="card mb-2">
      <div class="card-header">
        <h5>Edit Program Voucher/Promo</h5>
      </div>
      <div class="card-body">
        <?php $attributes = array('name' => 'edit_voucher_program', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form');?>
        <?= form_open('erp/voucher/update/'.$voucher['id'], $attributes);?>
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label>Nama Program <span class="text-danger">*</span></label>
              <input class="form-control" name="nama_program" type="text" required value="<?= esc($voucher['nama_program']); ?>">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Kode Voucher <span class="text-danger">*</span></label>
              <input class="form-control" name="kode_voucher" type="text" required value="<?= esc($voucher['kode_voucher']); ?>">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Presentase Diskon (%)</label>
              <input class="form-control" name="presentase_diskon" type="number" step="0.01" min="0" max="100" value="<?= esc($voucher['presentase_diskon']); ?>">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Potongan Maksimal</label>
              <input class="form-control" name="potongan_max" type="number" min="0" value="<?= esc($voucher['potongan_max']); ?>">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Minimum Transaksi</label>
              <input class="form-control" name="minimum_transaksi" type="number" min="0" value="<?= esc($voucher['minimum_transaksi']); ?>">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Tanggal Mulai <span class="text-danger">*</span></label>
              <input class="form-control" name="tanggal_mulai" type="date" required value="<?= esc($voucher['tanggal_mulai']); ?>">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Tanggal Berakhir <span class="text-danger">*</span></label>
              <input class="form-control" name="tanggal_berakhir" type="date" required value="<?= esc($voucher['tanggal_berakhir']); ?>">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Jumlah Kuota</label>
              <input class="form-control" name="jumlah_kuota" type="number" min="0" value="<?= esc($voucher['jumlah_kuota']); ?>">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Digunakan</label>
              <input class="form-control" name="digunakan" type="number" min="0" value="<?= esc($voucher['digunakan']); ?>">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Status</label>
              <select class="form-control" name="status">
                <option value="aktif" <?= $voucher['status']=='aktif'?'selected':''; ?>>Aktif</option>
                <option value="nonaktif" <?= $voucher['status']=='nonaktif'?'selected':''; ?>>Nonaktif</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Jenis Diskon</label>
              <select class="form-control" name="jenis_diskon">
                <option value="persen" <?= $voucher['jenis_diskon']=='persen'?'selected':''; ?>>Persen</option>
                <option value="potongan_langsung" <?= $voucher['jenis_diskon']=='potongan_langsung'?'selected':''; ?>>Potongan Langsung</option>
              </select>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label>Deskripsi</label>
              <textarea class="form-control" name="deskripsi" rows="2"><?= esc($voucher['deskripsi']); ?></textarea>
            </div>
          </div>
        </div>
        <div class="text-right">
          <a href="<?= site_url('erp/productss/voucher_list'); ?>" class="btn btn-light">Kembali</a>
          <button type="submit" class="btn btn-primary">Update</button>
        </div>
        <?= form_close(); ?>
      </div>
    </div>
  </div>
</div>