<?php
declare(strict_types=1);

function extra_tool(array $t, string $slug = ''): array
{
    $name = $t['name'];
    $short = rtrim((string) $t['short'], '.');
    $answer = (string) $t['answer'];
    $low = strtolower($name);
    $cat = $t['category'] ?? '';
    $privacy = $t['privacy'] ?? 'No. This tool runs in your browser unless a short-lived file upload is required.';

    $extraKw = [
        'case-converter' => 'uppercase converter, lowercase converter, title case converter, sentence case',
        'remove-duplicate-lines' => 'remove duplicate lines, unique lines, delete repeated rows',
        'text-reverser' => 'reverse text, reverse letters, reverse words, backwards text',
        'text-sorter' => 'sort lines alphabetically, sort text a to z, alphabetical sorter',
        'lorem-ipsum-generator' => 'lorem ipsum generator, dummy text, placeholder text',
        'slug-generator' => 'url slug generator, permalink generator, seo slug',
        'sentence-counter' => 'count sentences, sentence count tool',
        'reading-time-calculator' => 'reading time estimator, minutes to read, 200 wpm',
        'image-cropper' => 'crop image online, crop photo pixels, avatar crop',
        'webp-converter' => 'jpg to webp, png to webp, webp to jpg, convert webp',
        'image-to-base64' => 'image to base64, data uri encoder, base64 image',
        'image-metadata-remover' => 'remove exif, strip gps from photo, remove image metadata',
        'image-color-picker' => 'eyedropper tool, pick color from image, hex from photo',
        'favicon-generator' => 'favicon maker, 32x32 favicon, favicon png',
        'pdf-to-word' => 'pdf to word, pdf to doc, extract text from pdf',
        'word-to-pdf' => 'word to pdf, docx to pdf, convert document to pdf',
        'split-pdf' => 'split pdf, extract pdf pages, pdf page range',
        'rotate-pdf' => 'rotate pdf pages, fix sideways pdf',
        'pdf-page-numbering' => 'add page numbers to pdf, pdf footer numbers',
        'pdf-password-remover' => 'unlock pdf, remove pdf password, decrypt pdf with password',
        'json-validator' => 'validate json, json syntax check, json lint',
        'json-to-csv' => 'json to csv, convert json array to csv, json excel',
        'xml-formatter' => 'xml beautifier, pretty print xml, format xml',
        'base64-encoder' => 'base64 encode, base64 decode, base64 converter',
        'url-encoder' => 'url encode, url decode, percent encoding',
        'html-formatter' => 'html beautifier, indent html, pretty print html',
        'css-minifier' => 'minify css, css compressor, compress stylesheet',
        'js-minifier' => 'minify javascript, js compressor, compress js',
        'regex-tester' => 'regex tester, regular expression tester, regexp match',
        'jwt-decoder' => 'decode jwt, jwt payload, json web token decoder',
        'uuid-generator' => 'uuid v4 generator, guid generator, random uuid',
        'hash-generator' => 'sha256 hash, md5 generator, sha1 checksum',
        'timestamp-converter' => 'unix timestamp converter, epoch converter, unix time',
        'bmi-calculator' => 'bmi calculator, body mass index, bmi metric',
        'loan-calculator' => 'loan payment calculator, emi calculator, amortization',
        'mortgage-calculator' => 'mortgage payment calculator, home loan calculator',
        'compound-interest-calculator' => 'compound interest calculator, future value, compounding',
        'discount-calculator' => 'discount calculator, sale price, percent off',
        'gst-calculator' => 'gst calculator, vat calculator, add tax, extract tax',
        'salary-calculator' => 'salary to hourly, annual to monthly salary, wage calculator',
        'time-duration-calculator' => 'time difference calculator, duration between dates, hours between times',
        'meta-tag-generator' => 'meta tag generator, title description tags, html meta',
        'meta-tag-analyzer' => 'meta description length, title tag length, seo snippet length',
        'open-graph-generator' => 'open graph tags, og:title, facebook preview tags',
        'robots-txt-generator' => 'robots.txt generator, disallow crawlers, sitemap robots',
        'sitemap-generator' => 'xml sitemap generator, url list sitemap',
        'schema-markup-generator' => 'json-ld generator, schema.org markup, faq schema',
        'keyword-density-checker' => 'keyword density, word frequency, seo keyword count',
        'utm-builder' => 'utm builder, campaign url, utm_source utm_medium',
        'url-shortener' => 'url shortener, short link, redirect short url',
        'serp-preview' => 'serp preview, google snippet preview, title description preview',
        'color-picker' => 'html color picker, hex color picker, css color',
        'hex-to-rgb' => 'hex to rgb, convert hex color, css rgb',
        'rgb-to-hex' => 'rgb to hex, convert rgb color, hex from rgb',
        'hex-to-hsl' => 'hex to hsl, css hsl color',
        'gradient-generator' => 'css gradient generator, linear gradient, gradient css',
        'box-shadow-generator' => 'css box-shadow, shadow generator',
        'border-radius-generator' => 'css border-radius, rounded corners css',
        'css-button-generator' => 'css button generator, button style css',
        'palette-generator' => 'color palette generator, hex palette, ui colors',
        'contrast-checker' => 'wcag contrast checker, color contrast ratio, accessibility contrast',
        'instagram-caption-generator' => 'instagram caption ideas, ig caption generator',
        'youtube-title-generator' => 'youtube title ideas, yt title generator',
        'youtube-description-generator' => 'youtube description template, yt description generator',
        'hashtag-generator' => 'hashtag generator, instagram hashtags, generate hashtags',
        'tweet-character-counter' => 'twitter character count, x character counter, 280 characters',
        'social-image-resizer' => 'instagram image size, og image 1200x630, social media resize',
        'youtube-thumbnail-downloader' => 'youtube thumbnail, i.ytimg.com, download yt thumbnail',
        'ats-cv-maker' => 'ats friendly cv, ats resume maker, cv maker online, resume builder ats, jobscan cv',
    ];

    $kwBits = [
        $low,
        $low . ' online',
        'free ' . $low,
        $low . ' tool',
        $low . ' no signup',
    ];
    if ($slug !== '') {
        $kwBits[] = str_replace('-', ' ', $slug);
    }
    if (!empty($extraKw[$slug])) {
        $kwBits[] = $extraKw[$slug];
    }
    $keywords = implode(', ', $kwBits);

    $metaTitle = $name . ' Online Free';
    if (seo_len($metaTitle) < 42) {
        $metaTitle .= ' — No Signup';
    }
    $metaTitle = seo_clip($metaTitle, 58);

    $metaDesc = $short . '. ' . $answer;
    if (seo_len($metaDesc) < 130) {
        $metaDesc .= ' Free on ToolMint, no account required.';
    }
    $metaDesc = seo_clip($metaDesc, 158);

    $fileUis = ['crop', 'webp', 'img64', 'exif', 'imgpick', 'favicon', 'socimg', 'pdf-word', 'word-pdf', 'pdf-split', 'pdf-rotate', 'pdf-nums', 'pdf-unlock'];
    $ui = $t['ui'] ?? '';
    if (in_array($ui, $fileUis, true)) {
        $how = [
            'Open the ' . $low . ' and choose or drop your file.',
            'Set the options shown (size, pages, password, or format).',
            'Run the tool and wait for the preview or download button.',
            'Download the result. Keep the original file as a backup.',
        ];
    } elseif (in_array($ui, ['bmi', 'loan', 'mort', 'compound', 'disc', 'gst', 'salary', 'duration'], true)) {
        $how = [
            'Enter the numbers the ' . $low . ' asks for.',
            'Click Calculate and read the result plus the short explanation.',
            'Treat the figure as an estimate unless a professional confirms it.',
        ];
    } elseif ($ui === 'cvmaker') {
        $how = [
            'Fill in your name, contact details, summary, skills, jobs, and education.',
            'Watch the single-column preview — that layout is what ATS software can parse.',
            'Download a PDF or a plain-text .txt file. Paste the text version if a form asks for a resume in a box.',
        ];
    } else {
        $how = [
            'Paste or type your content into the ' . $low . '.',
            'Choose an action such as convert, generate, or copy.',
            'Copy the output. Text is not saved as an account on ToolMint.',
        ];
    }

    $tips = [
        'text' => 'Paste plain text rather than a screenshot. For SEO titles, also check character count because snippets are limited by characters, not words.',
        'image' => 'Keep the original. Crop or resize before you compress if a site asks for exact pixels. WebP is often smaller for photos on modern browsers.',
        'pdf' => 'Rotate or unlock before you merge if pages are sideways. Scanned PDFs may not yield selectable text in PDF to Word.',
        'developer' => 'Validate JSON before you minify. A JWT decoder does not verify signatures, so a decoded token is not proof of authenticity.',
        'calculators' => 'Results are estimates, not medical, tax, or lending advice. Confirm rates, dates, and local rules before you rely on a number.',
        'seo' => 'Write for humans first. Titles around 50–60 characters and descriptions around 150–160 characters match typical search snippets.',
        'design' => 'Check contrast before you ship text on a colored background. WCAG AA for normal body text is a 4.5:1 ratio.',
        'social' => 'Edit generated captions and titles so they match your voice. Only use YouTube thumbnails you have the right to use.',
        'generators' => 'Store passwords in a manager, not a screenshot. Prefer https URLs inside QR codes.',
    ];

    $defaults = [
        'icon' => 'spark',
        'keywords' => $keywords,
        'meta_title' => $metaTitle,
        'meta_description' => $metaDesc,
        'h1' => 'Free ' . $name,
        'how_to' => $how,
        'sections' => [
            [
                'h2' => 'What is a ' . $name . '?',
                'p' => $answer . ' ToolMint’s free ' . $low . ' works in a modern browser without installing desktop software.',
            ],
            [
                'h2' => 'Why people search for a ' . $low . ' online',
                'p' => $short . '. An online ' . $low . ' is faster than installing an app when you only need one job. If you upload a file, keep a copy of the original.',
            ],
            [
                'h2' => 'Tips for better results',
                'p' => $tips[$cat] ?? ('Use clear input, check the output once, then copy or download. The ' . $low . ' is free and does not add a watermark.'),
            ],
        ],
        'faqs' => [
            ['q' => 'What does the ' . $name . ' do?', 'a' => $answer],
            ['q' => 'Is the ' . $name . ' free?', 'a' => 'Yes. The ' . $low . ' on ToolMint is free, with no signup and no watermark on the result.'],
            ['q' => 'Do I need to install the ' . $low . '?', 'a' => 'No. It runs in your web browser on this page.'],
            ['q' => 'Does ToolMint store what I enter?', 'a' => $privacy],
        ],
        'related' => [],
    ];

    return array_merge($defaults, $t);
}

