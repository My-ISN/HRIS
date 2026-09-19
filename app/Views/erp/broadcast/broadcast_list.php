<?php
use App\Models\UsersModel;
$UsersModel = new UsersModel();
$session    = \Config\Services::session();
$usession   = $session->get('sup_username');
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>

<!-- Status koneksi token WA -->
<div class="card mb-3">
  <div class="card-body py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:10px">
      <div>
        <h5 class="mb-0">📣 Broadcast WhatsApp</h5>
        <small class="text-muted">Kelola template, jadwal, dan status broadcast</small>
      </div>
      <div class="d-flex align-items-center" style="gap:8px">
        <?php if (!empty($wa_config['token'])): ?>
          <span class="badge badge-success px-3 py-2">
            <i class="feather icon-wifi"></i> Token WA: Terhubung (<?= ucfirst($wa_config['provider']) ?>)
          </span>
        <?php else: ?>
          <span class="badge badge-danger px-3 py-2">
            <i class="feather icon-wifi-off"></i> Token WA belum dikonfigurasi
          </span>
        <?php endif; ?>
        <a href="<?= site_url('erp/bot-wa') ?>" class="btn btn-sm btn-outline-secondary">
          <i class="feather icon-settings"></i> Setting Token
        </a>
        <button class="btn btn-sm btn-outline-info" onclick="bukaLog()">
          <i class="feather icon-list"></i> Log Kirim
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Tabel Daftar Broadcast -->
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="thead-light">
          <tr>
            <th style="min-width:200px">Jenis Broadcast</th>
            <th>Jam Kirim</th>
            <th>Penerima</th>
            <th class="text-center">Status</th>
            <th class="text-center" style="min-width:120px">Aksi</th>
          </tr>
        </thead>
        <tbody id="bc_rows">
          <tr><td colspan="5" class="text-center py-4 text-muted">
            <i class="fa fa-spinner fa-spin"></i> Memuat...
          </td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ═══ MODAL EDIT ═══ -->
<div class="modal fade" id="modalEdit" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">✏️ Edit Broadcast: <span id="edit_judul" class="text-primary"></span></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit_id">
        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label><b>Jam Kirim</b></label>
              <input type="time" class="form-control" id="edit_jam">
              <small class="text-muted">Sesuaikan dengan cron job</small>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label><b>Tipe Penerima</b></label>
              <select class="form-control" id="edit_ptype" onchange="toggleCustom()">
                <option value="client">Client (otomatis DB)</option>
                <option value="kurir">Kurir (dari extra config)</option>
                <option value="custom">Custom (nomor manual)</option>
              </select>
            </div>
          </div>
          <div class="col-md-4" id="wrap_custom" style="display:none">
            <div class="form-group">
              <label><b>Nomor Custom</b></label>
              <input type="text" class="form-control" id="edit_pcustom" placeholder="628xxx,628yyy">
              <small class="text-muted">Pisah dengan koma</small>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label><b>Template Pesan</b></label>
              <div class="mb-1" id="vars_hint" style="font-size:12px;color:#888;font-family:monospace"></div>
              <textarea class="form-control" id="edit_tpl" rows="12"
                style="font-family:monospace;font-size:13px;line-height:1.6"></textarea>
              <small class="text-muted">Variabel di atas akan diganti otomatis saat kirim</small>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label><b>Extra Config</b> <small class="text-muted">(JSON, opsional)</small></label>
              <input type="text" class="form-control" id="edit_extra" placeholder='{"nomor_kurir":"628xxx","denda_per_hari":50000}'>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button class="btn btn-primary" onclick="simpanEdit()">
          <i class="fa fa-save"></i> Simpan
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ═══ MODAL LOG ═══ -->
<div class="modal fade" id="modalLog" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">📋 Log Pengiriman Broadcast</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body p-0">
        <div class="p-3 border-bottom d-flex align-items-center" style="gap:8px">
          <select class="form-control w-auto" id="log_key">
            <option value="">-- Semua Jenis --</option>
          </select>
          <button class="btn btn-sm btn-outline-secondary" onclick="muatLog()">
            <i class="fa fa-refresh"></i> Refresh
          </button>
        </div>
        <div class="table-responsive" style="max-height:420px;overflow-y:auto">
          <table class="table table-sm table-bordered mb-0">
            <thead class="thead-light">
              <tr><th>Jenis</th><th>Nama</th><th>Nomor</th><th>Status</th><th>Waktu</th></tr>
            </thead>
            <tbody id="log_rows">
              <tr><td colspan="5" class="text-center text-muted py-3">Klik Refresh untuk muat log</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const _BASE = '<?= site_url() ?>';
