<?php

namespace App\Reports\Definitions\Consolidated\Audit;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\Audit\ApprovalsLogReport;
use App\Reports\Definitions\BaseConsolidatedReport;

/**
 * Consolidated Report 14: Approvals, Refunds & Stock Adjustment Audit
 *
 * Wraps: approvals_log
 * (audit_refunds and audit_adjustments are surfaced via returns_refunds_voids
 *  and stock_movements_adjustments respectively; approvals_log is the primary here)
 */
class ApprovalsGovernanceAuditReport extends BaseConsolidatedReport
{
    public function key(): string { return 'approvals_governance_audit'; }

    public function name(): string
    {
        return __('reports.approvals_governance_audit_name', [], 'en') ?: 'Approvals, Governance & Audit Log';
    }

    public function category(): string { return 'audit'; }

    public function description(): string
    {
        return __('reports.approvals_governance_audit_desc', [], 'en')
            ?: 'Maker-checker approval decisions, turnaround times, and dual-control governance records.';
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
            'approvals_log' => new ApprovalsLogReport,
        ];
    }
}
