<?php

namespace App\Livewire\Prescriptions;

use App\Actions\Prescriptions\RegisterAndLoadCart;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Prescriber;
use App\Models\Product;
use App\Services\FefoBatchResolver;
use App\Services\PriceResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Combined Prescription Registration + POS Cart Population component.
 *
 * Workflow:
 *   1. Enter prescriber details
 *   2. Select patient (optional)
 *   3. Add multiple medicines with quantities, doses
 *   4. Review stock and prices per line
 *   5. Save prescription → auto-load all items into POS cart → redirect to POS
 *
 * Keeps component file under 450 lines by delegating all business logic to
 * RegisterAndLoadCart action and FefoBatchResolver/PriceResolver services.
 */
#[Layout('layouts.app')]
#[Title('New Prescription + Dispense')]
class RegisterAndDispense extends Component
{
    use WithFileUploads;

    // ── Prescriber ──────────────────────────────────────────────────────────
    public string $prescriberName    = '';
    public string $prescriberRegNo   = '';
    public string $prescriptionDate  = '';
    public string $hospitalName      = '';

    public string $prescriberSearch        = '';
    public array  $prescriberSearchResults = [];
    public ?int   $prescriberId            = null;
    public ?string $prescriberWarning      = null;

    // ── Patient ─────────────────────────────────────────────────────────────
    public string  $patientSearch        = '';
    public array   $patientSearchResults = [];
    public string  $patientName          = '';
    public string  $patientPhone         = '';
    public ?int    $customerId           = null;

    // ── Medicine lines ──────────────────────────────────────────────────────
    /**
     * Each entry: {
     *   temp_id, product_id, product_label, classification,
     *   available_stock, unit_price_etb, subtotal_etb,
     *   batch_no, expiry_date, supplier_name, fefo_allocations,
     *   stock_error, dose, frequency, quantity, search, results
     * }
     *
     * @var list<array<string,mixed>>
     */
    public array $lines = [];

    // ── Scan upload ─────────────────────────────────────────────────────────
    public mixed $scan = null;

    // ── UI state ─────────────────────────────────────────────────────────────
    public ?string $errorMessage   = null;
    public ?string $successMessage = null;
    public bool    $saving         = false;

    // ── Computed totals (read-only, populated by refreshTotals) ────────────
    public int   $grandTotalSantim  = 0;
    public int   $lineCount         = 0;

    // ─────────────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('prescriptions.register'), 403);

