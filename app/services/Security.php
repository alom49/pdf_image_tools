<?php
declare(strict_types=1);

namespace App\Services;

class Security
{
    public static function startSession(array $sessionConfig): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? 80) == 443)
            || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        $name = preg_replace('/[^a-zA-Z0-9_]/', '', $sessionConfig['name'] ?? 'filepro_sess') ?: 'filepro_sess';
        session_name($name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps && (bool) ($sessionConfig['secure'] ?? true),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    public static function anonymizeIp(string $ip): string
    {
        if (str_contains($ip, '.')) {
            $parts = explode('.', $ip);
            $parts[3] = '0';
            return implode('.', $parts);
        }
        return hash('sha256', $ip);
    }

    public static function sanitizeSlug(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9\-]+/', '-', $value) ?? '';
        return trim(preg_replace('/-+/', '-', $value) ?? '', '-');
    }

    public static function sanitizeFilename(string $name): string
    {
        $name = basename($name);
        $name = preg_replace('/[^\w.\- ]+/', '_', $name) ?? 'file';
        return substr($name, 0, 120);
    }

    public static function safePath(string $baseDir, string $relative): ?string
    {
        $baseReal = realpath($baseDir);
        if ($baseReal === false) {
            return null;
        }
        $target = realpath($baseReal . '/' . ltrim($relative, '/\\'));
        if ($target === false) {
            return null;
        }
        if (!str_starts_with($target, $baseReal . DIRECTORY_SEPARATOR) && $target !== $baseReal) {
            return null;
        }
        return $target;
    }

    public static function safeRedirectUrl(string $url, string $fallback = '/'): string
    {
        if ($url === '') {
            return $fallback;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        $parsed = parse_url($url);
        if ($parsed && in_array(strtolower($parsed['scheme'] ?? ''), ['http', 'https'], true)) {
            $host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
            if ($host !== '' && strcasecmp($parsed['host'] ?? '', $host) === 0) {
                return $url;
            }
        }
        return $fallback;
    }

    public static function randomToken(int $bytes = 16): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    public static function checkRateLimit(string $bucket, int $maxRequests, int $windowSeconds): bool
    {
        $dir = STORAGE_PATH . '/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file = $dir . '/rl_' . hash('sha256', $bucket . '|' . self::clientIp()) . '.json';
        $now = time();
        $data = ['count' => 0, 'start' => $now];
        if (is_file($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded) && ($now - (int) ($decoded['start'] ?? 0)) < $windowSeconds) {
                $data = $decoded;
            }
        }
        $data['count'] = (int) ($data['count'] ?? 0) + 1;
        @file_put_contents($file, json_encode($data), LOCK_EX);
        return $data['count'] <= $maxRequests;
    }

    public static function cleanHtml(string $html): string
    {
        // Strip script/style/iframe/object/embed tags and inline event handlers for blog/page content safety
        $html = preg_replace('#<(script|style|iframe|object|embed|applet|form)[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('#<(script|style|iframe|object|embed|applet|form)[^>]*\/?>#is', '', $html) ?? '';
        $html = preg_replace('/\son\w+\s*=\s*(["\']).*?\1/is', '', $html) ?? '';
        $html = preg_replace('/\son\w+\s*=\s*[^\s>]+/is', '', $html) ?? '';
        $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:.*?\2/is', '$1="#"', $html) ?? '';
        return $html;
    }
}
