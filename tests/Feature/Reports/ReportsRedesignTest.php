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

test('reports registry registers exactly 15 consolidated reports across 5 business categories', function () {
    $owner      = owner();
    $byCategory = app(ReportRegistry::class)->byCategoryFor($owner);

    expect(array_keys($byCategory))->toBe([
        'sales',
        'inventory',
        'finance',
        'compliance',
        'audit',
        'staff',
    ]);

    expect(count($byCategory['sales']['reports']))->toBe(4)
        ->and(count($byCategory['inventory']['reports']))->toBe(4)
        ->and(count($byCategory['finance']['reports']))->toBe(2)
        ->and(count($byCategory['compliance']['reports']))->toBe(2)
        ->and(count($byCategory['audit']['reports']))->toBe(2)
        ->and(count($byCategory['staff']['reports']))->toBe(1);
});

test('reports index renders without numeric count badges in category pills', function () {
    $owner = owner();
    actAs($owner);

    // Category pills must NOT show numeric counts (the consolidation requirement)
    $response = $this->get(route('reports.index'));
    $response->assertOk()
        ->assertSee(__('reports.cat_all'))
        ->assertSee(__('reports.category_sales'))
        ->assertSee(__('reports.category_inventory'))
        ->assertSee(__('reports.category_finance'))
        ->assertSee(__('reports.category_compliance'))
        ->assertSee(__('reports.category_audit'))
        ->assertSee(__('reports.category_staff'))
        // Must NOT show old numeric counts
        ->assertDontSee('36 Reports')
        ->assertDontSee('15 Reports')
        ->assertDontSee('(9)', false)
        ->assertDontSee('(4)', false);
});

test('reports index renders interactive analytics charts and enforces role visibility', function () {
    $owner = owner();
    $staff = ps();

    actAs($owner);
    Livewire::test(Index::class)
        ->assertOk()
        ->assertSee(__('reports.title'))
        ->assertDontSee('Total Sales Revenue')
        ->assertDontSee('Inventory Purchase Value')
        ->assertSee('Sales Revenue Trend')
        ->assertSee('Finance & Cash')
        ->assertSee('Staff & Performance')
        ->call('setAnalyticsTab', 'inventory')
        ->assertSee('Stock Health Distribution')
        ->call('setAnalyticsTab', 'finance')
        ->assertSee('Cash vs Non-Cash Collection')
        ->call('setAnalyticsTab', 'compliance')
        ->assertSee('Prescription Dispensing Status')
        ->call('setAnalyticsTab', 'staff')
        ->assertSee('Net Sales by Staff Member')
        ->call('selectCategory', 'sales')
        ->assertSee(__('reports.cat_all'));

    actAs($staff);
    Livewire::test(Index::class)
        ->assertOk()
        ->assertDontSee('Finance & Cash')
        ->assertDontSee('Net Sales by Staff Member')
        ->call('selectCategory', 'sales')
        ->assertSee(__('reports.cat_all'));
});

test('consolidated report runner shows sub-report tab strip for multi-constituent reports', function () {
    $owner = owner();
    actAs($owner);

    // sales_revenue_analysis has 3 constituents — tabs must render
    Livewire::test(Run::class, ['type' => 'sales_revenue_analysis'])
        ->assertOk()
        ->assertSee('Sales Summary')          // first tab label (constituent name)
        ->assertSee(__('reports.from_date')); // date filter still present
});

test('report runner displays only report-specific filters for consolidated reports', function () {
    $owner = owner();
    actAs($owner);

    // staff_performance_productivity: date_range from constituent
    Livewire::test(Run::class, ['type' => 'staff_performance_productivity'])
        ->assertOk()
        ->assertSee(__('reports.from_date'))
        ->assertDontSee('All Shifts')
        ->assertDontSee('Expiry Window');

    // stock_alerts_expiry: threshold_days comes from inventory_near_expiry constituent
    Livewire::test(Run::class, ['type' => 'stock_alerts_expiry'])
        ->assertOk()
        ->assertSee('Expiry Window');

    // cash_payments_reconciliation: till_id from cash_shift_summary constituent
    Livewire::test(Run::class, ['type' => 'cash_payments_reconciliation'])
        ->assertOk()
        ->assertSee('All Shifts');
});

