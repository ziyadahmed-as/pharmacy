<?php

use App\Actions\Catalogue\SetSellingPrice;
use App\Actions\Prescriptions\RegisterPrescription;
use App\Actions\Prescriptions\VerifyPrescription;
use App\Actions\Shifts\OpenShift;
use App\Livewire\Pos\Sale as PosSale;
use App\Livewire\Prescriptions\RegisterAndDispense;
use App\Livewire\Prescriptions\Show as PrescriptionShow;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\DispensingEvent;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Till;
use App\Services\SettingsRepository;
use App\Services\StockMovementService;
use Livewire\Livewire;

beforeEach(function () {
    seedRoles();
    app(SettingsRepository::class)->put('profile.name', 'Unity Pharmacy');
    app(SettingsRepository::class)->put('prescriptions.validity_days', 30);
    app(SettingsRepository::class)->put('prescriptions.repeat_purchase_warning_days', 0);
});

function createIntegratedMed(string $brand, string $generic, string $classification = 'rx', string $strength = '500 mg'): Product
{
    return Product::create([
        'brand'                 => $brand,
        'generic_name'          => $generic,
        'strength'              => $strength,
        'dosage_form'           => 'tablet',
        'unit'                  => 'tablet',
        'classification'        => $classification,
        'is_active'             => true,
        'loose_allowed'         => false,
        'prescription_required' => in_array($classification, ['rx', 'controlled'], true),
    ]);
}

function receiveBatchForIntegratedTest(Product $product, string $batchNo, string $supplierName, int $qty, int $daysToExpiry, int $unitCostSantim, int $sellingPriceSantim): Batch
{
    $batch = Batch::create([
        'product_id'       => $product->id,
        'batch_no'         => $batchNo,
        'expiry_date'      => now()->addDays($daysToExpiry)->toDateString(),
        'unit_cost'        => $unitCostSantim,
        'supplier_name'    => $supplierName,
        'status'           => Batch::STATUS_SELLABLE,
        'quantity_on_hand' => 0,
    ]);

    StockMovementService::post(
        batch: $batch,
        signedQuantity: $qty,
        type: 'receipt',
        source: $product,
        user: pm(),
        status: 'sellable',
    );

    app(SetSellingPrice::class)->execute(
        product: $product,
        price: $sellingPriceSantim,
        effectiveFrom: now()->subMinute(),
        reason: 'Integrated test price',
        user: pm()
    );

    return $batch->fresh();
}

