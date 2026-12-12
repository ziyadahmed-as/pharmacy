<?php

namespace App\Approvals;

use App\Enums\Role;
use App\Models\User;

/**
 * Routing rules of UC-34 step 4, shared by handlers so no handler reinvents them.
 */
final class ApprovalRouter
{
    /**
     * Default routing by the initiator's acting role:
     * PS -> PM, PM -> Owner, Owner -> PM (A2). SA requests are routed by their handler.
     *
     * @return list<Role>
     */
    public static function byInitiator(User $initiator): array
    {
        $roles = $initiator->roleEnums();
        $out = [];

        foreach ($roles as $role) {
            $out = array_merge($out, match ($role) {
                Role::PharmacyStaff => [Role::PharmacyManager],
                Role::PharmacyManager => [Role::Owner],
                Role::Owner => [Role::PharmacyManager],
                Role::SystemAdmin => [],
            });
        }

        return self::unique($out);
    }

    /**
     * Account and role changes: both Owner and PharmacyManager are eligible approvers.
     * The initiator is automatically excluded from deciding their own request by the
     * ApprovalRequest::scopeDecidableBy() scope, so this never allows self-approval.
     *
     * Escalation rules:
     * - Changes affecting an Owner account → only PM can approve (Owner can't approve
     *   changes to their own role tier).
     * - Changes affecting a PharmacyManager account → only Owner can approve.
     * - All other changes (pharmacy_staff, new accounts) → both Owner and PM eligible.
     *
     * @return list<Role>
     */
    public static function forAccountChange(?User $concerned, ?array $futureRoles = null): array
    {
        // Collect the roles involved — existing roles of the concerned user
        // plus any future roles being requested.
        $involvedRoles = $concerned ? $concerned->roleEnums() : [];
        foreach ($futureRoles ?? [] as $r) {
            $enum = $r instanceof Role ? $r : Role::tryFrom((string) $r);
            if ($enum) {
                $involvedRoles[] = $enum;
            }
        }
        $involvedValues = array_map(fn (Role $r) => $r->value, $involvedRoles);

        // Changes that touch Owner-level → only PM can decide (Owner can't approve
        // their own promotion / demotion).
        if (in_array(Role::Owner->value, $involvedValues, true)) {
            return [Role::PharmacyManager];
        }

        // Changes that touch PharmacyManager-level → only Owner can decide.
        if (in_array(Role::PharmacyManager->value, $involvedValues, true)) {
            return [Role::Owner];
        }

        // For all other changes (pharmacy_staff accounts, new accounts without
        // elevated roles) both Owner and PharmacyManager can approve.
        // The initiator is excluded by decidableBy(), ensuring no self-approval.
        return [Role::Owner, Role::PharmacyManager];
    }

    /** Settings and restore requests: PM or Owner. @return list<Role> */
    public static function managementEither(): array
    {
        return [Role::PharmacyManager, Role::Owner];
    }

    /** @param  list<Role>  $roles @return list<Role> */
    private static function unique(array $roles): array
    {
        $seen = [];
        foreach ($roles as $r) {
            $seen[$r->value] = $r;
        }

        return array_values($seen);
    }
}
