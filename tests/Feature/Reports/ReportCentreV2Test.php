<?php

use App\Enums\Role as RoleEnum;
use App\Jobs\ProcessQueuedReportExport;
use App\Livewire\Reports\Index;
use App\Livewire\Reports\Run;
use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\BatchStock;
use App\Models\CreditAccount;
use App\Models\Customer;
use App\Models\DailyClosing;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ReportFavourite;
use App\Models\ReportQueuedExport;
use App\Models\ReportSavedFilter;
use App\Models\ReportSchedule;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\Till;
use App\Reports\ReportRegistry;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    seedRoles();
});

// ─── Helpers ─────────────────────────────────────────────────────────────────

function rcProduct(string $brand = 'Paracetamol 500mg', int $price = 500): Product
{
    return Product::create([
        'brand' => $brand,
        'generic_name' => 'Paracetamol',
        'dosage_form' => 'tablet',
        'strength' => '500mg',
        'classification' => 'otc',
        'unit' => 'box',
        'selling_price' => $price,
        'is_active' => true,
    ]);
}

function rcBatch(Product $product, int $qty = 50, int $unitCost = 300): Batch
{
    $batch = Batch::create([
        'product_id' => $product->id,
        'batch_no' => 'BAT-'.Str::random(5),
        'expiry_date' => now()->addYear()->format('Y-m-d'),
        'unit_cost' => $unitCost,
        'supplier_name' => 'National Pharma',
    ]);

    BatchStock::create([
        'batch_id' => $batch->id,
        'quantity' => $qty,
        'status' => 'sellable',
    ]);

    return $batch;
}

// ─── STEP 1: Report Centre Index & Favourites ─────────────────────────────────

it('rebuilds Reports Index with grouped categories, search, favourites and recent runs', function () {
    $owner = owner();
    actAs($owner, RoleEnum::Owner);

    // Initial render — now 15 consolidated reports
    $comp = Livewire::actingAs($owner)
        ->test(Index::class)
        ->assertStatus(200)
        ->assertSee(__('reports.title'))
        ->assertSee(__('reports.category_sales'))
        ->assertSee(__('reports.category_inventory'))
        ->assertSee(__('reports.category_finance', [], 'en') ?: 'Finance')
        ->assertSee(__('reports.category_compliance'))
        ->assertSee(__('reports.category_audit'));

    // Toggle favourite using consolidated key
    $comp->call('toggleFavourite', 'sales_revenue_analysis');

    expect(ReportFavourite::where('user_id', $owner->id)->where('report_key', 'sales_revenue_analysis')->exists())->toBeTrue();

    // Re-render shows favourites
    $comp->call('$refresh')
        ->assertSee(__('reports.starred_reports', [], 'en') ?: 'Favourites');

    // Untoggle favourite
    $comp->call('toggleFavourite', 'sales_revenue_analysis');
    expect(ReportFavourite::where('user_id', $owner->id)->where('report_key', 'sales_revenue_analysis')->exists())->toBeFalse();
});

// ─── STEP 2: Registry Contains All 15 Consolidated Reports ───────────────────

it('registers exactly 15 consolidated report definitions across all 6 business categories', function () {
    $registry = app(ReportRegistry::class);
    $all = $registry->all();

    // Exactly 15 consolidated reports
    expect(count($all))->toBe(15);

    // The 15 consolidated keys must all be present
    $expectedKeys = [
        // Sales (4)
        'sales_revenue_analysis',
        'product_category_sales',
        'batch_fefo_traceability',
        'returns_refunds_voids',
        // Inventory (4)
        'inventory_stock_valuation',
        'stock_alerts_expiry',
        'stock_movements_adjustments',
        'stocktake_disposals',
        // Finance (2)
        'cash_payments_reconciliation',
        'expenses_profit_credit',
        // Compliance (2)
        'prescription_dispensing',
        'controlled_drugs_recalls',
        // Audit (2)
        'user_activity_security',
        'approvals_governance_audit',
        // Staff (1)
        'staff_performance_productivity',
    ];

    foreach ($expectedKeys as $key) {
        expect($registry->get($key))->not->toBeNull("Missing consolidated report definition for [{$key}]");
    }
});

// ─── STEP 2 Details: Constituent reports still queryable via sub_report filter ─

it('runs constituent reports via consolidated keys and sub_report filter', function () {
    $owner = owner();
    $registry = app(ReportRegistry::class);

    // Cash & shift summary is now inside cash_payments_reconciliation
    $till = Till::create(['name' => 'Till-Cash1', 'is_active' => true]);
    Shift::create([
        'till_id' => $till->id,
        'user_id' => $owner->id,
        'opened_at' => now(),
        'opening_float' => 1000,
        'status' => 'open',
    ]);

    $report = $registry->get('cash_payments_reconciliation');
    $result = $report->query([
        'start_date' => now()->toDateString(),
        'end_date'   => now()->toDateString(),
        'sub_report' => 'cash_shift_summary',
    ], $owner);

    expect($result['row_count'])->toBeGreaterThanOrEqual(1);
    expect($result['headers'])->toContain(__('reports.col_shift_id', [], 'en') ?: 'Shift #');
});

