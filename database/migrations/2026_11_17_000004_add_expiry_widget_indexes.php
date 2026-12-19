<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        MigrationHelper::runStep($file, 'batch_stocks', 'ensure idx_bstocks_status_qty index', function (): void {
            MigrationHelper::ensureIndex('batch_stocks', ['status', 'quantity'], 'idx_bstocks_status_qty');
        });

        MigrationHelper::runStep($file, 'batches', 'ensure mfg and registered_at indexes', function (): void {
            MigrationHelper::ensureIndex('batches', ['manufacturing_date', 'product_id'], 'idx_batches_mfg_product');
            MigrationHelper::ensureIndex('batches', ['registered_at'], 'idx_batches_registered_at');
        }, true);
    }

    public function down(): void
    {
        MigrationHelper::dropIndexIfExists('batches', 'idx_batches_registered_at');
        MigrationHelper::dropIndexIfExists('batches', 'idx_batches_mfg_product');
        MigrationHelper::dropIndexIfExists('batch_stocks', 'idx_bstocks_status_qty');
    }
};
