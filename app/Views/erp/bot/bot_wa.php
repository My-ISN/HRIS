<?php
$cfg       = $config;
$botActive = !empty($cfg['bot_active']);
$provider  = $cfg['provider'] ?? 'groq';
$trialMode = !empty($cfg['trial_mode']);
$trialNums = $cfg['trial_numbers'] ?? [];
$trialStr  = implode("\n", $trialNums);
$systemPrompt  = $cfg['system_prompt'] ?? 'Kamu adalah asisten WhatsApp untuk bisnis sewa laptop. Jawab singkat, ramah, dalam bahasa Indonesia.\n\nJika tidak tahu, arahkan ke admin 081210846420.';
$blacklistNums = $cfg['blacklist_numbers'] ?? [];
$blacklistStr  = implode("\n", $blacklistNums);
$autoAskReview = isset($cfg['auto_ask_review']) ? (bool)$cfg['auto_ask_review'] : true;
$reviewUrl     = !empty($cfg['review_url']) ? $cfg['review_url'] : 'https://share.google/VQyiuELggZAzZ8kJD';
?>
<!-- DEBUG: <?= isset($debug_path) ? esc($debug_path) : 'no debug' ?> -->
<!-- trial_mode raw: <?= isset($cfg['trial_mode']) ? var_export($cfg['trial_mode'], true) : 'NOT SET' ?> -->