it('creates a multi-medicine prescription, merges duplicates, gates purchase cost, allocates FEFO across suppliers, populates POS cart with mixed OTC, and completes one sale and receipt', function () {
    $staff   = ps();
    $manager = pm();
    $till    = Till::firstOrCreate(['name' => 'Main POS Till'], ['is_active' => true]);
    app(OpenShift::class)->execute($staff, $till, 10000);

    $customer = Customer::create(['name' => 'Abebe Kebede', 'phone' => '+251911223344']);

    $amox = createIntegratedMed('Amoxicillin', 'Amoxicillin', 'rx', '500 mg');
    $batchA = receiveBatchForIntegratedTest($amox, 'BATCH-A', 'Supplier A', 6, 45, 310, 1000);
    $batchB = receiveBatchForIntegratedTest($amox, 'BATCH-B', 'Supplier B', 8, 120, 320, 1000);

    $paracetamol = createIntegratedMed('Paracetamol', 'Paracetamol', 'otc', '500 mg');
    $batchC = receiveBatchForIntegratedTest($paracetamol, 'BATCH-C', 'Supplier C', 20, 150, 150, 500);

    $amlodipine = createIntegratedMed('Amlodipine', 'Amlodipine', 'rx', '5 mg');
    $batchD = receiveBatchForIntegratedTest($amlodipine, 'BATCH-D', 'Supplier D', 15, 200, 400, 1200);

    $otcVitamin = createIntegratedMed('Vitamin C', 'Ascorbic Acid', 'otc', '1000 mg');
    $batchV = receiveBatchForIntegratedTest($otcVitamin, 'BATCH-V', 'Supplier V', 30, 300, 200, 800);

    // 1. Staff must NOT see purchase cost in RegisterAndDispense
    $staffRxUi = Livewire::actingAs($staff)
        ->test(RegisterAndDispense::class)
        ->call('selectProduct', 0, $amox->id, 'Amoxicillin 500 mg')
        ->set('lines.0.quantity', 10);

    expect($staffRxUi->get('lines.0.unit_cost_etb'))->toBeNull()
        ->and($staffRxUi->get('lines.0.available_stock'))->toBe(14)
        ->and($staffRxUi->get('lines.0.fefo_allocations'))->toHaveCount(2)
        ->and($staffRxUi->get('lines.0.fefo_allocations.0.batch_no'))->toBe('BATCH-A')
        ->and($staffRxUi->get('lines.0.fefo_allocations.0.supplier_name'))->toBe('Supplier A')
        ->and($staffRxUi->get('lines.0.fefo_allocations.0.quantity'))->toBe(6)
        ->and($staffRxUi->get('lines.0.fefo_allocations.1.batch_no'))->toBe('BATCH-B')
        ->and($staffRxUi->get('lines.0.fefo_allocations.1.supplier_name'))->toBe('Supplier B')
        ->and($staffRxUi->get('lines.0.fefo_allocations.1.quantity'))->toBe(4);

    // Owner/Manager DOES see purchase cost
    $managerRxUi = Livewire::actingAs($manager)
        ->test(RegisterAndDispense::class)
        ->call('selectProduct', 0, $amox->id, 'Amoxicillin 500 mg')
        ->set('lines.0.quantity', 10);
    expect($managerRxUi->get('lines.0.unit_cost_etb'))->toBe('3.10');

    // 2. Duplicate medicine selection merges quantities cleanly
    $staffRxUi
        ->call('addLine')
        ->call('selectProduct', 1, $amox->id, 'Amoxicillin 500 mg')
        ->assertSet('lines.0.quantity', 11);

    // Reset line 0 qty back to 10 and add Paracetamol (2) + Amlodipine (3)
    $staffRxUi
        ->set('prescriberName', 'Dr. Tigist Alemu')
        ->set('prescriberRegNo', 'ETH-MED-900')
        ->set('prescriptionDate', now()->toDateString())
        ->call('selectPatient', $customer->id)
        ->set('lines.0.quantity', 10)
        ->call('addLine')
        ->call('selectProduct', 1, $paracetamol->id, 'Paracetamol 500 mg')
        ->set('lines.1.quantity', 2)
        ->call('addLine')
        ->call('selectProduct', 2, $amlodipine->id, 'Amlodipine 5 mg')
        ->set('lines.2.quantity', 3)
        ->call('saveAndDispense')
        ->assertRedirect(route('pos.sale'));

    // Prescription saved with 3 independent lines; stock NOT deducted yet
    $prescription = Prescription::with('lines')->firstOrFail();
    expect($prescription->lines)->toHaveCount(3)
        ->and($prescription->customer_id)->toBe($customer->id)
        ->and($batchA->refresh()->quantity_on_hand)->toBe(6)
        ->and($batchB->refresh()->quantity_on_hand)->toBe(8)
        ->and($batchC->refresh()->quantity_on_hand)->toBe(20)
        ->and($batchD->refresh()->quantity_on_hand)->toBe(15);

    // 3. Open POS directly -> preloaded cart has all 3 medicines + FEFO split preview + no product images
    $pos = Livewire::actingAs($staff)->test(PosSale::class);

    expect($pos->get('selectedPrescriptionId'))->toBe($prescription->id)
        ->and($pos->get('selectedCustomerId'))->toBe($customer->id)
        ->and($pos->get('cart'))->toHaveCount(3)
        ->and($pos->get('cart.0.quantity'))->toBe(10)
        ->and($pos->get('cart.0.fefo_allocations'))->toHaveCount(2)
        ->and($pos->get('cart.1.quantity'))->toBe(2)
        ->and($pos->get('cart.2.quantity'))->toBe(3);

    $posHtml = $pos->html();
    expect($posHtml)
        ->toContain('BATCH-A')
        ->toContain('BATCH-B')
        ->toContain('Supplier A')
        ->toContain('Supplier B')
        ->not->toContain('<img ');

    // Cart guard: cannot increment Amoxicillin above its prescribed qty (10)
    $amoxTempId = $pos->get('cart.0.temp_id');
    $pos->call('updateQuantity', $amoxTempId, 1);
    expect($pos->get('cart.0.quantity'))->toBe(10);

    // Add extra OTC product (Vitamin C x1 = 8.00 ETB) into the SAME transaction (mixed Rx + OTC)
    $pos->call('addProduct', $otcVitamin->id);
    expect($pos->get('cart'))->toHaveCount(4);

    // Expected total: Amox (10 * 1000) + Paracetamol (2 * 500) + Amlodipine (3 * 1200) + Vitamin C (1 * 800) = 15400 santim (154.00 ETB)
    expect($pos->call('getCartTotalSantim')->get('cart'));
    $pos->set('selectedPaymentMethod', 'cash')
        ->set('paymentAmountInput', 100.00)
        ->call('addPayment')
        ->set('selectedPaymentMethod', 'mobile_money')
        ->set('paymentAmountInput', 54.00)
        ->set('paymentReferenceInput', 'TX-9988')
        ->call('addPayment')
        ->call('submitSale')
        ->assertRedirect();

    // 4. Verify single sale, split FEFO lines, stock deductions, dispensing events, and receipt
    $sale = Sale::with(['lines.batch', 'lines.product', 'payments', 'prescription', 'customer'])->firstOrFail();
    expect($sale->prescription_id)->toBe($prescription->id)
        ->and($sale->customer_id)->toBe($customer->id)
        ->and($sale->total)->toBe(15400)
        ->and($sale->payments)->toHaveCount(2);

    // SaleLines: Amox split into Batch A (6) + Batch B (4), plus Paracetamol (2), Amlodipine (3), Vitamin C (1) = 5 lines
    expect($sale->lines)->toHaveCount(5);

    $amoxLineA = $sale->lines->firstWhere('batch_id', $batchA->id);
    $amoxLineB = $sale->lines->firstWhere('batch_id', $batchB->id);
    expect($amoxLineA->quantity)->toBe(6)
        ->and($amoxLineA->batch->supplier_name)->toBe('Supplier A')
        ->and($amoxLineB->quantity)->toBe(4)
        ->and($amoxLineB->batch->supplier_name)->toBe('Supplier B');

    expect($batchA->refresh()->quantity_on_hand)->toBe(0)
        ->and($batchB->refresh()->quantity_on_hand)->toBe(4)
        ->and($batchC->refresh()->quantity_on_hand)->toBe(18)
        ->and($batchD->refresh()->quantity_on_hand)->toBe(12)
        ->and($batchV->refresh()->quantity_on_hand)->toBe(29);

    $prescription->refresh();
    expect($prescription->status)->toBe(Prescription::STATUS_FULLY_DISPENSED)
        ->and(DispensingEvent::where('sale_id', $sale->id)->count())->toBe(4);

    // Receipt view renders customer, prescription, all medicines, and split payment tenders
    $this->actingAs($staff)
        ->get(route('sales.receipt', $sale))
        ->assertOk()
        ->assertSee($sale->receipt_no)
        ->assertSee($prescription->prescription_number)
        ->assertSee('Abebe Kebede')
        ->assertSee('BATCH-A')
        ->assertSee('BATCH-B')
        ->assertSee('TX-9988');
});

