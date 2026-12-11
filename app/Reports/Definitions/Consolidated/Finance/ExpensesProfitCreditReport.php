<?php

namespace App\Reports\Definitions\Consolidated\Finance;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\Audit\AuditPriceChangesReport;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Finance\CreditAgeingReport;
use App\Reports\Definitions\Finance\ExpensesByCategoryReport;

/**
 * Consolidated Report 10: Expenses, Profit & Credit Receivables
 *
 * Merges: expenses_by_category + credit_ageing + audit_price_changes
 */
class ExpensesProfitCreditReport extends BaseConsolidatedReport
{
    public function key(): string { return 'expenses_profit_credit'; }

    public function name(): string
    {
        return __('reports.expenses_profit_credit_name', [], 'en') ?: 'Expenses, Profit & Credit Receivables';
    }

    public function category(): string { return 'finance'; }

    public function description(): string
    {
        return __('reports.expenses_profit_credit_desc', [], 'en')
            ?: 'Operating expenses by category, outstanding credit receivables ageing, and selling price change history.';
    }

    public function canView(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }
        return $user->hasRole(Role::Owner) || $user->hasRole(Role::PharmacyManager);
    }

    public function constituents(): array
    {
        return [
            'expenses_by_category' => new ExpensesByCategoryReport,
            'credit_ageing'        => new CreditAgeingReport,
            'audit_price_changes'  => new AuditPriceChangesReport,
        ];
    }
}
