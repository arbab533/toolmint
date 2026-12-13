<p class="muted">Save a PNG as JPG to cut file size. Transparent areas become white.</p>
<div class="dropzone" data-input="fileInput">
    <?= icon_svg('upload') ?>
    <p><strong>Drop a PNG here</strong> or click to browse</p>
    <input id="fileInput" type="file" accept="image/png,.png">
</div>
<ul class="file-list" id="fileList"></ul>
<div class="controls">
    <div class="field">
        <label for="quality">JPG quality: <span id="qualityVal">85</span>%</label>
        <input id="quality" type="range" min="50" max="95" value="85">
    </div>
    <button class="btn btn-primary" type="button" id="runBtn">Convert to JPG</button>
</div>
<div class="result" id="result">
    <div class="stats">
        <div class="stat"><b id="origSize">—</b><span>Original PNG</span></div>
        <div class="stat"><b id="newSize">—</b><span>New JPG</span></div>
    </div>
    <a class="btn btn-primary" id="downloadBtn" href="#" download>Download JPG</a>
</div>