it('loads an existing verified prescription directly from prescription details page into POS cart', function () {
    $pharmacist = ps();
    $staff = makeStaff(['user_id' => $pharmacist->id]);
    \App\Models\StaffLicence::create([
        'staff_id'     => $staff->id,
        'number'       => 'PHARM-LOAD-1',
        'issuing_body' => 'EFDA',
        'category'     => 'Pharmacist',
        'issued_at'    => now()->subMonth(),
        'expires_at'   => now()->addYear(),
    ]);

    $till = Till::firstOrCreate(['name' => 'POS Till 2'], ['is_active' => true]);
    app(OpenShift::class)->execute($pharmacist, $till, 0);

    $rxMed = createIntegratedMed('Ciprofloxacin', 'Ciprofloxacin', 'rx', '500 mg');
    receiveBatchForIntegratedTest($rxMed, 'CIP-1', 'Supplier Z', 20, 90, 500, 1500);

    $rx = app(RegisterPrescription::class)->execute(
        user: $pharmacist,
        prescriberName: 'Dr. Dawit',
        prescriberRegNo: 'DOC-101',
        prescriptionDate: now()->toDateString(),
        patientData: ['name' => 'Hanna Bekele', 'phone' => '+251922334455'],
        lines: [['product_id' => $rxMed->id, 'dose' => '500mg BID', 'quantity' => 5]],
        requireStock: true,
    );
    app(VerifyPrescription::class)->execute($pharmacist, $rx);

    Livewire::actingAs($pharmacist)
        ->test(PrescriptionShow::class, ['prescription' => $rx])
        ->call('loadIntoPos')
        ->assertRedirect(route('pos.sale'));

    $pos = Livewire::actingAs($pharmacist)->test(PosSale::class);
    expect($pos->get('selectedPrescriptionId'))->toBe($rx->id)
        ->and($pos->get('cart'))->toHaveCount(1)
        ->and($pos->get('cart.0.quantity'))->toBe(5);
});

