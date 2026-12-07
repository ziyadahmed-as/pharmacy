<?php

use App\Livewire\Reports\Index;
use App\Livewire\Reports\Run;
use App\Models\Batch;
use App\Models\BatchStock;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DispensingEvent;
use App\Models\Prescription;
use App\Models\PrescriptionLine;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\SalePayment;
use App\Models\Shift;
use App\Models\Till;
use App\Reports\ReportRegistry;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(fn () => seedRoles());

test('reports registry registers all 36 categorized reports across all 6 business categories', function () {
    $owner = owner();
    $byCategory = app(ReportRegistry::class)->byCategoryFor($owner);

    expect(array_keys($byCategory))->toBe([
        'sales',
        'inventory',
        'finance',
        'compliance',
        'audit',
        'staff',
    ]);

    expect(count($byCategory['sales']['reports']))->toBe(9)
        ->and(count($byCategory['inventory']['reports']))->toBe(10)
        ->and(count($byCategory['finance']['reports']))->toBe(4)
        ->and(count($byCategory['compliance']['reports']))->toBe(5)
        ->and(count($byCategory['audit']['reports']))->toBe(7)
        ->and(count($byCategory['staff']['reports']))->toBe(1);
});

test('sidebar renders collapsible Reports & Analytics structure with Overview Dashboard and category counts', function () {
    $owner = owner();
    actAs($owner);

    // Overview Dashboard: icon-only toggle support + all categories collapsed by default
    $this->get(route('reports.index'))
        ->assertOk()
        ->assertSee('md:w-14', false)
        ->assertSee('md:w-56', false)
        ->assertSee('activeCat: \'\'', false)
        ->assertSee('Overview Dashboard')
        ->assertSee(__('reports.category_sales'))
        ->assertSee(__('reports.category_inventory'))
        ->assertSee(__('reports.category_finance'))
        ->assertSee(__('reports.category_compliance'))
        ->assertSee(__('reports.category_audit'))
        ->assertSee(__('reports.category_staff'))
        ->assertSee('36 Reports');

    // Selecting a category expands only that category in the sidebar; Audit remains a direct link without child submenu
    $this->get(route('reports.index', ['category' => 'sales']))
        ->assertOk()
        ->assertSee('activeCat: \'sales\'', false)
        ->assertDontSee('Toggle '.__('reports.category_audit'), false);
});

test('reports overview dashboard computes real KPIs and enforces cost/finance visibility by role', function () {
    $owner = owner();
    $staff = ps();

    $cat = Category::create(['name' => 'Antibiotics']);
    $product = Product::create([
        'brand' => 'Augmentin 625mg',
        'generic_name' => 'Amoxicillin/Clavulanate',
        'unit' => 'tablet',
        'classification' => 'rx',
        'category_id' => $cat->id,
        'is_active' => true,
        'prescription_required' => true,
    ]);
    ProductPrice::create([
        'product_id' => $product->id,
        'price' => 2500,
        'effective_from' => now()->subDay(),
        'reason' => 'Initial price',
        'set_by' => $owner->id,
    ]);
    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => 'AUG-01',
        'expiry_date' => now()->addMonths(8)->toDateString(),
        'unit_cost' => 1500,
        'supplier_name' => 'Supplier A',
    ]);
    BatchStock::create(['batch_id' => $batch->id, 'quantity' => 10, 'status' => 'sellable']);

    $till = Till::create(['name' => 'Main Till', 'is_active' => true]);
    $shift = Shift::create([
        'till_id' => $till->id,
        'user_id' => $owner->id,
        'opened_at' => now()->subHours(2),
        'opening_float' => 10000,
        'status' => 'open',
    ]);
    $sale = Sale::create([
        'receipt_no' => 'REC-'.Str::random(6),
        'shift_id' => $shift->id,
        'user_id' => $owner->id,
        'status' => 'completed',
        'total' => 5000,
        'idempotency_key' => Str::uuid()->toString(),
        'completed_at' => now(),
    ]);
    SaleLine::create([
        'sale_id' => $sale->id,
        'product_id' => $product->id,
        'batch_id' => $batch->id,
        'quantity' => 2,
        'unit_price' => 2500,
        'subtotal' => 5000,
    ]);
    \App\Models\Payment::create(['sale_id' => $sale->id, 'method' => 'cash', 'amount' => 5000]);

    // Owner sees cost/profit KPIs and can switch all analytics tabs
    actAs($owner);
    Livewire::test(Index::class)
        ->assertSee('50.00 ETB')
        ->assertSee('Inventory Purchase Value')
        ->assertSee('Finance & Cash')
        ->assertSee('Staff & Performance')
        ->call('setAnalyticsTab', 'inventory')
        ->assertSee('Stock Health Distribution')
        ->call('setAnalyticsTab', 'finance')
        ->assertSee('Cash vs Non-Cash Collection')
        ->call('setAnalyticsTab', 'compliance')
        ->assertSee('Prescription Dispensing Status')
        ->call('setAnalyticsTab', 'staff')
        ->assertSee('Net Sales by Staff Member');

    // Pharmacy Staff cannot see purchase value / profit or restricted finance/staff tabs
    actAs($staff);
    Livewire::test(Index::class)
        ->assertDontSee('Inventory Purchase Value')
        ->assertDontSee('Finance & Cash')
        ->assertDontSee('Net Sales by Staff Member')
        ->call('setAnalyticsTab', 'staff')
        ->assertDontSee('Net Sales by Staff Member')
        ->call('selectCategory', 'sales')
        ->assertSee('Back to Overview Dashboard');
});

