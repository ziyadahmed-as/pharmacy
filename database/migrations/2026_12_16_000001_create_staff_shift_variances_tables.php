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

        MigrationHelper::runStep($file, 'staff_shift_variances', 'create staff_shift_variances table', function (): void {
            MigrationHelper::createTableIfNotExists('staff_shift_variances', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('shift_id')->unique()->constrained('shifts')->restrictOnDelete();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
                $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
                $table->string('variance_type', 20);
                $table->bigInteger('expected_total');
                $table->bigInteger('counted_total');
                $table->bigInteger('signed_variance');
                $table->bigInteger('cash_variance')->default(0);
                $table->unsignedBigInteger('original_amount');
                $table->unsignedBigInteger('settled_amount')->default(0);
                $table->unsignedBigInteger('remaining_amount');
                $table->string('status', 25)->default('open');
                $table->text('reason');
                $table->timestamp('closed_at');
                $table->timestamp('settled_at')->nullable();
                $table->foreignId('settled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index(['status', 'closed_at']);
                $table->index(['variance_type', 'status']);
            });
        });

        MigrationHelper::runStep($file, 'staff_shift_variance_settlements', 'create staff_shift_variance_settlements table', function (): void {
            MigrationHelper::createTableIfNotExists('staff_shift_variance_settlements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('staff_shift_variance_id')->constrained('staff_shift_variances')->restrictOnDelete();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('settled_by')->constrained('users')->restrictOnDelete();
                $table->unsignedBigInteger('amount');
                $table->unsignedBigInteger('balance_before');
                $table->unsignedBigInteger('balance_after');
                $table->string('settlement_method', 40);
                $table->string('reference_no', 100)->nullable();
                $table->text('notes');
                $table->string('idempotency_key', 100)->unique();
                $table->timestamp('settled_at');
                $table->timestamps();

                $table->index(['user_id', 'settled_at']);
            });
        }, true);
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_shift_variance_settlements');
        Schema::dropIfExists('staff_shift_variances');
    }
};
