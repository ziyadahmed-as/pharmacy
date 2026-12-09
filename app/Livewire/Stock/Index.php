<?php

namespace App\Livewire\Stock;

use App\Models\Category;
use App\Models\Product;
use App\Models\StorageLocation;
use App\Services\AuditLogger;
use App\Services\StockOnHandQuery;
use Illuminate\Support\Facades\Auth;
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

        // Expiry-window thresholds from Settings (default [90,60,30]) — used by blade for colour coding.
        $rawWindows = setting('inventory.near_expiry_alert_days', [90, 60, 30]);
        $expiryWindows = is_array($rawWindows) ? $rawWindows : [90, 60, 30];
        rsort($expiryWindows); // ensure descending: [90, 60, 30]

        return view('livewire.stock.index', [
            'products'       => $products,
            'productMetrics' => $productMetrics,
            'categories'     => Category::orderBy('name')->get(['id', 'name']),
            'locations'      => StorageLocation::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'canViewCost'    => $canViewCost,
            'canExport'      => $canViewCost,
            'exportQuery'    => http_build_query($this->filters()),
            'expiryWindows'  => $expiryWindows,   // [90, 60, 30] descending
        ])->layout('layouts.app', ['title' => __('nav.stock_on_hand')]);
    }
}