const _CSRF = '<?= csrf_token() ?>';
function _hash(){ return document.querySelector('meta[name="csrf-hash"]')?.content || '<?= csrf_hash() ?>'; }

// Variabel yang tersedia per jenis broadcast
const VARS = {
  ultah:          '💡 Variabel: {nama}',
  jatuh_tempo:    '💡 Variabel: {nama}, {tanggal}',
  pengambilan:    '💡 Variabel: {tanggal_hari_ini}, {tanggal_besok}, {list_hari_ini}, {list_besok}',
  review:         '💡 Variabel: {nama}',
  denda:          '💡 Variabel: {nama}, {tanggal_selesai}, {hari_telat}, {total_denda}, {link_perpanjang}',
  rekap_tagihan:  '💡 Variabel: {tanggal_sekarang}, {total_client}, {list_tagihan}',
  hutang:         '💡 Variabel: {nama}, {total_hutang}, {sisa_hutang}, {tgl_janji}, {link_bukti}',
  laptop_kembali: '💡 Variabel: {nama}, {invoice_number}, {barcode}, {nama_laptop}, {tanggal_kembali}',
};

let daftarBC = [];

// ── Load tabel ──────────────────────────────────────────────────────
function muatBroadcast() {
  fetch(_BASE + 'erp/broadcast/list')
    .then(r => r.json())
    .then(data => {
      daftarBC = data;
      const sel = document.getElementById('log_key');
      sel.innerHTML = '<option value="">-- Semua Jenis --</option>';
      data.forEach(d => {
        const o = document.createElement('option');
        o.value = d.broadcast_key; o.textContent = d.broadcast_name; sel.appendChild(o);
      });

      document.getElementById('bc_rows').innerHTML = data.length ? data.map(d => `
        <tr>
          <td>
            <div class="font-weight-bold">${d.broadcast_name}</div>
            <small class="text-info" style="font-family:monospace">${VARS[d.broadcast_key]||''}</small>
          </td>
          <td>
            ${d.broadcast_key === 'laptop_kembali' 
              ? '<span class="badge badge-light-primary font-weight-bold" style="font-size:12px"><i class="feather icon-zap mr-1"></i>Otomatis (Saat Scan)</span>'
              : `<span class="badge badge-light-secondary" style="font-size:13px">${d.jam_kirim}</span>`}
          </td>
          <td>${renderPenerima(d)}</td>
          <td class="text-center">
            <div class="custom-control custom-switch">
              <input type="checkbox" class="custom-control-input" id="sw_${d.id}"
                ${+d.is_active ? 'checked' : ''}
                onchange="toggleAktif(${d.id}, this.checked?1:0, this)">
              <label class="custom-control-label" for="sw_${d.id}">
                ${+d.is_active
                  ? '<span class="text-success font-weight-bold">Aktif</span>'
                  : '<span class="text-muted">Nonaktif</span>'}
              </label>
            </div>
          </td>
          <td class="text-center">
            <button class="btn btn-sm btn-light-warning mr-1" onclick="bukaEdit(${d.id})" title="Edit template">
              <i class="feather icon-edit-2"></i>
            </button>
            <button class="btn btn-sm btn-light-success" onclick="kirimSekarang(${d.id},'${d.broadcast_name}')" title="Kirim sekarang">
              <i class="feather icon-send"></i>
            </button>
          </td>
        </tr>`).join('')
      : '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada data. Jalankan SQL setup terlebih dahulu.</td></tr>';
    });
}

function renderPenerima(d) {
  if (d.penerima_type === 'client') return '<span class="badge badge-light-info">🧑 Client (DB)</span>';
  if (d.penerima_type === 'kurir')  return '<span class="badge badge-light-warning">🚚 Kurir</span>';
  if (d.penerima_type === 'custom' && d.penerima_custom) {
    return d.penerima_custom.split(',').map(n => `<span class="badge badge-secondary mr-1">${n.trim()}</span>`).join('');
  }
  return '<span class="badge badge-secondary">-</span>';
}

