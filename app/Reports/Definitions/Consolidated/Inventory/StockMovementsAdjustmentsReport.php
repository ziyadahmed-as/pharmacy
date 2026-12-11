<?php

namespace App\Reports\Definitions\Consolidated\Inventory;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\Audit\AuditAdjustmentsReport;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Inventory\InventoryLedgerReport;
use App\Reports\Definitions\Inventory\ProductMovementReport;

/**
 * Consolidated Report 7: Stock Movements, Adjustments & Traceability
 *
 * Merges: inventory_ledger + product_movement + audit_adjustments
 */
class StockMovementsAdjustmentsReport extends BaseConsolidatedReport
{
    public function key(): string { return 'stock_movements_adjustments'; }

    public function name(): string
    {
        return __('reports.stock_movements_adjustments_name', [], 'en') ?: 'Stock Movements, Adjustments & Traceability';
    }

    public function category(): string { return 'inventory'; }

    public function description(): string
    {
        return __('reports.stock_movements_adjustments_desc', [], 'en')
            ?: 'Complete stock movement ledger, product velocity analysis, and stock adjustment approvals.';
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
            'inventory_ledger'  => new InventoryLedgerReport,
            'product_movement'  => new ProductMovementReport,
            'audit_adjustments' => new AuditAdjustmentsReport,
        ];
    }
}
