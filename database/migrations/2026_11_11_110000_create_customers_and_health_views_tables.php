<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * UC-25: Manage customer record
     * FR-5.1, 5.2, 5.6; OQ-07; AC-26.
     */
    public function up(): void
    {
        $file = __FILE__;

        MigrationHelper::runStep($file, 'customers', 'create customers table', function () {
            MigrationHelper::createTableIfNotExists('customers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone')->index();
                $table->string('address')->nullable();
                $table->date('birth_date')->nullable();
                $table->boolean('consent_given')->default(false);
                $table->timestamp('consent_at')->nullable();
                $table->text('allergies')->nullable(); // encrypted in model
                $table->text('chronic_conditions')->nullable(); // encrypted in model
                $table->timestamps();

                $table->index('name');
            });
        });

        MigrationHelper::runStep($file, 'customer_health_views', 'create customer_health_views table', function () {
            MigrationHelper::createTableIfNotExists('customer_health_views', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users');
                $table->string('role_used', 64)->nullable();
                $table->timestamp('viewed_at')->useCurrent();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['customer_id', 'created_at']);
                $table->index(['user_id', 'created_at']);
            });
        }, true);

        if (Schema::hasTable('sales')) {
            MigrationHelper::runStep($file, 'sales', 'ensure customer_id foreign key on sales', function () {
                MigrationHelper::ensureForeignColumn(
                    'sales',
                    'customer_id',
                    'customers',
                    fn (Blueprint $table) => $table->unsignedBigInteger('customer_id')->nullable()->after('user_id'),
                    restrictOnDelete: false,
                    nullOnDelete: true
                );
            }, true);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'customer_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropForeign(['customer_id']);
                $table->dropColumn('customer_id');
            });
        }

        Schema::dropIfExists('customer_health_views');
        Schema::dropIfExists('customers');
    }
};
