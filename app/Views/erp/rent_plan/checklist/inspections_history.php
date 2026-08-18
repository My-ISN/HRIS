<?php
/**
 * Laptop Inspections Audit & History Log View
 */
?>
<div class="row">
  <div class="col-lg-12">
    <div class="card mb-4 shadow-sm border-0" style="border-radius: 16px;">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-radius: 16px 16px 0 0; border-bottom: 1px solid #f1f5f9;">
        <div>
          <h5 class="mb-0 font-weight-bold text-dark"><i class="feather icon-clipboard text-primary mr-2"></i>Audit & Riwayat Pemeriksaan Laptop</h5>
          <small class="text-muted">Hasil inspeksi & checklist laptop yang di-scan oleh petugas melalui aplikasi Android</small>
        </div>
        <div>
          <a href="<?= site_url('erp/checklist-templates') ?>" class="btn btn-outline-primary btn-sm px-3" style="border-radius: 8px;">
            <i class="feather icon-sliders mr-1"></i> Kelola Template & Indikator
          </a>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 datatable-inspections">
            <thead class="bg-light text-secondary" style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">
              <tr>
                <th class="py-3 pl-4">Tanggal & Jam</th>
                <th class="py-3">Unit Laptop / Barcode</th>
                <th class="py-3">Template Proyek</th>
                <th class="py-3">Petugas Pemeriksa</th>
                <th class="py-3 text-center">Hasil Indikator</th>
                <th class="py-3 text-center">Status Akhir</th>
                <th class="py-3 text-right pr-4">Detail</th>
              </tr>
            </thead>
            <tbody style="font-size: 13px;">
              <?php if (empty($inspections)): ?>
                <tr>
                  <td colspan="7" class="text-center py-5 text-muted">
                    <i class="feather icon-inbox d-block mb-2" style="font-size: 32px;"></i>
                    Belum ada riwayat pemeriksaan laptop. Petugas dapat melakukan scan barcode melalui aplikasi Android MyISN.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($inspections as $insp): ?>
                  <tr>
                    <td class="pl-4">
                      <div class="font-weight-bold text-dark"><?= date('d/m/Y', strtotime($insp['inspection_date'])) ?></div>
                      <small class="text-muted"><?= date('H:i', strtotime($insp['inspection_date'])) ?> WIB</small>
                    </td>
                    <td>
                      <span class="badge badge-light-dark font-weight-bold px-2 py-1" style="font-size: 12px;">
                        <i class="feather icon-maximize mr-1"></i><?= esc($insp['barcode']) ?>
                      </span>
                      <?php if (!empty($insp['nama_proyek'])): ?>
                        <small class="text-muted d-block mt-1"><i class="feather icon-briefcase mr-1"></i><?= esc($insp['nama_proyek']) ?></small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="font-weight-bold text-primary"><?= esc($insp['nama_template']) ?></div>
                    </td>
                    <td>
                      <div class="font-weight-bold text-dark"><i class="feather icon-user mr-1 text-muted"></i><?= esc($insp['inspected_by_name']) ?></div>
                    </td>
                    <td class="text-center">
                      <span class="badge badge-light-success font-weight-bold px-2 py-1" style="font-size: 12px;">
                        <?= $insp['total_ok'] ?> / <?= $insp['total_items'] ?> OK
                      </span>
                    </td>
                    <td class="text-center">
                      <?php if ($insp['overall_status'] === 'Pass' || $insp['overall_status'] === 'Lolos'): ?>
                        <span class="badge badge-success px-3 py-1 font-weight-bold" style="border-radius: 6px;">Lolos / Ready</span>
                      <?php elseif ($insp['overall_status'] === 'Needs Repair' || $insp['overall_status'] === 'Perlu Servis'): ?>
                        <span class="badge badge-warning px-3 py-1 font-weight-bold" style="border-radius: 6px;">Perlu Servis</span>
                      <?php else: ?>
                        <span class="badge badge-danger px-3 py-1 font-weight-bold" style="border-radius: 6px;">Gagal / Rusak</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-right pr-4">
                      <button type="button" class="btn btn-sm btn-light-primary px-3 shadow-none" style="border-radius: 6px;" onclick="viewInspectionDetail(<?= $insp['id'] ?>)">
                        <i class="feather icon-eye mr-1"></i> Rincian
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal: Detail Pemeriksaan -->
<div class="modal fade" id="modalInspectionDetail" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content" style="border-radius: 16px; border: none;">
      <div class="modal-header border-0 pb-0">
        <div>
          <h5 class="modal-title font-weight-bold" id="detail_title">Rincian Hasil Checklist Laptop</h5>
          <small class="text-muted" id="detail_subtitle"></small>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-4">
        <!-- Summary Card -->
        <div class="p-3 mb-3 rounded" id="detail_summary_card" style="background: #f8fafc; border: 1px solid #e2e8f0;">
          <div class="row">
            <div class="col-md-3">
              <small class="text-muted d-block">Barcode Unit</small>
              <strong id="detail_barcode" class="text-dark" style="font-size: 15px;">-</strong>
            </div>
            <div class="col-md-3">
              <small class="text-muted d-block">Template Proyek</small>
              <strong id="detail_template" class="text-primary">-</strong>
            </div>
            <div class="col-md-3">
              <small class="text-muted d-block">Petugas Pemeriksa</small>
              <strong id="detail_inspector" class="text-dark">-</strong>
            </div>
            <div class="col-md-3 text-right">
              <small class="text-muted d-block">Status Keseluruhan</small>
              <span id="detail_status_badge" class="badge badge-success px-3 py-1 font-weight-bold">-</span>
            </div>
          </div>
          <div class="mt-2 pt-2 border-top" id="detail_notes_area" style="display: none;">
            <small class="text-muted d-block">Catatan Umum / Temuan:</small>
            <span id="detail_notes" class="text-dark font-italic"></span>
          </div>
        </div>

        <h6 class="font-weight-bold text-dark mb-2">Hasil Indikator Checklist:</h6>
        <div class="table-responsive">
          <table class="table table-bordered table-sm mb-0">
            <thead class="bg-light">
              <tr>
                <th style="width: 40px;" class="text-center">#</th>
                <th>Indikator / Item Pengecekan</th>
                <th style="width: 120px;" class="text-center">Kategori</th>
                <th style="width: 110px;" class="text-center">Hasil</th>
                <th>Catatan Temuan</th>
              </tr>
            </thead>
            <tbody id="detail_items_body"></tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-secondary" data-dismiss="modal" style="border-radius: 8px;">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
