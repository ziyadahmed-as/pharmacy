<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Makes prescriptions.customer_id nullable so header-only prescriptions can
 * be saved without requiring a patient upfront.
 */
return new class extends Migration
{
    public function up(): void
    {
        MigrationHelper::runStep(__FILE__, 'prescriptions', 'make customer_id nullable while preserving foreign key', function (): void {
            if (! Schema::hasTable('prescriptions') || ! Schema::hasColumn('prescriptions', 'customer_id')) {
                return;
            }

            Schema::table('prescriptions', function (Blueprint $table): void {
                $table->unsignedBigInteger('customer_id')->nullable()->change();
            });
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('prescriptions') || ! Schema::hasColumn('prescriptions', 'customer_id')) {
            return;
        }

        if (DB::table('prescriptions')->whereNull('customer_id')->exists()) {
            return;
        }

        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->unsignedBigInteger('customer_id')->nullable(false)->change();
        });
    }
};
