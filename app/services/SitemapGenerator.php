<?php
declare(strict_types=1);

namespace App\Services;

class SitemapGenerator
{
    public static function buildXml(string $baseUrl): string
    {
        $baseUrl = rtrim($baseUrl, '/');
        if ($baseUrl === '') {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }

        $pdo = Database::pdo();
        $today = date('Y-m-d');
        $urls = [];

        $add = static function (string $path, string $lastmod, string $freq, string $priority) use (&$urls, $baseUrl): void {
            $urls[] = [
                'loc' => $baseUrl . $path,
                'lastmod' => $lastmod,
                'changefreq' => $freq,
                'priority' => $priority,
            ];
        };

        $add('/', $today, 'daily', '1.0');
        $add('/all-tools', $today, 'weekly', '0.9');
        $add('/pdf-tools', $today, 'weekly', '0.9');
        $add('/image-tools', $today, 'weekly', '0.9');
        $add('/blog', $today, 'weekly', '0.8');
        $add('/faq', $today, 'monthly', '0.6');
        $add('/contact', $today, 'monthly', '0.5');
        $add('/sitemap', $today, 'weekly', '0.4');

        // Tools
        $tools = $pdo->query("SELECT slug, updated_at, robots_meta FROM tools WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
        foreach ($tools as $tool) {
            if (str_contains(strtolower((string) ($tool['robots_meta'] ?? '')), 'noindex')) {
                continue;
            }
            $mod = !empty($tool['updated_at']) ? substr((string) $tool['updated_at'], 0, 10) : $today;
            $add('/' . ltrim((string) $tool['slug'], '/'), $mod, 'weekly', '0.8');
        }

        // Static CMS pages
        $pages = $pdo->query("SELECT slug, updated_at FROM pages WHERE status = 'published'")->fetchAll();
        foreach ($pages as $page) {
            $mod = !empty($page['updated_at']) ? substr((string) $page['updated_at'], 0, 10) : $today;
            $add('/' . ltrim((string) $page['slug'], '/'), $mod, 'monthly', '0.5');
        }

        // Published blog posts
        $posts = $pdo->query("SELECT slug, updated_at, published_at FROM blog_posts WHERE status = 'published' ORDER BY published_at DESC")->fetchAll();
        foreach ($posts as $post) {
            $ts = $post['updated_at'] ?: $post['published_at'];
            $mod = $ts ? substr((string) $ts, 0, 10) : $today;
            $add('/blog/' . ltrim((string) $post['slug'], '/'), $mod, 'monthly', '0.7');
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
            $xml .= '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1, 'UTF-8') . "</lastmod>\n";
            $xml .= '    <changefreq>' . htmlspecialchars($u['changefreq'], ENT_XML1, 'UTF-8') . "</changefreq>\n";
            $xml .= '    <priority>' . htmlspecialchars($u['priority'], ENT_XML1, 'UTF-8') . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>' . "\n";
        return $xml;
    }

    public static function writeToPublic(string $baseUrl = ''): bool
    {
        try {
            $xml = self::buildXml($baseUrl);
            return file_put_contents(PUBLIC_PATH . '/sitemap.xml', $xml, LOCK_EX) !== false;
        } catch (\Throwable $e) {
            error_log('Sitemap write error: ' . $e->getMessage());
            return false;
        }
    }
}
