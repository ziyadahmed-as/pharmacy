<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add search indexes for prescription search queries (patient, prescriber, date range, status, drug).
 *
 * @uc UC-23
 *
 * @fr FR-4.12, FR-7.4
 *
 * @ac AC-26
 */
return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        MigrationHelper::runStep($file, 'prescriptions', 'ensure prescription search indexes', function () {
            MigrationHelper::ensureIndex('prescriptions', ['prescription_date']);
            MigrationHelper::ensureIndex('prescriptions', ['prescriber_name']);
            MigrationHelper::ensureIndex('prescriptions', ['prescriber_registration_no']);
            MigrationHelper::ensureIndex('prescriptions', ['status', 'prescription_date']);
        });

        MigrationHelper::runStep($file, 'prescription_lines', 'ensure product_id index on prescription_lines', function () {
            MigrationHelper::ensureIndex('prescription_lines', ['product_id']);
        }, true);
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropIndex(['prescription_date']);
            $table->dropIndex(['prescriber_name']);
            $table->dropIndex(['prescriber_registration_no']);
            $table->dropIndex(['status', 'prescription_date']);
        });

        Schema::table('prescription_lines', function (Blueprint $table) {
            $table->dropIndex(['product_id']);
        });
    }
};
