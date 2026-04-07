<?php

function ye_olde($name, $default_model) {
	return old($name, ($default_model != null) ? ($default_model[$name] ?? "") : "");
}

?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><?= $title ?></h3>
    </div>
    <div class="card-body">
        <form method="post" action="<?= site_url($form_url) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
			
			<div class="row">
				<div class="col-6">
					<div class="form-group">
						<label for="id_customer">Customer</label>
						<select name="id_customer" class="form-control">
							<?php
								$users_model = new App\Models\UsersModel();
								$customers = $users_model->where('user_type', 'customer')->findAll();
								
								$current_customer_id = old('id_customer', $penyewa['id_customer'] ?? 0);
								$current_customer = $users_model->where('user_id', $current_customer_id)->first();
								
								if ($current_customer != null) {
									echo "<option value='" . $current_customer["user_id"] . "'>" .  $current_customer["first_name"] . " " . ($current_customer["last_name"] ?? "") . "</option>";
								}

								if ($customers != null)  {
									foreach ($customers as $customer) {
										if ($customer["user_id"] == $current_customer_id) {
											continue;
										}
										echo "<option value='" . $customer["user_id"] . "'>" .  $customer["first_name"] . " " . ($customer["last_name"] ?? "") . "</option>";
									}
								} else {
									echo "<option value=''>No customers</option>";
								}
							?>
						</select>
					</div>
				</div>
				<div class="col-6">
					<div class="form-group">
						<label for="nama_instansi">Nama Instansi</label>
						<input type="text" name="nama_instansi" class="form-control" value="<?= ye_olde("nama_instansi", $penyewa)  ?>">
					</div>
				</div>
				
				<div class="col-12">
					<div class="form-group">
						<label for="alamat_instansi">Alamat Instansi</label>
						<textarea name="alamat_instansi" class="form-control"><?= ye_olde("alamat_instansi", $penyewa) ?></textarea>
					</div>
				</div>
				
				<div class="col-4">
					<div class="form-group">
						<label for="nama_penanggung_jawab">Nama Penanggung Jawab</label>
						<input type="text" name="nama_penanggung_jawab" class="form-control" value="<?= ye_olde("nama_penanggung_jawab", $penyewa) ?>">
					</div>
				</div>
				<div class="col-4">
					<div class="form-group">
						<label for="no_telpon">No. Telpon</label>
						<input type="number" name="no_telpon" id="" class="form-control" value="<?= ye_olde("no_telpon", $penyewa) ?>">
					</div>
				</div>
				<div class="col-4">
					<div class="form-group">
						<label for="NIK">NIK</label>
						<input type="text" name="NIK" class="form-control" value="<?= ye_olde("NIK", $penyewa) ?>">
					</div>
				</div>
				
				<div class="col-4">
					<div class="form-group">
						<label for="jumlah_unit">Jumlah Unit</label>
						<input type="number" name="jumlah_unit" class="form-control" max="99999" value="<?= ye_olde("jumlah_unit", $penyewa) ?>">
					</div>
				</div>
				<div class="col-4">
					<div class="form-group">
						<label for="kode_laptop">Kode Laptop</label>
						<select name="kode_laptop" class="form-control">
							<?php
								$laptop_model = new App\Models\LaptopModel();
								$laptops = $laptop_model->findAll();
								
								$current_kode_laptop = ye_olde("kode_laptop", $penyewa);

								if ($current_kode_laptop != null) {
									echo "<option value='$current_kode_laptop'>$current_kode_laptop</option>";
								}
								
								if ($laptops != null) {
									foreach ($laptops as $laptop) {
										if ($current_kode_laptop == $laptop["kode_laptop"]) {
											continue;
										}
										echo "<option value='$laptop[kode_laptop]'>$laptop[kode_laptop]</option>";
									}
								} else {
									echo "<option value=''>No laptops</option>";
								}
							?>
						</select>
					</div>
				</div>
				<div class="col-4">
					<div class="form-group">
						<label for="kode_kelengkapan">Kode Kelengkapan</label>
						<input type="text" name="kode_kelengkapan" class="form-control" value="<?= ye_olde("kode_kelengkapan", $penyewa) ?>">
					</div>
				</div>
				
				<div class="col-12">
					<div class="form-group">
						<label for="keperluan">Keperluan</label>
						<input type="text" name="keperluan" class="form-control" value="<?= ye_olde("keperluan", $penyewa) ?>">
					</div>
				</div>
				
				<div class="col-4">
					<div class="form-group">
						<label for="tanggal_sewa">Tanggal Sewa</label>
						<input type="text" name="tanggal_sewa" id="" class="form-control date" value="<?= ye_olde("tanggal_sewa", $penyewa) ?>">
					</div>
				</div>
				<div class="col-4">
					<div class="form-group">
						<label for="tanggal_selesai">Tanggal Selesai</label>
						<input type="text" name="tanggal_selesai" id="" class="form-control date" value="<?= ye_olde("tanggal_selesai", $penyewa) ?>">
					</div>
				</div>
				<div class="col-4">
					<div class="form-group">
						<label for="tanggal_kirim">Tanggal Kirim</label>
						<input type="text" name="tanggal_kirim" id="" class="form-control date" value="<?= ye_olde("tanggal_kirim", $penyewa) ?>">
					</div>
				</div>
				
				<div class="col-4">
					<div class="form-group">
						<label for="kelengkapan">Kelengkapan</label>
						<input type="text" name="kelengkapan" id="" class="form-control" value="<?= ye_olde("kelengkapan", $penyewa) ?>">
					</div>
				</div>
				<div class="col-4">
					<div class="form-group">
						<label for="harga_sewa">Harga Sewa</label>
						<input type="number" name="harga_sewa" id="" class="form-control" value="<?= ye_olde("harga_sewa", $penyewa) ?>">
					</div>
				</div>
				<div class="col-4">
					<div class="form-group">
						<label for="jaminan">Jaminan</label>
						<input type="text" name="jaminan" id="" class="form-control" value="<?= ye_olde("jaminan", $penyewa) ?>">
					</div>
				</div>
				
				<div class="col-4">
					<div class="form-group">
						<label for="foto_PO">Link Foto PO</label>
						<input type="text" name="foto_PO" id="" class="form-control" value="<?= ye_olde("foto_PO", $penyewa) ?>">
					</div>
				</div>
				<div class="col-4">
					<div class="form-group">
						<label for="foto_identitas">Link Foto Identitas</label>
						<input type="text" name="foto_identitas" id="" class="form-control" value="<?= ye_olde("foto_identitas", $penyewa) ?>">
					</div>
				</div>
				<div class="col-4">
					<div class="form-group">
						<label for="foto_NPWP_instansi">Link Foto NPWP Instansi</label>
						<input type="text" name="foto_NPWP_instansi" id="" class="form-control" value="<?= ye_olde("foto_NPWP_instansi", $penyewa) ?>">
					</div>
				</div>
				
				<div class="col-3">
					<div class="form-group">
						<label for="no_invoice">No. Invoice</label>
						<input type="text" name="no_invoice" id="" class="form-control" value="<?= ye_olde("no_invoice", $penyewa) ?>">
					</div>
				</div>
				<div class="col-3">
					<div class="form-group">
						<label for="lama_sewa">Lama Sewa</label>
						<input type="number" name="lama_sewa" id="" class="form-control" value="<?= ye_olde("lama_sewa", $penyewa) ?>">
					</div>
				</div>
				<div class="col-3">
					<div class="form-group">
						<label for="status">Status</label>
						<input type="text" name="status" id="" class="form-control" value="<?= ye_olde("status", $penyewa) ?>">
					</div>
				</div>
				<div class="col-3">
					<div class="form-group">
						<label for="jenis">Jenis</label>
						<input type="text" name="jenis" id="" class="form-control" value="<?= ye_olde("jenis", $penyewa) ?>">
					</div>
				</div>
				
				<div class="col-6">
					<div class="form-group">
						<label for="selisih">Selisih</label>
						<input type="text" name="selisih" id="" class="form-control" value="<?= ye_olde("selisih", $penyewa) ?>">
					</div>
				</div>
				<div class="col-6">
					<div class="form-group">
						<label for="lokasi">Lokasi</label>
						<div class="d-flex">
							<input type="text" name="lokasi" id="lokasi" class="form-control" readonly value="<?= ye_olde("lokasi", $penyewa) ?>">
							<button class="btn btn-primary text-nowrap ml-2" id="ambilLokasi" type="button">Ambil Lokasi</button>
							<script>
								const lokasiEl = document.getElementById("lokasi");
								const ambilLokasiEl = document.getElementById("ambilLokasi");

								ambilLokasiEl.onclick = function() {
									if (navigator.geolocation) {
										lokasiEl.value = "hmmmmmm";
										navigator.geolocation.getCurrentPosition(showPos, showErr)
									}
								}

								function showPos(pos) {
									console.log(pos);
									const lat = pos.coords.latitude;
									const long = pos.coords.longitude;
									
									lokasiEl.value = `${long}, ${lat}`;
								}

								function showErr(error) {
									console.log("ouch");
									switch(error.code) {
										case error.PERMISSION_DENIED:
											lokasiEl.value = "Request denied.";
											break;
										case error.POSITION_UNAVAILABLE:
											lokasiEl.value = "Location information is unavailable.";
											break;
										case error.TIMEOUT:
											lokasiEl.value = "Geolocation timed out.";
											break;
										case error.UNKNOWN_ERROR:
											lokasiEl.value = "An unknown error occured.";
											break;
									}
								}
							</script>
						</div>
					</div>
				</div>
			</div>

            <div class="form-group">
                <label>Gambar</label>
                <input type="file" name="gambar" class="form-control-file">
                <?php if(isset($penyewa['gambar']) && $penyewa['gambar']): ?>
                    <img src="<?= base_url() ?>/uploads/penyewa/<?= $penyewa['gambar'] ?>" class="img-thumbnail mt-2" width="200">
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary">Simpan</button>
        </form>
    </div>
</div>
