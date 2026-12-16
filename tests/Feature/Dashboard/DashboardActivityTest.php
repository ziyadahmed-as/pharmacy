<?php

use App\Actions\Catalogue\SetSellingPrice;
use App\Actions\Prescriptions\RegisterPrescription;
use App\Actions\Shifts\OpenShift;
use App\Livewire\Dashboard;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Till;
use App\Services\SettingsRepository;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    seedRoles();
    app(SettingsRepository::class)->put('profile.name', 'Test Pharmacy');
    app(SettingsRepository::class)->put('prescriptions.validity_days', 30);
});

it('renders dashboard for pharmacy staff without an open shift showing shift prompt', function () {
    $staff = ps();

    Livewire::actingAs($staff)
        ->test(Dashboard::class)
        ->assertStatus(200)
        ->assertSee('No Active Cash Shift')
        ->assertSee('Open Shift')
        ->assertDontSee('Today\'s Sales Revenue'); // Staff cannot see store-wide financials
});

it('renders dashboard for pharmacy staff with an active open shift showing till and POS shortcut', function () {
    $staff = ps();
    $till = Till::create(['name' => 'Front Till 1', 'is_active' => true]);
    app(OpenShift::class)->execute($staff, $till, 5000);

    Livewire::actingAs($staff)
        ->test(Dashboard::class)
        ->assertStatus(200)
        ->assertSee('Active Cash Shift: Front Till 1')
        ->assertSee('50.00 ETB')
        ->assertSee('Open Point of Sale')
        ->assertSee('Close Shift');
});

it('reflects prescription queue activity for licensed pharmacy staff', function () {
    $staff = ps();
    $product = Product::create([
        'sku' => 'RX-DASH-1',
        'brand' => 'Amoxil 500mg',
        'generic_name' => 'Amoxicillin',
        'strength' => '500mg',
        'dosage_form' => 'capsule',
        'classification' => 'rx',
        'storage_condition' => 'room_temperature',
        'is_active' => true,
    ]);
    app(SetSellingPrice::class)->execute($product, 1200, now()->subDay(), 'Initial price', unit: null, user: pm());

    // Register a prescription to create a pending verification item
    app(RegisterPrescription::class)->execute(
        user: $staff,
        prescriberName: 'Dr. Zewdu',
        prescriberRegNo: 'DOC-1122',
        prescriptionDate: now()->subDay()->toDateString(),
        patientData: ['name' => 'Tigist Assefa', 'phone' => '+251911445566'],
        lines: [['product_id' => $product->id, 'dose' => '1 cap tid', 'quantity' => 15]],
    );

    Livewire::actingAs($staff)
        ->test(Dashboard::class)
        ->assertStatus(200)
        ->assertSee('Pending Verification')
        ->assertSee('1 pending');
});

it('renders management sales totals and open shifts for Pharmacy Manager and Owner', function () {
    $manager = pm();
    $staff = ps();
    $till = Till::create(['name' => 'Main Till', 'is_active' => true]);
    $shift = app(OpenShift::class)->execute($staff, $till, 10000);

    // Create a completed sale on this shift
    Sale::create([
        'receipt_no' => 'REC-DASH-1001',
        'shift_id' => $shift->id,
        'user_id' => $staff->id,
        'status' => 'completed',
        'total' => 25000, // 250.00 ETB
        'idempotency_key' => (string) Str::uuid(),
        'completed_at' => now(),
    ]);

    Livewire::actingAs($manager)
        ->test(Dashboard::class)
        ->assertStatus(200)
        ->assertSee('Today\'s Sales Revenue')
        ->assertSee('250.00')
        ->assertSee('REC-DASH-1001')
        ->assertSee('Active Shifts');
});

