<?php
/**
 * Dialog CRM Lead Modal View
 *
 * @var string $type
 * @var array $lead
 * @var array $categories
 */
$type       = $type ?? '';
$lead       = $lead ?? [];
$categories = $categories ?? [];

if ($type == 'edit') {
    // ----------------------------------------------------
    // EDIT LEAD FORM MODAL
    // ----------------------------------------------------
?>
    <div class="modal-header">
      <h5 class="modal-title"><i class="feather icon-edit mr-1"></i> Edit Data Prospek</h5>
      <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true">&times;</span>
      </button>
    </div>
    <?php $attributes = array('name' => 'edit_lead', 'id' => 'edit_lead_form', 'autocomplete' => 'off');?>
    <?= form_open('erp/crm-leads/edit-lead', $attributes);?>
    <input type="hidden" name="lead_id" value="<?= $lead['lead_id'] ?>">
    <div class="modal-body">
      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Nama Client <span class="text-danger">*</span></label>
            <input class="form-control" name="client_name" type="text" value="<?= esc($lead['client_name']) ?>" required>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Nama Perusahaan / Organisasi</label>
            <input class="form-control" name="company_name" type="text" value="<?= esc($lead['company_name']) ?>">
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Kategori <span class="text-danger">*</span></label>
            <select class="form-control select2-category" name="category_id" required style="width:100%;">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['category_id'] ?>" <?= $lead['category_id'] == $cat['category_id'] ? 'selected' : '' ?>><?= esc($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Nomor HP / WhatsApp</label>
            <input class="form-control" name="contact_number" type="text" pattern="[0-9]*" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '');" value="<?= esc($lead['contact_number']) ?>">
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Email</label>
            <input class="form-control" name="email" type="email" value="<?= esc($lead['email']) ?>">
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Website</label>
            <input class="form-control" name="website" type="text" value="<?= esc($lead['website']) ?>">
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Kota</label>
            <input class="form-control" name="city" type="text" value="<?= esc($lead['city']) ?>">
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Alamat</label>
            <input class="form-control" name="address" type="text" value="<?= esc($lead['address']) ?>">
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Status Lead</label>
            <select class="form-control" name="status">
              <option value="Lead Baru" <?= $lead['status'] === 'Lead Baru' ? 'selected' : '' ?>>Lead Baru</option>
              <option value="Sudah WhatsApp" <?= $lead['status'] === 'Sudah WhatsApp' ? 'selected' : '' ?>>Sudah WhatsApp</option>
              <option value="Menunggu Balasan" <?= $lead['status'] === 'Menunggu Balasan' ? 'selected' : '' ?>>Menunggu Balasan</option>
              <option value="Follow Up" <?= $lead['status'] === 'Follow Up' ? 'selected' : '' ?>>Follow Up</option>
              <option value="Penawaran" <?= $lead['status'] === 'Penawaran' ? 'selected' : '' ?>>Penawaran</option>
              <option value="Negosiasi" <?= $lead['status'] === 'Negosiasi' ? 'selected' : '' ?>>Negosiasi</option>
              <option value="Deal" <?= $lead['status'] === 'Deal' ? 'selected' : '' ?>>Deal</option>
              <option value="Tidak Deal" <?= $lead['status'] === 'Tidak Deal' ? 'selected' : '' ?>>Tidak Deal</option>
            </select>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Jadwal Follow Up Berikutnya</label>
            <input class="form-control" name="next_followup" type="date" value="<?= $lead['next_followup'] ?>">
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="font-weight-bold">Lead Score (%)</label>
            <input class="form-control" name="lead_score" type="number" min="0" max="100" value="<?= $lead['lead_score'] ?>">
          </div>
        </div>
        <div class="col-md-12">
          <div class="form-group">
            <label class="font-weight-bold">Catatan Prospek</label>
            <textarea class="form-control" name="notes" rows="2"><?= esc($lead['notes']) ?></textarea>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
      <button type="submit" class="btn btn-primary">Perbarui Prospek</button>
    </div>
    <?= form_close(); ?>

    <script type="text/javascript">
      $(document).ready(function(){
        $(".select2-category").select2({
          dropdownParent: $('.edit-modal-data'),
          width: '100%'
        });

        $("#edit_lead_form").submit(function(e){
          e.preventDefault();
          var obj = $(this);
          $.ajax({
            url: obj.attr('action'),
            type: 'POST',
            data: obj.serialize(),
            success: function(JSON){
              if(JSON.error) {
                toastr.error(JSON.error);
                if (JSON.csrf_hash) {
                  $('input[name="csrf_token"]').val(JSON.csrf_hash);
                }
                Ladda.stopAll();
              } else {
                $('.edit-modal-data').modal('hide');
                toastr.success(JSON.result);
                if (JSON.csrf_hash) {
                  $('input[name="csrf_token"]').val(JSON.csrf_hash);
                }
                Ladda.stopAll();
                // Reload datatable and counts
                if (typeof window.xin_table !== 'undefined') {
                  window.xin_table.api().ajax.reload();
                } else {
                  location.reload();
                }
              }
            },
            error: function() {
              toastr.error("Terjadi kesalahan pada server.");
              Ladda.stopAll();
            }
          });
        });
      });
    </script>
