(function ($) {
    "use strict";
    var tool = $(".workspace").data("tool");
    var pdfTools = ["pdf-to-word", "word-to-pdf", "split-pdf", "rotate-pdf", "pdf-page-numbering", "pdf-password-remover"];
    if (pdfTools.indexOf(tool) === -1) return;

    var base = (window.TOOLMINT_BASE || ($(".logo").attr("href") || "").replace(/\/+$/, ""));
    function bump() { try { $.post(base + "/api/stats.php", { slug: tool }); } catch (e) {} }
    function alertMsg(m, k) {
        if (window.toolmintNotice) window.toolmintNotice(m || "", k || (m ? "err" : ""));
        else $("#toolAlert").text(m || "").toggleClass("is-on", !!m);
    }

    if (typeof pdfjsLib !== "undefined") {
        pdfjsLib.GlobalWorkerOptions.workerSrc = "https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js";
    }

    function downloadBytes(bytes, name, mime) {
        var blob = new Blob([bytes], { type: mime || "application/pdf" });
        var url = URL.createObjectURL(blob);
        $("#downloadBtn").attr({ href: url, download: name });
        $("#result").addClass("is-on");
        bump();
        alertMsg("Success. Click Download to save your file.", "ok");
    }

    function fileBuf() {
        var f = $("#fileInput")[0] && $("#fileInput")[0].files[0];
        if (!f) {
            alertMsg("Choose a file first.");
            return null;
        }
        return f;
    }

    function parsePages(spec, max) {
        var out = [];
        String(spec || "").split(",").forEach(function (part) {
            part = part.trim();
            if (!part) return;
            if (part.indexOf("-") >= 0) {
                var ab = part.split("-");
                var a = parseInt(ab[0], 10), b = parseInt(ab[1], 10);
                if (!(a > 0) || !(b > 0)) return;
                if (a > b) { var t = a; a = b; b = t; }
                for (var i = a; i <= b; i++) if (i >= 1 && i <= max) out.push(i - 1);
            } else {
                var n = parseInt(part, 10);
                if (n >= 1 && n <= max) out.push(n - 1);
            }
        });
        return out.filter(function (v, i, a) { return a.indexOf(v) === i; });
    }

    function wrapLines(text, font, size, maxWidth) {
        var words = String(text || "").replace(/\r/g, "").split(/\s+/);
        var lines = [], line = "";
        words.forEach(function (w) {
            if (!w) return;
            var test = line ? line + " " + w : w;
            if (font.widthOfTextAtSize(test, size) > maxWidth && line) {
                lines.push(line);
                line = w;
            } else {
                line = test;
            }
        });
        if (line) lines.push(line);
        return lines.length ? lines : [""];
    }

    function esc(s) {
        return String(s || "").replace(/[&<>"]/g, function (c) {
            return ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c];
        });
    }

    if (tool === "split-pdf") {
        $("#pdfOpts").html('<div class="field"><label for="pages">Pages (e.g. 1-3,5)</label><input id="pages" type="text" value="1"></div><button class="btn btn-primary" type="button" id="runBtn">Split PDF</button>');
    }
    if (tool === "rotate-pdf") {
        $("#pdfOpts").html('<div class="field"><label for="rot">Rotate</label><select id="rot"><option value="90">90°</option><option value="180">180°</option><option value="270">270°</option></select></div><button class="btn btn-primary" type="button" id="runBtn">Rotate PDF</button>');
    }
    if (tool === "pdf-page-numbering") {
        $("#pdfOpts").html('<div class="field"><label for="startN">Start at</label><input id="startN" type="number" value="1" min="1"></div><div class="field"><label for="align">Position</label><select id="align"><option value="center">Center</option><option value="left">Left</option><option value="right">Right</option></select></div><button class="btn btn-primary" type="button" id="runBtn">Add numbers</button>');
    }
    if (tool === "pdf-password-remover") {
        $("#pdfOpts").html('<div class="field"><label for="pw">Current password</label><input id="pw" type="password" autocomplete="off"></div><label class="check-row"><input id="ownOk" type="checkbox"> I own this file or have permission to unlock it.</label><button class="btn btn-primary" type="button" id="runBtn">Unlock PDF</button>');
    }
    if (tool === "pdf-to-word" || tool === "word-to-pdf") {
        $("#pdfOpts").html('<button class="btn btn-primary" type="button" id="runBtn">Convert</button>');
    }

    $("#runBtn").on("click", function () {
        var file = fileBuf();
        if (!file) return;
        var $btn = $(this), label = $btn.text();
        $btn.prop("disabled", true).text("Working…");

        var done = function () { $btn.prop("disabled", false).text(label); };

        if (tool === "pdf-to-word") {
            if (typeof pdfjsLib === "undefined") { alertMsg("PDF library failed to load. Check your internet connection."); done(); return; }
            file.arrayBuffer().then(function (buf) {
                return pdfjsLib.getDocument({ data: buf }).promise.then(function (pdf) {
                    var html = "", chain = Promise.resolve(), empty = true;
                    for (var i = 1; i <= pdf.numPages; i++) {
                        (function (n) {
                            chain = chain.then(function () {
                                return pdf.getPage(n).then(function (page) {
                                    return page.getTextContent().then(function (tc) {
                                        var text = (tc.items || []).map(function (it) { return it.str; }).join(" ").trim();
                                        if (text) empty = false;
                                        html += "<p>" + esc(text) + "</p>";
                                    });
                                });
                            });
                        })(i);
                    }
                    return chain.then(function () {
                        var doc = "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word'><head><meta charset='utf-8'><title>Extracted</title></head><body>" + html + "</body></html>";
                        downloadBytes(new TextEncoder().encode(doc), "extracted.doc", "application/msword");
                        if (empty) alertMsg("No text found. Scanned image PDFs need OCR in another tool.");
                    });
                });
            }).catch(function () { alertMsg("Could not read this PDF."); }).finally(done);
            return;
        }

        if (tool === "word-to-pdf") {
            if (typeof PDFLib === "undefined") { alertMsg("PDF library failed to load."); done(); return; }
            var name = (file.name || "").toLowerCase();
            var textP;
            if (name.endsWith(".docx")) {
                if (typeof JSZip === "undefined") { alertMsg("Zip library failed to load."); done(); return; }
                textP = file.arrayBuffer().then(function (buf) {
                    return JSZip.loadAsync(buf).then(function (zip) {
                        var xmlFile = zip.file("word/document.xml");
                        if (!xmlFile) throw new Error("Not a valid .docx file.");
                        return xmlFile.async("string");
                    }).then(function (xml) {
                        return xml.replace(/<w:tab[^/]*\/>/g, "\t")
                            .replace(/<w:br[^/]*\/>/g, "\n")
                            .replace(/<\/w:p>/g, "\n")
                            .replace(/<[^>]+>/g, "")
                            .replace(/&amp;/g, "&").replace(/&lt;/g, "<").replace(/&gt;/g, ">").replace(/&quot;/g, '"');
                    });
                });
            } else {
                textP = file.text();
            }
            textP.then(function (text) {
                return PDFLib.PDFDocument.create().then(function (pdf) {
                    var fontP = pdf.embedFont(PDFLib.StandardFonts.Helvetica);
                    return fontP.then(function (font) {
                        var size = 11, margin = 50, pageW = 595, pageH = 842, maxW = pageW - margin * 2, y = pageH - margin, lineH = 16;
                        var page = pdf.addPage([pageW, pageH]);
                        String(text || " ").split(/\n/).forEach(function (para) {
                            wrapLines(para, font, size, maxW).forEach(function (line) {
                                if (y < margin) {
                                    page = pdf.addPage([pageW, pageH]);
                                    y = pageH - margin;
                                }
                                page.drawText(line, { x: margin, y: y, size: size, font: font });
                                y -= lineH;
                            });
                        });
                        return pdf.save();
                    });
                });
            }).then(function (bytes) {
                downloadBytes(bytes, "converted.pdf", "application/pdf");
            }).catch(function (err) {
                alertMsg(err && err.message ? err.message : "Could not convert this file. Use .docx or a .txt file.");
            }).finally(done);
            return;
        }

        if (typeof PDFLib === "undefined") { alertMsg("PDF library failed to load."); done(); return; }

        file.arrayBuffer().then(function (buf) {
            if (tool === "pdf-password-remover") {
                if (!$("#ownOk").is(":checked")) throw new Error("Confirm you are authorized to unlock this file.");
                var pw = $("#pw").val();
                if (!pw) throw new Error("Enter the current password. This tool does not guess passwords.");
                return PDFLib.PDFDocument.load(buf, { password: pw }).then(function (pdf) {
                    return pdf.save();
                }).then(function (bytes) {
                    downloadBytes(bytes, "unlocked.pdf", "application/pdf");
                });
            }
            return PDFLib.PDFDocument.load(buf).then(function (pdf) {
                if (tool === "split-pdf") {
                    var idx = parsePages($("#pages").val(), pdf.getPageCount());
                    if (!idx.length) throw new Error("Enter a valid page range such as 1-3,5.");
                    return PDFLib.PDFDocument.create().then(function (out) {
                        return out.copyPages(pdf, idx).then(function (pages) {
                            pages.forEach(function (p) { out.addPage(p); });
                            return out.save();
                        });
                    }).then(function (bytes) {
                        downloadBytes(bytes, "split.pdf", "application/pdf");
                    });
                }
                if (tool === "rotate-pdf") {
                    var add = parseInt($("#rot").val(), 10) || 90;
                    pdf.getPages().forEach(function (p) {
                        var cur = (p.getRotation() && p.getRotation().angle) || 0;
                        p.setRotation(PDFLib.degrees((cur + add) % 360));
                    });
                    return pdf.save().then(function (bytes) {
                        downloadBytes(bytes, "rotated.pdf", "application/pdf");
                    });
                }
                if (tool === "pdf-page-numbering") {
                    var start = parseInt($("#startN").val(), 10) || 1;
                    var align = $("#align").val();
                    return pdf.embedFont(PDFLib.StandardFonts.Helvetica).then(function (font) {
                        pdf.getPages().forEach(function (page, i) {
                            var label = String(start + i);
                            var size = 10;
                            var tw = font.widthOfTextAtSize(label, size);
                            var dim = page.getSize();
                            var x = (dim.width - tw) / 2;
                            if (align === "left") x = 36;
                            if (align === "right") x = dim.width - 36 - tw;
                            page.drawText(label, { x: x, y: 22, size: size, font: font, color: PDFLib.rgb(0.25, 0.25, 0.25) });
                        });
                        return pdf.save();
                    }).then(function (bytes) {
                        downloadBytes(bytes, "numbered.pdf", "application/pdf");
                    });
                }
            });
        }).catch(function (err) {
            var msg = (err && err.message) ? err.message : "Could not process this PDF.";
            if (/password|encrypt/i.test(msg) && tool === "pdf-password-remover") {
                msg = "Wrong password, or this encryption type is not supported. The tool cannot crack unknown passwords.";
            }
            alertMsg(msg);
        }).finally(done);
    });
})(jQuery);
