<?php

use App\Support\AppendOnly;
use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends the data model per FR-1.1, FR-1.5, FR-2.1, FR-2.10:
 *  products, batches, stock_movements
 */
return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        // ------------------------------------------------------------------ //
        // 1. products: image and selling price                                //
        // ------------------------------------------------------------------ //
        MigrationHelper::runStep($file, 'products', 'add image, selling_price, and metadata columns', function (): void {
            Schema::table('products', function (Blueprint $table): void {
                if (! Schema::hasColumn('products', 'image_path')) {
                    $table->string('image_path', 500)->nullable()->after('is_active');
                }
                if (! Schema::hasColumn('products', 'thumbnail_path')) {
                    $table->string('thumbnail_path', 500)->nullable()->after('image_path');
                }
                if (! Schema::hasColumn('products', 'selling_price')) {
                    $table->unsignedBigInteger('selling_price')->nullable()->after('image_path')
                        ->comment('Unit selling price in minor units (santim). Must be > 0 when set.');
                }
                if (! Schema::hasColumn('products', 'product_code')) {
                    $table->string('product_code', 60)->nullable()->after('id');
                }
                if (! Schema::hasColumn('products', 'min_shelf_life_days')) {
                    $table->unsignedInteger('min_shelf_life_days')->nullable()->after('preferred_supplier_name');
                }
                if (! Schema::hasColumn('products', 'is_cold_chain')) {
                    $table->boolean('is_cold_chain')->default(false)->after('storage_condition');
                }
            });

            AppendOnly::addCheckConstraint(
                'products',
                'chk_products_selling_price',
                'selling_price IS NULL OR selling_price > 0',
                'NEW.selling_price IS NULL OR NEW.selling_price > 0'
            );
        });

        // ------------------------------------------------------------------ //
        // 2. batches: extra receipt fields + status                           //
        // ------------------------------------------------------------------ //
        MigrationHelper::runStep($file, 'batches', 'add delivery_note_no, registered_by, registered_at, status', function (): void {
            MigrationHelper::ensureColumn('batches', 'delivery_note_no', function (Blueprint $table): void {
                $table->string('delivery_note_no', 150)->nullable()->after('supplier_name');
            });

            MigrationHelper::ensureForeignColumn(
                table: 'batches',
                column: 'registered_by',
                referencedTable: 'users',
                addColumnCallback: function (Blueprint $table): void {
                    $table->foreignId('registered_by')
                        ->nullable()
                        ->after('delivery_note_no')
                        ->constrained('users')
                        ->restrictOnDelete();
                },
                restrictOnDelete: true,
            );

            MigrationHelper::ensureColumn('batches', 'registered_at', function (Blueprint $table): void {
                $table->timestamp('registered_at')->nullable()->after('registered_by');
            });

            MigrationHelper::ensureColumn('batches', 'status', function (Blueprint $table): void {
                $table->enum('status', ['SELLABLE', 'QUARANTINED', 'RECALLED', 'DEPLETED'])
                    ->default('SELLABLE')
                    ->after('registered_at');
            });

            AppendOnly::addCheckConstraint(
                'batches',
                'chk_batches_status',
                "status IN ('SELLABLE', 'QUARANTINED', 'RECALLED', 'DEPLETED')",
                "NEW.status IN ('SELLABLE', 'QUARANTINED', 'RECALLED', 'DEPLETED')"
            );

            AppendOnly::addCheckConstraint(
                'batches',
                'chk_batches_expiry_after_mfg',
                'manufacturing_date IS NULL OR expiry_date > manufacturing_date',
                'NEW.manufacturing_date IS NULL OR NEW.expiry_date > NEW.manufacturing_date'
            );
        }, true);

        // ------------------------------------------------------------------ //
        // 3. stock_movements: add product_id for direct ledger queries        //
        // ------------------------------------------------------------------ //
        MigrationHelper::runStep($file, 'stock_movements', 'add product_id foreign key and index', function (): void {
            MigrationHelper::ensureForeignColumn(
                table: 'stock_movements',
                column: 'product_id',
                referencedTable: 'products',
                addColumnCallback: function (Blueprint $table): void {
                    $table->foreignId('product_id')
                        ->nullable()
                        ->after('batch_id')
                        ->constrained('products')
                        ->restrictOnDelete();
                },
                restrictOnDelete: true,
            );

            MigrationHelper::ensureIndex('stock_movements', ['product_id', 'created_at'], 'idx_movements_product_time');
            AppendOnly::create('stock_movements', blockUpdate: true, blockDelete: true);
        }, true);
    }

    public function down(): void
    {
        MigrationHelper::dropIndexIfExists('stock_movements', 'idx_movements_product_time');
        MigrationHelper::dropColumnsIfExist('stock_movements', ['product_id']);

        AppendOnly::dropCheckConstraint('batches', 'chk_batches_expiry_after_mfg');
        AppendOnly::dropCheckConstraint('batches', 'chk_batches_status');
        MigrationHelper::dropColumnsIfExist('batches', ['delivery_note_no', 'registered_by', 'registered_at', 'status']);

        AppendOnly::dropCheckConstraint('products', 'chk_products_selling_price');
        MigrationHelper::dropColumnsIfExist('products', ['image_path', 'thumbnail_path', 'selling_price']);
    }
};