test('sub-report switching works within consolidated report', function () {
    $owner = owner();
    actAs($owner);

    Livewire::test(Run::class, ['type' => 'sales_revenue_analysis'])
        ->assertOk()
        ->assertSet('subReport', 'sales_summary')      // defaults to first
        ->call('setSubReport', 'sales_by_payment_method')
        ->assertSet('subReport', 'sales_by_payment_method')
        ->assertSet('page', 1);
});

test('dispensing_by_staff report runs via prescription_dispensing consolidated report', function () {
    $pm       = pm(['name' => 'Pharmacist Selam']);
    $customer = Customer::create(['name' => 'Test Patient', 'phone' => '+251911000111']);
    $product  = Product::create([
        'brand'                => 'Morphine 10mg',
        'generic_name'         => 'Morphine',
        'unit'                 => 'tablet',
        'classification'       => 'controlled',
        'is_active'            => true,
        'prescription_required'=> true,
    ]);
    $batch = Batch::create([
        'product_id'    => $product->id,
        'batch_no'      => 'MOR-01',
        'expiry_date'   => now()->addYear()->toDateString(),
        'unit_cost'     => 1000,
        'supplier_name' => 'Sup B',
    ]);
    $rx = Prescription::create([
        'prescription_number'      => 'RX-DISP-1',
        'customer_id'              => $customer->id,
        'prescriber_name'          => 'Dr. Kebede',
        'prescriber_registration_no' => 'REG-77',
        'prescription_date'        => now()->toDateString(),
        'status'                   => Prescription::STATUS_FULLY_DISPENSED,
        'created_by'               => $pm->id,
    ]);
    $line = PrescriptionLine::create([
        'prescription_id'   => $rx->id,
        'product_id'        => $product->id,
        'dose'              => '1 tab TID',
        'quantity_prescribed' => 5,
        'quantity_dispensed'  => 5,
    ]);
    DispensingEvent::create([
        'prescription_line_id' => $line->id,
        'batch_id'             => $batch->id,
        'quantity'             => 5,
        'user_id'              => $pm->id,
        'dispensed_at'         => now(),
    ]);

    actAs($pm);
    Livewire::test(Run::class, ['type' => 'prescription_dispensing', 'subReport' => 'dispensing_by_staff'])
        ->assertOk()
        ->assertSee('Pharmacist Selam')
        ->assertSee('1');
});

test('compliance_recalls constituent runs via controlled_drugs_recalls consolidated report', function () {
    $owner   = owner();
    $product = Product::create([
        'brand'          => 'Recalled Syrup',
        'generic_name'   => 'Ambroxol',
        'unit'           => 'bottle',
        'classification' => 'otc',
        'is_active'      => true,
    ]);
    $batch = Batch::create([
        'product_id'    => $product->id,
        'batch_no'      => 'RCL-99',
        'expiry_date'   => now()->addMonths(6)->toDateString(),
        'unit_cost'     => 500,
        'supplier_name' => 'Supplier R',
    ]);
    QuarantineRecord::create([
        'batch_id'   => $batch->id,
        'quantity'   => 12,
        'reason'     => QuarantineRecord::REASON_RECALLED,
        'status'     => QuarantineRecord::STATUS_OPEN,
        'created_by' => $owner->id,
        'note'       => 'Manufacturer recall notice',
    ]);

    Schema::dropIfExists('recall_batches');
    Schema::dropIfExists('recalls');

    actAs($owner);
    Livewire::test(Run::class, ['type' => 'controlled_drugs_recalls', 'subReport' => 'compliance_recalls'])
        ->assertOk()
        ->assertSee('Recalled Syrup')
        ->assertSee('RCL-99')
        ->assertSee('12');
});

