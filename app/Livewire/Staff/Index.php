<?php

namespace App\Livewire\Staff;

use App\Enums\Role as RoleEnum;
use App\Models\RosterEntry;
use App\Models\Staff;
use App\Models\StaffLicence;
use App\Services\StaffPerformanceReport;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public bool $expiringOnly = false;

    #[Url]
    public string $reportPeriod = 'month';

    public function mount(): void
    {
        Gate::authorize('viewAny', Staff::class);
    }

    public function updating($name): void
    {
        $this->resetPage();
    }

    public function render(StaffPerformanceReport $report)
    {
        $user = Auth::user();
        Gate::authorize('viewAny', Staff::class);

        $days = max(1, (int) setting('staff.licence_alert_days', 60));
        $limit = now()->timezone(config('pms.timezone'))->addDays($days)->toDateString();
        $canManage = $user->hasPermission('staff.manage');
        $isOwner = $user->hasRole(RoleEnum::Owner);

        if (! Schema::hasTable('staff')) {
            return view('livewire.staff.index', [
                'staff' => new LengthAwarePaginator([], 0, 15),
                'canManage' => $canManage,
                'isOwner' => $isOwner,
                'limit' => $limit,
                'hasDocumentsTable' => false,
                'todayShiftsByStaff' => collect(),
                'ownerMetrics' => [],
                'stats' => ['total' => 0, 'active' => 0, 'on_leave' => 0, 'expiring_licences' => 0],
            ])->layout('layouts.app', ['title' => __('nav.staff')]);
        }

        $hasLicencesTable = Schema::hasTable('staff_licences');
        $hasDocumentsTable = Schema::hasTable('staff_documents');
        $hasRosterTable = Schema::hasTable('roster_entries');

        $relations = ['user'];
        if ($hasLicencesTable) {
            $relations[] = 'licences';
        }

        $query = Staff::query()->with($relations)
            ->when($hasDocumentsTable, fn ($q) => $q->withCount('documents'))
            ->when(! $canManage, fn ($q) => $q->where('user_id', $user->id))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->search}%")->orWhere('title', 'like', "%{$this->search}%")))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->expiringOnly && $hasLicencesTable, fn ($q) => $q->whereHas('licences', fn ($l) => $l->whereDate('expires_at', '<=', $limit)))
            ->orderBy('name');

        $staffList = $query->paginate(15);

        $todayShiftsByStaff = $hasRosterTable
            ? RosterEntry::query()
                ->with('till')
                ->whereIn('staff_id', $staffList->pluck('id'))
                ->whereDate('date', business_date())
                ->orderBy('start_time')
                ->get()
                ->groupBy('staff_id')
            : collect();

        $stats = [
            'total' => $canManage ? Staff::count() : 1,
            'active' => $canManage ? Staff::where('status', Staff::ACTIVE)->count() : 0,
            'on_leave' => $canManage ? Staff::where('status', Staff::ON_LEAVE)->count() : 0,
            'expiring_licences' => ($canManage && $hasLicencesTable)
                ? Staff::where('status', '!=', Staff::ENDED)
                    ->whereHas('licences', fn ($l) => $l->whereDate('expires_at', '<=', $limit))
                    ->count()
                : 0,
        ];

        $period = in_array($this->reportPeriod, ['today', 'week', 'month', 'all'], true)
            ? $this->reportPeriod
            : 'month';
        $ownerMetrics = $isOwner
            ? $report->forStaffList($staffList->getCollection(), $period, true)
            : [];

        return view('livewire.staff.index', [
            'staff' => $staffList,
            'canManage' => $canManage,
            'isOwner' => $isOwner,
            'limit' => $limit,
            'hasDocumentsTable' => $hasDocumentsTable,
            'todayShiftsByStaff' => $todayShiftsByStaff,
            'ownerMetrics' => $ownerMetrics,
            'stats' => $stats,
        ])->layout('layouts.app', ['title' => __('nav.staff')]);
    }
}
