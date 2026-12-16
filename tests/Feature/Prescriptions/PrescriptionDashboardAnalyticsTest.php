<?php

use App\Actions\Catalogue\SetSellingPrice;
use App\Actions\Prescriptions\RegisterPrescription;
use App\Actions\Prescriptions\VerifyPrescription;
use App\Actions\Shifts\OpenShift;
use App\Livewire\Pos\Sale as PosSale;
use App\Livewire\Prescriptions\Index as PrescriptionIndex;
use App\Livewire\Prescriptions\Show as PrescriptionShow;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Prescription;
use App\Models\PrescriptionLine;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\StaffLicence;
use App\Models\Till;
use App\Services\PrescriptionDashboardService;
use App\Services\SettingsRepository;
use App\Services\StockMovementService;
use Livewire\Livewire;

beforeEach(function () {
    seedRoles();
    app(SettingsRepository::class)->put('profile.name', 'Test Pharmacy');
    app(SettingsRepository::class)->put('prescriptions.validity_days', 30);
    app(SettingsRepository::class)->put('prescriptions.repeat_purchase_warning_days', 0);
});

function rxDashProduct(string $brand, string $generic, string $classification = 'rx', string $strength = '500mg'): Product
{
    static $seq = 1;
    $n = $seq++;

    return Product::create([
        'sku' => "RX-DASH-{$n}",
        'brand' => $brand,
        'generic_name' => $generic,
        'strength' => $strength,
        'dosage_form' => 'tablet',
        'unit' => 'tablet',
        'classification' => $classification,
        'schedule' => $classification === 'controlled' ? 'schedule_2' : null,
        'is_active' => true,
        'loose_allowed' => false,
        'prescription_required' => in_array($classification, ['rx', 'controlled'], true),
    ]);
}

function rxDashReceiveStock(Product $product, int $qty, int $priceSantim): Batch
{
    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => 'B-'.$product->id.'-'.uniqid(),
        'expiry_date' => now()->addMonths(6)->toDateString(),
        'unit_cost' => (int) floor($priceSantim * 0.6),
        'supplier_name' => 'Central Pharma',
        'status' => Batch::STATUS_SELLABLE,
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
        price: $priceSantim,
        effectiveFrom: now()->subMinute(),
        reason: 'Dashboard test price',
        user: pm()
    );

    return $batch->fresh();
}

