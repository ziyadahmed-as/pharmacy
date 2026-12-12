<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The simplified prescription registration form records prescriber details
 * and a document scan without requiring a patient at the point of entry.
 * Patient (customer) is linked later during dispensing at the POS.
 *
 * This migration makes prescriptions.customer_id nullable so the header-only
 * form can save without a patient, while full prescriptions that do carry a
 * customer continue to work unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            // Change customer_id to nullable — existing rows that already have
            // a customer_id are unaffected; the FK constraint is preserved.
            $table->unsignedBigInteger('customer_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable(false)->change();
        });
    }
};
