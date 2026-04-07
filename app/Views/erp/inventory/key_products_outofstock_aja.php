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
        <h5><?= lang('Main.xin_add_new');?> Program Voucher/Promo</h5>
      </div>
      <div class="card-body">
        <?php $attributes = array('name' => 'add_voucher_program', 'id' => 'xin-form', 'autocomplete' => 'off', 'class' => 'form');?>
        <?= form_open('erp/productss/add_voucher_program', $attributes);?>
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label>Nama Program <span class="text-danger">*</span></label>
              <input class="form-control" name="nama_program" type="text" required>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Kode Voucher <span class="text-danger">*</span></label>
              <input class="form-control" name="kode_voucher" type="text" required>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Presentase Diskon (%)</label>
              <input class="form-control" name="presentase_diskon" type="number" step="0.01" min="0" max="100">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Potongan Maksimal</label>
              <input class="form-control" name="potongan_max" type="number" min="0">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Minimum Transaksi</label>
              <input class="form-control" name="minimum_transaksi" type="number" min="0">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Tanggal Mulai <span class="text-danger">*</span></label>
              <input class="form-control" name="tanggal_mulai" type="date" required>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Tanggal Berakhir <span class="text-danger">*</span></label>
              <input class="form-control" name="tanggal_berakhir" type="date" required>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Jumlah Kuota</label>
              <input class="form-control" name="jumlah_kuota" type="number" min="0">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Digunakan</label>
              <input class="form-control" name="digunakan" type="number" min="0" value="0">
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Status</label>
              <select class="form-control" name="status">
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Jenis Diskon</label>
              <select class="form-control" name="jenis_diskon">
                <option value="persen">Persen</option>
                <option value="potongan_langsung">Potongan Langsung</option>
              </select>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label>Deskripsi</label>
              <textarea class="form-control" name="deskripsi" rows="2"></textarea>
            </div>
          </div>
        </div>
        <div class="text-right">
          <button type="reset" class="btn btn-light">Reset</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
        <?= form_close(); ?>
      </div>
    </div>
  </div>
</div>