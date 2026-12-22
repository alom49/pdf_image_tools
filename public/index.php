<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AdminController;
use App\Controllers\ApiController;
use App\Controllers\BlogController;
use App\Controllers\ContactController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\ToolController;
use App\Middleware\MaintenanceMiddleware;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Tool;
use App\Services\SitemapGenerator;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . trim($rawPath, '/');
if ($path === '//') {
    $path = '/';
}

// 1. Check Maintenance Mode (allows /admin and logged-in admins)
MaintenanceMiddleware::check($path);

// 2. Check dynamic sitemap.xml / robots.txt / ads.txt
if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    echo SitemapGenerator::buildXml(app_url(''));
    exit;
}
if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    $content = setting('robots_txt_content', "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api/\n");
    echo rtrim($content) . "\n\nSitemap: " . app_url('/sitemap.xml') . "\n";
    exit;
}
if ($path === '/ads.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo setting('ads_txt_content', "# Add your Google AdSense Publisher ID here\n");
    exit;
}
if ($path === '/favicon.ico') {
    $favFile = PUBLIC_PATH . '/assets/images/favicon.svg';
    if (is_file($favFile)) {
        header('Content-Type: image/svg+xml');
        header('Cache-Control: public, max-age=86400');
        readfile($favFile);
        exit;
    }
}

// 3. Database Redirects / Aliases
if ($method === 'GET' && !str_starts_with($path, '/admin') && !str_starts_with($path, '/api')) {
    try {
        $redir = Redirect::match($path);
        if ($redir) {
            redirect((string) $redir['target_url'], (int) $redir['status_code']);
        }
    } catch (\Throwable $e) {
        // continue
    }
}

// 4. Static & API Routes
switch ($path) {
    case '/':
        (new HomeController())->index();
        exit;
    case '/all-tools':
        (new ToolController())->listAll();
        exit;
    case '/pdf-tools':
        (new ToolController())->listByCategory('pdf-tools');
        exit;
    case '/image-tools':
        (new ToolController())->listByCategory('image-tools');
        exit;
    case '/blog':
        (new BlogController())->index();
        exit;
    case '/contact':
    case '/contact-us':
        $c = new ContactController();
        $method === 'POST' ? $c->submit() : $c->show();
        exit;
    case '/faq':
        (new PageController())->faq();
        exit;
    case '/sitemap':
        (new PageController())->htmlSitemap();
        exit;
    case '/api/search':
        (new ApiController())->search();
        exit;
    case '/api/capabilities':
        (new ApiController())->capabilities();
        exit;
    case '/api/track':
        (new ApiController())->trackProcess();
        exit;
    case '/api/cleanup':
        (new ApiController())->cleanupCron();
        exit;
    case '/api/health':
        (new ApiController())->health();
        exit;
}

// 5. Blog Detail Route
if (preg_match('#^/blog/([a-z0-9\-]+)$#', $path, $m)) {
    (new BlogController())->show($m[1]);
    exit;
}

// 6. Admin Routes
if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    $ac = new AdminController();
    switch ($path) {
        case '/admin':
            $ac->dashboard();
            exit;
        case '/admin/login':
            $method === 'POST' ? $ac->loginSubmit() : $ac->loginForm();
            exit;
        case '/admin/logout':
            $ac->logout();
            exit;
        case '/admin/tools':
            $ac->tools();
            exit;
        case '/admin/tools/new':
            $ac->toolEdit(null);
            exit;
        case '/admin/tools/save':
            $method === 'POST' ? $ac->toolSave() : redirect('/admin/tools');
            exit;
        case '/admin/tools/toggle':
            $method === 'POST' ? $ac->toolToggle() : redirect('/admin/tools');
            exit;
        case '/admin/categories':
            $ac->categories();
            exit;
        case '/admin/blog':
            $ac->blog();
            exit;
        case '/admin/blog/new':
            $ac->blogEdit(null);
            exit;
        case '/admin/blog/save':
            $method === 'POST' ? $ac->blogSave() : redirect('/admin/blog');
            exit;
        case '/admin/blog/delete':
            $method === 'POST' ? $ac->blogDelete() : redirect('/admin/blog');
            exit;
        case '/admin/ads':
            $ac->ads();
            exit;
        case '/admin/seo':
            $ac->seo();
            exit;
        case '/admin/settings':
            $ac->settings();
            exit;
        case '/admin/pages':
            $ac->pages();
            exit;
        case '/admin/menus':
            $ac->menus();
            exit;
        case '/admin/messages':
            $ac->messages();
            exit;
        case '/admin/file-settings':
            $ac->fileSettings();
            exit;
        case '/admin/analytics':
            $ac->analytics();
            exit;
        case '/admin/redirects':
            $ac->redirects();
            exit;
        case '/admin/profile':
            $ac->profile();
            exit;
        case '/admin/backup':
            $ac->backup();
            exit;
        case '/admin/maintenance':
            $ac->maintenance();
            exit;
        case '/admin/activity':
            $ac->activity();
            exit;
    }
    if (preg_match('#^/admin/tools/edit/(\d+)$#', $path, $m)) {
        $ac->toolEdit((int) $m[1]);
        exit;
    }
    if (preg_match('#^/admin/blog/edit/(\d+)$#', $path, $m)) {
        $ac->blogEdit((int) $m[1]);
        exit;
    }
    (new PageController())->notFound();
    exit;
}

// 7. Single-segment slugs: Tools first, then CMS Pages
if (preg_match('#^/([a-z0-9\-]+)$#', $path, $m)) {
    $slug = $m[1];
    $tool = Tool::findBySlug($slug);
    if ($tool) {
        (new ToolController())->show($tool);
        exit;
    }
    $page = Page::findBySlug($slug);
    if ($page) {
        (new PageController())->show($page);
        exit;
    }
}

// 8. Fallback 404
(new PageController())->notFound();
