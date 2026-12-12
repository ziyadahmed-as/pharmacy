<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds doctor_name and hospital_name as dedicated columns to the prescriptions
 * table so the POS quick-prescription form can capture them separately from
 * the existing prescriber_name / prescriber_registration_no fields.
 *
 * doctor_name    — the treating physician's name (can mirror prescriber_name)
 * hospital_name  — the issuing clinic/hospital (mirrors Prescriber::facility)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('prescriptions', 'doctor_name')) {
                $table->string('doctor_name', 200)->nullable()->after('prescriber_registration_no');
            }
            if (! Schema::hasColumn('prescriptions', 'hospital_name')) {
                $table->string('hospital_name', 300)->nullable()->after('doctor_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $cols = array_filter(
                ['doctor_name', 'hospital_name'],
                fn ($c) => Schema::hasColumn('prescriptions', $c)
            );
            if ($cols) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
