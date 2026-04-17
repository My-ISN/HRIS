<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\KoperasirequestModel;
use App\Models\KoperasisavingModel;

$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$KoperasirequestModel = new KoperasirequestModel();
$KoperasisavingModel = new KoperasisavingModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$xin_system = erp_company_settings();
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();

// Stats for Staff
$total_saldo = 0;
if ($user_info['user_type'] == 'staff') {
    $total_saldo_data = $KoperasisavingModel->selectSum('amount')->where('staff_id', $usession['sup_user_id'])->first();
    $total_saldo = $total_saldo_data['amount'] ?? 0;
} else {
    $total_saldo_data = $KoperasisavingModel->selectSum('amount')->where('company_id', $user_info['company_id'])->first();
    $total_saldo = $total_saldo_data['amount'] ?? 0;
}
$get_animate = staff_role_resource();
?>

<div class="row">
    <!-- Stats Cards -->
    <div class="col-xl-3 col-md-6">
        <div class="card feed-card">
            <div class="card-body p-t-20 p-b-20">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <i class="fas fa-wallet f-30 text-primary"></i>
                    </div>
                    <div class="col">
                        <h3 class="m-b-5" id="total_saldo_display"><?= number_to_currency($total_saldo, 'IDR', null, 0); ?></h3>
                        <p class="m-b-0 text-muted">Total Saldo Tabungan</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Simulation Card -->
    <div class="col-xl-9 col-md-12">
        <div class="card border-0 shadow-sm" style="border-radius: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-7">
                        <h4>Kalkulator Simulasi Tabungan</h4>
                        <p>Masukkan nominal bulanan dan durasi yang Anda inginkan.</p>
                        <div class="row mt-3">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label class="text-white-50">Setoran Bulanan</label>
                                    <div class="input-group input-group-sm bg-white" style="border-radius: 10px; overflow: hidden;">
                                        <div class="input-group-prepend"><span class="input-group-text border-0 bg-white text-muted">Rp</span></div>
                                        <input type="text" id="sim_amount" class="form-control border-0" placeholder="Contoh: 100.000">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="text-white-50">Durasi (Bulan)</label>
                                    <input type="number" id="sim_duration" class="form-control form-control-sm border-0" style="border-radius: 10px;" placeholder="Bulan">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-5 text-center">
                        <div class="p-3" style="background: rgba(255,255,255,0.1); border-radius: 20px; backdrop-filter: blur(5px);">
                            <span class="d-block text-white-50 small">Estimasi Total Tabungan</span>
                            <h2 class="m-0" id="sim_result">Rp 0</h2>
                            <hr style="border-top: 1px solid rgba(255,255,255,0.2)">
                            <?php if (in_array('koperasi1', $get_animate) || $user_info['user_type'] == 'company'): ?>
                            <button class="btn btn-light btn-sm btn-block" style="border-radius: 10px; font-weight: bold; color: #764ba2;" data-toggle="collapse" data-target="#add_form">Mulai Menabung Sekarang</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Request Form (Hidden by default) -->
<?php if (in_array('koperasi1', $get_animate) || $user_info['user_type'] == 'company'): ?>
<div id="add_form" class="collapse add-form">
    <div class="card">
        <div class="card-header">
            <h5>Form Pengajuan Simpanan Baru</h5>
            <div class="card-header-right"> 
                <a data-toggle="collapse" href="#add_form" aria-expanded="false" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
                    <i data-feather="minus"></i> Sembunyikan
                </a> 
            </div>
        </div>
        <?php $attributes = array('name' => 'add_koperasi_request', 'id' => 'xin-form', 'autocomplete' => 'off'); ?>
        <?php echo form_open('erp/koperasi/add_request', $attributes); ?>
        <div class="card-body">
            <div class="row">
                <input type="hidden" name="type" value="add_record">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Nominal Per Bulan <span class="text-danger">*</span></label>
                        <div class="input-group">
                             <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                             <input type="text" id="monthly_amount_display" class="form-control" placeholder="Contoh: 100000">
                             <input type="hidden" name="monthly_amount" id="monthly_amount">
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Durasi (Bulan) <span class="text-danger">*</span></label>
                        <input type="number" name="duration_months" id="form_duration" class="form-control" placeholder="Contoh: 10">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Mulai Dari Bulan <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="form-group">
                        <label>Tujuan/Alasan (Opsional)</label>
                        <textarea name="reason" class="form-control" rows="2" placeholder="Contoh: Untuk persiapan hari raya / lebaran"></textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
        </div>
        <?= form_close(); ?>
    </div>
