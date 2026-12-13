<?php
$extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>'
    . '<script src="' . e(asset('js/pdf-tools.js')) . '?v=1"></script>';
?>
<p class="muted">Each PDF page becomes a JPG in your browser. Nothing is uploaded for this conversion.</p>
<div class="dropzone" data-input="fileInput">
    <?= icon_svg('upload') ?>
    <p><strong>Drop a PDF here</strong> or click to browse</p>
    <input id="fileInput" type="file" accept="application/pdf,.pdf">
</div>
<div class="controls">
    <div class="field">
        <label for="scale">Sharpness</label>
        <select id="scale">
            <option value="1.5">Standard</option>
            <option value="2" selected>High</option>
            <option value="2.5">Print-like</option>
        </select>
    </div>
    <button class="btn btn-primary" type="button" id="runBtn">Convert to JPG</button>
</div>
<div class="result" id="result">
    <p id="pdfStatus"></p>
    <div id="pagePreviews" class="preview-row"></div>
</div>
