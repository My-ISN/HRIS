<?php
$admin_fee = $admin_fee ?? get_rental_admin_fee(2);
$deposit_ktp = $deposit_ktp ?? get_rental_deposit_ktp(2);
$deposit_standar = $deposit_standar ?? get_rental_deposit_standar(2);
$laptops             = $laptops ?? [];
$accessories         = $accessories ?? [];
$harga_table         = $harga_table ?? [];
$jaminan_pribadi     = $jaminan_pribadi ?? [];
$jaminan_perusahaan  = $jaminan_perusahaan ?? [];
$rental_type_default = $rental_type_default ?? 'pribadi';
$tau_dari_options    = $tau_dari_options ?? [];
$active_referral_code = $active_referral_code ?? '';
$active_referrer     = $active_referrer ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= $title ?? 'Form Sewa Laptop' ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }

@keyframes ocrGlow {
  0% { border-color: #00C896; box-shadow: 0 0 0 4px rgba(0,200,150,0.35); }
  50% { border-color: #00C896; box-shadow: 0 0 0 6px rgba(0,200,150,0.45); }
  100% { border-color: var(--border); box-shadow: none; }
}
@keyframes ocrSpin {
  to { transform: rotate(360deg); }
}
@keyframes fadeInCustom {
  from { opacity: 0; transform: translateY(-4px); }
  to { opacity: 1; transform: translateY(0); }
}
.ocr-highlight {
  animation: ocrGlow 2.5s ease-out;
  border-color: #00C896 !important;
}

:root {
  --primary: #6C3CE1;
  --primary-light: #EDE9FF;
  --accent: #FF6B35;
  --success: #00C896;
  --bg: #F5F4FB;
  --card: #FFFFFF;
  --text: #1A1A2E;
  --muted: #8B8B9E;
  --border: #E8E6F0;
  --radius: 16px;
}

body {
  font-family: 'Plus Jakarta Sans', sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  padding-bottom: 100px;
}

/* Header */
.header {
  background: linear-gradient(135deg, var(--primary) 0%, #9B5FF4 100%);
  padding: 48px 20px 28px;
  text-align: center;
  position: relative;
  overflow: hidden;
}
.header::before {
  content: '';
  position: absolute;
  width: 200px; height: 200px;
  border-radius: 50%;
  background: rgba(255,255,255,.08);
  top: -60px; right: -40px;
}
.header::after {
  content: '';
  position: absolute;
  width: 120px; height: 120px;
  border-radius: 50%;
  background: rgba(255,255,255,.06);
  bottom: -20px; left: 20px;
}
.header-icon {
  width: 56px; height: 56px;
  background: rgba(255,255,255,.2);
  border-radius: 18px;
  display: flex; align-items: center; justify-content: center;
  margin: 0 auto 12px;
  font-size: 26px;
}
.header h1 {
  color: #fff;
  font-size: 22px;
  font-weight: 800;
  letter-spacing: -.3px;
}
.header p {
  color: rgba(255,255,255,.75);
  font-size: 13px;
  margin-top: 4px;
}

/* Step indicator */
.steps {
  display: flex;
  gap: 0;
  padding: 0 20px;
  margin: -1px 0 0;
  background: var(--primary);
  padding: 0 12px 18px;
  justify-content: center;
  gap: 6px;
  display: flex;
  align-items: center;
}
.step {
  display: flex; align-items: center; gap: 6px;
  font-size: 11px; color: rgba(255,255,255,.65);
  font-weight: 600;
  cursor: pointer;
  user-select: none;
  transition: all .2s;
}
.step:hover { color: #fff; }
.step.active { color: #fff; font-weight: 700; }
.step.done { color: rgba(255,255,255,.9); }
.step-num {
  width: 22px; height: 22px;
  border-radius: 50%;
  background: rgba(255,255,255,.2);
  display: flex; align-items: center; justify-content: center;
  font-size: 10px; font-weight: 700; color: rgba(255,255,255,.7);
  transition: all .2s;
}
.step.active .step-num {
  background: #fff;
  color: var(--primary);
  box-shadow: 0 0 10px rgba(255,255,255,.4);
}
.step.done .step-num { background: #00C896; color: #fff; font-weight: 800; }
.step-line { width: 18px; height: 2px; background: rgba(255,255,255,.25); transition: background .3s; }
.step-line.active { background: #00C896; }

/* Wizard Step Navigation & Panes */
.step-pane {
  display: none;
  animation: fadeInStep .25s ease-out;
}
.step-pane.active {
  display: block;
}
@keyframes fadeInStep {
  from { opacity: 0; transform: translateY(6px); }
  to { opacity: 1; transform: translateY(0); }
}

.wizard-nav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-top: 16px;
  margin-bottom: 24px;
}
.btn-prev {
  background: #fff;
  border: 1.5px solid var(--border);
  color: var(--text);
  font-size: 13.5px;
  font-weight: 700;
  padding: 13px 18px;
  border-radius: 12px;
  cursor: pointer;
  transition: all .2s;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
}
.btn-prev:hover {
  background: var(--bg);
  border-color: var(--primary);
  color: var(--primary);
}
.btn-next {
  background: linear-gradient(135deg, var(--primary), #9B5FF4);
  color: #fff;
  border: none;
  font-size: 14px;
  font-weight: 700;
  padding: 13px 22px;
  border-radius: 12px;
  cursor: pointer;
  box-shadow: 0 4px 14px rgba(108, 60, 225, .25);
  transition: all .2s;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  flex: 1;
  justify-content: center;
  white-space: nowrap;
}
.btn-next:hover {
  opacity: .95;
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(108, 60, 225, .35);
}
.btn-submit-order {
  background: linear-gradient(135deg, #00C896, #00A878);
  color: #fff;
  border: none;
  font-size: 15px;
  font-weight: 800;
  padding: 14px 22px;
  border-radius: 12px;
  cursor: pointer;
  box-shadow: 0 4px 16px rgba(0, 200, 150, .3);
  transition: all .2s;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  flex: 1;
  justify-content: center;
  white-space: nowrap;
}
.btn-submit-order:hover {
  opacity: .95;
  transform: translateY(-1px);
}

/* Content */
.content { padding: 16px; max-width: 480px; margin: 0 auto; }

/* Section card */
.card {
  background: var(--card);
  border-radius: var(--radius);
  padding: 20px;
  margin-bottom: 12px;
  box-shadow: 0 2px 12px rgba(108,60,225,.06);
}
.card-title {
  font-size: 13px;
  font-weight: 700;
  color: var(--primary);
  text-transform: uppercase;
  letter-spacing: .5px;
  margin-bottom: 16px;
  display: flex; align-items: center; gap: 8px;
}
.card-title span { font-size: 16px; }

/* Form elements */
.form-group { margin-bottom: 14px; }
label {
  display: block;
  font-size: 12px;
  font-weight: 600;
  color: var(--muted);
  margin-bottom: 6px;
  text-transform: uppercase;
  letter-spacing: .4px;
}
input, select, textarea {
  width: 100%;
  padding: 13px 15px;
  border: 1.5px solid var(--border);
  border-radius: 12px;
  font-size: 15px;
  font-family: inherit;
  color: var(--text);
  background: #FAFAFA;
  transition: all .2s;
  outline: none;
  -webkit-appearance: none;
  appearance: none;
}
input:focus, select:focus, textarea:focus {
  border-color: var(--primary);
  background: #fff;
  box-shadow: 0 0 0 3px rgba(108,60,225,.1);
}
textarea { min-height: 80px; resize: vertical; }

/* Laptop selector */
.laptop-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.laptop-card {
  border: 2px solid var(--border);
  border-radius: 14px;
  cursor: pointer;
  transition: all .2s;
  position: relative;
  overflow: hidden;
  background: #fff;
}
.laptop-card.selected {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(108,60,225,.15);
}
.laptop-card.selected .laptop-check {
  opacity: 1; transform: scale(1);
}
.laptop-check {
  position: absolute;
  top: 8px; right: 8px;
  width: 22px; height: 22px;
  background: var(--primary);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  color: #fff; font-size: 11px; font-weight: 800;
  opacity: 0; transform: scale(.6);
  transition: all .2s;
  z-index: 2;
}
.laptop-img-wrap {
  width: 100%; height: 110px;
  background: #F5F4FF;
  display: flex; align-items: center; justify-content: center;
  overflow: hidden;
  border-bottom: 1px solid var(--border);
  position: relative;
}
.laptop-img-wrap img {
  width: 100%; height: 100%;
  object-fit: cover;
  transition: transform .3s;
  pointer-events: none;
}
.laptop-card:active .laptop-img-wrap img { transform: scale(1.04); }
.btn-zoom-laptop {
  position: absolute;
  bottom: 6px;
  right: 6px;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.9);
  backdrop-filter: blur(4px);
  border: 1px solid rgba(0, 0, 0, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  cursor: pointer;
  box-shadow: 0 2px 6px rgba(0,0,0,0.15);
  transition: all .2s;
  z-index: 3;
}
.btn-zoom-laptop:hover {
  background: #fff;
  transform: scale(1.1);
}
.laptop-img-placeholder {
  font-size: 36px; color: var(--border);
  pointer-events: none;
}
.laptop-info { padding: 10px; }
.laptop-code {
  font-size: 10px; font-weight: 700;
  color: var(--primary); margin-bottom: 3px;
  text-transform: uppercase; letter-spacing: .4px;
}
.laptop-name {
  font-size: 13px; font-weight: 700;
  color: var(--text); line-height: 1.3;
}
.laptop-spec {
  font-size: 11px; color: var(--muted);
  margin-top: 4px;
}

/* Lightbox */
#lightbox {
  display: none; position: fixed; inset: 0; z-index: 9999;
  background: rgba(0,0,0,.92);
  align-items: center; justify-content: center;
  padding: 20px;
}
#lightbox.open { display: flex; }
#lightbox-close {
  position: fixed; top: 16px; right: 16px;
  width: 44px; height: 44px; border-radius: 50%;
  background: #fff; border: none;
  color: #333; font-size: 20px; font-weight: 700; cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  z-index: 10000;
  box-shadow: 0 2px 12px rgba(0,0,0,.3);
}

/* Price display */
.price-display {
  background: linear-gradient(135deg, #1A1A2E, #2D2D5E);
  border-radius: 14px;
  padding: 18px;
  color: #fff;
  margin-bottom: 12px;
}
.price-row {
  display: flex; justify-content: space-between; align-items: center;
  padding: 4px 0;
  font-size: 13px;
  color: rgba(255,255,255,.7);
}
.price-total {
  display: flex; justify-content: space-between; align-items: center;
  padding-top: 12px; margin-top: 8px;
  border-top: 1px solid rgba(255,255,255,.15);
}
.price-total .label { font-size: 14px; font-weight: 600; }
.price-total .amount {
  font-size: 22px; font-weight: 800;
  color: #fff;
}

/* Duration pills */
.duration-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 8px; }
.duration-pill {
  text-align: center;
  border: 2px solid var(--border);
  border-radius: 10px;
  padding: 10px 4px;
  cursor: pointer;
  transition: all .2s;
}
.duration-pill.selected {
  border-color: var(--primary);
  background: var(--primary-light);
  color: var(--primary);
}
.duration-pill .days { font-size: 16px; font-weight: 800; }
.duration-pill .price-per { font-size: 10px; color: var(--muted); }
.duration-pill.selected .price-per { color: var(--primary); }

/* Radio group */
.radio-group { display: flex; flex-direction: column; gap: 8px; }
.radio-item {
  display: flex; align-items: center; gap: 12px;
  padding: 13px 15px;
  border: 2px solid var(--border);
  border-radius: 12px;
  cursor: pointer;
  transition: all .2s;
}
.radio-item.selected {
  border-color: var(--primary);
  background: var(--primary-light);
}
.radio-dot {
  width: 18px; height: 18px;
  border: 2px solid var(--border);
  border-radius: 50%;
  flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
}
.radio-item.selected .radio-dot {
  border-color: var(--primary);
  background: var(--primary);
}
.radio-item.selected .radio-dot::after {
  content: '';
  width: 6px; height: 6px;
  border-radius: 50%;
  background: #fff;
}
.radio-label { font-size: 14px; font-weight: 600; }
.radio-desc { font-size: 12px; color: var(--muted); }

/* Submit button (deprecated fixed bar) */
.btn-submit {
  display: none;
}
.btn {
  width: 100%;
  padding: 16px;
  background: linear-gradient(135deg, var(--primary), #9B5FF4);
  color: #fff;
  border: none;
  border-radius: 14px;
  font-size: 16px;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center; gap: 8px;
  transition: transform .15s, box-shadow .15s;
  box-shadow: 0 4px 20px rgba(108,60,225,.4);
}
.btn:active { transform: scale(.98); }

/* Success screen */
.success-screen {
  display: none;
  text-align: center;
  padding: 60px 20px;
}
.success-icon {
  width: 80px; height: 80px;
  background: linear-gradient(135deg, var(--success), #00E5A8);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 36px;
  margin: 0 auto 20px;
  box-shadow: 0 8px 24px rgba(0,200,150,.3);
}
.success-screen h2 { font-size: 24px; font-weight: 800; margin-bottom: 8px; }
.success-screen p { color: var(--muted); font-size: 14px; line-height: 1.6; }
.order-badge {
  display: inline-block;
  background: var(--primary-light);
  color: var(--primary);
  font-weight: 700;
  font-size: 13px;
  padding: 8px 20px;
  border-radius: 20px;
  margin: 16px 0;
}

@media (min-width: 481px) {
  body { max-width: 480px; margin: 0 auto; }
  .btn-submit { left: 50%; transform: translateX(-50%); width: 480px; }
}

/* Force mobile feel on all screens */
html { font-size: 16px; }
* { -webkit-tap-highlight-color: transparent; }
input:not([type="checkbox"]):not([type="radio"]), select, textarea, button { -webkit-appearance: none; appearance: none; }
input[type="checkbox"], input[type="radio"] { -webkit-appearance: auto; appearance: auto; }
body { -webkit-font-smoothing: antialiased; }

.acc-item.selected {
  border-color: var(--primary);
  background: var(--primary-light) !important;
}
.acc-item.selected .acc-check {
  background: var(--primary);
  border-color: var(--primary);
}
.acc-item.selected .acc-check::after {
  content: '✓';
  color: #fff;
  font-size: 11px;
  font-weight: 800;
}

/* Address grid */
.addr-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}
.custom-select-wrap {
  position: relative;
}
.custom-select-wrap .select-arrow {
  position: absolute;
  right: 12px; top: 50%;
  transform: translateY(-50%);
  color: var(--muted);
  pointer-events: none;
  font-size: 12px;
}
.custom-select {
  padding-right: 32px !important;
  cursor: pointer;
}
.custom-select:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Ktp tag chips */
.jaminan-tag {
  display: inline-flex; align-items: center; gap: 5px;
  background: var(--primary); color: #fff;
  border-radius: 20px; padding: 4px 10px 4px 12px;
  font-size: 12px; font-weight: 600;
}
.jaminan-tag button {
  background: rgba(255,255,255,.3); border: none; color: #fff;
  border-radius: 50%; width: 16px; height: 16px;
  display: flex; align-items: center; justify-content: center;
  font-size: 10px; cursor: pointer; padding: 0;
}
.jaminan-option:hover { background: var(--primary-light); }
.jaminan-option.checked .jaminan-check {
  background: var(--primary); border-color: var(--primary);
}
.jaminan-option.checked .jaminan-check::after {
  content: '✓'; color: #fff; font-size: 10px; font-weight: 800;
}
.ktp-preview-img {
  width: 100%; border-radius: 8px; margin-top: 8px;
  max-height: 160px; object-fit: cover;
}

/* Skema Jaminan */
.skema-jaminan-container {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-bottom: 16px;
}
.skema-card {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 13px 15px;
  border: 2px solid var(--border);
  border-radius: 14px;
  background: #FFFFFF;
  cursor: pointer;
  transition: all .2s ease;
  position: relative;
}
.skema-card:hover {
  border-color: #BDB4FE;
  background: #FAF8FF;
}
.skema-card.selected {
  border-color: var(--primary);
  background: var(--primary-light);
  box-shadow: 0 4px 14px rgba(108, 60, 225, 0.12);
}
.skema-radio {
  width: 20px;
  height: 20px;
  border-radius: 50%;
  border: 2px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-top: 2px;
  flex-shrink: 0;
  background: #fff;
  transition: border-color .2s;
}
.skema-card.selected .skema-radio {
  border-color: var(--primary);
  background: var(--primary);
}
.skema-card.selected .skema-radio::after {
  content: '';
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #fff;
}
.skema-title {
  font-size: 13.5px;
  font-weight: 700;
  color: var(--text);
  line-height: 1.3;
}
.skema-desc {
  font-size: 11.5px;
  color: var(--muted);
  margin-top: 4px;
  line-height: 1.45;
}
.skema-badge {
  font-size: 10.5px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 999px;
  white-space: nowrap;
}
.badge-purple { background: #E0D7FE; color: var(--primary); }
.badge-blue { background: #E0F2FE; color: #0284C7; }
.badge-green { background: #DCFCE7; color: #16A34A; }

/* ============================================================
   DESKTOP LAYOUT v2 — 2-Column: Sidebar + Form Content
   ============================================================ */
body { max-width: none !important; padding-bottom: 40px; }

/* === Flat Header (no gradient, no floating icon) === */
.header {
  background: #6C3CE1 !important;
  background-image: none !important;
  padding: 0 !important;
  text-align: left !important;
  display: block !important;
  overflow: visible !important;
  position: static !important;
}
.header::before, .header::after { display: none !important; }
.header-inner {
  max-width: 1120px;
  margin: 0 auto;
  padding: 16px 24px;
  display: flex;
  align-items: center;
  gap: 14px;
}
.header-icon {
  width: 40px !important; height: 40px !important;
  background: rgba(255,255,255,.2) !important;
  border-radius: 10px !important;
  font-size: 0 !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  flex-shrink: 0 !important;
  margin: 0 !important;  /* KEY FIX: remove old margin:0 auto 12px */
}
.header-text { flex: 1; min-width: 0; }
.header h1, .header-text h1 {
  font-size: 17px !important;
  font-weight: 700 !important;
  color: #fff !important;
  letter-spacing: -.2px !important;
  margin: 0 !important;
}
.header p, .header-text p {
  font-size: 12px !important;
  color: rgba(255,255,255,.75) !important;
  margin: 2px 0 0 !important;
}
.header-badge {
  display: none;
  flex-direction: column;
  align-items: flex-end;
  gap: 2px;
  flex-shrink: 0;
}
.header-badge-name {
  font-size: 13px; font-weight: 700;
  color: rgba(255,255,255,.9);
}
.header-badge-url {
  font-size: 11px;
  color: rgba(255,255,255,.5);
}
@media (min-width: 768px) {
  .header-badge { display: flex; }
  .header-inner { padding: 18px 28px; }
}

/* === Steps bar — visible on mobile only === */
.steps {
  background: #6C3CE1;
  padding: 0 16px 14px !important;
  border-bottom: 1px solid rgba(255,255,255,.1);
  gap: 4px !important;
}
.step { font-size: 10px !important; }
.step-num { width: 20px !important; height: 20px !important; font-size: 10px !important; }
.step-line { width: 12px !important; }

/* === Page Layout grid === */
.content { padding: 0 !important; max-width: none !important; }
.page-layout {
  max-width: 1120px;
  margin: 0 auto;
  padding: 20px 16px 40px;
  display: grid;
  grid-template-columns: 1fr;
  gap: 20px;
}
.wizard-content { min-width: 0; }

/* === Sidebar — desktop only === */
.wizard-sidebar {
  display: none;
  flex-direction: column;
  gap: 14px;
  position: sticky;
  top: 20px;
}
.sidebar-step-list {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 1px 5px rgba(0,0,0,.07);
  overflow: hidden;
}
.sidebar-step-item {
  display: flex; align-items: center; gap: 12px;
  padding: 13px 16px;
  cursor: pointer; border-bottom: 1px solid #e2e8f0;
  transition: background .15s;
}
.sidebar-step-item:last-child { border-bottom: none; }
.sidebar-step-item:hover { background: #f9f9f9; }
.sidebar-step-item.active { background: #f0ecff; }
.sidebar-step-num {
  width: 28px; height: 28px; border-radius: 50%;
  background: #f0f0f8; color: #8492a6;
  display: flex; align-items: center; justify-content: center;
  font-size: 11px; font-weight: 700; flex-shrink: 0;
  transition: all .2s;
}
.sidebar-step-item.active .sidebar-step-num { background: #6C3CE1; color: #fff; }
.sidebar-step-item.completed .sidebar-step-num { background: #22c55e; color: #fff; }
.sidebar-step-label { font-size: 13px; font-weight: 600; color: #8492a6; }
.sidebar-step-item.active .sidebar-step-label,
.sidebar-step-item.completed .sidebar-step-label { color: #2e3a59; }
.sidebar-step-sub { font-size: 11px; color: #8492a6; margin-top: 1px; }

/* === Sidebar summary card === */
.sidebar-summary {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 1px 5px rgba(0,0,0,.07);
  overflow: hidden;
}
.sidebar-summary-header {
  padding: 12px 16px;
  border-bottom: 1px solid #e2e8f0;
  font-size: 11px; font-weight: 700;
  color: #8492a6; text-transform: uppercase; letter-spacing: .6px;
}
.sidebar-summary-body { padding: 14px 16px; }
.sum-row {
  display: flex; justify-content: space-between; align-items: flex-start;
  margin-bottom: 8px; font-size: 12px; gap: 8px;
}
.sum-row:last-child { margin-bottom: 0; }
.sum-row .sum-label { color: #8492a6; flex-shrink: 0; }
.sum-row .sum-val { font-weight: 600; color: #1a202c; text-align: right; }
.sum-divider { border: none; border-top: 1px solid #e2e8f0; margin: 10px 0; }
.sum-total-label { font-size: 13px; font-weight: 700; color: #1a202c; }
.sum-total-val { font-size: 17px; font-weight: 800; color: #6C3CE1; }

/* === Desktop responsive === */
@media (min-width: 768px) {
  .steps { display: none !important; }
  .page-layout {
    grid-template-columns: 270px 1fr;
    padding: 28px 24px 40px;
    align-items: start;
  }
  .wizard-sidebar { display: flex; }
  .laptop-grid { grid-template-columns: repeat(3, 1fr) !important; }
}
@media (min-width: 1000px) {
  .laptop-grid { grid-template-columns: repeat(4, 1fr) !important; }
}

/* === Laptop grid base === */
.laptop-grid { display: grid; grid-template-columns: repeat(2, 1fr) !important; }

/* === Cards clean === */
.card {
  border-radius: 12px !important;
  box-shadow: 0 1px 5px rgba(0,0,0,.07) !important;
}
/* Hide emoji span in card titles */
.card-title > span:first-child { display: none !important; }

/* === Flat buttons (no gradient) === */
.btn-next { background: #6C3CE1 !important; background-image: none !important; box-shadow: none !important; }
.btn-next:hover { background: #5a2db8 !important; opacity: 1 !important; }
.btn-submit-order { background: #22c55e !important; background-image: none !important; box-shadow: none !important; }
.btn-submit-order:hover { background: #16a34a !important; opacity: 1 !important; }
.btn-submit-order:disabled,
.btn-submit-order.btn-disabled {
  background: #cbd5e1 !important;
  color: #94a3b8 !important;
  cursor: not-allowed !important;
  box-shadow: none !important;
  transform: none !important;
  opacity: 0.85 !important;
  pointer-events: none !important;
}
.btn { background: #6C3CE1 !important; background-image: none !important; box-shadow: none !important; }
.btn:hover { background: #5a2db8 !important; }

/* === Price display solid dark (no gradient) === */
.price-display { background: #1e1b4b !important; background-image: none !important; }

/* === Form elements border-radius === */
input, select, textarea { border-radius: 8px !important; }

/* === Addr grid responsive === */
@media (max-width: 420px) { .addr-grid { grid-template-columns: 1fr !important; } }

/* === Success screen === */
#success-screen { background: #f8f7ff !important; }

/* === Jingle Player (Header & Floating) === */
.header-jingle {
  display: flex;
  align-items: center;
  flex-shrink: 0;
}
.jingle-toggle-btn {
  background: rgba(255, 255, 255, 0.16);
  border: 1px solid rgba(255, 255, 255, 0.28);
  backdrop-filter: blur(8px);
  color: #fff;
  border-radius: 999px;
  padding: 6px 14px 6px 10px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  transition: all 0.2s ease;
  user-select: none;
}
.jingle-toggle-btn:hover {
  background: rgba(255, 255, 255, 0.28);
  border-color: rgba(255, 255, 255, 0.5);
  transform: translateY(-1px);
}
.jingle-toggle-btn.is-playing {
  background: rgba(255, 255, 255, 0.26);
  border-color: rgba(255, 255, 255, 0.65);
  box-shadow: 0 0 16px rgba(255, 255, 255, 0.35);
}
.jingle-disc-icon {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  flex-shrink: 0;
  transition: transform 0.3s;
}
.jingle-disc-icon.spinning {
  animation: jingleSpin 3s linear infinite;
  background: #FF6B35;
  color: #fff;
}
.jingle-text-group {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  text-align: left;
  line-height: 1.15;
}
.jingle-title-line {
  display: flex;
  align-items: center;
  gap: 5px;
}
.jingle-title {
  font-size: 11px;
  font-weight: 700;
  color: #fff;
  letter-spacing: 0.2px;
}
.jingle-state-label {
  font-size: 10px;
  color: rgba(255, 255, 255, 0.82);
  font-weight: 500;
}
.jingle-soundwave {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  height: 11px;
}
.jingle-soundwave span {
  width: 2px;
  height: 3px;
  background: #00C896;
  border-radius: 2px;
  transition: height 0.2s ease;
}
.jingle-soundwave.active span {
  animation: jingleWave 0.85s ease-in-out infinite alternate;
}
.jingle-soundwave.active span:nth-child(1) { animation-delay: 0.1s; }
.jingle-soundwave.active span:nth-child(2) { animation-delay: 0.35s; }
.jingle-soundwave.active span:nth-child(3) { animation-delay: 0.2s; }
.jingle-soundwave.active span:nth-child(4) { animation-delay: 0.45s; }

@keyframes jingleWave {
  0% { height: 3px; }
  50% { height: 11px; }
  100% { height: 5px; }
}

@keyframes jingleSpin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.jingle-play-icon {
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.22);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  flex-shrink: 0;
  transition: all 0.2s;
}
.jingle-toggle-btn:hover .jingle-play-icon {
  background: rgba(255, 255, 255, 0.38);
}

/* Floating mini player */
.floating-jingle {
  position: fixed;
  bottom: 22px;
  right: 20px;
  z-index: 998;
  opacity: 0;
  transform: translateY(16px);
  pointer-events: none;
  transition: opacity 0.3s ease, transform 0.3s ease;
}
.floating-jingle.show {
  opacity: 1;
  transform: translateY(0);
  pointer-events: auto;
}
.floating-jingle-btn {
  background: rgba(26, 26, 46, 0.94);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: #fff;
  border-radius: 999px;
  padding: 8px 14px 8px 10px;
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.28);
  transition: all 0.2s ease;
}
.floating-jingle-btn:hover {
  background: rgba(40, 36, 85, 0.98);
  box-shadow: 0 10px 28px rgba(0, 0, 0, 0.35);
  transform: translateY(-2px);
}
.floating-jingle-btn.is-playing {
  border-color: rgba(0, 200, 150, 0.7);
  box-shadow: 0 8px 24px rgba(0, 200, 150, 0.25);
}
.floating-jingle-disc {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.15);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  flex-shrink: 0;
}
.floating-jingle-disc.spinning {
  animation: jingleSpin 3s linear infinite;
  background: #FF6B35;
}
.floating-jingle-text {
  font-size: 12px;
  font-weight: 700;
  color: #fff;
  white-space: nowrap;
}
.floating-jingle-icon {
  width: 18px;
  height: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  opacity: 0.9;
}

@media (max-width: 480px) {
  .header-inner {
    flex-wrap: wrap;
    gap: 10px;
    padding: 14px 16px;
  }
  .header-jingle {
    width: 100%;
    justify-content: flex-start;
  }
  .jingle-toggle-btn {
    width: 100%;
    justify-content: space-between;
    padding: 7px 12px;
  }
  .floating-jingle {
    bottom: 18px;
    right: 14px;
  }
  .floating-jingle-text {
    font-size: 11px;
  }
}
</style>
</head>
<body>

<div id="main-form">
  <!-- Header -->
  <div class="header">
    <div class="header-inner">
      <div class="header-icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
      </div>
      <div class="header-text">
        <h1>Form Sewa Laptop</h1>
        <p>Istana Komputer Laptop Rental &bull; Jakarta Timur</p>
      </div>
      <!-- Jingle Widget in Header -->
      <div class="header-jingle" id="headerJingle">
        <button type="button" class="jingle-toggle-btn" id="jingleHeaderBtn" title="Putar Jingle Istana Komputer" aria-label="Putar Jingle Istana Komputer">
          <div class="jingle-disc-icon" id="jingleDiscIcon">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/>
            </svg>
          </div>
          <div class="jingle-text-group">
            <div class="jingle-title-line">
              <span class="jingle-title">Jingle Resmi</span>
              <div class="jingle-soundwave" id="jingleSoundwave">
                <span></span><span></span><span></span><span></span>
              </div>
            </div>
            <span class="jingle-state-label" id="jingleHeaderLabel">Putar Musik</span>
          </div>
          <div class="jingle-play-icon" id="jingleHeaderPlayIcon">
            <svg class="icon-play" width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
            <svg class="icon-pause" width="12" height="12" viewBox="0 0 24 24" fill="currentColor" style="display:none;"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
          </div>
        </button>
      </div>
      <div class="header-badge">
        <span class="header-badge-name">Istana Komputer</span>
        <span class="header-badge-url">istanakomputer.com</span>
      </div>
    </div>
  </div>

  <!-- Pintasan perpanjangan & edit data untuk penyewa (permintaan Owner) -->
  <div style="max-width:1120px;margin:16px auto 0;padding:0 16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:10px;">
    <a href="<?= site_url('rental-public/perpanjang') ?>" style="text-decoration:none;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;background:#EDE9FF;border:1.5px solid #6C3CE1;border-radius:12px;padding:12px 18px;">
      <div style="display:flex;align-items:center;gap:12px;">
        <div style="width:34px;height:34px;border-radius:50%;background:#6C3CE1;color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
          <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
        </div>
        <div>
          <div style="font-size:13px;font-weight:700;color:#6C3CE1;">Sudah pernah sewa? Perpanjang di sini</div>
          <div style="font-size:12px;color:#1e1b4b;">Cukup masukkan nomor HP — data &amp; unit sebelumnya terisi otomatis.</div>
        </div>
      </div>
      <span style="font-size:11px;font-weight:700;background:#6C3CE1;color:#fff;padding:6px 14px;border-radius:20px;white-space:nowrap;">Perpanjang</span>
    </a>
    <a href="<?= site_url('rental-public/edit') ?>" style="text-decoration:none;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;background:#F8FAFC;border:1.5px solid #CBD5E1;border-radius:12px;padding:12px 18px;">
      <div style="display:flex;align-items:center;gap:12px;">
        <div style="width:34px;height:34px;border-radius:50%;background:#334155;color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
        </div>
        <div>
          <div style="font-size:13px;font-weight:700;color:#1e293b;">Salah isi atau mau ganti dokumen?</div>
          <div style="font-size:12px;color:#475569;">Masukkan nomor HP dulu untuk edit nama, alamat, atau dokumen.</div>
        </div>
      </div>
      <span style="font-size:11px;font-weight:700;background:#334155;color:#fff;padding:6px 14px;border-radius:20px;white-space:nowrap;">Edit Data</span>
    </a>
  </div>

  <!-- Steps bar (mobile only — hidden on desktop via CSS) -->
  <div class="steps">
    <div class="step active" id="step-ind-1" onclick="goToStep(1)">
      <div class="step-num">1</div>
      <span>Paket Sewa</span>
    </div>
    <div class="step-line" id="step-line-1"></div>
    <div class="step" id="step-ind-2" onclick="goToStep(2)">
      <div class="step-num">2</div>
      <span>Pengiriman</span>
    </div>
    <div class="step-line" id="step-line-2"></div>
    <div class="step" id="step-ind-3" onclick="goToStep(3)">
      <div class="step-num">3</div>
      <span>Data Diri</span>
    </div>
    <div class="step-line" id="step-line-3"></div>
    <div class="step" id="step-ind-4" onclick="goToStep(4)">
      <div class="step-num">4</div>
      <span>Konfirmasi</span>
    </div>
  </div>

  <?php if (!empty($active_referral_code)): ?>
  <div style="max-width:1120px;margin:16px auto 0;padding:0 16px;">
    <div style="background:#f0ecff;border:1.5px solid #6C3CE1;border-radius:12px;padding:12px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
      <div style="display:flex;align-items:center;gap:12px;">
        <div style="width:34px;height:34px;border-radius:50%;background:#6C3CE1;color:#fff;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5"></rect><line x1="12" y1="22" x2="12" y2="7"></line><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"></path><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"></path></svg>
        </div>
        <div>
          <div style="font-size:13px;font-weight:700;color:#6C3CE1;">Rekomendasi Mitra Referral</div>
          <div style="font-size:12px;color:#1e1b4b;">
            Anda mengakses penawaran sewa laptop melalui mitra <?= !empty($active_referrer['name']) ? '<strong>' . esc($active_referrer['name']) . '</strong>' : '' ?> dengan kode <strong><?= esc($active_referral_code) ?></strong>.
          </div>
        </div>
      </div>
      <span style="font-size:11px;font-weight:700;background:#6C3CE1;color:#fff;padding:4px 12px;border-radius:20px;white-space:nowrap;">
        Referral Aktif
      </span>
    </div>
  </div>
  <?php else: ?>
  <div style="max-width:1120px;margin:12px auto 0;padding:0 16px;">
    <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;padding:10px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;box-shadow:0 1px 3px rgba(0,0,0,.04);">
      <div style="display:flex;align-items:center;gap:10px;">
        <span style="font-size:11px;font-weight:700;background:#1890ff;color:#fff;padding:3px 8px;border-radius:5px;letter-spacing:0.5px;text-transform:uppercase;">Program Mitra</span>
        <span style="font-size:12.5px;color:#334155;">Dapatkan komisi tunai <strong>7%</strong> setiap kali merekomendasikan sewa laptop ke teman atau relasi kantor Anda.</span>
      </div>
      <a href="<?= site_url('referral'); ?>" style="font-size:12.5px;font-weight:700;color:#1890ff;text-decoration:none;display:inline-flex;align-items:center;gap:4px;">
        Daftar / Ambil Link Referral &rarr;
      </a>
    </div>
  </div>
  <?php endif; ?>

  <div class="page-layout">

    <!-- Sidebar: step navigator + order summary (desktop only) -->
    <aside class="wizard-sidebar" id="wizard-sidebar">

      <div class="sidebar-step-list">
        <div class="sidebar-step-item active" id="sbar-step-1" onclick="goToStep(1)">
          <div class="sidebar-step-num">1</div>
          <div>
            <div class="sidebar-step-label">Paket Sewa</div>
            <div class="sidebar-step-sub">Unit laptop, aksesoris &amp; durasi</div>
          </div>
        </div>
        <div class="sidebar-step-item" id="sbar-step-2" onclick="goToStep(2)">
          <div class="sidebar-step-num">2</div>
          <div>
            <div class="sidebar-step-label">Alamat &amp; Pengiriman</div>
            <div class="sidebar-step-sub">Domisili, kurir &amp; tarif ongkir</div>
          </div>
        </div>
        <div class="sidebar-step-item" id="sbar-step-3" onclick="goToStep(3)">
          <div class="sidebar-step-num">3</div>
          <div>
            <div class="sidebar-step-label">Jaminan &amp; Data Diri</div>
            <div class="sidebar-step-sub">Jaminan, data diri &amp; rekening</div>
          </div>
        </div>
        <div class="sidebar-step-item" id="sbar-step-4" onclick="goToStep(4)">
          <div class="sidebar-step-num">4</div>
          <div>
            <div class="sidebar-step-label">Konfirmasi &amp; Kirim</div>
            <div class="sidebar-step-sub">Review akhir &amp; kirim pesanan</div>
          </div>
        </div>
      </div>

      <div class="sidebar-summary">
        <div class="sidebar-summary-header">Ringkasan Pesanan</div>
        <div class="sidebar-summary-body">
          <div class="sum-row">
            <span class="sum-label">Laptop</span>
            <span class="sum-val" id="summary-laptop-name" style="max-width:160px;text-align:right;">—</span>
          </div>
          <div class="sum-row" id="summary-laptop-line" style="display:none;">
            <span class="sum-label">Tarif/hari</span>
            <span class="sum-val" id="sb-price-per-day">—</span>
          </div>
          <div class="sum-row" id="sb-duration-row" style="display:none;">
            <span class="sum-label">Durasi</span>
            <span class="sum-val" id="sb-price-days">—</span>
          </div>
          <div class="sum-row" id="sb-date-row" style="display:none;">
            <span class="sum-label">Mulai sewa</span>
            <span class="sum-val" id="summary-start-date">—</span>
          </div>
          <div class="sum-row" id="sb-renter-row" style="display:none;">
            <span class="sum-label">Pemesan</span>
            <span class="sum-val" id="summary-renter-name">—</span>
          </div>
          <div class="sum-divider"></div>
          <div class="sum-row">
            <span class="sum-label">Subtotal Sewa</span>
            <span class="sum-val" id="sb-subtotal">Rp 0</span>
          </div>
          <div class="sum-row" id="sb-shipping-row" style="display:none;">
            <span class="sum-label">Ongkir</span>
            <span class="sum-val" id="sb-price-shipping">—</span>
          </div>
          <div class="sum-row" id="sb-acc-row" style="display:none;">
            <span class="sum-label">Aksesoris</span>
            <span class="sum-val" id="sb-price-acc">—</span>
          </div>
          <div class="sum-row">
            <span class="sum-label">Biaya Admin</span>
            <span class="sum-val">Rp <?= number_format($admin_fee, 0, ',', '.') ?></span>
          </div>
          <div class="sum-row" id="sb-deposit-row">
            <span class="sum-label">Deposit</span>
            <span class="sum-val" id="sb-deposit-val" style="color:#8492a6;">Rp 700.000</span>
          </div>
          <div class="sum-divider"></div>
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <span class="sum-total-label">Total Bayar</span>
            <span class="sum-total-val" id="sb-total">Rp 0</span>
          </div>
        </div>
      </div>

    </aside><!-- /wizard-sidebar -->

    <!-- Main wizard content -->
    <div class="wizard-content">
    <div class="content">

    <!-- Step 1: Pilih Laptop -->
    <div id="section-1" class="step-pane active">
      <div class="card">
        <div class="card-title">Pilih Unit Laptop</div>
        <div class="laptop-grid" id="laptop-grid">
          <?php foreach ($laptops as $lp): ?>
          <?php if ((int)($lp['stok'] ?? 1) <= 0) { continue; } ?>
          <?php /* DEBUG: stok=<?= $lp['stok'] ?> kode=<?= $lp['kode_laptop'] ?> */ ?>
          <?php
            $imgUrl = !empty($lp['gambar'])
              ? base_url('uploads/products/' . $lp['gambar'])
              : '';
            $kode  = esc($lp['kode_laptop'] ?? ('KDL'.$lp['id']));
            $nama  = esc($lp['nama_laptop'] ?? $lp['type'] ?? 'Laptop');
            $ram   = !empty($lp['ram']) ? preg_replace('/\s*gb\s*/i', '', $lp['ram']) . ' GB' : '';
            $proc  = esc($lp['procesor'] ?? $lp['processor'] ?? '');
            $hdd   = !empty($lp['hardisk']) ? esc($lp['hardisk']) : '';
          ?>
          <div class="laptop-card" data-price-group="<?= esc($lp['price_group'] ?? '') ?>" onclick="selectLaptop(this, '<?= $lp['id'] ?>', '<?= $kode ?>', '<?= addslashes($nama) ?>', '<?= esc($lp['price_group'] ?? '') ?>')">
            <div class="laptop-check">✓</div>
            <div class="laptop-img-wrap">
              <?php if ($imgUrl): ?>
              <img src="<?= $imgUrl ?>" alt="<?= $nama ?>" loading="lazy">
              <button type="button" class="btn-zoom-laptop" title="Perbesar foto"
                onclick="event.stopPropagation(); openLightbox('<?= $imgUrl ?>', '<?= addslashes($nama) ?>', '<?= $lp['id'] ?>', '<?= addslashes($nama) ?>', '<?= $kode ?>')">
                🔍
              </button>
              <?php else: ?>
              <div class="laptop-img-placeholder">💻</div>
              <?php endif; ?>
            </div>
            <div class="laptop-info">
              <div class="laptop-code"><?= $kode ?></div>
              <div class="laptop-name"><?= $nama ?></div>
              <div class="laptop-spec">
                <?= $proc ?>
                <?= $ram ? ' · ' . $ram : '' ?>
                <?= $hdd ? ' · ' . $hdd : '' ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if (empty($laptops)): ?>
          <div style="grid-column:1/-1;text-align:center;color:var(--muted);padding:20px;font-size:13px;">Memuat unit laptop...</div>
          <?php endif; ?>
        </div>
        <input type="hidden" id="selected_laptop_id" name="laptop_id">
        <input type="hidden" id="selected_laptop_name" name="laptop_name">
      </div>

<!-- Lightbox -->
<div id="lightbox" onclick="handleLightboxClick(event)">
  <button id="lightbox-close" onclick="closeLightbox()">✕</button>
  <div id="lightbox-inner" style="display:flex;flex-direction:column;align-items:center;gap:16px;max-width:92vw;">
    <img id="lightbox-img" src="" alt="" style="max-width:92vw;max-height:65vh;border-radius:12px;object-fit:contain;">
    <div id="lightbox-name" style="color:rgba(255,255,255,.85);font-size:14px;font-weight:600;text-align:center;"></div>
    <button id="lightbox-pilih" onclick="pilihDariLightbox()"
      style="background:var(--primary);color:#fff;border:none;border-radius:14px;padding:14px 32px;font-size:15px;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:8px;box-shadow:0 4px 16px rgba(108,60,225,.4);">
      ✓ Pilih Unit Ini
    </button>
  </div>
</div>
<!-- /Lightbox -->

    <?php if (!empty($accessories)): ?>
    <!-- Aksesoris -->
    <div class="card" style="margin-bottom:12px;">
      <div onclick="toggleAccContainer()" style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;user-select:none;gap:10px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;flex:1;">
          <span style="font-size:16px;flex-shrink:0;">🖱️</span>
          <span style="font-size:13px;font-weight:700;color:var(--primary);letter-spacing:.3px;">AKSESORIS TAMBAHAN</span>
          <span style="font-size:11px;font-weight:500;color:var(--muted);">(OPSIONAL)</span>
          <span id="acc-selected-badge" style="display:none;background:var(--primary);color:#fff;font-size:11px;font-weight:700;padding:2px 9px;border-radius:12px;white-space:nowrap;flex-shrink:0;"></span>
        </div>
        <button type="button" style="background:var(--primary-light);color:var(--primary);border:none;border-radius:20px;padding:6px 14px;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;outline:none;white-space:nowrap;flex-shrink:0;">
          <span id="acc-toggle-text">Lihat (<?= count($accessories) ?>)</span>
          <span id="acc-toggle-icon" style="transition:transform .2s;display:inline-block;font-size:10px;">▼</span>
        </button>
      </div>
      <div id="acc-items-container" style="display:none;margin-top:14px;flex-direction:column;gap:8px;">
        <?php foreach ($accessories as $acc): ?>
        <div class="acc-item" data-id="<?= $acc['id'] ?>" data-nama="<?= esc($acc['nama']) ?>" data-harga="<?= (int)$acc['harga_sewa'] ?>"
          onclick="toggleAccessory(this)"
          style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border:1.5px solid var(--border);border-radius:12px;cursor:pointer;transition:all .2s;background:#fff;">
          <div style="display:flex;align-items:center;gap:10px;">
            <div class="acc-check" style="width:20px;height:20px;border:2px solid var(--border);border-radius:6px;flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:all .2s;"></div>
            <div>
              <div style="font-size:13px;font-weight:600;color:var(--text);"><?= esc($acc['nama']) ?></div>
              <?php if (!empty($acc['deskripsi'])): ?>
              <div style="font-size:11px;color:var(--muted);"><?= esc($acc['deskripsi']) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <div style="font-size:13px;font-weight:700;color:var(--primary);white-space:nowrap;margin-left:8px;">+<?= 'Rp ' . number_format((int)$acc['harga_sewa'], 0, ',', '.') ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <input type="hidden" id="accessories_json" name="accessories_json" value="[]">
    </div>
    <?php endif; ?>

    <!-- Card Durasi Sewa (Pindah ke Step 1 agar user langsung pilih durasi & tahu harga) -->
    <div class="card">
      <div class="card-title"><span>📅</span> Durasi Sewa</div>
      <div class="form-group">
        <label>Tanggal Mulai</label>
        <input type="date" id="start_date" name="start_date" min="<?= date('Y-m-d') ?>" onchange="calcDuration()">
      </div>
      <div class="form-group">
        <label>Lama Sewa (Hari)</label>
        <div style="display:flex;align-items:center;gap:10px;">
          <button type="button" onclick="changeDuration(-1)" style="width:44px;height:44px;border:2px solid var(--border);border-radius:10px;background:#fff;font-size:20px;font-weight:700;cursor:pointer;color:var(--primary);flex-shrink:0;">−</button>
          <input type="number" id="duration_input" name="duration_input" value="1" min="1" max="365" inputmode="numeric" pattern="[0-9]*"
            style="text-align:center;font-size:22px;font-weight:800;color:var(--primary);"
            oninput="this.value = this.value.replace(/[^0-9]/g, ''); calcDuration();">
          <button type="button" onclick="changeDuration(1)" style="width:44px;height:44px;border:2px solid var(--border);border-radius:10px;background:#fff;font-size:20px;font-weight:700;cursor:pointer;color:var(--primary);flex-shrink:0;">+</button>
        </div>
      </div>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:12px;background:var(--primary-light);border-radius:12px;margin-top:4px;">
        <span style="font-size:13px;color:var(--muted);">Selesai Tanggal</span>
        <span id="end-date-display" style="font-size:15px;font-weight:700;color:var(--primary);">—</span>
      </div>
      <input type="hidden" id="duration_val" name="duration">
      <input type="hidden" id="end_date" name="end_date">
    </div>

    <!-- Wizard Nav Step 1 -->
    <div class="wizard-nav" style="justify-content: flex-end;">
      <button type="button" class="btn-next" onclick="goToStep(2)">
        Lanjut ke Alamat &amp; Pengiriman
      </button>
    </div>
  </div><!-- /section-1 -->

  <!-- Step 2: Alamat & Pengiriman -->
  <div id="section-2" class="step-pane" style="display:none;">

    <!-- Alamat KTP -->
    <div class="card">
      <div class="card-title"><span>🪪</span> Alamat KTP</div>
      <div class="addr-grid">
        <div class="form-group">
          <label>Provinsi <span style="color:#FF6B35;">*</span></label>
          <div class="custom-select-wrap">
            <select id="ktp_province" name="ktp_province" class="custom-select">
              <option value="">Pilih Provinsi</option>
            </select>
            <span class="select-arrow">▾</span>
          </div>
        </div>
        <div class="form-group">
          <label>Kabupaten <span style="color:#FF6B35;">*</span></label>
          <div class="custom-select-wrap">
            <select id="ktp_regency" name="ktp_regency" class="custom-select" disabled>
              <option value="">Pilih Kabupaten</option>
            </select>
            <span class="select-arrow">▾</span>
          </div>
        </div>
        <div class="form-group">
          <label>Kecamatan <span style="color:#FF6B35;">*</span></label>
          <div class="custom-select-wrap">
            <select id="ktp_district" name="ktp_district" class="custom-select" disabled>
              <option value="">Pilih Kecamatan</option>
            </select>
            <span class="select-arrow">▾</span>
          </div>
        </div>
        <div class="form-group">
          <label>Desa <span style="color:#FF6B35;">*</span></label>
          <div class="custom-select-wrap">
            <select id="ktp_village" name="ktp_village" class="custom-select" disabled>
              <option value="">Pilih Desa</option>
            </select>
            <span class="select-arrow">▾</span>
          </div>
        </div>
      </div>
      <div class="form-group" style="margin-top:4px;">
        <label>Detail Alamat KTP</label>
        <textarea id="ktp_address_detail" name="ktp_address_detail" placeholder="Jl., RT/RW, No. Rumah..."></textarea>
      </div>
      <input type="hidden" id="ktp_province_name" name="ktp_province_name">
      <input type="hidden" id="ktp_regency_name" name="ktp_regency_name">
      <input type="hidden" id="ktp_district_name" name="ktp_district_name">
      <input type="hidden" id="ktp_village_name" name="ktp_village_name">
    </div>

    <!-- Alamat Domisili -->
    <div class="card">
      <div class="card-title"><span>🏠</span> Alamat Domisili Saat Ini</div>
      <label style="display:flex;align-items:center;gap:12px;padding:12px;background:var(--primary-light);border-radius:12px;cursor:pointer;margin-bottom:12px;border:1.5px solid var(--border);" onclick="toggleSameAddress()">
        <div id="same_address_box" style="width:22px;height:22px;border:2px solid var(--primary);border-radius:6px;flex-shrink:0;display:flex;align-items:center;justify-content:center;background:#fff;transition:all .2s;">
          <span id="same_address_check" style="display:none;color:#fff;font-size:13px;font-weight:800;">✓</span>
        </div>
        <input type="checkbox" id="same_address" style="display:none;">
        <span style="font-size:13px;font-weight:600;color:var(--text);">Sama dengan alamat KTP</span>
      </label>
      <div id="domisili-fields">
        <div class="addr-grid">
          <div class="form-group">
            <label>Provinsi <span style="color:#FF6B35;">*</span></label>
            <div class="custom-select-wrap">
              <select id="dom_province" name="dom_province" class="custom-select">
                <option value="">Pilih Provinsi</option>
              </select>
              <span class="select-arrow">▾</span>
            </div>
          </div>
          <div class="form-group">
            <label>Kabupaten <span style="color:#FF6B35;">*</span></label>
            <div class="custom-select-wrap">
              <select id="dom_regency" name="dom_regency" class="custom-select" disabled>
                <option value="">Pilih Kabupaten</option>
              </select>
              <span class="select-arrow">▾</span>
            </div>
          </div>
          <div class="form-group">
            <label>Kecamatan <span style="color:#FF6B35;">*</span></label>
            <div class="custom-select-wrap">
              <select id="dom_district" name="dom_district" class="custom-select" disabled>
                <option value="">Pilih Kecamatan</option>
              </select>
              <span class="select-arrow">▾</span>
            </div>
          </div>
          <div class="form-group">
            <label>Desa <span style="color:#FF6B35;">*</span></label>
            <div class="custom-select-wrap">
              <select id="dom_village" name="dom_village" class="custom-select" disabled>
                <option value="">Pilih Desa</option>
              </select>
              <span class="select-arrow">▾</span>
            </div>
          </div>
        </div>
        <div class="form-group" style="margin-top:4px;">
          <label>Detail Alamat Domisili</label>
          <textarea id="dom_address_detail" name="dom_address_detail" placeholder="Jl., RT/RW, No. Rumah..."></textarea>
        </div>
      </div>
      <input type="hidden" id="dom_province_name" name="dom_province_name">
      <input type="hidden" id="dom_regency_name" name="dom_regency_name">
      <input type="hidden" id="dom_district_name" name="dom_district_name">
      <input type="hidden" id="dom_village_name" name="dom_village_name">
      <input type="hidden" id="address" name="address">
    </div>

    <!-- Pengiriman — muncul setelah domisili agar harga dinamis terhitung dulu -->
    <?php
      $defaultAntar = 25000;
      $defaultJemput = 55000;
      $defaultTierName = '1 - 20 km';
      if (!empty($shipping_costs)) {
        $firstSc = $shipping_costs[0];
        $defaultAntar = (int)($firstSc['field_one'] ?? 25000);
        $defaultJemput = (int)($firstSc['field_two'] ?? 55000);
        $defaultTierName = esc($firstSc['category_name'] ?? '1 - 20 km');
      }
    ?>
    <div class="card">
      <div class="card-title">Metode Pengiriman</div>

      <!-- Info Asal & Jarak Dinamis -->
      <div style="background: #f5f4fb; border: 1.5px dashed var(--border); border-radius: 10px; padding: 12px 14px; margin-bottom: 14px;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap;">
          <div style="display:flex;align-items:flex-start;gap:8px;">
            <div style="width:28px;height:28px;background:var(--primary-light);border-radius:6px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            </div>
            <div style="font-size:12px;color:var(--muted);line-height:1.5;">
              <strong style="color:var(--text);display:block;margin-bottom:1px;">Asal Pengiriman</strong>
              Kantor Istana Komputer &mdash; Jl. Bukit No 29 B, Kp. Makasar, Jaktim
            </div>
          </div>
          <button type="button" onclick="detectUserGps(event)" id="btn-detect-gps" style="background:#fff;border:1.5px solid var(--primary);color:var(--primary);font-size:11px;font-weight:700;padding:6px 12px;border-radius:8px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;white-space:nowrap;transition:all .15s;flex-shrink:0;">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/><line x1="12" y1="2" x2="12" y2="5"/><line x1="12" y1="19" x2="12" y2="22"/><line x1="2" y1="12" x2="5" y2="12"/><line x1="19" y1="12" x2="22" y2="12"/></svg>
            Deteksi GPS
          </button>
        </div>
        <div id="shipping-dist-badge" style="margin-top:8px;padding-top:8px;border-top:1px solid var(--border);font-size:11.5px;color:var(--muted);">
          Biaya pengiriman dihitung otomatis sesuai jarak alamat domisili ke kantor kami.
        </div>
      </div>

      <div class="radio-group" id="shipping-radio-group">
        <!-- 0. Ambil Sendiri di Toko -->
        <div class="radio-item" id="shipping-opt-toko" onclick="selectShippingMode('toko')">
          <div class="radio-dot"></div>
          <div style="flex:1;">
            <div class="radio-label">Ambil Sendiri di Toko <span style="font-size:11px;font-weight:bold;color:#28a745;">(Gratis / Rp0)</span></div>
            <div class="radio-desc" style="color:#28a745;font-weight:700;">Rp 0 &bull; <span style="font-size:11.5px;font-weight:normal;color:var(--muted);">Jl. Bukit No 29 B, Kp. Makasar, Jaktim</span></div>
          </div>
        </div>
        <!-- 1. Antar Saja -->
        <div class="radio-item selected" id="shipping-opt-antar" onclick="selectShippingMode('antar')">
          <div class="radio-dot"></div>
          <div style="flex:1;">
            <div class="radio-label">Antar Saja ke Alamat Domisili <span id="tier-antar-val" style="font-size:11px;font-weight:normal;color:var(--muted);">(&mdash;)</span></div>
            <div class="radio-desc" id="price-antar-val" style="color:var(--primary);font-weight:700;">Rp <?= number_format($defaultAntar, 0, ',', '.') ?></div>
          </div>
        </div>
        <!-- 2. Antar & Jemput -->
        <div class="radio-item" id="shipping-opt-jemput" onclick="selectShippingMode('jemput')">
          <div class="radio-dot"></div>
          <div style="flex:1;">
            <div class="radio-label">Antar &amp; Jemput ke Alamat Domisili <span id="tier-jemput-val" style="font-size:11px;font-weight:normal;color:var(--muted);">(&mdash;)</span></div>
            <div class="radio-desc" id="price-jemput-val" style="color:var(--primary);font-weight:700;">Rp <?= number_format($defaultJemput, 0, ',', '.') ?></div>
          </div>
        </div>
      </div>

      <input type="hidden" id="shipping_cost" name="shipping_cost" value="<?= (int)$defaultAntar ?>">
      <input type="hidden" id="shipping_type" name="shipping_type" value="<?= esc($defaultTierName) ?> (Antar Saja)">
      <input type="hidden" id="shipping_distance_km" name="shipping_distance_km" value="">
    </div>

    <!-- Wizard Nav Step 2 -->
    <div class="wizard-nav">
      <button type="button" class="btn-prev" onclick="goToStep(1)">Ganti Laptop &amp; Durasi</button>
      <button type="button" id="btn-next-step2" class="btn-next" onclick="goToStep(3)">Lanjut ke Jaminan &amp; Data Diri</button>
    </div>
  </div><!-- /section-2 -->

  <!-- Step 3: Jaminan, Data Diri & Rekening -->
  <div id="section-3" class="step-pane" style="display:none;">
    <input type="hidden" id="rental_type" name="rental_type" value="pribadi">

    <!-- Jaminan (Ditampilkan Pertama) -->
    <div class="card" id="card-jaminan">
      <div class="card-title"><span>🪪</span> Jaminan</div>

      <input type="hidden" name="skema_jaminan" id="skema_jaminan" value="deposit_2dok">
      <input type="hidden" name="deposit_uang" id="deposit_uang" value="<?= (int)$deposit_standar ?>">

      <!-- Pilihan 3 Opsi Jaminan -->
      <label style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:8px;display:block;">
        Pilih Opsi Jaminan <span style="color:#FF6B35;">*</span>
      </label>
      <div class="skema-jaminan-container">
        <!-- Opsi 1: Deposit Rp <?= number_format($deposit_standar, 0, ',', '.') ?> + 2 Dokumen -->
        <div class="skema-card selected" id="skema-card-deposit_2dok" onclick="selectJaminanScheme('deposit_2dok')">
          <div class="skema-radio"></div>
          <div style="flex:1;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
              <span class="skema-title">Deposit Rp <?= number_format($deposit_standar, 0, ',', '.') ?> + 2 Dokumen</span>
              <span class="skema-badge badge-purple">Standar</span>
            </div>
            <div class="skema-desc">Deposit uang Rp <?= number_format($deposit_standar, 0, ',', '.') ?> (dikembalikan) + pilih 2 dokumen jaminan asli (<strong>jaminan wajib ditahan</strong> selama masa sewa).</div>
          </div>
        </div>

        <!-- Opsi 2: KTP + Deposit Rp <?= number_format($deposit_ktp, 0, ',', '.') ?> -->
        <div class="skema-card" id="skema-card-ktp_deposit25" onclick="selectJaminanScheme('ktp_deposit25')">
          <div class="skema-radio"></div>
          <div style="flex:1;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
              <span class="skema-title">KTP + Uang Deposit Rp <?= number_format($deposit_ktp, 0, ',', '.') ?></span>
              <span class="skema-badge badge-blue">Praktis</span>
            </div>
            <div class="skema-desc">Hanya foto KTP + deposit uang Rp <?= number_format($deposit_ktp, 0, ',', '.') ?> (dikembalikan). Bebas dokumen tambahan.</div>
          </div>
        </div>

        <!-- Opsi 3: Tanpa Deposit (Rp 0) + 4 Dokumen Asli -->
        <div class="skema-card" id="skema-card-tanpa_deposit4" onclick="selectJaminanScheme('tanpa_deposit4')">
          <div class="skema-radio"></div>
          <div style="flex:1;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
              <span class="skema-title">Tanpa Deposit (Rp 0) + 4 Dokumen Asli</span>
              <span class="skema-badge badge-green">Rp 0 Deposit</span>
            </div>
            <div class="skema-desc">Bebas uang deposit (Rp 0). Wajib memilih &amp; menyerahkan 4 dokumen fisik asli sebagai jaminan (<strong>jaminan wajib ditahan</strong> selama masa sewa).</div>
          </div>
        </div>
      </div>

      <!-- Banner Info jika pilih Opsi 2 (KTP + Deposit 2.5jt) -->
      <div id="ktp-only-notice" style="display:none;background:#EFF6FF;border:1.5px solid #3B82F6;border-radius:12px;padding:12px 14px;margin-bottom:12px;">
        <div style="display:flex;align-items:center;gap:8px;">
          <span style="font-size:18px;">✅</span>
          <div style="font-size:12.5px;color:#1E40AF;font-weight:600;">
            Tidak perlu dokumen jaminan tambahan! Cukup foto KTP yang Anda lampirkan dan deposit uang Rp <?= number_format($deposit_ktp, 0, ',', '.') ?> (dikembalikan saat laptop kembali).
          </div>
        </div>
      </div>

      <!-- Upload KTP untuk Opsi 2 (KTP + Deposit Rp 2.500.000) -->
      <div id="ktp-upload-container-opsi2" style="display:none;margin-bottom:14px;">
        <label style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:6px;display:block;">
          Upload <span style="color:var(--primary);">Foto KTP Asli</span> <span style="color:#FF6B35;">*</span>
        </label>
        <div style="border:2px dashed var(--primary);border-radius:12px;padding:16px;text-align:center;background:var(--primary-light);position:relative;cursor:pointer;">
          <input type="file" id="opsi2_file_ktp" name="file_ktp" accept="image/*,.pdf"
            style="position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;z-index:2;"
            onchange="handleKtpUpload(this, 'opsi2_ktp_preview')">
          <div id="opsi2_ktp_preview">
            <div style="font-size:28px;margin-bottom:4px;">🪪</div>
            <div style="font-size:13px;font-weight:700;color:var(--primary);">Pilih / Ambil Foto KTP</div>
            <div style="font-size:11px;color:var(--muted);margin-top:2px;">Format JPG, PNG, atau PDF • NIK &amp; Nama otomatis terisi</div>
          </div>
        </div>
      </div>

      <!-- Jaminan tambahan dropdown multiple (untuk Opsi 1 & Opsi 3) -->
      <div class="form-group" id="jaminan-tambahan-group">
        <label id="label-jaminan-header">Pilih Dokumen Jaminan <span id="label-jaminan-count" style="font-weight:600;color:#FF6B35;">wajib pilih 2 dokumen (wajib ditahan)</span></label>
        <div style="font-size:12px;color:#BE123C;background:#FFF1F2;border:1px solid #FECDD3;border-radius:10px;padding:8px 12px;margin-bottom:10px;display:flex;align-items:center;gap:8px;">
          <span style="font-size:14px;">⚠️</span>
          <span><strong>Perhatian:</strong> Dokumen fisik jaminan asli <strong>wajib ditahan</strong> oleh rental selama masa sewa dan dikembalikan saat laptop kembali.</span>
        </div>

        <!-- Tag chips -->
        <div id="jaminan-tags" onclick="toggleJaminanDropdown()"
          style="display:flex;flex-wrap:wrap;gap:6px;min-height:44px;padding:8px 10px;border:1.5px solid var(--border);border-radius:12px;background:#FAFAFA;cursor:pointer;margin-bottom:6px;align-items:center;">
          <span id="jaminan-placeholder" style="color:#8B8B9E;font-size:14px;">Pilih dokumen jaminan...</span>
        </div>

        <!-- Dropdown -->
        <div id="jaminan-dropdown" style="display:none;border:1.5px solid var(--primary);border-radius:12px;background:#fff;overflow:hidden;box-shadow:0 4px 16px rgba(108,60,225,.12);margin-bottom:12px;">
          <?php
          $jaminan_list = $rental_type_default === 'pribadi' ? $jaminan_pribadi : array_merge($jaminan_pribadi, $jaminan_perusahaan);
          foreach ($jaminan_list as $j):
            $catname = esc($j['category_name']);
            // Skip deposit dari dropdown
            if (stripos($j['category_name'], 'deposit') !== false) continue;
          ?>
          <div class="jaminan-option" data-value="<?= $catname ?>" onclick="toggleJaminanItem(this, '<?= $catname ?>')"
            style="padding:12px 15px;cursor:pointer;display:flex;align-items:center;gap:10px;font-size:14px;border-bottom:1px solid var(--border);">
            <div class="jaminan-check" style="width:18px;height:18px;border:2px solid var(--border);border-radius:5px;flex-shrink:0;display:flex;align-items:center;justify-content:center;"></div>
            <span><?= $catname ?></span>
          </div>
          <?php endforeach; ?>
          <?php if (empty($jaminan_list)): ?>
          <div style="padding:12px 15px;color:var(--muted);font-size:13px;">Tidak ada data jaminan</div>
          <?php endif; ?>
        </div>

        <input type="hidden" id="jaminan_types_json" name="jaminan_types_json" value="[]">
        <input type="hidden" id="jaminan_type" name="jaminan_type" value="">
        <input type="hidden" id="jaminan_detail" name="jaminan_detail" value="">
      </div>

      <!-- Upload dokumen per jaminan yang dipilih -->
      <div id="jaminan-uploads-container"></div>

    </div>

    <!-- Data Diri Pemesan (Ditampilkan Setelah Jaminan) -->
    <div class="card" id="card-data-diri" style="margin-top:12px;">
      <div class="card-title"><span>👤</span> Data Diri Pemesan</div>
      <div class="form-group">
        <label>Nama Lengkap <span style="color:#FF6B35;">*</span></label>
        <input type="text" id="renter_name" name="renter_name" placeholder="Nama sesuai KTP" oninput="updateSummary()">
      </div>
      <div class="form-group">
        <label>NIK <span style="color:#FF6B35;">*</span> <span style="color:#8B8B9E;font-weight:400;font-size:11px;">(16 digit)</span></label>
        <input type="text" id="nik_pribadi" name="nik_pribadi" placeholder="16 digit NIK" maxlength="16" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, ''); onNikInput(this.value);" onblur="checkNikAvailability(this.value);">
        <div id="nik-feedback" style="display:none; font-size:12px; margin-top:5px; font-weight:600; line-height:1.4;"></div>
      </div>
      <div class="form-group">
        <label>Keperluan Sewa <span style="color:#8B8B9E;font-weight:400;">(opsional)</span></label>
        <input type="text" id="keperluan" name="keperluan" placeholder="Contoh: Kerja, Ujian, Pribadi...">
      </div>
      <div class="form-group">
        <label>Nomor WhatsApp <span style="color:#FF6B35;">*</span></label>
        <input type="tel" id="renter_phone" name="renter_phone" placeholder="628xxxxx" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
      </div>
      <div class="form-group">
        <label>Nomor WA Keluarga <span style="color:#FF6B35;">*</span> <span style="color:#8B8B9E;font-weight:400;">(darurat)</span></label>
        <input type="tel" id="family_phone" name="family_phone" placeholder="628xxxxx" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
      </div>
      <div class="form-group" id="group-tau-dari">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
          <label style="margin-bottom:0;">Sumber Informasi <span style="color:#FF6B35;">*</span></label>
          <button type="button" id="btn-toggle-custom-tau-dari" onclick="toggleTauDariCustomInput()" style="background:none; border:none; color:var(--primary); font-size:11.5px; font-weight:600; cursor:pointer; padding:0; display:inline-flex; align-items:center; gap:4px; text-decoration:underline;">
            <span id="toggle-tau-dari-text">Ketik Sendiri</span>
          </button>
        </div>
        <div class="custom-select-wrap" id="tau_dari_select_wrap">
          <select id="tau_dari" name="tau_dari" class="custom-select" onchange="handleTauDariChange()">
            <option value="">-- Pilih --</option>
            <?php 
              $hasCustomOpt = false;
              foreach ($tau_dari_options as $option): 
                $optLower = strtolower(trim($option));
                $isCustomOpt = in_array($optLower, ['lain-lain', 'lain lain', 'lainnya', 'ketik sendiri', 'lainnya (ketik sendiri)']);
                if ($isCustomOpt) $hasCustomOpt = true;
                $label = $isCustomOpt ? 'Lainnya (Ketik Sendiri)' : $option;
            ?>
              <option value="<?= esc($option) ?>" data-custom="<?= $isCustomOpt ? '1' : '0' ?>"><?= esc($label) ?></option>
            <?php endforeach; ?>
            <?php if (!$hasCustomOpt): ?>
              <option value="Lainnya" data-custom="1">Lainnya (Ketik Sendiri)</option>
            <?php endif; ?>
          </select>
          <span class="select-arrow">▾</span>
        </div>
        <div id="tau_dari_custom_wrap" style="display:none; margin-top:8px; animation: fadeInCustom .2s ease;">
          <input type="text" id="tau_dari_custom" name="tau_dari_custom" placeholder="Ketik sumber informasi di sini (contoh: Rekan Kerja, Brosur, Event, dsb)..." maxlength="80" autocomplete="off">
        </div>
      </div>
      <div class="form-group">
        <label>Kode Referral <span style="color:#8B8B9E;font-weight:400;">(Opsional - teman pemberi referral dpt 1 poin)</span></label>
        <input type="text" id="referral_code" name="referral_code" value="<?= esc($active_referral_code ?? '') ?>" placeholder="No. WA / Kode Referral Teman" <?= !empty($active_referral_code) ? 'readonly style="background:#F5F4FB;font-weight:700;color:var(--primary);border-color:#6C3CE1;"' : '' ?>>
        <?php if (!empty($active_referral_code)): ?>
          <small style="font-size:11px;color:#6C3CE1;margin-top:4px;display:block;font-weight:600;">
            ✓ Terhubung otomatis dengan mitra <?= !empty($active_referrer['name']) ? '<strong>' . esc($active_referrer['name']) . '</strong>' : 'pemberi referral' ?> (Kode: <?= esc($active_referral_code) ?>)
          </small>
        <?php else: ?>
          <small style="font-size:11px;color:var(--muted);margin-top:2px;display:block;">Jika ada teman yang merekomendasikan Anda, masukkan No. WA / Kode Referral beliau di sini.</small>
        <?php endif; ?>
      </div>

      <!-- Evaluasi Pelayanan / Respon Admin & Bot CS -->
      <div class="form-group" style="margin-top:16px;padding-top:14px;border-top:1px dashed var(--border,#E2E8F0);">
        <label style="font-size:12.5px;color:var(--text,#2D3748);font-weight:700;margin-bottom:4px;display:flex;align-items:center;gap:6px;">
          <span>💬</span> Respon &amp; Penjelasan Admin / Bot CS <span style="color:#FF6B35;">*</span>
        </label>
        <p style="font-size:11.5px;color:var(--muted,#718096);margin:0 0 10px;line-height:1.4;">
          Apakah jawaban atau penjelasan admin / bot kami saat menjawab pertanyaan Anda sudah sesuai?
        </p>
        
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
          <button type="button" id="btn-admin-sesuai" onclick="selectKesesuaianAdmin('sudah_sesuai')" style="display:flex;align-items:center;justify-content:center;gap:8px;padding:10px 12px;border:1.5px solid #00C896;background:#E6FAF5;border-radius:10px;cursor:pointer;font-size:13px;font-weight:700;color:#00A878;transition:all .2s;">
            <span style="font-size:16px;">👍</span> Sudah Sesuai
          </button>
          <button type="button" id="btn-admin-tidak" onclick="selectKesesuaianAdmin('belum_sesuai')" style="display:flex;align-items:center;justify-content:center;gap:8px;padding:10px 12px;border:1.5px solid var(--border,#cbd5e1);background:#fff;border-radius:10px;cursor:pointer;font-size:13px;font-weight:600;color:var(--muted,#64748b);transition:all .2s;">
            <span style="font-size:16px;">👎</span> Belum Sesuai
          </button>
        </div>
        <input type="hidden" id="kesesuaian_admin" name="kesesuaian_admin" value="sudah_sesuai">

        <label for="masukan_admin" style="font-size:12px;color:var(--text,#2D3748);font-weight:600;margin-top:8px;margin-bottom:4px;display:block;">
          Kasih Masukan untuk Admin / Bot CS <span style="color:#8B8B9E;font-weight:400;">(Opsional)</span>
        </label>
        <textarea id="masukan_admin" name="masukan_admin" rows="2" placeholder="Tulis kritik/masukan agar admin atau bot kami dapat menjawab &amp; melayani lebih baik..." style="width:100%;box-sizing:border-box;padding:10px 12px;border:1.5px solid var(--border,#E2E8F0);border-radius:10px;font-size:13px;outline:none;font-family:inherit;transition:all .2s;resize:vertical;"></textarea>
      </div>
    </div>

    <!-- Rekening Pengembalian Deposit -->
    <div class="card" id="card-rekening-deposit" style="margin-top:12px;border:2px solid #6C3CE1;">
      <div class="card-title"><span>🏦</span> Rekening Pengembalian Deposit</div>
      <p id="deposit-notice-text" style="font-size:12px;color:#8B8B9E;margin:-8px 0 12px;">Deposit Rp 700.000 akan dikembalikan ke rekening ini setelah laptop kembali dalam kondisi baik.</p>
      <div class="form-group">
        <label>Nama Bank <span style="color:#FF6B35;">*</span></label>
        <select id="nama_bank" name="nama_bank" class="form-control" style="padding:12px 14px;border:1.5px solid var(--border);border-radius:12px;font-size:14px;width:100%;">
          <option value="">-- Pilih Bank --</option>
          <option value="BCA">BCA</option>
          <option value="Mandiri">Mandiri</option>
          <option value="BNI">BNI</option>
          <option value="BRI">BRI</option>
          <option value="BSI">BSI (Bank Syariah Indonesia)</option>
          <option value="CIMB Niaga">CIMB Niaga</option>
          <option value="Permata Bank">Permata Bank</option>
          <option value="Danamon">Danamon</option>
          <option value="Muamalat">Muamalat</option>
          <option value="Bank Jago">Bank Jago</option>
          <option value="Bank Jago Syariah">Bank Jago Syariah</option>
          <option value="BTPN">BTPN / Jenius</option>
          <option value="Bank Neo Commerce">Bank Neo Commerce</option>
          <option value="SeaBank">SeaBank</option>
          <option value="GoPay">GoPay</option>
          <option value="OVO">OVO</option>
          <option value="ShopeePay">ShopeePay</option>
          <option value="DANA">DANA</option>
          <option value="LinkAja">LinkAja</option>
        </select>
      </div>
      <div class="form-group">
        <label>Nomor Rekening <span style="color:#FF6B35;">*</span></label>
        <input type="text" id="nomor_rekening" name="nomor_rekening" placeholder="Contoh: 1234567890" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
      </div>
      <div class="form-group">
        <label>Nama Pemilik Rekening <span style="color:#FF6B35;">*</span></label>
        <input type="text" id="nama_rekening" name="nama_rekening" placeholder="Sesuai nama di rekening bank">
      </div>
    </div>

    <!-- Wizard Nav Step 3 -->
    <div class="wizard-nav">
      <button type="button" class="btn-prev" onclick="goToStep(2)">Ubah Alamat &amp; Pengiriman</button>
      <button type="button" class="btn-next" onclick="goToStep(4)">Lanjut ke Konfirmasi</button>
    </div>
  </div><!-- /section-3 -->

    <!-- Step 4: Konfirmasi -->
    <div id="section-4" class="step-pane" style="display:none;">
      <!-- Card Review Pesanan Anda -->
      <div class="card" style="border: 2px solid var(--primary); background: #fff;">
        <div class="card-title" style="margin-bottom: 10px;"><span>📋</span> Review Pesanan Anda</div>
        <p style="font-size: 12px; color: var(--muted); margin-top: -6px; margin-bottom: 14px;">
          Pastikan semua rincian sewa di bawah sudah sesuai sebelum mengirim pesanan.
        </p>

        <!-- Review Unit Laptop -->
        <div style="background: var(--bg); border-radius: 12px; padding: 12px 14px; margin-bottom: 12px; display: flex; align-items: center; gap: 12px;">
          <div style="width: 48px; height: 48px; background: #fff; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; border: 1px solid var(--border); overflow: hidden; flex-shrink: 0;" id="review-laptop-img-wrap">
            💻
          </div>
          <div style="flex: 1; min-width: 0;">
            <div style="font-size: 11px; font-weight: 700; color: var(--primary);" id="review-laptop-code">—</div>
            <div style="font-size: 14px; font-weight: 700; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" id="review-laptop-name">—</div>
            <div style="font-size: 12px; color: var(--muted);" id="review-laptop-price">—</div>
          </div>
          <button type="button" onclick="goToStep(1)" style="background: none; border: none; color: var(--primary); font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: underline; white-space: nowrap;">Ubah</button>
        </div>

        <!-- Review Periode & Pengiriman -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
          <div style="background: var(--bg); border-radius: 10px; padding: 10px 12px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <div style="font-size: 10px; color: var(--muted); font-weight: 700; text-transform: uppercase;">PERIODE SEWA</div>
              <button type="button" onclick="goToStep(1)" style="background:none;border:none;color:var(--primary);font-size:11px;font-weight:700;cursor:pointer;text-decoration:underline;padding:0;">Ubah</button>
            </div>
            <div style="font-size: 13px; font-weight: 700; color: var(--text); margin-top: 2px;" id="review-period">—</div>
            <div style="font-size: 11px; color: var(--primary); font-weight: 600;" id="review-dates">—</div>
          </div>
          <div style="background: var(--bg); border-radius: 10px; padding: 10px 12px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <div style="font-size: 10px; color: var(--muted); font-weight: 700; text-transform: uppercase;">PENGIRIMAN</div>
              <button type="button" onclick="goToStep(2)" style="background:none;border:none;color:var(--primary);font-size:11px;font-weight:700;cursor:pointer;text-decoration:underline;padding:0;">Ubah</button>
            </div>
            <div style="font-size: 13px; font-weight: 700; color: var(--text); margin-top: 2px;" id="review-shipping-type">Antar Saja</div>
            <div style="font-size: 11px; color: var(--muted);" id="review-shipping-desc">—</div>
          </div>
        </div>

        <!-- Review Data Penyewa & Jaminan -->
        <div style="background: var(--bg); border-radius: 12px; padding: 12px 14px; margin-bottom: 4px; font-size: 12px;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;border-bottom:1px solid var(--border);padding-bottom:6px;">
            <span style="font-weight:700;color:var(--text);">Data Penyewa &amp; Jaminan</span>
            <button type="button" onclick="goToStep(3)" style="background:none;border:none;color:var(--primary);font-size:11px;font-weight:700;cursor:pointer;text-decoration:underline;padding:0;">Ubah</button>
          </div>
          <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
            <span style="color: var(--muted);">Nama Penyewa:</span>
            <strong id="review-renter-name" style="color: var(--text);">—</strong>
          </div>
          <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
            <span style="color: var(--muted);">No. WhatsApp:</span>
            <strong id="review-renter-phone" style="color: var(--text);">—</strong>
          </div>
          <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
            <span style="color: var(--muted);">Sumber Info:</span>
            <strong id="review-tau-dari" style="color: var(--text);">—</strong>
          </div>
          <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
            <span style="color: var(--muted);">Skema Jaminan:</span>
            <strong id="review-jaminan-scheme" style="color: var(--primary);">Deposit Rp 700.000 + 2 Dokumen</strong>
          </div>
          <div style="display: flex; justify-content: space-between;" id="review-rekening-row">
            <span style="color: var(--muted);">Rekening Refund:</span>
            <strong id="review-rekening-info" style="color: var(--text);">—</strong>
          </div>
          <div style="display: flex; justify-content: space-between; margin-top: 6px;" id="review-admin-row">
            <span style="color: var(--muted);">Respon Admin / Bot:</span>
            <strong id="review-admin-status" style="color: #00A878;">Sudah Sesuai 👍</strong>
          </div>
        </div>
      </div>

      <!-- Ringkasan Biaya -->
      <div class="price-display" id="price-display" style="display:block;margin-top:14px;">
        <div style="font-size:11px;font-weight:700;color:rgba(255,255,255,.5);text-transform:uppercase;letter-spacing:.6px;margin-bottom:12px;">📋 Rincian Pembayaran</div>
        <div class="price-row">
          <span>Sewa Laptop (<span id="price-days-label">1 hari</span>)</span>
          <span id="price-subtotal" style="color:#fff;font-weight:700;">Rp 0</span>
        </div>
        <div class="price-row" style="font-size:11px;color:rgba(255,255,255,.5);margin-top:-2px;">
          <span>Tarif harian</span>
          <span id="price-per-day">—</span>
        </div>
        <div class="price-row">
          <span>Biaya Administrasi</span>
          <span style="color:rgba(255,255,255,.9);font-weight:600;">Rp <?= number_format($admin_fee, 0, ',', '.') ?></span>
        </div>
        <div class="price-row" id="shipping-row" style="display:flex;">
          <span>Biaya Ongkir</span>
          <span id="price-shipping">—</span>
        </div>
        <div class="price-row" id="accessories-row" style="display:none;">
          <span>Aksesoris Tambahan</span>
          <span id="price-accessories">—</span>
        </div>
        <div class="price-row" id="deposit-summary-row">
          <span>Deposit (Akan Dikembalikan)</span>
          <span id="price-deposit-display" style="color:rgba(255,255,255,.7);">Rp 700.000</span>
        </div>
        <div class="price-total">
          <span class="label">Total Bayar</span>
          <span class="amount" id="price-total">Rp 0</span>
        </div>
      </div>

      <!-- Syarat & Ketentuan -->
      <label class="terms-card" style="display: flex; align-items: flex-start; gap: 12px; margin: 18px 4px 16px; padding: 12px 14px; background: #fff; border: 1.5px solid var(--border, #E2E8F0); border-radius: 12px; cursor: pointer; line-height: 1.45; user-select: none; transition: all .2s;">
        <input type="checkbox" id="agree_terms" style="display: none;" onchange="updateAgreeTermsState()">
        <div id="agree_terms_box" style="width: 22px; height: 22px; border: 2px solid #cbd5e1; border-radius: 6px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: #fff; transition: all .2s; margin-top: 1px;">
          <span id="agree_terms_check" style="display: none; color: #fff; font-size: 13px; font-weight: 800; line-height: 1;">✓</span>
        </div>
        <span style="font-size: 12px; color: #475569; font-weight: 500;">
          Saya menyatakan data pemesanan di atas telah benar dan menyetujui seluruh <strong style="color: var(--primary, #6C3CE1);">syarat &amp; ketentuan</strong> sewa laptop Istana Komputer.
        </span>
      </label>

      <!-- Wizard Nav Step 4 -->
      <div class="wizard-nav">
        <button type="button" class="btn-prev" onclick="goToStep(3)">Ubah Jaminan &amp; Data Diri</button>
        <button type="button" class="btn-submit-order btn-disabled" id="btn-submit-final" disabled onclick="submitForm()">
          <span>🚀</span> Kirim Pesanan Sekarang
        </button>
      </div>
    </div><!-- /section-4 -->

    <input type="hidden" id="order_number" name="order_number" value="<?= $order_number ?? '' ?>">
    <input type="hidden" id="total_price" name="total_price" value="0">
    <input type="hidden" id="rental_price" name="rental_price" value="0">

    </div><!-- /content -->
    </div><!-- /wizard-content -->
  </div><!-- /page-layout -->
</div><!-- /main-form -->

<!-- Success Screen -->
<div id="success-screen" style="display:none;min-height:100vh;background:#F7F6FF;padding-bottom:40px;">

  <!-- Header -->
  <div style="background:linear-gradient(135deg,#00C896,#00A878);padding:40px 20px 28px;text-align:center;">
    <div style="width:72px;height:72px;background:rgba(255,255,255,.25);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:38px;margin:0 auto 14px;">✅</div>
    <h2 style="color:#fff;font-size:22px;font-weight:800;margin:0 0 6px;">Data Berhasil Dikirim!</h2>
    <p style="color:rgba(255,255,255,.92);font-size:13px;margin:0;">Data segera kami verifikasi ya kak, nanti kami info kembali via WhatsApp.</p>
  </div>

  <div style="padding:16px;max-width:480px;margin:0 auto;">

    <!-- Instruksi screenshot -->
    <div style="background:#FFF8E1;border:2px solid #FFC107;border-radius:14px;padding:14px 16px;margin-bottom:14px;display:flex;gap:12px;align-items:center;">
      <span style="font-size:28px;">📸</span>
      <div>
        <div style="font-size:13px;font-weight:700;color:#856404;">Menunggu Verifikasi Admin (Pending)</div>
        <div style="font-size:12px;color:#856404;line-height:1.5;">Data segera kami verifikasi dan hasilnya akan diinfokan kembali lewat WhatsApp. Simpan/screenshot halaman ini sebagai bukti.</div>
      </div>
    </div>

    <!-- Kartu bukti pesanan -->
    <div style="background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08);margin-bottom:14px;">

      <!-- Header kartu -->
      <div style="background:linear-gradient(135deg,#6C3CE1,#9B5FF4);padding:14px 18px;display:flex;justify-content:space-between;align-items:center;">
        <div>
          <div style="font-size:10px;color:rgba(255,255,255,.7);font-weight:600;text-transform:uppercase;letter-spacing:.5px;">No. Pesanan</div>
          <div style="font-size:14px;font-weight:800;color:#fff;" id="success-order-number">—</div>
        </div>
        <div style="background:rgba(255,255,255,.15);border-radius:20px;padding:4px 12px;font-size:11px;font-weight:700;color:#fff;">PENDING VERIFIKASI</div>
      </div>

      <div style="padding:18px;">

        <!-- Laptop -->
        <div style="display:flex;align-items:center;gap:12px;padding-bottom:14px;margin-bottom:14px;border-bottom:1.5px dashed #EEE;">
          <div style="width:44px;height:44px;background:#F0EEFF;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;">💻</div>
          <div>
            <div style="font-size:11px;color:#8B8B9E;font-weight:600;text-transform:uppercase;letter-spacing:.4px;">Unit Laptop</div>
            <div style="font-size:15px;font-weight:700;color:#1A1A2E;" id="ss-laptop">—</div>
          </div>
        </div>

        <!-- Grid info -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
          <div>
            <div style="font-size:10px;color:#8B8B9E;font-weight:700;text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px;">Nama</div>
            <div style="font-size:13px;font-weight:700;color:#1A1A2E;" id="ss-name">—</div>
          </div>
          <div>
            <div style="font-size:10px;color:#8B8B9E;font-weight:700;text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px;">Lama Sewa</div>
            <div style="font-size:13px;font-weight:700;color:#1A1A2E;" id="ss-duration">—</div>
          </div>
          <div>
            <div style="font-size:10px;color:#8B8B9E;font-weight:700;text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px;">Mulai</div>
            <div style="font-size:13px;font-weight:700;color:#1A1A2E;" id="ss-start">—</div>
          </div>
          <div>
            <div style="font-size:10px;color:#8B8B9E;font-weight:700;text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px;">Selesai</div>
            <div style="font-size:13px;font-weight:700;color:#1A1A2E;" id="ss-end">—</div>
          </div>
          <div style="grid-column: span 2;">
            <div style="font-size:10px;color:#8B8B9E;font-weight:700;text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px;">Jaminan (Wajib Ditahan)</div>
            <div style="font-size:13px;font-weight:700;color:#1A1A2E;" id="ss-jaminan">—</div>
            <div style="font-size:11px;color:#E11D48;font-weight:600;margin-top:3px;" id="ss-jaminan-note">⚠️ Dokumen jaminan asli wajib ditahan selama masa sewa</div>
          </div>
        </div>

        <!-- Rincian harga -->
        <div style="background:#F7F6FF;border-radius:12px;padding:14px;">
          <div style="display:flex;justify-content:space-between;font-size:12px;color:#555;margin-bottom:2px;">
            <span>Subtotal Sewa (<span id="ss-duration-subtotal">1 hari</span>)</span>
            <span id="ss-subtotal" style="font-weight:700;color:#1A1A2E;">Rp 0</span>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:11px;color:#8B8B9E;margin-bottom:6px;">
            <span>Tarif Harian</span>
            <span id="ss-price-per-day">—</span>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:12px;color:#555;margin-bottom:6px;">
            <span>Biaya Admin</span><span>Rp <?= number_format($admin_fee, 0, ',', '.') ?></span>
          </div>
          <div id="ss-shipping-row" style="display:flex;justify-content:space-between;font-size:12px;color:#555;margin-bottom:6px;">
            <span>Ongkir</span><span id="ss-shipping">—</span>
          </div>
          <div id="ss-accessories-row" style="display:none;justify-content:space-between;font-size:12px;color:#555;margin-bottom:6px;">
            <span>Aksesoris</span><span id="ss-accessories">—</span>
          </div>
          <div id="ss-deposit-row" style="display:flex;justify-content:space-between;font-size:12px;color:#555;margin-bottom:6px;">
            <span>Deposit</span><span id="ss-deposit" style="font-weight:600;color:#1A1A2E;">Rp 700.000</span>
          </div>
          <div style="height:1px;background:#E0DCF7;margin:8px 0;"></div>
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:13px;font-weight:700;color:#1A1A2E;">Total Bayar</span>
            <span style="font-size:20px;font-weight:800;color:#6C3CE1;" id="ss-total">Rp 0</span>
          </div>
          <div id="ss-deposit-note" style="margin-top:8px;font-size:11px;color:#8B8B9E;text-align:center;">Deposit dikembalikan saat laptop dikembalikan</div>
        </div>

      </div>
    </div>

    <!-- Timestamp -->
    <div style="text-align:center;font-size:11px;color:#8B8B9E;margin-bottom:16px;" id="ss-timestamp"></div>

    <!-- Pembayaran Online via Duitku -->
    <div id="ss-duitku-box" style="background:#f0f9ff;border:1.5px solid #bae6fd;border-radius:14px;padding:16px;margin-bottom:14px;">
      <div style="font-size:13px;font-weight:700;color:#0369a1;margin-bottom:8px;">
        💳 Pembayaran Online (Virtual Account / QRIS / E-Wallet)
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <select id="ss-duitku-method" style="flex:1;min-width:170px;padding:10px 12px;border-radius:10px;border:1px solid #cbd5e1;font-size:13px;background:#fff;">
          <option value="BC">BCA Virtual Account</option>
          <option value="M2">Mandiri Virtual Account</option>
          <option value="BR">BRI Virtual Account</option>
          <option value="I1">BNI Virtual Account</option>
          <option value="BT">Permata Virtual Account</option>
          <option value="SP">QRIS (ShopeePay)</option>
          <option value="NQ">QRIS (Nobu)</option>
          <option value="OV">OVO</option>
          <option value="DA">DANA</option>
        </select>
        <button type="button" id="btn-duitku-pay" onclick="payWithDuitkuPublic()"
          style="padding:10px 16px;background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff;border:none;border-radius:10px;font-weight:700;font-size:13.5px;cursor:pointer;">
          Bayar Sekarang
        </button>
      </div>
      <div id="ss-duitku-direct" style="display:none;margin-top:10px;">
        <a id="btn-duitku-open" href="#" target="_blank"
          style="display:block;text-align:center;padding:11px;background:#0ea5e9;color:#fff;border-radius:10px;font-weight:700;text-decoration:none;font-size:13.5px;">
          🔗 Buka Halaman Pembayaran Duitku
        </a>
      </div>
    </div>

    <!-- Tombol WA -->
    <a id="btn-wa-admin" href="#"
      style="display:flex;align-items:center;justify-content:center;gap:10px;padding:16px;background:linear-gradient(135deg,#25D366,#128C7E);color:#fff;border-radius:14px;font-weight:700;text-decoration:none;font-size:15px;box-shadow:0 4px 16px rgba(37,211,102,.3);">
      <span style="font-size:20px;">💬</span> Chat Admin WhatsApp
    </a>

    <!-- Pintasan edit data jika ada yang perlu diperbaiki -->
    <a href="<?= site_url('rental-public/edit') ?>"
      style="display:flex;align-items:center;justify-content:center;gap:8px;padding:13px;margin-top:10px;background:#fff;color:#334155;border:1.5px solid #CBD5E1;border-radius:14px;font-weight:700;text-decoration:none;font-size:13.5px;">
      Ada data atau dokumen yang salah? Edit Data di sini
    </a>

  </div>
</div>

<script>
// State
let currentStep = 1;
let selectedLaptopId = '';
let selectedLaptopCode = '';
let selectedLaptopName = '';
let selectedLaptopImg = '';
let selectedLaptopPriceGroup = '';
let shippingCost = <?= (int)$defaultAntar ?>;
let dailyPrice = 0;
let durationDays = 0;
const adminFee = <?= (int)$admin_fee ?>;

// Price ranges dari PHP
const priceRanges = <?= json_encode($price_ranges ?? []) ?>;
// Tabel harga dari mas_harga (untuk lookup client-side tanpa fetch async)
const hargaTable = <?= json_encode($harga_table ?? []) ?>;

/**
 * Lookup harga per hari berdasarkan price_group laptop + jumlah hari.
 * Sama persis logika dengan RentalPublic::getPriceByDuration.
 */
function lookupPrice(priceGroup, days) {
  if (!hargaTable.length) return 0;
  // Filter by group
  const rows = priceGroup ? hargaTable.filter(r => r.nama_group === priceGroup) : hargaTable;
  // Primary: cari range yang cocok (nama_harga <= days && nama_harga2 >= days)
  const matched = rows.filter(r => {
    const min = parseInt(r.nama_harga) || 0;
    const max = r.nama_harga2 ? parseInt(r.nama_harga2) : 9999;
    return days >= min && days <= max;
  });
  if (matched.length > 0) {
    // Ambil yang paling tinggi nama_harga (paling spesifik)
    matched.sort((a, b) => parseInt(b.nama_harga) - parseInt(a.nama_harga));
    return parseInt(matched[0].harga) || 0;
  }
  // Fallback: ambil row dengan nama_harga terbesar dari group
  const sorted = [...rows].sort((a, b) => parseInt(b.nama_harga) - parseInt(a.nama_harga));
  if (sorted.length > 0 && parseInt(sorted[0].harga) > 0) return parseInt(sorted[0].harga);
  // Fallback global
  const global = [...hargaTable].sort((a, b) => parseInt(b.nama_harga) - parseInt(a.nama_harga));
  return global.length > 0 ? (parseInt(global[0].harga) || 0) : 0;
}

function getPricePerDay(days) {
  for (let r of priceRanges) {
    const min = parseInt(r.min_qty) || 0;
    const max = parseInt(r.max_qty) || 9999;
    if (days >= min && days <= max) return parseInt(r.price_per_unit) || 0;
  }
  return 0;
}

function formatRp(n) {
  return 'Rp ' + parseInt(n || 0).toLocaleString('id-ID');
}

function selectLaptop(el, id, code, name, priceGroup) {
  document.querySelectorAll('.laptop-card').forEach(c => c.classList.remove('selected'));
  el.classList.add('selected');
  selectedLaptopId = id;
  selectedLaptopCode = code || id;
  selectedLaptopName = name;
  selectedLaptopPriceGroup = priceGroup || el.dataset.priceGroup || '';
  const imgTag = el.querySelector('img');
  selectedLaptopImg = imgTag ? imgTag.src : '';

  document.getElementById('selected_laptop_id').value = id;
  document.getElementById('selected_laptop_name').value = name;
  const sln = document.getElementById('summary-laptop-name');
  if (sln) sln.textContent = name;
  const sll = document.getElementById('summary-laptop-line');
  if (sll) sll.style.display = 'flex';

  // Lookup harga INSTAN jika durasi sudah diset
  if (durationDays > 0) {
    const p = lookupPrice(selectedLaptopPriceGroup, durationDays);
    if (p > 0) {
      dailyPrice = p;
      updatePriceDisplays();
      updateSummary();
      return;
    }
    // Fallback async fetch
    fetchPriceByDuration();
  } else {
    updateSummary();
  }
}

// ── NIK DUPLICATE CHECK UTILITIES (Task #5714) ──
let nikCheckTimeout = null;
window.isNikChecking = false;
window.nikDuplicateError = null;

function onNikInput(val) {
  clearTimeout(nikCheckTimeout);
  const clean = (val || '').replace(/\D/g, '');
  const feedbackEl = document.getElementById('nik-feedback');
  const inputEl = document.getElementById('nik_pribadi');

  if (clean.length < 16) {
    window.nikDuplicateError = null;
    if (feedbackEl) {
      feedbackEl.style.display = 'none';
      feedbackEl.innerHTML = '';
    }
    if (inputEl) {
      inputEl.style.borderColor = '';
    }
    return;
  }

  if (clean.length === 16) {
    nikCheckTimeout = setTimeout(() => {
      checkNikAvailability(clean);
    }, 300);
  }
}

function checkNikAvailability(val) {
  const clean = (val || '').replace(/\D/g, '');
  if (clean.length !== 16) return;

  const feedbackEl = document.getElementById('nik-feedback');
  const inputEl = document.getElementById('nik_pribadi');

  if (feedbackEl) {
    feedbackEl.style.display = 'block';
    feedbackEl.style.color = '#6366F1';
    feedbackEl.innerHTML = '<span>⏳</span> Memeriksa ketersediaan NIK...';
  }

  window.isNikChecking = true;

  fetch('<?= site_url("rental-public/check-nik") ?>?nik=' + encodeURIComponent(clean))
    .then(r => r.json())
    .then(res => {
      window.isNikChecking = false;
      if (!res.available) {
        window.nikDuplicateError = res.message || 'NIK ini sudah terdaftar dalam sistem.';
        if (feedbackEl) {
          feedbackEl.style.display = 'block';
          feedbackEl.style.color = '#EF4444';
          feedbackEl.innerHTML = '<span>⚠️</span> ' + window.nikDuplicateError;
        }
        if (inputEl) {
          inputEl.style.borderColor = '#EF4444';
        }
      } else {
        window.nikDuplicateError = null;
        if (feedbackEl) {
          feedbackEl.style.display = 'block';
          feedbackEl.style.color = '#10B981';
          feedbackEl.innerHTML = '<span>✅</span> NIK valid dan dapat digunakan.';
        }
        if (inputEl) {
          inputEl.style.borderColor = '#10B981';
        }
      }
    })
    .catch(err => {
      window.isNikChecking = false;
      console.warn('Gagal cek NIK:', err);
    });
}

function goToStep(step, opts) {
  // Validasi maju dari Step 1 (Paket Sewa: Laptop + Durasi)
  if (step > 1) {
    const laptopId = document.getElementById('selected_laptop_id')?.value;
    if (!laptopId) {
      alert('Silakan pilih salah satu unit laptop terlebih dahulu.');
      return;
    }
    const startDate = document.getElementById('start_date')?.value;
    const days = parseInt(document.getElementById('duration_input')?.value) || 0;
    if (!startDate) {
      alert('Silakan tentukan tanggal mulai sewa terlebih dahulu.');
      document.getElementById('start_date')?.focus();
      return;
    }
    if (days < 1) {
      alert('Lama sewa minimal 1 hari.');
      document.getElementById('duration_input')?.focus();
      return;
    }
  }

  // Validasi maju dari Step 2 (Alamat & Pengiriman)
  if (step > 2) {
    const ktpProv = document.getElementById('ktp_province_name')?.value || document.getElementById('ktp_province')?.value || '';
    if (!ktpProv) {
      alert('Alamat KTP (minimal Provinsi) wajib dipilih.');
      document.getElementById('ktp_province')?.focus();
      return;
    }
    const isSameAddress = document.getElementById('same_address')?.checked;
    if (!isSameAddress) {
      const domProv = document.getElementById('dom_province_name')?.value || document.getElementById('dom_province')?.value || '';
      if (!domProv) {
        alert('Alamat Domisili (minimal Provinsi) wajib dipilih.');
        document.getElementById('dom_province')?.focus();
        return;
      }
    }
  }

  // Validasi maju dari Step 3 (Jaminan, Data Diri & Rekening)
  if (step > 3) {
    // 1. Validasi skema jaminan & kelengkapan upload dokumen
    if (currentScheme === 'deposit_2dok') {
      const nonDepositJaminan = selectedJaminan.filter(v => !v.toLowerCase().includes('deposit'));
      if (nonDepositJaminan.length !== 2) {
        alert('Untuk opsi Standar, Anda wajib memilih tepat 2 dokumen jaminan tambahan.');
        document.getElementById('card-jaminan')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
    } else if (currentScheme === 'ktp_deposit25') {
      const ktpInp = document.getElementById('opsi2_file_ktp');
      if (!ktpInp || !ktpInp.files || !ktpInp.files[0]) {
        alert('Harap upload foto KTP Anda pada bagian Jaminan.');
        document.getElementById('ktp-upload-container-opsi2')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
    } else if (currentScheme === 'tanpa_deposit4') {
      const nonDepositJaminan = selectedJaminan.filter(v => !v.toLowerCase().includes('deposit'));
      if (nonDepositJaminan.length !== 4) {
        alert('Untuk opsi Tanpa Deposit, Anda wajib memilih tepat 4 dokumen fisik asli sebagai jaminan.');
        document.getElementById('card-jaminan')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
    }

    // Cek kelengkapan upload dokumen jaminan
    if (requiredDocsCount > 0) {
      let missingDok = [];
      selectedJaminan.forEach(val => {
        if (val.toUpperCase().includes('DEPOSIT')) return;
        const slug = val.toLowerCase().replace(/[^a-z0-9]/g, '_');
        const inp = document.getElementById('jaminan_upload_' + slug);
        if (!inp || !inp.files || !inp.files[0]) missingDok.push(val);
      });
      if (missingDok.length > 0) {
        alert('Harap upload foto/dokumen untuk: ' + missingDok.join(', '));
        document.getElementById('jaminan-uploads-container')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
    }

    // 2. Validasi data diri pemesan
    const name = (document.getElementById('renter_name')?.value || '').trim();
    const nik = (document.getElementById('nik_pribadi')?.value || '').trim();
    const phone = (document.getElementById('renter_phone')?.value || '').trim();
    const familyPhone = (document.getElementById('family_phone')?.value || '').trim();
    const tauDari = document.getElementById('tau_dari')?.value || '';

    if (!name) {
      alert('Nama lengkap pemesan wajib diisi.');
      document.getElementById('renter_name')?.focus();
      return;
    }
    if (!nik) {
      alert('NIK wajib diisi.');
      document.getElementById('nik_pribadi')?.focus();
      return;
    }
    if (nik.length !== 16) {
      alert('NIK harus terdiri dari 16 digit angka.');
      document.getElementById('nik_pribadi')?.focus();
      return;
    }
    if (window.isNikChecking) {
      alert('Sedang memverifikasi NIK, mohon tunggu sebentar...');
      return;
    }
    if (window.nikDuplicateError) {
      alert(window.nikDuplicateError);
      document.getElementById('nik_pribadi')?.focus();
      return;
    }
    if (!phone) {
      alert('Nomor WhatsApp wajib diisi.');
      document.getElementById('renter_phone')?.focus();
      return;
    }
    if (!familyPhone) {
      alert('Nomor WA keluarga / darurat wajib diisi.');
      document.getElementById('family_phone')?.focus();
      return;
    }
    if (!tauDari) {
      alert('Kolom "Sumber Informasi" wajib dipilih.');
      document.getElementById('tau_dari')?.focus();
      return;
    }
    if (isTauDariCustom(tauDari)) {
      const customVal = (document.getElementById('tau_dari_custom')?.value || '').trim();
      if (!customVal) {
        alert('Mohon ketik sumber informasi Anda.');
        document.getElementById('tau_dari_custom')?.focus();
        return;
      }
    }

    // 3. Validasi rekening pengembalian deposit jika ada deposit
    if (currentDeposit > 0) {
      const namaBank = document.getElementById('nama_bank')?.value || '';
      const noRek = (document.getElementById('nomor_rekening')?.value || '').trim();
      const namaRek = (document.getElementById('nama_rekening')?.value || '').trim();
      if (!namaBank || !noRek || !namaRek) {
        alert('Mohon lengkapi data rekening pengembalian deposit (Nama Bank, No. Rekening, & Nama Pemilik).');
        document.getElementById('card-rekening-deposit')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
    }
  }

  currentStep = step;

  // Toggle step panes
  for (let i = 1; i <= 4; i++) {
    const pane = document.getElementById('section-' + i);
    if (pane) {
      if (i === step) {
        pane.classList.add('active');
        pane.style.display = 'block';
      } else {
        pane.classList.remove('active');
        pane.style.display = 'none';
      }
    }

    // Update indicator
    const ind = document.getElementById('step-ind-' + i);
    const line = document.getElementById('step-line-' + i);
    const numEl = ind ? ind.querySelector('.step-num') : null;

    if (ind) {
      if (i < step) {
        ind.className = 'step completed';
        if (numEl) numEl.textContent = '✓';
      } else if (i === step) {
        ind.className = 'step active';
        if (numEl) numEl.textContent = i;
      } else {
        ind.className = 'step';
        if (numEl) numEl.textContent = i;
      }
    }

    if (line) {
      if (i < step) {
        line.classList.add('active');
      } else {
        line.classList.remove('active');
      }
    }

    // Update sidebar step items (desktop)
    const sbarItem = document.getElementById('sbar-step-' + i);
    const sbarNum = sbarItem ? sbarItem.querySelector('.sidebar-step-num') : null;
    if (sbarItem) {
      if (i < step) {
        sbarItem.className = 'sidebar-step-item completed';
        if (sbarNum) sbarNum.textContent = '\u2713';
      } else if (i === step) {
        sbarItem.className = 'sidebar-step-item active';
        if (sbarNum) sbarNum.textContent = i;
      } else {
        sbarItem.className = 'sidebar-step-item';
        if (sbarNum) sbarNum.textContent = i;
      }
    }
  }

  // Jika masuk step 4, generate data review
  if (step === 4) {
    updateAgreeTermsState();
    // Jika harga belum di-fetch (dailyPrice=0), fetch dulu baru render review
    if (dailyPrice === 0 && durationDays > 0 && selectedLaptopId) {
      const laptopCode = (selectedLaptopCode && selectedLaptopCode !== '') ? selectedLaptopCode : selectedLaptopId;
      fetch(`<?= site_url('rental-public/getPriceByDuration') ?>?days=${durationDays}&kode_laptop=${encodeURIComponent(laptopCode)}`)
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success') dailyPrice = parseInt(data.price_per_unit) || 0;
          updatePriceDisplays();
          updateSummary();
          updateConfirmationReview();
        })
        .catch(() => { updateConfirmationReview(); });
    } else {
      updateConfirmationReview();
    }
  }

  // Smooth scroll ke atas (lewati jika caller langsung scroll ke elemen tertentu)
  if (!opts || !opts.skipScroll) {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
}

function updateConfirmationReview() {
  const laptopName = document.getElementById('selected_laptop_name')?.value || '—';
  const laptopCode = selectedLaptopCode || '—';
  const startVal   = document.getElementById('start_date')?.value || '';
  const endVal     = document.getElementById('end_date')?.value || '';
  const days       = durationDays || parseInt(document.getElementById('duration_input')?.value) || 1;
  const subtotal   = dailyPrice * days;
  const shippingType = document.getElementById('shipping_type')?.value || 'Antar Saja';
  const renterName = (document.getElementById('renter_name')?.value || '').trim();
  const renterPhone = (document.getElementById('renter_phone')?.value || '').trim();

  // Laptop image & details
  const imgWrap = document.getElementById('review-laptop-img-wrap');
  if (imgWrap) {
    if (selectedLaptopImg) {
      imgWrap.innerHTML = `<img src="${selectedLaptopImg}" alt="${laptopName}" style="width:100%;height:100%;object-fit:cover;">`;
    } else {
      imgWrap.innerHTML = '💻';
    }
  }
  const rCode = document.getElementById('review-laptop-code');
  if (rCode) rCode.textContent = laptopCode;
  const rName = document.getElementById('review-laptop-name');
  if (rName) rName.textContent = laptopName;
  const rPrice = document.getElementById('review-laptop-price');
  if (rPrice) rPrice.textContent = `${formatRp(dailyPrice)}/hari · Total Sewa: ${formatRp(subtotal)}`;

  // Periode sewa
  const fmtDate = (d) => {
    if (!d) return '—';
    const dt = new Date(d);
    return dt.toLocaleDateString('id-ID', {day:'numeric', month:'short', year:'numeric'});
  };
  const rPeriod = document.getElementById('review-period');
  if (rPeriod) rPeriod.textContent = `${days} Hari`;
  const rDates = document.getElementById('review-dates');
  if (rDates) rDates.textContent = `${fmtDate(startVal)} s/d ${fmtDate(endVal)}`;

  // Pengiriman
  const rShipType = document.getElementById('review-shipping-type');
  if (rShipType) rShipType.textContent = shippingType;
  const rShipDesc = document.getElementById('review-shipping-desc');
  if (rShipDesc) {
    rShipDesc.textContent = shippingCost > 0 ? formatRp(shippingCost) : 'Gratis';
  }

  // Data diri pemesan
  const rRenterName = document.getElementById('review-renter-name');
  if (rRenterName) rRenterName.textContent = renterName || '—';
  const rRenterPhone = document.getElementById('review-renter-phone');
  if (rRenterPhone) rRenterPhone.textContent = renterPhone || '—';
  const rTauDari = document.getElementById('review-tau-dari');
  if (rTauDari) rTauDari.textContent = getResolvedTauDari() || '—';

  // Jaminan
  const rJaminan = document.getElementById('review-jaminan-scheme');
  if (rJaminan) {
    if (currentScheme === 'deposit_2dok') {
      const docs = selectedJaminan.filter(v => !v.toLowerCase().includes('deposit'));
      rJaminan.textContent = `Deposit Rp ${DEPOSIT_STD_AMOUNT.toLocaleString('id-ID')} + 2 Dokumen (${docs.join(', ') || 'Belum dipilih'}) (Jaminan Wajib Ditahan)`;
    } else if (currentScheme === 'ktp_deposit25') {
      rJaminan.textContent = `KTP + Uang Deposit Rp ${DEPOSIT_KTP_AMOUNT.toLocaleString('id-ID')} (Deposit Ditahan Sementara)`;
    } else if (currentScheme === 'tanpa_deposit4') {
      const docs = selectedJaminan.filter(v => !v.toLowerCase().includes('deposit'));
      rJaminan.textContent = `Tanpa Deposit (Rp 0) + 4 Dokumen Asli (${docs.join(', ') || 'Belum dipilih'}) (Jaminan Wajib Ditahan)`;
    }
  }

  // Rekening deposit
  const rRekRow = document.getElementById('review-rekening-row');
  const rRekInfo = document.getElementById('review-rekening-info');
  if (currentDeposit > 0) {
    if (rRekRow) rRekRow.style.display = 'flex';
    const bName = document.getElementById('nama_bank')?.value || '';
    const bNo = document.getElementById('nomor_rekening')?.value || '';
    const bOwner = document.getElementById('nama_rekening')?.value || '';
    if (rRekInfo) rRekInfo.textContent = `${bName} ${bNo} (a.n ${bOwner})`;
  } else {
    if (rRekRow) rRekRow.style.display = 'none';
  }

  // Respon Admin review
  const adminVal = document.getElementById('kesesuaian_admin')?.value || 'sudah_sesuai';
  const rAdminStatus = document.getElementById('review-admin-status');
  if (rAdminStatus) {
    if (adminVal === 'sudah_sesuai') {
      rAdminStatus.textContent = 'Sudah Sesuai 👍';
      rAdminStatus.style.color = '#00A878';
    } else {
      rAdminStatus.textContent = 'Belum Sesuai 👎';
      rAdminStatus.style.color = '#FF5252';
    }
  }
}

function isTauDariCustom(val) {
  if (!val) return false;
  const selectEl = document.getElementById('tau_dari');
  if (selectEl && selectEl.selectedIndex >= 0) {
    const selectedOpt = selectEl.options[selectEl.selectedIndex];
    if (selectedOpt && selectedOpt.getAttribute('data-custom') === '1') {
      return true;
    }
  }
  const v = val.toLowerCase().trim();
  return ['lain-lain', 'lain lain', 'lainnya', 'ketik sendiri', 'lainnya (ketik sendiri)', 'other'].includes(v);
}

function handleTauDariChange() {
  const selectEl = document.getElementById('tau_dari');
  const customWrap = document.getElementById('tau_dari_custom_wrap');
  const customInput = document.getElementById('tau_dari_custom');
  const toggleBtnText = document.getElementById('toggle-tau-dari-text');
  if (!selectEl || !customWrap) return;

  if (isTauDariCustom(selectEl.value)) {
    customWrap.style.display = 'block';
    if (customInput) {
      customInput.focus();
    }
    if (toggleBtnText) toggleBtnText.textContent = 'Pilih dari Daftar';
  } else {
    customWrap.style.display = 'none';
    if (customInput) {
      customInput.value = '';
    }
    if (toggleBtnText) toggleBtnText.textContent = 'Ketik Sendiri';
  }
}

function toggleTauDariCustomInput() {
  const selectEl = document.getElementById('tau_dari');
  const customWrap = document.getElementById('tau_dari_custom_wrap');
  const customInput = document.getElementById('tau_dari_custom');
  const toggleBtnText = document.getElementById('toggle-tau-dari-text');
  if (!selectEl || !customWrap) return;

  const isCurrentlyCustom = customWrap.style.display !== 'none';
  if (isCurrentlyCustom) {
    customWrap.style.display = 'none';
    if (customInput) customInput.value = '';
    if (isTauDariCustom(selectEl.value)) {
      selectEl.value = '';
    }
    if (toggleBtnText) toggleBtnText.textContent = 'Ketik Sendiri';
  } else {
    for (let i = 0; i < selectEl.options.length; i++) {
      if (selectEl.options[i].getAttribute('data-custom') === '1' || isTauDariCustom(selectEl.options[i].value)) {
        selectEl.selectedIndex = i;
        break;
      }
    }
    customWrap.style.display = 'block';
    if (customInput) {
      customInput.focus();
    }
    if (toggleBtnText) toggleBtnText.textContent = 'Pilih dari Daftar';
  }
}

function getResolvedTauDari() {
  const selectEl = document.getElementById('tau_dari');
  const selectVal = selectEl ? selectEl.value : '';
  if (isTauDariCustom(selectVal)) {
    const customVal = (document.getElementById('tau_dari_custom')?.value || '').trim();
    return customVal || selectVal;
  }
  return selectVal;
}

function selectKesesuaianAdmin(val) {
  const hiddenInput = document.getElementById('kesesuaian_admin');
  if (hiddenInput) hiddenInput.value = val;

  const btnSesuai = document.getElementById('btn-admin-sesuai');
  const btnTidak  = document.getElementById('btn-admin-tidak');

  if (val === 'sudah_sesuai') {
    if (btnSesuai) {
      btnSesuai.style.borderColor = '#00C896';
      btnSesuai.style.background = '#E6FAF5';
      btnSesuai.style.color = '#00A878';
      btnSesuai.style.fontWeight = '700';
    }
    if (btnTidak) {
      btnTidak.style.borderColor = 'var(--border, #cbd5e1)';
      btnTidak.style.background = '#fff';
      btnTidak.style.color = 'var(--muted, #64748b)';
      btnTidak.style.fontWeight = '600';
    }
  } else {
    if (btnSesuai) {
      btnSesuai.style.borderColor = 'var(--border, #cbd5e1)';
      btnSesuai.style.background = '#fff';
      btnSesuai.style.color = 'var(--muted, #64748b)';
      btnSesuai.style.fontWeight = '600';
    }
    if (btnTidak) {
      btnTidak.style.borderColor = '#FF5252';
      btnTidak.style.background = '#FFF0F0';
      btnTidak.style.color = '#FF5252';
      btnTidak.style.fontWeight = '700';
    }
  }
}

function openLightbox(src, name, laptopId, laptopName, laptopCode) {
  document.getElementById('lightbox-img').src = src;
  document.getElementById('lightbox-name').textContent = name;
  document.getElementById('lightbox').dataset.laptopId   = laptopId;
  document.getElementById('lightbox').dataset.laptopName = laptopName;
  document.getElementById('lightbox').dataset.laptopCode = laptopCode || '';
  document.getElementById('lightbox').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeLightbox() {
  document.getElementById('lightbox').classList.remove('open');
  document.getElementById('lightbox-img').src = '';
  document.body.style.overflow = '';
}

function handleLightboxClick(e) {
  // Tutup hanya jika klik di background (bukan inner content)
  if (e.target === document.getElementById('lightbox')) closeLightbox();
}

function pilihDariLightbox() {
  const lb   = document.getElementById('lightbox');
  const id   = lb.dataset.laptopId;
  const name = lb.dataset.laptopName;
  const code = lb.dataset.laptopCode;
  // Temukan card yang sesuai dan pilih
  document.querySelectorAll('.laptop-card').forEach(card => {
    const oc = card.getAttribute('onclick') || '';
    if (oc.includes("'" + id + "'")) {
      selectLaptop(card, id, code, name, card.dataset.priceGroup);
    }
  });
  closeLightbox();
}

// Tutup dengan ESC
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });

function changeDuration(delta) {
  const inp = document.getElementById('duration_input');
  let val = parseInt(inp.value) || 1;
  val = Math.max(1, Math.min(365, val + delta));
  inp.value = val;
  calcDuration();
}

function fetchPriceByDuration() {
  const days = durationDays || parseInt(document.getElementById('duration_input')?.value) || 0;
  // Gunakan selectedLaptopCode jika tersedia & non-empty, fallback ke selectedLaptopId
  const laptopCode = (selectedLaptopCode && selectedLaptopCode !== '') ? selectedLaptopCode
                   : (selectedLaptopId && selectedLaptopId !== '') ? selectedLaptopId
                   : '';
  if (days <= 0 || !laptopCode) return;

  fetch(`<?= site_url('rental-public/getPriceByDuration') ?>?days=${days}&kode_laptop=${encodeURIComponent(laptopCode)}`)
    .then(res => res.json())
    .then(data => {
      if (data.status === 'success') {
        dailyPrice = parseInt(data.price_per_unit) || 0;
      } else {
        dailyPrice = 0;
      }
      updatePriceDisplays();
      updateSummary();
    })
    .catch(() => {
      dailyPrice = 0;
      updatePriceDisplays();
    });
}

function calcDuration() {
  const start = document.getElementById('start_date').value;
  const days  = parseInt(document.getElementById('duration_input').value) || 0;
  if (!start || days <= 0) return;

  // Compute end date
  const startD = new Date(start);
  const endD   = new Date(startD);
  endD.setDate(endD.getDate() + days);
  const endStr = endD.toISOString().slice(0, 10);

  document.getElementById('duration_val').value  = days;
  document.getElementById('end_date').value       = endStr;

  // Show end date label
  const opts = { day:'numeric', month:'long', year:'numeric' };
  document.getElementById('end-date-display').textContent = endD.toLocaleDateString('id-ID', opts);

  durationDays = days;

  // Lookup harga client-side (instan) lalu update display
  if (selectedLaptopPriceGroup !== undefined && durationDays > 0) {
    const p = lookupPrice(selectedLaptopPriceGroup, durationDays);
    if (p > 0) {
      dailyPrice = p;
      updatePriceDisplays();
      updateSummary();
      return;
    }
  }
  // Fallback ke server jika data tidak cukup
  fetchPriceByDuration();
}

const DEPOSIT_KTP_AMOUNT = <?= (int)$deposit_ktp ?>;
const DEPOSIT_STD_AMOUNT = <?= (int)$deposit_standar ?>;
let currentScheme = 'deposit_2dok';
let currentDeposit = DEPOSIT_STD_AMOUNT;
let requiredDocsCount = 2;

function selectJaminanScheme(scheme) {
  currentScheme = scheme;
  const skemaInput = document.getElementById('skema_jaminan');
  if (skemaInput) skemaInput.value = scheme;

  // Reset dokumen jaminan terpilih
  selectedJaminan = [];
  renderJaminanTags();
  renderJaminanUploads();

  // Update visual card aktif
  document.querySelectorAll('.skema-card').forEach(c => c.classList.remove('selected'));
  const activeCard = document.getElementById('skema-card-' + scheme);
  if (activeCard) activeCard.classList.add('selected');

  const cardRek = document.getElementById('card-rekening-deposit');
  const jaminanGroup = document.getElementById('jaminan-tambahan-group');
  const ktpOnlyNotice = document.getElementById('ktp-only-notice');
  const ktpUploadOpsi2 = document.getElementById('ktp-upload-container-opsi2');
  const depositNoticeText = document.getElementById('deposit-notice-text');
  const labelJaminanCount = document.getElementById('label-jaminan-count');

  if (scheme === 'deposit_2dok') {
    currentDeposit = DEPOSIT_STD_AMOUNT;
    requiredDocsCount = 2;
    if (jaminanGroup) jaminanGroup.style.display = 'block';
    if (ktpOnlyNotice) ktpOnlyNotice.style.display = 'none';
    if (ktpUploadOpsi2) ktpUploadOpsi2.style.display = 'none';
    if (cardRek) cardRek.style.display = 'block';
    if (depositNoticeText) depositNoticeText.textContent = `Deposit Rp ${DEPOSIT_STD_AMOUNT.toLocaleString('id-ID')} akan dikembalikan ke rekening ini setelah laptop kembali dalam kondisi baik.`;
    if (labelJaminanCount) labelJaminanCount.textContent = 'wajib pilih 2 dokumen (wajib ditahan)';
  } else if (scheme === 'ktp_deposit25') {
    currentDeposit = DEPOSIT_KTP_AMOUNT;
    requiredDocsCount = 0;
    if (jaminanGroup) jaminanGroup.style.display = 'none';
    if (ktpOnlyNotice) ktpOnlyNotice.style.display = 'block';
    if (ktpUploadOpsi2) ktpUploadOpsi2.style.display = 'block';
    if (cardRek) cardRek.style.display = 'block';
    if (depositNoticeText) depositNoticeText.textContent = `Deposit Rp ${DEPOSIT_KTP_AMOUNT.toLocaleString('id-ID')} akan dikembalikan ke rekening ini setelah laptop kembali dalam kondisi baik.`;
  } else if (scheme === 'tanpa_deposit4') {
    currentDeposit = 0;
    requiredDocsCount = 4;
    if (jaminanGroup) jaminanGroup.style.display = 'block';
    if (ktpOnlyNotice) ktpOnlyNotice.style.display = 'none';
    if (ktpUploadOpsi2) ktpUploadOpsi2.style.display = 'none';
    if (cardRek) cardRek.style.display = 'none';
    if (labelJaminanCount) labelJaminanCount.textContent = 'wajib pilih 4 dokumen asli (wajib ditahan)';
  }

  const depInput = document.getElementById('deposit_uang');
  if (depInput) depInput.value = currentDeposit;

  // Uncheck all in dropdown
  document.querySelectorAll('.jaminan-option').forEach(opt => opt.classList.remove('checked'));

  updatePriceDisplays();
}

function setElSafe(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}

function updatePriceDisplays() {
  const subtotal  = dailyPrice * durationDays;
  const accTotal  = getAccessoriesTotal();
  const adminFee  = <?= (int)$admin_fee ?>;
  const deposit   = currentDeposit;
  const total     = subtotal + shippingCost + accTotal + adminFee + deposit;
  const totalEl = document.getElementById('total_price');
  if (totalEl) totalEl.value = total;
  const rentalEl = document.getElementById('rental_price');
  if (rentalEl) rentalEl.value = subtotal;

  const pc = document.getElementById('price-display');
  if (pc) pc.style.display = 'block';
  setElSafe('price-subtotal',  formatRp(subtotal));
  setElSafe('price-per-day',   dailyPrice > 0 ? (formatRp(dailyPrice) + '/hari') : '—');
  setElSafe('price-days',      durationDays + ' hari');
  setElSafe('price-days-label', durationDays + ' hari');
  setElSafe('price-total',     formatRp(total));

  const depDisplay = document.getElementById('price-deposit-display');
  if (depDisplay) {
    depDisplay.textContent = deposit === 0 ? 'Rp 0 (Tanpa Deposit)' : formatRp(deposit);
  }

  if (shippingCost > 0) {
    document.getElementById('shipping-row').style.display = 'flex';
    document.getElementById('price-shipping').textContent = formatRp(shippingCost);
  } else {
    document.getElementById('shipping-row').style.display = 'none';
  }

  const accRow = document.getElementById('accessories-row');
  if (accRow) {
    accRow.style.display = accTotal > 0 ? 'flex' : 'none';
    if (accTotal > 0) document.getElementById('price-accessories').textContent = formatRp(accTotal);
  }

  // === Update sidebar price summary ===
  const sbSubtotal = document.getElementById('sb-subtotal');
  if (sbSubtotal) sbSubtotal.textContent = formatRp(subtotal);
  const sbTotal = document.getElementById('sb-total');
  if (sbTotal) sbTotal.textContent = formatRp(total);
  const sbDepVal = document.getElementById('sb-deposit-val');
  if (sbDepVal) sbDepVal.textContent = deposit === 0 ? 'Rp 0 (Tanpa Deposit)' : formatRp(deposit);
  // Update tarif/hari di sidebar
  const sbPpd = document.getElementById('sb-price-per-day');
  if (sbPpd) sbPpd.textContent = dailyPrice > 0 ? (formatRp(dailyPrice) + '/hari') : '—';
  // Tampilkan baris tarif/hari jika laptop sudah dipilih
  const sbLaptopLine = document.getElementById('summary-laptop-line');
  if (sbLaptopLine && selectedLaptopId) sbLaptopLine.style.display = 'flex';
  const sbShipRow = document.getElementById('sb-shipping-row');
  const sbShip = document.getElementById('sb-price-shipping');
  if (shippingCost > 0) {
    if (sbShipRow) sbShipRow.style.display = 'flex';
    if (sbShip) sbShip.textContent = formatRp(shippingCost);
  } else {
    if (sbShipRow) sbShipRow.style.display = 'none';
  }
  const sbAccRow = document.getElementById('sb-acc-row');
  if (sbAccRow) {
    sbAccRow.style.display = accTotal > 0 ? 'flex' : 'none';
    if (accTotal > 0) {
      const sbAcc = document.getElementById('sb-price-acc');
      if (sbAcc) sbAcc.textContent = formatRp(accTotal);
    }
  }

  updateSummary();
}

// === PENGIRIMAN DINAMIS DARI KANTOR ISKOM MAKASAR ===
let currentShippingMode = 'antar';
let currentCostAntar    = <?= (int)$defaultAntar ?>;
let currentCostJemput   = <?= (int)$defaultJemput ?>;
let currentTierName     = '<?= esc($defaultTierName) ?>';
let currentDistKm       = null;

function selectShippingMode(mode) {
  currentShippingMode = mode;
  document.querySelectorAll('#shipping-radio-group .radio-item').forEach(r => r.classList.remove('selected'));
  const card = document.getElementById('shipping-opt-' + mode);
  if (card) card.classList.add('selected');

  let cost = 0;
  let type = 'Antar Saja';
  if (mode === 'toko') {
    cost = 0;
    type = 'Ambil Sendiri di Toko';
  } else if (mode === 'antar') {
    cost = currentCostAntar;
    type = currentTierName + ' (Antar Saja)';
  } else if (mode === 'jemput') {
    cost = currentCostJemput;
    type = currentTierName + ' (Antar & Jemput)';
  }

  shippingCost = cost;
  document.getElementById('shipping_cost').value = cost;
  document.getElementById('shipping_type').value = type;
  if (currentDistKm !== null) {
    document.getElementById('shipping_distance_km').value = currentDistKm;
  }
  updatePriceDisplays();
}

function selectShipping(el, cost, type) {
  document.querySelectorAll('#shipping-radio-group .radio-item').forEach(r => r.classList.remove('selected'));
  el.classList.add('selected');
  shippingCost = cost;
  document.getElementById('shipping_cost').value = cost;
  document.getElementById('shipping_type').value = type;
  updatePriceDisplays();
}

function detectUserGps(e) {
  if (e) e.preventDefault();
  if (!navigator.geolocation) {
    alert('Browser Anda tidak mendukung deteksi lokasi GPS.');
    return;
  }
  const badge = document.getElementById('shipping-dist-badge');
  const btn   = document.getElementById('btn-detect-gps');
  if (btn) btn.innerHTML = '<span>⏳ Mendeteksi...</span>';
  if (badge) badge.innerHTML = '<span style="color:var(--primary);font-weight:600;">⏳ Mendeteksi lokasi GPS perangkat Anda...</span>';

  navigator.geolocation.getCurrentPosition(function(pos) {
    if (btn) btn.innerHTML = '<span>🎯 Lokasi Terdeteksi</span>';
    fetchDynamicShipping(pos.coords.latitude, pos.coords.longitude, '');
  }, function(err) {
    if (btn) btn.innerHTML = '<span>🎯 Deteksi Lokasi GPS</span>';
    if (badge) badge.innerHTML = '<span style="color:#dc3545;">⚠️ Izin GPS ditolak atau gagal. Jarak otomatis dihitung dari alamat domisili.</span>';
  }, { timeout: 10000, enableHighAccuracy: true });
}

function getDomisiliAddressString() {
  const isSame = document.getElementById('same_address')?.checked;
  const prefix = isSame ? 'ktp_' : 'dom_';

  const detail = (document.getElementById(prefix + 'address_detail')?.value || '').trim();
  const villageEl = document.getElementById(prefix + 'village');
  const districtEl = document.getElementById(prefix + 'district');
  const regencyEl = document.getElementById(prefix + 'regency');
  const provinceEl = document.getElementById(prefix + 'province');

  const village  = (villageEl && villageEl.selectedIndex > 0) ? villageEl.options[villageEl.selectedIndex].text : (document.getElementById(prefix + 'village_name')?.value || '');
  const district = (districtEl && districtEl.selectedIndex > 0) ? districtEl.options[districtEl.selectedIndex].text : (document.getElementById(prefix + 'district_name')?.value || '');
  const regency  = (regencyEl && regencyEl.selectedIndex > 0) ? regencyEl.options[regencyEl.selectedIndex].text : (document.getElementById(prefix + 'regency_name')?.value || '');
  const province = (provinceEl && provinceEl.selectedIndex > 0) ? provinceEl.options[provinceEl.selectedIndex].text : (document.getElementById(prefix + 'province_name')?.value || '');

  const parts = [detail, village, district, regency, province].filter(p => p && !p.startsWith('Pilih ') && !p.startsWith('Memuat'));
  return parts.join(', ');
}

let shippingCalcTimeout = null;
function triggerAddressRecalc() {
  clearTimeout(shippingCalcTimeout);
  shippingCalcTimeout = setTimeout(() => {
    const fullAddr = getDomisiliAddressString();
    if (fullAddr.length >= 3) {
      fetchDynamicShipping(null, null, fullAddr);
    }
  }, 400);
}

function fetchDynamicShipping(lat, lng, address) {
  const badge = document.getElementById('shipping-dist-badge');
  if (badge && !currentDistKm) {
    badge.innerHTML = '<span style="color:var(--primary);font-weight:600;">⏳ Menghitung jarak dari Kantor Iskom Makasar...</span>';
  }

  const params = new URLSearchParams();
  if (lat && lng) {
    params.append('lat', lat);
    params.append('lng', lng);
  } else if (address) {
    params.append('address', address);
  } else {
    return;
  }

  fetch('<?= site_url('rental-public/calculate-shipping') ?>?' + params.toString())
  .then(res => res.json())
  .then(data => {
    if (data.status) {
      currentCostAntar = parseInt(data.cost_antar) || 25000;
      currentCostJemput = parseInt(data.cost_jemput) || 55000;
      currentTierName = data.tier_name || '1 - 20 km';
      currentDistKm = data.distance_km;
      // Jarak yang DILIHAT pelanggan = bilangan bulat hasil pembulatan KE BAWAH dari server
      // (jarak_tampil/jarak_tampil_teks) — sama dengan angka yang dipakai memilih tier.
      // distance_km tetap 1 desimal dan hanya dipakai internal (mis. shipping_distance_km).
      const jarakTampilTeks = data.jarak_tampil_teks || (Math.floor(data.distance_km) + ' km');

      const elAntar = document.getElementById('price-antar-val');
      const elJemput = document.getElementById('price-jemput-val');
      const elTierAntar = document.getElementById('tier-antar-val');
      const elTierJemput = document.getElementById('tier-jemput-val');
      const btnNextStep2 = document.getElementById('btn-next-step2');
      const radioGroup = document.getElementById('shipping-radio-group');
      
      // Ambang jarak TIDAK ditulis di sini: ikuti tabel Biaya Kirim lewat is_out_of_range
      // + min_sewa_hari + maks_km dari server (calculate-shipping).
      if (data.is_out_of_range) {
        if (badge) {
          badge.innerHTML = `<span style="color:#dc3545;font-weight:700;">❌ Jarak rute jalan ~${jarakTampilTeks}, di luar jangkauan pengantaran kami${data.maks_km ? ' (maksimal ' + data.maks_km + ' km)' : ''}.</span>`;
        }
        if (btnNextStep2) {
          btnNextStep2.disabled = true;
          btnNextStep2.style.opacity = '0.5';
          btnNextStep2.style.cursor = 'not-allowed';
        }
        if (radioGroup) {
          radioGroup.style.opacity = '0.5';
          radioGroup.style.pointerEvents = 'none';
        }
      } else {
        const sewaHari = parseInt(data.min_sewa_hari) || 0;
        let catatanMinSewa = '';
        if (sewaHari > 0) {
          const teksSewa = sewaHari >= 30 ? '1 bulan' : (sewaHari >= 14 ? '2 minggu' : sewaHari + ' hari');
          catatanMinSewa = ` <span style="color:#dc3545;font-weight:600;">minimal masa sewa ${teksSewa}</span>`;
        }
        if (badge) {
          badge.innerHTML = `<span style="color:#28a745;font-weight:700;">📍 Jarak rute jalan: ~${jarakTampilTeks}</span> <span style="font-size:11px;color:var(--muted);">(${data.tier_name}) dari Kantor Iskom Kp. Makasar${catatanMinSewa}</span>`;
        }
        if (btnNextStep2) {
          btnNextStep2.disabled = false;
          btnNextStep2.style.opacity = '1';
          btnNextStep2.style.cursor = 'pointer';
        }
        if (radioGroup) {
          radioGroup.style.opacity = '1';
          radioGroup.style.pointerEvents = 'auto';
        }
        
        if (elAntar) elAntar.textContent = 'Rp ' + Number(currentCostAntar).toLocaleString('id-ID');
        if (elJemput) elJemput.textContent = 'Rp ' + Number(currentCostJemput).toLocaleString('id-ID');
        if (elTierAntar) elTierAntar.textContent = '(' + currentTierName + ')';
        if (elTierJemput) elTierJemput.textContent = '(' + currentTierName + ')';

        if (currentShippingMode === 'antar' || currentShippingMode === 'jemput') {
          selectShippingMode(currentShippingMode);
        }
      }
    } else {
      if (badge && !currentDistKm) {
        badge.innerHTML = '<span style="color:var(--muted);">💡 Tarif pengiriman dihitung otomatis berdasarkan alamat domisili.</span>';
      }
      const btnNextStep2 = document.getElementById('btn-next-step2');
      const radioGroup = document.getElementById('shipping-radio-group');
      if (btnNextStep2) {
        btnNextStep2.disabled = false;
        btnNextStep2.style.opacity = '1';
        btnNextStep2.style.cursor = 'pointer';
      }
      if (radioGroup) {
        radioGroup.style.opacity = '1';
        radioGroup.style.pointerEvents = 'auto';
      }
    }
  })
  .catch(err => {
    console.error('Shipping calculation error:', err);
    if (badge && !currentDistKm) {
      badge.innerHTML = '<span style="color:var(--muted);">💡 Tarif pengiriman dihitung otomatis berdasarkan alamat domisili.</span>';
    }
    const btnNextStep2 = document.getElementById('btn-next-step2');
    const radioGroup = document.getElementById('shipping-radio-group');
    if (btnNextStep2) {
      btnNextStep2.disabled = false;
      btnNextStep2.style.opacity = '1';
      btnNextStep2.style.cursor = 'pointer';
    }
    if (radioGroup) {
      radioGroup.style.opacity = '1';
      radioGroup.style.pointerEvents = 'auto';
    }
  });
}

function selectRentalType(el, type) {
  document.querySelectorAll('#section-4 ~ * .radio-item, #section-3 .radio-item').forEach(r => {
    if (r.closest('.card') === el.closest('.card')) r.classList.remove('selected');
  });
  el.classList.add('selected');
  document.getElementById('rental_type').value = type;

  // Rebuild jaminan dropdown options based on type
  rebuildJaminanOptions(type);
}

// === JAMINAN MULTIPLE SELECT ===
let selectedJaminan = []; // array of strings

const allJaminanPribadi    = <?= json_encode($jaminan_pribadi) ?>;
const allJaminanPerusahaan = <?= json_encode($jaminan_perusahaan) ?>;

function rebuildJaminanOptions(type) {
  const dropdown = document.getElementById('jaminan-dropdown');
  const allList = type === 'pribadi' ? allJaminanPribadi : [...allJaminanPribadi, ...allJaminanPerusahaan];
  // Filter out deposit items - already hardcoded as mandatory
  const list = allList.filter(j => !j.category_name.toLowerCase().includes('deposit'));
  dropdown.innerHTML = '';
  list.forEach(j => {
    const catname = j.category_name;
    const isChecked = selectedJaminan.includes(catname);
    const div = document.createElement('div');
    div.className = 'jaminan-option' + (isChecked ? ' checked' : '');
    div.dataset.value = catname;
    div.style.cssText = 'padding:12px 15px;cursor:pointer;display:flex;align-items:center;gap:10px;font-size:14px;border-bottom:1px solid var(--border);';
    div.innerHTML = `<div class="jaminan-check" style="width:18px;height:18px;border:2px solid var(--border);border-radius:5px;flex-shrink:0;display:flex;align-items:center;justify-content:center;"></div><span>${catname}</span>`;
    div.addEventListener('click', () => toggleJaminanItem(div, catname));
    dropdown.appendChild(div);
  });
  if (!list.length) dropdown.innerHTML = '<div style="padding:12px 15px;color:var(--muted);font-size:13px;">Tidak ada data jaminan</div>';
}

function toggleJaminanDropdown() {
  const dd = document.getElementById('jaminan-dropdown');
  dd.style.display = dd.style.display === 'none' ? 'block' : 'none';
}

// Close dropdown if click outside
document.addEventListener('click', function(e) {
  const card = document.getElementById('card-jaminan');
  if (card && !card.contains(e.target)) {
    const dd = document.getElementById('jaminan-dropdown');
    if (dd) dd.style.display = 'none';
  }
});

function toggleJaminanItem(el, value) {
  const idx = selectedJaminan.indexOf(value);
  if (idx === -1) {
    if (selectedJaminan.length >= requiredDocsCount) {
      alert('Maksimal pilih ' + requiredDocsCount + ' dokumen jaminan untuk opsi yang Anda pilih.');
      return;
    }
    selectedJaminan.push(value);
    el.classList.add('checked');
    
    // Auto close dropdown when required count reached
    if (selectedJaminan.length === requiredDocsCount) {
      const dd = document.getElementById('jaminan-dropdown');
      if (dd) dd.style.display = 'none';
    }
  } else {
    selectedJaminan.splice(idx, 1);
    el.classList.remove('checked');
  }
  renderJaminanTags();
  checkKtpVisibility();
}

function removeJaminanTag(value) {
  selectedJaminan = selectedJaminan.filter(v => v !== value);
  // uncheck in dropdown
  document.querySelectorAll('.jaminan-option').forEach(opt => {
    if (opt.dataset.value === value) opt.classList.remove('checked');
  });
  renderJaminanTags();
  checkKtpVisibility();
}

function renderJaminanTags() {
  const container = document.getElementById('jaminan-tags');
  const placeholder = document.getElementById('jaminan-placeholder');
  // Clear existing tags
  container.querySelectorAll('.jaminan-tag').forEach(t => t.remove());

  if (selectedJaminan.length === 0) {
    placeholder.style.display = 'inline';
  } else {
    placeholder.style.display = 'none';
    selectedJaminan.forEach(val => {
      const tag = document.createElement('span');
      tag.className = 'jaminan-tag';
      tag.innerHTML = `${val} <button type="button" onclick="event.stopPropagation();removeJaminanTag('${val.replace(/'/g,"\\'")}')">✕</button>`;
      container.appendChild(tag);
    });
  }

  // Update hidden fields
  document.getElementById('jaminan_types_json').value = JSON.stringify(selectedJaminan);
  document.getElementById('jaminan_type').value = selectedJaminan.join(', ');
}

function checkKtpVisibility() {
  renderJaminanUploads();
}

function renderJaminanUploads() {
  const container = document.getElementById('jaminan-uploads-container');
  if (!container) return;
  container.innerHTML = '';

  selectedJaminan.forEach((val, idx) => {
    const slug = val.toLowerCase().replace(/[^a-z0-9]/g, '_');
    const isDeposit = val.toUpperCase().includes('DEPOSIT');
    if (isDeposit) return; // deposit tidak perlu upload

    const isKtp = val.toUpperCase().includes('KTP');
    const inputId = 'jaminan_upload_' + slug;
    const div = document.createElement('div');
    div.className = 'form-group';
    div.style.marginBottom = '12px';

    if (isKtp) {
      div.innerHTML = `
        <label style="font-size:13px;font-weight:600;color:var(--text);">
          Upload <span style="color:var(--primary);">${val}</span>
          <span style="color:#FF6B35;">*</span>
        </label>
        <div style="border:2px dashed var(--primary);border-radius:12px;padding:14px;text-align:center;background:var(--primary-light);position:relative;cursor:pointer;">
          <input type="file" id="${inputId}" name="jaminan_doc_${slug}" accept="image/*,.pdf"
            style="position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;z-index:2;"
            onchange="handleKtpUpload(this, '${inputId}_preview')">
          <div id="${inputId}_preview">
            <div style="font-size:24px;margin-bottom:4px;">🪪</div>
            <div style="font-size:12px;font-weight:600;color:var(--primary);">Tap untuk upload ${val}</div>
            <div style="font-size:11px;color:var(--muted);margin-top:2px;">Format JPG, PNG, atau PDF • NIK &amp; Nama otomatis terisi</div>
          </div>
        </div>
      `;
    } else {
      div.innerHTML = `
        <label style="font-size:13px;font-weight:600;color:var(--text);">
          Upload <span style="color:var(--primary);">${val}</span>
          <span style="color:#FF6B35;">*</span>
        </label>
        <div style="border:2px dashed var(--primary);border-radius:12px;padding:14px;text-align:center;background:var(--primary-light);position:relative;cursor:pointer;">
          <input type="file" id="${inputId}" name="jaminan_doc_${slug}" accept="image/*,.pdf"
            style="position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;z-index:2;"
            onchange="previewJaminanDoc(this, '${inputId}_preview')">
          <div id="${inputId}_preview">
            <div style="font-size:22px;margin-bottom:4px;">📄</div>
            <div style="font-size:12px;font-weight:600;color:var(--primary);">Tap untuk upload ${val}</div>
            <div style="font-size:11px;color:var(--muted);margin-top:2px;">JPG, PNG, atau PDF • Maks 5MB</div>
          </div>
        </div>
      `;
    }
    container.appendChild(div);
  });
}

function previewJaminanDoc(input, previewId) {
  const area = document.getElementById(previewId);
  if (!area || !input.files || !input.files[0]) return;
  const file = input.files[0];
  if (file.type.startsWith('image/')) {
    const reader = new FileReader();
    reader.onload = e => {
      area.innerHTML = `<img src="${e.target.result}" style="width:100%;max-height:140px;object-fit:cover;border-radius:8px;" alt="preview"><div style="font-size:11px;color:var(--primary);font-weight:600;margin-top:6px;">✓ ${file.name}</div>`;
    };
    reader.readAsDataURL(file);
  } else {
    area.innerHTML = `<div style="font-size:22px;">📄</div><div style="font-size:12px;font-weight:600;color:var(--primary);">✓ ${file.name}</div>`;
  }
}

function handleKtpUpload(input, previewId) {
  if (!input.files || !input.files[0]) return;
  const file = input.files[0];

  // 1. Preview
  const previewArea = document.getElementById(previewId);
  if (previewArea) {
    if (file.type.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = e => {
        previewArea.innerHTML = `<img src="${e.target.result}" style="width:100%;max-height:160px;object-fit:cover;border-radius:8px;" alt="Preview KTP"><div style="font-size:11px;color:var(--primary);font-weight:600;margin-top:6px;">✓ ${file.name}</div>`;
      };
      reader.readAsDataURL(file);
    } else {
      previewArea.innerHTML = `<div style="font-size:26px;">📄</div><div style="font-size:12px;font-weight:600;color:var(--primary);">✓ ${file.name}</div>`;
    }
  }

  // Jika bukan gambar (misal PDF), lewati OCR
  if (!file.type.startsWith('image/')) return;

  // 2. Jalankan pemindaian OCR secara senyap di latar belakang
  processKtpOcr(file);
}

function preprocessKtpImage(file) {
  return new Promise((resolve) => {
    const img = new Image();
    const url = URL.createObjectURL(file);
    img.onload = () => {
      URL.revokeObjectURL(url);
      try {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');

        const maxDim = 1400;
        let w = img.width;
        let h = img.height;
        if (w > maxDim || h > maxDim) {
          if (w > h) {
            h = Math.round((h * maxDim) / w);
            w = maxDim;
          } else {
            w = Math.round((w * maxDim) / h);
            h = maxDim;
          }
        }

        canvas.width = w;
        canvas.height = h;
        ctx.drawImage(img, 0, 0, w, h);

        const imgData = ctx.getImageData(0, 0, w, h);
        const d = imgData.data;
        const contrast = 1.25;
        for (let i = 0; i < d.length; i += 4) {
          const gray = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
          let val = ((gray - 128) * contrast) + 128;
          val = Math.max(0, Math.min(255, val));
          d[i] = val;
          d[i + 1] = val;
          d[i + 2] = val;
        }
        ctx.putImageData(imgData, 0, 0);
        resolve(canvas.toDataURL('image/jpeg', 0.88));
      } catch (e) {
        console.warn('Canvas preprocessing error:', e);
        resolve(file);
      }
    };
    img.onerror = () => resolve(file);
    img.src = url;
  });
}

async function processKtpOcr(file) {
  if (typeof Tesseract === 'undefined') return;

  try {
    const processedImg = await preprocessKtpImage(file);
    const result = await Tesseract.recognize(processedImg, 'eng');
    const fullText = result && result.data ? result.data.text : '';
    const extracted = extractKtpInfoFromText(fullText);

    if (extracted.nik) {
      const nikInput = document.getElementById('nik_pribadi');
      if (nikInput) {
        nikInput.value = extracted.nik;
        highlightOcrField('nik_pribadi');
        checkNikAvailability(extracted.nik);
      }
    }

    if (extracted.nama) {
      const nameInput = document.getElementById('renter_name');
      if (nameInput) {
        nameInput.value = extracted.nama;
        highlightOcrField('renter_name');
        if (typeof updateSummary === 'function') updateSummary();
      }
    }
  } catch (err) {
    console.warn('Silent OCR error:', err);
  }
}

function extractKtpInfoFromText(text) {
  let nik = '';
  let nama = '';

  if (!text) return { nik, nama };

  const lines = text.split('\n').map(l => l.trim()).filter(Boolean);

  // 1. EXTRACTION OF NIK
  for (let i = 0; i < lines.length; i++) {
    const line = lines[i];
    if (/N[\s:!\.I|1]*[I1l\|][\s:!\.I|1]*K/i.test(line) || /NIK/i.test(line)) {
      let cleaned = line.replace(/N[\s:!\.I|1]*[I1l\|][\s:!\.I|1]*K/i, '')
                        .replace(/[oO]/g, '0')
                        .replace(/[lI|!]/g, '1')
                        .replace(/[bB]/g, '8')
                        .replace(/[sS]/g, '5')
                        .replace(/[zZ]/g, '2')
                        .replace(/[^0-9]/g, '');
      if (cleaned.length >= 16) {
        nik = cleaned.substring(0, 16);
        break;
      }
      if (i + 1 < lines.length) {
        let nextClean = lines[i + 1].replace(/[oO]/g, '0')
                                   .replace(/[lI|!]/g, '1')
                                   .replace(/[bB]/g, '8')
                                   .replace(/[sS]/g, '5')
                                   .replace(/[zZ]/g, '2')
                                   .replace(/[^0-9]/g, '');
        if (nextClean.length >= 16) {
          nik = nextClean.substring(0, 16);
          break;
        }
      }
    }
  }

  // Fallback NIK: Any 16 digit sequence matching Indonesian province code (11-92)
  if (!nik) {
    const rawClean = text.replace(/[oO]/g, '0')
                         .replace(/[lI|!]/g, '1')
                         .replace(/[bB]/g, '8')
                         .replace(/[sS]/g, '5')
                         .replace(/[zZ]/g, '2');
    const matches = rawClean.match(/\b([1-9][1-9]\d{14})\b/g);
    if (matches && matches.length > 0) {
      nik = matches[0];
    } else {
      const any16 = rawClean.match(/\d{16}/);
      if (any16) nik = any16[0];
    }
  }

  // 2. EXTRACTION OF NAMA
  for (let i = 0; i < lines.length; i++) {
    const line = lines[i];
    const match = line.match(/(?:NAMA|NARNA|NAM A)[\s:;.-]*(.+)/i);
    if (match && match[1]) {
      let candidate = match[1].trim();
      if (!candidate || candidate.replace(/[^a-zA-Z]/g, '').length < 3) {
        if (i + 1 < lines.length && !/(?:TEMPAT|TGL|LAHIR|ALAMAT|AGAMA|JENIS|STATUS|GOL)/i.test(lines[i + 1])) {
          candidate = lines[i + 1].trim();
        }
      }
      candidate = candidate.replace(/^[:;\s\-\.]+/, '');
      candidate = candidate.split(/(?:TEMPAT|TGL|LAHIR|ALAMAT|JENIS|STATUS|AGAMA|GOL|RT|RW)/i)[0];
      candidate = candidate.replace(/[,\.\s]+(S\.?[A-Z]{1,4}|M\.?[A-Z]{1,4}|Drs\.?|Ir\.?|SE|MM|SH|SKOM|SPD)$/i, '').trim();
      candidate = candidate.replace(/[^a-zA-Z\s\.\,\']/g, '').trim();
      if (candidate.length >= 3) {
        nama = candidate.toUpperCase();
        break;
      }
    }
  }

  // Fallback Nama: If not found by keyword, check lines between NIK and TEMPAT/TGL LAHIR
  if (!nama && nik) {
    let nikIdx = -1;
    let tempatIdx = -1;
    for (let i = 0; i < lines.length; i++) {
      if (lines[i].includes(nik) || /NIK/i.test(lines[i])) nikIdx = i;
      if (/(?:TEMPAT|LAHIR)/i.test(lines[i])) { tempatIdx = i; break; }
    }
    if (nikIdx !== -1 && tempatIdx > nikIdx) {
      for (let j = nikIdx + 1; j < tempatIdx; j++) {
        let lineClean = lines[j].replace(/[^a-zA-Z\s]/g, '').trim();
        if (lineClean.length >= 3 && !/PROVINSI|KABUPATEN|KOTA|REPUBLIK|INDONESIA/i.test(lineClean)) {
          nama = lineClean.toUpperCase();
          break;
        }
      }
    }
  }

  return { nik, nama };
}

function highlightOcrField(fieldId) {
  const el = document.getElementById(fieldId);
  if (!el) return;
  el.classList.remove('ocr-highlight');
  void el.offsetWidth;
  el.classList.add('ocr-highlight');
  setTimeout(() => {
    el.classList.remove('ocr-highlight');
  }, 4000);
}

function previewKtp(input) {
  handleKtpUpload(input, 'ktp-preview-area');
}

// =========== ACCESSORIES ===========
let selectedAccessories = [];

function toggleAccContainer() {
  const container = document.getElementById('acc-items-container');
  const icon = document.getElementById('acc-toggle-icon');
  const text = document.getElementById('acc-toggle-text');
  if (!container) return;

  const isHidden = container.style.display === 'none' || container.style.display === '';
  if (isHidden) {
    container.style.display = 'flex';
    if (icon) icon.style.transform = 'rotate(180deg)';
    if (text) text.textContent = 'Sembunyikan';
  } else {
    container.style.display = 'none';
    if (icon) icon.style.transform = 'rotate(0deg)';
    if (text) text.textContent = 'Lihat (<?= count($accessories) ?>)';
  }
}

function toggleAccessory(el) {
  const id    = el.dataset.id;
  const nama  = el.dataset.nama;
  const harga = parseInt(el.dataset.harga) || 0;
  const idx   = selectedAccessories.findIndex(a => a.id === id);
  if (idx === -1) {
    selectedAccessories.push({ id, nama, harga });
    el.classList.add('selected');
  } else {
    selectedAccessories.splice(idx, 1);
    el.classList.remove('selected');
  }
  const accEl = document.getElementById('accessories_json');
  if (accEl) accEl.value = JSON.stringify(selectedAccessories);

  const badge = document.getElementById('acc-selected-badge');
  if (badge) {
    if (selectedAccessories.length > 0) {
      badge.textContent = selectedAccessories.length + ' Dipilih';
      badge.style.display = 'inline-block';
    } else {
      badge.style.display = 'none';
    }
  }

  calcDuration();
}

function getAccessoriesTotal() {
  return selectedAccessories.reduce((sum, a) => sum + a.harga, 0);
}

// =========== WILAYAH ===========
// Dual-API fallback: emsifa.com (primary) → ibnux.github.io (secondary)

// --- API Sources ---
const WILAYAH_APIS = {
  emsifa: {
    provinces:  () => 'https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json',
    regencies:  (id) => `https://www.emsifa.com/api-wilayah-indonesia/api/regencies/${id}.json`,
    districts:  (id) => `https://www.emsifa.com/api-wilayah-indonesia/api/districts/${id}.json`,
    villages:   (id) => `https://www.emsifa.com/api-wilayah-indonesia/api/villages/${id}.json`,
    normalize:  (item) => ({ id: item.id, name: item.name }),
  },
  ibnux: {
    provinces:  () => 'https://ibnux.github.io/data-indonesia/provinsi.json',
    regencies:  (id) => `https://ibnux.github.io/data-indonesia/kabupaten/${id}.json`,
    districts:  (id) => `https://ibnux.github.io/data-indonesia/kecamatan/${id}.json`,
    villages:   (id) => `https://ibnux.github.io/data-indonesia/kelurahan/${id}.json`,
    normalize:  (item) => ({ id: item.id, name: item.nama }),
  },
};

// Fetch dengan fallback ke API ke-2 jika API ke-1 gagal
function fetchWilayah(type, param) {
  const primary   = WILAYAH_APIS.emsifa;
  const secondary = WILAYAH_APIS.ibnux;
  const url1 = primary[type](param);
  const url2 = secondary[type](param);

  const tryFetch = (url, normalize) =>
    fetch(url, { signal: AbortSignal.timeout(8000) })
      .then(res => { if (!res.ok) throw new Error('bad status'); return res.json(); })
      .then(data => data.map(normalize));

  return tryFetch(url1, primary.normalize)
    .catch(() => tryFetch(url2, secondary.normalize));
}

function initWilayah(provinceId, regencyId, districtId, villageId) {
  const provinceEl  = document.getElementById(provinceId);
  const regencyEl   = document.getElementById(regencyId);
  const districtEl  = document.getElementById(districtId);
  const villageEl   = document.getElementById(villageId);

  const nameId = (id) => id + '_name';

  function setText(el, nId) {
    const nameInput = document.getElementById(nId);
    if (nameInput && el.selectedIndex >= 0) {
      nameInput.value = el.options[el.selectedIndex].text;
    }
  }

  function setErrorWithRetry(el, retryFn) {
    el.innerHTML = '<option value="">⚠️ Gagal memuat — coba lagi</option>';
    el.disabled  = false;
    el.addEventListener('focus', function handler() {
      el.removeEventListener('focus', handler);
      el.innerHTML = '<option value="">Memuat...</option>';
      el.disabled  = true;
      retryFn();
    }, { once: true });
  }

  // Load Provinsi (primary → fallback secondary)
  function loadProvinces() {
    provinceEl.innerHTML = '<option value="">Memuat provinsi...</option>';
    provinceEl.disabled  = true;
    fetchWilayah('provinces', null)
      .then(data => {
        provinceEl.innerHTML = '<option value="">Pilih Provinsi</option>';
        data.forEach(item => {
          provinceEl.innerHTML += `<option value="${item.id}">${item.name}</option>`;
        });
        provinceEl.disabled = false;
      })
      .catch(() => setErrorWithRetry(provinceEl, loadProvinces));
  }
  loadProvinces();

  provinceEl.addEventListener('change', function() {
    setText(this, nameId(provinceId));
    regencyEl.innerHTML  = '<option value="">Memuat...</option>';
    districtEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
    villageEl.innerHTML  = '<option value="">Pilih Desa</option>';
    regencyEl.disabled   = true;
    districtEl.disabled  = true;
    villageEl.disabled   = true;
    const provId = this.value;

    fetchWilayah('regencies', provId)
      .then(data => {
        regencyEl.innerHTML = '<option value="">Pilih Kabupaten</option>';
        data.forEach(item => { regencyEl.innerHTML += `<option value="${item.id}">${item.name}</option>`; });
        regencyEl.disabled = false;
        triggerAddressRecalc();
      })
      .catch(() => setErrorWithRetry(regencyEl, () => provinceEl.dispatchEvent(new Event('change'))));
  });

  regencyEl.addEventListener('change', function() {
    setText(this, nameId(regencyId));
    districtEl.innerHTML = '<option value="">Memuat...</option>';
    villageEl.innerHTML  = '<option value="">Pilih Desa</option>';
    districtEl.disabled  = true;
    villageEl.disabled   = true;
    triggerAddressRecalc();
    const regId = this.value;

    fetchWilayah('districts', regId)
      .then(data => {
        districtEl.innerHTML = '<option value="">Pilih Kecamatan</option>';
        data.forEach(item => { districtEl.innerHTML += `<option value="${item.id}">${item.name}</option>`; });
        districtEl.disabled = false;
        triggerAddressRecalc();
      })
      .catch(() => setErrorWithRetry(districtEl, () => regencyEl.dispatchEvent(new Event('change'))));
  });

  districtEl.addEventListener('change', function() {
    setText(this, nameId(districtId));
    villageEl.innerHTML = '<option value="">Memuat...</option>';
    villageEl.disabled  = true;
    triggerAddressRecalc();
    const distId = this.value;

    fetchWilayah('villages', distId)
      .then(data => {
        villageEl.innerHTML = '<option value="">Pilih Desa</option>';
        data.forEach(item => { villageEl.innerHTML += `<option value="${item.id}">${item.name}</option>`; });
        villageEl.disabled = false;
        triggerAddressRecalc();
      })
      .catch(() => setErrorWithRetry(villageEl, () => districtEl.dispatchEvent(new Event('change'))));
  });

  villageEl.addEventListener('change', function() {
    setText(this, nameId(villageId));
    triggerAddressRecalc();
  });
}

function toggleSameAddress() {
  const cb   = document.getElementById('same_address');
  const box  = document.getElementById('same_address_box');
  const chk  = document.getElementById('same_address_check');
  const same = !cb.checked;
  cb.checked = same;

  // Update visual
  if (same) {
    box.style.background = 'var(--primary)';
    box.style.borderColor = 'var(--primary)';
    chk.style.display = 'inline';
  } else {
    box.style.background = '#fff';
    box.style.borderColor = 'var(--primary)';
    chk.style.display = 'none';
  }

  document.getElementById('domisili-fields').style.display = same ? 'none' : 'block';

  if (same) {
    // Copy hidden name values
    ['province','regency','district','village'].forEach(f => {
      const ktpName = document.getElementById('ktp_' + f + '_name');
      const domName = document.getElementById('dom_' + f + '_name');
      if (ktpName && domName) domName.value = ktpName.value;
    });
    // Copy detail address
    const ktpDet = document.getElementById('ktp_address_detail');
    const domDet = document.getElementById('dom_address_detail');
    if (ktpDet && domDet) domDet.value = ktpDet.value;

    // Copy select values (untuk dropdown wilayah)
    ['province','regency','district','village'].forEach(f => {
      const ktpSel = document.getElementById('ktp_' + f);
      const domSel = document.getElementById('dom_' + f);
      if (ktpSel && domSel) {
        domSel.value = ktpSel.value;
      }
    });
  }
  triggerAddressRecalc();
}

// Init on load
window.addEventListener('DOMContentLoaded', () => {
  initWilayah('ktp_province', 'ktp_regency', 'ktp_district', 'ktp_village');
  initWilayah('dom_province', 'dom_regency', 'dom_district', 'dom_village');
  ['dom_address_detail', 'ktp_address_detail'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      el.addEventListener('input', triggerAddressRecalc);
      el.addEventListener('change', triggerAddressRecalc);
    }
  });
  const rName = document.getElementById('renter_name');
  if (rName) {
    rName.addEventListener('input', updateSummary);
    rName.addEventListener('change', updateSummary);
  }
  // Initialize wizard to step 1
  goToStep(1);
  updateAgreeTermsState();
});

function updateAgreeTermsState() {
  const cb = document.getElementById('agree_terms');
  const box = document.getElementById('agree_terms_box');
  const chk = document.getElementById('agree_terms_check');
  const btn = document.getElementById('btn-submit-final');
  const isChecked = cb ? cb.checked : false;

  if (box && chk) {
    if (isChecked) {
      box.style.background = 'var(--primary, #6C3CE1)';
      box.style.borderColor = 'var(--primary, #6C3CE1)';
      chk.style.display = 'block';
    } else {
      box.style.background = '#fff';
      box.style.borderColor = '#cbd5e1';
      chk.style.display = 'none';
    }
  }

  if (btn) {
    btn.disabled = !isChecked;
    if (isChecked) {
      btn.classList.remove('btn-disabled');
    } else {
      btn.classList.add('btn-disabled');
    }
  }
}

function updateSummary() {
  const laptopName = document.getElementById('selected_laptop_name')?.value || '';
  const start      = document.getElementById('start_date')?.value || '';
  const end        = document.getElementById('end_date')?.value || '';
  const total      = parseInt(document.getElementById('total_price')?.value) || 0;
  const renterName = (document.getElementById('renter_name')?.value || '').trim();

  // Format tanggal singkat
  const fmtDate = (d) => {
    if (!d) return '—';
    const dt = new Date(d);
    return dt.toLocaleDateString('id-ID', {day:'2-digit', month:'2-digit', year:'numeric'});
  };

  // Laptop name (sidebar)
  const sln = document.getElementById('summary-laptop-name');
  if (sln && laptopName) sln.textContent = laptopName;

  // Sidebar price/duration updates
  const sbPpd = document.getElementById('sb-price-per-day');
  if (sbPpd && dailyPrice) sbPpd.textContent = formatRp(dailyPrice) + '/hari';
  const sbDaysEl = document.getElementById('sb-price-days');
  if (sbDaysEl && durationDays) {
    sbDaysEl.textContent = durationDays + ' hari';
    const sbDurRow = document.getElementById('sb-duration-row');
    if (sbDurRow) sbDurRow.style.display = 'flex';
  }
  if (start) {
    const sbDateRow = document.getElementById('sb-date-row');
    if (sbDateRow) sbDateRow.style.display = 'flex';
  }
  const sbTotalEl = document.getElementById('sb-total');
  if (sbTotalEl && total > 0) sbTotalEl.textContent = formatRp(total);

  // Nama penyewa
  const rnEl = document.getElementById('summary-renter-name');
  if (rnEl) rnEl.textContent = renterName || '—';
  if (renterName) {
    const sbRenterRow = document.getElementById('sb-renter-row');
    if (sbRenterRow) sbRenterRow.style.display = 'flex';
  }

  // Tanggal
  const sdEl = document.getElementById('summary-start-date');
  const edEl = document.getElementById('summary-end-date');
  if (sdEl) sdEl.textContent = fmtDate(start);
  if (edEl) edEl.textContent = fmtDate(end);

  // Durasi
  const pdEl = document.getElementById('price-days');
  if (pdEl && durationDays) pdEl.textContent = durationDays + ' hari';
  const pdLbl = document.getElementById('price-days-label');
  if (pdLbl && durationDays) pdLbl.textContent = durationDays + ' hari';

  // Harga/hari
  const ppEl = document.getElementById('price-per-day');
  if (ppEl && dailyPrice) ppEl.textContent = formatRp(dailyPrice) + '/hari';

  // Ongkir
  if (shippingCost > 0) {
    const sRow = document.getElementById('shipping-row');
    if (sRow) sRow.style.display = 'flex';
    const psEl = document.getElementById('price-shipping');
    if (psEl) psEl.textContent = formatRp(shippingCost);
  } else {
    const sRow = document.getElementById('shipping-row');
    if (sRow) sRow.style.display = 'none';
  }

  // Total
  const ptEl = document.getElementById('price-total');
  if (ptEl && total > 0) ptEl.textContent = formatRp(total);
}

function normalizePhone(p) {
  p = p.replace(/\D/g, '');
  if (p.startsWith('0')) p = '62' + p.slice(1);
  if (!p.startsWith('62')) p = '62' + p;
  return '+' + p;
}

async function compressImageForUpload(file, maxDim = 1600, quality = 0.78) {
  if (!file || !file.type || !file.type.startsWith('image/') || file.size <= 350 * 1024) {
    return file;
  }
  return new Promise((resolve) => {
    const img = new Image();
    const objUrl = URL.createObjectURL(file);
    img.onload = function() {
      URL.revokeObjectURL(objUrl);
      let w = img.naturalWidth || img.width;
      let h = img.naturalHeight || img.height;
      if (!w || !h) { resolve(file); return; }
      if (w > maxDim || h > maxDim) {
        if (w >= h) { h = Math.round(h * maxDim / w); w = maxDim; }
        else { w = Math.round(w * maxDim / h); h = maxDim; }
      }
      const canvas = document.createElement('canvas');
      canvas.width = w;
      canvas.height = h;
      const ctx = canvas.getContext('2d');
      ctx.drawImage(img, 0, 0, w, h);
      canvas.toBlob((blob) => {
        if (!blob || blob.size >= file.size) { resolve(file); return; }
        const baseName = (file.name || 'foto').replace(/\.[^.]+$/, '');
        resolve(new File([blob], baseName + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
      }, 'image/jpeg', quality);
    };
    img.onerror = function() {
      URL.revokeObjectURL(objUrl);
      resolve(file);
    };
    img.src = objUrl;
  });
}

async function submitForm() {
  const agree = document.getElementById('agree_terms');
  if (agree && !agree.checked) {
    alert('Mohon centang persetujuan syarat & ketentuan sebelum mengirim pesanan.');
    return;
  }

  const name       = (document.getElementById('renter_name')?.value || '').trim();
  const nik        = (document.getElementById('nik_pribadi')?.value || '').trim();
  const phone      = (document.getElementById('renter_phone')?.value || '').trim();
  const familyPhone= (document.getElementById('family_phone')?.value || '').trim();
  const tauDari    = document.getElementById('tau_dari')?.value || '';
  const laptopId   = document.getElementById('selected_laptop_id')?.value || '';
  const start      = document.getElementById('start_date')?.value || '';
  const days       = parseInt(document.getElementById('duration_input')?.value) || 0;
  const ktpProv    = document.getElementById('ktp_province_name')?.value || '';

  if (!laptopId)    { alert('Pilih laptop terlebih dahulu'); goToStep(1); return; }
  if (!start)       { alert('Tanggal mulai wajib diisi'); goToStep(1); return; }
  if (days < 1)     { alert('Lama sewa minimal 1 hari'); goToStep(1); return; }
  if (!ktpProv)     { alert('Alamat KTP wajib diisi (minimal Provinsi)'); goToStep(2); return; }
  if (!name)        { alert('Nama lengkap wajib diisi'); goToStep(3); return; }
  if (!nik)         { alert('NIK wajib diisi'); goToStep(3); return; }
  if (nik.length !== 16) { alert('NIK harus terdiri dari 16 digit angka'); goToStep(3); return; }
  if (window.isNikChecking) { alert('Sedang memverifikasi NIK, mohon tunggu sebentar...'); goToStep(3); return; }
  if (window.nikDuplicateError) { alert(window.nikDuplicateError); goToStep(3, { skipScroll: true }); document.getElementById('nik_pribadi')?.focus(); return; }
  if (!phone)       { alert('Nomor WhatsApp wajib diisi'); goToStep(3); return; }
  if (!familyPhone) { alert('Nomor WA keluarga wajib diisi'); goToStep(3); return; }
  if (!tauDari)     { alert('Kolom "Sumber Informasi" wajib dipilih'); goToStep(3); return; }
  if (isTauDariCustom(tauDari)) {
    const customVal = (document.getElementById('tau_dari_custom')?.value || '').trim();
    if (!customVal) {
      alert('Mohon ketik sumber informasi Anda');
      goToStep(3, { skipScroll: true });
      document.getElementById('tau_dari_custom')?.focus();
      return;
    }
  }

  // Validasi jaminan berdasarkan opsi yang dipilih
  if (currentScheme === 'deposit_2dok') {
    const nonDepositJaminan = selectedJaminan.filter(v => !v.toLowerCase().includes('deposit'));
    if (nonDepositJaminan.length !== 2) {
      alert('Untuk opsi Deposit Rp 700.000, wajib pilih tepat 2 dokumen jaminan tambahan.');
      goToStep(3, { skipScroll: true });
      document.getElementById('card-jaminan')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
  } else if (currentScheme === 'tanpa_deposit4') {
    const nonDepositJaminan = selectedJaminan.filter(v => !v.toLowerCase().includes('deposit'));
    if (nonDepositJaminan.length !== 4) {
      alert('Untuk opsi Tanpa Deposit, wajib pilih tepat 4 dokumen asli sebagai jaminan.');
      goToStep(3, { skipScroll: true });
      document.getElementById('card-jaminan')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
  }

  // Cek upload dokumen jaminan jika opsi membutuhkan dokumen tambahan
  if (requiredDocsCount > 0) {
    let missingDok = [];
    selectedJaminan.forEach(val => {
      if (val.toUpperCase().includes('DEPOSIT')) return;
      const slug = val.toLowerCase().replace(/[^a-z0-9]/g, '_');
      const inp = document.getElementById('jaminan_upload_' + slug);
      if (!inp || !inp.files || !inp.files[0]) missingDok.push(val);
    });
    if (missingDok.length > 0) {
      alert('Harap upload dokumen untuk: ' + missingDok.join(', '));
      goToStep(3);
      return;
    }
  }

  // Normalize phone
  document.getElementById('renter_phone').value = normalizePhone(phone);
  document.getElementById('family_phone').value  = normalizePhone(familyPhone);

  // Build full address from wilayah
  const ktpReg  = document.getElementById('ktp_regency_name')?.value || '';
  const ktpDis  = document.getElementById('ktp_district_name')?.value || '';
  const ktpVil  = document.getElementById('ktp_village_name')?.value || '';
  const ktpDet  = document.getElementById('ktp_address_detail')?.value || '';
  const addrEl  = document.getElementById('address');
  if (addrEl) addrEl.value = [ktpDet, ktpVil, ktpDis, ktpReg, ktpProv].filter(Boolean).join(', ');

  // Validasi rekening deposit (wajib jika ada uang deposit > 0)
  if (currentDeposit > 0) {
    const namaBank = document.getElementById('nama_bank')?.value || '';
    const nomorRek = document.getElementById('nomor_rekening')?.value?.trim() || '';
    const namaRek  = document.getElementById('nama_rekening')?.value?.trim() || '';
    if (!namaBank || !nomorRek || !namaRek) {
      alert('Mohon lengkapi data rekening pengembalian deposit (nama bank, nomor rekening, nama pemilik).');
      goToStep(3, { skipScroll: true });
      document.getElementById('card-rekening-deposit')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
  }

  if (window.isFormSubmitting) {
    return;
  }
  window.isFormSubmitting = true;

  const btn = document.getElementById('btn-submit-final') || document.querySelector('.btn-submit-order') || document.querySelector('.btn');
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '⏳ Mengirim Pesanan...';
  }

  const formData = new FormData();

  // Manual append untuk field dengan ID berbeda dari name
  formData.append('renter_name',    document.getElementById('renter_name')?.value || '');
  formData.append('nik_pribadi',    document.getElementById('nik_pribadi')?.value || '');
  formData.append('keperluan',      document.getElementById('keperluan')?.value || 'Sewa Pribadi');
  formData.append('renter_phone',   document.getElementById('renter_phone')?.value || '');
  formData.append('family_phone',   document.getElementById('family_phone')?.value || '');
  formData.append('tau_dari',        getResolvedTauDari());
  formData.append('tau_dari_custom', (document.getElementById('tau_dari_custom')?.value || '').trim());
  formData.append('nama_bank',      document.getElementById('nama_bank')?.value || '');
  formData.append('nomor_rekening', document.getElementById('nomor_rekening')?.value || '');
  formData.append('nama_rekening',  document.getElementById('nama_rekening')?.value || '');
  formData.append('laptop_id',      document.getElementById('selected_laptop_id')?.value || '');
  formData.append('laptop_name',    document.getElementById('selected_laptop_name')?.value || '');
  formData.append('start_date',     document.getElementById('start_date')?.value || '');
  formData.append('end_date',       document.getElementById('end_date')?.value || '');
  formData.append('duration',       document.getElementById('duration_val')?.value || '');
  formData.append('rental_price',   document.getElementById('rental_price')?.value || '');
  formData.append('total_price',    document.getElementById('total_price')?.value || '');
  formData.append('shipping_cost',  document.getElementById('shipping_cost')?.value || '');
  formData.append('shipping_type',  document.getElementById('shipping_type')?.value || '');
  formData.append('address',        document.getElementById('address')?.value || '');
  formData.append('ktp_address_detail',   document.getElementById('ktp_address_detail')?.value || '');
  formData.append('ktp_province_name',    document.getElementById('ktp_province_name')?.value || '');
  formData.append('ktp_regency_name',     document.getElementById('ktp_regency_name')?.value || '');
  formData.append('ktp_district_name',    document.getElementById('ktp_district_name')?.value || '');
  formData.append('ktp_village_name',     document.getElementById('ktp_village_name')?.value || '');
  formData.append('dom_province_name',    document.getElementById('dom_province_name')?.value || '');
  formData.append('dom_regency_name',     document.getElementById('dom_regency_name')?.value || '');
  formData.append('dom_district_name',    document.getElementById('dom_district_name')?.value || '');
  formData.append('dom_village_name',     document.getElementById('dom_village_name')?.value || '');
  formData.append('dom_address_detail',   document.getElementById('dom_address_detail')?.value || '');
  formData.append('accessories_json',   document.getElementById('accessories_json')?.value || '[]');
  formData.append('jaminan_types_json',   document.getElementById('jaminan_types_json')?.value || '[]');
  formData.append('biaya_administrasi',   '<?= (int)$admin_fee ?>');
  formData.append('skema_jaminan',        currentScheme);
  formData.append('deposit_uang',         document.getElementById('deposit_uang')?.value || currentDeposit);
  formData.append('rental_type',          document.getElementById('rental_type')?.value || 'pribadi');
  formData.append('referral_code',       document.getElementById('referral_code')?.value || '');
  formData.append('order_number',         document.getElementById('order_number')?.value || '');
  formData.append('kesesuaian_admin',     document.getElementById('kesesuaian_admin')?.value || 'sudah_sesuai');
  formData.append('masukan_admin',        document.getElementById('masukan_admin')?.value || '');

  // Attach dokumen jaminan dinamis (kompres foto kamera HP agar tidak gagal/timeout saat upload)
  for (const val of selectedJaminan) {
    if (val.toUpperCase().includes('DEPOSIT')) continue;
    const slug = val.toLowerCase().replace(/[^a-z0-9]/g, '_');
    const inp = document.getElementById('jaminan_upload_' + slug);
    if (inp && inp.files && inp.files[0]) {
      const compressed = await compressImageForUpload(inp.files[0]);
      formData.append('jaminan_doc_' + slug, compressed);
    }
  }

  // Attach KTP jika diupload via opsi 2 (KTP + Deposit)
  const ktpOpsi2 = document.getElementById('opsi2_file_ktp');
  if (ktpOpsi2 && ktpOpsi2.files && ktpOpsi2.files[0]) {
    const compressedKtp = await compressImageForUpload(ktpOpsi2.files[0]);
    formData.append('file_ktp', compressedKtp);
  }

  // Gunakan path same-origin agar bebas CORS/mixed-content (www vs non-www / http vs https)
  let submitUrl = '<?= site_url("rental-public/submit") ?>';
  try {
    const parsedUrl = new URL(submitUrl, window.location.href);
    submitUrl = parsedUrl.pathname + parsedUrl.search;
  } catch (e) {}

  fetch(submitUrl, {
    method: 'POST',
    body: formData
  })
  .then(r => {
    if (!r.ok) {
      throw new Error('Server error HTTP ' + r.status);
    }
    return r.text();
  })
  .then(text => {
    // Strip any whitespace/BOM before JSON
    const clean = text.trim().replace(/^\uFEFF/, '');
    const jsonStart = clean.indexOf('{');
    const jsonStr = jsonStart >= 0 ? clean.slice(jsonStart) : clean;
    let data;
    try { 
      data = JSON.parse(jsonStr); 
    } catch(e) {
      window.isFormSubmitting = false;
      console.error('JSON parse error:', e, text);
      alert('Respon server tidak valid: ' + clean.slice(0, 200));
      if (btn) {
        btn.disabled = false;
        btn.classList.remove('btn-disabled');
        btn.innerHTML = '<span>🚀</span> Kirim Pesanan Sekarang';
      }
      return;
    }
    if (data.success) {
      const setEl = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
      const fmtD  = d => d ? new Date(d).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'}) : '—';

      const orderNum  = data.order_number ?? '';
      const laptop    = document.getElementById('selected_laptop_name')?.value || '—';
      const nama      = document.getElementById('renter_name')?.value || '—';
      const startVal  = document.getElementById('start_date')?.value || '';
      const endVal    = document.getElementById('end_date')?.value || '';
      const total     = parseInt(document.getElementById('total_price')?.value) || 0;

      setEl('success-order-number', orderNum);
      setEl('ss-laptop',   laptop);
      setEl('ss-name',     nama);
      setEl('ss-duration', durationDays + ' hari');
      setEl('ss-duration-subtotal', durationDays + ' hari');
      setEl('ss-start',    fmtD(startVal));
      setEl('ss-end',      fmtD(endVal));

      let jaminanText = 'KTP (Wajib Ditahan)';
      if (currentScheme === 'deposit_2dok') {
        const docs = selectedJaminan.filter(v => !v.toLowerCase().includes('deposit'));
        jaminanText = `Deposit Rp ${DEPOSIT_STD_AMOUNT.toLocaleString('id-ID')} + 2 Dokumen (${docs.join(', ') || 'KTP'}) (Jaminan Wajib Ditahan)`;
      } else if (currentScheme === 'ktp_deposit25') {
        jaminanText = `KTP + Uang Deposit Rp ${DEPOSIT_KTP_AMOUNT.toLocaleString('id-ID')} (Deposit Ditahan Sementara)`;
      } else if (currentScheme === 'tanpa_deposit4') {
        const docs = selectedJaminan.filter(v => !v.toLowerCase().includes('deposit'));
        jaminanText = `Tanpa Deposit (Rp 0) + 4 Dokumen Asli (${docs.join(', ') || 'KTP'}) (Jaminan Wajib Ditahan)`;
      }
      setEl('ss-jaminan', jaminanText);

      const subtotal  = dailyPrice * durationDays;
      setEl('ss-subtotal', formatRp(subtotal));
      setEl('ss-price-per-day', formatRp(dailyPrice) + '/hari');
      setEl('ss-deposit', currentDeposit === 0 ? 'Rp 0 (Tanpa Deposit)' : formatRp(currentDeposit));
      const ssDepNote = document.getElementById('ss-deposit-note');
      if (ssDepNote) {
        ssDepNote.style.display = currentDeposit > 0 ? 'block' : 'none';
      }
      setEl('ss-total',    formatRp(total));
      setEl('ss-timestamp', 'Dicetak: ' + new Date().toLocaleString('id-ID'));

      if (shippingCost > 0) {
        const sr = document.getElementById('ss-shipping-row');
        if (sr) sr.style.display = 'flex';
        setEl('ss-shipping', formatRp(shippingCost));
      }

      const accTotal = typeof getAccessoriesTotal === 'function' ? getAccessoriesTotal() : 0;
      if (accTotal > 0) {
        const ar = document.getElementById('ss-accessories-row');
        if (ar) ar.style.display = 'flex';
        setEl('ss-accessories', formatRp(accTotal));
      }

      // Build WA message otomatis
      const accList = (typeof selectedAccessories !== 'undefined' && Array.isArray(selectedAccessories)) ? selectedAccessories : [];
      const waMsg = [
        '💻 *PESANAN SEWA LAPTOP*',
        '━━━━━━━━━━━━━━━━━━━',
        '📋 No. Pesanan: ' + orderNum,
        '👤 Nama: ' + nama,
        '💻 Laptop: ' + laptop,
        '📅 Mulai: ' + fmtD(startVal),
        '📅 Selesai: ' + fmtD(endVal),
        '⏱️ Durasi: ' + durationDays + ' hari',
        '━━━━━━━━━━━━━━━━━━━',
        '💰 Sewa (' + durationDays + ' hari x ' + formatRp(dailyPrice) + '/hari): ' + formatRp(subtotal),
        '🏷️ Biaya Admin: ' + formatRp(adminFee),
        (shippingCost > 0 ? '🚚 Ongkir: ' + formatRp(shippingCost) : ''),
        (accTotal > 0 ? '🖱️ Aksesoris: ' + accList.map(a => a.nama).join(', ') + ' (' + formatRp(accTotal) + ')' : ''),
        '🔒 Deposit: ' + (currentDeposit === 0 ? 'Rp 0 (Tanpa Deposit)' : formatRp(currentDeposit)),
        '🪪 Jaminan: ' + jaminanText,
        '💵 *Total Bayar (termasuk deposit): ' + formatRp(total) + '*',
        '━━━━━━━━━━━━━━━━━━━',
        'Saya sudah isi data sewa, mohon dibantu verifikasi ya kak. Terima kasih! 🙏'
      ].filter(Boolean).join('\n');

      const waLink = document.getElementById('btn-wa-admin');
      if (waLink) waLink.href = 'https://wa.me/6281210846420?text=' + encodeURIComponent(waMsg);

      window._publicRentalId = data.rental_id || 0;
      if (data.payment_url) {
        const dkDirect = document.getElementById('ss-duitku-direct');
        const dkOpen   = document.getElementById('btn-duitku-open');
        if (dkOpen) dkOpen.href = data.payment_url;
        if (dkDirect) dkDirect.style.display = 'block';
      }

      document.getElementById('main-form').style.display = 'none';
      document.getElementById('success-screen').style.display = 'block';
      window.scrollTo(0,0);
    } else {
      window.isFormSubmitting = false;
      alert('Gagal: ' + (data.message || 'Terjadi kesalahan'));
      if (btn) {
        btn.disabled = false;
        btn.classList.remove('btn-disabled');
        btn.innerHTML = '<span>🚀</span> Kirim Pesanan Sekarang';
      }
    }
  })
  .catch(err => {
    window.isFormSubmitting = false;
    console.error('Submit error:', err);
    alert('Terjadi kesalahan saat memproses pesanan: ' + (err.message || 'Silakan coba lagi.'));
    if (btn) {
      btn.disabled = false;
      btn.classList.remove('btn-disabled');
      btn.innerHTML = '<span>🚀</span> Kirim Pesanan Sekarang';
    }
  });
}
</script>

<!-- Floating Jingle Widget (Bottom Corner) -->
<div class="floating-jingle" id="floatingJingle">
  <button type="button" class="floating-jingle-btn" id="floatingJingleBtn" title="Jingle Istana Komputer" aria-label="Jingle Istana Komputer">
    <div class="floating-jingle-disc" id="floatingDisc">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>
    </div>
    <span class="floating-jingle-text" id="floatingJingleText">Jingle Istana</span>
    <div class="jingle-soundwave" id="floatingSoundwave">
      <span></span><span></span><span></span><span></span>
    </div>
    <div class="floating-jingle-icon" id="floatingPlayIcon">
      <svg class="f-icon-play" width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
      <svg class="f-icon-pause" width="12" height="12" viewBox="0 0 24 24" fill="currentColor" style="display:none;"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
    </div>
  </button>
</div>

<!-- Audio Element -->
<audio id="iskomJingleAudio" src="<?= base_url('assets/audio/jingle-istana-komputer.mp3') ?>" preload="auto" loop autoplay playsinline webkit-playsinline>
  <source src="<?= base_url('assets/audio/jingle-istana-komputer.mp3') ?>" type="audio/mpeg">
</audio>

<script>
// === Jingle Audio Player Controller ===
(function() {
  function setupJingle() {
    const audio = document.getElementById('iskomJingleAudio');
    if (!audio) return;

    const headerBtn = document.getElementById('jingleHeaderBtn');
    const floatingBtn = document.getElementById('floatingJingleBtn');
    const floatingWrap = document.getElementById('floatingJingle');
    const discIcon = document.getElementById('jingleDiscIcon');
    const floatingDisc = document.getElementById('floatingDisc');
    const soundwave = document.getElementById('jingleSoundwave');
    const floatingSoundwave = document.getElementById('floatingSoundwave');
    const headerLabel = document.getElementById('jingleHeaderLabel');
    const floatingText = document.getElementById('floatingJingleText');

    const headerPlayIcon = headerBtn ? headerBtn.querySelector('.icon-play') : null;
    const headerPauseIcon = headerBtn ? headerBtn.querySelector('.icon-pause') : null;
    const floatPlayIcon = floatingBtn ? floatingBtn.querySelector('.f-icon-play') : null;
    const floatPauseIcon = floatingBtn ? floatingBtn.querySelector('.f-icon-pause') : null;

    audio.volume = 0.55;

    function updateUI(playing) {
      if (headerBtn) headerBtn.classList.toggle('is-playing', playing);
      if (floatingBtn) floatingBtn.classList.toggle('is-playing', playing);
      if (discIcon) discIcon.classList.toggle('spinning', playing);
      if (floatingDisc) floatingDisc.classList.toggle('spinning', playing);

      if (soundwave) soundwave.classList.toggle('active', playing);
      if (floatingSoundwave) floatingSoundwave.classList.toggle('active', playing);

      if (headerLabel) headerLabel.textContent = playing ? 'Memutar Musik 🎵' : 'Putar Musik';
      if (floatingText) floatingText.textContent = playing ? 'Jingle Memutar' : 'Jingle Istana';

      if (headerPlayIcon && headerPauseIcon) {
        headerPlayIcon.style.display = playing ? 'none' : 'block';
        headerPauseIcon.style.display = playing ? 'block' : 'none';
      }
      if (floatPlayIcon && floatPauseIcon) {
        floatPlayIcon.style.display = playing ? 'none' : 'block';
        floatPauseIcon.style.display = playing ? 'block' : 'none';
      }
    }

    function playAudio() {
      audio.muted = false;
      const p = audio.play();
      if (p !== undefined) {
        p.then(() => {
          updateUI(true);
        }).catch(err => {
          console.log('Unmuted autoplay deferred by browser policy. Playing muted initially until gesture:', err);
          audio.muted = true;
          audio.play().then(() => {
            updateUI(true);
          }).catch(() => {});
        });
      }
    }

    function togglePlay(e) {
      if (e) {
        e.preventDefault();
        e.stopPropagation();
      }
      if (audio.paused) {
        playAudio();
      } else {
        audio.pause();
        updateUI(false);
      }
    }

    if (headerBtn) headerBtn.addEventListener('click', togglePlay);
    if (floatingBtn) floatingBtn.addEventListener('click', togglePlay);

    audio.addEventListener('play', () => updateUI(true));
    audio.addEventListener('pause', () => updateUI(false));
    audio.addEventListener('playing', () => updateUI(true));
    audio.addEventListener('ended', () => {
      audio.currentTime = 0;
      audio.play().catch(() => {});
    });

    // 1. Aggressive Autoplay attempt immediately
    playAudio();

    // 2. Gesture sound unlocker (unmutes and resumes immediately on any gesture)
    const unlockSound = function() {
      if (audio.muted) {
        audio.muted = false;
      }
      if (audio.paused) {
        audio.play().catch(() => {});
      }
      updateUI(!audio.paused);
      ['click', 'touchstart', 'touchend', 'mousedown', 'keydown', 'scroll'].forEach(evt => {
        document.removeEventListener(evt, unlockSound, true);
        window.removeEventListener(evt, unlockSound, true);
      });
    };

    ['click', 'touchstart', 'touchend', 'mousedown', 'keydown', 'scroll'].forEach(evt => {
      document.addEventListener(evt, unlockSound, { once: true, capture: true, passive: true });
      window.addEventListener(evt, unlockSound, { once: true, capture: true, passive: true });
    });

    if (floatingWrap) {
      window.addEventListener('scroll', () => {
        if (window.scrollY > 120) {
          floatingWrap.classList.add('show');
        } else {
          floatingWrap.classList.remove('show');
        }
      }, { passive: true });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupJingle);
  } else {
    setupJingle();
  }
})();

function payWithDuitkuPublic() {
  const rentalId = window._publicRentalId || 0;
  if (!rentalId) {
    alert('ID pesanan belum tersedia.');
    return;
  }
  const btn = document.getElementById('btn-duitku-pay');
  const method = document.getElementById('ss-duitku-method')?.value || 'BC';
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = 'Memproses...';

  const fd = new FormData();
  fd.append('rental_id', rentalId);
  fd.append('payment_method', method);

  fetch('<?= site_url("rental-public/duitku-pay") ?>', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      if (res && res.success && res.payment_url) {
        const dkDirect = document.getElementById('ss-duitku-direct');
        const dkOpen   = document.getElementById('btn-duitku-open');
        if (dkOpen) dkOpen.href = res.payment_url;
        if (dkDirect) dkDirect.style.display = 'block';
        window.open(res.payment_url, '_blank');
      } else {
        alert((res && res.message) || 'Gagal membuat link pembayaran Duitku.');
      }
    })
    .catch(() => alert('Gagal terhubung ke server pembayaran.'))
    .finally(() => {
      btn.disabled = false;
      btn.innerHTML = orig;
    });
}
</script>

</body>
</html>
