<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($seo['title'] ?? 'Maintenance') ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;">
    <div class="prose-card" style="max-width:520px;text-align:center;padding:42px;">
        <img src="<?= e(setting('logo_url', '/assets/images/logo.svg')) ?>" alt="Logo" width="52" height="52" style="margin:0 auto 16px;">
        <h1>We’ll Be Right Back</h1>
        <p><?= e($message) ?></p>
        <p style="font-size:0.86rem;color:var(--text-subtle);margin-bottom:0;"><?= e(setting('site_name', 'FilePro Tools')) ?></p>
    </div>
</body>
</html>