$EXTRA_TOOLS = [];

$textTools = [
    ['slug' => 'case-converter', 'name' => 'Case Converter', 'short' => 'Switch text to UPPER, lower, Title Case, or Sentence case.', 'answer' => 'A case converter changes letter casing without altering the words. Paste text, pick a case, and copy the result for titles, code, or captions.', 'ui' => 'case'],
    ['slug' => 'remove-duplicate-lines', 'name' => 'Remove Duplicate Lines', 'short' => 'Delete repeated lines and keep unique rows.', 'answer' => 'Paste a list and remove duplicate lines instantly. Optional sort keeps the first occurrence of each line.', 'ui' => 'dedupe'],
    ['slug' => 'text-reverser', 'name' => 'Text Reverser', 'short' => 'Reverse characters, words, or lines.', 'answer' => 'A text reverser flips characters, words, or whole lines. Use it for puzzles, mirrored text, or quick transforms.', 'ui' => 'reverse'],
    ['slug' => 'text-sorter', 'name' => 'Text Sorter', 'short' => 'Sort lines A–Z or Z–A, with optional unique filter.', 'answer' => 'Sort pasted lines alphabetically or in reverse. You can ignore case and drop blank lines.', 'ui' => 'sort'],
    ['slug' => 'lorem-ipsum-generator', 'name' => 'Lorem Ipsum Generator', 'short' => 'Generate placeholder paragraphs, words, or lists.', 'answer' => 'Create dummy lorem ipsum copy for mockups. Choose paragraphs, sentences, or word count.', 'ui' => 'lorem'],
    ['slug' => 'slug-generator', 'name' => 'Slug Generator', 'short' => 'Turn a title into a URL-safe slug.', 'answer' => 'A slug generator converts a headline into lowercase hyphenated URL text. It strips symbols so the slug is SEO-friendly.', 'ui' => 'slug'],
    ['slug' => 'sentence-counter', 'name' => 'Sentence Counter', 'short' => 'Count sentences as you type or paste.', 'answer' => 'A sentence counter splits on . ? ! and similar marks so you can check essay or script length.', 'ui' => 'sent'],
    ['slug' => 'reading-time-calculator', 'name' => 'Reading Time Calculator', 'short' => 'Estimate minutes to read a passage.', 'answer' => 'Reading time is estimated at about 200 words per minute. Paste an article to see minutes and word count.', 'ui' => 'read'],
];

