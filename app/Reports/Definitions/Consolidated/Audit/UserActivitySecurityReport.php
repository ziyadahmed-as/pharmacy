<?php

namespace App\Reports\Definitions\Consolidated\Audit;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\Audit\AuditUserActivityReport;
use App\Reports\Definitions\BaseConsolidatedReport;

/**
 * Consolidated Report 13: User Activity & Security Audit
 *
 * Wraps: audit_user_activity
 */
class UserActivitySecurityReport extends BaseConsolidatedReport
{
    public function key(): string { return 'user_activity_security'; }

    public function name(): string
    {
        return __('reports.user_activity_security_name', [], 'en') ?: 'User Activity & Security Audit';
    }

    public function category(): string { return 'audit'; }

    public function description(): string
    {
        return __('reports.user_activity_security_desc', [], 'en')
            ?: 'Login and authentication events, user activity history, security events, and sensitive action records.';
    }

    public function canView(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }
        return $user->hasRole(Role::Owner) || $user->hasRole(Role::PharmacyManager);
    }

    public function constituents(): array
    {
        return [
            'audit_user_activity' => new AuditUserActivityReport,
        ];
    }
}
