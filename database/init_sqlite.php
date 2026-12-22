<?php
declare(strict_types=1);

require_once BASE_PATH . '/database/seed_data.php';

/**
 * Create and seed SQLite schema (for instant local dev & testing).
 * Production Hostinger deployments use MySQL via database/database.sql.
 */
function init_sqlite_database(PDO $pdo, bool $seedDefaultAdmin = false): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'admin',
            failed_attempts INTEGER NOT NULL DEFAULT 0,
            locked_until TEXT NULL,
            last_login_at TEXT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            description TEXT NULL,
            icon TEXT NOT NULL DEFAULT 'folder',
            color TEXT NOT NULL DEFAULT '#2563EB',
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS tools (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            subcategory TEXT NOT NULL DEFAULT 'General',
            icon TEXT NOT NULL DEFAULT 'file-text',
            short_description TEXT NOT NULL,
            long_description TEXT NULL,
            supported_formats TEXT NULL,
            accept_attr TEXT NULL,
            multiple_files INTEGER NOT NULL DEFAULT 0,
            max_files INTEGER NOT NULL DEFAULT 1,
            max_file_size_mb INTEGER NOT NULL DEFAULT 50,
            handler_key TEXT NOT NULL,
            processing_mode TEXT NOT NULL DEFAULT 'client',
            server_dependency TEXT NULL,
            is_popular INTEGER NOT NULL DEFAULT 0,
            is_featured INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            view_count INTEGER NOT NULL DEFAULT 0,
            seo_title TEXT NULL,
            meta_description TEXT NULL,
            canonical_url TEXT NULL,
            focus_keyword TEXT NULL,
            og_image TEXT NULL,
            robots_meta TEXT NOT NULL DEFAULT 'index, follow',
            howto_json TEXT NULL,
            faq_json TEXT NULL,
            related_slugs TEXT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS pages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            title TEXT NOT NULL,
            content TEXT NOT NULL,
            meta_description TEXT NULL,
            robots_meta TEXT NOT NULL DEFAULT 'index, follow',
            status TEXT NOT NULL DEFAULT 'published',
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS blog_categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            description TEXT NULL,
            created_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS blog_tags (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS blog_posts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NULL,
            slug TEXT NOT NULL UNIQUE,
            title TEXT NOT NULL,
            excerpt TEXT NULL,
            content TEXT NOT NULL,
            featured_image TEXT NULL,
            author_name TEXT NOT NULL DEFAULT 'FilePro Editorial Team',
            status TEXT NOT NULL DEFAULT 'published',
            view_count INTEGER NOT NULL DEFAULT 0,
            seo_title TEXT NULL,
            meta_description TEXT NULL,
            canonical_url TEXT NULL,
            focus_keyword TEXT NULL,
            robots_meta TEXT NOT NULL DEFAULT 'index, follow',
            published_at TEXT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (category_id) REFERENCES blog_categories(id) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS post_tag_relations (
            post_id INTEGER NOT NULL,
            tag_id INTEGER NOT NULL,
            PRIMARY KEY (post_id, tag_id),
            FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
            FOREIGN KEY (tag_id) REFERENCES blog_tags(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS advertisements (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            location TEXT NOT NULL UNIQUE,
            ad_type TEXT NOT NULL DEFAULT 'adsense',
            client_id TEXT NULL,
            slot_id TEXT NULL,
            custom_html TEXT NULL,
            is_active INTEGER NOT NULL DEFAULT 0,
            updated_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NULL,
            updated_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS contact_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            subject TEXT NOT NULL,
            message TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'unread',
            ip_hash TEXT NULL,
            created_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS tool_usage_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tool_slug TEXT NOT NULL,
            event_date TEXT NOT NULL,
            event_type TEXT NOT NULL DEFAULT 'view',
            count INTEGER NOT NULL DEFAULT 1,
            UNIQUE(tool_slug, event_date, event_type)
        );

        CREATE TABLE IF NOT EXISTS redirects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            source_path TEXT NOT NULL UNIQUE,
            target_url TEXT NOT NULL,
            status_code INTEGER NOT NULL DEFAULT 301,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS admin_activity_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            admin_id INTEGER NULL,
            action TEXT NOT NULL,
            description TEXT NULL,
            ip_address TEXT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
        );
    ");

    seed_database_records($pdo, true);
}

function seed_database_records(PDO $pdo, bool $isSqlite = false): void
{
    $now = date('Y-m-d H:i:s');
    $ignore = $isSqlite ? 'OR IGNORE' : 'IGNORE';

    // Settings
    $sStmt = $pdo->prepare("INSERT {$ignore} INTO settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :t)");
    foreach (seed_settings() as $k => $v) {
        $sStmt->execute(['k' => $k, 'v' => $v, 't' => $now]);
    }

    // Categories
    $cStmt = $pdo->prepare("INSERT {$ignore} INTO categories (slug, name, description, icon, color, sort_order, is_active, created_at) VALUES (:slug, :name, :description, :icon, :color, :sort_order, 1, :t)");
    foreach (seed_categories() as $cat) {
        $cStmt->execute([
            'slug' => $cat['slug'],
            'name' => $cat['name'],
            'description' => $cat['description'],
            'icon' => $cat['icon'],
            'color' => $cat['color'],
            'sort_order' => $cat['sort_order'],
            't' => $now,
        ]);
    }
    $catMap = [];
    foreach ($pdo->query('SELECT id, slug FROM categories')->fetchAll() as $row) {
        $catMap[$row['slug']] = (int) $row['id'];
    }

    // Tools + Redirect aliases
    $tStmt = $pdo->prepare("INSERT {$ignore} INTO tools (
        category_id, slug, name, subcategory, icon, short_description, long_description,
        supported_formats, accept_attr, multiple_files, max_files, max_file_size_mb,
        handler_key, processing_mode, server_dependency, is_popular, is_featured, is_active,
        sort_order, seo_title, meta_description, focus_keyword, howto_json, faq_json,
        related_slugs, created_at, updated_at
    ) VALUES (
        :category_id, :slug, :name, :subcategory, :icon, :short_description, :long_description,
        :supported_formats, :accept_attr, :multiple_files, :max_files, :max_file_size_mb,
        :handler_key, :processing_mode, :server_dependency, :is_popular, :is_featured, 1,
        :sort_order, :seo_title, :meta_description, :focus_keyword, :howto_json, :faq_json,
        :related_slugs, :created_at, :updated_at
    )");
    $rStmt = $pdo->prepare("INSERT {$ignore} INTO redirects (source_path, target_url, status_code, is_active, created_at) VALUES (:src, :dst, 301, 1, :t)");

    foreach (seed_all_tools() as $idx => $tool) {
        $tStmt->execute([
            'category_id' => $catMap[$tool['category_slug']] ?? 1,
            'slug' => $tool['slug'],
            'name' => $tool['name'],
            'subcategory' => $tool['subcategory'],
            'icon' => $tool['icon'],
            'short_description' => $tool['short_description'],
            'long_description' => $tool['long_description'],
            'supported_formats' => $tool['supported_formats'],
            'accept_attr' => $tool['accept_attr'],
            'multiple_files' => $tool['multiple_files'],
            'max_files' => $tool['max_files'],
            'max_file_size_mb' => $tool['max_file_size_mb'],
            'handler_key' => $tool['handler_key'],
            'processing_mode' => $tool['processing_mode'],
            'server_dependency' => $tool['server_dependency'],
            'is_popular' => $tool['is_popular'],
            'is_featured' => $tool['is_featured'],
            'sort_order' => $idx + 1,
            'seo_title' => $tool['seo_title'],
            'meta_description' => $tool['meta_description'],
            'focus_keyword' => $tool['focus_keyword'],
            'howto_json' => $tool['howto_json'],
            'faq_json' => $tool['faq_json'],
            'related_slugs' => $tool['related_slugs'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        foreach ($tool['aliases'] ?? [] as $alias) {
            $rStmt->execute(['src' => '/' . ltrim($alias, '/'), 'dst' => '/' . $tool['slug'], 't' => $now]);
        }
    }

    // Legal & static pages
    $pStmt = $pdo->prepare("INSERT {$ignore} INTO pages (slug, title, content, meta_description, robots_meta, status, created_at, updated_at) VALUES (:slug, :title, :content, :meta, 'index, follow', 'published', :t1, :t2)");
    foreach (seed_pages() as $pg) {
        $pStmt->execute([
            'slug' => $pg['slug'],
            'title' => $pg['title'],
            'content' => $pg['content'],
            'meta' => $pg['meta_description'],
            't1' => $now,
            't2' => $now,
        ]);
    }

    // Ads
    $aStmt = $pdo->prepare("INSERT {$ignore} INTO advertisements (name, location, ad_type, client_id, slot_id, custom_html, is_active, updated_at) VALUES (:name, :location, :ad_type, :client_id, :slot_id, :custom_html, :is_active, :t)");
    foreach (seed_ads() as $ad) {
        $aStmt->execute([
            'name' => $ad['name'],
            'location' => $ad['location'],
            'ad_type' => $ad['ad_type'],
            'client_id' => $ad['client_id'],
            'slot_id' => $ad['slot_id'],
            'custom_html' => $ad['custom_html'],
            'is_active' => $ad['is_active'],
            't' => $now,
        ]);
    }

    // Blog Categories
    $bcStmt = $pdo->prepare("INSERT {$ignore} INTO blog_categories (slug, name, description, created_at) VALUES (:slug, :name, :description, :t)");
    foreach (seed_blog_categories() as $bc) {
        $bcStmt->execute(['slug' => $bc['slug'], 'name' => $bc['name'], 'description' => $bc['description'], 't' => $now]);
    }
    $bcMap = [];
    foreach ($pdo->query('SELECT id, slug FROM blog_categories')->fetchAll() as $row) {
        $bcMap[$row['slug']] = (int) $row['id'];
    }

    // Blog Posts + Tags
    $bpStmt = $pdo->prepare("INSERT {$ignore} INTO blog_posts (category_id, slug, title, excerpt, content, author_name, status, seo_title, meta_description, focus_keyword, published_at, created_at, updated_at) VALUES (:cid, :slug, :title, :excerpt, :content, :author, 'published', :seo_title, :meta, :kw, :pub, :t1, :t2)");
    $tagStmt = $pdo->prepare("INSERT {$ignore} INTO blog_tags (slug, name) VALUES (:slug, :name)");
    $relStmt = $pdo->prepare("INSERT {$ignore} INTO post_tag_relations (post_id, tag_id) VALUES (:pid, :tid)");

    foreach (seed_blog_posts() as $post) {
        $bpStmt->execute([
            'cid' => $bcMap[$post['category_slug']] ?? null,
            'slug' => $post['slug'],
            'title' => $post['title'],
            'excerpt' => $post['excerpt'],
            'content' => $post['content'],
            'author' => $post['author_name'],
            'seo_title' => $post['title'] . ' | FilePro Tools Blog',
            'meta' => $post['excerpt'],
            'kw' => $post['focus_keyword'],
            'pub' => $now,
            't1' => $now,
            't2' => $now,
        ]);
        $pRow = $pdo->prepare('SELECT id FROM blog_posts WHERE slug = :s LIMIT 1');
        $pRow->execute(['s' => $post['slug']]);
        $postId = (int) $pRow->fetchColumn();
        if ($postId > 0) {
            foreach ($post['tags'] as $tagName) {
                $tSlug = \App\Services\Security::sanitizeSlug($tagName);
                $tagStmt->execute(['slug' => $tSlug, 'name' => $tagName]);
                $tRow = $pdo->prepare('SELECT id FROM blog_tags WHERE slug = :s LIMIT 1');
                $tRow->execute(['s' => $tSlug]);
                $tagId = (int) $tRow->fetchColumn();
                if ($tagId > 0) {
                    $relStmt->execute(['pid' => $postId, 'tid' => $tagId]);
                }
            }
        }
    }
}
