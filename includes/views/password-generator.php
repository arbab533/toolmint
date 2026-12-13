<p class="muted">Passwords are created in your browser with a cryptographic random generator. Copy them into a password manager — they are not stored here.</p>
<div class="controls">
    <div class="field">
        <label for="pwLen">Length: <span id="pwLenVal">16</span></label>
        <input id="pwLen" type="range" min="8" max="64" value="16">
    </div>
</div>
<div class="check-row">
    <label><input id="pwUpper" type="checkbox" checked> Uppercase</label>
    <label><input id="pwLower" type="checkbox" checked> Lowercase</label>
    <label><input id="pwNum" type="checkbox" checked> Numbers</label>
    <label><input id="pwSym" type="checkbox" checked> Symbols</label>
</div>
<div class="controls">
    <button class="btn btn-primary" type="button" id="pwBtn">Generate password</button>
    <button class="btn" type="button" id="pwCopy">Copy</button>
</div>
<p class="pw-out" id="pwOut">••••••••••••••••</p>
<div class="strength" aria-hidden="true"><span id="pwBar"></span></div>
<p class="muted" id="pwHint">Strength will appear here.</p>
