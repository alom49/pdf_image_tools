<?php
$siteName = setting('site_name', 'FilePro Tools');
$flashes = get_flashes();
$links = [
    'Overview' => [
        ['/admin', 'Dashboard', 'grid'],
        ['/admin/analytics', 'Analytics', 'bar-chart'],
    ],
    'Content & Tools' => [
        ['/admin/tools', 'Tools', 'wrench'],
        ['/admin/categories', 'Categories', 'layers'],
        ['/admin/blog', 'Blog Posts', 'book'],
        ['/admin/pages', 'Pages & Legal', 'file-text'],
        ['/admin/menus', 'Menus', 'menu'],
        ['/admin/messages', 'Contact Messages', 'mail'],
    ],
    'Growth & Monetization' => [
        ['/admin/ads', 'AdSense & Ads', 'dollar-sign'],
        ['/admin/seo', 'SEO & Sitemap', 'search'],
        ['/admin/redirects', 'Redirects', 'shuffle'],
    ],
    'System' => [
        ['/admin/settings', 'General Settings', 'settings'],
        ['/admin/file-settings', 'File Processing', 'upload-cloud'],
        ['/admin/backup', 'Database Backup', 'database'],
        ['/admin/maintenance', 'Maintenance Mode', 'shield'],
        ['/admin/activity', 'Activity Logs', 'activity'],
        ['/admin/profile', 'Profile & Password', 'user'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin') ?> — <?= e($siteName) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="<?= e(setting('favicon_url', '/assets/images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body>
<div class="adm-shell">
    <aside class="adm-sidebar">
        <div class="adm-brand">
            <img src="<?= e(setting('logo_url', '/assets/images/logo.svg')) ?>" alt="Logo">
            <span><?= e($siteName) ?></span>
        </div>
        <nav class="adm-nav" aria-label="Admin navigation">
            <?php foreach ($links as $group => $items): ?>
                <div class="adm-nav-group"><?= e($group) ?></div>
                <?php foreach ($items as [$url, $label, $ic]): ?>
                    <a href="<?= e($url) ?>" class="<?= is_current_path($url) && ($url !== '/admin' || (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/admin')) ? 'active' : '' ?>">
                        <?= icon($ic, 'icon', 16) ?> <span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="adm-main">
        <header class="adm-topbar">
            <h1><?= e($pageTitle ?? 'Admin Dashboard') ?></h1>
            <div style="display:flex;align-items:center;gap:10px;">
                <a href="/" target="_blank" class="btn btn-outline btn-sm">View Site ↗</a>
                <span style="color:var(--adm-muted);font-size:0.85rem;"><?= e($admin['name'] ?? 'Admin') ?></span>
                <a href="/admin/logout" class="btn btn-outline btn-sm">Sign Out</a>
            </div>
        </header>
        <main class="adm-content">
            <?php foreach ($flashes as $fl): ?>
                <div class="alert alert-<?= e($fl['type'] === 'error' ? 'error' : 'success') ?>"><?= e($fl['message']) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
    </div>
</div>
</body>
</html>
