<?php

namespace App\Reports\Definitions\Compliance;

use App\Enums\Role;
use App\Models\DispensingEvent;
use App\Models\User;
use App\Reports\Definitions\BaseReportDefinition;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Dispensing by staff report (UC-30/UC-20).
 */
class DispensingByStaffReport extends BaseReportDefinition
{
    public function key(): string
    {
        return 'dispensing_by_staff';
    }

    public function name(): string
    {
        return __('reports.dispensing_by_staff_name', [], 'en') ?: 'Dispensing by Staff';
    }

    public function category(): string
    {
        return 'compliance';
    }

    public function description(): string
    {
        return __('reports.dispensing_by_staff_desc', [], 'en') ?: 'Audit of prescriptions verified, dispensed, or cancelled by dispenser staff.';
    }

    public function canView(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }

        return $user->hasAnyRole([Role::Owner, Role::PharmacyManager, Role::PharmacyStaff]);
    }

    public function availableFilters(): array
    {
        return [
            'date_range' => true,
            'user_id' => true,
            'status' => true,
        ];
    }

    public function headers(User $user): array
    {
        return [
            __('reports.col_dispenser', [], 'en') ?: 'Dispenser',
            __('reports.col_total_dispensed', [], 'en') ?: 'Prescriptions Dispensed',
            __('reports.col_controlled_count', [], 'en') ?: 'Controlled Drugs Dispensed',
            __('reports.col_last_dispensed', [], 'en') ?: 'Last Dispensed Date',
        ];
    }

    public function query(array $filters, User $user): array
    {
        if (! Schema::hasTable('dispensing_events')) {
            return [
                'headers' => $this->headers($user),
                'rows' => [],
                'summary' => [
                    'dispensers_count' => 0,
                    'total_dispensed' => 0,
                ],
                'row_count' => 0,
            ];
        }

        [$start, $end] = $this->parseDateRange($filters);
        $isStaff = $this->isStaffOnly($user);

        $events = DispensingEvent::with(['user', 'prescriptionLine.product', 'prescriptionLine.prescription'])
            ->whereBetween('dispensed_at', [$start, $end])
            ->when($isStaff, fn ($q) => $q->where('user_id', $user->id))
            ->when(! $isStaff && ! empty($filters['user_id']), fn ($q) => $q->where('user_id', $filters['user_id']))
            ->when(! empty($filters['status']), function ($q) use ($filters) {
                $q->whereHas('prescriptionLine.prescription', fn ($pq) => $pq->where('status', $filters['status']));
            })
            ->get();

        $byUser = $events->groupBy('user_id');
        $rows = [];
        $totalDispensed = 0;

        foreach ($byUser as $uId => $items) {
            $dispenser = $items->first()->user;
            $name = $dispenser?->name ?? $dispenser?->username ?? ('User #'.$uId);
            $distinctRx = $items->pluck('prescriptionLine.prescription_id')->filter()->unique()->count();
            $count = $distinctRx > 0 ? $distinctRx : $items->count();
            $controlledCount = $items->filter(function ($ev) {
                $product = $ev->prescriptionLine?->product;

                return $product && method_exists($product, 'isControlled') ? $product->isControlled() : false;
            })->count();
            $lastDate = $items->max('dispensed_at');

            $totalDispensed += $count;

            $rows[] = [
                $name,
                $count,
                $controlledCount,
                $lastDate ? Carbon::parse($lastDate)->timezone(config('pms.timezone', 'Africa/Addis_Ababa'))->format('Y-m-d H:i') : '—',
            ];
        }

        return [
            'headers' => $this->headers($user),
            'rows' => $rows,
            'summary' => [
                'dispensers_count' => count($rows),
                'total_dispensed' => $totalDispensed,
            ],
            'row_count' => count($rows),
        ];
    }
}