it('registers multiple medicines from the POS Rx drawer without dropping the second medicine and rolls back atomically on invalid second line', function () {
    $staff = ps();
    $till  = Till::firstOrCreate(['name' => 'POS Drawer Till'], ['is_active' => true]);
    app(OpenShift::class)->execute($staff, $till, 0);

    $amlodipine = createIntegratedMed('Amlodipine', 'Amlodipine', 'controlled', '5 mg');
    receiveBatchForIntegratedTest($amlodipine, 'AML-1', 'Albareka', 100, 90, 900, 19000);

    $amoxicilin = createIntegratedMed('Amoxicilin', 'Amoxicilin', 'rx', '500 mg');
    receiveBatchForIntegratedTest($amoxicilin, 'AMX-1', 'Albareka', 113, 88, 600, 14000);

    $pos = Livewire::actingAs($staff)
        ->test(PosSale::class)
        ->call('openRxDrawer')
        ->set('rxPrescriberName', 'Dr abi')
        ->set('rxPrescriberRegNo', 'md -2313')
        ->set('rxPrescriptionDate', now()->toDateString())
        ->set('rxMedicineLines.0.search', 'Amlo')
        ->call('rxSelectMedicine', 0, $amlodipine->id, 'Amlodipine 5 mg tablet')
        ->set('rxMedicineLines.0.quantity', 2)
        ->call('rxAddMedicineLine')
        ->set('rxMedicineLines.1.search', 'Amox')
        ->set('rxMedicineLines.1.quantity', 3);

    // 1. Typing in line 2 without selecting from dropdown MUST error instead of silently creating 1-line Rx
    $pos->call('saveRxAndDispense')
        ->assertHasErrors(['rxPrescriberName']);
    expect(Prescription::count())->toBe(0);

    // 2. Selecting line 2 and saving loads BOTH medicines with their exact quantities into the POS cart
    $pos->call('rxSelectMedicine', 1, $amoxicilin->id, 'Amoxicilin 500 mg tablet')
        ->call('saveRxAndDispense')
        ->assertHasNoErrors();

    $rx = Prescription::with('lines')->firstOrFail();
    expect($rx->lines)->toHaveCount(2)
        ->and($pos->get('cart'))->toHaveCount(2)
        ->and($pos->get('cart.0.product_id'))->toBe($amlodipine->id)
        ->and($pos->get('cart.0.quantity'))->toBe(2)
        ->and($pos->get('cart.1.product_id'))->toBe($amoxicilin->id)
        ->and($pos->get('cart.1.quantity'))->toBe(3);

    // 3. Complete single combined sale for both medicines
    $totalEtb = (2 * 19000 + 3 * 14000) / 100;
    $pos->set('selectedPaymentMethod', 'cash')
        ->set('paymentAmountInput', $totalEtb)
        ->call('addPayment')
        ->call('submitSale')
        ->assertRedirect();

    $sale = Sale::with('lines')->firstOrFail();
    expect($sale->prescription_id)->toBe($rx->id)
        ->and($sale->lines)->toHaveCount(2)
        ->and($rx->refresh()->status)->toBe(Prescription::STATUS_FULLY_DISPENSED);
});
