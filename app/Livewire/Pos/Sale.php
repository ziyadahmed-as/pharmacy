<?php

namespace App\Livewire\Pos;

use App\Actions\Sales\CompleteSale;
use App\Actions\Sales\DiscardHeldSale;
use App\Actions\Sales\HoldSale;
use App\Actions\Sales\ResumeSale;
use App\Exceptions\FefoOverrideException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\PaymentMismatchException;
use App\Exceptions\SellabilityException;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\HeldSale;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Services\CurrentShift;
use App\Services\FefoBatchResolver;
use App\Services\NearestExpiryQuery;
use App\Services\PriceResolver;
use App\Services\ProductImageService;
use App\Services\SellabilityGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Point of Sale')]
class Sale extends Component
{
    use WithFileUploads, WithPagination;
    // Pagination for the browse panel uses a named paginator so it doesn't
    // collide with any other paginated component on the page.
    protected string $paginationTheme = 'tailwind';

    /**
     * Search input for product barcode or name.
     */
    public string $search = '';

    public ?int $selectedPrescriptionId = null;

    /**
     * When true, the inline prescription creation drawer is open.
     * Cart state is preserved while it is open.
     */
    public bool $rxDrawerOpen = false;

    /**
     * Product that triggered the prescription detection popup (not yet in cart).
     * Null when no detection is active.
     */
    public ?int $pendingRxProductId = null;

    public string $pendingRxBrand = '';

    /**
     * Inline prescription quick-create form fields (used by rxDrawer).
     */
    public string $rxPrescriberName       = '';
    public string $rxPrescriberRegNo      = '';
    public string $rxPrescriptionDate     = '';
    public string $rxHospitalName         = '';
    public string $rxPatientName          = '';
    public string $rxPatientPhone         = '';
    public ?int   $rxPatientCustomerId    = null;
    public string $rxPatientSearch        = '';
    public array  $rxPatientSearchResults = [];

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $rxScan = null;

    /**
     * Medicine lines to add to the prescription at creation.
     * Each entry: ['product_id' => int|null, 'product_name' => string, 'dose' => string,
     *              'quantity' => int, 'search' => string, 'results' => array]
     * @var list<array<string,mixed>>
     */
    public array $rxMedicineLines = [];

    /**
     * Search results dropdown.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $searchResults = [];

    /**
     * Cart lines.
     *
     * @var array<int, array{
     *     temp_id: string,
     *     product_id: int,
     *     brand: string,
     *     generic_name: string,
     *     classification: string,
     *     unit_id: int|null,
     *     unit_name: string,
     *     available_units: array<int, array{id: int, name: string, factor: int}>,
     *     quantity: int,
     *     unit_price: int,
     *     subtotal: int,
     *     batch_id: int|null,
     *     batch_no: string,
     *     expiry_date: string,
     *     is_fefo_override: bool,
     *     override_reason: string|null,
     *     available_batches: array<int, array{id: int, batch_no: string, expiry: string, stock: int}>
     * }>
     */
    public array $cart = [];

    /**
     * Payment lines: array of ['method' => string, 'amount' => float|string, 'reference' => string]
     *
     * @var array<int, array{method: string, amount: float|int|string, reference: string}>
     */
    public array $payments = [];

    /**
     * Selected payment method to add.
     */
    public string $selectedPaymentMethod = 'cash';

    public float|int|string $paymentAmountInput = 0;

    public string $paymentReferenceInput = '';

    /**
     * Idempotency key for this sale attempt.
     */
    public string $idempotencyKey = '';

    /**
     * Selected batch override modal state.
     */
    public bool $overrideModalOpen = false;

    public ?string $overrideCartTempId = null;

    public ?int $overrideSelectedBatchId = null;

    public string $overrideReason = '';

    /**
     * Held sales state.
     */
    public bool $holdModalOpen = false;

    public string $holdReferenceInput = '';

    public bool $heldSalesModalOpen = false;

    /**
     * Customer selection & Credit panel state (UC-26).
     */
    public ?int $selectedCustomerId = null;

    public string $customerSearch = '';

    /** @var array<int, array<string, mixed>> */
    public array $customerSearchResults = [];

    // -------------------------------------------------------------------------
    // Product-browse panel state (UC-13 — nearest-expiry-first grid)
    // -------------------------------------------------------------------------

    /**
     * Whether the product-browse panel is open (toggled by the seller).
     * Defaults to open so sellers see the grid immediately on shift start.
     */
    public bool $browseOpen = true;

    /** Free-text filter for the browse panel (name / generic / barcode). */
    public string $browseSearch = '';

    /** Items per page in the browse panel. */
    public int $browsePerPage = 20;

    /** @var array<int, string> */
    public array $resumeWarnings = [];

    /**
     * Error / Warning messages.
     */
    public ?string $errorMessage = null;

    public ?string $warningMessage = null;

    public ?int $lastCompletedSaleId = null;

    public ?string $lastCompletedReceiptNo = null;

