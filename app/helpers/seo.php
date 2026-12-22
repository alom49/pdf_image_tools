<?php
declare(strict_types=1);

function seo_meta(array $overrides = []): array
{
    $siteName = setting('site_name', 'FilePro Tools');
    $defaultDesc = setting('default_meta_description', 'Free online PDF and image tools to convert, compress, merge, split, resize, and edit files securely right in your browser.');
    $defaultOg = setting('default_og_image', '/assets/images/og-default.svg');

    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $canonical = $overrides['canonical'] ?? app_url($currentPath);

    return [
        'title' => $overrides['title'] ?? ($siteName . ' — ' . setting('site_tagline', 'Everything You Need to Manage PDF & Images Online')),
        'description' => $overrides['description'] ?? $defaultDesc,
        'canonical' => $canonical,
        'robots' => $overrides['robots'] ?? 'index, follow',
        'og_type' => $overrides['og_type'] ?? 'website',
        'og_image' => !empty($overrides['og_image']) ? (str_starts_with($overrides['og_image'], 'http') ? $overrides['og_image'] : app_url($overrides['og_image'])) : app_url($defaultOg),
        'keywords' => $overrides['keywords'] ?? '',
        'schema' => $overrides['schema'] ?? [],
    ];
}

function render_schema_json(array $schemas): string
{
    $html = '';
    foreach ($schemas as $schema) {
        if (!is_array($schema) || empty($schema)) {
            continue;
        }
        $json = json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        $html .= '<script type="application/ld+json">' . $json . "</script>\n";
    }
    return $html;
}

function breadcrumb_schema(array $items): array
{
    $list = [];
    foreach ($items as $i => $item) {
        $list[] = [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $item['label'],
            'item' => !empty($item['url']) ? app_url($item['url']) : app_url(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'),
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list,
    ];
}
