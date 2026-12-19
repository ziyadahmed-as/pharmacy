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

        // 1. payment_methods (idempotent)
        MigrationHelper::runStep($file, 'payment_methods', 'create payment_methods table and seed defaults', function (): void {
            MigrationHelper::createTableIfNotExists('payment_methods', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 100);
                $table->boolean('is_cash')->default(false);
                $table->boolean('is_active')->default(true);
                $table->boolean('requires_reference')->default(false);
                $table->timestamps();
            });

            $initialPaymentMethods = [
                ['code' => 'cash', 'name' => 'Cash', 'is_cash' => true, 'is_active' => true, 'requires_reference' => false],
                ['code' => 'mobile_money', 'name' => 'Mobile Money', 'is_cash' => false, 'is_active' => true, 'requires_reference' => true],
                ['code' => 'telebirr', 'name' => 'Telebirr', 'is_cash' => false, 'is_active' => true, 'requires_reference' => true],
                ['code' => 'cbe_birr', 'name' => 'CBE Birr', 'is_cash' => false, 'is_active' => true, 'requires_reference' => true],
                ['code' => 'card', 'name' => 'Card', 'is_cash' => false, 'is_active' => true, 'requires_reference' => true],
                ['code' => 'bank_transfer', 'name' => 'Bank Transfer', 'is_cash' => false, 'is_active' => true, 'requires_reference' => true],
                ['code' => 'credit', 'name' => 'Credit Account', 'is_cash' => false, 'is_active' => true, 'requires_reference' => false],
            ];

            foreach ($initialPaymentMethods as $pm) {
                DB::table('payment_methods')->insertOrIgnore(array_merge($pm, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        });

        $methodsMap = DB::table('payment_methods')->pluck('id', 'code');
        $cashId = $methodsMap['cash'] ?? null;

        // 2. Add payment_method_id to payments & backfill while suspending payments triggers
        MigrationHelper::runStep($file, 'payments', 'add payment_method_id column and backfill existing payments', function () use ($methodsMap, $cashId): void {
            MigrationHelper::ensureForeignColumn(
                table: 'payments',
                column: 'payment_method_id',
                referencedTable: 'payment_methods',
                addColumnCallback: function (Blueprint $table): void {
                    $table->foreignId('payment_method_id')
                        ->nullable()
                        ->after('sale_id')
                        ->constrained('payment_methods')
                        ->restrictOnDelete();
                },
                restrictOnDelete: true,
            );

            if (DB::table('payments')->whereNull('payment_method_id')->exists()) {
                AppendOnly::withoutTriggers('payments', function () use ($methodsMap, $cashId): void {
                    foreach ($methodsMap as $code => $id) {
                        DB::table('payments')
                            ->whereNull('payment_method_id')
                            ->where('method', $code)
                            ->update(['payment_method_id' => $id]);
                    }

                    if ($cashId) {
                        DB::table('payments')
                            ->whereNull('payment_method_id')
                            ->update(['payment_method_id' => $cashId]);
                    }
                });
            } else {
                AppendOnly::create('payments', blockUpdate: true, blockDelete: true);
            }

            AppendOnly::addCheckConstraint('payments', 'chk_payments_amount', 'amount > 0', 'NEW.amount > 0');
            AppendOnly::addCheckConstraint(
                'payments',
                'chk_payments_method',
                "method IN ('cash', 'mobile_money', 'card', 'bank_transfer', 'telebirr', 'cbe_birr', 'credit')",
                "NEW.method IN ('cash', 'mobile_money', 'card', 'bank_transfer', 'telebirr', 'cbe_birr', 'credit')"
            );
        }, true);

        // 3. Add payment_method_id to sale_returns
        MigrationHelper::runStep($file, 'sale_returns', 'add payment_method_id column and backfill existing returns', function () use ($methodsMap, $cashId): void {
            MigrationHelper::ensureForeignColumn(
                table: 'sale_returns',
                column: 'payment_method_id',
                referencedTable: 'payment_methods',
                addColumnCallback: function (Blueprint $table): void {
                    $table->foreignId('payment_method_id')
                        ->nullable()
                        ->after('total_refund')
                        ->constrained('payment_methods')
                        ->restrictOnDelete();
                },
                restrictOnDelete: true,
            );

            foreach ($methodsMap as $code => $id) {
                DB::table('sale_returns')
                    ->whereNull('payment_method_id')
                    ->where('payment_method', $code)
                    ->update(['payment_method_id' => $id]);
            }
            if ($cashId) {
                DB::table('sale_returns')
                    ->whereNull('payment_method_id')
                    ->update(['payment_method_id' => $cashId]);
            }
        }, true);

        // 4. expense_categories (idempotent)
        MigrationHelper::runStep($file, 'expense_categories', 'create expense_categories table and seed defaults', function (): void {
            MigrationHelper::createTableIfNotExists('expense_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 100);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $initialExpenseCategories = [
                ['code' => 'rent', 'name' => 'Rent', 'is_active' => true],
                ['code' => 'salaries', 'name' => 'Salaries & Wages', 'is_active' => true],
                ['code' => 'utilities', 'name' => 'Utilities (Water, Electricity, Internet)', 'is_active' => true],
                ['code' => 'transport', 'name' => 'Transport & Logistics', 'is_active' => true],
                ['code' => 'maintenance', 'name' => 'Repairs & Maintenance', 'is_active' => true],
                ['code' => 'supplies', 'name' => 'Store & Office Supplies', 'is_active' => true],
                ['code' => 'other', 'name' => 'Other Operational Expenses', 'is_active' => true],
            ];

            foreach ($initialExpenseCategories as $ec) {
                DB::table('expense_categories')->insertOrIgnore(array_merge($ec, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }, true);

        // 5. Add expense_category_id to expenses and ensure delete-protection trigger across SQLite/MySQL/MariaDB
        MigrationHelper::runStep($file, 'expenses', 'add expense_category_id column, backfill, and apply no-delete trigger', function (): void {
            MigrationHelper::ensureForeignColumn(
                table: 'expenses',
                column: 'expense_category_id',
                referencedTable: 'expense_categories',
                addColumnCallback: function (Blueprint $table): void {
                    $table->foreignId('expense_category_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('expense_categories')
                        ->restrictOnDelete();
                },
                restrictOnDelete: true,
            );

            $expCatMap = DB::table('expense_categories')->pluck('id', 'code');
            foreach ($expCatMap as $code => $id) {
                DB::table('expenses')
                    ->whereNull('expense_category_id')
                    ->where('category', $code)
                    ->update(['expense_category_id' => $id]);
            }

            $otherId = $expCatMap['other'] ?? null;
            if ($otherId) {
                DB::table('expenses')
                    ->whereNull('expense_category_id')
                    ->update(['expense_category_id' => $otherId]);
            }

            $driver = MigrationHelper::driver();
            $msg = 'Expenses cannot be deleted; corrections must be made via reversal entries.';
            DB::unprepared('DROP TRIGGER IF EXISTS expenses_no_delete');
            if ($driver === 'sqlite') {
                DB::unprepared("CREATE TRIGGER expenses_no_delete BEFORE DELETE ON expenses BEGIN SELECT RAISE(ABORT, '{$msg}'); END;");
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::unprepared("CREATE TRIGGER expenses_no_delete BEFORE DELETE ON expenses FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$msg}'");
            }
        }, true);
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'expense_category_id')) {
            MigrationHelper::dropColumnsIfExist('expenses', ['expense_category_id']);
        }

        Schema::dropIfExists('expense_categories');

        if (Schema::hasTable('sale_returns') && Schema::hasColumn('sale_returns', 'payment_method_id')) {
            MigrationHelper::dropColumnsIfExist('sale_returns', ['payment_method_id']);
        }

        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'payment_method_id')) {
            MigrationHelper::dropColumnsIfExist('payments', ['payment_method_id']);
        }

        Schema::dropIfExists('payment_methods');
    }
};
