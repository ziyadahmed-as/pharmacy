<?php

namespace App\Livewire\Catalogue;

use App\Models\Batch;
use App\Models\Product;
use App\Services\NearestExpiryQuery;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class Show extends Component
{
    public Product $product;

    public function mount(Product $product): void
    {
        $this->product = $product->load([
            'category.parent',
            'units',
            'prices.user',
            'drugInformation.updater',
            'substitutes.latestPrice',
        ]);
    }

    public function render()
    {
        $user = Auth::user();
        if (! $user || (! $user->hasPermission('catalogue.view') && ! $user->hasPermission('catalogue.manage'))) {
            abort(403);
        }

        $canViewCost = $user->hasPermission('cost.view');
        $todayStart = now()->startOfDay();
        $batchRows = [];
        $sellableQty = 0;
        $quarantineQty = 0;
        $expiredQty = 0;
        $totalStockValue = 0;

        $hasQtyCol = Schema::hasColumn('batches', 'quantity_on_hand');

        $batches = $hasQtyCol
            ? $this->product->batches()
                ->where(function ($q) {
                    $q->where('quantity_on_hand', '>', 0)
                        ->orWhere('quarantine_qty', '>', 0);
                })
                ->orderBy('expiry_date', 'asc')
                ->orderBy('id', 'asc')
                ->get()
            : $this->product->batches()
                ->with('stocks')
                ->whereHas('stocks', fn ($q) => $q->where('quantity', '>', 0))
                ->orderBy('expiry_date', 'asc')
                ->orderBy('id', 'asc')
                ->get();

        $fefoRank = 0;
        foreach ($batches as $batch) {
            $expDate = $batch->expiry_date ? Carbon::parse($batch->expiry_date)->startOfDay() : null;
            $daysLeft = $expDate ? (int) $todayStart->diffInDays($expDate, false) : null;
            $isExpired = $daysLeft !== null && $daysLeft <= 0;

            $qoh = $hasQtyCol
                ? (int) $batch->quantity_on_hand
                : (int) $batch->stocks->where('status', 'sellable')->sum('quantity');
            $qQty = $hasQtyCol
                ? (int) $batch->quarantine_qty
                : (int) $batch->stocks->where('status', 'quarantine')->sum('quantity');
            $batchStatus = $hasQtyCol
                ? $batch->status
                : ($qoh > 0 ? Batch::STATUS_SELLABLE : Batch::STATUS_DEPLETED);

            $isSellable = $batchStatus === Batch::STATUS_SELLABLE && ! $isExpired && $qoh > 0;
            $quarantineQty += $qQty;

            $rank = null;
            if ($isSellable) {
                $fefoRank++;
                $rank = $fefoRank;
                $sellableQty += $qoh;
                if ($canViewCost && $batch->unit_cost !== null) {
                    $totalStockValue += $qoh * (int) $batch->unit_cost;
                }
            } elseif ($isExpired && $qoh > 0) {
                $expiredQty += $qoh;
            }

            $batchRows[] = [
                'batch_no'           => $batch->batch_no,
                'manufacturing_date' => $batch->manufacturing_date?->format('Y-m-d'),
                'expiry_date'        => $batch->expiry_date?->format('Y-m-d'),
                'days_left'          => $daysLeft,
                'colour'             => NearestExpiryQuery::expiryColour($daysLeft),
                'qty'                => $qoh,
                'quarantine_qty'     => $qQty,
                'status'             => $isExpired && $batchStatus === Batch::STATUS_SELLABLE ? 'EXPIRED' : $batchStatus,
                'fefo_rank'          => $rank,
                'supplier_name'      => $batch->supplier_name,
                'unit_cost'          => $canViewCost ? $batch->unit_cost : null,
                'stock_value'        => ($canViewCost && $isSellable && $batch->unit_cost !== null) ? ($qoh * (int) $batch->unit_cost) : null,
            ];
        }

        return view('livewire.catalogue.show', [
            'canManage'       => $user->hasPermission('catalogue.manage'),
            'canEditBasic'    => $user->hasPermission('catalogue.edit_basic'),
            'canViewCost'     => $canViewCost,
            'availableQty'    => $sellableQty,
            'quarantineQty'   => $quarantineQty,
            'expiredQty'      => $expiredQty,
            'totalStockValue' => $canViewCost ? $totalStockValue : null,
            'batchRows'       => $batchRows,
        ])->layout('layouts.app', ['title' => $this->product->brand]);
    }
}
