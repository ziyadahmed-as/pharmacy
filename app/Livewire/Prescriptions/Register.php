<?php

namespace App\Livewire\Prescriptions;

use App\Actions\Customers\SaveCustomer;
use App\Actions\Prescriptions\RegisterPrescription;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Prescriber;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\FefoBatchResolver;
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
use RuntimeException;

#[Layout('layouts.app')]
#[Title('Register Prescription')]
class Register extends Component
{
    use WithFileUploads;

    public ?int $prescriberId = null;

    public string $prescriberSearch = '';

    public array $prescriberSearchResults = [];

    public ?string $prescriberWarning = null;

    // Quick add prescriber modal
    public bool $showQuickAddModal = false;

    public string $quickAddName = '';

    public string $quickAddLicence = '';

    public string $quickAddFacility = '';

    public string $quickAddPhone = '';

    public string $prescriberName = '';

    public string $prescriberRegNo = '';

    public string $prescriptionDate = '';

    public string $hospitalName = '';

    // Patient section
    public string $patientSearch = '';

    public array $patientSearchResults = [];

    public string $patientPhone = '';

    public string $patientName = '';

    public ?int $customerId = null;

    public ?string $customerFoundName = null;

    // Quick add patient modal
    public bool $showQuickAddPatientModal = false;

    public string $quickPatientName = '';

    public string $quickPatientPhone = '';

    public string $quickPatientAddress = '';

    /** @var array<int, array<string, mixed>> */
    public array $lines = [];

    public mixed $scan = null;

    public ?string $errorMessage = null;

    public ?string $successMessage = null;

    /** @var array<int, array{id: int, brand: string, generic_name: string, strength: string}> */
    public array $productSearchResults = [];

    public ?string $activeLineSearch = null;

    public function updatedPrescriberSearch(): void
    {
        $term = trim($this->prescriberSearch);
        if (strlen($term) >= 1 && \Illuminate\Support\Facades\Schema::hasTable('prescribers')) {
            $this->prescriberSearchResults = Prescriber::search($term)
                ->take(8)
                ->get()
                ->toArray();
        } else {
            $this->prescriberSearchResults = [];
        }
    }

    public function selectPrescriber(int $id): void
    {
        $prescriber = Prescriber::find($id);
        if (! $prescriber) {
            return;
        }

        $this->prescriberId = $prescriber->id;
        $this->prescriberName = $prescriber->name;
        $this->prescriberRegNo = (string) ($prescriber->licence_number ?? '');
        $this->prescriberSearch = $prescriber->displayText();
        $this->prescriberSearchResults = [];

        if (! $prescriber->is_active) {
            $this->prescriberWarning = __('prescribers.inactive_warning', [
                'name' => $prescriber->name,
                'default' => "Warning: Prescriber {$prescriber->name} is marked as inactive.",
            ]);
        } else {
            $this->prescriberWarning = null;
        }
    }

    public function clearPrescriber(): void
    {
        $this->prescriberId = null;
        $this->prescriberName = '';
        $this->prescriberRegNo = '';
        $this->prescriberSearch = '';
        $this->prescriberSearchResults = [];
        $this->prescriberWarning = null;
    }

    public function openQuickAddPrescriber(): void
    {
        $this->reset(['quickAddName', 'quickAddLicence', 'quickAddFacility', 'quickAddPhone']);
        if ($this->prescriberSearch && ! $this->prescriberId) {
            $this->quickAddName = trim($this->prescriberSearch);
        }
        $this->resetErrorBag();
        $this->showQuickAddModal = true;
    }

