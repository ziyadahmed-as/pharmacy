<?php

use App\Actions\Auth\LogIn;
use App\Actions\Auth\VerifyTwoFactor;
use App\Actions\Prescriptions\DispensePrescriptionLine;
use App\Actions\Sales\CompleteSale;
use App\Enums\Role as RoleEnum;
use App\Http\Controllers\ReceiptController;
use App\Livewire\Auth\Login as LoginComponent;
use App\Livewire\Backup\Dashboard as BackupDashboard;
use App\Livewire\Catalogue\Import as CatalogueImport;
use App\Livewire\Catalogue\PricePanel;
use App\Livewire\Credits\SetLimit;
use App\Livewire\Credits\Show as CreditShow;
use App\Livewire\Inventory\Disposals\Index as DisposalsIndex;
use App\Livewire\Stock\Index as StockIndex;
use App\Livewire\Tills\Index as TillsIndex;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\BatchStock;
use App\Models\CreditAccount;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Prescription;
use App\Models\PrescriptionLine;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductUnit;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\StaffDocument;
use App\Models\Till;
use App\Services\ActingRole;
use App\Services\AuditLogger;
use App\Services\Totp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(fn () => seedRoles());

// ─── S: SPOOFING ─────────────────────────────────────────────────────────────

test('STRIDE-S: protected routes redirect unauthenticated users to login', function () {
    foreach (['/dashboard', '/pos', '/prescriptions', '/users', '/audit', '/reports', '/admin/backups', '/credits', '/settings/payment-methods'] as $uri) {
        $this->get($uri)->assertRedirect(route('login'));
    }
});

test('STRIDE-S: login locks account at threshold, never reveals username existence, and rejects unauthorized acting role', function () {
    $staff = ps(['username' => 'cashier.sec', 'password' => 'StrongPass#2026']);

    // Bad username vs bad password return identical validation error key/message
    $unknownMsg = null;
    try {
        app(LogIn::class)->execute('nonexistent.user', 'WrongPass123!');
    } catch (ValidationException $e) {
        $unknownMsg = $e->errors()['username'][0] ?? null;
    }

    $badPassMsg = null;
    try {
        app(LogIn::class)->execute('cashier.sec', 'WrongPass123!');
    } catch (ValidationException $e) {
        $badPassMsg = $e->errors()['username'][0] ?? null;
    }

    expect($unknownMsg)->not->toBeNull()->and($unknownMsg)->toBe($badPassMsg);

    // Exhaust failures to trigger lock
    for ($i = 0; $i < 5; $i++) {
        try {
            app(LogIn::class)->execute('cashier.sec', 'WrongPass123!');
        } catch (ValidationException) {
        }
    }
    expect($staff->fresh()->isLocked())->toBeTrue();

    // Acting role impersonation prevented
    expect(ActingRole::choose($staff, RoleEnum::Owner->value))->toBeFalse();
    expect(ActingRole::choose($staff, RoleEnum::PharmacyStaff->value))->toBeTrue();
});

test('STRIDE-S: session is regenerated on login and invalidated on logout', function () {
    $owner = owner(['username' => 'owner.sec', 'password' => 'StrongPass#2026']);

    $this->get(route('login'))->assertOk();
    $oldToken = session()->token();

    Livewire::test(LoginComponent::class)
        ->set('username', 'owner.sec')
        ->set('password', 'StrongPass#2026')
        ->call('login')
        ->assertRedirect(route('dashboard'));

    expect(auth()->id())->toBe($owner->id);

    $this->post(route('logout'))->assertRedirect(route('login'));
    expect(auth()->check())->toBeFalse()
        ->and(session()->token())->not->toBe($oldToken);
});

// ─── T: TAMPERING ────────────────────────────────────────────────────────────

