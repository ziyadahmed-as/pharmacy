<?php

namespace App\Livewire\Prescriptions;

use App\Enums\Role;
use App\Services\PrescriptionDashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Prescription Management Dashboard & Analytics.
 *
 * Delegates KPI, trend, status, and chart aggregations to PrescriptionDashboardService.
 */
#[Layout('layouts.app')]
#[Title('Prescriptions')]
class Index extends Component
{
    use \Livewire\WithPagination;

    #[Url(as: 'range')]
    public string $datePreset = 'last_30_days';

    #[Url(as: 'from')]
    public string $customStart = '';

    #[Url(as: 'to')]
    public string $customEnd = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    #[Url(as: 'creator')]
    public string $createdByFilter = '';

    public int $perPage = 10;

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public string $trendGranularity = 'day';

    public string $medicineChartMetric = 'qty';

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

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'statusFilter', 'createdByFilter', 'perPage', 'customStart', 'customEnd'], true)) {
            $this->resetPage();
        }
    }

    public function clearTableFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'createdByFilter']);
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

    public function render(PrescriptionDashboardService $service): View
    {
        $user = Auth::user();
        $range = $service->resolveDateRange($this->datePreset, $this->customStart, $this->customEnd);
        $canFilterCreator = $user->hasAnyRole([Role::Owner, Role::PharmacyManager]);

        $analytics = $service->buildAnalytics(
            viewer: $user,
            range: $range,
            trendGranularity: $this->trendGranularity,
        );

        $prescriptions = $service->paginatedPrescriptions(
            start: $range['start'],
            end: $range['end'],
            search: $this->search,
            statusFilter: $this->statusFilter,
            sortField: $this->sortField,
            sortDirection: $this->sortDirection,
            perPage: $this->perPage,
            viewer: $user,
            createdBy: ($canFilterCreator && $this->createdByFilter !== '') ? (int) $this->createdByFilter : null,
        );

        $creators = $canFilterCreator && \Illuminate\Support\Facades\Schema::hasTable('users')
            ? \App\Models\User::whereHas('roles', fn ($q) => $q->whereIn('slug', [
                Role::Owner->value,
                Role::PharmacyManager->value,
                Role::PharmacyStaff->value,
            ]))->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.prescriptions.index', [
            'range' => $range,
            'analytics' => $analytics,
            'prescriptions' => $prescriptions,
            'canFilterCreator' => $canFilterCreator,
            'creators' => $creators,
            'canRegister' => $user->hasPermission('prescriptions.register'),
        ]);
    }
}
