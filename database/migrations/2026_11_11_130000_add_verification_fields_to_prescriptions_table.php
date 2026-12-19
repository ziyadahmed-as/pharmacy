<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * UC-20: Verify prescription
     * FR-4.3, 4.8; BR-03, BR-12; OQ-09. AC-13.
     */
    public function up(): void
    {
        $file = __FILE__;

        MigrationHelper::runStep($file, 'prescriptions', 'ensure verified_by foreign key on prescriptions', function () {
            MigrationHelper::ensureForeignColumn(
                'prescriptions',
                'verified_by',
                'users',
                fn (Blueprint $table) => $table->unsignedBigInteger('verified_by')->nullable()->after('status'),
                restrictOnDelete: false,
                nullOnDelete: true
            );
        });

        MigrationHelper::runStep($file, 'prescriptions', 'ensure verified_at column on prescriptions', function () {
            MigrationHelper::ensureColumn('prescriptions', 'verified_at', fn (Blueprint $t) => $t->timestamp('verified_at')->nullable()->after('verified_by'));
        }, true);

        MigrationHelper::runStep($file, 'prescriptions', 'ensure rejected_by foreign key on prescriptions', function () {
            MigrationHelper::ensureForeignColumn(
                'prescriptions',
                'rejected_by',
                'users',
                fn (Blueprint $table) => $table->unsignedBigInteger('rejected_by')->nullable()->after('verified_at'),
                restrictOnDelete: false,
                nullOnDelete: true
            );
        }, true);

        MigrationHelper::runStep($file, 'prescriptions', 'ensure rejected_at and rejection_reason columns on prescriptions', function () {
            MigrationHelper::ensureColumn('prescriptions', 'rejected_at', fn (Blueprint $t) => $t->timestamp('rejected_at')->nullable()->after('rejected_by'));
            MigrationHelper::ensureColumn('prescriptions', 'rejection_reason', fn (Blueprint $t) => $t->string('rejection_reason')->nullable()->after('rejected_at'));
        }, true);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['rejected_by']);
            $table->dropForeign(['verified_by']);
            $table->dropColumn([
                'verified_by',
                'verified_at',
                'rejected_by',
                'rejected_at',
                'rejection_reason',
            ]);
        });
    }
};
