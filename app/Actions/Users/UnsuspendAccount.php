<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Models\UserAccountStatusHistory;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Lift the suspension from a user account, returning it to active status.
 *
 * Requires the `users.manage` permission. Only accounts that are currently
 * suspended may be unsuspended; any other account state is rejected with a
 * ValidationException.
 *
 * @uc UC-35 @fr FR-8.1 @ac AC-28
 * Audit: user.account.unsuspended
 */
class UnsuspendAccount
{
    /**
     * Unsuspend $target, recording the reason and the actor.
     *
     * @throws ValidationException
     */
    public function execute(User $actor, User $target, string $reason): User
    {
        Gate::forUser($actor)->authorize('users.manage');

        // ------------------------------------------------------------------ validation
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('users.error.reason')]);
        }

        if (! $target->isSuspended()) {
            throw ValidationException::withMessages(['target' => __('users.error.not_suspended')]);
        }

        // ------------------------------------------------------------------ transaction
        DB::transaction(function () use ($actor, $target, $reason) {
            /** @var User $fresh */
            $fresh = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            // Re-check inside the lock.
            if (! $fresh->isSuspended()) {
                throw ValidationException::withMessages(['target' => __('users.error.not_suspended')]);
            }

            $old = [
                'account_status'    => $fresh->account_status,
                'is_active'         => (bool) $fresh->is_active,
                'suspended_at'      => $fresh->suspended_at?->toIso8601String(),
                'suspended_by'      => $fresh->suspended_by,
                'suspension_reason' => $fresh->suspension_reason,
            ];

            $previousStatus = $fresh->account_status;

            $new = [
                'account_status'    => User::STATUS_ACTIVE,
                'is_active'         => true,
                'suspended_at'      => null,
                'suspended_by'      => null,
                'suspension_reason' => null,
            ];

            $fresh->forceFill($new)->save();

            if (Schema::hasTable('user_account_status_history')) {
                UserAccountStatusHistory::create([
                    'user_id'             => $fresh->id,
                    'previous_status'     => $previousStatus,
                    'new_status'          => User::STATUS_ACTIVE,
                    'reason'              => $reason,
                    'actor_id'            => $actor->id,
                    'approval_request_id' => null,
                    'created_at'          => now(),
                ]);
            }

            AuditLogger::record(
                'user.account.unsuspended',
                $fresh,
                $old,
                $new,
                [
                    'reason'          => $reason,
                    'target_username' => $fresh->username,
                ],
                $actor,
            );

            $target->setRawAttributes($fresh->getAttributes());
        });

        return $target->refresh();
    }
}