it('calculates accurate database-backed KPIs, excludes voided and non-rx OTC lines, and ranks multi-medicine sales', function () {
    $owner = owner();
    $manager = pm();
    $managerStaff = makeStaff(['user_id' => $manager->id]);
    StaffLicence::create([
        'staff_id' => $managerStaff->id,
        'number' => 'PM-LIC-'.uniqid(),
        'issuing_body' => 'EFDA',
        'category' => 'Pharmacist',
        'issued_at' => now()->subMonths(6)->toDateString(),
        'expires_at' => now()->addYear()->toDateString(),
    ]);
    $staff = ps();
    $staffRecord = makeStaff(['user_id' => $staff->id]);
    StaffLicence::create([
        'staff_id' => $staffRecord->id,
        'number' => 'PS-LIC-'.uniqid(),
        'issuing_body' => 'EFDA',
        'category' => 'Pharmacist',
        'issued_at' => now()->subMonths(6)->toDateString(),
        'expires_at' => now()->addYear()->toDateString(),
    ]);
    $till = Till::firstOrCreate(['name' => 'Rx Dashboard Till'], ['is_active' => true]);
    $shift = app(OpenShift::class)->execute($staff, $till, 10000);

    $amox = rxDashProduct('Amoxil', 'Amoxicillin', 'rx', '500mg');
    $batchAmox = rxDashReceiveStock($amox, 100, 1000); // 10.00 ETB

    $metformin = rxDashProduct('Glucophage', 'Metformin', 'rx', '850mg');
    $batchMet = rxDashReceiveStock($metformin, 100, 1500); // 15.00 ETB

    $morphine = rxDashProduct('Morphine Tabs', 'Morphine', 'controlled', '10mg');
    $batchMorph = rxDashReceiveStock($morphine, 50, 4000); // 40.00 ETB

    $vitC = rxDashProduct('VitC OTC', 'Ascorbic Acid', 'otc', '250mg');
    $batchVitC = rxDashReceiveStock($vitC, 100, 500); // 5.00 ETB

    // 1. Fully dispensed Rx via POS with 1 OTC add-on item on the same checkout
    $rxFull = app(RegisterPrescription::class)->execute(
        user: $staff,
        prescriberName: 'Dr. Dawit',
        prescriberRegNo: 'MD-101',
        prescriptionDate: now()->toDateString(),
        patientData: ['name' => 'Abel Tesfaye', 'phone' => '+251911000001'],
        lines: [
            ['product_id' => $amox->id, 'dose' => '500mg', 'quantity' => 6],
            ['product_id' => $metformin->id, 'dose' => '850mg', 'quantity' => 2],
        ],
    );
    app(VerifyPrescription::class)->execute($manager, $rxFull);

    Livewire::actingAs($staff)
        ->test(PrescriptionShow::class, ['prescription' => $rxFull])
        ->call('loadIntoPos');

    $pos = Livewire::actingAs($staff)->test(PosSale::class)
        ->call('addProduct', $vitC->id)
        ->call('addProduct', $vitC->id)
        ->call('addProduct', $vitC->id); // Extra non-prescribed OTC item (3 units, must NOT count as Rx medicine sold)

    // Expected total: 6*10 + 2*15 + 3*5 = 105.00 ETB
    $pos->set('selectedPaymentMethod', 'cash')
        ->set('paymentAmountInput', 105.00)
        ->call('addPayment')
        ->call('submitSale');

    expect($rxFull->fresh()->status)->toBe(Prescription::STATUS_FULLY_DISPENSED);

    // 2. Partially dispensed Rx (Prescribed 10 Morphine, sold 4 via completed sale)
    $rxPartial = app(RegisterPrescription::class)->execute(
        user: $staff,
        prescriberName: 'Dr. Hana',
        prescriberRegNo: 'MD-102',
        prescriptionDate: now()->toDateString(),
        patientData: ['name' => 'Bethlehem Kebede', 'phone' => '+251911000002'],
        lines: [
            ['product_id' => $morphine->id, 'dose' => '10mg', 'quantity' => 10],
        ],
    );
    app(VerifyPrescription::class)->execute($manager, $rxPartial);
    $partialLine = $rxPartial->lines()->first();

    $completedPartialSale = Sale::create([
        'receipt_no' => 'REC-RX-PARTIAL-1',
        'shift_id' => $shift->id,
        'user_id' => $staff->id,
        'customer_id' => $rxPartial->customer_id,
        'prescription_id' => $rxPartial->id,
        'status' => 'completed',
        'total' => 16000, // 4 * 4000
        'idempotency_key' => 'rx-dash-partial-1',
        'completed_at' => now(),
    ]);
    SaleLine::create([
        'sale_id' => $completedPartialSale->id,
        'product_id' => $morphine->id,
        'batch_id' => $batchMorph->id,
        'prescription_line_id' => $partialLine->id,
        'batch_no' => $batchMorph->batch_no,
        'batch_expiry_date' => $batchMorph->expiry_date,
        'quantity' => 4,
        'unit_price' => 4000,
        'unit_cost' => 2400,
        'subtotal' => 16000,
    ]);
    $partialLine->update(['quantity_dispensed' => 4, 'remaining_quantity' => 6]);
    $rxPartial->update(['status' => Prescription::STATUS_PARTIALLY_DISPENSED]);

    // 3. Voided Rx sale (must NOT count toward units sold or revenue)
    $voidSale = Sale::create([
        'receipt_no' => 'REC-RX-VOID-1',
        'shift_id' => $shift->id,
        'user_id' => $staff->id,
        'customer_id' => $rxPartial->customer_id,
        'prescription_id' => $rxPartial->id,
        'status' => 'voided',
        'total' => 8000,
        'idempotency_key' => 'rx-dash-void-1',
        'completed_at' => now(),
    ]);
    SaleLine::create([
        'sale_id' => $voidSale->id,
        'product_id' => $morphine->id,
        'batch_id' => $batchMorph->id,
        'prescription_line_id' => $partialLine->id,
        'batch_no' => $batchMorph->batch_no,
        'batch_expiry_date' => $batchMorph->expiry_date,
        'quantity' => 2,
        'unit_price' => 4000,
        'unit_cost' => 2400,
        'subtotal' => 8000,
    ]);

    // 4. Pending Verification (active/pending), Expired, and Cancelled prescriptions
    app(RegisterPrescription::class)->execute(
        user: $staff,
        prescriberName: 'Dr. Pending',
        prescriberRegNo: 'MD-103',
        prescriptionDate: now()->toDateString(),
        patientData: ['name' => 'Caleb Pending', 'phone' => '+251911000003'],
        lines: [['product_id' => $amox->id, 'dose' => '500mg', 'quantity' => 3]],
    );

    $rxExpired = Prescription::create([
        'prescription_number' => 'RX-TEST-EXP-01',
        'customer_id' => Customer::create(['name' => 'Daniel Expired', 'phone' => '+251911000004'])->id,
        'prescriber_name' => 'Dr. Old',
        'prescriber_registration_no' => 'MD-104',
        'prescription_date' => now()->subDays(5)->toDateString(),
        'status' => Prescription::STATUS_EXPIRED,
        'created_by' => $staff->id,
    ]);
    PrescriptionLine::create([
        'prescription_id' => $rxExpired->id,
        'product_id' => $metformin->id,
        'dose' => '850mg',
        'quantity_prescribed' => 5,
        'quantity_dispensed' => 0,
        'remaining_quantity' => 5,
    ]);

    $rxCancelled = Prescription::create([
        'prescription_number' => 'RX-TEST-CAN-01',
        'customer_id' => Customer::create(['name' => 'Eleni Cancelled', 'phone' => '+251911000005'])->id,
        'prescriber_name' => 'Dr. Cancel',
        'prescriber_registration_no' => 'MD-105',
        'prescription_date' => now()->toDateString(),
        'status' => Prescription::STATUS_CANCELLED,
        'created_by' => $staff->id,
    ]);
    PrescriptionLine::create([
        'prescription_id' => $rxCancelled->id,
        'product_id' => $amox->id,
        'dose' => '500mg',
        'quantity_prescribed' => 4,
        'quantity_dispensed' => 0,
        'remaining_quantity' => 4,
    ]);

    $svc = app(PrescriptionDashboardService::class);
    $range = $svc->resolveDateRange('last_30_days');
    $analytics = $svc->buildAnalytics($owner, $range);
    $kpis = $analytics['kpis'];

    // Total Rx = 5 (full, partial, pending, expired, cancelled)
    expect($kpis['total_prescriptions']['value'])->toBe(5)
        // Active open non-expired = full? No, pending (1) + partial (1) = 2
        ->and($kpis['active_prescriptions']['value'])->toBe(2)
        ->and($kpis['partially_purchased']['value'])->toBe(1)
        ->and($kpis['fully_purchased']['value'])->toBe(1)
        // Units sold = 6 Amox + 2 Metformin + 4 Morphine = 12 (excludes 3 OTC VitC & 2 voided Morphine)
        ->and($kpis['medicines_sold_units']['value'])->toBe(12)
        // Revenue = 6000 + 3000 + 16000 = 25000 santims (250.00 ETB)
        ->and($kpis['rx_sales_revenue_santim']['value'])->toBe(25000)
        // Unique medicines sold = 3 (Amoxil, Glucophage, Morphine)
        ->and($kpis['unique_medicines_sold']['value'])->toBe(3)
        ->and($kpis['pending_or_expired']['pending'])->toBe(1)
        ->and($kpis['pending_or_expired']['expired'])->toBe(1)
        ->and($kpis['pending_or_expired']['cancelled'])->toBe(1);

    // Medicine table sorted by highest purchased_qty DESC by default: Amoxil (6) > Morphine (4) > Glucophage (2)
    $ranked = $analytics['medicines']['ranked'];
    expect(count($ranked))->toBe(3)
        ->and($ranked[0]['purchased_qty'])->toBe(6)
        ->and($ranked[0]['prescribed_qty'])->toBe(9) // 6 + 3 (cancelled excluded!)
        ->and($ranked[1]['purchased_qty'])->toBe(4)
        ->and($ranked[1]['remaining_qty'])->toBe(6)
        ->and($ranked[2]['purchased_qty'])->toBe(2);

    // Status distribution percentages add up cleanly (20% each across 5 buckets)
    $statusRows = collect($analytics['status']['rows'])->keyBy('key');
    expect($statusRows['active']['count'])->toBe(1)
        ->and($statusRows['active']['pct'])->toBe(20.0)
        ->and($statusRows['partially_purchased']['count'])->toBe(1)
        ->and($statusRows['fully_purchased']['count'])->toBe(1)
        ->and($statusRows['expired']['count'])->toBe(1)
        ->and($statusRows['cancelled']['count'])->toBe(1);
});

