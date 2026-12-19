<?php

use App\Support\AppendOnly;
use App\Support\MigrationHelper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Helper to create a clean isolated file-backed SQLite connection for migration
 * lifecycle tests without disturbing Pest's RefreshDatabase transaction.
 *
 * @return array{path: string, previousDefault: string}
 */
function withIsolatedSqliteConnection(): array
{
    $previousDefault = (string) config('database.default');
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pms_mig_test_'.uniqid('', true).'.sqlite';
    touch($path);

    Config::set('database.connections.mig_isolated', [
        'driver' => 'sqlite',
        'database' => $path,
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]);
    DB::purge('mig_isolated');
    DB::setDefaultConnection('mig_isolated');

    return ['path' => $path, 'previousDefault' => $previousDefault];
}

function restoreIsolatedSqliteConnection(array $state): void
{
    DB::disconnect('mig_isolated');
    DB::purge('mig_isolated');
    DB::setDefaultConnection($state['previousDefault']);

    if (is_file($state['path'])) {
        @unlink($state['path']);
    }
}

/**
 * Run migrations up to and including a specific migration filename.
 */
function migrateUpTo(string $targetMigration): void
{
    $migrator = app('migrator');
    $migrator->setConnection(DB::getDefaultConnection());
    $files = $migrator->getMigrationFiles(database_path('migrations'));
    $migrator->getRepository()->createRepository();

    $batch = 1;
    foreach ($files as $name => $path) {
        $migration = require $path;
        $migration->up();
        $migrator->getRepository()->log($name, $batch);

        if ($name === $targetMigration) {
            break;
        }
    }
}

it('runs all migrations cleanly on a fresh database and passes repeatability and preflight checks', function () {
    $state = withIsolatedSqliteConnection();

    try {
        $exit = Artisan::call('migrate', ['--force' => true]);
        expect($exit)->toBe(0);

        expect(Schema::hasTable('storage_locations'))->toBeTrue();
        expect(Schema::hasColumn('batch_stocks', 'location_id'))->toBeTrue();
        expect(Schema::hasColumn('batch_stocks', 'location'))->toBeFalse();
        expect(Schema::hasTable('prescribers'))->toBeTrue();
        expect(Schema::hasTable('staff_shift_variances'))->toBeTrue();
        expect(Schema::hasColumn('users', 'account_status'))->toBeTrue();

        // Repeatability: second run reports nothing pending and exits 0
        $repeatExit = Artisan::call('migrate', ['--force' => true]);
        expect($repeatExit)->toBe(0);
        expect(Artisan::output())->toContain('Nothing to migrate');

        // Preflight diagnostic command passes cleanly with zero pending & zero partial states
        $preflightExit = Artisan::call('pms:migration-check', ['--strict' => true, '--json' => true]);
        expect($preflightExit)->toBe(0);

        $json = json_decode(Artisan::output(), true);
        expect($json)->toBeArray();
        expect($json['status'])->toBe('ok');
        expect($json['pending_count'])->toBe(0);
        expect($json['partial_states'])->toBe([]);
    } finally {
        restoreIsolatedSqliteConnection($state);
    }
});

