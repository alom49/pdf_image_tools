<div class="adm-grid-2">
    <div class="adm-card">
        <h2>Upload &amp; File Size Limits</h2>
        <form action="/admin/file-settings" method="post">
            <?= \App\Services\Csrf::field('admin') ?>
            <div class="form-group"><label>Single File Limit (MB)</label><input type="number" name="max_single_file_mb" class="form-control" value="<?= e(setting('max_single_file_mb', '50')) ?>" min="1" max="500"></div>
            <div class="form-group"><label>Total Multi-File Batch Limit (MB)</label><input type="number" name="max_total_files_mb" class="form-control" value="<?= e(setting('max_total_files_mb', '200')) ?>" min="1" max="2000"></div>
            <div class="form-group"><label>Maximum Files per Operation</label><input type="number" name="max_files_per_op" class="form-control" value="<?= e(setting('max_files_per_op', '20')) ?>" min="1" max="100"></div>
            <div class="form-group"><label>Temp File Auto-Cleanup TTL (Minutes)</label><input type="number" name="temp_file_ttl_minutes" class="form-control" value="<?= e(setting('temp_file_ttl_minutes', '30')) ?>" min="5" max="1440"></div>
            <button type="submit" class="btn btn-primary">Save Limits</button>
        </form>
        <hr style="border:none;border-top:1px solid var(--adm-border);margin:18px 0;">
        <form action="/admin/file-settings" method="post">
            <?= \App\Services\Csrf::field('admin') ?>
            <input type="hidden" name="action" value="cleanup">
            <button type="submit" class="btn btn-outline">Clean Up Temporary Files Now</button>
        </form>
    </div>

    <div class="adm-card">
        <h2>Server Capability Detection</h2>
        <table class="adm-table">
            <tr><th>Component</th><th>Status</th></tr>
            <tr><td>PHP Version (≥ 8.2 recommended)</td><td><span class="pill <?= $caps['php_ok'] ? 'pill-green' : 'pill-red' ?>"><?= e($caps['php_version']) ?></span></td></tr>
            <?php foreach ($caps['extensions'] as $ext => $ok): ?>
                <tr><td>Extension: <code><?= e($ext) ?></code></td><td><span class="pill <?= $ok ? 'pill-green' : 'pill-gray' ?>"><?= $ok ? 'Available' : 'Missing' ?></span></td></tr>
            <?php endforeach; ?>
            <?php foreach ($caps['binaries'] as $bin => $ok): ?>
                <tr><td>Optional Binary: <code><?= e($bin) ?></code></td><td><span class="pill <?= $ok ? 'pill-green' : 'pill-amber' ?>"><?= $ok ? 'Installed' : 'Not installed (client fallback active)' ?></span></td></tr>
            <?php endforeach; ?>
            <tr><td>upload_max_filesize / post_max_size</td><td><?= e($caps['limits']['upload_max_filesize']) ?> / <?= e($caps['limits']['post_max_size']) ?></td></tr>
        </table>
    </div>
</div>
