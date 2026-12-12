<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds user_educations table for educational qualifications per user account.
 * Extends staff_licences with richer professional-licence metadata.
 * Extends users table with first_name, middle_name, last_name, gender, dob, address.
 * Extends staff table with department and employee_number.
 *
 * All additions are guarded by hasColumn / hasTable checks so the migration
 * is safe to re-run on a database that already has some columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------ users: split-name + profile fields
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'first_name')) {
                $table->string('first_name', 80)->nullable()->after('name');
            }
            if (! Schema::hasColumn('users', 'middle_name')) {
                $table->string('middle_name', 80)->nullable()->after('first_name');
            }
            if (! Schema::hasColumn('users', 'last_name')) {
                $table->string('last_name', 80)->nullable()->after('middle_name');
            }
            if (! Schema::hasColumn('users', 'gender')) {
                $table->string('gender', 20)->nullable()->after('last_name');
            }
            if (! Schema::hasColumn('users', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('gender');
            }
            if (! Schema::hasColumn('users', 'address')) {
                $table->string('address', 500)->nullable()->after('date_of_birth');
            }
            if (! Schema::hasColumn('users', 'emergency_contact_name')) {
                $table->string('emergency_contact_name', 150)->nullable()->after('address');
            }
            if (! Schema::hasColumn('users', 'emergency_contact_phone')) {
                $table->string('emergency_contact_phone', 40)->nullable()->after('emergency_contact_name');
            }
        });

        // ------------------------------------------------------------------ staff: department + employee number
        Schema::table('staff', function (Blueprint $table) {
            if (! Schema::hasColumn('staff', 'department')) {
                $table->string('department', 100)->nullable()->after('title');
            }
            if (! Schema::hasColumn('staff', 'employee_number')) {
                $table->string('employee_number', 50)->nullable()->after('department');
            }
            if (! Schema::hasColumn('staff', 'employment_type')) {
                $table->string('employment_type', 50)->nullable()->after('employee_number');
            }
        });

        // ------------------------------------------------------------------ staff_licences: richer metadata
        Schema::table('staff_licences', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_licences', 'licence_type')) {
                // e.g. pharmacist_licence, pharmacy_technician_licence, other
                $table->string('licence_type', 60)->nullable()->after('number');
            }
            if (! Schema::hasColumn('staff_licences', 'registration_authority')) {
                $table->string('registration_authority', 200)->nullable()->after('issuing_body');
            }
            if (! Schema::hasColumn('staff_licences', 'file_path')) {
                $table->string('file_path', 255)->nullable()->after('registration_authority');
            }
            if (! Schema::hasColumn('staff_licences', 'file_name')) {
                $table->string('file_name', 255)->nullable()->after('file_path');
            }
            if (! Schema::hasColumn('staff_licences', 'file_size')) {
                $table->unsignedBigInteger('file_size')->nullable()->after('file_name');
            }
            if (! Schema::hasColumn('staff_licences', 'mime_type')) {
                $table->string('mime_type', 100)->nullable()->after('file_size');
            }
            if (! Schema::hasColumn('staff_licences', 'verification_status')) {
                // pending | verified | rejected
                $table->string('verification_status', 30)->default('pending')->after('mime_type');
            }
            if (! Schema::hasColumn('staff_licences', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()->after('verification_status');
            }
            if (! Schema::hasColumn('staff_licences', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('verified_by');
            }
            if (! Schema::hasColumn('staff_licences', 'verification_notes')) {
                $table->text('verification_notes')->nullable()->after('verified_at');
            }
            if (! Schema::hasColumn('staff_licences', 'notes')) {
                $table->text('notes')->nullable()->after('verification_notes');
            }
            if (! Schema::hasColumn('staff_licences', 'is_current')) {
                $table->boolean('is_current')->default(true)->after('notes');
            }
        });

        // ------------------------------------------------------------------ user_educations (new table)
        if (! Schema::hasTable('user_educations')) {
            Schema::create('user_educations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

                // Qualification details
                $table->string('education_level', 60);              // bachelor, master, diploma, phd, other
                $table->string('qualification_title', 200);         // e.g. "Bachelor of Pharmacy"
                $table->string('field_of_study', 200)->nullable();  // e.g. "Pharmacy"
                $table->string('institution_name', 300);
                $table->string('institution_country', 100)->nullable();
                $table->year('graduation_year')->nullable();
                $table->string('certificate_reference', 100)->nullable();

                // Document
                $table->string('file_path', 255)->nullable();
                $table->string('file_name', 255)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('mime_type', 100)->nullable();

                // Verification
                $table->string('verification_status', 30)->default('pending'); // pending | verified | rejected
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->text('verification_notes')->nullable();

                // Audit
                $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'education_level']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_educations');

        Schema::table('staff_licences', function (Blueprint $table) {
            $cols = ['is_current','notes','verification_notes','verified_at','verified_by','verification_status','mime_type','file_size','file_name','file_path','registration_authority','licence_type'];
            $existing = array_filter($cols, fn ($c) => Schema::hasColumn('staff_licences', $c));
            if ($existing) {
                // Drop FKs before columns
                try { $table->dropForeign(['verified_by']); } catch (\Throwable) {}
                $table->dropColumn(array_values($existing));
            }
        });

        Schema::table('staff', function (Blueprint $table) {
            $cols = array_filter(['department','employee_number','employment_type'], fn ($c) => Schema::hasColumn('staff', $c));
            if ($cols) { $table->dropColumn(array_values($cols)); }
        });

        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter(['first_name','middle_name','last_name','gender','date_of_birth','address','emergency_contact_name','emergency_contact_phone'], fn ($c) => Schema::hasColumn('users', $c));
            if ($cols) { $table->dropColumn(array_values($cols)); }
        });
    }
};
