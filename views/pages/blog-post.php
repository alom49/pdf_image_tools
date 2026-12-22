<div class="container" style="padding-bottom:48px;">
    <?php require VIEWS_PATH . '/components/breadcrumbs.php'; ?>

    <div class="content-layout">
        <article class="prose-card">
            <header style="margin-bottom:22px;padding-bottom:18px;border-bottom:1px solid var(--border);">
                <?php if (!empty($post['category_name'])): ?>
                <a href="/blog?category=<?= e($post['category_slug']) ?>" class="badge badge-primary" style="margin-bottom:10px;"><?= e($post['category_name']) ?></a>
                <?php endif; ?>
                <h1 style="font-size:clamp(1.75rem,3.2vw,2.35rem);font-weight:800;margin:6px 0 10px;"><?= e($post['title']) ?></h1>
                <div style="font-size:0.86rem;color:var(--text-subtle);display:flex;gap:14px;flex-wrap:wrap;">
                    <span>By <?= e($post['author_name']) ?></span>
                    <span><?= e(date('F j, Y', strtotime($post['published_at'] ?: $post['created_at']))) ?></span>
                    <span><?= reading_time((string) $post['content']) ?> min read</span>
                </div>
            </header>

            <?php $adLocation = 'blog_top'; require VIEWS_PATH . '/components/ad-slot.php'; ?>

            <?php if (!empty($post['featured_image'])): ?>
            <img src="<?= e($post['featured_image']) ?>" alt="<?= e($post['title']) ?>" style="border-radius:12px;margin-bottom:20px;width:100%;max-height:420px;object-fit:cover;">
            <?php endif; ?>

            <div class="article-body" style="font-size:1.03rem;line-height:1.78;">
                <?= $post['content'] ?>
            </div>

            <?php $adLocation = 'blog_middle'; require VIEWS_PATH . '/components/ad-slot.php'; ?>

            <?php if (!empty($post['tags'])): ?>
            <div style="margin-top:24px;padding-top:16px;border-top:1px solid var(--border);display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <strong style="font-size:0.86rem;color:var(--text-subtle);">Tags:</strong>
                <?php foreach ($post['tags'] as $tag): ?>
                    <span class="badge"><?= e($tag['name']) ?></span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php $adLocation = 'blog_bottom'; require VIEWS_PATH . '/components/ad-slot.php'; ?>
        </article>

        <aside>
            <?php $adLocation = 'sidebar_desktop'; require VIEWS_PATH . '/components/ad-slot.php'; ?>
            <div class="prose-card" style="padding:20px;">
                <h3 style="margin-top:0;font-size:1rem;">Try Popular Free Tools</h3>
                <ul style="list-style:none;padding:0;margin:0;display:grid;gap:8px;font-size:0.9rem;">
                    <li><a href="/compress-pdf">Compress PDF →</a></li>
                    <li><a href="/merge-pdf">Merge PDF →</a></li>
                    <li><a href="/jpg-to-pdf">JPG to PDF →</a></li>
                    <li><a href="/bulk-image-compression">Image Compressor →</a></li>
                    <li><a href="/exif-data-remover">EXIF Data Remover →</a></li>
                </ul>
            </div>
        </aside>
    </div>

    <?php if (!empty($related)): ?>
    <section style="margin-top:12px;">
        <h2 style="font-size:1.45rem;margin-bottom:18px;">Related Articles</h2>
        <div class="blog-grid">
            <?php foreach ($related as $r): ?>
            <article class="blog-card">
                <div class="blog-card-body">
                    <span class="badge badge-primary" style="align-self:flex-start;"><?= e($r['category_name'] ?: 'Article') ?></span>
                    <h3><a href="/blog/<?= e($r['slug']) ?>"><?= e($r['title']) ?></a></h3>
                    <p><?= e($r['excerpt']) ?></p>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
