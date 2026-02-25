<?php
// Ambil parameter aksi (create, edit, pay, history) dari URL
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id     = isset($_GET['id']) ? $_GET['id'] : '';

// Jika aksi edit, pay, atau history maka ambil data record secara mandiri
$single = null;
if (in_array($action, ['edit','pay','history']) && $id) {
    $ReceivableModel = new \App\Models\ReceivableModel();
    $single = $ReceivableModel->find($id);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receivable</title>
    <!-- Sertakan Bootstrap CSS untuk styling dasar (opsional) -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <style>
      /* CSS modal pop-up sederhana */
      .modal-custom {
          position: fixed;
          top: 20%;
          left: 50%;
          transform: translate(-50%, -20%);
          background: #fff;
          padding: 20px;
          border: 1px solid #ccc;
          z-index: 1050;
          width: 50%;
          box-shadow: 0 0 10px rgba(0,0,0,0.3);
      }
      .modal-backdrop-custom {
          position: fixed;
          top: 0; left: 0;
          width: 100%;
          height: 100%;
          background: #000;
          opacity: 0.5;
          z-index: 1040;
      }
      /* Form Create yang disembunyikan awalnya */
      #formCreate {
          display: none;
          margin-bottom: 20px;
      }
    </style>
    <!-- Sedikit JS untuk toggling form create (tanpa AJAX) -->
    <script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
    <script>
    $(document).ready(function(){
        // Toggle form create
        $("#btnToggleCreate").click(function(){
           $("#formCreate").slideToggle();
        });
    });
    </script>
</head>
<body>
<div class="container my-3">
    <h1>Receivable</h1>

    <!-- Tampilkan flashdata -->
    <?php if(session()->getFlashdata('success')): ?>
      <div class="alert alert-success"><?= session()->getFlashdata('success'); ?></div>
    <?php endif; ?>
    <?php if(session()->getFlashdata('error')): ?>
      <div class="alert alert-danger"><?= session()->getFlashdata('error'); ?></div>
    <?php endif; ?>

    <!-- Tombol Toggle Create -->
    <button id="btnToggleCreate" class="btn btn-primary mb-3">
       <?php echo isset($_GET['action']) && $_GET['action']=='create' ? "Tutup Form Create" : "Tambah Receivable"; ?>
    </button>

    <!-- Form Create Receivable (tanpa modal, inline disembunyikan) -->
    <div id="formCreate" class="card">
      <div class="card-header">Form Tambah Receivable</div>
      <div class="card-body">
        <form action="<?= site_url('erp/receivable/add_receivable') ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label>Nama Debitur</label>
                <input type="text" name="nama" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Jatuh Tempo</label>
                <input type="date" name="jatuh_tempo" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Gambar</label>
                <input type="file" name="gambar" class="form-control">
            </div>
            <div class="form-group">
                <label>Total Hutang</label>
                <input type="number" name="keterangan" step="0.01" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-control" required>
                   <option value="belum">Belum</option>
                   <option value="lunas">Lunas</option>
                </select>
            </div>
            <input type="hidden" name="type" value="add_record">
            <button type="submit" class="btn btn-success">Simpan</button>
        </form>
      </div>
    </div>

    <!-- Tabel List Receivable -->
    <table class="table table-bordered">
      <thead>
        <tr>
          <th>Nama Debitur</th>
          <th>Jatuh Tempo</th>
          <th>Total Hutang</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if($receivables): ?>
            <?php foreach($receivables as $r): ?>
              <tr>
                <td><?= esc($r['nama']); ?></td>
                <td><?= date('d/m/Y', strtotime($r['jatuh_tempo'])); ?></td>
                <td><?= 'Rp ' . number_format($r['keterangan'], 0, ',', '.'); ?></td>
                <td>
                  <span class="badge badge-<?= ($r['status'] == 'lunas') ? 'success' : 'warning'; ?>">
                     <?= ucfirst($r['status']); ?>
                  </span>
                </td>
                <td>
                  <a href="<?= site_url('erp/receivable') ?>?action=edit&id=<?= $r['receivable_id'] ?>">Edit</a> |
                  <a href="<?= site_url('erp/receivable/delete_receivable/'.$r['receivable_id']) ?>" onclick="return confirm('Yakin dihapus?')">Hapus</a> |
                  <a href="<?= site_url('erp/receivable') ?>?action=pay&id=<?= $r['receivable_id'] ?>">Bayar</a> |
                  <a href="<?= site_url('erp/receivable') ?>?action=history&id=<?= $r['receivable_id'] ?>">History</a>
                </td>
              </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
              <td colspan="5">Belum ada data receivable.</td>
            </tr>
        <?php endif; ?>
      </tbody>
    </table>
