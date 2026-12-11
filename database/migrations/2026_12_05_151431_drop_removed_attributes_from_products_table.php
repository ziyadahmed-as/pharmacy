<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Drop indexes and foreign keys that reference the columns being removed ──
        // Without dropping these first, SQLite (and MySQL) refuse the column drop.
        $dropIndex = function (string $indexName): void {
            try {
                Schema::table('products', function (Blueprint $table) use ($indexName): void {
                    $table->dropIndex($indexName);
                });
            } catch (\Throwable) {
                // Index may not exist on this schema — ignore.
            }
        };

        // Composite search index includes barcode
        $dropIndex('idx_products_search');
        // Unique constraint on the dropped barcode column
        $dropIndex('products_barcode_unique');
        // Index on the dropped atc_code column
        $dropIndex('idx_products_atc_code');
        // NOTE: therapeutic_class_id (FK) and idx_products_therapeutic_class_id are
        // intentionally RETAINED — only the legacy text column 'therapeutic_class' is dropped.

        // ── 2. Drop the removed attribute columns (if still present) ─────────
        // NOTE: min_level / reorder_level / max_level are RETAINED — they are
        // actively used by reorder planning (ReorderListQuery), Reports &
        // Analytics, and low-stock dashboard KPIs.
        $columns = array_values(array_filter(
            ['barcode', 'therapeutic_class', 'atc_code'],
            fn (string $col): bool => Schema::hasColumn('products', $col)
        ));

        if ($columns !== []) {
            Schema::table('products', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }

        // ── 3. Recreate the search index without the barcode column ─────────
        Schema::table('products', function (Blueprint $table): void {
            $table->index(['generic_name', 'brand', 'is_active'], 'idx_products_search');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'barcode')) {
                $table->string('barcode')->nullable();
            }
            if (! Schema::hasColumn('products', 'therapeutic_class')) {
                $table->string('therapeutic_class')->nullable();
            }
            if (! Schema::hasColumn('products', 'atc_code')) {
                $table->string('atc_code')->nullable();
            }
            if (! Schema::hasColumn('products', 'min_level')) {
                $table->unsignedInteger('min_level')->default(0);
            }
            if (! Schema::hasColumn('products', 'reorder_level')) {
                $table->unsignedInteger('reorder_level')->default(0);
            }
            if (! Schema::hasColumn('products', 'max_level')) {
                $table->unsignedInteger('max_level')->default(0);
            }
        });
    }
};
