<?php

namespace App\Livewire\Prescriptions;

use App\Actions\Customers\ViewHealthFields;
use App\Actions\Prescriptions\RejectPrescription;
use App\Actions\Prescriptions\VerifyPrescription;
use App\Enums\Role;
use App\Models\Prescription;
use App\Models\Sale;
use App\Services\AuditLogger;
use App\Services\FefoBatchResolver;
use App\Services\PriceResolver;
use App\Services\ProductImageService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Prescription Details')]
class Show extends Component
{
    use WithPagination;

    #[Locked]
    public Prescription $prescription;

    public int $salesPerPage = 10;

    // Patient health fields state
    public bool $viewingHealth = false;

    public ?array $healthFields = null;

    // Clinical Verification checklist
    public bool $checkAuthenticity = false;

    public bool $checkCompleteness = false;

    public bool $checkDrug = false;

    public bool $checkDose = false;

    public bool $checkQuantity = false;

    // Rejection state
    public bool $showRejectModal = false;

    public string $rejectionReason = '';

    public ?string $errorMessage = null;

    public ?string $successMessage = null;

    public function mount(Prescription $prescription): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('prescriptions.view'), 403);
        abort_unless($prescription->isVisibleTo($user), 403);

        $this->prescription = $prescription;
        $this->prescription->loadMissing(['customer', 'prescriber', 'lines.product', 'creator', 'verifier', 'rejecter']);

        // Audit view of prescription (UC-23 STEP 3)
        AuditLogger::record(
            action: 'prescription.viewed',
            subject: $prescription,
            old: [],
            new: [
                'prescription_number' => $prescription->prescription_number,
                'status' => $prescription->status,
            ],
            metadata: ['customer_id' => $prescription->customer_id],
            user: $user,
            description: "Prescription {$prescription->prescription_number} viewed"
        );
    }

    public function viewHealthFields(): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('customers.health.view'), 403);

        $this->healthFields = app(ViewHealthFields::class)->execute($user, $this->prescription->customer);
        $this->viewingHealth = true;
    }

    public function statusBadgeClass(): string
    {
        return match ($this->prescription->status) {
            Prescription::STATUS_REGISTERED => 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300 border-sky-200 dark:border-sky-800',
            Prescription::STATUS_PENDING_VERIFICATION => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 border-amber-200 dark:border-amber-800',
            Prescription::STATUS_VERIFIED => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
            Prescription::STATUS_PARTIALLY_DISPENSED => 'bg-violet-100 text-violet-800 dark:bg-violet-950 dark:text-violet-300 border-violet-200 dark:border-violet-800',
            Prescription::STATUS_FULLY_DISPENSED => 'bg-teal-100 text-teal-800 dark:bg-teal-950 dark:text-teal-300 border-teal-200 dark:border-teal-800',
            Prescription::STATUS_REJECTED => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300 border-rose-200 dark:border-rose-800',
            Prescription::STATUS_CANCELLED => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border-slate-200 dark:border-slate-700',
            Prescription::STATUS_EXPIRED => 'bg-orange-100 text-orange-800 dark:bg-orange-950 dark:text-orange-300 border-orange-200 dark:border-orange-800',
            default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border-slate-200 dark:border-slate-700',
        };
    }

    public function statusLabel(): string
    {
        return $this->prescription->statusLabel();
    }

    public function areAllChecksCompleted(): bool
    {
        return $this->checkAuthenticity
            && $this->checkCompleteness
            && $this->checkDrug
            && $this->checkDose
            && $this->checkQuantity;
    }

    public function verify(VerifyPrescription $action): void
    {
        $this->errorMessage = null;

        if (! $this->areAllChecksCompleted()) {
            $this->errorMessage = __('prescriptions.all_checks_required');

            return;
        }

        try {
            $this->prescription = $action->execute(Auth::user(), $this->prescription);
            $this->successMessage = __('prescriptions.prescription_verified_successfully');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openRejectModal(): void
    {
        $this->errorMessage = null;
        $this->rejectionReason = '';
        $this->showRejectModal = true;
    }

    public function closeRejectModal(): void
    {
        $this->showRejectModal = false;
        $this->rejectionReason = '';
    }

    public function reject(RejectPrescription $action): void
    {
        $this->errorMessage = null;

        if (trim($this->rejectionReason) === '') {
            $this->errorMessage = __('prescriptions.rejection_reason_required');

            return;
        }

        try {
            $this->prescription = $action->execute(Auth::user(), $this->prescription, $this->rejectionReason);
            $this->showRejectModal = false;
            $this->successMessage = __('prescriptions.prescription_rejected_successfully');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function updatedSalesPerPage(): void
    {
        $this->resetPage('salesPage');
    }

    public function loadIntoPos(): void
    {
        $this->errorMessage = null;
        $user = Auth::user();
        if (! $user || $user->hasRole(Role::SystemAdmin) || ! $this->prescription->isVisibleTo($user)) {
            abort(403);
        }

        $this->prescription->load(['customer', 'lines.product.units']);

        if (! $this->prescription->isDispensable()) {
            $this->errorMessage = __('prescriptions.not_dispensable', ['status' => $this->prescription->statusLabel()]);
            return;
        }
        if ($this->prescription->isExpiredForDispensing() || $this->prescription->isExpired()) {
            $this->errorMessage = __('prescriptions.dispensing_expired');
            return;
        }

        $cartItems = [];
        $warnings = [];
        foreach ($this->prescription->lines as $pLine) {
            $remaining = $pLine->remainingQuantity();
            $product = $pLine->product;
            if ($remaining <= 0 || ! $product || ! $product->is_active) {
                continue;
            }
            $eligible = FefoBatchResolver::getEligibleBatches($product);
            $available = $eligible->sum(fn ($b) => FefoBatchResolver::batchAvailableQuantity($b));
            if ($available <= 0) {
                $warnings[] = "Prescribed product \"{$product->brand}\" currently has no eligible sellable stock.";
                continue;
            }
            $price = PriceResolver::at($product, null);
            if (! $price) {
                $warnings[] = "No selling price configured for \"{$product->brand}\".";
                continue;
            }
            $qtyToLoad = min($remaining, $available);
            $allocations = FefoBatchResolver::previewAllocations($product, $qtyToLoad);
            $earliest = $allocations[0]['batch'] ?? $eligible->first();

            $cartItems[] = [
                'temp_id'               => (string) \Illuminate\Support\Str::uuid(),
                'product_id'            => $product->id,
                'brand'                 => $product->brand,
                'generic_name'          => $product->generic_name ?? '',
                'strength'              => $product->strength,
                'dosage_form'           => $product->dosage_form,
                'classification'        => $product->classification,
                'prescription_required' => (bool) $product->prescription_required || in_array($product->classification, ['rx', 'controlled'], true),
                'unit_id'               => null,
                'unit_name'             => $product->unit ?: 'piece',
                'unit_factor'           => 1,
                'available_units'       => [],
                'quantity'              => $qtyToLoad,
                'quantity_prescribed'   => (int) $pLine->quantity_prescribed,
                'unit_price'            => (int) $price->price,
                'subtotal'              => $qtyToLoad * (int) $price->price,
                'batch_id'              => $earliest->id,
                'batch_no'              => $earliest->batch_no,
                'expiry_date'           => $earliest->expiry_date?->format('Y-m-d') ?? '-',
                'supplier_name'         => $earliest->supplier_name ?? '—',
                'fefo_allocations'      => array_map(fn ($a) => [
                    'batch_id' => $a['batch']->id,
                    'batch_no' => $a['batch']->batch_no,
                    'expiry'   => $a['batch']->expiry_date?->format('Y-m-d') ?? '-',
                    'supplier' => $a['batch']->supplier_name ?? '—',
                    'quantity' => $a['quantity'],
                ], $allocations),
                'is_fefo_override'      => false,
                'override_reason'       => null,
                'available_batches'     => $eligible->map(fn ($b) => [
                    'id'       => $b->id,
                    'batch_no' => $b->batch_no,
                    'expiry'   => $b->expiry_date?->format('Y-m-d') ?? '-',
                    'stock'    => FefoBatchResolver::batchAvailableQuantity($b),
                    'supplier' => $b->supplier_name ?? '—',
                ])->all(),
                'thumbnail_url'         => ProductImageService::thumbnailUrl($product->thumbnail_path ?? null),
                'rx_linked'             => true,
                'prescription_line_id'  => $pLine->id,
            ];
        }

        if (empty($cartItems)) {
            $this->errorMessage = $warnings ? implode(' ', $warnings) : 'No remaining prescribed medicines with sellable stock to load into POS.';
            return;
        }

        session([
            'pos_preload_cart'            => $cartItems,
            'pos_preload_prescription_id' => $this->prescription->id,
            'pos_preload_customer_id'     => $this->prescription->customer_id,
            'pos_preload_warnings'        => $warnings,
        ]);

        $this->redirect(route('pos.sale'), navigate: false);
    }

    public function render(): View
    {
        $this->prescription->load([
            'lines.product',
            'lines.dispensingEvents.batch',
            'lines.dispensingEvents.user',
            'lines.dispensingEvents.sale',
            'customer',
            'statusHistory.user',
            'replacedBy',
            'verifier',
            'rejecter',
        ]);

        $user = Auth::user();
        abort_unless($user && $this->prescription->isVisibleTo($user), 403);

        $salesPerPage = in_array($this->salesPerPage, [10, 25, 50, 100], true) ? $this->salesPerPage : 10;
        $linkedSales = Schema::hasTable('sales')
            ? Sale::query()
                ->where('prescription_id', $this->prescription->id)
                ->with(['user:id,name', 'payments'])
                ->withCount('lines')
                ->latest('id')
                ->paginate($salesPerPage, ['*'], 'salesPage')
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, $salesPerPage);

        return view('livewire.prescriptions.show', [
            'statusBadgeClass' => $this->statusBadgeClass(),
            'statusLabel' => $this->statusLabel(),
            'canVerify' => $user->hasPermission('prescriptions.verify') && $this->prescription->isPendingVerification(),
            'canViewHealth' => $user->hasPermission('customers.health.view') && $this->prescription->customer?->consent_given,
            'linkedSales' => $linkedSales,
        ]);
    }
}
