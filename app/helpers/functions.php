<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = ''): string
{
    $base = rtrim((string) ($GLOBALS['appConfig']['url'] ?? ''), '/');
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = $scheme . '://' . $host;
    }
    if ($path === '' || $path === '/') {
        return $base . '/';
    }
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $clean = ltrim($path, '/');
    $full = PUBLIC_PATH . '/assets/' . $clean;
    $ver = is_file($full) ? (string) filemtime($full) : '1';
    return '/assets/' . $clean . '?v=' . $ver;
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $pdo = \App\Services\Database::pdo();
            $rows = $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
            foreach ($rows as $row) {
                $cache[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
        } catch (\Throwable $e) {
            return $default;
        }
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

function setting_set(string $key, string $value): void
{
    $pdo = \App\Services\Database::pdo();
    if (\App\Services\Database::isSqlite()) {
        $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :t) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = excluded.updated_at');
    } else {
        $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :t) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)');
    }
    $stmt->execute(['k' => $key, 'v' => $value, 't' => date('Y-m-d H:i:s')]);
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($items) ? $items : [];
}

function redirect(string $url, int $code = 302): never
{
    $safe = \App\Services\Security::safeRedirectUrl($url, '/');
    http_response_code($code);
    header('Location: ' . $safe);
    exit;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    $units = ['KB', 'MB', 'GB'];
    $val = $bytes / 1024;
    foreach ($units as $i => $unit) {
        if ($val < 1024 || $i === count($units) - 1) {
            return round($val, 2) . ' ' . $unit;
        }
        $val /= 1024;
    }
    return $bytes . ' B';
}

function active_menu_items(string $location = 'header'): array
{
    $raw = setting('menu_' . $location, '');
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    if ($location === 'header') {
        return [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'PDF Tools', 'url' => '/pdf-tools'],
            ['label' => 'Image Tools', 'url' => '/image-tools'],
            ['label' => 'All Tools', 'url' => '/all-tools'],
            ['label' => 'Blog', 'url' => '/blog'],
            ['label' => 'About', 'url' => '/about-us'],
            ['label' => 'Contact', 'url' => '/contact'],
        ];
    }
    return [];
}

function reading_time(string $html): int
{
    $words = str_word_count(strip_tags($html));
    return max(1, (int) ceil($words / 220));
}

function render_view(string $view, array $data = [], ?string $layout = 'main'): void
{
    extract($data, EXTR_SKIP);
    $viewFile = VIEWS_PATH . '/' . ltrim($view, '/') . '.php';
    if (!is_file($viewFile)) {
        http_response_code(500);
        echo 'View not found: ' . e($view);
        return;
    }
    ob_start();
    require $viewFile;
    $content = ob_get_clean();

    if ($layout !== null) {
        $layoutFile = VIEWS_PATH . '/layouts/' . $layout . '.php';
        if (is_file($layoutFile)) {
            require $layoutFile;
            return;
        }
    }
    echo $content;
}

function is_current_path(string $path): bool
{
    $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $current = rtrim($current, '/') ?: '/';
    $check = rtrim($path, '/') ?: '/';
    if ($check === '/') {
        return $current === '/';
    }
    return $current === $check || str_starts_with($current, $check . '/');
}
