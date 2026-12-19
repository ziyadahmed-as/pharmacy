<?php

use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ---------------------------------------------------------------------------
    // UP
    // ---------------------------------------------------------------------------
    public function up(): void
    {
        // ── 1. suspended_at ────────────────────────────────────────────────────
        if (! Schema::hasColumn('users', 'suspended_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('suspended_at')->nullable()->after('account_status');
                $table->index('suspended_at', 'users_suspended_at_index');
            });
        }

        // ── 2. suspended_by (self-referential nullable FK) ─────────────────────
        if (! Schema::hasColumn('users', 'suspended_by')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('suspended_by')->nullable()->after('suspended_at');
                $table->foreign('suspended_by', 'users_suspended_by_foreign')
                      ->references('id')->on('users')
                      ->nullOnDelete();
            });
        }

        // ── 3. suspension_reason ───────────────────────────────────────────────
        if (! Schema::hasColumn('users', 'suspension_reason')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('suspension_reason')->nullable()->after('suspended_by');
            });
        }

        // ── 4. expires_at ──────────────────────────────────────────────────────
        if (! Schema::hasColumn('users', 'expires_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('expires_at')->nullable()->after('suspension_reason');
            });
        }

        // ── 5. profile_photo_path ──────────────────────────────────────────────
        if (! Schema::hasColumn('users', 'profile_photo_path')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('profile_photo_path', 255)->nullable()->after('expires_at');
            });
        }

        // ── 6. phone ──────────────────────────────────────────────────────────
        if (! Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('phone', 40)->nullable()->after('profile_photo_path');
            });
        }

        // ── 7. notes ──────────────────────────────────────────────────────────
        if (! Schema::hasColumn('users', 'notes')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('notes')->nullable()->after('phone');
            });
        }

        // ── 8. user_account_status_history ────────────────────────────────────
        MigrationHelper::createTableIfNotExists('user_account_status_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->string('previous_status', 30);
            $table->string('new_status', 30);
            $table->text('reason')->nullable();

            $table->foreignId('actor_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->foreignId('approval_request_id')
                  ->nullable()
                  ->constrained('approval_requests')
                  ->nullOnDelete();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at'], 'uash_user_id_created_at_index');
        });

        // ── 9. user_documents ─────────────────────────────────────────────────
        MigrationHelper::createTableIfNotExists('user_documents', function (Blueprint $table) {
            $table->id();

            // restrictOnDelete: a document must be explicitly deleted before
            // the owning user account can be removed.
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->restrictOnDelete();

            // Examples: national_id, employee_id, pharmacist_licence,
            //           professional_cert, employment_agreement, photo, other
            $table->string('document_type', 60);

            $table->string('document_name', 255);
            $table->string('file_path', 255);
            $table->string('file_name', 255)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('mime_type', 100)->nullable();

            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('issuing_authority', 255)->nullable();

            // pending | verified | rejected
            $table->string('verification_status', 30)->default('pending');

            $table->foreignId('verified_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->timestamp('verified_at')->nullable();

            // restrictOnDelete: the uploader must still exist; prevents
            // silent loss of accountability when a user account is removed.
            $table->foreignId('uploaded_by')
                  ->constrained('users')
                  ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'document_type'], 'udoc_user_id_document_type_index');
            $table->index('expires_at', 'udoc_expires_at_index');
        });
    }

    // ---------------------------------------------------------------------------
    // DOWN
    // ---------------------------------------------------------------------------
    public function down(): void
    {
        Schema::dropIfExists('user_documents');
        Schema::dropIfExists('user_account_status_history');

        // Drop the suspended_by FK before the column itself.
        if (Schema::hasColumn('users', 'suspended_by')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign('users_suspended_by_foreign');
            });
        }

        // Drop suspended_at index before removing the column.
        if (Schema::hasColumn('users', 'suspended_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('users_suspended_at_index');
            });
        }

        // Collect only the columns that actually exist, then drop them in one call.
        $columnsToDrop = array_filter(
            ['suspended_at', 'suspended_by', 'suspension_reason', 'expires_at',
             'profile_photo_path', 'phone', 'notes'],
            fn (string $col) => Schema::hasColumn('users', $col)
        );

        if (! empty($columnsToDrop)) {
            Schema::table('users', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn(array_values($columnsToDrop));
            });
        }
    }
};
