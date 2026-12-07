<?php

namespace App\Livewire\Audit;

use App\Models\User;
use App\Services\AuditLogQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Read-only. No update or delete exists anywhere on this screen (E1). */
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $user = '';

    #[Url]
    public string $role = '';

    #[Url]
    public string $action = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $subject = '';

    #[Locked]
    public ?int $detailId = null;

    public function mount(): void
    {
        $this->authorizeView();
    }

    private function authorizeView(): void
    {
        $u = Auth::user();
        abort_unless($u->hasPermission('audit.view') || $u->hasPermission('audit.view.technical'), 403);
    }

    public function updating($name): void
    {
        $this->resetPage();
    }

    public function showDetail(int $id): void
    {
        $this->authorizeView();
        $this->detailId = $id;
    }

    public function closeDetail(): void
    {
        $this->detailId = null;
    }

    public function clearFilters(): void
    {
        $this->reset(['user', 'role', 'action', 'from', 'to', 'subject']);
        $this->resetPage();
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        return array_filter([
            'user' => $this->user ?: null, 'role' => $this->role ?: null, 'action' => $this->action ?: null,
            'from' => $this->from ?: null, 'to' => $this->to ?: null, 'subject' => $this->subject ?: null,
        ]);
    }

    public function render()
    {
        $this->authorizeView();
        $viewer = Auth::user();
        $hasAuditTable = Schema::hasTable('audit_logs');

        if (! $hasAuditTable) {
            return view('livewire.audit.index', [
                'logs' => new LengthAwarePaginator([], 0, 25),
                'users' => collect(),
                'detail' => null,
                'viewer' => $viewer,
                'canExport' => $viewer->hasPermission('audit.export'),
                'exportQuery' => '',
                'hasFilters' => false,
                'stats' => ['today' => 0, 'security_failures_today' => 0, 'active_users_today' => 0],
                'actionSuggestions' => collect(),
                'subjectSuggestions' => collect(),
            ])->layout('layouts.app', ['title' => __('nav.audit')]);
        }

        $query = new AuditLogQuery($this->filters());
        $logs = $query->builder($viewer)->paginate(25);
        $detail = $this->detailId ? $query->builder($viewer)->whereKey($this->detailId)->first() : null;

        // Scope KPIs & autocomplete options strictly to what this viewer is allowed to see.
        $baseScope = (new AuditLogQuery([]))->builder($viewer);
        $tz = config('pms.timezone', 'Africa/Addis_Ababa');
        $todayStart = Carbon::now($tz)->startOfDay()->utc();
        $todayEnd = Carbon::now($tz)->endOfDay()->utc();

        $todayScope = (clone $baseScope)->whereBetween('created_at', [$todayStart, $todayEnd]);
        $stats = [
            'today' => (clone $todayScope)->count(),
            'security_failures_today' => (clone $todayScope)
                ->whereIn('action', ['auth.login.failed', 'auth.access.denied', 'auth.reauth.failed', 'auth.mfa.failed'])
                ->count(),
            'active_users_today' => (clone $todayScope)
                ->whereNotNull('user_id')
                ->distinct('user_id')
                ->count('user_id'),
        ];

        $actionSuggestions = (clone $baseScope)->reorder()->select('action')->distinct()->orderBy('action')->limit(100)->pluck('action');
        $subjectSuggestions = (clone $baseScope)->reorder()->whereNotNull('auditable_type')->select('auditable_type')->distinct()->pluck('auditable_type')
            ->map(fn ($t) => class_basename((string) $t))
            ->unique()
            ->sort()
            ->values();

        return view('livewire.audit.index', [
            'logs' => $logs,
            'users' => Schema::hasTable('users') ? User::orderBy('username')->get(['id', 'username']) : collect(),
            'detail' => $detail,
            'viewer' => $viewer,
            'canExport' => $viewer->hasPermission('audit.export'),
            'exportQuery' => http_build_query($this->filters()),
            'hasFilters' => $this->filters() !== [],
            'stats' => $stats,
            'actionSuggestions' => $actionSuggestions,
            'subjectSuggestions' => $subjectSuggestions,
        ])->layout('layouts.app', ['title' => __('nav.audit')]);
    }
}
