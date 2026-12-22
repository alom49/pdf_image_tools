<?php $flashes = get_flashes(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — <?= e(setting('site_name', 'FilePro Tools')) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="<?= e(setting('favicon_url', '/assets/images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="login-page">
    <div class="login-card">
        <div style="display:flex;align-items:center;gap:10px;justify-content:center;margin-bottom:20px;">
            <img src="<?= e(setting('logo_url', '/assets/images/logo.svg')) ?>" alt="Logo" width="38" height="38">
            <strong style="font-size:1.3rem;"><?= e(setting('site_name', 'FilePro Tools')) ?></strong>
        </div>
        <h1 style="text-align:center;font-size:1.25rem;margin:0 0 6px;">Admin Sign In</h1>
        <p style="text-align:center;color:var(--adm-muted);margin:0 0 22px;font-size:0.88rem;">Manage tools, SEO, blog posts, and AdSense placements.</p>

        <?php foreach ($flashes as $fl): ?>
            <div class="alert alert-<?= e($fl['type'] === 'error' ? 'error' : 'success') ?>"><?= e($fl['message']) ?></div>
        <?php endforeach; ?>

        <form action="/admin/login" method="post">
            <?= \App\Services\Csrf::field('admin_login') ?>
            <div class="form-group">
                <label for="adm-email">Email Address</label>
                <input id="adm-email" type="email" name="email" class="form-control" required autofocus autocomplete="username">
            </div>
            <div class="form-group">
                <label for="adm-pass">Password</label>
                <input id="adm-pass" type="password" name="password" class="form-control" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:11px;margin-top:6px;">Sign In</button>
        </form>
        <p style="text-align:center;margin:18px 0 0;font-size:0.84rem;"><a href="/">← Back to Website</a></p>
    </div>
</body>
</html>