it('strictly denies System Admin from viewing business data on the dashboard', function () {
    $admin = sa();
    $till = Till::create(['name' => 'Admin Till', 'is_active' => true]);
    $shift = app(OpenShift::class)->execute(ps(), $till, 10000);

    Sale::create([
        'receipt_no' => 'REC-SECRET-1',
        'shift_id' => $shift->id,
        'user_id' => ps()->id,
        'status' => 'completed',
        'total' => 50000,
        'idempotency_key' => (string) Str::uuid(),
        'completed_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->assertStatus(200)
        ->assertSee('Total Accounts')
        ->assertSee('Audit Events Today')
        ->assertDontSee('REC-SECRET-1')
        ->assertDontSee('Today\'s Sales Revenue')
        ->assertDontSee('Active Catalogue items')
        ->assertDontSee('Active Cash Shift');
});

it('displays live till status and sidebar shift badges for POS, Open Shift, Close Shift, and Tills', function () {
    $owner = owner(['name' => 'Pharmacy Owner']);
    $staff = ps(['name' => 'Counter Staff']);

    $till1 = Till::create(['name' => 'Till 1 - Main Dispensing', 'is_active' => true]);
    $till2 = Till::create(['name' => 'Till 2 - OTC Counter', 'is_active' => true]);

    app(OpenShift::class)->execute($owner, $till1, 10000);

    // Staff without open shift sees occupied Till 1 and available Till 2 on Dashboard & sidebar shift indicator
    actAs($staff);
    $this->get('/dashboard')
        ->assertOk()
        ->assertSee('Till 1 - Main Dispensing')
        ->assertSee('Operated by Pharmacy Owner')
        ->assertSee('Till 2 - OTC Counter')
        ->assertSee('Ready for shift')
        ->assertSee('No Open Shift')
        ->assertDontSee(__('nav.close_shift'))
        ->assertDontSee(__('nav.job.money'))
        ->assertDontSee("Today's Sales Revenue")
        ->assertDontSee('Revenue Summary');

    // Owner with open shift sees POS, Close Shift, and Till 2 available
    actAs($owner);
    $this->get('/dashboard')
        ->assertOk()
        ->assertSee('Active Cash Shift: Till 1 - Main Dispensing')
        ->assertSee(__('nav.close_shift'))
        ->assertSee('1/2')
        ->assertSee(__('shifts.manage_tills'));
});

it('shows Stock Out Alerts for products below 10 sellable units instead of Pending Verification for Owner and Manager', function () {
    $owner = owner();
    $manager = pm();

    // 1. Healthy product (>= 10 sellable units) -> must NOT count
    $healthy = Product::create([
        'sku' => 'STK-HEALTHY',
        'brand' => 'HealthyMeds',
        'generic_name' => 'Paracetamol',
        'strength' => '500mg',
        'dosage_form' => 'tablet',
        'classification' => 'otc',
        'is_active' => true,
    ]);
    \App\Models\Batch::create([
        'product_id' => $healthy->id,
        'batch_no' => 'B-HLTH-1',
        'expiry_date' => now()->addMonths(6)->toDateString(),
        'unit_cost' => 100,
        'quantity_on_hand' => 25,
        'status' => \App\Models\Batch::STATUS_SELLABLE,
    ]);

    // 2. Low stock product (< 10 sellable units) -> counts
    $low = Product::create([
        'sku' => 'STK-LOW',
        'brand' => 'LowAmox',
        'generic_name' => 'Amoxicillin',
        'strength' => '500mg',
        'dosage_form' => 'capsule',
        'classification' => 'rx',
        'is_active' => true,
    ]);
    \App\Models\Batch::create([
        'product_id' => $low->id,
        'batch_no' => 'B-LOW-1',
        'expiry_date' => now()->addMonths(6)->toDateString(),
        'unit_cost' => 100,
        'quantity_on_hand' => 4,
        'status' => \App\Models\Batch::STATUS_SELLABLE,
    ]);

    // 3. Out of stock product (only expired batch -> 0 sellable units) -> counts as out of stock
    $out = Product::create([
        'sku' => 'STK-OUT',
        'brand' => 'ZeroMed',
        'generic_name' => 'Ciprofloxacin',
        'strength' => '500mg',
        'dosage_form' => 'tablet',
        'classification' => 'rx',
        'is_active' => true,
    ]);
    \App\Models\Batch::create([
        'product_id' => $out->id,
        'batch_no' => 'B-OUT-EXP',
        'expiry_date' => now()->subDay()->toDateString(),
        'unit_cost' => 100,
        'quantity_on_hand' => 50,
        'status' => \App\Models\Batch::STATUS_SELLABLE,
    ]);

    // 4. Inactive product (0 units) -> ignored
    Product::create([
        'sku' => 'STK-INACT',
        'brand' => 'ArchivedDrug',
        'generic_name' => 'Ibuprofen',
        'strength' => '400mg',
        'dosage_form' => 'tablet',
        'classification' => 'otc',
        'is_active' => false,
    ]);

    foreach ([$owner, $manager] as $leader) {
        Livewire::actingAs($leader)
            ->test(Dashboard::class)
            ->assertStatus(200)
            ->assertSee('Stock Out Alerts')
            ->assertDontSee('Pending Verification')
            ->assertSee('1 out of stock')
            ->assertSee('ZeroMed (0), LowAmox (4)')
            ->assertViewHas('stats', fn ($s) => $s['stock_out_alerts_count'] === 2
                && $s['stock_out_zero_count'] === 1
                && $s['stock_out_summary'] === 'ZeroMed (0), LowAmox (4)');
    }
});
