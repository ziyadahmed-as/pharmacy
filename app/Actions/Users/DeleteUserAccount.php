<?php

namespace App\Actions\Users;

use App\Enums\Role as RoleEnum;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EndUserSessions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Soft-delete a user account after checking for dependent records.
 *
 * Hard deletion is never performed when linked records exist. Even when no
 * dependencies are found, the action still soft-deletes by design – it
 * scrambles the username and nulls the email so those values are freed for
 * reuse. The underlying row is kept for audit-trail integrity.
 *
 * When $force is false and there are dependencies the action returns early with
 * a `safe_to_delete => false` report so the caller can present the dependency
 * list to the user before confirming.
 *
 * @uc UC-35 @fr FR-8.1,FR-8.9 @ac AC-28
 * Audit: user.account.soft_deleted
 */
class DeleteUserAccount
{
    public function __construct(private EndUserSessions $endSessions) {}

    /**
     * Attempt to soft-delete $target.
     *
     * @param  bool  $force  When true, proceed even if dependencies exist.
     *
     * @return array{safe_to_delete: bool, dependencies: array<string, int>, action_taken: string}
     *
     * @throws ValidationException
     */
    public function execute(User $actor, User $target, string $reason, bool $force = false): array
    {
        Gate::forUser($actor)->authorize('users.manage');

        // ------------------------------------------------------------------ hard guards
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('users.error.reason')]);
        }

        if ($actor->id === $target->id) {
            throw ValidationException::withMessages(['target' => __('users.error.self')]);
        }

        if ($target->username === 'system') {
            throw ValidationException::withMessages(['target' => __('users.error.cannot_delete_system_user')]);
        }

        // Cannot delete the last active system_admin.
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

        // ------------------------------------------------------------------ dependency scan
        $dependencies = $this->scanDependencies($target);

        if (! $force && ! empty($dependencies)) {
            return [
                'safe_to_delete' => false,
                'dependencies'   => $dependencies,
                'action_taken'   => 'blocked',
            ];
        }

        // ------------------------------------------------------------------ soft-delete
        DB::transaction(function () use ($actor, $target, $reason, $dependencies) {
            /** @var User $fresh */
            $fresh = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            $old = [
                'username'       => $fresh->username,
                'email'          => $fresh->email,
                'is_active'      => (bool) $fresh->is_active,
                'account_status' => $fresh->account_status,
            ];

            // Scramble username to free it for reuse, appending a deletion tag.
            $deletionTag  = '_[deleted_' . now()->format('Ymd_His') . ']';
            $safeUsername = mb_substr($fresh->username, 0, 50 - mb_strlen($deletionTag)) . $deletionTag;

            $fresh->forceFill([
                'is_active'      => false,
                'account_status' => User::STATUS_DEACTIVATED,
                'username'       => $safeUsername,
                'email'          => null,            // free the unique slot
            ])->save();

            // Terminate any open sessions immediately.
            ($this->endSessions)($fresh);

            $new = [
                'username'       => $safeUsername,
                'email'          => null,
                'is_active'      => false,
                'account_status' => User::STATUS_DEACTIVATED,
            ];

            AuditLogger::record(
                'user.account.soft_deleted',
                $fresh,
                $old,
                $new,
                [
                    'reason'       => $reason,
                    'dependencies' => $dependencies,
                ],
                $actor,
            );

            $target->setRawAttributes($fresh->getAttributes());
        });

        return [
            'safe_to_delete' => true,
            'dependencies'   => $dependencies,
            'action_taken'   => 'soft_deleted',
        ];
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Count associated records across all relevant tables and return only the
     * tables that have at least one linked row.
     *
     * @return array<string, int>
     */
    private function scanDependencies(User $target): array
    {
        $counts = [];

        // Sales created by or attributed to this user.
        if (Schema::hasTable('sales')) {
            $count = DB::table('sales')->where('user_id', $target->id)->count();
            if ($count > 0) {
                $counts['sales'] = $count;
            }
        }

        // Prescriptions where the user dispensed or created a record.
        if (Schema::hasTable('prescriptions')) {
            $columns = Schema::getColumnListing('prescriptions');
            $q       = DB::table('prescriptions');
            $orred   = false;

            if (in_array('dispensed_by', $columns, true)) {
                $q->where('dispensed_by', $target->id);
                $orred = true;
            }
            if (in_array('created_by', $columns, true)) {
                $method = $orred ? 'orWhere' : 'where';
                $q->{$method}('created_by', $target->id);
                $orred = true;
            }
            // Some schemas use user_id as a catch-all.
            if (! $orred && in_array('user_id', $columns, true)) {
                $q->where('user_id', $target->id);
            }

            if ($orred || in_array('user_id', $columns, true)) {
                $count = $q->count();
                if ($count > 0) {
                    $counts['prescriptions'] = $count;
                }
            }
        }

        // Approval requests where the user is an initiator or approver.
        if (Schema::hasTable('approval_requests')) {
            $columns = Schema::getColumnListing('approval_requests');
            $q       = DB::table('approval_requests');
            $orred   = false;

            if (in_array('initiator_id', $columns, true)) {
                $q->where('initiator_id', $target->id);
                $orred = true;
            }
            if (in_array('approver_id', $columns, true)) {
                $method = $orred ? 'orWhere' : 'where';
                $q->{$method}('approver_id', $target->id);
            }

            $count = $q->count();
            if ($count > 0) {
                $counts['approval_requests'] = $count;
            }
        }

        // Audit logs written by this user.
        if (Schema::hasTable('audit_logs')) {
            $count = DB::table('audit_logs')->where('user_id', $target->id)->count();
            if ($count > 0) {
                $counts['audit_logs'] = $count;
            }
        }

        // Stock movements attributed to this user.
        if (Schema::hasTable('stock_movements')) {
            $count = DB::table('stock_movements')->where('user_id', $target->id)->count();
            if ($count > 0) {
                $counts['stock_movements'] = $count;
            }
        }

        // Linked staff record (staff cannot be deleted; only account may be removed).
        if (Schema::hasTable('staff')) {
            $count = DB::table('staff')->where('user_id', $target->id)->count();
            if ($count > 0) {
                $counts['staff'] = $count;
            }
        }

        return $counts;
    }
}
