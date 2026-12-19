<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        // 1. Drop indexes and referencing keys cleanly BEFORE dropping removed columns
        MigrationHelper::runStep($file, 'products', 'drop legacy barcode/atc indexes and removed columns', function (): void {
            MigrationHelper::dropIndexIfExists('products', 'idx_products_search');
            MigrationHelper::dropIndexIfExists('products', 'products_barcode_unique');
            MigrationHelper::dropIndexIfExists('products', 'idx_products_atc_code');

            MigrationHelper::dropColumnsIfExist('products', ['barcode', 'therapeutic_class', 'atc_code']);
        });

        // 2. Recreate the search index without the barcode column (idempotently)
        MigrationHelper::runStep($file, 'products', 'ensure idx_products_search index', function (): void {
            MigrationHelper::ensureIndex('products', ['generic_name', 'brand', 'is_active'], 'idx_products_search');
        }, true);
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
