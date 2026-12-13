<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\n";
echo "Allow: /\n\n";
echo "Disallow: /admin/\n";
echo "Disallow: /api/\n";
echo "Disallow: /uploads/\n";
echo "Disallow: /vendor/\n";
echo "Disallow: /includes/\n\n";
echo "User-agent: GPTBot\nAllow: /\n\n";
echo "User-agent: Google-Extended\nAllow: /\n\n";
echo "User-agent: PerplexityBot\nAllow: /\n\n";
echo "User-agent: ClaudeBot\nAllow: /\n\n";
echo 'Sitemap: ' . url('sitemap.xml') . "\n";