test('STRIDE-T: CompleteSale rejects cross-product unit_id tampering, non-positive quantity, and Rx items without prescription', function () {
    $pm = pm();
    $prodA = Product::create(['brand' => 'ProdA', 'generic_name' => 'GenA', 'unit' => 'tablet', 'classification' => 'otc', 'is_active' => true, 'loose_allowed' => true]);
    $prodB = Product::create(['brand' => 'ProdB', 'generic_name' => 'GenB', 'unit' => 'tablet', 'classification' => 'rx', 'prescription_required' => true, 'is_active' => true, 'loose_allowed' => true]);
    $unitB = ProductUnit::create(['product_id' => $prodB->id, 'name' => 'Strip', 'factor' => 10, 'is_default' => false]);

    ProductPrice::create(['product_id' => $prodA->id, 'price' => 1000, 'effective_from' => now()->subDay(), 'reason' => 'Init', 'set_by' => $pm->id]);
    $batchA = Batch::create(['product_id' => $prodA->id, 'batch_no' => 'BA-1', 'expiry_date' => now()->addYear()->toDateString(), 'unit_cost' => 500, 'supplier_name' => 'Sup']);
    BatchStock::create(['batch_id' => $batchA->id, 'quantity' => 50, 'status' => 'sellable']);

    $till = Till::create(['name' => 'Till-Sec', 'is_active' => true]);
    Shift::create(['till_id' => $till->id, 'user_id' => $pm->id, 'opened_at' => now(), 'opening_float' => 1000, 'status' => 'open']);

    // Cross-product unit tampering rejected
    expect(fn () => app(CompleteSale::class)->execute(
        $pm,
        [['product_id' => $prodA->id, 'unit_id' => $unitB->id, 'quantity' => 1]],
        [['method' => 'cash', 'amount' => 1000]],
        Str::uuid()->toString()
    ))->toThrow(InvalidArgumentException::class);

    // Zero or negative quantity rejected (not silently clamped to 1)
    expect(fn () => app(CompleteSale::class)->execute(
        $pm,
        [['product_id' => $prodA->id, 'quantity' => -3]],
        [['method' => 'cash', 'amount' => 1000]],
        Str::uuid()->toString()
    ))->toThrow(InvalidArgumentException::class);

    // Rx item without prescription rejected
    expect(fn () => app(CompleteSale::class)->execute(
        $pm,
        [['product_id' => $prodB->id, 'quantity' => 1]],
        [['method' => 'cash', 'amount' => 1000]],
        Str::uuid()->toString()
    ))->toThrow(InvalidArgumentException::class);
});

test('STRIDE-T: DispensePrescriptionLine rejects non-positive quantity and PricePanel rejects foreign unit_id', function () {
    $pm = pm();
    $cust = Customer::create(['name' => 'Patient One', 'phone' => '+251900001122']);
    $prod1 = Product::create(['brand' => 'RxOne', 'generic_name' => 'Gen1', 'unit' => 'tablet', 'classification' => 'rx', 'is_active' => true]);
    $prod2 = Product::create(['brand' => 'RxTwo', 'generic_name' => 'Gen2', 'unit' => 'tablet', 'classification' => 'rx', 'is_active' => true]);
    $unit2 = ProductUnit::create(['product_id' => $prod2->id, 'name' => 'Box', 'factor' => 10]);

    $rx = Prescription::create([
        'prescription_number' => 'RX-SEC-1',
        'customer_id' => $cust->id,
        'prescriber_name' => 'Dr. Test',
        'prescriber_registration_no' => 'REG-1',
        'prescription_date' => now()->toDateString(),
        'status' => Prescription::STATUS_VERIFIED,
        'created_by' => $pm->id,
    ]);
    $line = PrescriptionLine::create([
        'prescription_id' => $rx->id,
        'product_id' => $prod1->id,
        'dose' => '1 OD',
        'quantity_prescribed' => 5,
        'quantity_dispensed' => 0,
    ]);
    $till = Till::create(['name' => 'Till-Rx', 'is_active' => true]);
    Shift::create(['till_id' => $till->id, 'user_id' => $pm->id, 'opened_at' => now(), 'opening_float' => 1000, 'status' => 'open']);

    \App\Models\Staff::create([
        'user_id' => $pm->id,
        'name' => $pm->name,
        'position' => 'Pharmacist',
        'phone' => '+251911112222',
        'hire_date' => now()->subYear()->toDateString(),
        'status' => 'active',
    ]);
    $staff = \App\Models\Staff::where('user_id', $pm->id)->first();
    \App\Models\StaffLicence::create([
        'staff_id' => $staff->id,
        'number' => 'LIC-SEC-1',
        'issuing_body' => 'EFDA',
        'issued_at' => now()->subMonths(6)->toDateString(),
        'expires_at' => now()->addYear()->toDateString(),
    ]);

    expect(fn () => app(DispensePrescriptionLine::class)->execute(
        $pm,
        $rx,
        $line->id,
        0,
        [['method' => 'cash', 'amount' => 100]],
        Str::uuid()->toString()
    ))->toThrow(InvalidArgumentException::class);

    // PricePanel foreign unit_id rejected
    actAs($pm);
    Livewire::test(PricePanel::class, ['product' => $prod1])
        ->set('selectedUnitId', $unit2->id)
        ->set('price', '25.00')
        ->set('reason', 'Attempt foreign unit price')
        ->call('savePrice')
        ->assertNotFound();
});

