<?php

namespace App\Reports\Definitions\Consolidated\Sales;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\Audit\AuditRefundsReport;
use App\Reports\Definitions\Audit\AuditVoidsReport;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Sales\SalesReturnsRefundsReport;

/**
 * Consolidated Report 4: Returns, Refunds & Voided Sales
 *
 * Merges: sales_returns_refunds + audit_voids + audit_refunds
 */
class ReturnsRefundsVoidsReport extends BaseConsolidatedReport
{
    public function key(): string { return 'returns_refunds_voids'; }

    public function name(): string
    {
        return __('reports.returns_refunds_voids_name', [], 'en') ?: 'Returns, Refunds & Voided Sales';
    }

    public function category(): string { return 'sales'; }

    public function description(): string
    {
        return __('reports.returns_refunds_voids_desc', [], 'en')
            ?: 'Customer returns, refund amounts, voided transactions, authorization details, reasons, and responsible users.';
    }

    public function canView(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }
        return $user->hasAnyRole([Role::Owner, Role::PharmacyManager, Role::PharmacyStaff]);
    }

    public function constituents(): array
    {
        return [
            'sales_returns_refunds' => new SalesReturnsRefundsReport,
            'audit_voids'           => new AuditVoidsReport,
            'audit_refunds'         => new AuditRefundsReport,
        ];
    }
}
