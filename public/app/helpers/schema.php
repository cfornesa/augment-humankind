<?php

declare(strict_types=1);

function ah_table_exists(string $tableName): bool
{
    static $cache = [];
    if (array_key_exists($tableName, $cache)) {
        return $cache[$tableName];
    }

    try {
        $stmt = db()->prepare(
            'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
        );
        $stmt->execute([$tableName]);
        return $cache[$tableName] = (bool) $stmt->fetchColumn();
    } catch (Throwable) {
        return $cache[$tableName] = false;
    }
}

/**
 * Per-request column-probe answers, keyed "table.column".
 *
 * Shared by reference between ah_column_exists() and ah_existing_columns() so
 * a batched probe back-fills the per-column answers, and vice versa.
 *
 * @return array<string, bool>
 */
function &ah_column_cache(): array
{
    static $cache = [];
    return $cache;
}

function ah_column_exists(string $tableName, string $columnName): bool
{
    $cache = &ah_column_cache();
    $key = $tableName . '.' . $columnName;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $stmt = db()->prepare(
            'SELECT 1
               FROM INFORMATION_SCHEMA.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND COLUMN_NAME = ?
              LIMIT 1'
        );
        $stmt->execute([$tableName, $columnName]);
        return $cache[$key] = (bool) $stmt->fetchColumn();
    } catch (Throwable) {
        return $cache[$key] = false;
    }
}

/**
 * Probe several columns of one table in a single INFORMATION_SCHEMA query.
 *
 * Returns the subset of $columns that exist, in the order given. Callers such
 * as ApiController::pages() probe 15 columns at once, which cost 15 queries
 * back when this looped over ah_column_exists().
 *
 * @param  string[] $columns
 * @return string[]
 */
function ah_existing_columns(string $tableName, array $columns): array
{
    $cache = &ah_column_cache();

    $unknown = [];
    foreach ($columns as $columnName) {
        $key = $tableName . '.' . $columnName;
        if (!array_key_exists($key, $cache) && !in_array($columnName, $unknown, true)) {
            $unknown[] = $columnName;
        }
    }

    if ($unknown !== []) {
        try {
            $placeholders = implode(', ', array_fill(0, count($unknown), '?'));
            $stmt = db()->prepare(
                'SELECT COLUMN_NAME
                   FROM INFORMATION_SCHEMA.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE()
                    AND TABLE_NAME = ?
                    AND COLUMN_NAME IN (' . $placeholders . ')'
            );
            $stmt->execute(array_merge([$tableName], $unknown));

            $found = [];
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $columnName) {
                $found[(string) $columnName] = true;
            }
            foreach ($unknown as $columnName) {
                $cache[$tableName . '.' . $columnName] = isset($found[$columnName]);
            }
        } catch (Throwable) {
            // Fall back to the per-column path, which caches false on failure.
            foreach ($unknown as $columnName) {
                ah_column_exists($tableName, $columnName);
            }
        }
    }

    $existing = [];
    foreach ($columns as $columnName) {
        if ($cache[$tableName . '.' . $columnName] ?? false) {
            $existing[] = $columnName;
        }
    }
    return $existing;
}
