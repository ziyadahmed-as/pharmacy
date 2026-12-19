<?php

use App\Support\AppendOnly;
use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        // 1. Add denormalised quantity columns idempotently
        MigrationHelper::runStep($file, 'batches', 'add quantity_on_hand and quarantine_qty columns', function (): void {
            MigrationHelper::ensureColumn('batches', 'quantity_on_hand', function (Blueprint $table): void {
                $table->unsignedInteger('quantity_on_hand')->default(0)->after('status');
            });
            MigrationHelper::ensureColumn('batches', 'quarantine_qty', function (Blueprint $table): void {
                $table->unsignedInteger('quarantine_qty')->default(0)->after('quantity_on_hand');
            });
        });

        // 2. Populate from existing batch_stocks rows
        MigrationHelper::runStep($file, 'batches', 'backfill quantity_on_hand and quarantine_qty from batch_stocks', function (): void {
            DB::statement("
                UPDATE batches
                SET quantity_on_hand = COALESCE((
                    SELECT SUM(batch_stocks.quantity)
                    FROM batch_stocks
                    WHERE batch_stocks.batch_id = batches.id
                      AND batch_stocks.status = 'sellable'
                ), 0),
                quarantine_qty = COALESCE((
                    SELECT SUM(batch_stocks.quantity)
                    FROM batch_stocks
                    WHERE batch_stocks.batch_id = batches.id
                      AND batch_stocks.status = 'quarantine'
                ), 0)
            ");
        }, true);

        // 3. CHECK constraints & index
        MigrationHelper::runStep($file, 'batches', 'add quantity CHECK constraints and composite index', function (): void {
            AppendOnly::addCheckConstraint(
                'batches',
                'chk_batches_quantity_on_hand',
                'quantity_on_hand >= 0',
                'NEW.quantity_on_hand >= 0'
            );
            AppendOnly::addCheckConstraint(
                'batches',
                'chk_batches_quarantine_qty',
                'quarantine_qty >= 0',
                'NEW.quarantine_qty >= 0'
            );

            MigrationHelper::ensureIndex('batches', ['product_id', 'quantity_on_hand', 'expiry_date'], 'idx_batches_product_qty_exp');
        }, true);

        // 4. Back-fill opening ledger rows for orphan batches that have stock without movements
        MigrationHelper::runStep($file, 'stock_movements', 'backfill opening stock movements for orphan batches', function (): void {
            $systemUserId = DB::table('users')->where('username', 'system')->value('id')
                ?? DB::table('users')->orderBy('id')->value('id');

            if (! $systemUserId) {
                return;
            }

            $defaultDispId = Schema::hasTable('storage_locations')
                ? DB::table('storage_locations')->where('code', 'DISP-MAIN')->value('id')
                : null;
            $hasLocationCol = Schema::hasColumn('stock_movements', 'location_id');
            $now = now()->toDateTimeString();

            $orphanBatches = DB::table('batches')
                ->where(function ($q): void {
                    $q->where('quantity_on_hand', '>', 0)->orWhere('quarantine_qty', '>', 0);
                })
                ->whereNotExists(function ($q): void {
                    $q->select(DB::raw(1))
                        ->from('stock_movements')
                        ->whereColumn('stock_movements.batch_id', 'batches.id');
                })
                ->get(['id', 'product_id', 'quantity_on_hand', 'quarantine_qty']);

            foreach ($orphanBatches as $batch) {
                if ($batch->quantity_on_hand > 0) {
                    $row = [
                        'batch_id'      => $batch->id,
                        'product_id'    => $batch->product_id,
                        'type'          => 'receipt',
                        'quantity'      => $batch->quantity_on_hand,
                        'balance_after' => $batch->quantity_on_hand,
                        'stock_status'  => 'sellable',
                        'source_type'   => 'App\Models\Batch',
                        'source_id'     => $batch->id,
                        'user_id'       => $systemUserId,
                        'description'   => 'Opening stock — migrated from batch_stocks',
                        'created_at'    => $now,
                    ];
                    if ($hasLocationCol && $defaultDispId) {
                        $row['location_id'] = $defaultDispId;
                    }
                    DB::table('stock_movements')->insert($row);
                }

                if ($batch->quarantine_qty > 0) {
                    $row = [
                        'batch_id'      => $batch->id,
                        'product_id'    => $batch->product_id,
                        'type'          => 'quarantine',
                        'quantity'      => $batch->quarantine_qty,
                        'balance_after' => $batch->quarantine_qty,
                        'stock_status'  => 'quarantine',
                        'source_type'   => 'App\Models\Batch',
                        'source_id'     => $batch->id,
                        'user_id'       => $systemUserId,
                        'description'   => 'Opening quarantine stock — migrated from batch_stocks',
                        'created_at'    => $now,
                    ];
                    if ($hasLocationCol && $defaultDispId) {
                        $row['location_id'] = $defaultDispId;
                    }
                    DB::table('stock_movements')->insert($row);
                }
            }
        }, true);
    }

    public function down(): void
    {
        MigrationHelper::dropIndexIfExists('batches', 'idx_batches_product_qty_exp');
        AppendOnly::dropCheckConstraint('batches', 'chk_batches_quarantine_qty');
        AppendOnly::dropCheckConstraint('batches', 'chk_batches_quantity_on_hand');
        MigrationHelper::dropColumnsIfExist('batches', ['quantity_on_hand', 'quarantine_qty']);
    }
};
