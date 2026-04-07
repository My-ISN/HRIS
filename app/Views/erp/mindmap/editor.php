<?php
/* VIEW: erp/mindmap/editor.php
 * Variables: $map (array with map_id, title, color_theme, map_data)
 */
$mapId    = $map['map_id']      ?? null;
$mapTitle = $map['title']       ?? 'Mind Map Baru';
$mapTheme = $map['color_theme'] ?? 'colorful';
$mapData  = $map['map_data']    ?? '{"nodes":[{"id":"root","text":"Ide Utama","x":0,"y":0,"level":0,"color":"#f5c518","shape":"ellipse"}],"edges":[]}';
$mapDesc  = $map['description'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($mapTitle) ?> — Mind Map</title>

<!-- Leaaflet-like: just inline CSS, no extra deps beyond what layout provides -->
<style>
/* ── Reset editor chrome ── */
body { overflow: hidden; }
#mm-editor-wrap {
  position: fixed; inset: 0; z-index: 9000;
  display: flex; flex-direction: column;
  background: #0f172a; font-family: 'Segoe UI', sans-serif;
}

/* ── TOP BAR ── */
#mm-topbar {
  height: 56px; background: #1e293b;
  display: flex; align-items: center; padding: 0 16px; gap: 12px;
  border-bottom: 1px solid #334155; flex-shrink: 0; z-index: 10;
}
#mm-back-btn {
  width: 34px; height: 34px; background: #334155; border: none; border-radius: 8px;
  color: #94a3b8; cursor: pointer; display: flex; align-items: center; justify-content: center;
  transition: background .15s;
}
#mm-back-btn:hover { background: #475569; color: #fff; }
#mm-map-title-input {
  flex: 1; background: transparent; border: none; outline: none;
  font-size: 16px; font-weight: 700; color: #f1f5f9;
  max-width: 340px;
}
#mm-map-title-input::placeholder { color: #475569; }
.mm-tb-sep { width: 1px; height: 28px; background: #334155; }
.mm-tb-btn {
  height: 34px; padding: 0 12px; background: #334155; border: none; border-radius: 8px;
  color: #94a3b8; cursor: pointer; display: flex; align-items: center; gap: 6px;
  font-size: 12px; font-weight: 600; transition: all .15s; white-space: nowrap;
}
.mm-tb-btn:hover { background: #475569; color: #fff; }
.mm-tb-btn.primary { background: #7c3aed; color: #fff; }
.mm-tb-btn.primary:hover { background: #6d28d9; }
.mm-tb-btn.danger { color: #f87171; }
.mm-tb-btn.danger:hover { background: #450a0a; color: #fca5a5; }
#mm-save-status { font-size: 11px; color: #64748b; }

/* ── MAIN AREA ── */
#mm-main { flex: 1; display: flex; overflow: hidden; position: relative; }

/* ── CANVAS ── */
#mm-canvas-wrap {
  flex: 1; overflow: hidden; position: relative; cursor: grab;
  background: #0f172a;
}
#mm-canvas-wrap.grabbing { cursor: grabbing; }
#mm-canvas {
  position: absolute; transform-origin: 0 0;
  width: 4000px; height: 4000px;
}
#mm-canvas svg {
  position: absolute; top: 0; left: 0;
  width: 100%; height: 100%; overflow: visible; pointer-events: none;
}

/* ── NODES ── */
.mm-node {
  position: absolute;
  display: inline-flex; align-items: center; justify-content: center;
  cursor: pointer; user-select: none; transition: box-shadow .15s, transform .1s;
  padding: 8px 16px; box-sizing: border-box;
  font-size: 13px; font-weight: 600; line-height: 1.4; text-align: center;
  white-space: nowrap; /* default: 1 baris, tidak wrap */
  min-width: 60px; max-width: 300px;
}
.mm-node-inner {
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  max-width: 100%; text-align: center;
}
/* Persegi panjang — memanjang ke kanan mengikuti teks, min 120px */
.mm-node.shape-rectangle {
  border-radius: 4px;
  white-space: nowrap !important;
  min-width: 120px;
  padding: 10px 24px;
  height: 44px;
}
.mm-node.shape-rectangle .mm-node-inner {
  white-space: nowrap !important;
  overflow: visible;
}
/* Kotak rounded — bisa wrap kalau teks panjang */
.mm-node.shape-rect {
  border-radius: 10px;
  white-space: normal;
  max-width: 200px;
}
.mm-node.shape-rect .mm-node-inner {
  white-space: normal; word-break: break-word;
}
.mm-node.shape-ellipse   { border-radius: 50px; }
.mm-node:hover { transform: scale(1.04); }
.mm-node.selected {
  outline: 3px solid #a855f7; outline-offset: 3px;
  box-shadow: 0 0 0 6px rgba(168,85,247,.25);
}
.mm-node.shape-diamond {
  border-radius: 0; transform: rotate(45deg);
  min-width: 60px; min-height: 60px;
}
.mm-node.shape-diamond .mm-node-inner { transform: rotate(-45deg); }
.mm-node.shape-cloud {
  border-radius: 40px 40px 40px 40px / 30px 30px 50px 50px;
}
.mm-node.level-0 { font-size: 16px; font-weight: 800; padding: 14px 28px; }
.mm-node.level-1 { font-size: 13px; font-weight: 700; }
.mm-node.level-2 { font-size: 12px; font-weight: 600; }
.mm-node.level-3 { font-size: 11px; font-weight: 500; }

/* ── ADD CHILD BUTTON (appears on hover/select) ── */
.mm-add-child {
  position: absolute; width: 22px; height: 22px;
  background: #7c3aed; border: 2px solid #fff; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  color: #fff; font-size: 14px; cursor: pointer;
  box-shadow: 0 2px 8px rgba(0,0,0,.4);
  transition: transform .15s, background .15s;
  z-index: 5; opacity: 0; pointer-events: none;
}
.mm-add-child:hover { transform: scale(1.2); background: #6d28d9; }
.mm-node:hover .mm-add-child,
.mm-node.selected .mm-add-child { opacity: 1; pointer-events: all; }

/* ── RIGHT PANEL ── */
#mm-panel {
  width: 280px; background: #1e293b; border-left: 1px solid #334155;
  display: flex; flex-direction: column; overflow: hidden; flex-shrink: 0;
  transition: transform .2s;
}
#mm-panel.hidden { transform: translateX(280px); }
.mm-panel-header {
  padding: 14px 16px; border-bottom: 1px solid #334155;
  font-size: 12px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .06em;
}
.mm-panel-body { padding: 14px; overflow-y: auto; flex: 1; }
.mm-panel-section { margin-bottom: 18px; }
.mm-panel-label {
  font-size: 11px; font-weight: 700; color: #64748b;
  text-transform: uppercase; letter-spacing: .05em; margin-bottom: 8px; display: block;
}
.mm-input {
  width: 100%; background: #0f172a; border: 1px solid #334155; border-radius: 8px;
  color: #f1f5f9; font-size: 13px; padding: 8px 10px; outline: none;
  transition: border-color .15s;
}
.mm-input:focus { border-color: #7c3aed; }
.mm-textarea { min-height: 60px; resize: vertical; }

/* Color swatches */
.mm-color-row { display: flex; flex-wrap: wrap; gap: 6px; }
.mm-swatch {
  width: 26px; height: 26px; border-radius: 6px; cursor: pointer; border: 2px solid transparent;
  transition: transform .1s, border-color .1s;
}
.mm-swatch:hover, .mm-swatch.active { transform: scale(1.15); border-color: #fff; }

/* Shape buttons */
.mm-shape-row { display: flex; gap: 6px; }
.mm-shape-btn {
  flex: 1; padding: 8px 4px; background: #0f172a; border: 1px solid #334155;
  border-radius: 8px; color: #94a3b8; cursor: pointer; font-size: 11px;
  display: flex; flex-direction: column; align-items: center; gap: 4px; transition: all .15s;
}
.mm-shape-btn:hover, .mm-shape-btn.active { background: #7c3aed; border-color: #7c3aed; color: #fff; }
.mm-shape-icon { width: 28px; height: 18px; display: flex; align-items: center; justify-content: center; }

/* ── BG Theme grid ── */
.mm-bg-grid {
  display: grid; grid-template-columns: repeat(3, 1fr); gap: 7px;
}
.mm-bg-swatch {
  border-radius: 10px; cursor: pointer; overflow: hidden; position: relative;
  height: 52px; border: 2px solid transparent; transition: all .18s;
}
.mm-bg-swatch:hover  { transform: scale(1.05); border-color: rgba(255,255,255,.4); }
.mm-bg-swatch.active { border-color: #a855f7; box-shadow: 0 0 0 3px rgba(168,85,247,.4); }
.mm-bg-swatch-label {
  position: absolute; bottom: 3px; left: 0; right: 0; text-align: center;
  font-size: 9px; font-weight: 700; color: rgba(255,255,255,.85);
  text-shadow: 0 1px 3px rgba(0,0,0,.6); letter-spacing: .03em;
  text-transform: uppercase;
}

/* ── DELETE NODE btn ── */
#mm-delete-node-btn {
  width: 100%; padding: 9px; background: #450a0a; border: 1px solid #7f1d1d;
  border-radius: 8px; color: #fca5a5; font-size: 12px; font-weight: 600;
  cursor: pointer; transition: all .15s; margin-top: 8px;
}
#mm-delete-node-btn:hover { background: #7f1d1d; color: #fff; }

/* ── ZOOM controls ── */
#mm-zoom-ctrl {
  position: absolute; bottom: 20px; right: 20px; display: flex;
  flex-direction: column; gap: 6px; z-index: 10;
}
.mm-zoom-btn {
  width: 36px; height: 36px; background: #1e293b; border: 1px solid #334155;
  border-radius: 8px; color: #94a3b8; font-size: 18px; cursor: pointer;
  display: flex; align-items: center; justify-content: center; transition: all .15s;
}
.mm-zoom-btn:hover { background: #334155; color: #fff; }

/* ── MINIMAP ── */
#mm-minimap {
  position: absolute; bottom: 20px; left: 20px;
  width: 160px; height: 100px;
  background: rgba(30,41,59,.9); border: 1px solid #334155; border-radius: 10px;
  overflow: hidden; z-index: 10;
}

/* ── CONTEXT MENU ── */
#mm-ctx {
  position: fixed; z-index: 99999;
  background: #1e293b; border: 1px solid #334155; border-radius: 10px;
  box-shadow: 0 8px 32px rgba(0,0,0,.5); overflow: hidden; display: none; min-width: 160px;
}
.mm-ctx-item {
  padding: 9px 14px; font-size: 13px; color: #cbd5e1; cursor: pointer;
  display: flex; align-items: center; gap: 8px; transition: background .1s;
}
.mm-ctx-item:hover { background: #334155; color: #fff; }
.mm-ctx-item.danger { color: #f87171; }
.mm-ctx-item.danger:hover { background: #450a0a; }
.mm-ctx-sep { height: 1px; background: #334155; margin: 4px 0; }

/* ── INLINE EDIT ── */
.mm-node-edit {
  position: absolute; background: #1e293b; border: 2px solid #7c3aed;
  border-radius: 8px; padding: 6px 10px; color: #f1f5f9; font-size: 13px;
  font-weight: 600; outline: none; min-width: 80px; max-width: 200px;
  text-align: center; z-index: 100; resize: none;
  box-shadow: 0 4px 20px rgba(124,58,237,.4);
}

/* ── SNAP GUIDE LINES ── */
.snap-line {
  position: absolute; pointer-events: none; z-index: 20;
  background: transparent;
}
.snap-line.horizontal {
  left: 0; right: 0; height: 0;
  border-top: 1.5px dashed rgba(99,102,241,0.75);
}
.snap-line.vertical {
  top: 0; bottom: 0; width: 0;
  border-left: 1.5px dashed rgba(99,102,241,0.75);
}
.snap-dot {
  position: absolute; pointer-events: none; z-index: 21;
  width: 8px; height: 8px; border-radius: 50%;
  background: #6366f1; transform: translate(-50%,-50%);
}

/* ── TOAST-like status ── */
#mm-autosave-toast {
  position: fixed; bottom: 80px; right: 24px;
  background: #22c55e; color: #fff; padding: 8px 16px;
  border-radius: 8px; font-size: 12px; font-weight: 600;
  z-index: 99999; opacity: 0; transition: opacity .3s; pointer-events: none;
}

/* ── EMPTY PANEL (no selection) ── */
#mm-panel-empty { padding: 24px 16px; text-align: center; color: #475569; }
#mm-panel-empty i { font-size: 32px; display: block; margin-bottom: 10px; opacity: .4; }
#mm-panel-node { display: none; }

/* Background canvas selalu gelap */
</style>
</head>
<body>

<div id="mm-editor-wrap">

  <!-- TOP BAR -->
  <div id="mm-topbar">
    <button id="mm-back-btn" onclick="goBack()" title="Kembali">
      <i class="feather icon-arrow-left"></i>
    </button>
    <input type="text" id="mm-map-title-input" value="<?= esc($mapTitle) ?>" placeholder="Judul Mind Map..." maxlength="200">
    <div class="mm-tb-sep"></div>

    <button class="mm-tb-btn" onclick="addRootChild()" title="Tambah cabang dari root">
      <i class="feather icon-plus"></i> Tambah Cabang
    </button>
    <button class="mm-tb-btn" onclick="autoLayout()" title="Atur ulang posisi">
      <i class="feather icon-layout"></i> Auto Layout
    </button>
    <div class="mm-tb-sep"></div>
    <button class="mm-tb-btn" onclick="zoomFit()" title="Fit ke layar">
      <i class="feather icon-maximize-2"></i>
    </button>
    <button class="mm-tb-btn" onclick="exportPNG()" title="Export PNG">
      <i class="feather icon-image"></i> Export
    </button>

    <div style="flex:1"></div>
    <span id="mm-save-status">● Belum disimpan</span>
  </div>

  <!-- MAIN -->
  <div id="mm-main">

    <!-- CANVAS -->
    <div id="mm-canvas-wrap">
      <div id="mm-canvas">
        <svg id="mm-svg"></svg>
      </div>
      <!-- Snap guide overlay (dalam canvas-wrap, di luar mm-canvas agar tidak ikut transform) -->
      <div id="snap-overlay" style="position:absolute;inset:0;pointer-events:none;overflow:hidden;z-index:15"></div>

      <!-- Zoom controls -->
      <div id="mm-zoom-ctrl">
        <button class="mm-zoom-btn" onclick="zoom(0.15)" title="Zoom In">+</button>
        <button class="mm-zoom-btn" id="mm-zoom-label" style="font-size:11px;font-weight:700;pointer-events:none">100%</button>
        <button class="mm-zoom-btn" onclick="zoom(-0.15)" title="Zoom Out">−</button>
      </div>

      <!-- Minimap -->
      <canvas id="mm-minimap" title="Minimap"></canvas>
    </div>

    <!-- RIGHT PANEL -->
    <div id="mm-panel">
      <div class="mm-panel-header">
        <i class="feather icon-sliders" style="margin-right:6px"></i>Properties
      </div>
      <div class="mm-panel-body">

        <!-- No selection -->
        <div id="mm-panel-empty">
          <i class="feather icon-mouse-pointer"></i>
          <p style="font-size:13px;margin-bottom:16px">Klik node untuk edit<br>atau kanan-klik untuk opsi</p>
          <!-- Map-level settings -->
          <div style="text-align:left">
            <span class="mm-panel-label" style="margin-bottom:10px;display:block">Background & Style</span>
            <div class="mm-bg-grid" id="theme-selector">
              <?php
              $bgThemes = [
                'dark'       => ['label'=>'Dark',       'bg'=>'#0f172a'],
                'midnight'   => ['label'=>'Midnight',   'bg'=>'linear-gradient(135deg,#0f0c29,#302b63,#24243e)'],
                'ocean'      => ['label'=>'Ocean',      'bg'=>'linear-gradient(135deg,#0c2340,#0ea5e9,#0c2340)'],
                'forest'     => ['label'=>'Forest',     'bg'=>'linear-gradient(135deg,#052e16,#166534,#052e16)'],
                'sunset'     => ['label'=>'Sunset',     'bg'=>'linear-gradient(135deg,#450a0a,#7f1d1d,#1c1917)'],
                'purple'     => ['label'=>'Purple',     'bg'=>'linear-gradient(135deg,#2e1065,#4c1d95,#1e1b4b)'],
                'galaxy'     => ['label'=>'Galaxy',     'bg'=>'radial-gradient(ellipse at 30% 40%,#1a0533 0%,#0f172a 50%,#0c1a3a 100%)'],
                'slate'      => ['label'=>'Slate',      'bg'=>'linear-gradient(135deg,#1e293b,#334155,#1e293b)'],
                'warm'       => ['label'=>'Warm',       'bg'=>'linear-gradient(135deg,#1c0a00,#431407,#1c0a00)'],
                'teal'       => ['label'=>'Teal',       'bg'=>'linear-gradient(135deg,#042f2e,#115e59,#042f2e)'],
                'light'      => ['label'=>'Light',      'bg'=>'#f8fafc'],
                'paper'      => ['label'=>'Paper',      'bg'=>'linear-gradient(135deg,#fef9ef,#fef3c7,#fff7ed)'],
                'mint'       => ['label'=>'Mint',       'bg'=>'linear-gradient(135deg,#f0fdf4,#dcfce7,#f0fdf4)'],
                'lavender'   => ['label'=>'Lavender',   'bg'=>'linear-gradient(135deg,#f5f3ff,#ede9fe,#faf5ff)'],
                'rose'       => ['label'=>'Rose',       'bg'=>'linear-gradient(135deg,#fff1f2,#ffe4e6,#fff1f2)'],
              ];
              foreach($bgThemes as $k=>$v): ?>
              <div class="mm-bg-swatch <?= $mapTheme===$k?'active':'' ?>" data-theme="<?= $k ?>"
                   style="background:<?= $v['bg'] ?>">
                <span class="mm-bg-swatch-label"
                  style="color:<?= in_array($k,['light','paper','mint','lavender','rose'])?'rgba(0,0,0,.7)':'rgba(255,255,255,.85)' ?>">
                  <?= $v['label'] ?>
                </span>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Node selected -->
        <div id="mm-panel-node">
          <div class="mm-panel-section">
            <span class="mm-panel-label">Teks Node</span>
            <textarea class="mm-input mm-textarea" id="p-node-text" rows="2" placeholder="Isi teks node..."></textarea>
          </div>
          <div class="mm-panel-section">
            <span class="mm-panel-label">Warna</span>
            <div class="mm-color-row" id="p-color-swatches">
              <?php
              $colors = ['#f5c518','#ef4444','#f97316','#22c55e','#3b82f6','#a855f7','#ec4899','#06b6d4','#84cc16','#f59e0b','#6366f1','#14b8a6','#fff','#334155','#1e293b'];
              foreach($colors as $c): ?>
              <div class="mm-swatch" style="background:<?= $c ?>" data-color="<?= $c ?>"></div>
              <?php endforeach; ?>
              <label style="width:26px;height:26px;border-radius:6px;overflow:hidden;cursor:pointer;border:2px dashed #475569" title="Custom color">
                <input type="color" id="p-custom-color" style="opacity:0;width:1px;height:1px;position:absolute">
                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:14px">+</div>
              </label>
            </div>
          </div>
          <div class="mm-panel-section">
            <span class="mm-panel-label">Warna Teks</span>
            <div class="mm-color-row">
              <?php foreach(['#ffffff','#000000','#f5c518','#1e293b','#94a3b8'] as $c): ?>
              <div class="mm-swatch" style="background:<?= $c ?>;border:1px solid #475569" data-textcolor="<?= $c ?>"></div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="mm-panel-section">
            <span class="mm-panel-label">Bentuk</span>
            <div class="mm-shape-row" style="flex-wrap:wrap;">
              <button class="mm-shape-btn" data-shape="ellipse">
                <div class="mm-shape-icon"><svg width="28" height="18"><ellipse cx="14" cy="9" rx="12" ry="7" fill="none" stroke="currentColor" stroke-width="2"/></svg></div>
                Oval
              </button>
              <button class="mm-shape-btn" data-shape="rect">
                <div class="mm-shape-icon"><svg width="28" height="18"><rect x="2" y="3" width="24" height="12" rx="3" fill="none" stroke="currentColor" stroke-width="2"/></svg></div>
                Kotak
              </button>
              <button class="mm-shape-btn" data-shape="rectangle">
                <div class="mm-shape-icon"><svg width="28" height="18"><rect x="2" y="3" width="24" height="12" rx="0" fill="none" stroke="currentColor" stroke-width="2"/></svg></div>
                Persegi
              </button>
              <button class="mm-shape-btn" data-shape="cloud">
                <div class="mm-shape-icon"><svg width="28" height="18"><ellipse cx="14" cy="9" rx="12" ry="7" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="3,2"/></svg></div>
                Cloud
              </button>
              <button class="mm-shape-btn" data-shape="diamond">
                <div class="mm-shape-icon"><svg width="28" height="18"><polygon points="14,1 27,9 14,17 1,9" fill="none" stroke="currentColor" stroke-width="2"/></svg></div>
                Diamond
              </button>
            </div>
          </div>
          <div class="mm-panel-section">
            <span class="mm-panel-label">Ukuran Font</span>
            <select class="mm-input" id="p-font-size">
              <option value="10">Kecil (10px)</option>
              <option value="12">Normal (12px)</option>
              <option value="14" selected>Sedang (14px)</option>
              <option value="16">Besar (16px)</option>
              <option value="20">Extra Besar (20px)</option>
            </select>
          </div>
          <div class="mm-panel-section">
            <span class="mm-panel-label">Ikon Emoji</span>
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:6px" id="p-emoji-row">
              <?php foreach(['💡','🎯','🚀','⭐','❤️','✅','⚡','🔥','💎','🌟','📌','🎨','🔑','📊','💰'] as $e): ?>
              <span style="cursor:pointer;font-size:18px;padding:2px;border-radius:4px;transition:background .1s"
                    onmouseover="this.style.background='#334155'" onmouseout="this.style.background=''"
                    onclick="addEmoji('<?= $e ?>')"><?= $e ?></span>
              <?php endforeach; ?>
            </div>
          </div>
          <button id="mm-delete-node-btn" onclick="deleteSelectedNode()">
            <i class="feather icon-trash-2 mr-1"></i> Hapus Node Ini
          </button>
        </div>

      </div>
    </div>

  </div><!-- /#mm-main -->
</div><!-- /#mm-editor-wrap -->

<!-- Context Menu -->
<div id="mm-ctx">
  <div class="mm-ctx-item" onclick="ctxAddChild()">
    <i class="feather icon-plus-circle"></i> Tambah Child Node
  </div>
  <div class="mm-ctx-item" onclick="ctxAddSibling()">
    <i class="feather icon-git-branch"></i> Tambah Sibling Node
  </div>
  <div class="mm-ctx-item" onclick="ctxEdit()">
    <i class="feather icon-edit-2"></i> Edit Teks (Dbl-klik)
  </div>
  <div class="mm-ctx-sep"></div>
  <div class="mm-ctx-item" onclick="ctxDuplicate()">
    <i class="feather icon-copy"></i> Duplikat Node
  </div>
  <div class="mm-ctx-sep"></div>
  <div class="mm-ctx-item danger" onclick="ctxDelete()">
    <i class="feather icon-trash-2"></i> Hapus Node
  </div>
</div>

<!-- Autosave toast -->
<div id="mm-autosave-toast">✓ Tersimpan</div>

<!-- Hidden CSRF -->
<input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>" id="csrf-field">

<script>
// ════════════════════════════════════════════════════════════
// MIND MAP ENGINE
// ════════════════════════════════════════════════════════════

// ── State ────────────────────────────────────────────────────
var MAP_ID     = <?= json_encode($mapId) ?>;
var MAP_DATA   = <?= $mapData ?>;
var MAP_THEME  = '<?= $mapTheme ?>';
var DIRTY      = false;
var selectedId = null;
var ctxNodeId  = null;
var scale      = 1;
var panX       = 0, panY = 0;
var isPanning  = false, panStartX, panStartY;
var isDragging = false, dragNodeId, dragStartX, dragStartY, dragOrigX, dragOrigY;
// Each theme: bg, node palette, edge style, font style for nodes
var THEMES = {
  // ── Dark backgrounds ─────────────────────────────────────
  dark:      { bg:'#0f172a',
               nodes:['#f5c518','#ef4444','#f97316','#22c55e','#3b82f6','#a855f7','#ec4899','#06b6d4'],
               edgeOpacity:0.7, edgeWidth:[5,3.5,2.5,2], fontFamily:'inherit', topbarBg:'#1e293b', panelBg:'#1e293b', panelText:'#f1f5f9' },
  midnight:  { bg:'linear-gradient(135deg,#0f0c29,#302b63,#24243e)',
               nodes:['#c084fc','#818cf8','#67e8f9','#34d399','#fbbf24','#f472b6','#60a5fa','#a78bfa'],
               edgeOpacity:0.65, edgeWidth:[5,3.5,2.5,2], fontFamily:'inherit', topbarBg:'#1e1b4b', panelBg:'#1e1b4b', panelText:'#e0e7ff' },
  ocean:     { bg:'linear-gradient(135deg,#0c2340,#0ea5e9,#0c2340)',
               nodes:['#bae6fd','#7dd3fc','#38bdf8','#22d3ee','#06b6d4','#67e8f9','#a5f3fc','#e0f2fe'],
               edgeOpacity:0.55, edgeWidth:[4,3,2.5,2], fontFamily:'inherit', topbarBg:'#082f49', panelBg:'#082f49', panelText:'#e0f2fe' },
  forest:    { bg:'linear-gradient(135deg,#052e16,#166534,#052e16)',
               nodes:['#86efac','#4ade80','#22c55e','#a3e635','#84cc16','#bef264','#d9f99d','#fef9c3'],
               edgeOpacity:0.6, edgeWidth:[4,3,2.5,2], fontFamily:'inherit', topbarBg:'#052e16', panelBg:'#052e16', panelText:'#dcfce7' },
  sunset:    { bg:'linear-gradient(135deg,#450a0a,#7f1d1d,#1c1917)',
               nodes:['#fca5a5','#f87171','#fb923c','#fbbf24','#f472b6','#e879f9','#fda4af','#fed7aa'],
               edgeOpacity:0.65, edgeWidth:[5,3.5,2.5,2], fontFamily:'inherit', topbarBg:'#450a0a', panelBg:'#450a0a', panelText:'#fee2e2' },
  purple:    { bg:'linear-gradient(135deg,#2e1065,#4c1d95,#1e1b4b)',
               nodes:['#d8b4fe','#c084fc','#a855f7','#818cf8','#6366f1','#e879f9','#f0abfc','#a5b4fc'],
               edgeOpacity:0.6, edgeWidth:[5,3.5,2.5,2], fontFamily:'inherit', topbarBg:'#2e1065', panelBg:'#2e1065', panelText:'#ede9fe' },
  galaxy:    { bg:'radial-gradient(ellipse at 30% 40%,#1a0533 0%,#0f172a 50%,#0c1a3a 100%)',
               nodes:['#f5c518','#a855f7','#3b82f6','#22c55e','#ef4444','#06b6d4','#f97316','#ec4899'],
               edgeOpacity:0.7, edgeWidth:[5,3.5,2.5,2], fontFamily:'inherit', topbarBg:'#1a0533', panelBg:'#1a0533', panelText:'#f1f5f9' },
  slate:     { bg:'linear-gradient(135deg,#1e293b,#334155,#1e293b)',
               nodes:['#94a3b8','#cbd5e1','#7c3aed','#2dd4bf','#f59e0b','#34d399','#f472b6','#60a5fa'],
               edgeOpacity:0.55, edgeWidth:[4,3,2,1.5], fontFamily:'inherit', topbarBg:'#0f172a', panelBg:'#0f172a', panelText:'#e2e8f0' },
  warm:      { bg:'linear-gradient(135deg,#1c0a00,#431407,#1c0a00)',
               nodes:['#fed7aa','#fdba74','#fb923c','#f97316','#fbbf24','#fde68a','#fca5a5','#fecdd3'],
               edgeOpacity:0.65, edgeWidth:[5,3.5,2.5,2], fontFamily:'inherit', topbarBg:'#1c0a00', panelBg:'#1c0a00', panelText:'#ffedd5' },
  teal:      { bg:'linear-gradient(135deg,#042f2e,#115e59,#042f2e)',
               nodes:['#5eead4','#2dd4bf','#14b8a6','#99f6e4','#67e8f9','#a7f3d0','#6ee7b7','#34d399'],
               edgeOpacity:0.6, edgeWidth:[4,3,2.5,2], fontFamily:'inherit', topbarBg:'#042f2e', panelBg:'#042f2e', panelText:'#ccfbf1' },
  // ── Light backgrounds ────────────────────────────────────
  light:     { bg:'#f8fafc',
               nodes:['#3b82f6','#ef4444','#f97316','#22c55e','#a855f7','#ec4899','#06b6d4','#f59e0b'],
               edgeOpacity:0.7, edgeWidth:[5,3.5,2.5,2], fontFamily:'inherit', topbarBg:'#1e293b', panelBg:'#fff', panelText:'#1e293b',
               canvasTextDark:true },
  paper:     { bg:'linear-gradient(135deg,#fef9ef,#fef3c7,#fff7ed)',
               nodes:['#92400e','#d97706','#b45309','#065f46','#1d4ed8','#7c3aed','#9d174d','#0e7490'],
               edgeOpacity:0.65, edgeWidth:[4,3,2.5,2], fontFamily:'"Georgia", serif', topbarBg:'#1e293b', panelBg:'#fffbeb', panelText:'#1e293b',
               canvasTextDark:true },
  mint:      { bg:'linear-gradient(135deg,#f0fdf4,#dcfce7,#f0fdf4)',
               nodes:['#166534','#15803d','#16a34a','#0f766e','#0369a1','#7c3aed','#be185d','#b45309'],
               edgeOpacity:0.55, edgeWidth:[4,3,2,1.5], fontFamily:'inherit', topbarBg:'#052e16', panelBg:'#f0fdf4', panelText:'#052e16',
               canvasTextDark:true },
  lavender:  { bg:'linear-gradient(135deg,#f5f3ff,#ede9fe,#faf5ff)',
               nodes:['#6d28d9','#7c3aed','#8b5cf6','#4f46e5','#0369a1','#be185d','#0f766e','#b45309'],
               edgeOpacity:0.55, edgeWidth:[4,3,2,1.5], fontFamily:'inherit', topbarBg:'#2e1065', panelBg:'#f5f3ff', panelText:'#2e1065',
               canvasTextDark:true },
  rose:      { bg:'linear-gradient(135deg,#fff1f2,#ffe4e6,#fff1f2)',
               nodes:['#9f1239','#be123c','#e11d48','#b45309','#7c3aed','#0369a1','#065f46','#1d4ed8'],
               edgeOpacity:0.55, edgeWidth:[4,3,2,1.5], fontFamily:'inherit', topbarBg:'#4c0519', panelBg:'#fff1f2', panelText:'#4c0519',
               canvasTextDark:true },
};
// Backward compat
var COLORS = {};
Object.keys(THEMES).forEach(k => { COLORS[k] = THEMES[k].nodes; });

var nodes = {}; // id -> node data
var edges = []; // [{from, to}]

// ── Init ─────────────────────────────────────────────────────
function init() {
  applyTheme(MAP_THEME);

  // Load data
  (MAP_DATA.nodes || []).forEach(n => { nodes[n.id] = n; });
  edges = MAP_DATA.edges || [];

  renderAll();
  centerCanvas();
  applyTheme(MAP_THEME, false); // apply bg+panel colors — warna node dari DB tidak ditimpa
  bindCanvasEvents();
  bindPanelEvents();

  // Theme selector
  document.querySelectorAll('.mm-bg-swatch').forEach(el => {
    el.addEventListener('click', function() {
      document.querySelectorAll('.mm-bg-swatch').forEach(x => x.classList.remove('active'));
      this.classList.add('active');
      MAP_THEME = this.dataset.theme;
      applyTheme(MAP_THEME, true); // user ganti tema — recolor semua node
      markDirty();
    });
  });

  // Autosave every 30s
  // Autosave debounce — simpan 1.5 detik setelah perubahan terakhir
  var _autoSaveTimer = null;
  window._scheduleAutoSave = function() {
    clearTimeout(_autoSaveTimer);
    _autoSaveTimer = setTimeout(function() { if (DIRTY) saveMap(true); }, 1500);
  };

  // Keyboard shortcuts
  document.addEventListener('keydown', onKeydown);
}

function applyTheme(theme, forceRecolor) {
  var t = THEMES[theme] || THEMES['dark'];

  // ── 1. Background canvas ──────────────────────────────────
  var wrap = document.getElementById('mm-canvas-wrap');
  wrap.style.background = t.bg;

  // ── 2. Topbar & Panel colors ─────────────────────────────
  document.getElementById('mm-topbar').style.background   = t.topbarBg;
  document.getElementById('mm-topbar').style.borderColor  = t.topbarBg === '#1e293b' ? '#334155' : 'rgba(255,255,255,.12)';
  document.getElementById('mm-panel').style.background    = t.panelBg;
  document.getElementById('mm-panel').style.borderColor   = 'rgba(255,255,255,.1)';
  // Panel text color
  document.querySelectorAll('#mm-panel .mm-panel-label, #mm-panel .mm-panel-header').forEach(el => {
    el.style.color = t.canvasTextDark ? 'rgba(0,0,0,.5)' : '#64748b';
  });
  document.querySelectorAll('#mm-panel .mm-input, #mm-panel .mm-shape-btn').forEach(el => {
    el.style.background   = t.canvasTextDark ? '#fff' : '#0f172a';
    el.style.borderColor  = t.canvasTextDark ? '#d1d5db' : '#334155';
    el.style.color        = t.canvasTextDark ? '#111827' : '#f1f5f9';
  });
  document.querySelectorAll('#mm-panel p, #mm-panel .mm-input').forEach(el => {
    el.style.color = t.panelText;
  });

  // ── 3. Recolor nodes — HANYA jika forceRecolor=true (user ganti tema) ──
  // Saat load awal: warna dari DB dipakai apa adanya, tidak ditimpa
  if (forceRecolor && Object.keys(nodes).length > 0) {
    Object.values(nodes).forEach(function(n) {
      var palette = t.nodes;
      n.color     = palette[(n.level || 0) % palette.length];
      n.textColor = getContrastColor(n.color);
      if (t.fontFamily && t.fontFamily !== 'inherit') n.fontFamily = t.fontFamily;
      else delete n.fontFamily;
    });
    renderAll();
  }
}

// ── Render ───────────────────────────────────────────────────
function renderAll() {
  renderEdges();
  renderNodes();
  renderMinimap();
}

function renderNodes() {
  var canvas = document.getElementById('mm-canvas');
  // Remove old nodes
  canvas.querySelectorAll('.mm-node-wrap').forEach(el => el.remove());

  Object.values(nodes).forEach(n => {
    var wrap = document.createElement('div');
    wrap.className = 'mm-node-wrap';
    wrap.style.cssText = 'position:absolute;z-index:2';

    var el = document.createElement('div');
    el.className = 'mm-node shape-' + (n.shape||'ellipse') + ' level-' + (n.level||0);
    el.id = 'node-' + n.id;
    el.dataset.id = n.id;
    var t = THEMES[MAP_THEME] || THEMES['dark'];
    var nodeFont = n.fontFamily || (t.fontFamily !== 'inherit' ? t.fontFamily : '') || '';
    el.style.cssText = [
      'background:' + (n.color || '#f5c518'),
      'color:' + (n.textColor || getContrastColor(n.color||'#f5c518')),
      'font-size:' + (n.fontSize||getDefaultFontSize(n.level||0)) + 'px',
      nodeFont ? 'font-family:' + nodeFont : '',
      'left:' + (n.x - 90) + 'px',
      'top:'  + (n.y - 30) + 'px',
      'box-shadow:' + (t.canvasTextDark ? '0 2px 12px rgba(0,0,0,.15)' : '0 4px 16px rgba(0,0,0,.4)'),
    ].filter(Boolean).join(';');

    var inner = document.createElement('div');
    inner.className = 'mm-node-inner';
    inner.textContent = n.text || '';
    el.appendChild(inner);

    // Ukuran node mengikuti konten secara natural lewat CSS
    // Hanya override jika user set lebar manual (n.width)
    if (n.width) {
      el.style.width = n.width + 'px';
      el.style.whiteSpace = 'normal';
    }
    if (n.height) {
      el.style.height = n.height + 'px';
    }

    if (n.id === selectedId) el.classList.add('selected');

    // Add-child button
    var addBtn = document.createElement('div');
    addBtn.className = 'mm-add-child';
    addBtn.innerHTML = '+';
    addBtn.style.cssText = 'right:-10px;top:50%;transform:translateY(-50%)';
    addBtn.title = 'Tambah child node';
    addBtn.onclick = (e) => { e.stopPropagation(); addChildNode(n.id); };
    el.appendChild(addBtn);

    // Events
    el.addEventListener('click',      (e) => { e.stopPropagation(); selectNode(n.id); });
    el.addEventListener('dblclick',   (e) => { e.stopPropagation(); startInlineEdit(n.id); });
    el.addEventListener('contextmenu',(e) => { e.preventDefault(); e.stopPropagation(); showCtxMenu(e, n.id); });
    el.addEventListener('mousedown',  (e) => { if (e.button===0) startDragNode(e, n.id); });

    wrap.appendChild(el);
    canvas.appendChild(wrap);
  });
}

function renderEdges() {
  var svg = document.getElementById('mm-svg');
  svg.innerHTML = '';
  var et = THEMES[MAP_THEME] || THEMES['dark'];

  // ── Warna cabang: naiki ke level-1 ancestor ──────────────
  function getBranchColor(nodeId) {
    var cur = nodeId;
    for (var i = 0; i < 20; i++) {
      var n = nodes[cur];
      if (!n) break;
      if ((n.level||0) === 0) return n.color || '#f5c518';
      if ((n.level||0) === 1) return n.color || '#3b82f6';
      var pe = edges.find(function(e){ return e.to === cur; });
      if (!pe) break;
      cur = pe.from;
    }
    return (nodes[nodeId] && nodes[nodeId].color) || '#94a3b8';
  }

  // ── Ukuran & center node aktual ───────────────────────────
  function getNodeGeom(n) {
    var el = document.getElementById('node-' + n.id);
    var w, h;
    if (el) { w = el.offsetWidth; h = el.offsetHeight; }
    else {
      var tl = (n.text||'').length, lv = n.level||0;
      w = Math.max(80, tl*(lv===0?11:8)+48); h = lv===0?52:44;
    }
    return { cx:(n.x-90)+w/2, cy:(n.y-30)+h/2, hw:w/2, hh:h/2 };
  }

  // ── Titik koneksi di tepi node ────────────────────────────
  function getEdgePoint(n, other) {
    var g = getNodeGeom(n), og = getNodeGeom(other);
    var dx = og.cx - g.cx, dy = og.cy - g.cy;
    if (Math.abs(dx) >= Math.abs(dy) * 0.8)
      return { x: g.cx + (dx>0 ? g.hw : -g.hw), y: g.cy };
    return { x: g.cx, y: g.cy + (dy>0 ? g.hh : -g.hh) };
  }

  // ── Kumpulkan anak per parent ─────────────────────────────
  var childrenOf = {};
  edges.forEach(function(e) {
    if (!childrenOf[e.from]) childrenOf[e.from] = [];
    childrenOf[e.from].push(e.to);
  });

  // ── Gradient defs ─────────────────────────────────────────
  var defs = document.createElementNS('http://www.w3.org/2000/svg','defs');
  Object.keys(childrenOf).forEach(function(parentId) {
    var pNode = nodes[parentId];
    if (!pNode) return;
    var color = getBranchColor(childrenOf[parentId][0]);
    var pg    = getNodeGeom(pNode);

    childrenOf[parentId].forEach(function(childId, ci) {
      var cNode = nodes[childId];
      if (!cNode) return;
      var cp = getEdgePoint(cNode, pNode); // titik di tepi child
      var grad = document.createElementNS('http://www.w3.org/2000/svg','linearGradient');
      grad.setAttribute('id','eg_'+parentId+'_'+ci);
      grad.setAttribute('gradientUnits','userSpaceOnUse');
      grad.setAttribute('x1', pg.cx); grad.setAttribute('y1', pg.cy);
      grad.setAttribute('x2', cp.x);  grad.setAttribute('y2', cp.y);
      var s1 = document.createElementNS('http://www.w3.org/2000/svg','stop');
      s1.setAttribute('offset','0%');   s1.setAttribute('stop-color',getBranchColor(childId)); s1.setAttribute('stop-opacity','1');
      var s2 = document.createElementNS('http://www.w3.org/2000/svg','stop');
      s2.setAttribute('offset','100%'); s2.setAttribute('stop-color',getBranchColor(childId)); s2.setAttribute('stop-opacity','0.7');
      grad.appendChild(s1); grad.appendChild(s2);
      defs.appendChild(grad);
    });
  });
  svg.appendChild(defs);

  // ── Draw bracket connectors per parent ────────────────────
  Object.keys(childrenOf).forEach(function(parentId) {
    var pNode    = nodes[parentId];
    if (!pNode) return;
    var children = childrenOf[parentId].map(function(id){ return nodes[id]; }).filter(Boolean);
    if (!children.length) return;

    var color    = getBranchColor(children[0].id);
    var level    = (children[0].level || 1);
    var pg       = getNodeGeom(pNode);

    // Titik anchor di tepi parent (arah ke rata-rata posisi anak)
    var avgCX = children.reduce(function(s,c){ return s+getNodeGeom(c).cx; },0)/children.length;
    var avgCY = children.reduce(function(s,c){ return s+getNodeGeom(c).cy; },0)/children.length;
    var dxAvg = avgCX - pg.cx, dyAvg = avgCY - pg.cy;
    var parentAnchor;
    if (Math.abs(dxAvg) >= Math.abs(dyAvg)*0.8)
      parentAnchor = { x: pg.cx + (dxAvg>0 ? pg.hw : -pg.hw), y: pg.cy };
    else
      parentAnchor = { x: pg.cx, y: pg.cy + (dyAvg>0 ? pg.hh : -pg.hh) };

    // Ketebalan
    var wideArr   = [14, 8, 4, 2.5, 1.8];
    var narrowArr = [8,  4, 2, 1.5, 1.2];
    var wW = wideArr[Math.min(level-1, wideArr.length-1)];
    var wN = narrowArr[Math.min(level-1, narrowArr.length-1)];

    // Apakah koneksi horizontal atau vertikal
    var isHoriz = Math.abs(dxAvg) >= Math.abs(dyAvg) * 0.8;

    children.forEach(function(cNode, ci) {
      var cg  = getNodeGeom(cNode);
      var cp  = getEdgePoint(cNode, pNode); // titik di tepi child
      var gradId = 'eg_'+parentId+'_'+ci;

      // ── Bracket path: dari parentAnchor → titik fork → ke child ──
      // Fork point: sejajar parent anchor, mendekati child (midpoint)
      var forkX, forkY;
      if (isHoriz) {
        // Horizontal: fork di X tengah antara parent & child, Y = child
        var midX = parentAnchor.x + (cp.x - parentAnchor.x) * 0.55;
        forkX = midX;
        forkY = cp.y; // sejajar child
      } else {
        // Vertikal: fork di Y tengah, X = child
        var midY = parentAnchor.y + (cp.y - parentAnchor.y) * 0.55;
        forkX = cp.x;
        forkY = midY;
      }

      // Bezier 2 segmen: parentAnchor → fork → cp
      // Segmen 1: parentAnchor ke fork (kurva smooth keluar dari parent)
      var cx1a, cy1a, cx2a, cy2a;
      if (isHoriz) {
        cx1a = parentAnchor.x + (forkX - parentAnchor.x) * 0.7;
        cy1a = parentAnchor.y;
        cx2a = forkX;
        cy2a = parentAnchor.y + (forkY - parentAnchor.y) * 0.5;
      } else {
        cx1a = parentAnchor.x;
        cy1a = parentAnchor.y + (forkY - parentAnchor.y) * 0.7;
        cx2a = parentAnchor.x + (forkX - parentAnchor.x) * 0.5;
        cy2a = forkY;
      }

      // Segmen 2: fork ke cp (garis hampir lurus)
      var cx1b, cy1b, cx2b, cy2b;
      if (isHoriz) {
        cx1b = forkX + (cp.x - forkX) * 0.3;
        cy1b = forkY;
        cx2b = forkX + (cp.x - forkX) * 0.7;
        cy2b = cp.y;
      } else {
        cx1b = forkX;
        cy1b = forkY + (cp.y - forkY) * 0.3;
        cx2b = cp.x;
        cy2b = forkY + (cp.y - forkY) * 0.7;
      }

      var d = 'M'+parentAnchor.x+','+parentAnchor.y
        +' C'+cx1a+','+cy1a+' '+cx2a+','+cy2a+' '+forkX+','+forkY
        +' C'+cx1b+','+cy1b+' '+cx2b+','+cy2b+' '+cp.x+','+cp.y;

      // Glow
      if (level <= 2) {
        var glow = document.createElementNS('http://www.w3.org/2000/svg','path');
        glow.setAttribute('d',d); glow.setAttribute('fill','none');
        glow.setAttribute('stroke', getBranchColor(cNode.id));
        glow.setAttribute('stroke-width', wW+5);
        glow.setAttribute('opacity','0.10');
        glow.setAttribute('stroke-linecap','round');
        svg.appendChild(glow);
      }

      // Garis utama
      var path = document.createElementNS('http://www.w3.org/2000/svg','path');
      path.setAttribute('d', d);
      path.setAttribute('fill','none');
      path.setAttribute('stroke', 'url(#'+gradId+')');
      path.setAttribute('stroke-width', wW);
      path.setAttribute('opacity', et.edgeOpacity !== undefined ? et.edgeOpacity+0.05 : 0.92);
      path.setAttribute('stroke-linecap','round');
      svg.appendChild(path);
    });
  });
}

// ── Node CRUD ────────────────────────────────────────────────
function generateId() { return 'n' + Date.now() + Math.floor(Math.random()*1000); }

function getDefaultFontSize(level) { return [18,14,13,12][Math.min(level,3)]; }

function getContrastColor(hex) {
  hex = hex.replace('#','');
  if (hex.length === 3) hex = hex.split('').map(c=>c+c).join('');
  var r = parseInt(hex.substr(0,2),16), g = parseInt(hex.substr(2,2),16), b = parseInt(hex.substr(4,2),16);
  return (0.299*r + 0.587*g + 0.114*b) > 128 ? '#1e293b' : '#ffffff';
}

function getThemeColor(level) {
  var palette = COLORS[MAP_THEME] || COLORS.colorful;
  return palette[level % palette.length];
}

// Ambil warna branch dari node mana pun (naiki ke level-1 ancestor)
// Dipakai oleh addChildNode agar warna node baru sesuai cabangnya
function getBranchColorGlobal(nodeId) {
  var cur = nodeId;
  for (var i = 0; i < 20; i++) {
    var n = nodes[cur];
    if (!n) break;
    if ((n.level||0) === 0) return n.color || '#f5c518';
    if ((n.level||0) === 1) return n.color || '#3b82f6';
    var pe = edges.find(function(e){ return e.to === cur; });
    if (!pe) break;
    cur = pe.from;
  }
  return (nodes[nodeId] && nodes[nodeId].color) || '#94a3b8';
}

function addChildNode(parentId) {
  var parent = nodes[parentId];
  if (!parent) return;
  var level    = (parent.level || 0) + 1;
  var id       = generateId();
  var siblings = edges.filter(function(e){ return e.from === parentId; });

  // ── Cari posisi kosong di sekitar parent ──────────────────
  // Hitung sudut rata-rata sibling yang sudah ada, lalu taruh di sudut kosong
  var usedAngles = siblings.map(function(e) {
    var s = nodes[e.to];
    if (!s) return 0;
    return Math.atan2(s.y - parent.y, s.x - parent.x);
  });

  // Pilih sudut yang paling jauh dari semua sibling (paling kosong)
  var bestAngle = 0;
  var bestGap   = -1;
  var tries     = 16;
  for (var t = 0; t < tries; t++) {
    var candidate = (t / tries) * 2 * Math.PI - Math.PI;
    var minDist   = Math.PI * 2;
    usedAngles.forEach(function(a) {
      var diff = Math.abs(candidate - a);
      if (diff > Math.PI) diff = 2*Math.PI - diff;
      if (diff < minDist) minDist = diff;
    });
    if (minDist > bestGap) { bestGap = minDist; bestAngle = candidate; }
  }

  // Jika tidak ada sibling, pilih sudut ke kanan (0) untuk level-1,
  // atau ikuti arah dari grandparent ke parent untuk level lebih dalam
  if (!usedAngles.length) {
    if (level === 1) {
      // Bagi 360° merata berdasarkan total anak root yang sudah ada
      var rootChildren = edges.filter(function(e){ return e.from === parentId; }).length;
      bestAngle = rootChildren * (2*Math.PI / Math.max(4, rootChildren+1)) - Math.PI/2;
    } else {
      // Arahnya melanjutkan dari grandparent → parent
      var pe = edges.find(function(e){ return e.to === parentId; });
      if (pe && nodes[pe.from]) {
        bestAngle = Math.atan2(parent.y - nodes[pe.from].y, parent.x - nodes[pe.from].x);
      } else {
        bestAngle = 0;
      }
    }
  }

  var dist = [0, 250, 185, 145, 115, 95][Math.min(level, 5)];
  var x    = parent.x + Math.cos(bestAngle) * dist;
  var y    = parent.y + Math.sin(bestAngle) * dist;

  // Hindari tumpang tindih dengan node lain yang sudah ada
  var attempts = 0;
  while (attempts++ < 8) {
    var tooClose = Object.values(nodes).some(function(n) {
      return n.id !== id && Math.sqrt(Math.pow(n.x-x,2)+Math.pow(n.y-y,2)) < 80;
    });
    if (!tooClose) break;
    // Geser sedikit searah jarum jam
    bestAngle += Math.PI / 8;
    x = parent.x + Math.cos(bestAngle) * dist;
    y = parent.y + Math.sin(bestAngle) * dist;
  }

  // Warna: root tetap pakai palette, cabang baru ikut warna branch parent
  var newColor;
  if (level === 0) {
    newColor = getThemeColor(0);
  } else if (level === 1) {
    // Cabang baru dari root: ambil warna palette berikutnya yang belum dipakai
    var usedColors = edges
      .filter(function(e){ return e.from === parentId; })
      .map(function(e){ return nodes[e.to] && nodes[e.to].color; })
      .filter(Boolean);
    var palette = (THEMES[MAP_THEME] || THEMES['dark']).nodes || (COLORS[MAP_THEME] || COLORS.colorful);
    // Cari warna dari palette yang belum dipakai sibling
    newColor = palette[0];
    for (var pi = 0; pi < palette.length; pi++) {
      if (usedColors.indexOf(palette[pi]) === -1) { newColor = palette[pi]; break; }
    }
  } else {
    // Level 2+ ikut warna branch parent (konsisten satu warna per cabang)
    newColor = getBranchColorGlobal(parentId);
  }

  nodes[id] = {
    id:        id,
    text:      'Node Baru',
    x:         x,
    y:         y,
    level:     level,
    color:     newColor,
    textColor: getContrastColor(newColor),
    shape:     level === 0 ? 'ellipse' : (level === 1 ? 'rect' : 'ellipse'),
    fontSize:  getDefaultFontSize(level),
  };
  edges.push({ from: parentId, to: id });

  // TIDAK memanggil autoLayout() — node lain tidak bergeser
  markDirty();
  renderAll();
  selectNode(id);
  setTimeout(function(){ startInlineEdit(id); }, 100);
}

function addRootChild() {
  var rootId = Object.keys(nodes).find(id => (nodes[id].level||0) === 0) || Object.keys(nodes)[0];
  if (rootId) addChildNode(rootId);
}

function deleteNode(id) {
  if (!id) return;
  var n = nodes[id];
  if (n && (n.level || 0) === 0) { toastr.warning('Root node tidak bisa dihapus'); return; }
  // Recursively delete children
  var children = edges.filter(e => e.from === id).map(e => e.to);
  children.forEach(cid => deleteNode(cid));
  edges = edges.filter(e => e.from !== id && e.to !== id);
  delete nodes[id];
  if (selectedId === id) { selectedId = null; updatePanel(); }
  markDirty();
  renderAll();
}

function deleteSelectedNode() { deleteNode(selectedId); }

// ── Selection ────────────────────────────────────────────────
function selectNode(id) {
  selectedId = id;
  document.querySelectorAll('.mm-node').forEach(el => el.classList.remove('selected'));
  var el = document.getElementById('node-' + id);
  if (el) el.classList.add('selected');
  updatePanel();
}

function deselectAll() {
  selectedId = null;
  document.querySelectorAll('.mm-node').forEach(el => el.classList.remove('selected'));
  updatePanel();
}

// ── Panel ────────────────────────────────────────────────────
function updatePanel() {
  var empty  = document.getElementById('mm-panel-empty');
  var nodeP  = document.getElementById('mm-panel-node');
  if (!selectedId || !nodes[selectedId]) {
    empty.style.display  = 'block';
    nodeP.style.display  = 'none';
    return;
  }
  empty.style.display = 'none';
  nodeP.style.display = 'block';
  var n = nodes[selectedId];
  document.getElementById('p-node-text').value   = n.text || '';
  document.getElementById('p-font-size').value   = n.fontSize || getDefaultFontSize(n.level||0);
  // Highlight active color swatch
  document.querySelectorAll('[data-color]').forEach(s => {
    s.classList.toggle('active', s.dataset.color === n.color);
  });
  // Highlight active shape
  document.querySelectorAll('[data-shape]').forEach(b => {
    b.classList.toggle('active', b.dataset.shape === (n.shape||'ellipse'));
  });
}

function bindPanelEvents() {
  // Text change
  document.getElementById('p-node-text').addEventListener('input', function() {
    if (!selectedId) return;
    nodes[selectedId].text = this.value;
    var el = document.querySelector('#node-' + selectedId + ' .mm-node-inner');
    if (el) el.textContent = this.value;
    renderEdges();
    markDirty();
  });

  // Font size
  document.getElementById('p-font-size').addEventListener('change', function() {
    if (!selectedId) return;
    nodes[selectedId].fontSize = parseInt(this.value);
    renderNodes();
    renderEdges();
    markDirty();
  });

  // Color swatches
  document.querySelectorAll('[data-color]').forEach(sw => {
    sw.addEventListener('click', function() {
      if (!selectedId) return;
      nodes[selectedId].color     = this.dataset.color;
      nodes[selectedId].textColor = getContrastColor(this.dataset.color);
      renderAll();
      updatePanel();
      markDirty();
    });
  });

  // Text color
  document.querySelectorAll('[data-textcolor]').forEach(sw => {
    sw.addEventListener('click', function() {
      if (!selectedId) return;
      nodes[selectedId].textColor = this.dataset.textcolor;
      renderNodes();
      markDirty();
    });
  });

  // Custom color
  document.getElementById('p-custom-color').addEventListener('input', function() {
    if (!selectedId) return;
    nodes[selectedId].color     = this.value;
    nodes[selectedId].textColor = getContrastColor(this.value);
    renderAll();
    markDirty();
  });

  // Shape
  document.querySelectorAll('[data-shape]').forEach(btn => {
    btn.addEventListener('click', function() {
      if (!selectedId) return;
      nodes[selectedId].shape = this.dataset.shape;
      renderNodes();
      updatePanel();
      markDirty();
    });
  });
}

// ── Inline edit ──────────────────────────────────────────────
function startInlineEdit(id) {
  var n  = nodes[id];
  var el = document.getElementById('node-' + id);
  if (!el) return;

  var rect = el.getBoundingClientRect();
  var ta   = document.createElement('textarea');
  ta.className   = 'mm-node-edit';
  ta.value       = n.text || '';
  ta.style.cssText = [
    'left:' + (n.x - 90 + (parseFloat(el.style.width)||160)/2 - 70) + 'px',
    'top:'  + (n.y - 30 + (parseFloat(el.style.height)||44)/2 - 20) + 'px',
    'width:160px',
  ].join(';');

  document.getElementById('mm-canvas').appendChild(ta);
  ta.focus(); ta.select();

  var finish = () => {
    var val = ta.value.trim();
    if (val) { nodes[id].text = val; markDirty(); }
    ta.remove();
    renderNodes();
  };
  ta.addEventListener('blur', finish);
  ta.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); finish(); }
    if (e.key === 'Escape') { ta.value = n.text; finish(); }
  });
}

// ── Drag nodes ───────────────────────────────────────────────
// ── Snap Guide Lines ─────────────────────────────────────────
var SNAP_THRESHOLD = 8; // pixel jarak untuk snap (dalam koordinat canvas)

function clearSnapLines() {
  var ov = document.getElementById('snap-overlay');
  if (ov) ov.innerHTML = '';
}

function showSnapLines(snapX, snapY, cx, cy) {
  var ov = document.getElementById('snap-overlay');
  if (!ov) return;
  ov.innerHTML = '';

  // Konversi koordinat canvas → koordinat overlay (dalam pixel layar)
  // overlay ada di canvas-wrap, jadi perlu panX/panY/scale
  var wrap = document.getElementById('mm-canvas-wrap');
  var wr   = wrap.getBoundingClientRect();

  if (snapY !== null) {
    // Garis horizontal — posisi Y dalam pixel layar
    var screenY = snapY * scale + panY;
    var line = document.createElement('div');
    line.className = 'snap-line horizontal';
    line.style.top = screenY + 'px';
    ov.appendChild(line);
    // Titik di perpotongan
    var dot = document.createElement('div');
    dot.className = 'snap-dot';
    dot.style.left = (cx * scale + panX) + 'px';
    dot.style.top  = screenY + 'px';
    ov.appendChild(dot);
  }
  if (snapX !== null) {
    var screenX = snapX * scale + panX;
    var line2 = document.createElement('div');
    line2.className = 'snap-line vertical';
    line2.style.left = screenX + 'px';
    ov.appendChild(line2);
    var dot2 = document.createElement('div');
    dot2.className = 'snap-dot';
    dot2.style.left = screenX + 'px';
    dot2.style.top  = (cy * scale + panY) + 'px';
    ov.appendChild(dot2);
  }
}

function getSnapPosition(dragId, rawX, rawY) {
  var snapX = null, snapY = null;
  var snappedX = rawX, snappedY = rawY;

  Object.values(nodes).forEach(function(n) {
    if (n.id === dragId) return;
    // Snap horizontal (Y sama)
    if (Math.abs(n.y - rawY) < SNAP_THRESHOLD) {
      snappedY = n.y;
      snapY    = n.y;
    }
    // Snap vertikal (X sama)
    if (Math.abs(n.x - rawX) < SNAP_THRESHOLD) {
      snappedX = n.x;
      snapX    = n.x;
    }
  });

  return { x: snappedX, y: snappedY, snapX: snapX, snapY: snapY };
}

function startDragNode(e, id) {
  if (e.target.classList.contains('mm-add-child')) return;
  isDragging  = true; dragNodeId = id;
  dragStartX  = e.clientX; dragStartY = e.clientY;
  dragOrigX   = nodes[id].x; dragOrigY  = nodes[id].y;
  e.stopPropagation();

  var onMove = (e) => {
    if (!isDragging) return;
    var rawX = dragOrigX + (e.clientX - dragStartX) / scale;
    var rawY = dragOrigY + (e.clientY - dragStartY) / scale;

    // Cek snap
    var snap = getSnapPosition(dragNodeId, rawX, rawY);
    nodes[dragNodeId].x = snap.x;
    nodes[dragNodeId].y = snap.y;

    var el = document.getElementById('node-' + dragNodeId);
    if (el) {
      el.style.left = (snap.x - 90) + 'px';
      el.style.top  = (snap.y - 30) + 'px';
    }

    // Tampilkan guide lines jika sedang snap
    if (snap.snapX !== null || snap.snapY !== null) {
      showSnapLines(snap.snapX, snap.snapY, snap.x, snap.y);
    } else {
      clearSnapLines();
    }

    renderEdges();
  };

  var onUp = () => {
    if (isDragging) {
      isDragging = false;
      clearSnapLines();
      markDirty();
      renderMinimap();
    }
    document.removeEventListener('mousemove', onMove);
    document.removeEventListener('mouseup', onUp);
  };
  document.addEventListener('mousemove', onMove);
  document.addEventListener('mouseup', onUp);
}

// ── Pan canvas ───────────────────────────────────────────────
function bindCanvasEvents() {
  var wrap = document.getElementById('mm-canvas-wrap');

  wrap.addEventListener('mousedown', e => {
    if (e.target === wrap || e.target.id === 'mm-canvas' || e.target.tagName === 'svg' || e.target.tagName === 'path') {
      isPanning = true; panStartX = e.clientX - panX; panStartY = e.clientY - panY;
      wrap.classList.add('grabbing');
    }
  });
  document.addEventListener('mousemove', e => {
    if (!isPanning) return;
    panX = e.clientX - panStartX; panY = e.clientY - panStartY;
    applyTransform();
  });
  document.addEventListener('mouseup', () => {
    isPanning = false;
    document.getElementById('mm-canvas-wrap').classList.remove('grabbing');
  });

  // Click on canvas = deselect
  wrap.addEventListener('click', e => {
    if (e.target === wrap || e.target.id === 'mm-canvas') deselectAll();
  });

  // Scroll = zoom
  wrap.addEventListener('wheel', e => {
    e.preventDefault();
    var delta = e.deltaY > 0 ? -0.1 : 0.1;
    zoom(delta, e.clientX, e.clientY);
  }, { passive: false });

  // Right click on canvas = add node
  wrap.addEventListener('contextmenu', e => {
    if (e.target === wrap || e.target.id === 'mm-canvas') {
      e.preventDefault();
      hideCtxMenu();
    }
  });
}

function applyTransform() {
  document.getElementById('mm-canvas').style.transform = `translate(${panX}px,${panY}px) scale(${scale})`;
  document.getElementById('mm-canvas').style.transformOrigin = '0 0';
  document.getElementById('mm-zoom-label').textContent = Math.round(scale*100) + '%';
}

function zoom(delta, cx, cy) {
  var wrap   = document.getElementById('mm-canvas-wrap');
  var rect   = wrap.getBoundingClientRect();
  cx = cx !== undefined ? cx - rect.left : rect.width/2;
  cy = cy !== undefined ? cy - rect.top  : rect.height/2;

  var newScale = Math.max(0.2, Math.min(3, scale + delta));
  panX = cx - (cx - panX) * (newScale / scale);
  panY = cy - (cy - panY) * (newScale / scale);
  scale = newScale;
  applyTransform();
}

function centerCanvas() {
  var wrap  = document.getElementById('mm-canvas-wrap');
  var rect  = wrap.getBoundingClientRect();
  var allX  = Object.values(nodes).map(n => n.x);
  var allY  = Object.values(nodes).map(n => n.y);
  if (!allX.length) return;
  var cx    = (Math.min(...allX) + Math.max(...allX)) / 2;
  var cy    = (Math.min(...allY) + Math.max(...allY)) / 2;
  panX      = rect.width/2  - cx * scale;
  panY      = rect.height/2 - cy * scale;
  applyTransform();
}

function zoomFit() {
  var allX  = Object.values(nodes).map(n => n.x);
  var allY  = Object.values(nodes).map(n => n.y);
  if (!allX.length) return;
  var wrap  = document.getElementById('mm-canvas-wrap');
  var rect  = wrap.getBoundingClientRect();
  var mapW  = Math.max(...allX) - Math.min(...allX) + 300;
  var mapH  = Math.max(...allY) - Math.min(...allY) + 200;
  scale     = Math.max(0.25, Math.min(1.2, Math.min(rect.width / mapW, rect.height / mapH) * 0.85));
  centerCanvas();
}

// ── Auto Layout ──────────────────────────────────────────────
function autoLayout() {
  var rootId = Object.keys(nodes).find(function(id){ return (nodes[id].level||0) === 0; });
  if (!rootId) return;

  function getChildren(id) {
    return edges.filter(function(e){ return e.from === id; }).map(function(e){ return e.to; });
  }

  // Hitung jumlah leaf dari subtree untuk proporsional sektor
  function countLeaves(id) {
    var ch = getChildren(id);
    if (!ch.length) return 1;
    return ch.reduce(function(s,c){ return s + countLeaves(c); }, 0);
  }

  // Jarak per level — makin jauh makin padat
  var DIST = [0, 260, 190, 150, 120, 100];

  function layoutNode(id, x, y, level, angleFrom, angleTo) {
    nodes[id].x = x;
    nodes[id].y = y;
    var children = getChildren(id);
    if (!children.length) return;

    var totalLeaves = children.reduce(function(s,c){ return s + countLeaves(c); }, 0) || 1;
    var dist = DIST[Math.min(level + 1, DIST.length - 1)];
    var aStart = angleFrom;

    children.forEach(function(cid) {
      var leaves   = countLeaves(cid);
      var sector   = (angleTo - angleFrom) * (leaves / totalLeaves);
      var midAngle = aStart + sector / 2;
      var cx = x + Math.cos(midAngle) * dist;
      var cy = y + Math.sin(midAngle) * dist;
      // Sub-sector agak dipersempit agar tidak terlalu lebar di level dalam
      var subSpan = Math.min(sector * 0.88, Math.PI * 1.2);
      layoutNode(cid, cx, cy, level + 1, midAngle - subSpan/2, midAngle + subSpan/2);
      aStart += sector;
    });
  }

  nodes[rootId].x = 0;
  nodes[rootId].y = 0;
  layoutNode(rootId, 0, 0, 0, -Math.PI, Math.PI);
  renderAll();
  zoomFit();
  markDirty();
}

// ── Context Menu ─────────────────────────────────────────────
function showCtxMenu(e, id) {
  ctxNodeId = id;
  selectNode(id);
  var ctx = document.getElementById('mm-ctx');
  ctx.style.display = 'block';
  ctx.style.left    = e.clientX + 'px';
  ctx.style.top     = e.clientY + 'px';
  // Keep in viewport
  var r = ctx.getBoundingClientRect();
  if (r.right  > window.innerWidth)  ctx.style.left = (e.clientX - r.width)  + 'px';
  if (r.bottom > window.innerHeight) ctx.style.top  = (e.clientY - r.height) + 'px';
}
function hideCtxMenu() { document.getElementById('mm-ctx').style.display = 'none'; }
function ctxAddChild()   { hideCtxMenu(); addChildNode(ctxNodeId); }
function ctxEdit()       { hideCtxMenu(); startInlineEdit(ctxNodeId); }
function ctxDelete()     { hideCtxMenu(); deleteNode(ctxNodeId); }
function ctxAddSibling() {
  hideCtxMenu();
  var parentEdge = edges.find(e => e.to === ctxNodeId);
  if (parentEdge) addChildNode(parentEdge.from);
  else addChildNode(ctxNodeId);
}
function ctxDuplicate() {
  hideCtxMenu();
  var n   = nodes[ctxNodeId];
  var id  = generateId();
  nodes[id] = Object.assign({}, n, { id, x: n.x + 30, y: n.y + 40 });
  var parentEdge = edges.find(e => e.to === ctxNodeId);
  if (parentEdge) edges.push({ from: parentEdge.from, to: id });
  renderAll(); selectNode(id); markDirty();
}

document.addEventListener('click', e => {
  if (!e.target.closest('#mm-ctx')) hideCtxMenu();
});

// ── Emoji ────────────────────────────────────────────────────
function addEmoji(emoji) {
  if (!selectedId) return;
  var n = nodes[selectedId];
  var txt = n.text || '';
  if (!txt.startsWith(emoji)) n.text = emoji + ' ' + txt.trim();
  else n.text = txt.replace(emoji + ' ', '');
  document.getElementById('p-node-text').value = n.text;
  renderNodes();
  markDirty();
}

// ── Keyboard ─────────────────────────────────────────────────
function onKeydown(e) {
  if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
  if (e.key === 'Delete' || e.key === 'Backspace') { if (selectedId) { e.preventDefault(); deleteSelectedNode(); } }
  if (e.key === 'Tab')    { e.preventDefault(); if (selectedId) addChildNode(selectedId); }
  if (e.key === 'Enter')  { e.preventDefault(); if (selectedId) startInlineEdit(selectedId); }
  if (e.key === 'Escape') { deselectAll(); }
  if ((e.ctrlKey||e.metaKey) && e.key === 's') { e.preventDefault(); saveMap(); }
  if ((e.ctrlKey||e.metaKey) && e.key === '+') { e.preventDefault(); zoom(0.1); }
  if ((e.ctrlKey||e.metaKey) && e.key === '-') { e.preventDefault(); zoom(-0.1); }
}

// ── Minimap ──────────────────────────────────────────────────
function renderMinimap() {
  var canvas = document.getElementById('mm-minimap');
  var ctx    = canvas.getContext('2d');
  canvas.width = 160; canvas.height = 100;
  ctx.clearRect(0, 0, 160, 100);

  var allX = Object.values(nodes).map(n => n.x);
  var allY = Object.values(nodes).map(n => n.y);
  if (!allX.length) return;

  var minX = Math.min(...allX) - 50, maxX = Math.max(...allX) + 50;
  var minY = Math.min(...allY) - 50, maxY = Math.max(...allY) + 50;
  var scX  = 160 / (maxX - minX || 1);
  var scY  = 100 / (maxY - minY || 1);
  var sc   = Math.min(scX, scY) * 0.9;

  // Draw edges
  edges.forEach(e => {
    var n1 = nodes[e.from], n2 = nodes[e.to];
    if (!n1 || !n2) return;
    ctx.beginPath();
    ctx.moveTo((n1.x - minX) * sc, (n1.y - minY) * sc);
    ctx.lineTo((n2.x - minX) * sc, (n2.y - minY) * sc);
    ctx.strokeStyle = 'rgba(255,255,255,.3)';
    ctx.lineWidth = 1;
    ctx.stroke();
  });

  // Draw nodes
  Object.values(nodes).forEach(n => {
    ctx.beginPath();
    ctx.arc((n.x - minX)*sc, (n.y - minY)*sc, Math.max(3, 6 - (n.level||0)), 0, Math.PI*2);
    ctx.fillStyle = n.color || '#f5c518';
    ctx.fill();
  });
}

// ── Save ─────────────────────────────────────────────────────
function markDirty() {
  DIRTY = true;
  document.getElementById('mm-save-status').style.color = '#f59e0b';
  document.getElementById('mm-save-status').textContent = '● Menyimpan...';
  if (window._scheduleAutoSave) window._scheduleAutoSave();
}

function saveMap(auto) {
  var title = document.getElementById('mm-map-title-input').value.trim() || 'Mind Map Baru';
  var mapDataObj = { nodes: Object.values(nodes), edges: edges };

  $.post('<?= site_url('erp/mindmap/save') ?>', {
    map_id:      MAP_ID || 0,
    title:       title,
    color_theme: MAP_THEME,
    map_data:    JSON.stringify(mapDataObj),
    '<?= csrf_token() ?>': document.getElementById('csrf-field').value
  }, function(res) {
    if (res.result) {
      if (res.map_id && !MAP_ID) {
        MAP_ID = res.map_id;
        history.replaceState(null, '', '<?= site_url('erp/mindmap/editor/') ?>' + MAP_ID);
      }
      document.getElementById('csrf-field').value = res.csrf_hash;
      DIRTY = false;
      document.getElementById('mm-save-status').style.color = '#22c55e';
      document.getElementById('mm-save-status').textContent = '✓ Tersimpan';
      if (auto) {
        var toast = document.getElementById('mm-autosave-toast');
        toast.style.opacity = 1;
        setTimeout(() => { toast.style.opacity = 0; }, 2000);
      } else {
        toastr.success('Mind map disimpan!');
      }
    } else {
      toastr.error(res.error || 'Gagal menyimpan');
    }
  }, 'json');
}

// ── Export PNG ───────────────────────────────────────────────
function exportPNG() {
  toastr.info('Gunakan Ctrl+P atau screenshot untuk export.');
}

// ── Back ─────────────────────────────────────────────────────
function goBack() {
  if (DIRTY && !confirm('Ada perubahan belum disimpan. Keluar?')) return;
  window.location = '<?= site_url('erp/mindmap') ?>';
}

// ── Run ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', init);
window.addEventListener('beforeunload', e => {
  if (DIRTY) { e.preventDefault(); e.returnValue = ''; }
});
</script>
</body>
</html>
