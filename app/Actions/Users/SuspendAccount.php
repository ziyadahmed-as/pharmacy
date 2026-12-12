<?php

namespace App\Actions\Users;

use App\Enums\Role as RoleEnum;
use App\Models\User;
use App\Models\UserAccountStatusHistory;
use App\Services\AuditLogger;
use App\Services\EndUserSessions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Suspend a user account for a specified duration or indefinitely.
 *
 * The actor must hold the `users.manage` permission. The target is locked out
 * immediately: their sessions are terminated and their account_status is set to
 * `suspended`. An optional ISO-8601 date string ($until) records the automatic
 * lift date as `expires_at`; callers must separately schedule the unsuspend.
 *
 * @uc UC-35 @fr FR-8.1 @ac AC-28
 * Audit: user.account.suspended
 */
class SuspendAccount
{
    public function __construct(private EndUserSessions $endSessions) {}

    /**
     * Suspend $target.
     *
     * @param  string       $reason  Human-readable suspension reason (required, non-empty).
     * @param  string|null  $until   Optional ISO-8601 date string; if supplied, written to expires_at.
     *
     * @throws ValidationException
     */
    public function execute(User $actor, User $target, string $reason, ?string $until = null): User
    {
        Gate::forUser($actor)->authorize('users.manage');

        // ------------------------------------------------------------------ validation
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('users.error.reason')]);
        }

        if ($actor->id === $target->id) {
            throw ValidationException::withMessages(['target' => __('users.error.self')]);
        }

        if ($target->isSuspended()) {
            throw ValidationException::withMessages(['target' => __('users.error.already_suspended')]);
        }

        // Guard: cannot suspend the last active system_admin.
        if ($target->hasRole(RoleEnum::SystemAdmin)) {
            $remainingAdmins = User::where('account_status', User::STATUS_ACTIVE)
                ->where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->where('slug', RoleEnum::SystemAdmin->value))
                ->where('id', '!=', $target->id)
                ->count();

            if ($remainingAdmins === 0) {
                throw ValidationException::withMessages([
                    'target' => __('users.error.last_admin'),
                ]);
            }
        }

        // ------------------------------------------------------------------ transaction
        DB::transaction(function () use ($actor, $target, $reason, $until) {
            /** @var User $fresh */
            $fresh = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            $old = [
                'account_status'   => $fresh->account_status,
                'is_active'        => (bool) $fresh->is_active,
                'suspended_at'     => $fresh->suspended_at?->toIso8601String(),
                'suspended_by'     => $fresh->suspended_by,
                'suspension_reason'=> $fresh->suspension_reason,
                'expires_at'       => $fresh->expires_at?->toIso8601String(),
            ];

            $previousStatus = $fresh->account_status;

            $fill = [
                'account_status'    => User::STATUS_SUSPENDED,
                'is_active'         => false,
                'suspended_at'      => now(),
                'suspended_by'      => $actor->id,
                'suspension_reason' => $reason,
            ];

            if ($until !== null && trim($until) !== '') {
                $fill['expires_at'] = $until;
            }

            $fresh->forceFill($fill)->save();

            // Terminate any open browser sessions immediately.
            ($this->endSessions)($fresh);

            $new = [
                'account_status'    => User::STATUS_SUSPENDED,
                'is_active'         => false,
                'suspended_at'      => $fresh->suspended_at?->toIso8601String(),
                'suspended_by'      => $actor->id,
                'suspension_reason' => $reason,
                'expires_at'        => isset($fill['expires_at']) ? $until : $old['expires_at'],
            ];

            if (Schema::hasTable('user_account_status_history')) {
                UserAccountStatusHistory::create([
                    'user_id'             => $fresh->id,
                    'previous_status'     => $previousStatus,
                    'new_status'          => User::STATUS_SUSPENDED,
                    'reason'              => $reason,
                    'actor_id'            => $actor->id,
                    'approval_request_id' => null,
                    'created_at'          => now(),
                ]);
            }

            AuditLogger::record(
                'user.account.suspended',
                $fresh,
                $old,
                $new,
                [
                    'reason'          => $reason,
                    'target_username' => $fresh->username,
                    'until'           => $until,
                ],
                $actor,
            );

            // Reflect changes on the original instance so the caller gets the
            // fresh state without a second query below.
            $target->setRawAttributes($fresh->getAttributes());
        });

        return $target->refresh();
    }
}
