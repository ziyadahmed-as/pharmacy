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

        MigrationHelper::runStep($file, 'categories', 'add parent_category_id and is_active', function (): void {
            MigrationHelper::ensureForeignColumn(
                table: 'categories',
                column: 'parent_category_id',
                referencedTable: 'categories',
                addColumnCallback: fn (Blueprint $t) => $t->foreignId('parent_category_id')->nullable()->after('name')->constrained('categories')->nullOnDelete(),
                restrictOnDelete: false,
                nullOnDelete: true,
            );
            MigrationHelper::ensureColumn('categories', 'is_active', fn (Blueprint $t) => $t->boolean('is_active')->default(true)->after('description'));
        });

        MigrationHelper::runStep($file, 'products', 'add product_code, is_cold_chain, and min_shelf_life_days', function (): void {
            MigrationHelper::ensureColumn('products', 'product_code', fn (Blueprint $t) => $t->string('product_code', 40)->nullable()->unique()->after('id'));
            MigrationHelper::ensureColumn('products', 'is_cold_chain', fn (Blueprint $t) => $t->boolean('is_cold_chain')->default(false)->after('storage_condition'));
            MigrationHelper::ensureColumn('products', 'min_shelf_life_days', fn (Blueprint $t) => $t->unsignedInteger('min_shelf_life_days')->nullable()->after('loose_allowed'));
        }, true);

        MigrationHelper::runStep($file, 'drug_information', 'create drug_information table', function (): void {
            MigrationHelper::createTableIfNotExists('drug_information', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->unique()->constrained('products')->cascadeOnDelete();
                $table->text('indications')->nullable();
                $table->text('dosage_guidance')->nullable();
                $table->text('side_effects')->nullable();
                $table->text('contraindications')->nullable();
                $table->text('interactions')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }, true);

        MigrationHelper::runStep($file, 'product_substitutes', 'create product_substitutes table', function (): void {
            MigrationHelper::createTableIfNotExists('product_substitutes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('substitute_product_id')->constrained('products')->cascadeOnDelete();
                $table->string('note', 255)->nullable();
                $table->timestamps();

                $table->unique(['product_id', 'substitute_product_id']);
            });
        }, true);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_substitutes');
        Schema::dropIfExists('drug_information');
        MigrationHelper::dropColumnsIfExist('products', ['product_code', 'is_cold_chain', 'min_shelf_life_days']);
        MigrationHelper::dropColumnsIfExist('categories', ['parent_category_id', 'is_active']);
    }
};
