<?php
$extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>';
?>
<p class="muted">Enter a URL or any text. Download a PNG you can print on a menu, poster, or business card.</p>
<div class="field full">
    <label for="qrText">URL or text</label>
    <input id="qrText" type="text" placeholder="https://example.com" value="">
</div>
<div class="controls">
    <div class="field">
        <label for="qrSize">Size (px)</label>
        <select id="qrSize">
            <option value="180">180</option>
            <option value="256" selected>256</option>
            <option value="360">360</option>
            <option value="512">512</option>
        </select>
    </div>
    <button class="btn btn-primary" type="button" id="qrBtn">Generate QR code</button>
    <a class="btn" id="qrDownload" href="#" download="qr-code.png">Download PNG</a>
</div>
<div id="qrBox" class="qr-preview"></div>
