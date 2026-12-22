<?php
declare(strict_types=1);

namespace App\Models;

class Page extends BaseModel
{
    public static function findBySlug(string $slug): ?array
    {
        $stmt = self::db()->prepare("SELECT * FROM pages WHERE slug = :slug AND status = 'published' LIMIT 1");
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetch() ?: null;
    }

    public static function all(): array
    {
        return self::db()->query('SELECT * FROM pages ORDER BY id ASC')->fetchAll();
    }
}
