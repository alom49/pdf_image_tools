<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Tool;
use App\Services\FileHandler;
use App\Services\Security;
use App\Services\ServerCapabilities;

class ApiController
{
    public function search(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q === '') {
            json_response(['ok' => true, 'results' => Tool::popular(8)]);
        }
        $results = Tool::search($q, 15);
        json_response(['ok' => true, 'results' => $results]);
    }

    public function capabilities(): void
    {
        $caps = ServerCapabilities::detect();
        json_response(['ok' => true, 'capabilities' => $caps]);
    }

    public function trackProcess(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
        }
        $raw = file_get_contents('php://input');
        $body = json_decode($raw ?: '{}', true);
        $slug = Security::sanitizeSlug((string) ($body['slug'] ?? ''));
        if ($slug === '' || !Tool::findBySlug($slug)) {
            json_response(['ok' => false, 'error' => 'Invalid tool'], 400);
        }
        if (Security::checkRateLimit('track_' . $slug, 30, 60)) {
            Tool::recordEvent($slug, 'process');
        }
        json_response(['ok' => true]);
    }

    public function cleanupCron(): void
    {
        $secret = (string) ($GLOBALS['appConfig']['cron_secret'] ?? '');
        $provided = (string) ($_GET['token'] ?? '');
        if ($secret === '' || !hash_equals($secret, $provided)) {
            json_response(['ok' => false, 'error' => 'Unauthorized'], 403);
        }
        $ttl = (int) setting('temp_file_ttl_minutes', '30');
        $deleted = FileHandler::cleanupOlderThan($ttl);
        json_response(['ok' => true, 'deleted_files' => $deleted]);
    }

    public function health(): void
    {
        json_response(['ok' => true, 'status' => 'healthy', 'timestamp' => gmdate('c')]);
    }
}
