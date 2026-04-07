
	// ---- PRESET JS (Edit Modal) ----
	(function() {
		const BASE = '""';
		const CSRF_NAME = '""';

		function getCSRF() {
			return document.querySelector('meta[name="csrf-hash"]')?.content || '""';
		}

		function getCheckedResources() {
			const checked = [];
			document.querySelectorAll('#treeview_m1 input[name="role_resources[]"]:checked, #treeview_m2 input[name="role_resources[]"]:checked, #treeview_m3 input[name="role_resources[]"]:checked').forEach(cb => {
				if (cb.value && cb.value !== '0') checked.push(cb.value);
			});
			return checked.join(',');
		}

		function applyResources(resources) {
			const vals = resources.split(',').map(v => v.trim()).filter(Boolean);
			document.querySelectorAll('#treeview_m1 input[name="role_resources[]"], #treeview_m2 input[name="role_resources[]"], #treeview_m3 input[name="role_resources[]"]').forEach(cb => {
				cb.checked = vals.includes(cb.value);
			});
		}

		function loadPresets(selectEl) {
			fetch(BASE + 'erp/roles/get_presets')
				.then(r => r.json())
				.then(data => {
					selectEl.innerHTML = '<option value="">-- Pilih Preset --</option>';
					data.forEach(p => {
						const opt = document.createElement('option');
						opt.value = p.resources;
						opt.dataset.id = p.id;
						opt.textContent = p.preset_name;
						selectEl.appendChild(opt);
					});
				});
		}

		const sel = document.getElementById('preset_select_edit');
		if (sel) loadPresets(sel);

		document.getElementById('btn_apply_preset_edit')?.addEventListener('click', function() {
			const val = sel?.value;
			if (!val) return toastr.warning('Pilih preset terlebih dahulu');
			applyResources(val);
			toastr.success('Preset diterapkan!');
		});

		document.getElementById('btn_delete_preset_edit')?.addEventListener('click', function() {
			const opt = sel?.options[sel.selectedIndex];
			if (!opt?.dataset?.id) return toastr.warning('Pilih preset yang ingin dihapus');
			if (!confirm('Hapus preset "' + opt.textContent + '"?')) return;
			const body = new URLSearchParams({
				id: opt.dataset.id
			});
			body.append(CSRF_NAME, getCSRF());
			fetch(BASE + 'erp/roles/delete_preset', {
					method: 'POST',
					body
				})
				.then(r => r.json()).then(d => {
					if (d.success) {
						toastr.success('Preset dihapus');
						loadPresets(sel);
					}
				});
		});

		document.getElementById('btn_save_preset_edit')?.addEventListener('click', function() {
			const name = document.getElementById('new_preset_name_edit')?.value?.trim();
			if (!name) return toastr.warning('Masukkan nama preset');
			const resources = getCheckedResources();
			const body = new URLSearchParams({
				preset_name: name,
				resources
			});
			body.append(CSRF_NAME, getCSRF());
			fetch(BASE + 'erp/roles/save_preset', {
					method: 'POST',
					body
				})
				.then(r => r.json()).then(d => {
					if (d.success) {
						toastr.success('Preset disimpan!');
						loadPresets(sel);
						document.getElementById('save_preset_area_edit').style.display = 'none';
					} else toastr.error(d.message);
				});
		});
	})();
