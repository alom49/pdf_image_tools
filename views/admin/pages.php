<?php foreach ($pages as $pg): ?>
<div class="adm-card">
    <form action="/admin/pages" method="post">
        <?= \App\Services\Csrf::field('admin') ?>
        <input type="hidden" name="id" value="<?= (int) $pg['id'] ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h2 style="margin:0;"><?= e($pg['title']) ?> <small style="color:var(--adm-muted);font-weight:400;">(/<?= e($pg['slug']) ?>)</small></h2>
            <a href="/<?= e($pg['slug']) ?>" target="_blank" class="btn btn-outline btn-sm">Preview ↗</a>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Page Title</label><input name="title" class="form-control" value="<?= e($pg['title']) ?>"></div>
            <div class="form-group"><label>Status</label>
                <select name="status" class="form-control">
                    <option value="published" <?= $pg['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= $pg['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Meta Description</label><input name="meta_description" class="form-control" value="<?= e($pg['meta_description']) ?>"></div>
        <div class="form-group"><label>Content (HTML)</label><textarea name="content" class="form-control" rows="8"><?= e($pg['content']) ?></textarea></div>
        <button type="submit" class="btn btn-primary btn-sm">Save <?= e($pg['title']) ?></button>
    </form>
</div>
<?php endforeach; ?>
