<?php

namespace App\Reports\Definitions\Consolidated\Inventory;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Inventory\InventoryBatchTrackingReport;
use App\Reports\Definitions\Inventory\InventoryCurrentStockReport;
use App\Reports\Definitions\Inventory\StockValuationReport;

/**
 * Consolidated Report 5: Inventory Overview & Stock Valuation
 *
 * Merges: inventory_current_stock + stock_valuation + inventory_batch_tracking
 */
class InventoryStockValuationReport extends BaseConsolidatedReport
{
    public function key(): string { return 'inventory_stock_valuation'; }

    public function name(): string
    {
        return __('reports.inventory_stock_valuation_name', [], 'en') ?: 'Inventory Overview & Stock Valuation';
    }

    public function category(): string { return 'inventory'; }

    public function description(): string
    {
        return __('reports.inventory_stock_valuation_desc', [], 'en')
            ?: 'Current stock on hand by batch, buying price, inventory valuation at cost and selling price.';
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
            'inventory_current_stock'  => new InventoryCurrentStockReport,
            'stock_valuation'          => new StockValuationReport,
            'inventory_batch_tracking' => new InventoryBatchTrackingReport,
        ];
    }
}