function viewInspectionDetail(id) {
  fetch('<?= site_url("erp/checklist-templates/inspection_detail/") ?>' + id)
    .then(r => r.json())
    .then(res => {
      if (!res.status) return toastr.error(res.message);

      const insp = res.inspection;
      const details = res.details;

      document.getElementById('detail_subtitle').innerText = 'Tanggal: ' + insp.inspection_date + ' | ID: #' + insp.id;
      document.getElementById('detail_barcode').innerText = insp.barcode;
      document.getElementById('detail_template').innerText = insp.nama_template;
      document.getElementById('detail_inspector').innerText = insp.inspected_by_name;

      const badge = document.getElementById('detail_status_badge');
      if (insp.overall_status === 'Pass' || insp.overall_status === 'Lolos') {
        badge.className = 'badge badge-success px-3 py-1 font-weight-bold';
        badge.innerText = 'Lolos / Ready';
      } else if (insp.overall_status === 'Needs Repair' || insp.overall_status === 'Perlu Servis') {
        badge.className = 'badge badge-warning px-3 py-1 font-weight-bold';
        badge.innerText = 'Perlu Servis';
      } else {
        badge.className = 'badge badge-danger px-3 py-1 font-weight-bold';
        badge.innerText = 'Gagal / Rusak';
      }

      if (insp.catatan_umum && insp.catatan_umum.trim() !== '') {
        document.getElementById('detail_notes_area').style.display = 'block';
        document.getElementById('detail_notes').innerText = insp.catatan_umum;
      } else {
        document.getElementById('detail_notes_area').style.display = 'none';
      }

      const tbody = document.getElementById('detail_items_body');
      tbody.innerHTML = '';

      details.forEach((item, index) => {
        const isOk = item.status_hasil === 'OK';
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td class="text-center font-weight-bold">${index + 1}</td>
          <td><strong>${item.nama_indikator}</strong></td>
          <td class="text-center"><span class="badge badge-light-secondary">${item.kategori || 'Software'}</span></td>
          <td class="text-center">
            ${isOk ? '<span class="badge badge-success px-2 py-1"><i class="feather icon-check mr-1"></i>OK</span>' : '<span class="badge badge-danger px-2 py-1"><i class="feather icon-x mr-1"></i>NOK</span>'}
          </td>
          <td class="${isOk ? 'text-muted' : 'text-danger font-weight-bold'}">${item.catatan_temuan || '-'}</td>
        `;
        tbody.appendChild(tr);
      });

      $('#modalInspectionDetail').modal('show');
    })
    .catch(() => toastr.error('Gagal mengambil rincian data.'));
}
</script>
