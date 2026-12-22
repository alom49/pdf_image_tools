<?php
declare(strict_types=1);

namespace App\Services;

class FileHandler
{
    public const ALLOWED_MIME_MAP = [
        'pdf' => ['application/pdf', 'application/x-pdf'],
        'jpg' => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'gif' => ['image/gif'],
        'bmp' => ['image/bmp', 'image/x-ms-bmp'],
        'svg' => ['image/svg+xml'],
        'heic' => ['image/heic', 'image/heif', 'application/octet-stream'],
        'heif' => ['image/heif', 'image/heic', 'application/octet-stream'],
        'txt' => ['text/plain'],
        'html' => ['text/html', 'text/plain'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls' => ['application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'ppt' => ['application/vnd.ms-powerpoint'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
    ];

    public static function validateUpload(array $file, array $allowedExtensions, int $maxMb = 50): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => self::uploadErrorMessage((int) ($file['error'] ?? -1))];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            return ['ok' => false, 'error' => 'Uploaded file is empty.'];
        }
        if ($size > $maxMb * 1024 * 1024) {
            return ['ok' => false, 'error' => "File exceeds maximum allowed size of {$maxMb} MB."];
        }
        $origName = (string) ($file['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedLower = array_map('strtolower', $allowedExtensions);
        if (!in_array($ext, $allowedLower, true)) {
            return ['ok' => false, 'error' => 'File format .' . htmlspecialchars($ext) . ' is not supported for this tool.'];
        }
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Invalid upload source.'];
        }
        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = (string) finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
            }
        }
        if ($mime !== '' && isset(self::ALLOWED_MIME_MAP[$ext])) {
            if (!in_array($mime, self::ALLOWED_MIME_MAP[$ext], true)) {
                return ['ok' => false, 'error' => 'File content does not match its extension (' . htmlspecialchars($mime) . ').'];
            }
        }
        return ['ok' => true, 'ext' => $ext, 'mime' => $mime, 'size' => $size];
    }

    public static function saveTemp(array $file, string $ext): string
    {
        if (!is_dir(UPLOADS_TEMP_PATH)) {
            mkdir(UPLOADS_TEMP_PATH, 0755, true);
        }
        $safeExt = preg_replace('/[^a-z0-9]/', '', strtolower($ext)) ?: 'bin';
        $target = UPLOADS_TEMP_PATH . '/fp_' . Security::randomToken(16) . '.' . $safeExt;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new \RuntimeException('Failed to store temporary file.');
        }
        @chmod($target, 0640);
        return $target;
    }

    public static function cleanupOlderThan(int $minutes = 30): int
    {
        if (!is_dir(UPLOADS_TEMP_PATH)) {
            return 0;
        }
        $threshold = time() - max(1, $minutes) * 60;
        $deleted = 0;
        foreach (scandir(UPLOADS_TEMP_PATH) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || $entry === '.htaccess' || $entry === '.gitkeep') {
                continue;
            }
            $path = UPLOADS_TEMP_PATH . '/' . $entry;
            if (is_file($path) && filemtime($path) < $threshold) {
                if (@unlink($path)) {
                    $deleted++;
                }
            }
        }
        return $deleted;
    }

    public static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the server size limit.',
            UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            default => 'File upload failed. Please try again.',
        };
    }
}
