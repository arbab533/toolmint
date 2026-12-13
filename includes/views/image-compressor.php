<p class="muted">Upload a JPG, PNG, or WebP photo. Lower quality usually means a smaller file. Dimensions stay the same.</p>
<div class="dropzone" data-input="fileInput">
    <?= icon_svg('upload') ?>
    <p><strong>Drop an image here</strong> or click to browse</p>
    <p class="muted">JPG, PNG, WebP · up to 20 MB</p>
    <input id="fileInput" type="file" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
</div>
<ul class="file-list" id="fileList"></ul>
<div class="controls">
    <div class="field">
        <label for="quality">Quality: <span id="qualityVal">80</span>%</label>
        <input id="quality" type="range" min="40" max="95" value="80">
    </div>
    <button class="btn btn-primary" type="button" id="runBtn">Compress image</button>
</div>
<div class="result" id="result">
    <div class="stats">
        <div class="stat"><b id="origSize">—</b><span>Original size</span></div>
        <div class="stat"><b id="newSize">—</b><span>Compressed size</span></div>
    </div>
    <a class="btn btn-primary" id="downloadBtn" href="#" download>Download compressed image</a>
</div>
