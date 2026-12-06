<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Batch-based inventory and reporting enhancements.
 *
 * Changes
 * -------
 * 1. batches.selling_price (nullable unsignedBigInt, santim)
 *    Optional per-batch selling price override.  When set, CompleteSale uses
 *    this in preference to the product-level price from product_prices.
 *    NULL means "use the product's current selling price" (existing behaviour).
 *
 * 2. sale_lines.batch_no (nullable varchar 100)
 *    Denormalised batch number at the moment of sale.  Avoids a JOIN to batches
 *    for every reporting query.  Populated by CompleteSale on every new line;
 *    NULL for lines created before this migration.
 *
 * 3. sale_lines.batch_expiry_date (nullable date)
 *    Denormalised expiry date at the moment of sale.  Useful for FEFO allocation
 *    reports without joining batches.
 *
 * 4. Performance indexes on sale_lines for new batch-level reports.
 *
 * Rules
 * -----
 * - All new columns are nullable → existing rows remain valid.
 * - No column is dropped or renamed.
 * - Back-fills batch_no and batch_expiry_date from the batches table for
 *   existing sale_lines where batch_id is set.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. batches.selling_price ─────────────────────────────────────────
        if (! Schema::hasColumn('batches', 'selling_price')) {
            Schema::table('batches', function (Blueprint $table) {
                // Per-batch selling price override in minor units (santim).
                // NULL = use product_prices table (default behaviour).
                $table->unsignedBigInteger('selling_price')
                    ->nullable()
                    ->after('unit_cost')
                    ->comment('Optional per-batch selling price in santim. NULL = use product price.');
            });
        }

        // ── 2 & 3. sale_lines denormalised batch fields ──────────────────────
        Schema::table('sale_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('sale_lines', 'batch_no')) {
                $table->string('batch_no', 100)
                    ->nullable()
                    ->after('batch_id')
                    ->comment('Denormalised batch number at time of sale.');
            }
            if (! Schema::hasColumn('sale_lines', 'batch_expiry_date')) {
                $table->date('batch_expiry_date')
                    ->nullable()
                    ->after('batch_no')
                    ->comment('Denormalised batch expiry date at time of sale.');
            }
        });

        // ── 4. Performance indexes ────────────────────────────────────────────
        // Index for batch-level reports: group by batch_id within a sale
        try {
            Schema::table('sale_lines', function (Blueprint $table) {
                $table->index(['batch_id', 'sale_id'], 'idx_sale_lines_batch_sale');
            });
        } catch (\Throwable) {
            // Index may already exist — ignore.
        }

        // ── 5. Back-fill denormalised columns for existing sale_lines ─────────
        // Cross-dialect UPDATE (works on SQLite, MySQL, and PostgreSQL):
        // correlated subqueries instead of UPDATE ... JOIN (MySQL-only syntax).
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
    }

    public function down(): void
    {
        // sale_lines
        try {
            Schema::table('sale_lines', function (Blueprint $table) {
                $table->dropIndex('idx_sale_lines_batch_sale');
            });
        } catch (\Throwable) {
            // Index may not exist — ignore.
        }

        Schema::table('sale_lines', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['batch_no', 'batch_expiry_date'],
                fn (string $c) => Schema::hasColumn('sale_lines', $c)
            ));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        // batches
        if (Schema::hasColumn('batches', 'selling_price')) {
            Schema::table('batches', function (Blueprint $table) {
                $table->dropColumn('selling_price');
            });
        }
    }
};
