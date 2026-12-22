<div class="adm-card">
    <h2>Maintenance Mode</h2>
    <p style="color:var(--adm-muted);">When enabled, public visitors receive a 503 Maintenance page while signed-in administrators can still preview the site normally.</p>
    <form action="/admin/maintenance" method="post">
        <?= \App\Services\Csrf::field('admin') ?>
        <div class="form-group"><label><input type="checkbox" name="maintenance_mode" value="1" <?= setting('maintenance_mode') === '1' ? 'checked' : '' ?>> Enable Maintenance Mode</label></div>
        <div class="form-group"><label>Public Notice Message</label><textarea name="maintenance_message" class="form-control" rows="3"><?= e(setting('maintenance_message')) ?></textarea></div>
        <button type="submit" class="btn btn-primary">Save Maintenance Settings</button>
    </form>
</div>