test('report runner displays only report-specific filters and renders charts on numeric reports', function () {
    $owner = owner();
    actAs($owner);

    // staff_performance supports date_range only — Till and Expiry Window selectors should NOT appear
    Livewire::test(Run::class, ['type' => 'staff_performance'])
        ->assertOk()
        ->assertSee(__('reports.from_date'))
        ->assertDontSee('All Tills')
        ->assertDontSee('Expiry Window');

    // inventory_near_expiry supports threshold_days + category_id + search — Expiry Window SHOULD appear
    Livewire::test(Run::class, ['type' => 'inventory_near_expiry'])
        ->assertOk()
        ->assertSee('Expiry Window')
        ->assertDontSee('All Tills')
        ->call('applyFilters')
        ->call('resetFilters');

    // cash_shift_summary supports date_range + till_id + user_id — Till selector SHOULD appear
    Livewire::test(Run::class, ['type' => 'cash_shift_summary'])
        ->assertOk()
        ->assertSee('All Tills');
});

test('dispensing_by_staff report runs from dispensing_events without dispensed_by column on prescriptions', function () {
    $pm = pm(['name' => 'Pharmacist Selam']);
    $customer = Customer::create(['name' => 'Test Patient', 'phone' => '+251911000111']);
    $product = Product::create([
        'brand' => 'Morphine 10mg',
        'generic_name' => 'Morphine',
        'unit' => 'tablet',
        'classification' => 'controlled',
        'is_active' => true,
        'prescription_required' => true,
    ]);
    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => 'MOR-01',
        'expiry_date' => now()->addYear()->toDateString(),
        'unit_cost' => 1000,
        'supplier_name' => 'Sup B',
    ]);
    $rx = Prescription::create([
        'prescription_number' => 'RX-DISP-1',
        'customer_id' => $customer->id,
        'prescriber_name' => 'Dr. Kebede',
        'prescriber_registration_no' => 'REG-77',
        'prescription_date' => now()->toDateString(),
        'status' => Prescription::STATUS_FULLY_DISPENSED,
        'created_by' => $pm->id,
    ]);
    $line = PrescriptionLine::create([
        'prescription_id' => $rx->id,
        'product_id' => $product->id,
        'dose' => '1 tab TID',
        'quantity_prescribed' => 5,
        'quantity_dispensed' => 5,
    ]);
    DispensingEvent::create([
        'prescription_line_id' => $line->id,
        'batch_id' => $batch->id,
        'quantity' => 5,
        'user_id' => $pm->id,
        'dispensed_at' => now(),
    ]);

    actAs($pm);
    Livewire::test(Run::class, ['type' => 'dispensing_by_staff'])
        ->assertOk()
        ->assertSee('Pharmacist Selam')
        ->assertSee('1');

    // Staff overview dashboard compliance analytics must also run without prescriptions.dispensed_by
    $staff = ps();
    actAs($staff);
    Livewire::test(Index::class)
        ->call('setAnalyticsTab', 'compliance')
        ->assertOk()
        ->assertSee('Prescription Dispensing Status');
});
