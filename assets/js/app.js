(function ($) {
    "use strict";

    var API_IMAGE = (window.TOOLMINT_BASE || "") + "/api/image.php";
    var API_PDF = (window.TOOLMINT_BASE || "") + "/api/pdf.php";
    var API_STATS = (window.TOOLMINT_BASE || "") + "/api/stats.php";

    function baseFromLinks() {
        var logo = document.querySelector(".logo");
        if (!logo) return "";
        return logo.getAttribute("href").replace(/\/+$/, "");
    }
    window.TOOLMINT_BASE = baseFromLinks();
    API_IMAGE = window.TOOLMINT_BASE + "/api/image.php";
    API_PDF = window.TOOLMINT_BASE + "/api/pdf.php";
    API_STATS = window.TOOLMINT_BASE + "/api/stats.php";

    var noticeTimer;
    function toastEl() {
        var $t = $("#toolToast");
        if (!$t.length) {
            $t = $('<div id="toolToast" role="status" aria-live="polite"></div>').appendTo("body");
        }
        return $t;
    }
    window.toolmintNotice = function (msg, kind) {
        kind = kind === "ok" ? "ok" : (msg ? "err" : "");
        var $inline = $("#toolAlert, #cvAlert");
        var $toast = toastEl();
        clearTimeout(noticeTimer);
        $inline.removeClass("is-on is-ok is-err");
        $toast.removeClass("is-on is-ok is-err");
        if (!msg) {
            $inline.text("");
            $toast.text("");
            return;
        }
        $inline.text(msg).addClass("is-on " + (kind === "ok" ? "is-ok" : "is-err"));
        $toast.text(msg).addClass("is-on " + (kind === "ok" ? "is-ok" : "is-err"));
        noticeTimer = setTimeout(function () {
            $toast.removeClass("is-on");
            if (kind === "ok") {
                $inline.removeClass("is-on is-ok").text("");
            }
        }, kind === "ok" ? 3200 : 5200);
    };
    window.toolmintCopy = function (text, okMsg) {
        text = String(text == null ? "" : text);
        if (!$.trim(text) || text === "••••••••••••••••" || text === "—") {
            window.toolmintNotice("Nothing to copy yet.", "err");
            return Promise.resolve(false);
        }
        var done = function () {
            window.toolmintNotice(okMsg || "Copied to clipboard.", "ok");
            return true;
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text).then(done).catch(function () {
                window.toolmintNotice("Could not copy. Select the text and copy manually.", "err");
                return false;
            });
        }
        try {
            var $tmp = $("<textarea>").css({ position: "fixed", left: "-9999px" }).val(text).appendTo("body");
            $tmp[0].select();
            document.execCommand("copy");
            $tmp.remove();
            return Promise.resolve(done());
        } catch (err) {
            window.toolmintNotice("Could not copy. Select the text and copy manually.", "err");
            return Promise.resolve(false);
        }
    };

    $(".nav-toggle").on("click", function () {
        var open = $(".site-nav").toggleClass("is-open").hasClass("is-open");
        $(this).attr("aria-expanded", open ? "true" : "false");
    });

    function filterTools() {
        var q = ($("#toolSearch").val() || "").toLowerCase().trim();
        var cat = $(".filter-btn.is-active").attr("data-filter") || "all";

        $(".cat-block").each(function () {
            var $block = $(this);
            var blockCat = $block.attr("id") || "";
            var anyCard = false;

            $block.find(".tool-card").each(function () {
                var hay = ($(this).attr("data-search") || "").toLowerCase();
                var cardCat = $(this).attr("data-cat") || blockCat;
                var matchQ = !q || hay.indexOf(q) !== -1;
                var matchCat = cat === "all" || cardCat === cat || blockCat === cat;
                var show = matchQ && matchCat;
                $(this).toggle(show);
                if (show) anyCard = true;
            });

            $block.toggle(anyCard);
        });
    }

    $(document).on("click", ".filter-btn", function (e) {
        e.preventDefault();
        $(".filter-btn").removeClass("is-active");
        $(this).addClass("is-active");
        filterTools();
    });
    $("#toolSearch").on("input", filterTools);
    if ($("#toolSearch").val()) {
        filterTools();
    }

    function escHtml(s) {
        return $("<div>").text(s || "").html();
    }
    function highlightMatch(text, q) {
        var out = escHtml(text);
        if (!q) return out;
        var safe = q.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        try {
            return out.replace(new RegExp("(" + safe + ")", "ig"), "<mark>$1</mark>");
        } catch (err) {
            return out;
        }
    }
    function rankTools(q) {
        q = (q || "").toLowerCase().trim();
        if (!q) return [];
        var list = window.TOOLMINT_TOOLS || [];
        var words = q.split(/\s+/).filter(Boolean);
        var scored = [];
        for (var i = 0; i < list.length; i++) {
            var item = list[i];
            var name = (item.name || "").toLowerCase();
            var hay = item.hay || "";
            var score = 0;
            if (name === q) score = 100;
            else if (name.indexOf(q) === 0) score = 90;
            else if (name.indexOf(q) >= 0) score = 70;
            else if (hay.indexOf(q) >= 0) score = 40;
            else if (words.length && words.every(function (w) { return hay.indexOf(w) >= 0; })) score = 25;
            if (score) scored.push({ item: item, score: score });
        }
        scored.sort(function (a, b) {
            if (b.score !== a.score) return b.score - a.score;
            return a.item.name.localeCompare(b.item.name);
        });
        return scored.slice(0, 8).map(function (row) { return row.item; });
    }
    function bindToolSuggest($input) {
        if (!$input.length) return;
        var $wrap = $input.closest(".search-wrap");
        var $list = $wrap.find(".suggest-list");
        var $form = $input.closest("form");
        var active = -1;
        var results = [];

        function closeList() {
            $list.attr("hidden", true).empty();
            $input.attr("aria-expanded", "false");
            active = -1;
        }
        function setActive(i) {
            var $items = $list.find(".suggest-item");
            if (!$items.length) return;
            active = (i + $items.length) % $items.length;
            $items.removeClass("is-active").eq(active).addClass("is-active");
            $input.attr("aria-activedescendant", $items.eq(active).attr("id") || "");
        }
        function render() {
            var q = ($input.val() || "").trim();
            results = rankTools(q);
            $list.empty();
            if (!q) {
                closeList();
                return;
            }
            if (!results.length) {
                $list.append('<li class="suggest-empty">No matching tools</li>');
                $list.removeAttr("hidden");
                $input.attr("aria-expanded", "true");
                active = -1;
                return;
            }
            results.forEach(function (item, i) {
                var id = ($list.attr("id") || "suggest") + "-" + i;
                var $li = $("<li/>", { class: "suggest-item", id: id, role: "option" });
                $li.append($("<span class='suggest-name'/>").html(highlightMatch(item.name, q)));
                $li.append($("<span class='suggest-meta'/>").text(item.cat));
                $li.append($("<span class='suggest-short'/>").text(item.short));
                $li.attr("data-url", item.url);
                $list.append($li);
            });
            $list.removeAttr("hidden");
            $input.attr("aria-expanded", "true");
            active = -1;
        }
        function go(url) {
            if (url) window.location.href = url;
        }

        $input.on("input", render);
        $input.on("focus", function () {
            if (($input.val() || "").trim()) render();
        });
        $input.on("keydown", function (e) {
            var open = !$list.attr("hidden");
            if (e.key === "ArrowDown") {
                e.preventDefault();
                if (!open) render();
                setActive(active + 1);
            } else if (e.key === "ArrowUp") {
                e.preventDefault();
                setActive(active - 1);
            } else if (e.key === "Escape") {
                closeList();
            } else if (e.key === "Enter") {
                if (open && results.length) {
                    e.preventDefault();
                    var idx = active >= 0 ? active : 0;
                    go(results[idx].url);
                }
            }
        });
        $list.on("mousedown", ".suggest-item", function (e) {
            e.preventDefault();
            go($(this).attr("data-url"));
        });
        $list.on("mouseenter", ".suggest-item", function () {
            setActive($(this).index(".suggest-item"));
        });
        $form.on("submit", function (e) {
            if (!$list.attr("hidden") && results.length) {
                e.preventDefault();
                go(results[active >= 0 ? active : 0].url);
            }
        });
        $(document).on("click", function (e) {
            if (!$wrap.is(e.target) && $wrap.has(e.target).length === 0) closeList();
        });
    }
    bindToolSuggest($("#toolSearch"));
    bindToolSuggest($("#headerSearch"));

    function bytes(n) {
        n = Number(n) || 0;
        if (n < 1024) return n + " B";
        if (n < 1048576) return (n / 1024).toFixed(1) + " KB";
        return (n / 1048576).toFixed(2) + " MB";
    }

    function showAlert(msg, kind) {
        window.toolmintNotice(msg || "", kind || (msg ? "err" : ""));
    }
    function showOk(msg) {
        window.toolmintNotice(msg, "ok");
    }

    function bump(slug) {
        try {
            $.post(API_STATS, { slug: slug });
        } catch (e) {}
    }

    function bindDropzone() {
        var $dz = $(".dropzone");
        if (!$dz.length) return;
        var inputId = $dz.data("input");
        var $input = $("#" + inputId);
        $dz.on("click", function (e) {
            if (e.target.tagName !== "INPUT") $input.trigger("click");
        });
        $dz.on("dragover", function (e) {
            e.preventDefault();
            $dz.addClass("is-drag");
        });
        $dz.on("dragleave drop", function (e) {
            e.preventDefault();
            $dz.removeClass("is-drag");
        });
        $dz.on("drop", function (e) {
            var files = e.originalEvent.dataTransfer.files;
            if (!files || !files.length) return;
            var dt = new DataTransfer();
            for (var i = 0; i < files.length; i++) dt.items.add(files[i]);
            $input[0].files = dt.files;
            $input.trigger("change");
        });
        $input.on("change", function () {
            var files = this.files;
            var $list = $("#fileList").empty();
            if (!files) return;
            for (var i = 0; i < files.length; i++) {
                $list.append("<li><span>" + $("<div>").text(files[i].name).html() + "</span><span>" + bytes(files[i].size) + "</span></li>");
            }
            showAlert("");
        });
    }
    bindDropzone();

    $("#quality").on("input", function () {
        $("#qualityVal").text(this.value);
    });

    function postFile(url, data, $btn) {
        showAlert("");
        var label = $btn.text();
        $btn.prop("disabled", true).text("Working…");
        return fetch(url, { method: "POST", body: data })
            .then(function (res) {
                var type = res.headers.get("Content-Type") || "";
                if (!res.ok || type.indexOf("application/json") !== -1) {
                    return res.json().then(function (j) {
                        throw new Error(j.error || "Request failed");
                    }).catch(function (err) {
                        if (err && err.message && err.message !== "Request failed") throw err;
                        throw new Error((err && err.message) || "Request failed");
                    });
                }
                var name = "download";
                var dispo = res.headers.get("Content-Disposition") || "";
                var m = dispo.match(/filename="([^"]+)"/);
                if (m) name = m[1];
                return res.blob().then(function (blob) {
                    return {
                        blob: blob,
                        name: name,
                        orig: res.headers.get("X-Original-Size"),
                        neu: res.headers.get("X-New-Size"),
                        w: res.headers.get("X-Width"),
                        h: res.headers.get("X-Height")
                    };
                });
            })
            .finally(function () {
                $btn.prop("disabled", false).text(label);
            });
    }

    function setDownload(id, blob, name) {
        var url = URL.createObjectURL(blob);
        var $a = $(id);
        $a.attr({ href: url, download: name });
        $("#result").addClass("is-on");
        showOk("Success. Click Download to save your file.");
        return url;
    }

    function processImageClient(file, opts) {
        return new Promise(function (resolve, reject) {
            var img = new Image();
            var src = URL.createObjectURL(file);
            img.onload = function () {
                var w = img.width;
                var h = img.height;
                if (opts.mode === "resize") {
                    var tw = parseInt(opts.width, 10) || 0;
                    var th = parseInt(opts.height, 10) || 0;
                    if (!tw && !th) {
                        URL.revokeObjectURL(src);
                        return reject(new Error("Enter a width, a height, or both."));
                    }
                    if (opts.lock || !tw || !th) {
                        var ratio = w / Math.max(1, h);
                        if (!tw) tw = Math.round(th * ratio);
                        else if (!th) th = Math.round(tw / ratio);
                    }
                    w = Math.max(1, Math.min(8000, tw));
                    h = Math.max(1, Math.min(8000, th));
                }
                var canvas = document.createElement("canvas");
                canvas.width = w;
                canvas.height = h;
                var ctx = canvas.getContext("2d");
                if (opts.whiteBg) {
                    ctx.fillStyle = "#ffffff";
                    ctx.fillRect(0, 0, w, h);
                }
                ctx.drawImage(img, 0, 0, w, h);
                var mime = opts.mime;
                var q = (opts.quality || 80) / 100;
                canvas.toBlob(function (blob) {
                    URL.revokeObjectURL(src);
                    if (!blob) return reject(new Error("Could not process this image in the browser."));
                    resolve({ blob: blob, name: opts.name, orig: String(file.size), neu: String(blob.size), w: String(w), h: String(h) });
                }, mime, mime === "image/png" ? undefined : q);
            };
            img.onerror = function () {
                URL.revokeObjectURL(src);
                reject(new Error("Could not read that image."));
            };
            img.src = src;
        });
    }

    function imageWithFallback(phpPromise, fallbackFn) {
        return phpPromise.catch(function (err) {
            var msg = (err && err.message) || "";
            if (/GD|Could not save|Could not read that image/i.test(msg)) {
                return fallbackFn();
            }
            throw err;
        });
    }

    var tool = $(".workspace").data("tool");

    if (tool === "image-compressor") {
        $("#runBtn").on("click", function () {
            var f = $("#fileInput")[0].files[0];
            if (!f) return showAlert("Choose an image first.");
            var fd = new FormData();
            fd.append("action", "compress");
            fd.append("quality", $("#quality").val());
            fd.append("file", f);
            var $btn = $(this);
            imageWithFallback(postFile(API_IMAGE, fd, $btn), function () {
                var mime = f.type || "image/jpeg";
                if (mime === "image/png") mime = "image/png";
                else if (mime === "image/webp") mime = "image/webp";
                else mime = "image/jpeg";
                var ext = mime === "image/png" ? "png" : mime === "image/webp" ? "webp" : "jpg";
                return processImageClient(f, { mime: mime, quality: parseInt($("#quality").val(), 10), name: "compressed." + ext });
            })
                .then(function (r) {
                    $("#origSize").text(bytes(r.orig || f.size));
                    $("#newSize").text(bytes(r.neu || r.blob.size));
                    setDownload("#downloadBtn", r.blob, r.name);
                })
                .catch(function (err) { showAlert(err.message); });
        });
    }

    if (tool === "image-resizer") {
        $("#runBtn").on("click", function () {
            var f = $("#fileInput")[0].files[0];
            if (!f) return showAlert("Choose an image first.");
            var fd = new FormData();
            fd.append("action", "resize");
            fd.append("width", $("#width").val());
            fd.append("height", $("#height").val());
            if ($("#lock").is(":checked")) fd.append("lock", "1");
            fd.append("file", f);
            var $btn = $(this);
            imageWithFallback(postFile(API_IMAGE, fd, $btn), function () {
                var mime = f.type || "image/jpeg";
                var ext = mime === "image/png" ? "png" : mime === "image/webp" ? "webp" : "jpg";
                return processImageClient(f, {
                    mode: "resize",
                    width: $("#width").val(),
                    height: $("#height").val(),
                    lock: $("#lock").is(":checked"),
                    mime: mime === "image/png" ? "image/png" : "image/jpeg",
                    quality: 90,
                    name: "resized." + ext
                });
            })
                .then(function (r) {
                    $("#dims").text((r.w || "?") + " × " + (r.h || "?"));
                    $("#newSize").text(bytes(r.neu || r.blob.size));
                    setDownload("#downloadBtn", r.blob, r.name);
                })
                .catch(function (err) { showAlert(err.message); });
        });
    }

    if (tool === "jpg-to-png" || tool === "png-to-jpg") {
        $("#runBtn").on("click", function () {
            var f = $("#fileInput")[0].files[0];
            if (!f) return showAlert("Choose an image first.");
            var fd = new FormData();
            fd.append("action", tool);
            fd.append("quality", $("#quality").val() || "85");
            fd.append("file", f);
            var $btn = $(this);
            imageWithFallback(postFile(API_IMAGE, fd, $btn), function () {
                if (tool === "jpg-to-png") {
                    return processImageClient(f, { mime: "image/png", name: "converted.png" });
                }
                return processImageClient(f, { mime: "image/jpeg", quality: parseInt($("#quality").val() || "85", 10), whiteBg: true, name: "converted.jpg" });
            })
                .then(function (r) {
                    if ($("#origSize").length) $("#origSize").text(bytes(r.orig || f.size));
                    if ($("#newSize").length) $("#newSize").text(bytes(r.neu || r.blob.size));
                    setDownload("#downloadBtn", r.blob, r.name);
                })
                .catch(function (err) { showAlert(err.message); });
        });
    }

    if (tool === "jpg-to-pdf") {
        $("#runBtn").on("click", function () {
            var files = $("#fileInput")[0].files;
            if (!files || !files.length) return showAlert("Choose at least one image.");
            var fd = new FormData();
            fd.append("action", "jpg-to-pdf");
            for (var i = 0; i < files.length; i++) fd.append("files[]", files[i]);
            postFile(API_PDF, fd, $(this))
                .then(function (r) { setDownload("#downloadBtn", r.blob, r.name); })
                .catch(function (err) { showAlert(err.message); });
        });
    }

    if (tool === "merge-pdf") {
        $("#runBtn").on("click", function () {
            var files = $("#fileInput")[0].files;
            if (!files || files.length < 2) return showAlert("Choose at least two PDF files.");
            var fd = new FormData();
            fd.append("action", "merge");
            for (var i = 0; i < files.length; i++) fd.append("files[]", files[i]);
            postFile(API_PDF, fd, $(this))
                .then(function (r) { setDownload("#downloadBtn", r.blob, r.name); })
                .catch(function (err) { showAlert(err.message); });
        });
    }

    function countWords(text) {
        var t = text.replace(/\s+/g, " ").trim();
        if (!t) return { words: 0, chars: 0, sentences: 0, paragraphs: 0, read: "0 min" };
        var words = t.split(" ").filter(Boolean).length;
        var chars = text.length;
        var sentences = (text.match(/[.!?…]+/g) || []).length || (t ? 1 : 0);
        var paragraphs = text.split(/\n\s*\n/).filter(function (p) { return p.trim(); }).length || (t ? 1 : 0);
        var mins = Math.max(1, Math.round(words / 200));
        return { words: words, chars: chars, sentences: sentences, paragraphs: paragraphs, read: words ? mins + " min" : "0 min" };
    }

    if (tool === "word-counter") {
        $("#textInput").on("input", function () {
            var c = countWords(this.value);
            $("#words").text(c.words);
            $("#chars").text(c.chars);
            $("#sentences").text(c.sentences);
            $("#paragraphs").text(c.paragraphs);
            $("#read").text(c.read);
        });
    }

    if (tool === "character-counter") {
        $("#textInput").on("input", function () {
            var t = this.value;
            var withS = t.length;
            var without = t.replace(/\s/g, "").length;
            var bytesN = new TextEncoder().encode(t).length;
            $("#with").text(withS);
            $("#without").text(without);
            $("#bytes").text(bytesN);
            $("#titleHint").text(withS + " / 60");
            $("#descHint").text(withS + " / 160");
            $("#smsHint").text(withS + " / 160");
        });
    }

    if (tool === "json-formatter") {
        function runJson(pretty) {
            $("#jsonErr").text("");
            try {
                var obj = JSON.parse($("#jsonInput").val());
                $("#jsonInput").val(pretty ? JSON.stringify(obj, null, 2) : JSON.stringify(obj));
                bump("json-formatter");
                showOk(pretty ? "JSON formatted." : "JSON minified.");
            } catch (err) {
                $("#jsonErr").text(err.message);
                showAlert(err.message);
            }
        }
        $("#beautifyBtn").on("click", function () { runJson(true); });
        $("#minifyBtn").on("click", function () { runJson(false); });
        $("#copyBtn").on("click", function () {
            window.toolmintCopy($("#jsonInput").val(), "JSON copied to clipboard.");
        });
    }

    if (tool === "qr-code-generator") {
        var qr;
        $("#qrBtn").on("click", function () {
            var text = $.trim($("#qrText").val());
            if (!text) return showAlert("Enter a URL or some text.");
            if (typeof QRCode === "undefined") return showAlert("QR library failed to load. Check your internet connection.");
            var size = parseInt($("#qrSize").val(), 10) || 256;
            $("#qrBox").empty();
            qr = new QRCode(document.getElementById("qrBox"), {
                text: text,
                width: size,
                height: size,
                correctLevel: QRCode.CorrectLevel.M
            });
            setTimeout(function () {
                var canvas = $("#qrBox canvas")[0];
                var img = $("#qrBox img")[0];
                var href = canvas ? canvas.toDataURL("image/png") : (img ? img.src : "");
                $("#qrDownload").attr("href", href);
                bump("qr-code-generator");
                showOk("QR code generated. Click Download PNG to save it.");
            }, 80);
        });
    }

    if (tool === "password-generator") {
        var sets = {
            upper: "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
            lower: "abcdefghijklmnopqrstuvwxyz",
            num: "0123456789",
            sym: "!@#$%^&*_-+=?"
        };
        function rand(max) {
            var buf = new Uint32Array(1);
            crypto.getRandomValues(buf);
            return buf[0] % max;
        }
        function generate(announce) {
            var pool = "";
            if ($("#pwUpper").is(":checked")) pool += sets.upper;
            if ($("#pwLower").is(":checked")) pool += sets.lower;
            if ($("#pwNum").is(":checked")) pool += sets.num;
            if ($("#pwSym").is(":checked")) pool += sets.sym;
            if (!pool) {
                showAlert("Select at least one character set.");
                return;
            }
            var len = parseInt($("#pwLen").val(), 10);
            var out = "";
            for (var i = 0; i < len; i++) out += pool[rand(pool.length)];
            $("#pwOut").text(out);
            var score = Math.min(100, len * 4 + (pool.length > 50 ? 20 : 0));
            $("#pwBar").css("width", score + "%");
            $("#pwHint").text(score > 70 ? "Strong random password. Save it in a manager." : "Consider a longer password.");
            bump("password-generator");
            if (announce) showOk("Password generated. Click Copy to save it.");
        }
        $("#pwLen").on("input", function () { $("#pwLenVal").text(this.value); });
        $("#pwBtn").on("click", function () { generate(true); });
        $("#pwCopy").on("click", function () {
            window.toolmintCopy($("#pwOut").text(), "Password copied to clipboard.");
        });
        generate(false);
    }

    if (tool === "percentage-calculator") {
        $("[data-pct]").on("click", function () {
            var a = parseFloat($("#pctA").val());
            var b = parseFloat($("#pctB").val());
            if (isNaN(a) || isNaN(b)) return showAlert("Enter two numbers.");
            var mode = $(this).data("pct");
            var result, explain;
            if (mode === "of") {
                result = (a / 100) * b;
                explain = a + "% of " + b + " is " + result + ".";
            } else if (mode === "is") {
                if (b === 0) return showAlert("Y cannot be zero.");
                result = (a / b) * 100;
                explain = a + " is " + result + "% of " + b + ".";
            } else {
                if (a === 0) return showAlert("Starting value X cannot be zero.");
                result = ((b - a) / a) * 100;
                explain = "Going from " + a + " to " + b + " is a " + result.toFixed(2) + "% change.";
            }
            $("#pctOut").text(typeof result === "number" ? (Math.round(result * 10000) / 10000) : result);
            $("#pctExplain").text(explain);
            showOk("Calculated.");
            bump("percentage-calculator");
        });
    }

    if (tool === "age-calculator") {
        var today = new Date();
        var iso = today.toISOString().slice(0, 10);
        $("#asof").val(iso);
        $("#ageBtn").on("click", function () {
            var dobVal = $("#dob").val();
            var asofVal = $("#asof").val() || iso;
            if (!dobVal) return showAlert("Choose a date of birth.");
            var dob = new Date(dobVal + "T00:00:00");
            var asof = new Date(asofVal + "T00:00:00");
            if (asof < dob) return showAlert("The as-of date is before the birth date.");
            var y = asof.getFullYear() - dob.getFullYear();
            var m = asof.getMonth() - dob.getMonth();
            var d = asof.getDate() - dob.getDate();
            if (d < 0) {
                m -= 1;
                var prev = new Date(asof.getFullYear(), asof.getMonth(), 0);
                d += prev.getDate();
            }
            if (m < 0) {
                y -= 1;
                m += 12;
            }
            var totalDays = Math.round((asof - dob) / 86400000);
            var next = new Date(asof.getFullYear(), dob.getMonth(), dob.getDate());
            if (next < asof) next.setFullYear(next.getFullYear() + 1);
            if (dob.getMonth() === 1 && dob.getDate() === 29 && next.getMonth() !== 1) {
                next = new Date(next.getFullYear(), 1, 28);
            }
            $("#ageY").text(y);
            $("#ageM").text(m);
            $("#ageD").text(d);
            $("#ageTotalM").text(y * 12 + m);
            $("#ageTotalD").text(totalDays);
            $("#nextBd").text(next.toISOString().slice(0, 10));
            $("#result").addClass("is-on");
            showOk("Age calculated.");
            bump("age-calculator");
        });
    }
})(jQuery);
