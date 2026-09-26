<?php
if (!function_exists('staff_role_resource')) return;
$_qa_session  = \Config\Services::session();
$_qa_usession = $_qa_session->get('sup_username');
$_qa_uid      = $_qa_usession['sup_user_id'] ?? 0;
if (!$_qa_uid) return;

if (empty($user_info)) {
    $UsersModel = new \App\Models\UsersModel();
    $user_info  = $UsersModel->where('user_id', $_qa_uid)->first();
}

$_qa_utype    = $user_info['user_type'] ?? 'staff';
$_qa_res      = staff_role_resource();
$_qa_is_admin = in_array($_qa_utype, ['company', 'super_user']);

if (!$_qa_is_admin && !empty($user_info['user_role_id'])) {
    $RolesModel = new \App\Models\RolesModel();
    $role_row = $RolesModel->where('role_id', $user_info['user_role_id'])->first();
    if ($role_row && ((string)($role_row['role_access'] ?? '') === '1' || stripos($role_row['role_name'] ?? '', 'super admin') !== false || stripos($role_row['role_name'] ?? '', 'superadmin') !== false)) {
        $_qa_is_admin = true;
    }
}

// Admin selalu tampil, staff perlu permission quick_access
if (!$_qa_is_admin && !in_array('quick_access', $_qa_res)) return;

$_qa_map = [
    'dashboard'=>null,'attendance'=>['attendance','upattendance1','monthly_time'],
    'projects'=>['project1'],'tasks'=>['task1'],'payroll'=>['pay1','pay_history'],
    'leave'=>['leave1','leave2'],'overtime'=>['overtime_req1'],'thr'=>['thr1'],
    'employees'=>['staff2'],'recruitment'=>['ats2'],'training'=>['training1'],
    'departments'=>['department1'],'designations'=>['designation1'],
    'policies'=>['policy1'],'announcements'=>['news1'],'awards'=>['award1'],
    'travel'=>['travel1'],'transfers'=>['transfers1'],'resignations'=>['resignation1'],
    'assets'=>['asset1'],'invoices'=>['invoice2'],'estimates'=>['estimate1'],
    'clients'=>['client1'],'leads'=>['leads1'],'finance'=>['accounts1','transaction1'],
    'expenses'=>['expense1'],'reports'=>['report1','report2','report3'],
    'purchases'=>['purchases1'],'orders'=>['sales_order1'],'products'=>['product1'],
    'suppliers'=>['supplier1'],'inventory'=>['inventory'],'rentals'=>['rent_plan'],
    'tickets'=>['helpdesk1'],'holidays'=>['holiday1'],'events'=>['hr_event1'],
    'todo'=>['todo_ist'],'chat'=>['chat'],'notes'=>['notes'],
    'performance'=>['indicator1'],'profile'=>null,
];

$_qa_allowed = [];
foreach ($_qa_map as $mid => $rules) {
    if ($rules === null || $_qa_is_admin) { $_qa_allowed[] = $mid; }
    else { foreach ($rules as $r) { if (in_array($r, $_qa_res)) { $_qa_allowed[] = $mid; break; } } }
}
if (!in_array('dashboard',$_qa_allowed)) $_qa_allowed[]='dashboard';
if (!in_array('profile',$_qa_allowed)) $_qa_allowed[]='profile';

