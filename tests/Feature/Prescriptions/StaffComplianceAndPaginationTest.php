<?php

use App\Actions\Catalogue\SetSellingPrice;
use App\Actions\Prescriptions\RegisterAndLoadCart;
use App\Actions\Prescriptions\RegisterPrescription;
use App\Actions\Sales\CompleteSale;
use App\Actions\Shifts\OpenShift;
use App\Livewire\Dashboard;
use App\Livewire\Owner\Dashboard as OwnerDashboard;
use App\Livewire\Prescriptions\Index as PrescriptionsIndex;
use App\Livewire\Prescriptions\Search as PrescriptionsSearch;
use App\Livewire\Prescriptions\Show as PrescriptionsShow;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\Reports\Run as ReportsRun;
use App\Livewire\Sales\Index as SalesIndex;
use App\Models\Batch;
use App\Models\BatchStock;
use App\Models\Customer;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\Till;
use App\Models\User;
use App\Reports\ReportRegistry;
use App\Services\SettingsRepository;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    seedRoles();
    app(SettingsRepository::class)->put('profile.name', 'Test Pharmacy');
    app(SettingsRepository::class)->put('prescriptions.validity_days', 30);
});

function scpProduct(string $brand = 'Amoxicillin 500mg', int $price = 1500): Product
{
    $product = Product::create([
        'sku' => 'SCP-'.Str::random(6),
        'brand' => $brand,
        'generic_name' => 'Amoxicillin',
        'strength' => '500mg',
        'dosage_form' => 'capsule',
        'classification' => 'rx',
        'storage_condition' => 'room_temperature',
        'unit' => 'capsule',
        'is_active' => true,
        'loose_allowed' => true,
    ]);

    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => 'BAT-'.Str::random(5),
        'expiry_date' => now()->addYear()->toDateString(),
        'unit_cost' => 600,
        'supplier_name' => 'National Pharma',
    ]);

    BatchStock::create([
        'batch_id' => $batch->id,
        'quantity' => 500,
        'status' => 'sellable',
    ]);

    app(SetSellingPrice::class)->execute(
        product: $product,
        price: $price,
        effectiveFrom: now()->subDays(5),
        reason: 'Test price',
        unit: null,
        user: pm(),
    );

    return $product;
}

function scpMakeRx(User $creator, Product $product, string $patientName, string $prescriberName = 'Dr. Tesfaye', int $qty = 10): Prescription
{
    return app(RegisterPrescription::class)->execute(
        user: $creator,
        prescriberName: $prescriberName,
        prescriberRegNo: 'MD-'.Str::random(4),
        prescriptionDate: now()->toDateString(),
        patientData: [
            'name' => $patientName,
            'phone' => '+251911'.random_int(100000, 999999),
        ],
        lines: [[
            'product_id' => $product->id,
            'dose' => '500mg TID',
            'quantity' => $qty,
        ]],
    );
}

// ─── 1 & 2. Compliance & Regulatory Hidden + Blocked for Pharmacy Staff ──────

it('hides Compliance & Regulatory from Pharmacy Staff sidebar, reports index, and blocks direct URLs and exports', function () {
    $staff = ps();
    actAs($staff);

    // ReportRegistry omits compliance category completely for staff
    $cats = app(ReportRegistry::class)->byCategoryFor($staff);
    expect(array_keys($cats))->not->toContain('compliance');

    // Main sidebar and Reports Index omit Compliance & Regulatory & its report links
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Compliance &amp; Regulatory', false)
        ->assertDontSee('Prescription &amp; Dispensing Compliance', false)
        ->assertDontSee('Dispensing by Staff', false);

    Livewire::actingAs($staff)
        ->test(ReportsIndex::class)
        ->assertOk()
        ->assertDontSee('Compliance &amp; Regulatory', false)
        ->assertDontSee('Prescription Dispensing Status')
        ->call('selectCategory', 'compliance')
        ->assertSet('selectedCategory', 'all')
        ->call('setAnalyticsTab', 'compliance')
        ->assertSet('analyticsTab', 'sales');

    // Direct URLs and export/print endpoints return 403
    $this->get(route('reports.run', ['type' => 'prescription_dispensing']))->assertStatus(403);
    $this->get(route('reports.run', ['type' => 'compliance_prescriptions']))->assertStatus(403);
    $this->get(route('reports.run', ['type' => 'dispensing_by_staff']))->assertStatus(403);
    $this->get(route('reports.export', ['type' => 'prescription_dispensing', 'format' => 'csv']))->assertStatus(403);
    $this->get(route('reports.export', ['type' => 'prescription_dispensing', 'format' => 'pdf']))->assertStatus(403);
    $this->get(route('reports.print', ['type' => 'prescription_dispensing']))->assertStatus(403);
});

