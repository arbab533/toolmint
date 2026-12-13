<?php
declare(strict_types=1);
$extraScripts = '<script src="https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js"></script>'
    . '<script src="' . e(asset('js/cv-maker.js')) . '?v=2"></script>';
?>
<p class="muted">Single column, standard headings, no photos or tables — that is what most applicant tracking systems can read. Drafts stay in this browser unless you download a file.</p>
<ul class="cv-ats-tips">
    <li>Use Month Year dates (e.g. Jan 2022 – Present)</li>
    <li>Put skills as a comma-separated list</li>
    <li>Skip icons, columns, and skill bars</li>
</ul>
<div class="cv-layout">
    <form id="cvForm" class="cv-form" autocomplete="on">
        <h3>Contact</h3>
        <div class="cv-grid">
            <div class="field"><label for="cvName">Full name</label><input id="cvName" name="name" type="text" required placeholder="Ada Khan"></div>
            <div class="field"><label for="cvRole">Target job title</label><input id="cvRole" name="role" type="text" placeholder="Marketing Manager"></div>
            <div class="field"><label for="cvEmail">Email</label><input id="cvEmail" name="email" type="email" placeholder="you@email.com"></div>
            <div class="field"><label for="cvPhone">Phone</label><input id="cvPhone" name="phone" type="tel" placeholder="+92 300 0000000"></div>
            <div class="field"><label for="cvCity">City / country</label><input id="cvCity" name="city" type="text" placeholder="Karachi, Pakistan"></div>
            <div class="field"><label for="cvLinked">LinkedIn or portfolio</label><input id="cvLinked" name="linked" type="text" placeholder="linkedin.com/in/you"></div>
        </div>
        <h3>Professional summary</h3>
        <div class="field full">
            <label for="cvSummary">3–5 sentences with your role, years, and key results</label>
            <textarea id="cvSummary" name="summary" placeholder="Marketing manager with 6 years in B2B SaaS. Grew inbound leads 40% in 12 months…"></textarea>
        </div>
        <h3>Skills</h3>
        <div class="field full">
            <label for="cvSkills">Comma-separated (ATS reads these as keywords)</label>
            <textarea id="cvSkills" name="skills" placeholder="Campaign management, Google Ads, SEO, Excel, stakeholder reporting"></textarea>
        </div>
        <h3>Experience</h3>
        <div id="cvJobs"></div>
        <button class="btn" type="button" id="addJob">Add another job</button>
        <h3>Education</h3>
        <div id="cvEdu"></div>
        <button class="btn" type="button" id="addEdu">Add education</button>
        <h3>Optional</h3>
        <div class="field full">
            <label for="cvCerts">Certifications (one per line)</label>
            <textarea id="cvCerts" name="certs" placeholder="Google Analytics Individual Qualification, 2024"></textarea>
        </div>
        <div class="field full">
            <label for="cvLang">Languages (one per line)</label>
            <textarea id="cvLang" name="langs" placeholder="English — fluent&#10;Urdu — native"></textarea>
        </div>
        <div class="controls">
            <button class="btn btn-primary" type="button" id="cvPdf">Download PDF</button>
            <button class="btn" type="button" id="cvTxt">Download .txt (best for paste boxes)</button>
            <button class="btn" type="button" id="cvPrint">Print / Save as PDF</button>
            <button class="btn" type="button" id="cvClear">Clear draft</button>
        </div>
    </form>
    <div>
        <h3 class="cv-preview-label">ATS preview</h3>
        <div id="cvPreview" class="cv-preview" aria-live="polite"></div>
    </div>
</div>
<p class="alert" id="cvAlert" role="alert"></p>
