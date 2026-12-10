<?php

use App\Actions\Catalogue\SetSellingPrice;
use App\Actions\Prescriptions\RegisterPrescription;
use App\Actions\Prescriptions\VerifyPrescription;
use App\Actions\Sales\CompleteSale;
use App\Actions\Shifts\OpenShift;
use App\Livewire\Pos\Sale as PosSale;
use App\Livewire\Prescriptions\Register as PrescriptionRegister;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\BatchStock;
use App\Models\Customer;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\SaleLine;
use App\Models\StaffLicence;
use App\Models\Till;
use App\Models\User;
use App\Services\SettingsRepository;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    seedRoles();
    app(SettingsRepository::class)->put('profile.name', 'Test Pharmacy');
    app(SettingsRepository::class)->put('prescriptions.validity_days', 30);
    app(SettingsRepository::class)->put('prescriptions.repeat_purchase_warning_days', 0);
});

function createStockedRxProduct(string $brand, string $generic, string $classification = 'rx', bool $active = true): Product
{
    static $seq = 1;
    $n = $seq++;

    return Product::create([
        'sku' => "STK-RX-{$n}",
        'brand' => $brand,
        'generic_name' => $generic,
        'strength' => '500mg',
        'dosage_form' => 'tablet',
        'classification' => $classification,
        'schedule' => $classification === 'controlled' ? 'schedule_2' : null,
        'storage_condition' => 'room_temperature',
        'is_active' => $active,
    ]);
}

function addStockBatch(
    Product $product,
    string $batchNo,
    int $qty,
    int $daysToExpiry,
    string $batchStatus = Batch::STATUS_SELLABLE,
    string $stockStatus = 'sellable',
    int $unitCost = 400
): Batch {
    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => $batchNo,
        'expiry_date' => now()->addDays($daysToExpiry)->toDateString(),
        'unit_cost' => $unitCost,
        'quantity_on_hand' => $qty,
        'status' => $batchStatus,
    ]);

    BatchStock::create([
        'batch_id' => $batch->id,
        'quantity' => $qty,
        'status' => $stockStatus,
    ]);

    return $batch;
}

function licensedPharmacist(): User
{
    $user = ps();
    $staff = makeStaff(['user_id' => $user->id]);

    StaffLicence::create([
        'staff_id' => $staff->id,
        'number' => 'PHARM-'.uniqid(),
        'issuing_body' => 'EFDA',
        'category' => 'Pharmacist',
        'issued_at' => now()->subMonths(6)->toDateString(),
        'expires_at' => now()->addYear()->toDateString(),
    ]);

    return $user->refresh();
}

it('searches only active products with eligible sellable stock and excludes expired, quarantined, and zero-stock products', function () {
    $staff = ps();

    $eligible = createStockedRxProduct('Augmentin Stocked', 'Amoxicillin/Clavulanate');
    addStockBatch($eligible, 'BT-ELIG-1', 15, 60);
    addStockBatch($eligible, 'BT-ELIG-2', 20, 180);

    $outOfStock = createStockedRxProduct('Augmentin Empty', 'Amoxicillin/Clavulanate');
    addStockBatch($outOfStock, 'BT-ZERO', 0, 90);

    $expiredOnly = createStockedRxProduct('Augmentin Expired', 'Amoxicillin/Clavulanate');
    addStockBatch($expiredOnly, 'BT-EXP', 40, -10);

    $quarantinedOnly = createStockedRxProduct('Augmentin Quarantined', 'Amoxicillin/Clavulanate');
    addStockBatch($quarantinedOnly, 'BT-QUAR', 25, 90, Batch::STATUS_QUARANTINED, 'quarantine');

    $inactive = createStockedRxProduct('Augmentin Inactive', 'Amoxicillin/Clavulanate', 'rx', false);
    addStockBatch($inactive, 'BT-INACT', 50, 90);

    $component = Livewire::actingAs($staff)
        ->test(PrescriptionRegister::class)
        ->set('lines.0.search', 'Augmentin');

    $results = $component->get('lines.0.results');
    expect($results)->toHaveCount(1)
        ->and($results[0]['id'])->toBe($eligible->id)
        ->and($results[0]['available_stock'])->toBe(35)
        ->and($results[0]['batch_no'])->toBe('BT-ELIG-1');
});

