<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) define('BASE_PATH', dirname(__DIR__, 2));
if (!defined('APP_PATH')) define('APP_PATH', BASE_PATH . '/app');
if (!defined('PUBLIC_PATH')) define('PUBLIC_PATH', BASE_PATH . '/public');
if (!defined('VIEWS_PATH')) define('VIEWS_PATH', BASE_PATH . '/views');
if (!defined('STORAGE_PATH')) define('STORAGE_PATH', BASE_PATH . '/storage');
if (!defined('UPLOADS_TEMP_PATH')) define('UPLOADS_TEMP_PATH', BASE_PATH . '/uploads/temp');

/**
 * Lightweight zero-dependency .env parser for Hostinger shared hosting compatibility.
 */
function load_env_file(string $path): array
{
    $vars = [];
    if (!is_file($path) || !is_readable($path)) {
        return $vars;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $vars;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        if (str_starts_with($val, '"') && str_ends_with($val, '"') && strlen($val) >= 2) {
            $val = substr($val, 1, -1);
            $val = str_replace(['\\"', "\\'", '\\\\'], ['"', "'", '\\'], $val);
        } elseif (str_starts_with($val, "'") && str_ends_with($val, "'") && strlen($val) >= 2) {
            $val = substr($val, 1, -1);
        }
        $vars[$key] = $val;
        if (getenv($key) === false) {
            putenv("{$key}={$val}");
            $_ENV[$key] = $val;
        }
    }
    return $vars;
}

load_env_file(BASE_PATH . '/.env');

function env(string $key, mixed $default = null): mixed
{
    $val = $_ENV[$key] ?? getenv($key);
    if ($val === false || $val === null || $val === '') {
        return $default;
    }
    return match (strtolower((string)$val)) {
        'true', '(true)' => true,
        'false', '(false)' => false,
        'null', '(null)' => null,
        default => $val,
    };
}

$appConfig = [
    'name' => (string) env('APP_NAME', 'FilePro Tools'),
    'env' => (string) env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => rtrim((string) env('APP_URL', ''), '/'),
    'timezone' => (string) env('APP_TIMEZONE', 'UTC'),
    'db' => [
        'driver' => strtolower((string) env('DB_DRIVER', 'mysql')),
        'host' => (string) env('DB_HOST', 'localhost'),
        'port' => (int) env('DB_PORT', 3306),
        'database' => (string) env('DB_NAME', 'filepro_tools'),
        'username' => (string) env('DB_USER', 'root'),
        'password' => (string) env('DB_PASS', ''),
        'charset' => (string) env('DB_CHARSET', 'utf8mb4'),
        'sqlite_path' => BASE_PATH . '/' . ltrim((string) env('DB_SQLITE_PATH', 'storage/db/filepro.sqlite'), '/'),
    ],
    'session' => [
        'name' => (string) env('SESSION_NAME', 'filepro_sess'),
        'secure' => (bool) env('SESSION_SECURE', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')),
    ],
    'csrf_lifetime' => (int) env('CSRF_TOKEN_LIFETIME', 7200),
    'admin_max_attempts' => (int) env('ADMIN_MAX_LOGIN_ATTEMPTS', 5),
    'admin_lockout_minutes' => (int) env('ADMIN_LOCKOUT_MINUTES', 15),
    'limits' => [
        'max_single_mb' => (int) env('MAX_SINGLE_FILE_MB', 50),
        'max_total_mb' => (int) env('MAX_TOTAL_FILES_MB', 200),
        'max_files' => (int) env('MAX_FILES_PER_OP', 20),
        'temp_ttl_minutes' => (int) env('TEMP_FILE_TTL_MINUTES', 30),
    ],
    'smtp' => [
        'enabled' => (bool) env('SMTP_ENABLED', false),
        'host' => (string) env('SMTP_HOST', ''),
        'port' => (int) env('SMTP_PORT', 465),
        'encryption' => (string) env('SMTP_ENCRYPTION', 'ssl'),
        'username' => (string) env('SMTP_USER', ''),
        'password' => (string) env('SMTP_PASS', ''),
        'from_email' => (string) env('SMTP_FROM_EMAIL', 'noreply@example.com'),
        'from_name' => (string) env('SMTP_FROM_NAME', 'FilePro Tools'),
    ],
    'cron_secret' => (string) env('CRON_SECRET', ''),
];

date_default_timezone_set($appConfig['timezone']);

if ($appConfig['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    if (is_dir(STORAGE_PATH . '/logs')) {
        ini_set('error_log', STORAGE_PATH . '/logs/php_errors.log');
    }
}

return $appConfig;
