<?php
declare(strict_types=1);

/**
 * Automated Smoke & Integration Test Suite for FilePro Tools.
 * Tests: all public pages, all 98 tool pages, redirects, SEO files, APIs, contact form CSRF/save,
 * admin login protection, authenticated admin dashboard routes, and cron cleanup.
 */
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/database/seed_data.php';

$base = 'http://127.0.0.1:8080';
$pass = 0;
$fail = 0;

function req(string $url, array $opts = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => $opts['follow'] ?? false,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HEADER => true,
    ]);
    if (!empty($opts['cookie'])) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $opts['cookie']);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $opts['cookie']);
    }
    if (!empty($opts['post'])) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($opts['post']) ? http_build_query($opts['post']) : $opts['post']);
    }
    if (!empty($opts['headers'])) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $opts['headers']);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hdrLen = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $err = curl_error($ch);
    curl_close($ch);
    return [
        'code' => $code,
        'headers' => substr((string) $raw, 0, $hdrLen),
        'body' => substr((string) $raw, $hdrLen),
        'error' => $err,
    ];
}

function check(string $label, bool $cond, string $detail = ''): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
    } else {
        $fail++;
        echo "FAIL: {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

function hasPhpError(string $body): bool
{
    return (bool) preg_match('/(Fatal error|Parse error|Warning:|Notice:|Deprecated:|Uncaught )/i', $body);
}

// 1. Core public pages
$corePages = [
    '/', '/all-tools', '/pdf-tools', '/image-tools', '/blog',
    '/blog/how-to-compress-pdf-without-losing-quality',
    '/about-us', '/privacy-policy', '/terms-and-conditions', '/disclaimer', '/cookie-policy',
    '/faq', '/contact', '/sitemap',
];
foreach ($corePages as $p) {
    $r = req($base . $p);
    check("GET {$p} == 200", $r['code'] === 200, "got {$r['code']}");
    check("GET {$p} no PHP errors", !hasPhpError($r['body']));
}

// 2. SEO & API endpoints
$r = req($base . '/sitemap.xml');
check('GET /sitemap.xml == 200', $r['code'] === 200 && str_contains($r['body'], '<urlset'));
$r = req($base . '/robots.txt');
check('GET /robots.txt == 200', $r['code'] === 200 && str_contains($r['body'], 'Sitemap:'));
$r = req($base . '/ads.txt');
check('GET /ads.txt == 200', $r['code'] === 200);
$r = req($base . '/api/health');
check('GET /api/health == 200', $r['code'] === 200 && str_contains($r['body'], '"healthy"'));
$r = req($base . '/api/capabilities');
check('GET /api/capabilities == 200', $r['code'] === 200 && str_contains($r['body'], 'php_version'));
$r = req($base . '/api/search?q=merge');
check('GET /api/search?q=merge finds Merge PDF', $r['code'] === 200 && str_contains($r['body'], 'merge-pdf'));
$r = req($base . '/api/track', [
    'post' => json_encode(['slug' => 'merge-pdf']),
    'headers' => ['Content-Type: application/json'],
]);
check('POST /api/track works', $r['code'] === 200 && str_contains($r['body'], '"ok":true'));

// 3. 404 & Redirects
$r = req($base . '/this-page-does-not-exist-xyz');
check('GET unknown slug == 404', $r['code'] === 404, "got {$r['code']}");
foreach (['/image-compressor' => '/bulk-image-compression', '/add-watermark-pdf' => '/add-watermark', '/add-password-to-pdf' => '/protect-pdf'] as $src => $dst) {
    $r = req($base . $src);
    check("REDIRECT {$src} -> {$dst}", $r['code'] === 301 && str_contains($r['headers'], $dst), "code={$r['code']}");
}

// 4. ALL 98 Tool Pages
$tools = seed_all_tools();
foreach ($tools as $t) {
    $r = req($base . '/' . $t['slug']);
    $ok = $r['code'] === 200 && !hasPhpError($r['body']) && str_contains($r['body'], '__TOOL_CONFIG__') && str_contains($r['body'], $t['handler_key']);
    check("TOOL /{$t['slug']}", $ok, "code={$r['code']}");
}

// 5. Contact Form CSRF + Submit
$cookie = tempnam(sys_get_temp_dir(), 'fp_ct_');
$getC = req($base . '/contact', ['cookie' => $cookie]);
preg_match('/name="_csrf_token"\s+value="([^"]+)"/', $getC['body'], $m);
$csrf = $m[1] ?? '';
check('Contact form has CSRF token', $csrf !== '');
$postC = req($base . '/contact', [
    'cookie' => $cookie,
    'post' => [
        '_csrf_token' => $csrf,
        'name' => 'Test User',
        'email' => 'test@example.com',
        'subject' => 'Smoke Test Inquiry',
        'message' => 'Testing the contact form validation and database persistence.',
    ],
]);
check('Contact form submits with 302 redirect', $postC['code'] === 302, "code={$postC['code']}");

// 6. Admin Protection & Authenticated Routes
$unauth = req($base . '/admin');
check('Unauthenticated /admin redirects to /admin/login', $unauth['code'] === 302 && str_contains($unauth['headers'], '/admin/login'));

// Seed temporary test admin directly in local SQLite
define('SKIP_DB_BOOTSTRAP', true);
require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/services/Database.php';
$pdo = \App\Services\Database::connect($appConfig['db']);
$testEmail = 'smoketest@filepro.local';
$testPass = 'SmokeTest#2026!';
$pdo->prepare('DELETE FROM admins WHERE email = :e')->execute(['e' => $testEmail]);
$now = date('Y-m-d H:i:s');
$pdo->prepare('INSERT INTO admins (name, email, password_hash, role, created_at, updated_at) VALUES (:n,:e,:h,:r,:t1,:t2)')
    ->execute(['n' => 'Smoke Admin', 'e' => $testEmail, 'h' => password_hash($testPass, PASSWORD_DEFAULT), 'r' => 'superadmin', 't1' => $now, 't2' => $now]);

$admCookie = tempnam(sys_get_temp_dir(), 'fp_adm_');
$loginPage = req($base . '/admin/login', ['cookie' => $admCookie]);
preg_match('/name="_csrf_token"\s+value="([^"]+)"/', $loginPage['body'], $lm);
$loginPost = req($base . '/admin/login', [
    'cookie' => $admCookie,
    'post' => ['_csrf_token' => $lm[1] ?? '', 'email' => $testEmail, 'password' => $testPass],
]);
check('Admin login succeeds (302 -> /admin)', $loginPost['code'] === 302 && str_contains($loginPost['headers'], '/admin'), "code={$loginPost['code']}");

$adminRoutes = [
    '/admin', '/admin/tools', '/admin/tools/new', '/admin/tools/edit/1',
    '/admin/categories', '/admin/blog', '/admin/blog/new', '/admin/ads',
    '/admin/seo', '/admin/settings', '/admin/pages', '/admin/menus',
    '/admin/messages', '/admin/file-settings', '/admin/analytics',
    '/admin/redirects', '/admin/profile', '/admin/backup',
    '/admin/maintenance', '/admin/activity',
];
foreach ($adminRoutes as $ar) {
    $r = req($base . $ar, ['cookie' => $admCookie]);
    check("ADMIN {$ar} == 200", $r['code'] === 200 && !hasPhpError($r['body']), "code={$r['code']}");
}

// Clean up smoke test admin & temp contact message & cookie jars
$pdo->prepare('DELETE FROM admins WHERE email = :e')->execute(['e' => $testEmail]);
$pdo->prepare('DELETE FROM contact_messages WHERE email = :e')->execute(['e' => 'test@example.com']);
@unlink($cookie);
@unlink($admCookie);

// 7. Cron cleanup CLI test
$cronOut = shell_exec('php ' . escapeshellarg(BASE_PATH . '/cron/cleanup_temp.php'));
check('Cron cleanup script runs cleanly', is_string($cronOut) && str_contains($cronOut, 'Cleanup complete'));

echo "\n=== SUMMARY: {$pass} PASSED, {$fail} FAILED ===\n";
exit($fail > 0 ? 1 : 0);