it('automatically populates FEFO batch, expiry, multi-batch split, and prevents over-prescribing beyond available stock', function () {
    $staff = ps();
    $product = createStockedRxProduct('Ciproxin', 'Ciprofloxacin');
    $nearBatch = addStockBatch($product, 'CIP-NEAR', 10, 30);
    $laterBatch = addStockBatch($product, 'CIP-LATER', 15, 180);

    $component = Livewire::actingAs($staff)
        ->test(PrescriptionRegister::class)
        ->call('selectProduct', 0, $product->id)
        ->set('lines.0.quantity', 18);

    expect($component->get('lines.0.available_stock'))->toBe(25)
        ->and($component->get('lines.0.batch_no'))->toBe('CIP-NEAR')
        ->and($component->get('lines.0.expiry_date'))->toBe($nearBatch->expiry_date->toDateString())
        ->and($component->get('lines.0.fefo_allocations'))->toHaveCount(2)
        ->and($component->get('lines.0.fefo_allocations.0.batch_no'))->toBe('CIP-NEAR')
        ->and($component->get('lines.0.fefo_allocations.0.quantity'))->toBe(10)
        ->and($component->get('lines.0.fefo_allocations.1.batch_no'))->toBe('CIP-LATER')
        ->and($component->get('lines.0.fefo_allocations.1.quantity'))->toBe(8)
        ->and($component->get('lines.0.stock_error'))->toBeNull();

    // Exceeding available stock sets error and blocks registration without deducting stock
    $component
        ->set('prescriberName', 'Dr. Hana')
        ->set('prescriberRegNo', 'MED-500')
        ->set('patientName', 'Mekdes Abebe')
        ->set('patientPhone', '+251911000111')
        ->set('lines.0.dose', '500mg')
        ->set('lines.0.quantity', 30)
        ->call('save');

    expect($component->get('lines.0.stock_error'))->not->toBeNull()
        ->and($component->get('errorMessage'))->toContain('exceeds available eligible stock')
        ->and(Prescription::count())->toBe(0)
        ->and($nearBatch->refresh()->quantity_on_hand)->toBe(10)
        ->and($laterBatch->refresh()->quantity_on_hand)->toBe(15);
});

