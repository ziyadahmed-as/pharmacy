<?php

use App\Support\AppendOnly;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('prescribers')) {
            Schema::create('prescribers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('licence_number')->nullable()->unique();
                $table->string('facility')->nullable();
                $table->string('phone')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('prescriptions') && ! Schema::hasColumn('prescriptions', 'prescriber_id')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                $table->foreignId('prescriber_id')
                    ->nullable()
                    ->after('customer_id')
                    ->constrained('prescribers')
                    ->restrictOnDelete();
            });
        }

        if (Schema::hasTable('controlled_drug_register') && ! Schema::hasColumn('controlled_drug_register', 'prescriber_id')) {
            Schema::table('controlled_drug_register', function (Blueprint $table) {
                $table->foreignId('prescriber_id')
                    ->nullable()
                    ->after('second_person_id')
                    ->constrained('prescribers')
                    ->restrictOnDelete();
            });

            AppendOnly::create('controlled_drug_register', blockUpdate: true, blockDelete: true);
        }
    }

    public function down(): void
    {
        // Idempotent repair migration — intentionally does not drop shared columns.
    }
};
