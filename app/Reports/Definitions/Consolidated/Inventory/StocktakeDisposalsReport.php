<?php

namespace App\Reports\Definitions\Consolidated\Inventory;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\Audit\AuditDisposalsReport;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Compliance\ComplianceDisposalsReport;
use App\Reports\Definitions\Inventory\InventoryDisposalsReturnsReport;
use App\Reports\Definitions\Inventory\StocktakeVarianceReport;

/**
 * Consolidated Report 8: Stocktake, Disposals & Supplier Returns
 *
 * Merges: stocktake_variance + inventory_disposals_returns
 *       + compliance_disposals + audit_disposals
 */
class StocktakeDisposalsReport extends BaseConsolidatedReport
{
    public function key(): string { return 'stocktake_disposals'; }

    public function name(): string
    {
        return __('reports.stocktake_disposals_name', [], 'en') ?: 'Stocktake, Disposals & Supplier Returns';
    }

    public function category(): string { return 'inventory'; }

    public function description(): string
    {
        return __('reports.stocktake_disposals_desc', [], 'en')
            ?: 'Physical stocktake variances, disposal write-offs, supplier returns, and destruction documentation.';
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
            'stocktake_variance'          => new StocktakeVarianceReport,
            'inventory_disposals_returns' => new InventoryDisposalsReturnsReport,
            'compliance_disposals'        => new ComplianceDisposalsReport,
            'audit_disposals'             => new AuditDisposalsReport,
        ];
    }
}
