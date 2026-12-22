<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\BlogPost;

class BlogController
{
    public function index(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $catSlug = trim((string) ($_GET['category'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));
        $data = BlogPost::publishedList($page, 9, $catSlug ?: null, $search);
        $categories = BlogPost::categories();
        $siteName = setting('site_name', 'FilePro Tools');

        render_view('pages/blog-index', [
            'posts' => $data['items'],
            'pagination' => $data,
            'categories' => $categories,
            'activeCategory' => $catSlug,
            'searchQuery' => $search,
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Blog', 'url' => ''],
            ],
            'seo' => seo_meta([
                'title' => 'PDF & Image Guides, Tips & Tutorials — ' . $siteName . ' Blog',
                'description' => 'Practical tutorials, optimization guides, and document management tips for PDFs and images.',
                'robots' => ($search !== '' || $page > 1) ? 'noindex, follow' : 'index, follow',
                'schema' => [breadcrumb_schema([['label' => 'Home', 'url' => '/'], ['label' => 'Blog', 'url' => '/blog']])],
            ]),
        ]);
    }

    public function show(string $slug): void
    {
        $post = BlogPost::findBySlug($slug, true);
        if (!$post) {
            (new PageController())->notFound();
            return;
        }
        $pdo = \App\Services\Database::pdo();
        $pdo->prepare('UPDATE blog_posts SET view_count = view_count + 1 WHERE id = :id')->execute(['id' => $post['id']]);
        $related = BlogPost::related((int) $post['id'], $post['category_id'] ? (int) $post['category_id'] : null, 3);
        $siteName = setting('site_name', 'FilePro Tools');

        $schemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $post['title'],
                'description' => $post['excerpt'] ?: $post['meta_description'],
                'author' => ['@type' => 'Organization', 'name' => $post['author_name']],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $siteName,
                    'logo' => ['@type' => 'ImageObject', 'url' => app_url(setting('logo_url', '/assets/images/logo.svg'))],
                ],
                'datePublished' => date('c', strtotime($post['published_at'] ?: $post['created_at'])),
                'dateModified' => date('c', strtotime($post['updated_at'] ?: $post['created_at'])),
                'mainEntityOfPage' => app_url('/blog/' . $post['slug']),
            ],
            breadcrumb_schema([
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Blog', 'url' => '/blog'],
                ['label' => $post['title'], 'url' => '/blog/' . $post['slug']],
            ]),
        ];

        render_view('pages/blog-post', [
            'post' => $post,
            'related' => $related,
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Blog', 'url' => '/blog'],
                ['label' => $post['title'], 'url' => ''],
            ],
            'seo' => seo_meta([
                'title' => $post['seo_title'] ?: ($post['title'] . ' | ' . $siteName),
                'description' => $post['meta_description'] ?: (string) $post['excerpt'],
                'og_type' => 'article',
                'og_image' => (string) ($post['featured_image'] ?? ''),
                'canonical' => $post['canonical_url'] ?: app_url('/blog/' . $post['slug']),
                'robots' => $post['robots_meta'] ?: 'index, follow',
                'schema' => $schemas,
            ]),
        ]);
    }
}
