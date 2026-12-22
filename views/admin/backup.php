<div class="adm-card">
    <h2>Export Database Backup</h2>
    <p>Current database driver: <strong><?= e(strtoupper($driver)) ?></strong>. Download a complete SQL export of all tools, settings, blog posts, pages, ad placements, and messages.</p>
    <form action="/admin/backup" method="post">
        <?= \App\Services\Csrf::field('admin') ?>
        <button type="submit" class="btn btn-primary">↓ Download SQL Backup</button>
    </form>
</div>
