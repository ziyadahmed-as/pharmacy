<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        MigrationHelper::runStep($file, 'users', 'add password_reset_at and account_status columns', function (): void {
            MigrationHelper::ensureColumn('users', 'password_reset_at', fn (Blueprint $t) => $t->timestamp('password_reset_at')->nullable()->after('must_change_password'));
            MigrationHelper::ensureColumn('users', 'account_status', fn (Blueprint $t) => $t->string('account_status', 30)->default('active')->after('is_active'));
            MigrationHelper::ensureIndex('users', ['account_status'], 'users_account_status_index');
        });

        MigrationHelper::runStep($file, 'identity_verifications', 'create identity_verifications table', function (): void {
            MigrationHelper::createTableIfNotExists('identity_verifications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
                $table->string('verification_method', 50);
                $table->string('outcome', 20);
                $table->text('notes')->nullable();
                $table->timestamp('verified_at')->useCurrent();
                $table->timestamps();

                $table->index(['user_id', 'outcome']);
            });
        }, true);
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_verifications');
        MigrationHelper::dropIndexIfExists('users', 'users_account_status_index');
        MigrationHelper::dropColumnsIfExist('users', ['password_reset_at', 'account_status']);
    }
};
