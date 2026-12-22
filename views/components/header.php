<?php
$siteName = setting('site_name', 'FilePro Tools');
$logoUrl = setting('logo_url', '/assets/images/logo.svg');
$navItems = active_menu_items('header');
?>
<header class="site-header">
    <div class="container header-inner">
        <a href="/" class="brand" aria-label="<?= e($siteName) ?> Home">
            <img src="<?= e($logoUrl) ?>" alt="<?= e($siteName) ?> logo" width="34" height="34">
            <span><?= e($siteName) ?></span>
        </a>

        <nav class="main-nav" aria-label="Primary navigation">
            <?php foreach ($navItems as $item): ?>
                <a href="<?= e($item['url']) ?>" class="<?= is_current_path($item['url']) ? 'active' : '' ?>"><?= e($item['label']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="header-actions">
            <button type="button" class="search-trigger" id="open-search-btn" aria-label="Search tools">
                <?= icon('search', 'icon', 16) ?>
                <span class="search-label">Search tools...</span>
                <kbd>⌘K</kbd>
            </button>
            <button type="button" class="icon-btn" id="theme-toggle-btn" aria-label="Toggle dark mode" title="Toggle light/dark mode">
                <span class="theme-icon-light"><?= icon('moon', 'icon', 18) ?></span>
                <span class="theme-icon-dark" style="display:none;"><?= icon('sun', 'icon', 18) ?></span>
            </button>
            <button type="button" class="icon-btn mobile-menu-btn" id="mobile-menu-btn" aria-label="Toggle menu" aria-expanded="false">
                <?= icon('menu', 'icon', 20) ?>
            </button>
        </div>
    </div>
</header>

<div id="mobile-drawer" class="mobile-drawer" aria-label="Mobile navigation">
    <?php foreach ($navItems as $item): ?>
        <a href="<?= e($item['url']) ?>" class="<?= is_current_path($item['url']) ? 'active' : '' ?>"><?= e($item['label']) ?></a>
    <?php endforeach; ?>
</div>
