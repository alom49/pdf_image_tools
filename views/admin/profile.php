<div class="adm-grid-2">
    <div class="adm-card">
        <h2>Admin Profile</h2>
        <form action="/admin/profile" method="post">
            <?= \App\Services\Csrf::field('admin') ?>
            <input type="hidden" name="action" value="profile">
            <div class="form-group"><label>Display Name</label><input name="name" class="form-control" value="<?= e($admin['name']) ?>" required></div>
            <div class="form-group"><label>Email Address</label><input type="email" name="email" class="form-control" value="<?= e($admin['email']) ?>" required></div>
            <button type="submit" class="btn btn-primary">Update Profile</button>
        </form>
    </div>
    <div class="adm-card">
        <h2>Change Password</h2>
        <form action="/admin/profile" method="post">
            <?= \App\Services\Csrf::field('admin') ?>
            <input type="hidden" name="action" value="password">
            <div class="form-group"><label>Current Password</label><input type="password" name="current_password" class="form-control" required></div>
            <div class="form-group"><label>New Password (min 10 chars)</label><input type="password" name="new_password" class="form-control" required minlength="10"></div>
            <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required minlength="10"></div>
            <button type="submit" class="btn btn-primary">Change Password</button>
        </form>
    </div>
</div>
