<?php

namespace App\Reports\Definitions\Consolidated\Sales;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Sales\SalesByBatchReport;
use App\Reports\Definitions\Sales\SalesFEFOAllocationReport;

/**
 * Consolidated Report 3: Batch Sales & FEFO Traceability
 *
 * Merges: sales_by_batch + sales_fefo_allocation
 */
class BatchFefoTraceabilityReport extends BaseConsolidatedReport
{
    public function key(): string { return 'batch_fefo_traceability'; }

    public function name(): string
    {
        return __('reports.batch_fefo_traceability_name', [], 'en') ?: 'Batch Sales & FEFO Traceability';
    }

    public function category(): string { return 'sales'; }

    public function description(): string
    {
        return __('reports.batch_fefo_traceability_desc', [], 'en')
            ?: 'Batch-level sales breakdown with buying prices, gross profit, FEFO allocation history, and manual override details.';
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
            'sales_by_batch'        => new SalesByBatchReport,
            'sales_fefo_allocation' => new SalesFEFOAllocationReport,
        ];
    }
}