it('runs daily closing history via cash_payments_reconciliation', function () {
    $owner = owner();
    DailyClosing::create([
        'date' => now()->toDateString(),
        'status' => 'locked',
        'system_totals_by_method' => ['cash' => 1500000],
        'counted_totals_by_method' => ['cash' => 1500000],
        'variances_by_method' => ['cash' => 0],
        'closed_by' => $owner->id,
        'locked_at' => now(),
    ]);

    $report = app(ReportRegistry::class)->get('cash_payments_reconciliation');
    $result = $report->query([
        'start_date' => now()->toDateString(),
        'end_date'   => now()->toDateString(),
        'sub_report' => 'daily_closing_history',
    ], $owner);

    expect($result['row_count'])->toBeGreaterThanOrEqual(1);
});

it('runs expenses via expenses_profit_credit', function () {
    $owner = owner();
    Expense::create([
        'category' => 'transport',
        'amount' => 4500,
        'date' => now()->toDateString(),
        'description' => 'Delivery expense',
        'status' => Expense::STATUS_POSTED,
        'created_by' => $owner->id,
    ]);

    $report = app(ReportRegistry::class)->get('expenses_profit_credit');
    $result = $report->query([
        'start_date' => now()->toDateString(),
        'end_date'   => now()->toDateString(),
        'sub_report' => 'expenses_by_category',
    ], $owner);

    expect($result['row_count'])->toBeGreaterThanOrEqual(1);
});

it('runs credit ageing via expenses_profit_credit', function () {
    $owner = owner();
    $cust = Customer::create(['name' => 'Hospital Partner', 'phone' => '+251911223344']);
    CreditAccount::create([
        'customer_id' => $cust->id,
        'credit_limit' => 500000,
        'balance' => 45000,
        'created_by' => $owner->id,
    ]);

    $report = app(ReportRegistry::class)->get('expenses_profit_credit');
    $result = $report->query(['sub_report' => 'credit_ageing'], $owner);

    expect($result['row_count'])->toBeGreaterThanOrEqual(1);
});

it('runs product movement and stock valuation via consolidated reports', function () {
    $owner = owner();
    $product = rcProduct('Fast Moving Paracetamol', 1000);
    rcBatch($product, 100, 600);

    // Product movement — now inside stock_movements_adjustments
    $movRep = app(ReportRegistry::class)->get('stock_movements_adjustments');
    $movRes = $movRep->query([
        'start_date' => now()->subDay()->toDateString(),
        'end_date'   => now()->toDateString(),
        'sub_report' => 'product_movement',
    ], $owner);
    expect($movRes['row_count'])->toBeGreaterThanOrEqual(1);

    // Stock valuation — now inside inventory_stock_valuation
    $valRep = app(ReportRegistry::class)->get('inventory_stock_valuation');
    $valRes = $valRep->query(['sub_report' => 'stock_valuation'], $owner);
    expect($valRes['row_count'])->toBeGreaterThanOrEqual(1);
});

it('runs approvals log via approvals_governance_audit', function () {
    $owner = owner();
    ApprovalRequest::create([
        'type' => 'stock_adjustment',
        'summary' => 'Damaged ampoules write-off',
        'initiator_id' => $owner->id,
        'eligible_roles' => ['Owner', 'PharmacyManager'],
        'status' => 'approved',
        'approver_id' => $owner->id,
        'decided_at' => now(),
    ]);

    $rep = app(ReportRegistry::class)->get('approvals_governance_audit');
    $res = $rep->query([
        'start_date' => now()->toDateString(),
        'end_date'   => now()->toDateString(),
        'sub_report' => 'approvals_log',
    ], $owner);

    expect($res['row_count'])->toBeGreaterThanOrEqual(1);
});

// ─── STEP 3: Common Filters and Saved Filter Options ──────────────────────────

it('allows saving and loading user filter presets in Run component', function () {
    $owner = owner();

    // Use consolidated key
    $comp = Livewire::actingAs($owner)
        ->test(Run::class, ['type' => 'sales_revenue_analysis'])
        ->set('startDate', '2026-05-01')
        ->set('endDate', '2026-05-31')
        ->set('filterPresetName', 'May 2026 Period')
        ->call('saveCurrentFilter')
        ->assertSee("Filter preset 'May 2026 Period' saved.");

    expect(ReportSavedFilter::where('user_id', $owner->id)->where('name', 'May 2026 Period')->exists())->toBeTrue();

    $comp->set('startDate', '2026-01-01')
        ->call('loadSavedFilter', 'May 2026 Period')
        ->assertSet('startDate', '2026-05-01');
});

// ─── STEP 4: Client-side Sort, Pagination, Visibility & Queued Exports ────────

it('supports table sorting and toggling column visibility', function () {
    $owner = owner();

    Livewire::actingAs($owner)
        ->test(Run::class, ['type' => 'sales_revenue_analysis'])
        ->call('sortBy', 1)
        ->assertSet('sortCol', 1)
        ->assertSet('sortDir', 'asc')
        ->call('sortBy', 1)
        ->assertSet('sortDir', 'desc')
        ->call('toggleColumn', 0)
        ->assertSet('visibleColumns.0', false);
});