<?php
} else if ($type == 'view') {
    // ----------------------------------------------------
    // VIEW LEAD DETAILS & TIMELINE & AI MODAL
    // ----------------------------------------------------
?>
    <div class="modal-header">
      <h5 class="modal-title"><i class="feather icon-user mr-1"></i> Profil Lengkap Prospek</h5>
      <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true">&times;</span>
      </button>
    </div>
    <div class="modal-body p-0">
      <!-- Modal Tabs Navigation -->
      <ul class="nav nav-tabs border-bottom px-3 pt-2 bg-light" id="viewLeadTabs" role="tablist">
        <li class="nav-item">
          <a class="nav-link active" id="profile-tab" data-toggle="tab" href="#profile" role="tab" aria-controls="profile" aria-selected="true"><i class="feather icon-align-left mr-1"></i> Profil & Log</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" id="addfollowup-tab" data-toggle="tab" href="#addfollowup" role="tab" aria-controls="addfollowup" aria-selected="false"><i class="feather icon-file-text mr-1"></i> Catat Follow Up Baru</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" id="aico-tab" data-toggle="tab" href="#aico" role="tab" aria-controls="aico" aria-selected="false" style="color: #6f42c1; font-weight: bold;"><i class="feather icon-zap mr-1"></i> AI Co-Pilot & Draft WA</a>
        </li>
      </ul>

      <!-- Tabs Content -->
      <div class="tab-content p-3" id="viewLeadTabsContent">
        
        <!-- Tab 1: Profile & Log History -->
        <div class="tab-pane fade show active" id="profile" role="tabpanel" aria-labelledby="profile-tab">
          <div class="row">
            <!-- Left col: General info -->
            <div class="col-md-5 border-right">
              <h6 class="font-weight-bold text-primary mb-3">Informasi Umum</h6>
              <table class="table table-borderless table-sm mb-0">
                <tr>
                  <td class="font-weight-bold" style="width: 130px;">Nama Client</td>
                  <td>: <?= esc($lead['client_name']) ?></td>
                </tr>
                <tr>
                  <td class="font-weight-bold">Perusahaan</td>
                  <td>: <?= esc($lead['company_name'] ?? '-') ?></td>
                </tr>
                <tr>
                  <td class="font-weight-bold">Kota</td>
                  <td>: <?= esc($lead['city'] ?? '-') ?></td>
                </tr>
                <tr>
                  <td class="font-weight-bold">Alamat</td>
                  <td>: <?= esc($lead['address'] ?? '-') ?></td>
                </tr>
                <tr>
                  <td class="font-weight-bold">Nomor HP</td>
                  <td>: <?= esc($lead['contact_number']) ?></td>
                </tr>
                <tr>
                  <td class="font-weight-bold">Email</td>
                  <td>: <?= esc($lead['email'] ?? '-') ?></td>
                </tr>
                <tr>
                  <td class="font-weight-bold">Website</td>
                  <td>: <?= esc($lead['website'] ?? '-') ?></td>
                </tr>
                <tr>
                  <td class="font-weight-bold">Status Saat Ini</td>
                  <td>: <span class="badge badge-light-primary"><?= esc($lead['status']) ?></span></td>
                </tr>
                <tr>
                  <td class="font-weight-bold">Next Follow Up</td>
                  <td>: <?= $lead['next_followup'] ? date('d M Y', strtotime($lead['next_followup'])) : '<span class="text-muted">-</span>' ?></td>
                </tr>
                <tr>
                  <td class="font-weight-bold">Skor Potensi</td>
                  <td>: <span class="font-weight-bold text-success"><?= $lead['lead_score'] ?>%</span></td>
                </tr>
              </table>
              
              <div class="card mt-3 bg-light border-0">
                <div class="card-body p-2 text-xs">
                  <div class="font-weight-bold mb-1">Catatan Tambahan:</div>
                  <div class="text-muted"><?= nl2br(esc($lead['notes'] ?? 'Tidak ada catatan.')) ?></div>
                </div>
              </div>

              <?php if (!empty($lead['ai_summary'])): ?>
                <div class="card mt-3 bg-light-purple border-0" style="border-left: 3px solid #6f42c1 !important;">
                  <div class="card-body p-2 text-xs">
                    <div class="font-weight-bold mb-1 text-purple"><i class="feather icon-cpu"></i> Ringkasan Analisis AI:</div>
                    <div class="text-dark font-italic">"<?= esc($lead['ai_summary']) ?>"</div>
                  </div>
                </div>
              <?php endif; ?>
            </div>

            <!-- Right col: Follow-up logs history timeline -->
            <div class="col-md-7">
              <h6 class="font-weight-bold text-primary mb-3">Timeline Riwayat Follow Up</h6>
              <div class="timeline" style="max-height: 380px; overflow-y: auto; padding-right: 8px;">
                <?php if (empty($followups)): ?>
                  <div class="text-center text-muted py-4">Belum ada riwayat interaksi/follow-up untuk prospek ini.</div>
                <?php else: ?>
                  <?php foreach ($followups as $fl): ?>
                    <div class="mb-3 pb-2 border-bottom text-sm">
                      <div class="d-flex justify-content-between mb-1">
                        <span class="font-weight-bold text-dark"><?= esc($fl['first_name'] . ' ' . $fl['last_name']) ?></span>
                        <small class="text-muted"><?= date('d M Y H:i', strtotime($fl['created_at'])) ?></small>
                      </div>
                      <div class="text-muted mb-1"><?= nl2br(esc($fl['notes'])) ?></div>
                      <div class="d-flex justify-content-between text-xs font-italic">
                        <span>Status Update: <span class="badge badge-light-secondary"><?= esc($fl['status_updated']) ?></span></span>
                        <?php if ($fl['next_followup']): ?>
                          <span>Jadwal Berikutnya: <b><?= date('d M Y', strtotime($fl['next_followup'])) ?></b></span>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Tab 2: Log New Follow-up interaction -->
        <div class="tab-pane fade" id="addfollowup" role="tabpanel" aria-labelledby="addfollowup-tab">
          <?php $attributes = array('name' => 'add_followup', 'id' => 'add_followup_form', 'autocomplete' => 'off');?>
          <?= form_open('erp/crm-leads/add-followup', $attributes);?>
          <input type="hidden" name="lead_id" value="<?= $lead['lead_id'] ?>">
          <div class="form-group">
            <label class="font-weight-bold">Catatan Interaksi / Hasil Pembicaraan <span class="text-danger">*</span></label>
            <textarea class="form-control" name="notes" placeholder="Tulis catatan lengkap hasil pembicaraan..." rows="3" required></textarea>
          </div>
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold">Status Terbaru Prospek <span class="text-danger">*</span></label>
                <select class="form-control" name="status" required>
                  <option value="Lead Baru" <?= $lead['status'] === 'Lead Baru' ? 'selected' : '' ?>>Lead Baru</option>
                  <option value="Sudah WhatsApp" <?= $lead['status'] === 'Sudah WhatsApp' ? 'selected' : '' ?>>Sudah WhatsApp</option>
                  <option value="Menunggu Balasan" <?= $lead['status'] === 'Menunggu Balasan' ? 'selected' : '' ?>>Menunggu Balasan</option>
                  <option value="Follow Up" <?= $lead['status'] === 'Follow Up' ? 'selected' : '' ?>>Follow Up</option>
                  <option value="Penawaran" <?= $lead['status'] === 'Penawaran' ? 'selected' : '' ?>>Penawaran</option>
                  <option value="Negosiasi" <?= $lead['status'] === 'Negosiasi' ? 'selected' : '' ?>>Negosiasi</option>
                  <option value="Deal" <?= $lead['status'] === 'Deal' ? 'selected' : '' ?>>Deal</option>
                  <option value="Tidak Deal" <?= $lead['status'] === 'Tidak Deal' ? 'selected' : '' ?>>Tidak Deal</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label class="font-weight-bold">Jadwal Hubungi Berikutnya</label>
                <input class="form-control" name="next_followup" type="date">
              </div>
            </div>
          </div>
          <div class="form-group mb-0">
            <div class="custom-control custom-checkbox">
              <input type="checkbox" class="custom-control-input" id="ai_summary_trigger" name="ai_summary_trigger" value="1" checked>
              <label class="custom-control-label text-purple font-weight-bold" for="ai_summary_trigger"><i class="feather icon-cpu"></i> Aktifkan Ringkasan AI Otomatis untuk Catatan ini</label>
            </div>
          </div>
          <div class="text-right mt-3">
            <button type="submit" class="btn btn-primary waves-effect waves-light"><i class="feather icon-check-square"></i> Simpan Catatan Follow Up</button>
          </div>
          <?= form_close(); ?>
        </div>

        <!-- Tab 3: AI Co-Pilot & WhatsApp drafts -->
        <div class="tab-pane fade" id="aico" role="tabpanel" aria-labelledby="aico-tab">
          <div class="alert alert-light-purple border-0">
            <h6><i class="feather icon-cpu text-purple mr-1"></i> CRM AI Co-Pilot</h6>
            <p class="mb-0 text-sm">Gunakan kecerdasan buatan untuk menyusun pesan penawaran WhatsApp personal secara otomatis atau menilai kualitas potensi prospek.</p>
          </div>
          
          <div class="row">
            <!-- AI Scoring -->
            <div class="col-md-6 mb-3">
              <div class="card bg-light border-0 h-100">
                <div class="card-body p-3">
                  <h6 class="font-weight-bold text-dark mb-2">Lead Scoring AI</h6>
                  <p class="text-muted text-xs">Menganalisis profil prospek dan catatan interaksi untuk menghitung potensi keberhasilan penjualan.</p>
                  <button type="button" class="btn btn-sm btn-outline-purple waves-effect" id="btn_ai_score" data-lead_id="<?= $lead['lead_id'] ?>"><i class="feather icon-bar-chart-2"></i> Hitung Skor Prospek</button>
                  <div id="ai_score_loading" class="text-purple mt-2 text-xs font-weight-bold d-none"><i class="fas fa-spinner fa-spin mr-1"></i> AI sedang menganalisis...</div>
                  <div id="ai_score_result" class="mt-2 text-sm d-none">
                    <span class="font-weight-bold">Skor: <span id="score_num" class="text-success h5 font-weight-bold">0</span>%</span><br>
                    <small class="text-muted font-italic" id="score_reason"></small>
                  </div>
                </div>
              </div>
            </div>

            <!-- AI Message Draft -->
            <div class="col-md-6 mb-3">
              <div class="card bg-light border-0 h-100">
                <div class="card-body p-3">
                  <h6 class="font-weight-bold text-dark mb-2">Draft WA Penawaran AI</h6>
                  <p class="text-muted text-xs">Menyusun draf pesan pembuka WhatsApp penawaran rental laptop/IT secara otomatis sesuai dengan profil klien.</p>
                  <button type="button" class="btn btn-sm btn-outline-purple waves-effect" id="btn_ai_draft" data-lead_id="<?= $lead['lead_id'] ?>"><i class="feather icon-zap"></i> Susun Draft Pesan WA</button>
                  <div id="ai_draft_loading" class="text-purple mt-2 text-xs font-weight-bold d-none"><i class="fas fa-spinner fa-spin mr-1"></i> AI sedang merumuskan draf...</div>
                </div>
              </div>
            </div>

            <!-- Display Draft message -->
            <div class="col-md-12">
              <div class="form-group mb-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <label class="font-weight-bold text-xs text-uppercase text-muted m-0">
                    <i class="fab fa-whatsapp text-success mr-1"></i> Draft Pesan WhatsApp
                  </label>
                  <span class="badge badge-light-primary" style="font-size: 0.75rem;"><i class="feather icon-cpu mr-1"></i> AI Generator</span>
                </div>
                
                <!-- Topic Selection Bar for Single Lead -->
                <div class="p-2 mb-2 bg-light rounded border">
                  <div class="row align-items-center">
                    <div class="col-md-6 mb-1 mb-md-0">
                      <label class="text-xs text-muted mb-1 font-weight-bold">Pilih Topik / Pesan Dasar:</label>
                      <select id="ai_topic_select" class="form-control form-control-sm">
                        <option value="sapaan_awal">Penyapaan Awal & Perkenalan</option>
                        <option value="penawaran_rental" selected>Penawaran Rental Laptop / IT</option>
                        <option value="followup_penawaran">Follow Up Penawaran yang Lalu</option>
                        <option value="promo_khusus">Informasikan Promo / Benefit IT</option>
                        <option value="custom">Topik / Intensi Khusus...</option>
                      </select>
                    </div>
                    <div class="col-md-6 mb-1 mb-md-0 d-none" id="custom_topic_wrapper">
                      <label class="text-xs text-muted mb-1 font-weight-bold">Tulis Topik Khusus:</label>
                      <input type="text" id="ai_custom_topic" class="form-control form-control-sm" placeholder="Contoh: Penawaran sewa PC event 3 hari...">
                    </div>
                    <div class="col-md-12 mt-2 text-right">
                      <button type="button" class="btn btn-sm btn-primary waves-effect waves-light" id="btn_ai_draft" data-lead_id="<?= $lead['lead_id'] ?>">
                        <i class="feather icon-cpu mr-1"></i> Generasi Pesan AI Unik
                      </button>
                    </div>
                  </div>
                </div>

                <div id="ai_draft_loading" class="d-none text-center my-2 text-primary">
                  <span class="spinner-border spinner-border-sm mr-1" role="status"></span>
                  <small>AI sedang merumuskan kalimat unik untuk <strong><?= esc($lead['client_name']) ?></strong>...</small>
                </div>

                <textarea class="form-control text-sm" id="wa_draft_area" rows="6" placeholder="Draft pesan penawaran..."><?= esc($lead['ai_draft_message'] ?? "Halo Kak " . $lead['client_name'] . " dari " . ($lead['company_name'] ?? 'Perusahaan') . ",\n\nPerkenalkan saya dari Tim Istana Komputer. Kami ingin menanyakan perihal kebutuhan IT, rental laptop, atau program pengadaan yang bisa kami bantu kerja samakan. Terima kasih.") ?></textarea>
              </div>
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted"><i class="fas fa-info-circle text-info mr-1"></i> Pesan diformulasikan secara unik & personal per client oleh AI.</small>
                <div>
                  <button type="button" class="btn btn-sm btn-outline-secondary mr-1" id="btn_save_wa_draft" data-lead_id="<?= $lead['lead_id'] ?>">
                    <i class="feather icon-save mr-1"></i> Simpan Draft
                  </button>
                  <a href="javascript:void(0)" onclick="if(typeof openCrmWaTab === 'function'){ openCrmWaTab('<?= site_url('erp/crm-leads/send-wa/'.$lead['lead_id']) ?>?use_draft=1'); } else { window.open('<?= site_url('erp/crm-leads/send-wa/'.$lead['lead_id']) ?>?use_draft=1', 'crm_wa_chat_window'); }" id="btn_send_wa_link" class="btn btn-sm btn-success waves-effect waves-light">
                    <i class="fab fa-whatsapp mr-1"></i> Chat WhatsApp Sekarang
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
    <div class="modal-footer bg-light">
      <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
    </div>

    <!-- Page Specific Script for AJAX view Details -->
    <script type="text/javascript">
      $(document).ready(function(){
        // Toggle custom topic input
        $("#ai_topic_select").change(function(){
          if ($(this).val() === 'custom') {
            $("#custom_topic_wrapper").removeClass('d-none');
          } else {
            $("#custom_topic_wrapper").addClass('d-none');
          }
        });

        // Form submit for follow-up
        $("#add_follow_up_form").submit(function(e){
          e.preventDefault();
          var obj = $(this);
          $.ajax({
            url: obj.attr('action'),
            type: 'POST',
            data: obj.serialize(),
            success: function(JSON){
              if(JSON.error) {
                toastr.error(JSON.error);
                if (JSON.csrf_hash) {
                  $('input[name="csrf_token"]').val(JSON.csrf_hash);
                }
                Ladda.stopAll();
              } else {
                $('.view-modal-data').modal('hide');
                toastr.success(JSON.result);
                if (JSON.csrf_hash) {
                  $('input[name="csrf_token"]').val(JSON.csrf_hash);
                }
                Ladda.stopAll();
                if (typeof window.xin_table !== 'undefined') {
                  window.xin_table.api().ajax.reload();
                } else {
                  location.reload();
                }
              }
            },
            error: function() {
              toastr.error("Terjadi kesalahan pada server.");
              Ladda.stopAll();
            }
          });
        });

        // Save Draft Manual
        $("#btn_save_wa_draft").click(function(){
          var lead_id = $(this).data('lead_id');
          var msg = $("#wa_draft_area").val();
          $.ajax({
            url: main_url + 'crm-leads/save-wa-draft',
            type: 'POST',
            data: { lead_id: lead_id, ai_draft_message: msg },
            success: function(res){
              if (res.success) {
                toastr.success("Draft WhatsApp berhasil disimpan!");
              } else {
                toastr.error(res.error || "Gagal menyimpan draft.");
              }
            }
          });
        });

        // Trigger AI draft message with Topic
        $("#btn_ai_draft").click(function(){
          var lead_id = $(this).data('lead_id');
          var topic = $("#ai_topic_select").val();
          var custom_topic = $("#ai_custom_topic").val();
          $("#ai_draft_loading").removeClass('d-none');
          $.ajax({
            url: main_url + 'crm-leads/ai-generate-draft',
            type: 'POST',
            data: { lead_id: lead_id, topic: topic, custom_topic: custom_topic },
            success: function(res){
              $("#ai_draft_loading").addClass('d-none');
              if (res.success) {
                $("#wa_draft_area").val(res.draft);
                toastr.success("Pesan variasi unik berhasil disusun oleh AI!");
              } else {
                toastr.error(res.error || "Gagal menyusun draft.");
              }
            },
            error: function(){
              $("#ai_draft_loading").addClass('d-none');
              toastr.error("Gagal terhubung dengan server AI.");
            }
          });
        });

        // Trigger AI score
        $("#btn_ai_score").click(function(){
          var lead_id = $(this).data('lead_id');
          $("#ai_score_loading").removeClass('d-none');
          $("#ai_score_result").addClass('d-none');
          $.ajax({
            url: main_url + 'crm-leads/ai-generate-score',
            type: 'POST',
            data: { lead_id: lead_id },
            success: function(res){
              $("#ai_score_loading").addClass('d-none');
              if (res.success) {
                $("#score_num").text(res.score);
                $("#score_reason").text(res.reason);
                $("#ai_score_result").removeClass('d-none');
                toastr.success("Skoring prospek selesai!");
              } else {
                toastr.error(res.error || "Gagal melakukan scoring.");
              }
            }
          });
        });
      });
    </script>
<?php
}
?>
