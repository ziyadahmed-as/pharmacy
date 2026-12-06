<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_lines', function (Blueprint $table): void {
            if (! Schema::hasColumn('sale_lines', 'batch_no')) {
                $table->string('batch_no', 64)->nullable()->after('batch_id');
            }
            if (! Schema::hasColumn('sale_lines', 'batch_expiry_date')) {
                $table->date('batch_expiry_date')->nullable()->after('batch_no');
            }
            if (! Schema::hasColumn('sale_lines', 'unit_cost')) {
                $table->unsignedBigInteger('unit_cost')->nullable()->after('unit_price');
            }
            if (! Schema::hasColumn('sale_lines', 'is_fefo_override')) {
                $table->boolean('is_fefo_override')->default(false)->after('subtotal');
            }
            if (! Schema::hasColumn('sale_lines', 'override_reason')) {
                $table->string('override_reason')->nullable()->after('is_fefo_override');
            }
        });
    }

    public function down(): void
    {
        $cols = array_values(array_filter(
            ['batch_no', 'batch_expiry_date', 'unit_cost', 'is_fefo_override', 'override_reason'],
            fn (string $c): bool => Schema::hasColumn('sale_lines', $c)
        ));

        if ($cols !== []) {
            Schema::table('sale_lines', function (Blueprint $table) use ($cols): void {
                $table->dropColumn($cols);
            });
        }
    }
};
