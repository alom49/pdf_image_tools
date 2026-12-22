<div class="adm-card">
    <h2>Contact Messages</h2>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Status</th><th>From</th><th>Subject &amp; Message</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$messages): ?>
                <tr><td colspan="5" style="color:var(--adm-muted);">No contact messages received yet.</td></tr>
            <?php else: foreach ($messages as $m): ?>
                <tr>
                    <td><span class="pill <?= $m['status'] === 'unread' ? 'pill-blue' : 'pill-gray' ?>"><?= e($m['status']) ?></span></td>
                    <td><strong><?= e($m['name']) ?></strong><br><small><?= e($m['email']) ?></small></td>
                    <td><strong><?= e($m['subject']) ?></strong><br><span style="color:var(--adm-muted);"><?= nl2br(e($m['message'])) ?></span></td>
                    <td><?= e($m['created_at']) ?></td>
                    <td style="display:flex;gap:6px;">
                        <form action="/admin/messages" method="post" style="margin:0;">
                            <?= \App\Services\Csrf::field('admin') ?>
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="action" value="<?= $m['status'] === 'unread' ? 'read' : 'replied' ?>">
                            <button class="btn btn-outline btn-sm" type="submit"><?= $m['status'] === 'unread' ? 'Mark Read' : 'Replied' ?></button>
                        </form>
                        <form action="/admin/messages" method="post" onsubmit="return confirm('Delete message?');" style="margin:0;">
                            <?= \App\Services\Csrf::field('admin') ?>
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
