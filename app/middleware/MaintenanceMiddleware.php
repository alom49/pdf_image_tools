<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\Auth;

class MaintenanceMiddleware
{
    public static function check(string $path): void
    {
        if (str_starts_with($path, '/admin') || str_starts_with($path, '/api/health')) {
            return;
        }
        if (setting('maintenance_mode', '0') === '1' && !Auth::check()) {
            http_response_code(503);
            header('Retry-After: 3600');
            render_view('pages/maintenance', [
                'seo' => seo_meta([
                    'title' => 'Maintenance — ' . setting('site_name', 'FilePro Tools'),
                    'robots' => 'noindex, nofollow',
                ]),
                'message' => setting('maintenance_message', 'We are currently performing scheduled maintenance to improve our services. Please check back shortly.'),
            ], null);
            exit;
        }
    }
}
