<?php

use App\Support\AppendOnly;
use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;
        $completedAny = Schema::hasTable('storage_locations') || Schema::hasColumn('batch_stocks', 'location_id');

        // 1. Create storage_locations table (idempotent)
        MigrationHelper::runStep($file, 'storage_locations', 'create storage_locations table & CHECK constraint', function (): void {
            MigrationHelper::createTableIfNotExists('storage_locations', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->string('type'); // shelf, fridge, controlled-cabinet, quarantine, dispensary
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            AppendOnly::addCheckConstraint(
                'storage_locations',
                'chk_storage_locations_type',
                "type IN ('shelf', 'fridge', 'controlled-cabinet', 'quarantine', 'dispensary')",
                "NEW.type IN ('shelf', 'fridge', 'controlled-cabinet', 'quarantine', 'dispensary')"
            );
        }, $completedAny);

        // 2. Ensure default locations exist (idempotent)
        $defaultLocations = [
            'DISP-MAIN' => ['name' => 'Main Dispensary Shelf', 'type' => 'dispensary'],
            'SHELF-GEN' => ['name' => 'General Shelf', 'type' => 'shelf'],
            'FRIDGE-MAIN' => ['name' => 'Main Refrigerator', 'type' => 'fridge'],
            'SAFE-MAIN' => ['name' => 'Controlled Drug Cabinet', 'type' => 'controlled-cabinet'],
            'QUAR-MAIN' => ['name' => 'Quarantine Area', 'type' => 'quarantine'],
        ];

        MigrationHelper::runStep($file, 'storage_locations', 'seed default storage locations', function () use ($defaultLocations): void {
            foreach ($defaultLocations as $code => $data) {
                DB::table('storage_locations')->insertOrIgnore([
                    'code' => $code,
                    'name' => $data['name'],
                    'type' => $data['type'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }, true);

        $defaultDispId = DB::table('storage_locations')->where('code', 'DISP-MAIN')->value('id');
        $defaultQuarId = DB::table('storage_locations')->where('code', 'QUAR-MAIN')->value('id');

        // 3. Ensure batch_stocks.location_id column + FK exist
        MigrationHelper::runStep($file, 'batch_stocks', 'add location_id column and foreign key', function (): void {
            MigrationHelper::ensureForeignColumn(
                table: 'batch_stocks',
                column: 'location_id',
                referencedTable: 'storage_locations',
                addColumnCallback: function (Blueprint $table): void {
                    $table->foreignId('location_id')
                        ->nullable()
                        ->after('batch_id')
                        ->constrained('storage_locations')
                        ->restrictOnDelete();
                },
                restrictOnDelete: true,
            );
        }, true);

        // 4. Migrate existing text values from batch_stocks.location (if column still exists)
        MigrationHelper::runStep($file, 'batch_stocks', 'migrate legacy location text values to storage_locations', function () use ($defaultDispId, $defaultQuarId): void {
            if (Schema::hasColumn('batch_stocks', 'location')) {
                $existingLocations = DB::table('batch_stocks')
                    ->whereNotNull('location')
                    ->where('location', '!=', '')
                    ->whereNull('location_id')
                    ->distinct()
                    ->pluck('location');

                foreach ($existingLocations as $locText) {
                    $locId = DB::table('storage_locations')->where('name', $locText)->value('id');

                    if (! $locId) {
                        $slugCode = strtoupper(Str::slug(substr((string) $locText, 0, 20)));
                        if ($slugCode === '') {
                            $slugCode = 'LOC-'.strtoupper(Str::random(6));
                        }
                        $baseCode = $slugCode;
                        $counter = 1;
                        while (DB::table('storage_locations')->where('code', $slugCode)->exists()) {
                            $slugCode = substr($baseCode, 0, 15).'-'.$counter;
                            $counter++;
                        }

                        $locId = DB::table('storage_locations')->insertGetId([
                            'code' => $slugCode,
                            'name' => $locText,
                            'type' => 'shelf',
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('batch_stocks')
                        ->where('location', $locText)
                        ->whereNull('location_id')
                        ->update(['location_id' => $locId]);
                }
            }

            if ($defaultQuarId) {
                DB::table('batch_stocks')
                    ->whereNull('location_id')
                    ->where('status', 'quarantine')
                    ->update(['location_id' => $defaultQuarId]);
            }

            if ($defaultDispId) {
                DB::table('batch_stocks')
                    ->whereNull('location_id')
                    ->update(['location_id' => $defaultDispId]);
            }
        }, true);

        // 5. Replace unique index and safely drop legacy 'location' column on batch_stocks.
        //    CRITICAL FOR MARIADB: Ensure the replacement composite unique index (starting with batch_id)
        //    and FK support exist BEFORE dropping the old unique index referencing 'location'.
        MigrationHelper::runStep($file, 'batch_stocks', 'replace legacy location unique index and drop location column', function (): void {
            MigrationHelper::ensureIndex(
                'batch_stocks',
                ['batch_id', 'status', 'location_id'],
                'batch_stocks_batch_id_status_location_id_unique',
                true
            );

            if (Schema::hasColumn('batch_stocks', 'location')) {
                MigrationHelper::dropIndexesReferencingColumn(
                    'batch_stocks',
                    'location',
                    ['batch_stocks_batch_id_status_location_id_unique']
                );

                Schema::table('batch_stocks', function (Blueprint $table): void {
                    $table->dropColumn('location');
                });
            }
        }, true);

        // 6. Add location_id to stock_movements (with backfill)
        MigrationHelper::runStep($file, 'stock_movements', 'add location_id column and backfill default location', function () use ($defaultDispId): void {
            MigrationHelper::ensureForeignColumn(
                table: 'stock_movements',
                column: 'location_id',
                referencedTable: 'storage_locations',
                addColumnCallback: function (Blueprint $table): void {
                    $table->foreignId('location_id')
                        ->nullable()
                        ->after('batch_id')
                        ->constrained('storage_locations')
                        ->restrictOnDelete();
                },
                restrictOnDelete: true,
            );

            if ($defaultDispId && DB::table('stock_movements')->whereNull('location_id')->exists()) {
                AppendOnly::withoutTriggers('stock_movements', function () use ($defaultDispId): void {
                    DB::table('stock_movements')
                        ->whereNull('location_id')
                        ->update(['location_id' => $defaultDispId]);
                });
            }
        }, true);

        // 7. Update stock_movements CHECK constraints and re-apply immutability triggers
        MigrationHelper::runStep($file, 'stock_movements', 'update CHECK constraints and re-apply immutability triggers', function (): void {
            AppendOnly::addCheckConstraint(
                'stock_movements',
                'chk_stock_movements_type',
                "type IN ('receipt', 'sale', 'sale_void', 'return', 'quarantine', 'adjustment', 'disposal', 'supplier_return', 'return_from_customer', 'return_quarantine', 'reversal', 'transfer')",
                "NEW.type IN ('receipt', 'sale', 'sale_void', 'return', 'quarantine', 'adjustment', 'disposal', 'supplier_return', 'return_from_customer', 'return_quarantine', 'reversal', 'transfer')"
            );
            AppendOnly::addCheckConstraint(
                'stock_movements',
                'chk_stock_movements_stock_status',
                "stock_status IN ('sellable', 'quarantine')",
                "NEW.stock_status IN ('sellable', 'quarantine')"
            );

            AppendOnly::addCheckConstraint('batch_stocks', 'chk_batch_stocks_quantity', 'quantity >= 0', 'NEW.quantity >= 0');
            AppendOnly::addCheckConstraint('batch_stocks', 'chk_batch_stocks_status', "status IN ('sellable', 'quarantine')", "NEW.status IN ('sellable', 'quarantine')");
            AppendOnly::create('stock_movements', blockUpdate: true, blockDelete: true);
        }, true);

        // 8. Add location_id to stock_receipt_lines
        MigrationHelper::runStep($file, 'stock_receipt_lines', 'add location_id column and foreign key', function (): void {
            MigrationHelper::ensureForeignColumn(
                table: 'stock_receipt_lines',
                column: 'location_id',
                referencedTable: 'storage_locations',
                addColumnCallback: function (Blueprint $table): void {
                    $table->foreignId('location_id')
                        ->nullable()
                        ->after('product_id')
                        ->constrained('storage_locations')
                        ->restrictOnDelete();
                },
                restrictOnDelete: true,
            );
        }, true);
    }

    public function down(): void
    {
        if (Schema::hasTable('stock_receipt_lines') && Schema::hasColumn('stock_receipt_lines', 'location_id')) {
            MigrationHelper::dropColumnsIfExist('stock_receipt_lines', ['location_id']);
        }

        AppendOnly::addCheckConstraint(
            'stock_movements',
            'chk_stock_movements_type',
            "type IN ('receipt', 'sale', 'sale_void', 'return', 'quarantine', 'adjustment', 'disposal', 'supplier_return', 'return_from_customer', 'return_quarantine', 'reversal')",
            "NEW.type IN ('receipt', 'sale', 'sale_void', 'return', 'quarantine', 'adjustment', 'disposal', 'supplier_return', 'return_from_customer', 'return_quarantine', 'reversal')"
        );

        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'location_id')) {
            MigrationHelper::dropColumnsIfExist('stock_movements', ['location_id']);
        }

        if (Schema::hasTable('batch_stocks')) {
            MigrationHelper::ensureColumn('batch_stocks', 'location', function (Blueprint $table): void {
                $table->string('location')->nullable()->after('batch_id');
            });

            if (Schema::hasColumn('batch_stocks', 'location_id')) {
                MigrationHelper::dropColumnsIfExist('batch_stocks', ['location_id']);
            }
        }

        if (Schema::hasTable('storage_locations')) {
            AppendOnly::dropCheckConstraint('storage_locations', 'chk_storage_locations_type');
            Schema::dropIfExists('storage_locations');
        }
    }
};
