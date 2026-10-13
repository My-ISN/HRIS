<?php
/**
 * Panel "Pusat Persetujuan Super Admin (Agen AI)" — dipasang di halaman Desk ERP.
 *
 * Menampilkan antrean persetujuan dari ISKOM AI-OS (VPS) lewat gateway HRIS:
 *   - kelompok "Perlu keputusan Bapak"  -> item dengan pemilik = 'owner'
 *   - kelompok "Teknis — Pak Hendry"    -> item dengan pemilik = 'hendry'
 *   - daftar tiket (pending)            -> tiket agen yang menunggu ACC
 *
 * Data diambil dari rute yang sudah ada: erp/agent-approval/pending &
 * erp/agent-approval/decide (Controller Erp\AgentApproval). Token gateway ke VPS
 * tidak pernah sampai ke browser karena controller memanggilnya dari sisi server.
 *
 * Berkas ini hanya menggambar tampilan; ia tidak menyentuh rute/controller/model.
 */

use App\Models\UsersModel;

$session  = \Config\Services::session();
$usession = $session->get('sup_username');

// Hanya Super Admin / pemilik yang boleh melihat panel ini. Pemeriksaan dilakukan
// di sini supaya view ini aman disisipkan dengan satu baris include di index.php
// (tidak ikut tampil untuk staf, pelanggan, atau tamu).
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
        log_message('error', '[agent_approval] gagal cek hak akses panel: ' . $e->getMessage());
        $boleh_panel = false;
    }
}

