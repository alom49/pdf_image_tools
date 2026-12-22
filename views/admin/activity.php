<div class="adm-card">
    <h2>Admin Activity Logs</h2>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Timestamp</th><th>Admin</th><th>Action</th><th>Description</th><th>IP (Anonymized)</th></tr></thead>
            <tbody>
            <?php if (!$logs): ?>
                <tr><td colspan="5" style="color:var(--adm-muted);">No activity logs yet.</td></tr>
            <?php else: foreach ($logs as $l): ?>
                <tr>
                    <td><?= e($l['created_at']) ?></td>
                    <td><?= e($l['admin_name'] ?: 'System') ?></td>
                    <td><span class="pill pill-gray"><?= e($l['action']) ?></span></td>
                    <td><?= e($l['description']) ?></td>
                    <td><?= e($l['ip_address']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
