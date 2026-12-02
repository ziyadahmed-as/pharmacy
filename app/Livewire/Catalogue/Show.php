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

        if (Schema::hasColumn('batches', 'quantity_on_hand')) {
            $batches = $this->product->batches()
                ->where(function ($q) {
                    $q->where('quantity_on_hand', '>', 0)
                        ->orWhere('quarantine_qty', '>', 0);
                })
                ->orderBy('expiry_date', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $fefoRank = 0;
            foreach ($batches as $batch) {
                $expDate = $batch->expiry_date ? Carbon::parse($batch->expiry_date)->startOfDay() : null;
                $daysLeft = $expDate ? (int) $todayStart->diffInDays($expDate, false) : null;
                $isExpired = $daysLeft !== null && $daysLeft <= 0;
                $isSellable = $batch->status === Batch::STATUS_SELLABLE && ! $isExpired && $batch->quantity_on_hand > 0;

                $qoh = (int) $batch->quantity_on_hand;
                $qQty = (int) $batch->quarantine_qty;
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
                    'status'             => $isExpired && $batch->status === Batch::STATUS_SELLABLE ? 'EXPIRED' : $batch->status,
                    'fefo_rank'          => $rank,
                    'supplier_name'      => $batch->supplier_name,
                    'unit_cost'          => $canViewCost ? $batch->unit_cost : null,
                    'stock_value'        => ($canViewCost && $isSellable && $batch->unit_cost !== null) ? ($qoh * (int) $batch->unit_cost) : null,
                ];
            }
        } else {
            $sellableQty = $this->product->totalAvailableQuantity();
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
