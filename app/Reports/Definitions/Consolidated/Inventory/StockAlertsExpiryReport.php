<?php

namespace App\Reports\Definitions\Consolidated\Inventory;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Inventory\InventoryExpiredReport;
use App\Reports\Definitions\Inventory\InventoryLowStockReport;
use App\Reports\Definitions\Inventory\InventoryNearExpiryReport;

/**
 * Consolidated Report 6: Stock Alerts & Expiry Management
 *
 * Merges: inventory_low_stock + inventory_near_expiry + inventory_expired
 */
class StockAlertsExpiryReport extends BaseConsolidatedReport
{
    public function key(): string { return 'stock_alerts_expiry'; }

    public function name(): string
    {
        return __('reports.stock_alerts_expiry_name', [], 'en') ?: 'Stock Alerts & Expiry Management';
    }

    public function category(): string { return 'inventory'; }

    public function description(): string
    {
        return __('reports.stock_alerts_expiry_desc', [], 'en')
            ?: 'Low-stock and out-of-stock items, near-expiry batches, expired and quarantined inventory.';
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
            'inventory_low_stock'   => new InventoryLowStockReport,
            'inventory_near_expiry' => new InventoryNearExpiryReport,
            'inventory_expired'     => new InventoryExpiredReport,
        ];
    }
}
