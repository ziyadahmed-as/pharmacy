<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('prescription_lines')) {
            Schema::table('prescription_lines', function (Blueprint $table) {
                if (! Schema::hasColumn('prescription_lines', 'frequency')) {
                    $table->string('frequency', 120)->nullable()->after('dose');
                }
                if (! Schema::hasColumn('prescription_lines', 'route')) {
                    $table->string('route', 80)->nullable()->after('frequency');
                }
                if (! Schema::hasColumn('prescription_lines', 'duration')) {
                    $table->string('duration', 80)->nullable()->after('route');
                }
                if (! Schema::hasColumn('prescription_lines', 'instructions')) {
                    $table->text('instructions')->nullable()->after('duration');
                }
                if (! Schema::hasColumn('prescription_lines', 'suggested_batch_no')) {
                    $table->string('suggested_batch_no', 100)->nullable()->after('instructions');
                }
                if (! Schema::hasColumn('prescription_lines', 'suggested_expiry_date')) {
                    $table->date('suggested_expiry_date')->nullable()->after('suggested_batch_no');
                }
            });
        }

        if (Schema::hasTable('sale_lines') && ! Schema::hasColumn('sale_lines', 'prescription_line_id')) {
            Schema::table('sale_lines', function (Blueprint $table) {
                $table->foreignId('prescription_line_id')
                    ->nullable()
                    ->after('batch_id')
                    ->constrained('prescription_lines')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sale_lines') && Schema::hasColumn('sale_lines', 'prescription_line_id')) {
            Schema::table('sale_lines', function (Blueprint $table) {
                $table->dropConstrainedForeignId('prescription_line_id');
            });
        }

        if (Schema::hasTable('prescription_lines')) {
            Schema::table('prescription_lines', function (Blueprint $table) {
                $columns = array_values(array_filter([
                    'frequency',
                    'route',
                    'duration',
                    'instructions',
                    'suggested_batch_no',
                    'suggested_expiry_date',
                ], fn (string $col) => Schema::hasColumn('prescription_lines', $col)));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