$imageTools = [
    ['slug' => 'image-cropper', 'name' => 'Image Cropper', 'short' => 'Crop a photo to exact pixels in the browser.', 'answer' => 'Upload an image, set crop width and height, then download the cut-out. Useful for avatars and thumbnails.', 'ui' => 'crop', 'privacy' => 'The crop runs in your browser.'],
    ['slug' => 'webp-converter', 'name' => 'WebP Converter', 'short' => 'Convert JPG or PNG to WebP, or WebP back to JPG/PNG.', 'answer' => 'WebP is a smaller web image format. Convert photos to WebP for faster pages, or back to JPG/PNG for older tools.', 'ui' => 'webp'],
    ['slug' => 'image-to-base64', 'name' => 'Image to Base64', 'short' => 'Encode an image as a Base64 data URI.', 'answer' => 'Turn a JPG or PNG into a Base64 string for CSS or HTML embeds. Large photos make long strings.', 'ui' => 'img64'],
    ['slug' => 'image-metadata-remover', 'name' => 'Image Metadata Remover', 'short' => 'Strip EXIF GPS and camera data by re-saving the photo.', 'answer' => 'Re-encoding an image removes EXIF metadata such as GPS. Use it before you share photos publicly.', 'ui' => 'exif'],
    ['slug' => 'image-color-picker', 'name' => 'Image Color Picker', 'short' => 'Click a photo to copy the pixel HEX color.', 'answer' => 'Open an image and click to read that pixel’s HEX and RGB values for design work.', 'ui' => 'imgpick'],
    ['slug' => 'favicon-generator', 'name' => 'Favicon Generator', 'short' => 'Make a 32×32 PNG favicon from any image.', 'answer' => 'Upload a logo and download a small PNG favicon you can name favicon.png for your site.', 'ui' => 'favicon'],
];

