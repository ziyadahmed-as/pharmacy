<?php

namespace App\Reports\Definitions\Consolidated\Sales;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Sales\CustomerPurchaseHistoryReport;
use App\Reports\Definitions\Sales\SalesByPaymentMethodReport;
use App\Reports\Definitions\Sales\SalesSummaryReport;

/**
 * Consolidated Report 1: Sales Summary & Revenue Analysis
 *
 * Merges: sales_summary + sales_by_payment_method + customer_purchase_history
 */
class SalesRevenueAnalysisReport extends BaseConsolidatedReport
{
    public function key(): string { return 'sales_revenue_analysis'; }

    public function name(): string
    {
        return __('reports.sales_revenue_analysis_name', [], 'en') ?: 'Sales Summary & Revenue Analysis';
    }

    public function category(): string { return 'sales'; }

    public function description(): string
    {
        return __('reports.sales_revenue_analysis_desc', [], 'en')
            ?: 'Gross sales, net sales, payment methods, revenue trends, and customer purchase history.';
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
            'sales_summary'             => new SalesSummaryReport,
            'sales_by_payment_method'   => new SalesByPaymentMethodReport,
            'customer_purchase_history' => new CustomerPurchaseHistoryReport,
        ];
    }
}
