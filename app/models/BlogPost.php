<?php
declare(strict_types=1);

namespace App\Models;

class BlogPost extends BaseModel
{
    public static function categories(): array
    {
        $sql = "SELECT bc.*, (SELECT COUNT(*) FROM blog_posts p WHERE p.category_id = bc.id AND p.status = 'published') AS post_count
                FROM blog_categories bc ORDER BY bc.name ASC";
        return self::db()->query($sql)->fetchAll();
    }

    public static function publishedList(int $page = 1, int $perPage = 9, ?string $categorySlug = null, string $search = ''): array
    {
        $where = ["p.status = 'published'"];
        $params = [];
        if ($categorySlug !== null && $categorySlug !== '') {
            $where[] = 'bc.slug = :cat';
            $params['cat'] = $categorySlug;
        }
        if ($search !== '') {
            $where[] = '(p.title LIKE :q1 OR p.excerpt LIKE :q2 OR p.content LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $search . '%';
        }
        $whereSql = implode(' AND ', $where);
        $offset = max(0, ($page - 1) * $perPage);

        $countStmt = self::db()->prepare("SELECT COUNT(*) FROM blog_posts p LEFT JOIN blog_categories bc ON bc.id = p.category_id WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT p.*, bc.name AS category_name, bc.slug AS category_slug
                FROM blog_posts p LEFT JOIN blog_categories bc ON bc.id = p.category_id
                WHERE {$whereSql}
                ORDER BY COALESCE(p.published_at, p.created_at) DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public static function findBySlug(string $slug, bool $publishedOnly = true): ?array
    {
        $extra = $publishedOnly ? "AND p.status = 'published'" : '';
        $stmt = self::db()->prepare(
            "SELECT p.*, bc.name AS category_name, bc.slug AS category_slug
             FROM blog_posts p LEFT JOIN blog_categories bc ON bc.id = p.category_id
             WHERE p.slug = :slug {$extra} LIMIT 1"
        );
        $stmt->execute(['slug' => $slug]);
        $post = $stmt->fetch();
        if (!$post) {
            return null;
        }
        $tStmt = self::db()->prepare(
            'SELECT bt.name, bt.slug FROM blog_tags bt
             JOIN post_tag_relations ptr ON ptr.tag_id = bt.id
             WHERE ptr.post_id = :pid'
        );
        $tStmt->execute(['pid' => $post['id']]);
        $post['tags'] = $tStmt->fetchAll();
        return $post;
    }

    public static function related(int $postId, ?int $categoryId, int $limit = 3): array
    {
        $stmt = self::db()->prepare(
            "SELECT p.*, bc.name AS category_name, bc.slug AS category_slug
             FROM blog_posts p LEFT JOIN blog_categories bc ON bc.id = p.category_id
             WHERE p.status = 'published' AND p.id != :id
             ORDER BY (CASE WHEN p.category_id = :cid THEN 0 ELSE 1 END), COALESCE(p.published_at, p.created_at) DESC
             LIMIT {$limit}"
        );
        $stmt->execute(['id' => $postId, 'cid' => (int) $categoryId]);
        return $stmt->fetchAll();
    }

    public static function latest(int $limit = 3): array
    {
        $stmt = self::db()->prepare(
            "SELECT p.*, bc.name AS category_name, bc.slug AS category_slug
             FROM blog_posts p LEFT JOIN blog_categories bc ON bc.id = p.category_id
             WHERE p.status = 'published'
             ORDER BY COALESCE(p.published_at, p.created_at) DESC
             LIMIT {$limit}"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
