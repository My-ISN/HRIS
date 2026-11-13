<?php
/**
 * Form publik PERPANJANGAN SEWA (permintaan Owner, 13 Nov 2026).
 * Klien lama cukup memasukkan nomor HP -> data sewa sebelumnya terisi otomatis,
 * lalu hanya memilih tanggal mulai & lama sewa. Tanpa upload ulang dokumen.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Perpanjang Sewa Laptop — Istana Komputer</title>
<meta name="description" content="Perpanjang sewa laptop Istana Komputer cukup dengan nomor HP. Data sebelumnya terisi otomatis, cukup pilih tanggal dan lama sewa.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root{
    --primary:#6C3CE1; --primary-light:#EDE9FF; --primary-dark:#4E27B5;
    --ink:#1e1b4b; --muted:#6b7280; --line:#e5e7eb; --bg:#f6f4ff;
    --green:#059669; --green-bg:#ecfdf5; --red:#dc2626;
  }
  *{box-sizing:border-box;margin:0;padding:0}
  body{
    font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
    background:var(--bg); color:var(--ink); min-height:100vh; padding-bottom:40px;
    -webkit-font-smoothing:antialiased;
  }
  .wrap{max-width:560px;margin:0 auto;padding:0 16px}
  .header{background:linear-gradient(135deg,var(--primary) 0%,#9B5FF4 100%);padding:22px 0 26px;color:#fff;border-radius:0 0 22px 22px}
  .header-inner{display:flex;align-items:center;gap:12px}
  .header-icon{width:42px;height:42px;border-radius:12px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0}
  .header h1{font-size:18px;font-weight:800;letter-spacing:-.2px}
  .header p{font-size:12px;opacity:.9;margin-top:2px}
  .back{display:inline-flex;align-items:center;gap:6px;color:#fff;text-decoration:none;font-size:12px;font-weight:600;opacity:.9;margin-top:14px}
  .card{background:#fff;border-radius:16px;padding:20px;margin-top:16px;box-shadow:0 4px 18px rgba(76,41,181,.07);border:1px solid rgba(108,60,225,.07)}
  .card h2{font-size:15px;font-weight:800;margin-bottom:4px}
  .card .sub{font-size:12.5px;color:var(--muted);line-height:1.5;margin-bottom:16px}
  label{display:block;font-size:12.5px;font-weight:700;margin-bottom:6px;color:var(--ink)}
  input[type=tel],input[type=date],input[type=number],textarea{
    width:100%;padding:13px 14px;border:1.6px solid var(--line);border-radius:11px;font-size:14px;
    font-family:inherit;color:var(--ink);background:#fff;outline:none;transition:.15s;
  }
  input:focus,textarea:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(108,60,225,.12)}
  textarea{resize:vertical;min-height:64px}
  .btn{
    width:100%;padding:14px;border:none;border-radius:12px;font-family:inherit;font-size:14.5px;font-weight:800;
    background:linear-gradient(135deg,var(--primary),#9B5FF4);color:#fff;cursor:pointer;margin-top:14px;
    display:flex;align-items:center;justify-content:center;gap:8px;transition:.15s;
  }
  .btn:disabled{opacity:.6;cursor:not-allowed}
  .btn.ghost{background:#fff;color:var(--primary);border:1.6px solid var(--primary)}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .hint{font-size:11.5px;color:var(--muted);margin-top:6px;line-height:1.45}
  .alert{padding:12px 14px;border-radius:11px;font-size:12.5px;line-height:1.5;margin-top:12px;display:none}
  .alert.err{background:#fef2f2;color:var(--red);border:1px solid #fecaca;display:block}
  .alert.ok{background:var(--green-bg);color:var(--green);border:1px solid #a7f3d0;display:block}
  .data-list{border:1px solid var(--line);border-radius:12px;overflow:hidden;margin-bottom:18px}
  .data-row{display:flex;justify-content:space-between;gap:12px;padding:10px 14px;font-size:12.5px;border-bottom:1px solid #f3f4f6}
  .data-row:last-child{border-bottom:none}
  .data-row .k{color:var(--muted);flex-shrink:0}
  .data-row .v{font-weight:700;text-align:right}
  .chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
  .chip{padding:7px 13px;border-radius:20px;border:1.4px solid var(--line);background:#fff;font-size:12px;font-weight:700;color:var(--muted);cursor:pointer}
  .chip.on{background:var(--primary-light);border-color:var(--primary);color:var(--primary)}
  .summary{margin-top:16px;background:var(--primary-light);border-radius:12px;padding:14px;font-size:12.5px}
  .summary .line{display:flex;justify-content:space-between;margin-bottom:6px}
  .summary .line:last-child{margin-bottom:0}
  .summary .total{font-size:15px;font-weight:800;color:var(--primary-dark);border-top:1px dashed #c4b5fd;padding-top:8px;margin-top:8px}
  .hide{display:none!important}
  .spin{width:16px;height:16px;border:2.5px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:sp .7s linear infinite}
  @keyframes sp{to{transform:rotate(360deg)}}
  .footer{text-align:center;font-size:11.5px;color:var(--muted);margin-top:18px;line-height:1.6}
  .big-ok{width:56px;height:56px;border-radius:50%;background:var(--green-bg);color:var(--green);display:flex;align-items:center;justify-content:center;margin:0 auto 14px}
</style>
</head>
<body>

<div class="header">
  <div class="wrap">
    <div class="header-inner">
      <div class="header-icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
      </div>
      <div>
        <h1>Perpanjang Sewa</h1>
        <p>Istana Komputer Laptop Rental &bull; Jakarta Timur &bull; build-uji-1311</p>
      </div>
    </div>
    <a class="back" href="<?= site_url('rental-public') ?>">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Sewa baru (belum pernah sewa)
    </a>
  </div>
</div>

<div class="wrap">

  <!-- LANGKAH 1: nomor HP -->
  <div class="card" id="step1">
    <h2>Masukkan Nomor HP</h2>
    <p class="sub">Nomor yang dipakai saat sewa sebelumnya. Data diri, alamat, unit laptop, aksesoris, dan jaminan akan terisi otomatis.</p>
    <label for="phone">Nomor HP / WhatsApp</label>
    <input type="tel" id="phone" placeholder="08xxxxxxxxxx" inputmode="numeric" autocomplete="tel">
    <div class="alert" id="alert1"></div>
    <button class="btn" id="btnCek">Cek Data Sewa</button>
    <p class="hint">Belum pernah sewa di Istana Komputer? <a href="<?= site_url('rental-public') ?>" style="color:var(--primary);font-weight:700">Isi form sewa baru</a>.</p>
  </div>

  <!-- LANGKAH 2: data terisi + pilih tanggal & durasi -->
  <div class="card hide" id="step2">
    <h2 id="greet">Data Sewa Sebelumnya</h2>
    <p class="sub">Data di bawah diambil dari sewa terakhir Anda. Cukup pilih tanggal mulai dan lama perpanjangan.</p>

    <div class="data-list" id="dataList"></div>

    <div class="row">
      <div>
        <label for="start_date">Tanggal mulai perpanjangan</label>
        <input type="date" id="start_date">
      </div>
      <div>
        <label for="duration">Lama sewa (hari)</label>
        <input type="number" id="duration" min="1" max="365" value="7" inputmode="numeric">
      </div>
    </div>
    <div class="chips" id="chips">
      <button type="button" class="chip" data-d="1">1 hari</button>
      <button type="button" class="chip" data-d="3">3 hari</button>
      <button type="button" class="chip" data-d="7">7 hari</button>
      <button type="button" class="chip" data-d="14">14 hari</button>
      <button type="button" class="chip" data-d="30">30 hari</button>
    </div>

    <div style="margin-top:16px">
      <label for="note">Catatan (opsional)</label>
      <textarea id="note" placeholder="Contoh: unit dipakai untuk kerja, tanggal mulai disesuaikan"></textarea>
    </div>

    <div class="summary" id="summary">
      <div class="line"><span>Harga sewa / hari</span><strong id="sumHarian">—</strong></div>
      <div class="line"><span id="sumLabel">Total sewa</span><strong id="sumTotal">—</strong></div>
      <div class="line total"><span>Perkiraan tagihan</span><strong id="sumGrand">—</strong></div>
      <p class="hint" style="margin-top:8px">Belum termasuk aksesoris tambahan (kalau ada) &amp; biaya admin. Tanpa ongkir antar-jemput — unit sudah di tangan Anda.</p>
    </div>

    <div class="alert" id="alert2"></div>
    <button class="btn" id="btnKirim">Ajukan Perpanjangan</button>
    <button class="btn ghost" id="btnGanti" style="margin-top:10px">Ganti nomor HP</button>
  </div>

  <!-- LANGKAH 3: sukses -->
  <div class="card hide" id="step3">
    <div class="big-ok">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
    </div>
    <h2 style="text-align:center">Pengajuan Perpanjangan Terkirim</h2>
    <p class="sub" style="text-align:center">Admin akan menghubungi Anda lewat WhatsApp untuk konfirmasi &amp; pembayaran.</p>
    <div class="data-list" id="hasilList"></div>
    <a class="btn" id="btnWa" href="#" target="_blank" rel="noopener">Chat Admin via WhatsApp</a>
    <a class="btn ghost" href="<?= site_url('rental-public') ?>" style="text-decoration:none">Kembali ke halaman sewa</a>
  </div>

  <p class="footer">
    Istana Komputer &bull; Jl. Bukit No. 29B, Kp. Makasar, Jakarta Timur<br>
    Sewa laptop harian, mingguan &amp; bulanan — Jabodetabek
  </p>
</div>

<script>
const URL_LOOKUP = <?= json_encode(site_url('rental-public/perpanjang/lookup')) ?>;
const URL_SUBMIT = <?= json_encode(site_url('rental-public/perpanjang/submit')) ?>;
const URL_PRICE  = <?= json_encode(site_url('rental-public/getPriceByDuration')) ?>;
const WA_ADMIN   = '6281210846420';

let state = { phone: '', data: null, hargaHarian: 0 };

const el = id => document.getElementById(id);
const rupiah = n => 'Rp ' + (parseInt(n || 0)).toLocaleString('id-ID');
const tglIndo = s => {
  if (!s) return '—';
  const d = new Date(s + 'T00:00:00');
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
};

function showAlert(id, msg, type) {
  const box = el(id);
  box.className = 'alert ' + (type || 'err');
  box.textContent = msg;
}
function clearAlert(id) { el(id).className = 'alert'; el(id).textContent = ''; }

// ── Langkah 1: cek nomor HP ─────────────────────────────────────────────
el('btnCek').addEventListener('click', async () => {
  const hp = el('phone').value.trim();
  clearAlert('alert1');
  if (hp.replace(/\D/g, '').length < 9) { showAlert('alert1', 'Nomor HP belum lengkap.'); return; }

  const btn = el('btnCek');
  btn.disabled = true; btn.innerHTML = '<span class="spin"></span> Mencari data...';
  try {
    const res = await fetch(URL_LOOKUP, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ phone: hp }).toString()
    });
    const json = await res.json();

    if (json.status !== 'found') {
      showAlert('alert1', json.message || 'Data sewa tidak ditemukan.');
      return;
    }

    state.phone = hp;
    state.data = json.data;
    renderData(json.data);

    el('step1').classList.add('hide');
    el('step2').classList.remove('hide');
    el('start_date').value = json.data.saran_mulai || new Date().toISOString().slice(0, 10);
    el('duration').value = 7;
    syncChips();
    hitungHarga();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  } catch (e) {
    showAlert('alert1', 'Gagal menghubungi server. Coba lagi.');
  } finally {
    btn.disabled = false; btn.textContent = 'Cek Data Sewa';
  }
});

function renderData(d) {
  el('greet').textContent = 'Halo, ' + (d.nama || 'Penyewa') + ' 👋';
  const rows = [
    ['Nama', d.nama || '—'],
    ['No. HP', d.hp_masked || '—'],
    ['Laptop', d.laptop_nama || '—'],
    ['Alamat', d.alamat || '—'],
    ['Aksesoris', (d.aksesoris && d.aksesoris.length) ? d.aksesoris.join(', ') : 'tanpa aksesoris'],
    ['Jaminan', (d.jaminan && d.jaminan.length) ? d.jaminan.join(', ') : '—'],
    ['Sewa terakhir', (d.invoice_terakhir || '—') + (d.selesai_terakhir ? ' (s.d. ' + tglIndo(d.selesai_terakhir) + ')' : '')]
  ];
  el('dataList').innerHTML = rows.map(([k, v]) =>
    `<div class="data-row"><span class="k">${k}</span><span class="v">${escapeHtml(String(v))}</span></div>`
  ).join('');
}

function escapeHtml(s) {
  return s.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

// ── Hitung harga ────────────────────────────────────────────────────────
function syncChips() {
  const dur = parseInt(el('duration').value) || 0;
  document.querySelectorAll('#chips .chip').forEach(c => {
    c.classList.toggle('on', parseInt(c.dataset.d) === dur);
  });
}

el('chips').addEventListener('click', e => {
  const chip = e.target.closest('.chip');
  if (!chip) return;
  el('duration').value = chip.dataset.d;
  syncChips(); hitungHarga();
});
el('duration').addEventListener('input', () => { syncChips(); hitungHarga(); });

let timer = null;
function hitungHarga() {
  clearTimeout(timer);
  timer = setTimeout(fetchHarga, 250);
}

async function fetchHarga() {
  const dur = parseInt(el('duration').value) || 0;
  if (!state.data || dur < 1) return;
  try {
    const res = await fetch(`${URL_PRICE}?days=${dur}&kode_laptop=${encodeURIComponent(state.data.laptop_kode || '')}`);
    const json = await res.json();
    state.hargaHarian = parseInt(json.price_per_unit || 0);
  } catch (e) { state.hargaHarian = 0; }
  renderSummary();
}

function renderSummary() {
  const dur = parseInt(el('duration').value) || 0;
  const harian = state.hargaHarian || 0;
  const total = harian * dur;
  el('sumHarian').textContent = harian ? rupiah(harian) : '—';
  el('sumLabel').textContent = 'Total sewa (' + dur + ' hari)';
  el('sumTotal').textContent = total ? rupiah(total) : '—';
  el('sumGrand').textContent = total ? rupiah(total) : '—';
}

// ── Langkah 2: kirim pengajuan ──────────────────────────────────────────
el('btnKirim').addEventListener('click', async () => {
  clearAlert('alert2');
  const mulai = el('start_date').value;
  const durasi = parseInt(el('duration').value) || 0;
  if (!mulai) { showAlert('alert2', 'Tanggal mulai belum dipilih.'); return; }
  if (durasi < 1) { showAlert('alert2', 'Lama sewa minimal 1 hari.'); return; }

  const btn = el('btnKirim');
  btn.disabled = true; btn.innerHTML = '<span class="spin"></span> Mengirim...';
  try {
    const res = await fetch(URL_SUBMIT, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        phone: state.phone,
        start_date: mulai,
        duration: durasi,
        note: el('note').value || ''
      }).toString()
    });
    const json = await res.json();
    if (json.status !== 'success') {
      showAlert('alert2', json.message || 'Gagal mengirim pengajuan.');
      return;
    }
    renderHasil(json);
    el('step2').classList.add('hide');
    el('step3').classList.remove('hide');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  } catch (e) {
    showAlert('alert2', 'Gagal menghubungi server. Coba lagi atau hubungi admin via WhatsApp.');
  } finally {
    btn.disabled = false; btn.textContent = 'Ajukan Perpanjangan';
  }
});

function renderHasil(j) {
  const rows = [
    ['No. Pengajuan', j.invoice_number],
    ['Nama', j.nama],
    ['Laptop', j.laptop],
    ['Mulai', tglIndo(j.mulai)],
    ['Selesai', tglIndo(j.selesai)],
    ['Lama sewa', j.durasi + ' hari'],
    ['Total sewa', rupiah(j.total_sewa)],
    ['Perkiraan tagihan', rupiah(j.grand_total)]
  ];
  el('hasilList').innerHTML = rows.map(([k, v]) =>
    `<div class="data-row"><span class="k">${k}</span><span class="v">${escapeHtml(String(v ?? '—'))}</span></div>`
  ).join('');
  const pesan = `Halo Admin Istana Komputer, saya sudah ajukan perpanjangan sewa.%0ANo. pengajuan: ${encodeURIComponent(j.invoice_number)}%0ANama: ${encodeURIComponent(j.nama)}`;
  el('btnWa').href = `https://wa.me/${WA_ADMIN}?text=${pesan}`;
}

el('btnGanti').addEventListener('click', () => {
  el('step2').classList.add('hide');
  el('step1').classList.remove('hide');
  clearAlert('alert1'); clearAlert('alert2');
  el('phone').focus();
});
</script>
</body>
</html>
