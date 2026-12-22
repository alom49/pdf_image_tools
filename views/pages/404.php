<div class="container" style="padding:72px 20px;text-align:center;">
    <div style="font-size:4.5rem;font-weight:800;color:var(--primary);line-height:1;">404</div>
    <h1 style="margin:12px 0 8px;">Page Not Found</h1>
    <p style="color:var(--text-muted);max-width:480px;margin:0 auto 24px;">The tool or page you were looking for could not be found. Try browsing our popular free utilities below.</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-bottom:44px;">
        <a href="/" class="btn btn-primary">Go to Homepage</a>
        <a href="/all-tools" class="btn btn-outline">Browse All Tools</a>
    </div>
    <?php if (!empty($popular)): ?>
    <div class="tools-grid tools-grid-3" style="text-align:left;max-width:920px;margin:0 auto;">
        <?php foreach ($popular as $toolItem): ?>
            <?php require VIEWS_PATH . '/components/tool-card.php'; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
