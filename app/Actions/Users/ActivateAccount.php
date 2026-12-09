<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\AuditLogger;
use App\Support\LoginThrottle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Activates a deactivated or locked account (for example after 5 failed password attempts).
 * Authorized for System Admin, Pharmacy Manager, and Owner.
 */
class ActivateAccount
{
    public function execute(User $actor, User $target, string $reason): User
    {
        Gate::forUser($actor)->authorize('users.activate');

        if ($actor->id === $target->id) {
            throw ValidationException::withMessages(['target' => __('users.error.self')]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => __('users.error.reason')]);
        }

        if (in_array($target->account_status, [User::STATUS_PENDING, User::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages(['target' => __('users.error.pending_or_rejected')]);
        }

        if ($target->is_active && $target->account_status === User::STATUS_ACTIVE && ! $target->isLocked()) {
            throw ValidationException::withMessages(['target' => __('users.error.not_deactivated')]);
        }

        DB::transaction(function () use ($actor, $target, $reason) {
            $fresh = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            $old = [
                'is_active' => (bool) $fresh->is_active,
                'account_status' => $fresh->account_status,
                'locked_at' => $fresh->locked_at?->toIso8601String(),
                'failed_login_attempts' => (int) $fresh->failed_login_attempts,
            ];

            $new = [
                'is_active' => true,
                'account_status' => User::STATUS_ACTIVE,
                'locked_at' => null,
                'failed_login_attempts' => 0,
            ];

            $fresh->forceFill($new)->save();

            AuditLogger::record('user.account.activated', $fresh, $old, $new, [
                'reason' => trim($reason),
                'target_username' => $fresh->username,
            ], $actor);
        });

        LoginThrottle::clearForUser($target);

        return $target->refresh();
    }
}
