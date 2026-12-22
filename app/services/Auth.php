<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

class Auth
{
    private const SESSION_ADMIN_ID = '_admin_id';
    private const SESSION_LAST_ACTIVITY = '_admin_last_activity';
    private const SESSION_TIMEOUT = 7200; // 2 hours

    public static function check(): bool
    {
        if (empty($_SESSION[self::SESSION_ADMIN_ID])) {
            return false;
        }
        $last = (int) ($_SESSION[self::SESSION_LAST_ACTIVITY] ?? 0);
        if ($last > 0 && (time() - $last) > self::SESSION_TIMEOUT) {
            self::logout();
            return false;
        }
        $_SESSION[self::SESSION_LAST_ACTIVITY] = time();
        return true;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id, name, email, role, last_login_at, created_at FROM admins WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $_SESSION[self::SESSION_ADMIN_ID]]);
        $admin = $stmt->fetch();
        return $admin ?: null;
    }

    public static function attempt(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return ['ok' => false, 'error' => 'Please enter a valid email address and password.'];
        }

        $maxAttempts = (int) ($GLOBALS['appConfig']['admin_max_attempts'] ?? 5);
        $lockoutMinutes = (int) ($GLOBALS['appConfig']['admin_lockout_minutes'] ?? 15);
        $ip = Security::clientIp();

        if (self::isLockedOut($email, $ip, $maxAttempts, $lockoutMinutes)) {
            return ['ok' => false, 'error' => "Too many failed login attempts. Please try again in {$lockoutMinutes} minutes."];
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE LOWER(email) = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            self::recordAttempt($email, $ip, false);
            return ['ok' => false, 'error' => 'Invalid email or password.'];
        }

        // Rehash if needed
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $u = $pdo->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id');
            $u->execute(['hash' => $newHash, 'id' => $admin['id']]);
        }

        self::recordAttempt($email, $ip, true);
        session_regenerate_id(true);
        $_SESSION[self::SESSION_ADMIN_ID] = (int) $admin['id'];
        $_SESSION[self::SESSION_LAST_ACTIVITY] = time();

        $now = date('Y-m-d H:i:s');
        $u = $pdo->prepare('UPDATE admins SET last_login_at = :now, failed_attempts = 0, locked_until = NULL WHERE id = :id');
        $u->execute(['now' => $now, 'id' => $admin['id']]);

        self::logActivity((int) $admin['id'], 'login', 'Admin signed in successfully');

        return ['ok' => true, 'admin' => $admin];
    }

    public static function logout(): void
    {
        $adminId = $_SESSION[self::SESSION_ADMIN_ID] ?? null;
        if ($adminId) {
            self::logActivity((int) $adminId, 'logout', 'Admin signed out');
        }
        unset($_SESSION[self::SESSION_ADMIN_ID], $_SESSION[self::SESSION_LAST_ACTIVITY]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function logActivity(?int $adminId, string $action, string $description = ''): void
    {
        try {
            $pdo = Database::pdo();
            $stmt = $pdo->prepare(
                'INSERT INTO admin_activity_logs (admin_id, action, description, ip_address, created_at)
                 VALUES (:admin_id, :action, :description, :ip, :created_at)'
            );
            $stmt->execute([
                'admin_id' => $adminId,
                'action' => substr($action, 0, 80),
                'description' => substr($description, 0, 500),
                'ip' => Security::anonymizeIp(Security::clientIp()),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Do not break flow if logging fails
        }
    }

    private static function attemptFile(string $email, string $ip): string
    {
        $dir = STORAGE_PATH . '/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir . '/login_' . hash('sha256', $email . '|' . $ip) . '.json';
    }

    private static function isLockedOut(string $email, string $ip, int $max, int $minutes): bool
    {
        $file = self::attemptFile($email, $ip);
        if (!is_file($file)) {
            return false;
        }
        $data = json_decode((string) file_get_contents($file), true);
        if (!is_array($data)) {
            return false;
        }
        $window = $minutes * 60;
        if ((time() - (int) ($data['last'] ?? 0)) > $window) {
            @unlink($file);
            return false;
        }
        return (int) ($data['count'] ?? 0) >= $max;
    }

    private static function recordAttempt(string $email, string $ip, bool $success): void
    {
        $file = self::attemptFile($email, $ip);
        if ($success) {
            @unlink($file);
            return;
        }
        $data = ['count' => 0, 'last' => time()];
        if (is_file($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        $data['count'] = (int) ($data['count'] ?? 0) + 1;
        $data['last'] = time();
        @file_put_contents($file, json_encode($data), LOCK_EX);
    }
}
