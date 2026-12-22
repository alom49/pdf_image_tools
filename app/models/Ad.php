<?php
declare(strict_types=1);

namespace App\Models;

class Ad extends BaseModel
{
    private static ?array $cache = null;

    public static function forLocation(string $location): ?array
    {
        if (setting('ads_enabled', '0') !== '1') {
            return null;
        }
        if (self::$cache === null) {
            self::$cache = [];
            try {
                foreach (self::db()->query('SELECT * FROM advertisements')->fetchAll() as $row) {
                    self::$cache[$row['location']] = $row;
                }
            } catch (\Throwable $e) {
                return null;
            }
        }
        $ad = self::$cache[$location] ?? null;
        if (!$ad || (int) $ad['is_active'] !== 1) {
            return null;
        }
        return $ad;
    }

    public static function all(): array
    {
        return self::db()->query('SELECT * FROM advertisements ORDER BY id ASC')->fetchAll();
    }
}
