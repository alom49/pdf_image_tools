<?php
declare(strict_types=1);

namespace App\Services;

class ServerCapabilities
{
    /**
     * Safely inspect server extensions & binaries without exposing system paths.
     */
    public static function detect(): array
    {
        $shellAvailable = self::canExec();
        return [
            'php_version' => PHP_VERSION,
            'php_ok' => version_compare(PHP_VERSION, '8.2.0', '>='),
            'extensions' => [
                'pdo' => extension_loaded('pdo'),
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'pdo_sqlite' => extension_loaded('pdo_sqlite'),
                'gd' => extension_loaded('gd'),
                'imagick' => extension_loaded('imagick'),
                'exif' => extension_loaded('exif'),
                'fileinfo' => extension_loaded('fileinfo'),
                'zip' => extension_loaded('zip'),
                'mbstring' => extension_loaded('mbstring'),
                'openssl' => extension_loaded('openssl'),
                'curl' => extension_loaded('curl'),
            ],
            'binaries' => [
                'ghostscript' => $shellAvailable && self::hasBinary('gs'),
                'imagemagick' => $shellAvailable && (self::hasBinary('magick') || self::hasBinary('convert')),
                'libreoffice' => $shellAvailable && (self::hasBinary('libreoffice') || self::hasBinary('soffice')),
                'tesseract' => $shellAvailable && self::hasBinary('tesseract'),
                'qpdf' => $shellAvailable && self::hasBinary('qpdf'),
                'pdftotext' => $shellAvailable && self::hasBinary('pdftotext'),
            ],
            'limits' => [
                'upload_max_filesize' => ini_get('upload_max_filesize') ?: 'unknown',
                'post_max_size' => ini_get('post_max_size') ?: 'unknown',
                'memory_limit' => ini_get('memory_limit') ?: 'unknown',
                'max_execution_time' => ini_get('max_execution_time') ?: 'unknown',
            ],
        ];
    }

    public static function canExec(): bool
    {
        if (!function_exists('shell_exec')) {
            return false;
        }
        $disabled = (string) ini_get('disable_functions');
        if ($disabled === '') {
            return true;
        }
        $list = array_map('trim', explode(',', strtolower($disabled)));
        return !in_array('shell_exec', $list, true);
    }

    private static function hasBinary(string $name): bool
    {
        if (!preg_match('/^[a-z0-9\-_]+$/i', $name)) {
            return false;
        }
        $cmd = (PHP_OS_FAMILY === 'Windows') ? "where {$name} 2>NUL" : "command -v {$name} 2>/dev/null";
        $out = @shell_exec($cmd);
        return is_string($out) && trim($out) !== '';
    }
}
