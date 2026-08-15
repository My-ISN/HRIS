<?php
use App\Models\UsersModel;
$session   = \Config\Services::session();
$usession  = $session->get('sup_username');
$user_info = (new UsersModel())->where('user_id', $usession['sup_user_id'])->first();
$companyId = ($user_info['user_type'] === 'staff') ? $user_info['company_id'] : $usession['sup_user_id'];
$db        = \Config\Database::connect();
$contacts  = $db->table('ci_qs_contacts')->where('company_id',$companyId)->orderBy('urutan','ASC')->get()->getResultArray();
foreach ($contacts as &$con) {
    $con['items'] = $db->table('ci_qs_items')->where('contact_id',$con['id'])->orderBy('urutan','ASC')->get()->getResultArray();
}
unset($con);
$EMOJIS = ['💧','🔥','🍔','🧊','🛒','🥚','🚬','🌿','🔧','❄️','🍃','⚡','🧴','🍺','🍗','🐚','📦','🏠','🛵','🐟','🧹','🪣','🫙','🥦','🧅','🌶️','🍜','☕','🥩','🧆','🫐','🍋','🍊','🥭'];
$COLORS = ['#ff4d6d','#4cc9f0','#f77f00','#06d6a0','#7b2d8b','#f4a261','#e63946','#2196f3','#4caf50','#ff6b6b','#a855f7','#059669','#0ea5e9','#f59e0b','#6366f1','#ec4899'];
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap');
#qs-manage{font-family:'Nunito',sans-serif}
.ef{font-family:'Segoe UI Emoji','Apple Color Emoji','Noto Color Emoji',sans-serif}
.qsm-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:10px}
.qsm-title{font-size:20px;font-weight:900;color:#1a1a2e}
.qsm-back{display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border-radius:20px;background:#f0f4ff;color:#4680ff;font-size:12px;font-weight:700;text-decoration:none;border:1.5px solid #d0dcff;transition:all .15s}
.qsm-back:hover{background:#4680ff;color:#fff}
.qsm-grid{display:flex;flex-direction:column;gap:16px}
.qsm-card{background:#fff;border-radius:16px;border:1.5px solid #f0f0f8;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.05)}
.qsm-chead{display:flex;align-items:center;gap:12px;padding:14px 16px;border-bottom:1.5px solid #f5f5fa}
.qsm-cico{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
.qsm-cname{flex:1;font-size:14px;font-weight:800;color:#1a1a2e}
.qsm-cphone{font-size:12px;color:#999;font-weight:600}
.qsm-acts{display:flex;gap:6px}
.qb{width:30px;height:30px;border-radius:8px;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:13px;transition:all .15s}
.qb-e{background:#eff6ff;color:#2563eb}.qb-e:hover{background:#2563eb;color:#fff}
.qb-d{background:#fef2f2;color:#ef4444}.qb-d:hover{background:#ef4444;color:#fff}
.qsm-items{padding:10px 16px 14px}
.qsm-irow{display:flex;align-items:center;gap:8px;padding:7px 0;border-bottom:1px solid #f5f5fa}
.qsm-irow:last-child{border:none}
.qsm-iname{flex:1;font-size:13px;font-weight:700;color:#333}
.qsm-isat{font-size:11px;color:#aaa;font-weight:600;min-width:50px}
.qsm-addrow{display:flex;align-items:center;gap:8px;padding:6px 0;margin-top:4px}
.qi{height:34px;border-radius:8px;border:1.5px solid #e0e0f0;padding:0 10px;font-size:13px;font-weight:600;font-family:'Nunito',sans-serif;outline:none;transition:border-color .15s}
.qi:focus{border-color:#4680ff}
.qi-n{flex:1}.qi-s{width:80px}
.qbtn{height:34px;padding:0 14px;border-radius:8px;border:none;background:#4680ff;color:#fff;font-size:12px;font-weight:800;cursor:pointer;font-family:'Nunito',sans-serif;transition:opacity .15s}
.qbtn:hover{opacity:.85}
.qsm-new{background:#fff;border-radius:16px;border:2px dashed #d0dcff;padding:18px}
.qlbl{font-size:10px;font-weight:800;color:#bbb;text-transform:uppercase;letter-spacing:.06em;margin:10px 0 6px;display:block}
.qsm-frow{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:10px}
.qsm-frow .qi{flex:1;min-width:140px}
.eq-row{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
.eq{font-size:20px;cursor:pointer;width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;border:2px solid transparent;transition:all .12s}
.eq:hover,.eq.on{border-color:#4680ff;background:#f0f4ff}
.ec-row{display:flex;gap:8px;margin-bottom:10px;flex-wrap:wrap}
.ec{width:26px;height:26px;border-radius:50%;cursor:pointer;border:3px solid transparent;transition:all .12s}
.ec:hover,.ec.on{border-color:#1a1a2e;transform:scale(1.15)}
/* inline edit */
.ie-wrap{background:#f8f9ff;border-radius:10px;padding:8px;margin:3px 0;display:flex;align-items:center;gap:6px}
.ie-wrap .qi{height:30px;font-size:12px}
.ie-save{height:30px;padding:0 12px;border-radius:7px;border:none;background:#16a34a;color:#fff;font-size:11px;font-weight:800;cursor:pointer;font-family:'Nunito',sans-serif}
.ie-cancel{height:30px;padding:0 10px;border-radius:7px;border:1.5px solid #e0e0f0;background:#fff;color:#666;font-size:11px;font-weight:700;cursor:pointer;font-family:'Nunito',sans-serif}
/* modal */
.qs-ov{position:fixed;inset:0;background:rgba(10,10,30,.52);z-index:9999;display:flex;align-items:center;justify-content:center;opacity:0;pointer-events:none;transition:opacity .22s}
.qs-ov.on{opacity:1;pointer-events:all}
.qs-mo{background:#fff;border-radius:22px;width:100%;max-width:460px;max-height:92vh;overflow:hidden;display:flex;flex-direction:column;transform:scale(.91) translateY(20px);transition:transform .24s cubic-bezier(.34,1.3,.64,1)}
.qs-ov.on .qs-mo{transform:scale(1) translateY(0)}
.qs-mh{padding:18px 20px;display:flex;align-items:center;justify-content:space-between;background:#4680ff}
.qs-mht{font-size:16px;font-weight:900;color:#fff}
.qs-mx{background:rgba(255,255,255,.2);border:none;width:30px;height:30px;border-radius:50%;color:#fff;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center}
.qs-mb{padding:20px;overflow-y:auto;flex:1}
.qs-mf{padding:12px 20px;border-top:1px solid #f0f0f5;display:flex;gap:8px}
.qs-mc{flex:1;padding:11px;border-radius:12px;border:1.5px solid #e0e0e8;background:#fff;font-size:13px;font-weight:800;color:#777;cursor:pointer;font-family:'Nunito',sans-serif}
.qs-ms{flex:2;padding:11px;border-radius:12px;border:none;background:#4680ff;color:#fff;font-size:13px;font-weight:900;cursor:pointer;font-family:'Nunito',sans-serif}
.qs-ms:hover{opacity:.88}
/* preview card in modal */
.qp-card{border-radius:14px;padding:14px 16px;display:flex;align-items:center;gap:12px;margin-bottom:16px}
.qp-ico{width:52px;height:52px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:26px;flex-shrink:0}
.qp-name{font-size:15px;font-weight:900;color:#1a1a2e}
.qp-meta{font-size:12px;color:#999;font-weight:600}
</style>

<div id="qs-manage">
  <div class="qsm-header">
    <div class="qsm-title">⚙️ Kelola QuickSend</div>
    <a href="<?= site_url('erp/quicksend') ?>" class="qsm-back">
      <i class="feather icon-arrow-left" style="font-size:13px"></i> Kembali
    </a>
  </div>

  <!-- ── Tambah Kontak Baru ── -->
  <div class="qsm-new mb-4">
    <strong style="font-size:13px;color:#4680ff">+ Tambah Kontak Baru</strong>
    <span class="qlbl">Pilih Icon</span>
    <div class="eq-row" id="n-eq">
      <?php foreach($EMOJIS as $em): ?>
      <div class="eq ef" data-v="<?= $em ?>" onclick="pEq(this,'n')"><?= $em ?></div>
      <?php endforeach; ?>
    </div>
    <span class="qlbl">Pilih Warna</span>
    <div class="ec-row" id="n-ec">
      <?php foreach($COLORS as $col): ?>
      <div class="ec" style="background:<?= $col ?>" data-v="<?= $col ?>" onclick="pEc(this,'n')"></div>
      <?php endforeach; ?>
    </div>
    <div class="qsm-frow">
      <input class="qi" id="n-nama"     placeholder="Nama kontak">
      <textarea class="qi" id="n-hp" rows="2" placeholder="No HP (1 nomor per baris, atau pisah koma)&#10;Cth: 08123456789, 08987654321" style="resize:vertical;min-height:52px;line-height:1.5;font-family:inherit;font-size:13px"></textarea>
      <div style="font-size:10px;color:#aaa;margin-top:-6px">📱 Bisa isi multiple nomor — pisah dengan koma atau enter</div>
      <input class="qi" id="n-greeting" value="Halo" placeholder="Sapaan">
    </div>
    <button class="qbtn" style="width:100%;height:40px;font-size:14px" onclick="doSave()">Simpan Kontak</button>
    <div id="n-msg" style="margin-top:8px;font-size:12px;font-weight:700"></div>
  </div>

  <!-- ── Daftar Kontak ── -->
  <div class="qsm-grid" id="qs-grid">
  <?php foreach ($contacts as $i => $con):
    $fb = ['#ff4d6d','#4cc9f0','#f77f00','#06d6a0','#7b2d8b','#f4a261','#e63946','#2196f3','#4caf50','#ff6b6b'];
    $clr = !empty($con['color'])      ? $con['color']      : $fb[$i % count($fb)];
    $ico = !empty($con['icon_emoji']) ? $con['icon_emoji'] : '💬';
    $jd  = json_encode(['id'=>(int)$con['id'],'nama'=>$con['nama'],'hp'=>$con['no_hp'],
                        'gr'=>$con['greeting']??'Halo','ico'=>$ico,'clr'=>$clr,
                        'tpl'=>$con['msg_template']??''],
                       JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT);
  ?>
  <div class="qsm-card" id="cc-<?= $con['id'] ?>">
    <div class="qsm-chead">
      <div class="qsm-cico ef" id="ci-<?= $con['id'] ?>" style="background:<?= $clr ?>22"><?= $ico ?></div>
      <div style="flex:1">
        <div class="qsm-cname"  id="cn-<?= $con['id'] ?>"><?= esc($con['nama']) ?></div>
        <?php
          $phoneList  = array_filter(array_map('trim', preg_split('/[,;\n]+/', $con['no_hp'])));
          $phoneCount = count($phoneList);
          $phoneLabel = $phoneCount > 1
            ? '📱 ' . $phoneCount . ' nomor · ' . esc($con['greeting']??'Halo')
            : '📱 ' . esc($con['no_hp']) . ' · ' . esc($con['greeting']??'Halo');
        ?>
        <div class="qsm-cphone" id="cm-<?= $con['id'] ?>"><?= $phoneLabel ?></div>
      </div>
      <div class="qsm-acts">
        <button class="qb qb-e" data-con='<?= $jd ?>' onclick="doEdit(JSON.parse(this.getAttribute('data-con')))"><i class="feather icon-edit"></i></button>
        <button class="qb qb-d" onclick="doDel(<?= $con['id'] ?>,'<?= esc($con['nama']) ?>')"><i class="feather icon-trash-2"></i></button>
      </div>
    </div>
    <div class="qsm-items" id="ci-items-<?= $con['id'] ?>">
      <?php foreach ($con['items'] as $it): ?>
      <div class="qsm-irow" id="ir-<?= $it['id'] ?>">
        <div class="qsm-iname" id="in-<?= $it['id'] ?>"><?= esc($it['nama_item']) ?></div>
        <div class="qsm-isat"  id="is-<?= $it['id'] ?>"><?= esc($it['satuan']) ?></div>
        <button class="qb qb-e" onclick="doEditItem(<?= $it['id'] ?>,<?= $con['id'] ?>)"><i class="feather icon-edit" style="font-size:11px"></i></button>
        <button class="qb qb-d" onclick="doDelItem(<?= $it['id'] ?>,<?= $con['id'] ?>)"><i class="feather icon-x" style="font-size:11px"></i></button>
      </div>
      <?php endforeach; ?>
      <div id="ie-<?= $con['id'] ?>" style="display:none"></div>
      <div class="qsm-addrow">
        <input class="qi qi-n" id="ai-n-<?= $con['id'] ?>" placeholder="Nama item baru">
        <input class="qi qi-s" id="ai-s-<?= $con['id'] ?>" placeholder="Satuan">
        <button class="qbtn" onclick="doAddItem(<?= $con['id'] ?>)">+ Tambah</button>
      </div>
      <div id="ai-msg-<?= $con['id'] ?>" style="font-size:11px;font-weight:700;margin-top:4px"></div>
    </div>
  </div>
  <?php endforeach; ?>
  </div>
</div>

<!-- Edit Modal -->
<div class="qs-ov" id="e-ov" onclick="if(event.target===this)closeEdit()">
  <div class="qs-mo">
    <div class="qs-mh">
      <span class="qs-mht">✏️ Edit Kontak</span>
      <button class="qs-mx" onclick="closeEdit()">×</button>
    </div>
    <div class="qs-mb">
      <div class="qp-card" id="ep-card" style="background:#f0f4ff">
        <div class="qp-ico ef" id="ep-ico" style="background:#fff">💬</div>
        <div>
          <div class="qp-name" id="ep-name">Nama</div>
          <div class="qp-meta" id="ep-meta">📱 —</div>
        </div>
      </div>
      <input type="hidden" id="e-id">
      <input type="hidden" id="e-ico" value="">
      <input type="hidden" id="e-clr" value="">
      <!-- Info first - always visible -->
      <span class="qlbl">Info Kontak</span>
      <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:12px">
        <input class="qi" id="e-nama" placeholder="Nama kontak" oninput="upPrev()" style="width:100%;box-sizing:border-box">
        <textarea class="qi" id="e-hp" rows="2" oninput="upPrev()" placeholder="No HP (1 nomor per baris, atau pisah koma)&#10;Cth: 08123456789, 08987654321" style="width:100%;box-sizing:border-box;resize:vertical;min-height:52px;line-height:1.5;font-family:inherit;font-size:13px"></textarea>
        <div style="font-size:10px;color:#aaa;margin-top:-4px">📱 Bisa isi multiple nomor — pisah dengan koma atau enter</div>
      </div>
      <span class="qlbl">Template Pesan</span>
      <textarea id="e-tpl" rows="3" style="width:100%;border:1.5px solid #e0e0f0;border-radius:10px;padding:9px 11px;font-size:12px;font-family:'Nunito',sans-serif;resize:vertical;outline:none;box-sizing:border-box;color:#333;line-height:1.5" placeholder="Halo {nama}, mau pesan {pesanan}. Terima kasih 🙏"></textarea>
      <div style="font-size:10px;color:#bbb;margin:3px 0 14px">
        Placeholder: <code>{nama}</code> <code>{pesanan}</code> <code>{hp}</code>
      </div>
      <!-- Icon & Color below -->
      <span class="qlbl">Icon</span>
      <div class="eq-row" id="e-eq">
        <?php foreach($EMOJIS as $em): ?>
        <div class="eq ef" data-v="<?= $em ?>" onclick="pEq(this,'e')"><?= $em ?></div>
        <?php endforeach; ?>
      </div>
      <span class="qlbl">Warna</span>
      <div class="ec-row" id="e-ec">
        <?php foreach($COLORS as $col): ?>
        <div class="ec" style="background:<?= $col ?>" data-v="<?= $col ?>" onclick="pEc(this,'e')"></div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="qs-mf">
      <button class="qs-mc" onclick="closeEdit()">Batal</button>
      <button class="qs-ms" onclick="doSaveEdit()">
        <i class="feather icon-save" style="font-size:13px;vertical-align:middle;margin-right:4px"></i>Simpan
      </button>
    </div>
  </div>
</div>

<script>

// ── Picker helpers ────────────────────────────────────────
function pEq(el, ctx) {
  var val = el.getAttribute('data-v');
  var row = ctx==='e' ? '#e-eq' : '#n-eq';
  document.querySelectorAll(row+' .eq').forEach(function(x){x.classList.remove('on')});
  el.classList.add('on');
  var inp = ctx==='e' ? 'e-ico' : 'e-ico-new';
  // store emoji in hidden field
  if (ctx==='e') {
    document.getElementById('e-ico').value = val;
    document.getElementById('ep-ico').textContent = val;
  } else {
    // new form - store in data attribute on button or inline
    document.getElementById('n-eq').setAttribute('data-sel', val);
  }
}
function pEc(el, ctx) {
  var val = el.getAttribute('data-v');
  var row = ctx==='e' ? '#e-ec' : '#n-ec';
  document.querySelectorAll(row+' .ec').forEach(function(x){x.classList.remove('on')});
  el.classList.add('on');
  if (ctx==='e') {
    document.getElementById('e-clr').value = val;
    document.getElementById('ep-card').style.background = val+'22';
    document.getElementById('ep-ico').style.background  = val+'33';
  } else {
    document.getElementById('n-ec').setAttribute('data-sel', val);
  }
}

// default select first
document.querySelector('#n-eq .eq')?.classList.add('on');
document.querySelector('#n-ec .ec')?.classList.add('on');

// ── Live preview ──────────────────────────────────────────
function upPrev() {
  document.getElementById('ep-name').textContent = document.getElementById('e-nama').value || 'Nama';
  document.getElementById('ep-meta').textContent = '📱 '+(document.getElementById('e-hp').value||'—');
}

// ── Save New Contact ──────────────────────────────────────
function doSave() {
  var nama = document.getElementById('n-nama').value.trim();
  var hp   = document.getElementById('n-hp').value.trim();
  var gr   = document.getElementById('n-greeting').value.trim() || 'Halo';
  var msg  = document.getElementById('n-msg');
  var eqEl = document.querySelector('#n-eq .eq.on');
  var ecEl = document.querySelector('#n-ec .ec.on');
  var ico  = eqEl ? eqEl.getAttribute('data-v') : '💬';
  var clr  = ecEl ? ecEl.getAttribute('data-v') : '#ff4d6d';
  // Normalisasi multiple nomor jadi koma-separated untuk disimpan
  hp = hp.split(/[,;\n]+/).map(function(x){return x.trim();}).filter(Boolean).join(',');
  if (!nama || !hp) { msg.style.color='#ef4444'; msg.textContent='Nama dan No HP wajib.'; return; }
  var csrf = $('input[name="csrf_token"]').first().val() || '<?= csrf_hash() ?>';
  $.post('<?= site_url("erp/quicksend/save_contact") ?>', {
    type: 'add_record', nama: nama, no_hp: hp, greeting: gr,
    icon_emoji: ico, color: clr, csrf_token: csrf
  }, function(r) {
    $('input[name="csrf_token"]').val(r.csrf_hash);
    if (r.error && r.error !== '') { msg.style.color='#ef4444'; msg.textContent=r.error; }
    else { msg.style.color='#16a34a'; msg.textContent='✓ Tersimpan! Ikon: '+ico; setTimeout(function(){ location.reload(); },800); }
  }, 'json').fail(function(x){ msg.style.color='#ef4444'; msg.textContent='Error HTTP: '+x.status; });
}

// ── Open Edit Modal ───────────────────────────────────────
function doEdit(con) {
  document.getElementById('e-id').value       = con.id;
  document.getElementById('e-ico').value      = con.ico;
  document.getElementById('e-clr').value      = con.clr;
  document.getElementById('e-nama').value     = con.nama;
  document.getElementById('e-hp').value       = (con.hp||'').replace(/,\s*/g,'\n');
  // greeting field removed from UI, kept as 'Halo'
  var tplEl = document.getElementById('e-tpl');
  if (tplEl) tplEl.value = con.tpl || '';

  document.getElementById('ep-ico').textContent        = con.ico;
  document.getElementById('ep-ico').style.background   = con.clr+'33';
  document.getElementById('ep-card').style.background  = con.clr+'22';
  document.getElementById('ep-name').textContent       = con.nama;
  var _phs2 = (con.hp||'').split(/[,;\n]+/).filter(function(x){return x.trim();});
  document.getElementById('ep-meta').textContent = _phs2.length>1 ? '📱 '+_phs2.length+' nomor' : '📱 '+con.hp;

  // Pre-select emoji
  document.querySelectorAll('#e-eq .eq').forEach(function(el){
    el.classList.toggle('on', el.getAttribute('data-v') === con.ico);
  });
  // Pre-select color
  document.querySelectorAll('#e-ec .ec').forEach(function(el){
    el.classList.toggle('on', el.getAttribute('data-v') === con.clr);
  });

  document.getElementById('e-ov').classList.add('on');
  document.body.style.overflow = 'hidden';
}
function closeEdit() {
  document.getElementById('e-ov').classList.remove('on');
  document.body.style.overflow = '';
}

// ── Save Edit Contact ────────────────────────────────────
function doSaveEdit() {
  var id   = document.getElementById('e-id').value;
  var nama = document.getElementById('e-nama').value.trim();
  var hp   = document.getElementById('e-hp').value.trim();
  var tpl  = (document.getElementById('e-tpl')?.value || '').trim();
  var ico  = document.getElementById('e-ico').value;
  var clr  = document.getElementById('e-clr').value;
  if (!ico) { var eqEl = document.querySelector('#e-eq .eq.on'); ico = eqEl ? eqEl.getAttribute('data-v') : '💬'; }
  if (!clr) { var ecEl = document.querySelector('#e-ec .ec.on'); clr = ecEl ? ecEl.getAttribute('data-v') : '#ff4d6d'; }
  hp = hp.split(/[,;\n]+/).map(function(x){return x.trim();}).filter(Boolean).join(',');
  if (!id || !nama || !hp) { toastr.warning('Nama dan No HP wajib.'); return; }
  var csrf = $('input[name="csrf_token"]').first().val() || '<?= csrf_hash() ?>';

  // Save contact info
  $.post('<?= site_url("erp/quicksend/update_contact") ?>', {
    type: 'edit_record', contact_id: id, nama: nama, no_hp: hp,
    greeting: 'Halo', msg_template: tpl, icon_emoji: ico, color: clr, csrf_token: csrf
  }, function(r) {
    $('input[name="csrf_token"]').val(r.csrf_hash);
    if (r.error && r.error !== '') { toastr.error(r.error); return; }

    // Also save template separately (belt & suspenders)
    $.post('<?= site_url("erp/quicksend/save_template") ?>', {
      contact_id: id, template: tpl
    });

    var ci = document.getElementById('ci-'+id);
    if (ci) { ci.textContent = ico; ci.style.background = clr+'22'; }
    var cn = document.getElementById('cn-'+id); if (cn) cn.textContent = nama;
    var cm = document.getElementById('cm-'+id); if (cm) cm.textContent = '📱 '+hp;
    toastr.success('Kontak diperbarui!'); closeEdit();
    setTimeout(function(){ location.reload(); }, 500); // refresh data-con biar template gak stale pas dibuka lagi
  }, 'json').fail(function(x){ toastr.error('Error HTTP: '+x.status); });
}

// ── Inline Edit Item ─────────────────────────────────────
var _ce = null;
function doEditItem(iid, cid) {
  if (_ce) cancelIe(_ce.iid, _ce.cid);
  _ce = {iid: iid, cid: cid};
  var r = document.getElementById('ir-'+iid);
  var curName = document.getElementById('in-'+iid).textContent;
  var curSat  = document.getElementById('is-'+iid).textContent;
  r.style.display = 'none';
  var w = document.getElementById('ie-'+cid);
  w.style.display = 'block';
  w.innerHTML = '<div class="ie-wrap">'
    + '<input class="qi qi-n" id="ei-n-'+iid+'" value="'+curName.replace(/"/g,'&quot;')+'" placeholder="Nama item">'
    + '<input class="qi qi-s" id="ei-s-'+iid+'" value="'+curSat.replace(/"/g,'&quot;')+'" placeholder="Satuan">'
    + '<button class="ie-save" onclick="saveIe('+iid+','+cid+')">Simpan</button>'
    + '<button class="ie-cancel" onclick="cancelIe('+iid+','+cid+')">Batal</button>'
    + '</div>';
  document.getElementById('ei-n-'+iid).focus();
}
function cancelIe(iid, cid) {
  var r = document.getElementById('ir-'+iid); if (r) r.style.display = 'flex';
  var w = document.getElementById('ie-'+cid); if (w) { w.style.display='none'; w.innerHTML=''; }
  _ce = null;
}
function saveIe(iid, cid) {
  var nama = document.getElementById('ei-n-'+iid).value.trim();
  var sat  = document.getElementById('ei-s-'+iid).value.trim();
  if (!nama) { toastr.warning('Nama wajib.'); return; }
  var csrf1=$('input[name="csrf_token"]').first().val()||'<?= csrf_hash() ?>';
  $.post('<?= site_url("erp/quicksend/update_item") ?>',
    {type:'edit_record',item_id:iid,nama_item:nama,satuan:sat,csrf_token:csrf1},
  function(r){
    $('input[name="csrf_token"]').val(r.csrf_hash);
    if(r.error&&r.error!==''){toastr.error(r.error);return;}
    document.getElementById('in-'+iid).textContent=nama;
    document.getElementById('is-'+iid).textContent=sat;
    cancelIe(iid,cid);toastr.success('Item diperbarui!');
  },'json');
}

// ── Add Item ─────────────────────────────────────────────
function doAddItem(cid) {
  var nama = document.getElementById('ai-n-'+cid).value.trim();
  var sat  = document.getElementById('ai-s-'+cid).value.trim();
  var msg  = document.getElementById('ai-msg-'+cid);
  if (!nama) { msg.style.color='#ef4444'; msg.textContent='Nama item wajib.'; return; }
  var csrf2=$('input[name="csrf_token"]').first().val()||'<?= csrf_hash() ?>';
  $.post('<?= site_url("erp/quicksend/save_item") ?>',
    {type:'add_record',contact_id:cid,nama_item:nama,satuan:sat,csrf_token:csrf2},
  function(r){
    if (r.success) {
      msg.style.color='#16a34a'; msg.textContent='✓ Ditambahkan';
      var wrap = document.getElementById('ci-items-'+cid);
      var row  = document.createElement('div');
      row.className = 'qsm-irow'; row.id = 'ir-'+r.item_id;
      row.innerHTML = '<div class="qsm-iname" id="in-'+r.item_id+'">'+nama+'</div>'
        + '<div class="qsm-isat" id="is-'+r.item_id+'">'+sat+'</div>'
        + '<button class="qb qb-e" onclick="doEditItem('+r.item_id+','+cid+')"><i class="feather icon-edit" style="font-size:11px"></i></button>'
        + '<button class="qb qb-d" onclick="doDelItem('+r.item_id+','+cid+')"><i class="feather icon-x" style="font-size:11px"></i></button>';
      wrap.insertBefore(row, wrap.querySelector('.qsm-addrow'));
      document.getElementById('ai-n-'+cid).value = '';
      document.getElementById('ai-s-'+cid).value = '';
      setTimeout(function(){ msg.textContent=''; }, 2000);
    $('input[name="csrf_token"]').val(r.csrf_hash);
    } else { msg.style.color='#ef4444'; msg.textContent = r.error||'Gagal.'; }
  }, 'json');
}

// ── Delete Item ──────────────────────────────────────────
function doDelItem(iid, cid) {
  if (!confirm('Hapus item ini?')) return;
  var csrf3=$('input[name="csrf_token"]').first().val()||'<?= csrf_hash() ?>';
  $.post('<?= site_url("erp/quicksend/delete_item") ?>',
    {type:'delete_record',item_id:iid,csrf_token:csrf3},
  function(r){
    $('input[name="csrf_token"]').val(r.csrf_hash);
    if(r.error&&r.error!==''){toastr.error(r.error);return;}
    document.getElementById('ir-'+iid)?.remove(); toastr.success('Dihapus');
  }, 'json');
}

// ── Delete Contact ───────────────────────────────────────
function doDel(id, nama) {
  if (!confirm('Hapus "'+nama+'" beserta semua item?')) return;
  var csrf4=$('input[name="csrf_token"]').first().val()||'<?= csrf_hash() ?>';
  $.post('<?= site_url("erp/quicksend/delete_contact") ?>',
    {type:'delete_record',contact_id:id,csrf_token:csrf4},
  function(r){
    $('input[name="csrf_token"]').val(r.csrf_hash);
    if(r.error&&r.error!==''){toastr.error(r.error);return;}
    document.getElementById('cc-'+id)?.remove(); toastr.success('Kontak dihapus');
  }, 'json');
}
</script>
