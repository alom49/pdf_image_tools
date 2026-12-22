<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Tool;

class HomeController
{
    public function index(): void
    {
        $categories = Category::allActive();
        $popular = Tool::popular(12);
        $pdfCat = Category::findBySlug('pdf-tools');
        $imgCat = Category::findBySlug('image-tools');
        $pdfTools = $pdfCat ? array_slice(Tool::allActive((int) $pdfCat['id']), 0, 12) : [];
        $imgTools = $imgCat ? array_slice(Tool::allActive((int) $imgCat['id']), 0, 12) : [];
        $allActive = Tool::allActive();
        $totalTools = count($allActive);
        $advancedTools = array_slice(array_values(array_filter(
            $allActive,
            fn($t) => str_starts_with((string) ($t['subcategory'] ?? ''), 'Advanced ')
        )), 0, 12);
        $latestPosts = BlogPost::latest(3);

        $siteName = setting('site_name', 'FilePro Tools');
        $schemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $siteName,
                'url' => app_url('/'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => app_url('/all-tools') . '?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => $siteName,
                'url' => app_url('/'),
                'logo' => app_url(setting('logo_url', '/assets/images/logo.svg')),
            ],
        ];

        render_view('pages/home', [
            'categories' => $categories,
            'popular' => $popular,
            'pdfTools' => $pdfTools,
            'imgTools' => $imgTools,
            'advancedTools' => $advancedTools,
            'totalTools' => $totalTools,
            'latestPosts' => $latestPosts,
            'seo' => seo_meta([
                'title' => $siteName . ' — ' . setting('site_tagline', 'Everything You Need to Manage PDF & Images Online.'),
                'description' => setting('default_meta_description'),
                'canonical' => app_url('/'),
                'schema' => $schemas,
            ]),
        ]);
    }
}