// ── Toggle aktif ────────────────────────────────────────────────────
function toggleAktif(id, val, el) {
  const fd = new FormData();
  fd.append('id', id); fd.append('is_active', val); fd.append(_CSRF, _hash());
  fetch(_BASE + 'erp/broadcast/toggle', {method:'POST', body: new URLSearchParams(fd)})
    .then(r => r.json()).then(d => {
      if (d.success) { toastr.success(val ? 'Broadcast diaktifkan ✅' : 'Broadcast dinonaktifkan ⏸'); muatBroadcast(); }
      else { toastr.error('Gagal update'); el.checked = !el.checked; }
    }).catch(() => { toastr.error('Error'); el.checked = !el.checked; });
}

// ── Edit modal ──────────────────────────────────────────────────────
function bukaEdit(id) {
  const d = daftarBC.find(x => x.id == id);
  if (!d) return;
  document.getElementById('edit_id').value    = d.id;
  document.getElementById('edit_judul').textContent = d.broadcast_name;
  document.getElementById('edit_jam').value   = d.jam_kirim;
  document.getElementById('edit_jam').disabled = (d.broadcast_key === 'laptop_kembali');
  document.getElementById('edit_ptype').value = d.penerima_type;
  document.getElementById('edit_pcustom').value = d.penerima_custom || '';
  document.getElementById('edit_tpl').value   = d.template;
  document.getElementById('edit_extra').value = d.extra_config ? JSON.stringify(JSON.parse(d.extra_config), null, 2) : '';
  document.getElementById('vars_hint').textContent = VARS[d.broadcast_key] || '';
  toggleCustom();
  $('#modalEdit').modal('show');
}

function toggleCustom() {
  document.getElementById('wrap_custom').style.display =
    document.getElementById('edit_ptype').value === 'custom' ? 'block' : 'none';
}

function simpanEdit() {
  const fd = new URLSearchParams({
    id:             document.getElementById('edit_id').value,
    template:       document.getElementById('edit_tpl').value,
    jam_kirim:      document.getElementById('edit_jam').value,
    penerima_type:  document.getElementById('edit_ptype').value,
    penerima_custom:document.getElementById('edit_pcustom').value,
    extra_config:   document.getElementById('edit_extra').value,
  });
  fd.append(_CSRF, _hash());
  fetch(_BASE + 'erp/broadcast/update', {method:'POST', body: fd})
    .then(r => r.json()).then(d => {
      if (d.success) { toastr.success('✅ Template tersimpan!'); $('#modalEdit').modal('hide'); muatBroadcast(); }
      else toastr.error('Gagal simpan');
    });
}

// ── Kirim sekarang ──────────────────────────────────────────────────
function kirimSekarang(id, nama) {
  if (!confirm(`Kirim broadcast "${nama}" sekarang?\n\nPesan akan dikirim ke semua penerima sesuai kondisi DB hari ini.`)) return;
  toastr.info('⏳ Mengirim, mohon tunggu...');
  const fd = new URLSearchParams({id});
  fd.append(_CSRF, _hash());
  fetch(_BASE + 'erp/broadcast/send_now', {method:'POST', body: fd})
    .then(r => r.json()).then(d => {
      if (d.success) toastr.success(`✅ Terkirim ke ${d.sent} penerima`);
      else toastr.error(d.message || '❌ Gagal kirim');
    });
}

// ── Log ─────────────────────────────────────────────────────────────
function bukaLog() { muatLog(); $('#modalLog').modal('show'); }
function muatLog() {
  const key = document.getElementById('log_key').value;
  fetch(_BASE + 'erp/broadcast/logs?key=' + encodeURIComponent(key))
    .then(r => r.json()).then(d => {
      document.getElementById('log_rows').innerHTML = d.data.length
        ? d.data.map(r => `<tr><td>${r[0]}</td><td>${r[1]}</td><td>${r[2]}</td><td>${r[3]}</td><td>${r[4]}</td></tr>`).join('')
        : '<tr><td colspan="5" class="text-center text-muted py-3">Belum ada log</td></tr>';
    });
}

document.addEventListener('DOMContentLoaded', muatBroadcast);
</script>
