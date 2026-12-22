<?php
declare(strict_types=1);

namespace App\Models;

class Redirect extends BaseModel
{
    public static function match(string $path): ?array
    {
        $norm = '/' . ltrim(rtrim($path, '/'), '/');
        if ($norm === '/') {
            return null;
        }
        $stmt = self::db()->prepare('SELECT * FROM redirects WHERE source_path = :src AND is_active = 1 LIMIT 1');
        $stmt->execute(['src' => $norm]);
        return $stmt->fetch() ?: null;
    }

    public static function all(): array
    {
        return self::db()->query('SELECT * FROM redirects ORDER BY id DESC')->fetchAll();
    }
}
