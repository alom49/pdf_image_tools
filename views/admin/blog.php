<div class="adm-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
        <h2 style="margin:0;">All Blog Articles</h2>
        <a href="/admin/blog/new" class="btn btn-primary">+ Write Article</a>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Views</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($posts as $p): ?>
                <tr>
                    <td><strong><?= e($p['title']) ?></strong><br><small><a href="/blog/<?= e($p['slug']) ?>" target="_blank">/blog/<?= e($p['slug']) ?></a></small></td>
                    <td><?= e($p['category_name'] ?: '—') ?></td>
                    <td><span class="pill <?= $p['status'] === 'published' ? 'pill-green' : 'pill-amber' ?>"><?= e($p['status']) ?></span></td>
                    <td><?= (int) $p['view_count'] ?></td>
                    <td><?= e(substr((string) ($p['published_at'] ?: $p['created_at']), 0, 10)) ?></td>
                    <td style="display:flex;gap:6px;">
                        <a href="/admin/blog/edit/<?= (int) $p['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                        <form action="/admin/blog/delete" method="post" onsubmit="return confirm('Delete this article?');" style="margin:0;">
                            <?= \App\Services\Csrf::field('admin') ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
