<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'prescription_required')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->boolean('prescription_required')->default(false)->after('classification');
            });
        }

        DB::table('products')
            ->whereIn('classification', ['rx', 'controlled'])
            ->update(['prescription_required' => true]);
    }

    public function down(): void
    {
        // Keep existing data intact
    }
};
