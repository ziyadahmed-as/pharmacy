<?php

namespace App\Reports\Definitions\Consolidated\Sales;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Sales\SalesByCategoryReport;
use App\Reports\Definitions\Sales\SalesByProductReport;
use App\Reports\Definitions\Sales\SalesByStaffReport;

/**
 * Consolidated Report 2: Product & Category Sales Performance
 *
 * Merges: sales_by_product + sales_by_category + sales_by_staff
 */
class ProductCategorySalesReport extends BaseConsolidatedReport
{
    public function key(): string { return 'product_category_sales'; }

    public function name(): string
    {
        return __('reports.product_category_sales_name', [], 'en') ?: 'Product & Category Sales Performance';
    }

    public function category(): string { return 'sales'; }

    public function description(): string
    {
        return __('reports.product_category_sales_desc', [], 'en')
            ?: 'Sales by product, category rankings, gross margins, and staff sales performance.';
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
            'sales_by_product'  => new SalesByProductReport,
            'sales_by_category' => new SalesByCategoryReport,
            'sales_by_staff'    => new SalesByStaffReport,
        ];
    }
}
