<?php

use App\Livewire\Reports\Index;
use App\Livewire\Reports\Run;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\DispensingEvent;
use App\Models\Prescription;
use App\Models\PrescriptionLine;
use App\Models\Product;
use App\Models\QuarantineRecord;
use App\Reports\ReportRegistry;
use Illuminate\Support\Facades\Schema;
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

test('sidebar renders collapsible Reports & Analytics structure with All Reports link and category counts', function () {
    $owner = owner();
    actAs($owner);

    // All Reports index: icon-only toggle support + all categories collapsed by default
    $this->get(route('reports.index'))
        ->assertOk()
        ->assertSee('md:w-14', false)
        ->assertSee('md:w-64', false)
        ->assertSee('activeCat: \'\'', false)
        ->assertSee(__('reports.cat_all'))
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

test('reports index renders interactive analytics charts without KPI summary cards and enforces role visibility', function () {
    $owner = owner();
    $staff = ps();

    actAs($owner);
    Livewire::test(Index::class)
        ->assertOk()
        ->assertSee(__('reports.title'))
        ->assertDontSee('Total Sales Revenue')
        ->assertDontSee('Inventory Purchase Value')
        ->assertDontSee('Total Stock on Hand')
        ->assertSee('Sales Revenue Trend')
        ->assertSee('Finance & Cash')
        ->assertSee('Staff & Performance')
        ->call('setAnalyticsTab', 'inventory')
        ->assertSee('Stock Health Distribution')
        ->call('setAnalyticsTab', 'finance')
        ->assertSee('Cash vs Non-Cash Collection')
        ->call('setAnalyticsTab', 'compliance')
        ->assertSee('Prescription Dispensing Status')
        ->assertSee('Recalls, Quarantine & Disposals')
        ->call('setAnalyticsTab', 'staff')
        ->assertSee('Net Sales by Staff Member')
        ->call('selectCategory', 'sales')
        ->assertSee('Back to '.__('reports.cat_all'));

    actAs($staff);
    Livewire::test(Index::class)
        ->assertOk()
        ->assertDontSee('Total Sales Revenue')
        ->assertDontSee('Inventory Purchase Value')
        ->assertDontSee('Finance & Cash')
        ->assertDontSee('Net Sales by Staff Member')
        ->call('setAnalyticsTab', 'staff')
        ->assertDontSee('Net Sales by Staff Member')
        ->call('selectCategory', 'sales')
        ->assertSee('Back to '.__('reports.cat_all'));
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
});

test('compliance_recalls report falls back to quarantine_records when recalls table does not exist', function () {
    $owner = owner();
    $product = Product::create([
        'brand' => 'Recalled Syrup',
        'generic_name' => 'Ambroxol',
        'unit' => 'bottle',
        'classification' => 'otc',
        'is_active' => true,
    ]);
    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => 'RCL-99',
        'expiry_date' => now()->addMonths(6)->toDateString(),
        'unit_cost' => 500,
        'supplier_name' => 'Supplier R',
    ]);
    QuarantineRecord::create([
        'batch_id' => $batch->id,
        'quantity' => 12,
        'reason' => QuarantineRecord::REASON_RECALLED,
        'status' => QuarantineRecord::STATUS_OPEN,
        'created_by' => $owner->id,
        'note' => 'Manufacturer recall notice',
    ]);

    Schema::dropIfExists('recall_batches');
    Schema::dropIfExists('recalls');

    actAs($owner);
    Livewire::test(Run::class, ['type' => 'compliance_recalls'])
        ->assertOk()
        ->assertSee('Recalled Syrup')
        ->assertSee('RCL-99')
        ->assertSee('12')
        ->assertSee('Visual Overview');
});

test('categorical audit reports render breakdown charts in report runner', function () {
    $owner = owner();
    AuditLog::create([
        'user_id' => $owner->id,
        'role_used' => 'owner',
        'action' => 'auth.login',
        'terminal' => '127.0.0.1',
        'created_at' => now(),
    ]);
    AuditLog::create([
        'user_id' => $owner->id,
        'role_used' => 'owner',
        'action' => 'report.exported',
        'terminal' => '127.0.0.1',
        'created_at' => now(),
    ]);

    actAs($owner);
    Livewire::test(Run::class, ['type' => 'audit_user_activity'])
        ->assertOk()
        ->assertSee('Breakdown by')
        ->assertSee('Distribution doughnut chart');
});
