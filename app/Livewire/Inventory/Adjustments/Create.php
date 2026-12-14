<?php

namespace App\Livewire\Inventory\Adjustments;

use App\Actions\Inventory\RequestStockAdjustment;
use App\Enums\Role;
use App\Models\AdjustmentRequest;
use App\Models\Batch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Request Stock Adjustment')]
class Create extends Component
{
    use WithFileUploads;

    // ── Product & batch selection ────────────────────────────────────────────
    public string  $product_search = '';
    public ?int    $product_id     = null;
    public ?int    $batch_id       = null;

    // ── Adjustment details ───────────────────────────────────────────────────
    public string  $sub_reason      = AdjustmentRequest::SUB_DAMAGE;
    public ?int    $quantity         = null;
    public string  $written_reason   = '';
    public string  $reference_number = '';

    // ── Photo upload ─────────────────────────────────────────────────────────
    public mixed   $photo = null;

    // ── Controlled drug witness ──────────────────────────────────────────────
    public ?int    $second_person_id = null;

    // ── UI state ─────────────────────────────────────────────────────────────
    public ?string $errorMessage = null;

    // ── Sub-reason definitions ───────────────────────────────────────────────
    /** @return array<string, array{label: string, icon: string, description: string, direction: string}> */
    public static function subReasonConfig(): array
    {
        return [
            AdjustmentRequest::SUB_DAMAGE => [
                'label'       => 'Damaged Products',
                'icon'        => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                'description' => 'Products physically damaged (broken packaging, spills, drops).',
                'direction'   => 'deduct',
                'color'       => 'rose',
            ],
            AdjustmentRequest::SUB_EXPIRED => [
                'label'       => 'Expired Products',
                'icon'        => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                'description' => 'Products that have passed their expiry date and cannot be sold.',
                'direction'   => 'deduct',
                'color'       => 'orange',
            ],
            AdjustmentRequest::SUB_BROKEN_CONTAMINATED => [
                'label'       => 'Broken / Contaminated',
                'icon'        => 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16',
                'description' => 'Items broken during handling or contaminated and no longer saleable.',
                'direction'   => 'deduct',
                'color'       => 'amber',
            ],
            AdjustmentRequest::SUB_LOST_MISSING => [
                'label'       => 'Lost / Missing Stock',
                'icon'        => 'M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                'description' => 'Stock that cannot be located after thorough search (possible theft or misplacement).',
                'direction'   => 'deduct',
                'color'       => 'red',
            ],
            AdjustmentRequest::SUB_COUNT_CORRECTION => [
                'label'       => 'Stock Count Correction',
                'icon'        => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z',
                'description' => 'Correcting the system quantity to match the physically counted quantity (can add or remove).',
                'direction'   => 'both',
                'color'       => 'blue',
            ],
            AdjustmentRequest::SUB_RETURNED_UNSELLABLE => [
                'label'       => 'Returned / Unsellable',
                'icon'        => 'M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6',
                'description' => 'Products returned by patients and cannot be reshelved or resold.',
                'direction'   => 'deduct',
                'color'       => 'purple',
            ],
            AdjustmentRequest::SUB_OTHER => [
                'label'       => 'Other Authorized Adjustment',
                'icon'        => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4',
                'description' => 'Any other authorized inventory correction with documented justification.',
                'direction'   => 'deduct',
                'color'       => 'slate',
            ],
            AdjustmentRequest::SUB_FOUND_STOCK => [
                'label'       => 'Found Stock',
                'icon'        => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                'description' => 'Extra stock discovered during a physical count — adds to inventory.',
                'direction'   => 'add',
                'color'       => 'teal',
            ],
        ];
    }

