function sendPromptToAIAssistant() {
  const prompt = document.getElementById('ai-assistant-prompt').value;
  const userId = document.getElementById('ai-assistant-user-id').value;
  const csrfToken = document.getElementById('csrf-token')?.value;

  if (!prompt.trim()) {
    alert('Masukkan pertanyaan.');
    return;
  }

  fetch('/erp/ai/send', {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-Requested-With": "XMLHttpRequest", // ✅ Tambahkan ini!
      "X-CSRF-TOKEN": csrfToken             // (jika pakai CSRF)
    },
    body: JSON.stringify({
      prompt: prompt,
      user_id: parseInt(userId)
    })
  })
  .then(res => res.json())
  .then(response => {
    console.log("Respons Flowise AI:", response);
    const display = response.response || response.error || '[AI tidak menjawab]';
    document.getElementById('ai-assistant-response').innerText = display;
  })
  .catch(err => {
    console.error('Gagal kirim ke AI:', err);
    document.getElementById('ai-assistant-response').innerText = '[Gagal menghubungi server]';
  });
}
