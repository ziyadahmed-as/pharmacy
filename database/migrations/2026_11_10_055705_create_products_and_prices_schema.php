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

        MigrationHelper::runStep($file, 'categories', 'create categories table', function (): void {
            MigrationHelper::createTableIfNotExists('categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->unique();
                $table->string('description')->nullable();
                $table->timestamps();
            });
        });

        MigrationHelper::runStep($file, 'products', 'create products table', function (): void {
            MigrationHelper::createTableIfNotExists('products', function (Blueprint $table): void {
                $table->id();
                $table->string('brand', 150);
                $table->string('generic_name', 150);
                $table->string('strength', 60)->nullable();
                $table->string('dosage_form', 60)->nullable();
                $table->string('pack_size', 60)->nullable();
                $table->string('unit', 30)->default('piece');
                $table->string('manufacturer', 150)->nullable();
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->string('barcode', 100)->nullable()->unique();
                $table->string('storage_condition', 150)->nullable();
                $table->enum('classification', ['rx', 'otc', 'controlled', 'non_drug'])->default('otc');
                $table->boolean('loose_allowed')->default(false);
                $table->unsignedInteger('reorder_level')->default(0);
                $table->unsignedInteger('max_level')->default(0);
                $table->unsignedInteger('min_level')->default(0);
                $table->text('preferred_supplier_name')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['brand', 'strength', 'dosage_form', 'pack_size'], 'idx_products_duplicate_lookup');
                $table->index(['generic_name', 'brand', 'barcode', 'is_active'], 'idx_products_search');
            });
        }, true);

        MigrationHelper::runStep($file, 'product_units', 'create product_units table', function (): void {
            MigrationHelper::createTableIfNotExists('product_units', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('name');
                $table->unsignedInteger('factor')->default(1);
                $table->timestamps();

                $table->unique(['product_id', 'name']);
            });
        }, true);

        MigrationHelper::runStep($file, 'product_prices', 'create product_prices table', function (): void {
            MigrationHelper::createTableIfNotExists('product_prices', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('unit_id')->nullable()->constrained('product_units')->nullOnDelete();
                $table->unsignedInteger('price');
                $table->dateTime('effective_from');
                $table->string('reason');
                $table->foreignId('set_by')->constrained('users');
                $table->timestamp('created_at')->useCurrent();

                $table->index(['product_id', 'unit_id', 'effective_from'], 'idx_prices_resolver');
            });
        }, true);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_prices');
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
