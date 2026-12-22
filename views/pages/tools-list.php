<div class="container" style="padding-bottom:48px;">
    <?php require VIEWS_PATH . '/components/breadcrumbs.php'; ?>

    <div style="margin-bottom:24px;">
        <h1 style="font-size:clamp(1.85rem,3.4vw,2.5rem);font-weight:800;"><?= e($heading) ?></h1>
        <p style="color:var(--text-muted);font-size:1.03rem;margin:0;max-width:720px;"><?= e($subheading) ?></p>
    </div>

    <div class="filter-bar">
        <div class="filter-tabs" role="tablist" aria-label="Filter by category">
            <a href="/all-tools" class="filter-tab <?= $activeCategory === '' ? 'active' : '' ?>">All Tools</a>
            <?php foreach ($categories as $cat): ?>
            <a href="/<?= e($cat['slug']) ?>" class="filter-tab <?= $activeCategory === $cat['slug'] ? 'active' : '' ?>">
                <?= e($cat['name']) ?> (<?= (int) $cat['tool_count'] ?>)
            </a>
            <?php endforeach; ?>
        </div>
        <form action="/all-tools" method="get" class="filter-search" role="search">
            <?= icon('search', 'icon', 16) ?>
            <input type="search" id="directory-filter-input" name="q" value="<?= e($searchQuery) ?>" placeholder="Filter tools...">
        </form>
    </div>

    <?php if (empty($grouped)): ?>
        <div class="prose-card" style="text-align:center;padding:48px;">
            <h3>No matching tools found</h3>
            <p>Try a different search keyword such as "merge", "compress", "webp", or "qr".</p>
            <a href="/all-tools" class="btn btn-primary">Browse All Tools</a>
        </div>
    <?php else: ?>
        <?php foreach ($grouped as $subcat => $items): ?>
        <div class="subcat-block" data-subcat-block>
            <h2 class="subcat-title">
                <span><?= e($subcat) ?></span>
                <span class="subcat-count"><?= count($items) ?></span>
            </h2>
            <div class="tools-grid">
                <?php foreach ($items as $toolItem): ?>
                    <?php require VIEWS_PATH . '/components/tool-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
