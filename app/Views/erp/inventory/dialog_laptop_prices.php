<?php
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\CountryModel;
use App\Models\LaptoppriceModel;

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$UsersModel = new UsersModel();            
$CountryModel = new CountryModel();
$LaptoppriceModel = new LaptoppriceModel();

$raw_field_id = $request->getGet('field_id') ?: ($field_id ?? '');
if ($raw_field_id) {
    $ifield_id = is_numeric($raw_field_id) ? (int)$raw_field_id : (int)udecode($raw_field_id);
    if (!$ifield_id) {
        $dec = udecode($raw_field_id);
        $ifield_id = is_numeric($dec) ? (int)$dec : (int)udecode($dec);
    }
    $result = $LaptoppriceModel->where('id', $ifield_id)->first();
    if (!$result) {
        echo '<div class="modal-header"><h5 class="modal-title text-danger">Data Tidak Ditemukan</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div><div class="modal-body"><div class="alert alert-danger mb-0">Data harga sewa tidak ditemukan di database.</div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button></div>';
        return;
    }
    
    $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    $all_countries = $CountryModel->orderBy('country_id', 'ASC')->findAll();
?>

    <div class="modal-header">
      <h5 class="modal-title">
        Edit Harga Sewa <span class="font-weight-light">(<?= esc($result['kode_harga'] ?? '') ?>)</span><br>
        <small class="text-muted"><?= lang('Main.xin_below_required_info');?></small>
      </h5>
      <button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button>
    </div>

    <?php
    $attributes = ['name' => 'edit_laptop_price', 'id' => 'edit_laptop_price', 'autocomplete' => 'off', 'class'=>'m-b-1'];
    
    $hidden = ['_method' => 'EDIT', 'price_id' => uencode($result['id'])];
    
    echo form_open_multipart('erp/laptopprice/update_laptop_price', $attributes, $hidden);
    echo csrf_field();
    ?>

    <div class="modal-body">
      <div class="row">
        <div class="col-md-12">
            <div class="form-group">
                <label>Nama Group <span class="text-danger">*</span></label>
                <input class="form-control" name="nama_group" type="text"
                       value="<?= esc($result['nama_group'] ?? 'Default') ?>"
                       placeholder="Contoh: Standar i3, Premium i5..." required>
                <small class="text-muted">Laptop yang pakai group ini akan menggunakan tabel harga ini</small>
            </div>
        </div>
        <div class="col-md-12">
            <div class="form-group">
                <label>Jenis Harga <span class="text-danger">*</span></label>
                <?php $jenisNow = \App\Libraries\PriceTiers::normalize($result['jenis_harga'] ?? 'semua'); ?>
                <select class="form-control" name="jenis_harga">
                    <option value="semua" <?= $jenisNow === 'semua' ? 'selected' : '' ?>>Semua (Pribadi &amp; Perusahaan)</option>
                    <option value="pribadi" <?= $jenisNow === 'pribadi' ? 'selected' : '' ?>>Pribadi</option>
                    <option value="perusahaan" <?= $jenisNow === 'perusahaan' ? 'selected' : '' ?>>Perusahaan</option>
                </select>
                <small class="text-muted">Harga khusus menggantikan harga "Semua" pada group &amp; periode yang sama</small>
            </div>
        </div>
        <div class="col-md-12">
            <div class="form-group">
                <label for="nama_harga">Nama Harga (Periode Awal)<span class="text-danger">*</span></label>
                <input class="form-control" name="nama_harga" type="number" value="<?= $result['nama_harga'] ?>" required>
            </div>
        </div>
        
        <div class="col-md-12">
            <div class="form-group">
                <label for="nama_harga2">Nama Harga 2 (Periode Akhir)</label>
                <input class="form-control" name="nama_harga2" type="number" value="<?= $result['nama_harga2'] ?>">
            </div>
        </div>
        
        <div class="col-md-12">
            <div class="form-group">
                <label for="harga">Harga (Nilai Rupiah)<span class="text-danger">*</span></label>
                <input class="form-control rupiah-input" name="harga" type="text" inputmode="numeric" autocomplete="off"
                       value="<?= number_format((int) $result['harga'], 0, ',', '.') ?>" placeholder="Contoh: 1.000.000" required>
            </div>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('Main.xin_close');?></button>
      <button type="submit" class="btn btn-primary"><?= lang('Main.xin_update');?></button>
    </div>
    <?php echo form_close(); ?>

    <script type="text/javascript">
    $(document).ready(function(){
        // Format rupiah otomatis (1000000 -> 1.000.000); server membuang titik sebelum disimpan
        $('#edit_laptop_price').on('input', '.rupiah-input', function () {
            var digits = this.value.replace(/\D/g, '');
            this.value = digits ? parseInt(digits, 10).toLocaleString('id-ID') : '';
        });
        Ladda.bind('button[type=submit]');
        $("#edit_laptop_price").submit(function(e){
            e.preventDefault();
            var fd = new FormData(this);
            fd.append("is_ajax", 1);
            fd.append("type", 'edit_record');
            fd.append("form", 'edit_laptop_price');
            $.ajax({
                url: e.target.action,
                type: "POST",
                data: fd,
                contentType: false,
                cache: false,
                processData: false,
                success: function(JSON) {
                    if (JSON.error) {
                        toastr.error(JSON.error);
                        $('input[name="csrf_test_name"]').val(JSON.csrf_hash);
                        Ladda.stopAll();
                    } else {
                        // Reload the table so the changes appear immediately
                        $('#xin_table').DataTable().ajax.reload(null, false);
                        toastr.success(JSON.result);
                        $('.edit-modal-data').modal('toggle');
                        Ladda.stopAll();
                    }
                },
                error: function() {
                    toastr.error('<?= lang('Main.xin_error_msg');?>');
                    Ladda.stopAll();
                }
            });
        });
    });
    </script>

<?php } ?>