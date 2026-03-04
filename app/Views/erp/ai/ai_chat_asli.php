<?php
$session = \Config\Services::session();
$usession = $session->get('sup_username');
?>

<div class="card">
  <div class="card-header">
    <h5>AI Assistant</h5>
  </div>
  <div class="card-body">
    <textarea id="ai-assistant-prompt" class="form-control" rows="4" placeholder="Tanyakan sesuatu..."></textarea>
    <input type="hidden" id="ai-assistant-user-id" value="<?= htmlspecialchars($usession['sup_user_id'] ?? 0) ?>">
    <input type="hidden" id="csrf-token" value="<?= csrf_hash() ?>">
    <button class="btn btn-primary mt-2" onclick="sendPromptToAIAssistant()">Kirim</button>
    <hr>
    <pre id="ai-assistant-response" style="white-space: pre-wrap; background: #f8f9fa; padding: 10px; border-radius: 5px;"></pre>
  </div>
</div>

<script src="<?= base_url('module_scripts/ai_chat.js') ?>"></script>