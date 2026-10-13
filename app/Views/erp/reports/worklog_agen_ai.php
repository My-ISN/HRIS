<?php
/**
 * Panel "Kinerja Agen AI (hari ini)" — dipasang di halaman Worklog Report ERP.
 *
 * Menampilkan peringkat Agen AI ISKOM AI-OS (VPS) berdasarkan jumlah tugas yang
 * selesai hari ini — paling banyak di atas — memakai NAMA agen (bukan kode
 * AGENT-XXX-01). Data diambil lewat rute erp/agent-approval/worklog
 * (Controller Erp\AgentApproval::worklog) yang memanggil VPS dari SISI SERVER,
 * sehingga token gateway tidak pernah sampai ke browser.
 *
 * Berkas ini hanya menggambar tampilan; ia tidak menyentuh rute/controller/model.
 * Aman disisipkan dengan satu baris include karena pemeriksaan hak akses ada di
 * dalam berkas ini (hanya Super Admin / staff role 1).
 */

use App\Models\UsersModel;

$session  = \Config\Services::session();
$usession = $session->get('sup_username');

// Hanya Super Admin / pemilik yang boleh melihat panel ini — sama seperti panel
// persetujuan. Staf biasa, pelanggan, dan tamu tidak dirender.
$boleh_panel = false;
if (!empty($usession['sup_user_id'])) {
    try {
        $UsersModel = new UsersModel();
        $pengguna   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $utype      = $pengguna['user_type'] ?? '';
        $urole      = (int) ($pengguna['user_role_id'] ?? 0);
        $boleh_panel = in_array($utype, ['company', 'super_user', 'superadmin', 'super_admin'], true)
            || ($utype === 'staff' && $urole === 1);
    } catch (\Throwable $e) {
        log_message('error', '[worklog_agen_ai] gagal cek hak akses panel: ' . $e->getMessage());
        $boleh_panel = false;
    }
}