// ─── 3, 4, 5. Pharmacy Staff Creator-Scoped Prescription Visibility & POS ─────

it('associates POS-created prescriptions with logged-in Pharmacy Staff and isolates visibility from other staff', function () {
    $staffA = ps();
    $staffB = ps();
    $product = scpProduct('Cefuroxime 500mg', 2000);

    $till = Till::create(['name' => 'Staff A Till', 'is_active' => true]);
    app(OpenShift::class)->execute($staffA, $till->id, 0);

    // Staff A creates a prescription via POS RegisterAndLoadCart
    $res = app(RegisterAndLoadCart::class)->execute(
        user: $staffA,
        patientData: ['name' => 'Patient Alpha', 'phone' => '+251911000111'],
        prescriberName: 'Dr. Alpha',
        prescriberRegNo: 'MD-ALPHA',
        prescriptionDate: now()->toDateString(),
        hospitalName: 'Black Lion',
        lines: [[
            'product_id' => $product->id,
            'dose' => '500mg BID',
            'quantity' => 6,
        ]],
    );
    $rxA = $res['prescription'];
    expect($rxA->created_by)->toBe($staffA->id);

    // Staff A completes POS sale linked to $rxA
    $sale = app(CompleteSale::class)->execute(
        user: $staffA,
        items: [[
            'product_id' => $product->id,
            'quantity' => 4,
            'prescription_line_id' => $rxA->lines->first()->id,
        ]],
        payments: [['method' => 'cash', 'amount' => 8000]],
        idempotencyKey: (string) Str::uuid(),
        customerId: $rxA->customer_id,
        prescriptionId: $rxA->id,
    );
    expect($sale->prescription_id)->toBe($rxA->id);

    // Staff B creates their own prescription
    $rxB = scpMakeRx($staffB, $product, 'Patient Beta', 'Dr. Beta', 8);

    // Staff A sees rxA in Prescriptions Index, Search, and Main Dashboard, NOT rxB
    Livewire::actingAs($staffA)
        ->test(PrescriptionsIndex::class)
        ->assertOk()
        ->assertSee($rxA->prescription_number)
        ->assertDontSee($rxB->prescription_number);

    Livewire::actingAs($staffA)
        ->test(PrescriptionsSearch::class)
        ->assertOk()
        ->assertSee($rxA->prescription_number)
        ->assertDontSee($rxB->prescription_number);

    Livewire::actingAs($staffA)
        ->test(Dashboard::class)
        ->assertOk()
        ->assertSee($rxA->prescription_number)
        ->assertDontSee($rxB->prescription_number);

    // Staff A can open rxA, but gets 403 on rxB (Show, Dispense, Scan) and cannot load rxB in POS or GlobalSearch
    $this->actingAs($staffA)->get(route('prescriptions.show', $rxA))->assertOk();
    $this->actingAs($staffA)->get(route('prescriptions.show', $rxB))->assertStatus(403);
    $this->actingAs($staffA)->get(route('prescriptions.dispense', $rxB))->assertStatus(403);
    $this->actingAs($staffA)->get(route('prescriptions.scan', $rxB))->assertStatus(403);

    Livewire::actingAs($staffA)
        ->test(PrescriptionsShow::class, ['prescription' => $rxB])
        ->assertForbidden();

    Livewire::actingAs($staffA)
        ->test(\App\Livewire\GlobalSearch::class)
        ->set('query', $rxB->prescription_number)
        ->assertDontSee($rxB->prescription_number);

    Livewire::actingAs($staffA)
        ->test(\App\Livewire\Pos\Sale::class)
        ->set('selectedPrescriptionId', $rxB->id)
        ->assertSet('selectedPrescriptionId', null);
});

