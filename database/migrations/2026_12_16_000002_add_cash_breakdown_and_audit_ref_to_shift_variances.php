<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('staff_shift_variances')) {
            Schema::table('staff_shift_variances', function (Blueprint $table) {
                if (! Schema::hasColumn('staff_shift_variances', 'expected_cash')) {
                    $table->bigInteger('expected_cash')->default(0)->after('expected_total');
                }
                if (! Schema::hasColumn('staff_shift_variances', 'counted_cash')) {
                    $table->bigInteger('counted_cash')->default(0)->after('counted_total');
                }
            });
        }

        if (Schema::hasTable('staff_shift_variance_settlements')) {
            Schema::table('staff_shift_variance_settlements', function (Blueprint $table) {
                if (! Schema::hasColumn('staff_shift_variance_settlements', 'audit_reference')) {
                    $table->string('audit_reference', 80)->nullable()->unique()->after('reference_no');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('staff_shift_variance_settlements') && Schema::hasColumn('staff_shift_variance_settlements', 'audit_reference')) {
            Schema::table('staff_shift_variance_settlements', function (Blueprint $table) {
                $table->dropUnique(['audit_reference']);
                $table->dropColumn('audit_reference');
            });
        }

        if (Schema::hasTable('staff_shift_variances')) {
            Schema::table('staff_shift_variances', function (Blueprint $table) {
                $cols = array_values(array_filter(
                    ['expected_cash', 'counted_cash'],
                    fn (string $c) => Schema::hasColumn('staff_shift_variances', $c)
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
