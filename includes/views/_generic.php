<?php
declare(strict_types=1);
$ui = $tool['ui'] ?? '';
?>
<p class="muted"><?= e($tool['short']) ?></p>
<?php if (in_array($ui, ['case', 'dedupe', 'reverse', 'sort', 'slug', 'jsonval', 'jsoncsv', 'xml', 'b64', 'urlenc', 'htmlfmt', 'cssmin', 'jsmin', 'jwt', 'density', 'igcap', 'yttitle', 'ytdesc', 'hashgen'], true)): ?>
    <div class="field full">
        <label for="src">Input</label>
        <textarea id="src" placeholder="Paste here…"></textarea>
    </div>
    <div class="controls" id="actions"></div>
    <div class="field full">
        <label for="out">Result</label>
        <textarea id="out" readonly></textarea>
    </div>
    <div class="controls">
        <button class="btn" type="button" id="copyOut">Copy result</button>
    </div>
<?php elseif (in_array($ui, ['sent', 'read', 'tweet'], true)): ?>
    <div class="field full">
        <label for="src">Your text</label>
        <textarea id="src" placeholder="Paste or type…"></textarea>
    </div>
    <div class="stats">
        <div class="stat"><b id="n1">0</b><span id="l1">Count</span></div>
        <div class="stat"><b id="n2">0</b><span id="l2">Extra</span></div>
        <div class="stat"><b id="n3">0</b><span id="l3">Info</span></div>
    </div>
<?php elseif ($ui === 'lorem'): ?>
    <div class="controls">
        <div class="field"><label for="n">Amount</label><input id="n" type="number" min="1" max="50" value="3"></div>
        <div class="field"><label for="kind">Type</label>
            <select id="kind"><option value="p">Paragraphs</option><option value="s">Sentences</option><option value="w">Words</option></select>
        </div>
        <button class="btn btn-primary" type="button" id="runBtn">Generate</button>
    </div>
    <div class="field full"><label for="out">Lorem ipsum</label><textarea id="out"></textarea></div>
    <button class="btn" type="button" id="copyOut">Copy</button>
<?php elseif (in_array($ui, ['bmi', 'loan', 'mort', 'compound', 'disc', 'gst', 'salary', 'duration'], true)): ?>
    <div class="controls" id="calcFields"></div>
    <div class="controls"><button class="btn btn-primary" type="button" id="runBtn">Calculate</button></div>
    <div class="result is-on"><div class="stat"><b id="out">—</b><span id="explain">Enter values, then calculate.</span></div></div>
<?php elseif (in_array($ui, ['crop', 'webp', 'img64', 'exif', 'imgpick', 'favicon', 'socimg'], true)): ?>
    <div class="dropzone" data-input="fileInput">
        <?= icon_svg('upload') ?>
        <p><strong>Drop an image here</strong> or click to browse</p>
        <input id="fileInput" type="file" accept="image/*">
    </div>
    <ul class="file-list" id="fileList"></ul>
    <div class="controls" id="imgOpts"></div>
    <canvas id="workCanvas" class="hidden"></canvas>
    <div class="result" id="result">
        <p id="imgMsg"></p>
        <div id="imgPreview"></div>
        <a class="btn btn-primary" id="downloadBtn" href="#" download>Download</a>
    </div>
<?php elseif (in_array($ui, ['pdf-word', 'word-pdf', 'pdf-split', 'pdf-rotate', 'pdf-nums', 'pdf-unlock'], true)): ?>
    <?php
    $needPdf = in_array($ui, ['pdf-word', 'pdf-split', 'pdf-rotate', 'pdf-nums', 'pdf-unlock'], true);
    $needLib = in_array($ui, ['word-pdf', 'pdf-split', 'pdf-rotate', 'pdf-nums', 'pdf-unlock'], true);
    $scripts = '';
    if ($needPdf) {
        $scripts .= '<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>';
    }
    if ($needLib) {
        $scripts .= '<script src="https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js"></script>';
    }
    if ($ui === 'word-pdf') {
        $scripts .= '<script src="https://unpkg.com/jszip@3.10.1/dist/jszip.min.js"></script>';
    }
    $extraScripts = $scripts . '<script src="' . e(asset('js/extra-pdf.js')) . '?v=2"></script>';
    ?>
    <?php if ($ui === 'pdf-unlock'): ?>
        <p class="alert is-on">Only unlock PDFs you own or have permission to modify. You must know the current password. This tool does not guess passwords.</p>
    <?php endif; ?>
    <div class="dropzone" data-input="fileInput">
        <?= icon_svg('upload') ?>
        <p><strong>Drop a file here</strong> or click to browse</p>
        <input id="fileInput" type="file" accept="<?= $ui === 'word-pdf' ? '.docx,.txt,text/plain,application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/pdf,.pdf' ?>">
    </div>
    <ul class="file-list" id="fileList"></ul>
    <div class="controls" id="pdfOpts"></div>
    <div class="result" id="result">
        <a class="btn btn-primary" id="downloadBtn" href="#" download>Download</a>
    </div>
