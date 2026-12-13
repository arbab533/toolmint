<p class="muted">Set a new width, height, or both. Keep aspect ratio on so the photo does not stretch.</p>
<div class="dropzone" data-input="fileInput">
    <?= icon_svg('upload') ?>
    <p><strong>Drop an image here</strong> or click to browse</p>
    <p class="muted">JPG, PNG, WebP, GIF · up to 20 MB</p>
    <input id="fileInput" type="file" accept="image/jpeg,image/png,image/webp,image/gif,.jpg,.jpeg,.png,.webp,.gif">
</div>
<ul class="file-list" id="fileList"></ul>
<div class="controls">
    <div class="field">
        <label for="width">Width (px)</label>
        <input id="width" type="number" min="1" max="8000" placeholder="e.g. 1200">
    </div>
    <div class="field">
        <label for="height">Height (px)</label>
        <input id="height" type="number" min="1" max="8000" placeholder="e.g. 630">
    </div>
    <label class="field" style="flex-direction:row;align-items:center;gap:8px;">
        <input id="lock" type="checkbox" checked>
        Keep aspect ratio
    </label>
    <button class="btn btn-primary" type="button" id="runBtn">Resize image</button>
</div>
<div class="result" id="result">
    <div class="stats">
        <div class="stat"><b id="dims">—</b><span>New size (px)</span></div>
        <div class="stat"><b id="newSize">—</b><span>File size</span></div>
    </div>
    <a class="btn btn-primary" id="downloadBtn" href="#" download>Download resized image</a>
</div>
