<?php
$extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>'
    . '<script src="https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js"></script>'
    . '<script src="' . e(asset('js/pdf-tools.js')) . '?v=1"></script>';
?>
<p class="muted">Pages are redrawn at a lower quality in your browser. Stronger compression means a smaller, slightly softer PDF.</p>
<div class="dropzone" data-input="fileInput">
    <?= icon_svg('upload') ?>
    <p><strong>Drop a PDF here</strong> or click to browse</p>
    <input id="fileInput" type="file" accept="application/pdf,.pdf">
</div>
<ul class="file-list" id="fileList"></ul>
<div class="controls">
    <div class="field">
        <label for="strength">Compression</label>
        <select id="strength">
            <option value="0.72">Light (sharper)</option>
            <option value="0.55" selected>Medium</option>
            <option value="0.38">Strong (smallest)</option>
        </select>
    </div>
    <button class="btn btn-primary" type="button" id="runBtn">Compress PDF</button>
</div>
<div class="result" id="result">
    <div class="stats">
        <div class="stat"><b id="origSize">—</b><span>Original</span></div>
        <div class="stat"><b id="newSize">—</b><span>Compressed</span></div>
    </div>
    <a class="btn btn-primary" id="downloadBtn" href="#" download>Download compressed PDF</a>
</div>
