<div class="adm-card">
    <h2>Google Analytics 4 Integration</h2>
    <form action="/admin/analytics" method="post" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;">
        <?= \App\Services\Csrf::field('admin') ?>
        <div class="form-group" style="margin:0;flex:1;min-width:240px;">
            <label>GA4 Measurement ID</label>
            <input name="google_analytics_id" class="form-control" value="<?= e(setting('google_analytics_id')) ?>" placeholder="G-XXXXXXXXXX">
        </div>
        <button type="submit" class="btn btn-primary">Save GA4 ID</button>
    </form>
</div>
<div class="adm-grid-2">
    <div class="adm-card">
        <h2>Privacy-Conscious Tool Usage (Aggregated)</h2>
        <table class="adm-table">
            <thead><tr><th>Tool Slug</th><th>Event</th><th>Count</th></tr></thead>
            <tbody>
            <?php if (!$topTools): ?>
                <tr><td colspan="3" style="color:var(--adm-muted);">No tool usage recorded yet.</td></tr>
            <?php else: foreach ($topTools as $row): ?>
                <tr><td>/<?= e($row['tool_slug']) ?></td><td><span class="pill pill-blue"><?= e($row['event_type']) ?></span></td><td><strong><?= (int) $row['total'] ?></strong></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="adm-card">
        <h2>Daily Activity (Last 14 Days)</h2>
        <table class="adm-table">
            <thead><tr><th>Date</th><th>Total Events</th></tr></thead>
            <tbody>
            <?php if (!$dailyTotals): ?>
                <tr><td colspan="2" style="color:var(--adm-muted);">No daily data yet.</td></tr>
            <?php else: foreach ($dailyTotals as $d): ?>
                <tr><td><?= e($d['event_date']) ?></td><td><strong><?= (int) $d['total'] ?></strong></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
