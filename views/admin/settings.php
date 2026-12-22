<div class="adm-card">
    <form action="/admin/settings" method="post" enctype="multipart/form-data">
        <?= \App\Services\Csrf::field('admin') ?>
        <h2>Branding &amp; Identity</h2>
        <div class="form-row">
            <div class="form-group"><label>Website Name</label><input name="site_name" class="form-control" value="<?= e(setting('site_name')) ?>"></div>
            <div class="form-group"><label>Tagline</label><input name="site_tagline" class="form-control" value="<?= e(setting('site_tagline')) ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Primary Color</label><input type="color" name="primary_color" class="form-control" value="<?= e(setting('primary_color', '#2563EB')) ?>" style="height:40px;"></div>
            <div class="form-group"><label>Secondary Color</label><input type="color" name="secondary_color" class="form-control" value="<?= e(setting('secondary_color', '#7C3AED')) ?>" style="height:40px;"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Logo URL</label><input name="logo_url" class="form-control" value="<?= e(setting('logo_url')) ?>"></div>
            <div class="form-group"><label>Or Upload New Logo (SVG/PNG/JPG/WebP)</label><input type="file" name="logo_file" class="form-control" accept=".svg,.png,.jpg,.jpeg,.webp"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Favicon URL</label><input name="favicon_url" class="form-control" value="<?= e(setting('favicon_url')) ?>"></div>
            <div class="form-group"><label>Contact Email</label><input type="email" name="contact_email" class="form-control" value="<?= e(setting('contact_email')) ?>"></div>
        </div>
        <div class="form-group"><label>Copyright Text</label><input name="copyright_text" class="form-control" value="<?= e(setting('copyright_text')) ?>"></div>
        <h2 style="margin-top:20px;">Social Media Links</h2>
        <div class="form-row">
            <div class="form-group"><label>X / Twitter URL</label><input name="social_twitter" class="form-control" value="<?= e(setting('social_twitter')) ?>"></div>
            <div class="form-group"><label>Facebook URL</label><input name="social_facebook" class="form-control" value="<?= e(setting('social_facebook')) ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>LinkedIn URL</label><input name="social_linkedin" class="form-control" value="<?= e(setting('social_linkedin')) ?>"></div>
            <div class="form-group"><label>YouTube URL</label><input name="social_youtube" class="form-control" value="<?= e(setting('social_youtube')) ?>"></div>
        </div>
        <h2 style="margin-top:20px;">Cookie Consent &amp; Integrations</h2>
        <div class="form-group"><label><input type="checkbox" name="cookie_consent_enabled" value="1" <?= setting('cookie_consent_enabled', '1') === '1' ? 'checked' : '' ?>> Show Cookie Consent Banner</label></div>
        <div class="form-group"><label>Cookie Banner Message</label><textarea name="cookie_consent_text" class="form-control" rows="2"><?= e(setting('cookie_consent_text')) ?></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Google Analytics ID (G-XXXXXXX)</label><input name="google_analytics_id" class="form-control" value="<?= e(setting('google_analytics_id')) ?>"></div>
            <div class="form-group"><label>Google AdSense Publisher ID</label><input name="google_adsense_id" class="form-control" value="<?= e(setting('google_adsense_id')) ?>"></div>
        </div>
        <button type="submit" class="btn btn-primary">Save All Settings</button>
    </form>
</div>