$pdfTools = [
    ['slug' => 'pdf-to-word', 'name' => 'PDF to Word', 'short' => 'Extract PDF text into a Word-friendly document.', 'answer' => 'This converter pulls text from PDF pages into a .doc file Word can open. Scanned image PDFs need OCR elsewhere.', 'ui' => 'pdf-word', 'privacy' => 'Text is extracted in your browser.'],
    ['slug' => 'word-to-pdf', 'name' => 'Word to PDF', 'short' => 'Turn a .docx or text file into a PDF.', 'answer' => 'Upload a Word file or paste text to build a simple PDF. Complex layouts may flatten.', 'ui' => 'word-pdf'],
    ['slug' => 'split-pdf', 'name' => 'Split PDF', 'short' => 'Cut a PDF into page ranges.', 'answer' => 'Enter page ranges such as 1-3,5 and download a new PDF with only those pages.', 'ui' => 'pdf-split'],
    ['slug' => 'rotate-pdf', 'name' => 'Rotate PDF', 'short' => 'Rotate every page 90°, 180°, or 270°.', 'answer' => 'Rotate a sideways scan so it reads upright, then download the corrected PDF.', 'ui' => 'pdf-rotate'],
    ['slug' => 'pdf-page-numbering', 'name' => 'PDF Page Numbering', 'short' => 'Stamp page numbers on a PDF.', 'answer' => 'Add footer page numbers to a PDF in your browser. Choose alignment and a starting number.', 'ui' => 'pdf-nums'],
    ['slug' => 'pdf-password-remover', 'name' => 'PDF Password Remover', 'short' => 'Unlock a PDF you own by entering its password.', 'answer' => 'Enter the current password for a PDF you are authorized to open. The tool writes an unencrypted copy. It will not guess or crack unknown passwords.', 'ui' => 'pdf-unlock', 'privacy' => 'Only use this on files you own or have permission to unlock. Processing stays in the browser.'],
];

