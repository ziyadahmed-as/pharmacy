<?php

namespace App\Reports\Definitions\Consolidated\Staff;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Sales\SalesByStaffReport;
use App\Reports\Definitions\Staff\StaffPerformanceReportDefinition;

/**
 * Consolidated Report 15: Staff Performance & Productivity
 *
 * Merges: staff_performance + sales_by_staff
 */
class StaffPerformanceProductivityReport extends BaseConsolidatedReport
{
    public function key(): string { return 'staff_performance_productivity'; }

    public function name(): string
    {
        return __('reports.staff_performance_productivity_name', [], 'en') ?: 'Staff Performance & Productivity';
    }

    public function category(): string { return 'staff'; }

    public function description(): string
    {
        return __('reports.staff_performance_productivity_desc', [], 'en')
            ?: 'Sales, transactions, units sold, dispensing activity, shift hours, and individual staff performance summaries.';
    }

    public function canView(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }
        // Staff can view their own performance; OW/PM see all
        return $user->hasAnyRole([Role::Owner, Role::PharmacyManager, Role::PharmacyStaff]);
    }

    public function constituents(): array
    {
        return [
            'staff_performance' => new StaffPerformanceReportDefinition,
            'sales_by_staff'    => new SalesByStaffReport,
        ];
    }
}
