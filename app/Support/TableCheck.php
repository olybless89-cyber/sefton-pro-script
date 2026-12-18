<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Schema::hasTable() runs an information_schema query on every call. On TiDB
 * Cloud those queries are expensive and, run on every request (including
 * Render health checks), they used up the free monthly quota. Tables only
 * ever get added, so a "yes" is cached for a day; a "no" is never cached.
 */
class TableCheck
{
    private static array $memo = [];

    public static function has(string $table): bool
    {
        if (isset(self::$memo[$table])) {
            return self::$memo[$table];
        }

        $key = 'schema_has_table_' . $table;

        try {
            if (Cache::get($key) === true) {
                return self::$memo[$table] = true;
            }
        } catch (\Throwable $e) {
            // cache unavailable: fall through to a live check
        }

        $exists = Schema::hasTable($table);

        if ($exists) {
            try {
                Cache::put($key, true, 86400);
            } catch (\Throwable $e) {
            }
        }

        return self::$memo[$table] = $exists;
    }
}
