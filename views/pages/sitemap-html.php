<div class="container" style="padding-bottom:48px;">
    <?php require VIEWS_PATH . '/components/breadcrumbs.php'; ?>
    <h1 style="font-size:clamp(1.85rem,3.2vw,2.4rem);font-weight:800;">HTML Sitemap</h1>
    <p style="color:var(--text-muted);">Complete index of tools, guides, and site pages. Search engines can also read our <a href="/sitemap.xml">XML Sitemap</a>.</p>

    <?php foreach ($categories as $cat): ?>
    <div class="prose-card">
        <h2><a href="/<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></a></h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;">
            <?php foreach ($toolsByCat[$cat['slug']] ?? [] as $sub => $items): ?>
            <div>
                <h3 style="font-size:0.98rem;margin:0 0 8px;color:var(--text);"><?= e($sub) ?></h3>
                <ul style="list-style:none;padding:0;margin:0;font-size:0.89rem;display:grid;gap:5px;">
                    <?php foreach ($items as $it): ?>
                        <li><a href="/<?= e($it['slug']) ?>"><?= e($it['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="content-layout" style="grid-template-columns:1fr 1fr;">
        <div class="prose-card">
            <h2>Blog Articles</h2>
            <ul style="display:grid;gap:6px;">
                <?php foreach ($posts as $p): ?>
                    <li><a href="/blog/<?= e($p['slug']) ?>"><?= e($p['title']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="prose-card">
            <h2>Pages</h2>
            <ul style="display:grid;gap:6px;">
                <li><a href="/">Home</a></li>
                <li><a href="/all-tools">All Tools</a></li>
                <li><a href="/blog">Blog</a></li>
                <li><a href="/faq">FAQ</a></li>
                <li><a href="/contact">Contact Us</a></li>
                <?php foreach ($pages as $pg): ?>
                    <li><a href="/<?= e($pg['slug']) ?>"><?= e($pg['title']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
