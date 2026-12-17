<?php

namespace App\Reports\Definitions\Compliance;

use App\Enums\Role;
use App\Models\Prescription;
use App\Models\User;
use App\Reports\Definitions\BaseReportDefinition;

/**
 * Prescription log and dispensing compliance report (UC-30).
 *
 * @uc UC-30 @fr FR-7.4, FR-4.12 @ac AC-29
 */
class CompliancePrescriptionsReport extends BaseReportDefinition
{
    public function key(): string
    {
        return 'compliance_prescriptions';
    }

    public function name(): string
    {
        return __('reports.compliance_prescriptions_name');
    }

    public function category(): string
    {
        return 'compliance';
    }

    public function description(): string
    {
        return __('reports.compliance_prescriptions_desc');
    }

    public function canView(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }

        return $user->hasAnyRole([Role::Owner, Role::PharmacyManager]);
    }

    public function availableFilters(): array
    {
        return [
            'date_range' => true,
            'status' => [
                Prescription::STATUS_REGISTERED,
                Prescription::STATUS_PENDING_VERIFICATION,
                Prescription::STATUS_VERIFIED,
                Prescription::STATUS_PARTIALLY_DISPENSED,
                Prescription::STATUS_FULLY_DISPENSED,
                Prescription::STATUS_EXPIRED,
                Prescription::STATUS_REJECTED,
                Prescription::STATUS_CANCELLED,
            ],
            'user_id' => true,
            'search' => true,
        ];
    }

    public function headers(User $user): array
    {
        return [
            __('reports.col_prescription_no'),
            __('reports.col_prescription_date'),
            __('reports.col_patient_name'),
            __('reports.col_prescriber_name'),
            __('reports.col_items_count'),
            'Prescribed Qty',
            'Purchased Qty',
            'Remaining Qty',
            __('reports.col_status'),
            __('reports.col_created_by'),
            __('reports.col_registered_at'),
        ];
    }

    public function query(array $filters, User $user): array
    {
        [$start, $end] = $this->parseDateRange($filters);

        $baseQuery = Prescription::query()
            ->visibleTo($user)
            ->whereDate('prescription_date', '>=', $start)
            ->whereDate('prescription_date', '<=', $end);

        if (! empty($filters['status'])) {
            $baseQuery->where('status', $filters['status']);
        }

        if (! empty($filters['user_id'])) {
            $baseQuery->where('created_by', (int) $filters['user_id']);
        }

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $baseQuery->where(function ($q) use ($term) {
                $q->where('prescription_number', 'like', $term)
                    ->orWhere('prescriber_name', 'like', $term)
                    ->orWhere('prescriber_registration_no', 'like', $term)
                    ->orWhereHas('prescriber', fn ($pr) => $pr->where('licence_number', 'like', $term))
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('phone', 'like', $term));
            });
        }

        // Compute aggregate summary directly in DB across all filtered rows
        $statusAgg = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        $totalPrescriptions = array_sum(array_map('intval', $statusAgg));
        $filteredIdsQuery = (clone $baseQuery)->select('id');

        $totalPrescribedUnits = (int) \Illuminate\Support\Facades\DB::table('prescription_lines')
            ->whereIn('prescription_id', $filteredIdsQuery)
            ->sum('quantity_prescribed');

        $hasLineId = \Illuminate\Support\Facades\Schema::hasColumn('sale_lines', 'prescription_line_id');
        if ($hasLineId) {
            $totalPurchasedUnits = (int) \Illuminate\Support\Facades\DB::table('sale_lines as sl')
                ->join('sales as s', 's.id', '=', 'sl.sale_id')
                ->leftJoin('prescription_lines as pl', 'pl.id', '=', 'sl.prescription_line_id')
                ->where('s.status', 'completed')
                ->where(function ($q) use ($filteredIdsQuery) {
                    $q->whereIn('pl.prescription_id', $filteredIdsQuery)
                        ->orWhere(function ($sub) use ($filteredIdsQuery) {
                            $sub->whereNull('sl.prescription_line_id')
                                ->whereIn('s.prescription_id', $filteredIdsQuery)
                                ->whereExists(function ($ex) {
                                    $ex->selectRaw('1')
                                        ->from('prescription_lines as pl_chk')
                                        ->whereColumn('pl_chk.prescription_id', 's.prescription_id')
                                        ->whereColumn('pl_chk.product_id', 'sl.product_id');
                                });
                        });
                })
                ->sum('sl.quantity');
        } else {
            $totalPurchasedUnits = (int) \Illuminate\Support\Facades\DB::table('sale_lines as sl')
                ->join('sales as s', 's.id', '=', 'sl.sale_id')
                ->where('s.status', 'completed')
                ->whereIn('s.prescription_id', $filteredIdsQuery)
                ->whereExists(function ($ex) {
                    $ex->selectRaw('1')
                        ->from('prescription_lines as pl_chk')
                        ->whereColumn('pl_chk.prescription_id', 's.prescription_id')
                        ->whereColumn('pl_chk.product_id', 'sl.product_id');
                })
                ->sum('sl.quantity');
        }

        $totalRemainingUnits = max(0, $totalPrescribedUnits - $totalPurchasedUnits);

        $dataQuery = (clone $baseQuery)
            ->with(['customer', 'creator', 'lines', 'prescriber'])
            ->withCount('lines')
            ->withSum('lines as prescribed_qty_sum', 'quantity_prescribed')
            ->withSum('lines as purchased_qty_sum', 'quantity_dispensed')
            ->withSum('lines as remaining_qty_sum', 'remaining_quantity');

        // Apply optional SQL sort from Reports\Run so pagination remains server-side
        $sortCol = $filters['sort_col'] ?? null;
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        match ($sortCol) {
            0 => $dataQuery->orderBy('prescription_number', $sortDir),
            1 => $dataQuery->orderBy('prescription_date', $sortDir)->orderBy('id', 'desc'),
            4 => $dataQuery->orderBy('lines_count', $sortDir),
            5 => $dataQuery->orderBy('prescribed_qty_sum', $sortDir),
            8 => $dataQuery->orderBy('status', $sortDir),
            10 => $dataQuery->orderBy('created_at', $sortDir),
            default => $dataQuery->orderByDesc('id'),
        };

        $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : 0;
        $isServerPaginated = $perPage > 0;
        if ($isServerPaginated) {
            $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
            $page = max(1, (int) ($filters['page'] ?? 1));
            $paginator = $dataQuery->paginate($perPage, ['*'], 'page', $page);
            $prescriptions = $paginator->getCollection();
        } else {
            $prescriptions = $dataQuery->get();
        }

        $dashboardSvc = app(\App\Services\PrescriptionDashboardService::class);
        $dashboardSvc->hydrateCompletedPurchaseCounts($prescriptions);

        $rows = [];
        foreach ($prescriptions as $p) {
            $prescriberText = $p->prescriber?->licence_number
                ? "{$p->prescriber_name} ({$p->prescriber->licence_number})"
                : $p->prescriber_name;

            $prescribedQty = (int) $p->getAttribute('computed_prescribed_qty');
            $purchasedQty = (int) $p->getAttribute('computed_purchased_qty');
            $remainingQty = (int) $p->getAttribute('computed_remaining_qty');

            $rows[] = [
                $p->prescription_number,
                $this->formatDate($p->prescription_date, 'Y-m-d'),
                $p->customer?->name ?? 'Walk-in Patient',
                $prescriberText,
                (string) ($p->lines_count ?? $p->lines->count()),
                (string) $prescribedQty,
                (string) $purchasedQty,
                (string) $remainingQty,
                ucfirst(str_replace('_', ' ', $p->status)),
                $p->creator?->name ?? 'User #'.$p->created_by,
                $this->formatDate($p->created_at),
            ];
        }

        $pendingVer = ($statusAgg[Prescription::STATUS_PENDING_VERIFICATION] ?? 0)
            + ($statusAgg[Prescription::STATUS_REGISTERED] ?? 0);
        $verified = $statusAgg[Prescription::STATUS_VERIFIED] ?? 0;
        $partial = $statusAgg[Prescription::STATUS_PARTIALLY_DISPENSED] ?? 0;
        $full = $statusAgg[Prescription::STATUS_FULLY_DISPENSED] ?? 0;

        $summary = [
            'total_prescriptions'   => $totalPrescriptions,
            'pending_verification'  => $pendingVer,
            'verified'              => $verified,
            'partially_dispensed'   => $partial,
            'fully_dispensed'       => $full,
            'total_prescribed_units'=> $totalPrescribedUnits,
            'total_purchased_units' => $totalPurchasedUnits,
            'total_remaining_units' => $totalRemainingUnits,
            'cancelled_or_other'    => max(0, $totalPrescriptions - $pendingVer - $verified - $partial - $full),
        ];

        return [
            'headers' => $this->headers($user),
            'rows' => $rows,
            'summary' => $summary,
            'row_count' => $isServerPaginated ? $paginator->total() : count($rows),
            'server_paginated' => $isServerPaginated,
        ];
    }
}
