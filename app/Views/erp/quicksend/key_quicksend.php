<?php
use App\Models\UsersModel;
use App\Models\SystemModel;

$session  = \Config\Services::session();
$usession = $session->get('sup_username');
$UsersModel = new UsersModel();
$SystemModel = new SystemModel();
$user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$xin_system  = $SystemModel->where('setting_id', 1)->first();

$companyId = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];

$db       = \Config\Database::connect();
$contacts = $db->table('ci_qs_contacts')
               ->where('company_id', $companyId)
               ->where('is_active', 1)
               ->orderBy('urutan', 'ASC')
               ->get()->getResultArray();

// Load items per contact
foreach ($contacts as &$con) {
    $con['items'] = $db->table('ci_qs_items')
                       ->where('contact_id', $con['id'])
                       ->orderBy('urutan', 'ASC')
                       ->get()->getResultArray();
}
unset($con);

$canManage = ($user_info['user_type'] === 'company') || in_array('quicksend_manage', staff_role_resource());
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap');

:root {
  --qs-bg: #f5f6fa;
  --qs-card: #ffffff;
  --qs-radius: 20px;
  --qs-shadow: 0 4px 20px rgba(0,0,0,.08);
  --qs-shadow-hover: 0 12px 40px rgba(0,0,0,.15);
}

#qs-wrap { font-family: 'Nunito', sans-serif; }

/* ── Header ── */
.qs-header {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 28px; flex-wrap: wrap; gap: 12px;
}
.qs-header-title {
  font-size: 22px; font-weight: 900; color: #1a1a2e; letter-spacing: -.3px;
  display: flex; align-items: center; gap: 10px;
}
.qs-header-title span.dot {
  width: 10px; height: 10px; border-radius: 50%; background: #ff4d6d; display: inline-block;
}

/* ── Grid ── */
.qs-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
  gap: 16px;
}

/* ── Card ── */
.qs-card {
  background: var(--qs-card);
  border-radius: var(--qs-radius);
  padding: 20px 12px 16px;
  display: flex; flex-direction: column; align-items: center;
  cursor: pointer; border: 2px solid transparent;
  box-shadow: var(--qs-shadow);
  transition: transform .2s, box-shadow .2s, border-color .2s;
  position: relative; overflow: hidden; text-align: center;
  animation: qs-pop .4s ease both;
}
.qs-card:nth-child(1) { animation-delay: .05s }
.qs-card:nth-child(2) { animation-delay: .10s }
.qs-card:nth-child(3) { animation-delay: .15s }
.qs-card:nth-child(4) { animation-delay: .20s }
.qs-card:nth-child(5) { animation-delay: .25s }
.qs-card:nth-child(6) { animation-delay: .30s }
.qs-card:nth-child(7) { animation-delay: .35s }
.qs-card:nth-child(8) { animation-delay: .40s }

