(function ($) {
    "use strict";

    var tool = $(".workspace").data("tool");
    if (tool !== "pdf-to-jpg" && tool !== "compress-pdf") return;

    function showAlert(msg) {
        if (window.toolmintNotice) window.toolmintNotice(msg || "", msg ? "err" : "");
        else $("#toolAlert").text(msg || "").toggleClass("is-on", !!msg);
    }
    function showOk(msg) {
        if (window.toolmintNotice) window.toolmintNotice(msg, "ok");
    }

    function bytes(n) {
        n = Number(n) || 0;
        if (n < 1024) return n + " B";
        if (n < 1048576) return (n / 1024).toFixed(1) + " KB";
        return (n / 1048576).toFixed(2) + " MB";
    }

    function bump(slug) {
        var base = $(".logo").attr("href").replace(/\/+$/, "");
        $.post(base + "/api/stats.php", { slug: slug });
    }

    if (typeof pdfjsLib !== "undefined") {
        pdfjsLib.GlobalWorkerOptions.workerSrc = "https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js";
    }

    function loadPdf(file) {
        return file.arrayBuffer().then(function (buf) {
            return pdfjsLib.getDocument({ data: buf }).promise;
        });
    }

    function renderPage(page, scale, type, quality) {
        var viewport = page.getViewport({ scale: scale });
        var canvas = document.createElement("canvas");
        var ctx = canvas.getContext("2d");
        canvas.width = viewport.width;
        canvas.height = viewport.height;
        return page.render({ canvasContext: ctx, viewport: viewport }).promise.then(function () {
            return canvas.toDataURL(type || "image/jpeg", quality || 0.82);
        });
    }

    if (tool === "pdf-to-jpg") {
        $("#runBtn").on("click", function () {
            var file = $("#fileInput")[0].files[0];
            if (!file) return showAlert("Choose a PDF first.");
            if (typeof pdfjsLib === "undefined") return showAlert("PDF library failed to load. Check your internet connection.");
            var scale = parseFloat($("#scale").val()) || 2;
            var $btn = $(this);
            var label = $btn.text();
            $btn.prop("disabled", true).text("Rendering…");
            $("#pagePreviews").empty();
            $("#result").addClass("is-on");
            loadPdf(file)
                .then(function (pdf) {
                    $("#pdfStatus").text(pdf.numPages + " page(s). Click a preview to download that JPG.");
                    var chain = Promise.resolve();
                    for (var i = 1; i <= pdf.numPages; i++) {
                        (function (n) {
                            chain = chain.then(function () {
                                return pdf.getPage(n).then(function (page) {
                                    return renderPage(page, scale, "image/jpeg", 0.86).then(function (dataUrl) {
                                        var $wrap = $("<div/>");
                                        var $img = $("<img/>").attr({ src: dataUrl, alt: "PDF page " + n });
                                        var $a = $("<a class='btn' download='page-" + n + ".jpg'>Download page " + n + "</a>").attr("href", dataUrl);
                                        $wrap.append($img).append($("<p/>").css("margin-top", "8px").append($a));
                                        $("#pagePreviews").append($wrap);
                                    });
                                });
                            });
                        })(i);
                    }
                    return chain;
                })
                .then(function () { bump("pdf-to-jpg"); showOk("Pages ready. Download a JPG below."); })
                .catch(function () { showAlert("Could not read this PDF. Try another file."); })
                .finally(function () { $btn.prop("disabled", false).text(label); });
        });
    }

    if (tool === "compress-pdf") {
        $("#runBtn").on("click", function () {
            var file = $("#fileInput")[0].files[0];
            if (!file) return showAlert("Choose a PDF first.");
            if (typeof pdfjsLib === "undefined" || typeof PDFLib === "undefined") {
                return showAlert("PDF libraries failed to load. Check your internet connection.");
            }
            var q = parseFloat($("#strength").val()) || 0.55;
            var $btn = $(this);
            var label = $btn.text();
            $btn.prop("disabled", true).text("Compressing…");
            $("#origSize").text(bytes(file.size));
            loadPdf(file)
                .then(function (pdf) {
                    return PDFLib.PDFDocument.create().then(function (outDoc) {
                        var chain = Promise.resolve();
                        for (var i = 1; i <= pdf.numPages; i++) {
                            (function (n) {
                                chain = chain.then(function () {
                                    return pdf.getPage(n).then(function (page) {
                                        var scale = q >= 0.65 ? 1.4 : q >= 0.5 ? 1.15 : 0.95;
                                        return renderPage(page, scale, "image/jpeg", q).then(function (dataUrl) {
                                            var raw = atob(dataUrl.split(",")[1]);
                                            var arr = new Uint8Array(raw.length);
                                            for (var i = 0; i < raw.length; i++) arr[i] = raw.charCodeAt(i);
                                            return outDoc.embedJpg(arr).then(function (img) {
                                                var pg = outDoc.addPage([img.width, img.height]);
                                                pg.drawImage(img, { x: 0, y: 0, width: img.width, height: img.height });
                                            });
                                        });
                                    });
                                });
                            })(i);
                        }
                        return chain.then(function () { return outDoc.save(); });
                    });
                })
                .then(function (bytesArr) {
                    var blob = new Blob([bytesArr], { type: "application/pdf" });
                    $("#newSize").text(bytes(blob.size));
                    var url = URL.createObjectURL(blob);
                    $("#downloadBtn").attr({ href: url, download: "compressed.pdf" });
                    $("#result").addClass("is-on");
                    bump("compress-pdf");
                    showOk("Compressed. Click Download to save your PDF.");
                })
                .catch(function () { showAlert("Could not compress this PDF. Try a smaller file."); })
                .finally(function () { $btn.prop("disabled", false).text(label); });
        });
    }
})(jQuery);
