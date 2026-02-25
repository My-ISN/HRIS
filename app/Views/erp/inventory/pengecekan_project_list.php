<?php
// File: app/Views/erp/inventory/pengecekan_project_list.php
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;

$session   = \Config\Services::session();
$usession = $session->get('sup_username');

$UsersModel = new UsersModel();
$user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
?>
<div class="row m-b-1 animated fadeInRight">
  <div class="col-md-12">
    <div class="row m-b-1 animated fadeInRight">
      <?php if(in_array('pengecekan_manage', staff_role_resource()) || $user_info['user_type'] === 'company'): ?>
      <div class="col-md-4">
        <div class="card">
          <div class="card-header with-elements">
            <span class="card-header-title mr-2"><strong><?= lang('Main.xin_add_new') ?></strong> <?= lang('Inventory.xin_pengecekan') ?></span>
          </div>
          <div class="card-body">
            <?= form_open('erp/pengecekan/add_pengecekan', ['name'=>'add_pengecekan','id'=>'xin-form','autocomplete'=>'off'], ['type'=>'add_record']); ?>
            <div class="form-group">
              <label for="name"><?= lang('Inventory.xin_pengecekan') ?> <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="name" placeholder="<?= lang('Inventory.xin_pengecekan') ?>">
            </div>
            <div class="form-group form-check">
              <input type="checkbox" class="form-check-input" id="is_done" name="is_done" value="1">
              <label class="form-check-label" for="is_done"><?= lang('Inventory.xin_mark_as_done') ?></label>
            </div>
          </div>
          <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary"><?= lang('Main.xin_save') ?></button>
          </div>
          <?= form_close(); ?>
        </div>
      </div>
      <?php $colmdval = 'col-md-8'; ?>
      <?php else: ?>
      <?php $colmdval = 'col-md-12'; ?>
      <?php endif; ?>
      <div class="<?= $colmdval ?>">
  <div class="card user-profile-list">
    <div class="card-header with-elements">
      <span class="card-header-title mr-2">
        <strong><?= lang('Main.xin_list_all') ?></strong> <?= lang('Inventory.xin_pengecekan') ?>
      </span>
    </div>
    <div class="card-body">
      <div class="box-datatable table-responsive">
        <table class="table table-striped table-bordered">
          <thead>
            <tr>
              <th><?= lang('Inventory.xin_pengecekan') ?></th>
              <th><?= lang('Main.xin_created_at') ?></th>
              <th><?= lang('Inventory.xin_status') ?></th>
              <th style="display:none;">ID</th>
            </tr>
          </thead>
          <tbody id="pengecekan-body"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tableBody = document.getElementById('pengecekan-body');
    
    // Load data utama
    function loadPengecekan() {
        fetch('<?= site_url("erp/pengecekan/pengecekan_list") ?>')
            .then(response => {
                if(!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                tableBody.innerHTML = data.data.map(row => `
                    <tr>
                        <td>${row[0]}</td>
                        <td>${row[1]}</td>
                        <td>${row[2]}</td>
                        <td style="display:none;">${row[3]}</td>
                    </tr>
                `).join('');
                initEventHandlers();
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Gagal memuat data');
            });
    }

    // Handle edit
    function handleEdit(id) {
        fetch(`<?= site_url('erp/pengecekan/read_pengecekan') ?>?field_id=${id}`)
            .then(response => {
                if(!response.ok) throw new Error('Network response was not ok');
                return response.text();
            })
            .then(html => {
                const modalContainer = document.createElement('div');
                modalContainer.innerHTML = html;
                document.body.appendChild(modalContainer);
                
                const modalElement = modalContainer.querySelector('.modal');
                if(!modalElement) throw new Error('Modal element not found');
                
                const editModal = new bootstrap.Modal(modalElement);
                editModal.show();

                // Handle form submit
                const form = modalContainer.querySelector('#update_pengecekan');
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    
                    fetch(this.action, {
                        method: 'POST',
                        body: formData,
                        headers: {'X-Requested-With': 'XMLHttpRequest'}
                    })
                    .then(response => response.json())
                    .then(data => {
                        if(data.error) throw new Error(data.error);
                        editModal.hide();
                        loadPengecekan();
                        alert(data.result);
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert(error.message);
                    })
                    .finally(() => {
                        modalContainer.remove();
                    });
                });

                // Hapus modal setelah ditutup
                modalElement.addEventListener('hidden.bs.modal', () => {
                    modalContainer.remove();
                });
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Gagal memuat form edit');
            });
    }

    // Handle delete
    function handleDelete(id) {
        if(confirm('Apakah Anda yakin ingin menghapus data ini?')) {
            fetch('<?= site_url('erp/pengecekan/delete_pengecekan') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    type: 'delete_record',
                    _token: id
                })
            })
            .then(response => response.json())
            .then(data => {
                if(data.error) throw new Error(data.error);
                loadPengecekan();
                alert(data.result);
            })
            .catch(error => {
                console.error('Error:', error);
                alert(error.message);
            });
        }
    }

    // Inisialisasi event handler
    function initEventHandlers() {
        // Edit button
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const id = e.currentTarget.dataset.id;
                handleEdit(id);
            });
        });
        
        // Delete button
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const id = e.currentTarget.dataset.id;
                handleDelete(id);
            });
        });
    }

    // Handle tambah data
    const addForm = document.querySelector('#xin-form');
    if(addForm) {
        addForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            })
            .then(response => response.json())
            .then(data => {
                if(data.error) throw new Error(data.error);
                this.reset();
                loadPengecekan();
                alert(data.result);
            })
            .catch(error => {
                console.error('Error:', error);
                alert(error.message);
            });
        });
    }

    // Load awal
    loadPengecekan();
});
</script>