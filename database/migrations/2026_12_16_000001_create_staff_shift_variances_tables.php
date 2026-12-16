<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_shift_variances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->unique()->constrained('shifts')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('variance_type', 20); // 'shortage' | 'surplus'
            $table->bigInteger('expected_total'); // santim
            $table->bigInteger('counted_total'); // santim
            $table->bigInteger('signed_variance'); // santim (< 0 shortage, > 0 surplus)
            $table->bigInteger('cash_variance')->default(0); // santim
            $table->unsignedBigInteger('original_amount'); // abs(signed_variance) in santim
            $table->unsignedBigInteger('settled_amount')->default(0); // santim settled
            $table->unsignedBigInteger('remaining_amount'); // outstanding santim
            $table->string('status', 25)->default('open'); // 'open' | 'partially_settled' | 'settled'
            $table->text('reason');
            $table->timestamp('closed_at');
            $table->timestamp('settled_at')->nullable();
            $table->foreignId('settled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'closed_at']);
            $table->index(['variance_type', 'status']);
        });

        Schema::create('staff_shift_variance_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_shift_variance_id')->constrained('staff_shift_variances')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('settled_by')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('amount'); // santim settled in this transaction
            $table->unsignedBigInteger('balance_before'); // santim
            $table->unsignedBigInteger('balance_after'); // santim
            $table->string('settlement_method', 40);
            $table->string('reference_no', 100)->nullable();
            $table->text('notes');
            $table->string('idempotency_key', 100)->unique();
            $table->timestamp('settled_at');
            $table->timestamps();

            $table->index(['user_id', 'settled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_shift_variance_settlements');
        Schema::dropIfExists('staff_shift_variances');
    }
};
