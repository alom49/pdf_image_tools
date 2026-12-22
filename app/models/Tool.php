<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

class Tool extends BaseModel
{
    public static function allActive(?int $categoryId = null): array
    {
        if ($categoryId !== null) {
            $stmt = self::db()->prepare(
                'SELECT t.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color
                 FROM tools t JOIN categories c ON c.id = t.category_id
                 WHERE t.is_active = 1 AND t.category_id = :cid
                 ORDER BY t.sort_order ASC, t.name ASC'
            );
            $stmt->execute(['cid' => $categoryId]);
            return $stmt->fetchAll();
        }
        return self::db()->query(
            'SELECT t.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color
             FROM tools t JOIN categories c ON c.id = t.category_id
             WHERE t.is_active = 1
             ORDER BY c.sort_order ASC, t.sort_order ASC, t.name ASC'
        )->fetchAll();
    }

    public static function popular(int $limit = 12): array
    {
        $stmt = self::db()->prepare(
            'SELECT t.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color
             FROM tools t JOIN categories c ON c.id = t.category_id
             WHERE t.is_active = 1 AND t.is_popular = 1
             ORDER BY t.view_count DESC, t.sort_order ASC LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT t.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color
             FROM tools t JOIN categories c ON c.id = t.category_id
             WHERE t.slug = :slug LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetch() ?: null;
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM tools WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function search(string $query, int $limit = 30): array
    {
        $q = '%' . trim($query) . '%';
        $stmt = self::db()->prepare(
            'SELECT t.slug, t.name, t.subcategory, t.icon, t.short_description, c.name AS category_name, c.slug AS category_slug, c.color AS category_color
             FROM tools t JOIN categories c ON c.id = t.category_id
             WHERE t.is_active = 1 AND (t.name LIKE :q1 OR t.short_description LIKE :q2 OR t.subcategory LIKE :q3 OR t.slug LIKE :q4)
             ORDER BY t.is_popular DESC, t.sort_order ASC LIMIT :lim'
        );
        $stmt->bindValue(':q1', $q);
        $stmt->bindValue(':q2', $q);
        $stmt->bindValue(':q3', $q);
        $stmt->bindValue(':q4', $q);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function relatedFor(array $tool, int $limit = 6): array
    {
        $slugs = json_decode((string) ($tool['related_slugs'] ?? '[]'), true);
        $results = [];
        if (is_array($slugs) && count($slugs) > 0) {
            $clean = array_values(array_filter(array_map('strval', $slugs), fn($s) => $s !== $tool['slug']));
            if ($clean) {
                $placeholders = implode(',', array_fill(0, count($clean), '?'));
                $stmt = self::db()->prepare(
                    "SELECT t.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color
                     FROM tools t JOIN categories c ON c.id = t.category_id
                     WHERE t.is_active = 1 AND t.slug IN ({$placeholders}) LIMIT {$limit}"
                );
                $stmt->execute($clean);
                $results = $stmt->fetchAll();
            }
        }
        if (count($results) < $limit) {
            $need = $limit - count($results);
            $exclude = array_merge([$tool['slug']], array_column($results, 'slug'));
            $ph = implode(',', array_fill(0, count($exclude), '?'));
            $stmt = self::db()->prepare(
                "SELECT t.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color
                 FROM tools t JOIN categories c ON c.id = t.category_id
                 WHERE t.is_active = 1 AND t.category_id = ? AND t.slug NOT IN ({$ph})
                 ORDER BY t.is_popular DESC, t.sort_order ASC LIMIT {$need}"
            );
            $stmt->execute(array_merge([(int) $tool['category_id']], $exclude));
            $results = array_merge($results, $stmt->fetchAll());
        }
        return $results;
    }

    public static function recordEvent(string $slug, string $type = 'view'): void
    {
        try {
            $pdo = self::db();
            $today = date('Y-m-d');
            if ($type === 'view') {
                $u = $pdo->prepare('UPDATE tools SET view_count = view_count + 1 WHERE slug = :slug');
                $u->execute(['slug' => $slug]);
            }
            if (Database::isSqlite()) {
                $stmt = $pdo->prepare(
                    'INSERT INTO tool_usage_logs (tool_slug, event_date, event_type, count)
                     VALUES (:slug, :d, :t, 1)
                     ON CONFLICT(tool_slug, event_date, event_type) DO UPDATE SET count = count + 1'
                );
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO tool_usage_logs (tool_slug, event_date, event_type, count)
                     VALUES (:slug, :d, :t, 1)
                     ON DUPLICATE KEY UPDATE count = count + 1'
                );
            }
            $stmt->execute(['slug' => $slug, 'd' => $today, 't' => $type]);
        } catch (\Throwable $e) {
            // Non-critical analytics write
        }
    }

    public static function groupBySubcategory(array $tools): array
    {
        $grouped = [];
        foreach ($tools as $tool) {
            $key = (string) ($tool['subcategory'] ?: 'General');
            $grouped[$key][] = $tool;
        }
        return $grouped;
    }

    public static function adminList(string $search = '', string $catSlug = ''): array
    {
        $where = ['1=1'];
        $params = [];
        if ($search !== '') {
            $where[] = '(t.name LIKE :q OR t.slug LIKE :q2 OR t.subcategory LIKE :q3)';
            $params['q'] = $params['q2'] = $params['q3'] = '%' . $search . '%';
        }
        if ($catSlug !== '') {
            $where[] = 'c.slug = :cat';
            $params['cat'] = $catSlug;
        }
        $sql = 'SELECT t.*, c.name AS category_name, c.slug AS category_slug
                FROM tools t JOIN categories c ON c.id = t.category_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY c.sort_order ASC, t.sort_order ASC, t.id ASC';
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
