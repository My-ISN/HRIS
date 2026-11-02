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

// Hanya Super Admin / pemilik / staf berwenang yang boleh melihat panel ini. Pemeriksaan dilakukan
// di sini supaya view ini aman disisipkan dengan satu baris include di index.php
// (tidak ikut tampil untuk staf, pelanggan, atau tamu tanpa hak akses).
$boleh_panel = false;
if (!empty($usession['sup_user_id'])) {
    try {
        $userId = (int) $usession['sup_user_id'];
        if ($userId > 0) {
            $UsersModel = new UsersModel();
            $pengguna   = $UsersModel->where('user_id', $userId)->first();
            if ($pengguna) {
                $utype    = strtolower(trim((string)($pengguna['user_type'] ?? '')));
                $username = strtolower(trim((string)($pengguna['username'] ?? '')));
                $email    = strtolower(trim((string)($pengguna['email'] ?? '')));
                $urole    = (int)($pengguna['user_role_id'] ?? 0);

                if (in_array($utype, ['company', 'super_user', 'superadmin', 'super_admin'], true)) {
                    $boleh_panel = true;
                } elseif ($userId === 152 || $username === 'ridwan' || $email === 'ridwanlabscosde@gmail.com') {
                    $boleh_panel = true;
                } elseif ($urole === 1) {
                    $boleh_panel = true;
                } elseif ($urole > 0) {
                    $db = \Config\Database::connect();
                    $role = $db->table('ci_staff_roles')->where('role_id', $urole)->get()->getRowArray();
                    if ($role) {
                        $roleAccess = (string)($role['role_access'] ?? '');
                        $roleResourcesRaw = (string)($role['role_resources'] ?? '');
                        if ($roleAccess === '1' || strtolower(trim($roleResourcesRaw)) === 'all') {
                            $boleh_panel = true;
                        } else {
                            $roleName = strtolower(trim((string)($role['role_name'] ?? '')));
                            if (strpos($roleName, 'super admin') !== false || strpos($roleName, 'strategic') !== false || strpos($roleName, 'owner') !== false) {
                                $boleh_panel = true;
                            } else {
                                $resources = array_filter(array_map('trim', explode(',', strtolower($roleResourcesRaw))));
                                $allowedResources = ['agent_approvals', 'agent_approval', 'ai_bots', 'ai_assistant', 'approval', 'mobile_agent_approval'];
                                if (!empty(array_intersect($allowedResources, $resources))) {
                                    $boleh_panel = true;
                                }
                            }
                        }
                    }
                }
            }
        }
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

<!-- Modal Konfirmasi Persetujuan Agen AI ala Android ISKOM -->
<div class="modal fade" id="modal_agent_approval_confirm" tabindex="-1" role="dialog" aria-labelledby="modal_agent_approval_confirm_title" aria-hidden="true" style="z-index: 1060;">
  <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 480px;">
    <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 12px 36px rgba(0,0,0,0.18); overflow: hidden;">
      <div class="modal-body p-4">
        <!-- Header row with icon & title -->
        <div class="d-flex align-items-center mb-3">
          <div id="modal_agent_approval_icon_box" style="width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-right: 12px; background: rgba(16, 185, 129, 0.15);">
            <i class="feather icon-check-circle" id="modal_agent_approval_icon" style="font-size: 24px; color: #10b981;"></i>
          </div>
          <div>
            <h5 id="modal_agent_approval_confirm_title" class="mb-0" style="font-size: 17px; font-weight: 700; color: #10b981;">Konfirmasi Setujui (ACC)</h5>
          </div>
        </div>

        <!-- Subtitle question -->
        <p id="modal_agent_approval_subtitle" class="text-muted mb-3" style="font-size: 13.5px; line-height: 1.45;">
          Apakah Anda yakin ingin menyetujui (ACC) permohonan ini?
        </p>

        <!-- Summary Info Box (Android style) -->
        <div class="p-3 mb-3" style="background-color: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 10px;">
          <div class="d-flex align-items-center mb-2">
            <span id="modal_agent_approval_id" style="background-color: rgba(249, 115, 22, 0.15); color: #ea580c; font-family: monospace; font-weight: 700; font-size: 11.5px; padding: 2px 8px; border-radius: 6px; letter-spacing: 0.3px;">#ID</span>
            <span id="modal_agent_approval_agent" class="ml-2 font-weight-bold text-dark" style="font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Agen</span>
          </div>
          <div id="modal_agent_approval_summary" style="font-size: 12.5px; color: #374151; font-weight: 500; line-height: 1.45; word-break: break-word; max-height: 80px; overflow-y: auto;">
            Deskripsi permohonan...
          </div>
        </div>

        <!-- Textarea Catatan -->
        <div class="form-group mb-0">
          <label id="modal_agent_approval_reason_label" for="modal_agent_approval_reason" style="font-size: 12.5px; font-weight: 600; color: #4b5563; margin-bottom: 6px;">Catatan Persetujuan (Opsional)</label>
          <textarea id="modal_agent_approval_reason" class="form-control" rows="2" style="border-radius: 10px; font-size: 13px; border: 1px solid #d1d5db; resize: none; contain: layout paint;" placeholder="Contoh: Lanjut merge ke branch main" spellcheck="false" autocomplete="off"></textarea>
        </div>
      </div>

      <!-- Footer Buttons -->
      <div class="modal-footer px-4 py-3 bg-light d-flex justify-content-end" style="border-top: 1px solid #f1f5f9; gap: 8px;">
        <button type="button" class="btn btn-secondary px-3" data-dismiss="modal" id="modal_agent_approval_btn_batal" style="border-radius: 8px; font-size: 12.5px; font-weight: 600;">Batal</button>
        <button type="button" id="modal_agent_approval_btn_submit" class="btn btn-success px-4" style="border-radius: 8px; font-size: 12.5px; font-weight: 700; background-color: #10b981; border-color: #10b981;">
          ✓ Ya, Setujui
        </button>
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

  // --- Pagination (murni sisi tampilan, tidak menyentuh server) --------------
  // Jumlah item per halaman, bisa diubah lewat pilihan 10 / 25 / 50.
  var APV_PER_DEFAULT = 10;
  var APV_PER = APV_PER_DEFAULT;
  // Halaman aktif per kelompok; sengaja disimpan di luar fungsi gambar() supaya
  // posisi halaman tetap terjaga setelah "Muat ulang" atau setelah ACC/Tolak.
  var APV_HAL = { owner: 1, hendry: 1, tanpa: 1, tiket: 1 };
  // Data terakhir dari server, dipakai untuk menggambar ulang saat pindah halaman
  // (tanpa perlu fetch ulang ke server).
  var APV_DATA = null;

  function jmlHalaman(total, per) {
    if (total <= 0) { return 1; }
    return Math.max(1, Math.ceil(total / per));
  }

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
          '<button type="button" class="btn btn-sm btn-success apv-setujui" data-id="' + aman(item.approval_id) + '" data-jenis="' + aman(jenis) + '" data-agent="' + aman(judul) + '" data-title="' + aman(ringkas) + '" style="border-radius:8px; font-size:11.5px; font-weight:700; padding:6px 14px;">✓ Setujui</button>' +
          '<button type="button" class="btn btn-sm btn-danger apv-tolak" data-id="' + aman(item.approval_id) + '" data-jenis="' + aman(jenis) + '" data-agent="' + aman(judul) + '" data-title="' + aman(ringkas) + '" style="border-radius:8px; font-size:11.5px; font-weight:700; padding:6px 14px;">✗ Tolak</button>' +
        '</div>' +
      '</div>' +
    '</div>';
    return html;
  }

  /**
   * Bilah navigasi halaman sebuah kelompok.
   * Hanya digambar bila isi kelompok lebih dari satu halaman; kalau tidak, kosong.
   */
  function bilahHalaman(kunci, total, hal, per) {
    if (total <= per) { return ''; }

    var jml   = jmlHalaman(total, per);
    var dari  = (hal - 1) * per + 1;
    var sampai = Math.min(hal * per, total);
    var gaya  = 'border-radius:8px; font-size:11.5px; font-weight:700; padding:5px 12px;';

    var html = '<div class="d-flex flex-wrap align-items-center justify-content-between mt-2 pt-2" style="gap:8px; border-top:1px solid #f1f5f9;">' +
      '<small class="text-muted" style="font-size:11.5px;">Menampilkan ' + dari + '–' + sampai + ' dari ' + total + '</small>' +
      '<div class="d-flex flex-wrap align-items-center" style="gap:6px;">' +
        '<button type="button" class="btn btn-sm btn-outline-secondary apv-hal" data-kunci="' + aman(kunci) + '" data-arah="prev"' + (hal <= 1 ? ' disabled' : '') + ' style="' + gaya + '">‹ Sebelumnya</button>';

    // Nomor halaman (jendela ringkas 5 angka) memakai gaya pagination Bootstrap tema Desk.
    var dariHal   = Math.max(1, hal - 2);
    var sampaiHal = Math.min(jml, dariHal + 4);
    dariHal       = Math.max(1, sampaiHal - 4);

    html += '<ul class="pagination pagination-sm mb-0" style="gap:4px;">';
    for (var h = dariHal; h <= sampaiHal; h++) {
      html += '<li class="page-item' + (h === hal ? ' active' : '') + '">' +
        '<a class="page-link apv-hal" href="#" data-kunci="' + aman(kunci) + '" data-hal="' + h + '" style="border-radius:8px; font-size:11.5px; padding:4px 10px;">' + h + '</a>' +
        '</li>';
    }
    html += '</ul>';

    html += '<button type="button" class="btn btn-sm btn-outline-secondary apv-hal" data-kunci="' + aman(kunci) + '" data-arah="next"' + (hal >= jml ? ' disabled' : '') + ' style="' + gaya + '">Berikutnya ›</button>' +
        '<span class="text-muted" style="font-size:11.5px; font-weight:600; padding-left:4px;">Halaman ' + hal + ' dari ' + jml + '</span>' +
      '</div>' +
    '</div>';

    return html;
  }

  function kelompok(judul, keterangan, daftar, jenis, kosong, kunci) {
    var total = daftar.length;
    var jml   = jmlHalaman(total, APV_PER);
    var hal   = parseInt(APV_HAL[kunci], 10) || 1;

    // Kalau item berkurang (mis. setelah ACC) sampai halaman aktif kosong,
    // mundur ke halaman terakhir yang masih berisi.
    if (hal > jml) { hal = jml; }
    if (hal < 1) { hal = 1; }
    APV_HAL[kunci] = hal;

    var html = '<div class="mb-3" id="apv_kelompok_' + aman(kunci) + '">' +
      '<div class="d-flex flex-wrap align-items-center mb-2" style="gap:8px;">' +
        '<div style="font-weight:700; font-size:13px; color:#1e293b;">' + aman(judul) + '</div>' +
        '<span class="badge ' + (total > 0 ? 'badge-primary' : 'badge-light text-muted') + '" style="font-size:11px; border-radius:20px; padding:4px 10px;">' + total + '</span>' +
        (keterangan ? '<small class="text-muted" style="font-size:11px;">' + aman(keterangan) + '</small>' : '') +
      '</div>';

    if (total === 0) {
      html += '<div class="text-muted" style="font-size:12px; padding:4px 0 0 0;"><i class="feather icon-check-circle text-success mr-1"></i>' + aman(kosong) + '</div>';
    } else {
      var mulai  = (hal - 1) * APV_PER;
      var irisan = daftar.slice(mulai, mulai + APV_PER);
      for (var i = 0; i < irisan.length; i++) {
        html += kartu(irisan[i], jenis);
      }
      html += bilahHalaman(kunci, total, hal, APV_PER);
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

    // Simpan data terakhir supaya pindah halaman cukup menggambar ulang di sisi klien.
    APV_DATA = res;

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

    // Owner (2 Nov 2026): approval TERBARU harus tampil paling atas. Dulu urutannya
    // mengikuti kelompok (tugas dulu, tiket belakang), jadi ACC yang baru masuk bisa
    // tenggelam di bawah ratusan tiket lama. Sekarang isi tiap kelompok diurutkan
    // terbaru-dulu, lalu kelompok yang punya approval terbaru dinaikkan ke atas.
    function waktuItem(item) {
      var teks = String((item && item.created_at) || '').trim();
      // Tanggal saja (mis. "2026-11-02") dibaca sebagai tengah malam waktu lokal,
      // bukan UTC, supaya sebanding dengan "2026-11-02 06:40:42".
      if (/^\d{4}-\d{2}-\d{2}$/.test(teks)) { teks = teks + 'T00:00:00'; }
      else { teks = teks.replace(' ', 'T'); }
      var t = Date.parse(teks);
      return isNaN(t) ? 0 : t;
    }
    function urutTerbaru(daftar) {
      return daftar.slice().sort(function (a, b) { return waktuItem(b) - waktuItem(a); });
    }

    punya_owner   = urutTerbaru(punya_owner);
    punya_hendry  = urutTerbaru(punya_hendry);
    tanpa_pemilik = urutTerbaru(tanpa_pemilik);
    tiket         = urutTerbaru(tiket);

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
      (tanpa_pemilik.length > 0 ? '<span class="badge badge-light-warning" style="font-size:11.5px; border-radius:8px; padding:6px 10px; font-weight:600;">Tanpa penanda pemilik: ' + tanpa_pemilik.length + '</span>' : '') +
      '<span class="d-inline-flex align-items-center" style="gap:6px; margin-left:auto;">' +
        '<small class="text-muted" style="font-size:11.5px;">Per halaman</small>' +
        '<select id="apv_per" class="form-control form-control-sm" style="border-radius:8px; font-size:11.5px; height:auto; padding:4px 8px; width:auto;">' +
          '<option value="10"' + (APV_PER === 10 ? ' selected' : '') + '>10</option>' +
          '<option value="25"' + (APV_PER === 25 ? ' selected' : '') + '>25</option>' +
          '<option value="50"' + (APV_PER === 50 ? ' selected' : '') + '>50</option>' +
        '</select>' +
      '</span>';

    var html = '';

    // Susun kelompok lalu urutkan: kelompok dengan approval terbaru tampil paling atas.
    var bagian = [
      { judul: 'Perlu keputusan Bapak', ket: 'Menunggu ACC Owner', data: punya_owner, jenis: 'tugas',
        kosong: 'Tidak ada tugas yang menunggu keputusan Bapak saat ini.', kunci: 'owner' },
      { judul: 'Teknis — Pak Hendry', ket: 'Ditangani Divisi IT / teknis', data: punya_hendry, jenis: 'tugas',
        kosong: 'Tidak ada tugas teknis yang menunggu saat ini.', kunci: 'hendry' }
    ];

    if (tanpa_pemilik.length > 0) {
      bagian.push({ judul: 'Belum berlabel pemilik', ket: 'Antrean tanpa penanda pemilik dari server',
        data: tanpa_pemilik, jenis: 'tugas', kosong: 'Tidak ada.', kunci: 'tanpa' });
    }

    bagian.push({ judul: 'Tiket (persetujuan agen)', ket: 'Tiket agen AI yang menunggu ACC', data: tiket,
      jenis: 'tiket', kosong: 'Tidak ada tiket yang menunggu ACC saat ini.', kunci: 'tiket' });

    bagian.sort(function (a, b) {
      var wa = a.data.length ? waktuItem(a.data[0]) : -1;
      var wb = b.data.length ? waktuItem(b.data[0]) : -1;
      return wb - wa;
    });

    for (var g = 0; g < bagian.length; g++) {
      html += kelompok(bagian[g].judul, bagian[g].ket, bagian[g].data, bagian[g].jenis,
        bagian[g].kosong, bagian[g].kunci);
    }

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

  function putuskan(id, action, tombol, reason) {
    if (!id) {
      pesan('gagal', 'ID persetujuan kosong, keputusan tidak dikirim.');
      return;
    }

    var teksAsal = tombol ? tombol.innerHTML : '';
    if (tombol) { tombol.disabled = true; tombol.innerHTML = '<i class="feather icon-loader fa-spin mr-1"></i>Memproses…'; }

    var badan = new URLSearchParams();
    badan.append('approval_id', id);
    badan.append('action', action);
    badan.append('reason', reason || '');
    badan.append('note', reason || '');
    badan.append('catatan', reason || '');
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
          if (reason) {
            tanda += ' (Catatan: ' + reason + ')';
          }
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

  function agentPutuskan(id, action, $btn, reason) {
    var tombol = ($btn && $btn[0]) ? $btn[0] : $btn;
    putuskan(id, action, tombol, reason);
  }

  var currentConfirmId = null;
  var currentConfirmAction = null;
  var currentConfirmBtn = null;

  function findItem(id) {
    if (!APV_DATA) return null;
    var all = [];
    if (Array.isArray(APV_DATA.pending)) all = all.concat(APV_DATA.pending);
    if (Array.isArray(APV_DATA.tugas_pending)) all = all.concat(APV_DATA.tugas_pending);
    if (Array.isArray(APV_DATA.owner_pending)) all = all.concat(APV_DATA.owner_pending);
    for (var i = 0; i < all.length; i++) {
      if (String(all[i].approval_id) === String(id)) return all[i];
    }
    return null;
  }

  function bukaModalKonfirmasi(id, aksi, tombol) {
    currentConfirmId = id;
    currentConfirmAction = aksi;
    currentConfirmBtn = tombol;

    var item = findItem(id) || {};
    var isApproved = (aksi === 'APPROVED');
    var agentName = item.agent_name || (tombol ? tombol.getAttribute('data-agent') : '') || 'Agen';
    var ringkas = item.summary || item.task || (tombol ? tombol.getAttribute('data-title') : '') || 'Tiket Persetujuan';

    var colorTheme = isApproved ? '#10b981' : '#ef4444';
    var titleText = isApproved ? 'Konfirmasi Setujui (ACC)' : 'Konfirmasi Tolak';
    var subText = isApproved
      ? 'Apakah Anda yakin ingin menyetujui (ACC) permohonan ini?'
      : 'Apakah Anda yakin ingin menolak permohonan ini?';
    var iconClass = isApproved ? 'feather icon-check-circle' : 'feather icon-x-circle';

    var elIconBox = el('modal_agent_approval_icon_box');
    if (elIconBox) elIconBox.style.backgroundColor = isApproved ? 'rgba(16, 185, 129, 0.15)' : 'rgba(239, 68, 68, 0.15)';

    var elIcon = el('modal_agent_approval_icon');
    if (elIcon) {
      elIcon.className = iconClass;
      elIcon.style.color = colorTheme;
    }

    var elTitle = el('modal_agent_approval_confirm_title');
    if (elTitle) {
      elTitle.textContent = titleText;
      elTitle.style.color = colorTheme;
    }

    var elSub = el('modal_agent_approval_subtitle');
    if (elSub) elSub.textContent = subText;

    var elId = el('modal_agent_approval_id');
    if (elId) elId.textContent = id ? ('#' + String(id).replace(/^#/, '')) : '-';

    var elAgent = el('modal_agent_approval_agent');
    if (elAgent) elAgent.textContent = agentName;

    var elSummary = el('modal_agent_approval_summary');
    if (elSummary) elSummary.textContent = ringkas;

    var reasonLabel = isApproved ? 'Catatan Persetujuan (Opsional)' : 'Alasan Penolakan (Opsional)';
    var reasonPlaceholder = isApproved ? 'Contoh: Lanjut merge ke branch main' : 'Contoh: Revisi kembali format data';

    var elLabel = el('modal_agent_approval_reason_label');
    if (elLabel) elLabel.textContent = reasonLabel;

    var elReason = el('modal_agent_approval_reason');
    if (elReason) {
      elReason.value = '';
      elReason.setAttribute('placeholder', reasonPlaceholder);
    }

    var elSubmit = el('modal_agent_approval_btn_submit');
    if (elSubmit) {
      if (isApproved) {
        elSubmit.className = 'btn btn-success px-4';
        elSubmit.style.backgroundColor = '#10b981';
        elSubmit.style.borderColor = '#10b981';
        elSubmit.innerHTML = '<i class="feather icon-check mr-1"></i> Ya, Setujui';
      } else {
        elSubmit.className = 'btn btn-danger px-4';
        elSubmit.style.backgroundColor = '#ef4444';
        elSubmit.style.borderColor = '#ef4444';
        elSubmit.innerHTML = '<i class="feather icon-x mr-1"></i> Ya, Tolak';
      }
    }

    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
      window.jQuery('#modal_agent_approval_confirm').modal('show');
    } else {
      var modalEl = el('modal_agent_approval_confirm');
      if (modalEl) {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.removeAttribute('aria-hidden');
      }
    }

    setTimeout(function () {
      if (elReason) elReason.focus();
    }, 400);
  }

  function tutupModalKonfirmasi() {
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
      window.jQuery('#modal_agent_approval_confirm').modal('hide');
    } else {
      var modalEl = el('modal_agent_approval_confirm');
      if (modalEl) {
        modalEl.classList.remove('show');
        modalEl.style.display = 'none';
        modalEl.setAttribute('aria-hidden', 'true');
      }
    }
  }

  document.addEventListener('click', function (ev) {
    var sasaran = ev.target;
    if (!sasaran || !sasaran.closest) { return; }

    // Tombol keputusan (Setujui / Tolak) — berlaku di halaman mana pun.
    var tombol = sasaran.closest('.apv-setujui, .apv-tolak');
    if (tombol) {
      ev.preventDefault();
      var id = tombol.getAttribute('data-id');
      var aksi = tombol.classList.contains('apv-setujui') ? 'APPROVED' : 'REJECTED';
      bukaModalKonfirmasi(id, aksi, tombol);
      return;
    }

    // Tombol submit di dalam modal
    if (sasaran.closest('#modal_agent_approval_btn_submit')) {
      ev.preventDefault();
      var elReason = el('modal_agent_approval_reason');
      var reason = elReason ? elReason.value.trim() : '';
      var id = currentConfirmId;
      var aksi = currentConfirmAction;
      var tombolTarget = currentConfirmBtn;
      tutupModalKonfirmasi();
      if (id && aksi) {
        putuskan(id, aksi, tombolTarget, reason);
      }
      return;
    }

    // Tombol batal / close modal fallback
    if (sasaran.closest('#modal_agent_approval_btn_batal') || (sasaran.getAttribute && sasaran.getAttribute('data-dismiss') === 'modal' && sasaran.closest('#modal_agent_approval_confirm'))) {
      tutupModalKonfirmasi();
      return;
    }

    // Navigasi halaman: cukup menggambar ulang dari data terakhir (tanpa fetch ulang).
    var pager = sasaran.closest('.apv-hal');
    if (pager) {
      ev.preventDefault();
      if (pager.disabled) { return; }
      var kunci = pager.getAttribute('data-kunci');
      if (!kunci || !(kunci in APV_HAL)) { return; }

      var nomor = pager.getAttribute('data-hal');
      var arah  = pager.getAttribute('data-arah');
      var kini  = parseInt(APV_HAL[kunci], 10) || 1;

      if (nomor !== null && nomor !== undefined) {
        APV_HAL[kunci] = parseInt(nomor, 10) || 1;
      } else if (arah === 'prev') {
        APV_HAL[kunci] = Math.max(1, kini - 1);
      } else if (arah === 'next') {
        APV_HAL[kunci] = kini + 1;
      }

      if (APV_DATA) {
        gambar(APV_DATA);
        var kelompokBaru = el('apv_kelompok_' + kunci);
        if (kelompokBaru && typeof kelompokBaru.scrollIntoView === 'function') {
          try { kelompokBaru.scrollIntoView({ block: 'nearest' }); } catch (e) { /* opsional */ }
        }
      }
      return;
    }
  });

  // Ubah jumlah item per halaman (10 / 25 / 50). Digambar ulang dari data terakhir.
  document.addEventListener('change', function (ev) {
    if (!ev.target || ev.target.id !== 'apv_per') { return; }
    var nilai = parseInt(ev.target.value, 10);
    if (!(nilai === 10 || nilai === 25 || nilai === 50)) { nilai = APV_PER_DEFAULT; }
    APV_PER = nilai;
    // Kembali ke halaman 1 tiap kelompok supaya tidak melewati batas halaman baru.
    APV_HAL = { owner: 1, hendry: 1, tanpa: 1, tiket: 1 };
    if (APV_DATA) { gambar(APV_DATA); }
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
