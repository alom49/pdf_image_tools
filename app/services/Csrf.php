<?php
declare(strict_types=1);

namespace App\Services;

class Csrf
{
    private const SESSION_KEY = '_filepro_csrf_tokens';

    public static function token(string $scope = 'default'): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }
        $existing = $_SESSION[self::SESSION_KEY][$scope] ?? null;
        $lifetime = (int) ($GLOBALS['appConfig']['csrf_lifetime'] ?? 7200);
        if (is_array($existing) && !empty($existing['token']) && (time() - (int) $existing['time']) < $lifetime) {
            return $existing['token'];
        }
        $token = bin2hex(random_bytes(32));
        $_SESSION[self::SESSION_KEY][$scope] = [
            'token' => $token,
            'time' => time(),
        ];
        return $token;
    }

    public static function field(string $scope = 'default'): string
    {
        $tok = htmlspecialchars(self::token($scope), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf_token" value="' . $tok . '">';
    }

    public static function verify(?string $submitted, string $scope = 'default', bool $consume = false): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !$submitted) {
            return false;
        }
        $entry = $_SESSION[self::SESSION_KEY][$scope] ?? null;
        if (!is_array($entry) || empty($entry['token'])) {
            return false;
        }
        $lifetime = (int) ($GLOBALS['appConfig']['csrf_lifetime'] ?? 7200);
        if ((time() - (int) $entry['time']) > $lifetime) {
            unset($_SESSION[self::SESSION_KEY][$scope]);
            return false;
        }
        $valid = hash_equals($entry['token'], $submitted);
        if ($valid && $consume) {
            unset($_SESSION[self::SESSION_KEY][$scope]);
        }
        return $valid;
    }

    public static function verifyRequest(string $scope = 'default'): bool
    {
        $submitted = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        return self::verify(is_string($submitted) ? $submitted : null, $scope);
    }
}
