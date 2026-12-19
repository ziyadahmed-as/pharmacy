<?php

use App\Support\AppendOnly;
use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        MigrationHelper::runStep($file, 'recalls', 'create recalls table and CHECK constraint', function (): void {
            MigrationHelper::createTableIfNotExists('recalls', function (Blueprint $table): void {
                $table->id();
                $table->string('recall_no')->unique();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->string('source_reference')->nullable();
                $table->text('reason');
                $table->date('recall_date');
                $table->string('severity')->default('class_ii');
                $table->string('status')->default('open');
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });

            AppendOnly::addCheckConstraint(
                'recalls',
                'chk_recalls_status',
                "status IN ('open', 'closed')",
                "NEW.status IN ('open', 'closed')"
            );
        });

        MigrationHelper::runStep($file, 'recall_batches', 'create recall_batches table', function (): void {
            MigrationHelper::createTableIfNotExists('recall_batches', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('recall_id')->constrained('recalls')->restrictOnDelete();
                $table->foreignId('batch_id')->constrained('batches')->restrictOnDelete();
                $table->integer('quantity_found')->default(0);
                $table->integer('quantity_quarantined')->default(0);
                $table->string('action')->nullable();
                $table->timestamps();

                $table->unique(['recall_id', 'batch_id']);
            });
        }, true);

        MigrationHelper::runStep($file, 'document_sequences', 'ensure recall document sequence exists', function (): void {
            DB::table('document_sequences')->insertOrIgnore([
                'type' => 'recall',
                'prefix' => 'RCL',
                'next_value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, true);
    }

    public function down(): void
    {
        AppendOnly::dropCheckConstraint('recalls', 'chk_recalls_status');
        Schema::dropIfExists('recall_batches');
        Schema::dropIfExists('recalls');
        DB::table('document_sequences')->where('type', 'recall')->delete();
    }
};
