
(function() {
  // Nilai langsung dari PHP karena BASE/CSRF_NAME ada di scope IIFE lain
  const _BASE      = '""';
  const _CSRF_NAME = '""';
  function _getCSRF() {
    return document.querySelector('meta[name="csrf-hash"]')?.content || '""';
  }
  function _getCheckedResources() {
    const checked = [];
    document.querySelectorAll('input[name="role_resources[]"]:checked').forEach(cb => {
      if (cb.value && cb.value !== '0') checked.push(cb.value);
    });
    return checked.join(',');
  }

  const selDialog = document.getElementById('preset_select_edit');

  document.getElementById('btn_edit_preset_edit')?.addEventListener('click', function() {
    const opt = selDialog?.options[selDialog.selectedIndex];
    if (!opt?.dataset?.id) return toastr.warning('Pilih preset yang ingin diedit');
    document.getElementById('edit_preset_id_dialog').value = opt.dataset.id;
    document.getElementById('edit_preset_name_dialog').value = opt.textContent.trim();
    document.getElementById('edit_preset_resources_raw_dialog').value = opt.value || '';
    document.getElementById('edit_preset_resources_info_dialog').textContent = opt.value || '-';
    document.getElementById('edit_use_current_dialog').checked = false;
    $('#modalEditPresetDialog').modal('show');
  });

  document.getElementById('btn_update_preset_dialog')?.addEventListener('click', function() {
    const id         = document.getElementById('edit_preset_id_dialog').value;
    const name       = document.getElementById('edit_preset_name_dialog').value.trim();
    const useCurrent = document.getElementById('edit_use_current_dialog').checked;
    if (!name) return toastr.warning('Nama preset tidak boleh kosong');
    const resources = useCurrent
      ? _getCheckedResources()
      : document.getElementById('edit_preset_resources_raw_dialog').value.trim();
    const body = new URLSearchParams({ preset_id: id, preset_name: name, resources });
    body.append(_CSRF_NAME, _getCSRF());
    fetch(_BASE + 'erp/roles/update_preset', { method: 'POST', body })
      .then(r => r.json()).then(d => {
        if (d.success) {
          toastr.success('Preset diupdate!');
          // Reload dropdown preset
          fetch(_BASE + 'erp/roles/get_presets')
            .then(r => r.json()).then(data => {
              if (!selDialog) return;
              selDialog.innerHTML = '<option value="">-- Pilih Preset --</option>';
              data.forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.resources;
                opt.dataset.id = p.id;
                opt.textContent = p.preset_name;
                selDialog.appendChild(opt);
              });
            });
          $('#modalEditPresetDialog').modal('hide');
        } else {
          toastr.error(d.message || 'Gagal update');
        }
      }).catch(() => toastr.error('Terjadi kesalahan koneksi'));
  });
})();