<div class="row">
  <div class="col-md-12">

    <!-- Status Card -->
    <div class="card mb-3">
      <div class="card-body d-flex align-items-center justify-content-between py-3">
        <div class="d-flex align-items-center">
          <div id="bot-status-icon" class="rounded-circle mr-3 d-flex align-items-center justify-content-center"
            style="width:52px;height:52px;background:<?= $botActive ? '#1dc9b7' : '#fd397a' ?>;transition:background .3s;">
            <i class="fab fa-whatsapp" style="font-size:26px;color:#fff;"></i>
          </div>
          <div>
            <h5 class="mb-0 font-weight-bold">WhatsApp Bot</h5>
            <span id="bot-status-label" class="badge <?= $botActive ? 'badge-success' : 'badge-danger' ?>" style="font-size:13px;">
              <?= $botActive ? '🟢 AKTIF' : '🔴 MATI' ?>
            </span>
            <?php if ($trialMode): ?>
              <span class="badge badge-warning ml-1" style="font-size:12px;">🧪 TRIAL MODE</span>
            <?php endif; ?>
            <?php if (!empty($cfg['updated_at'])): ?>
              <small class="text-muted d-block">Terakhir diperbarui: <?= $cfg['updated_at'] ?></small>
            <?php endif; ?>
          </div>
        </div>
        <div>
          <label class="d-flex align-items-center mb-0" style="cursor:pointer;gap:10px;">
            <span class="font-weight-bold" style="font-size:14px;">OFF</span>
            <div class="custom-control custom-switch" style="transform:scale(1.5);margin:0 8px;">
              <input type="checkbox" class="custom-control-input" id="bot-toggle" <?= $botActive ? 'checked' : '' ?>>
              <label class="custom-control-label" for="bot-toggle"></label>
            </div>
            <span class="font-weight-bold" style="font-size:14px;">ON</span>
          </label>
        </div>
      </div>
      <?php if (!($config_writable ?? true)): ?>
        <div class="alert alert-warning mx-3 mb-3 py-2">
          <i class="feather icon-alert-triangle"></i>
          <strong>Perhatian:</strong> File <code>bot_config.json</code> tidak bisa ditulis. Cek permission folder <code>bot/</code>.
        </div>
      <?php endif; ?>
    </div>

    <div class="card mb-3 border-info">
      <div class="card-header bg-light">
        <h5 class="mb-0"><i class="feather icon-message-circle mr-2"></i>Kontrol Percakapan WhatsApp</h5>
      </div>
      <div class="card-body">
        <p class="mb-2">Status pelanggan disimpan per nomor. Bot tidak akan aktif kembali hanya karena pelanggan mengirim pesan baru.</p>
        <ul class="mb-0">
          <li><code>status 628xxxxxxxxxx</code> — periksa status percakapan dan emosi terakhir.</li>
          <li><code>pause 628xxxxxxxxxx</code> — hentikan balasan otomatis dan tandai untuk diambil alih admin.</li>
          <li><code>play 628xxxxxxxxxx</code> — aktifkan kembali bot secara sengaja setelah admin selesai menangani percakapan.</li>
        </ul>
        <small class="text-muted d-block mt-2">Kirim perintah dari akun WhatsApp bisnis/admin yang terhubung ke webhook.</small>
      </div>
    </div>

    <!-- Trial Mode Card -->
    <div class="card mb-3 border-<?= $trialMode ? 'warning' : 'secondary' ?>">
      <div class="card-header d-flex align-items-center justify-content-between" style="background:<?= $trialMode ? '#fff8e1' : '#f8f9fa' ?>">
        <h5 class="mb-0">
          <i class="feather icon-shield mr-2"></i>
          🧪 Trial Mode — Whitelist Nomor
        </h5>
        <label class="d-flex align-items-center mb-0" style="cursor:pointer;gap:8px;">
          <span class="text-muted" style="font-size:13px;">OFF</span>
          <div class="custom-control custom-switch" style="transform:scale(1.3);margin:0 6px;">
            <input type="checkbox" class="custom-control-input" id="trial-toggle" <?= $trialMode ? 'checked' : '' ?>>
            <label class="custom-control-label" for="trial-toggle"></label>
          </div>
          <span class="text-muted" style="font-size:13px;">ON</span>
        </label>
      </div>
      <div class="card-body">
        <div class="alert alert-info py-2 mb-3">
          <i class="feather icon-info mr-1"></i>
          <strong>Trial Mode ON:</strong> Bot hanya merespons nomor yang ada di daftar whitelist. Nomor lain diabaikan.
          Gunakan ini untuk uji coba sebelum bot dibuka ke publik.
        </div>
        <div id="trial-numbers-section" style="display:<?= $trialMode ? 'block' : 'none' ?>;">
          <div class="form-group mb-2">
            <label class="font-weight-bold">Nomor WhatsApp yang diizinkan (satu per baris)</label>
            <textarea id="trial-numbers-input" class="form-control" rows="5"
              placeholder="628953843144167&#10;6281234567890&#10;..."
              style="font-family:monospace;font-size:13px;"><?= esc($trialStr) ?></textarea>
            <small class="text-muted">
              Format: <strong>628xxxx</strong> (tanpa +, tanpa spasi). Contoh: <code>628953843144167</code>
            </small>
          </div>
          <!-- Quick add -->
          <div class="input-group mb-2" style="max-width:400px;">
            <input type="text" id="quick-add-number" class="form-control" placeholder="Tambah nomor cepat: 628xxx">
            <div class="input-group-append">
              <button class="btn btn-outline-success" id="btn-quick-add" type="button">
                <i class="feather icon-plus"></i> Tambah
              </button>
            </div>
          </div>
          <button class="btn btn-warning btn-sm" id="btn-save-trial">
            <i class="feather icon-save mr-1"></i> Simpan Whitelist
          </button>
        </div>
        <div id="trial-off-msg" style="display:<?= $trialMode ? 'none' : 'block' ?>;">
          <span class="text-muted"><i class="feather icon-globe mr-1"></i> Bot merespons <strong>semua nomor</strong>. Aktifkan Trial Mode untuk membatasi.</span>
        </div>
      </div>
    </div>


    <!-- Blacklist Card -->
    <div class="card mb-3 border-danger">
      <div class="card-header d-flex align-items-center justify-content-between" style="background:#fff5f5;">
        <h5 class="mb-0">
          <i class="feather icon-slash mr-2 text-danger"></i>
          🚫 Blacklist — Nomor yang Tidak Dibalas Bot
        </h5>
        <span class="badge badge-danger" style="font-size:12px;"><?= count($blacklistNums) ?> nomor</span>
      </div>
      <div class="card-body">
        <div class="alert alert-warning py-2 mb-3">
          <i class="feather icon-info mr-1"></i>
          <strong>Blacklist:</strong> Nomor di daftar ini akan <strong>diabaikan sepenuhnya</strong> oleh bot — tidak dibalas, tidak diproses.
          Cocok untuk nomor internal, supplier, atau nomor yang tidak perlu direspons AI.
        </div>
        <div class="form-group mb-2">
          <label class="font-weight-bold">Nomor yang diabaikan bot (satu per baris)</label>
          <textarea id="blacklist-numbers-input" class="form-control" rows="5"
            placeholder="628953843144167&#10;6281234567890&#10;..."
            style="font-family:monospace;font-size:13px;"><?= esc($blacklistStr) ?></textarea>
          <small class="text-muted">
            Format: <strong>628xxxx</strong> (tanpa +, tanpa spasi). Cocokkan 9 digit terakhir otomatis.
          </small>
        </div>
        <!-- Quick add -->
        <div class="input-group mb-2" style="max-width:400px;">
          <input type="text" id="blacklist-quick-add" class="form-control" placeholder="Tambah nomor: 628xxx atau 08xxx">
          <div class="input-group-append">
            <button class="btn btn-outline-danger" id="btn-blacklist-add" type="button">
              <i class="feather icon-plus"></i> Tambah
            </button>
          </div>
        </div>
        <button class="btn btn-danger btn-sm" id="btn-save-blacklist">
          <i class="feather icon-save mr-1"></i> Simpan Blacklist
        </button>
        <small class="text-muted ml-2">Perubahan langsung aktif setelah disimpan.</small>
      </div>
    </div>

    <!-- Suruh Review Card -->
    <div class="card mb-3 border-<?= $autoAskReview ? 'success' : 'secondary' ?>">
      <div class="card-header d-flex align-items-center justify-content-between" style="background:<?= $autoAskReview ? '#f0fdf4' : '#f8f9fa' ?>;">
        <h5 class="mb-0">
          <i class="feather icon-star mr-2 text-warning"></i>
          ⭐ Fitur Suruh Review Bot (Minta Ulasan Pelanggan)
        </h5>
        <label class="d-flex align-items-center mb-0" style="cursor:pointer;gap:8px;">
          <span class="text-muted" style="font-size:13px;">OFF</span>
          <div class="custom-control custom-switch" style="transform:scale(1.3);margin:0 6px;">
            <input type="checkbox" class="custom-control-input" id="review-toggle" <?= $autoAskReview ? 'checked' : '' ?>>
            <label class="custom-control-label" for="review-toggle"></label>
          </div>
          <span class="text-muted" style="font-size:13px;">ON</span>
        </label>
      </div>
      <div class="card-body">
        <div class="alert alert-info py-2 mb-3">
          <i class="feather icon-info mr-1"></i>
          <strong>Suruh Review Otomatis:</strong> Ketika aktif, bot secara sopan mengajak pelanggan memberi ulasan (tanpa meminta bintang tertentu, tanpa hadiah) saat transaksi/sewa selesai, laptop diterima/dikembalikan, atau pelanggan menyampaikan ucapan terima kasih.
        </div>
        <div class="form-group mb-3">
          <label class="font-weight-bold">Link Ulasan / Review (Google Review)</label>
          <input type="url" id="review-url-input" class="form-control" value="<?= esc($reviewUrl) ?>" placeholder="https://share.google/VQyiuELggZAzZ8kJD">
          <small class="text-muted">Link ini akan otomatis dikirimkan bot saat mengajak pelanggan mengisi ulasan/review.</small>
        </div>
        <button class="btn btn-success btn-sm" id="btn-save-review">
          <i class="feather icon-save mr-1"></i> Simpan Pengaturan Review
        </button>
        <span class="badge badge-success ml-2 py-1 px-2" id="badge-review-status" style="display:<?= $autoAskReview ? 'inline-block' : 'none' ?>;">
          <i class="feather icon-check mr-1"></i>Suruh Review Aktif
        </span>
      </div>
    </div>

    <!-- Vision & Image Reading Card -->
    <div class="card mb-3 border-primary" style="background:#f8fafc;">
      <div class="card-header d-flex align-items-center justify-content-between" style="background:#f1f5f9;">
        <h5 class="mb-0 text-primary">
          <i class="feather icon-image mr-2"></i>
          📸 Fitur Baca Gambar & Scan Dokumen (Vision & OCR)
        </h5>
        <span class="badge badge-primary" style="font-size:12px;"><i class="feather icon-check-circle mr-1"></i>Aktif Otomatis</span>
      </div>
      <div class="card-body">
        <p class="mb-2 text-dark font-weight-bold">
          Bot WhatsApp dapat membaca teks dari foto maupun gambar hasil scan secara otomatis:
        </p>
        <div class="row">
          <div class="col-md-6">
            <ul class="pl-3 mb-2" style="font-size:13px;color:#334155;">
              <li><strong>Scan / Foto KTP & Dokumen Jaminan:</strong> Bot membaca data identitas pelanggan untuk kelengkapan berkas sewa.</li>
              <li><strong>Foto Spesifikasi Laptop / Layar:</strong> Bot membaca processor, RAM, SSD, dan merekomendasikan unit laptop yang relevan.</li>
            </ul>
          </div>
          <div class="col-md-6">
            <ul class="pl-3 mb-2" style="font-size:13px;color:#334155;">
              <li><strong>Foto Bukti Transfer:</strong> Bot mendeteksi kata kunci perbankan (BCA, Mandiri, BRI, QRIS, dll), menotifikasi admin, dan mem-pause bot untuk konfirmasi manual.</li>
              <li><strong>Foto Pesan Error:</strong> Bot mengenali teks kendala pada layar laptop dan memberikan panduan solutif.</li>
            </ul>
          </div>
        </div>
        <small class="text-muted d-block mt-1">
          <i class="feather icon-cpu mr-1"></i> Ditenagai oleh Hybrid Vision Engine (High-Accuracy OCR Engine + Gemini/OpenAI Vision jika API Key terpasang).
        </small>
      </div>
    </div>

    <!-- System Prompt Card -->
    <div class="card mb-3">
      <div class="card-header">
        <h5 class="mb-0"><i class="feather icon-terminal mr-2"></i>System Prompt Bot</h5>
      </div>
      <div class="card-body">
        <div class="alert alert-info py-2 mb-3">
          <i class="feather icon-info mr-1"></i>
          Instruksi dasar yang diberikan ke AI. Gunakan <code>{knowledge}</code> untuk menyisipkan data knowledge base, dan <code>{customer}</code> untuk info pelanggan.
        </div>
        <div class="form-group mb-2">
          <textarea id="system-prompt-input" name="system_prompt" class="form-control" rows="6"
            style="font-family:monospace;font-size:13px;"><?= esc($systemPrompt) ?></textarea>
        </div>
        <button class="btn btn-info btn-sm" id="btn-save-prompt">
          <i class="feather icon-save mr-1"></i> Simpan System Prompt
        </button>
        <button class="btn btn-outline-secondary btn-sm ml-2" id="btn-reset-prompt">
          <i class="feather icon-refresh-cw mr-1"></i> Reset Default
        </button>
      </div>
    </div>

    <!-- Config Form -->
    <form id="bot-config-form">
      <div class="row">

        <!-- Kolom kiri: Provider & AI -->
        <div class="col-md-7">
          <div class="card">
            <div class="card-header">
              <h5 class="mb-0"><i class="feather icon-cpu mr-2"></i>Konfigurasi AI Provider</h5>
            </div>
            <div class="card-body">

              <div class="form-group">
                <label class="font-weight-bold">Provider Aktif</label>
                <div class="d-flex gap-3" style="gap:12px;">
                  <?php foreach (['groq' => 'Groq (Llama)', 'openai' => 'OpenAI (GPT)', 'gemini' => 'Google Gemini', 'deepseek' => 'DeepSeek'] as $key => $label): ?>
                  <div class="card mb-0 provider-card <?= $provider === $key ? 'border-primary' : '' ?>"
                    style="cursor:pointer;min-width:130px;transition:border .2s;" data-provider="<?= $key ?>">
                    <div class="card-body py-2 px-3 text-center">
                      <input type="radio" name="provider" value="<?= $key ?>" class="d-none provider-radio" <?= $provider === $key ? 'checked' : '' ?>>
                      <?php if ($key === 'groq'): ?>
                        <div style="font-size:22px;">⚡</div>
                      <?php elseif ($key === 'openai'): ?>
                        <div style="font-size:22px;">🤖</div>
                      <?php elseif ($key === 'gemini'): ?>
                        <div style="font-size:22px;">💎</div>
                      <?php elseif ($key === 'deepseek'): ?>
                        <div style="font-size:22px;">🐋</div>
                      <?php endif; ?>
                      <div class="font-weight-bold" style="font-size:12px;"><?= $label ?></div>
                      <?php if ($provider === $key): ?>
                        <span class="badge badge-primary badge-sm">Aktif</span>
                      <?php endif; ?>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <?php foreach (['groq', 'openai', 'gemini', 'deepseek'] as $prov):
                $pcfg = $cfg['providers'][$prov] ?? [];
              ?>
              <div class="provider-settings" id="settings-<?= $prov ?>" style="display:<?= $provider === $prov ? 'block' : 'none' ?>;">
                <hr>
                <div class="form-group">
                  <label>API Key <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input type="password" class="form-control" name="api_key_<?= $prov ?>"
                      id="api_key_<?= $prov ?>"
                      value="<?= esc($pcfg['api_key'] ?? '') ?>"
                      placeholder="Masukkan API Key <?= ucfirst($prov) ?>">
                    <div class="input-group-append">
                      <button type="button" class="btn btn-outline-secondary toggle-eye" data-target="api_key_<?= $prov ?>">
                        <i class="feather icon-eye"></i>
                      </button>
                    </div>
                  </div>
                  <?php if ($prov === 'groq'): ?>
                    <small class="text-muted">Dapatkan di <a href="https://console.groq.com/keys" target="_blank">console.groq.com</a></small>
                  <?php elseif ($prov === 'openai'): ?>
                    <small class="text-muted">Dapatkan di <a href="https://platform.openai.com/api-keys" target="_blank">platform.openai.com</a></small>
                  <?php elseif ($prov === 'gemini'): ?>
                    <small class="text-muted">Dapatkan di <a href="https://aistudio.google.com/app/apikey" target="_blank">aistudio.google.com</a></small>
                  <?php elseif ($prov === 'deepseek'): ?>
                    <small class="text-muted">Dapatkan di <a href="https://platform.deepseek.com/api_keys" target="_blank">platform.deepseek.com</a></small>
                  <?php endif; ?>
                </div>
                <div class="form-group">
                  <label>Model</label>
                  <input type="text" class="form-control" name="model_<?= $prov ?>"
                    value="<?= esc($pcfg['model'] ?? '') ?>"
                    placeholder="Nama model">
                </div>
                <div class="form-group mb-0">
                  <label>Endpoint URL</label>
                  <input type="text" class="form-control" name="endpoint_<?= $prov ?>"
                    value="<?= esc($pcfg['endpoint'] ?? '') ?>"
                    placeholder="https://...">
                </div>
              </div>
              <?php endforeach; ?>

            </div>
          </div>
        </div>

        <!-- Kolom kanan: WhatsApp API Provider -->
        <div class="col-md-5">
          <div class="card">
            <div class="card-header">
              <h5 class="mb-0"><i class="fab fa-whatsapp mr-2"></i>Konfigurasi WhatsApp API</h5>
            </div>
            <div class="card-body">

              <!-- WA Provider Selector -->
              <div class="form-group">
                <label class="font-weight-bold">WhatsApp Provider</label>
                <?php $waProvider = $cfg['wa_provider'] ?? 'wablas'; ?>
                <div class="d-flex" style="gap:8px;flex-wrap:wrap;">
                  <?php foreach (['wablas' => ['label'=>'Wablas','icon'=>'🔵'], 'fonnte' => ['label'=>'Fonnte','icon'=>'🟢'], 'whatsapp_cloud' => ['label'=>'WA Cloud API','icon'=>'☁️']] as $wpKey => $wpInfo): ?>
                  <div class="card mb-0 wa-provider-card <?= $waProvider === $wpKey ? 'border-success' : '' ?>"
                    style="cursor:pointer;min-width:90px;transition:border .2s;" data-wa-provider="<?= $wpKey ?>">
                    <div class="card-body py-2 px-3 text-center">
                      <input type="radio" name="wa_provider" value="<?= $wpKey ?>" class="d-none wa-provider-radio" <?= $waProvider === $wpKey ? 'checked' : '' ?>>
                      <div style="font-size:20px;"><?= $wpInfo['icon'] ?></div>
                      <div class="font-weight-bold" style="font-size:11px;"><?= $wpInfo['label'] ?></div>
                      <?php if ($waProvider === $wpKey): ?><span class="badge badge-success badge-sm">Aktif</span><?php endif; ?>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <!-- Wablas Settings -->
              <div class="wa-provider-settings" id="wa-settings-wablas" style="display:<?= $waProvider === 'wablas' ? 'block' : 'none' ?>;">
                <hr>
                <div class="form-group">
                  <label class="font-weight-bold">Wablas Token <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input type="password" class="form-control" name="wablas_token" id="wablas_token"
                      value="<?= esc($cfg['wablas_token'] ?? '') ?>" placeholder="Token Wablas">
                    <div class="input-group-append">
                      <button type="button" class="btn btn-outline-secondary toggle-eye" data-target="wablas_token">
                        <i class="feather icon-eye"></i>
                      </button>
                    </div>
                  </div>
                </div>
                <div class="form-group">
                  <label class="font-weight-bold">Wablas URL</label>
                  <input type="text" class="form-control" name="wablas_url"
                    value="<?= esc($cfg['wablas_url'] ?? 'https://sby.wablas.com') ?>" placeholder="https://sby.wablas.com">
                  <small class="text-muted">Server Wablas kamu: sby / solo / dll</small>
                </div>
                <div class="form-group mb-0">
                  <label class="font-weight-bold">Nomor HP / No WhatsApp Bot <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text"><i class="feather icon-smartphone"></i></span></div>
                    <input type="text" class="form-control" name="wablas_number" id="wablas_number"
                      value="<?= esc($cfg['wablas_number'] ?? '') ?>"
                      placeholder="628xxxxxxxxxx (nomor WA yang terdaftar di Wablas)">
                  </div>
                  <small class="text-muted">Nomor pengirim — diambil dari device yang terdaftar di Wablas. Format: <code>628xxx</code> tanpa + dan spasi.</small>
                </div>
              </div>

              <!-- Fonnte Settings -->
              <div class="wa-provider-settings" id="wa-settings-fonnte" style="display:<?= $waProvider === 'fonnte' ? 'block' : 'none' ?>;">
                <hr>
                <div class="form-group mb-0">
                  <label class="font-weight-bold">Fonnte Token <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input type="password" class="form-control" name="fonnte_token" id="fonnte_token"
                      value="<?= esc($cfg['fonnte_token'] ?? '') ?>" placeholder="Token dari fonnte.com/devices">
                    <div class="input-group-append">
                      <button type="button" class="btn btn-outline-secondary toggle-eye" data-target="fonnte_token">
                        <i class="feather icon-eye"></i>
                      </button>
                    </div>
                  </div>
                  <small class="text-muted">Dapatkan di <a href="https://fonnte.com/devices" target="_blank">fonnte.com/devices</a></small>
                </div>
              </div>

              <!-- WhatsApp Cloud API Settings -->
              <div class="wa-provider-settings" id="wa-settings-whatsapp_cloud" style="display:<?= $waProvider === 'whatsapp_cloud' ? 'block' : 'none' ?>;">
                <hr>
                <div class="form-group">
                  <label class="font-weight-bold">Access Token <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input type="password" class="form-control" name="wa_cloud_token" id="wa_cloud_token"
                      value="<?= esc($cfg['wa_cloud_token'] ?? '') ?>" placeholder="EAA...token dari Meta">
                    <div class="input-group-append">
                      <button type="button" class="btn btn-outline-secondary toggle-eye" data-target="wa_cloud_token">
                        <i class="feather icon-eye"></i>
                      </button>
                    </div>
                  </div>
                  <small class="text-muted">Dari <a href="https://developers.facebook.com/apps" target="_blank">Meta Developers</a></small>
                </div>
                <div class="form-group">
                  <label class="font-weight-bold">Phone Number ID <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" name="wa_phone_number_id"
                    value="<?= esc($cfg['wa_phone_number_id'] ?? '') ?>" placeholder="Phone Number ID dari Meta">
                </div>
                <div class="form-group mb-0">
                  <label class="font-weight-bold">Verify Token (Webhook)</label>
                  <input type="text" class="form-control" name="wa_verify_token"
                    value="<?= esc($cfg['wa_verify_token'] ?? 'hris2024bot') ?>" placeholder="Token untuk verifikasi webhook">
                  <small class="text-muted">Isi di Meta Developers → Webhooks → Verify Token</small>
                </div>
              </div>

            </div>
          </div>

          <!-- Info -->
          <div class="card mt-3">
            <div class="card-header">
              <h5 class="mb-0"><i class="feather icon-info mr-2"></i>Info</h5>
            </div>
            <div class="card-body py-2">
              <small class="d-block mb-1"><strong>Webhook URL:</strong></small>
              <code style="font-size:11px;word-break:break-all;"><?= base_url() ?>../bot/webhook_wa.php?secret=hris2024bot</code>
              <hr class="my-2">
              <small class="text-muted">
                File config tersimpan di <code>bot/bot_config.json</code><br>
                Bot OFF = semua pesan WA diabaikan otomatis.<br>
                <strong>Trial Mode</strong> = hanya nomor whitelist yang direspons.
              </small>
            </div>
          </div>
        </div>

      </div>

      <!-- Tombol Save -->
      <div class="text-right mt-2 mb-4">
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="feather icon-save mr-1"></i> Simpan Konfigurasi
        </button>
      </div>

    </form>

  </div>
