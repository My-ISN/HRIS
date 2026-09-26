<?php
if (!function_exists('staff_role_resource')) return;
$_es_session  = \Config\Services::session();
$_es_usession = $_es_session->get('sup_username');
$_es_uid      = $_es_usession['sup_user_id'] ?? 0;
if (!$_es_uid) return;

if (empty($user_info)) {
    $UsersModel = new \App\Models\UsersModel();
    $user_info  = $UsersModel->where('user_id', $_es_uid)->first();
}

$_es_utype    = $user_info['user_type'] ?? 'staff';
$_es_is_admin = in_array($_es_utype, ['company', 'super_user']);

if (!$_es_is_admin && !empty($user_info['user_role_id'])) {
    $RolesModel = new \App\Models\RolesModel();
    $role_row = $RolesModel->where('role_id', $user_info['user_role_id'])->first();
    if ($role_row && ((string)($role_row['role_access'] ?? '') === '1' || stripos($role_row['role_name'] ?? '', 'super admin') !== false || stripos($role_row['role_name'] ?? '', 'superadmin') !== false)) {
        $_es_is_admin = true;
    }
}

$_es_res      = staff_role_resource();

// Admin selalu tampil, staff perlu permission employee_search
if (!$_es_is_admin && !in_array('employee_search', $_es_res)) return;

$_es_api  = site_url('erp/employees/search_json');
$_es_base = rtrim(base_url(), '/');
?>
<style>
.es-wrap{position:relative;display:inline-flex;align-items:center;}
.es-box{display:flex;align-items:center;gap:6px;background:#f8f9ff;border:1.5px solid #e2e8f0;border-radius:8px;padding:4px 11px;transition:all .15s;width:210px;}
.es-box:focus-within{border-color:#9fa8da;background:#fff;box-shadow:0 0 0 3px rgba(92,107,192,.1);}
.es-box svg{color:#94a3b8;flex-shrink:0;}
.es-box input{border:none;background:none;outline:none;font-size:11.5px;color:#374151;width:100%;line-height:1.4;}
.es-box input::placeholder{color:#94a3b8;}
.es-clr{background:none;border:none;cursor:pointer;color:#94a3b8;padding:0;display:none;line-height:1;flex-shrink:0;}
.es-clr:hover{color:#64748b;}
.es-pop{position:absolute;top:calc(100% + 6px);left:0;width:310px;background:#fff;border-radius:12px;box-shadow:0 10px 40px rgba(0,0,0,.16);z-index:99999;overflow:hidden;max-height:380px;display:flex;flex-direction:column;transform:scale(.88) translateY(-8px);transform-origin:top left;opacity:0;pointer-events:none;transition:transform .18s cubic-bezier(.34,1.56,.64,1),opacity .15s;}
.es-pop.on{transform:scale(1) translateY(0);opacity:1;pointer-events:all;}
.es-list{overflow-y:auto;flex:1;}
.es-list::-webkit-scrollbar{width:3px;}
.es-list::-webkit-scrollbar-thumb{background:#e2e8f0;border-radius:3px;}
.es-row{display:flex;align-items:center;gap:10px;padding:9px 13px;border-bottom:1px solid #f8fafc;transition:background .1s;text-decoration:none!important;color:inherit!important;}
a.es-row:hover{background:#f5f6ff;}
div.es-row{cursor:default;}
.es-row:last-child{border-bottom:none;}
.es-av{width:36px;height:36px;border-radius:50%;object-fit:cover;flex-shrink:0;background:#e8eaf6;}
.es-info{flex:1;min-width:0;}
.es-name{font-size:11.5px;font-weight:700;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.es-name em{background:#fff3cd;font-style:normal;border-radius:2px;padding:0 1px;}
.es-sub{font-size:10px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px;}
.es-chip{background:#5C6BC022;color:#3949AB;font-size:9px;font-weight:700;padding:2px 6px;border-radius:5px;white-space:nowrap;flex-shrink:0;}
.es-msg{padding:18px 13px;text-align:center;color:#94a3b8;font-size:11px;}
.es-msg span{font-size:20px;display:block;margin-bottom:4px;}
</style>
<div class="es-wrap" id="esW">
  <div class="es-box">
    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <input type="text" id="esInp" placeholder="Cari karyawan..." autocomplete="off" spellcheck="false">
    <button class="es-clr" id="esClr">
      <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
  </div>
  <div class="es-pop" id="esPop"><div class="es-list" id="esLst"></div></div>
</div>
<script>
(function(){
  var API='<?=$_es_api?>',BASE='<?=$_es_base?>';
  var inp=document.getElementById('esInp'),pop=document.getElementById('esPop'),lst=document.getElementById('esLst'),clr=document.getElementById('esClr');
  var cache=null,busy=false,tm=null;
  function hl(t,q){if(!q)return t;return t.replace(new RegExp('('+q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')+')','gi'),'<em>$1</em>');}
  function load(cb){if(cache){cb(cache);return;}if(busy)return;busy=true;lst.innerHTML='<div class="es-msg">⏳ Memuat...</div>';pop.classList.add('on');fetch(API,{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){cache=j.data||[];busy=false;cb(cache);}).catch(function(){busy=false;cache=[];lst.innerHTML='<div class="es-msg">⚠️ Gagal.</div>';});}
  function search(q){if(!q){pop.classList.remove('on');return;}load(function(staff){var ql=q.toLowerCase();var res=staff.filter(function(s){return(s.name||'').toLowerCase().indexOf(ql)!==-1||(s.email||'').toLowerCase().indexOf(ql)!==-1||(s.desig||'').toLowerCase().indexOf(ql)!==-1||(s.dept||'').toLowerCase().indexOf(ql)!==-1;});if(!res.length){lst.innerHTML='<div class="es-msg"><span>🔍</span>Tidak ditemukan: "'+q+'"</div>';pop.classList.add('on');return;}var html=res.slice(0,15).map(function(s){var sub=[s.desig,s.dept].filter(Boolean).join(' · ');var chip=s.desig?'<span class="es-chip">'+s.desig+'</span>':'';var inner='<img class="es-av" src="'+(s.photo||'')+'" onerror="this.src=\''+BASE+'/uploads/users/default.png\'">'+'<div class="es-info"><div class="es-name">'+hl(s.name||'',q)+'</div>'+(sub?'<div class="es-sub">'+sub+'</div>':'')+'</div>'+chip;return s.url?'<a class="es-row" href="'+s.url+'">'+inner+'</a>':'<div class="es-row">'+inner+'</div>';}).join('');if(res.length>15)html+='<div class="es-msg" style="padding:6px 13px;font-size:10px;">+'+(res.length-15)+' lainnya</div>';lst.innerHTML=html;pop.classList.add('on');});}
  inp.addEventListener('input',function(){var q=this.value.trim();clr.style.display=q?'inline-flex':'none';clearTimeout(tm);if(!q){pop.classList.remove('on');return;}if(!cache&&!busy)load(function(){search(inp.value.trim());});tm=setTimeout(function(){search(q);},150);});
  inp.addEventListener('focus',function(){if(this.value.trim())search(this.value.trim());});
  clr.addEventListener('click',function(e){e.preventDefault();inp.value='';clr.style.display='none';pop.classList.remove('on');inp.focus();});
  inp.addEventListener('keydown',function(e){if(e.key==='Escape'){pop.classList.remove('on');inp.blur();}if(e.key==='Enter'){var f=lst.querySelector('a.es-row');if(f)window.location.href=f.href;}});
  document.addEventListener('click',function(e){if(!document.getElementById('esW').contains(e.target))pop.classList.remove('on');});
})();
</script>
