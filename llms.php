<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/plain; charset=utf-8');

echo '# ToolMint', "\n\n";
echo '> ', SITE_TAGLINE, '. No signup. Direct answers on every tool page for people and answer engines.', "\n\n";
echo '## Site', "\n";
echo '- Home: ', url(), "\n";
echo '- Sitemap: ', url('sitemap.xml'), "\n";
echo '- Robots: ', url('robots.txt'), "\n";
echo '- Stack: PHP, HTML, CSS, jQuery; optional MySQL', "\n\n";

echo '## Categories', "\n";
foreach ($CATEGORY_SEO as $key => $row) {
    echo '- ', $row['h1'], ': ', url($row['slug']), "\n";
    echo '  ', $row['answer'], "\n";
}

echo "\n## Tools\n";
foreach ($TOOLS as $slug => $tool) {
    echo '- ', $tool['name'], ' — ', url($slug), "\n";
    echo '  ', $tool['answer'], "\n";
}

echo "\n## Company pages\n";
echo '- About: ', url('about'), "\n";
echo '- Contact: ', url('contact'), "\n";
echo '- Privacy: ', url('privacy'), "\n";
echo '- Terms: ', url('terms'), "\n\n";

echo "## Answers\n";
echo "- All tools are free and do not require an account.\n";
echo "- Image conversions may run in PHP (GD). Temporary files are deleted after processing.\n";
echo "- Many PDF helpers and all text paste tools run in the browser.\n";
echo "- PDF password remover only works if you enter the current password for a file you are authorized to unlock.\n";
echo "- YouTube thumbnail helper loads public i.ytimg.com images only and does not download videos.\n";
echo "- Calculators are estimates, not medical, tax, or lending advice.\n";