@keyframes qs-pop {
  from { opacity: 0; transform: translateY(18px) scale(.95); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

.qs-card:hover {
  transform: translateY(-5px) scale(1.03);
  box-shadow: var(--qs-shadow-hover);
  border-color: var(--card-color, #ff4d6d);
}
.qs-card:active { transform: scale(.97); }

/* Icon circle */
.qs-icon-wrap {
  width: 72px; height: 72px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 12px; font-size: 32px;
  font-family: 'Segoe UI Emoji','Apple Color Emoji','Noto Color Emoji',sans-serif;
  background: var(--card-bg, #fff0f3);
  transition: transform .2s;
}
.qs-card:hover .qs-icon-wrap { transform: scale(1.12) rotate(-5deg); }

.qs-card-name {
  font-size: 13px; font-weight: 800; color: #1a1a2e;
  line-height: 1.3; margin-bottom: 4px;
}
.qs-card-sub {
  font-size: 10px; font-weight: 600; color: #aaa;
  line-height: 1.2;
}
.qs-card-count {
  position: absolute; top: 10px; right: 10px;
  width: 20px; height: 20px; border-radius: 50%;
  background: var(--card-color, #ff4d6d); color: #fff;
  font-size: 10px; font-weight: 800;
  display: flex; align-items: center; justify-content: center;
}

/* ── Add card ── */
.qs-add-card {
  border: 2px dashed #d0d3e0;
  background: #fafbff;
  cursor: pointer;
  transition: border-color .2s, background .2s;
}
.qs-add-card:hover { border-color: #4680ff; background: #f0f4ff; }
.qs-add-card .qs-icon-wrap { background: #f0f4ff; }
.qs-add-card .qs-card-name { color: #4680ff; }

/* ── Empty state ── */
.qs-empty {
  grid-column: 1/-1; text-align: center; padding: 60px 20px; color: #aaa;
}
.qs-empty-icon { font-size: 52px; margin-bottom: 12px; }

/* ── Modal overlay ── */
.qs-overlay {
  position: fixed; inset: 0; background: rgba(10,10,30,.5);
  backdrop-filter: blur(4px); z-index: 9999;
  display: flex; align-items: center; justify-content: center;
  opacity: 0; pointer-events: none; transition: opacity .25s;
}
.qs-overlay.open { opacity: 1; pointer-events: all; }

/* ── Modal ── */
.qs-modal {
  background: #fff; border-radius: 24px;
  width: 100%; max-width: 420px; max-height: 90vh;
  overflow: hidden; display: flex; flex-direction: column;
  box-shadow: 0 24px 80px rgba(0,0,0,.25);
  transform: scale(.9) translateY(20px); transition: transform .25s;
}
.qs-overlay.open .qs-modal { transform: scale(1) translateY(0); }

.qs-modal-header {
  padding: 20px 20px 16px;
  background: var(--modal-color, #ff4d6d);
  display: flex; align-items: center; gap: 12px;
}
.qs-modal-icon {
  width: 48px; height: 48px; border-radius: 14px;
  background: rgba(255,255,255,.25);
  display: flex; align-items: center; justify-content: center;
  font-size: 24px; flex-shrink: 0;
}
.qs-modal-title { font-size: 17px; font-weight: 900; color: #fff; }
.qs-modal-sub   { font-size: 12px; color: rgba(255,255,255,.8); font-weight: 600; }
.qs-modal-close {
  margin-left: auto; background: rgba(255,255,255,.2);
  border: none; width: 32px; height: 32px; border-radius: 50%;
  color: #fff; font-size: 18px; cursor: pointer; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
}

.qs-modal-body { padding: 20px; overflow-y: auto; flex: 1; }

/* Item rows */
.qs-item-row {
  display: flex; align-items: center; gap: 12px;
  padding: 10px 0; border-bottom: 1px solid #f0f0f5;
}
.qs-item-row:last-child { border-bottom: none; }
.qs-item-label { flex: 1; font-size: 14px; font-weight: 700; color: #1a1a2e; }
.qs-item-satuan { font-size: 11px; color: #999; font-weight: 600; }
.qs-qty-wrap {
  display: flex; align-items: center; gap: 6px;
}
.qs-qty-btn {
  width: 30px; height: 30px; border-radius: 8px;
  border: 1.5px solid #e0e0e8; background: #f8f8fc;
  font-size: 18px; font-weight: 700; color: #555;
  cursor: pointer; display: flex; align-items: center; justify-content: center;
  transition: all .15s; line-height: 1;
}
.qs-qty-btn:hover { background: var(--modal-color, #ff4d6d); color: #fff; border-color: var(--modal-color, #ff4d6d); }
.qs-qty-input {
  width: 48px; height: 30px; border-radius: 8px;
  border: 1.5px solid #e0e0e8; text-align: center;
  font-size: 14px; font-weight: 800; color: #1a1a2e;
  outline: none; font-family: 'Nunito', sans-serif;
}
.qs-qty-input:focus { border-color: var(--modal-color, #ff4d6d); }

/* Preview */
.qs-preview {
  margin-top: 16px; padding: 14px 16px;
  background: #f5f6fa; border-radius: 14px;
  font-size: 13px; color: #333; line-height: 1.6;
  font-weight: 600; min-height: 56px;
  border-left: 4px solid var(--modal-color, #ff4d6d);
  transition: all .2s;
}
.qs-preview-label {
  font-size: 10px; font-weight: 800; color: #999;
  text-transform: uppercase; letter-spacing: .05em;
  margin-bottom: 6px;
}

/* Footer */
.qs-modal-footer {
  padding: 14px 20px; border-top: 1px solid #f0f0f5;
  display: flex; gap: 10px;
}
.qs-btn-cancel {
  flex: 1; padding: 12px; border-radius: 14px;
  border: 1.5px solid #e0e0e8; background: #fff;
  font-size: 14px; font-weight: 700; color: #777;
  cursor: pointer; font-family: 'Nunito', sans-serif;
  transition: all .15s;
}
.qs-btn-cancel:hover { background: #f5f6fa; }
.qs-btn-send {
  flex: 2; padding: 12px; border-radius: 14px; border: none;
  background: var(--modal-color, #ff4d6d); color: #fff;
  font-size: 14px; font-weight: 800; cursor: pointer;
  font-family: 'Nunito', sans-serif;
  display: flex; align-items: center; justify-content: center; gap: 8px;
  transition: all .15s; box-shadow: 0 4px 16px rgba(0,0,0,.15);
}
.qs-btn-send:hover { opacity: .9; transform: translateY(-1px); }
.qs-btn-send:disabled { opacity: .4; cursor: not-allowed; transform: none; }

/* Manage badge */
.qs-manage-badge {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 6px 14px; border-radius: 20px;
  background: #f0f4ff; color: #4680ff;
  font-size: 12px; font-weight: 700; cursor: pointer;
  border: 1.5px solid #d0dcff; text-decoration: none;
  transition: all .15s;
}
.qs-manage-badge:hover { background: #4680ff; color: #fff; }

/* Section separator */
.qs-section-label {
  font-size: 11px; font-weight: 800; color: #bbb;
  text-transform: uppercase; letter-spacing: .07em;
  margin: 24px 0 12px; grid-column: 1/-1;
}
</style>

<div id="qs-wrap">

  <!-- Header -->
  <div class="qs-header">
    <div class="qs-header-title">
      <span class="dot"></span>
      QuickSend
      <span style="font-size:13px;font-weight:600;color:#aaa;margin-left:4px">— Chat Cepat</span>
    </div>
    <?php if ($canManage): ?>
    <a href="<?= site_url('erp/quicksend/manage') ?>" class="qs-manage-badge">
      <i class="feather icon-settings" style="font-size:13px"></i> Kelola Kontak
    </a>
    <?php endif; ?>
  </div>

  <!-- Grid -->
  <div class="qs-grid" id="qs-grid">

    <?php if (empty($contacts)): ?>
    <div class="qs-empty">
      <div class="qs-empty-icon">💬</div>
      <p style="font-size:16px;font-weight:700;color:#555;margin-bottom:8px">Belum ada kontak</p>
      <p style="font-size:13px">Tambah kontak & item dulu via <strong>Kelola Kontak</strong></p>
    </div>
    <?php else: ?>

    <?php
    // Warna & icon pool
    $palettes = [
      ['color'=>'#ff4d6d','bg'=>'#fff0f3','emoji'=>'🍔'],
      ['color'=>'#4cc9f0','bg'=>'#eef9ff','emoji'=>'💧'],
      ['color'=>'#f77f00','bg'=>'#fff4e8','emoji'=>'🔥'],
      ['color'=>'#06d6a0','bg'=>'#e8fff7','emoji'=>'🌿'],
      ['color'=>'#7b2d8b','bg'=>'#f5eaff','emoji'=>'⚡'],
      ['color'=>'#f4a261','bg'=>'#fff8ee','emoji'=>'🛒'],
      ['color'=>'#e63946','bg'=>'#fff0f0','emoji'=>'🔧'],
      ['color'=>'#2196f3','bg'=>'#e8f4fd','emoji'=>'❄️'],
      ['color'=>'#4caf50','bg'=>'#edfaee','emoji'=>'🥚'],
      ['color'=>'#ff6b6b','bg'=>'#fff2f2','emoji'=>'🍃'],
    ];
    foreach ($contacts as $i => $con):
      $pal   = $palettes[$i % count($palettes)];
      $icon  = !empty($con['icon_emoji']) ? $con['icon_emoji'] : $pal['emoji'];
      $color = !empty($con['color'])      ? $con['color']       : $pal['color'];
      $bg    = !empty($con['color'])      ? $con['color'].'22'  : $pal['bg'];
      $itemCount = count($con['items']);
      $itemNames = implode(', ', array_column($con['items'], 'nama_item'));
    ?>
    <div class="qs-card"
         style="--card-color:<?= $color ?>;--card-bg:<?= $bg ?>"
         onclick="openQsModal(<?= htmlspecialchars(json_encode($con, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>, '<?= $color ?>')">
      <?php if ($itemCount > 0): ?>
      <div class="qs-card-count"><?= $itemCount ?></div>
      <?php endif; ?>
      <div class="qs-icon-wrap"><?= $icon ?></div>
      <div class="qs-card-name"><?= esc($con['nama']) ?></div>
      <div class="qs-card-sub"><?= mb_substr($itemNames, 0, 28) . (strlen($itemNames) > 28 ? '...' : '') ?></div>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>

    <!-- Add new card (always visible for managers) -->
    <?php if ($canManage): ?>
    <div class="qs-card qs-add-card" style="--card-color:#4680ff"
         onclick="window.location='<?= site_url('erp/quicksend/manage') ?>'">
      <div class="qs-icon-wrap" style="background:#f0f4ff">
        <i class="feather icon-plus" style="font-size:28px;color:#4680ff"></i>
      </div>
      <div class="qs-card-name" style="color:#4680ff">Tambah Kontak</div>
    </div>
    <?php endif; ?>

  </div>
</div>

<!-- Modal Order -->
<div class="qs-overlay" id="qs-overlay" onclick="handleOverlayClick(event)">
  <div class="qs-modal" id="qs-modal">
    <div class="qs-modal-header" id="qs-modal-header">
      <div class="qs-modal-icon" id="qs-modal-icon">💬</div>
      <div>
        <div class="qs-modal-title" id="qs-modal-title">Pesan</div>
        <div class="qs-modal-sub"  id="qs-modal-sub">📱 —</div>
      </div>
      <button class="qs-modal-close" onclick="closeQsModal()">×</button>
    </div>

    <div class="qs-modal-body" id="qs-modal-body">
      <!-- Item rows injected by JS -->
      <div id="qs-items-wrap"></div>

      <!-- Template pesan -->
      <div class="qs-preview-label" style="margin-top:16px;display:flex;align-items:center;justify-content:space-between">
        <span>Template Pesan</span>
        <span class="qs-tpl-saved-hint" style="color:#16a34a;font-size:10px;font-weight:700"></span>
      </div>
      <textarea id="qs-tpl-input" rows="3" oninput="updatePreview()" onblur="autoSaveTpl()"
        style="width:100%;border:1.5px solid #e0e0f0;border-radius:10px;padding:9px 11px;font-size:12px;font-family:inherit;resize:vertical;outline:none;color:#333;line-height:1.5;box-sizing:border-box"
        placeholder="Halo {nama}, mau pesan {pesanan}. Terima kasih 🙏"></textarea>
      <div style="font-size:10px;color:#bbb;margin:3px 0 10px">
        Opsional: <code>{nama}</code> = nama &nbsp;&middot;&nbsp; <code>{pesanan}</code> = item &amp; qty &nbsp;&middot;&nbsp; <code>{hp}</code> = no HP
      </div>
      <div class="qs-preview-label">Preview Pesan WhatsApp</div>
      <div class="qs-preview" id="qs-preview">—</div>
    </div>

    <div class="qs-modal-footer">
      <button class="qs-btn-cancel" onclick="closeQsModal()">Batal</button>
      <button class="qs-btn-send" id="qs-btn-send" onclick="sendWA()" disabled>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
          <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
        </svg>
        Kirim via WhatsApp
      </button>
    </div>
  </div>
</div>

<script>
var _qsContact = null;
var _qsColor   = '#ff4d6d';

function openQsModal(contact, color) {
  _qsContact = contact;
  _qsColor   = color;

  // Set CSS var on modal
  var modal = document.getElementById('qs-modal');
  modal.style.setProperty('--modal-color', color);
  document.getElementById('qs-modal-header').style.background = color;
  document.getElementById('qs-btn-send').style.background     = color;
  document.querySelectorAll('.qs-preview, .qs-qty-input:focus').forEach(function(el){
    el.style.borderColor = color;
  });
  document.documentElement.style.setProperty('--modal-color', color);

  // Header
  document.getElementById('qs-modal-icon').textContent  = contact.icon_emoji || '💬';
  document.getElementById('qs-modal-title').textContent = contact.nama;
  // Hitung jumlah nomor (pisah koma/enter)
  var phones = parsePhones(contact.no_hp);
  var phoneLbl = phones.length > 1
    ? '📱 ' + phones.length + ' nomor'
    : '📱 ' + (phones[0] || contact.no_hp);
  document.getElementById('qs-modal-sub').textContent = phoneLbl;

  // Build item rows
  var wrap = document.getElementById('qs-items-wrap');
  wrap.innerHTML = '';
  (contact.items || []).forEach(function(item, idx) {
    var row = document.createElement('div');
    row.className = 'qs-item-row';
    row.innerHTML =
      '<div class="qs-item-label">' + item.nama_item + '<br>' +
      '<span class="qs-item-satuan">' + (item.satuan || '') + '</span></div>' +
      '<div class="qs-qty-wrap">' +
        '<button class="qs-qty-btn" onclick="changeQty(' + idx + ', -1)">−</button>' +
        '<input type="number" class="qs-qty-input" id="qty-' + idx + '" value="0" min="0" max="999" ' +
               'oninput="updatePreview()" style="border-color:' + color + '">' +
        '<button class="qs-qty-btn" onclick="changeQty(' + idx + ', 1)">+</button>' +
      '</div>';
    wrap.appendChild(row);
  });

  // Load saved template for this contact
  var tplInp = document.getElementById('qs-tpl-input');
  if (tplInp) {
    var gr  = contact.greeting || '';
    var tpl = contact.msg_template || '';

    if (!tpl && (gr.indexOf('{pesanan}') !== -1 || gr.indexOf('{nama}') !== -1)) {
      // greeting was used as template — migrate it permanently to msg_template
      tpl = gr;
      contact.greeting     = 'Halo';
      contact.msg_template = tpl;
      // Save template + reset greeting to DB permanently
      $.ajax({ url:'<?= site_url("erp/quicksend/save_template") ?>', type:'POST', dataType:'json',
               data:{ contact_id: contact.id, template: tpl } });
      $.ajax({ url:'<?= site_url("erp/quicksend/reset_greeting") ?>', type:'POST', dataType:'json',
               data:{ contact_id: contact.id } });
    }

    tplInp.value       = tpl;
    tplInp.placeholder = '{greeting} {nama}, mau pesan {pesanan}. Terima kasih 🙏';
    tplInp.style.borderColor = color;
    _qsContact.msg_template  = tpl; // sync to global
  }

  updatePreview();
  document.getElementById('qs-overlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function autoSaveTpl() {
  if (!_qsContact || !_qsContact.id) return;
  var tplVal = (document.getElementById('qs-tpl-input')?.value || '').trim();
  if (tplVal === (_qsContact.msg_template || '')) return; // unchanged
  _qsContact.msg_template = tplVal;
  $.ajax({
    url: '<?= site_url("erp/quicksend/save_template") ?>',
    type: 'POST', dataType: 'json',
    data: { contact_id: _qsContact.id, template: tplVal },
    success: function() {
      // Show subtle saved indicator
      var lbl = document.querySelector('.qs-tpl-saved-hint');
      if (lbl) { lbl.textContent = '✓ Tersimpan'; lbl.style.color='#16a34a'; setTimeout(function(){ lbl.textContent=''; },2000); }
    }
  });
}

function closeQsModal() {
  document.getElementById('qs-overlay').classList.remove('open');
  document.body.style.overflow = '';
}

function resetTpl() {
  var inp = document.getElementById('qs-tpl-input');
  if (inp) { inp.value = ''; inp.placeholder = '{greeting} {nama}, mau pesan {pesanan}. Terima kasih 🙏'; }
  updatePreview();
}

function handleOverlayClick(e) {
  if (e.target === document.getElementById('qs-overlay')) closeQsModal();
}

function changeQty(idx, delta) {
  var inp = document.getElementById('qty-' + idx);
  var val = Math.max(0, (parseInt(inp.value) || 0) + delta);
  inp.value = val;
  updatePreview();
}

function buildPesan() {
  var items = _qsContact.items || [];
  var parts = [];
  var nama  = _qsContact.nama;

  items.forEach(function(item, idx) {
    var qty = parseInt(document.getElementById('qty-' + idx)?.value) || 0;
    if (qty > 0) {
      parts.push(item.nama_item + ' ' + qty + ' ' + (item.satuan || '').trim());
    }
  });

  if (!parts.length) return null;

  var pesananStr = parts.join(', ');
  var tpl = (document.getElementById('qs-tpl-input')?.value || '').trim();

  // Use saved template from contact if textarea empty
  if (!tpl) tpl = (_qsContact.msg_template || '').trim();

  // Final fallback default
  if (!tpl) tpl = 'Halo {nama}, mau pesan {pesanan}. Terima kasih 🙏';

  // Replace placeholders
  var pesan = tpl
    .replace(/\{nama\}/gi, nama)
    .replace(/\{pesanan\}/gi, pesananStr)
    .replace(/\{hp\}/gi, _qsContact.no_hp || '');

  return pesan;
}

function updatePreview() {
  var preview = document.getElementById('qs-preview');
  var sendBtn = document.getElementById('qs-btn-send');
  var pesan   = buildPesan();

  if (!pesan) {
    preview.textContent = '— Isi jumlah item yang mau dipesan —';
    preview.style.borderLeftColor = '#ddd';
    sendBtn.disabled = true;
    return;
  }

  preview.textContent = pesan;
  preview.style.borderLeftColor = _qsColor;
  sendBtn.disabled = false;
}

// Parse nomor HP: pisahkan koma, titik koma, enter — normalisasi ke 628xx
function parsePhones(raw) {
  var parts = (raw || '').split(/[,;\n]+/);
  var result = [];
  parts.forEach(function(p) {
    var ph = p.replace(/[^0-9]/g, '');
    if (!ph) return;
    if (ph.startsWith('0'))  ph = '62' + ph.slice(1);
    if (!ph.startsWith('62')) ph = '62' + ph;
    if (ph.length >= 10) result.push(ph);
  });
  return result;
}

function sendWA() {
  var pesan = buildPesan();
  if (!pesan) return;

  var phones = parsePhones(_qsContact.no_hp);
  if (!phones.length) { toastr.error('Nomor HP tidak valid.'); return; }

  // Save template
  var tplVal = (document.getElementById('qs-tpl-input')?.value || '').trim();
  _qsContact.msg_template = tplVal;
  $.ajax({
    url: '<?= site_url("erp/quicksend/save_template") ?>',
    type: 'POST', dataType: 'json',
    data: { contact_id: _qsContact.id, template: tplVal }
  });

  var btn = document.getElementById('qs-btn-send');
  var origHtml = btn.innerHTML;
  btn.disabled = true;

  var total   = phones.length;
  var done    = 0;
  var success = 0;
  var failed  = [];

  function updateBtnLabel() {
    btn.innerHTML = '⏳ ' + done + '/' + total + ' terkirim...';
  }
  updateBtnLabel();

  // Kirim satu per satu dengan delay 800ms agar tidak flood
  function sendNext(idx) {
    if (idx >= phones.length) {
      // Semua selesai
      btn.disabled = false; btn.innerHTML = origHtml;
      if (failed.length === 0) {
        toastr.success('✅ Pesan terkirim ke ' + success + ' nomor (' + _qsContact.nama + ')');
        closeQsModal();
      } else {
        toastr.warning('⚠️ ' + success + ' berhasil, ' + failed.length + ' gagal: ' + failed.join(', '));
        closeQsModal();
      }
      return;
    }
    var phone = phones[idx];
    $.ajax({
      url: '<?= site_url("erp/quicksend/send_wa") ?>',
      type: 'POST',
      data: { phone: phone, pesan: pesan, contact_id: _qsContact.id },
      dataType: 'json',
      success: function(r) {
        done++;
        if (r.result && !r.error) {
          success++;
        } else {
          var errMsg = r.error || 'Gagal';
          if (errMsg.toLowerCase().indexOf('token') !== -1) {
            // Fallback wa.me untuk semua nomor
            phones.forEach(function(ph) {
              window.open('https://wa.me/' + ph + '?text=' + encodeURIComponent(pesan), '_blank');
            });
            btn.disabled = false; btn.innerHTML = origHtml;
            closeQsModal();
            return;
          }
          failed.push(phone);
        }
        updateBtnLabel();
        setTimeout(function(){ sendNext(idx + 1); }, 600);
      },
      error: function() {
        done++; failed.push(phone);
        updateBtnLabel();
        setTimeout(function(){ sendNext(idx + 1); }, 600);
      }
    });
  }

  sendNext(0);
}
</script>
