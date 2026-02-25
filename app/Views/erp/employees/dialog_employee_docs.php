<div class="modal-header">
  <h5 class="modal-title">
    <?= lang('Employees.xin_document');?>
  </h5>
  <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">×</span> </button>
</div>
<div class="modal-body d-flex justify-content-center">
  <?php
    if ($doctype == "img") {
      ?>
        <img src="<?= $docurl ?>" width="100%">
      <?php
    } elseif ($doctype == "doc") {
      ?>
        <iframe src="https://docs.google.com/viewer?url=<?= $docurl ?>&embedded=true" frameborder="0" width="42069" height="500"></iframe>
      <?php
    } else {
      echo "sumting wong";
    }
  ?>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-light" data-dismiss="modal">
  <?= lang('Main.xin_close');?>
  </button>
</div>