it('recovers cleanly from a partial execution of 2026_11_15_000003_create_storage_locations_table without losing existing stock data', function () {
    $state = withIsolatedSqliteConnection();

    try {
        // 1. Migrate cleanly up to the migration right before storage_locations
        migrateUpTo('2026_11_15_000002_create_document_sequence_records');

        // 2. Seed realistic existing pharmacy data (user, product, receipt, batch, batch_stocks with legacy location text, stock_movement)
        $now = now()->toDateTimeString();
        $userId = DB::table('users')->insertGetId([
            'name' => 'Test Owner',
            'username' => 'owner_test',
            'email' => 'owner@test.local',
            'password' => bcrypt('password'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $productId = DB::table('products')->insertGetId([
            'brand' => 'Amoxicilin',
            'generic_name' => 'Amoxicillin',
            'strength' => '500mg',
            'dosage_form' => 'Capsule',
            'classification' => 'rx',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $receiptId = DB::table('stock_receipts')->insertGetId([
            'reference' => 'REC-TEST-0001',
            'supplier_name' => 'EthioPharma',
            'receipt_date' => now()->toDateString(),
            'status' => 'posted',
            'idempotency_key' => 'test-key-0001',
            'created_by' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $batchId = DB::table('batches')->insertGetId([
            'product_id' => $productId,
            'batch_no' => 'BATCH-001',
            'expiry_date' => now()->addMonths(12)->toDateString(),
            'unit_cost' => 5000,
            'supplier_name' => 'EthioPharma',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $batchStockId = DB::table('batch_stocks')->insertGetId([
            'batch_id' => $batchId,
            'status' => 'sellable',
            'location' => 'Shelf A1',
            'quantity' => 120,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $movementId = DB::table('stock_movements')->insertGetId([
            'batch_id' => $batchId,
            'type' => 'receipt',
            'stock_status' => 'sellable',
            'quantity' => 120,
            'balance_after' => 120,
            'source_type' => 'StockReceipt',
            'source_id' => $receiptId,
            'user_id' => $userId,
            'created_at' => $now,
        ]);

        // 3. Simulate partial failure of 2026_11_15_000003:
        //    - storage_locations exists & has default rows + custom partial row
        //    - batch_stocks.location_id exists & some stock already linked
        //    - legacy batch_stocks.location and its unique index STILL exist
        //    - migration is NOT recorded in migrations table
        Schema::create('storage_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 32)->unique();
            $table->string('type', 32)->default('shelf');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $shelfId = DB::table('storage_locations')->insertGetId([
            'name' => 'Main Shelf',
            'code' => 'MAIN',
            'type' => 'shelf',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Schema::table('batch_stocks', function (Blueprint $table) {
            $table->unsignedBigInteger('location_id')->nullable()->after('status');
        });

        // Partially backfill batch_stocks.location_id for half or none; verify it preserves what's already valid or creates location for 'Shelf A1'
        expect(Schema::hasColumn('batch_stocks', 'location'))->toBeTrue();
        expect(Schema::hasColumn('batch_stocks', 'location_id'))->toBeTrue();

        // Preflight should flag partial state cleanly before recovery
        $preCheckExit = Artisan::call('pms:migration-check', ['--strict' => true, '--json' => true]);
        expect($preCheckExit)->toBe(1);
        $preJson = json_decode(Artisan::output(), true);
        expect($preJson['status'])->toBe('recovery_needed');
        expect(collect($preJson['partial_states'])->pluck('migration')->all())
            ->toContain('2026_11_15_000003_create_storage_locations_table');

        // 4. Re-run php artisan migrate --force (must recover and finish all remaining migrations)
        $migrateExit = Artisan::call('migrate', ['--force' => true]);
        expect($migrateExit)->toBe(0);

        // 5. Verify schema state & 100% data preservation
        expect(Schema::hasColumn('batch_stocks', 'location'))->toBeFalse();
        expect(Schema::hasColumn('batch_stocks', 'location_id'))->toBeTrue();
        expect(MigrationHelper::findIndexByColumns('batch_stocks', ['batch_id', 'status', 'location_id'], true))
            ->not->toBeNull();

        $stock = DB::table('batch_stocks')->where('id', $batchStockId)->first();
        expect($stock)->not->toBeNull();
        expect((int) $stock->quantity)->toBe(120);
        expect((int) $stock->location_id)->toBeGreaterThan(0);

        $loc = DB::table('storage_locations')->where('id', $stock->location_id)->first();
        expect($loc)->not->toBeNull();
        expect($loc->name)->toBe('Shelf A1');

        // Verify AppendOnly triggers did NOT block migration backfill of stock_movements.location_id AND remain active afterwards
        $defaultDispId = (int) DB::table('storage_locations')->where('code', 'DISP-MAIN')->value('id');
        $movement = DB::table('stock_movements')->where('id', $movementId)->first();
        expect($defaultDispId)->toBeGreaterThan(0);
        expect((int) $movement->location_id)->toBe($defaultDispId);

        expect(fn () => DB::table('stock_movements')->where('id', $movementId)->delete())
            ->toThrow(Throwable::class);

        // Verify preflight now passes
        expect(Artisan::call('pms:migration-check', ['--strict' => true]))->toBe(0);
    } finally {
        restoreIsolatedSqliteConnection($state);
    }
});

it('recovers cleanly when multi-step tables or columns were partially created before recording in migrations', function () {
    $state = withIsolatedSqliteConnection();

    try {
        migrateUpTo('2026_11_15_000004_create_prescribers_table');

        // Simulate partial crash inside 2026_11_15_000005 (recalls exists, recall_batches missing)
        Schema::create('recalls', function (Blueprint $table) {
            $table->id();
            $table->string('recall_reference', 64)->unique();
            $table->string('title');
            $table->string('source', 120);
            $table->string('severity', 32)->default('high');
            $table->text('reason')->nullable();
            $table->date('recall_date');
            $table->string('status', 32)->default('active');
            $table->unsignedBigInteger('initiated_by');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        // Also simulate partial crash inside 2026_12_16_000001 (staff_shift_variances exists, settlements missing)
        Schema::create('staff_shift_variances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shift_id')->unique();
            $table->unsignedBigInteger('user_id');
            $table->bigInteger('expected_cash')->default(0);
            $table->bigInteger('actual_cash')->default(0);
            $table->bigInteger('variance_amount')->default(0);
            $table->bigInteger('settled_amount')->default(0);
            $table->bigInteger('remaining_amount')->default(0);
            $table->string('variance_type', 20)->default('shortage');
            $table->string('status', 32)->default('outstanding');
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $exit = Artisan::call('migrate', ['--force' => true]);
        expect($exit)->toBe(0);

        expect(Schema::hasTable('recall_batches'))->toBeTrue();
        expect(Schema::hasTable('staff_shift_variance_settlements'))->toBeTrue();
        expect(Schema::hasColumn('staff_shift_variances', 'audit_reference'))->toBeTrue();
    } finally {
        restoreIsolatedSqliteConnection($state);
    }
});

it('surfaces detailed non-sensitive diagnostic context when a migration step fails', function () {
    $caught = null;

    try {
        MigrationHelper::runStep(
            '2026_11_15_000003_create_storage_locations_table.php',
            'batch_stocks',
            'drop legacy location column',
            function () {
                throw new RuntimeException('Simulated DB error: SQLSTATE[42000]: 1072 Key column location does not exist');
            },
            priorStepsCommitted: true
        );
    } catch (RuntimeException $e) {
        $caught = $e;
    }

    expect($caught)->not->toBeNull();
    expect($caught->getMessage())->toContain('2026_11_15_000003_create_storage_locations_table.php');
    expect($caught->getMessage())->toContain('batch_stocks');
    expect($caught->getMessage())->toContain('drop legacy location column');
    expect($caught->getMessage())->toContain('Previous DDL steps in this migration may already be committed');
    expect($caught->getMessage())->toContain('Simulated DB error');
});
