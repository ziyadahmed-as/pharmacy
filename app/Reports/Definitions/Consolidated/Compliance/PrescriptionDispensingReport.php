<?php

namespace App\Reports\Definitions\Consolidated\Compliance;

use App\Enums\Role;
use App\Models\User;
use App\Reports\Definitions\BaseConsolidatedReport;
use App\Reports\Definitions\Compliance\CompliancePrescriptionsReport;
use App\Reports\Definitions\Compliance\DispensingByStaffReport;

/**
 * Consolidated Report 11: Prescription & Dispensing Compliance
 *
 * Merges: compliance_prescriptions + dispensing_by_staff
 */
class PrescriptionDispensingReport extends BaseConsolidatedReport
{
    public function key(): string { return 'prescription_dispensing'; }

    public function name(): string
    {
        return __('reports.prescription_dispensing_name', [], 'en') ?: 'Prescription & Dispensing Compliance';
    }

    public function category(): string { return 'compliance'; }

    public function description(): string
    {
        return __('reports.prescription_dispensing_desc', [], 'en')
            ?: 'Prescription records, verification status, dispensing history, and dispensing activity by staff.';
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
            'compliance_prescriptions' => new CompliancePrescriptionsReport,
            'dispensing_by_staff'      => new DispensingByStaffReport,
        ];
    }
}
