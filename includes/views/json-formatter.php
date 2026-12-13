<p class="muted">Paste JSON from an API or config file. Beautify to read it, minify to shrink it, or validate for syntax errors.</p>
<div class="field full">
    <label for="jsonInput">JSON</label>
    <textarea id="jsonInput" placeholder='{"hello":"world"}'></textarea>
</div>
<div class="controls">
    <button class="btn btn-primary" type="button" id="beautifyBtn">Beautify</button>
    <button class="btn" type="button" id="minifyBtn">Minify</button>
    <button class="btn" type="button" id="copyBtn">Copy</button>
</div>
<p class="json-err" id="jsonErr"></p>