if ($boleh_panel):
?>
<div class="row mb-4" id="pusat_persetujuan_agen_wrapper">
  <div class="col-12">
    <div class="card" style="border-radius:16px; border:1.5px solid #e2e8f0; box-shadow:0 4px 20px -3px rgba(0,0,0,0.05); background:#ffffff;">

      <!-- Kepala panel -->
      <div class="card-header bg-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between" style="border-bottom:1px solid #f1f5f9; border-radius:16px 16px 0 0; gap:12px;">
        <div class="d-flex align-items-center">
          <div style="width:36px; height:36px; border-radius:10px; background:#eef2ff; color:#4f46e5; display:flex; align-items:center; justify-content:center; margin-right:12px; font-size:17px;">
            <i class="feather icon-cpu"></i>
          </div>
          <div>
            <h5 class="mb-0" style="font-weight:700; color:#1e293b; font-size:15px; letter-spacing:0.3px;">Pusat Persetujuan Super Admin (Agen AI)</h5>
            <small class="text-muted">ACC langsung dari halaman Desk — agen menyusun, Bapak yang memutuskan.</small>
          </div>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
          <span class="badge badge-warning" id="apv_badge_total" style="font-size:12px; border-radius:20px; font-weight:700; padding:6px 14px;">Memuat…</span>
          <button type="button" class="btn btn-sm btn-outline-primary" id="apv_refresh" style="border-radius:8px; font-size:11.5px; font-weight:700;">
            <i class="feather icon-refresh-cw mr-1"></i> Muat ulang
          </button>
        </div>
      </div>

      <div class="card-body py-3 px-4">

        <!-- Baris hasil aksi: sukses / gagal -->
        <div class="alert py-2 px-3 mb-3 d-none" id="apv_status" style="border-radius:8px; font-size:12.5px;"></div>

        <!-- Ringkasan jumlah -->
        <div class="d-flex flex-wrap mb-3" id="apv_ringkasan" style="gap:10px;"></div>

        <!-- Isi: dua kelompok keputusan + daftar tiket -->
        <div id="apv_muatan">
          <div class="text-center text-muted py-4" style="font-size:13px;">
            <i class="feather icon-loader fa-spin mr-1"></i> Memuat antrean persetujuan…
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  var APV_PENDING = '<?= site_url('erp/agent-approval/pending') ?>';
  var APV_DECIDE  = '<?= site_url('erp/agent-approval/decide') ?>';
  var APV_CSRF_NAME = '<?= csrf_token() ?>';
  var APV_CSRF_HASH = '<?= csrf_hash() ?>';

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

  function pesan(jenis, teks) {
    var box = el('apv_status');
    if (!box) { return; }
    box.className = 'alert py-2 px-3 mb-3 ' + (jenis === 'sukses' ? 'alert-success' : (jenis === 'gagal' ? 'alert-danger' : 'alert-info'));
    box.style.borderRadius = '8px';
    box.style.fontSize = '12.5px';
    box.innerHTML = (jenis === 'sukses' ? '<i class="feather icon-check-circle mr-1"></i> ' : (jenis === 'gagal' ? '<i class="feather icon-alert-triangle mr-1"></i> ' : '<i class="feather icon-info mr-1"></i> ')) + aman(teks);
    box.classList.remove('d-none');
    if (window.toastr) {
      try {
        if (jenis === 'sukses') { toastr.success(teks); }
        else if (jenis === 'gagal') { toastr.error(teks); }
        else { toastr.info(teks); }
      } catch (e) { /* toastr opsional */ }
    }
  }

  function kartu(item, jenis) {
    var ringkas = item.summary ? item.summary : (item.task || '');
    var judul   = item.agent_name ? item.agent_name : 'Agen';
    var meta    = [];
    if (item.category) { meta.push(item.category); }
    if (item.approval_id) { meta.push('#' + item.approval_id); }
    if (item.created_at) { meta.push(item.created_at); }

    var html = '<div class="border rounded mb-2 px-3 py-3" style="border-color:#e2e8f0 !important; border-radius:10px !important; background:#ffffff;">' +
      '<div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:12px;">' +
        '<div style="flex:1 1 320px; min-width:260px;">' +
          '<div style="font-weight:700; font-size:13px; color:#1e293b;">' + aman(judul) + '</div>' +
          '<div class="text-muted" style="font-size:11px; margin-top:2px;">' + aman(meta.join(' · ')) + '</div>' +
          '<div style="font-size:13px; color:#334155; white-space:pre-wrap; margin-top:7px; word-break:break-word;">' + aman(potong(ringkas, 600)) + '</div>' +
          (item.next_step ? '<div class="text-muted" style="font-size:11.5px; margin-top:7px;"><i class="feather icon-arrow-right mr-1"></i>Langkah berikut: ' + aman(potong(item.next_step, 240)) + '</div>' : '') +
        '</div>' +
        '<div class="d-flex align-items-center" style="gap:6px; white-space:nowrap;">' +
          '<button type="button" class="btn btn-sm btn-success apv-setujui" data-id="' + aman(item.approval_id) + '" data-jenis="' + aman(jenis) + '" style="border-radius:8px; font-size:11.5px; font-weight:700; padding:6px 14px;">✓ Setujui</button>' +
          '<button type="button" class="btn btn-sm btn-danger apv-tolak" data-id="' + aman(item.approval_id) + '" data-jenis="' + aman(jenis) + '" style="border-radius:8px; font-size:11.5px; font-weight:700; padding:6px 14px;">✗ Tolak</button>' +
        '</div>' +
      '</div>' +
    '</div>';
    return html;
  }

  function kelompok(judul, keterangan, daftar, jenis, kosong) {
    var html = '<div class="mb-3">' +
      '<div class="d-flex flex-wrap align-items-center mb-2" style="gap:8px;">' +
        '<div style="font-weight:700; font-size:13px; color:#1e293b;">' + aman(judul) + '</div>' +
        '<span class="badge ' + (daftar.length > 0 ? 'badge-primary' : 'badge-light text-muted') + '" style="font-size:11px; border-radius:20px; padding:4px 10px;">' + daftar.length + '</span>' +
        (keterangan ? '<small class="text-muted" style="font-size:11px;">' + aman(keterangan) + '</small>' : '') +
      '</div>';

    if (daftar.length === 0) {
      html += '<div class="text-muted" style="font-size:12px; padding:4px 0 0 0;"><i class="feather icon-check-circle text-success mr-1"></i>' + aman(kosong) + '</div>';
    } else {
      for (var i = 0; i < daftar.length; i++) {
        html += kartu(daftar[i], jenis);
      }
    }

    html += '</div>';
    return html;
  }

  function gambar(res) {
    var muatan = el('apv_muatan');
    var total  = el('apv_badge_total');

    if (!res || typeof res !== 'object') {
      total.className = 'badge badge-danger';
      total.textContent = 'Gagal';
      muatan.innerHTML = '<div class="text-danger" style="font-size:13px;">Balasan server tidak dikenali.</div>';
      return;
    }

    if (res.status === 'ERROR' || res.error) {
      total.className = 'badge badge-danger';
      total.textContent = 'Gagal memuat';
      var rincian = aman(res.error || 'Gagal memuat antrean persetujuan.');
      muatan.innerHTML = '<div class="alert alert-danger mb-0 py-2 px-3" style="border-radius:8px; font-size:12.5px;">' +
        '<i class="feather icon-alert-triangle mr-1"></i>' + rincian + '</div>';
      return;
    }

    var tiket = Array.isArray(res.pending) ? res.pending : [];
    var tugas = Array.isArray(res.tugas_pending) ? res.tugas_pending : [];

    var punya_owner  = [];
    var punya_hendry = [];
    var tanpa_pemilik = [];

    for (var i = 0; i < tugas.length; i++) {
      var pemilik = String(tugas[i].pemilik || '').toLowerCase();
      if (pemilik === 'owner') {
        punya_owner.push(tugas[i]);
      } else if (pemilik === 'hendry') {
        punya_hendry.push(tugas[i]);
      } else {
        tanpa_pemilik.push(tugas[i]);
      }
    }

    var hitung_owner  = (typeof res.owner_count === 'number') ? res.owner_count : punya_owner.length;
    var hitung_hendry = (typeof res.hendry_count === 'number') ? res.hendry_count : punya_hendry.length;
    var hitung_tiket  = (typeof res.pending_count === 'number') ? res.pending_count : tiket.length;
    var hitung_total  = punya_owner.length + punya_hendry.length + tanpa_pemilik.length + tiket.length;

    total.className = 'badge ' + (hitung_total > 0 ? 'badge-warning' : 'badge-light-success');
    total.textContent = hitung_total + ' Menunggu Keputusan';

    el('apv_ringkasan').innerHTML =
      '<span class="badge badge-light-primary" style="font-size:11.5px; border-radius:8px; padding:6px 10px; font-weight:600;">Perlu keputusan Bapak: ' + hitung_owner + '</span>' +
      '<span class="badge badge-light-info" style="font-size:11.5px; border-radius:8px; padding:6px 10px; font-weight:600;">Teknis (Pak Hendry): ' + hitung_hendry + '</span>' +
      '<span class="badge badge-light-secondary" style="font-size:11.5px; border-radius:8px; padding:6px 10px; font-weight:600;">Tiket agen: ' + hitung_tiket + '</span>' +
      (tanpa_pemilik.length > 0 ? '<span class="badge badge-light-warning" style="font-size:11.5px; border-radius:8px; padding:6px 10px; font-weight:600;">Tanpa penanda pemilik: ' + tanpa_pemilik.length + '</span>' : '');

    var html = '';

    html += kelompok('Perlu keputusan Bapak', 'Menunggu ACC Owner', punya_owner, 'tugas',
      'Tidak ada tugas yang menunggu keputusan Bapak saat ini.');

    html += kelompok('Teknis — Pak Hendry', 'Ditangani Divisi IT / teknis', punya_hendry, 'tugas',
      'Tidak ada tugas teknis yang menunggu saat ini.');

    if (tanpa_pemilik.length > 0) {
      html += kelompok('Belum berlabel pemilik', 'Antrean tanpa penanda pemilik dari server', tanpa_pemilik, 'tugas',
        'Tidak ada.');
    }

    html += kelompok('Tiket (persetujuan agen)', 'Tiket agen AI yang menunggu ACC', tiket, 'tiket',
      'Tidak ada tiket yang menunggu ACC saat ini.');

    muatan.innerHTML = html;
  }

  function muat() {
    var muatan = el('apv_muatan');
    if (muatan) {
      muatan.innerHTML = '<div class="text-center text-muted py-4" style="font-size:13px;">' +
        '<i class="feather icon-loader fa-spin mr-1"></i> Memuat antrean persetujuan…</div>';
    }

    fetch(APV_PENDING, {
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
        if (el('apv_badge_total')) {
          el('apv_badge_total').className = 'badge badge-danger';
          el('apv_badge_total').textContent = 'Gagal';
        }
        if (muatan) {
          muatan.innerHTML = '<div class="alert alert-danger mb-0 py-2 px-3" style="border-radius:8px; font-size:12.5px;">' +
            '<i class="feather icon-alert-triangle mr-1"></i>Gagal memuat antrean persetujuan: ' + aman(err && err.message ? err.message : 'tidak diketahui') +
            '<br><small>Coba lagi sebentar lagi, atau hubungi Divisi IT bila tetap gagal.</small></div>';
        }
      });
  }

  function putuskan(id, action, tombol) {
    if (!id) {
      pesan('gagal', 'ID persetujuan kosong, keputusan tidak dikirim.');
      return;
    }

    var teksAsal = tombol ? tombol.innerHTML : '';
    if (tombol) { tombol.disabled = true; tombol.innerHTML = 'Memproses…'; }

    // Catatan penting: controller Erp\AgentApproval::decide() membaca data lewat
    // $this->request->getPost(), dan pada CodeIgniter 4.1.3 getPost() hanya membaca
    // $_POST (badan JSON tidak otomatis di-parse). Karena rute & controller tidak boleh
    // diubah, isi permintaan dikirim sebagai form-urlencoded dengan field yang sama
    // persis: approval_id, action, decided_by. Bila controller kelak membaca JSON,
    // cukup ganti blok body ini.
    var badan = new URLSearchParams();
    badan.append('approval_id', id);
    badan.append('action', action);
    badan.append('decided_by', 'owner_iskom');
    if (APV_CSRF_NAME) { badan.append(APV_CSRF_NAME, APV_CSRF_HASH); }

    fetch(APV_DECIDE, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': APV_CSRF_HASH
      },
      body: badan.toString(),
      credentials: 'same-origin'
    })
      .then(function (r) {
        return r.text().then(function (teks) {
          var data = null;
          try { data = JSON.parse(teks); } catch (e) { data = null; }
          if (!r.ok && data === null) {
            throw new Error('HTTP ' + r.status);
          }
          return { ok: r.ok, http: r.status, data: data, teks: teks };
        });
      })
      .then(function (hasil) {
        var data = hasil.data || {};
        var sukses = hasil.ok && (data.status === 'SUCCESS' || data.status === 'success' || data.status === 'OK');
        if (sukses) {
          var tanda = (data.decision === 'APPROVED') ? 'disetujui (ACC)' : 'ditolak';
          pesan('sukses', 'Keputusan terkirim: ' + id + ' ' + tanda + '. Daftar dimuat ulang.');
        } else {
          var galat = data.error || data.message || (hasil.teks ? potong(hasil.teks, 300) : 'Balasan kosong');
          pesan('gagal', 'Gagal memproses ' + id + ' (HTTP ' + hasil.http + '): ' + galat);
        }
      })
      .catch(function (err) {
        pesan('gagal', 'Tidak bisa menghubungi server untuk ' + id + ': ' + (err && err.message ? err.message : 'tidak diketahui'));
      })
      .then(function () {
        if (tombol) { tombol.disabled = false; tombol.innerHTML = teksAsal; }
        muat();
      });
  }

  document.addEventListener('click', function (ev) {
    var tombol = ev.target && ev.target.closest ? ev.target.closest('.apv-setujui, .apv-tolak') : null;
    if (!tombol) { return; }
    ev.preventDefault();
    var id = tombol.getAttribute('data-id');
    if (tombol.classList.contains('apv-setujui')) {
      putuskan(id, 'APPROVED', tombol);
    } else {
      var ya = window.confirm('Tolak ' + id + '?\nAgen akan menghentikan pekerjaan ini.');
      if (ya) { putuskan(id, 'REJECTED', tombol); }
    }
  });

  var tombolMuatUlang = el('apv_refresh');
  if (tombolMuatUlang) {
    tombolMuatUlang.addEventListener('click', function () { muat(); });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', muat);
  } else {
    muat();
  }
})();
</script>
<?php endif; ?>