</div>

<script>
$(document).ready(function() {

  // -- Toggle BOT ON/OFF ------------------------------------------------
  $('#bot-toggle').on('change', function() {
    var isOn = $(this).is(':checked');
    $.post('<?= site_url('erp/bot-wa/toggle') ?>', {<?= csrf_token() ?>: '<?= csrf_hash() ?>'}, function(res) {
      if (res.success) {
        var active = res.bot_active;
        $('#bot-status-label')
          .text(active ? '🟢 AKTIF' : '🔴 MATI')
          .removeClass('badge-success badge-danger')
          .addClass(active ? 'badge-success' : 'badge-danger');
        $('#bot-status-icon').css('background', active ? '#1dc9b7' : '#fd397a');
        toastr.success(res.message);
      } else {
        toastr.error(res.error || 'Gagal toggle.');
        $('#bot-toggle').prop('checked', !isOn);
      }
    }, 'json').fail(function() {
      toastr.error('Koneksi gagal.');
      $('#bot-toggle').prop('checked', !isOn);
    });
  });

  // -- Toggle TRIAL MODE ------------------------------------------------
  $('#trial-toggle').on('change', function() {
    var isOn = $(this).is(':checked');
    $('#trial-numbers-section').toggle(isOn);
    $('#trial-off-msg').toggle(!isOn);
    // Auto-save trial mode state
    $.post('<?= site_url('erp/bot-wa/save') ?>', {
      trial_only: '1',
      trial_mode: isOn ? '1' : '0',
      <?= csrf_token() ?>: '<?= csrf_hash() ?>'
    }, function(res) {
      if (res.success) {
        toastr.success(isOn ? '🧪 Trial Mode aktif' : '🌐 Trial Mode dinonaktifkan');
        // Update badge
        if (isOn) {
          if (!$('#trial-badge').length) {
            $('#bot-status-label').after('<span id="trial-badge" class="badge badge-warning ml-1" style="font-size:12px;">🧪 TRIAL MODE</span>');
          }
        } else {
          $('#trial-badge').remove();
        }
      } else {
        toastr.error(res.error || 'Gagal.');
        $('#trial-toggle').prop('checked', !isOn);
      }
    }, 'json');
  });

  // -- Quick add number -------------------------------------------------
  $('#btn-quick-add').on('click', function() {
    var num = $('#quick-add-number').val().trim();
    if (!num) return;
    // Format: strip leading 0, add 62
    num = num.replace(/\D/g, '');
    if (num.startsWith('0')) num = '62' + num.substring(1);
    var current = $('#trial-numbers-input').val().trim();
    var lines = current ? current.split('\n').map(s => s.trim()).filter(Boolean) : [];
    if (lines.includes(num)) {
      toastr.warning('Nomor sudah ada di daftar.');
      return;
    }
    lines.push(num);
    $('#trial-numbers-input').val(lines.join('\n'));
    $('#quick-add-number').val('');
    toastr.info('Nomor ditambahkan. Klik Simpan Whitelist.');
  });

  // -- Enter on quick add -----------------------------------------------
  $('#quick-add-number').on('keypress', function(e) {
    if (e.which === 13) { e.preventDefault(); $('#btn-quick-add').click(); }
  });

  // -- Save whitelist ---------------------------------------------------
  $('#btn-save-trial').on('click', function() {
    var raw = $('#trial-numbers-input').val().trim();
    var numbers = raw ? raw.split('\n').map(function(s) {
      s = s.trim().replace(/\D/g, '');
      if (s.startsWith('0')) s = '62' + s.substring(1);
      return s;
    }).filter(Boolean) : [];

    // Update textarea with formatted numbers
    $('#trial-numbers-input').val(numbers.join('\n'));

    var postData = {
      trial_only: '1',
      trial_mode: $('#trial-toggle').is(':checked') ? '1' : '0',
      trial_numbers_json: JSON.stringify(numbers),
      '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
    };

    $.post('<?= site_url('erp/bot-wa/save') ?>', postData, function(res) {
      if (res.success) {
        toastr.success('✅ Whitelist disimpan. ' + numbers.length + ' nomor terdaftar.');
      } else {
        toastr.error(res.error || 'Gagal menyimpan.');
      }
    }, 'json').fail(function(xhr) {
      toastr.error('Gagal: ' + (xhr.responseJSON?.error || xhr.status));
    });
  });

  // -- Pilih WA provider via card --------------------------------------
  $('.wa-provider-card').on('click', function() {
    var prov = $(this).data('wa-provider');
    $('.wa-provider-card').removeClass('border-success');
    $(this).addClass('border-success');
    $('input[name="wa_provider"]').prop('checked', false);
    $(this).find('.wa-provider-radio').prop('checked', true);
    $('.wa-provider-settings').hide();
    $('#wa-settings-' + prov).show();
  });

  // -- Pilih AI provider via card ------------------------------------------
  $('.provider-card').on('click', function() {
    var prov = $(this).data('provider');
    $('.provider-card').removeClass('border-primary');
    $(this).addClass('border-primary');
    $('input[name="provider"]').prop('checked', false);
    $(this).find('.provider-radio').prop('checked', true);
    $('.provider-settings').hide();
    $('#settings-' + prov).show();
  });

  // -- Show/hide password -----------------------------------------------
  $('.toggle-eye').on('click', function() {
    var target = $('#' + $(this).data('target'));
    var isPass = target.attr('type') === 'password';
    target.attr('type', isPass ? 'text' : 'password');
    $(this).find('i').toggleClass('icon-eye icon-eye-off');
  });

  // -- Save main config -------------------------------------------------
  $('#bot-config-form').on('submit', function(e) {
    e.preventDefault();
    var formData = $(this).serialize();
    formData += '&bot_active=' + ($('#bot-toggle').is(':checked') ? '1' : '0');
    formData += '&<?= csrf_token() ?>=<?= csrf_hash() ?>';
    $.post('<?= site_url('erp/bot-wa/save') ?>', formData, function(res) {
      if (res.success) {
        toastr.success(res.message || 'Konfigurasi disimpan.');
      } else {
        toastr.error(res.error || 'Gagal menyimpan.');
      }
    }, 'json').fail(function() {
      toastr.error('Koneksi gagal.');
    });
  });


  // -- Blacklist: quick add -------------------------------------------
  $('#btn-blacklist-add').on('click', function() {
    var num = $('#blacklist-quick-add').val().trim().replace(/\D/g, '');
    if (!num) return;
    if (num.startsWith('0')) num = '62' + num.substring(1);
    if (!num.startsWith('62')) num = '62' + num;
    var current = $('#blacklist-numbers-input').val().trim();
    var lines = current ? current.split('\n').map(function(s){ return s.trim(); }).filter(Boolean) : [];
    if (lines.includes(num)) { toastr.warning('Nomor sudah ada di blacklist.'); return; }
    lines.push(num);
    $('#blacklist-numbers-input').val(lines.join('\n'));
    $('#blacklist-quick-add').val('');
    toastr.info('Ditambahkan. Klik Simpan Blacklist.');
  });

  $('#blacklist-quick-add').on('keypress', function(e) {
    if (e.which === 13) { e.preventDefault(); $('#btn-blacklist-add').click(); }
  });

  // -- Blacklist: save -------------------------------------------------
  $('#btn-save-blacklist').on('click', function() {
    var raw = $('#blacklist-numbers-input').val().trim();
    var numbers = raw ? raw.split('\n').map(function(s) {
      s = s.trim().replace(/\D/g, '');
      if (s.startsWith('0')) s = '62' + s.substring(1);
      return s;
    }).filter(Boolean) : [];

    $('#blacklist-numbers-input').val(numbers.join('\n'));

    $.post('<?= site_url('erp/bot-wa/save') ?>', {
      blacklist_only: '1',
      blacklist_numbers_json: JSON.stringify(numbers),
      '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
    }, function(res) {
      if (res.success) {
        toastr.success('🚫 Blacklist disimpan. ' + numbers.length + ' nomor diblokir.');
        // Update badge count
        $('.card.border-danger .badge-danger').text(numbers.length + ' nomor');
      } else {
        toastr.error(res.error || 'Gagal menyimpan.');
      }
    }, 'json').fail(function() {
      toastr.error('Koneksi gagal.');
    });
  });

  // -- Save system prompt -----------------------------------------------
  var defaultPrompt = 'Kamu adalah asisten WhatsApp untuk bisnis sewa laptop. Jawab singkat, ramah, dalam bahasa Indonesia.\n\nJika tidak tahu, arahkan ke admin 081210846420.';

  $('#btn-save-prompt').on('click', function() {
    var prompt = $('#system-prompt-input').val().trim();
    if (!prompt) { toastr.warning('System prompt tidak boleh kosong.'); return; }
    $.post('<?= site_url('erp/bot-wa/save') ?>', {
      prompt_only: '1',
      system_prompt: prompt,
      '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
    }, function(res) {
      if (res.success) toastr.success('✅ System prompt disimpan.');
      else toastr.error(res.error || 'Gagal menyimpan.');
    }, 'json');
  });

  $('#btn-reset-prompt').on('click', function() {
    $('#system-prompt-input').val(defaultPrompt);
    toastr.info('Reset ke default. Klik Simpan untuk menyimpan.');
  });

  // -- Save review settings ---------------------------------------------
  $('#btn-save-review').on('click', function() {
    var isEnabled = $('#review-toggle').is(':checked') ? '1' : '0';
    var url = $('#review-url-input').val().trim();
    if (!url) url = 'https://share.google/VQyiuELggZAzZ8kJD';

    var postData = {
      review_only: '1',
      auto_ask_review: isEnabled,
      review_url: url,
      '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
    };

    $.post('<?= site_url('erp/bot-wa/save') ?>', postData, function(res) {
      if (res.success) {
        toastr.success('⭐ ' + (res.message || 'Pengaturan review bot disimpan.'));
        if (isEnabled === '1') {
          $('#badge-review-status').show();
        } else {
          $('#badge-review-status').hide();
        }
      } else {
        toastr.error(res.error || 'Gagal menyimpan.');
      }
    }, 'json').fail(function(xhr) {
      toastr.error('Gagal: ' + (xhr.responseJSON?.error || xhr.status));
    });
  });

  $('#review-toggle').on('change', function() {
    if ($(this).is(':checked')) {
      $('#badge-review-status').show();
    } else {
      $('#badge-review-status').hide();
    }
  });

});
</script>
