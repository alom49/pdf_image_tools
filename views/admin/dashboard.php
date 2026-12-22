<div class="adm-stats">
    <div class="adm-stat-card"><small>Total Tools</small><strong><?= (int) $stats['activeTools'] ?> / <?= (int) $stats['totalTools'] ?></strong></div>
    <div class="adm-stat-card"><small>Tool Views (Recorded)</small><strong><?= number_format((int) $stats['totalToolViews']) ?></strong></div>
    <div class="adm-stat-card"><small>Published Blog Posts</small><strong><?= (int) $stats['totalPosts'] ?></strong></div>
    <div class="adm-stat-card"><small>Unread Messages</small><strong><?= (int) $stats['unreadMessages'] ?></strong></div>
    <div class="adm-stat-card"><small>Active Ad Slots</small><strong><?= (int) $stats['activeAds'] ?></strong></div>
    <div class="adm-stat-card"><small>Registered Users</small><strong><?= (int) $stats['totalUsers'] ?></strong></div>
</div>

<div class="adm-grid-2">
    <div class="adm-card">
        <h2>Most Visited Tools</h2>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Tool</th><th>Category</th><th>Views</th></tr></thead>
                <tbody>
                <?php foreach ($mostVisited as $t): ?>
                    <tr>
                        <td><a href="/<?= e($t['slug']) ?>" target="_blank"><?= e($t['name']) ?></a></td>
                        <td><span class="pill pill-blue"><?= e($t['subcategory']) ?></span></td>
                        <td><strong><?= number_format((int) $t['view_count']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="adm-card">
        <h2>System &amp; AdSense Health</h2>
        <table class="adm-table">
            <tr><td>PHP Version</td><td><span class="pill <?= $caps['php_ok'] ? 'pill-green' : 'pill-red' ?>"><?= e($caps['php_version']) ?></span></td></tr>
            <tr><td>Google AdSense Status</td><td><span class="pill <?= setting('ads_enabled') === '1' && setting('google_adsense_id') !== '' ? 'pill-green' : 'pill-amber' ?>"><?= setting('ads_enabled') === '1' ? (setting('google_adsense_id') ? 'Configured & Active' : 'Enabled (No Publisher ID)') : 'Disabled' ?></span></td></tr>
            <tr><td>Google Analytics ID</td><td><?= e(setting('google_analytics_id') ?: 'Not configured') ?></td></tr>
            <tr><td>Maintenance Mode</td><td><span class="pill <?= setting('maintenance_mode') === '1' ? 'pill-amber' : 'pill-green' ?>"><?= setting('maintenance_mode') === '1' ? 'Active' : 'Off' ?></span></td></tr>
            <tr><td>PHP GD / Zip / Exif</td><td>
                <span class="pill <?= $caps['extensions']['gd'] ? 'pill-green' : 'pill-red' ?>">GD</span>
                <span class="pill <?= $caps['extensions']['zip'] ? 'pill-green' : 'pill-red' ?>">ZIP</span>
                <span class="pill <?= $caps['extensions']['exif'] ? 'pill-green' : 'pill-amber' ?>">EXIF</span>
            </td></tr>
            <tr><td>Optional Binaries</td><td>
                <span class="pill <?= $caps['binaries']['ghostscript'] ? 'pill-green' : 'pill-gray' ?>">GS</span>
                <span class="pill <?= $caps['binaries']['libreoffice'] ? 'pill-green' : 'pill-gray' ?>">LibreOffice</span>
                <span class="pill <?= $caps['binaries']['tesseract'] ? 'pill-green' : 'pill-gray' ?>">Tesseract</span>
                <span class="pill <?= $caps['binaries']['qpdf'] ? 'pill-green' : 'pill-gray' ?>">qpdf</span>
            </td></tr>
        </table>
    </div>
</div>

<div class="adm-card">
    <h2>Recent Admin Activity</h2>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Details</th></tr></thead>
            <tbody>
            <?php if (!$recentActivity): ?>
                <tr><td colspan="4" style="color:var(--adm-muted);">No activity recorded yet.</td></tr>
            <?php else: foreach ($recentActivity as $a): ?>
                <tr>
                    <td><?= e($a['created_at']) ?></td>
                    <td><?= e($a['admin_name'] ?: 'System') ?></td>
                    <td><span class="pill pill-gray"><?= e($a['action']) ?></span></td>
                    <td><?= e($a['description']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
