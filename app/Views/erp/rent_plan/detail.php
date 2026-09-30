<?php
$r = $result;
$session = \Config\Services::session();

// Parse lokasi: from 'lokasi' column, or fallback from 2nd line of alamat_instansi
$lokasi_raw = $r['lokasi'] ?? '';
if (empty(trim($lokasi_raw)) && !empty($r['alamat_instansi'])) {
    $alamat_lines = explode("\n", $r['alamat_instansi']);
    if (count($alamat_lines) > 1) {
        $lokasi_raw = trim($alamat_lines[1]);
    }
}
$lokasi_parts = array_map('trim', explode(',', $lokasi_raw));
// Order: Desa, Kecamatan, Kabupaten, Provinsi (smallest to largest)
$lokasi_desa = $lokasi_parts[0] ?? '';
$lokasi_kecamatan = $lokasi_parts[1] ?? '';
$lokasi_kabupaten = $lokasi_parts[2] ?? '';
$lokasi_provinsi = $lokasi_parts[3] ?? '';
?>

<div class="row">
    <div class="col-lg-4">
        <div class="card hdd-right-inner">
            <div class="card-header">
                <h5>Rent Plan Details SIDEBAR_DEBUG</h5>
            </div>
            <?= form_open('erp/rentplan/edit_rent_plan', ['name' => 'update_status_form', 'id' => 'update_status_form', 'autocomplete' => 'off']); ?>
            <input type="hidden" name="token" value="<?= uencode($r['id']) ?>">
            <input type="hidden" name="type" value="edit_record">
            <input type="hidden" name="is_ajax" value="1">
            <!-- Hidden fields to preserve existing data -->
            <input type="hidden" name="nama_instansi" value="<?= esc($r['nama_instansi']) ?>">
            <input type="hidden" name="NIK" value="<?= esc($r['NIK']) ?>">
            <input type="hidden" name="no_telpon" value="<?= esc($r['no_telpon']) ?>">
            <input type="hidden" name="tanggal_sewa" value="<?= esc($r['tanggal_sewa']) ?>">
            <input type="hidden" name="lama_sewa" value="<?= esc($r['lama_sewa']) ?>">
            <div class="card-body">
                <div class="row justify-content-md-center">
                    <div class="col-md-12">
                        <div class="form-group task-status">
                            <label for="status">
                                <?= lang('Main.dashboard_xin_status'); ?>
                                <span class="text-danger">*</span>
                            </label>
                            <select class="form-control" name="status" required>
                                <option value="pending" <?= ($r['status'] === 'pending') ? 'selected' : '' ?>>Pending</option>
                                <option value="confirmed" <?= ($r['status'] === 'confirmed') ? 'selected' : '' ?>>Confirmed</option>
                                <option value="canceled" <?= ($r['status'] === 'canceled') ? 'selected' : '' ?>>Canceled</option>
                                <option value="completed" <?= ($r['status'] === 'completed') ? 'selected' : '' ?>>Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group task-status">
                            <label for="status_pembayaran">Status Pembayaran</label>
                            <select class="form-control" name="status_pembayaran">
                                <option value="belum_lunas" <?= (isset($r['status_pembayaran']) && $r['status_pembayaran'] === 'belum_lunas') ? 'selected' : '' ?>>Belum Lunas</option>
                                <option value="lunas" <?= (isset($r['status_pembayaran']) && $r['status_pembayaran'] === 'lunas') ? 'selected' : '' ?>>Lunas</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group task-status">
                            <label for="status_denda">Status Denda</label>
                            <select class="form-control" name="status_denda">
                                <option value="tidak_ada" <?= (isset($r['status_denda']) && $r['status_denda'] === 'tidak_ada') ? 'selected' : '' ?>>Aman</option>
                                <option value="denda" <?= (isset($r['status_denda']) && $r['status_denda'] === 'denda') ? 'selected' : '' ?>>Kena Denda</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group task-status">
                            <label for="status_approve">Status Approve</label>
                            <select class="form-control" name="status_approve">
                                <option value="pending" <?= (isset($r['status_approve']) && $r['status_approve'] === 'pending') ? 'selected' : '' ?>>Pending</option>
                                <option value="approved" <?= (isset($r['status_approve']) && $r['status_approve'] === 'approved') ? 'selected' : '' ?>>Approved</option>
                                <option value="rejected" <?= (isset($r['status_approve']) && $r['status_approve'] === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group task-status">
                            <label>Progress Sewa (Otomatis)</label>
                            <select class="form-control demo-movie" disabled>
                                <?php for ($i = 1; $i <= $r['lama_sewa']; $i++): ?>
                                    <option value="<?= $i ?>" <?= ($i == $progress_day) ? 'selected' : '' ?>>
                                        Hari ke-<?= $i ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                            <small class="text-muted">Hari ke-<?= $progress_day ?> dari <?= $r['lama_sewa'] ?> hari</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right">
                <button type="submit" class="btn btn-primary">
                    Update Status
                </button>
            </div>
            <?= form_close(); ?>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="bg-light card mb-2">
            <div class="card-body">
                <ul class="nav nav-pills mb-0">
                    <li class="nav-item m-r-5">
                        <a href="#pills-overview" data-toggle="tab" aria-expanded="false" class="active">
                            <button type="button" class="btn btn-shadow btn-secondary text-uppercase">Overview</button>
                        </a>
                    </li>
                    <li class="nav-item m-r-5">
                        <a href="#pills-edit" data-toggle="tab" aria-expanded="false">
                            <button type="button" class="btn btn-shadow btn-secondary text-uppercase">Edit</button>
                        </a>
                    </li>
                    <li class="nav-item m-r-5">
                        <a href="#pills-extend" data-toggle="tab" aria-expanded="false">
                            <button type="button" class="btn btn-shadow btn-secondary text-uppercase">Perpanjang Sewa</button>
                        </a>
                    </li>
                    <li class="nav-item m-r-5">
                        <a href="#pills-jaminan" data-toggle="tab" aria-expanded="false">
                            <button type="button" class="btn btn-shadow btn-secondary text-uppercase">View Data Jaminan</button>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="card">
            <div class="tab-content" id="pills-tabContent">

                <!-- OVERVIEW TAB -->
                <div class="tab-pane fade active show" id="pills-overview" role="tabpanel">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table m-b-0 f-14 b-solid requid-table">
                                <tbody class="text-muted">
                                    <tr>
                                        <td>Customer ID</td>
                                        <td><?= esc($r['id_customer']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Nama Instansi / Pelanggan</td>
                                        <td><?= esc($r['nama_instansi']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Penanggung Jawab</td>
                                        <td><?= esc($r['nama_penanggung_jawab']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>NIK</td>
                                        <td><?= esc($r['NIK']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>No. Telepon</td>
                                        <td><?= esc($r['no_telpon']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Alamat</td>
                                        <td><?= nl2br(esc($r['alamat_instansi'])) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Lokasi</td>
                                        <td><?= esc($r['lokasi'] ?? '-') ?></td>
                                    </tr>
                                    <tr>
                                        <td>Kode Laptop</td>
                                        <td><?= esc($r['kode_laptop']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Jumlah Unit</td>
                                        <td><?= esc($r['jumlah_unit']) ?> unit</td>
                                    </tr>
                                    <tr>
                                        <td>Keperluan</td>
                                        <td><?= esc($r['keperluan']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Tanggal Sewa</td>
                                        <td><i class="far fa-calendar-alt"></i> <?= esc($r['tanggal_sewa']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Tanggal Selesai</td>
                                        <td><i class="far fa-calendar-alt"></i> <?= esc($r['tanggal_selesai']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Lama Sewa</td>
                                        <td><?= esc($r['lama_sewa']) ?> hari</td>
                                    </tr>
                                    <tr>
                                        <td>Harga Sewa</td>
                                        <td>Rp <?= number_format($r['harga_sewa'], 0, ',', '.') ?></td>
                                    </tr>
                                    <tr>
                                        <td>Jaminan</td>
                                        <td>
                                            <?php
                                            $jaminanArr = array_filter(array_map('trim', explode(',', $r['jaminan'])));
                                            foreach ($jaminanArr as $j) {
                                                echo '<span class="badge badge-primary mr-1">' . esc($j) . '</span>';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Tau Dari</td>
                                        <td><?= esc($r['tau_dari']) ?></td>
                                    </tr>
                                    <?php if (!empty($r['kesesuaian_admin']) || !empty($r['masukan_admin'])): ?>
                                    <tr>
                                        <td>Respon Admin / Bot</td>
                                        <td>
                                            <?php if (($r['kesesuaian_admin'] ?? '') === 'belum_sesuai'): ?>
                                                <span class="badge badge-danger">Belum Sesuai 👎</span>
                                            <?php else: ?>
                                                <span class="badge badge-success">Sudah Sesuai 👍</span>
                                            <?php endif; ?>
                                            <?php if (!empty($r['masukan_admin'])): ?>
                                                <div class="mt-1 text-muted" style="font-size:12px; font-style:italic;">
                                                    "<?= esc($r['masukan_admin']) ?>"
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td>Jenis</td>
                                        <td style="text-transform:capitalize;"><?= esc($r['jenis']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Status Selesai</td>
                                        <td style="text-transform:capitalize;"><?= esc($r['status']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Status Pembayaran</td>
                                        <td style="text-transform:capitalize;"><?= esc(str_replace('_', ' ', $r['status_pembayaran'] ?? 'belum_lunas')) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Status Denda</td>
                                        <td style="text-transform:capitalize;"><?= esc(str_replace('_', ' ', $r['status_denda'] ?? 'tidak_ada')) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Status Approve</td>
                                        <td style="text-transform:capitalize;"><?= esc($r['status_approve'] ?? 'pending') ?></td>
                                    </tr>
                                    <tr>
                                        <td>Lokasi Rak Dokumen</td>
                                        <td>
                                            <?php if (!empty($rak_info)): ?>
                                                <span class="badge" style="background-color: <?= esc(strtolower($rak_info['warna'] ?? '#64748b')) ?>; color: #fff; font-size: 13px; padding: 6px 10px;">
                                                    <i class="feather icon-archive"></i> <?= esc($rak_info['nama_rak']) ?> (<?= esc($rak_info['warna']) ?>)
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- EDIT TAB -->
                <div class="tab-pane fade" id="pills-edit" role="tabpanel">
                    <?= form_open_multipart('erp/rentplan/edit_rent_plan', ['name' => 'edit_rent_plan', 'id' => 'edit_rent_plan', 'autocomplete' => 'off']); ?>
                    <input type="hidden" name="token" value="<?= uencode($r['id']) ?>">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Nama Instansi <span class="text-danger">*</span></label>
                                    <input class="form-control" name="nama_instansi" type="text" value="<?= esc($r['nama_instansi']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>NIK <span class="text-danger">*</span></label>
                                    <input class="form-control" name="NIK" type="text" value="<?= esc($r['NIK']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>No. Telepon <span class="text-danger">*</span></label>
                                    <input class="form-control" name="no_telpon" type="text" value="<?= esc($r['no_telpon']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tau Dari</label>
                                    <select class="form-control" name="tau_dari">
                                        <option value="Google" <?= $r['tau_dari'] == 'Google' ? 'selected' : '' ?>>Google</option>
                                        <option value="Teman" <?= $r['tau_dari'] == 'Teman' ? 'selected' : '' ?>>Teman</option>
                                        <option value="FB Marketplace" <?= $r['tau_dari'] == 'FB Marketplace' ? 'selected' : '' ?>>FB Marketplace</option>
                                        <option value="FB Group" <?= $r['tau_dari'] == 'FB Group' ? 'selected' : '' ?>>FB Group</option>
                                        <option value="Maps" <?= $r['tau_dari'] == 'Maps' ? 'selected' : '' ?>>Maps</option>
                                        <option value="Lain-Lain" <?= $r['tau_dari'] == 'Lain-Lain' ? 'selected' : '' ?>>Lain-Lain</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Alamat Lengkap</label>
                                    <textarea class="form-control" name="alamat_instansi" rows="3"><?= esc($r['alamat_instansi']) ?></textarea>
                                </div>
                            </div>

                            <!-- Lokasi (Cascading Dropdowns) -->
                            <div class="col-12">
                                <h6 class="text-primary">Lokasi</h6>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label><?= lang('Inventory.xin_provinsi'); ?></label>
                                    <select class="form-control lokasi-provinsi" name="provinsi" id="edit_provinsi" data-target="edit" data-current="<?= esc($lokasi_provinsi) ?>">
                                        <option value=""><?= lang('Inventory.xin_select_province'); ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label><?= lang('Inventory.xin_kabupaten'); ?></label>
                                    <select class="form-control lokasi-kabupaten" name="kabupaten" id="edit_kabupaten" data-target="edit" data-current="<?= esc($lokasi_kabupaten) ?>" disabled>
                                        <option value=""><?= lang('Inventory.xin_select_regency'); ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label><?= lang('Inventory.xin_kecamatan'); ?></label>
                                    <select class="form-control lokasi-kecamatan" name="kecamatan" id="edit_kecamatan" data-target="edit" data-current="<?= esc($lokasi_kecamatan) ?>" disabled>
                                        <option value=""><?= lang('Inventory.xin_select_district'); ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label><?= lang('Inventory.xin_desa'); ?></label>
                                    <select class="form-control lokasi-desa" name="desa" id="edit_desa" data-target="edit" data-current="<?= esc($lokasi_desa) ?>" disabled>
                                        <option value=""><?= lang('Inventory.xin_select_village'); ?></option>
                                    </select>
                                </div>
                            </div>

                            <!-- Sewa Details -->
                            <div class="col-12">
                                <h6 class="text-primary">Detail Sewa</h6>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Tanggal Sewa <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input class="form-control date" name="tanggal_sewa" type="text" value="<?= esc($r['tanggal_sewa']) ?>">
                                        <div class="input-group-append"><span class="input-group-text"><i class="fas fa-calendar-alt"></i></span></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Lama Sewa (Hari) <span class="text-danger">*</span></label>
                                    <input class="form-control" name="lama_sewa" type="number" value="<?= esc($r['lama_sewa']) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Keperluan</label>
                                    <input class="form-control" name="keperluan" type="text" value="<?= esc($r['keperluan']) ?>">
                                </div>
                            </div>

                            <!-- Laptop Info -->
                            <div class="col-12">
                                <h6 class="text-primary">Info Laptop</h6>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Kode Laptop</label>
                                    <select class="form-control" name="kode_laptop" data-plugin="select_hrm">
                                        <option value=""></option>
                                        <?php foreach ($all_laptops as $laptop): ?>
                                            <option value="<?= $laptop['kode_laptop'] ?>" <?= $r['kode_laptop'] == $laptop['kode_laptop'] ? 'selected' : '' ?>>
                                                <?= $laptop['kode_laptop'] ?> - <?= $laptop['nama_laptop'] ?> (<?= $laptop['ram'] ?> / <?= $laptop['hardisk'] ?> / <?= $laptop['procesor'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Jumlah Unit</label>
                                    <input class="form-control" name="jumlah_unit" type="number" value="<?= esc($r['jumlah_unit']) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select class="form-control" name="status">
                                        <option value="pending" <?= $r['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="confirmed" <?= $r['status'] == 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                        <option value="canceled" <?= $r['status'] == 'canceled' ? 'selected' : '' ?>>Canceled</option>
                                        <option value="completed" <?= $r['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Rak Jaminan</label>
                                    <input class="form-control" name="rak" type="number" value="<?= esc($r['rak'] ?? 0) ?>">
                                </div>
                            </div>

                            <!-- Jaminan -->
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label><?= lang('Inventory.xin_jaminan'); ?> <?= lang('Inventory.xin_select_jaminan_3'); ?></label>
                                    <?php $selected_jaminan = array_map('trim', explode(',', $r['jaminan'])); ?>
                                    <select class="form-control" id="edit_jaminan_select" name="jaminan[]" multiple="multiple" data-plugin="select_hrm" data-placeholder="<?= lang('Inventory.xin_select_jaminan_placeholder'); ?>" data-maximum-selection-length="3">
                                        <option value="KTP" <?= in_array('KTP', $selected_jaminan) ? 'selected' : '' ?>>KTP</option>
                                        <option value="Akte Lahir" <?= in_array('Akte Lahir', $selected_jaminan) ? 'selected' : '' ?>>Akte Lahir</option>
                                        <option value="Buku Nikah" <?= in_array('Buku Nikah', $selected_jaminan) ? 'selected' : '' ?>>Buku Nikah</option>
                                        <option value="Ijazah" <?= in_array('Ijazah', $selected_jaminan) ? 'selected' : '' ?>>Ijazah</option>
                                        <option value="BPKB" <?= in_array('BPKB', $selected_jaminan) ? 'selected' : '' ?>>BPKB</option>
                                        <option value="STNK" <?= in_array('STNK', $selected_jaminan) ? 'selected' : '' ?>>STNK</option>
                                    </select>
                                </div>
                                <div id="edit_jaminan_files_container" class="row mt-2"></div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer text-right">
                        <button type="submit" class="btn btn-primary ladda-button" data-style="expand-right">
                            <span class="ladda-label">Update Rent Plan</span>
                        </button>
                    </div>
                    <?= form_close(); ?>
                </div>

                <!-- PERPANJANG SEWA TAB -->
                <div class="tab-pane fade" id="pills-extend" role="tabpanel">
                    <?= form_open('erp/rentplan/edit_rent_plan', ['name' => 'extend_rent_plan', 'id' => 'extend_rent_plan', 'autocomplete' => 'off']); ?>
                    <input type="hidden" name="token" value="<?= uencode($r['id']) ?>">
                    <!-- Hidden - preserve existing values -->
                    <input type="hidden" name="nama_instansi" value="<?= esc($r['nama_instansi']) ?>">
                    <input type="hidden" name="NIK" value="<?= esc($r['NIK']) ?>">
                    <input type="hidden" name="no_telpon" value="<?= esc($r['no_telpon']) ?>">
                    <input type="hidden" name="status" value="<?= esc($r['status']) ?>">
                    <input type="hidden" name="tanggal_sewa" value="<?= esc($r['tanggal_sewa']) ?>">
                    <div class="card-body">
                        <h6 class="text-primary mb-3">Perpanjang Masa Sewa</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Tanggal Sewa Saat Ini</label>
                                    <input class="form-control" type="text" value="<?= esc($r['tanggal_sewa']) ?>" readonly>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Lama Sewa Saat Ini</label>
                                    <input class="form-control" type="text" value="<?= esc($r['lama_sewa']) ?> hari" readonly>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Tanggal Selesai Saat Ini</label>
                                    <input class="form-control" type="text" value="<?= esc($r['tanggal_selesai']) ?>" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tambah Hari <span class="text-danger">*</span></label>
                                    <input class="form-control" id="extend_days" type="number" min="1" placeholder="Masukkan jumlah hari perpanjangan">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Total Lama Sewa Baru</label>
                                    <input class="form-control" name="lama_sewa" id="new_lama_sewa" type="number" value="<?= esc($r['lama_sewa']) ?>" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer text-right">
                        <button type="submit" class="btn btn-primary ladda-button" data-style="expand-right">
                            <span class="ladda-label">Perpanjang Sewa</span>
                        </button>
                    </div>
                    <?= form_close(); ?>
                </div>

                <!-- VIEW DATA JAMINAN TAB -->
                <div class="tab-pane fade" id="pills-jaminan" role="tabpanel">
                    <div class="card-body">
                        <h6 class="text-primary mb-3">Data Jaminan</h6>
                        <div class="row">
                            <?php
                            $jaminanArr = array_filter(array_map('trim', explode(',', $r['jaminan'])));
                            ?>
                            <div class="col-md-12 mb-3">
                                <p><strong>Jaminan yang dipilih:</strong></p>
                                <?php foreach ($jaminanArr as $j): ?>
                                    <span class="badge badge-primary mr-1 mb-1" style="font-size:14px; padding: 8px 12px;"><?= esc($j) ?></span>
                                <?php endforeach; ?>
                            </div>

                            <?php if (!empty($r['gambar'])): ?>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6>Foto Jaminan 1</h6>
                                        </div>
                                        <div class="card-body text-center">
                                            <img src="<?= base_url('uploads/penyewa/' . $r['gambar']) ?>" class="img-fluid" style="max-height:300px;" onerror="this.parentElement.innerHTML='<p class=text-muted>File tidak ditemukan</p>'">
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($r['jaminan2'])): ?>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6>Foto Jaminan 2</h6>
                                        </div>
                                        <div class="card-body text-center">
                                            <img src="<?= base_url('uploads/penyewa/' . $r['jaminan2']) ?>" class="img-fluid" style="max-height:300px;" onerror="this.parentElement.innerHTML='<p class=text-muted>File tidak ditemukan</p>'">
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($r['jaminan3'])): ?>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6>Foto Jaminan 3</h6>
                                        </div>
                                        <div class="card-body text-center">
                                            <img src="<?= base_url('uploads/penyewa/' . $r['jaminan3']) ?>" class="img-fluid" style="max-height:300px;" onerror="this.parentElement.innerHTML='<p class=text-muted>File tidak ditemukan</p>'">
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($r['gambar']) && empty($r['jaminan2']) && empty($r['jaminan3'])): ?>
                                <div class="col-md-12">
                                    <div class="alert alert-info">Belum ada foto jaminan yang diupload.</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Initialize Select2 with max 3 for Jaminan
        $('#edit_jaminan_select').select2({
            maximumSelectionLength: 3,
            placeholder: "<?= lang('Inventory.xin_select_jaminan_placeholder'); ?>"
        });
        $('[data-toggle="tooltip"]').tooltip();
        $('[data-plugin="select_hrm"]').select2({
            width: '100%'
        });

        // Extend days calculation
        $('#extend_days').on('input', function() {
            var addDays = parseInt($(this).val()) || 0;
            var currentDays = <?= (int)$r['lama_sewa'] ?>;
            $('#new_lama_sewa').val(currentDays + addDays);
        });

        // Dynamic jaminan file upload inputs
        $('#edit_jaminan_select').on('change', function() {
            var selected = $(this).val() || [];
            var container = $('#edit_jaminan_files_container');

            container.find('.jaminan-file-group').each(function() {
                var val = $(this).data('val');
                if (selected.indexOf(val) === -1) {
                    $(this).remove();
                }
            });

            selected.forEach(function(val) {
                if (container.find('.jaminan-file-group[data-val="' + val + '"]').length === 0) {
                    var safeVal = val.replace(/\s+/g, '_').toLowerCase();
                    var html = '<div class="col-md-4 jaminan-file-group" data-val="' + val + '">' +
                        '<div class="form-group">' +
                        '<label>Upload ' + val + ' <small class="text-muted">(Abaikan jika sudah)</small></label>' +
                        '<div class="custom-file">' +
                        '<input type="file" class="custom-file-input jaminan-file-input" name="file_jaminan_' + safeVal + '" accept="image/*,.pdf">' +
                        '<label class="custom-file-label">Pilih file...</label>' +
                        '</div>' +
                        '</div>' +
                        '</div>';
                    container.append(html);
                }
            });
        });

        $(document).on('change', '.jaminan-file-input', function(e) {
            var fileName = e.target.files[0] ? e.target.files[0].name : 'Pilih file...';
            $(this).next('.custom-file-label').html(fileName);
        });

        // Generic AJAX submit handler for all forms on this page
        function ajaxSubmitForm(formId, successMsg) {
            $(formId).submit(function(e) {
                e.preventDefault();

                // Check jaminan count if select exists
                var $jaminanSelect = $(this).find('select[name="jaminan[]"]');
                if ($jaminanSelect.length > 0) {
                    var selected = $jaminanSelect.val() || [];
                    if (selected.length !== 3) {
                        toastr.error("Anda harus memilih tepat 3 jaminan.");
                        Ladda.stopAll();
                        return false;
                    }
                }

                var formData = new FormData(this);
                formData.append("is_ajax", 1);
                formData.append("type", "edit_record");

                $.ajax({
                    type: "POST",
                    url: e.target.action,
                    data: formData,
                    contentType: false,
                    processData: false,
                    cache: false,
                    success: function(res) {
                        if (res.error != '') {
                            toastr.error(res.error);
                            $('input[name="csrf_token"]').val(res.csrf_hash);
                            Ladda.stopAll();
                        } else {
                            toastr.success(successMsg || res.result);
                            $('input[name="csrf_token"]').val(res.csrf_hash);
                            Ladda.stopAll();
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        }
                    },
                    error: function(xhr) {
                        var raw = xhr.responseText || '';
                        var stripped = raw.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                        toastr.error('Server Error: ' + stripped.substring(0, 300));
                        Ladda.stopAll();
                    }
                });
            });
        }

        ajaxSubmitForm("#edit_rent_plan", "Rent Plan berhasil diupdate!");
        ajaxSubmitForm("#extend_rent_plan", "Sewa berhasil diperpanjang!");
        ajaxSubmitForm("#update_status_form", "Status berhasil diupdate!");
    });
</script>
<script type="text/javascript" src="<?= base_url('module_scripts/rent_plan.js') ?>"></script>