    public function mount(): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('stock.adjust.request'), 403);
    }

    // ── Product search ───────────────────────────────────────────────────────

    public function updatedSubReason(): void
    {
        if ($this->product_id && ! $this->stockedProductQuery(false)->where('id', $this->product_id)->exists()) {
            $this->product_id = null;
            $this->batch_id = null;
            $this->product_search = '';

            return;
        }

        if ($this->batch_id && ! $this->isAddition) {
            $batch = Batch::with('batchStocks')->find($this->batch_id);
            if (! $batch || $batch->sellableStockQuantity() <= 0) {
                $this->batch_id = null;
            }
        }
    }

    public function updatedProductSearch(): void
    {
        $this->product_id = null;
        $this->batch_id   = null;
    }

    public function selectProduct(int $productId): void
    {
        $product = $this->stockedProductQuery(false)->find($productId);
        if (! $product) {
            $this->product_id = null;
            $this->batch_id   = null;

            return;
        }

        $this->product_id = $product->id;
        $this->product_search = trim($product->brand . ' ' . ($product->strength ?? '') . ' (' . $product->generic_name . ')');
        $batches = $this->availableBatches;
        $this->batch_id = $batches->count() === 1 ? $batches->first()->id : null;
    }

    public function clearSelectedProduct(): void
    {
        $this->product_id     = null;
        $this->batch_id       = null;
        $this->product_search = '';
    }

    public function updatedProductId($value): void
    {
        $id = $value !== null && $value !== '' ? (int) $value : null;
        if (! $id) {
            $this->product_id = null;
            $this->batch_id   = null;

            return;
        }

        $product = $this->stockedProductQuery(false)->find($id);
        if (! $product) {
            $this->product_id = null;
            $this->batch_id   = null;

            return;
        }

        $this->product_id = $product->id;
        $batches = $this->availableBatches;
        $this->batch_id = $batches->count() === 1 ? $batches->first()->id : null;
    }

    // ── Computed properties ──────────────────────────────────────────────────

    private function stockedProductQuery(bool $applySearch = true)
    {
        $query = Product::query()
            ->where('is_active', true)
            ->withSum(['batchStocks as sellable_stock' => fn ($q) => $q->where('batch_stocks.status', 'sellable')], 'batch_stocks.quantity');

        if ($this->isAddition) {
            $query->whereHas('batches');
        } else {
            $query->whereHas('batchStocks', function ($q) {
                $q->where('batch_stocks.status', 'sellable')->where('batch_stocks.quantity', '>', 0);
            });
        }

        $term = trim($this->product_search);
        if ($applySearch && $term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('brand', 'like', '%' . $term . '%')
                  ->orWhere('generic_name', 'like', '%' . $term . '%')
                  ->orWhere('product_code', 'like', '%' . $term . '%')
                  ->orWhere('barcode', 'like', '%' . $term . '%');
            });
        }

        return $query->orderBy('brand');
    }

    public function getStockedProductsProperty(): Collection
    {
        return $this->stockedProductQuery(! (bool) $this->product_id)
            ->limit(100)
            ->get();
    }

    public function getMatchingProductsProperty(): Collection
    {
        if (trim($this->product_search) === '' || $this->product_id) {
            return collect();
        }

        return $this->stockedProductQuery(true)
            ->limit(12)
            ->get();
    }

    public function getAvailableBatchesProperty(): Collection
    {
        if (! $this->product_id) {
            return collect();
        }

        $batches = Batch::query()
            ->where('product_id', $this->product_id)
            ->with(['batchStocks'])
            ->orderBy('expiry_date')
            ->get();

        if (! $this->isAddition) {
            return $batches->filter(fn (Batch $b) => $b->sellableStockQuantity() > 0)->values();
        }

        return $batches;
    }

    public function getSelectedBatchProperty(): ?Batch
    {
        if (! $this->batch_id) {
            return null;
        }

        return Batch::with(['product', 'batchStocks'])->find($this->batch_id);
    }

    public function getWitnessUsersProperty(): Collection
    {
        $user = Auth::user();

        return User::query()
            ->where('is_active', true)
            ->where('id', '!=', $user?->id)
            ->whereDoesntHave('roles', function ($q) {
                $q->where('name', Role::SystemAdmin->value);
            })
            ->orderBy('name')
            ->get();
    }

    /** Whether the sub_reason is an addition (increases inventory). */
    public function getIsAdditionProperty(): bool
    {
        return in_array($this->sub_reason, AdjustmentRequest::additionSubReasons(), true);
    }

    public function getSignedQuantityProperty(): int
    {
        $qty = abs((int) $this->quantity);
        return $this->isAddition ? $qty : -$qty;
    }

    public function getProjectedStockProperty(): ?int
    {
        $batch = $this->selectedBatch;
        if (! $batch || ! $this->quantity) {
            return null;
        }

        return $batch->sellableStockQuantity() + $this->signedQuantity;
    }

    public function getIsControlledProperty(): bool
    {
        $batch = $this->selectedBatch;
        return $batch && $batch->product->classification === 'controlled';
    }

    public function getRequiresRecountEstimatedProperty(): bool
    {
        $batch = $this->selectedBatch;
        if (! $batch || ! $this->quantity) {
            return false;
        }

        $thresholdEtb = setting('inventory.adjustment_value_threshold');
        if ($thresholdEtb === null || $thresholdEtb === '') {
            return true;
        }

        $thresholdSantim      = (int) round(((float) $thresholdEtb) * 100);
        $estimatedValueSantim = abs($this->signedQuantity) * ($batch->unit_cost ?? 0);

        return $estimatedValueSantim > $thresholdSantim;
    }

    // ── Submit ───────────────────────────────────────────────────────────────

    public function submit(RequestStockAdjustment $action): void
    {
        $this->errorMessage = null;

        $user = Auth::user();
        if (! $user) {
            abort(401);
        }

        $this->validate([
            'batch_id'        => ['required', 'exists:batches,id'],
            'sub_reason'      => ['required', 'string'],
            'quantity'        => ['required', 'integer', 'min:1'],
            'written_reason'  => ['required', 'string', 'min:3', 'max:1000'],
            'reference_number'=> ['nullable', 'string', 'max:100'],
            'photo'           => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:5120'],
            'second_person_id'=> [
                $this->isControlled ? 'required' : 'nullable',
                'nullable',
                'exists:users,id',
            ],
        ]);

        // Resolve reason_type from sub_reason
        $reasonType = AdjustmentRequest::subReasonToType($this->sub_reason, $this->isAddition);

        // Handle photo upload
        $photoPath = null;
        if ($this->photo) {
            $ext       = $this->photo->getClientOriginalExtension();
            $photoPath = $this->photo->storeAs('adjustments', Str::uuid() . ".{$ext}", 'private');
        }

        try {
            $action->execute($user, [
                'batch_id'         => (int) $this->batch_id,
                'reason_type'      => $reasonType,
                'sub_reason'       => $this->sub_reason,
                'reference_number' => $this->reference_number ?: null,
                'photo_path'       => $photoPath,
                'quantity'         => (int) $this->quantity,
                'written_reason'   => $this->written_reason,
                'second_person_id' => $this->second_person_id ? (int) $this->second_person_id : null,
            ]);

            session()->flash('success', __('catalogue.adjustment_requested_successfully'));

            $this->redirect(route('inventory.adjustments.index'), navigate: true);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    // ─────────────────────────────────────────────────────────────────────────

    public function render(): View
    {
        $user = Auth::user();

        return view('livewire.inventory.adjustments.create', [
            'canViewCost'   => $user?->hasPermission('cost.view') ?? false,
            'subReasonCfg'  => self::subReasonConfig(),
        ]);
    }
}