it('registers multiple stocked medicines with clinical fields and does not deduct stock until POS checkout', function () {
    $staff = licensedPharmacist();
    $patient = Customer::create(['name' => 'Selamawit Bekele', 'phone' => '+251911555666']);

    $med1 = createStockedRxProduct('Amoxil', 'Amoxicillin');
    $b1 = addStockBatch($med1, 'AMX-1', 20, 90, unitCost: 350);
    app(SetSellingPrice::class)->execute($med1, 1000, now()->subMinute(), 'Base price', null, pm());

    $med2 = createStockedRxProduct('Morphine Tabs', 'Morphine', 'controlled');
    $b2 = addStockBatch($med2, 'MOR-1', 12, 120, unitCost: 750);
    app(SetSellingPrice::class)->execute($med2, 2000, now()->subMinute(), 'Base price', null, pm());

    // Register prescription via Livewire UI with Patient Lookup, 2 lines, clinical details
    Livewire::actingAs($staff)
        ->test(PrescriptionRegister::class)
        ->set('prescriberName', 'Dr. Dawit')
        ->set('prescriberRegNo', 'DOC-777')
        ->set('prescriptionDate', now()->toDateString())
        ->set('patientSearch', 'Selamawit')
        ->call('selectPatient', $patient->id)
        ->call('selectProduct', 0, $med1->id)
        ->set('lines.0.dose', '500mg')
        ->set('lines.0.frequency', 'TID')
        ->set('lines.0.route', 'Oral')
        ->set('lines.0.duration', '5 days')
        ->set('lines.0.quantity', 10)
        ->set('lines.0.instructions', 'Take with food')
        ->call('addLine')
        ->call('selectProduct', 1, $med2->id)
        ->set('lines.1.dose', '10mg')
        ->set('lines.1.frequency', 'PRN')
        ->set('lines.1.route', 'Oral')
        ->set('lines.1.duration', '3 days')
        ->set('lines.1.quantity', 4)
        ->set('lines.1.instructions', 'Severe pain only')
        ->call('save')
        ->assertRedirect();

    $rx = Prescription::with('lines')->firstOrFail();
    expect($rx->customer_id)->toBe($patient->id)
        ->and($rx->status)->toBe(Prescription::STATUS_PENDING_VERIFICATION)
        ->and($rx->lines)->toHaveCount(2)
        ->and($rx->lines[0]->frequency)->toBe('TID')
        ->and($rx->lines[0]->route)->toBe('Oral')
        ->and($rx->lines[0]->duration)->toBe('5 days')
        ->and($rx->lines[0]->instructions)->toBe('Take with food')
        ->and($rx->lines[0]->suggested_batch_no)->toBe('AMX-1')
        // Stock MUST NOT be deducted on creation or approval
        ->and($b1->refresh()->quantity_on_hand)->toBe(20)
        ->and($b2->refresh()->quantity_on_hand)->toBe(12);

    // Verify prescription
    app(VerifyPrescription::class)->execute($staff, $rx);
    $rx->refresh();
    expect($rx->status)->toBe(Prescription::STATUS_VERIFIED)
        ->and($b1->refresh()->quantity_on_hand)->toBe(20);

    // Cannot sell Rx medicine in POS without linking a valid prescription
    $till = Till::create(['name' => 'POS Till 1', 'is_active' => true]);
    app(OpenShift::class)->execute($staff, $till->id, 0);

    expect(fn () => app(CompleteSale::class)->execute(
        user: $staff,
        items: [['product_id' => $med1->id, 'quantity' => 5]],
        payments: [['method' => 'cash', 'amount' => 5000]],
        idempotencyKey: (string) Str::uuid(),
        prescriptionId: null,
    ))->toThrow(InvalidArgumentException::class);

    // Selecting prescription in POS auto-populates customer and remaining lines into cart
    $pos = Livewire::actingAs($staff)
        ->test(PosSale::class)
        ->set('selectedPrescriptionId', $rx->id);

    expect($pos->get('selectedCustomerId'))->toBe($patient->id)
        ->and($pos->get('cart'))->toHaveCount(2);

    // Partial POS dispensing: dispense 6 of 10 of med1
    $partialSale = app(CompleteSale::class)->execute(
        user: $staff,
        items: [['product_id' => $med1->id, 'quantity' => 6]],
        payments: [['method' => 'cash', 'amount' => 6000]],
        idempotencyKey: (string) Str::uuid(),
        prescriptionId: $rx->id,
    );

    $rx->refresh();
    $line1 = $rx->lines->firstWhere('product_id', $med1->id);
    $saleLine = SaleLine::where('sale_id', $partialSale->id)->firstOrFail();

    expect($rx->status)->toBe(Prescription::STATUS_PARTIALLY_DISPENSED)
        ->and($line1->quantity_dispensed)->toBe(6)
        ->and($line1->remaining_quantity)->toBe(4)
        ->and($b1->refresh()->quantity_on_hand)->toBe(14)
        ->and($saleLine->prescription_line_id)->toBe($line1->id)
        ->and($saleLine->batch_no)->toBe('AMX-1')
        ->and($saleLine->unit_cost)->toBe(350);

    // Attempting to dispense beyond remaining (4) is blocked even with a FEFO override_reason
    expect(fn () => app(CompleteSale::class)->execute(
        user: $staff,
        items: [['product_id' => $med1->id, 'quantity' => 5, 'override_reason' => 'FEFO check']],
        payments: [['method' => 'cash', 'amount' => 5000]],
        idempotencyKey: (string) Str::uuid(),
        prescriptionId: $rx->id,
    ))->toThrow(\App\Exceptions\PrescriptionNotDispensableException::class);

    // Complete remaining items (4 of med1 + 4 of med2) -> Fully Dispensed
    app(CompleteSale::class)->execute(
        user: $staff,
        items: [
            ['product_id' => $med1->id, 'quantity' => 4],
            ['product_id' => $med2->id, 'quantity' => 4],
        ],
        payments: [['method' => 'cash', 'amount' => 12000]],
        idempotencyKey: (string) Str::uuid(),
        prescriptionId: $rx->id,
    );

    $rx->refresh();
    expect($rx->status)->toBe(Prescription::STATUS_FULLY_DISPENSED)
        ->and($b1->refresh()->quantity_on_hand)->toBe(10)
        ->and($b2->refresh()->quantity_on_hand)->toBe(8)
        ->and(AuditLog::where('action', 'prescription.registered')->where('subject_id', $rx->id)->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'sale.completed')->count())->toBe(2);

    // Additional dispensing on Fully Dispensed prescription is prevented
    expect(fn () => app(CompleteSale::class)->execute(
        user: $staff,
        items: [['product_id' => $med1->id, 'quantity' => 1]],
        payments: [['method' => 'cash', 'amount' => 1000]],
        idempotencyKey: (string) Str::uuid(),
        prescriptionId: $rx->id,
    ))->toThrow(\App\Exceptions\PrescriptionNotDispensableException::class);
});
