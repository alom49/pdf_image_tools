<div class="adm-card">
    <form action="/admin/blog/save" method="post">
        <?= \App\Services\Csrf::field('admin') ?>
        <input type="hidden" name="id" value="<?= (int) ($post['id'] ?? 0) ?>">
        <div class="form-row">
            <div class="form-group"><label>Article Title</label><input name="title" class="form-control" value="<?= e($post['title'] ?? '') ?>" required></div>
            <div class="form-group"><label>URL Slug</label><input name="slug" class="form-control" value="<?= e($post['slug'] ?? '') ?>" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Category</label>
                <select name="category_id" class="form-control">
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= ((int) ($post['category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Status</label>
                <select name="status" class="form-control">
                    <option value="published" <?= ($post['status'] ?? 'draft') === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= ($post['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Author Name</label><input name="author_name" class="form-control" value="<?= e($post['author_name'] ?? 'FilePro Editorial Team') ?>"></div>
            <div class="form-group"><label>Featured Image URL (optional)</label><input name="featured_image" class="form-control" value="<?= e($post['featured_image'] ?? '') ?>" placeholder="/assets/images/..."></div>
        </div>
        <div class="form-group"><label>Excerpt</label><textarea name="excerpt" class="form-control" rows="2"><?= e($post['excerpt'] ?? '') ?></textarea></div>
        <div class="form-group"><label>Article Content (HTML)</label><textarea name="content" class="form-control" rows="12" required><?= e($post['content'] ?? '') ?></textarea></div>
        <h2>SEO Metadata</h2>
        <div class="form-row">
            <div class="form-group"><label>SEO Title</label><input name="seo_title" class="form-control" value="<?= e($post['seo_title'] ?? '') ?>"></div>
            <div class="form-group"><label>Focus Keyword</label><input name="focus_keyword" class="form-control" value="<?= e($post['focus_keyword'] ?? '') ?>"></div>
        </div>
        <div class="form-group"><label>Meta Description</label><textarea name="meta_description" class="form-control" rows="2"><?= e($post['meta_description'] ?? '') ?></textarea></div>
        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Save Article</button>
            <a href="/admin/blog" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>
