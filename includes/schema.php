<?php
declare(strict_types=1);

function schema_website(): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => url() . '#website',
        'name' => SITE_NAME,
        'alternateName' => 'ToolMint Free Online Tools',
        'url' => url(),
        'description' => SITE_TAGLINE,
        'inLanguage' => 'en',
        'publisher' => ['@id' => url() . '#organization'],
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => url() . '?q={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ];
}

function schema_organization(): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => url() . '#organization',
        'name' => SITE_NAME,
        'url' => url(),
        'email' => SITE_EMAIL,
        'logo' => [
            '@type' => 'ImageObject',
            'url' => asset('img/favicon.svg'),
        ],
        'image' => seo_og_image(),
        'description' => SITE_TAGLINE,
    ];
}

function schema_breadcrumb(array $items): array
{
    $list = [];
    $i = 1;
    foreach ($items as $name => $href) {
        $list[] = [
            '@type' => 'ListItem',
            'position' => $i++,
            'name' => $name,
            'item' => $href,
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list,
    ];
}

function schema_faq(array $faqs): array
{
    $entities = [];
    foreach ($faqs as $faq) {
        $entities[] = [
            '@type' => 'Question',
            'name' => $faq['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $faq['a'],
            ],
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $entities,
    ];
}

function schema_howto(array $tool, string $slug): array
{
    $steps = [];
    $n = 1;
    foreach ($tool['how_to'] as $text) {
        $steps[] = [
            '@type' => 'HowToStep',
            'position' => $n,
            'name' => 'Step ' . $n,
            'text' => $text,
            'url' => url($slug) . '#how-to',
        ];
        $n++;
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'HowTo',
        'name' => 'How to use the ' . $tool['name'],
        'description' => $tool['answer'],
        'url' => url($slug),
        'totalTime' => 'PT2M',
        'tool' => [
            '@type' => 'HowToTool',
            'name' => $tool['name'] . ' on ' . SITE_NAME,
        ],
        'step' => $steps,
    ];
}

function schema_software(array $tool, string $slug): array
{
    global $CATEGORIES;
    $cat = $CATEGORIES[$tool['category']] ?? 'Utilities';
    return [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => $tool['name'],
        'applicationCategory' => 'UtilitiesApplication',
        'applicationSubCategory' => $cat,
        'operatingSystem' => 'Web Browser',
        'browserRequirements' => 'Requires JavaScript',
        'url' => url($slug),
        'image' => seo_og_image(),
        'description' => $tool['meta_description'],
        'offers' => [
            '@type' => 'Offer',
            'price' => '0',
            'priceCurrency' => 'USD',
            'availability' => 'https://schema.org/InStock',
        ],
        'featureList' => $tool['short'],
        'isAccessibleForFree' => true,
        'author' => [
            '@type' => 'Organization',
            'name' => SITE_NAME,
            'url' => url(),
        ],
    ];
}

function schema_webpage(string $name, string $url, string $description, array $extra = []): array
{
    $data = array_merge([
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $name,
        'url' => $url,
        'description' => $description,
        'inLanguage' => 'en',
        'isPartOf' => [
            '@id' => url() . '#website',
        ],
        'publisher' => [
            '@id' => url() . '#organization',
        ],
        'primaryImageOfPage' => seo_og_image(),
        'speakable' => [
            '@type' => 'SpeakableSpecification',
            'cssSelector' => ['.answer', '.lead', '.seo-content h2'],
        ],
    ], $extra);
    return $data;
}

function schema_itemlist(array $tools, string $name = 'Free online tools'): array
{
    $items = [];
    $n = 1;
    foreach ($tools as $slug => $tool) {
        $items[] = [
            '@type' => 'ListItem',
            'position' => $n++,
            'url' => url($slug),
            'name' => is_array($tool) ? ($tool['name'] ?? $slug) : (string) $tool,
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => $name,
        'numberOfItems' => count($items),
        'itemListElement' => $items,
    ];
}

function schema_cms_page(array $page, string $slug): array
{
    $type = $page['schema_type'] ?? 'WebPage';
    $allowed = ['WebPage', 'AboutPage', 'ContactPage', 'Article'];
    if (!in_array($type, $allowed, true)) {
        $type = 'WebPage';
    }
    $canonical = cms_seo_fallback((string) ($page['canonical_url'] ?? ''), url($slug));
    $data = [
        '@context' => 'https://schema.org',
        '@type' => $type,
        'name' => $page['h1'] ?? $page['nav_title'] ?? SITE_NAME,
        'headline' => cms_seo_fallback((string) ($page['og_title'] ?? ''), (string) ($page['meta_title'] ?? '')),
        'description' => $page['meta_description'] ?? '',
        'url' => $canonical,
        'inLanguage' => 'en',
        'isPartOf' => [
            '@id' => url() . '#website',
        ],
        'speakable' => [
            '@type' => 'SpeakableSpecification',
            'cssSelector' => ['.page-body', '.page-hero h1'],
        ],
    ];
    $image = cms_seo_fallback((string) ($page['og_image'] ?? ''), seo_og_image());
    if ($image !== '') {
        $data['image'] = $image;
        $data['primaryImageOfPage'] = $image;
    }
    $author = trim((string) ($page['author_name'] ?? ''));
    if ($author !== '') {
        $data['author'] = [
            '@type' => 'Person',
            'name' => $author,
        ];
    }
    $data['publisher'] = [
        '@id' => url() . '#organization',
    ];
    if (!empty($page['updated_at'])) {
        $data['dateModified'] = date('c', strtotime((string) $page['updated_at']));
    }
    if ($type === 'ContactPage') {
        $data['mainEntity'] = [
            '@type' => 'ContactPoint',
            'contactType' => 'customer support',
            'email' => SITE_EMAIL,
            'url' => url('contact'),
        ];
    }
    return $data;
}

function print_jsonld(array $graph): void
{
    echo '<script type="application/ld+json">' . json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . PHP_EOL;
}
