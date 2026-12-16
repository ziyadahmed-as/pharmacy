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
    #[Url(as: 'range')]
    public string $datePreset = 'last_30_days';

    #[Url(as: 'from')]
    public string $customStart = '';

    #[Url(as: 'to')]
    public string $customEnd = '';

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
    }

    public function applyCustomRange(): void
    {
        $this->datePreset = 'custom';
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

        $analytics = $service->buildAnalytics(
            viewer: $user,
            range: $range,
            trendGranularity: $this->trendGranularity,
        );

        return view('livewire.prescriptions.index', [
            'range' => $range,
            'analytics' => $analytics,
            'canRegister' => $user->hasPermission('prescriptions.register'),
        ]);
    }
}
