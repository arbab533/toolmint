(function ($) {
    "use strict";
    if ($(".workspace").data("tool") !== "ats-cv-maker") return;

    var KEY = "toolmint-ats-cv";
    var base = (window.TOOLMINT_BASE || ($(".logo").attr("href") || "").replace(/\/+$/, ""));
    function bump() { try { $.post(base + "/api/stats.php", { slug: "ats-cv-maker" }); } catch (e) {} }
    function alertMsg(m, k) {
        if (window.toolmintNotice) window.toolmintNotice(m || "", k || (m ? "err" : ""));
        else $("#cvAlert, #toolAlert").text(m || "").toggleClass("is-on", !!m);
    }

    function esc(s) {
        return $("<div>").text(s || "").html();
    }
    function lines(s) {
        return String(s || "").split(/\r?\n/).map(function (x) { return x.trim(); }).filter(Boolean);
    }
    function jobHtml(d, i) {
        d = d || {};
        return '<div class="cv-block" data-job="' + i + '">' +
            '<div class="cv-grid">' +
            '<div class="field"><label>Job title</label><input class="j-title" type="text" value="' + esc(d.title || "") + '"></div>' +
            '<div class="field"><label>Employer</label><input class="j-co" type="text" value="' + esc(d.co || "") + '"></div>' +
            '<div class="field"><label>Location</label><input class="j-loc" type="text" value="' + esc(d.loc || "") + '"></div>' +
            '<div class="field"><label>Dates</label><input class="j-dates" type="text" placeholder="Jan 2022 – Present" value="' + esc(d.dates || "") + '"></div>' +
            '</div>' +
            '<div class="field full"><label>Achievements (one bullet per line)</label><textarea class="j-bullets">' + esc(d.bullets || "") + '</textarea></div>' +
            '<button class="btn cv-remove" type="button" data-remove="job">Remove job</button>' +
            "</div>";
    }
    function eduHtml(d, i) {
        d = d || {};
        return '<div class="cv-block" data-edu="' + i + '">' +
            '<div class="cv-grid">' +
            '<div class="field"><label>Degree / qualification</label><input class="e-deg" type="text" value="' + esc(d.deg || "") + '"></div>' +
            '<div class="field"><label>School</label><input class="e-school" type="text" value="' + esc(d.school || "") + '"></div>' +
            '<div class="field"><label>Year</label><input class="e-year" type="text" placeholder="2020" value="' + esc(d.year || "") + '"></div>' +
            '</div>' +
            '<div class="field full"><label>Details (optional)</label><input class="e-note" type="text" value="' + esc(d.note || "") + '"></div>' +
            '<button class="btn cv-remove" type="button" data-remove="edu">Remove</button>' +
            "</div>";
    }

    function readForm() {
        var jobs = [];
        $("#cvJobs .cv-block").each(function () {
            jobs.push({
                title: $(this).find(".j-title").val(),
                co: $(this).find(".j-co").val(),
                loc: $(this).find(".j-loc").val(),
                dates: $(this).find(".j-dates").val(),
                bullets: $(this).find(".j-bullets").val()
            });
        });
        var edu = [];
        $("#cvEdu .cv-block").each(function () {
            edu.push({
                deg: $(this).find(".e-deg").val(),
                school: $(this).find(".e-school").val(),
                year: $(this).find(".e-year").val(),
                note: $(this).find(".e-note").val()
            });
        });
        return {
            name: $("#cvName").val(),
            role: $("#cvRole").val(),
            email: $("#cvEmail").val(),
            phone: $("#cvPhone").val(),
            city: $("#cvCity").val(),
            linked: $("#cvLinked").val(),
            summary: $("#cvSummary").val(),
            skills: $("#cvSkills").val(),
            jobs: jobs,
            edu: edu,
            certs: $("#cvCerts").val(),
            langs: $("#cvLang").val()
        };
    }

    function contactLine(d) {
        return [d.email, d.phone, d.city, d.linked].map(function (x) { return String(x || "").trim(); }).filter(Boolean).join("  |  ");
    }

    function toText(d) {
        var out = [];
        if (d.name) out.push(String(d.name).toUpperCase());
        if (d.role) out.push(d.role);
        var c = contactLine(d);
        if (c) out.push(c);
        out.push("");
        if (d.summary) {
            out.push("PROFESSIONAL SUMMARY");
            out.push(d.summary.trim());
            out.push("");
        }
        if (d.skills) {
            out.push("SKILLS");
            out.push(d.skills.replace(/\n+/g, ", ").replace(/\s+,/g, ",").trim());
            out.push("");
        }
        var jobs = (d.jobs || []).filter(function (j) { return j.title || j.co; });
        if (jobs.length) {
            out.push("EXPERIENCE");
            jobs.forEach(function (j) {
                out.push([j.title, j.co].filter(Boolean).join(" — "));
                var meta = [j.loc, j.dates].filter(Boolean).join("  |  ");
                if (meta) out.push(meta);
                lines(j.bullets).forEach(function (b) { out.push("• " + b.replace(/^[-*•]\s*/, "")); });
                out.push("");
            });
        }
        var edu = (d.edu || []).filter(function (e) { return e.deg || e.school; });
        if (edu.length) {
            out.push("EDUCATION");
            edu.forEach(function (e) {
                out.push([e.deg, e.school].filter(Boolean).join(" — "));
                var meta = [e.year, e.note].filter(Boolean).join("  |  ");
                if (meta) out.push(meta);
                out.push("");
            });
        }
        var certs = lines(d.certs);
        if (certs.length) {
            out.push("CERTIFICATIONS");
            certs.forEach(function (x) { out.push("• " + x); });
            out.push("");
        }
        var langs = lines(d.langs);
        if (langs.length) {
            out.push("LANGUAGES");
            langs.forEach(function (x) { out.push("• " + x); });
        }
        return out.join("\n").trim();
    }

    function renderPreview() {
        var d = readForm();
        var html = "";
        html += "<p class='cv-name'>" + esc(d.name || "Your name") + "</p>";
        if (d.role) html += "<p class='cv-role'>" + esc(d.role) + "</p>";
        html += "<p class='cv-contact'>" + esc(contactLine(d) || "Email  |  Phone  |  City") + "</p>";
        if (d.summary) html += "<h4>Professional Summary</h4><p>" + esc(d.summary) + "</p>";
        if (d.skills) html += "<h4>Skills</h4><p>" + esc(d.skills.replace(/\n+/g, ", ")) + "</p>";
        var jobs = (d.jobs || []).filter(function (j) { return j.title || j.co; });
        if (jobs.length) {
            html += "<h4>Experience</h4>";
            jobs.forEach(function (j) {
                html += "<p class='cv-job'><strong>" + esc(j.title || "") + "</strong>" + (j.co ? " — " + esc(j.co) : "") + "</p>";
                var meta = [j.loc, j.dates].filter(Boolean).join("  |  ");
                if (meta) html += "<p class='cv-meta'>" + esc(meta) + "</p>";
                var bl = lines(j.bullets);
                if (bl.length) {
                    html += "<ul>";
                    bl.forEach(function (b) { html += "<li>" + esc(b.replace(/^[-*•]\s*/, "")) + "</li>"; });
                    html += "</ul>";
                }
            });
        }
        var edu = (d.edu || []).filter(function (e) { return e.deg || e.school; });
        if (edu.length) {
            html += "<h4>Education</h4>";
            edu.forEach(function (e) {
                html += "<p class='cv-job'><strong>" + esc(e.deg || "") + "</strong>" + (e.school ? " — " + esc(e.school) : "") + "</p>";
                var meta = [e.year, e.note].filter(Boolean).join("  |  ");
                if (meta) html += "<p class='cv-meta'>" + esc(meta) + "</p>";
            });
        }
        var certs = lines(d.certs);
        if (certs.length) {
            html += "<h4>Certifications</h4><ul>";
            certs.forEach(function (x) { html += "<li>" + esc(x) + "</li>"; });
            html += "</ul>";
        }
        var langs = lines(d.langs);
        if (langs.length) {
            html += "<h4>Languages</h4><ul>";
            langs.forEach(function (x) { html += "<li>" + esc(x) + "</li>"; });
            html += "</ul>";
        }
        $("#cvPreview").html(html);
        try { localStorage.setItem(KEY, JSON.stringify(d)); } catch (e) {}
    }

    function wrapLines(text, font, size, maxW) {
        var words = String(text || "").split(/\s+/);
        var rows = [], line = "";
        words.forEach(function (w) {
            if (!w) return;
            var test = line ? line + " " + w : w;
            if (font.widthOfTextAtSize(test, size) > maxW && line) {
                rows.push(line);
                line = w;
            } else line = test;
        });
        if (line) rows.push(line);
        return rows.length ? rows : [""];
    }

    function fileName(d, ext) {
        var n = String(d.name || "cv").replace(/[^\w]+/g, "-").replace(/^-|-$/g, "").slice(0, 40);
        return (n || "cv") + "-ATS." + ext;
    }

    function downloadBlob(blob, name) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement("a");
        a.href = url;
        a.download = name;
        a.click();
        setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
        bump();
        alertMsg("File downloaded.", "ok");
    }

    function addJob(d) {
        $("#cvJobs").append(jobHtml(d, $("#cvJobs .cv-block").length));
    }
    function addEdu(d) {
        $("#cvEdu").append(eduHtml(d, $("#cvEdu .cv-block").length));
    }

    var saved = null;
    try { saved = JSON.parse(localStorage.getItem(KEY) || "null"); } catch (e) { saved = null; }
    if (saved && saved.name !== undefined) {
        $("#cvName").val(saved.name || "");
        $("#cvRole").val(saved.role || "");
        $("#cvEmail").val(saved.email || "");
        $("#cvPhone").val(saved.phone || "");
        $("#cvCity").val(saved.city || "");
        $("#cvLinked").val(saved.linked || "");
        $("#cvSummary").val(saved.summary || "");
        $("#cvSkills").val(saved.skills || "");
        $("#cvCerts").val(saved.certs || "");
        $("#cvLang").val(saved.langs || "");
        (saved.jobs && saved.jobs.length ? saved.jobs : [{}]).forEach(addJob);
        (saved.edu && saved.edu.length ? saved.edu : [{}]).forEach(addEdu);
    } else {
        addJob({});
        addJob({});
        addEdu({});
    }

    $("#addJob").on("click", function () { addJob({}); renderPreview(); });
    $("#addEdu").on("click", function () { addEdu({}); renderPreview(); });
    $(document).on("click", "[data-remove=job]", function () {
        if ($("#cvJobs .cv-block").length < 2) return;
        $(this).closest(".cv-block").remove();
        renderPreview();
    });
    $(document).on("click", "[data-remove=edu]", function () {
        if ($("#cvEdu .cv-block").length < 1) return;
        $(this).closest(".cv-block").remove();
        renderPreview();
    });
    $("#cvForm").on("input", renderPreview);

    $("#cvTxt").on("click", function () {
        var d = readForm();
        if (!d.name) return alertMsg("Add your full name first.");
        downloadBlob(new Blob([toText(d)], { type: "text/plain;charset=utf-8" }), fileName(d, "txt"));
    });
    $("#cvPrint").on("click", function () {
        var w = window.open("", "_blank");
        if (!w) return alertMsg("Allow pop-ups to print.");
        w.document.write("<!DOCTYPE html><html><head><title>CV</title><style>body{font-family:Arial,Helvetica,sans-serif;font-size:12pt;max-width:720px;margin:24px auto;color:#111}h4{text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #111;padding-bottom:4px}ul{margin:4px 0 12px 18px}</style></head><body>" + $("#cvPreview").html() + "</body></html>");
        w.document.close();
        w.focus();
        w.print();
        bump();
        alertMsg("Print dialog opened.", "ok");
    });
    $("#cvPdf").on("click", function () {
        var d = readForm();
        if (!d.name) return alertMsg("Add your full name first.");
        if (typeof PDFLib === "undefined") return alertMsg("PDF library failed to load. Check your internet connection.");
        var $btn = $(this).prop("disabled", true);
        PDFLib.PDFDocument.create().then(function (pdf) {
            return Promise.all([
                pdf.embedFont(PDFLib.StandardFonts.HelveticaBold),
                pdf.embedFont(PDFLib.StandardFonts.Helvetica)
            ]).then(function (fonts) {
                var bold = fonts[0], regular = fonts[1];
                var pageW = 595, pageH = 842, m = 50, maxW = pageW - m * 2, y = pageH - m, size = 10, lh = 13;
                var page = pdf.addPage([pageW, pageH]);
                function ensure(h) {
                    if (y - h < m) {
                        page = pdf.addPage([pageW, pageH]);
                        y = pageH - m;
                    }
                }
                function write(font, s, sz, extra) {
                    wrapLines(s, font, sz, maxW).forEach(function (line) {
                        ensure(lh);
                        page.drawText(line, { x: m, y: y, size: sz, font: font, color: PDFLib.rgb(0.07, 0.07, 0.07) });
                        y -= lh + (extra || 0);
                    });
                }
                function heading(t) {
                    y -= 8;
                    write(bold, t.toUpperCase(), 11, 2);
                    page.drawLine({ start: { x: m, y: y + 10 }, end: { x: pageW - m, y: y + 10 }, thickness: 0.6, color: PDFLib.rgb(0.15, 0.15, 0.15) });
                    y -= 4;
                }
                write(bold, String(d.name).toUpperCase(), 16, 2);
                if (d.role) write(regular, d.role, 11, 1);
                var c = contactLine(d);
                if (c) write(regular, c, 9, 4);
                if (d.summary) { heading("Professional Summary"); write(regular, d.summary, size, 4); }
                if (d.skills) { heading("Skills"); write(regular, d.skills.replace(/\n+/g, ", "), size, 4); }
                var jobs = (d.jobs || []).filter(function (j) { return j.title || j.co; });
                if (jobs.length) {
                    heading("Experience");
                    jobs.forEach(function (j) {
                        write(bold, [j.title, j.co].filter(Boolean).join(" — "), size, 0);
                        var meta = [j.loc, j.dates].filter(Boolean).join("  |  ");
                        if (meta) write(regular, meta, 9, 1);
                        lines(j.bullets).forEach(function (b) { write(regular, "• " + b.replace(/^[-*•]\s*/, ""), size, 1); });
                        y -= 6;
                    });
                }
                var edu = (d.edu || []).filter(function (e) { return e.deg || e.school; });
                if (edu.length) {
                    heading("Education");
                    edu.forEach(function (e) {
                        write(bold, [e.deg, e.school].filter(Boolean).join(" — "), size, 0);
                        var meta = [e.year, e.note].filter(Boolean).join("  |  ");
                        if (meta) write(regular, meta, 9, 1);
                        y -= 4;
                    });
                }
                var certs = lines(d.certs);
                if (certs.length) {
                    heading("Certifications");
                    certs.forEach(function (x) { write(regular, "• " + x, size, 1); });
                }
                var langs = lines(d.langs);
                if (langs.length) {
                    heading("Languages");
                    langs.forEach(function (x) { write(regular, "• " + x, size, 1); });
                }
                return pdf.save();
            });
        }).then(function (bytes) {
            downloadBlob(new Blob([bytes], { type: "application/pdf" }), fileName(d, "pdf"));
        }).catch(function () {
            alertMsg("Could not build the PDF. Try Download .txt or Print.");
        }).finally(function () { $btn.prop("disabled", false); });
    });

    $("#cvClear").on("click", function () {
        if (!window.confirm("Clear this CV draft from the form and this browser?")) return;
        try { localStorage.removeItem(KEY); } catch (e) {}
        $("#cvForm")[0].reset();
        $("#cvJobs, #cvEdu").empty();
        addJob({});
        addJob({});
        addEdu({});
        renderPreview();
    });

    renderPreview();
})(jQuery);
