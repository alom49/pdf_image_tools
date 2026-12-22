<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;
use App\Models\Tool;
use App\Services\ServerCapabilities;

class ToolController
{
    public function listAll(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        $catFilter = trim((string) ($_GET['category'] ?? ''));
        $categories = Category::allActive();

        if ($query !== '') {
            $tools = Tool::search($query, 120);
        } elseif ($catFilter !== '') {
            $cat = Category::findBySlug($catFilter);
            $tools = $cat ? Tool::allActive((int) $cat['id']) : Tool::allActive();
        } else {
            $tools = Tool::allActive();
        }

        $grouped = Tool::groupBySubcategory($tools);
        $siteName = setting('site_name', 'FilePro Tools');

        render_view('pages/tools-list', [
            'heading' => $query !== '' ? 'Search Results for “' . $query . '”' : 'All PDF & Image Tools',
            'subheading' => $query !== ''
                ? count($tools) . ' matching tool' . (count($tools) === 1 ? '' : 's') . ' found.'
                : 'Browse all ' . count($tools) . ' free online utilities organized by workflow. Fast, private, and browser-based.',
            'tools' => $tools,
            'grouped' => $grouped,
            'categories' => $categories,
            'activeCategory' => $catFilter,
            'searchQuery' => $query,
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'All Tools', 'url' => ''],
            ],
            'seo' => seo_meta([
                'title' => 'All PDF & Image Tools — ' . $siteName,
                'description' => 'Explore all free online PDF and image conversion, compression, editing, security, and utility tools.',
                'robots' => $query !== '' ? 'noindex, follow' : 'index, follow',
                'schema' => [breadcrumb_schema([['label' => 'Home', 'url' => '/'], ['label' => 'All Tools', 'url' => '/all-tools']])],
            ]),
        ]);
    }

    public function listByCategory(string $slug): void
    {
        $category = Category::findBySlug($slug);
        if (!$category || (int) $category['is_active'] !== 1) {
            (new PageController())->notFound();
            return;
        }
        $tools = Tool::allActive((int) $category['id']);
        $grouped = Tool::groupBySubcategory($tools);
        $siteName = setting('site_name', 'FilePro Tools');

        render_view('pages/tools-list', [
            'heading' => $category['name'],
            'subheading' => $category['description'] ?: 'Free browser-based utilities.',
            'tools' => $tools,
            'grouped' => $grouped,
            'categories' => Category::allActive(),
            'activeCategory' => $category['slug'],
            'searchQuery' => '',
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => $category['name'], 'url' => ''],
            ],
            'seo' => seo_meta([
                'title' => $category['name'] . ' Online Free — ' . $siteName,
                'description' => (string) $category['description'],
                'schema' => [breadcrumb_schema([['label' => 'Home', 'url' => '/'], ['label' => $category['name'], 'url' => '/' . $category['slug']]])],
            ]),
        ]);
    }

    public function show(array $tool): void
    {
        if ((int) $tool['is_active'] !== 1) {
            (new PageController())->notFound();
            return;
        }

        Tool::recordEvent((string) $tool['slug'], 'view');
        $related = Tool::relatedFor($tool, 6);
        $faqs = json_decode((string) ($tool['faq_json'] ?? '[]'), true) ?: [];
        $steps = json_decode((string) ($tool['howto_json'] ?? '[]'), true) ?: [];
        $caps = $tool['processing_mode'] !== 'client' ? ServerCapabilities::detect() : null;

        $breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => $tool['category_name'], 'url' => '/' . $tool['category_slug']],
            ['label' => $tool['name'], 'url' => ''],
        ];

        $schemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => $tool['name'],
                'description' => $tool['short_description'],
                'url' => app_url('/' . $tool['slug']),
                'applicationCategory' => $tool['category_slug'] === 'pdf-tools' ? 'UtilitiesApplication' : 'MultimediaApplication',
                'operatingSystem' => 'All (Web Browser)',
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                ],
            ],
            breadcrumb_schema([
                ['label' => 'Home', 'url' => '/'],
                ['label' => $tool['category_name'], 'url' => '/' . $tool['category_slug']],
                ['label' => $tool['name'], 'url' => '/' . $tool['slug']],
            ]),
        ];

        if (!empty($faqs)) {
            $faqEntities = [];
            foreach ($faqs as $f) {
                if (!empty($f['q']) && !empty($f['a'])) {
                    $faqEntities[] = [
                        '@type' => 'Question',
                        'name' => $f['q'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $f['a'],
                        ],
                    ];
                }
            }
            if ($faqEntities) {
                $schemas[] = [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqEntities,
                ];
            }
        }

        $siteName = setting('site_name', 'FilePro Tools');
        $limits = [
            'maxSingleMb' => (int) ($tool['max_file_size_mb'] ?: setting('max_single_file_mb', '50')),
            'maxTotalMb' => (int) setting('max_total_files_mb', '200'),
            'maxFiles' => (int) ($tool['max_files'] ?: setting('max_files_per_op', '20')),
        ];

        render_view('pages/tool-detail', [
            'tool' => $tool,
            'related' => $related,
            'faqs' => $faqs,
            'steps' => $steps,
            'breadcrumbs' => $breadcrumbs,
            'limits' => $limits,
            'serverCaps' => $caps,
            'seo' => seo_meta([
                'title' => $tool['seo_title'] ?: ($tool['name'] . ' Online Free — ' . $siteName),
                'description' => $tool['meta_description'] ?: $tool['short_description'],
                'canonical' => $tool['canonical_url'] ?: app_url('/' . $tool['slug']),
                'robots' => $tool['robots_meta'] ?: 'index, follow',
                'keywords' => (string) ($tool['focus_keyword'] ?? ''),
                'og_image' => (string) ($tool['og_image'] ?? ''),
                'schema' => $schemas,
            ]),
        ]);
    }
}
