<div class="adm-card">
    <h2>Header Navigation Menu (JSON)</h2>
    <p style="color:var(--adm-muted);">Edit the JSON array of <code>{"label": "...", "url": "..."}</code> objects shown in the sticky site header.</p>
    <form action="/admin/menus" method="post">
        <?= \App\Services\Csrf::field('admin') ?>
        <div class="form-group"><textarea name="menu_header" class="form-control" rows="14" style="font-family:monospace;"><?= e($menuJson) ?></textarea></div>
        <button type="submit" class="btn btn-primary">Save Menu</button>
    </form>
</div>