// ─── R: REPUDIATION ──────────────────────────────────────────────────────────

test('STRIDE-R: audit logs are immutable and mask sensitive fields while Stock batch cost edits are audited', function () {
    $owner = owner();
    actAs($owner);

    $log = AuditLogger::record('security.test', null, [], ['password' => 'secret123', 'id_number' => 'ET-9988']);
    expect($log->new_values['password'])->toBe(AuditLogger::MASK)
        ->and($log->new_values['id_number'])->toBe(AuditLogger::MASK);

    expect(fn () => $log->update(['action' => 'tampered']))->toThrow(RuntimeException::class);
    expect(fn () => $log->delete())->toThrow(RuntimeException::class);
    expect(fn () => AuditLog::destroy($log->id))->toThrow(RuntimeException::class);

    $prod = Product::create(['brand' => 'CostItem', 'generic_name' => 'CostGen', 'unit' => 'tab', 'is_active' => true]);
    $batch = Batch::create(['product_id' => $prod->id, 'batch_no' => 'BC-1', 'expiry_date' => now()->addYear()->toDateString(), 'unit_cost' => 100, 'supplier_name' => 'Sup']);

    Livewire::test(StockIndex::class)
        ->call('startEditCost', $batch->id, 100)
        ->set('editingUnitCost', '12.50')
        ->call('saveBatchCost');

    expect($batch->fresh()->unit_cost)->toBe(1250)
        ->and(AuditLog::where('action', 'stock.batch_cost.updated')->where('auditable_id', (string) $batch->id)->exists())->toBeTrue();
});

// ─── I: INFORMATION DISCLOSURE ───────────────────────────────────────────────

test('STRIDE-I: HTTP security headers are sent and private scans/proofs/documents resist IDOR and path traversal', function () {
    Storage::fake('private');
    Storage::fake('local');

    $owner = owner();
    $staff = ps();
    $sa = sa();

    actAs($owner);
    $resp = $this->get(route('dashboard'))->assertOk();
    $resp->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    // Path traversal scan blocked & SA denied
    $cust = Customer::create(['name' => 'Pat', 'phone' => '+251911223344']);
    $rx = Prescription::create([
        'prescription_number' => 'RX-TRAV',
        'customer_id' => $cust->id,
        'prescriber_name' => 'Dr',
        'prescriber_registration_no' => 'REG',
        'prescription_date' => now()->toDateString(),
        'status' => Prescription::STATUS_REGISTERED,
        'scan_path' => '../.env',
        'created_by' => $owner->id,
    ]);
    $this->get(route('prescriptions.scan', $rx))->assertNotFound();

    actAs($sa);
    $this->get(route('prescriptions.scan', $rx))->assertForbidden();
    $this->get(route('backup.checklist'))->assertForbidden();

    // Staff cannot access financial settings, audit, backup checklist, or another cashier's shift summary
    $otherShift = Shift::create(['till_id' => Till::create(['name' => 'T-Other', 'is_active' => true])->id, 'user_id' => $owner->id, 'opened_at' => now(), 'opening_float' => 500, 'status' => 'open']);
    actAs($staff);
    $this->get(route('settings.payment-methods'))->assertForbidden();
    $this->get(route('settings.expense-categories'))->assertForbidden();
    $this->get(route('audit.index'))->assertForbidden();
    $this->get(route('backup.checklist'))->assertForbidden();
    $this->get(route('shifts.summary', $otherShift))->assertForbidden();

    // Cross-staff StaffDocument IDOR check returns 404
    $s1 = Staff::create(['name' => 'Staff 1', 'position' => 'Tech', 'phone' => '1', 'hire_date' => now()->toDateString(), 'status' => 'active']);
    $s2 = Staff::create(['name' => 'Staff 2', 'position' => 'Tech', 'phone' => '2', 'hire_date' => now()->toDateString(), 'status' => 'active']);
    Storage::disk('local')->put('staff-docs/s2.pdf', 'pdf');
    $doc2 = StaffDocument::create(['staff_id' => $s2->id, 'title' => 'ID', 'type' => 'id_card', 'file_name' => 's2.pdf', 'file_path' => 'staff-docs/s2.pdf', 'file_size' => 3, 'mime_type' => 'application/pdf', 'uploaded_by' => $owner->id]);

    actAs($owner);
    $this->get(route('staff.documents.show', ['staff' => $s1->id, 'document' => $doc2->id]))->assertNotFound();
});

// ─── D: DENIAL OF SERVICE ────────────────────────────────────────────────────

