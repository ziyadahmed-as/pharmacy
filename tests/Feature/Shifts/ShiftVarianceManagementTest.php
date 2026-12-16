<?php

use App\Actions\Shifts\CloseShift;
use App\Actions\Shifts\OpenShift;
use App\Actions\Shifts\SettleShiftVariance;
use App\Livewire\Shifts\Variances as ShiftsVariances;
use App\Models\AuditLog;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\StaffShiftVariance;
use App\Models\StaffShiftVarianceSettlement;
use App\Models\Till;
use App\Models\User;
use App\Services\SettingsRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    seedRoles();
    app(SettingsRepository::class)->put('profile.name', 'Test Pharmacy');
});

function openVarTestShift(User $user, int $floatSantim = 10000): Shift
{
    $till = Till::create(['name' => 'Var-Till-'.Str::random(5), 'is_active' => true]);

    return app(OpenShift::class)->execute($user, $till, $floatSantim);
}

function addVarCashSale(Shift $shift, int $amountSantim): void
{
    $sale = Sale::create([
        'receipt_no' => 'VAR-REC-'.Str::random(7),
        'shift_id' => $shift->id,
        'user_id' => $shift->user_id,
        'status' => 'completed',
        'total' => $amountSantim,
        'idempotency_key' => Str::uuid()->toString(),
        'completed_at' => now(),
    ]);
    $sale->payments()->create(['method' => 'cash', 'amount' => $amountSantim]);
}

it('automatically records unsettled shortage and surplus variances against the responsible staff member on shift close', function () {
    $staff = ps();
    $manager = pm();
    makeStaff(['user_id' => $staff->id, 'name' => $staff->name]);

    // 1. Shift 1 closes with 50.00 ETB shortage (expected 150.00, counted 100.00)
    $shiftShort = openVarTestShift($staff, 10000);
    addVarCashSale($shiftShort, 5000);

    // Manager closes on behalf of staff — responsible member MUST still be $staff
    app(CloseShift::class)->execute(
        user: $manager,
        shift: $shiftShort,
        countedCashPerMethod: ['cash' => 10000],
        varianceReason: 'Short 50 ETB note at drawer close'
    );

    $shortVar = StaffShiftVariance::where('shift_id', $shiftShort->id)->firstOrFail();
    expect($shortVar->user_id)->toBe($staff->id)
        ->and($shortVar->recorded_by)->toBe($manager->id)
        ->and($shortVar->variance_type)->toBe(StaffShiftVariance::TYPE_SHORTAGE)
        ->and($shortVar->expected_cash)->toBe(15000)
        ->and($shortVar->counted_cash)->toBe(10000)
        ->and($shortVar->signed_variance)->toBe(-5000)
        ->and($shortVar->original_amount)->toBe(5000)
        ->and($shortVar->settled_amount)->toBe(0)
        ->and($shortVar->remaining_amount)->toBe(5000)
        ->and($shortVar->status)->toBe(StaffShiftVariance::STATUS_OPEN)
        ->and($shortVar->isOutstanding())->toBeTrue();

    // 2. Shift 2 closes with 20.00 ETB surplus (expected 100.00, counted 120.00)
    // Prior Shift 1 variance record MUST remain preserved and separate!
    $shiftSurplus = openVarTestShift($staff, 10000);
    app(CloseShift::class)->execute(
        user: $staff,
        shift: $shiftSurplus,
        countedCashPerMethod: ['cash' => 12000],
        varianceReason: 'Extra 20 ETB in tray'
    );

    $surplusVar = StaffShiftVariance::where('shift_id', $shiftSurplus->id)->firstOrFail();
    expect($surplusVar->variance_type)->toBe(StaffShiftVariance::TYPE_SURPLUS)
        ->and($surplusVar->expected_cash)->toBe(10000)
        ->and($surplusVar->counted_cash)->toBe(12000)
        ->and($surplusVar->signed_variance)->toBe(2000)
        ->and($surplusVar->remaining_amount)->toBe(2000)
        ->and($surplusVar->status)->toBe(StaffShiftVariance::STATUS_OPEN)
        ->and($shortVar->fresh()->remaining_amount)->toBe(5000);

    // 3. Shift 3 closes balanced (0 variance) -> NO variance record created
    $shiftBalanced = openVarTestShift($staff, 10000);
    app(CloseShift::class)->execute(
        user: $staff,
        shift: $shiftBalanced,
        countedCashPerMethod: ['cash' => 10000]
    );
    expect(StaffShiftVariance::where('shift_id', $shiftBalanced->id)->exists())->toBeFalse();

    // Staff account outstanding summary reflects both unsettled variances
    $summary = $staff->outstandingVarianceSummary();
    expect($summary['open_count'])->toBe(2)
        ->and($summary['shortage_santim'])->toBe(5000)
        ->and($summary['surplus_santim'])->toBe(2000)
        ->and($summary['net_signed_santim'])->toBe(-3000);

    expect(AuditLog::where('action', 'shift.variance.recorded')->count())->toBe(2);

    // Shift summary page shows unsettled warning banner
    $this->actingAs($staff)
        ->get(route('shifts.summary', $shiftShort))
        ->assertOk()
        ->assertSee('UNSETTLED OUTSTANDING BALANCE')
        ->assertSee('50.00 ETB');
});