    public function saveQuickAddPrescriber(): void
    {
        $this->validate([
            'quickAddName' => ['required', 'string', 'max:255'],
            'quickAddLicence' => array_filter([
                'nullable',
                'string',
                'max:64',
                \Illuminate\Support\Facades\Schema::hasTable('prescribers') ? 'unique:prescribers,licence_number' : null,
            ]),
            'quickAddFacility' => ['nullable', 'string', 'max:255'],
            'quickAddPhone' => ['nullable', 'string', 'max:32'],
        ]);

        $cleanLicence = trim($this->quickAddLicence) !== '' ? trim($this->quickAddLicence) : null;
        $cleanFacility = trim($this->quickAddFacility) !== '' ? trim($this->quickAddFacility) : null;
        $cleanPhone = trim($this->quickAddPhone) !== '' ? trim($this->quickAddPhone) : null;

        $prescriber = Prescriber::create([
            'name' => trim($this->quickAddName),
            'licence_number' => $cleanLicence,
            'facility' => $cleanFacility,
            'phone' => $cleanPhone,
            'is_active' => true,
        ]);

        AuditLogger::record(
            action: 'prescriber.created',
            subject: $prescriber,
            old: [],
            new: $prescriber->only(['name', 'licence_number', 'facility', 'phone', 'is_active']),
            user: Auth::user(),
            description: "Quick-added prescriber {$prescriber->name}"
        );

        $this->selectPrescriber($prescriber->id);
        $this->showQuickAddModal = false;
    }

