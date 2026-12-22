<?php
declare(strict_types=1);

namespace App\Services;

class BackupService
{
    public static function exportSql(): string
    {
        $pdo = Database::pdo();
        $isSqlite = Database::isSqlite();

        $out = "-- FilePro Tools Database Backup\n";
        $out .= "-- Generated: " . date('Y-m-d H:i:s T') . "\n";
        $out .= "-- Driver: " . ($isSqlite ? 'sqlite' : 'mysql') . "\n\n";

        if ($isSqlite) {
            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(\PDO::FETCH_COLUMN);
        } else {
            $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
        }

        foreach ($tables as $table) {
            $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $table);
            $out .= "\n-- Table: {$safeTable}\n";
            $rows = $pdo->query("SELECT * FROM {$safeTable}")->fetchAll(\PDO::FETCH_ASSOC);
            if (!$rows) {
                continue;
            }
            $cols = array_keys($rows[0]);
            $colSql = implode(', ', array_map(fn($c) => $isSqlite ? "\"{$c}\"" : "`{$c}`", $cols));
            foreach ($rows as $row) {
                $vals = [];
                foreach ($row as $val) {
                    if ($val === null) {
                        $vals[] = 'NULL';
                    } else {
                        $vals[] = $pdo->quote((string) $val);
                    }
                }
                $tblRef = $isSqlite ? "\"{$safeTable}\"" : "`{$safeTable}`";
                $out .= "INSERT INTO {$tblRef} ({$colSql}) VALUES (" . implode(', ', $vals) . ");\n";
            }
        }
        return $out;
    }
}
