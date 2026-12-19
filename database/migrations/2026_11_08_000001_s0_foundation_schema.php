<?php

use App\Support\AppendOnly;
use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $file = __FILE__;

        MigrationHelper::runStep($file, 'audit_logs', 'add forensic columns, indexes, and nullable metadata', function (): void {
            MigrationHelper::ensureColumn('audit_logs', 'role_used', fn (Blueprint $t) => $t->string('role_used', 40)->nullable()->after('user_id'));
            MigrationHelper::ensureColumn('audit_logs', 'terminal', fn (Blueprint $t) => $t->string('terminal', 255)->nullable()->after('role_used'));
            MigrationHelper::ensureColumn('audit_logs', 'auditable_type', fn (Blueprint $t) => $t->string('auditable_type')->nullable()->after('action'));
            MigrationHelper::ensureColumn('audit_logs', 'auditable_id', fn (Blueprint $t) => $t->string('auditable_id', 64)->nullable()->after('auditable_type'));
            MigrationHelper::ensureColumn('audit_logs', 'old_values', fn (Blueprint $t) => $t->json('old_values')->nullable()->after('auditable_id'));
            MigrationHelper::ensureColumn('audit_logs', 'new_values', fn (Blueprint $t) => $t->json('new_values')->nullable()->after('old_values'));

            MigrationHelper::ensureIndex('audit_logs', ['role_used'], 'audit_logs_role_used_index');
            MigrationHelper::ensureIndex('audit_logs', ['auditable_type', 'auditable_id'], 'audit_logs_auditable_type_auditable_id_index');

            Schema::table('audit_logs', function (Blueprint $table): void {
                $table->text('description')->nullable()->change();
                $table->string('event_category', 50)->nullable()->change();
            });
        });

        MigrationHelper::runStep($file, 'audit_logs', 'apply append-only triggers', function (): void {
            AppendOnly::create('audit_logs', blockUpdate: true, blockDelete: true);
        }, true);

        MigrationHelper::runStep($file, 'users', 'add locale and password_changed_at columns', function (): void {
            MigrationHelper::ensureColumn('users', 'locale', fn (Blueprint $t) => $t->string('locale', 5)->nullable()->after('email'));
            MigrationHelper::ensureColumn('users', 'password_changed_at', fn (Blueprint $t) => $t->timestamp('password_changed_at')->nullable()->after('must_change_password'));
        }, true);

        MigrationHelper::runStep($file, 'password_histories', 'create password_histories table', function (): void {
            MigrationHelper::createTableIfNotExists('password_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('password_hash');
                $table->timestamp('created_at')->useCurrent();
                $table->index(['user_id', 'id']);
            });
        }, true);

        DB::table('roles')->where('slug', 'system_administrator')->update([
            'slug' => 'system_admin',
            'name' => 'System Administrator',
        ]);

        MigrationHelper::runStep($file, 'notifications', 'create notifications table', function (): void {
            MigrationHelper::createTableIfNotExists('notifications', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }, true);
    }

    public function down(): void
    {
        AppendOnly::drop('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('password_histories');
        MigrationHelper::dropColumnsIfExist('users', ['locale', 'password_changed_at']);
        DB::table('roles')->where('slug', 'system_admin')->update(['slug' => 'system_administrator']);
        MigrationHelper::dropColumnsIfExist('audit_logs', ['role_used', 'terminal', 'auditable_type', 'auditable_id', 'old_values', 'new_values']);
    }
};