    public function mount(): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('prescriptions.register'), 403);

        $this->prescriptionDate = now()->toDateString();
        $this->addLine();
    }

    public function addLine(): void
    {
        $this->lines[] = [
            'temp_id' => Str::uuid()->toString(),
            'product_id' => null,
            'product_label' => '',
            'classification' => null,
            'available_stock' => 0,
            'batch_no' => null,
            'expiry_date' => null,
            'fefo_allocations' => [],
            'stock_error' => null,
            'dose' => '',
            'frequency' => '',
            'route' => '',
            'duration' => '',
            'quantity' => 1,
            'instructions' => '',
            'search' => '',
            'results' => [],
        ];
    }

    public function removeLine(int $index): void
    {
        if (count($this->lines) > 1) {
            array_splice($this->lines, $index, 1);
        }
    }

    public function updatedLines(mixed $value, string $key): void
    {
        if (preg_match('/^(\d+)\.search$/', $key, $matches)) {
            $this->searchProduct((int) $matches[1]);
        } elseif (preg_match('/^(\d+)\.quantity$/', $key, $matches)) {
            $this->refreshLineFefo((int) $matches[1]);
        }
    }

    public function searchProduct(int $index): void
    {
        $search = trim((string) ($this->lines[$index]['search'] ?? ''));

        if (strlen($search) < 2) {
            $this->lines[$index]['results'] = [];

            return;
        }

        $hasProductCode = Schema::hasColumn('products', 'product_code');

        $candidates = Product::query()
            ->where('is_active', true)
            ->whereIn('classification', ['rx', 'controlled'])
            ->where(function ($q) use ($search, $hasProductCode) {
                $q->where('brand', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%");
                if ($hasProductCode) {
                    $q->orWhere('product_code', 'like', "%{$search}%");
                }
            })
            ->limit(25)
            ->get(['id', 'brand', 'generic_name', 'strength', 'dosage_form', 'classification']);

        $results = [];

        foreach ($candidates as $product) {
            $eligibleBatches = FefoBatchResolver::getEligibleBatches($product);
            $availableStock = $eligibleBatches->sum(fn ($b) => FefoBatchResolver::batchAvailableQuantity($b));

            if ($availableStock <= 0) {
                continue;
            }

            $nearestBatch = $eligibleBatches->first();
            $label = trim($product->brand.' '.($product->strength ?? '').' ('.$product->generic_name.')');

            $results[] = [
                'id' => $product->id,
                'brand' => $product->brand,
                'generic_name' => $product->generic_name,
                'strength' => $product->strength,
                'dosage_form' => $product->dosage_form,
                'classification' => $product->classification,
                'available_stock' => $availableStock,
                'batch_no' => $nearestBatch?->batch_no,
                'expiry_date' => $nearestBatch?->expiry_date?->toDateString(),
                'label' => $label,
            ];

            if (count($results) >= 10) {
                break;
            }
        }

        $this->lines[$index]['results'] = $results;
    }

    public function selectProduct(int $index, int $productId, ?string $label = null): void
    {
        $this->errorMessage = null;
        $product = Product::query()->where('is_active', true)->find($productId);

        if (! $product) {
            $this->errorMessage = __('prescriptions.product_not_found');

            return;
        }

        $eligibleBatches = FefoBatchResolver::getEligibleBatches($product);
        $availableStock = $eligibleBatches->sum(fn ($b) => FefoBatchResolver::batchAvailableQuantity($b));

        if ($availableStock <= 0) {
            $this->errorMessage = "Product \"{$product->brand}\" has no available eligible stock and cannot be prescribed.";

            return;
        }

        $resolvedLabel = $label ?: trim($product->brand.' '.($product->strength ?? '').' ('.$product->generic_name.')');

        $this->lines[$index]['product_id'] = $product->id;
        $this->lines[$index]['product_label'] = $resolvedLabel;
        $this->lines[$index]['classification'] = $product->classification;
        $this->lines[$index]['search'] = $resolvedLabel;
        $this->lines[$index]['results'] = [];

        if (empty($this->lines[$index]['route']) && Schema::hasTable('routes_of_administration') && Schema::hasColumn('products', 'route_of_administration_id')) {
            $this->lines[$index]['route'] = (string) ($product->routeOfAdministration?->name ?? '');
        }

        $this->refreshLineFefo($index);
    }

    public function refreshLineFefo(int $index): void
    {
        $line = $this->lines[$index] ?? null;
        if (! $line || empty($line['product_id'])) {
            return;
        }

        $product = Product::find((int) $line['product_id']);
        if (! $product) {
            return;
        }

        $eligibleBatches = FefoBatchResolver::getEligibleBatches($product);
        $availableStock = $eligibleBatches->sum(fn ($b) => FefoBatchResolver::batchAvailableQuantity($b));
        $qty = max(0, (int) ($line['quantity'] ?? 0));

        $this->lines[$index]['available_stock'] = $availableStock;

        $nearestBatch = $eligibleBatches->first();
        $this->lines[$index]['batch_no'] = $nearestBatch?->batch_no;
        $this->lines[$index]['expiry_date'] = $nearestBatch?->expiry_date?->toDateString();

        if ($availableStock <= 0) {
            $this->lines[$index]['stock_error'] = 'No eligible sellable stock available.';
            $this->lines[$index]['fefo_allocations'] = [];

            return;
        }

        if ($qty <= 0) {
            $this->lines[$index]['stock_error'] = 'Quantity must be at least 1.';
            $this->lines[$index]['fefo_allocations'] = [];

            return;
        }

        if ($qty > $availableStock) {
            $this->lines[$index]['stock_error'] = "Requested quantity ({$qty}) exceeds available stock ({$availableStock}).";
            $this->lines[$index]['fefo_allocations'] = [];

            return;
        }

        $this->lines[$index]['stock_error'] = null;
        $allocations = FefoBatchResolver::previewAllocations($product, $qty);
        $this->lines[$index]['fefo_allocations'] = array_map(fn (array $alloc) => [
            'batch_no' => $alloc['batch']->batch_no,
            'expiry_date' => $alloc['batch']->expiry_date?->toDateString(),
            'quantity' => $alloc['quantity'],
        ], $allocations);

        if (! empty($allocations[0]['batch'])) {
            $this->lines[$index]['batch_no'] = $allocations[0]['batch']->batch_no;
            $this->lines[$index]['expiry_date'] = $allocations[0]['batch']->expiry_date?->toDateString();
        }
    }

    public function updatedPatientSearch(): void
    {
        $term = trim($this->patientSearch);
        if (strlen($term) < 1) {
            $this->patientSearchResults = [];

            return;
        }

        $this->patientSearchResults = Customer::query()
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'phone'])
            ->toArray();
    }

    public function selectPatient(int $id): void
    {
        $customer = Customer::find($id);
        if (! $customer) {
            return;
        }

        $this->customerId = $customer->id;
        $this->customerFoundName = $customer->name;
        $this->patientName = $customer->name;
        $this->patientPhone = (string) $customer->phone;
        $this->patientSearch = "{$customer->name} ({$customer->phone})";
        $this->patientSearchResults = [];
    }

    public function clearPatient(): void
    {
        $this->customerId = null;
        $this->customerFoundName = null;
        $this->patientName = '';
        $this->patientPhone = '';
        $this->patientSearch = '';
        $this->patientSearchResults = [];
    }

    public function openQuickAddPatient(): void
    {
        $user = Auth::user();
        if (! $user || $user->hasRole(Role::SystemAdmin) || ! $user->hasPermission('customers.manage')) {
            $this->errorMessage = __('customers.unauthorized_to_manage');

            return;
        }

        $this->reset(['quickPatientName', 'quickPatientPhone', 'quickPatientAddress']);
        if (trim($this->patientName) !== '') {
            $this->quickPatientName = trim($this->patientName);
        } elseif (trim($this->patientSearch) !== '' && ! preg_match('/^\+?[0-9\s\-]{5,}$/', trim($this->patientSearch))) {
            $this->quickPatientName = trim($this->patientSearch);
        }
        if (trim($this->patientPhone) !== '') {
            $this->quickPatientPhone = trim($this->patientPhone);
        }
        $this->resetErrorBag();
        $this->showQuickAddPatientModal = true;
    }

    public function saveQuickAddPatient(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $this->validate([
            'quickPatientName' => ['required', 'string', 'max:255'],
            'quickPatientPhone' => ['required', 'string', 'max:32'],
            'quickPatientAddress' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $customer = app(SaveCustomer::class)->execute($user, [
                'name' => trim($this->quickPatientName),
                'phone' => trim($this->quickPatientPhone),
                'address' => trim($this->quickPatientAddress) !== '' ? trim($this->quickPatientAddress) : null,
            ]);

            $this->selectPatient($customer->id);
            $this->showQuickAddPatientModal = false;
        } catch (AuthorizationException|InvalidArgumentException $e) {
            $this->addError('quickPatientPhone', $e->getMessage());
        }
    }

    public function lookupPatient(): void
    {
        $phone = trim($this->patientPhone);
        $name = trim($this->patientName);

        if ($phone === '' && $name === '') {
            $this->customerFoundName = null;
            $this->customerId = null;

            return;
        }

        $customer = null;
        if ($phone !== '') {
            $customer = Customer::where('phone', $phone)->first();
        } elseif ($name !== '') {
            $customer = Customer::where('name', 'like', "%{$name}%")->first();
        }

        if ($customer) {
            $this->customerId = $customer->id;
            $this->customerFoundName = $customer->name;
            $this->patientName = $customer->name;
            $this->patientPhone = (string) $customer->phone;
        } else {
            $this->customerId = null;
            $this->customerFoundName = null;
        }
    }

    public function save(bool $asDraft = false): void
    {
        $this->errorMessage = null;

        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        // Validate only the fields shown in the simplified form
        $this->validate([
            'prescriberName'    => ['required', 'string', 'max:200'],
            'prescriberRegNo'   => ['required', 'string', 'max:100'],
            'prescriptionDate'  => ['required', 'date', 'before_or_equal:today'],
            'hospitalName'      => ['nullable', 'string', 'max:300'],
            'scan'              => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        // Handle prescription document upload
        $scanPath = null;
        if ($this->scan) {
            $ext      = $this->scan->getClientOriginalExtension();
            $uuid     = Str::uuid()->toString();
            $scanPath = $this->scan->storeAs('prescriptions', "{$uuid}.{$ext}", 'private');
        }

        try {
            // Build lines array for RegisterPrescription action (may be empty for draft / header-only saves)
            $linesPayload = [];
            foreach ($this->lines as $line) {
                if (empty($line['product_id'])) {
                    continue;
                }
                $linesPayload[] = [
                    'product_id'   => (int) $line['product_id'],
                    'dose'         => trim((string) ($line['dose'] ?? '')) ?: '—',
                    'frequency'    => trim((string) ($line['frequency'] ?? '')) ?: null,
                    'route'        => trim((string) ($line['route'] ?? '')) ?: null,
                    'duration'     => trim((string) ($line['duration'] ?? '')) ?: null,
                    'instructions' => trim((string) ($line['instructions'] ?? '')) ?: null,
                    'quantity'     => max(1, (int) ($line['quantity'] ?? 1)),
                ];
            }

            // If no lines were entered at all, still allow saving the header
            // (the pharmacist can add lines later from prescriptions.show)
            if (empty($linesPayload)) {
                // Header-only save path (for walk-in prescriptions without immediate dispensing)
                $rx = \App\Models\Prescription::create([
                    'prescription_number'        => \App\Services\DocumentSequence::next('prescription', 'RX'),
                    'prescriber_name'            => trim($this->prescriberName),
                    'prescriber_registration_no' => trim($this->prescriberRegNo),
                    'doctor_name'                => trim($this->prescriberName),
                    'hospital_name'              => trim($this->hospitalName) ?: null,
                    'prescription_date'          => $this->prescriptionDate,
                    'status'                     => \App\Models\Prescription::STATUS_REGISTERED,
                    'scan_path'                  => $scanPath,
                    'created_by'                 => $user->id,
                ]);

                $rx->statusHistory()->create([
                    'from_status' => null,
                    'to_status'   => \App\Models\Prescription::STATUS_REGISTERED,
                    'user_id'     => $user->id,
                    'role_used'   => \App\Services\ActingRole::for($user)?->value,
                    'notes'       => $asDraft
                        ? 'Prescription saved as draft (header only)'
                        : 'Prescription registered — awaiting medicine lines and verification',
                ]);

                if (! $asDraft) {
                    $rx->transitionStatus(
                        \App\Models\Prescription::STATUS_PENDING_VERIFICATION,
                        $user,
                        'Awaiting pharmacist verification'
                    );
                }
            } else {
                // Full save with lines via RegisterPrescription action
                $rx = app(\App\Actions\Prescriptions\RegisterPrescription::class)->execute(
                    user:             $user,
                    prescriberName:   trim($this->prescriberName),
                    prescriberRegNo:  trim($this->prescriberRegNo),
                    prescriptionDate: $this->prescriptionDate,
                    patientData:      [
                        'customer_id' => $this->customerId,
                        'name'        => $this->patientName,
                        'phone'       => $this->patientPhone,
                    ],
                    lines:            $linesPayload,
                    scanPath:         $scanPath,
                    prescriberId:     $this->prescriberId,
                    requireStock:     true,
                    saveAsDraft:      $asDraft,
                );

                // Update hospital_name if the column exists (added in migration 2027_01_03_000001)
                if (Schema::hasColumn('prescriptions', 'hospital_name') && trim($this->hospitalName) !== '') {
                    $rx->update(['hospital_name' => trim($this->hospitalName)]);
                }
            }

            \App\Services\AuditLogger::record(
                action: 'prescription.registered',
                subject: $rx,
                old: [],
                new: [
                    'prescription_number' => $rx->prescription_number,
                    'prescriber'          => $this->prescriberName,
                    'prescriber_reg'      => $this->prescriberRegNo,
                    'hospital'            => $this->hospitalName ?: null,
                    'has_scan'            => $scanPath !== null,
                    'lines_count'         => count($linesPayload),
                ],
                user: $user,
                description: "Prescription {$rx->prescription_number} registered by {$user->name}"
            );

            session()->flash(
                'success',
                $asDraft
                    ? 'Prescription saved as draft.'
                    : __('prescriptions.prescription_registered_successfully')
            );

            $this->redirect(route('prescriptions.show', $rx), navigate: true);

        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(): View
    {
        $user = Auth::user();

        return view('livewire.prescriptions.register', [
            'canRegisterPatient' => $user !== null
                && ! $user->hasRole(Role::SystemAdmin)
                && $user->hasPermission('customers.manage'),
        ]);
    }
}