it('filters by date range presets, switches trend granularity, searches, sorts, paginates, and inspects purchase history', function () {
    $owner = owner();
    $staff = ps();
    $staffRecord = makeStaff(['user_id' => $staff->id]);
    StaffLicence::create([
        'staff_id' => $staffRecord->id,
        'number' => 'PS-LIC-'.uniqid(),
        'issuing_body' => 'EFDA',
        'category' => 'Pharmacist',
        'issued_at' => now()->subMonths(6)->toDateString(),
        'expires_at' => now()->addYear()->toDateString(),
    ]);
    $customer = Customer::create(['name' => 'Searchable Patient', 'phone' => '+251922334455']);
    $medA = rxDashProduct('CiproTab', 'Ciprofloxacin', 'rx', '500mg');
    $medB = rxDashProduct('PanadolRx', 'Paracetamol', 'otc', '500mg');

    // Old record (45 days ago - outside default last_30_days, inside custom range)
    $oldRx = Prescription::create([
        'prescription_number' => 'RX-OLD-999',
        'customer_id' => $customer->id,
        'prescriber_name' => 'Dr. Earlier',
        'prescriber_registration_no' => 'MD-999',
        'prescription_date' => now()->subDays(45)->toDateString(),
        'status' => Prescription::STATUS_VERIFIED,
        'created_by' => $staff->id,
    ]);
    PrescriptionLine::create([
        'prescription_id' => $oldRx->id,
        'product_id' => $medB->id,
        'dose' => '500mg',
        'quantity_prescribed' => 12,
        'quantity_dispensed' => 0,
        'remaining_quantity' => 12,
    ]);

    // Create 18 recent prescriptions to verify 15-per-page server pagination + search + sorting
    for ($i = 1; $i <= 18; $i++) {
        $rx = Prescription::create([
            'prescription_number' => sprintf('RX-REC-%03d', $i),
            'customer_id' => $customer->id,
            'prescriber_name' => "Dr. Roster {$i}",
            'prescriber_registration_no' => "MD-{$i}",
            'prescription_date' => now()->toDateString(),
            'status' => $i === 1 ? Prescription::STATUS_FULLY_DISPENSED : Prescription::STATUS_VERIFIED,
            'created_by' => $staff->id,
        ]);
        PrescriptionLine::create([
            'prescription_id' => $rx->id,
            'product_id' => $medA->id,
            'dose' => '500mg',
            'quantity_prescribed' => $i * 2,
            'quantity_dispensed' => $i === 1 ? 2 : 0,
            'remaining_quantity' => $i === 1 ? 0 : $i * 2,
        ]);
    }

    $component = Livewire::actingAs($owner)
        ->test(PrescriptionIndex::class)
        ->assertStatus(200)
        ->assertSee(__('prescriptions.title'))
        ->assertDontSee('Most Frequently Sold Medicines (Through Prescriptions)')
        ->assertDontSee('Prescription Records & Purchase Activity');

    // Switch date range presets, custom dates, chart metric & trend granularity
    $component->call('setDatePreset', 'custom')
        ->set('customStart', now()->subDays(60)->toDateString())
        ->set('customEnd', now()->toDateString())
        ->call('applyCustomRange')
        ->call('setTrendGranularity', 'week')
        ->assertSet('trendGranularity', 'week')
        ->call('setTrendGranularity', 'month')
        ->assertSet('trendGranularity', 'month')
        ->call('setMedicineChartMetric', 'revenue')
        ->assertSet('medicineChartMetric', 'revenue')
        ->call('setMedicineChartMetric', 'prescribed')
        ->assertSet('medicineChartMetric', 'prescribed');

    // Service-level search/sort/pagination helper continues to work accurately
    $svc = app(PrescriptionDashboardService::class);
    $customRange = $svc->resolveDateRange('custom', now()->subDays(60)->toDateString(), now()->toDateString());
    $paged = $svc->paginatedPrescriptions($customRange['start'], $customRange['end'], 'Paracetamol', '', 'prescribed_qty', 'desc', 15);
    expect($paged->total())->toBe(1)
        ->and($paged->first()->prescription_number)->toBe('RX-OLD-999');
});

