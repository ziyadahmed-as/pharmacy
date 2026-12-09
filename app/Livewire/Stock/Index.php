<?php

namespace App\Livewire\Stock;

use App\Models\Category;
use App\Models\Product;
use App\Models\StorageLocation;
use App\Services\AuditLogger;
use App\Services\StockOnHandQuery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Stock on Hand view with batch-level expansion and quarantine separation (UC-11 Step 2).
 * Strictly hides cost from pharmacy_staff (BR-06, AC-16).
 *
 * @uc UC-11 @fr FR-2.10, 7.2 @br BR-06 @ac AC-16
 */
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $filter = '';

    #[Url]
    public ?int $category_id = null;

    #[Url]
    public ?int $location_id = null;

    /** @var array<int, bool> */
    public array $expanded = [];

    public function mount(): void
    {
        $this->authorizeView();
    }

    private function authorizeView(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission('stock.view'), 403);
    }

    public function updating($property): void
    {
        if (in_array($property, ['search', 'filter', 'category_id', 'location_id'], true)) {
            $this->resetPage();
        }
    }

    public function toggleExpand(int $productId): void
    {
        if (isset($this->expanded[$productId])) {
            unset($this->expanded[$productId]);
        } else {
            $this->expanded[$productId] = true;
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filter', 'category_id', 'location_id']);
        $this->resetPage();
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        return array_filter([
            'search' => $this->search ?: null,
            'filter' => $this->filter ?: null,
            'category_id' => $this->category_id ?: null,
            'location_id' => $this->location_id ?: null,
        ]);
    }

    #[Locked]
    public ?int $editingBatchId = null;
    public string $editingUnitCost = '';

    public function startEditCost(int $batchId, ?int $currentCostSantim = null): void
    {
        $user = Auth::user();
        abort_unless($user && ! $user->isSystemAdmin() && $user->hasPermission('cost.view'), 403);
        $this->editingBatchId = $batchId;
        $this->editingUnitCost = $currentCostSantim !== null ? number_format($currentCostSantim / 100, 2, '.', '') : '';
    }

    public function cancelEditCost(): void
    {
        $this->editingBatchId = null;
        $this->editingUnitCost = '';
    }

    public function saveBatchCost(): void
    {
        $user = Auth::user();
        abort_unless($user && ! $user->isSystemAdmin() && $user->hasPermission('cost.view'), 403);
        $this->validate([
            'editingUnitCost' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ]);

        $batch = \App\Models\Batch::findOrFail($this->editingBatchId);
        $oldCost = $batch->unit_cost;
        $newCost = (int) round((float) $this->editingUnitCost * 100);
        $batch->update(['unit_cost' => $newCost]);

        AuditLogger::record(
            action: 'stock.batch_cost.updated',
            subject: $batch,
            old: ['unit_cost' => $oldCost],
            new: ['unit_cost' => $newCost],
            metadata: ['product_id' => $batch->product_id, 'batch_no' => $batch->batch_no],
            user: $user,
        );

        $this->cancelEditCost();
        session()->flash('message', __('catalogue.price_updated_success') ?? 'Batch unit cost updated.');
    }

    public function render()
    {
        $this->authorizeView();
        $viewer = Auth::user();
        $canViewCost = $viewer->hasPermission('cost.view');

        $query = new StockOnHandQuery($this->filters());
        $products = $query->builder($viewer)->paginate(20);

        // Pre-compute metrics for each product on the page
        $productMetrics = [];
        foreach ($products as $product) {
            $productMetrics[$product->id] = StockOnHandQuery::metrics($product, $canViewCost);
        }

        // Compute summary totals across matching scope (capped to avoid loading huge catalogues into memory)
        $summarySource = $products->total() <= 500 && $products->total() > count($products->items())
            ? $query->builder($viewer)->get()
            : $products->getCollection();

        $stockSummary = [
            'sku_count' => $products->total(),
            'sellable_units' => 0,
            'quarantine_units' => 0,
            'low_or_out_count' => 0,
            'expiring_count' => 0,
            'total_valuation' => $canViewCost ? 0 : null,
        ];

        foreach ($summarySource as $sp) {
            $sm = $productMetrics[$sp->id] ?? StockOnHandQuery::metrics($sp, $canViewCost);
            $stockSummary['sellable_units'] += $sm['total_sellable'];
            $stockSummary['quarantine_units'] += $sm['total_quarantine'];
            if ($sm['total_sellable'] === 0 || ($sp->reorder_level > 0 && $sm['total_sellable'] <= $sp->reorder_level)) {
                $stockSummary['low_or_out_count']++;
            }
            if ($sm['has_near_expiry'] || $sm['has_expired']) {
                $stockSummary['expiring_count']++;
            }
            if ($canViewCost && $sm['total_valuation'] !== null) {
                $stockSummary['total_valuation'] += $sm['total_valuation'];
            }
        }

        // Expiry-window thresholds from Settings (default [90,60,30]) — used by blade for colour coding.
        $rawWindows = setting('inventory.near_expiry_alert_days', [90, 60, 30]);
        $expiryWindows = is_array($rawWindows) ? $rawWindows : [90, 60, 30];
        rsort($expiryWindows); // ensure descending: [90, 60, 30]

        $hasActiveFilters = trim($this->search) !== ''
            || $this->filter !== ''
            || $this->category_id !== null
            || $this->location_id !== null;

        return view('livewire.stock.index', [
            'products'         => $products,
            'productMetrics'   => $productMetrics,
            'stockSummary'     => $stockSummary,
            'categories'       => Schema::hasTable('categories') ? Category::orderBy('name')->get(['id', 'name']) : collect(),
            'locations'        => Schema::hasTable('storage_locations') ? StorageLocation::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']) : collect(),
            'canViewCost'      => $canViewCost,
            'canExport'        => $canViewCost,
            'canReceiveStock'  => $viewer->hasPermission('stock.receive'),
            'hasActiveFilters' => $hasActiveFilters,
            'exportQuery'      => http_build_query($this->filters()),
            'expiryWindows'    => $expiryWindows,   // [90, 60, 30] descending
        ])->layout('layouts.app', ['title' => __('nav.stock_on_hand')]);
    }
}
