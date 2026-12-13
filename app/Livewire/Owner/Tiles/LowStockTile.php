<?php

namespace App\Livewire\Owner\Tiles;

use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
class LowStockTile extends Component
{
    public function placeholder(): View
    {
        return view('livewire.owner.tiles.placeholder');
    }

    public function render(): View
    {
        // 1. Total low stock alert count (simple COUNT — no data loaded)
        $activeAlertsCount = StockAlert::where('status', 'active')
            ->whereIn('type', ['low_stock', 'critical_stock', 'out_of_stock'])
            ->count();

        // 2. Database-level filter: products where sellable stock <= reorder_level
        // Uses a HAVING clause so PHP never loads the full product table.
        $lowStockProducts = Product::query()
            ->select(['id', 'brand', 'generic_name', 'strength', 'reorder_level'])
            ->where('is_active', true)
            ->where('reorder_level', '>', 0)
            ->withSum(['batchStocks as sellable_stock' => fn ($q) => $q->where('batch_stocks.status', 'sellable')], 'quantity')
            ->having('sellable_stock', '<=', \Illuminate\Support\Facades\DB::raw('reorder_level'))
            ->orderByRaw('COALESCE(sellable_stock, 0) ASC')
            ->limit(4)
            ->get();

        $totalLowStockCount = max($activeAlertsCount, $lowStockProducts->count());

        return view('livewire.owner.tiles.low-stock-tile', [
            'totalLowStockCount' => $totalLowStockCount,
            'lowStockProducts' => $lowStockProducts,
            'reportUrl' => route('reports.run', ['type' => 'inventory-low-stock']),
        ]);
    }
}
