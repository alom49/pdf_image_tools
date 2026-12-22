<?php
declare(strict_types=1);

/**
 * CLI Cron Script: Delete expired temporary upload files.
 * Hostinger Cron Example (every 30 minutes):
 *   0,30 * * * * /usr/bin/php /home/u123456789/domains/yourdomain.com/public_html/cron/cleanup_temp.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

define('SKIP_DB_BOOTSTRAP', true);
require_once dirname(__DIR__) . '/app/config/config.php';
require_once APP_PATH . '/services/FileHandler.php';

$ttl = (int) ($appConfig['limits']['temp_ttl_minutes'] ?? 30);
$deleted = \App\Services\FileHandler::cleanupOlderThan($ttl);
echo '[' . date('Y-m-d H:i:s') . "] Cleanup complete. Removed {$deleted} expired temp file(s).\n";
