<?php
$siteName = setting('site_name', 'FilePro Tools');
$primaryColor = setting('primary_color', '#2563EB');
$secondaryColor = setting('secondary_color', '#7C3AED');
$gaId = trim(setting('google_analytics_id', ''));
$adsenseId = trim(setting('google_adsense_id', ''));
$autoAds = setting('adsense_auto_ads', '0') === '1' && setting('ads_enabled', '0') === '1';
$gscCode = trim(setting('search_console_verification', ''));
$seoData = $seo ?? seo_meta();
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($seoData['title']) ?></title>
    <meta name="description" content="<?= e($seoData['description']) ?>">
    <?php if (!empty($seoData['keywords'])): ?>
    <meta name="keywords" content="<?= e($seoData['keywords']) ?>">
    <?php endif; ?>
    <meta name="robots" content="<?= e($seoData['robots']) ?>">
    <link rel="canonical" href="<?= e($seoData['canonical']) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(setting('favicon_url', '/assets/images/favicon.svg')) ?>">
    <?php if ($gscCode !== ''): ?>
    <meta name="google-site-verification" content="<?= e($gscCode) ?>">
    <?php endif; ?>

    <!-- Open Graph -->
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:type" content="<?= e($seoData['og_type']) ?>">
    <meta property="og:title" content="<?= e($seoData['title']) ?>">
    <meta property="og:description" content="<?= e($seoData['description']) ?>">
    <meta property="og:url" content="<?= e($seoData['canonical']) ?>">
    <meta property="og:image" content="<?= e($seoData['og_image']) ?>">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($seoData['title']) ?>">
    <meta name="twitter:description" content="<?= e($seoData['description']) ?>">
    <meta name="twitter:image" content="<?= e($seoData['og_image']) ?>">

    <!-- Fonts (preconnect + swap for high PageSpeed) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <?php if ($primaryColor !== '#2563EB' || $secondaryColor !== '#7C3AED'): ?>
    <style>:root{--primary:<?= e($primaryColor) ?>;--secondary:<?= e($secondaryColor) ?>;}</style>
    <?php endif; ?>

    <script>
        // Apply saved theme before paint to prevent flash
        (function(){try{var t=localStorage.getItem('fp_theme');if(t==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();
    </script>

    <?php if (!empty($seoData['schema'])): ?>
    <?= render_schema_json($seoData['schema']) ?>
    <?php endif; ?>

    <?php if ($gaId !== '' && preg_match('/^G-[A-Z0-9]+$/i', $gaId)): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($gaId) ?>"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= e($gaId) ?>',{anonymize_ip:true});</script>
    <?php endif; ?>

    <?php if ($autoAds && $adsenseId !== '' && preg_match('/^ca-pub-\d+$/', $adsenseId)): ?>
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= e($adsenseId) ?>" crossorigin="anonymous"></script>
    <?php endif; ?>
</head>
<body>
    <?php require VIEWS_PATH . '/components/header.php'; ?>

    <main id="main-content">
        <?php if ($flashes): ?>
        <div class="container" style="padding-top:16px;">
            <?php foreach ($flashes as $fl): ?>
            <div class="alert alert-<?= e($fl['type'] === 'error' ? 'error' : ($fl['type'] === 'success' ? 'success' : 'info')) ?>" role="alert">
                <span><?= e($fl['message']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <?php require VIEWS_PATH . '/components/footer.php'; ?>
    <?php require VIEWS_PATH . '/components/cookie-banner.php'; ?>

    <!-- Global Search Modal -->
    <div id="search-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-label="Search tools">
        <div class="modal-card">
            <div class="modal-search-input">
                <?= icon('search', 'icon', 20) ?>
                <input id="modal-search-field" type="search" placeholder="Search for a tool... (e.g. merge pdf, compress jpg, qr code)" autocomplete="off">
                <button type="button" class="icon-btn" id="search-modal-close" aria-label="Close search"><?= icon('x', 'icon', 18) ?></button>
            </div>
            <div id="modal-search-results" class="modal-results"></div>
        </div>
    </div>

    <div id="app-toast" class="toast" role="status" aria-live="polite"></div>

    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
    <?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
        <?php foreach ($extraScripts as $src): ?>
            <script src="<?= e($src) ?>" defer></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
