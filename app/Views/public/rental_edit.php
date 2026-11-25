<?php
/**
 * Form publik EDIT DATA PENYEWA (Task #6012).
 * Penyewa wajib memasukkan nomor HP terlebih dahulu sebelum bisa mengubah data
 * (nama, NIK, WA, keperluan, alamat KTP/domisili, rekening, maupun dokumen pengganti).
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Data Penyewa — <?= esc($app_name ?? 'Istana Komputer') ?></title>
<meta name="description" content="Ubah data diri, alamat, atau dokumen sewa laptop Istana Komputer setelah verifikasi nomor HP.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root{
    --primary:#6C3CE1; --primary-light:#EDE9FF; --primary-dark:#4E27B5;
    --ink:#1e1b4b; --muted:#64748b; --line:#e2e8f0; --bg:#f6f4ff;
    --green:#059669; --green-bg:#ecfdf5; --red:#dc2626; --amber:#d97706; --amber-bg:#fffbeb;
  }
  *{box-sizing:border-box;margin:0;padding:0}
  body{
    font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
    background:var(--bg); color:var(--ink); min-height:100vh; padding-bottom:44px;
    -webkit-font-smoothing:antialiased;
  }
  .wrap{max-width:640px;margin:0 auto;padding:0 16px}
  .header{background:#4E27B5;padding:22px 0 24px;color:#fff;border-radius:0 0 20px 20px}
  .header-inner{display:flex;align-items:center;gap:12px}
  .header-icon{width:42px;height:42px;border-radius:12px;background:rgba(255,255,255,.16);display:flex;align-items:center;justify-content:center;flex-shrink:0}
  .header h1{font-size:18px;font-weight:800;letter-spacing:-.2px}
  .header p{font-size:12px;opacity:.9;margin-top:2px}
  .back{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none;font-size:12px;font-weight:600;opacity:.92;margin-top:14px}
  .card{background:#fff;border-radius:16px;padding:20px;margin-top:16px;box-shadow:0 2px 14px rgba(30,27,75,.06);border:1px solid #ece9f8}
  .card h2{font-size:15px;font-weight:800;margin-bottom:4px;color:var(--ink)}
  .card .sub{font-size:12.5px;color:var(--muted);line-height:1.5;margin-bottom:16px}
  .sec-title{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.45px;color:var(--primary);margin:18px 0 10px;padding-top:14px;border-top:1px solid #f1f5f9}
  .sec-title:first-of-type{margin-top:8px;padding-top:0;border-top:none}
  .fg{margin-bottom:12px}
  label{display:block;font-size:12px;font-weight:700;margin-bottom:5px;color:var(--ink)}
  input[type=text],input[type=tel],input[type=number],select,textarea{
    width:100%;padding:11px 13px;border:1.5px solid var(--line);border-radius:10px;font-size:13.5px;
    font-family:inherit;color:var(--ink);background:#fff;outline:none;transition:.15s;
  }
  input:focus,select:focus,textarea:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(108,60,225,.12)}
  textarea{resize:vertical;min-height:66px}
  .grid2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
  @media(max-width:520px){.grid2{grid-template-columns:1fr}}
  .btn{
    width:100%;padding:13px 16px;border:none;border-radius:11px;font-family:inherit;font-size:14px;font-weight:800;
    background:var(--primary);color:#fff;cursor:pointer;margin-top:12px;
    display:flex;align-items:center;justify-content:center;gap:8px;transition:.15s;text-decoration:none;
  }
  .btn:hover{background:var(--primary-dark)}
  .btn:disabled{opacity:.6;cursor:not-allowed}
  .btn.ghost{background:#fff;color:var(--ink);border:1.5px solid var(--line)}
  .btn.ghost:hover{background:#f8fafc}
  .hint{font-size:11.5px;color:var(--muted);margin-top:5px;line-height:1.45}
  .alert{padding:12px 14px;border-radius:10px;font-size:12.5px;line-height:1.5;margin-top:12px;display:none}
  .alert.err{background:#fef2f2;color:var(--red);border:1px solid #fecaca;display:block}
  .alert.ok{background:var(--green-bg);color:var(--green);border:1px solid #a7f3d0;display:block}
  .meta-bar{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;background:#f8fafc;border:1px solid var(--line);border-radius:11px;padding:10px 13px;margin-bottom:14px}
  .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;background:var(--primary-light);color:var(--primary)}
  .saved-box{background:#f8fafc;border:1px solid var(--line);border-radius:9px;padding:8px 11px;font-size:12px;color:#334155;margin-bottom:8px}
  .doc-row{border:1.5px dashed #cbd5e1;border-radius:11px;padding:11px 13px;margin-bottom:10px;background:#fcfcff}
  .doc-head{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px}
  .doc-title{font-size:12.5px;font-weight:700;color:var(--ink)}
  .doc-status{font-size:11px;font-weight:700;padding:2px 8px;border-radius:12px}
  .doc-status.ada{background:var(--green-bg);color:var(--green)}
  .doc-status.kosong{background:#f1f5f9;color:var(--muted)}
  input[type=file]{width:100%;font-size:12px;color:var(--muted)}
  .chk-row{display:flex;align-items:center;gap:8px;margin-bottom:10px;font-size:12.5px;font-weight:600;color:var(--ink);cursor:pointer}
  .chk-row input{width:16px;height:16px;accent-color:var(--primary)}
  .hide{display:none!important}
  .spin{width:16px;height:16px;border:2.5px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:sp .7s linear infinite}
  @keyframes sp{to{transform:rotate(360deg)}}
  .big-ok{width:56px;height:56px;border-radius:50%;background:var(--green-bg);color:var(--green);display:flex;align-items:center;justify-content:center;margin:0 auto 12px}
  .footer{text-align:center;font-size:11.5px;color:var(--muted);margin-top:20px;line-height:1.6}
</style>
</head>
<body>

<div class="header">
  <div class="wrap">
    <div class="header-inner">
      <div class="header-icon">
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
      </div>
      <div>
        <h1>Edit Data Penyewa</h1>
        <p>Istana Komputer Laptop Rental &bull; Perbarui data &amp; dokumen sewa</p>
      </div>
    </div>
    <a class="back" href="<?= site_url('rental-public') ?>">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Kembali ke form sewa
    </a>
  </div>
</div>

<div class="wrap">

  <!-- LANGKAH 1: Verifikasi Nomor HP -->
  <div class="card" id="step1">
    <h2>Masukkan Nomor HP Terdaftar</h2>
    <p class="sub">Untuk keamanan data, masukkan nomor HP / WhatsApp yang digunakan saat mengisi form sewa terlebih dahulu.</p>
    <div class="fg">
      <label for="phone">Nomor HP / WhatsApp</label>
      <input type="tel" id="phone" placeholder="08xxxxxxxxxx" inputmode="numeric" autocomplete="tel">
    </div>
    <div class="alert" id="alert1"></div>
    <button class="btn" id="btnLookup">Lanjut &amp; Edit Data</button>
    <p class="hint">Belum pernah mengisi data sewa? <a href="<?= site_url('rental-public') ?>" style="color:var(--primary);font-weight:700">Isi form sewa di sini</a>.</p>
  </div>

  <!-- LANGKAH 2: Form Edit Data -->
  <div class="card hide" id="step2">
    <div class="meta-bar">
      <div>
        <div style="font-size:11px;color:var(--muted);font-weight:600;">No. Order / Invoice</div>
        <div style="font-size:14px;font-weight:800;" id="infoInvoice">—</div>
      </div>
      <span class="badge" id="infoStatus">pending</span>
    </div>

    <form id="editForm" enctype="multipart/form-data">
      <input type="hidden" id="f_rental_id" name="rental_id">
      <input type="hidden" id="f_verify_phone" name="verify_phone">

      <div class="sec-title">Data Pribadi</div>
      <div class="fg">
        <label for="f_nama">Nama Lengkap (sesuai KTP)</label>
        <input type="text" id="f_nama" name="nama_pribadi" required>
      </div>
      <div class="grid2">
        <div class="fg">
          <label for="f_nik">NIK KTP (16 digit)</label>
          <input type="text" id="f_nik" name="nik_pribadi" maxlength="16" inputmode="numeric" required>
        </div>
        <div class="fg">
          <label for="f_keperluan">Keperluan Sewa</label>
          <input type="text" id="f_keperluan" name="keperluan" placeholder="Kerja / Kuliah / Event">
        </div>
      </div>
      <div class="grid2">
        <div class="fg">
          <label for="f_wa">No. WhatsApp Aktif</label>
          <input type="tel" id="f_wa" name="whatsapp" inputmode="numeric" required>
        </div>
        <div class="fg">
          <label for="f_emerg">No. WA Keluarga / Darurat</label>
          <input type="tel" id="f_emerg" name="emergency_contact_number" inputmode="numeric" required>
        </div>
      </div>

      <div class="sec-title">Alamat Sesuai KTP</div>
      <div class="saved-box" id="savedKtpAddr">Alamat KTP tersimpan: —</div>
      <input type="hidden" id="ktp_prov_name" name="provinsi_ktp">
      <input type="hidden" id="ktp_reg_name" name="kabupaten_ktp">
      <input type="hidden" id="ktp_dist_name" name="kecamatan_ktp">
      <input type="hidden" id="ktp_vill_name" name="desa_ktp">
      <div class="grid2">
        <div class="fg">
          <label for="ktp_prov">Provinsi KTP</label>
          <select id="ktp_prov"><option value="">Biarkan / Pilih Provinsi baru</option></select>
        </div>
        <div class="fg">
          <label for="ktp_reg">Kabupaten / Kota KTP</label>
          <select id="ktp_reg" disabled><option value="">Pilih Kabupaten</option></select>
        </div>
        <div class="fg">
          <label for="ktp_dist">Kecamatan KTP</label>
          <select id="ktp_dist" disabled><option value="">Pilih Kecamatan</option></select>
        </div>
        <div class="fg">
          <label for="ktp_vill">Kelurahan / Desa KTP</label>
          <select id="ktp_vill" disabled><option value="">Pilih Desa</option></select>
        </div>
      </div>

      <div class="sec-title">Alamat Domisili Saat Ini</div>
      <label class="chk-row">
        <input type="checkbox" id="chkSameKtp">
        Domisili sama dengan alamat KTP
      </label>
      <div class="saved-box" id="savedDomAddr">Alamat domisili tersimpan: —</div>
      <input type="hidden" id="dom_prov_name" name="provinsi_current">
      <input type="hidden" id="dom_reg_name" name="kabupaten_current">
      <input type="hidden" id="dom_dist_name" name="kecamatan_current">
      <input type="hidden" id="dom_vill_name" name="desa_current">
      <div id="domDropdowns" class="grid2">
        <div class="fg">
          <label for="dom_prov">Provinsi Domisili</label>
          <select id="dom_prov"><option value="">Biarkan / Pilih Provinsi baru</option></select>
        </div>
        <div class="fg">
          <label for="dom_reg">Kabupaten / Kota Domisili</label>
          <select id="dom_reg" disabled><option value="">Pilih Kabupaten</option></select>
        </div>
        <div class="fg">
          <label for="dom_dist">Kecamatan Domisili</label>
          <select id="dom_dist" disabled><option value="">Pilih Kecamatan</option></select>
        </div>
        <div class="fg">
          <label for="dom_vill">Kelurahan / Desa Domisili</label>
          <select id="dom_vill" disabled><option value="">Pilih Desa</option></select>
        </div>
      </div>
      <div class="fg">
        <label for="f_domisili">Detail Alamat / Nama Jalan / Patokan (maks. 100 karakter)</label>
        <textarea id="f_domisili" name="domisili" maxlength="100" placeholder="Contoh: Jl. Bukit No. 29B RT 02 RW 03"></textarea>
      </div>

      <div class="sec-title">Rekening Pengembalian Deposit</div>
      <div class="grid2">
        <div class="fg">
          <label for="f_bank">Nama Bank / E-Wallet</label>
          <input type="text" id="f_bank" name="nama_bank" placeholder="BCA / Mandiri / BRI / Gopay">
        </div>
        <div class="fg">
          <label for="f_norek">Nomor Rekening</label>
          <input type="text" id="f_norek" name="nomor_rekening">
        </div>
      </div>
      <div class="fg">
        <label for="f_namarek">Atas Nama Rekening</label>
        <input type="text" id="f_namarek" name="nama_rekening">
      </div>

      <div class="sec-title">Ganti Dokumen (Opsional)</div>
      <p class="hint" style="margin-bottom:10px;">Upload file baru hanya pada dokumen yang ingin diganti (JPG, PNG, WEBP, atau PDF, maks. 5MB).</p>

      <div class="doc-row">
        <div class="doc-head">
          <span class="doc-title">Foto KTP</span>
          <span class="doc-status kosong" id="st_ktp">Belum ada</span>
        </div>
        <input type="file" name="file_ktp" accept=".jpg,.jpeg,.png,.webp,.pdf">
      </div>
      <div class="doc-row">
        <div class="doc-head">
          <span class="doc-title">Dokumen Jaminan 1</span>
          <span class="doc-status kosong" id="st_jam1">Belum ada</span>
        </div>
        <input type="file" name="foto_jaminan1" accept=".jpg,.jpeg,.png,.webp,.pdf">
      </div>
      <div class="doc-row">
        <div class="doc-head">
          <span class="doc-title">Dokumen Jaminan 2</span>
          <span class="doc-status kosong" id="st_jam2">Belum ada</span>
        </div>
        <input type="file" name="foto_jaminan2" accept=".jpg,.jpeg,.png,.webp,.pdf">
      </div>
      <div class="doc-row">
        <div class="doc-head">
          <span class="doc-title">Dokumen Jaminan 3 (jika ada)</span>
          <span class="doc-status kosong" id="st_jam3">Belum ada</span>
        </div>
        <input type="file" name="foto_jaminan3" accept=".jpg,.jpeg,.png,.webp,.pdf">
      </div>
      <div class="doc-row">
        <div class="doc-head">
          <span class="doc-title">Dokumen Jaminan 4 (jika skema tanpa deposit)</span>
          <span class="doc-status kosong" id="st_jam4">Belum ada</span>
        </div>
        <input type="file" name="foto_jaminan4" accept=".jpg,.jpeg,.png,.webp,.pdf">
      </div>

      <div class="alert" id="alert2"></div>
      <button type="submit" class="btn" id="btnSave">Simpan Perubahan Data</button>
      <button type="button" class="btn ghost" id="btnGantiHp">Ganti Nomor HP</button>
    </form>
  </div>

  <!-- LANGKAH 3: Sukses -->
  <div class="card hide" id="step3">
    <div class="big-ok">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
    </div>
    <h2 style="text-align:center;">Perubahan Data Tersimpan</h2>
    <p class="sub" style="text-align:center;" id="succMsg">Data segera kami verifikasi ya kak, nanti kami info kembali via WhatsApp.</p>
    <a class="btn" id="btnWaAdmin" href="#" target="_blank" rel="noopener">Konfirmasi ke Admin WhatsApp</a>
    <a class="btn ghost" href="<?= site_url('rental-public') ?>">Kembali ke Halaman Sewa</a>
  </div>

  <p class="footer">
    Istana Komputer &bull; Jl. Bukit No. 29B, Kp. Makasar, Jakarta Timur<br>
    Sewa laptop harian, mingguan &amp; bulanan — Jabodetabek
  </p>
</div>

<script>
const URL_LOOKUP = <?= json_encode(site_url('rental-public/edit/lookup')) ?>;
const URL_UPDATE = <?= json_encode(site_url('rental-public/edit/update')) ?>;
const el = id => document.getElementById(id);

const WILAYAH_APIS = {
  emsifa: {
    provinces: () => 'https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json',
    regencies: id => `https://www.emsifa.com/api-wilayah-indonesia/api/regencies/${id}.json`,
    districts: id => `https://www.emsifa.com/api-wilayah-indonesia/api/districts/${id}.json`,
    villages:  id => `https://www.emsifa.com/api-wilayah-indonesia/api/villages/${id}.json`,
    normalize: i => ({ id: i.id, name: i.name }),
  },
  ibnux: {
    provinces: () => 'https://ibnux.github.io/data-indonesia/provinsi.json',
    regencies: id => `https://ibnux.github.io/data-indonesia/kabupaten/${id}.json`,
    districts: id => `https://ibnux.github.io/data-indonesia/kecamatan/${id}.json`,
    villages:  id => `https://ibnux.github.io/data-indonesia/kelurahan/${id}.json`,
    normalize: i => ({ id: i.id, name: i.nama }),
  },
};

function fetchWilayah(type, param) {
  const tryFetch = (url, norm) =>
    fetch(url, { signal: AbortSignal.timeout(8000) })
      .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(d => d.map(norm));
  return tryFetch(WILAYAH_APIS.emsifa[type](param), WILAYAH_APIS.emsifa.normalize)
    .catch(() => tryFetch(WILAYAH_APIS.ibnux[type](param), WILAYAH_APIS.ibnux.normalize));
}

function initWilayahGroup(prefix, hiddenIds) {
  const pEl = el(prefix + '_prov');
  const rEl = el(prefix + '_reg');
  const dEl = el(prefix + '_dist');
  const vEl = el(prefix + '_vill');

  const fillOpts = (sel, placeholder, items) => {
    sel.innerHTML = `<option value="">${placeholder}</option>` +
      items.map(i => `<option value="${i.id}">${i.name}</option>`).join('');
    sel.disabled = false;
  };

  fetchWilayah('provinces', null)
    .then(items => fillOpts(pEl, 'Biarkan / Pilih Provinsi baru', items))
    .catch(() => {});

  pEl.addEventListener('change', () => {
    if (!pEl.value) return;
    el(hiddenIds[0]).value = pEl.options[pEl.selectedIndex].text;
    el(hiddenIds[1]).value = '';
    el(hiddenIds[2]).value = '';
    el(hiddenIds[3]).value = '';
    rEl.innerHTML = '<option value="">Memuat...</option>'; rEl.disabled = true;
    dEl.innerHTML = '<option value="">Pilih Kecamatan</option>'; dEl.disabled = true;
    vEl.innerHTML = '<option value="">Pilih Desa</option>'; vEl.disabled = true;
    fetchWilayah('regencies', pEl.value).then(items => fillOpts(rEl, 'Pilih Kabupaten', items)).catch(() => {});
  });

  rEl.addEventListener('change', () => {
    if (!rEl.value) return;
    el(hiddenIds[1]).value = rEl.options[rEl.selectedIndex].text;
    el(hiddenIds[2]).value = '';
    el(hiddenIds[3]).value = '';
    dEl.innerHTML = '<option value="">Memuat...</option>'; dEl.disabled = true;
    vEl.innerHTML = '<option value="">Pilih Desa</option>'; vEl.disabled = true;
    fetchWilayah('districts', rEl.value).then(items => fillOpts(dEl, 'Pilih Kecamatan', items)).catch(() => {});
  });

  dEl.addEventListener('change', () => {
    if (!dEl.value) return;
    el(hiddenIds[2]).value = dEl.options[dEl.selectedIndex].text;
    el(hiddenIds[3]).value = '';
    vEl.innerHTML = '<option value="">Memuat...</option>'; vEl.disabled = true;
    fetchWilayah('villages', dEl.value).then(items => fillOpts(vEl, 'Pilih Desa', items)).catch(() => {});
  });

  vEl.addEventListener('change', () => {
    if (!vEl.value) return;
    el(hiddenIds[3]).value = vEl.options[vEl.selectedIndex].text;
  });
}

initWilayahGroup('ktp', ['ktp_prov_name', 'ktp_reg_name', 'ktp_dist_name', 'ktp_vill_name']);
initWilayahGroup('dom', ['dom_prov_name', 'dom_reg_name', 'dom_dist_name', 'dom_vill_name']);

function showAlert(id, msg, type) {
  const b = el(id);
  b.className = 'alert ' + (type || 'err');
  b.textContent = msg;
}
function clearAlert(id) {
  const b = el(id);
  b.className = 'alert';
  b.textContent = '';
}
function setDocBadge(id, hasFile) {
  const b = el(id);
  b.textContent = hasFile ? 'Sudah terupload' : 'Belum ada';
  b.className = 'doc-status ' + (hasFile ? 'ada' : 'kosong');
}

el('btnLookup').addEventListener('click', async () => {
  const hp = el('phone').value.trim();
  clearAlert('alert1');
  if (hp.replace(/\D/g, '').length < 9) {
    showAlert('alert1', 'Masukkan nomor HP yang valid (minimal 9 digit).');
    return;
  }

  const btn = el('btnLookup');
  btn.disabled = true;
  btn.innerHTML = '<span class="spin"></span> Mencari data...';
  try {
    const res = await fetch(URL_LOOKUP, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ phone: hp }).toString(),
    });
    const json = await res.json();
    if (json.status !== 'found') {
      showAlert('alert1', json.message || 'Data tidak ditemukan.');
      return;
    }

    const d = json.data;
    el('f_rental_id').value = d.rental_id;
    el('f_verify_phone').value = hp;
    el('infoInvoice').textContent = d.invoice_number || '—';
    el('infoStatus').textContent = (d.status || 'pending').toUpperCase();

    el('f_nama').value = d.nama_pribadi || '';
    el('f_nik').value = d.nik_pribadi || '';
    el('f_wa').value = d.whatsapp || '';
    el('f_emerg').value = d.emergency_contact_number || '';
    el('f_keperluan').value = d.keperluan || '';
    el('f_domisili').value = d.domisili || '';
    el('f_bank').value = d.nama_bank || '';
    el('f_norek').value = d.nomor_rekening || '';
    el('f_namarek').value = d.nama_rekening || '';

    el('ktp_prov_name').value = d.provinsi_ktp || '';
    el('ktp_reg_name').value  = d.kabupaten_ktp || '';
    el('ktp_dist_name').value = d.kecamatan_ktp || '';
    el('ktp_vill_name').value = d.desa_ktp || '';
    const ktpAddr = [d.desa_ktp, d.kecamatan_ktp, d.kabupaten_ktp, d.provinsi_ktp].filter(Boolean).join(', ');
    el('savedKtpAddr').textContent = 'Alamat KTP tersimpan: ' + (ktpAddr || '—');

    el('dom_prov_name').value = d.provinsi_current || '';
    el('dom_reg_name').value  = d.kabupaten_current || '';
    el('dom_dist_name').value = d.kecamatan_current || '';
    el('dom_vill_name').value = d.desa_current || '';
    const domAddr = [d.domisili, d.desa_current, d.kecamatan_current, d.kabupaten_current, d.provinsi_current].filter(Boolean).join(', ');
    el('savedDomAddr').textContent = 'Alamat domisili tersimpan: ' + (domAddr || '—');

    setDocBadge('st_ktp', d.has_file_ktp);
    setDocBadge('st_jam1', d.has_foto_jaminan1);
    setDocBadge('st_jam2', d.has_foto_jaminan2);
    setDocBadge('st_jam3', d.has_foto_jaminan3);
    setDocBadge('st_jam4', d.has_foto_jaminan4);

    el('step1').classList.add('hide');
    el('step2').classList.remove('hide');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  } catch (e) {
    showAlert('alert1', 'Gagal menghubungi server. Silakan coba lagi.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Lanjut & Edit Data';
  }
});

el('phone').addEventListener('keydown', e => {
  if (e.key === 'Enter') { e.preventDefault(); el('btnLookup').click(); }
});

el('chkSameKtp').addEventListener('change', function() {
  if (this.checked) {
    el('dom_prov_name').value = el('ktp_prov_name').value;
    el('dom_reg_name').value  = el('ktp_reg_name').value;
    el('dom_dist_name').value = el('ktp_dist_name').value;
    el('dom_vill_name').value = el('ktp_vill_name').value;
    el('domDropdowns').classList.add('hide');
  } else {
    el('domDropdowns').classList.remove('hide');
  }
});

el('btnGantiHp').addEventListener('click', () => {
  el('step2').classList.add('hide');
  el('step1').classList.remove('hide');
  clearAlert('alert2');
});

el('editForm').addEventListener('submit', async e => {
  e.preventDefault();
  clearAlert('alert2');
  if (el('chkSameKtp').checked) {
    el('dom_prov_name').value = el('ktp_prov_name').value;
    el('dom_reg_name').value  = el('ktp_reg_name').value;
    el('dom_dist_name').value = el('ktp_dist_name').value;
    el('dom_vill_name').value = el('ktp_vill_name').value;
  }

  const btn = el('btnSave');
  btn.disabled = true;
  btn.innerHTML = '<span class="spin"></span> Menyimpan perubahan...';
  try {
    const fd = new FormData(el('editForm'));
    const res = await fetch(URL_UPDATE, { method: 'POST', body: fd });
    const json = await res.json();
    if (json.status !== 'success') {
      showAlert('alert2', json.message || 'Gagal menyimpan perubahan.');
      return;
    }

    el('succMsg').textContent = json.message || 'Data berhasil diperbarui. Data segera kami verifikasi ya kak, nanti kami info kembali.';
    const waText = `Halo admin Istana Komputer, saya ${json.nama_pribadi || ''} (${json.invoice_number || ''}) baru saja memperbarui data/dokumen sewa saya. Mohon dibantu verifikasi ya kak.`;
    el('btnWaAdmin').href = 'https://wa.me/6281210846420?text=' + encodeURIComponent(waText);

    el('step2').classList.add('hide');
    el('step3').classList.remove('hide');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  } catch (err) {
    showAlert('alert2', 'Gagal terhubung ke server. Silakan coba lagi.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Simpan Perubahan Data';
  }
});
</script>
</body>
</html>
