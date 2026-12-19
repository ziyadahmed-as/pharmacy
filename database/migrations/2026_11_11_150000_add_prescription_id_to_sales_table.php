<?php

use App\Models\Prescription;
use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add prescription_id to sales so a dispensing sale can reference the prescription.
 *
 * @uc UC-21
 *
 * @fr FR-4.8, FR-4.9
 */
return new class extends Migration
{
    public function up(): void
    {
        MigrationHelper::runStep(__FILE__, 'sales', 'ensure prescription_id foreign key on sales', function () {
            MigrationHelper::ensureForeignColumn(
                'sales',
                'prescription_id',
                'prescriptions',
                fn (Blueprint $table) => $table->unsignedBigInteger('prescription_id')->nullable()->after('user_id'),
                restrictOnDelete: false,
                nullOnDelete: true
            );
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeignIdFor(Prescription::class);
        });
    }
};
