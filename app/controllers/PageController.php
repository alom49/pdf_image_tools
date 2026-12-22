<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Page;
use App\Models\Tool;

class PageController
{
    public function show(array $page): void
    {
        $siteName = setting('site_name', 'FilePro Tools');
        render_view('pages/static-page', [
            'page' => $page,
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => $page['title'], 'url' => ''],
            ],
            'seo' => seo_meta([
                'title' => $page['title'] . ' — ' . $siteName,
                'description' => $page['meta_description'] ?: ($page['title'] . ' for ' . $siteName),
                'robots' => $page['robots_meta'] ?: 'index, follow',
                'schema' => [breadcrumb_schema([['label' => 'Home', 'url' => '/'], ['label' => $page['title'], 'url' => '/' . $page['slug']]])],
            ]),
        ]);
    }

    public function faq(): void
    {
        $faqs = [
            ['q' => 'Are all PDF and image tools completely free?', 'a' => 'Yes. All core conversion, compression, editing, and utility tools are free to use without mandatory accounts or watermarks.'],
            ['q' => 'Do you upload or store my documents?', 'a' => 'Most tools process files directly inside your browser using JavaScript, HTML5 Canvas, PDF.js, pdf-lib, and WebAssembly—so your files never leave your device.'],
            ['q' => 'What file sizes can I process?', 'a' => 'Default limits support individual files up to 50 MB, up to 20 files per batch, and 200 MB combined total. Administrators can adjust these limits.'],
            ['q' => 'Can I use FilePro Tools on my phone or tablet?', 'a' => 'Yes. Every page and tool interface is responsive and works on modern mobile browsers including Safari on iOS and Chrome on Android.'],
            ['q' => 'Do password-unlock tools bypass PDF security?', 'a' => 'No. Unlock PDF and Remove PDF Password strictly require you to supply the valid password for documents you are authorized to access.'],
            ['q' => 'How accurate is browser-based OCR and Office conversion?', 'a' => 'Tesseract.js OCR performs best on clear, high-contrast scans. Client-side DOCX/XLSX/PPTX conversions preserve text, tables, and structure cleanly; complex proprietary layouts may differ slightly from desktop Microsoft Office.'],
            ['q' => 'Why do I see advertisements on some pages?', 'a' => 'Optional non-intrusive advertisements help fund hosting, ongoing maintenance, and new free tool development. Ads are clearly labeled and never disguised as download buttons.'],
            ['q' => 'How can I report a bug or suggest a new tool?', 'a' => 'Visit our Contact Us page and send a message with details about your browser, file format, and what happened.'],
        ];
        $entities = array_map(fn($f) => [
            '@type' => 'Question',
            'name' => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $faqs);

        render_view('pages/faq', [
            'faqs' => $faqs,
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'FAQ', 'url' => ''],
            ],
            'seo' => seo_meta([
                'title' => 'Frequently Asked Questions — ' . setting('site_name', 'FilePro Tools'),
                'description' => 'Answers to common questions about FilePro Tools privacy, file sizes, browser processing, OCR, and security.',
                'schema' => [['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities]],
            ]),
        ]);
    }

    public function htmlSitemap(): void
    {
        $categories = Category::allActive();
        $toolsByCat = [];
        foreach ($categories as $cat) {
            $toolsByCat[$cat['slug']] = Tool::groupBySubcategory(Tool::allActive((int) $cat['id']));
        }
        $posts = BlogPost::publishedList(1, 50)['items'];
        $pages = Page::all();

        render_view('pages/sitemap-html', [
            'categories' => $categories,
            'toolsByCat' => $toolsByCat,
            'posts' => $posts,
            'pages' => $pages,
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Sitemap', 'url' => ''],
            ],
            'seo' => seo_meta([
                'title' => 'Sitemap — ' . setting('site_name', 'FilePro Tools'),
                'description' => 'Complete directory of all PDF tools, image tools, guides, and information pages on FilePro Tools.',
            ]),
        ]);
    }

    public function notFound(): void
    {
        http_response_code(404);
        render_view('pages/404', [
            'popular' => Tool::popular(6),
            'seo' => seo_meta([
                'title' => 'Page Not Found — ' . setting('site_name', 'FilePro Tools'),
                'robots' => 'noindex, follow',
            ]),
        ]);
    }
}
