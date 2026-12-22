<?php
declare(strict_types=1);

/**
 * FilePro Tools — First-Time Installation Wizard (Hostinger & Local Compatible)
 * Auto-locks via storage/installed.lock once completed so it cannot be re-run.
 * DELETE THIS FILE from production after setup for extra security.
 */
define('SKIP_DB_BOOTSTRAP', true);
require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\ServerCapabilities;
use App\Services\SitemapGenerator;

$lockFile = STORAGE_PATH . '/installed.lock';
if (is_file($lockFile)) {
    http_response_code(403);
    exit('<!DOCTYPE html><html><head><meta charset="utf-8"><title>Already Installed</title><style>body{font-family:system-ui,sans-serif;background:#F8FAFC;color:#172033;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}.box{background:#fff;padding:2rem;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.08);text-align:center;max-width:460px}a{color:#2563EB;font-weight:600}</style></head><body><div class="box"><h1>Already Installed</h1><p>FilePro Tools is already installed and locked. For maximum security, please delete <code>public/install.php</code>.</p><p><a href="/">Go to Website</a> · <a href="/admin/login">Admin Login</a></p></div></body></html>');
}

$caps = ServerCapabilities::detect();
$errors = [];
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $driver = ($_POST['db_driver'] ?? 'mysql') === 'sqlite' ? 'sqlite' : 'mysql';
    $appUrl = rtrim(trim((string) ($_POST['app_url'] ?? '')), '/');
    $siteName = trim((string) ($_POST['site_name'] ?? 'FilePro Tools')) ?: 'FilePro Tools';
    $adminName = trim((string) ($_POST['admin_name'] ?? 'Administrator'));
    $adminEmail = strtolower(trim((string) ($_POST['admin_email'] ?? '')));
    $adminPass = (string) ($_POST['admin_password'] ?? '');

    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid admin email address.';
    }
    if (strlen($adminPass) < 10) {
        $errors[] = 'Admin password must be at least 10 characters long.';
    }

    if (!$errors) {
        try {
            if ($driver === 'sqlite') {
                $dbPath = STORAGE_PATH . '/db/filepro.sqlite';
                if (!is_dir(dirname($dbPath))) {
                    mkdir(dirname($dbPath), 0755, true);
                }
                $pdo = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                require_once BASE_PATH . '/database/init_sqlite.php';
                init_sqlite_database($pdo);
            } else {
                $host = trim((string) ($_POST['db_host'] ?? 'localhost'));
                $port = (int) ($_POST['db_port'] ?? 3306);
                $dbName = trim((string) ($_POST['db_name'] ?? ''));
                $dbUser = trim((string) ($_POST['db_user'] ?? ''));
                $dbPass = (string) ($_POST['db_pass'] ?? '');
                $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
                $pdo = new PDO($dsn, $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
                ]);
                $schemaSql = file_get_contents(BASE_PATH . '/database/mysql_schema.sql');
                $pdo->exec($schemaSql);
                require_once BASE_PATH . '/database/init_sqlite.php';
                seed_database_records($pdo, false);
            }

            // Create initial admin account (no hardcoded default password!)
            $now = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare(
                'INSERT INTO admins (name, email, password_hash, role, created_at, updated_at)
                 VALUES (:n, :e, :h, :r, :t1, :t2)'
            );
            $stmt->execute([
                'n' => $adminName,
                'e' => $adminEmail,
                'h' => password_hash($adminPass, PASSWORD_DEFAULT),
                'r' => 'superadmin',
                't1' => $now,
                't2' => $now,
            ]);

            // Update site_name setting
            if ($driver === 'sqlite') {
                $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :t) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value')->execute(['k' => 'site_name', 'v' => $siteName, 't' => $now]);
            } else {
                $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :t) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')->execute(['k' => 'site_name', 'v' => $siteName, 't' => $now]);
            }

            // Write .env
            $cronSecret = bin2hex(random_bytes(24));
            $envLines = [
                'APP_NAME="' . addslashes($siteName) . '"',
                'APP_ENV=production',
                'APP_DEBUG=false',
                'APP_URL=' . ($appUrl ?: app_url('')),
                'APP_TIMEZONE=UTC',
                'DB_DRIVER=' . $driver,
                'DB_HOST=' . ($driver === 'mysql' ? trim((string) ($_POST['db_host'] ?? 'localhost')) : 'localhost'),
                'DB_PORT=' . ($driver === 'mysql' ? (int) ($_POST['db_port'] ?? 3306) : 3306),
                'DB_NAME=' . ($driver === 'mysql' ? trim((string) ($_POST['db_name'] ?? '')) : ''),
                'DB_USER=' . ($driver === 'mysql' ? trim((string) ($_POST['db_user'] ?? '')) : ''),
                'DB_PASS="' . ($driver === 'mysql' ? addslashes((string) ($_POST['db_pass'] ?? '')) : '') . '"',
                'DB_SQLITE_PATH=storage/db/filepro.sqlite',
                'SESSION_SECURE=' . ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'true' : 'false'),
                'CRON_SECRET=' . $cronSecret,
            ];
            file_put_contents(BASE_PATH . '/.env', implode("\n", $envLines) . "\n", LOCK_EX);
            file_put_contents($lockFile, 'Installed on ' . gmdate('c') . "\n", LOCK_EX);
            @chmod(BASE_PATH . '/.env', 0600);

            $done = true;
        } catch (\Throwable $e) {
            $errors[] = 'Installation failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FilePro Tools — Setup Wizard</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body style="background:linear-gradient(135deg,#EFF6FF,#F5F3FF);padding:32px 16px;">
<div style="max-width:680px;margin:0 auto;">
    <div class="adm-card" style="padding:32px;">
        <h1 style="margin:0 0 6px;font-size:1.5rem;">FilePro Tools — First-Time Setup</h1>
        <p style="color:var(--adm-muted);margin:0 0 20px;">Verify server requirements, connect your database, and create your administrator account.</p>

        <?php if ($done): ?>
            <div class="alert alert-success">Installation completed successfully! All 122 PDF &amp; Image tools, legal pages, blog posts, and ad slots are ready.</div>
            <p><strong>Security reminder:</strong> Delete <code>public/install.php</code> from your server now.</p>
            <div style="display:flex;gap:10px;margin-top:16px;">
                <a href="/" class="btn btn-primary">Open Website →</a>
                <a href="/admin/login" class="btn btn-outline">Go to Admin Dashboard</a>
            </div>
        <?php else: ?>
            <?php foreach ($errors as $err): ?>
                <div class="alert alert-error"><?= e($err) ?></div>
            <?php endforeach; ?>

            <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:12px 16px;margin-bottom:20px;font-size:0.86rem;">
                <strong>Environment Check:</strong>
                PHP <?= e($caps['php_version']) ?> (<?= $caps['php_ok'] ? 'OK' : 'Upgrade to 8.2+' ?>) ·
                PDO MySQL: <?= $caps['extensions']['pdo_mysql'] ? 'OK' : 'Missing' ?> ·
                PDO SQLite: <?= $caps['extensions']['pdo_sqlite'] ? 'OK' : 'Missing' ?> ·
                GD: <?= $caps['extensions']['gd'] ? 'OK' : 'Missing' ?> ·
                ZIP: <?= $caps['extensions']['zip'] ? 'OK' : 'Missing' ?>
            </div>

            <form method="post">
                <div class="form-row">
                    <div class="form-group"><label>Website Name</label><input name="site_name" class="form-control" value="FilePro Tools" required></div>
                    <div class="form-group"><label>Site URL</label><input name="app_url" class="form-control" value="<?= e(app_url('')) ?>" required></div>
                </div>

                <h3>Database Configuration</h3>
                <div class="form-group">
                    <label>Database Driver</label>
                    <select name="db_driver" id="db-driver" class="form-control">
                        <option value="mysql" selected>MySQL / MariaDB (Recommended for Hostinger)</option>
                        <option value="sqlite">SQLite (Local Testing / Zero-Config)</option>
                    </select>
                </div>
                <div id="mysql-fields">
                    <div class="form-row">
                        <div class="form-group"><label>DB Host</label><input name="db_host" class="form-control" value="localhost"></div>
                        <div class="form-group"><label>DB Port</label><input name="db_port" class="form-control" value="3306"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>DB Name</label><input name="db_name" class="form-control" placeholder="u123456_filepro"></div>
                        <div class="form-group"><label>DB Username</label><input name="db_user" class="form-control" placeholder="u123456_admin"></div>
                    </div>
                    <div class="form-group"><label>DB Password</label><input type="password" name="db_pass" class="form-control"></div>
                </div>

                <h3>Create Administrator Account</h3>
                <div class="form-row">
                    <div class="form-group"><label>Admin Name</label><input name="admin_name" class="form-control" value="Administrator" required></div>
                    <div class="form-group"><label>Admin Email</label><input type="email" name="admin_email" class="form-control" required></div>
                </div>
                <div class="form-group"><label>Admin Password (min 10 characters)</label><input type="password" name="admin_password" class="form-control" required minlength="10"></div>

                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;">Install FilePro Tools</button>
            </form>
            <script>
                document.getElementById('db-driver').addEventListener('change', function() {
                    document.getElementById('mysql-fields').style.display = this.value === 'sqlite' ? 'none' : 'block';
                });
            </script>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