test('audit reports render within user_activity_security consolidated report', function () {
    $owner = owner();
    AuditLog::create([
        'user_id'    => $owner->id,
        'role_used'  => 'owner',
        'action'     => 'auth.login',
        'terminal'   => '127.0.0.1',
        'created_at' => now(),
    ]);
    AuditLog::create([
        'user_id'    => $owner->id,
        'role_used'  => 'owner',
        'action'     => 'report.exported',
        'terminal'   => '127.0.0.1',
        'created_at' => now(),
    ]);

    actAs($owner);
    Livewire::test(Run::class, ['type' => 'user_activity_security'])
        ->assertOk()
        ->assertSee('Breakdown by');
});

test('reports sidebar and all consolidated report names translate into Amharic when locale is am', function () {
    $owner = owner();
    $owner->update(['locale' => 'am']);

    actAs($owner);

    $response = $this->get(route('reports.index'));
    $response->assertOk()
        ->assertSee('ሪፖርቶች')
        ->assertSee('ሁሉም ሪፖርቶች')
        ->assertSee('ሽያጭ እና ገቢ')
        ->assertSee('ክምችት እና እቃዎች')
        ->assertSee('ፋይናንስ')
        ->assertSee('የህግ ተገዢነት እና ቁጥጥር')
        ->assertSee('ኦዲት እና አስተዳደር')
        ->assertSee('ሠራተኞች እና የስራ መኖር')
        ->assertSee('የሽያጭ ማጠቃለያ እና የገቢ ትንተና')
        ->assertSee('የምርት እና ምድብ የሽያጭ አፈፃፀም')
        ->assertSee('የባች ሽያጭ እና FEFO ቅደም ተከተል')
        ->assertSee('የተመለሱ እቃዎች፣ ተመላሽ ገንዘብ እና የተሰረዙ ሽያጮች')
        ->assertSee('የክምችት አጠቃላይ እይታ እና ዋጋ ግምት')
        ->assertSee('የክምችት ማስጠንቀቂያ እና የሚያበቃበት ቀን አስተዳደር')
        ->assertSee('የክምችት እንቅስቃሴዎች፣ ማስተካከያዎች እና ክትትል')
        ->assertSee('የክምችት ቆጠራ፣ ውድመት እና የአቅራቢ ተመላሾች')
        ->assertSee('ጥሬ ገንዘብ፣ ክፍያዎች እና የፈረቃ ማስታረቅ')
        ->assertSee('ወጪዎች፣ ትርፍ እና የብድር ሂሳቦች')
        ->assertSee('የማዘዣ እና የመድሃኒት እደላ ተገዢነት')
        ->assertSee('ቁጥጥር ስር መድሃኒቶች፣ የተጠሩ እቃዎች እና የውድመት ተገዢነት')
        ->assertSee('የሠራተኛ አፈፃፀም እና ምርታማነት')
        ->assertDontSee('Sales Summary & Revenue Analysis')
        ->assertDontSee('Inventory Overview & Stock Valuation')
        ->assertDontSee('Cash, Payments & Shift Reconciliation')
        ->assertDontSee('Prescription & Dispensing Compliance')
        ->assertDontSee('Staff Performance & Productivity')
        ->assertDontSee('reports.category_')
        ->assertDontSee('Toggle ሽያጭ');

    app()->setLocale('am');
    $registry = app(ReportRegistry::class);
    expect($registry->get('user_activity_security')->name())->toBe('የተጠቃሚ እንቅስቃሴ እና የደህንነት ኦዲት');
    expect($registry->get('approvals_governance_audit')->name())->toBe('ማጽደቂያዎች፣ አስተዳደር እና የኦዲት መዝገብ');
});