</div>

<!-- Modal Pop-up sederhana untuk Edit, Bayar, dan History -->
<?php if (in_array($action, ['edit','pay','history']) && $single): ?>
  <div class="modal-backdrop-custom"></div>
  <div class="modal-custom">
    <?php if ($action == 'edit'): ?>
      <h4>Edit Receivable</h4>
      <form action="<?= site_url('erp/receivable/update_receivable/'.$single['receivable_id']) ?>" method="post" enctype="multipart/form-data">
         <div class="form-group">
             <label>Nama Debitur</label>
             <input type="text" name="nama" class="form-control" value="<?= esc($single['nama']); ?>" required>
         </div>
         <div class="form-group">
             <label>Jatuh Tempo</label>
             <input type="date" name="jatuh_tempo" class="form-control" value="<?= esc($single['jatuh_tempo']); ?>" required>
         </div>
         <div class="form-group">
             <label>Gambar</label>
             <?php if(!empty($single['gambar'])): ?>
               <img src="<?= base_url('uploads/receivable/'.$single['gambar']) ?>" width="50"><br>
             <?php endif; ?>
             <input type="file" name="gambar" class="form-control">
         </div>
         <div class="form-group">
             <label>Total Hutang</label>
             <input type="number" name="keterangan" step="0.01" class="form-control" value="<?= esc($single['keterangan']); ?>" required>
         </div>
         <div class="form-group">
             <label>Status</label>
             <select name="status" class="form-control" required>
                <option value="belum" <?= ($single['status']=='belum') ? 'selected' : ''; ?>>Belum</option>
                <option value="lunas" <?= ($single['status']=='lunas') ? 'selected' : ''; ?>>Lunas</option>
             </select>
         </div>
         <button type="submit" class="btn btn-success">Update</button>
         <a href="<?= site_url('erp/receivable') ?>" class="btn btn-secondary">Tutup</a>
      </form>
    <?php elseif ($action == 'pay'): ?>
      <h4>Bayar Receivable</h4>
      <p><strong>Nama:</strong> <?= esc($single['nama']); ?></p>
      <p><strong>Total Hutang:</strong> <?= 'Rp ' . number_format($single['keterangan'], 0, ',', '.'); ?></p>
      <p><strong>Status:</strong> <?= ucfirst($single['status']); ?></p>
      <form action="<?= site_url('erp/receivable/pay_debt') ?>" method="post">
         <div class="form-group">
             <label>Jumlah Bayar</label>
             <input type="number" name="amount_paid" step="0.01" class="form-control" required>
         </div>
         <input type="hidden" name="receivable_id" value="<?= esc($single['receivable_id']); ?>">
         <input type="hidden" name="type" value="pay_debt">
         <button type="submit" class="btn btn-success">Bayar</button>
         <a href="<?= site_url('erp/receivable') ?>" class="btn btn-secondary">Tutup</a>
      </form>
    <?php elseif ($action == 'history'): ?>
      <h4>History Pembayaran</h4>
      <p><strong>Nama:</strong> <?= esc($single['nama']); ?></p>
      <p><strong>Total Hutang:</strong> <?= 'Rp ' . number_format($single['keterangan'], 0, ',', '.'); ?></p>
      <p><strong>Status:</strong> <?= ucfirst($single['status']); ?></p>
      <hr>
      <?php 
        $history = json_decode($single['history'], true);
        if ($history && is_array($history) && count($history) > 0):
      ?>
        <ul>
          <?php foreach($history as $pay): ?>
            <li><?= date('d/m/Y H:i', strtotime($pay['payment_date'])); ?> - Rp <?= number_format($pay['amount_paid'], 2); ?></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p>Belum ada pembayaran.</p>
      <?php endif; ?>
      <a href="<?= site_url('erp/receivable') ?>" class="btn btn-secondary">Tutup</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

</body>
</html>