$devTools = [
    ['slug' => 'json-validator', 'name' => 'JSON Validator', 'short' => 'Check JSON syntax and see parse errors.', 'answer' => 'Paste JSON to validate braces, commas, and quotes. Invalid JSON shows the parser message.', 'ui' => 'jsonval'],
    ['slug' => 'json-to-csv', 'name' => 'JSON to CSV', 'short' => 'Convert a JSON array of objects into CSV.', 'answer' => 'Paste an array of objects and download CSV for Excel. Nested objects are stringified.', 'ui' => 'jsoncsv'],
    ['slug' => 'xml-formatter', 'name' => 'XML Formatter', 'short' => 'Pretty-print XML with indentation.', 'answer' => 'Beautify messy XML so tags line up. Invalid XML is reported instead of guessed.', 'ui' => 'xml'],
    ['slug' => 'base64-encoder', 'name' => 'Base64 Encoder / Decoder', 'short' => 'Encode text to Base64 or decode it back.', 'answer' => 'Base64 turns binary or text into ASCII. Encode for data URIs or decode a Base64 string.', 'ui' => 'b64'],
    ['slug' => 'url-encoder', 'name' => 'URL Encoder / Decoder', 'short' => 'Percent-encode or decode query strings.', 'answer' => 'Encode spaces and symbols for URLs, or decode %20-style text back to readable characters.', 'ui' => 'urlenc'],
    ['slug' => 'html-formatter', 'name' => 'HTML Formatter', 'short' => 'Indent HTML markup for reading.', 'answer' => 'Pretty-print HTML with simple indentation so you can inspect tags. It is not a full browser parser.', 'ui' => 'htmlfmt'],
    ['slug' => 'css-minifier', 'name' => 'CSS Minifier', 'short' => 'Minify CSS by stripping comments and extra spaces.', 'answer' => 'A CSS minifier shrinks stylesheets for production. Always keep a readable source file.', 'ui' => 'cssmin'],
    ['slug' => 'js-minifier', 'name' => 'JS Minifier', 'short' => 'Lightly minify JavaScript whitespace.', 'answer' => 'This minifier removes comments and extra whitespace. For advanced mangling use a bundler.', 'ui' => 'jsmin'],
    ['slug' => 'regex-tester', 'name' => 'Regex Tester', 'short' => 'Test a regular expression against sample text.', 'answer' => 'Enter a pattern and flags, then see matches highlighted in the test string.', 'ui' => 'regex'],
    ['slug' => 'jwt-decoder', 'name' => 'JWT Decoder', 'short' => 'Decode a JWT header and payload (no verification).', 'answer' => 'Paste a JWT to read header and payload JSON. This decoder does not verify signatures.', 'ui' => 'jwt'],
    ['slug' => 'uuid-generator', 'name' => 'UUID Generator', 'short' => 'Generate version 4 UUIDs.', 'answer' => 'Create random RFC 4122 version 4 UUIDs for IDs in apps and databases.', 'ui' => 'uuid'],
    ['slug' => 'hash-generator', 'name' => 'Hash Generator', 'short' => 'Create SHA-1, SHA-256, SHA-512, or MD5 hashes.', 'answer' => 'Hash text with SHA-256 or other algorithms. Hashes are one-way; you cannot get the original text back.', 'ui' => 'hash'],
    ['slug' => 'timestamp-converter', 'name' => 'Timestamp Converter', 'short' => 'Convert Unix time to a date and back.', 'answer' => 'Paste a Unix timestamp or pick a date to convert between epoch seconds and a readable datetime.', 'ui' => 'ts'],
];

$calcTools = [
    ['slug' => 'bmi-calculator', 'name' => 'BMI Calculator', 'short' => 'Body mass index from height and weight.', 'answer' => 'BMI is weight (kg) divided by height (m) squared. It is a screening number, not a medical diagnosis.', 'ui' => 'bmi'],
    ['slug' => 'loan-calculator', 'name' => 'Loan Calculator', 'short' => 'Estimate monthly loan payments.', 'answer' => 'Enter principal, annual rate, and term to see an estimated monthly payment using standard amortization.', 'ui' => 'loan'],
    ['slug' => 'mortgage-calculator', 'name' => 'Mortgage Calculator', 'short' => 'Estimate home loan monthly payments.', 'answer' => 'A mortgage calculator uses principal, interest rate, and years to estimate monthly principal-and-interest payments.', 'ui' => 'mort'],
    ['slug' => 'compound-interest-calculator', 'name' => 'Compound Interest Calculator', 'short' => 'Project compound growth over time.', 'answer' => 'Compound interest adds interest on interest. Set principal, rate, years, and compounds per year.', 'ui' => 'compound'],
    ['slug' => 'discount-calculator', 'name' => 'Discount Calculator', 'short' => 'Sale price after a percent off.', 'answer' => 'Enter the original price and discount percent to see the sale price and amount saved.', 'ui' => 'disc'],
    ['slug' => 'gst-calculator', 'name' => 'GST / Tax Calculator', 'short' => 'Add or remove GST/VAT from a price.', 'answer' => 'Add tax to a net amount or extract tax from a gross price using your GST/VAT rate.', 'ui' => 'gst'],
    ['slug' => 'salary-calculator', 'name' => 'Salary Calculator', 'short' => 'Convert annual salary to monthly, weekly, or hourly.', 'answer' => 'Split a yearly salary into monthly, weekly, and hourly estimates using hours-per-week you enter.', 'ui' => 'salary'],
    ['slug' => 'time-duration-calculator', 'name' => 'Time Duration Calculator', 'short' => 'Hours and minutes between two times or dates.', 'answer' => 'Pick a start and end datetime to see the duration in days, hours, and minutes.', 'ui' => 'duration'],
];

