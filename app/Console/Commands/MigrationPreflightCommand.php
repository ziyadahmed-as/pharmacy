<?php

namespace App\Console\Commands;

use App\Support\MigrationHelper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Non-destructive pre-flight & recovery diagnostic command for production
 * cPanel / MariaDB / MySQL / SQLite deployments.
 *
 * Inspects database engine & version, migrations table status, pending migrations,
 * and partial-execution artifacts without modifying schema or exposing credentials.
 */
class MigrationPreflightCommand extends Command
{
    protected $signature = 'pms:migration-check
                            {--strict : Exit non-zero if pending migrations or partial schema states are detected}
                            {--json : Output machine-readable JSON diagnostics}';

    protected $description = 'Inspect database compatibility, pending migrations, and partial-migration recovery state';

    public function handle(): int
    {
        $report = [
            'status' => 'ok',
            'connection' => config('database.default'),
            'driver' => null,
            'server_version' => null,
            'is_mariadb' => false,
            'sql_mode' => null,
            'migrations_table_exists' => false,
            'ran_count' => 0,
            'pending_count' => 0,
            'pending_migrations' => [],
            'partial_states' => [],
            'warnings' => [],
            'errors' => [],
        ];

        try {
            DB::connection()->getPdo();
            $report['driver'] = MigrationHelper::driver();
            $report['server_version'] = MigrationHelper::serverVersion();
            $report['is_mariadb'] = MigrationHelper::isMariaDb();

            if (in_array($report['driver'], ['mysql', 'mariadb'], true)) {
                $modeRow = DB::selectOne('SELECT @@sql_mode AS sql_mode');
                $report['sql_mode'] = (string) ($modeRow->sql_mode ?? '');
            }
        } catch (Throwable $e) {
            $report['status'] = 'error';
            $report['errors'][] = 'Database connection failed: '.$this->sanitizeError($e->getMessage());

            return $this->renderReport($report, self::FAILURE);
        }

        // Compare migration files against recorded batches
        $migrator = app('migrator');
        $migrator->setConnection((string) DB::getDefaultConnection());
        $files = $migrator->getMigrationFiles(database_path('migrations'));

        $ran = [];
        if (Schema::hasTable(config('database.migrations.table', 'migrations'))) {
            $report['migrations_table_exists'] = true;
            $ran = $migrator->getRepository()->getRan();
        }

        $pending = array_values(array_diff(array_keys($files), $ran));
        $report['ran_count'] = count($ran);
        $report['pending_count'] = count($pending);
        $report['pending_migrations'] = $pending;

        // Detect common partial-execution states cleanly (read-only)
        $this->inspectPartialStates($pending, $report);

        if (! empty($report['partial_states'])) {
            $report['status'] = 'recovery_needed';
            $report['warnings'][] = 'Partially executed migration artifacts detected. Re-running `php artisan migrate --force` is safe and will recover without dropping data.';
        } elseif ($report['pending_count'] > 0) {
            $report['status'] = 'pending';
        }

        $exitCode = self::SUCCESS;
        if (! empty($report['errors'])) {
            $exitCode = self::FAILURE;
        } elseif ($this->option('strict') && ($report['pending_count'] > 0 || ! empty($report['partial_states']))) {
            $exitCode = self::FAILURE;
        }

        return $this->renderReport($report, $exitCode);
    }

    /**
     * @param  list<string>  $pending
     * @param  array<string, mixed>  $report
     */
    private function inspectPartialStates(array $pending, array &$report): void
    {
        $pendingSet = array_flip($pending);

        // 1. Storage locations partial migration (the classic MariaDB 1072/1553 case)
        if (isset($pendingSet['2026_11_15_000003_create_storage_locations_table'])) {
            $artifacts = [];
            if (Schema::hasTable('storage_locations')) {
                $artifacts[] = 'storage_locations table already exists';
            }
            if (Schema::hasTable('batch_stocks') && Schema::hasColumn('batch_stocks', 'location_id')) {
                $artifacts[] = 'batch_stocks.location_id already exists';
            }
            if (Schema::hasTable('batch_stocks') && Schema::hasColumn('batch_stocks', 'location')) {
                $artifacts[] = 'legacy batch_stocks.location column still present';
            }
            if (! empty($artifacts)) {
                $report['partial_states'][] = [
                    'migration' => '2026_11_15_000003_create_storage_locations_table',
                    'artifacts' => $artifacts,
                    'recovery' => 'Safe to re-run via `php artisan migrate --force`. Idempotent helper will preserve existing locations & stock, swap FK-backing index before dropping legacy location column, and complete remaining steps.',
                ];
            }
        }

        // 2. Check legacy text location leftover even after migration recorded
        if (Schema::hasTable('batch_stocks')
            && Schema::hasColumn('batch_stocks', 'location_id')
            && Schema::hasColumn('batch_stocks', 'location')
            && ! isset($pendingSet['2026_11_15_000003_create_storage_locations_table'])) {
            $report['warnings'][] = 'batch_stocks contains both location and location_id even though 2026_11_15_000003 is marked ran.';
        }

        // 3. Check 2026_11_15_000001 partial state
        if (isset($pendingSet['2026_11_15_000001_enforce_database_immutability_and_constraints'])
            && Schema::hasTable('audit_logs')) {
            $hasTrigger = false;
            $driver = $report['driver'];
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $row = DB::selectOne("SHOW TRIGGERS LIKE 'audit_logs'");
                $hasTrigger = $row !== null;
            } elseif ($driver === 'sqlite') {
                $row = DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'trigger' AND tbl_name = 'audit_logs' LIMIT 1");
                $hasTrigger = $row !== null;
            }
            if ($hasTrigger) {
                $report['partial_states'][] = [
                    'migration' => '2026_11_15_000001_enforce_database_immutability_and_constraints',
                    'artifacts' => ['audit_logs append-only triggers already installed'],
                    'recovery' => 'Safe to re-run via `php artisan migrate --force`. Constraints and triggers are recreated idempotently.',
                ];
            }
        }

