<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Cross-engine, MariaDB 10.4+/10.6+, MySQL 8+, SQLite, and PostgreSQL migration
 * safety and diagnostics helper.
 *
 * Provides idempotent inspection of tables, columns, indexes, foreign keys,
 * and CHECK constraints, safe FK-preserving index cleanup before dropping columns,
 * and rich diagnostic errors without exposing database credentials.
 */
final class MigrationHelper
{
    /** @var array<string, string> */
    private static array $versionCache = [];

    public static function driver(): string
    {
        return DB::connection()->getDriverName();
    }

    public static function serverVersion(): string
    {
        $connName = DB::connection()->getName() ?? 'default';
        if (isset(self::$versionCache[$connName])) {
            return self::$versionCache[$connName];
        }

        $driver = self::driver();

        try {
            $version = match ($driver) {
                'sqlite' => (string) (DB::selectOne('SELECT sqlite_version() AS v')->v ?? 'sqlite'),
                'pgsql' => (string) (DB::selectOne('SHOW server_version')->server_version ?? 'pgsql'),
                'mysql', 'mariadb' => (string) (DB::selectOne('SELECT VERSION() AS v')->v ?? $driver),
                default => $driver,
            };
        } catch (Throwable) {
            $version = $driver;
        }

        return self::$versionCache[$connName] = $version;
    }

    public static function isMariaDb(): bool
    {
        $driver = self::driver();
        if ($driver === 'mariadb') {
            return true;
        }

        if ($driver !== 'mysql') {
            return false;
        }

        return str_contains(strtolower(self::serverVersion()), 'mariadb');
    }

