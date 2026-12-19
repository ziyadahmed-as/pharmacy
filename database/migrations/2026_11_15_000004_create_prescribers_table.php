<?php

use App\Support\AppendOnly;
use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $file = __FILE__;
        $completedAny = Schema::hasTable('prescribers');

        // 1. Create prescribers table (idempotent)
        MigrationHelper::runStep($file, 'prescribers', 'create prescribers table', function (): void {
            MigrationHelper::createTableIfNotExists('prescribers', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('licence_number')->nullable()->unique();
                $table->string('facility')->nullable();
                $table->string('phone')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }, $completedAny);

        // 2. Add prescriber_id to prescriptions
        MigrationHelper::runStep($file, 'prescriptions', 'add prescriber_id column and foreign key', function (): void {
            MigrationHelper::ensureForeignColumn(
                table: 'prescriptions',
                column: 'prescriber_id',
                referencedTable: 'prescribers',
                addColumnCallback: function (Blueprint $table): void {
                    $table->foreignId('prescriber_id')
                        ->nullable()
                        ->after('customer_id')
                        ->constrained('prescribers')
                        ->restrictOnDelete();
                },
                restrictOnDelete: true,
            );
        }, true);

        // 3. Add prescriber_id to controlled_drug_register
        MigrationHelper::runStep($file, 'controlled_drug_register', 'add prescriber_id column and foreign key', function (): void {
            MigrationHelper::ensureForeignColumn(
                table: 'controlled_drug_register',
                column: 'prescriber_id',
                referencedTable: 'prescribers',
                addColumnCallback: function (Blueprint $table): void {
                    $table->foreignId('prescriber_id')
                        ->nullable()
                        ->after('second_person_id')
                        ->constrained('prescribers')
                        ->restrictOnDelete();
                },
                restrictOnDelete: true,
            );
        }, true);

        // 4. Migrate existing prescriber names safely (idempotent)
        $prescribersByNorm = [];
        $assignedLicences = [];

        foreach (DB::table('prescribers')->select('id', 'name', 'licence_number')->get() as $existing) {
            $norm = trim(mb_strtolower((string) $existing->name));
            if ($norm !== '' && ! isset($prescribersByNorm[$norm])) {
                $prescribersByNorm[$norm] = $existing->id;
            }
            if (! empty($existing->licence_number)) {
                $assignedLicences[trim((string) $existing->licence_number)] = true;
            }
        }

        MigrationHelper::runStep($file, 'prescriptions', 'backfill prescriber_id on prescriptions', function () use (&$prescribersByNorm, &$assignedLicences): void {
            $existingPrescriptions = DB::table('prescriptions')
                ->select('id', 'prescriber_name', 'prescriber_registration_no', 'prescriber_id')
                ->whereNotNull('prescriber_name')
                ->where('prescriber_name', '!=', '')
                ->whereNull('prescriber_id')
                ->get();

            foreach ($existingPrescriptions as $p) {
                $norm = trim(mb_strtolower((string) $p->prescriber_name));
                if ($norm === '') {
                    continue;
                }

                if (! isset($prescribersByNorm[$norm])) {
                    $licence = ! empty($p->prescriber_registration_no) ? trim((string) $p->prescriber_registration_no) : null;
                    if ($licence && isset($assignedLicences[$licence])) {
                        $licence = null;
                    }
                    if ($licence) {
                        $assignedLicences[$licence] = true;
                    }

                    $prescriberId = DB::table('prescribers')->insertGetId([
                        'name' => trim((string) $p->prescriber_name),
                        'licence_number' => $licence,
                        'facility' => null,
                        'phone' => null,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $prescribersByNorm[$norm] = $prescriberId;
                }

                DB::table('prescriptions')
                    ->where('id', $p->id)
                    ->update(['prescriber_id' => $prescribersByNorm[$norm]]);
            }
        }, true);

        // 5. Migrate controlled_drug_register.prescriber_id while suspending append-only trigger safely
        MigrationHelper::runStep($file, 'controlled_drug_register', 'backfill prescriber_id and enforce append-only triggers', function () use ($prescribersByNorm): void {
            $cdEntries = DB::table('controlled_drug_register')
                ->select('id', 'prescriber_name', 'sale_id')
                ->whereNull('prescriber_id')
                ->get();

            if ($cdEntries->isNotEmpty()) {
                AppendOnly::withoutTriggers('controlled_drug_register', function () use ($cdEntries, $prescribersByNorm): void {
                    foreach ($cdEntries as $entry) {
                        $prescriberId = null;
                        if (! empty($entry->prescriber_name)) {
                            $norm = trim(mb_strtolower((string) $entry->prescriber_name));
                            $prescriberId = $prescribersByNorm[$norm] ?? null;
                        }

                        if (! $prescriberId && ! empty($entry->sale_id)) {
                            $rxId = DB::table('sales')->where('id', $entry->sale_id)->value('prescription_id');
                            if ($rxId) {
                                $prescriberId = DB::table('prescriptions')->where('id', $rxId)->value('prescriber_id');
                            }
                        }

                        if ($prescriberId) {
                            DB::table('controlled_drug_register')
                                ->where('id', $entry->id)
                                ->update(['prescriber_id' => $prescriberId]);
                        }
                    }
                });
            } else {
                AppendOnly::create('controlled_drug_register', blockUpdate: true, blockDelete: true);
            }
        }, true);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('controlled_drug_register') && Schema::hasColumn('controlled_drug_register', 'prescriber_id')) {
            MigrationHelper::dropColumnsIfExist('controlled_drug_register', ['prescriber_id']);
        }

        if (Schema::hasTable('prescriptions') && Schema::hasColumn('prescriptions', 'prescriber_id')) {
            MigrationHelper::dropColumnsIfExist('prescriptions', ['prescriber_id']);
        }

        Schema::dropIfExists('prescribers');

        if (Schema::hasTable('controlled_drug_register')) {
            AppendOnly::create('controlled_drug_register', blockUpdate: true, blockDelete: true);
        }
    }
};
