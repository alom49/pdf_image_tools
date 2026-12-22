<?php
declare(strict_types=1);

$appConfig = require __DIR__ . '/config/config.php';
$GLOBALS['appConfig'] = $appConfig;

// Zero-dependency PSR-4-style autoloader for App\* classes
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $parts = explode('\\', $relative);
    $className = array_pop($parts);
    $dir = implode('/', array_map('strtolower', $parts));
    $file = APP_PATH . '/' . ($dir !== '' ? $dir . '/' : '') . $className . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once APP_PATH . '/helpers/functions.php';
require_once APP_PATH . '/helpers/icons.php';
require_once APP_PATH . '/helpers/seo.php';

\App\Services\Security::sendSecurityHeaders();
\App\Services\Security::startSession($appConfig['session']);

// Connect database safely (skip hard failure when running installer)
if (!defined('SKIP_DB_BOOTSTRAP')) {
    try {
        $pdo = \App\Services\Database::connect($appConfig['db']);
        // Auto-initialize SQLite database for instant local dev when tables don't exist yet
        if (\App\Services\Database::isSqlite()) {
            $check = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='settings'")->fetch();
            if (!$check) {
                require_once BASE_PATH . '/database/init_sqlite.php';
                init_sqlite_database($pdo);
            }
        }
    } catch (\Throwable $e) {
        if (!str_contains($_SERVER['REQUEST_URI'] ?? '', 'install.php')) {
            http_response_code(503);
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Setup Required</title>'
                . '<style>body{font-family:system-ui,sans-serif;background:#F8FAFC;color:#172033;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}'
                . '.box{background:#fff;padding:2.5rem;border-radius:16px;max-width:520px;box-shadow:0 10px 30px rgba(0,0,0,.08);text-align:center}'
                . 'a{display:inline-block;margin-top:1rem;background:#2563EB;color:#fff;padding:.75rem 1.5rem;border-radius:10px;text-decoration:none;font-weight:600}</style></head>'
                . '<body><div class="box"><h1>Database Setup Required</h1><p>FilePro Tools could not connect to the database yet. Please run the installation wizard or configure your <code>.env</code> file.</p>'
                . '<a href="/install.php">Open Setup Wizard</a></div></body></html>';
            exit;
        }
    }
}
