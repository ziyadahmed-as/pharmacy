<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a nullable sub_reason column to adjustment_requests so the full set of
 * adjustment categories requested in the redesign can be captured without
 * breaking the existing reason_type constraint or the StockService movement type.
 *
 * sub_reason values:
 *   damage              → maps to reason_type 'damage'
 *   broken_contaminated → maps to reason_type 'damage'
 *   expired             → maps to reason_type 'expiry_write_off'
 *   lost_missing        → maps to reason_type 'loss'
 *   count_correction    → maps to reason_type 'loss' (downward) or 'found_stock' (upward)
 *   returned_unsellable → maps to reason_type 'damage'
 *   other               → maps to reason_type 'damage' or 'loss' depending on sign
 *   found_stock         → maps to reason_type 'found_stock'
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adjustment_requests', function (Blueprint $table) {
            $table->string('sub_reason')->nullable()->after('reason_type');
            $table->string('reference_number')->nullable()->after('sub_reason');
            $table->string('photo_path')->nullable()->after('reference_number');
        });
    }

    public function down(): void
    {
        Schema::table('adjustment_requests', function (Blueprint $table) {
            $table->dropColumn(['sub_reason', 'reference_number', 'photo_path']);
        });
    }
};
