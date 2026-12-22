<div class="container" style="padding-bottom:48px;max-width:860px;">
    <?php require VIEWS_PATH . '/components/breadcrumbs.php'; ?>
    <div style="margin-bottom:24px;">
        <h1 style="font-size:clamp(1.85rem,3.2vw,2.4rem);font-weight:800;">Frequently Asked Questions</h1>
        <p style="color:var(--text-muted);margin:0;">Quick answers about privacy, file processing, supported formats, and limits.</p>
    </div>
    <div class="prose-card">
        <?php foreach ($faqs as $i => $faq): ?>
        <details class="faq-item" <?= $i === 0 ? 'open' : '' ?>>
            <summary><?= e($faq['q']) ?> <?= icon('chevron-down', 'icon', 16) ?></summary>
            <div class="faq-body"><?= e($faq['a']) ?></div>
        </details>
        <?php endforeach; ?>
    </div>
</div>
