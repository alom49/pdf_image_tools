<div class="adm-card">
    <form action="/admin/tools/save" method="post">
        <?= \App\Services\Csrf::field('admin') ?>
        <input type="hidden" name="id" value="<?= (int) ($tool['id'] ?? 0) ?>">

        <div class="form-row">
            <div class="form-group"><label>Tool Name</label><input name="name" class="form-control" value="<?= e($tool['name'] ?? '') ?>" required></div>
            <div class="form-group"><label>URL Slug</label><input name="slug" class="form-control" value="<?= e($tool['slug'] ?? '') ?>" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Category</label>
                <select name="category_id" class="form-control">
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= ((int) ($tool['category_id'] ?? 1) === (int) $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Subcategory</label><input name="subcategory" class="form-control" value="<?= e($tool['subcategory'] ?? 'General') ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Handler Key</label><input name="handler_key" class="form-control" value="<?= e($tool['handler_key'] ?? 'merge-pdf') ?>" required></div>
            <div class="form-group"><label>Icon Name</label><input name="icon" class="form-control" value="<?= e($tool['icon'] ?? 'file-text') ?>"></div>
        </div>
        <div class="form-group"><label>Short Description</label><textarea name="short_description" class="form-control" rows="2"><?= e($tool['short_description'] ?? '') ?></textarea></div>
        <div class="form-group"><label>SEO Body Content (HTML)</label><textarea name="long_description" class="form-control" rows="6"><?= e($tool['long_description'] ?? '') ?></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Supported Formats</label><input name="supported_formats" class="form-control" value="<?= e($tool['supported_formats'] ?? '') ?>"></div>
            <div class="form-group"><label>Accept Attribute</label><input name="accept_attr" class="form-control" value="<?= e($tool['accept_attr'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Max Files</label><input type="number" name="max_files" class="form-control" value="<?= (int) ($tool['max_files'] ?? 20) ?>"></div>
            <div class="form-group"><label>Max File Size (MB)</label><input type="number" name="max_file_size_mb" class="form-control" value="<?= (int) ($tool['max_file_size_mb'] ?? 50) ?>"></div>
        </div>
        <div style="display:flex;gap:18px;flex-wrap:wrap;margin-bottom:14px;">
            <label><input type="checkbox" name="is_active" value="1" <?= !isset($tool) || !empty($tool['is_active']) ? 'checked' : '' ?>> Active</label>
            <label><input type="checkbox" name="is_popular" value="1" <?= !empty($tool['is_popular']) ? 'checked' : '' ?>> Popular</label>
            <label><input type="checkbox" name="multiple_files" value="1" <?= !empty($tool['multiple_files']) ? 'checked' : '' ?>> Multiple Files</label>
        </div>
        <h2 style="margin-top:20px;">SEO Settings</h2>
        <div class="form-row">
            <div class="form-group"><label>SEO Title</label><input name="seo_title" class="form-control" value="<?= e($tool['seo_title'] ?? '') ?>"></div>
            <div class="form-group"><label>Focus Keyword</label><input name="focus_keyword" class="form-control" value="<?= e($tool['focus_keyword'] ?? '') ?>"></div>
        </div>
        <div class="form-group"><label>Meta Description</label><textarea name="meta_description" class="form-control" rows="2"><?= e($tool['meta_description'] ?? '') ?></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Canonical URL (optional)</label><input name="canonical_url" class="form-control" value="<?= e($tool['canonical_url'] ?? '') ?>"></div>
            <div class="form-group"><label>Robots Meta</label><input name="robots_meta" class="form-control" value="<?= e($tool['robots_meta'] ?? 'index, follow') ?>"></div>
        </div>
        <div class="form-group"><label>Related Tool Slugs (JSON array)</label><input name="related_slugs" class="form-control" value="<?= e($tool['related_slugs'] ?? '[]') ?>"></div>
        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">Save Tool</button>
            <a href="/admin/tools" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>