// ─── 6. Owner & Pharmacy Manager Full Visibility + Compliance Access ─────────

it('allows Owner and Pharmacy Manager to view all staff prescriptions and Prescription & Dispensing Compliance report', function () {
    $staffA = ps();
    $staffB = ps();
    $manager = pm();
    $owner = owner();
    $product = scpProduct('Metformin 850mg', 1000);

    $rxA = scpMakeRx($staffA, $product, 'Patient One', 'Dr. One', 10);
    $rxB = scpMakeRx($staffB, $product, 'Patient Two', 'Dr. Two', 12);

    foreach ([$manager, $owner] as $leader) {
        $cats = app(ReportRegistry::class)->byCategoryFor($leader);
        expect(array_keys($cats))->toContain('compliance');

        Livewire::actingAs($leader)
            ->test(PrescriptionsIndex::class)
            ->assertOk()
            ->assertSee($rxA->prescription_number)
            ->assertSee($rxB->prescription_number);

        Livewire::actingAs($leader)
            ->test(PrescriptionsSearch::class)
            ->assertOk()
            ->assertSee($rxA->prescription_number)
            ->assertSee($rxB->prescription_number);

        Livewire::actingAs($leader)
            ->test(ReportsRun::class, ['type' => 'prescription_dispensing'])
            ->assertOk()
            ->assertSee($rxA->prescription_number)
            ->assertSee($rxB->prescription_number);

        $this->actingAs($leader)
            ->get(route('reports.export', ['type' => 'prescription_dispensing', 'format' => 'csv']))
            ->assertOk();
        $this->actingAs($leader)
            ->get(route('reports.export', ['type' => 'prescription_dispensing', 'format' => 'pdf']))
            ->assertOk();
    }

    Livewire::actingAs($owner)
        ->test(OwnerDashboard::class)
        ->assertOk()
        ->assertSee($rxA->prescription_number)
        ->assertSee($rxB->prescription_number);
});

// ─── 7 & 8. Global Pagination (10 default, 10/25/50/100) + Filters + Accuracy ─

