<div class="adm-card">
    <h2>Add URL Redirect</h2>
    <form action="/admin/redirects" method="post" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;">
        <?= \App\Services\Csrf::field('admin') ?>
        <input type="hidden" name="action" value="add">
        <div class="form-group" style="margin:0;flex:1;min-width:180px;"><label>Source Path</label><input name="source_path" class="form-control" placeholder="/old-slug" required></div>
        <div class="form-group" style="margin:0;flex:1;min-width:180px;"><label>Target URL</label><input name="target_url" class="form-control" placeholder="/new-slug" required></div>
        <div class="form-group" style="margin:0;width:110px;"><label>HTTP Code</label><select name="status_code" class="form-control"><option value="301">301</option><option value="302">302</option></select></div>
        <button type="submit" class="btn btn-primary">Add Redirect</button>
    </form>
</div>
<div class="adm-card">
    <h2>Active Redirects</h2>
    <table class="adm-table">
        <thead><tr><th>Source</th><th>Target</th><th>Code</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($redirects as $r): ?>
            <tr>
                <td><?= e($r['source_path']) ?></td>
                <td><?= e($r['target_url']) ?></td>
                <td><span class="pill pill-gray"><?= (int) $r['status_code'] ?></span></td>
                <td>
                    <form action="/admin/redirects" method="post" style="margin:0;">
                        <?= \App\Services\Csrf::field('admin') ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
