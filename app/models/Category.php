<?php
declare(strict_types=1);

namespace App\Models;

class Category extends BaseModel
{
    public static function allActive(): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM tools t WHERE t.category_id = c.id AND t.is_active = 1) AS tool_count
                FROM categories c WHERE c.is_active = 1 ORDER BY c.sort_order ASC, c.id ASC';
        return self::db()->query($sql)->fetchAll();
    }

    public static function all(): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM tools t WHERE t.category_id = c.id) AS tool_count
                FROM categories c ORDER BY c.sort_order ASC, c.id ASC';
        return self::db()->query($sql)->fetchAll();
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM categories WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetch() ?: null;
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }
}