</div>
<?php endif; ?>

<!-- List Table -->
<div class="card user-profile-list">
    <div class="card-header">
        <h5>Daftar Pengajuan & Status Tabungan</h5>
    </div>
    <div class="card-body">
        <div class="box-datatable table-responsive">
            <table class="datatables-demo table table-striped table-bordered" id="xin_table">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Setoran /Bulan</th>
                        <th>Durasi</th>
                        <th>Total Terkumpul</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Modal for View/Add Saving -->
<div class="modal fade view-modal-data" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" id="ajax_modal">
            <!-- Content loaded via JS -->
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    var xin_table = $('#xin_table').dataTable({
        "bDestroy": true,
        "ajax": {
            url: "<?= site_url('erp/koperasi/koperasi_list') ?>",
            type: 'GET'
        },
        "language": {
            "lengthMenu": "_MENU_",
            "zeroRecords": "Tidak ada data ditemukan",
            "info": "Menampilkan halaman _PAGE_ dari _PAGES_",
            "infoEmpty": "Tidak ada data tersedia",
            "infoFiltered": "(difilter dari _MAX_ total data)",
            "search": "Cari:"
        },
        "fnDrawCallback": function(settings) {
            $('[data-toggle="tooltip"]').tooltip();
        }
    });

    // Simulation logic
    function updateSimulation() {
        let amount = $('#sim_amount').val().replace(/\D/g, '') || 0;
        let months = $('#sim_duration').val() || 0;
        let total = amount * months;
        $('#sim_result').text('Rp ' + new Intl.NumberFormat('id-ID').format(total));
        
        // Auto fill form if visible
        $('#monthly_amount_display').val(new Intl.NumberFormat('id-ID').format(amount));
        $('#monthly_amount').val(amount);
        $('#form_duration').val(months);
    }

    $('#sim_amount').on('input', function() {
        let val = $(this).val().replace(/\D/g, '');
        $(this).val(new Intl.NumberFormat('id-ID').format(val));
        updateSimulation();
    });
    $('#sim_duration').on('input', updateSimulation);

    $('#monthly_amount_display').on('input', function() {
        let val = $(this).val().replace(/\D/g, '');
        $(this).val(new Intl.NumberFormat('id-ID').format(val));
        $('#monthly_amount').val(val);
    });

    // Form submission
    $("#xin-form").submit(function(e) {
        e.preventDefault();
        var obj = $(this);
        $.ajax({
            type: "POST",
            url: e.currentTarget.action,
            data: obj.serialize(),
            cache: false,
            success: function(JSON) {
                if (JSON.error != '') {
                    toastr.error(JSON.error);
                } else {
                    toastr.success(JSON.result);
                    $('#add_form').collapse('hide');
                    xin_table.api().ajax.reload();
                    refreshBalance();
                }
            }
        });
    });

    function refreshBalance() {
        $.ajax({
            url: "<?= site_url('erp/koperasi/get_total_balance') ?>",
            type: 'GET',
            success: function(data) {
                $('#total_saldo_display').text(data);
            }
        });
    }

    // Approval actions
    $(document).on('click', '.approve-request, .reject-request', function() {
        let id = $(this).data('id');
        let status = $(this).hasClass('approve-request') ? 1 : 2;
        let msg = status == 1 ? "Setujui pengajuan ini?" : "Tolak pengajuan ini?";
        
        if (confirm(msg)) {
            $.ajax({
                url: "<?= site_url('erp/koperasi/update_status') ?>",
                type: 'GET',
                data: {id: id, status: status},
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                    } else {
                        toastr.success(JSON.result);
                        xin_table.api().ajax.reload();
                        refreshBalance();
                    }
                }
            });
        }
    });

    // Delete action
    $(document).on('click', '.delete-request', function() {
        let id = $(this).data('id');
        if (confirm("Hapus pengajuan ini? Semua riwayat setoran terkait juga akan terhapus.")) {
            $.ajax({
                url: "<?= site_url('erp/koperasi/delete_request') ?>",
                type: 'GET',
                data: {id: id},
                success: function(JSON) {
                    if (JSON.error != '') {
                        toastr.error(JSON.error);
                    } else {
                        toastr.success(JSON.result);
                        xin_table.api().ajax.reload();
                        refreshBalance();
                    }
                }
            });
        }
    });

    // Modal behavior for adding saving or viewing details
    $('.view-modal-data').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var id = button.data('id');
        var modal = $(this);
        var action = button.hasClass('add-saving') ? 'add' : 'view';
        
        $.ajax({
            url: "<?= site_url('erp/koperasi/read_request') ?>",
            type: "GET",
            data: {field_id: id},
            success: function (data) {
                let res = JSON.parse(data);
                let req = res.request;
                let history = res.history;
                let html = '';
                
                if (action == 'add') {
                    html = `
                    <div class="modal-header">
                        <h5 class="modal-title">Catat Setoran Manual</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <?php echo form_open('erp/koperasi/add_saving', array('id' => 'add-saving-form')); ?>
                    <input type="hidden" name="token" value="${id}">
                    <input type="hidden" name="type" value="add_record">
                    <div class="modal-body">
                        <p>Mencatat setoran untuk pengajuan bulanan Rp ${new Intl.NumberFormat('id-ID').format(req.monthly_amount)}</p>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Nominal Setoran</label>
                                    <input type="number" name="amount" class="form-control" value="${req.monthly_amount}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tanggal Setoran</label>
                                    <input type="date" name="saving_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Keterangan</label>
                                    <textarea name="notes" class="form-control" rows="2"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Simpan Setoran</button>
                    </div>
                    <?= form_close(); ?>
                    `;
                } else {
                    let rows = '';
                    let total = 0;
                    if (history.length > 0) {
                        history.forEach((h, index) => {
                            total += parseFloat(h.amount);
                            rows += `
                            <tr>
                                <td>${index + 1}</td>
                                <td>${h.saving_date}</td>
                                <td>Rp ${new Intl.NumberFormat('id-ID').format(h.amount)}</td>
                                <td>${h.notes || '-'}</td>
                            </tr>`;
                        });
                    } else {
                        rows = '<tr><td colspan="4" class="text-center">Belum ada riwayat setoran.</td></tr>';
                    }

                    html = `
                    <div class="modal-header">
                        <h5 class="modal-title">Detail & Riwayat Tabungan</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Setoran Bulanan:</strong> Rp ${new Intl.NumberFormat('id-ID').format(req.monthly_amount)}<br>
                                <strong>Durasi:</strong> ${req.duration_months} Bulan
                            </div>
                            <div class="col-md-6 text-right font-weight-bold">
                                <div class="p-2 bg-light rounded">
                                    Total Terkumpul: <span class="text-primary">Rp ${new Intl.NumberFormat('id-ID').format(total)}</span>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped">
                                <thead class="bg-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Tanggal</th>
                                        <th>Nominal</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${rows}
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    </div>
                    `;
                }
                
                $('#ajax_modal').html(html);
                
                // Form submit inside modal
                $('#add-saving-form').submit(function(e) {
                    e.preventDefault();
                    $.ajax({
                        type: "POST",
                        url: e.currentTarget.action,
                        data: $(this).serialize(),
                        success: function(JSON) {
                            if (JSON.error != '') {
                                toastr.error(JSON.error);
                            } else {
                                toastr.success(JSON.result);
                                $('.view-modal-data').modal('hide');
                                xin_table.api().ajax.reload();
                                refreshBalance();
                            }
                        }
                    });
                });
            }
        });
    });
});
</script>