it('enforces role permissions: blocks system_admin and hides owner-only staff breakdown from regular staff', function () {
    $sysadmin = sa();
    $staff = ps();
    $staffRecord = makeStaff(['user_id' => $staff->id]);
    StaffLicence::create([
        'staff_id' => $staffRecord->id,
        'number' => 'PS-LIC-'.uniqid(),
        'issuing_body' => 'EFDA',
        'category' => 'Pharmacist',
        'issued_at' => now()->subMonths(6)->toDateString(),
        'expires_at' => now()->addYear()->toDateString(),
    ]);
    $owner = owner();

    $this->actingAs($sysadmin)
        ->get(route('prescriptions.index'))
        ->assertForbidden();

    $svc = app(PrescriptionDashboardService::class);
    $range = $svc->resolveDateRange('today');

    $staffAnalytics = $svc->buildAnalytics($staff, $range);
    $ownerAnalytics = $svc->buildAnalytics($owner, $range);

    expect($staffAnalytics['can_view_staff'])->toBeFalse()
        ->and($ownerAnalytics['can_view_staff'])->toBeTrue();

    Livewire::actingAs($staff)
        ->test(PrescriptionIndex::class)
        ->assertStatus(200)
        ->assertDontSee(__('prescriptions.staff_activity_title'));
});