        $this->prescriptionDate = now()->toDateString();
        $this->addLine();
    }

    // ── Prescriber search ────────────────────────────────────────────────────

    public function updatedPrescriberSearch(): void
    {
        $term = trim($this->prescriberSearch);
        if (strlen($term) >= 1 && Schema::hasTable('prescribers')) {
            $this->prescriberSearchResults = Prescriber::search($term)->take(8)->get()->toArray();
        } else {
            $this->prescriberSearchResults = [];
        }
    }

    public function selectPrescriber(int $id): void
    {
        $p = Prescriber::find($id);
        if (! $p) {
            return;
        }
        $this->prescriberId    = $p->id;
        $this->prescriberName  = $p->name;
        $this->prescriberRegNo = (string) ($p->licence_number ?? '');
        $this->prescriberSearch = $p->displayText();
        $this->prescriberSearchResults = [];
        $this->prescriberWarning = $p->is_active ? null : "Warning: prescriber {$p->name} is marked inactive.";
    }

    public function clearPrescriber(): void
    {
        $this->prescriberId = null;
        $this->prescriberName = $this->prescriberRegNo = $this->prescriberSearch = '';
        $this->prescriberSearchResults = [];
        $this->prescriberWarning = null;
    }

    // ── Patient search ───────────────────────────────────────────────────────

    public function updatedPatientSearch(): void
    {
        $term = trim($this->patientSearch);
        if (strlen($term) < 1) {
            $this->patientSearchResults = [];
            return;
        }
        $this->patientSearchResults = Customer::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                                  ->orWhere('phone', 'like', "%{$term}%"))
            ->orderBy('name')->limit(8)->get(['id', 'name', 'phone'])->toArray();
    }

    public function selectPatient(int $id): void
    {
        $c = Customer::find($id);
        if (! $c) {
            return;
        }
        $this->customerId    = $c->id;
        $this->patientName   = $c->name;
        $this->patientPhone  = (string) ($c->phone ?? '');
        $this->patientSearch = "{$c->name} ({$c->phone})";
        $this->patientSearchResults = [];
    }

    public function clearPatient(): void
    {
        $this->customerId = null;
        $this->patientName = $this->patientPhone = $this->patientSearch = '';
        $this->patientSearchResults = [];
    }

    // ── Medicine line management ─────────────────────────────────────────────

    public function addLine(): void
    {
        $this->lines[] = [
            'temp_id'          => Str::uuid()->toString(),
            'product_id'       => null,
            'product_label'    => '',
            'classification'   => null,
            'available_stock'  => 0,
            'unit_price_etb'   => '0.00',
            'subtotal_etb'     => '0.00',
            'unit_price_santim'=> 0,
            'batch_no'         => null,
            'expiry_date'      => null,
            'supplier_name'    => null,
            'fefo_allocations' => [],
            'stock_error'      => null,
            'dose'             => '',
            'frequency'        => '',
            'quantity'         => 1,
            'search'           => '',
            'results'          => [],
        ];
        $this->refreshTotals();
    }

    public function removeLine(string $tempId): void
    {
        if (count($this->lines) <= 1) {
            return;
        }
        $this->lines = array_values(array_filter($this->lines, fn ($l) => $l['temp_id'] !== $tempId));
        $this->refreshTotals();
    }

    // Called by Livewire when any lines.*.search or lines.*.quantity changes
    public function updatedLines(mixed $value, string $key): void
    {
        if (preg_match('/^(\d+)\.search$/', $key, $m)) {
            $this->searchProduct((int) $m[1]);
        } elseif (preg_match('/^(\d+)\.quantity$/', $key, $m)) {
            $this->refreshLineData((int) $m[1]);
        }
    }

    public function searchProduct(int $index): void
    {
        $term = trim((string) ($this->lines[$index]['search'] ?? ''));
        if (strlen($term) < 2) {
            $this->lines[$index]['results'] = [];
            return;
        }

        $hasCode = Schema::hasColumn('products', 'product_code');

        $candidates = Product::query()
            ->where('is_active', true)
            ->whereIn('classification', ['rx', 'controlled'])
            ->where(function ($q) use ($term, $hasCode) {
                $q->where('brand', 'like', "%{$term}%")
                  ->orWhere('generic_name', 'like', "%{$term}%");
                if ($hasCode) {
                    $q->orWhere('product_code', 'like', "%{$term}%");
                }
            })
            ->limit(20)
            ->get(['id', 'brand', 'generic_name', 'strength', 'dosage_form', 'classification']);

        $results = [];
        foreach ($candidates as $p) {
            $stock = FefoBatchResolver::getEligibleBatches($p)
                ->sum(fn ($b) => FefoBatchResolver::batchAvailableQuantity($b));

            $price = PriceResolver::at($p, null);

            $results[] = [
                'id'              => $p->id,
                'brand'           => $p->brand,
                'generic_name'    => $p->generic_name,
                'strength'        => $p->strength,
                'dosage_form'     => $p->dosage_form,
                'classification'  => $p->classification,
                'available_stock' => $stock,
                'price_etb'       => $price ? number_format($price->price / 100, 2) : null,
                'label'           => trim("{$p->brand} " . ($p->strength ?? '') . " ({$p->generic_name})"),
            ];

            if (count($results) >= 10) {
                break;
            }
        }

        $this->lines[$index]['results'] = $results;
    }

    public function selectProduct(int $index, int $productId, string $label): void
    {
        $this->errorMessage = null;
        $product = Product::where('is_active', true)->find($productId);
        if (! $product) {
            $this->errorMessage = __('prescriptions.product_not_found');
            return;
        }

        $this->lines[$index]['product_id']    = $product->id;
        $this->lines[$index]['product_label'] = $label;
        $this->lines[$index]['classification'] = $product->classification;
        $this->lines[$index]['search']         = $label;
        $this->lines[$index]['results']        = [];

        $this->refreshLineData($index);
    }

    public function refreshLineData(int $index): void
    {
        $line = $this->lines[$index] ?? null;
        if (! $line || empty($line['product_id'])) {
            return;
        }

        $product = Product::find((int) $line['product_id']);
        if (! $product) {
            return;
        }

        $qty             = max(1, (int) ($line['quantity'] ?? 1));
        $eligibleBatches = FefoBatchResolver::getEligibleBatches($product);
        $availableStock  = $eligibleBatches->sum(fn ($b) => FefoBatchResolver::batchAvailableQuantity($b));
        $earliest        = $eligibleBatches->first();
        $priceRecord     = PriceResolver::at($product, null);

        $this->lines[$index]['available_stock']   = $availableStock;
        $this->lines[$index]['batch_no']          = $earliest?->batch_no;
        $this->lines[$index]['expiry_date']        = $earliest?->expiry_date?->toDateString();
        $this->lines[$index]['supplier_name']      = $earliest?->supplier_name ?? '—';
        $this->lines[$index]['unit_price_santim']  = $priceRecord ? (int) $priceRecord->price : 0;
        $this->lines[$index]['unit_price_etb']     = $priceRecord ? number_format($priceRecord->price / 100, 2) : '0.00';

        if ($availableStock <= 0) {
            $this->lines[$index]['stock_error']      = 'No eligible sellable stock available.';
            $this->lines[$index]['fefo_allocations'] = [];
            $this->lines[$index]['subtotal_etb']     = '0.00';
            $this->refreshTotals();
            return;
        }

        if ($qty > $availableStock) {
            $this->lines[$index]['stock_error'] = "Requested ({$qty}) exceeds available stock ({$availableStock}).";
        } else {
            $this->lines[$index]['stock_error'] = null;
        }

        $allocations = FefoBatchResolver::previewAllocations($product, min($qty, $availableStock));
        $this->lines[$index]['fefo_allocations'] = array_map(fn ($a) => [
            'batch_no'      => $a['batch']->batch_no,
            'expiry_date'   => $a['batch']->expiry_date?->toDateString() ?? '-',
            'quantity'      => $a['quantity'],
            'supplier_name' => $a['batch']->supplier_name ?? '—',
        ], $allocations);

        $unitPriceSantim = $this->lines[$index]['unit_price_santim'];
        $this->lines[$index]['subtotal_etb'] = number_format(($qty * $unitPriceSantim) / 100, 2);

        $this->refreshTotals();
    }

    private function refreshTotals(): void
    {
        $total = 0;
        $count = 0;
        foreach ($this->lines as $line) {
            if (! empty($line['product_id'])) {
                $qty   = max(1, (int) ($line['quantity'] ?? 1));
                $total += $qty * (int) ($line['unit_price_santim'] ?? 0);
                $count++;
            }
        }
        $this->grandTotalSantim = $total;
        $this->lineCount        = $count;
    }

    // ── Save & dispatch ──────────────────────────────────────────────────────

    public function saveAndDispense(): void
    {
        $this->errorMessage = null;

        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $this->validate([
            'prescriberName'   => ['required', 'string', 'max:200'],
            'prescriberRegNo'  => ['required', 'string', 'max:100'],
            'prescriptionDate' => ['required', 'date', 'before_or_equal:today'],
            'hospitalName'     => ['nullable', 'string', 'max:300'],
            'scan'             => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $linesForAction = [];
        foreach ($this->lines as $i => $line) {
            if (empty($line['product_id'])) {
                continue;
            }
            $qty = (int) ($line['quantity'] ?? 0);
            if ($qty <= 0) {
                $this->errorMessage = "Line " . ($i + 1) . ": quantity must be at least 1.";
                return;
            }
            if (! empty($line['stock_error'])) {
                $this->errorMessage = "Line " . ($i + 1) . " ({$line['product_label']}): {$line['stock_error']}";
                return;
            }
            $linesForAction[] = [
                'product_id' => (int) $line['product_id'],
                'dose'       => trim((string) ($line['dose'] ?? '')) ?: '—',
                'frequency'  => trim((string) ($line['frequency'] ?? '')) ?: null,
                'quantity'   => $qty,
            ];
        }

        if (empty($linesForAction)) {
            $this->errorMessage = 'Add at least one medicine to the prescription.';
            return;
        }

        // Store scan
        $scanPath = null;
        if ($this->scan) {
            $ext      = $this->scan->getClientOriginalExtension();
            $scanPath = $this->scan->storeAs('prescriptions', Str::uuid() . ".{$ext}", 'private');
        }

        try {
            $result = app(RegisterAndLoadCart::class)->execute(
                user:             $user,
                patientData:      [
                    'customer_id' => $this->customerId,
                    'name'        => $this->patientName,
                    'phone'       => $this->patientPhone,
                ],
                prescriberName:   $this->prescriberName,
                prescriberRegNo:  $this->prescriberRegNo,
                prescriptionDate: $this->prescriptionDate,
                hospitalName:     $this->hospitalName ?: null,
                lines:            $linesForAction,
                scanPath:         $scanPath,
            );

            $prescription = $result['prescription'];
            $cartItems    = $result['cart'];
            $warnings     = $result['warnings'];

            // Store cart + prescription in session for POS to pick up
            session([
                'pos_preload_cart'            => $cartItems,
                'pos_preload_prescription_id' => $prescription->id,
                'pos_preload_customer_id'     => $prescription->customer_id,
                'pos_preload_warnings'        => $warnings,
            ]);

            if ($warnings) {
                session()->flash('pos_warnings', $warnings);
            }

            $this->redirect(route('pos.sale'), navigate: false);

        } catch (AuthorizationException $e) {
            $this->errorMessage = $e->getMessage();
        } catch (InvalidArgumentException|\RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        } catch (\Throwable $e) {
            $this->errorMessage = 'An unexpected error occurred: ' . $e->getMessage();
        }
    }

    // ─────────────────────────────────────────────────────────────────────────

    public function render(): View
    {
        $user = Auth::user();
        return view('livewire.prescriptions.register-and-dispense', [
            'grandTotalEtb'   => number_format($this->grandTotalSantim / 100, 2),
            'canAddPatient'   => $user !== null
                && ! $user->hasRole(Role::SystemAdmin)
                && $user->hasPermission('customers.manage'),
        ]);
    }
}