it('supports partial and full authorized settlements, maintains audit trail, and rejects over-settlement', function () {
    $staff = ps();
    $owner = owner();
    $manager = pm();

    $shift = openVarTestShift($staff, 10000);
    addVarCashSale($shift, 5000);
    app(CloseShift::class)->execute($staff, $shift, ['cash' => 10000], 'Drawer short by 50 ETB');

    $variance = StaffShiftVariance::where('shift_id', $shift->id)->firstOrFail();

    // 1. Partial settlement of 30.00 ETB by Pharmacy Manager
    $s1 = app(SettleShiftVariance::class)->execute(
        authorizer: $manager,
        variance: $variance,
        amountSantim: 3000,
        settlementMethod: StaffShiftVarianceSettlement::METHOD_CASH_REPAYMENT,
        notes: 'Cashier repaid 30 ETB cash into safe',
        referenceNo: 'RCPT-VAR-01',
        idempotencyKey: 'idem-var-1',
    );

    $variance->refresh();
    expect($variance->status)->toBe(StaffShiftVariance::STATUS_PARTIAL)
        ->and($variance->settled_amount)->toBe(3000)
        ->and($variance->remaining_amount)->toBe(2000)
        ->and($variance->settled_at)->toBeNull()
        ->and($s1->balance_before)->toBe(5000)
        ->and($s1->balance_after)->toBe(2000);

    // Cannot over-settle remaining 20.00 ETB
    expect(fn () => app(SettleShiftVariance::class)->execute(
        authorizer: $owner,
        variance: $variance,
        amountSantim: 2500,
        settlementMethod: StaffShiftVarianceSettlement::METHOD_PAYROLL_DEDUCTION,
        notes: 'Overpayment test'
    ))->toThrow(InvalidArgumentException::class);

    // 2. Final settlement of remaining 20.00 ETB by Owner
    $s2 = app(SettleShiftVariance::class)->execute(
        authorizer: $owner,
        variance: $variance,
        amountSantim: 2000,
        settlementMethod: StaffShiftVarianceSettlement::METHOD_PAYROLL_DEDUCTION,
        notes: 'Remaining 20 ETB deducted via payroll',
        referenceNo: 'PAY-DEC-2026',
        idempotencyKey: 'idem-var-2',
    );

    $variance->refresh();
    expect($variance->status)->toBe(StaffShiftVariance::STATUS_SETTLED)
        ->and($variance->settled_amount)->toBe(5000)
        ->and($variance->remaining_amount)->toBe(0)
        ->and($variance->settled_by)->toBe($owner->id)
        ->and($variance->settled_at)->not->toBeNull()
        ->and($s2->balance_before)->toBe(2000)
        ->and($s2->balance_after)->toBe(0);

    // Outstanding balance on staff account is now 0
    expect($staff->outstandingVarianceSummary()['open_count'])->toBe(0)
        ->and($staff->outstandingVarianceSummary()['shortage_santim'])->toBe(0);

    // Audit trail contains both partial and full settlement events
    expect(AuditLog::where('action', 'shift.variance.partially_settled')->count())->toBe(1)
        ->and(AuditLog::where('action', 'shift.variance.settled')->count())->toBe(1);

    // Shift summary now displays SETTLED banner
    $this->actingAs($owner)
        ->get(route('shifts.summary', $shift))
        ->assertOk()
        ->assertSee('SETTLED');

    // Settling again throws RuntimeException
    expect(fn () => app(SettleShiftVariance::class)->execute(
        authorizer: $owner,
        variance: $variance->fresh(),
        amountSantim: 100,
        settlementMethod: StaffShiftVarianceSettlement::METHOD_CASH_REPAYMENT,
        notes: 'Double settle attempt'
    ))->toThrow(RuntimeException::class);
});

