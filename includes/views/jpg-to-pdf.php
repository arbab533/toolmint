<p class="muted">Add one or more JPG or PNG photos. Each image becomes a page in the PDF.</p>
<div class="dropzone" data-input="fileInput">
    <?= icon_svg('upload') ?>
    <p><strong>Drop images here</strong> or click to browse</p>
    <input id="fileInput" type="file" accept="image/jpeg,image/png,.jpg,.jpeg,.png" multiple>
</div>
<ul class="file-list" id="fileList"></ul>
<div class="controls">
    <button class="btn btn-primary" type="button" id="runBtn">Convert to PDF</button>
</div>
<div class="result" id="result">
    <a class="btn btn-primary" id="downloadBtn" href="#" download>Download PDF</a>
</div>
