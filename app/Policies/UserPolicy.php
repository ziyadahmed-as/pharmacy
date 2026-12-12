<?php

namespace App\Policies;

use App\Enums\Role as RoleEnum;
use App\Models\User;

/**
 * Authorization rules for managing User accounts.
 *
 * Owner   → may manage any user (all roles).
 * Manager → may only manage pharmacy_staff accounts.
 *           May NOT promote users to Owner or Manager roles.
 *           May NOT edit Owner or Manager accounts.
 *
 * The System Administrator role is a technical maintenance role and is
 * deliberately excluded from business-level user management.
 *
 * These rules are enforced server-side regardless of UI visibility.
 */
class UserPolicy
{
    /**
     * Can the actor view the user list at all?
     */
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('users.view');
    }

    /**
     * Can the actor view a specific user's profile?
     * Owner can see everyone. Manager can see staff. Staff can see themselves.
     */
    public function view(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return true;
        }

        if (! $actor->hasPermission('users.view')) {
            return false;
        }

        if ($actor->hasPermission('users.manage.all')) {
            return true; // Owner
        }

        // PM: can only view pharmacy_staff accounts
        return $this->targetIsStaffOnly($target);
    }

    /**
     * Can the actor create a new user?
     */
    public function create(User $actor): bool
    {
        return $actor->hasPermission('users.manage');
    }

    /**
     * Can the actor update (edit) the target user?
     */
    public function update(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false; // use the security/profile page for own account
        }

        if (! $actor->hasPermission('users.manage')) {
            return false;
        }

        // Owner can update any non-SA account
        if ($actor->hasPermission('users.manage.all')) {
            return ! $target->hasRole(RoleEnum::SystemAdmin);
        }

        // PM can only update pharmacy_staff accounts
        return $this->targetIsStaffOnly($target);
    }

    /**
     * Can the actor assign the given role(s) to a target?
     * Returns false if the assignment would privilege-escalate.
     *
     * @param  list<string>  $newRoles   slugs being requested
     */
    public function assignRoles(User $actor, User $target, array $newRoles): bool
    {
        if (! $this->update($actor, $target)) {
            return false;
        }

        // Nobody may assign system_admin through user management
        if (in_array(RoleEnum::SystemAdmin->value, $newRoles, true)) {
            return false;
        }

        // PM cannot assign owner or manager roles
        if (! $actor->hasPermission('users.manage.all')) {
            $forbidden = [RoleEnum::Owner->value, RoleEnum::PharmacyManager->value];
            foreach ($newRoles as $role) {
                if (in_array($role, $forbidden, true)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Can the actor delete / soft-delete the target?
     */
    public function delete(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        if ($target->username === 'system') {
            return false;
        }

        if (! $actor->hasPermission('users.manage')) {
            return false;
        }

        if ($actor->hasPermission('users.manage.all')) {
            return ! $target->hasRole(RoleEnum::SystemAdmin);
        }

        return $this->targetIsStaffOnly($target);
    }

    /**
     * Can the actor manage this user's documents (upload, verify, delete)?
     */
    public function manageDocuments(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * True when the target holds only the pharmacy_staff role (no higher roles).
     */
    private function targetIsStaffOnly(User $target): bool
    {
        $roles = $target->roles->pluck('slug')->all();

        if (empty($roles)) {
            return true; // accounts with no role are safe for PM to manage
        }

        $elevated = [
            RoleEnum::Owner->value,
            RoleEnum::PharmacyManager->value,
            RoleEnum::SystemAdmin->value,
        ];

        foreach ($roles as $slug) {
            if (in_array($slug, $elevated, true)) {
                return false;
            }
        }

        return true;
    }
}
