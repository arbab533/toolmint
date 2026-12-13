(function ($) {
    "use strict";
    var tool = $(".workspace").data("tool");
    if (!tool) return;
    var base = (window.TOOLMINT_BASE || ($(".logo").attr("href") || "").replace(/\/+$/, ""));
    function notice(m, k) {
        if (window.toolmintNotice) window.toolmintNotice(m || "", k || (m ? "err" : ""));
        else $("#toolAlert").text(m || "").toggleClass("is-on", !!m);
    }
    function bump(okMsg) {
        try { $.post(base + "/api/stats.php", { slug: tool }); } catch (e) {}
        if (okMsg === false) return;
        notice(typeof okMsg === "string" ? okMsg : "Success.", "ok");
    }
    function alertMsg(m) { notice(m || "", m ? "err" : ""); }
    function copyOut() {
        var t = $("#out").val() || $("#out").text() || $("#imgMsg").text() || ($("#pickVal").text() || "").split(" ")[0];
        if (window.toolmintCopy) window.toolmintCopy(t);
        else if (navigator.clipboard) navigator.clipboard.writeText(t);
    }
    $(document).on("click", "#copyOut, #copyImgMsg, #copyPick", copyOut);

    function setActions(items) {
        var $a = $("#actions").empty();
        items.forEach(function (it) {
            $a.append($("<button class='btn' type='button'/>").text(it[0]).attr("data-act", it[1]));
        });
        $a.append($("<button class='btn btn-primary' type='button' id='runMain'/>").text("Run"));
    }

    if (tool === "case-converter") {
        setActions([["UPPER", "upper"], ["lower", "lower"], ["Title Case", "title"], ["Sentence case", "sent"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var t = $("#src").val() || "";
            var a = $(this).data("act") || "upper";
            if (a === "upper") t = t.toUpperCase();
            else if (a === "lower") t = t.toLowerCase();
            else if (a === "title") t = t.toLowerCase().replace(/\b\w/g, function (c) { return c.toUpperCase(); });
            else t = t.toLowerCase().replace(/(^\s*\w|[.!?]\s*\w)/g, function (c) { return c.toUpperCase(); });
            $("#out").val(t); bump();
        });
    }
    if (tool === "remove-duplicate-lines") {
        setActions([["Unique lines", "u"], ["Unique + sort", "s"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var lines = ($("#src").val() || "").split(/\r?\n/);
            var seen = {}, out = [];
            lines.forEach(function (l) { if (!seen[l]) { seen[l] = 1; out.push(l); } });
            if ($(this).data("act") === "s") out.sort();
            $("#out").val(out.join("\n")); bump();
        });
    }
    if (tool === "text-reverser") {
        setActions([["Reverse chars", "c"], ["Reverse words", "w"], ["Reverse lines", "l"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var t = $("#src").val() || "", a = $(this).data("act") || "c";
            if (a === "c") t = t.split("").reverse().join("");
            else if (a === "w") t = t.split(/\s+/).reverse().join(" ");
            else t = t.split(/\r?\n/).reverse().join("\n");
            $("#out").val(t); bump();
        });
    }
    if (tool === "text-sorter") {
        setActions([["A–Z", "az"], ["Z–A", "za"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var lines = ($("#src").val() || "").split(/\r?\n/);
            lines.sort(function (a, b) { return a.localeCompare(b, undefined, { sensitivity: "base" }); });
            if ($(this).data("act") === "za") lines.reverse();
            $("#out").val(lines.join("\n")); bump();
        });
    }
    if (tool === "slug-generator") {
        setActions([["Make slug", "go"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var s = ($("#src").val() || "").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
            s = s.replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "");
            $("#out").val(s); bump();
        });
    }
    if (tool === "lorem-ipsum-generator") {
        var words = "lorem ipsum dolor sit amet consectetur adipiscing elit sed do eiusmod tempor incididunt ut labore et dolore magna aliqua".split(" ");
        function lip(n) {
            var a = [];
            for (var i = 0; i < n; i++) a.push(words[i % words.length]);
            return a.join(" ");
        }
        $("#runBtn").on("click", function () {
            var n = parseInt($("#n").val(), 10) || 3, k = $("#kind").val(), out = [];
            if (k === "w") out = [lip(n)];
            else if (k === "s") { for (var i = 0; i < n; i++) out.push(lip(8) + "."); }
            else { for (var j = 0; j < n; j++) out.push(lip(40) + "."); }
            $("#out").val(k === "p" ? out.join("\n\n") : out.join(" ")); bump();
        });
    }
    if (tool === "sentence-counter") {
        $("#l1").text("Sentences"); $("#l2").text("Words"); $("#l3").text("Characters");
        $("#src").on("input", function () {
            var t = this.value, w = t.trim() ? t.trim().split(/\s+/).length : 0;
            var s = (t.match(/[.!?…]+/g) || []).length || (t.trim() ? 1 : 0);
            $("#n1").text(s); $("#n2").text(w); $("#n3").text(t.length);
        });
    }
    if (tool === "reading-time-calculator") {
        $("#l1").text("Minutes"); $("#l2").text("Words"); $("#l3").text("≈ 200 wpm");
        $("#src").on("input", function () {
            var w = this.value.trim() ? this.value.trim().split(/\s+/).length : 0;
            $("#n1").text(w ? Math.max(1, Math.round(w / 200)) : 0); $("#n2").text(w); $("#n3").text("200");
        });
    }
    if (tool === "tweet-character-counter") {
        $("#l1").text("Characters"); $("#l2").text("Left (280)"); $("#l3").text("Over?");
        $("#src").on("input", function () {
            var n = Array.from(this.value).length;
            $("#n1").text(n); $("#n2").text(280 - n); $("#n3").text(n > 280 ? "Yes" : "No");
        });
    }

    function pmt(p, r, n) {
        if (r === 0) return p / n;
        var i = r / 12;
        return p * i * Math.pow(1 + i, n) / (Math.pow(1 + i, n) - 1);
    }
    if (tool === "bmi-calculator") {
        $("#calcFields").html('<div class="field"><label>Height (cm)</label><input id="a" type="number" step="any"></div><div class="field"><label>Weight (kg)</label><input id="b" type="number" step="any"></div>');
        $("#runBtn").on("click", function () {
            var h = parseFloat($("#a").val()) / 100, w = parseFloat($("#b").val());
            if (!h || !w) return alertMsg("Enter height and weight.");
            var bmi = w / (h * h), label = bmi < 18.5 ? "Underweight" : bmi < 25 ? "Normal" : bmi < 30 ? "Overweight" : "Obese";
            $("#out").text(bmi.toFixed(1) + " — " + label); $("#explain").text("BMI is a screening number, not a diagnosis."); bump("Calculated.");
        });
    }
    if (tool === "loan-calculator" || tool === "mortgage-calculator") {
        $("#calcFields").html('<div class="field"><label>Principal</label><input id="a" type="number" step="any"></div><div class="field"><label>Annual rate %</label><input id="b" type="number" step="any"></div><div class="field"><label>Years</label><input id="c" type="number" step="any"></div>');
        $("#runBtn").on("click", function () {
            var p = parseFloat($("#a").val()), r = parseFloat($("#b").val()) / 100, y = parseFloat($("#c").val());
            if (!(p > 0) || !(y > 0)) return alertMsg("Enter principal and years.");
            var m = pmt(p, r, y * 12);
            $("#out").text(m.toFixed(2) + " / month"); $("#explain").text("Estimate only; fees and taxes are not included."); bump("Calculated.");
        });
    }
    if (tool === "compound-interest-calculator") {
        $("#calcFields").html('<div class="field"><label>Principal</label><input id="a" type="number"></div><div class="field"><label>Annual rate %</label><input id="b" type="number"></div><div class="field"><label>Years</label><input id="c" type="number"></div><div class="field"><label>Compounds / year</label><input id="d" type="number" value="12"></div>');
        $("#runBtn").on("click", function () {
            var p = parseFloat($("#a").val()), r = parseFloat($("#b").val()) / 100, y = parseFloat($("#c").val()), n = parseFloat($("#d").val()) || 12;
            var fv = p * Math.pow(1 + r / n, n * y);
            $("#out").text(fv.toFixed(2)); $("#explain").text("Future value after compounding."); bump("Calculated.");
        });
    }
    if (tool === "discount-calculator") {
        $("#calcFields").html('<div class="field"><label>Price</label><input id="a" type="number"></div><div class="field"><label>Discount %</label><input id="b" type="number"></div>');
        $("#runBtn").on("click", function () {
            var p = parseFloat($("#a").val()), d = parseFloat($("#b").val());
            var save = p * d / 100;
            $("#out").text((p - save).toFixed(2)); $("#explain").text("You save " + save.toFixed(2) + "."); bump("Calculated.");
        });
    }
    if (tool === "gst-calculator") {
        $("#calcFields").html('<div class="field"><label>Amount</label><input id="a" type="number"></div><div class="field"><label>Tax % </label><input id="b" type="number" value="18"></div><div class="field"><label>Mode</label><select id="c"><option value="add">Add tax</option><option value="ex">Extract tax</option></select></div>');
        $("#runBtn").on("click", function () {
            var a = parseFloat($("#a").val()), r = parseFloat($("#b").val()) / 100;
            if ($("#c").val() === "add") { var tax = a * r; $("#out").text((a + tax).toFixed(2)); $("#explain").text("Tax " + tax.toFixed(2)); }
            else { var net = a / (1 + r); $("#out").text(net.toFixed(2)); $("#explain").text("Tax in price: " + (a - net).toFixed(2)); }
            bump("Calculated.");
        });
    }
    if (tool === "salary-calculator") {
        $("#calcFields").html('<div class="field"><label>Annual salary</label><input id="a" type="number"></div><div class="field"><label>Hours / week</label><input id="b" type="number" value="40"></div>');
        $("#runBtn").on("click", function () {
            var y = parseFloat($("#a").val()), h = parseFloat($("#b").val()) || 40;
            $("#out").text("Monthly " + (y / 12).toFixed(2)); $("#explain").text("Weekly " + (y / 52).toFixed(2) + " · Hourly " + (y / (52 * h)).toFixed(2)); bump("Calculated.");
        });
    }
    if (tool === "time-duration-calculator") {
        $("#calcFields").html('<div class="field"><label>Start</label><input id="a" type="datetime-local"></div><div class="field"><label>End</label><input id="b" type="datetime-local"></div>');
        $("#runBtn").on("click", function () {
            var a = new Date($("#a").val()), b = new Date($("#b").val());
            if (isNaN(a) || isNaN(b)) return alertMsg("Pick both datetimes.");
            var ms = Math.abs(b - a), mins = Math.round(ms / 60000);
            $("#out").text(Math.floor(mins / 1440) + "d " + Math.floor((mins % 1440) / 60) + "h " + (mins % 60) + "m"); bump("Calculated.");
        });
    }

    function loadImg(file, cb) {
        var img = new Image();
        img.onload = function () { cb(img); };
        img.src = URL.createObjectURL(file);
    }
    function canvasDownload(canvas, name, mime, q) {
        $(canvas).removeClass("hidden");
        canvas.toBlob(function (blob) {
            var url = URL.createObjectURL(blob);
            $("#downloadBtn").attr({ href: url, download: name });
            $("#result").addClass("is-on");
            bump("Success. Click Download to save your file.");
        }, mime || "image/png", q);
    }
    if (tool === "image-cropper") {
        $("#imgOpts").html('<div class="field"><label>X</label><input id="cx" type="number" value="0"></div><div class="field"><label>Y</label><input id="cy" type="number" value="0"></div><div class="field"><label>Width</label><input id="cw" type="number" value="400"></div><div class="field"><label>Height</label><input id="ch" type="number" value="400"></div><button class="btn btn-primary" type="button" id="runBtn">Crop</button>');
        $("#runBtn").on("click", function () {
            var f = $("#fileInput")[0].files[0]; if (!f) return alertMsg("Choose an image.");
            loadImg(f, function (img) {
                var x = parseInt($("#cx").val(), 10) || 0, y = parseInt($("#cy").val(), 10) || 0, w = parseInt($("#cw").val(), 10) || 1, h = parseInt($("#ch").val(), 10) || 1;
                var c = document.getElementById("workCanvas"); c.width = w; c.height = h;
                c.getContext("2d").drawImage(img, x, y, w, h, 0, 0, w, h);
                $("#imgPreview").html(c);
                canvasDownload(c, "crop.png", "image/png");
            });
        });
    }
    if (tool === "webp-converter") {
        $("#imgOpts").html('<div class="field"><label>Output</label><select id="fmt"><option value="image/webp">WebP</option><option value="image/jpeg">JPG</option><option value="image/png">PNG</option></select></div><button class="btn btn-primary" type="button" id="runBtn">Convert</button>');
        $("#runBtn").on("click", function () {
            var f = $("#fileInput")[0].files[0]; if (!f) return alertMsg("Choose an image.");
            loadImg(f, function (img) {
                var c = document.getElementById("workCanvas"); c.width = img.width; c.height = img.height;
                c.getContext("2d").drawImage(img, 0, 0);
                var mime = $("#fmt").val();
                canvasDownload(c, "converted." + (mime.split("/")[1] === "jpeg" ? "jpg" : mime.split("/")[1]), mime, 0.82);
            });
        });
    }
    if (tool === "image-to-base64") {
        $("#imgOpts").html('<button class="btn btn-primary" type="button" id="runBtn">Encode</button>');
        $("#runBtn").on("click", function () {
            var f = $("#fileInput")[0].files[0]; if (!f) return alertMsg("Choose an image.");
            var r = new FileReader();
            r.onload = function () {
                $("#imgMsg").text(r.result);
                $("#result").addClass("is-on");
                $("#downloadBtn").hide();
                if (!$("#copyImgMsg").length) {
                    $("<button class='btn' type='button' id='copyImgMsg'>Copy</button>").insertAfter("#imgMsg");
                }
                bump("Converted. Click Copy to save it.");
            };
            r.readAsDataURL(f);
        });
    }
    if (tool === "image-metadata-remover") {
        $("#imgOpts").html('<button class="btn btn-primary" type="button" id="runBtn">Strip metadata</button>');
        $("#runBtn").on("click", function () {
            var f = $("#fileInput")[0].files[0]; if (!f) return alertMsg("Choose an image.");
            loadImg(f, function (img) {
                var c = document.getElementById("workCanvas"); c.width = img.width; c.height = img.height;
                c.getContext("2d").drawImage(img, 0, 0);
                canvasDownload(c, "clean.jpg", "image/jpeg", 0.92);
            });
        });
    }
    if (tool === "image-color-picker") {
        $("#imgOpts").html('<p class="muted">Click the image to pick a color.</p><p id="pickVal"></p>');
        $("#fileInput").on("change", function () {
            var f = this.files[0]; if (!f) return;
            loadImg(f, function (img) {
                var c = document.getElementById("workCanvas"); c.width = img.width; c.height = Math.min(img.height, 500);
                var scale = c.height / img.height; c.width = img.width * scale;
                c.getContext("2d").drawImage(img, 0, 0, c.width, c.height);
                $(c).removeClass("hidden").css({ maxWidth: "100%", cursor: "crosshair" });
                $("#imgPreview").html(c);
                $("#result").addClass("is-on"); $("#downloadBtn").hide();
                c.onclick = function (e) {
                    var r = c.getBoundingClientRect(), x = (e.clientX - r.left) * (c.width / r.width), y = (e.clientY - r.top) * (c.height / r.height);
                    var p = c.getContext("2d").getImageData(x, y, 1, 1).data;
                    var hex = "#" + [p[0], p[1], p[2]].map(function (v) { return v.toString(16).padStart(2, "0"); }).join("");
                    $("#pickVal").text(hex + " · rgb(" + p[0] + "," + p[1] + "," + p[2] + ")");
                    if (!$("#copyPick").length) {
                        $("<button class='btn' type='button' id='copyPick'>Copy color</button>").insertAfter("#pickVal");
                    }
                    bump(false);
                };
            });
        });
    }
    if (tool === "favicon-generator") {
        $("#imgOpts").html('<button class="btn btn-primary" type="button" id="runBtn">Make 32×32 PNG</button>');
        $("#runBtn").on("click", function () {
            var f = $("#fileInput")[0].files[0]; if (!f) return alertMsg("Choose an image.");
            loadImg(f, function (img) {
                var c = document.getElementById("workCanvas"); c.width = 32; c.height = 32;
                c.getContext("2d").drawImage(img, 0, 0, 32, 32);
                canvasDownload(c, "favicon.png", "image/png");
            });
        });
    }
    if (tool === "social-image-resizer") {
        $("#imgOpts").html('<div class="field"><label>Preset</label><select id="pre"><option value="1080x1080">Instagram 1080×1080</option><option value="1200x630">OG 1200×630</option><option value="1280x720">YouTube 1280×720</option><option value="1080x1920">Story 1080×1920</option></select></div><button class="btn btn-primary" type="button" id="runBtn">Resize</button>');
        $("#runBtn").on("click", function () {
            var f = $("#fileInput")[0].files[0]; if (!f) return alertMsg("Choose an image.");
            var wh = $("#pre").val().split("x"), w = +wh[0], h = +wh[1];
            loadImg(f, function (img) {
                var c = document.getElementById("workCanvas"); c.width = w; c.height = h;
                var ctx = c.getContext("2d"); ctx.fillStyle = "#000"; ctx.fillRect(0, 0, w, h);
                var s = Math.max(w / img.width, h / img.height);
                var dw = img.width * s, dh = img.height * s;
                ctx.drawImage(img, (w - dw) / 2, (h - dh) / 2, dw, dh);
                canvasDownload(c, "social.jpg", "image/jpeg", 0.88);
            });
        });
    }

    if (tool === "json-validator") {
        setActions([["Validate", "v"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            try { JSON.parse($("#src").val()); $("#out").val("Valid JSON."); bump(); }
            catch (err) { $("#out").val(err.message); }
        });
    }
    if (tool === "json-to-csv") {
        setActions([["Convert", "c"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            try {
                var data = JSON.parse($("#src").val());
                if (!Array.isArray(data)) data = [data];
                var keys = Object.keys(data[0] || {});
                var lines = [keys.join(",")];
                data.forEach(function (row) {
                    lines.push(keys.map(function (k) { return '"' + String(row[k] ?? "").replace(/"/g, '""') + '"'; }).join(","));
                });
                $("#out").val(lines.join("\n")); bump();
            } catch (err) { $("#out").val(err.message); }
        });
    }
    if (tool === "xml-formatter") {
        setActions([["Format", "f"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            try {
                var xml = new DOMParser().parseFromString($("#src").val(), "text/xml");
                if (xml.querySelector("parsererror")) throw new Error("Invalid XML");
                $("#out").val(new XMLSerializer().serializeToString(xml)); bump();
            } catch (err) { $("#out").val(err.message); }
        });
    }
    if (tool === "base64-encoder") {
        setActions([["Encode", "e"], ["Decode", "d"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var t = $("#src").val() || "", a = $(this).data("act") || "e";
            try { $("#out").val(a === "d" ? decodeURIComponent(escape(atob(t))) : btoa(unescape(encodeURIComponent(t)))); bump(); }
            catch (err) { $("#out").val("Could not convert."); }
        });
    }
    if (tool === "url-encoder") {
        setActions([["Encode", "e"], ["Decode", "d"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var t = $("#src").val() || "";
            $("#out").val($(this).data("act") === "d" ? decodeURIComponent(t) : encodeURIComponent(t)); bump();
        });
    }
    if (tool === "html-formatter") {
        setActions([["Indent", "i"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var html = $("#src").val() || "", pad = 0;
            html = html.replace(/>\s*</g, ">\n<").split("\n").map(function (line) {
                if (/^<\//.test(line)) pad = Math.max(pad - 1, 0);
                var out = "  ".repeat(pad) + line.trim();
                if (/^<[^/!][^>]*[^/]>$/.test(line) && !/^<(br|img|input|hr|meta|link)\b/i.test(line)) pad++;
                return out;
            }).join("\n");
            $("#out").val(html); bump();
        });
    }
    if (tool === "css-minifier") {
        setActions([["Minify", "m"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            $("#out").val(($("#src").val() || "").replace(/\/\*[\s\S]*?\*\//g, "").replace(/\s+/g, " ").replace(/\s*([{}:;,])\s*/g, "$1").trim()); bump();
        });
    }
    if (tool === "js-minifier") {
        setActions([["Minify", "m"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            $("#out").val(($("#src").val() || "").replace(/\/\/.*$/gm, "").replace(/\/\*[\s\S]*?\*\//g, "").replace(/\s+/g, " ").trim()); bump();
        });
    }
    if (tool === "jwt-decoder") {
        setActions([["Decode", "d"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            try {
                var p = ($("#src").val() || "").split(".");
                function dec(s) {
                    s = (s || "").replace(/-/g, "+").replace(/_/g, "/");
                    while (s.length % 4) s += "=";
                    var json = decodeURIComponent(escape(atob(s)));
                    return JSON.stringify(JSON.parse(json), null, 2);
                }
                $("#out").val("Header\n" + dec(p[0]) + "\n\nPayload\n" + dec(p[1])); bump();
            } catch (err) { $("#out").val("Not a valid JWT."); }
        });
    }
    if (tool === "uuid-generator") {
        function uuid() { return crypto.randomUUID ? crypto.randomUUID() : "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, function (c) { var r = crypto.getRandomValues(new Uint8Array(1))[0] % 16; return (c === "x" ? r : (r & 0x3 | 0x8)).toString(16); }); }
        $("#runBtn").on("click", function () {
            var n = parseInt($("#n").val(), 10) || 1, a = [];
            for (var i = 0; i < n; i++) a.push(uuid());
            $("#out").val(a.join("\n")); bump();
        });
    }
    if (tool === "hash-generator") {
        function md5cycle() { return ""; }
        $("#runBtn").on("click", async function () {
            var t = $("#src").val() || "", algo = $("#algo").val();
            if (algo === "MD5") {
                var r = await fetch(base + "/api/hash.php", { method: "POST", body: new URLSearchParams({ text: t, algo: "md5" }) });
                var j = await r.json();
                if (j.error) { $("#out").text(j.error); alertMsg(j.error); return; }
                $("#out").text(j.hash); bump(); return;
            }
            var buf = await crypto.subtle.digest(algo, new TextEncoder().encode(t));
            $("#out").text(Array.from(new Uint8Array(buf)).map(function (b) { return b.toString(16).padStart(2, "0"); }).join("")); bump();
        });
    }
    if (tool === "timestamp-converter") {
        if (!$("#copyOut").length) $("<button class='btn' type='button' id='copyOut'>Copy</button>").insertAfter("#out");
        $("#nowBtn").on("click", function () { $("#unix").val(Math.floor(Date.now() / 1000)); $("#dt").val(new Date().toISOString().slice(0, 16)); });
        $("#toDate").on("click", function () { var n = parseInt($("#unix").val(), 10); $("#out").text(new Date(n * 1000).toString()); bump(); });
        $("#toUnix").on("click", function () { $("#out").text(String(Math.floor(new Date($("#dt").val()).getTime() / 1000))); bump(); });
    }
    if (tool === "regex-tester") {
        $("#src, #pattern, #fI, #fG, #fM").on("input change", function () {
            try {
                var f = ($("#fI").is(":checked") ? "i" : "") + ($("#fG").is(":checked") ? "g" : "") + ($("#fM").is(":checked") ? "m" : "");
                var re = new RegExp($("#pattern").val(), f);
                var m = $("#src").val().match(re);
                $("#reOut").text(m ? m.length + " match(es): " + m.slice(0, 20).join(", ") : "No matches");
            } catch (err) { $("#reOut").text(err.message); }
        });
    }

    function hexToRgb(hex) {
        hex = hex.replace("#", "");
        if (hex.length === 3) hex = hex.split("").map(function (c) { return c + c; }).join("");
        var n = parseInt(hex, 16);
        return { r: (n >> 16) & 255, g: (n >> 8) & 255, b: n & 255 };
    }
    function rgbToHex(r, g, b) {
        return "#" + [r, g, b].map(function (v) { return Math.max(0, Math.min(255, v | 0)).toString(16).padStart(2, "0"); }).join("");
    }
    function rgbToHsl(r, g, b) {
        r /= 255; g /= 255; b /= 255;
        var max = Math.max(r, g, b), min = Math.min(r, g, b), h, s, l = (max + min) / 2;
        if (max === min) h = s = 0;
        else {
            var d = max - min;
            s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
            h = max === r ? (g - b) / d + (g < b ? 6 : 0) : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
            h /= 6;
        }
        return { h: Math.round(h * 360), s: Math.round(s * 100), l: Math.round(l * 100) };
    }
    if (tool === "color-picker") {
        $("#designOpts").html('<input id="c" type="color" value="#0b6e4f">');
        function up() { var hex = $("#c").val(), rgb = hexToRgb(hex), hsl = rgbToHsl(rgb.r, rgb.g, rgb.b); $("#designPreview").css({ height: "80px", background: hex, borderRadius: "12px" }); $("#out").val(hex + "\nrgb(" + rgb.r + ", " + rgb.g + ", " + rgb.b + ")\nhsl(" + hsl.h + ", " + hsl.s + "%, " + hsl.l + "%)"); }
        $("#c").on("input", up); up();
    }
    if (tool === "hex-to-rgb") {
        $("#designOpts").html('<div class="field"><label>HEX</label><input id="c" value="#0b6e4f"></div>');
        $("#c").on("input", function () { try { var rgb = hexToRgb(this.value); $("#out").val("rgb(" + rgb.r + ", " + rgb.g + ", " + rgb.b + ")"); } catch (e) {} });
    }
    if (tool === "rgb-to-hex") {
        $("#designOpts").html('<div class="field"><label>R</label><input id="r" type="number" value="11"></div><div class="field"><label>G</label><input id="g" type="number" value="110"></div><div class="field"><label>B</label><input id="b" type="number" value="79"></div>');
        $("#r,#g,#b").on("input", function () { $("#out").val(rgbToHex(+$("#r").val(), +$("#g").val(), +$("#b").val())); });
    }
    if (tool === "hex-to-hsl") {
        $("#designOpts").html('<div class="field"><label>HEX</label><input id="c" value="#0b6e4f"></div>');
        $("#c").on("input", function () { var rgb = hexToRgb(this.value), hsl = rgbToHsl(rgb.r, rgb.g, rgb.b); $("#out").val("hsl(" + hsl.h + ", " + hsl.s + "%, " + hsl.l + "%)"); });
    }
    if (tool === "gradient-generator") {
        $("#designOpts").html('<input id="c1" type="color" value="#0b6e4f"><input id="c2" type="color" value="#e8a317"><input id="ang" type="number" value="135">');
        function g() { var css = "linear-gradient(" + $("#ang").val() + "deg, " + $("#c1").val() + ", " + $("#c2").val() + ")"; $("#designPreview").css({ height: "120px", background: css, borderRadius: "12px" }); $("#out").val("background: " + css + ";"); }
        $("#c1,#c2,#ang").on("input", g); g();
    }
    if (tool === "box-shadow-generator") {
        $("#designOpts").html('<label>X <input id="x" type="range" min="-40" max="40" value="4"></label><label>Y <input id="y" type="range" min="-40" max="40" value="8"></label><label>Blur <input id="bl" type="range" min="0" max="60" value="20"></label><input id="c" type="color" value="#1c1915">');
        function s() { var css = $("#x").val() + "px " + $("#y").val() + "px " + $("#bl").val() + "px " + $("#c").val() + "55"; $("#designPreview").css({ height: "80px", background: "#fff", boxShadow: css, borderRadius: "12px" }); $("#out").val("box-shadow: " + css + ";"); }
        $("#x,#y,#bl,#c").on("input", s); s();
    }
    if (tool === "border-radius-generator") {
        $("#designOpts").html('<label>Radius <input id="r" type="range" min="0" max="80" value="16"></label>');
        function r() { $("#designPreview").css({ height: "80px", background: "#0b6e4f", borderRadius: $("#r").val() + "px" }); $("#out").val("border-radius: " + $("#r").val() + "px;"); }
        $("#r").on("input", r); r();
    }
    if (tool === "css-button-generator") {
        $("#designOpts").html('<input id="c" type="color" value="#0b6e4f"><label>Pad <input id="p" type="range" min="6" max="24" value="12"></label><label>Radius <input id="r" type="range" min="0" max="40" value="999"></label>');
        function b() { var css = "background:" + $("#c").val() + ";color:#fff;border:0;padding:" + $("#p").val() + "px 18px;border-radius:" + $("#r").val() + "px;font-weight:600;"; $("#designPreview").html("<button type='button' style='" + css + "'>Button</button>"); $("#out").val("button { " + css + " }"); }
        $("#c,#p,#r").on("input", b); b();
    }
    if (tool === "palette-generator") {
        $("#designOpts").html('<input id="c" type="color" value="#0b6e4f">');
        function pal() {
            var rgb = hexToRgb($("#c").val()), html = "", css = [];
            for (var i = -2; i <= 2; i++) {
                var l = Math.max(0, Math.min(255, rgb.r + i * 28)), g = Math.max(0, Math.min(255, rgb.g + i * 20)), b = Math.max(0, Math.min(255, rgb.b + i * 16));
                var hex = rgbToHex(l, g, b); html += "<span style='flex:1;height:70px;background:" + hex + "'></span>"; css.push(hex);
            }
            $("#designPreview").css({ display: "flex", overflow: "hidden", borderRadius: "12px" }).html(html); $("#out").val(css.join("\n"));
        }
        $("#c").on("input", pal); pal();
    }
    if (tool === "contrast-checker") {
        $("#designOpts").html('<label>Text <input id="c1" type="color" value="#1c1915"></label><label>Background <input id="c2" type="color" value="#f3efe6"></label>');
        function lum(c) { var a = [c.r, c.g, c.b].map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * a[0] + 0.7152 * a[1] + 0.0722 * a[2]; }
        function chk() {
            var a = lum(hexToRgb($("#c1").val())), b = lum(hexToRgb($("#c2").val()));
            var ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
            $("#designPreview").css({ padding: "16px", background: $("#c2").val(), color: $("#c1").val(), borderRadius: "12px" }).text("The quick brown fox");
            $("#out").val("Contrast " + ratio.toFixed(2) + ":1 · AA " + (ratio >= 4.5 ? "pass" : "fail") + " · AAA " + (ratio >= 7 ? "pass" : "fail"));
        }
        $("#c1,#c2").on("input", chk); chk();
    }

    if (tool === "meta-tag-generator") {
        $("#seoFields").html('<div class="field"><label>Title</label><input id="t"></div><div class="field"><label>Description</label><textarea id="d" style="min-height:80px"></textarea></div><div class="field"><label>Keywords</label><input id="k"></div>');
        $("#runBtn").on("click", function () {
            $("#out").val('<title>' + $("#t").val() + '</title>\n<meta name="description" content="' + $("#d").val().replace(/"/g, "&quot;") + '">\n<meta name="keywords" content="' + $("#k").val().replace(/"/g, "&quot;") + '">'); bump();
        });
    }
    if (tool === "meta-tag-analyzer") {
        $("#seoFields").html('<div class="field"><label>Title</label><input id="t"></div><div class="field"><label>Description</label><textarea id="d" style="min-height:80px"></textarea></div>');
        $("#runBtn").on("click", function () {
            var t = $("#t").val().length, d = $("#d").val().length;
            $("#out").val("Title: " + t + " chars (aim 50–60)\nDescription: " + d + " chars (aim 150–160)"); bump();
        });
    }
    if (tool === "open-graph-generator") {
        $("#seoFields").html('<div class="field"><label>Title</label><input id="t"></div><div class="field"><label>Description</label><textarea id="d" style="min-height:80px"></textarea></div><div class="field"><label>Image URL</label><input id="i"></div><div class="field"><label>Page URL</label><input id="u"></div>');
        $("#runBtn").on("click", function () {
            $("#out").val('<meta property="og:title" content="' + $("#t").val() + '">\n<meta property="og:description" content="' + $("#d").val() + '">\n<meta property="og:image" content="' + $("#i").val() + '">\n<meta property="og:url" content="' + $("#u").val() + '">'); bump();
        });
    }
    if (tool === "robots-txt-generator") {
        $("#seoFields").html('<div class="field"><label>Disallow paths (one per line)</label><textarea id="d" style="min-height:80px">/admin/\n/api/</textarea></div><div class="field"><label>Sitemap URL</label><input id="s"></div>');
        $("#runBtn").on("click", function () {
            var lines = ["User-agent: *", "Allow: /"];
            ($("#d").val() || "").split(/\n/).forEach(function (p) { if (p.trim()) lines.push("Disallow: " + p.trim()); });
            if ($("#s").val()) lines.push("", "Sitemap: " + $("#s").val());
            $("#out").val(lines.join("\n")); bump();
        });
    }
    if (tool === "sitemap-generator") {
        $("#seoFields").html('<div class="field"><label>URLs (one per line)</label><textarea id="u" style="min-height:120px"></textarea></div>');
        $("#runBtn").on("click", function () {
            var xml = '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n';
            ($("#u").val() || "").split(/\n/).forEach(function (u) { if (u.trim()) xml += "  <url><loc>" + u.trim() + "</loc></url>\n"; });
            $("#out").val(xml + "</urlset>"); bump();
        });
    }
    if (tool === "schema-markup-generator") {
        $("#seoFields").html('<div class="field"><label>Type</label><select id="ty"><option>Article</option><option>Organization</option><option>FAQPage</option></select></div><div class="field"><label>Name</label><input id="n"></div><div class="field"><label>Description</label><textarea id="d" style="min-height:80px"></textarea></div>');
        $("#runBtn").on("click", function () {
            $("#out").val(JSON.stringify({ "@context": "https://schema.org", "@type": $("#ty").val(), name: $("#n").val(), description: $("#d").val() }, null, 2)); bump();
        });
    }
    if (tool === "keyword-density-checker") {
        setActions([["Analyze", "a"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var words = ($("#src").val() || "").toLowerCase().match(/[a-z0-9']+/g) || [];
            var map = {}, total = words.length;
            words.forEach(function (w) { if (w.length > 2) map[w] = (map[w] || 0) + 1; });
            var rows = Object.keys(map).map(function (k) { return [k, map[k], ((map[k] / total) * 100).toFixed(2)]; });
            rows.sort(function (a, b) { return b[1] - a[1]; });
            $("#out").val(rows.slice(0, 40).map(function (r) { return r[0] + "\t" + r[1] + "\t" + r[2] + "%"; }).join("\n")); bump();
        });
    }
    if (tool === "utm-builder") {
        $("#seoFields").html('<div class="field"><label>URL</label><input id="u" placeholder="https://example.com/page"></div><div class="field"><label>utm_source</label><input id="s"></div><div class="field"><label>utm_medium</label><input id="m"></div><div class="field"><label>utm_campaign</label><input id="c"></div>');
        $("#runBtn").on("click", function () {
            var u = $("#u").val(); if (!u) return;
            var q = ["utm_source=" + encodeURIComponent($("#s").val()), "utm_medium=" + encodeURIComponent($("#m").val()), "utm_campaign=" + encodeURIComponent($("#c").val())].join("&");
            $("#out").val(u + (u.indexOf("?") >= 0 ? "&" : "?") + q); bump();
        });
    }
    if (tool === "url-shortener") {
        $("#seoFields").html('<div class="field"><label>Long URL</label><input id="u" placeholder="https://"></div>');
        $("#runBtn").on("click", function () {
            $.post(base + "/api/shorten.php", { url: $("#u").val() }, function (j) {
                if (j.error) { $("#out").val(j.error); alertMsg(j.error); }
                else { $("#out").val(j.short); bump("Short URL ready. Click Copy."); }
            }, "json").fail(function () { $("#out").val("Could not shorten. Check MySQL is running."); alertMsg("Could not shorten. Check MySQL is running."); });
        });
    }
    if (tool === "serp-preview") {
        $("#seoFields").html('<div class="field"><label>Title</label><input id="t"></div><div class="field"><label>URL</label><input id="u" value="https://example.com/page"></div><div class="field"><label>Description</label><textarea id="d" style="min-height:80px"></textarea></div>');
        $("#runBtn").on("click", function () {
            $("#serpBox").removeClass("hidden").html('<div class="serp-url"></div><div class="serp-title"></div><div class="serp-desc"></div>');
            $("#serpBox .serp-url").text($("#u").val()); $("#serpBox .serp-title").text($("#t").val()); $("#serpBox .serp-desc").text($("#d").val());
            $("#out").val("Title " + $("#t").val().length + " chars · Description " + $("#d").val().length + " chars"); bump();
        });
    }

    function linesFrom(topic, templates) {
        return templates.map(function (t) { return t.replace(/\{t\}/g, topic); }).join("\n");
    }
    if (tool === "instagram-caption-generator") {
        setActions([["Generate", "g"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var t = ($("#src").val() || "this moment").trim();
            $("#out").val(linesFrom(t, ["{t} — still thinking about this.", "A little {t} energy today.", "Saving this {t} for later.", "Soft light, {t}, and a quiet caption."])); bump();
        });
    }
    if (tool === "youtube-title-generator") {
        setActions([["Generate", "g"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var t = ($("#src").val() || "my topic").trim();
            $("#out").val(linesFrom(t, ["How to {t} (simple steps)", "{t} explained in 10 minutes", "I tried {t} so you don’t have to", "The {t} guide I wish I had"])); bump();
        });
    }
    if (tool === "youtube-description-generator") {
        setActions([["Generate", "g"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var t = ($("#src").val() || "this video").trim();
            $("#out").val("In this video: " + t + "\n\nTimestamps:\n0:00 Intro\n\nLinks:\n- Add your site\n\n#" + t.replace(/\s+/g, "")); bump();
        });
    }
    if (tool === "hashtag-generator") {
        setActions([["Generate", "g"]]);
        $(document).on("click", "[data-act], #runMain", function () {
            var parts = ($("#src").val() || "").split(/[\s,]+/).filter(Boolean);
            $("#out").val(parts.map(function (p) { return "#" + p.replace(/[^a-zA-Z0-9]/g, ""); }).join(" ")); bump();
        });
    }
    if (tool === "youtube-thumbnail-downloader") {
        $("#runBtn").on("click", function () {
            var v = $("#yt").val() || "", id = "";
            var m = v.match(/[?&]v=([^&]+)/) || v.match(/youtu\.be\/([^?]+)/) || v.match(/^[\w-]{11}$/);
            id = m ? m[1] || m[0] : "";
            if (!id) return alertMsg("Paste a YouTube URL or 11-character video ID.");
            var sizes = ["maxresdefault", "sddefault", "hqdefault", "mqdefault"];
            var html = "";
            sizes.forEach(function (s) {
                var src = "https://i.ytimg.com/vi/" + id + "/" + s + ".jpg";
                html += "<div><img src='" + src + "' alt='" + s + "'><p><a class='btn' href='" + src + "' download target='_blank' rel='noopener'>Open " + s + "</a></p></div>";
            });
            $("#thumbs").html(html); bump("Thumbnails loaded.");
        });
    }
})(jQuery);
