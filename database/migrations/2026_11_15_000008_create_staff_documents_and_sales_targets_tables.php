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

        MigrationHelper::runStep($file, 'staff_documents', 'create staff_documents table', function (): void {
            MigrationHelper::createTableIfNotExists('staff_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
                $table->string('type', 50);
                $table->string('file_path', 255);
                $table->string('file_name', 255)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->date('issued_at')->nullable();
                $table->date('expires_at')->nullable();
                $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();

                $table->index(['staff_id', 'type']);
                $table->index(['expires_at']);
            });
        });

        MigrationHelper::runStep($file, 'sales_targets', 'create sales_targets table', function (): void {
            MigrationHelper::createTableIfNotExists('sales_targets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('staff_id')->nullable()->constrained('staff')->cascadeOnDelete();
                $table->string('period', 7);
                $table->unsignedBigInteger('amount');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['staff_id', 'period'], 'sales_targets_staff_period_unique');
                $table->index(['period']);
            });
        }, true);
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_targets');
        Schema::dropIfExists('staff_documents');
    }
};
