<div class="adm-card">
    <h2>Global Google AdSense Settings &amp; ads.txt</h2>
    <p style="color:var(--adm-muted);margin-top:0;">All ad slots remain disabled until you paste your real AdSense Publisher ID and activate them. AdSense approval depends on Google's review policies.</p>
    <form action="/admin/ads" method="post">
        <?= \App\Services\Csrf::field('admin') ?>
        <input type="hidden" name="action" value="save_global">
        <div class="form-row">
            <div class="form-group"><label>Global AdSense Publisher ID</label><input name="google_adsense_id" class="form-control" value="<?= e(setting('google_adsense_id')) ?>" placeholder="ca-pub-XXXXXXXXXXXXXXXX"></div>
            <div class="form-group" style="justify-content:center;gap:10px;">
                <label><input type="checkbox" name="ads_enabled" value="1" <?= setting('ads_enabled') === '1' ? 'checked' : '' ?>> Enable Advertisements Globally</label>
                <label><input type="checkbox" name="adsense_auto_ads" value="1" <?= setting('adsense_auto_ads') === '1' ? 'checked' : '' ?>> Load AdSense Auto Ads Script</label>
            </div>
        </div>
        <div class="form-group">
            <label>ads.txt Content (served at /ads.txt)</label>
            <textarea name="ads_txt_content" class="form-control" rows="4" style="font-family:monospace;"><?= e(setting('ads_txt_content')) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Save Global Ad Settings</button>
    </form>
</div>

<div class="adm-card">
    <h2>Individual Ad Placement Slots (13 Locations)</h2>
    <?php foreach ($ads as $ad): ?>
    <form action="/admin/ads" method="post" style="border:1px solid var(--adm-border);border-radius:10px;padding:14px;margin-bottom:12px;background:#F8FAFC;">
        <?= \App\Services\Csrf::field('admin') ?>
        <input type="hidden" name="action" value="save_slot">
        <input type="hidden" name="id" value="<?= (int) $ad['id'] ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
            <strong><?= e($ad['name']) ?> <small style="color:var(--adm-muted);font-weight:400;">(<?= e($ad['location']) ?>)</small></strong>
            <label><input type="checkbox" name="is_active" value="1" <?= $ad['is_active'] ? 'checked' : '' ?>> Active</label>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Display Name</label><input name="name" class="form-control" value="<?= e($ad['name']) ?>"></div>
            <div class="form-group"><label>Ad Type</label>
                <select name="ad_type" class="form-control">
                    <option value="adsense" <?= $ad['ad_type'] === 'adsense' ? 'selected' : '' ?>>Google AdSense Unit</option>
                    <option value="custom_html" <?= $ad['ad_type'] === 'custom_html' ? 'selected' : '' ?>>Custom HTML (Admin Only)</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Client ID Override (optional)</label><input name="client_id" class="form-control" value="<?= e($ad['client_id']) ?>" placeholder="Uses global ID if blank"></div>
            <div class="form-group"><label>Ad Slot ID</label><input name="slot_id" class="form-control" value="<?= e($ad['slot_id']) ?>" placeholder="1234567890"></div>
        </div>
        <div class="form-group"><label>Custom HTML Code (used only if Ad Type = Custom HTML)</label><textarea name="custom_html" class="form-control" rows="2" style="font-family:monospace;"><?= e($ad['custom_html']) ?></textarea></div>
        <button type="submit" class="btn btn-outline btn-sm">Update Placement</button>
    </form>
    <?php endforeach; ?>
</div>