    public function mount(): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->isSystemAdmin(), 403);

        $shift = CurrentShift::forUser($user);
        if (! $shift || ! $shift->isOpen()) {
            session()->flash('status', __('shifts.no_open_shift_error'));
            $this->redirect(route('shifts.open'), navigate: true);

            return;
        }

        $this->idempotencyKey = (string) Str::uuid();
        $this->selectedPaymentMethod = $this->getActivePaymentMethods()[0] ?? 'cash';

        // Pre-load cart from RegisterAndDispense if arriving from a prescription registration
        $this->absorbSessionCart();
    }

    /**
     * Load the pre-filled cart + prescription from session when the user
     * arrives at the POS directly from RegisterAndDispense.
     */
    private function absorbSessionCart(): void
    {
        if (! session()->has('pos_preload_cart')) {
            return;
        }

        $cartItems    = session()->pull('pos_preload_cart', []);
        $prescriptionId = session()->pull('pos_preload_prescription_id');
        $customerId     = session()->pull('pos_preload_customer_id');
        $warnings       = session()->pull('pos_preload_warnings', []);

        if (! empty($cartItems)) {
            $this->cart = $cartItems;
            $this->recalculatePayments();
        }

        if ($prescriptionId) {
            $this->selectedPrescriptionId = $prescriptionId;
        }

        if ($customerId) {
            $this->selectedCustomerId = $customerId;
        }

        if (! empty($warnings)) {
            $this->warningMessage = implode(' | ', $warnings);
        }
    }

    /**
     * List active payment methods from settings.
     * Credit is added only for credit customers (UC-26 FR-3.4).
     *
     * @return list<string>
     */
    public function getActivePaymentMethods(): array
    {
        $methods = (array) setting('sales.active_payment_methods', ['cash', 'mobile_money', 'card', 'bank_transfer']);

        if ($this->selectedCustomer?->creditAccount) {
            $methods[] = 'credit';
        }

        return array_values(array_unique($methods));
    }

    public function paymentMethodLabel(string $method): string
    {
        return match ($method) {
            'cash' => __('sales.payment_method_cash'),
            'mobile_money' => __('sales.payment_method_mobile_money'),
            'telebirr' => __('sales.payment_method_telebirr'),
            'cbe_birr' => __('sales.payment_method_cbe_birr'),
            'card' => __('sales.payment_method_card'),
            'bank_transfer' => __('sales.payment_method_bank_transfer'),
            'credit' => __('credits.credit_payment_method'),
            default => ucfirst(str_replace('_', ' ', $method)),
        };
    }

    public function updatedCustomerSearch(): void
    {
        $q = trim($this->customerSearch);
        if (strlen($q) < 2) {
            $this->customerSearchResults = [];

            return;
        }

        $this->customerSearchResults = Customer::search($q)
            ->with('creditAccount')
            ->limit(5)
            ->get()
            ->map(fn (Customer $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'has_credit' => (bool) $c->creditAccount,
                'credit_limit' => $c->creditAccount?->credit_limit ?? 0,
                'balance' => $c->creditAccount?->balance ?? 0,
                'available_credit' => $c->creditAccount?->availableCredit() ?? 0,
            ])
            ->toArray();
    }

    public function selectCustomer(int $id): void
    {
        $this->selectedCustomerId = $id;
        $this->customerSearch = '';
        $this->customerSearchResults = [];
    }

    public function clearCustomer(): void
    {
        $this->selectedCustomerId = null;
        $this->customerSearch = '';
        $this->customerSearchResults = [];

        if ($this->selectedPaymentMethod === 'credit') {
            $this->selectedPaymentMethod = 'cash';
        }
    }

    // -------------------------------------------------------------------------
    // Browse panel helpers
    // -------------------------------------------------------------------------

    public function toggleBrowse(): void
    {
        $this->browseOpen = ! $this->browseOpen;
    }

    public function updatedBrowseSearch(): void
    {
        $this->resetPage('browsePage');
    }

    /**
     * Re-render after a sale completes so quantities in the browse panel
     * reflect the deducted stock without a full page reload.
     *
     * Livewire calls this automatically when the 'browse-refresh' event fires
     * (dispatched by submitSale after a successful CompleteSale).
     */
    #[On('browse-refresh')]
    public function onBrowseRefresh(): void
    {
        // No body needed: the attribute causes Livewire to re-run render().
    }

    public function getSelectedCustomerProperty(): ?Customer
    {
        return $this->selectedCustomerId ? Customer::with('creditAccount')->find($this->selectedCustomerId) : null;
    }

    /**
     * Updated search query handler.
     */
    public function updatedSearch(): void
    {
        $query = trim($this->search);
        if (strlen($query) < 2) {
            $this->searchResults = [];

            return;
        }

        $products = Product::query()
            ->where('is_active', true)
            ->where(function ($q) use ($query) {
                $q->where('brand', 'like', "%{$query}%")
                    ->orWhere('generic_name', 'like', "%{$query}%")
                    ->orWhere('barcode', $query)
                    ->orWhere('product_code', $query);
            })
            ->with(['units', 'batches.batchStocks' => fn ($q) => $q->where('status', 'sellable')])
            ->limit(8)
            ->get();

        $this->searchResults = $products->map(function (Product $product) {
            $eligibleBatches = FefoBatchResolver::getEligibleBatches($product);
            $totalStock = $eligibleBatches->sum(fn ($b) => (int) ($b->quantity_on_hand ?? $b->stocks()->where('status', 'sellable')->sum('quantity')));
            $earliest = $eligibleBatches->first();
            $basePrice = PriceResolver::at($product, null);

            return [
                'id' => $product->id,
                'brand' => $product->brand,
                'generic_name' => $product->generic_name,
                'dosage_form' => $product->dosage_form,
                'strength' => $product->strength,
                'classification' => $product->classification,
            'prescription_required' => (bool) $product->prescription_required,
                'total_stock' => $totalStock,
                'price_etb' => $basePrice ? number_format($basePrice->price / 100, 2) : '0.00',
                'earliest_expiry' => $earliest?->expiry_date?->format('Y-m-d') ?? '-',
                'barcode' => $product->barcode,
                'thumbnail_url' => ProductImageService::thumbnailUrl($product->thumbnail_path ?? null),
            ];
        })->all();
    }

    /**
     * Scan or quick-add on barcode Enter press.
     */
    public function submitScan(): void
    {
        $code = trim($this->search);
        if ($code === '') {
            return;
        }

        $product = Product::where('is_active', true)
            ->where(function ($q) use ($code) {
                $q->where('barcode', $code)
                    ->orWhere('product_code', $code);
            })
            ->first();

        if ($product) {
            $this->addProduct($product->id);
            $this->search = '';
            $this->searchResults = [];
        } else {
            $this->updatedSearch();
            if (count($this->searchResults) === 1) {
                $this->addProduct($this->searchResults[0]['id']);
                $this->search = '';
                $this->searchResults = [];
            }
        }
    }

    /**
     * Add product to cart.
     */
    public function addProduct(int $productId): void
    {
        $this->errorMessage = null;

        $product = Product::with(['units'])->findOrFail($productId);

        // A3: Prescription / controlled drug restriction
        if (in_array($product->classification, ['rx', 'controlled'], true)) {
            // If a prescription is already linked, check whether it covers this product.
            if ($this->selectedPrescriptionId) {
                $rx = \App\Models\Prescription::with('lines')->find($this->selectedPrescriptionId);

                // Prescription found and has this product in its lines → allow
                if ($rx && $rx->lines->contains('product_id', $product->id)) {
                    // Fall through — add to cart normally below
                } elseif ($rx && $rx->isDispensable()) {
                    // Prescription is valid but doesn't cover this specific product
                    $this->pendingRxProductId = $product->id;
                    $this->pendingRxBrand     = $product->brand;
                    $this->warningMessage     = '"' . $product->brand . '" is not in the linked prescription. Register a new prescription or select the correct one.';
                    $this->search             = '';
                    $this->searchResults      = [];
                    return;
                } else {
                    // Prescription not dispensable or not found — block
                    $this->pendingRxProductId = $product->id;
                    $this->pendingRxBrand     = $product->brand;
                    $this->warningMessage     = __('sales.cart_contains_prescription_item', ['brand' => $product->brand]);
                    $this->search             = '';
                    $this->searchResults      = [];
                    return;
                }
            } else {
                // No prescription linked at all — block
                $this->pendingRxProductId = $product->id;
                $this->pendingRxBrand     = $product->brand;
                $this->warningMessage     = __('sales.cart_contains_prescription_item', ['brand' => $product->brand]);
                $this->search             = '';
                $this->searchResults      = [];
                return;
            }
        }

        $eligibleBatches = FefoBatchResolver::getEligibleBatches($product);
        if ($eligibleBatches->isEmpty()) {
            $this->errorMessage = __('sales.no_sellable_stock_for_product', ['brand' => $product->brand]);

            return;
        }

        $earliestBatch = $eligibleBatches->first();

        // Check sellability
        try {
            SellabilityGuard::check($product, $earliestBatch, 1, Auth::user(), 'sell');
        } catch (SellabilityException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $priceRecord = PriceResolver::at($product, null);
        if (! $priceRecord) {
            $this->errorMessage = __('sales.no_price_configured', ['product' => $product->brand]);

            return;
        }

        $availableBatchesData = $eligibleBatches->map(function ($b) {
            return [
                'id' => $b->id,
                'batch_no' => $b->batch_no,
                'expiry' => $b->expiry_date?->format('Y-m-d') ?? '-',
                'stock' => (int) ($b->quantity_on_hand ?? $b->stocks()->where('status', 'sellable')->sum('quantity')),
            ];
        })->all();

        $unitsData = [];
        if ($product->loose_allowed && $product->units->isNotEmpty()) {
            foreach ($product->units as $u) {
                $unitsData[] = [
                    'id' => $u->id,
                    'name' => $u->name,
                    'factor' => $u->factor,
                ];
            }
        }

        // Check if item already exists in cart with same unit & default batch
        foreach ($this->cart as $index => $item) {
            if ($item['product_id'] === $product->id && $item['unit_id'] === null && ! $item['is_fefo_override']) {
                $this->cart[$index]['quantity']++;
                $this->cart[$index]['subtotal'] = $this->cart[$index]['quantity'] * $this->cart[$index]['unit_price'];
                $this->recalculatePayments();
                $this->search = '';
                $this->searchResults = [];

                return;
            }
        }

        $this->cart[] = [
            'temp_id' => (string) Str::uuid(),
            'product_id' => $product->id,
            'brand' => $product->brand,
            'generic_name' => $product->generic_name,
            'classification' => $product->classification,
            'prescription_required' => (bool) $product->prescription_required,
            'unit_id' => null,
            'unit_name' => $product->unit ?: 'piece',
            'available_units' => $unitsData,
            'quantity' => 1,
            'unit_price' => (int) $priceRecord->price,
            'subtotal' => (int) $priceRecord->price,
            'batch_id' => $earliestBatch->id,
            'batch_no' => $earliestBatch->batch_no,
            'expiry_date' => $earliestBatch->expiry_date?->format('Y-m-d') ?? '-',
            'is_fefo_override' => false,
            'override_reason' => null,
            'available_batches' => $availableBatchesData,
            'thumbnail_url' => ProductImageService::thumbnailUrl($product->thumbnail_path ?? null),
        ];

        $this->search = '';
        $this->searchResults = [];
        $this->recalculatePayments();
    }

    public function updatedSelectedPrescriptionId(mixed $value): void
    {
        $this->errorMessage = null;
        $rxId = (int) $value;
        if ($rxId <= 0) {
            $this->selectedPrescriptionId = null;

            return;
        }

        $prescription = \App\Models\Prescription::with(['customer', 'lines.product'])->find($rxId);
        if (! $prescription || ! $prescription->isDispensable()) {
            $this->selectedPrescriptionId = null;

            return;
        }

        if ($prescription->customer_id) {
            $this->selectedCustomerId = $prescription->customer_id;
        }

        if (empty($this->cart)) {
            $this->loadPrescriptionLines($prescription);
        }
    }

    public function loadSelectedPrescriptionItems(): void
    {
        if (! $this->selectedPrescriptionId) {
            return;
        }

        $prescription = \App\Models\Prescription::with(['customer', 'lines.product'])->find((int) $this->selectedPrescriptionId);
        if (! $prescription || ! $prescription->isDispensable()) {
            return;
        }

        if ($prescription->customer_id) {
            $this->selectedCustomerId = $prescription->customer_id;
        }

        $this->loadPrescriptionLines($prescription);
    }

    private function loadPrescriptionLines(\App\Models\Prescription $prescription): void
    {
        foreach ($prescription->lines as $pLine) {
            $remaining = $pLine->remainingQuantity();
            if ($remaining <= 0 || ! $pLine->product || ! $pLine->product->is_active) {
                continue;
            }

            $product = $pLine->product;

            // Skip if this prescription line is already in the cart
            $alreadyInCart = collect($this->cart)
                ->where('prescription_line_id', $pLine->id)
                ->first();
            if ($alreadyInCart) {
                continue;
            }

            $eligibleBatches = FefoBatchResolver::getEligibleBatches($product);
            $availableStock  = $eligibleBatches->sum(fn ($b) => FefoBatchResolver::batchAvailableQuantity($b));
            if ($availableStock <= 0) {
                $this->warningMessage = "Prescribed product \"{$product->brand}\" currently has no eligible sellable stock.";
                continue;
            }

            $qtyToLoad = min($remaining, $availableStock);

            // Add directly — bypasses Rx detection block since we have a prescription linked
            $this->addRxProductToCart($product->id, $pLine->id, $qtyToLoad);
        }

        $this->recalculatePayments();
    }

    /**
     * Change quantity for a cart line.
     */
    public function updateQuantity(string $tempId, int $delta): void
    {
        foreach ($this->cart as $index => $line) {
            if ($line['temp_id'] === $tempId) {
                $newQty = $line['quantity'] + $delta;
                if ($newQty <= 0) {
                    $this->removeLine($tempId);

                    return;
                }

                // Enforce per-line prescription quantity limit
                if (! empty($line['prescription_line_id']) && $delta > 0) {
                    $pLine = \App\Models\PrescriptionLine::find($line['prescription_line_id']);
                    if ($pLine && $newQty > $pLine->remainingQuantity()) {
                        $this->addError('cart', "Cannot exceed prescribed quantity ({$pLine->remaining_quantity}) for {$line['brand']}.");
                        return;
                    }
                }

                $this->cart[$index]['quantity'] = $newQty;
                $this->cart[$index]['subtotal'] = $newQty * $line['unit_price'];
                break;
            }
        }

        $this->recalculatePayments();
    }

    /**
     * Change unit (pack vs base/loose).
     */
    public function changeUnit(string $tempId, ?int $unitId): void
    {
        foreach ($this->cart as $index => $line) {
            if ($line['temp_id'] === $tempId) {
                $product = Product::findOrFail($line['product_id']);
                $unit = $unitId ? ProductUnit::find($unitId) : null;
                $price = PriceResolver::at($product, $unit);

                if (! $price) {
                    $this->errorMessage = __('sales.no_price_for_unit');

                    return;
                }

                $this->cart[$index]['unit_id'] = $unit?->id;
                $this->cart[$index]['unit_name'] = $unit ? $unit->name : ($product->unit ?: 'piece');
                $this->cart[$index]['unit_price'] = (int) $price->price;
                $this->cart[$index]['subtotal'] = $this->cart[$index]['quantity'] * (int) $price->price;
                break;
            }
        }

        $this->recalculatePayments();
    }

    /**
     * Remove line from cart.
     */
    public function removeLine(string $tempId): void
    {
        $this->cart = array_values(array_filter($this->cart, fn ($l) => $l['temp_id'] !== $tempId));
        $this->checkClassificationWarnings();
        $this->recalculatePayments();
    }

    /**
     * Open manual batch override modal (A2).
     */
    public function openBatchOverride(string $tempId): void
    {
        $this->overrideCartTempId = $tempId;
        $line = collect($this->cart)->firstWhere('temp_id', $tempId);
        if ($line) {
            $this->overrideSelectedBatchId = $line['batch_id'];
            $this->overrideReason = $line['override_reason'] ?? '';
            $this->overrideModalOpen = true;
        }
    }

    /**
     * Save manual batch override (A2).
     */
    public function saveBatchOverride(): void
    {
        $this->errorMessage = null;

        if (trim($this->overrideReason) === '') {
            $this->addError('overrideReason', __('sales.fefo_override_reason_required'));

            return;
        }

        foreach ($this->cart as $index => $line) {
            if ($line['temp_id'] === $this->overrideCartTempId) {
                $batch = Batch::findOrFail($this->overrideSelectedBatchId);
                $product = Product::findOrFail($line['product_id']);

                try {
                    SellabilityGuard::check($product, $batch, 1, Auth::user(), 'sell');
                } catch (SellabilityException $e) {
                    $this->errorMessage = $e->getMessage();

                    return;
                }

                $earliest = collect($line['available_batches'])->first();
                $isOverride = ($earliest && $earliest['id'] !== $batch->id);

                $this->cart[$index]['batch_id'] = $batch->id;
                $this->cart[$index]['batch_no'] = $batch->batch_no;
                $this->cart[$index]['expiry_date'] = $batch->expiry_date?->format('Y-m-d') ?? '-';
                $this->cart[$index]['is_fefo_override'] = $isOverride;
                $this->cart[$index]['override_reason'] = $isOverride ? trim($this->overrideReason) : null;
                break;
            }
        }

        $this->overrideModalOpen = false;
        $this->overrideCartTempId = null;
        $this->overrideReason = '';
    }

    /**
     * Add payment tender line (A1 split payments).
     */
    public function addPayment(): void
    {
        $this->errorMessage = null;

        $amountSantim = (int) round(((float) $this->paymentAmountInput) * 100);
        if ($amountSantim <= 0) {
            $this->errorMessage = __('sales.payment_amount_invalid');

            return;
        }

        $this->payments[] = [
            'method' => $this->selectedPaymentMethod,
            'amount' => $amountSantim,
            'reference' => trim($this->paymentReferenceInput),
        ];

        $this->paymentAmountInput = 0;
        $this->paymentReferenceInput = '';
    }

    /**
     * Remove payment line.
     */
    public function removePayment(int $index): void
    {
        unset($this->payments[$index]);
        $this->payments = array_values($this->payments);
    }

    /**
     * Quick exact cash shortcut.
     */
    public function setExactCash(): void
    {
        $totalSantim = $this->getCartTotalSantim();
        $this->payments = [
            [
                'method' => 'cash',
                'amount' => $totalSantim,
                'reference' => '',
            ],
        ];
    }

    /**
     * Quick denomination cash button.
     */
    public function addCashDenomination(int $etb): void
    {
        $santim = $etb * 100;
        $this->payments[] = [
            'method' => 'cash',
            'amount' => $santim,
            'reference' => '',
        ];
    }

    /**
     * Automatically suggest remaining amount into input.
     */
    public function recalculatePayments(): void
    {
        $total = $this->getCartTotalSantim();
        $paid = $this->getTotalPaidSantim();
        $diff = max(0, $total - $paid);
        $this->paymentAmountInput = number_format($diff / 100, 2, '.', '');
    }

    /**
     * Check if Rx items are in cart.
     */
    private function checkClassificationWarnings(): void
    {
        $hasRx = collect($this->cart)->contains(
            fn ($l) => in_array($l['classification'] ?? '', ['rx', 'controlled'], true)
        );
        if (! $hasRx) {
            $this->warningMessage = null;
            // Don't clear selectedPrescriptionId — keep it so user can add more Rx items
        }
    }

    public function getCartTotalSantim(): int
    {
        return (int) collect($this->cart)->sum('subtotal');
    }

    public function getTotalPaidSantim(): int
    {
        return (int) collect($this->payments)->sum('amount');
    }

    public function getBalanceSantim(): int
    {
        return $this->getCartTotalSantim() - $this->getTotalPaidSantim();
    }

    /**
     * Action: Hold Sale (UC-14).
     */
    public function openHoldModal(): void
    {
        if (empty($this->cart)) {
            $this->errorMessage = __('sales.empty_cart_error');

            return;
        }

        $this->holdReferenceInput = '';
        $this->holdModalOpen = true;
    }

    public function confirmHold(HoldSale $action): void
    {
        $this->errorMessage = null;

        if (empty($this->cart)) {
            $this->errorMessage = __('sales.empty_cart_error');
            $this->holdModalOpen = false;

            return;
        }

        try {
            $heldSale = $action->execute(
                user: Auth::user(),
                shift: CurrentShift::requireForUser(Auth::user()),
                cart: $this->cart,
                reference: $this->holdReferenceInput
            );

            $this->cart = [];
            $this->payments = [];
            $this->warningMessage = null;
            $this->resumeWarnings = [];
            $this->holdModalOpen = false;
            $this->holdReferenceInput = '';

            session()->flash('status', __('sales.cart_held_success', ['ref' => $heldSale->reference ?: "#{$heldSale->id}"]));
        } catch (\Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openHeldSalesModal(): void
    {
        $this->heldSalesModalOpen = true;
    }

    public function resumeSale(int $heldSaleId, ResumeSale $action): void
    {
        $this->errorMessage = null;
        $this->resumeWarnings = [];

        try {
            $heldSale = HeldSale::findOrFail($heldSaleId);
            $result = $action->execute(
                user: Auth::user(),
                heldSale: $heldSale,
                shift: CurrentShift::requireForUser(Auth::user())
            );

            $this->cart = $result['cart'];
            $this->resumeWarnings = $result['warnings'];
            $this->payments = [];
            $this->recalculatePayments();
            $this->heldSalesModalOpen = false;

            if ($result['has_issues']) {
                $this->errorMessage = __('sales.resumed_with_issues_warning');
            } else {
                session()->flash('status', __('sales.sale_resumed_successfully'));
            }
        } catch (\Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function discardSale(int $heldSaleId, DiscardHeldSale $action, ?string $reason = null): void
    {
        $this->errorMessage = null;

        try {
            $heldSale = HeldSale::findOrFail($heldSaleId);
            $action->execute(Auth::user(), $heldSale, $reason);

            session()->flash('status', __('sales.held_sale_discarded_success'));
        } catch (\Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    /**
     * Action: Complete Sale.
     */
    public function submitSale(CompleteSale $action): void
    {
        $this->errorMessage = null;

        if (empty($this->cart)) {
            $this->errorMessage = __('sales.empty_cart_error');

            return;
        }

        // Check if any item in cart is invalid or sold out (A1)
        $invalidItem = collect($this->cart)->firstWhere('invalid', true);
        if ($invalidItem) {
            $this->errorMessage = __('sales.cannot_complete_sale_with_invalid_items');

            return;
        }

        // Check if Rx or controlled items in cart without a linked prescription
        $rxItem = collect($this->cart)->firstWhere(fn ($l) => in_array($l['classification'] ?? '', ['rx', 'controlled'], true));
        if ($rxItem && ! $this->selectedPrescriptionId) {
            $this->errorMessage = __('sales.prescription_required_error', ['product' => $rxItem['brand']]);

            return;
        }

        if ($this->getBalanceSantim() !== 0) {
            $this->errorMessage = __('sales.payment_mismatch_error', [
                'total' => number_format($this->getCartTotalSantim() / 100, 2),
                'paid' => number_format($this->getTotalPaidSantim() / 100, 2),
            ]);

            return;
        }

        $items = array_map(function ($line) {
            return [
                'product_id'           => $line['product_id'],
                'unit_id'              => $line['unit_id'],
                'quantity'             => $line['quantity'],
                'batch_id'             => $line['is_fefo_override'] ? $line['batch_id'] : null,
                'override_reason'      => $line['override_reason'],
                'prescription_line_id' => $line['prescription_line_id'] ?? null,
            ];
        }, $this->cart);

        $payments = array_map(function ($p) {
            return [
                'method' => $p['method'],
                'amount' => (int) $p['amount'],
                'reference' => $p['reference'],
            ];
        }, $this->payments);

        try {
            $sale = $action->execute(
                user: Auth::user(),
                items: $items,
                payments: $payments,
                idempotencyKey: $this->idempotencyKey,
                prescriptionId: $this->selectedPrescriptionId,
                patientName: null,
                prescriberName: null,
                customerId: $this->selectedCustomerId,
                syncPrescriptionLines: true,
            );

            $this->lastCompletedSaleId = $sale->id;
            $this->lastCompletedReceiptNo = $sale->receipt_no;

            // Reset cart and generate fresh idempotency key
            $this->cart = [];
            $this->payments = [];
            $this->warningMessage = null;
            $this->resumeWarnings = [];
            $this->selectedCustomerId = null;
            $this->selectedPrescriptionId = null;
            $this->idempotencyKey = (string) Str::uuid();

            // Notify the browse panel to re-render so quantities are current.
            $this->dispatch('browse-refresh');

            session()->flash('status', __('sales.sale_completed_successfully', ['receipt' => $sale->receipt_no]));

            $this->redirect(route('sales.receipt', ['sale' => $sale->id]));
        } catch (PaymentMismatchException|InsufficientStockException|FefoOverrideException|SellabilityException|\InvalidArgumentException|\RuntimeException|\App\Exceptions\PrescriptionNotDispensableException|\Illuminate\Auth\Access\AuthorizationException|\App\Exceptions\NoOpenShiftException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    // -------------------------------------------------------------------------
    // Inline prescription creation (Rx drawer)
    // -------------------------------------------------------------------------

    /**
     * Open the Rx drawer (inline prescription quick-create).
     * Preserves cart and payment state entirely.
     */
    public function openRxDrawer(): void
    {
        $this->rxDrawerOpen         = true;
        $this->rxPrescriptionDate   = now()->toDateString();
        $this->rxPrescriberName     = '';
        $this->rxPrescriberRegNo    = '';
        $this->rxHospitalName       = '';
        $this->rxPatientName        = '';
        $this->rxPatientPhone       = '';
        $this->rxPatientCustomerId  = null;
        $this->rxPatientSearch      = '';
        $this->rxPatientSearchResults = [];
        $this->rxScan               = null;
        $this->rxMedicineLines      = [
            ['product_id' => null, 'product_name' => '', 'dose' => '', 'quantity' => 1, 'search' => '', 'results' => []],
        ];
        $this->resetErrorBag();
    }

    /** Add a blank medicine line to the drawer form. */
    public function rxAddMedicineLine(): void
    {
        $this->rxMedicineLines[] = [
            'product_id'   => null,
            'product_name' => '',
            'dose'         => '',
            'quantity'     => 1,
            'search'       => '',
            'results'      => [],
        ];
    }

    /** Remove a medicine line from the drawer form. */
    public function rxRemoveMedicineLine(int $index): void
    {
        if (count($this->rxMedicineLines) > 1) {
            array_splice($this->rxMedicineLines, $index, 1);
        }
    }

    /** Search Rx medicines inside the drawer. */
    public function rxSearchMedicine(int $index): void
    {
        $term = trim($this->rxMedicineLines[$index]['search'] ?? '');
        if (strlen($term) < 2) {
            $this->rxMedicineLines[$index]['results'] = [];
            return;
        }
        $results = \App\Models\Product::where('is_active', true)
            ->whereIn('classification', ['rx', 'controlled'])
            ->where(fn ($q) => $q->where('brand', 'like', "%{$term}%")
                                 ->orWhere('generic_name', 'like', "%{$term}%")
                                 ->orWhere('barcode', $term))
            ->limit(8)
            ->get(['id','brand','generic_name','strength','dosage_form'])
            ->map(fn ($p) => [
                'id'    => $p->id,
                'label' => trim($p->brand . ' ' . ($p->strength ?? '') . ' ' . ($p->dosage_form ?? '')),
            ])
            ->all();
        $this->rxMedicineLines[$index]['results'] = $results;
    }

    /** Select a product from the medicine search results. */
    public function rxSelectMedicine(int $index, int $productId, string $label): void
    {
        $this->rxMedicineLines[$index]['product_id']   = $productId;
        $this->rxMedicineLines[$index]['product_name'] = $label;
        $this->rxMedicineLines[$index]['search']       = $label;
        $this->rxMedicineLines[$index]['results']      = [];
    }

    /** Open Rx drawer specifically to handle the pending Rx product. */
    public function dispensePendingRx(): void
    {
        $this->warningMessage = null;
        $this->openRxDrawer();

        // Pre-populate the first medicine line with the pending product
        if ($this->pendingRxProductId) {
            $product = \App\Models\Product::find($this->pendingRxProductId);
            if ($product) {
                $this->rxMedicineLines = [[
                    'product_id'   => $product->id,
                    'product_name' => $product->brand . ($product->strength ? ' ' . $product->strength : ''),
                    'dose'         => '',
                    'quantity'     => 1,
                    'search'       => $product->brand,
                    'results'      => [],
                ]];
            }
        }
    }

    /** Dismiss detection without adding the product. */
    public function dismissRxWarning(): void
    {
        $this->pendingRxProductId = null;
        $this->pendingRxBrand     = '';
        $this->warningMessage     = null;
        $this->search             = '';
        $this->searchResults      = [];
    }

    /** Close the Rx drawer without saving. */
    public function closeRxDrawer(): void
    {
        $this->rxDrawerOpen       = false;
        $this->rxScan             = null;
        $this->rxMedicineLines    = [];
        $this->pendingRxProductId = null;
        $this->pendingRxBrand     = '';
        $this->resetErrorBag();
    }

    /** Live patient search inside Rx drawer. */
    public function updatedRxPatientSearch(): void
    {
        $term = trim($this->rxPatientSearch);
        if (strlen($term) < 2) { $this->rxPatientSearchResults = []; return; }
        $this->rxPatientSearchResults = \App\Models\Customer::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))
            ->orderBy('name')->limit(6)->get(['id', 'name', 'phone'])->toArray();
    }

    /** Select a patient from the drawer search. */
    public function rxSelectPatient(int $id): void
    {
        $c = \App\Models\Customer::find($id);
        if (! $c) return;
        $this->rxPatientCustomerId    = $c->id;
        $this->rxPatientName          = $c->name;
        $this->rxPatientPhone         = (string) $c->phone;
        $this->rxPatientSearch        = "{$c->name} ({$c->phone})";
        $this->rxPatientSearchResults = [];
    }

    /**
     * Save the quick prescription, then add the pending Rx product to the cart.
     */
    public function saveRxAndDispense(): void
    {
        $this->validate([
            'rxPrescriberName'   => ['required', 'string', 'max:200'],
            'rxPrescriberRegNo'  => ['required', 'string', 'max:100'],
            'rxPrescriptionDate' => ['required', 'date', 'before_or_equal:today'],
            'rxHospitalName'     => ['nullable', 'string', 'max:300'],
            'rxScan'             => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user = Auth::user();
        if (! $user || ! $user->hasPermission('prescriptions.register')) {
            $this->addError('rxPrescriberName', __('prescriptions.unauthorized_to_register'));
            return;
        }

        try {
            $scanPath = null;
            if ($this->rxScan) {
                $ext      = $this->rxScan->getClientOriginalExtension();
                $scanPath = $this->rxScan->storeAs('prescriptions', \Illuminate\Support\Str::uuid().".$ext", 'private');
            }

            $rx = \App\Models\Prescription::create([
                'prescription_number'        => \App\Services\DocumentSequence::next('prescription', 'RX'),
                'prescriber_name'            => trim($this->rxPrescriberName),
                'prescriber_registration_no' => trim($this->rxPrescriberRegNo),
                'doctor_name'                => trim($this->rxPrescriberName),
                'hospital_name'              => trim($this->rxHospitalName) ?: null,
                'prescription_date'          => $this->rxPrescriptionDate,
                'customer_id'                => $this->rxPatientCustomerId,
                'status'                     => \App\Models\Prescription::STATUS_VERIFIED,
                'scan_path'                  => $scanPath,
                'created_by'                 => $user->id,
                'verified_by'                => $user->id,
                'verified_at'                => now(),
            ]);

            // Record full status history: registered → verified in one step at POS
            $rx->statusHistory()->create([
                'from_status' => null,
                'to_status'   => \App\Models\Prescription::STATUS_REGISTERED,
                'user_id'     => $user->id,
                'role_used'   => \App\Services\ActingRole::for($user)?->value,
                'notes'       => 'Created from POS Rx drawer',
            ]);
            $rx->statusHistory()->create([
                'from_status' => \App\Models\Prescription::STATUS_REGISTERED,
                'to_status'   => \App\Models\Prescription::STATUS_VERIFIED,
                'user_id'     => $user->id,
                'role_used'   => \App\Services\ActingRole::for($user)?->value,
                'notes'       => 'Auto-verified at POS by dispensing pharmacist',
            ]);

            \App\Services\AuditLogger::record('prescription.registered', $rx, [], [
                'prescription_number' => $rx->prescription_number, 'created_from' => 'pos',
            ], [], $user);

            $this->selectedPrescriptionId = $rx->id;
            if ($this->rxPatientCustomerId) {
                $this->selectedCustomerId = $this->rxPatientCustomerId;
            }

            // Create prescription lines for all medicines entered in the drawer form.
            $lineCols = array_flip(\Illuminate\Support\Facades\Schema::getColumnListing('prescription_lines'));
            $createdLines = [];

            // If form has medicine lines, use them
            $validDrawerLines = array_filter($this->rxMedicineLines, fn($l) => ! empty($l['product_id']));

            if (! empty($validDrawerLines)) {
                foreach ($validDrawerLines as $ml) {
                    $qty = max(1, (int) ($ml['quantity'] ?? 1));
                    $created = $rx->lines()->create(array_intersect_key([
                        'product_id'          => (int) $ml['product_id'],
                        'dose'                => $ml['dose'] ?: '—',
                        'quantity_prescribed' => $qty,
                        'quantity_dispensed'  => 0,
                        'remaining_quantity'  => $qty,
                        'refills_allowed'     => 0,
                        'refills_used'        => 0,
                    ], $lineCols));
                    $createdLines[(int) $ml['product_id']] = $created;
                }
            } elseif ($this->pendingRxProductId) {
                // Fallback: create a single line for the detected product
                $qty = 1;
                $created = $rx->lines()->create(array_intersect_key([
                    'product_id'          => $this->pendingRxProductId,
                    'dose'                => '—',
                    'quantity_prescribed' => $qty,
                    'quantity_dispensed'  => 0,
                    'remaining_quantity'  => $qty,
                    'refills_allowed'     => 0,
                    'refills_used'        => 0,
                ], $lineCols));
                $createdLines[$this->pendingRxProductId] = $created;
            }

            // Add all created prescription lines to the cart
            foreach ($createdLines as $productId => $line) {
                $this->addRxProductToCart($productId, $line->id, $line->quantity_prescribed);
            }

            // Clear the pending detection state
            $this->pendingRxProductId = null;
            $this->pendingRxBrand     = '';
            $this->warningMessage     = null;

            $this->closeRxDrawer();
            session()->flash('status', "Prescription {$rx->prescription_number} registered.");

        } catch (\Throwable $e) {
            $this->addError('rxPrescriberName', $e->getMessage());
        }
    }

    /** Add an Rx product to the cart after prescription authorization is confirmed. */
    private function addRxProductToCart(int $productId, ?int $prescriptionLineId = null, int $qty = 1): void
    {
        $product = \App\Models\Product::with(['units'])->findOrFail($productId);
        $eligibleBatches = FefoBatchResolver::getEligibleBatches($product);
        if ($eligibleBatches->isEmpty()) {
            $this->errorMessage = __('sales.no_sellable_stock_for_product', ['brand' => $product->brand]);
            return;
        }
        $earliest = $eligibleBatches->first();
        try {
            SellabilityGuard::check($product, $earliest, 1, Auth::user(), 'sell');
        } catch (SellabilityException $e) {
            $this->errorMessage = $e->getMessage();
            return;
        }
        $priceRecord = PriceResolver::at($product, null);
        if (! $priceRecord) {
            $this->errorMessage = __('sales.no_price_configured', ['product' => $product->brand]);
            return;
        }
        $batchesData = $eligibleBatches->map(fn ($b) => [
            'id'       => $b->id,
            'batch_no' => $b->batch_no,
            'expiry'   => $b->expiry_date?->format('Y-m-d') ?? '-',
            'stock'    => (int) ($b->quantity_on_hand ?? $b->stocks()->where('status', 'sellable')->sum('quantity')),
        ])->all();

        // If the same prescription line is already in the cart, increase quantity
        if ($prescriptionLineId) {
            foreach ($this->cart as $i => $item) {
                if (($item['prescription_line_id'] ?? null) === $prescriptionLineId) {
                    $this->cart[$i]['quantity'] += $qty;
                    $this->cart[$i]['subtotal']  = $this->cart[$i]['quantity'] * $this->cart[$i]['unit_price'];
                    $this->recalculatePayments();
                    return;
                }
            }
        } else {
            // No prescription line — check for existing cart entry by product only
            foreach ($this->cart as $i => $item) {
                if ($item['product_id'] === $product->id && $item['unit_id'] === null && ! $item['is_fefo_override']) {
                    $this->cart[$i]['quantity'] += $qty;
                    $this->cart[$i]['subtotal']  = $this->cart[$i]['quantity'] * $this->cart[$i]['unit_price'];
                    $this->recalculatePayments();
                    return;
                }
            }
        }

        $this->cart[] = [
            'temp_id'              => (string) \Illuminate\Support\Str::uuid(),
            'product_id'           => $product->id,
            'brand'                => $product->brand,
            'generic_name'         => $product->generic_name,
            'classification'       => $product->classification,
            'prescription_required'=> false,
            'unit_id'              => null,
            'unit_name'            => $product->unit ?: 'piece',
            'available_units'      => [],
            'quantity'             => max(1, $qty),
            'unit_price'           => (int) $priceRecord->price,
            'subtotal'             => max(1, $qty) * (int) $priceRecord->price,
            'batch_id'             => $earliest->id,
            'batch_no'             => $earliest->batch_no,
            'expiry_date'          => $earliest->expiry_date?->format('Y-m-d') ?? '-',
            'is_fefo_override'     => false,
            'override_reason'      => null,
            'available_batches'    => $batchesData,
            'thumbnail_url'        => ProductImageService::thumbnailUrl($product->thumbnail_path ?? null),
            'rx_linked'            => true,
            'prescription_line_id' => $prescriptionLineId,
        ];
        $this->recalculatePayments();
    }

    public function render(): View
    {
        $user = Auth::user();
        $currentShift = CurrentShift::forUser($user);
        $heldSales = $user ? HeldSale::held()->forUser($user)->latest('id')->get() : collect();

        // Browse panel: nearest-expiry-first paginated product list (UC-13).
        // NearestExpiryQuery never exposes unit_cost or any cost field.
        $browseQuery = new NearestExpiryQuery(
            $this->browseSearch !== '' ? ['search' => $this->browseSearch] : []
        );
        $browseProducts = $this->browseOpen
            ? $browseQuery->builder($user)
                ->with(['latestPrice', 'units'])
                ->paginate($this->browsePerPage, ['*'], 'browsePage')
            : collect();

        // Expiry-window thresholds from Settings for colour coding.
        $rawWindows = setting('inventory.near_expiry_alert_days', [90, 60, 30]);
        $expiryWindows = is_array($rawWindows) ? $rawWindows : [90, 60, 30];
        rsort($expiryWindows);

        $cartRequiresPrescription = collect($this->cart)->contains(
            fn ($l) => in_array($l['classification'] ?? '', ['rx', 'controlled'], true)
        );
        $hasPrescriptionTable = \Illuminate\Support\Facades\Schema::hasTable('prescriptions');
        $dispensablePrescriptions = $hasPrescriptionTable
            ? \App\Models\Prescription::whereIn('status', [
                    \App\Models\Prescription::STATUS_VERIFIED,
                    \App\Models\Prescription::STATUS_PARTIALLY_DISPENSED,
                    \App\Models\Prescription::STATUS_REGISTERED,         // created at POS, awaiting full verification
                    \App\Models\Prescription::STATUS_PENDING_VERIFICATION,
                ])
                ->with(['customer', 'lines.product'])
                ->latest('id')
                ->limit(30)
                ->get()
                ->filter(fn ($rx) => $rx->lines->some(fn ($l) => $l->remainingQuantity() > 0))
                ->values()
            : collect();

        $selectedPrescription = $this->selectedPrescriptionId && $hasPrescriptionTable
            ? \App\Models\Prescription::with(['customer', 'lines.product'])->find((int) $this->selectedPrescriptionId)
            : null;

        // Also compute prescription status for the selected one to pass to view
        $prescriptionStatusClass = null;
        if ($selectedPrescription) {
            $prescriptionStatusClass = match ($selectedPrescription->status) {
                'verified', 'registered' => 'border-emerald-300 bg-emerald-50/70',
                'partially_dispensed'    => 'border-blue-300 bg-blue-50/70',
                'fully_dispensed'        => 'border-slate-300 bg-slate-50',
                default                  => 'border-amber-300 bg-amber-50/80',
            };
        }

        return view('livewire.pos.sale', [
            'currentShift' => $currentShift,
            'activeMethods' => $this->getActivePaymentMethods(),
            'cartTotalSantim' => $this->getCartTotalSantim(),
            'totalPaidSantim' => $this->getTotalPaidSantim(),
            'balanceSantim' => $this->getBalanceSantim(),
            'heldSales' => $heldSales,
            'heldSalesCount' => $heldSales->count(),
            'selectedCustomer' => $this->selectedCustomer,
            'browseProducts' => $browseProducts,
            'expiryWindows' => $expiryWindows,
            'cartRequiresPrescription' => $cartRequiresPrescription,
            'dispensablePrescriptions' => $dispensablePrescriptions,
            'selectedPrescription' => $selectedPrescription,
            'prescriptionStatusClass' => $prescriptionStatusClass,
        ]);
    }
}
