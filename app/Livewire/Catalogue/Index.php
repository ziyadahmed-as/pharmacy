<?php

namespace App\Livewire\Catalogue;

use App\Actions\Catalogue\DeactivateProduct;
use App\Actions\Catalogue\ReactivateProduct;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Services\NearestExpiryQuery;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $classification = '';

    #[Url]
    public string $categoryId = '';

    #[Url]
    public string $status = 'all'; // all, active, inactive

    #[Url]
    public string $expiryFilter = 'all'; // all, expiring_30, expiring_60, expiring_90, expired, out_of_stock

    #[Url]
    public string $sortBy = 'nearest_expiry'; // nearest_expiry, brand_asc, lowest_stock, highest_stock

    public ?int $expandedProductId = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingClassification(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryId(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingExpiryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSortBy(): void
    {
        $this->resetPage();
    }

    public function toggleBatches(int $productId): void
    {
        $this->expandedProductId = ($this->expandedProductId === $productId) ? null : $productId;
    }

    public function deactivate(int $productId, DeactivateProduct $action): void
    {
        $product = Product::findOrFail($productId);
        $action->execute($product, 'Deactivated via catalogue screen', Auth::user());
        session()->flash('message', __('catalogue.product_deactivated_success'));
    }

    public function reactivate(int $productId, ReactivateProduct $action): void
    {
        $product = Product::findOrFail($productId);
        $action->execute($product, 'Reactivated via catalogue screen', Auth::user());
        session()->flash('message', __('catalogue.product_reactivated_success'));
    }

    public function deleteProduct(int $productId): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasRole(\App\Enums\Role::Owner), 403);

        $product = Product::findOrFail($productId);
        if ($product->batches()->exists() || \App\Models\SaleLine::where('product_id', $product->id)->exists()) {
            session()->flash('error', __('catalogue.cannot_delete_used_product'));

            return;
        }

        $product->delete();
        session()->flash('message', __('catalogue.product_deleted_success'));
    }

    public function render()
    {
        $user = Auth::user();
        if (! $user || (! $user->hasPermission('catalogue.view') && ! $user->hasPermission('catalogue.manage'))) {
            abort(403);
        }

        $canViewCost = $user->hasPermission('cost.view');
        $today = now()->toDateString();
        $hasQtyCol = Schema::hasColumn('batches', 'quantity_on_hand');

        $query = Product::query()
            ->with(['category', 'units', 'latestPrice'])
            ->addSelect('products.*');

        if ($hasQtyCol) {
            $minExpirySub = DB::table('batches as b_min')
                ->selectRaw('MIN(b_min.expiry_date)')
                ->whereColumn('b_min.product_id', 'products.id')
                ->where('b_min.status', Batch::STATUS_SELLABLE)
                ->where('b_min.expiry_date', '>', $today)
                ->where('b_min.quantity_on_hand', '>', 0);

            $sellableQtySub = DB::table('batches as b_qty')
                ->selectRaw('COALESCE(SUM(b_qty.quantity_on_hand), 0)')
                ->whereColumn('b_qty.product_id', 'products.id')
                ->where('b_qty.status', Batch::STATUS_SELLABLE)
                ->where('b_qty.expiry_date', '>', $today)
                ->where('b_qty.quantity_on_hand', '>', 0);

            $query->selectSub($minExpirySub, 'min_expiry')
                ->selectSub($sellableQtySub, 'sellable_qty');
        }

        if ($this->search !== '') {
            $term = trim($this->search);
            $query->where(function ($q) use ($term) {
                $q->where('brand', 'like', "%{$term}%")
                    ->orWhere('generic_name', 'like', "%{$term}%")
                    ->orWhere('product_code', 'like', "%{$term}%")
                    ->orWhere('registration_number', 'like', "%{$term}%");
            });
        }

        if ($this->classification !== '') {
            $query->where('classification', $this->classification);
        }

        if ($this->categoryId !== '') {
            $query->where('category_id', $this->categoryId);
        }

        if ($this->status === 'active') {
            $query->where('is_active', true);
        } elseif ($this->status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($hasQtyCol) {
            switch ($this->expiryFilter) {
                case 'expiring_30':
                case 'expiring_60':
                case 'expiring_90':
                    $days = (int) str_replace('expiring_', '', $this->expiryFilter);
                    $cutoff = now()->addDays($days)->toDateString();
                    $query->whereExists(function ($q) use ($today, $cutoff) {
                        $q->select(DB::raw(1))
                            ->from('batches')
                            ->whereColumn('batches.product_id', 'products.id')
                            ->where('batches.status', Batch::STATUS_SELLABLE)
                            ->where('batches.quantity_on_hand', '>', 0)
                            ->where('batches.expiry_date', '>', $today)
                            ->where('batches.expiry_date', '<=', $cutoff);
                    });
                    break;

                case 'expired':
                    $query->whereExists(function ($q) use ($today) {
                        $q->select(DB::raw(1))
                            ->from('batches')
                            ->whereColumn('batches.product_id', 'products.id')
                            ->where('batches.expiry_date', '<=', $today)
                            ->where(function ($sub) {
                                $sub->where('batches.quantity_on_hand', '>', 0)
                                    ->orWhere('batches.quarantine_qty', '>', 0);
                            });
                    });
                    break;

                case 'out_of_stock':
                    $query->whereNotExists(function ($q) use ($today) {
                        $q->select(DB::raw(1))
                            ->from('batches')
                            ->whereColumn('batches.product_id', 'products.id')
                            ->where('batches.status', Batch::STATUS_SELLABLE)
                            ->where('batches.expiry_date', '>', $today)
                            ->where('batches.quantity_on_hand', '>', 0);
                    });
                    break;
            }

            match ($this->sortBy) {
                'nearest_expiry' => $query->orderByRaw('CASE WHEN min_expiry IS NULL THEN 1 ELSE 0 END ASC, min_expiry ASC, products.brand ASC'),
                'lowest_stock'   => $query->orderBy('sellable_qty', 'asc')->orderBy('products.brand', 'asc'),
                'highest_stock'  => $query->orderBy('sellable_qty', 'desc')->orderBy('products.brand', 'asc'),
                default          => $query->orderBy('products.brand', 'asc'),
            };
        } else {
            $query->orderBy('brand');
        }

        $products = $query->paginate(20);
        $categories = Category::orderBy('name')->get();

        // Batch-load all relevant batches for the current page in one query (no N+1).
        $pageIds = $products->pluck('id')->all();
        $batchesByProduct = collect();

        if ($hasQtyCol && ! empty($pageIds)) {
            $batchesByProduct = Batch::query()
                ->whereIn('product_id', $pageIds)
                ->where(function ($q) {
                    $q->where('quantity_on_hand', '>', 0)
                        ->orWhere('quarantine_qty', '>', 0);
                })
                ->orderBy('expiry_date', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->groupBy('product_id');
        }

        $availableQty = [];
        $productStockMeta = [];
        $todayStart = now()->startOfDay();

        foreach ($products as $p) {
            if (! $hasQtyCol) {
                $qty = $p->totalAvailableQuantity();
                $availableQty[$p->id] = $qty;
                $productStockMeta[$p->id] = [
                    'sellable_qty'           => $qty,
                    'quarantine_qty'         => 0,
                    'expired_qty'            => 0,
                    'sellable_batches_count' => 0,
                    'next_batch'             => null,
                    'stock_value'            => null,
                    'batches'                => [],
                ];
                continue;
            }

            $pBatches = $batchesByProduct->get($p->id, collect());
            $sellableQty = 0;
            $quarantineQty = 0;
            $expiredQty = 0;
            $sellableBatchesCount = 0;
            $stockValue = 0;
            $nextBatch = null;
            $batchRows = [];
            $fefoRank = 0;

            foreach ($pBatches as $batch) {
                $expDate = $batch->expiry_date ? Carbon::parse($batch->expiry_date)->startOfDay() : null;
                $daysLeft = $expDate ? (int) $todayStart->diffInDays($expDate, false) : null;
                $isExpired = $daysLeft !== null && $daysLeft <= 0;
                $isSellableBatch = $batch->status === Batch::STATUS_SELLABLE && ! $isExpired && $batch->quantity_on_hand > 0;

                $qoh = (int) $batch->quantity_on_hand;
                $qQty = (int) $batch->quarantine_qty;
                $quarantineQty += $qQty;

                $rank = null;
                if ($isSellableBatch) {
                    $fefoRank++;
                    $rank = $fefoRank;
                    $sellableQty += $qoh;
                    $sellableBatchesCount++;
                    if ($canViewCost && $batch->unit_cost !== null) {
                        $stockValue += $qoh * (int) $batch->unit_cost;
                    }
                    if ($nextBatch === null) {
                        $nextBatch = [
                            'batch_no'    => $batch->batch_no,
                            'expiry_date' => $batch->expiry_date?->format('Y-m-d'),
                            'days_left'   => $daysLeft,
                            'qty'         => $qoh,
                            'colour'      => NearestExpiryQuery::expiryColour($daysLeft),
                            'unit_cost'   => $canViewCost ? $batch->unit_cost : null,
                        ];
                    }
                } elseif ($isExpired && $qoh > 0) {
                    $expiredQty += $qoh;
                }

                $batchRows[] = [
                    'id'          => $batch->id,
                    'batch_no'    => $batch->batch_no,
                    'expiry_date' => $batch->expiry_date?->format('Y-m-d'),
                    'days_left'   => $daysLeft,
                    'colour'      => NearestExpiryQuery::expiryColour($daysLeft),
                    'qty'         => $qoh,
                    'quarantine'  => $qQty,
                    'status'      => $isExpired && $batch->status === Batch::STATUS_SELLABLE ? 'EXPIRED' : $batch->status,
                    'fefo_rank'   => $rank,
                    'unit_cost'   => $canViewCost ? $batch->unit_cost : null,
                    'value'       => ($canViewCost && $isSellableBatch && $batch->unit_cost !== null) ? ($qoh * (int) $batch->unit_cost) : null,
                ];
            }

            $availableQty[$p->id] = $sellableQty;
            $productStockMeta[$p->id] = [
                'sellable_qty'           => $sellableQty,
                'quarantine_qty'         => $quarantineQty,
                'expired_qty'            => $expiredQty,
                'sellable_batches_count' => $sellableBatchesCount,
                'next_batch'             => $nextBatch,
                'stock_value'            => $canViewCost ? $stockValue : null,
                'batches'                => $batchRows,
            ];
        }

        // Manager & Owner summary strip (clean single-query aggregates)
        $summary = [
            'active_products'           => Product::where('is_active', true)->count(),
            'total_left_units'          => 0,
            'expiring_90_units'         => 0,
            'expired_quarantine_units'  => 0,
            'total_stock_value'         => $canViewCost ? 0 : null,
            'at_risk_value'             => $canViewCost ? 0 : null,
        ];

        if ($hasQtyCol) {
            $cutoff90 = now()->addDays(90)->toDateString();

            if (\Illuminate\Support\Facades\Schema::hasColumn('batches', 'quantity_on_hand')) {
                $agg = DB::table('batches as b')
                    ->join('products as p', 'p.id', '=', 'b.product_id')
                    ->where('p.is_active', true)
                    ->selectRaw(
                        'COALESCE(SUM(CASE WHEN b.status = ? AND b.expiry_date > ? THEN b.quantity_on_hand ELSE 0 END), 0) as total_left_units,
                         COALESCE(SUM(CASE WHEN b.status = ? AND b.expiry_date > ? AND b.expiry_date <= ? THEN b.quantity_on_hand ELSE 0 END), 0) as expiring_90_units,
                         COALESCE(SUM(CASE WHEN b.expiry_date <= ? THEN b.quantity_on_hand + b.quarantine_qty ELSE b.quarantine_qty END), 0) as expired_quarantine_units',
                        [Batch::STATUS_SELLABLE, $today, Batch::STATUS_SELLABLE, $today, $cutoff90, $today]
                    )
                    ->first();
            } else {
                $agg = DB::table('batches as b')
                    ->join('products as p', 'p.id', '=', 'b.product_id')
                    ->join('batch_stocks as bs', 'bs.batch_id', '=', 'b.id')
                    ->where('p.is_active', true)
                    ->selectRaw(
                        "COALESCE(SUM(CASE WHEN bs.status = 'sellable' AND b.expiry_date > ? THEN bs.quantity ELSE 0 END), 0) as total_left_units,
                         COALESCE(SUM(CASE WHEN bs.status = 'sellable' AND b.expiry_date > ? AND b.expiry_date <= ? THEN bs.quantity ELSE 0 END), 0) as expiring_90_units,
                         COALESCE(SUM(CASE WHEN b.expiry_date <= ? OR bs.status = 'quarantine' THEN bs.quantity ELSE 0 END), 0) as expired_quarantine_units",
                        [$today, $today, $cutoff90, $today]
                    )
                    ->first();
            }

            $summary['total_left_units'] = (int) ($agg->total_left_units ?? 0);
            $summary['expiring_90_units'] = (int) ($agg->expiring_90_units ?? 0);
            $summary['expired_quarantine_units'] = (int) ($agg->expired_quarantine_units ?? 0);

            if ($canViewCost) {
                $valAgg = DB::table('batches as b')
                    ->join('products as p', 'p.id', '=', 'b.product_id')
                    ->where('p.is_active', true)
                    ->selectRaw(
                        'COALESCE(SUM(CASE WHEN b.status = ? AND b.expiry_date > ? THEN b.quantity_on_hand * COALESCE(b.unit_cost, 0) ELSE 0 END), 0) as total_stock_value,
                         COALESCE(SUM(CASE WHEN b.status = ? AND b.expiry_date <= ? THEN b.quantity_on_hand * COALESCE(b.unit_cost, 0) ELSE 0 END), 0) as at_risk_value',
                        [Batch::STATUS_SELLABLE, $today, Batch::STATUS_SELLABLE, $cutoff90]
                    )
                    ->first();

                $summary['total_stock_value'] = (int) ($valAgg->total_stock_value ?? 0);
                $summary['at_risk_value'] = (int) ($valAgg->at_risk_value ?? 0);
            }
        }

        return view('livewire.catalogue.index', [
            'products'         => $products,
            'categories'       => $categories,
            'availableQty'     => $availableQty,
            'productStockMeta' => $productStockMeta,
            'summary'          => $summary,
            'canManage'        => $user->hasPermission('catalogue.manage'),
            'canEditBasic'     => $user->hasPermission('catalogue.edit_basic'),
            'canViewCost'      => $canViewCost,
        ])->layout('layouts.app', ['title' => __('catalogue.title')]);
    }
}
