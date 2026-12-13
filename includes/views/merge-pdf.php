<p class="muted">Select two or more PDFs. They are joined in the order shown in the list.</p>
<div class="dropzone" data-input="fileInput">
    <?= icon_svg('upload') ?>
    <p><strong>Drop PDFs here</strong> or click to browse</p>
    <input id="fileInput" type="file" accept="application/pdf,.pdf" multiple>
</div>
<ul class="file-list" id="fileList"></ul>
<div class="controls">
    <button class="btn btn-primary" type="button" id="runBtn">Merge PDFs</button>
</div>
<div class="result" id="result">
    <a class="btn btn-primary" id="downloadBtn" href="#" download>Download merged PDF</a>
</div>
