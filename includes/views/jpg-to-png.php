<p class="muted">Turn a JPEG photo into a PNG file. PNG is better for screenshots and graphics with text.</p>
<div class="dropzone" data-input="fileInput">
    <?= icon_svg('upload') ?>
    <p><strong>Drop a JPG here</strong> or click to browse</p>
    <input id="fileInput" type="file" accept="image/jpeg,.jpg,.jpeg">
</div>
<ul class="file-list" id="fileList"></ul>
<div class="controls">
    <button class="btn btn-primary" type="button" id="runBtn">Convert to PNG</button>
</div>
<div class="result" id="result">
    <p>Your PNG is ready.</p>
    <a class="btn btn-primary" id="downloadBtn" href="#" download>Download PNG</a>
</div>
