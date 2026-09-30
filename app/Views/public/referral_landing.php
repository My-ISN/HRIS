<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? 'Program Mitra Referral 7% | Istana Komputer'); ?></title>
  <link rel="icon" type="image/x-icon" href="https://istanakomputer.com/HRIS/uploads/logo/favicon/387902_650.jpg">

  <!-- Fonts & Icons -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="https://istanakomputer.com/HRIS/assets/fonts/feather.css">

  <style>
    :root {
      --primary: #1890ff;
      --primary-hover: #096dd9;
      --success: #22c55e;
      --text: #1e293b;
      --text-muted: #64748b;
      --border: #e2e8f0;
      --bg-light: #f8fafc;
      --card-bg: #ffffff;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      background-color: var(--bg-light);
      color: var(--text);
      line-height: 1.6;
      -webkit-font-smoothing: antialiased;
    }

    .container {
      max-width: 1040px;
      margin: 0 auto;
      padding: 0 20px;
    }

    /* Navbar */
    .navbar {
      background: #ffffff;
      border-bottom: 1px solid var(--border);
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .navbar-inner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      height: 70px;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      color: var(--text);
    }
    .brand-logo {
      width: 40px;
      height: 40px;
      border-radius: 8px;
      background: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-weight: 800;
      font-size: 18px;
    }
    .brand-text h1 {
      font-size: 16px;
      font-weight: 700;
      line-height: 1.2;
    }
    .brand-text p {
      font-size: 11px;
      color: var(--text-muted);
    }

    /* Hero Section */
    .hero {
      padding: 60px 0 40px;
      text-align: center;
    }
    .hero-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: #e6f4ff;
      border: 1px solid #91caff;
      color: var(--primary);
      font-size: 12px;
      font-weight: 700;
      padding: 6px 14px;
      border-radius: 20px;
      margin-bottom: 20px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .hero-title {
      font-size: 38px;
      font-weight: 800;
      line-height: 1.25;
      color: #0f172a;
      margin-bottom: 16px;
      max-width: 860px;
      margin-left: auto;
      margin-right: auto;
    }
    .hero-title span.highlight {
      color: var(--primary);
    }
    .hero-subtitle {
      font-size: 16px;
      color: var(--text-muted);
      max-width: 720px;
      margin: 0 auto 32px;
      line-height: 1.6;
    }

    /* Primary Google Button */
    .btn-google {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
      background: #ffffff;
      color: #1f2937;
      font-size: 15px;
      font-weight: 700;
      padding: 14px 28px;
      border-radius: 10px;
      border: 1.5px solid #cbd5e1;
      text-decoration: none;
      box-shadow: 0 2px 6px rgba(0,0,0,.06);
      transition: all 0.2s ease;
      cursor: pointer;
    }
    .btn-google:hover {
      background: #f8fafc;
      border-color: #94a3b8;
      box-shadow: 0 4px 12px rgba(0,0,0,.1);
      transform: translateY(-1px);
    }
    .btn-google svg {
      flex-shrink: 0;
    }

    .cta-subtext {
      font-size: 12.5px;
      color: var(--text-muted);
      margin-top: 12px;
    }

    /* Benefits Strip */
    .benefits-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 20px;
      margin: 50px 0;
    }
    .benefit-card {
      background: #ffffff;
      border-radius: 12px;
      padding: 24px;
      border: 1px solid var(--border);
      box-shadow: 0 1px 4px rgba(0,0,0,.04);
    }
    .step-number {
      width: 32px;
      height: 32px;
      border-radius: 8px;
      background: var(--primary);
      color: #ffffff;
      font-weight: 800;
      font-size: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 16px;
    }
    .benefit-card h3 {
      font-size: 16px;
      font-weight: 700;
      color: #0f172a;
      margin-bottom: 8px;
    }
    .benefit-card p {
      font-size: 13.5px;
      color: var(--text-muted);
      line-height: 1.5;
    }

    /* Simulation Table */
    .sim-card {
      background: #ffffff;
      border-radius: 12px;
      border: 1px solid var(--border);
      padding: 30px;
      box-shadow: 0 1px 5px rgba(0,0,0,.05);
      margin-bottom: 50px;
    }
    .sim-card h2 {
      font-size: 20px;
      font-weight: 800;
      color: #0f172a;
      margin-bottom: 6px;
    }
    .sim-card p.subtitle {
      font-size: 13.5px;
      color: var(--text-muted);
      margin-bottom: 24px;
    }
    .table-sim {
      width: 100%;
      border-collapse: collapse;
    }
    .table-sim th {
      text-align: left;
      font-size: 11.5px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--text-muted);
      padding: 12px 16px;
      background: var(--bg-light);
      border-bottom: 1px solid var(--border);
      font-weight: 700;
    }
    .table-sim td {
      padding: 14px 16px;
      border-bottom: 1px solid var(--border);
      font-size: 13.5px;
      color: var(--text);
    }
    .table-sim tr:last-child td {
      border-bottom: none;
    }
    .badge-fee {
      background: #f6ffed;
      color: #389e0d;
      border: 1px solid #b7eb8f;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 6px;
      font-size: 12.5px;
      display: inline-block;
    }

    /* Key features list */
    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
      gap: 16px;
      margin-bottom: 50px;
    }
    .feat-item {
      background: #ffffff;
      border-radius: 10px;
      padding: 16px 20px;
      border: 1px solid var(--border);
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .feat-icon {
      width: 36px;
      height: 36px;
      border-radius: 8px;
      background: #f1f5f9;
      color: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      flex-shrink: 0;
    }
    .feat-item span {
      font-size: 13.5px;
      font-weight: 600;
      color: #334155;
    }

    /* Bottom CTA Card */
    .cta-banner {
      background: #0f172a;
      color: #ffffff;
      border-radius: 16px;
      padding: 40px 30px;
      text-align: center;
      margin-bottom: 60px;
    }
    .cta-banner h2 {
      font-size: 26px;
      font-weight: 800;
      margin-bottom: 12px;
    }
    .cta-banner p {
      font-size: 14px;
      color: #94a3b8;
      max-width: 600px;
      margin: 0 auto 28px;
    }

    /* Footer */
    footer {
      border-top: 1px solid var(--border);
      background: #ffffff;
      padding: 24px 0;
      text-align: center;
      font-size: 12.5px;
      color: var(--text-muted);
    }
    footer a {
      color: var(--primary);
      text-decoration: none;
      font-weight: 600;
    }

    @media (max-width: 768px) {
      .hero-title {
        font-size: 28px;
      }
      .hero-subtitle {
        font-size: 14px;
      }
      .btn-google {
        width: 100%;
      }
      .sim-card {
        padding: 20px 16px;
        overflow-x: auto;
      }
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <nav class="navbar">
    <div class="container navbar-inner">
      <a href="https://istanakomputer.com/" class="brand">
        <div class="brand-logo">
          <i class="feather icon-award"></i>
        </div>
        <div class="brand-text">
          <h1>Istana Komputer</h1>
          <p>Program Kemitraan &amp; Referral 7%</p>
        </div>
      </a>
      <div>
        <a href="<?= site_url('sewa'); ?>" style="font-size:13px;font-weight:600;color:var(--text-muted);text-decoration:none;margin-right:16px;">
          Formulir Sewa
        </a>
        <a href="<?= esc($google_login_url); ?>" id="btn-nav-login" style="font-size:13px;font-weight:700;color:var(--primary);text-decoration:none;">
          Masuk &rarr;
        </a>
      </div>
    </div>
  </nav>

  <main class="container">
    <!-- Hero Section -->
    <section class="hero">
      <div class="hero-badge">
        <i class="feather icon-percent"></i> Komisi Tunai 7% Setiap Transaksi Deal
      </div>
      <h1 class="hero-title">
        Rekomendasikan Sewa Laptop &amp; Dapatkan <span class="highlight">Komisi 7%</span> Langsung ke Rekening
      </h1>
      <p class="hero-subtitle">
        Cukup masuk dengan akun Google / Gmail Anda untuk mengaktifkan kode referral, link unik, dan barcode khusus. Bagikan ke relasi Anda, saat transaksi sewa disetujui, fee 7% otomatis dicairkan!
      </p>

      <div>
        <a href="<?= esc($google_login_url); ?>" id="btn-hero-google-login" class="btn-google">
          <!-- Official Google SVG -->
          <svg width="22" height="22" viewBox="0 0 48 48">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.08 17.74 9.5 24 9.5z"/>
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.31-8.16 2.31-6.26 0-11.57-3.59-13.46-8.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
          </svg>
          <span>Masuk Cepat dengan Akun Google / Gmail</span>
        </a>
      </div>
      <p class="cta-subtext">
        1-Klik instan tanpa perlu isi formulir pendaftaran. Kode referral &amp; barcode Anda otomatis aktif.
      </p>
    </section>

    <!-- 3 Simple Steps -->
    <section class="benefits-grid">
      <div class="benefit-card">
        <div class="step-number">1</div>
        <h3>Masuk dengan Akun Gmail</h3>
        <p>Gunakan akun Google / Gmail Anda. Sistem secara instan membuat profil mitra Anda lengkap dengan kode unik referral dan rate komisi 7%.</p>
      </div>
      <div class="benefit-card">
        <div class="step-number">2</div>
        <h3>Salin Link atau Tampilkan Barcode</h3>
        <p>Akses dashboard referral untuk menyalin link khusus Anda atau menampilkan barcode/QR code untuk discan langsung oleh calon penyewa laptop.</p>
      </div>
      <div class="benefit-card">
        <div class="step-number">3</div>
        <h3>Terima Pencairan Fee 7%</h3>
        <p>Begitu penyewa deal dan proses sewa berjalan, nominal fee komisi 7% otomatis masuk ke catatan Anda dan langsung ditransfer ke nomor rekening Anda.</p>
      </div>
    </section>

    <!-- Features strip -->
    <section class="features-grid">
      <div class="feat-item">
        <div class="feat-icon"><i class="feather icon-shield"></i></div>
        <span>100% Gratis Tanpa Modal</span>
      </div>
      <div class="feat-item">
        <div class="feat-icon"><i class="feather icon-activity"></i></div>
        <span>Pelacakan Leads Real-time</span>
      </div>
      <div class="feat-item">
        <div class="feat-icon"><i class="feather icon-credit-card"></i></div>
        <span>Pencairan Cepat ke Rekening</span>
      </div>
      <div class="feat-item">
        <div class="feat-icon"><i class="feather icon-check-circle"></i></div>
        <span>Unit Laptop Lengkap &amp; Bergaransi</span>
      </div>
    </section>

    <!-- Simulation Table Card -->
    <section class="sim-card">
      <h2>Simulasi Perhitungan Komisi 7%</h2>
      <p class="subtitle">Estimasi pendapatan fee tunai yang Anda terima berdasarkan nilai transaksi sewa:</p>
      <div style="overflow-x:auto;">
        <table class="table-sim">
          <thead>
            <tr>
              <th>Contoh Kebutuhan Sewa</th>
              <th>Estimasi Nilai Transaksi</th>
              <th>Persentase Fee</th>
              <th>Komisi Bersih Anda</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong>Sewa 1 Unit Laptop Kerja (1 Bulan)</strong></td>
              <td>Rp 1.500.000</td>
              <td>7%</td>
              <td><span class="badge-fee">Rp 105.000</span></td>
            </tr>
            <tr>
              <td><strong>Sewa 5 Unit Laptop Kantor / Operasional</strong></td>
              <td>Rp 7.500.000</td>
              <td>7%</td>
              <td><span class="badge-fee">Rp 525.000</span></td>
            </tr>
            <tr>
              <td><strong>Sewa 10 Unit Laptop Training / Ujian</strong></td>
              <td>Rp 15.000.000</td>
              <td>7%</td>
              <td><span class="badge-fee">Rp 1.050.000</span></td>
            </tr>
            <tr>
              <td><strong>Sewa Pengadaan Korporat / Event Akbar</strong></td>
              <td>Rp 30.000.000</td>
              <td>7%</td>
              <td><span class="badge-fee">Rp 2.100.000</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Bottom CTA Card -->
    <section class="cta-banner">
      <h2>Siap Menghasilkan Pendapatan Tambahan?</h2>
      <p>Bergabunglah dengan puluhan mitra referral Istana Komputer hari ini. Mulai bagikan rekomendasi dan raih komisi 7% tanpa batas transaksi.</p>
      <div>
        <a href="<?= esc($google_login_url); ?>" id="btn-bottom-google-login" class="btn-google">
          <svg width="22" height="22" viewBox="0 0 48 48">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.08 17.74 9.5 24 9.5z"/>
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.31-8.16 2.31-6.26 0-11.57-3.59-13.46-8.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
          </svg>
          <span>Masuk &amp; Dapatkan Link Referral Sekarang</span>
        </a>
      </div>
      <div style="margin-top:20px;">
        <span style="font-size:12.5px;color:#94a3b8;">
          Sudah punya akun staf / ERP? <a href="<?= esc($regular_login_url); ?>" style="color:#60a5fa;text-decoration:none;font-weight:600;">Masuk dengan Email &amp; Password</a>
        </span>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer>
    <div class="container">
      <p>&copy; <?= date('Y'); ?> Istana Komputer. All rights reserved. &bull; <a href="https://istanakomputer.com/">Website Utama</a> &bull; <a href="<?= site_url('sewa'); ?>">Form Sewa Laptop</a></p>
    </div>
  </footer>

</body>
</html>
