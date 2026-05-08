<!-- Modal untuk Menampilkan Dokumen -->
<div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="viewModalLabel">Tampilan Dokumen</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div id="doc-meta" class="mb-3">
          <p><strong>Department:</strong> <span id="doc-department"></span></p>
          <p><strong>Nama Dokumen:</strong> <span id="doc-name"></span></p>
        </div>
        <div id="doc-file-preview" class="mb-3">
          <!-- Preview file (Image/PDF/Office) -->
        </div>
        <hr>
        <div id="doc-view-content" class="markdown-body">
          <!-- Deskripsi/SOP (Rendered Markdown/HTML) -->
          <div class="text-center p-3">
              <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= lang('Main.xin_close'); ?></button>
      </div>
    </div>
  </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/github-markdown-css/5.2.0/github-markdown-light.min.css">
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>

<style>
  .markdown-body {
      box-sizing: border-box;
      min-width: 200px;
      max-width: 100%;
      margin: 0 auto;
      padding: 15px;
      background-color: #ffffff;
      color: #24292f;
      font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Helvetica,Arial,sans-serif;
      font-size: 16px;
      line-height: 1.5;
  }
  .markdown-body h1, .markdown-body h2 { border-bottom: 1px solid #eaecef; padding-bottom: 0.3em; }
</style>

<script>
$(document).ready(function() {
    $('#viewModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); 
        var docName = button.data('docname');
        var department = button.data('department');
        var description = button.data('description');
        var docUrl = button.data('docurl');
        var hasFile = button.data('hasfile');
        var modal = $(this);

        modal.find('#doc-name').text(docName || '-');
        modal.find('#doc-department').text(department || '-');
        
        var targetBox = modal.find('#doc-view-content');
        var fileBox = modal.find('#doc-file-preview');
        
        targetBox.html('<div class="text-center p-3"><div class="spinner-border spinner-border-sm text-primary" role="status"></div></div>');
        fileBox.empty();

        setTimeout(function() {
            // Render Description (Markdown/HTML)
            var rawContent = $('<textarea/>').html(description).text();
            var finalHTML = "";
            
            if (rawContent.includes('<p') || rawContent.includes('<ul') || rawContent.includes('<br') || rawContent.includes('<strong')) {
                finalHTML = rawContent;
            } else {
                if (typeof marked !== 'undefined') {
                    marked.use({ gfm: true, breaks: true });
                    finalHTML = marked.parse(rawContent);
                } else {
                    finalHTML = rawContent.replace(/\n/g, '<br>');
                }
            }
            targetBox.html(finalHTML);
            
            // Render File Preview
            if (hasFile === "yes" && docUrl) {
                var fileExt = docUrl.split('.').pop().toLowerCase();
                var previewHtml = "";
                
                if (["jpg", "jpeg", "png", "gif"].includes(fileExt)) {
                    previewHtml = '<img src="' + docUrl + '" class="img-fluid border rounded" style="max-height:400px;">';
                } else if (fileExt === "pdf") {
                    previewHtml = '<iframe src="' + docUrl + '" style="width:100%;height:450px;" frameborder="0"></iframe>';
                } else if (["xls", "xlsx", "doc", "docx"].includes(fileExt)) {
                    var officeUrl = 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(docUrl);
                    previewHtml = '<iframe src="' + officeUrl + '" style="width:100%;height:450px;" frameborder="0"></iframe>';
                } else {
                    previewHtml = '<div class="alert alert-info">File: <a href="' + docUrl + '" target="_blank" class="font-weight-bold">' + docName + '</a></div>';
                }
                fileBox.html(previewHtml);
            }
        }, 300); 
    });
});
</script>