test('STRIDE-D: export throttles, TOTP rate limiting, duplicate checkout idempotency, and upload type validation hold', function () {
    // Verify export routes carry throttle:exports middleware
    foreach (['reports.export', 'audit.export', 'controlled-drugs.export', 'prescriptions.export', 'inventory.stock.export'] as $routeName) {
        $middleware = Route::getRoutes()->getByName($routeName)->gatherMiddleware();
        expect($middleware)->toContain('throttle:exports');
    }

    // TOTP throttling locks after 5 failed checks
    $secret = Totp::generateSecret();
    $owner = owner(['two_factor_enabled' => true, 'two_factor_secret' => $secret]);
    $verifier = app(VerifyTwoFactor::class);
    for ($i = 0; $i < 5; $i++) {
        expect($verifier->execute($owner, '000000'))->toBeFalse();
    }
    expect($verifier->execute($owner, Totp::code($secret)))->toBeFalse();

    // CompleteSale idempotency returns same sale without double stock deduction
    $pm = pm();
    $prod = Product::create(['brand' => 'IdemDrug', 'generic_name' => 'Idem', 'unit' => 'tab', 'classification' => 'otc', 'is_active' => true]);
    ProductPrice::create(['product_id' => $prod->id, 'price' => 1000, 'effective_from' => now()->subDay(), 'reason' => 'Init', 'set_by' => $pm->id]);
    $batch = Batch::create(['product_id' => $prod->id, 'batch_no' => 'ID-1', 'expiry_date' => now()->addYear()->toDateString(), 'unit_cost' => 400, 'supplier_name' => 'Sup']);
    BatchStock::create(['batch_id' => $batch->id, 'quantity' => 20, 'status' => 'sellable']);
    Shift::create(['till_id' => Till::create(['name' => 'Till-Idem', 'is_active' => true])->id, 'user_id' => $pm->id, 'opened_at' => now(), 'opening_float' => 1000, 'status' => 'open']);

    $key = Str::uuid()->toString();
    $sale1 = app(CompleteSale::class)->execute($pm, [['product_id' => $prod->id, 'quantity' => 2]], [['method' => 'cash', 'amount' => 2000]], $key);
    $sale2 = app(CompleteSale::class)->execute($pm, [['product_id' => $prod->id, 'quantity' => 2]], [['method' => 'cash', 'amount' => 2000]], $key);

    expect($sale1->id)->toBe($sale2->id)
        ->and((int) BatchStock::where('batch_id', $batch->id)->sum('quantity'))->toBe(18);
});

// ─── E: ELEVATION OF PRIVILEGE ───────────────────────────────────────────────

test('STRIDE-E: unprivileged users cannot invoke privileged Livewire actions or upload executable evidence', function () {
    $staff = ps();
    $pm = pm();
    $owner = owner();
    $cust = Customer::create(['name' => 'CredCust', 'phone' => '+251922334455']);
    $account = CreditAccount::create(['customer_id' => $cust->id, 'credit_limit' => 50000, 'balance' => 10000, 'created_by' => $owner->id]);

    // Staff cannot call Credit SetLimit/Show or Stock cost or Tills or Backup actions
    Livewire::actingAs($staff)->test(TillsIndex::class)->assertForbidden();
    Livewire::actingAs($staff)->test(SetLimit::class, ['customer' => $cust])->assertForbidden();
    Livewire::actingAs($staff)->test(CreditShow::class, ['account' => $account])->assertForbidden();
    Livewire::actingAs($staff)->test(BackupDashboard::class)->assertForbidden();
    Livewire::actingAs($staff)->test(CatalogueImport::class)->assertForbidden();

    $prod = Product::create(['brand' => 'PrivDrug', 'generic_name' => 'Priv', 'unit' => 'tab', 'is_active' => true]);
    $batch = Batch::create(['product_id' => $prod->id, 'batch_no' => 'PR-1', 'expiry_date' => now()->addYear()->toDateString(), 'unit_cost' => 500, 'supplier_name' => 'Sup']);

    actAs($staff);
    Livewire::test(StockIndex::class)
        ->call('startEditCost', $batch->id)
        ->assertForbidden();

    // Disposals rejects malicious non-allowed upload types (.php / .html)
    actAs($pm);
    Storage::fake('private');
    $malicious = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
    Livewire::test(DisposalsIndex::class)
        ->set('quarantine_record_id', 1)
        ->set('quantity', 1)
        ->set('evidenceFile', $malicious)
        ->call('submitDisposal')
        ->assertHasErrors(['evidenceFile']);
});