it('prevents duplicate variance records, duplicate idempotent settlements, unauthorized roles, and record tampering', function () {
    $staff = ps();
    $manager = pm();
    $owner = owner();
    $sysadmin = sa();

    // Pharmacy Manager closes own shift with shortage
    $pmShift = openVarTestShift($manager, 10000);
    app(CloseShift::class)->execute($manager, $pmShift, ['cash' => 8000], 'PM drawer short 20 ETB');
    $pmVariance = StaffShiftVariance::where('shift_id', $pmShift->id)->firstOrFail();

    // Staff shift with surplus
    $staffShift = openVarTestShift($staff, 10000);
    app(CloseShift::class)->execute($staff, $staffShift, ['cash' => 11500], 'Extra 15 ETB');
    $staffVariance = StaffShiftVariance::where('shift_id', $staffShift->id)->firstOrFail();

    // 1. Staff cannot settle variances
    expect(fn () => app(SettleShiftVariance::class)->execute(
        authorizer: $staff,
        variance: $staffVariance,
        amountSantim: 1500,
        settlementMethod: StaffShiftVarianceSettlement::METHOD_SURPLUS_DEPOSIT,
        notes: 'Self settlement attempt'
    ))->toThrow(AuthorizationException::class);

    // 2. Pharmacy Manager cannot self-settle their own variance (Owner required)
    expect(fn () => app(SettleShiftVariance::class)->execute(
        authorizer: $manager,
        variance: $pmVariance,
        amountSantim: 2000,
        settlementMethod: StaffShiftVarianceSettlement::METHOD_CASH_REPAYMENT,
        notes: 'PM self settle'
    ))->toThrow(AuthorizationException::class);

    // 3. System Admin cannot access /shifts/variances
    $this->actingAs($sysadmin)->get(route('shifts.variances'))->assertForbidden();

    // 4. Duplicate shift_id variance fails at DB unique constraint
    expect(fn () => StaffShiftVariance::create([
        'shift_id' => $staffShift->id,
        'user_id' => $staff->id,
        'recorded_by' => $staff->id,
        'variance_type' => StaffShiftVariance::TYPE_SURPLUS,
        'expected_total' => 10000,
        'counted_total' => 11500,
        'signed_variance' => 1500,
        'cash_variance' => 1500,
        'original_amount' => 1500,
        'settled_amount' => 0,
        'remaining_amount' => 1500,
        'status' => StaffShiftVariance::STATUS_OPEN,
        'reason' => 'Duplicate test',
        'closed_at' => now(),
    ]))->toThrow(QueryException::class);

    // 5. Idempotency key deduplicates repeated settlement submission
    $first = app(SettleShiftVariance::class)->execute(
        authorizer: $owner,
        variance: $staffVariance,
        amountSantim: 1000,
        settlementMethod: StaffShiftVarianceSettlement::METHOD_SURPLUS_DEPOSIT,
        notes: 'Deposited 10 ETB surplus',
        idempotencyKey: 'repeat-key-99'
    );
    $second = app(SettleShiftVariance::class)->execute(
        authorizer: $owner,
        variance: $staffVariance->fresh(),
        amountSantim: 1000,
        settlementMethod: StaffShiftVarianceSettlement::METHOD_SURPLUS_DEPOSIT,
        notes: 'Deposited 10 ETB surplus',
        idempotencyKey: 'repeat-key-99'
    );
    expect($second->id)->toBe($first->id)
        ->and($staffVariance->fresh()->remaining_amount)->toBe(500);

    // 6. Immutability guards prevent tampering or deletion
    expect(fn () => $staffVariance->fresh()->update(['original_amount' => 1]))->toThrow(RuntimeException::class);
    expect(fn () => $staffVariance->fresh()->delete())->toThrow(RuntimeException::class);
    expect(fn () => $first->update(['amount' => 9999]))->toThrow(RuntimeException::class);
    expect(fn () => $first->delete())->toThrow(RuntimeException::class);
});

