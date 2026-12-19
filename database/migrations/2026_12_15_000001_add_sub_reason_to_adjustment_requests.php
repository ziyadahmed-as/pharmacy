<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        MigrationHelper::runStep(__FILE__, 'adjustment_requests', 'add sub_reason, reference_number, and photo_path', function (): void {
            MigrationHelper::ensureColumn('adjustment_requests', 'sub_reason', fn (Blueprint $t) => $t->string('sub_reason')->nullable()->after('reason_type'));
            MigrationHelper::ensureColumn('adjustment_requests', 'reference_number', fn (Blueprint $t) => $t->string('reference_number')->nullable()->after('sub_reason'));
            MigrationHelper::ensureColumn('adjustment_requests', 'photo_path', fn (Blueprint $t) => $t->string('photo_path')->nullable()->after('reference_number'));
        });
    }

    public function down(): void
    {
        MigrationHelper::dropColumnsIfExist('adjustment_requests', ['sub_reason', 'reference_number', 'photo_path']);
    }
};