it('paginates prescriptions globally at 10 per page default with 10/25/50/100 options and preserves filters across pages', function () {
    $staff = ps();
    $owner = owner();
    $product = scpProduct('Losartan 50mg', 1200);

    // Create 15 prescriptions (> 10) for $staff; latest should appear first on page 1
    $created = [];
    for ($i = 1; $i <= 15; $i++) {
        $created[] = scpMakeRx($staff, $product, "Paginated Patient {$i}", "Dr. Page {$i}", 5 + $i);
    }
    $oldest = $created[0];
    $newest = $created[14];

    // Add a completed sale + a voided sale on $newest to verify completed-only purchased qty accuracy
    $batch = $product->batches()->firstOrFail();
    $till = Till::create(['name' => 'Pag Till', 'is_active' => true]);
    $shift = app(OpenShift::class)->execute($staff, $till->id, 0);
    $completedSale = Sale::create([
        'receipt_no' => 'REC-PAG-OK',
        'shift_id' => $shift->id,
        'user_id' => $staff->id,
        'customer_id' => $newest->customer_id,
        'prescription_id' => $newest->id,
        'status' => 'completed',
        'total' => 7200,
        'idempotency_key' => (string) Str::uuid(),
        'completed_at' => now(),
    ]);
    SaleLine::create([
        'sale_id' => $completedSale->id,
        'product_id' => $product->id,
        'batch_id' => $batch->id,
        'prescription_line_id' => $newest->lines->first()->id,
        'batch_no' => $batch->batch_no,
        'batch_expiry_date' => $batch->expiry_date,
        'quantity' => 6,
        'unit_price' => 1200,
        'unit_cost' => 600,
        'subtotal' => 7200,
    ]);
    $voidedSale = Sale::create([
        'receipt_no' => 'REC-PAG-VOID',
        'shift_id' => $shift->id,
        'user_id' => $staff->id,
        'customer_id' => $newest->customer_id,
        'prescription_id' => $newest->id,
        'status' => 'voided',
        'total' => 3600,
        'idempotency_key' => (string) Str::uuid(),
        'completed_at' => now(),
    ]);
    SaleLine::create([
        'sale_id' => $voidedSale->id,
        'product_id' => $product->id,
        'batch_id' => $batch->id,
        'prescription_line_id' => $newest->lines->first()->id,
        'batch_no' => $batch->batch_no,
        'batch_expiry_date' => $batch->expiry_date,
        'quantity' => 3,
        'unit_price' => 1200,
        'unit_cost' => 600,
        'subtotal' => 3600,
    ]);

    // Prescriptions Index: page 1 has 10 (shows newest, hides oldest); switching perPage to 25 shows oldest too
    Livewire::actingAs($staff)
        ->test(PrescriptionsIndex::class)
        ->assertSet('perPage', 10)
        ->assertSee($newest->prescription_number)
        ->assertDontSee($oldest->prescription_number)
        ->set('perPage', 25)
        ->assertSee($oldest->prescription_number);

    // Prescriptions Search: page 1 has 10, perPage=25 shows all 15, filter preserved
    Livewire::actingAs($staff)
        ->test(PrescriptionsSearch::class)
        ->assertSet('perPage', 10)
        ->assertSee($newest->prescription_number)
        ->assertDontSee($oldest->prescription_number)
        ->set('perPage', 25)
        ->assertSee($oldest->prescription_number)
        ->set('patient', 'Paginated Patient 15')
        ->assertSee($newest->prescription_number)
        ->assertDontSee($oldest->prescription_number);

    // Main Dashboard: page 1 has 10, perPage=25 shows all 15
    Livewire::actingAs($staff)
        ->test(Dashboard::class)
        ->assertSet('rxPerPage', 10)
        ->assertSee($newest->prescription_number)
        ->assertDontSee($oldest->prescription_number)
        ->set('rxPerPage', 25)
        ->assertSee($oldest->prescription_number);

    // Owner Dashboard: page 1 has 10, perPage=25 shows all 15
    Livewire::actingAs($owner)
        ->test(OwnerDashboard::class)
        ->assertSet('rxPerPage', 10)
        ->assertSee($newest->prescription_number)
        ->assertDontSee($oldest->prescription_number)
        ->set('rxPerPage', 25)
        ->assertSee($oldest->prescription_number);

    // Sales Index defaults to 10
    Livewire::actingAs($staff)
        ->test(SalesIndex::class)
        ->assertSet('perPage', 10);

    // Prescriptions Show defaults to 10 for linked sales and shows purchase history
    Livewire::actingAs($staff)
        ->test(PrescriptionsShow::class, ['prescription' => $newest])
        ->assertSet('salesPerPage', 10)
        ->assertSee('REC-PAG-OK');

    // Empty search handling
    Livewire::actingAs($staff)
        ->test(PrescriptionsIndex::class)
        ->set('search', 'NO-SUCH-RX-99999')
        ->assertSee(__('prescriptions.no_prescriptions_found'));

    // Reports Run (Prescription & Dispensing Compliance) defaults to 10, perPage=25 shows oldest, accurate completed purchased qty = 6 (excludes voided 3)
    $report = app(ReportRegistry::class)->get('prescription_dispensing');
    $res = $report->query([
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'per_page' => 10,
        'page' => 1,
    ], $owner);

    expect($res['row_count'])->toBe(15)
        ->and($res['rows'])->toHaveCount(10)
        ->and($res['summary']['total_purchased_units'])->toBe(6)
        ->and($res['rows'][0][0])->toBe($newest->prescription_number)
        ->and($res['rows'][0][6])->toBe('6')   // Purchased Qty excludes voided sale
        ->and($res['rows'][0][7])->toBe('14'); // Remaining Qty = 20 - 6

    Livewire::actingAs($owner)
        ->test(ReportsRun::class, ['type' => 'prescription_dispensing'])
        ->assertSet('pageSize', 10)
        ->assertSee($newest->prescription_number)
        ->assertDontSee($oldest->prescription_number)
        ->set('pageSize', 25)
        ->assertSee($oldest->prescription_number);
});
