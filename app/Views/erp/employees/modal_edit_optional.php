<?php
$ContractModel = new \App\Models\EmployeeOptionalDeductionsModel();
$result = $ContractModel->where('id', $field_id)->first();

$option_title = $result['option_title'] ?? '';
$month = $result['month'] ?? '';
$amount = $result['contract_amount'] ?? 0;
$currency = $xin_system['default_currency'] ?? 'Rp';
?>

<div class="modal-header">
    <h5 class="modal-title"><?= lang('potongan.edit_potongan'); ?></h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="<?= lang('potongan.tutup'); ?>">×</button>
</div>

<?= form_open('erp/employees/update_optional_deduction', ['id' => 'edit_optional_form'], ['token' => $segment_id ?? '', 'type' => 'edit_record']) ?>
<div class="modal-body">
    <input type="hidden" name="contract_option_id" value="<?= esc($field_id) ?>">

    <div class="form-group">
        <label><?= lang('potongan.judul'); ?></label>
        <input type="text" name="optional_title" value="<?= esc($option_title) ?>" class="form-control" required>
    </div>

    <?php
    $bulanList = [
        'januari' => lang('potongan.januari'),
        'februari' => lang('potongan.februari'),
        'maret' => lang('potongan.maret'),
        'april' => lang('potongan.april'),
        'Mei' => lang('potongan.mei'),
        'juni' => lang('potongan.juni'),
        'juli' => lang('potongan.juli'),
        'agustus' => lang('potongan.agustus'),
        'September' => lang('potongan.september'),
        'oktober' => lang('potongan.oktober'),
        'november' => lang('potongan.november'),
        'desember' => lang('potongan.desember'),
    ];
    ?>
    <div class="form-group">
        <label><?= lang('potongan.bulan'); ?></label>
        <select name="optional_month" class="form-control" required>
            <option value="" hidden>-- <?= lang('potongan.pilih_bulan'); ?> --</option>
            <?php foreach ($bulanList as $value => $label): ?>
                <option value="<?= $value ?>" <?= ($month === $value) ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label><?= lang('potongan.jumlah'); ?></label>
        <div class="input-group">
            <div class="input-group-prepend">
                <span class="input-group-text"><?= esc($currency) ?></span>
            </div>
            <input type="text" class="form-control" id="optional_amountDisplays" value="<?= number_format((float)$amount, 0, ',', '.') ?>">
            <input type="hidden" name="optional_amount" id="optional_amounts" value="<?= esc($amount) ?>">
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-light" data-dismiss="modal"><?= lang('potongan.tutup'); ?></button>
    <button type="submit" class="btn btn-primary"><?= lang('potongan.simpan'); ?></button>
</div>
<?= form_close(); ?>

<script>
    $(document).on('input', '#optional_amountDisplays', function() {
        let clean = this.value.replace(/\D/g, '');

        $('#optional_amounts').val(clean);
        console.log('Hidden input sekarang:', $('#optional_amounts').val());

        this.value = clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    });


    $(document).on('submit', '#edit_optional_form', function(e) {
        e.preventDefault();

        const form = $(this);
        const submitBtn = form.find('button[type="submit"]');

        submitBtn.prop('disabled', true).text('<?= lang('potongan.gagal_simpan') ?>...');

        const formData = new FormData(this);
        formData.append(csrfName, csrfHash);

        for (var pair of formData.entries()) {
            console.log(pair[0] + ': ' + pair[1]);
        }

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(response) {
                console.log('Response server:', response);

                if (response.result) {
                    toastr.success(response.result);
                    $('#edit_optional_modal').modal('hide');

                    if ($('#xin_table_optional_deductions').length) {
                        $('#xin_table_optional_deductions').DataTable().ajax.reload(null, false);
                    }
                } else {
                    toastr.error(response.error || '<?= lang('potongan.gagal_update'); ?>');
                }

                if (response.csrf_name && response.csrf_hash) {
                    csrfName = response.csrf_name;
                    csrfHash = response.csrf_hash;
                }
            },
            error: function(xhr) {
                console.error('AJAX error:', xhr.responseText);
                toastr.error('<?= lang('potongan.error_server'); ?>');
            },
            complete: function() {
                submitBtn.prop('disabled', false).text('<?= lang('potongan.simpan'); ?>');
            }
        });
    });
</script>