$seoTools = [
    ['slug' => 'meta-tag-generator', 'name' => 'Meta Tag Generator', 'short' => 'Build title, description, and keywords meta tags.', 'answer' => 'Fill in title and description to copy ready HTML meta tags for a page head.', 'ui' => 'metagen'],
    ['slug' => 'meta-tag-analyzer', 'name' => 'Meta Tag Analyzer', 'short' => 'Check title and description length.', 'answer' => 'Paste a title and meta description to see character counts against common SEO limits.', 'ui' => 'metaana'],
    ['slug' => 'open-graph-generator', 'name' => 'Open Graph Generator', 'short' => 'Create og:title, og:description, and og:image tags.', 'answer' => 'Generate Open Graph tags so Facebook, LinkedIn, and WhatsApp show a proper preview.', 'ui' => 'oggen'],
    ['slug' => 'robots-txt-generator', 'name' => 'Robots.txt Generator', 'short' => 'Write a robots.txt with Allow/Disallow rules.', 'answer' => 'Add paths to allow or block crawlers and copy a robots.txt, including an optional sitemap URL.', 'ui' => 'robotsgen'],
    ['slug' => 'sitemap-generator', 'name' => 'Sitemap Generator', 'short' => 'Build a basic XML sitemap from a URL list.', 'answer' => 'Paste one URL per line to create a sitemap.xml snippet for search engines.', 'ui' => 'sitemapgen'],
    ['slug' => 'schema-markup-generator', 'name' => 'Schema Markup Generator', 'short' => 'Create JSON-LD for Article, FAQ, or Organization.', 'answer' => 'Fill a few fields and copy JSON-LD schema you can paste into a page for rich results.', 'ui' => 'schemagen'],
    ['slug' => 'keyword-density-checker', 'name' => 'Keyword Density Checker', 'short' => 'See how often words appear in a page draft.', 'answer' => 'Paste article text to list word frequency so you can spot stuffing or missing terms.', 'ui' => 'density'],
    ['slug' => 'utm-builder', 'name' => 'UTM Builder', 'short' => 'Add utm_source, utm_medium, and utm_campaign to a URL.', 'answer' => 'Build campaign URLs with UTM parameters for Google Analytics and ads reports.', 'ui' => 'utm'],
    ['slug' => 'url-shortener', 'name' => 'URL Shortener', 'short' => 'Create a short local link that redirects.', 'answer' => 'Paste a long URL to get a short ToolMint link. Use it on this site; it is not a public brand shortener.', 'ui' => 'short'],
    ['slug' => 'serp-preview', 'name' => 'SERP Snippet Preview', 'short' => 'Preview a Google-style title and description.', 'answer' => 'See how a title and meta description may wrap in search results, with length warnings.', 'ui' => 'serp'],
];

$designTools = [
    ['slug' => 'color-picker', 'name' => 'Color Picker', 'short' => 'Pick a color and copy HEX, RGB, and HSL.', 'answer' => 'Use the color input to copy HEX, RGB, and HSL values for CSS.', 'ui' => 'colorpick'],
    ['slug' => 'hex-to-rgb', 'name' => 'HEX to RGB', 'short' => 'Convert #RRGGBB to rgb().', 'answer' => 'Paste a HEX code to get CSS rgb() and the individual channels.', 'ui' => 'hexrgb'],
    ['slug' => 'rgb-to-hex', 'name' => 'RGB to HEX', 'short' => 'Convert R, G, B values to HEX.', 'answer' => 'Enter red, green, and blue 0–255 to copy a HEX color.', 'ui' => 'rgbhex'],
    ['slug' => 'hex-to-hsl', 'name' => 'HEX to HSL', 'short' => 'Convert HEX to hsl() for CSS.', 'answer' => 'Turn a HEX color into HSL, which is handy for lighten/darken in stylesheets.', 'ui' => 'hexhsl'],
    ['slug' => 'gradient-generator', 'name' => 'Gradient Generator', 'short' => 'Build a CSS linear gradient.', 'answer' => 'Pick two colors and an angle to copy a linear-gradient() snippet.', 'ui' => 'grad'],
    ['slug' => 'box-shadow-generator', 'name' => 'Box Shadow Generator', 'short' => 'Tune CSS box-shadow with live preview.', 'answer' => 'Adjust offset, blur, and color, then copy the box-shadow declaration.', 'ui' => 'shadow'],
    ['slug' => 'border-radius-generator', 'name' => 'CSS Border Radius Generator', 'short' => 'Set corner radii and copy CSS.', 'answer' => 'Drag corner radius values and copy border-radius for cards and buttons.', 'ui' => 'radius'],
    ['slug' => 'css-button-generator', 'name' => 'CSS Button Generator', 'short' => 'Style a button and copy the CSS.', 'answer' => 'Set color, padding, and radius, then copy HTML plus CSS for a simple button.', 'ui' => 'btngen'],
    ['slug' => 'palette-generator', 'name' => 'Palette Generator', 'short' => 'Create a 5-color palette from a base HEX.', 'answer' => 'Enter a base color to generate lighter and darker palette steps for UI work.', 'ui' => 'palette'],
    ['slug' => 'contrast-checker', 'name' => 'Contrast Checker', 'short' => 'WCAG contrast ratio between two colors.', 'answer' => 'Check if text color on a background meets WCAG AA or AAA contrast.', 'ui' => 'contrast'],
];

