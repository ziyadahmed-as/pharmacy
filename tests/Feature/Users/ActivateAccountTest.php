<?php

use App\Actions\Users\ActivateAccount;
use App\Livewire\Auth\Login;
use App\Livewire\Users\Index;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * Verifies 5-attempt login rate limiting + automatic account deactivation,
 * and reactivation by System Admin, Pharmacy Manager, and Owner.
 */
beforeEach(fn () => seedRoles());

it('rate limits and deactivates an account after 5 wrong passwords and keeps it deactivated past lockout window', function () {
    $admin = sa(['username' => 'sec_admin']);
    $mgr = pm(['username' => 'sec_pm']);
    $own = owner(['username' => 'sec_owner']);
    $user = ps(['username' => 'cashier5', 'password' => 'Correct-Horse-1']);

    DB::table('sessions')->insert([
        'id' => 'open-cashier5',
        'user_id' => $user->id,
        'payload' => '',
        'last_activity' => time(),
    ]);

    foreach (range(1, 5) as $attempt) {
        Livewire::test(Login::class)
            ->set('username', 'cashier5')
            ->set('password', 'Wrong-Pass-'.$attempt)
            ->call('login')
            ->assertHasErrors('username')
            ->assertNoRedirect();
    }

    $user->refresh();
    expect($user->is_active)->toBeFalse()
        ->and($user->account_status)->toBe(User::STATUS_DEACTIVATED)
        ->and($user->status)->toBe('deactivated')
        ->and($user->locked_at)->not->toBeNull()
        ->and($user->failed_login_attempts)->toBe(5);

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
    expect(AuditLog::where('action', 'user.account.deactivated')->where('auditable_id', (string) $user->id)->exists())->toBeTrue();
    expect(DB::table('notifications')->whereIn('notifiable_id', [$admin->id, $mgr->id, $own->id])->where('type', 'user.account.deactivated')->count())->toBe(3);

    // 6th attempt hits the 5-attempt rate limit
    $sixthError = Livewire::test(Login::class)
        ->set('username', 'cashier5')
        ->set('password', 'Correct-Horse-1')
        ->call('login')
        ->errors()
        ->first('username');

    expect($sixthError)->toContain('Too many attempts');
    $this->assertGuest();

    // Even after 20 minutes (past both 5-minute rate limit and 15-minute lockout window),
    // the deactivated account cannot sign in until activated.
    Carbon::setTestNow(now()->addMinutes(20));

    Livewire::test(Login::class)
        ->set('username', 'cashier5')
        ->set('password', 'Correct-Horse-1')
        ->call('login')
        ->assertHasErrors('username')
        ->assertNoRedirect();
    $this->assertGuest();
});

it('allows System Admin, Pharmacy Manager, and Owner to activate a deactivated account so the user can sign in again', function (string $roleFactory) {
    $actor = match ($roleFactory) {
        'sa' => sa(),
        'pm' => pm(),
        'owner' => owner(),
    };
    $target = ps(['username' => 'staff_'.$roleFactory, 'password' => 'Correct-Horse-1']);

    foreach (range(1, 5) as $attempt) {
        Livewire::test(Login::class)
            ->set('username', $target->username)
            ->set('password', 'Wrong-Pass')
            ->call('login');
    }

    expect($target->refresh()->is_active)->toBeFalse();

    // Confirm rate limit is active right after 5 failures
    $throttled = Livewire::test(Login::class)
        ->set('username', $target->username)
        ->set('password', 'Correct-Horse-1')
        ->call('login')
        ->errors()
        ->first('username');
    expect($throttled)->toContain('Too many attempts');

    // Actor (SA, PM, or Owner) activates the account via Users screen
    actAs($actor);
    $this->get('/users')->assertOk()->assertSee($target->username);

    Livewire::test(Index::class)
        ->call('open', 'activate', $target->id)
        ->set('reason', 'Identity verified in person after 5 failed logins')
        ->call('activate')
        ->assertHasNoErrors();

    $target->refresh();
    expect($target->is_active)->toBeTrue()
        ->and($target->account_status)->toBe(User::STATUS_ACTIVE)
        ->and($target->locked_at)->toBeNull()
        ->and($target->failed_login_attempts)->toBe(0);

    $audit = AuditLog::where('action', 'user.account.activated')
        ->where('auditable_id', (string) $target->id)
        ->latest('id')
        ->first();
    expect($audit)->not->toBeNull()
        ->and($audit->user_id)->toBe($actor->id);

    // Log out actor and verify the reactivated user can immediately sign in
    auth()->logout();
    Livewire::test(Login::class)
        ->set('username', $target->username)
        ->set('password', 'Correct-Horse-1')
        ->call('login')
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($target);
})->with(['sa', 'pm', 'owner']);

it('forbids pharmacy staff from activating accounts and blocks self, blank-reason, and pending account activation', function () {
    $staffActor = ps(['username' => 'helper_ps']);
    $deactivated = ps(['username' => 'locked_ps', 'is_active' => false, 'account_status' => User::STATUS_DEACTIVATED, 'locked_at' => now()]);
    $pending = ps(['username' => 'pending_ps', 'is_active' => false, 'account_status' => User::STATUS_PENDING]);

    expect(fn () => app(ActivateAccount::class)->execute($staffActor, $deactivated, 'Trying to activate'))
        ->toThrow(AuthorizationException::class);

    actAs($staffActor);
    Livewire::test(Index::class)->assertForbidden();

    $mgr = pm();
    expect(fn () => app(ActivateAccount::class)->execute($mgr, $mgr, 'Self'))->toThrow(ValidationException::class);
    expect(fn () => app(ActivateAccount::class)->execute($mgr, $deactivated, '   '))->toThrow(ValidationException::class);
    expect(fn () => app(ActivateAccount::class)->execute($mgr, $pending, 'Bypass approval'))->toThrow(ValidationException::class);

    expect($deactivated->refresh()->is_active)->toBeFalse()
        ->and($pending->refresh()->is_active)->toBeFalse();
});
