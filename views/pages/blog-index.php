<div class="container" style="padding-bottom:48px;">
    <?php require VIEWS_PATH . '/components/breadcrumbs.php'; ?>

    <div style="margin-bottom:24px;">
        <h1 style="font-size:clamp(1.85rem,3.4vw,2.5rem);font-weight:800;">Blog &amp; Guides</h1>
        <p style="color:var(--text-muted);max-width:680px;margin:0;">Practical tutorials, format comparisons, compression tips, and privacy guides for working smarter with PDFs and images.</p>
    </div>

    <div class="filter-bar">
        <div class="filter-tabs">
            <a href="/blog" class="filter-tab <?= $activeCategory === '' ? 'active' : '' ?>">All Categories</a>
            <?php foreach ($categories as $cat): ?>
                <a href="/blog?category=<?= e($cat['slug']) ?>" class="filter-tab <?= $activeCategory === $cat['slug'] ? 'active' : '' ?>">
                    <?= e($cat['name']) ?> (<?= (int) $cat['post_count'] ?>)
                </a>
            <?php endforeach; ?>
        </div>
        <form action="/blog" method="get" class="filter-search">
            <?= icon('search', 'icon', 16) ?>
            <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Search articles...">
        </form>
    </div>

    <?php if (empty($posts)): ?>
        <div class="prose-card" style="text-align:center;padding:48px;">
            <h3>No articles found</h3>
            <p>Try clearing your filter or search query.</p>
            <a href="/blog" class="btn btn-primary">View All Articles</a>
        </div>
    <?php else: ?>
        <div class="blog-grid">
            <?php foreach ($posts as $post): ?>
            <article class="blog-card">
                <a href="/blog/<?= e($post['slug']) ?>" class="blog-card-thumb" <?php if (!empty($post['featured_image'])): ?>style="background-image:url('<?= e($post['featured_image']) ?>');background-size:cover;background-position:center;"<?php endif; ?>>
                    <?php if (empty($post['featured_image'])): ?><?= e($post['category_name'] ?: 'Guide') ?><?php endif; ?>
                </a>
                <div class="blog-card-body">
                    <span class="badge badge-primary" style="align-self:flex-start;"><?= e($post['category_name'] ?: 'Article') ?></span>
                    <h3><a href="/blog/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a></h3>
                    <p><?= e($post['excerpt']) ?></p>
                    <div class="blog-card-meta">
                        <span><?= e(date('M j, Y', strtotime($post['published_at'] ?: $post['created_at']))) ?></span>
                        <span><?= reading_time((string) $post['content']) ?> min read</span>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <?php if ($pagination['pages'] > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php for ($p = 1; $p <= $pagination['pages']; $p++): ?>
                <a href="/blog?page=<?= $p ?><?= $activeCategory ? '&category=' . urlencode($activeCategory) : '' ?><?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?>" class="page-link <?= $p === $pagination['page'] ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