it('renders Shift Cash Variances Livewire UI for Owner/Manager and settles via modal cleanly', function () {
    $staff = ps(['name' => 'Abebe Cashier']);
    $owner = owner();

    $shift = openVarTestShift($staff, 10000);
    app(CloseShift::class)->execute($staff, $shift, ['cash' => 7500], 'Short 25 ETB');
    $variance = StaffShiftVariance::where('shift_id', $shift->id)->firstOrFail();

    // Staff sees only their own record and no Settle button
    Livewire::actingAs($staff)
        ->test(ShiftsVariances::class)
        ->assertStatus(200)
        ->assertSee('Shift #'.$shift->id)
        ->assertSee('25.00 ETB')
        ->assertDontSeeHtml('openSettleModal');

    // Owner opens settle modal, submits 25.00 ETB cash repayment, and inspects audit history
    Livewire::actingAs($owner)
        ->test(ShiftsVariances::class)
        ->assertStatus(200)
        ->assertSee('Abebe Cashier')
        ->call('openSettleModal', $variance->id)
        ->assertSet('settleVarianceId', $variance->id)
        ->set('settlementAmount', '25.00')
        ->set('settlementMethod', StaffShiftVarianceSettlement::METHOD_CASH_REPAYMENT)
        ->set('referenceNo', 'SAFE-101')
        ->set('settlementNotes', 'Verified repayment into safe')
        ->call('submitSettlement')
        ->assertHasNoErrors();

    expect($variance->fresh()->status)->toBe(StaffShiftVariance::STATUS_SETTLED)
        ->and($variance->fresh()->remaining_amount)->toBe(0);

    Livewire::actingAs($owner)
        ->test(ShiftsVariances::class)
        ->set('statusFilter', 'settled')
        ->call('openHistoryModal', $variance->id)
        ->assertSee('Verified repayment into safe')
        ->assertSee('SAFE-101')
        ->assertSee('VAR-SET-')
        ->call('closeHistoryModal')
        ->call('openStaffHistoryModal', $staff->id)
        ->assertSee('Complete Shift Variance History')
        ->assertSee('Short 25 ETB');
});

it('tracks authorized management adjustment status, preserves original record, and supports staff, shift, date range, and status filters', function () {
    $staffA = ps(['name' => 'Staff Alpha', 'username' => 'alpha01']);
    $staffB = ps(['name' => 'Staff Beta', 'username' => 'beta02']);
    $owner = owner();

    // Shift A: Adjusted with authorization
    $shiftA = openVarTestShift($staffA, 10000);
    app(CloseShift::class)->execute($staffA, $shiftA, ['cash' => 9000], 'Damaged 10 ETB note');
    $varA = StaffShiftVariance::where('shift_id', $shiftA->id)->firstOrFail();

    $settlement = app(SettleShiftVariance::class)->execute(
        authorizer: $owner,
        variance: $varA,
        amountSantim: 1000,
        settlementMethod: StaffShiftVarianceSettlement::METHOD_MANAGEMENT_ADJUSTMENT,
        notes: 'Authorized write-off for torn note',
        referenceNo: 'ADJ-2026-01',
    );

    $varA->refresh();
    expect($varA->status)->toBe(StaffShiftVariance::STATUS_ADJUSTED)
        ->and($varA->statusLabel())->toBe('Adjusted (Authorized)')
        ->and($varA->original_amount)->toBe(1000)
        ->and($varA->expected_cash)->toBe(10000)
        ->and($varA->counted_cash)->toBe(9000)
        ->and($varA->reason)->toBe('Damaged 10 ETB note')
        ->and($varA->remaining_amount)->toBe(0)
        ->and($settlement->audit_reference)->toStartWith('VAR-SET-')
        ->and(AuditLog::where('action', 'shift.variance.adjusted')->count())->toBe(1);

    // Shift B: Open shortage for Staff Beta
    $shiftB = openVarTestShift($staffB, 10000);
    app(CloseShift::class)->execute($staffB, $shiftB, ['cash' => 8500], 'Short 15 ETB');

    // Filter by staff, shift, date range, and status
    Livewire::actingAs($owner)
        ->test(ShiftsVariances::class)
        ->set('statusFilter', StaffShiftVariance::STATUS_ADJUSTED)
        ->assertViewHas('variances', fn ($v) => $v->total() === 1 && $v->first()->shift_id === $shiftA->id)
        ->set('statusFilter', StaffShiftVariance::STATUS_OPEN)
        ->assertViewHas('variances', fn ($v) => $v->total() === 1 && $v->first()->shift_id === $shiftB->id)
        ->set('statusFilter', '')
        ->set('staffUserId', (string) $staffA->id)
        ->assertViewHas('variances', fn ($v) => $v->total() === 1 && $v->first()->shift_id === $shiftA->id)
        ->set('staffUserId', '')
        ->set('shiftFilter', (string) $shiftB->id)
        ->assertViewHas('variances', fn ($v) => $v->total() === 1 && $v->first()->shift_id === $shiftB->id)
        ->set('shiftFilter', '')
        ->set('dateFrom', now()->addDays(2)->toDateString())
        ->assertViewHas('variances', fn ($v) => $v->total() === 0);
});
