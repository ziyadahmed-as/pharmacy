<?php

namespace App\Reports\Definitions\Consolidated\Compliance;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Compliance\ComplianceControlledDrugsReport;
use App\Reports\Definitions\Compliance\ComplianceRecallsReport;

/**
 * Consolidated Report 12: Controlled Drugs, Recalls & Disposal Compliance
 *
 * Merges: compliance_controlled_drugs + compliance_recalls
 */
class ControlledDrugsRecallsReport extends BaseConsolidatedReport
{
    public function key(): string { return 'controlled_drugs_recalls'; }

    public function name(): string
    {
        return __('reports.controlled_drugs_recalls_name', [], 'en') ?: 'Controlled Drugs, Recalls & Disposal Compliance';
    }

    public function category(): string { return 'compliance'; }

    public function description(): string
    {
        return __('reports.controlled_drugs_recalls_desc', [], 'en')
            ?: 'Controlled drug register entries, second-person verification, recalled batches, and quarantine actions.';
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
            'compliance_controlled_drugs' => new ComplianceControlledDrugsReport,
            'compliance_recalls'          => new ComplianceRecallsReport,
        ];
    }
}
