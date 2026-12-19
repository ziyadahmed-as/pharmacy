<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @uc UC-24 @fr FR-4.5, 4.8, 4.10; D-08
     */
    public function up(): void
    {
        $file = __FILE__;

        MigrationHelper::runStep($file, 'prescription_lines', 'ensure refill tracking columns on prescription_lines', function () {
            MigrationHelper::ensureColumn('prescription_lines', 'remaining_quantity', fn (Blueprint $t) => $t->unsignedInteger('remaining_quantity')->nullable()->after('quantity_dispensed'));
            MigrationHelper::ensureColumn('prescription_lines', 'refills_allowed', fn (Blueprint $t) => $t->unsignedInteger('refills_allowed')->default(0)->after('remaining_quantity'));
            MigrationHelper::ensureColumn('prescription_lines', 'refills_used', fn (Blueprint $t) => $t->unsignedInteger('refills_used')->default(0)->after('refills_allowed'));
            MigrationHelper::ensureColumn('prescription_lines', 'next_refill_date', fn (Blueprint $t) => $t->date('next_refill_date')->nullable()->after('refills_used'));
        });

        // Initialize remaining_quantity for existing records
        MigrationHelper::runStep($file, 'prescription_lines', 'initialize remaining_quantity for existing prescription_lines', function () {
            DB::table('prescription_lines')->whereNull('remaining_quantity')->update([
                'remaining_quantity' => DB::raw('CASE WHEN quantity_prescribed > quantity_dispensed THEN quantity_prescribed - quantity_dispensed ELSE 0 END'),
            ]);
        }, true);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prescription_lines', function (Blueprint $table) {
            $table->dropColumn([
                'remaining_quantity',
                'refills_allowed',
                'refills_used',
                'next_refill_date',
            ]);
        });
    }
};