<?php elseif (in_array($ui, ['colorpick', 'hexrgb', 'rgbhex', 'hexhsl', 'grad', 'shadow', 'radius', 'btngen', 'palette', 'contrast'], true)): ?>
    <div class="controls" id="designOpts"></div>
    <div id="designPreview" class="design-preview"></div>
    <div class="field full"><label for="out">CSS / values</label><textarea id="out" readonly></textarea></div>
    <button class="btn" type="button" id="copyOut">Copy</button>
<?php elseif (in_array($ui, ['metagen', 'metaana', 'oggen', 'robotsgen', 'sitemapgen', 'schemagen', 'utm', 'serp', 'short'], true)): ?>
    <div id="seoFields"></div>
    <div class="controls"><button class="btn btn-primary" type="button" id="runBtn">Generate</button></div>
    <div class="serp hidden" id="serpBox"></div>
    <div class="field full"><label for="out">Output</label><textarea id="out"></textarea></div>
    <button class="btn" type="button" id="copyOut">Copy</button>
<?php elseif ($ui === 'regex'): ?>
    <div class="field"><label for="pattern">Pattern</label><input id="pattern" type="text" placeholder="\\b[A-Z]+\\b"></div>
    <div class="check-row">
        <label><input id="fI" type="checkbox"> i</label>
        <label><input id="fG" type="checkbox" checked> g</label>
        <label><input id="fM" type="checkbox"> m</label>
    </div>
    <div class="field full"><label for="src">Test string</label><textarea id="src"></textarea></div>
    <p id="reOut" class="muted">Matches will appear here.</p>
<?php elseif ($ui === 'uuid'): ?>
    <div class="controls">
        <div class="field"><label for="n">How many</label><input id="n" type="number" min="1" max="50" value="1"></div>
        <button class="btn btn-primary" type="button" id="runBtn">Generate UUID</button>
    </div>
    <div class="field full"><textarea id="out" readonly></textarea></div>
    <button class="btn" type="button" id="copyOut">Copy</button>
<?php elseif ($ui === 'hash'): ?>
    <div class="field full"><label for="src">Text</label><textarea id="src"></textarea></div>
    <div class="field"><label for="algo">Algorithm</label>
        <select id="algo"><option>SHA-256</option><option>SHA-1</option><option>SHA-512</option><option>MD5</option></select>
    </div>
    <button class="btn btn-primary" type="button" id="runBtn">Hash</button>
    <p class="pw-out" id="out">—</p>
    <button class="btn" type="button" id="copyOut">Copy</button>
<?php elseif ($ui === 'ts'): ?>
    <div class="controls">
        <div class="field"><label for="unix">Unix timestamp</label><input id="unix" type="text" placeholder="1735689600"></div>
        <div class="field"><label for="dt">Date & time</label><input id="dt" type="datetime-local"></div>
        <button class="btn btn-primary" type="button" id="toDate">To date</button>
        <button class="btn" type="button" id="toUnix">To unix</button>
        <button class="btn" type="button" id="nowBtn">Now</button>
    </div>
    <p class="pw-out" id="out">—</p>
<?php elseif ($ui === 'ytthumb'): ?>
    <p class="alert is-on">Only download thumbnails you have the right to use. This loads public thumbnail URLs; it does not download YouTube videos.</p>
    <div class="field full"><label for="yt">YouTube URL or video ID</label><input id="yt" type="text" placeholder="https://www.youtube.com/watch?v=..."></div>
    <button class="btn btn-primary" type="button" id="runBtn">Load thumbnails</button>
    <div id="thumbs" class="preview-row"></div>
<?php else: ?>
    <p>This tool is loading extra scripts.</p>
<?php endif; ?>
