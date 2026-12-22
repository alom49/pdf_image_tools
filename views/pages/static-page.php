<div class="container" style="padding-bottom:48px;max-width:900px;">
    <?php require VIEWS_PATH . '/components/breadcrumbs.php'; ?>
    <article class="prose-card" style="padding:36px;">
        <h1 style="font-size:clamp(1.85rem,3.2vw,2.4rem);font-weight:800;margin-bottom:18px;"><?= e($page['title']) ?></h1>
        <div style="font-size:1rem;line-height:1.78;">
            <?= $page['content'] ?>
        </div>
    </article>
</div>
