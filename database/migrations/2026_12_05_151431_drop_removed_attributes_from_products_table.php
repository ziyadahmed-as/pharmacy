<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = array_values(array_filter(
            ['barcode', 'therapeutic_class', 'atc_code', 'min_level', 'reorder_level', 'max_level'],
            fn (string $col): bool => Schema::hasColumn('products', $col)
        ));

        if ($columns !== []) {
            Schema::table('products', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'barcode')) {
                $table->string('barcode')->nullable();
            }
            if (! Schema::hasColumn('products', 'therapeutic_class')) {
                $table->string('therapeutic_class')->nullable();
            }
            if (! Schema::hasColumn('products', 'atc_code')) {
                $table->string('atc_code')->nullable();
            }
            if (! Schema::hasColumn('products', 'min_level')) {
                $table->unsignedInteger('min_level')->default(0);
            }
            if (! Schema::hasColumn('products', 'reorder_level')) {
                $table->unsignedInteger('reorder_level')->default(0);
            }
            if (! Schema::hasColumn('products', 'max_level')) {
                $table->unsignedInteger('max_level')->default(0);
            }
        });
    }
};
