<?php

use App\Support\AppendOnly;
use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Batch-based inventory and reporting enhancements.
 */
return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        // ── 1. batches.selling_price ─────────────────────────────────────────
        MigrationHelper::runStep($file, 'batches', 'add selling_price column', function (): void {
            MigrationHelper::ensureColumn('batches', 'selling_price', function (Blueprint $table): void {
                $table->unsignedBigInteger('selling_price')
                    ->nullable()
                    ->after('unit_cost')
                    ->comment('Optional per-batch selling price in santim. NULL = use product price.');
            });
        });

        // ── 2 & 3. sale_lines denormalised batch fields ──────────────────────
        MigrationHelper::runStep($file, 'sale_lines', 'add batch_no and batch_expiry_date columns', function (): void {
            MigrationHelper::ensureColumn('sale_lines', 'batch_no', function (Blueprint $table): void {
                $table->string('batch_no', 100)
                    ->nullable()
                    ->after('batch_id')
                    ->comment('Denormalised batch number at time of sale.');
            });

            MigrationHelper::ensureColumn('sale_lines', 'batch_expiry_date', function (Blueprint $table): void {
                $table->date('batch_expiry_date')
                    ->nullable()
                    ->after('batch_no')
                    ->comment('Denormalised batch expiry date at time of sale.');
            });
        }, true);

        // ── 4. Performance index ─────────────────────────────────────────────
        MigrationHelper::runStep($file, 'sale_lines', 'ensure idx_sale_lines_batch_sale index', function (): void {
            MigrationHelper::ensureIndex('sale_lines', ['batch_id', 'sale_id'], 'idx_sale_lines_batch_sale');
        }, true);

        // ── 5. Back-fill denormalised columns safely with trigger suspension ──
        MigrationHelper::runStep($file, 'sale_lines', 'backfill denormalised batch_no and batch_expiry_date', function (): void {
            $needsBackfill = DB::table('sale_lines')
                ->whereNotNull('batch_id')
                ->where(function ($q): void {
                    $q->whereNull('batch_no')->orWhereNull('batch_expiry_date');
                })
                ->exists();

            if ($needsBackfill) {
                AppendOnly::withoutTriggers('sale_lines', function (): void {
                    DB::statement("
                        UPDATE sale_lines
                        SET
                            batch_no = (
                                SELECT batches.batch_no
                                FROM batches
                                WHERE batches.id = sale_lines.batch_id
                            ),
                            batch_expiry_date = (
                                SELECT batches.expiry_date
                                FROM batches
                                WHERE batches.id = sale_lines.batch_id
                            )
                        WHERE batch_id IS NOT NULL
                          AND (batch_no IS NULL OR batch_expiry_date IS NULL)
                    ");
                });
            }
        }, true);
    }

    public function down(): void
    {
        MigrationHelper::dropIndexIfExists('sale_lines', 'idx_sale_lines_batch_sale');
        MigrationHelper::dropColumnsIfExist('sale_lines', ['batch_no', 'batch_expiry_date']);
        MigrationHelper::dropColumnsIfExist('batches', ['selling_price']);
    }
};
