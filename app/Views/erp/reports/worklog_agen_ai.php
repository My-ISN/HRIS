<?php
/**
 * Panel "Kinerja Agen AI (hari ini)" — dipasang di halaman Worklog Report ERP.
 *
 * Menampilkan Agen AI ISKOM AI-OS (VPS) sebagai GRID KARTU — sengaja dibuat
 * SEMIRIP mungkin dengan grid kartu staf "Klik Staf Untuk Filter Instan" pada
 * halaman yang sama: kartu berisi avatar/inisial, NAMA (kapital), jumlah tugas
 * + persentase, dan progress bar; kartu bisa diklik untuk membuka rincian tugas.
 *
 * Kelas visual yang dipakai adalah kelas yang SUDAH ADA di halaman ini
 * (.staff-select-card, .staff-mini-avatar, .progress-mini-bar,
 * .progress-mini-fill, .badge-green-subtle, grid .row/.col-*) sehingga tampak
 * identik tanpa menambah gaya/framework baru. CSS tambahan di berkas ini hanya
 * untuk state klik panel ini dan di-scope ke #kinerja_agen_ai_wrapper.
 *
 * Data diambil lewat rute erp/agent-approval/worklog (Controller
 * Erp\AgentApproval::worklog) yang memanggil VPS dari SISI SERVER, sehingga
 * token gateway tidak pernah sampai ke browser. Berkas ini hanya menggambar
 * tampilan; ia tidak menyentuh rute/controller/model/CSS global.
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
<style>
/* Tambahan kecil khusus panel ini (di-scope, tidak menyentuh CSS global/staf). */
#kinerja_agen_ai_wrapper .kai-kartu { cursor: pointer; }
#kinerja_agen_ai_wrapper #kai_detail .kai-detail-row { display: flex; align-items: flex-start; gap: 8px; padding: 5px 0; border-top: 1px dashed #e2e8f0; }
</style>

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
            <small class="text-muted">Klik kartu agen untuk melihat rincian tugas — persentase dihitung dari agen paling produktif hari ini.</small>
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

        <!-- Grid kartu agen AI (gaya & struktur sama dengan kartu staf) -->
        <div id="kai_muatan">
          <div class="text-center text-muted py-4" style="font-size:13px;">
            <i class="feather icon-loader fa-spin mr-1"></i> Memuat kinerja agen AI…
          </div>
        </div>

        <!-- Rincian tugas agen yang dipilih -->
        <div id="kai_detail" style="display:none; margin-top:4px;"></div>

      </div>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  var KAI_URL = '<?= site_url('erp/agent-approval/worklog') ?>';
  var kaiPeringkat = [];   // data agen (hasil urut), dipakai saat kartu diklik
  var kaiTerpilih  = -1;   // indeks kartu agen yang sedang terbuka rinciannya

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

  function keAngka(nilai) {
    var n = parseInt(nilai, 10);
    return (isNaN(n) || n < 0) ? 0 : n;
  }

  // Satu kartu agen — struktur & kelas disamakan dengan kartu staf.
  function kartu(agen, posisi, maxSelesai) {
    var nama    = (agen && agen.nama) ? String(agen.nama) : (agen && agen.agent_id ? String(agen.agent_id) : 'Agen');
    var kode    = (agen && agen.agent_id) ? String(agen.agent_id) : '';
    var selesai = keAngka(agen && agen.selesai);
    var tugas   = (agen && Array.isArray(agen.tugas)) ? agen.tugas : [];

    // Persentase = tugas agen / tugas agen terbanyak hari itu × 100 (agen teratas = 100%).
    var pct = (maxSelesai > 0) ? Math.round((selesai / maxSelesai) * 100) : 0;
    if (pct > 100) { pct = 100; }
    if (pct < 0) { pct = 0; }

    var namaKapital = aman(nama.toUpperCase());
    var inisial     = aman((nama.trim().charAt(0) || 'A').toUpperCase());

    // Medali untuk tiga peringkat teratas.
    var medali = '';
    if (posisi === 0) { medali = '🥇'; }
    else if (posisi === 1) { medali = '🥈'; }
    else if (posisi === 2) { medali = '🥉'; }

    return '<div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 mb-3 kai-kartu-item">' +
      '<div class="staff-select-card kai-kartu" data-kai-idx="' + posisi + '">' +
        '<div class="d-flex align-items-center mb-2">' +
          '<div class="staff-mini-avatar mr-3">' + inisial + '</div>' +
          '<div style="min-width: 0; flex: 1;">' +
            '<div class="d-flex align-items-center justify-content-between">' +
              '<span style="font-size:13px;font-weight:700;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px;" title="' + aman(nama) + '">' + namaKapital + '</span>' +
              (medali ? '<span style="font-size:14px;line-height:1;">' + medali + '</span>' : '') +
            '</div>' +
            (kode ? '<div style="font-size:10.5px;color:#94a3b8;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="' + aman(kode) + '">' + aman(kode) + '</div>' : '') +
            '<div class="d-flex align-items-center justify-content-between mt-1" style="font-size:11.5px;color:#64748b;">' +
              '<span><strong style="color:#2563eb;font-weight:700;">' + selesai + '</strong> tugas</span>' +
              '<span style="font-weight:700;color:#0f172a;">' + pct + '%</span>' +
            '</div>' +
          '</div>' +
        '</div>' +
        '<div class="progress-mini-bar">' +
          '<div class="progress-mini-fill" style="width: ' + pct + '%;"></div>' +
        '</div>' +
      '</div>' +
    '</div>';
  }

  function daftarTugas(tugas) {
    if (!Array.isArray(tugas) || tugas.length === 0) {
      return '<div class="text-muted" style="font-size:11.5px; padding:2px 0;">Tidak ada rincian tugas.</div>';
    }
    var html = '<div class="text-left">';
    for (var i = 0; i < tugas.length; i++) {
      var t      = tugas[i] || {};
      var jam    = t.waktu ? aman(t.waktu) : '--:--';
      var judul  = t.judul ? aman(potong(t.judul, 200)) : '(tanpa judul)';
      var idt    = t.tugas_id ? aman(t.tugas_id) : '';
      html += '<div class="kai-detail-row">' +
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

  function tampilkanDetail(idx) {
    var detail = el('kai_detail');
    if (!detail) { return; }
    var agen = kaiPeringkat[idx];
    if (!agen) { return; }

    var nama  = (agen.nama) ? String(agen.nama) : (agen.agent_id ? String(agen.agent_id) : 'Agen');
    var tugas = Array.isArray(agen.tugas) ? agen.tugas : [];

    detail.innerHTML =
      '<div class="d-flex align-items-center justify-content-between mb-2" style="gap:10px;">' +
        '<strong style="font-size:13px;color:#0f172a;"><i class="feather icon-list mr-1"></i>Rincian tugas — ' + aman(nama.toUpperCase()) +
          ' <span class="badge badge-light-primary ml-1" style="font-size:10.5px;border-radius:6px;">' + tugas.length + ' tugas</span></strong>' +
        '<button type="button" class="btn btn-sm btn-light-primary kai-tutup" style="border-radius:8px;font-size:11px;font-weight:700;padding:3px 10px;">Tutup</button>' +
      '</div>' +
      '<div class="p-3" style="border:1.5px solid #e2e8f0;border-radius:12px;background:#fafcfd;">' + daftarTugas(tugas) + '</div>';
    detail.style.display = 'block';
  }

  function bersihkanDetail() {
    var detail = el('kai_detail');
    if (detail) { detail.style.display = 'none'; detail.innerHTML = ''; }
  }

  function setAktif(idx) {
    var semua = document.querySelectorAll('#kai_muatan .kai-kartu');
    for (var i = 0; i < semua.length; i++) {
      var cocok = (parseInt(semua[i].getAttribute('data-kai-idx'), 10) === idx);
      if (cocok) { semua[i].classList.add('active'); }
      else { semua[i].classList.remove('active'); }
    }
  }

  function gambar(res) {
    var muatan  = el('kai_muatan');
    var badge   = el('kai_badge_hari');
    var ringkas = el('kai_ringkasan');

    kaiTerpilih = -1;
    bersihkanDetail();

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
      return keAngka(b && b.selesai) - keAngka(a && a.selesai);
    });
    kaiPeringkat = peringkat;

    var jumlahAgen  = (typeof res.jumlah_agen === 'number') ? res.jumlah_agen : peringkat.length;
    var totalSelesai = (typeof res.total_selesai === 'number') ? res.total_selesai : 0;
    if (typeof res.total_selesai !== 'number') {
      for (var i = 0; i < peringkat.length; i++) {
        totalSelesai += keAngka(peringkat[i] && peringkat[i].selesai);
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

    // Agen teratas = tugas terbanyak hari itu → jadi pembagi persentase (100%).
    var maxSelesai = keAngka(peringkat[0] && peringkat[0].selesai);

    var html = '<div class="row" id="kai_grid">';
    for (var p = 0; p < peringkat.length; p++) {
      html += kartu(peringkat[p], p, maxSelesai);
    }
    html += '</div>';
    muatan.innerHTML = html;
  }

  function muat() {
    var muatan = el('kai_muatan');
    if (muatan) {
      muatan.innerHTML = '<div class="text-center text-muted py-4" style="font-size:13px;">' +
        '<i class="feather icon-loader fa-spin mr-1"></i> Memuat kinerja agen AI…</div>';
    }
    bersihkanDetail();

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
    if (!ev.target || !ev.target.closest) { return; }

    var segarkan = ev.target.closest('#kinerja_agen_ai_wrapper #kai_refresh');
    if (segarkan) { ev.preventDefault(); muat(); return; }

    var tutup = ev.target.closest('#kinerja_agen_ai_wrapper .kai-tutup');
    if (tutup) {
      ev.preventDefault();
      bersihkanDetail(); setAktif(-1); kaiTerpilih = -1;
      return;
    }

    var kartuEl = ev.target.closest('#kinerja_agen_ai_wrapper .kai-kartu');
    if (!kartuEl) { return; }
    ev.preventDefault();

    var idx = parseInt(kartuEl.getAttribute('data-kai-idx'), 10);
    if (isNaN(idx)) { return; }

    // Klik kartu yang sama saat rinciannya terbuka → tutup.
    if (kaiTerpilih === idx && el('kai_detail') && el('kai_detail').style.display === 'block') {
      bersihkanDetail(); setAktif(-1); kaiTerpilih = -1;
      return;
    }

    kaiTerpilih = idx;
    setAktif(idx);
    tampilkanDetail(idx);
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', muat);
  } else {
    muat();
  }
})();
</script>
<?php endif; ?>
