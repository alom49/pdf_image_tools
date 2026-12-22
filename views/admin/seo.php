<div class="adm-card">
    <h2>Global SEO Settings</h2>
    <form action="/admin/seo" method="post">
        <?= \App\Services\Csrf::field('admin') ?>
        <input type="hidden" name="action" value="save">
        <div class="form-group"><label>Default Meta Description</label><textarea name="default_meta_description" class="form-control" rows="2"><?= e(setting('default_meta_description')) ?></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Default OG Image URL</label><input name="default_og_image" class="form-control" value="<?= e(setting('default_og_image')) ?>"></div>
            <div class="form-group"><label>Google Search Console Verification Code</label><input name="search_console_verification" class="form-control" value="<?= e(setting('search_console_verification')) ?>"></div>
        </div>
        <div class="form-group"><label>robots.txt Directives (Sitemap URL appended automatically)</label><textarea name="robots_txt_content" class="form-control" rows="6" style="font-family:monospace;"><?= e(setting('robots_txt_content')) ?></textarea></div>
        <button type="submit" class="btn btn-primary">Save SEO Settings</button>
    </form>
</div>
<div class="adm-card">
    <h2>XML Sitemap</h2>
    <p>Dynamic sitemap is always live at <a href="/sitemap.xml" target="_blank">/sitemap.xml</a>. Static file status: <strong><?= $sitemapExists ? 'Generated (' . e($sitemapMtime) . ')' : 'Not written yet' ?></strong></p>
    <form action="/admin/seo" method="post">
        <?= \App\Services\Csrf::field('admin') ?>
        <input type="hidden" name="action" value="regen_sitemap">
        <button type="submit" class="btn btn-outline">Regenerate sitemap.xml Now</button>
    </form>
</div>