it('handles background queued exports (STEP 4)', function () {
    Storage::fake('local');
    $owner = owner();

    $export = ReportQueuedExport::create([
        'user_id'    => $owner->id,
        'report_key' => 'sales_revenue_analysis',
        'format'     => 'csv',
        'filters'    => ['start_date' => now()->toDateString(), 'end_date' => now()->toDateString(), 'sub_report' => 'sales_summary'],
        'status'     => ReportQueuedExport::STATUS_PENDING,
    ]);

    $job = new ProcessQueuedReportExport($export->id);
    $job->handle(app(ReportRegistry::class));

    $export->refresh();
    expect($export->status)->toBe(ReportQueuedExport::STATUS_COMPLETED);
    expect($export->file_path)->not->toBeNull();
    expect(Storage::disk('local')->exists($export->file_path))->toBeTrue();

    actAs($owner, RoleEnum::Owner);
    $response = test()->get(route('reports.export.download', ['id' => $export->id]));
    $response->assertStatus(200);
});

// ─── STEP 5: Report Scheduling ────────────────────────────────────────────────

it('allows owner to schedule reports (STEP 5)', function () {
    $owner = owner();

    Livewire::actingAs($owner)
        ->test(Run::class, ['type' => 'sales_revenue_analysis'])
        ->set('scheduleFrequency', 'weekly')
        ->set('scheduleFormat', 'csv')
        ->set('scheduleRecipients', 'owner@pharmacy.et, manager@pharmacy.et')
        ->call('createSchedule')
        ->assertSet('feedbackMessage', 'Report schedule created successfully.');

    $schedule = ReportSchedule::where('report_key', 'sales_revenue_analysis')->first();
    expect($schedule)->not->toBeNull();
    expect($schedule->frequency)->toBe('weekly');
    expect($schedule->recipient_emails)->toContain('owner@pharmacy.et');

    $schedule->update(['next_run_at' => now()->subMinute()]);

    test()->artisan('pms:send-scheduled-reports')->assertExitCode(0);

    $log = AuditLog::where('action', 'report.scheduled_dispatched')->first();
    expect($log)->not->toBeNull();
    expect($log->metadata['report'])->toBe('sales_revenue_analysis');
});

// ─── STEP 6: Role Matrix & Permissions ────────────────────────────────────────

it('enforces role matrix permissions across consolidated reports', function () {
    $owner   = owner();
    $manager = pm();
    $staff   = ps();
    $admin   = sa();

    // 1. System Admin is blocked from all report routes (BR-06)
    actAs($admin, RoleEnum::SystemAdmin);
    test()->get(route('reports.index'))->assertStatus(403);
    test()->get(route('reports.run', ['type' => 'sales_revenue_analysis']))->assertStatus(403);

    // 2. Pharmacy Staff is blocked from manager/owner-only consolidated reports
    actAs($staff, RoleEnum::PharmacyStaff);
    // cash_payments_reconciliation: staff CAN see (their own shifts — CashShiftSummaryReport allows staff)
    test()->get(route('reports.run', ['type' => 'cash_payments_reconciliation']))->assertStatus(200);
    // expenses_profit_credit: OW/PM only
    test()->get(route('reports.run', ['type' => 'expenses_profit_credit']))->assertStatus(403);
    // stocktake_disposals: OW/PM only
    test()->get(route('reports.run', ['type' => 'stocktake_disposals']))->assertStatus(403);

    // 3. Pharmacy Manager has access to key consolidated reports
    actAs($manager, RoleEnum::PharmacyManager);
    test()->get(route('reports.run', ['type' => 'inventory_stock_valuation']))->assertStatus(200);
    test()->get(route('reports.run', ['type' => 'stock_movements_adjustments']))->assertStatus(200);
    test()->get(route('reports.run', ['type' => 'sales_revenue_analysis']))->assertStatus(200);

    // 4. Owner has full access
    actAs($owner, RoleEnum::Owner);
    test()->get(route('reports.run', ['type' => 'inventory_stock_valuation']))->assertStatus(200);
    test()->get(route('reports.run', ['type' => 'expenses_profit_credit']))->assertStatus(200);
    test()->get(route('reports.run', ['type' => 'controlled_drugs_recalls']))->assertStatus(200);
});

// ─── Performance Budget (NFR-1) ───────────────────────────────────────────────

it('meets report execution performance budget for consolidated reports', function () {
    $owner    = owner();
    $registry = app(ReportRegistry::class);
    $report   = $registry->get('sales_revenue_analysis');

    $start = microtime(true);
    $report->query([
        'start_date' => now()->startOfMonth()->toDateString(),
        'end_date'   => now()->toDateString(),
        'sub_report' => 'sales_summary',
    ], $owner);
    $duration = microtime(true) - $start;

    expect($duration)->toBeLessThan(5.0);
});
