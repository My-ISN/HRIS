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
      background-color: #f8fafc;
      background-image: 
        radial-gradient(at 0% 0%, rgba(37, 99, 235, 0.04) 0px, transparent 50%),
        radial-gradient(at 100% 100%, rgba(14, 165, 233, 0.04) 0px, transparent 50%),
        radial-gradient(circle, rgba(203, 213, 225, 0.3) 1px, transparent 1px);
      background-size: 100% 100%, 100% 100%, 32px 32px;
      display: flex; align-items: center; justify-content: center;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      padding: 24px;
      color: #0f172a;
    }
    .card-wrap {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 24px;
      box-shadow: 0 20px 45px -10px rgba(15, 23, 42, 0.08), 0 4px 12px rgba(15, 23, 42, 0.03);
      text-align: center;
      padding: 52px 36px;
      max-width: 500px;
      width: 100%;
      position: relative;
      animation: fadeInUp .5s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(24px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    .icon-box {
      width: 72px; height: 72px; margin: 0 auto 20px;
      background: #eff6ff;
      border: 1px solid #bfdbfe;
      border-radius: 20px;
      display: flex; align-items: center; justify-content: center;
      box-shadow: 0 8px 16px -4px rgba(37, 99, 235, 0.08);
    }
    .pill {
      display: inline-block;
      background: #eff6ff;
      border: 1px solid #dbeafe;
      color: #1d4ed8;
      font-size: 11px; font-weight: 700;
      letter-spacing: 2px; text-transform: uppercase;
      padding: 5px 16px; border-radius: 99px; margin-bottom: 16px;
    }
    .num {
      font-size: clamp(88px, 16vw, 136px);
      font-weight: 900; line-height: 1; letter-spacing: -4px;
      color: #1e3a8a;
      background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 100%);
      -webkit-background-clip: text; -webkit-text-fill-color: transparent;
      background-clip: text;
      margin-bottom: 4px;
    }
    .line {
      width: 52px; height: 3.5px; margin: 0 auto 22px;
      background: linear-gradient(90deg, #2563eb, #0ea5e9);
      border-radius: 99px;
    }
    h1 { font-size: 22px; font-weight: 700; color: #0f172a; margin-bottom: 10px; }
    p  { font-size: 14px; color: #64748b; line-height: 1.65; margin-bottom: 32px; }
    .btns { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
    .btn {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 12px 24px; border-radius: 12px;
      font-size: 14px; font-weight: 600; text-decoration: none;
      border: none; cursor: pointer; transition: all .2s ease;
    }
    .btn-primary {
      background: #2563eb;
      color: #ffffff;
      box-shadow: 0 4px 14px rgba(37, 99, 235, 0.28);
    }
    .btn-primary:hover {
      background: #1d4ed8;
      transform: translateY(-2px);
      box-shadow: 0 8px 22px rgba(37, 99, 235, 0.4);
      color: #ffffff;
    }
    .btn-secondary {
      background: #ffffff;
      color: #334155;
      border: 1px solid #cbd5e1;
    }
    .btn-secondary:hover {
      background: #f8fafc;
      border-color: #94a3b8;
      color: #0f172a;
      transform: translateY(-2px);
    }
  </style>
</head>
<body>
  <div class="card-wrap">
    <div class="icon-box">
      <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8"></circle>
        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
      </svg>
    </div>
    <div class="pill">Error 404</div>
    <div class="num">404</div>
    <div class="line"></div>
    <h1>Halaman Tidak Ditemukan</h1>
    <p>Halaman yang Anda cari tidak ada, telah dipindahkan,<br>atau URL yang dimasukkan tidak valid.</p>
    <div class="btns">
      <a href="javascript:history.back()" class="btn btn-secondary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
        Kembali
      </a>
      <a href="<?= site_url('erp/desk'); ?>" class="btn btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
        Dashboard
      </a>
    </div>
  </div>
</body>
</html>