$socialTools = [
    ['slug' => 'instagram-caption-generator', 'name' => 'Instagram Caption Generator', 'short' => 'Turn a few keywords into caption drafts.', 'answer' => 'Enter a topic to get short caption ideas you can edit before posting.', 'ui' => 'igcap'],
    ['slug' => 'youtube-title-generator', 'name' => 'YouTube Title Generator', 'short' => 'Draft YouTube titles from a topic.', 'answer' => 'Describe the video to get title options under typical length limits.', 'ui' => 'yttitle'],
    ['slug' => 'youtube-description-generator', 'name' => 'YouTube Description Generator', 'short' => 'Draft a YouTube description outline.', 'answer' => 'Enter the topic and key points to get a description template with placeholders for links.', 'ui' => 'ytdesc'],
    ['slug' => 'hashtag-generator', 'name' => 'Hashtag Generator', 'short' => 'Build hashtags from keywords.', 'answer' => 'Type keywords to generate hashtag variants. Check that tags still make sense for your post.', 'ui' => 'hashgen'],
    ['slug' => 'tweet-character-counter', 'name' => 'Tweet / X Character Counter', 'short' => 'Count characters for a post on X.', 'answer' => 'Type a post and see the count against a 280-character limit used by X/Twitter.', 'ui' => 'tweet'],
    ['slug' => 'social-image-resizer', 'name' => 'Social Media Image Resizer', 'short' => 'Resize a photo to common social sizes.', 'answer' => 'Pick a preset such as 1080×1080 or 1200×630, then download the resized image.', 'ui' => 'socimg'],
    ['slug' => 'youtube-thumbnail-downloader', 'name' => 'YouTube Thumbnail Downloader', 'short' => 'Fetch public YouTube thumbnail images by video URL.', 'answer' => 'Paste a YouTube watch URL to load public thumbnail images from i.ytimg.com. Only download thumbnails you have rights to use. This does not download videos.', 'ui' => 'ytthumb', 'privacy' => 'The video ID is read in your browser. Respect YouTube terms and copyright.'],
];

$generatorTools = [
    [
        'slug' => 'ats-cv-maker',
        'name' => 'ATS-Friendly CV Maker',
        'short' => 'Build a single-column CV that applicant tracking systems can parse.',
        'answer' => 'An ATS-friendly CV uses a simple one-column layout, standard headings (Summary, Skills, Experience, Education), and real text — not tables, icons, or photos. Fill in the form, preview the resume, then download a PDF or a plain-text file. Parsing is never guaranteed; every ATS is different.',
        'ui' => 'cvmaker',
        'privacy' => 'Your CV is built in the browser. A copy can be saved in this device’s localStorage so you do not lose a draft. Nothing is uploaded as an account.',
        'meta_title' => 'ATS-Friendly CV Maker Online Free',
        'meta_description' => 'Free ATS-friendly CV maker. Build a single-column resume with standard headings, then download PDF or plain text. No signup, no watermark, runs in your browser.',
        'h1' => 'Free ATS-Friendly CV Maker',
        'sections' => [
            [
                'h2' => 'What makes a CV ATS-friendly?',
                'p' => 'Applicant tracking systems read text in order from top to bottom. A single column, normal fonts, and labels such as Experience and Education help the parser map your jobs and dates. Fancy two-column templates, text inside images, and skill bars often fail. This maker stays simple on purpose.',
            ],
            [
                'h2' => 'PDF or plain text?',
                'p' => 'Use the PDF when a job board asks for a file upload. Use the .txt download when an application has a “paste your resume” box — that is the most reliable format for many ATS parsers. Always match keywords from the job description in your summary and skills, using honest facts.',
            ],
            [
                'h2' => 'Tips that improve both ATS and human reads',
                'p' => 'Write job titles and employers on their own lines. Put dates as Month Year (for example Jan 2022 – Present). Use short bullet points that start with a verb. Skip photos, icons, and tables. Keep the file name clean, such as Firstname-Lastname-CV.pdf.',
            ],
        ],
        'faqs' => [
            ['q' => 'Will this CV pass every ATS?', 'a' => 'No tool can promise that. This template follows common ATS rules (one column, standard headings, selectable text). Some employers still use unusual parsers or require their own form fields.'],
            ['q' => 'Should I upload a photo?', 'a' => 'No. Photos and icons often confuse ATS software and are not needed for most text-resume screens. This maker does not add a photo.'],
            ['q' => 'Is the ATS-friendly CV maker free?', 'a' => 'Yes. There is no signup and no watermark on the PDF or text file.'],
            ['q' => 'Where is my CV stored?', 'a' => 'In your browser only (optional local draft). ToolMint does not create an account for this tool.'],
        ],
    ],
];

