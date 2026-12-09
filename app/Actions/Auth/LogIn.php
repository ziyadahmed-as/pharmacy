<?php

namespace App\Actions\Auth;

use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EndUserSessions;
use App\Services\Notifier;
use App\Support\LoginThrottle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Authenticates by username and password. Refuses deactivated, pending and locked
 * users, counts failures and locks/deactivates at the configured threshold (default 5).
 * The error text never reveals whether the username exists.
 *
 * @uc UC-33 @fr FR-8.1,FR-8.4,FR-8.6 @ac AC-18,AC-32
 * Audit: auth.login.success|failed|locked (success is written by CompleteLogin)
 */
class LogIn
{
    public function __construct(
        private CompleteLogin $complete,
        private EndUserSessions $endSessions,
    ) {}

    /**
     * @return array{status: 'authenticated'|'mfa_required', user: User, redirect: string}
     *
     * @throws ValidationException
     */
    public function execute(string $username, string $password, bool $remember = false): array
    {
        $generic = ValidationException::withMessages(['username' => __('auth.failed')]);

        $user = User::where('username', $username)
            ->orWhere('email', $username)
            ->first();

        if (! $user) {
            AuditLogger::record('auth.login.failed', null, [], [], ['attempted_username' => $username, 'reason' => 'unknown_user']);
            // Burn comparable time so the response does not betray existence.
            Hash::check($password, '$2y$12$pxkzfeKixJKnM26EDJmDB.Xtv2qzl.ZNtS4pkJ44ufz1eGZks8L3q');
            throw $generic;
        }

        if (! Hash::check($password, $user->password)) {
            $this->recordFailure($user);
            throw $generic;
        }

        // Timed unlock check
        if ($user->locked_at !== null) {
            $lockoutMinutes = (int) setting('security.lockout_minutes', 15);
            if ($lockoutMinutes > 0 && $user->locked_at->copy()->addMinutes($lockoutMinutes)->isPast()) {
                $user->forceFill([
                    'locked_at' => null,
                    'failed_login_attempts' => 0,
                ])->save();
                AuditLogger::record('auth.user.unlocked', $user, [], ['unlocked_by' => 'timed_lockout'], ['lockout_minutes' => $lockoutMinutes], $user);
            }
        }

        if ($user->isLocked()) {
            AuditLogger::record('auth.login.failed', $user, [], [], ['reason' => 'locked'], $user);
            throw $generic;
        }

        if (! $user->is_active || $user->account_status !== User::STATUS_ACTIVE) {
            $reason = $user->account_status === User::STATUS_PENDING ? 'pending_approval' : 'deactivated';
            AuditLogger::record('auth.login.failed', $user, [], [], ['reason' => $reason], $user);
            throw $generic;
        }

        $user->forceFill(['failed_login_attempts' => 0])->save();

        if (config('pms.two_factor_enabled', true) && $user->requiresMfa()) {
            session()->put('login.mfa_user_id', $user->id);
            session()->put('login.remember', $remember);
            AuditLogger::record('auth.mfa.prompted', $user, [], [], [], $user);

            return ['status' => 'mfa_required', 'user' => $user, 'redirect' => route('two-factor.login')];
        }

        return $this->complete->execute($user, $remember);
    }

    private function recordFailure(User $user): void
    {
        $threshold = LoginThrottle::maxAttempts();
        $deactivatedNow = false;
        $attempts = 0;

        DB::transaction(function () use ($user, $threshold, &$deactivatedNow, &$attempts) {
            $fresh = User::whereKey($user->id)->lockForUpdate()->first();
            $count = $fresh->failed_login_attempts + 1;
            $attempts = $count;
            $lock = $count >= $threshold;
            $wasActive = (bool) $fresh->is_active;

            $updates = [
                'failed_login_attempts' => $count,
                'locked_at' => $lock ? now() : $fresh->locked_at,
            ];

            if ($lock) {
                $updates['is_active'] = false;
                if ($fresh->account_status === User::STATUS_ACTIVE) {
                    $updates['account_status'] = User::STATUS_DEACTIVATED;
                }
            }

            $fresh->forceFill($updates)->save();

            if ($lock && $wasActive) {
                $deactivatedNow = true;
                ($this->endSessions)($fresh);
                AuditLogger::record(
                    'user.account.deactivated',
                    $fresh,
                    ['is_active' => true, 'account_status' => User::STATUS_ACTIVE],
                    ['is_active' => false, 'account_status' => $fresh->account_status],
                    ['reason' => 'too_many_failed_logins', 'failed_attempts' => $count, 'threshold' => $threshold],
                    $fresh
                );
            }

            AuditLogger::record(
                $lock ? 'auth.login.locked' : 'auth.login.failed',
                $fresh,
                [],
                [],
                ['reason' => 'bad_password', 'failed_attempts' => $count, 'threshold' => $threshold, 'deactivated' => $lock],
                $fresh
            );
        });

        if ($deactivatedNow) {
            Notifier::toRoles(
                [Role::SystemAdmin, Role::PharmacyManager, Role::Owner],
                'user.account.deactivated',
                [
                    'message_key' => 'users.notify.account_deactivated_failed_logins',
                    'message_params' => ['user' => $user->username, 'count' => $attempts],
                ],
                exceptUserId: $user->id
            );
        }
    }
}
