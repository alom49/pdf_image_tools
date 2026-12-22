<div class="adm-card">
    <h2>Add / Edit Category</h2>
    <form action="/admin/categories" method="post">
        <?= \App\Services\Csrf::field('admin') ?>
        <div class="form-row">
            <div class="form-group"><label>Name</label><input name="name" class="form-control" required placeholder="e.g. Video Tools"></div>
            <div class="form-group"><label>Slug</label><input name="slug" class="form-control" required placeholder="e.g. video-tools"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Accent Color</label><input type="color" name="color" class="form-control" value="#2563EB" style="height:40px;"></div>
            <div class="form-group"><label>Sort Order</label><input type="number" name="sort_order" class="form-control" value="3"></div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
        <button type="submit" class="btn btn-primary">Save Category</button>
    </form>
</div>
<div class="adm-card">
    <h2>Existing Categories</h2>
    <table class="adm-table">
        <thead><tr><th>Name</th><th>Slug</th><th>Tools</th><th>Color</th><th>Order</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
            <tr>
                <td><strong><?= e($c['name']) ?></strong></td>
                <td>/<?= e($c['slug']) ?></td>
                <td><?= (int) $c['tool_count'] ?></td>
                <td><span style="display:inline-block;width:16px;height:16px;border-radius:4px;background:<?= e($c['color']) ?>;vertical-align:middle;"></span> <?= e($c['color']) ?></td>
                <td><?= (int) $c['sort_order'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