$iconMap = [
    'case-converter' => 'char', 'remove-duplicate-lines' => 'word', 'text-reverser' => 'word', 'text-sorter' => 'word',
    'lorem-ipsum-generator' => 'word', 'slug-generator' => 'char', 'sentence-counter' => 'word', 'reading-time-calculator' => 'word',
    'image-cropper' => 'resize', 'webp-converter' => 'jpgpng', 'image-to-base64' => 'jpgpng', 'image-metadata-remover' => 'compress',
    'image-color-picker' => 'jpgpng', 'favicon-generator' => 'jpgpng',
    'pdf-to-word' => 'pdfjpg', 'word-to-pdf' => 'jpgpdf', 'split-pdf' => 'merge', 'rotate-pdf' => 'compress-pdf',
    'pdf-page-numbering' => 'compress-pdf', 'pdf-password-remover' => 'password',
    'json-validator' => 'json', 'json-to-csv' => 'json', 'xml-formatter' => 'json', 'base64-encoder' => 'json',
    'url-encoder' => 'json', 'html-formatter' => 'json', 'css-minifier' => 'json', 'js-minifier' => 'json',
    'regex-tester' => 'json', 'jwt-decoder' => 'password', 'uuid-generator' => 'spark', 'hash-generator' => 'password',
    'timestamp-converter' => 'age',
    'bmi-calculator' => 'percent', 'loan-calculator' => 'percent', 'mortgage-calculator' => 'percent',
    'compound-interest-calculator' => 'percent', 'discount-calculator' => 'percent', 'gst-calculator' => 'percent',
    'salary-calculator' => 'percent', 'time-duration-calculator' => 'age',
    'meta-tag-generator' => 'search', 'meta-tag-analyzer' => 'search', 'open-graph-generator' => 'search',
    'robots-txt-generator' => 'search', 'sitemap-generator' => 'search', 'schema-markup-generator' => 'json',
    'keyword-density-checker' => 'word', 'utm-builder' => 'search', 'url-shortener' => 'search', 'serp-preview' => 'search',
    'color-picker' => 'spark', 'hex-to-rgb' => 'spark', 'rgb-to-hex' => 'spark', 'hex-to-hsl' => 'spark',
    'gradient-generator' => 'spark', 'box-shadow-generator' => 'spark', 'border-radius-generator' => 'spark',
    'css-button-generator' => 'spark', 'palette-generator' => 'spark', 'contrast-checker' => 'spark',
    'instagram-caption-generator' => 'char', 'youtube-title-generator' => 'char', 'youtube-description-generator' => 'word',
    'hashtag-generator' => 'char', 'tweet-character-counter' => 'char', 'social-image-resizer' => 'resize',
    'youtube-thumbnail-downloader' => 'jpgpng',
    'ats-cv-maker' => 'word',
];

$packs = [
    'text' => $textTools,
    'image' => $imageTools,
    'pdf' => $pdfTools,
    'developer' => $devTools,
    'calculators' => $calcTools,
    'seo' => $seoTools,
    'design' => $designTools,
    'social' => $socialTools,
    'generators' => $generatorTools,
];

foreach ($packs as $cat => $list) {
    foreach ($list as $item) {
        $slug = $item['slug'];
        unset($item['slug']);
        $item['category'] = $cat;
        $item['icon'] = $iconMap[$slug] ?? 'spark';
        $EXTRA_TOOLS[$slug] = extra_tool($item, $slug);
    }
}