$_qa_json = json_encode(array_values($_qa_allowed));
$_qa_base = rtrim(base_url(), '/');
?>
<style>
.qa-btn{display:inline-flex;align-items:center;gap:5px;padding:4px 11px;border-radius:7px;border:1.5px solid #c5cae9;background:#f5f6ff;cursor:pointer;font-size:11.5px;font-weight:700;color:#3949AB;transition:all .15s;white-space:nowrap;position:relative;user-select:none;line-height:1.4;}
.qa-btn:hover{background:#e8eaf6;border-color:#9fa8da;}
.qa-cnt{background:#EF5350;color:#fff;border-radius:8px;font-size:9px;font-weight:800;padding:1px 4px;min-width:14px;text-align:center;display:none;line-height:13px;}
.qa-drop,.qa-sett{position:absolute;top:calc(100% + 6px);left:0;background:#fff;border-radius:13px;box-shadow:0 10px 40px rgba(0,0,0,0.17);z-index:99999;display:flex;flex-direction:column;transform:scale(0.88) translateY(-8px);transform-origin:top left;opacity:0;pointer-events:none;transition:transform .2s cubic-bezier(.34,1.56,.64,1),opacity .17s ease;}
.qa-drop{width:292px;}.qa-sett{width:305px;max-height:420px;}
.qa-drop.on,.qa-sett.on{transform:scale(1) translateY(0);opacity:1;pointer-events:all;}
.qa-head{background:linear-gradient(135deg,#5C6BC0,#3949AB);padding:10px 13px;display:flex;align-items:center;justify-content:space-between;border-radius:13px 13px 0 0;}
.qa-head h6{margin:0;font-size:11.5px;font-weight:700;color:#fff;}
.qa-head small{font-size:9px;color:rgba(255,255,255,.7);}
.qa-hbtn{background:rgba(255,255,255,.2);border:none;color:#fff;border-radius:6px;width:26px;height:26px;display:flex;align-items:center;justify-content:center;cursor:pointer;}
.qa-hbtn:hover{background:rgba(255,255,255,.35);}
.qa-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;padding:11px 9px 9px;overflow-y:auto;max-height:250px;}
.qa-sc{display:flex;flex-direction:column;align-items:center;gap:4px;padding:8px 3px 7px;border-radius:10px;background:#f5f6ff;border:1.5px solid #e8eaf6;text-decoration:none!important;transition:all .14s;min-width:0;}
.qa-sc:hover{background:#e8eaf6;border-color:#9fa8da;transform:translateY(-2px);box-shadow:0 3px 10px rgba(57,73,171,.12);}
.qa-si{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;}
.qa-sl{font-size:8.5px;font-weight:600;color:#475569;text-align:center;line-height:1.3;}
.qa-empty{grid-column:1/-1;text-align:center;padding:18px 8px;color:#94a3b8;font-size:10.5px;}
.qa-sinput{padding:8px 11px 4px;}
.qa-sinput input{width:100%;border:1.5px solid #e8eaf6;border-radius:7px;padding:6px 10px;font-size:11px;outline:none;background:#f8f9ff;}
.qa-sinput input:focus{border-color:#9fa8da;}
.qa-mlist{overflow-y:auto;flex:1;padding:3px 6px 6px;}
.qa-mr{display:flex;align-items:center;gap:8px;padding:6px 8px;border-radius:8px;cursor:pointer;border:none;background:none;width:100%;text-align:left;transition:background .1s;}
.qa-mr:hover{background:#f1f5f9;}
.qa-mi{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;}
.qa-ml{font-size:11px;font-weight:600;color:#374151;flex:1;}
.qa-tog{width:32px;height:18px;border-radius:9px;background:#e2e8f0;position:relative;flex-shrink:0;transition:background .16s;pointer-events:none;}
.qa-tog::after{content:'';position:absolute;top:1px;left:1px;width:16px;height:16px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.2);transition:left .16s;}
.qa-mr.on .qa-tog{background:#5C6BC0;}.qa-mr.on .qa-tog::after{left:15px;}
.qa-foot{padding:7px 11px 11px;border-top:1px solid #f1f5f9;display:flex;gap:6px;}
.qa-sv{flex:1;background:#3949AB;color:#fff;border:none;border-radius:8px;padding:7px;font-size:11px;font-weight:700;cursor:pointer;}
.qa-sv:hover{background:#283593;}
.qa-rs{background:#f1f5f9;color:#64748b;border:none;border-radius:8px;padding:7px 11px;font-size:11px;font-weight:600;cursor:pointer;}
.qa-rs:hover{background:#e2e8f0;}
</style>
<div style="position:relative;display:inline-block" id="qaW">
  <div class="qa-btn" id="qaB">
    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
    Quick Access <span class="qa-cnt" id="qaC">0</span>
  </div>
  <div class="qa-drop" id="qaD">
    <div class="qa-head">
      <div><h6>⚡ Quick Access</h6><small>Klik ⚙️ untuk pilih menu favorit</small></div>
      <button class="qa-hbtn" id="qaG"><svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></button>
    </div>
    <div class="qa-grid" id="qaGrid"><div class="qa-empty">Klik ⚙️ untuk atur menu.</div></div>
  </div>
  <div class="qa-sett" id="qaS">
    <div class="qa-head">
      <div><h6>⚙️ Pilih Menu Favorit</h6><small>Menu sesuai hak akses kamu</small></div>
      <button class="qa-hbtn" id="qaX">✕</button>
    </div>
    <div class="qa-sinput"><input type="text" id="qaQ" placeholder="🔍 Cari menu..."></div>
    <div class="qa-mlist" id="qaML"></div>
    <div class="qa-foot">
      <button class="qa-rs" id="qaR">Reset</button>
      <button class="qa-sv" id="qaV">💾 Simpan</button>
    </div>
  </div>
</div>
<script>
(function(){
  var K='qa_<?=(int)$_qa_uid?>',B='<?=$_qa_base?>',A=<?=$_qa_json?>;
  var DEF={
    dashboard:{l:'Dashboard',url:B+'/erp/desk',e:'🏠',c:'#5C6BC022'},
    attendance:{l:'Absensi',url:B+'/erp/attendance-list',e:'📋',c:'#26C6DA22'},
    projects:{l:'Proyek',url:B+'/erp/projects-list',e:'📁',c:'#FF704322'},
    tasks:{l:'Tasks',url:B+'/erp/tasks-list',e:'✅',c:'#66BB6A22'},
    payroll:{l:'Payroll',url:B+'/erp/payslip-history',e:'💰',c:'#42A5F522'},
    leave:{l:'Cuti',url:B+'/erp/leave-list',e:'🏖️',c:'#AB47BC22'},
    overtime:{l:'Lembur',url:B+'/erp/overtime-request',e:'⏰',c:'#FFA72622'},
    thr:{l:'THR',url:B+'/erp/thr-list',e:'🎁',c:'#EC407A22'},
    employees:{l:'Karyawan',url:B+'/erp/staff-list',e:'👥',c:'#5C6BC022'},
    recruitment:{l:'Rekrutmen',url:B+'/erp/jobs-list',e:'🧑‍💼',c:'#29B6F622'},
    training:{l:'Training',url:B+'/erp/training-sessions',e:'📚',c:'#8D6E6322'},
    departments:{l:'Departemen',url:B+'/erp/departments-list',e:'🏢',c:'#7E57C222'},
    designations:{l:'Jabatan',url:B+'/erp/designation-list',e:'🏷️',c:'#FF8A6522'},
    policies:{l:'Kebijakan',url:B+'/erp/policies-list',e:'📜',c:'#78909C22'},
    announcements:{l:'Pengumuman',url:B+'/erp/news-list',e:'📢',c:'#FFCA2822'},
    awards:{l:'Penghargaan',url:B+'/erp/awards-list',e:'🏆',c:'#FFA72622'},
    travel:{l:'Perjalanan',url:B+'/erp/business-travel',e:'✈️',c:'#26C6DA22'},
    transfers:{l:'Transfer',url:B+'/erp/transfer-list',e:'🔄',c:'#29B6F622'},
    resignations:{l:'Resign',url:B+'/erp/resignation-list',e:'🚪',c:'#EF535022'},
    assets:{l:'Aset',url:B+'/erp/assets-list',e:'🖥️',c:'#78909C22'},
    invoices:{l:'Invoice',url:B+'/erp/invoice-list',e:'🧾',c:'#EF535022'},
    estimates:{l:'Estimasi',url:B+'/erp/estimate-list',e:'📋',c:'#8D6E6322'},
    clients:{l:'Klien',url:B+'/erp/clients-list',e:'🤝',c:'#29B6F622'},
    leads:{l:'Leads',url:B+'/erp/leads-list',e:'🎯',c:'#5C6BC022'},
    finance:{l:'Keuangan',url:B+'/erp/accounts-list',e:'💳',c:'#66BB6A22'},
    expenses:{l:'Pengeluaran',url:B+'/erp/expense-list',e:'💸',c:'#FFA72622'},
    reports:{l:'Laporan',url:B+'/erp/sales-report',e:'📈',c:'#8D6E6322'},
    purchases:{l:'Pembelian',url:B+'/erp/purchase-list',e:'🛒',c:'#42A5F522'},
    orders:{l:'Order',url:B+'/erp/orders-list',e:'📦',c:'#FFA72622'},
    products:{l:'Produk',url:B+'/erp/products-list',e:'🏷️',c:'#66BB6A22'},
    suppliers:{l:'Supplier',url:B+'/erp/suppliers-list',e:'🏭',c:'#78909C22'},
    inventory:{l:'Inventori',url:B+'/erp/warehouse-list',e:'🏬',c:'#42A5F522'},
    rentals:{l:'Rental',url:B+'/erp/rentals-list',e:'🔑',c:'#FF704322'},
    tickets:{l:'Helpdesk',url:B+'/erp/support-tickets',e:'🎫',c:'#26A69A22'},
    holidays:{l:'Hari Libur',url:B+'/erp/holidays-list',e:'🌴',c:'#EC407A22'},
    events:{l:'Event',url:B+'/erp/events-list',e:'🎉',c:'#EC407A22'},
    todo:{l:'To-Do',url:B+'/erp/todo-list',e:'☑️',c:'#42A5F522'},
    chat:{l:'Chat',url:B+'/erp/erp-chat',e:'💬',c:'#26A69A22'},
    notes:{l:'Catatan',url:B+'/erp/notes-list',e:'📝',c:'#AB47BC22'},
    performance:{l:'Performa',url:B+'/erp/performance-indicator-list',e:'⭐',c:'#FFA72622'},
    profile:{l:'Profil',url:B+'/erp/my-profile',e:'👤',c:'#9C27B022'},
  };
  var MENUS=A.map(function(id){var d=DEF[id];return d?{id:id,l:d.l,url:d.url,e:d.e,c:d.c}:null;}).filter(Boolean);
  var act=[],dO=false,sO=false;
  function load(){try{var s=localStorage.getItem(K);if(s){var p=JSON.parse(s);if(Array.isArray(p)){act=p.filter(function(id){return A.indexOf(id)!==-1;});return;}}}catch(e){}act=MENUS.slice(0,4).map(function(m){return m.id;});}
  function save(){try{localStorage.setItem(K,JSON.stringify(act));}catch(e){}}
  function rGrid(){var g=document.getElementById('qaGrid'),c=document.getElementById('qaC');if(!act.length){g.innerHTML='<div class="qa-empty">Klik ⚙️ untuk atur menu.</div>';c.style.display='none';return;}c.textContent=act.length;c.style.display='inline-block';g.innerHTML=act.map(function(id){var m=MENUS.find(function(x){return x.id===id;});if(!m)return'';return'<a href="'+m.url+'" class="qa-sc"><div class="qa-si" style="background:'+m.c+'">'+m.e+'</div><span class="qa-sl">'+m.l+'</span></a>';}).join('');}
  function rList(f){f=(f||'').toLowerCase();var L=document.getElementById('qaML');var ms=f?MENUS.filter(function(m){return m.l.toLowerCase().indexOf(f)!==-1;}):MENUS;if(!ms.length){L.innerHTML='<div style="text-align:center;padding:14px;color:#94a3b8;font-size:10.5px">Tidak ditemukan</div>';return;}L.innerHTML=ms.map(function(m){var on=act.indexOf(m.id)!==-1;return'<button class="qa-mr'+(on?' on':'')+'" data-id="'+m.id+'" type="button"><div class="qa-mi" style="background:'+m.c+'">'+m.e+'</div><span class="qa-ml">'+m.l+'</span><div class="qa-tog"></div></button>';}).join('');L.querySelectorAll('.qa-mr').forEach(function(b){b.addEventListener('click',function(){var id=this.dataset.id,i=act.indexOf(id);if(i===-1){act.push(id);this.classList.add('on');}else{act.splice(i,1);this.classList.remove('on');}});});}
  var btn=document.getElementById('qaB'),drop=document.getElementById('qaD'),sett=document.getElementById('qaS');
  btn.addEventListener('click',function(e){e.stopPropagation();if(sO)return;dO=!dO;drop.classList.toggle('on',dO);});
  document.getElementById('qaG').addEventListener('click',function(e){e.stopPropagation();dO=false;drop.classList.remove('on');sO=true;rList();sett.classList.add('on');});
  document.getElementById('qaX').addEventListener('click',function(){cS(false);});
  document.getElementById('qaV').addEventListener('click',function(){cS(true);});
  document.getElementById('qaR').addEventListener('click',function(){act=[];rList(document.getElementById('qaQ').value);});
  document.getElementById('qaQ').addEventListener('input',function(){rList(this.value);});
  function cS(sv){sO=false;sett.classList.remove('on');if(sv){save();rGrid();dO=true;drop.classList.add('on');}else{load();}}
  document.addEventListener('click',function(e){var w=document.getElementById('qaW');if(w&&!w.contains(e.target)){if(dO){dO=false;drop.classList.remove('on');}if(sO){sO=false;sett.classList.remove('on');load();}}});
  load();rGrid();
})();
</script>