        // 4. Check later tables/columns already present while migration pending
        $tableChecks = [
            '2026_11_15_000004_create_prescribers_table' => 'prescribers',
            '2026_11_15_000005_create_recalls_and_recall_batches_tables' => 'recalls',
            '2026_11_15_000006_create_sale_voids_and_receipt_print_logs_tables' => 'sale_voids',
            '2026_11_15_000007_create_payment_methods_and_expense_categories_tables' => 'payment_methods',
            '2026_11_15_000008_create_staff_documents_and_sales_targets_tables' => 'staff_documents',
            '2026_12_16_000001_create_staff_shift_variances_tables' => 'staff_shift_variances',
        ];

        foreach ($tableChecks as $migrationName => $tableName) {
            if (isset($pendingSet[$migrationName]) && Schema::hasTable($tableName)) {
                $report['partial_states'][] = [
                    'migration' => $migrationName,
                    'artifacts' => ["{$tableName} table already exists"],
                    'recovery' => 'Safe to re-run via `php artisan migrate --force`.',
                ];
            }
        }

        // 5. Detect schema drift where a migration is marked ran, yet expected columns are missing
        $columnDriftChecks = [
            '2026_11_17_000003_add_unit_cost_to_sale_lines' => ['sale_lines', 'unit_cost'],
            '2026_11_17_000005_add_quantity_on_hand_to_batches' => ['batches', 'quantity_on_hand'],
            '2026_11_21_000001_extend_pharma_product_model' => ['products', 'prescription_required'],
            '2026_12_06_114120_add_image_columns_to_products_table' => ['products', 'image_path'],
            '2026_12_06_115837_add_batch_columns_to_sale_lines_table' => ['sale_lines', 'batch_no'],
            '2026_12_10_000001_add_batch_selling_price_and_denorm_batch_no' => ['batches', 'selling_price'],
            '2026_12_10_000002_add_clinical_and_stock_fields_to_prescription_lines' => ['sale_lines', 'prescription_line_id'],
        ];

        foreach ($columnDriftChecks as $migrationName => [$table, $column]) {
            if (! isset($pendingSet[$migrationName])
                && Schema::hasTable($table)
                && ! Schema::hasColumn($table, $column)) {
                $report['warnings'][] = "Schema drift: {$table}.{$column} is missing even though {$migrationName} is marked ran.";
            }
        }
    }

    /**
     * Strip any connection strings / credentials if a driver exception includes them.
     */
    private function sanitizeError(string $message): string
    {
        return (string) preg_replace('/password\s*=\s*[^\s;]+/i', 'password=***', $message);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function renderReport(array $report, int $exitCode): int
    {
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $exitCode;
        }

        $this->components->twoColumnDetail('Connection', (string) $report['connection']);
        $this->components->twoColumnDetail('Driver', (string) ($report['driver'] ?? 'unknown'));
        $this->components->twoColumnDetail('Server Version', (string) ($report['server_version'] ?? 'unknown'));
        $this->components->twoColumnDetail('MariaDB Detected', $report['is_mariadb'] ? 'Yes' : 'No');
        if ($report['sql_mode'] !== null) {
            $this->components->twoColumnDetail('SQL Mode', $report['sql_mode'] ?: '(empty)');
        }
        $this->components->twoColumnDetail('Migrations Table', $report['migrations_table_exists'] ? 'Present' : 'Not yet created');
        $this->components->twoColumnDetail('Ran / Pending', "{$report['ran_count']} ran / {$report['pending_count']} pending");
        $this->components->twoColumnDetail('Overall Status', strtoupper((string) $report['status']));

        foreach ($report['partial_states'] as $state) {
            $this->warn("Partial state for {$state['migration']}: ".implode(', ', $state['artifacts']));
            $this->line("  Recovery: {$state['recovery']}");
        }

        foreach ($report['warnings'] as $warning) {
            $this->warn($warning);
        }

        foreach ($report['errors'] as $error) {
            $this->error($error);
        }

        return $exitCode;
    }
}
