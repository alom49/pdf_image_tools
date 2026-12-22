<div class="adm-card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
        <form method="get" action="/admin/tools" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="search" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Search tools..." style="width:220px;">
            <select name="category" class="form-control" style="width:170px;">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= e($c['slug']) ?>" <?= $catSlug === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline">Filter</button>
        </form>
        <a href="/admin/tools/new" class="btn btn-primary">+ Add Tool</a>
    </div>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Name</th><th>Slug</th><th>Category</th><th>Subcategory</th><th>Views</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($tools as $t): ?>
                <tr>
                    <td><strong><?= e($t['name']) ?></strong></td>
                    <td><a href="/<?= e($t['slug']) ?>" target="_blank">/<?= e($t['slug']) ?></a></td>
                    <td><?= e($t['category_name']) ?></td>
                    <td><?= e($t['subcategory']) ?></td>
                    <td><?= number_format((int) $t['view_count']) ?></td>
                    <td><span class="pill <?= $t['is_active'] ? 'pill-green' : 'pill-red' ?>"><?= $t['is_active'] ? 'Active' : 'Disabled' ?></span></td>
                    <td style="display:flex;gap:6px;">
                        <a href="/admin/tools/edit/<?= (int) $t['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                        <form action="/admin/tools/toggle" method="post" style="margin:0;">
                            <?= \App\Services\Csrf::field('admin') ?>
                            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                            <button type="submit" class="btn btn-outline btn-sm"><?= $t['is_active'] ? 'Disable' : 'Enable' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
