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

        MigrationHelper::runStep($file, 'users', 'add UC-33 authentication columns and indexes', function (): void {
            MigrationHelper::ensureColumn('users', 'username', fn (Blueprint $t) => $t->string('username')->unique()->after('id'));

            Schema::table('users', function (Blueprint $table): void {
                $table->string('email')->nullable()->change();
            });

            MigrationHelper::ensureColumn('users', 'is_active', fn (Blueprint $t) => $t->boolean('is_active')->default(true)->after('password'));
            MigrationHelper::ensureColumn('users', 'failed_login_attempts', fn (Blueprint $t) => $t->unsignedInteger('failed_login_attempts')->default(0)->after('is_active'));
            MigrationHelper::ensureColumn('users', 'locked_at', fn (Blueprint $t) => $t->timestamp('locked_at')->nullable()->after('failed_login_attempts'));
            MigrationHelper::ensureColumn('users', 'must_change_password', fn (Blueprint $t) => $t->boolean('must_change_password')->default(false)->after('locked_at'));
            MigrationHelper::ensureColumn('users', 'two_factor_enabled', fn (Blueprint $t) => $t->boolean('two_factor_enabled')->default(false)->after('must_change_password'));
            MigrationHelper::ensureColumn('users', 'two_factor_secret', fn (Blueprint $t) => $t->text('two_factor_secret')->nullable()->after('two_factor_enabled'));
            MigrationHelper::ensureColumn('users', 'last_login_at', fn (Blueprint $t) => $t->timestamp('last_login_at')->nullable()->after('two_factor_secret'));
            MigrationHelper::ensureColumn('users', 'last_login_ip', fn (Blueprint $t) => $t->string('last_login_ip', 45)->nullable()->after('last_login_at'));

            MigrationHelper::ensureIndex('users', ['username', 'is_active'], 'users_username_is_active_index');
            MigrationHelper::ensureIndex('users', ['locked_at'], 'users_locked_at_index');
        });
    }

    public function down(): void
    {
        MigrationHelper::dropIndexIfExists('users', 'users_username_is_active_index');
        MigrationHelper::dropIndexIfExists('users', 'users_locked_at_index');
        MigrationHelper::dropColumnsIfExist('users', [
            'username',
            'is_active',
            'failed_login_attempts',
            'locked_at',
            'must_change_password',
            'two_factor_enabled',
            'two_factor_secret',
            'last_login_at',
            'last_login_ip',
        ]);
    }
};
