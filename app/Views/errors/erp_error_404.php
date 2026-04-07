<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>404 — Halaman Tidak Ditemukan</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    min-height: 100vh;
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
    display: flex; align-items: center; justify-content: center;
    font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    color: #e2e8f0;
    overflow: hidden;
  }

  /* Animated background dots */
  body::before {
    content: '';
    position: fixed; inset: 0;
    background-image: radial-gradient(circle, rgba(99,102,241,.15) 1px, transparent 1px);
    background-size: 40px 40px;
    z-index: 0;
  }

  .container {
    position: relative; z-index: 1;
    text-align: center;
    padding: 40px 24px;
    max-width: 560px;
    width: 100%;
    animation: fadeUp .6s ease both;
  }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(30px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .badge {
    display: inline-block;
    background: rgba(99,102,241,.2);
    border: 1px solid rgba(99,102,241,.4);
    color: #a5b4fc;
    font-size: 11px; font-weight: 700;
    letter-spacing: 2px; text-transform: uppercase;
    padding: 6px 16px; border-radius: 99px;
    margin-bottom: 28px;
  }

  .number {
    font-size: clamp(100px, 20vw, 160px);
    font-weight: 900;
    line-height: 1;
    background: linear-gradient(135deg, #6366f1, #8b5cf6, #06b6d4);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: -4px;
    margin-bottom: 8px;
    filter: drop-shadow(0 0 40px rgba(99,102,241,.4));
  }

  .divider {
    width: 60px; height: 3px;
    background: linear-gradient(90deg, #6366f1, #06b6d4);
    border-radius: 99px;
    margin: 0 auto 24px;
  }

  h1 {
    font-size: 24px; font-weight: 700;
    color: #f1f5f9;
    margin-bottom: 12px;
  }

  p {
    font-size: 15px; color: #94a3b8;
    line-height: 1.7; margin-bottom: 36px;
  }

  .actions {
    display: flex; gap: 12px;
    justify-content: center; flex-wrap: wrap;
  }

  .btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 24px; border-radius: 10px;
    font-size: 14px; font-weight: 600;
    text-decoration: none; cursor: pointer;
    border: none; transition: all .2s;
  }

  .btn-primary {
    background: linear-gradient(135deg, #6366f1, #4f46e5);
    color: #fff;
    box-shadow: 0 4px 16px rgba(99,102,241,.35);
  }
  .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(99,102,241,.5);
    color: #fff;
  }

  .btn-outline {
    background: rgba(255,255,255,.06);
    color: #cbd5e1;
    border: 1px solid rgba(255,255,255,.12);
  }
  .btn-outline:hover {
    background: rgba(255,255,255,.1);
    color: #f1f5f9;
    transform: translateY(-2px);
  }

  /* Floating orbs */
  .orb {
    position: fixed; border-radius: 50%;
    filter: blur(80px); opacity: .25; z-index: 0;
    pointer-events: none;
  }
  .orb-1 { width: 400px; height: 400px; background: #6366f1; top: -100px; right: -100px; }
  .orb-2 { width: 300px; height: 300px; background: #06b6d4; bottom: -80px; left: -80px; }

  .icon-wrap {
    width: 72px; height: 72px;
    background: rgba(99,102,241,.15);
    border: 1px solid rgba(99,102,241,.3);
    border-radius: 20px;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 28px;
    font-size: 32px;
  }
</style>
</head>
<body>

<div class="orb orb-1"></div>
<div class="orb orb-2"></div>

<div class="container">
  <div class="icon-wrap">🔍</div>
  <div class="badge">Error 404</div>
  <div class="number">404</div>
  <div class="divider"></div>
  <h1>Halaman Tidak Ditemukan</h1>
  <p>Halaman yang Anda cari tidak ada, telah dipindahkan,<br>atau URL yang dimasukkan salah.</p>
  <div class="actions">
    <a href="javascript:history.back()" class="btn btn-outline">
      ← Kembali
    </a>
    <a href="/HRIS/erp/desk" class="btn btn-primary">
      🏠 Ke Dashboard
    </a>
  </div>
</div>

</body>
</html>
