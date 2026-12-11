<?php

namespace App\Reports\Definitions\Consolidated\Finance;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Finance\CashShiftSummaryReport;
use App\Reports\Definitions\Finance\DailyClosingHistoryReport;

/**
 * Consolidated Report 9: Cash, Payments & Shift Reconciliation
 *
 * Merges: cash_shift_summary + daily_closing_history
 */
class CashPaymentsReconciliationReport extends BaseConsolidatedReport
{
    public function key(): string { return 'cash_payments_reconciliation'; }

    public function name(): string
    {
        return __('reports.cash_payments_reconciliation_name', [], 'en') ?: 'Cash, Payments & Shift Reconciliation';
    }

    public function category(): string { return 'finance'; }

    public function description(): string
    {
        return __('reports.cash_payments_reconciliation_desc', [], 'en')
            ?: 'Cash shift summaries, expected vs counted cash, variances, and daily closing history.';
    }

    public function canView(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }
        return $user->hasAnyRole([Role::Owner, Role::PharmacyManager, Role::PharmacyStaff]);
    }

    public function constituents(): array
    {
        return [
            'cash_shift_summary'    => new CashShiftSummaryReport,
            'daily_closing_history' => new DailyClosingHistoryReport,
        ];
    }
}
