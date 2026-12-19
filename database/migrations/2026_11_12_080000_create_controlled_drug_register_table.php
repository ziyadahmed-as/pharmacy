<?php

use App\Support\AppendOnly;
use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        MigrationHelper::runStep($file, 'controlled_drug_register', 'create controlled_drug_register table and triggers', function (): void {
            MigrationHelper::createTableIfNotExists('controlled_drug_register', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->foreignId('batch_id')->constrained('batches')->restrictOnDelete();
                $table->string('entry_type');
                $table->unsignedInteger('quantity');
                $table->integer('running_balance');
                $table->string('patient_name')->nullable();
                $table->string('prescriber_name')->nullable();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('second_person_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
                $table->foreignId('stock_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
            });

            AppendOnly::create('controlled_drug_register', blockUpdate: true, blockDelete: true);
        });
    }

    public function down(): void
    {
        AppendOnly::drop('controlled_drug_register');
        Schema::dropIfExists('controlled_drug_register');
    }
};
