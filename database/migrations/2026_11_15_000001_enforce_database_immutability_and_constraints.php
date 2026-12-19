<?php

use App\Support\AppendOnly;
use App\Support\MigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Enforce database-level immutability, check constraints, and RESTRICT on delete.
     */
    public function up(): void
    {
        $file = __FILE__;

        // 1. Replace cascadeOnDelete and nullOnDelete with restrictOnDelete (idempotently)
        Schema::disableForeignKeyConstraints();

        $fkRestrictions = [
            ['audit_logs', 'user_id', 'users'],
            ['sale_lines', 'sale_id', 'sales'],
            ['sale_lines', 'unit_id', 'product_units'],
            ['payments', 'sale_id', 'sales'],
            ['sales', 'customer_id', 'customers'],
            ['sales', 'prescription_id', 'prescriptions'],
            ['sale_return_lines', 'sale_return_id', 'sale_returns'],
            ['batch_stocks', 'batch_id', 'batches'],
            ['batches', 'product_id', 'products'],
            ['stock_receipt_lines', 'stock_receipt_id', 'stock_receipts'],
            ['quarantine_records', 'batch_id', 'batches'],
            ['prescription_lines', 'prescription_id', 'prescriptions'],
            ['prescription_status_histories', 'prescription_id', 'prescriptions'],
            ['dispensing_events', 'prescription_line_id', 'prescription_lines'],
            ['dispensing_events', 'sale_id', 'sales'],
            ['prescriptions', 'verified_by', 'users'],
            ['prescriptions', 'rejected_by', 'users'],
            ['shift_cash_movements', 'shift_id', 'shifts'],
            ['password_histories', 'user_id', 'users'],
            ['identity_verifications', 'user_id', 'users'],
            ['identity_verifications', 'admin_id', 'users'],
            ['daily_closings', 'verified_by', 'users'],
        ];

        try {
            foreach ($fkRestrictions as [$table, $column, $referenced]) {
                MigrationHelper::runStep(
                    $file,
                    $table,
                    "enforce ON DELETE RESTRICT foreign key on {$column} -> {$referenced}",
                    fn () => MigrationHelper::ensureForeignKeyRestrict($table, $column, $referenced),
                    true
                );
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // 2. Add CHECK constraints (STEP 3)
        $checks = [
            ['batch_stocks', 'chk_batch_stocks_quantity', 'quantity >= 0', 'NEW.quantity >= 0'],
            ['batch_stocks', 'chk_batch_stocks_status', "status IN ('sellable', 'quarantine')", "NEW.status IN ('sellable', 'quarantine')"],
            ['sale_lines', 'chk_sale_lines_quantity', 'quantity > 0', 'NEW.quantity > 0'],
            ['sale_lines', 'chk_sale_lines_subtotal', 'subtotal >= 0', 'NEW.subtotal >= 0'],
            ['sale_lines', 'chk_sale_lines_unit_price', 'unit_price >= 0', 'NEW.unit_price >= 0'],
            ['payments', 'chk_payments_amount', 'amount > 0', 'NEW.amount > 0'],
            ['payments', 'chk_payments_method', "method IN ('cash', 'mobile_money', 'card', 'bank_transfer', 'telebirr', 'cbe_birr', 'credit')", "NEW.method IN ('cash', 'mobile_money', 'card', 'bank_transfer', 'telebirr', 'cbe_birr', 'credit')"],
            ['sales', 'chk_sales_total', 'total >= 0', 'NEW.total >= 0'],
            ['sales', 'chk_sales_status', "status IN ('completed', 'voided')", "NEW.status IN ('completed', 'voided')"],
            ['stock_movements', 'chk_stock_movements_type', "type IN ('receipt', 'sale', 'sale_void', 'return', 'quarantine', 'adjustment', 'disposal', 'supplier_return', 'return_from_customer', 'return_quarantine', 'reversal')", "NEW.type IN ('receipt', 'sale', 'sale_void', 'return', 'quarantine', 'adjustment', 'disposal', 'supplier_return', 'return_from_customer', 'return_quarantine', 'reversal')"],
            ['stock_movements', 'chk_stock_movements_stock_status', "stock_status IN ('sellable', 'quarantine')", "NEW.stock_status IN ('sellable', 'quarantine')"],
            ['shifts', 'chk_shifts_status', "status IN ('open', 'closed')", "NEW.status IN ('open', 'closed')"],
            ['shifts', 'chk_shifts_opening_float', 'opening_float >= 0', 'NEW.opening_float >= 0'],
            ['daily_closings', 'chk_daily_closings_status', "status IN ('open', 'locked')", "NEW.status IN ('open', 'locked')"],
            ['approval_requests', 'chk_approval_requests_status', "status IN ('pending', 'approved', 'rejected', 'expired', 'cancelled')", "NEW.status IN ('pending', 'approved', 'rejected', 'expired', 'cancelled')"],
            ['held_sales', 'chk_held_sales_status', "status IN ('held', 'resumed', 'discarded')", "NEW.status IN ('held', 'resumed', 'discarded')"],
            ['prescriptions', 'chk_prescriptions_status', "status IN ('registered', 'pending_verification', 'verified', 'partially_dispensed', 'fully_dispensed', 'rejected', 'cancelled', 'expired')", "NEW.status IN ('registered', 'pending_verification', 'verified', 'partially_dispensed', 'fully_dispensed', 'rejected', 'cancelled', 'expired')"],
        ];

        foreach ($checks as [$table, $name, $expr, $sqliteExpr]) {
            MigrationHelper::runStep(
                $file,
                $table,
                "ensure CHECK constraint {$name}",
                fn () => AppendOnly::addCheckConstraint($table, $name, $expr, $sqliteExpr),
                true
            );
        }

        // 3. Apply AppendOnly immutability triggers (STEP 2)
        $triggers = [
            ['audit_logs', true, true],
            ['controlled_drug_register', true, true],
            ['stock_movements', true, true],
            ['approval_requests', false, true],
            ['sales', true, true],
            ['sale_lines', true, true],
            ['payments', true, true],
        ];

        foreach ($triggers as [$table, $blockUpdate, $blockDelete]) {
            MigrationHelper::runStep(
                $file,
                $table,
                "ensure AppendOnly immutability triggers on {$table}",
                fn () => AppendOnly::create($table, blockUpdate: $blockUpdate, blockDelete: $blockDelete),
                true
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        AppendOnly::drop('payments');
        AppendOnly::drop('sale_lines');
        AppendOnly::drop('sales');
        AppendOnly::drop('approval_requests', dropUpdate: false, dropDelete: true);
        AppendOnly::drop('stock_movements');
        AppendOnly::drop('controlled_drug_register');
        AppendOnly::drop('audit_logs');

        AppendOnly::dropCheckConstraint('prescriptions', 'chk_prescriptions_status');
        AppendOnly::dropCheckConstraint('held_sales', 'chk_held_sales_status');
        AppendOnly::dropCheckConstraint('approval_requests', 'chk_approval_requests_status');
        AppendOnly::dropCheckConstraint('daily_closings', 'chk_daily_closings_status');
        AppendOnly::dropCheckConstraint('shifts', 'chk_shifts_opening_float');
        AppendOnly::dropCheckConstraint('shifts', 'chk_shifts_status');
        AppendOnly::dropCheckConstraint('stock_movements', 'chk_stock_movements_stock_status');
        AppendOnly::dropCheckConstraint('stock_movements', 'chk_stock_movements_type');
        AppendOnly::dropCheckConstraint('sales', 'chk_sales_status');
        AppendOnly::dropCheckConstraint('sales', 'chk_sales_total');
        AppendOnly::dropCheckConstraint('payments', 'chk_payments_method');
        AppendOnly::dropCheckConstraint('payments', 'chk_payments_amount');
        AppendOnly::dropCheckConstraint('sale_lines', 'chk_sale_lines_unit_price');
        AppendOnly::dropCheckConstraint('sale_lines', 'chk_sale_lines_subtotal');
        AppendOnly::dropCheckConstraint('sale_lines', 'chk_sale_lines_quantity');
        AppendOnly::dropCheckConstraint('batch_stocks', 'chk_batch_stocks_status');
        AppendOnly::dropCheckConstraint('batch_stocks', 'chk_batch_stocks_quantity');

        // Revert foreign keys
        Schema::disableForeignKeyConstraints();

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('sale_lines', function (Blueprint $table) {
            $table->dropForeign(['sale_id']);
            $table->foreign('sale_id')->references('id')->on('sales')->cascadeOnDelete();
            $table->dropForeign(['unit_id']);
            $table->foreign('unit_id')->references('id')->on('product_units')->nullOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['sale_id']);
            $table->foreign('sale_id')->references('id')->on('sales')->cascadeOnDelete();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();
            $table->dropForeign(['prescription_id']);
            $table->foreign('prescription_id')->references('id')->on('prescriptions')->nullOnDelete();
        });

        Schema::table('sale_return_lines', function (Blueprint $table) {
            $table->dropForeign(['sale_return_id']);
            $table->foreign('sale_return_id')->references('id')->on('sale_returns')->cascadeOnDelete();
        });

        Schema::table('batch_stocks', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->foreign('batch_id')->references('id')->on('batches')->cascadeOnDelete();
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        Schema::table('stock_receipt_lines', function (Blueprint $table) {
            $table->dropForeign(['stock_receipt_id']);
            $table->foreign('stock_receipt_id')->references('id')->on('stock_receipts')->cascadeOnDelete();
        });

        Schema::table('quarantine_records', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->foreign('batch_id')->references('id')->on('batches')->cascadeOnDelete();
        });

        Schema::table('prescription_lines', function (Blueprint $table) {
            $table->dropForeign(['prescription_id']);
            $table->foreign('prescription_id')->references('id')->on('prescriptions')->cascadeOnDelete();
        });

        Schema::table('prescription_status_histories', function (Blueprint $table) {
            $table->dropForeign(['prescription_id']);
            $table->foreign('prescription_id')->references('id')->on('prescriptions')->cascadeOnDelete();
        });

        Schema::table('dispensing_events', function (Blueprint $table) {
            $table->dropForeign(['prescription_line_id']);
            $table->foreign('prescription_line_id')->references('id')->on('prescription_lines')->cascadeOnDelete();
            $table->dropForeign(['sale_id']);
            $table->foreign('sale_id')->references('id')->on('sales')->nullOnDelete();
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
            $table->dropForeign(['rejected_by']);
            $table->foreign('rejected_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('shift_cash_movements', function (Blueprint $table) {
            $table->dropForeign(['shift_id']);
            $table->foreign('shift_id')->references('id')->on('shifts')->cascadeOnDelete();
        });

        Schema::table('password_histories', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('identity_verifications', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->dropForeign(['admin_id']);
            $table->foreign('admin_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('daily_closings', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::enableForeignKeyConstraints();
    }
};
