<?php

namespace App\Livewire\Inventory;

use App\Actions\Catalogue\SetSellingPrice;
use App\Actions\Inventory\SubmitStockReceipt;
use App\Models\Product;
use App\Models\StorageLocation;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Receive extends Component
{
    // ── Receipt header ────────────────────────────────────────────────────────

    public string $supplier_name    = '';
    public string $delivery_note_no = '';
    public string $purchase_invoice_no = '';   // NEW: purchase invoice separate from delivery note
    public string $receipt_date     = '';
    public string $notes            = '';
    public string $idempotency_key  = '';

    // ── Override ──────────────────────────────────────────────────────────────

    public bool   $overrideShelfLife = false;
    public string $overrideReason    = '';
    public bool   $showOverrideModal = false;

    // ── Lines ─────────────────────────────────────────────────────────────────

    /**
     * Each line:
     *   product_id, location_id, batch_no, manufacturing_date, expiry_date,
     *   quantity, unit_cost (decimal ETB string), flag, line_notes,
     *   selling_price (decimal ETB string), selling_price_effective
     *   (datetime-local string), selling_price_reason
     *
     * @var array<int, array<string, mixed>>
     */
    public array $lines = [];

    // ── Lifecycle ─────────────────────────────────────────────────────────────

    public function mount(?int $product_id = null): void
    {
        $this->receipt_date    = now()->format('Y-m-d');
        $this->idempotency_key = (string) Str::uuid();

        $this->addLine($product_id);
    }

    // ── Line management ───────────────────────────────────────────────────────

    public function addLine(?int $product_id = null): void
    {
        $this->lines[] = [
            'product_id'         => $product_id ? (string) $product_id : '',
            'location_id'        => '',
            'batch_no'           => '',
            'manufacturing_date' => '',
            'expiry_date'        => '',
            'quantity'           => 1,
            'unit_cost'          => '',   // decimal ETB — converted to santim on submit
            'flag'               => 'ok',
            'line_notes'         => '',
            // Pricing (OW/PM only — set when the product arrives)
            'selling_price'          => '',
            'selling_price_effective' => now()->format('Y-m-d\TH:i'),
            'selling_price_reason'    => '',
        ];
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    // ── Watchers ──────────────────────────────────────────────────────────────

    /**
     * Auto-fill batch_no from expiry date (YYYY-MM) when the user sets an
     * expiry date and has not already typed a batch number.
     * Also clears computed total if quantity or cost change.
     * Pre-fills the line's selling price with the product's current retail
     * price so OW/PM only adjust when needed.
     */
    public function updatedLines(mixed $value, string $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) !== 2) {
            return;
        }
        [$index, $field] = $parts;

        if ($field === 'expiry_date') {
            $expiry = $this->lines[$index]['expiry_date'] ?? '';
            if ($expiry !== '') {
                try {
                    $batchName = \Carbon\Carbon::parse($expiry)->format('Y-m');
                    if (empty($this->lines[$index]['batch_no'])) {
                        $this->lines[$index]['batch_no'] = $batchName;
                    }
                } catch (\Throwable) {
                    // Invalid date — leave as-is
                }
            }
        }

        if ($field === 'product_id' && ! empty($value)) {
            $product = Product::with('latestPrice')->find((int) $value);
            if ($product) {
                $this->lines[$index]['selling_price'] = $product->latestPrice
                    ? number_format($product->latestPrice->price / 100, 2, '.', '')
                    : '';
            }
        }
    }

    // ── Computed helpers ──────────────────────────────────────────────────────

    /**
     * Total cost per line = quantity × unit_cost (in ETB, displayed to 2 dp).
     * Returns null when either value is missing.
     *
     * @return array<int, float|null>
     */
    public function getLineTotals(): array
    {
        $totals = [];
        foreach ($this->lines as $line) {
            $qty  = (int) ($line['quantity'] ?? 0);
            $cost = trim($line['unit_cost'] ?? '');
            if ($qty > 0 && $cost !== '' && (float) $cost > 0) {
                $totals[] = round($qty * (float) $cost, 2);
            } else {
                $totals[] = null;
            }
        }
        return $totals;
    }

    /**
     * Grand total purchase cost across all lines (ETB).
     */
    public function getGrandTotal(): ?float
    {
        $totals = $this->getLineTotals();
        $sum    = 0.0;
        $any    = false;
        foreach ($totals as $t) {
            if ($t !== null) {
                $sum += $t;
                $any = true;
            }
        }
        return $any ? round($sum, 2) : null;
    }

    // ── Submit ────────────────────────────────────────────────────────────────

    public function submit(SubmitStockReceipt $action, SetSellingPrice $setPrice): mixed
    {
        $user = Auth::user();
        if (! $user || ! $user->hasPermission('stock.receive')) {
            abort(403);
        }

        $this->resetValidation();

        // Only Owner / PM (price.set) may submit selling prices with the receipt
        $canSetPrice = $user->hasPermission('price.set');
        // Buying-price field is only visible to users with cost.view (OW/PM)
        $canViewCost = $user->hasPermission('cost.view');

        // Build lines for the action — convert unit_cost from decimal ETB to santim
        $actionLines = [];
        $priceLines  = []; // [index => [product_id, santim, effective, reason]]
        foreach ($this->lines as $index => $line) {
            $unitCostSantim = null;
            $unitCostStr = trim((string) ($line['unit_cost'] ?? ''));
            if ($unitCostStr !== '') {
                $unitCostSantim = (int) round((float) $unitCostStr * 100);
            }

            // ── Buying Price validation ────────────────────────────────────
            // The buying-price field is only shown to users with cost.view
            // (Owner / Pharmacy Manager); for them it is mandatory per line.
            if ($canViewCost && ($unitCostSantim === null || $unitCostSantim <= 0)) {
                $this->addError("lines.{$index}.unit_cost", __('catalogue.buying_price_required'));
            }

            // ── Pricing validation (OW/PM only) ────────────────────────────
            $sellingPriceStr = trim((string) ($line['selling_price'] ?? ''));
            $priceSantim     = null;
            if ($sellingPriceStr !== '' && $canSetPrice) {
                $priceSantim = (int) round((float) $sellingPriceStr * 100);
                $reason      = trim((string) ($line['selling_price_reason'] ?? ''));
                $effective   = trim((string) ($line['selling_price_effective'] ?? ''));

                if ($priceSantim <= 0) {
                    $this->addError("lines.{$index}.selling_price", __('catalogue.price_must_be_positive'));
                }
                if ($reason === '') {
                    $this->addError("lines.{$index}.selling_price_reason", __('catalogue.price_reason_required'));
                }
                if (empty($line['product_id'])) {
                    $this->addError("lines.{$index}.product_id", __('catalogue.select_product'));
                }

                if (! $this->hasErrors()) {
                    $priceLines[$index] = [
                        'product_id' => (int) $line['product_id'],
                        'santim'     => $priceSantim,
                        'effective'  => $effective !== ''
                            ? Carbon::parse($effective)
                            : now(),
                        'reason'     => $reason !== ''
                            ? $reason
                            : __('catalogue.price_updated_reason'),
                    ];
                }
            }

            unset($line['location_id']);
            unset($line['selling_price'], $line['selling_price_effective'], $line['selling_price_reason']);

            $actionLines[] = array_merge($line, [
                'unit_cost'  => $unitCostSantim,
                'product_id' => $line['product_id'] !== '' ? (int) $line['product_id'] : null,
            ]);
        }

        if ($this->hasErrors()) {
            return null;
        }

        // Merge purchase invoice into the notes if provided
        $headerNotes = $this->notes;
        if (! empty(trim($this->purchase_invoice_no))) {
            $headerNotes = trim("Invoice: {$this->purchase_invoice_no}\n{$headerNotes}");
        }

        try {
            $receipt = $action->execute(
                [
                    'supplier_name'    => $this->supplier_name,
                    'delivery_note_no' => $this->delivery_note_no,
                    'receipt_date'     => $this->receipt_date,
                    'idempotency_key'  => $this->idempotency_key,
                    'notes'            => $headerNotes,
                    'lines'            => $actionLines,
                ],
                $user,
                $this->overrideShelfLife,
                $this->overrideReason
            );

            // ── Apply selling prices (OW/PM only, per receipt line) ──────────
            foreach ($priceLines as $price) {
                $product = Product::find($price['product_id']);
                if (! $product) {
                    continue;
                }

                // Skip when the price is unchanged from the latest retail price
                $latest = $product->latestPrice;
                if ($latest && (int) $latest->price === $price['santim']) {
                    continue;
                }

                $setPrice->execute(
                    $product,
                    $price['santim'],
                    $price['effective'],
                    $price['reason'],
                    null,
                    $user
                );
            }

            session()->flash('message', __('catalogue.receipt_submitted_success', ['reference' => $receipt->reference]));

            return redirect()->route('inventory.receipts.show', $receipt);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
        }

        return null;
    }

    private function hasErrors(): bool
    {
        return $this->getErrorBag()->isNotEmpty();
    }

    // ── Render ────────────────────────────────────────────────────────────────

    public function render()
    {
        $user       = Auth::user();
        $canViewCost = $user?->hasPermission('cost.view') ?? false;
        $canSetPrice = $user?->hasPermission('price.set') ?? false;

        return view('livewire.inventory.receive', [
            'products'        => Product::where('is_active', true)
                ->orderBy('generic_name')
                ->orderBy('brand')
                ->get(),
            'locations'       => \Illuminate\Support\Facades\Schema::hasTable('storage_locations')
                ? StorageLocation::where('is_active', true)->orderBy('name')->get()
                : collect(),
            'pendingReceipts' => \Illuminate\Support\Facades\Schema::hasTable('stock_receipts')
                ? \App\Models\StockReceipt::whereIn('status', ['draft', 'pending_confirmation'])
                    ->with(['creator', 'lines.product'])
                    ->latest('id')
                    ->limit(20)
                    ->get()
                : collect(),
            'canViewCost'     => $canViewCost,
            'canSetPrice'     => $canSetPrice,
            'lineTotals'      => $this->getLineTotals(),
            'grandTotal'      => $this->getGrandTotal(),
        ])->layout('layouts.app', ['title' => __('catalogue.receive_stock')]);
    }
}