    public static function hasIndex(string $table, string $indexName): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        foreach (Schema::getIndexes($table) as $index) {
            if (($index['name'] ?? '') === $indexName) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find an existing index matching the exact ordered column list.
     *
     * @param  list<string>  $columns
     */
    public static function findIndexByColumns(string $table, array $columns, ?bool $unique = null): ?array
    {
        if (! Schema::hasTable($table)) {
            return null;
        }

        $normalized = array_values($columns);
        foreach (Schema::getIndexes($table) as $index) {
            $idxCols = array_values($index['columns'] ?? []);
            if ($idxCols !== $normalized) {
                continue;
            }
            if ($unique !== null && (bool) ($index['unique'] ?? false) !== $unique) {
                continue;
            }

            return $index;
        }

        return null;
    }

    /**
     * Return all non-primary index names on $table that reference $column.
     *
     * @return list<string>
     */
    public static function findIndexesReferencingColumn(string $table, string $column): array
    {
        if (! Schema::hasTable($table)) {
            return [];
        }

        $names = [];
        foreach (Schema::getIndexes($table) as $index) {
            if (! empty($index['primary'])) {
                continue;
            }
            if (in_array($column, $index['columns'] ?? [], true) && ! empty($index['name'])) {
                $names[] = (string) $index['name'];
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Ensure an index (or unique index) exists without failing if it already exists
     * under the same name or identical column signature.
     *
     * @param  list<string>  $columns
     */
    public static function ensureIndex(string $table, array $columns, ?string $indexName = null, bool $unique = false): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        if ($indexName !== null && self::hasIndex($table, $indexName)) {
            return;
        }

        if (self::findIndexByColumns($table, $columns, $unique) !== null) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName, $unique): void {
            if ($unique) {
                $blueprint->unique($columns, $indexName);
            } else {
                $blueprint->index($columns, $indexName);
            }
        });
    }

    public static function dropIndexIfExists(string $table, string $indexName): bool
    {
        if (! self::hasIndex($table, $indexName)) {
            return false;
        }

        if (self::driver() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS `'.str_replace('`', '', $indexName).'`');

            return true;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropIndex($indexName);
        });

        return true;
    }

    /**
     * Safely drop any indexes referencing $column before dropping the column.
     * On MySQL/MariaDB, if any dropped index begins with a foreign-key column,
     * guarantees another index covering that FK column exists first so InnoDB
     * never raises ERROR 1553 ("needed in a foreign key constraint").
     *
     * @param  list<string>  $keepIndexes
     */
    public static function dropIndexesReferencingColumn(string $table, string $column, array $keepIndexes = []): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $indexesToDrop = array_diff(self::findIndexesReferencingColumn($table, $column), $keepIndexes);
        if ($indexesToDrop === []) {
            return;
        }

        // Before dropping any multi-column index on MySQL/MariaDB, ensure every
        // FK on the table still has a supporting index whose leftmost column matches.
        if (in_array(self::driver(), ['mysql', 'mariadb'], true)) {
            $allIndexes = Schema::getIndexes($table);
            $fks = Schema::getForeignKeys($table);

            foreach ($fks as $fk) {
                $fkCols = array_values($fk['columns'] ?? []);
                if ($fkCols === [] || in_array($column, $fkCols, true)) {
                    continue;
                }
                $firstFkCol = $fkCols[0];

                $hasSurvivingIndex = false;
                foreach ($allIndexes as $idx) {
                    $idxName = (string) ($idx['name'] ?? '');
                    if (in_array($idxName, $indexesToDrop, true)) {
                        continue;
                    }
                    $idxCols = array_values($idx['columns'] ?? []);
                    if (array_slice($idxCols, 0, count($fkCols)) === $fkCols) {
                        $hasSurvivingIndex = true;
                        break;
                    }
                }

                if (! $hasSurvivingIndex) {
                    $supportName = 'idx_'.substr($table, 0, 24).'_'.substr($firstFkCol, 0, 24);
                    self::ensureIndex($table, $fkCols, $supportName, false);
                }
            }
        }

        foreach ($indexesToDrop as $idxName) {
            self::dropIndexIfExists($table, $idxName);
        }
    }

    public static function findForeignKeyForColumn(string $table, string $column): ?array
    {
        if (! Schema::hasTable($table)) {
            return null;
        }

        foreach (Schema::getForeignKeys($table) as $fk) {
            if (($fk['columns'] ?? []) === [$column]) {
                return $fk;
            }
        }

        return null;
    }

    public static function hasForeignKey(string $table, string $fkName): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        foreach (Schema::getForeignKeys($table) as $fk) {
            if (($fk['name'] ?? '') === $fkName) {
                return true;
            }
        }

        return false;
    }

    public static function dropForeignKeyForColumnIfExists(string $table, string $column): bool
    {
        $fk = self::findForeignKeyForColumn($table, $column);
        if ($fk === null) {
            return false;
        }

        if (self::driver() === 'sqlite') {
            Schema::table($table, function (Blueprint $blueprint) use ($column): void {
                $blueprint->dropForeign([$column]);
            });

            return true;
        }

        $fkName = (string) ($fk['name'] ?? '');
        Schema::table($table, function (Blueprint $blueprint) use ($fkName, $column): void {
            if ($fkName !== '') {
                $blueprint->dropForeign($fkName);
            } else {
                $blueprint->dropForeign([$column]);
            }
        });

        return true;
    }

    /**
     * Ensure an existing FK on ($table.$column -> $referencedTable.$referencedColumn)
     * uses RESTRICT (not CASCADE / SET NULL) without failing if already restricted.
     */
    public static function ensureForeignKeyRestrict(
        string $table,
        string $column,
        string $referencedTable,
        string $referencedColumn = 'id',
    ): void {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        $existing = self::findForeignKeyForColumn($table, $column);
        $onDelete = strtolower((string) ($existing['on_delete'] ?? ''));

        // Already restrict / no action — nothing to change.
        if ($existing !== null && in_array($onDelete, ['restrict', 'no action'], true)) {
            return;
        }

        if ($existing !== null) {
            self::dropForeignKeyForColumnIfExists($table, $column);
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column, $referencedTable, $referencedColumn): void {
            $blueprint->foreign($column)->references($referencedColumn)->on($referencedTable)->restrictOnDelete();
        });
    }

    /**
     * Add a nullable or constrained foreignId column safely if missing, or add the
     * missing FK constraint if a partial run created the column without the FK.
     */
    public static function ensureForeignColumn(
        string $table,
        string $column,
        string $referencedTable,
        callable $addColumnCallback,
        bool $restrictOnDelete = true,
        bool $nullOnDelete = false,
    ): void {
        if (! Schema::hasTable($table)) {
            return;
        }

        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, $addColumnCallback);

            return;
        }

        // Column exists — verify FK constraint wasn't missed during partial execution
        if (self::findForeignKeyForColumn($table, $column) === null && Schema::hasTable($referencedTable)) {
            Schema::table($table, function (Blueprint $blueprint) use ($column, $referencedTable, $restrictOnDelete, $nullOnDelete): void {
                $fk = $blueprint->foreign($column)->references('id')->on($referencedTable);
                if ($nullOnDelete) {
                    $fk->nullOnDelete();
                } elseif ($restrictOnDelete) {
                    $fk->restrictOnDelete();
                }
            });
        }
    }

    public static function hasCheckConstraint(string $table, string $name): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $driver = self::driver();
        if ($driver === 'sqlite') {
            $row = DB::selectOne(
                "SELECT 1 AS ok FROM sqlite_master WHERE type = 'trigger' AND name IN (?, ?)",
                ["{$name}_insert", "{$name}_update"]
            );

            return $row !== null;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $row = DB::selectOne(
                "SELECT 1 AS ok FROM information_schema.TABLE_CONSTRAINTS
                 WHERE CONSTRAINT_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND CONSTRAINT_NAME = ?
                   AND CONSTRAINT_TYPE = 'CHECK'
                 LIMIT 1",
                [$table, $name]
            );

            return $row !== null;
        }

        if ($driver === 'pgsql') {
            $row = DB::selectOne(
                "SELECT 1 AS ok FROM information_schema.TABLE_CONSTRAINTS
                 WHERE TABLE_SCHEMA = current_schema()
                   AND TABLE_NAME = ?
                   AND CONSTRAINT_NAME = ?
                   AND CONSTRAINT_TYPE = 'CHECK'
                 LIMIT 1",
                [$table, $name]
            );

            return $row !== null;
        }

        return false;
    }

    public static function createTableIfNotExists(string $table, callable $definition): void
    {
        if (! Schema::hasTable($table)) {
            Schema::create($table, $definition);
        }
    }

    public static function ensureColumn(string $table, string $column, callable $definition): void
    {
        if (Schema::hasTable($table) && ! Schema::hasColumn($table, $column)) {
            Schema::table($table, $definition);
        }
    }

    public static function dropColumnsIfExist(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $existing = array_values(array_filter(
            $columns,
            fn (string $col): bool => Schema::hasColumn($table, $col)
        ));

        if ($existing === []) {
            return;
        }

        foreach ($existing as $col) {
            self::dropForeignKeyForColumnIfExists($table, $col);
            self::dropIndexesReferencingColumn($table, $col);
        }

        Schema::table($table, function (Blueprint $blueprint) use ($existing): void {
            $blueprint->dropColumn($existing);
        });
    }

    /**
     * Execute a migration step with rich contextual diagnostics if any DB error occurs.
     * Never suppresses errors or leaks sensitive credentials.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function runStep(
        string $migrationFile,
        string $table,
        string $operation,
        callable $callback,
        bool $priorStepsCommitted = false,
    ): mixed {
        try {
            return $callback();
        } catch (Throwable $e) {
            $driver = self::driver();
            $version = self::serverVersion();
            $migrationName = basename($migrationFile);
            $commitNote = $priorStepsCommitted
                ? 'Earlier DDL/DML steps in this migration may already have auto-committed in MySQL/MariaDB.'
                : 'Failure occurred during initial step of this migration.';

            $message = sprintf(
                '[Migration Error] File: %s | Driver: %s (%s) | Table: %s | Operation: %s | Recovery Note: %s | Original DB Error: %s',
                $migrationName,
                $driver,
                $version,
                $table,
                $operation,
                $commitNote,
                $e->getMessage()
            );

            throw new RuntimeException($message, (int) $e->getCode(), $e);
        }
    }
}