if ($boleh_panel):
?>
<div class="row mb-3" id="kinerja_agen_ai_wrapper">
  <div class="col-12">
    <div class="card" style="border-radius:12px; border:1.5px solid #e2e8f0; box-shadow:0 1px 4px rgba(0,0,0,.06); background:#ffffff;">

      <!-- Kepala panel -->
      <div class="card-header bg-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between" style="border-bottom:1px solid #f1f5f9; border-radius:12px 12px 0 0; gap:12px;">
        <div class="d-flex align-items-center">
          <div style="width:36px; height:36px; border-radius:10px; background:#eef2ff; color:#4f46e5; display:flex; align-items:center; justify-content:center; margin-right:12px; font-size:17px;">
            <i class="feather icon-cpu"></i>
          </div>
          <div>
            <h5 class="mb-0" style="font-weight:700; color:#1a202c; font-size:15px; letter-spacing:0.3px;">Kinerja Agen AI (hari ini)</h5>
            <small class="text-muted">Peringkat agen berdasarkan tugas yang selesai — paling banyak di atas.</small>
          </div>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
          <span class="badge badge-light-primary" id="kai_badge_hari" style="font-size:11.5px; border-radius:20px; font-weight:700; padding:6px 14px;">Memuat…</span>
          <button type="button" class="btn btn-sm btn-outline-primary" id="kai_refresh" style="border-radius:8px; font-size:11.5px; font-weight:700;">
            <i class="feather icon-refresh-cw mr-1"></i> Muat ulang
          </button>
        </div>
      </div>

      <div class="card-body py-3 px-4">

        <!-- Ringkasan jumlah agen + total tugas selesai -->
        <div class="d-flex flex-wrap mb-3" id="kai_ringkasan" style="gap:10px;"></div>

        <!-- Isi tabel peringkat agen -->
        <div id="kai_muatan">
          <div class="text-center text-muted py-4" style="font-size:13px;">
            <i class="feather icon-loader fa-spin mr-1"></i> Memuat kinerja agen AI…
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  var KAI_URL = '<?= site_url('erp/agent-approval/worklog') ?>';

  function el(id) { return document.getElementById(id); }

  function aman(teks) {
    return String(teks === null || teks === undefined ? '' : teks)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function potong(teks, batas) {
    var t = String(teks === null || teks === undefined ? '' : teks);
    return t.length > batas ? t.substring(0, batas) + '…' : t;
  }

  function daftarTugas(tugas, idx) {
    if (!Array.isArray(tugas) || tugas.length === 0) {
      return '<div class="text-muted" style="font-size:11.5px; padding:2px 0 0 0;">Tidak ada rincian tugas.</div>';
    }
    var html = '<div class="text-left" style="margin-top:6px;">';
    for (var i = 0; i < tugas.length; i++) {
      var t = tugas[i] || {};
      var jam = t.waktu ? aman(t.waktu) : '--:--';
      var judul = t.judul ? aman(potong(t.judul, 160)) : '(tanpa judul)';
      var idt = t.tugas_id ? aman(t.tugas_id) : '';
      html += '<div class="d-flex align-items-start" style="gap:8px; padding:4px 0; border-top:1px dashed #e2e8f0;">' +
        '<span class="badge-slate-subtle" style="white-space:nowrap;">' + jam + '</span>' +
        '<span style="font-size:12px; color:#334155; word-break:break-word;">' +
          judul +
          (idt ? ' <span style="color:#94a3b8; font-size:10.5px; font-weight:600;">#' + idt + '</span>' : '') +
        '</span>' +
      '</div>';
    }
    html += '</div>';
    return html;
  }

  function baris(agen, posisi) {
    var nama   = agen && agen.nama ? agen.nama : (agen && agen.agent_id ? agen.agent_id : 'Agen');
    var kode   = agen && agen.agent_id ? agen.agent_id : '';
    var selesai = parseInt(agen && agen.selesai, 10);
    if (isNaN(selesai) || selesai < 0) { selesai = 0; }
    var tugas  = (agen && Array.isArray(agen.tugas)) ? agen.tugas : [];

    // Medali untuk tiga peringkat teratas.
    var medali = '';
    if (posisi === 1) { medali = '🥇'; }
    else if (posisi === 2) { medali = '🥈'; }
    else if (posisi === 3) { medali = '🥉'; }

    var html = '<tr class="kai-baris" style="border-bottom:1px solid #f1f5f9;">' +
      '<td class="text-center align-middle" style="width:56px; font-weight:800; color:#2563eb; font-size:14px;">' +
        medali + (medali ? '<div style="font-size:10px; color:#94a3b8; font-weight:700;">#' + posisi + '</div>' : '#' + posisi) +
      '</td>' +
      '<td class="align-middle">' +
        '<div style="font-weight:700; color:#0f172a; font-size:13.5px;">' + aman(nama) + '</div>' +
        (kode ? '<div style="font-size:10.5px; color:#94a3b8; font-weight:600;">' + aman(kode) + '</div>' : '') +
      '</td>' +
      '<td class="text-center align-middle" style="width:120px;">' +
        '<span class="badge-green-subtle" style="font-size:11.5px; padding:4px 10px;">' + selesai + ' selesai</span>' +
      '</td>' +
      '<td class="align-middle" style="width:120px;">' +
        (tugas.length > 0
          ? '<button type="button" class="btn btn-sm btn-light-primary kai-toggle" data-jumlah="' + tugas.length + '" style="border-radius:8px; font-size:11px; font-weight:700; padding:4px 10px;">Lihat ' + tugas.length + ' tugas</button>'
          : '<span class="text-muted" style="font-size:11.5px;">—</span>') +
      '</td>' +
    '</tr>';

    html += '<tr class="kai-detail" style="display:none; background:#fafcfd;">' +
      '<td></td>' +
      '<td colspan="3" style="padding:4px 8px 10px 8px;">' + daftarTugas(tugas) + '</td>' +
    '</tr>';

    return html;
  }

  function gambar(res) {
    var muatan = el('kai_muatan');
    var badge  = el('kai_badge_hari');
    var ringkas = el('kai_ringkasan');

    if (!res || typeof res !== 'object') {
      badge.className = 'badge badge-danger';
      badge.textContent = 'Gagal';
      muatan.innerHTML = '<div class="text-danger" style="font-size:13px;">Balasan server tidak dikenali.</div>';
      return;
    }

    if (res.status === 'ERROR' || res.error) {
      badge.className = 'badge badge-danger';
      badge.textContent = 'Gagal memuat';
      muatan.innerHTML = '<div class="alert alert-danger mb-0 py-2 px-3" style="border-radius:8px; font-size:12.5px;">' +
        '<i class="feather icon-alert-triangle mr-1"></i>' + aman(res.error || 'Gagal memuat kinerja agen AI.') + '</div>';
      return;
    }

    var peringkat = Array.isArray(res.peringkat) ? res.peringkat.slice() : [];

    // Server sudah mengurutkan, tapi urutkan ulang sebagai jaminan: paling banyak di atas.
    peringkat.sort(function (a, b) {
      var sa = parseInt(a && a.selesai, 10); if (isNaN(sa)) { sa = 0; }
      var sb = parseInt(b && b.selesai, 10); if (isNaN(sb)) { sb = 0; }
      return sb - sa;
    });

    var jumlahAgen = (typeof res.jumlah_agen === 'number') ? res.jumlah_agen : peringkat.length;
    var totalSelesai = (typeof res.total_selesai === 'number') ? res.total_selesai : 0;
    if (typeof res.total_selesai !== 'number') {
      for (var i = 0; i < peringkat.length; i++) {
        var s = parseInt(peringkat[i] && peringkat[i].selesai, 10);
        if (!isNaN(s)) { totalSelesai += s; }
      }
    }

    badge.className = 'badge badge-light-primary';
    badge.textContent = 'Hari ini' + (res.tanggal ? ' · ' + res.tanggal : '');

    ringkas.innerHTML =
      '<span class="badge badge-light-primary" style="font-size:11.5px; border-radius:8px; padding:6px 10px; font-weight:600;">' + jumlahAgen + ' Agen aktif</span>' +
      '<span class="badge badge-light-success" style="font-size:11.5px; border-radius:8px; padding:6px 10px; font-weight:600;">' + totalSelesai + ' Tugas selesai</span>';

    if (peringkat.length === 0) {
      muatan.innerHTML = '<div class="text-center text-muted py-4" style="font-size:13px;">' +
        '<i class="feather icon-inbox mr-1"></i> Belum ada tugas agen yang selesai hari ini.</div>';
      return;
    }

    var html = '<div class="table-responsive">' +
      '<table class="table table-sm mb-0" style="font-size:13px;">' +
        '<thead>' +
          '<tr style="border-bottom:1.5px solid #e2e8f0;">' +
            '<th class="text-center" style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">Peringkat</th>' +
            '<th style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">Nama Agen</th>' +
            '<th class="text-center" style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">Tugas Selesai</th>' +
            '<th style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">Rincian</th>' +
          '</tr>' +
        '</thead>' +
        '<tbody>';

    for (var p = 0; p < peringkat.length; p++) {
      html += baris(peringkat[p], p + 1);
    }

    html += '</tbody></table></div>';
    muatan.innerHTML = html;
  }

  function muat() {
    var muatan = el('kai_muatan');
    if (muatan) {
      muatan.innerHTML = '<div class="text-center text-muted py-4" style="font-size:13px;">' +
        '<i class="feather icon-loader fa-spin mr-1"></i> Memuat kinerja agen AI…</div>';
    }

    fetch(KAI_URL, {
      method: 'GET',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    })
      .then(function (r) {
        return r.text().then(function (teks) {
          var data = null;
          try { data = JSON.parse(teks); } catch (e) { data = null; }
          if (!r.ok) {
            throw new Error('HTTP ' + r.status + (data && data.error ? ' — ' + data.error : ''));
          }
          return data;
        });
      })
      .then(function (data) {
        if (!data) {
          throw new Error('Balasan server tidak dapat dibaca sebagai JSON.');
        }
        gambar(data);
      })
      .catch(function (err) {
        if (el('kai_badge_hari')) {
          el('kai_badge_hari').className = 'badge badge-danger';
          el('kai_badge_hari').textContent = 'Gagal';
        }
        if (muatan) {
          muatan.innerHTML = '<div class="alert alert-danger mb-0 py-2 px-3" style="border-radius:8px; font-size:12.5px;">' +
            '<i class="feather icon-alert-triangle mr-1"></i>Gagal memuat kinerja agen AI: ' + aman(err && err.message ? err.message : 'tidak diketahui') +
            '<br><small>Coba lagi sebentar lagi, atau hubungi Divisi IT bila tetap gagal.</small></div>';
        }
      });
  }

  document.addEventListener('click', function (ev) {
    var tombol = ev.target && ev.target.closest ? ev.target.closest('.kai-toggle') : null;
    var segarkan = ev.target && ev.target.closest ? ev.target.closest('#kai_refresh') : null;
    if (segarkan) { ev.preventDefault(); muat(); return; }
    if (!tombol) { return; }
    ev.preventDefault();
    var tr = tombol.closest('tr');
    var detail = tr ? tr.nextElementSibling : null;
    if (detail && detail.classList.contains('kai-detail')) {
      var tampil = detail.style.display !== 'none';
      detail.style.display = tampil ? 'none' : 'table-row';
      var jumlah = tombol.getAttribute('data-jumlah') || '';
      tombol.textContent = tampil ? ('Lihat ' + jumlah + ' tugas') : 'Sembunyikan';
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', muat);
  } else {
    muat();
  }
})();
</script>
<?php endif; ?>
