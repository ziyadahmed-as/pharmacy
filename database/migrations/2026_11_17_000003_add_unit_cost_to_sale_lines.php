<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        MigrationHelper::runStep(__FILE__, 'sale_lines', 'ensure unit_cost column', function (): void {
            MigrationHelper::ensureColumn('sale_lines', 'unit_cost', function (Blueprint $table): void {
                $table->unsignedInteger('unit_cost')->nullable()->after('unit_price');
            });
        });
    }

    public function down(): void
    {
        MigrationHelper::dropColumnsIfExist('sale_lines', ['unit_cost']);
    }
};
