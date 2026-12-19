<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        MigrationHelper::runStep($file, 'batches', 'ensure idx_batches_expiry_product index', function (): void {
            MigrationHelper::ensureIndex('batches', ['expiry_date', 'product_id'], 'idx_batches_expiry_product');
        });

        MigrationHelper::runStep($file, 'batch_stocks', 'ensure idx_bstocks_batch_status_qty index', function (): void {
            MigrationHelper::ensureIndex('batch_stocks', ['batch_id', 'status', 'quantity'], 'idx_bstocks_batch_status_qty');
        }, true);
    }

    public function down(): void
    {
        MigrationHelper::dropIndexIfExists('batch_stocks', 'idx_bstocks_batch_status_qty');
        MigrationHelper::dropIndexIfExists('batches', 'idx_batches_expiry_product');
    }
};
