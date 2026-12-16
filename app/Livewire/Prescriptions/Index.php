<?php

namespace App\Livewire\Prescriptions;

use App\Enums\Role;
use App\Models\Prescription;
use App\Services\PrescriptionDashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Prescription Management Dashboard & Analytics.
 *
 * Delegates all SQL-level KPI, chart, medicine-ranking, and paginated query logic
 * to PrescriptionDashboardService so this Livewire component stays focused & compact.
 */
#[Layout('layouts.app')]
#[Title('Prescriptions')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    #[Url(as: 'range')]
    public string $datePreset = 'last_30_days';

    #[Url(as: 'from')]
    public string $customStart = '';

    #[Url(as: 'to')]
    public string $customEnd = '';

    public string $trendGranularity = 'day';

    public string $medicineChartMetric = 'qty';

    public string $medicineSort = 'purchased_qty';

    public string $medicineDir = 'desc';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public ?int $inspectPrescriptionId = null;

    public function mount(): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('prescriptions.view'), 403);

        if ($this->customStart === '' || $this->customEnd === '') {
            $this->customStart = now()->subDays(29)->toDateString();
            $this->customEnd = now()->toDateString();
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function setDatePreset(string $preset): void
    {
        $allowed = ['today', 'yesterday', 'last_7_days', 'last_30_days', 'this_month', 'previous_month', 'custom'];
        $this->datePreset = in_array($preset, $allowed, true) ? $preset : 'last_30_days';

        if ($this->datePreset !== 'custom') {
            $range = app(PrescriptionDashboardService::class)->resolveDateRange($this->datePreset);
            $this->customStart = $range['start_date'];
            $this->customEnd = $range['end_date'];
        }

        $this->resetPage();
    }

    public function applyCustomRange(): void
    {
        $this->datePreset = 'custom';
        $this->resetPage();
    }

    public function setTrendGranularity(string $granularity): void
    {
        $this->trendGranularity = in_array($granularity, ['day', 'week', 'month'], true) ? $granularity : 'day';
    }

    public function setMedicineChartMetric(string $metric): void
    {
        $this->medicineChartMetric = in_array($metric, ['qty', 'revenue', 'prescribed'], true) ? $metric : 'qty';
    }

    public function sortMedicinesBy(string $column): void
    {
        $allowed = ['purchased_qty', 'prescribed_qty', 'rx_count', 'revenue_santim', 'remaining_qty', 'name'];
        if (! in_array($column, $allowed, true)) {
            return;
        }
        if ($this->medicineSort === $column) {
            $this->medicineDir = $this->medicineDir === 'desc' ? 'asc' : 'desc';
        } else {
            $this->medicineSort = $column;
            $this->medicineDir = $column === 'name' ? 'asc' : 'desc';
        }
    }

    public function sortBy(string $field): void
    {
        $allowed = ['id', 'prescription_number', 'prescription_date', 'status', 'prescribed_qty', 'purchased_qty', 'remaining_qty'];
        if (! in_array($field, $allowed, true)) {
            return;
        }
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'desc' ? 'asc' : 'desc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = in_array($field, ['prescription_number', 'status'], true) ? 'asc' : 'desc';
        }
        $this->resetPage();
    }

    public function filterByStatus(string $status): void
    {
        $this->statusFilter = $this->statusFilter === $status ? '' : $status;
        $this->resetPage();
    }

    public function inspectHistory(int $prescriptionId): void
    {
        $this->inspectPrescriptionId = $prescriptionId;
    }

    public function closeInspectModal(): void
    {
        $this->inspectPrescriptionId = null;
    }

    public function render(PrescriptionDashboardService $service): View
    {
        $user = Auth::user();
        $range = $service->resolveDateRange($this->datePreset, $this->customStart, $this->customEnd);

        $analytics = $service->buildAnalytics(
            viewer: $user,
            range: $range,
            trendGranularity: $this->trendGranularity,
            medicineSort: $this->medicineSort,
            medicineDir: $this->medicineDir,
        );

        $prescriptions = $service->paginatedPrescriptions(
            start: $range['start'],
            end: $range['end'],
            search: $this->search,
            statusFilter: $this->statusFilter,
            sortField: $this->sortField,
            sortDirection: $this->sortDirection,
            perPage: 15,
        );

        $inspectedPrescription = $this->inspectPrescriptionId
            ? Prescription::with([
                'customer:id,name,phone',
                'lines.product:id,brand,generic_name,strength,classification',
                'lines.dispensingEvents' => fn ($q) => $q->with(['batch:id,batch_no,expiry_date', 'sale:id,receipt_no,status,total,completed_at', 'user:id,name'])->latest('dispensed_at'),
                'sales' => fn ($q) => $q->with('payments')->latest('completed_at'),
            ])->find($this->inspectPrescriptionId)
            : null;

        return view('livewire.prescriptions.index', [
            'range' => $range,
            'analytics' => $analytics,
            'prescriptions' => $prescriptions,
            'inspectedPrescription' => $inspectedPrescription,
            'canRegister' => $user->hasPermission('prescriptions.register'),
            'statusOptions' => [
                'bucket_active' => __('prescriptions.status_bucket_active'),
                Prescription::STATUS_REGISTERED => __('prescriptions.status_registered'),
                Prescription::STATUS_PENDING_VERIFICATION => __('prescriptions.status_pending_verification'),
                Prescription::STATUS_VERIFIED => __('prescriptions.status_verified'),
                Prescription::STATUS_PARTIALLY_DISPENSED => __('prescriptions.status_partially_dispensed'),
                Prescription::STATUS_FULLY_DISPENSED => __('prescriptions.status_fully_dispensed'),
                'bucket_expired' => __('prescriptions.status_bucket_expired'),
                Prescription::STATUS_CANCELLED => __('prescriptions.status_cancelled'),
                Prescription::STATUS_REJECTED => __('prescriptions.status_rejected'),
            ],
        ]);
    }
}
