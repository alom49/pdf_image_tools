<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/database/seed_data.php';
require_once BASE_PATH . '/app/services/Security.php';

$sql = file_get_contents(BASE_PATH . '/database/mysql_schema.sql') . "\n";
$q = static fn($v): string => $v === null
    ? 'NULL'
    : "'" . str_replace(["\\", "'", "\r", "\n"], ["\\\\", "\\'", "\\r", "\\n"], (string) $v) . "'";
$now = date('Y-m-d H:i:s');

$sql .= "\n-- Seed Settings\n";
foreach (seed_settings() as $k => $v) {
    $sql .= "INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES ({$q($k)}, {$q($v)}, {$q($now)});\n";
}

$sql .= "\n-- Seed Categories\n";
foreach (seed_categories() as $i => $c) {
    $id = $i + 1;
    $sql .= "INSERT IGNORE INTO `categories` (`id`, `slug`, `name`, `description`, `icon`, `color`, `sort_order`, `is_active`, `created_at`) VALUES ({$id}, {$q($c['slug'])}, {$q($c['name'])}, {$q($c['description'])}, {$q($c['icon'])}, {$q($c['color'])}, {$c['sort_order']}, 1, {$q($now)});\n";
}

$sql .= "\n-- Seed Tools (PDF & Image)\n";
foreach (seed_all_tools() as $i => $t) {
    $cid = $t['category_slug'] === 'pdf-tools' ? 1 : 2;
    $ord = $i + 1;
    $sql .= "INSERT IGNORE INTO `tools` (`category_id`, `slug`, `name`, `subcategory`, `icon`, `short_description`, `long_description`, `supported_formats`, `accept_attr`, `multiple_files`, `max_files`, `max_file_size_mb`, `handler_key`, `processing_mode`, `server_dependency`, `is_popular`, `is_featured`, `is_active`, `sort_order`, `seo_title`, `meta_description`, `focus_keyword`, `howto_json`, `faq_json`, `related_slugs`, `created_at`, `updated_at`) VALUES ({$cid}, {$q($t['slug'])}, {$q($t['name'])}, {$q($t['subcategory'])}, {$q($t['icon'])}, {$q($t['short_description'])}, {$q($t['long_description'])}, {$q($t['supported_formats'])}, {$q($t['accept_attr'])}, {$t['multiple_files']}, {$t['max_files']}, {$t['max_file_size_mb']}, {$q($t['handler_key'])}, {$q($t['processing_mode'])}, {$q($t['server_dependency'])}, {$t['is_popular']}, {$t['is_featured']}, 1, {$ord}, {$q($t['seo_title'])}, {$q($t['meta_description'])}, {$q($t['focus_keyword'])}, {$q($t['howto_json'])}, {$q($t['faq_json'])}, {$q($t['related_slugs'])}, {$q($now)}, {$q($now)});\n";
    foreach ($t['aliases'] ?? [] as $alias) {
        $sql .= "INSERT IGNORE INTO `redirects` (`source_path`, `target_url`, `status_code`, `is_active`, `created_at`) VALUES ({$q('/' . ltrim($alias, '/'))}, {$q('/' . $t['slug'])}, 301, 1, {$q($now)});\n";
    }
}

$sql .= "\n-- Seed Legal & About Pages\n";
foreach (seed_pages() as $pg) {
    $sql .= "INSERT IGNORE INTO `pages` (`slug`, `title`, `content`, `meta_description`, `robots_meta`, `status`, `created_at`, `updated_at`) VALUES ({$q($pg['slug'])}, {$q($pg['title'])}, {$q($pg['content'])}, {$q($pg['meta_description'])}, 'index, follow', 'published', {$q($now)}, {$q($now)});\n";
}

$sql .= "\n-- Seed Ad Placements (disabled by default until Publisher ID is configured)\n";
foreach (seed_ads() as $ad) {
    $sql .= "INSERT IGNORE INTO `advertisements` (`name`, `location`, `ad_type`, `client_id`, `slot_id`, `custom_html`, `is_active`, `updated_at`) VALUES ({$q($ad['name'])}, {$q($ad['location'])}, {$q($ad['ad_type'])}, '', '', '', 0, {$q($now)});\n";
}

$sql .= "\n-- Seed Blog Categories & Initial Posts\n";
$bcIds = [];
foreach (seed_blog_categories() as $i => $bc) {
    $id = $i + 1;
    $bcIds[$bc['slug']] = $id;
    $sql .= "INSERT IGNORE INTO `blog_categories` (`id`, `slug`, `name`, `description`, `created_at`) VALUES ({$id}, {$q($bc['slug'])}, {$q($bc['name'])}, {$q($bc['description'])}, {$q($now)});\n";
}
foreach (seed_blog_posts() as $i => $bp) {
    $cid = $bcIds[$bp['category_slug']] ?? 'NULL';
    $sql .= "INSERT IGNORE INTO `blog_posts` (`category_id`, `slug`, `title`, `excerpt`, `content`, `author_name`, `status`, `seo_title`, `meta_description`, `focus_keyword`, `published_at`, `created_at`, `updated_at`) VALUES ({$cid}, {$q($bp['slug'])}, {$q($bp['title'])}, {$q($bp['excerpt'])}, {$q($bp['content'])}, {$q($bp['author_name'])}, 'published', {$q($bp['title'] . ' | FilePro Tools Blog')}, {$q($bp['excerpt'])}, {$q($bp['focus_keyword'])}, {$q($now)}, {$q($now)}, {$q($now)});\n";
}

file_put_contents(BASE_PATH . '/database/database.sql', $sql);
echo 'Generated database/database.sql (' . number_format(strlen($sql)) . ' bytes, ' . count(seed_all_tools()) . " tools)\n";
