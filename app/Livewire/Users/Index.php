<?php

namespace App\Livewire\Users;

use App\Actions\Users\ActivateAccount;
use App\Actions\Users\CreateUserAccount;
use App\Actions\Users\RequestUserChange;
use App\Actions\Users\ResetPassword;
use App\Actions\Users\SuspendAccount;
use App\Actions\Users\UnsuspendAccount;
use App\Actions\Users\UnlockAccount;
use App\Enums\Role as RoleEnum;
use App\Exceptions\ApprovalException;
use App\Models\ApprovalRequest;
use App\Models\CredentialReveal;
use App\Models\Staff;
use App\Models\User;
use App\Services\CredentialRevealService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * User Accounts Dashboard.
 *
 * Covers UC-35 (user account management) and UC-36 (recovery row actions).
 * Displays KPI summary cards, a filterable / searchable / paginated user table,
 * and modal-driven actions: create, roles, deactivate, reactivate, activate,
 * unlock, reset password, suspend, unsuspend, and credential reveal.
 */
class Index extends Component
{
    use WithPagination;

    // -------------------------------------------------------------------------
    // URL-bound filter / sort properties
    // -------------------------------------------------------------------------

    #[Url]
    public string $search = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $roleFilter = '';

    #[Url]
    public string $sortField = 'username';

    #[Url]
    public string $sortDirection = 'asc';

    // -------------------------------------------------------------------------
    // Modal state
    // -------------------------------------------------------------------------

    // open modal identifier:
    //   create | roles | deactivate | reactivate | activate |
    //   unlock | reset | suspend | unsuspend | reveal | ''
    public string $modal = '';

    #[Locked]
    public ?int $targetId = null;

    // -------------------------------------------------------------------------
    // Create-user form fields
    // -------------------------------------------------------------------------

    public ?int $staffId = null;

    public string $username = '';

    public string $email = '';

    /** @var list<string> */
    public array $roles = [];

    // -------------------------------------------------------------------------
    // Shared action fields
    // -------------------------------------------------------------------------

    public string $reason = '';

    public bool $identityVerified = false;

    public string $note = '';

    // One-time credential reveal (never persisted beyond the current request)
    public ?string $revealedPassword = null;

    public ?string $revealedFor = null;

    // -------------------------------------------------------------------------
    // Lifecycle
    // -------------------------------------------------------------------------

    public function mount(): void
    {
        Gate::authorize('users.view');
    }
    /**
     * Reset pagination whenever any URL-bound filter or sort property changes.
     */
    public function updating(string $name): void
    {
        $this->resetPage();
    }

    // -------------------------------------------------------------------------
    // Modal helpers
    // -------------------------------------------------------------------------

    /**
     * Open a named modal, optionally targeting a user by ID.
     *
     * Authorization is enforced per modal type before any state is mutated.
     */
    public function open(string $modal, ?int $targetId = null): void
    {
        // Per-action authorization
        if ($modal === 'activate') {
            Gate::authorize('users.activate');
        } elseif (in_array($modal, ['unlock', 'reset'], true)) {
            Gate::authorize('users.manage');
            Gate::authorize('users.recover');
        } elseif (in_array($modal, ['suspend', 'unsuspend'], true)) {
            Gate::authorize('users.manage');
        } else {
            // create, roles, deactivate, reactivate, reveal, etc.
            Gate::authorize('users.manage');
        }

        // Reset form state
        $this->resetErrorBag();
        $this->reset([
            'staffId',
            'username',
            'email',
            'reason',
            'identityVerified',
            'note',
            'revealedPassword',
            'revealedFor',
        ]);

        $this->targetId = $targetId;
        $this->modal    = $modal;

        // Pre-populate roles when opening the roles modal
        if ($modal === 'roles' && $targetId !== null) {
            $this->roles = User::findOrFail($targetId)->roles()->pluck('slug')->toArray();
        } else {
            $this->roles = [];
        }
    }

    /**
     * Close the currently open modal and clear transient state.
     */
    public function closeModal(): void
    {
        $this->reset(['modal', 'targetId', 'revealedPassword', 'revealedFor']);
    }

    // -------------------------------------------------------------------------
    // Actions
    // -------------------------------------------------------------------------

    /**
     * Submit the create-user request.
     */
    public function createAccount(CreateUserAccount $action): void
    {
        $this->guarded(function () use ($action): void {
            $action->execute(
                Auth::user(),
                Staff::findOrFail($this->staffId),
                $this->username,
                $this->roles,
                $this->email,
            );

            session()->flash('status', __('users.request_sent'));
            $this->closeModal();
        });
    }

    /**
     * Submit a role-change request for the target user.
     */
    public function saveRoles(RequestUserChange $action): void
    {
        $this->guarded(function () use ($action): void {
            $action->changeRoles(
                Auth::user(),
                User::findOrFail($this->targetId),
                $this->roles,
                $this->reason !== '' ? $this->reason : null,
            );

            session()->flash('status', __('users.request_sent'));
            $this->closeModal();
        });
    }

    /**
     * Submit a deactivation request for the target user.
     */
    public function deactivate(RequestUserChange $action): void
    {
        $this->guarded(function () use ($action): void {
            $action->deactivate(
                Auth::user(),
                User::findOrFail($this->targetId),
                $this->reason,
            );

            session()->flash('status', __('users.request_sent'));
            $this->closeModal();
        });
    }

    /**
     * Submit a reactivation request for the target user.
     */
    public function reactivate(RequestUserChange $action): void
    {
        $this->guarded(function () use ($action): void {
            $action->reactivate(
                Auth::user(),
                User::findOrFail($this->targetId),
                $this->reason,
            );

            session()->flash('status', __('users.request_sent'));
            $this->closeModal();
        });
    }

    /**
     * Directly activate a pending account (requires users.activate permission).
     */
    public function activate(ActivateAccount $action): void
    {
        $this->guarded(function () use ($action): void {
            $action->execute(
                Auth::user(),
                User::findOrFail($this->targetId),
                $this->reason,
            );

            session()->flash('status', __('users.activated'));
            $this->closeModal();
        });
    }

    /**
     * Unlock a locked account after identity verification.
     */
    public function unlock(UnlockAccount $action): void
    {
        $this->guarded(function () use ($action): void {
            $action->execute(
                Auth::user(),
                User::findOrFail($this->targetId),
                $this->identityVerified,
                $this->note,
            );

            session()->flash('status', __('users.unlocked'));
            $this->closeModal();
        });
    }

    /**
     * Generate a temporary password and open the reveal modal.
     */
    public function resetPassword(ResetPassword $action): void
    {
        $this->guarded(function () use ($action): void {
            $target = User::findOrFail($this->targetId);

            $result = $action->execute(
                Auth::user(),
                $target,
                $this->identityVerified,
                $this->note,
            );

            $this->revealedPassword = $result['temporary_password'];
            $this->revealedFor      = $target->username;
            $this->modal            = 'reveal';
        });
    }

    /**
     * Suspend the target user account.
     */
    public function suspend(SuspendAccount $action): void
    {
        $this->guarded(function () use ($action): void {
            $action->execute(
                Auth::user(),
                User::findOrFail($this->targetId),
                $this->reason,
            );

            session()->flash('status', __('users.suspended'));
            $this->closeModal();
        });
    }

    /**
     * Lift a suspension on the target user account.
     */
    public function unsuspend(UnsuspendAccount $action): void
    {
        $this->guarded(function () use ($action): void {
            $action->execute(
                Auth::user(),
                User::findOrFail($this->targetId),
                $this->reason,
            );

            session()->flash('status', __('users.unsuspended'));
            $this->closeModal();
        });
    }

    /**
     * Re-reveal a previously issued temporary credential.
     */
    public function revealCredential(int $id, CredentialRevealService $service): void
    {
        Gate::authorize('users.manage');

        $result = $service->reveal($id, Auth::user());

        if (! $result) {
            $this->addError('reveal', __('users.reveal_gone'));

            return;
        }

        $this->revealedPassword = $result['password'];
        $this->revealedFor      = $result['username'];
        $this->modal            = 'reveal';
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Run a use-case callable and capture inline errors instead of propagating
     * ValidationException or ApprovalException to the browser.
     */
    private function guarded(callable $fn): void
    {
        try {
            $fn();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        } catch (ApprovalException $e) {
            $this->addError('approval', $e->getMessage());
        }
    }

    // -------------------------------------------------------------------------
    // Render
    // -------------------------------------------------------------------------

    public function render()
    {
        Gate::authorize('users.view');

        $me = Auth::user();

        // -----------------------------------------------------------------
        // KPI counts
        // -----------------------------------------------------------------
        $totalUsers    = User::where('account_status', '!=', 'rejected')->count();
        $activeUsers   = User::where('is_active', true)
                             ->where('account_status', 'active')
                             ->whereNull('locked_at')
                             ->count();
        $inactiveUsers = User::where('is_active', false)
                             ->where('account_status', 'deactivated')
                             ->count();
        $suspendedUsers = User::where('account_status', 'suspended')->count();
        $pendingUsers   = User::where('account_status', 'pending_approval')->count();
        $lockedUsers    = User::whereNotNull('locked_at')->count();
        $noStaff        = User::whereDoesntHave('staff')
                              ->where('account_status', '!=', 'rejected')
                              ->where('username', '!=', 'system')
                              ->count();
        $mustResetPwd   = User::where('must_change_password', true)
                              ->where('is_active', true)
                              ->count();

        // -----------------------------------------------------------------
        // User table query
        // -----------------------------------------------------------------
        $usersQuery = User::query()
            ->with(['roles', 'staff'])
            ->where('account_status', '!=', 'rejected')
            // PharmacyManager can only see pharmacy_staff accounts (UserPolicy).
            ->when(
                ! $me->hasPermission('users.manage.all'),
                fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('slug', 'pharmacy_staff'))
            )
            ->when(
                $this->search !== '',
                fn ($q) => $q->where(
                    fn ($w) => $w
                        ->where('username', 'like', "%{$this->search}%")
                        ->orWhere('name',     'like', "%{$this->search}%")
                        ->orWhere('email',    'like', "%{$this->search}%")
                )
            )
            ->when(
                $this->statusFilter === 'locked',
                fn ($q) => $q->whereNotNull('locked_at')
            )
            ->when(
                $this->statusFilter === 'active',
                fn ($q) => $q
                    ->where('is_active',       true)
                    ->where('account_status',  'active')
                    ->whereNull('locked_at')
            )
            ->when(
                $this->statusFilter === 'pending_approval',
                fn ($q) => $q->where('account_status', 'pending_approval')
            )
            ->when(
                $this->statusFilter === 'deactivated',
                fn ($q) => $q
                    ->where('is_active',      false)
                    ->where('account_status', 'deactivated')
            )
            ->when(
                $this->statusFilter === 'suspended',
                fn ($q) => $q->where('account_status', 'suspended')
            )
            ->when(
                $this->roleFilter !== '',
                fn ($q) => $q->whereHas(
                    'roles',
                    fn ($r) => $r->where('slug', $this->roleFilter)
                )
            )
            ->orderBy($this->sortField, $this->sortDirection);

        $users = $usersQuery->paginate(20);

        $openVariancesByUser = ($me->hasAnyRole(['owner', 'pharmacy_manager']) && Schema::hasTable('staff_shift_variances') && $users->isNotEmpty())
            ? \Illuminate\Support\Facades\DB::table('staff_shift_variances')
                ->whereIn('user_id', $users->pluck('id')->all())
                ->whereIn('status', [\App\Models\StaffShiftVariance::STATUS_OPEN, \App\Models\StaffShiftVariance::STATUS_PARTIAL])
                ->where('remaining_amount', '>', 0)
                ->groupBy('user_id')
                ->selectRaw('user_id, SUM(CASE WHEN variance_type = ? THEN -remaining_amount ELSE remaining_amount END) as net_signed, COUNT(*) as cnt', [
                    \App\Models\StaffShiftVariance::TYPE_SHORTAGE,
                ])
                ->get()
                ->keyBy('user_id')
            : collect();

        // -----------------------------------------------------------------
        // Approval requests that are waiting (to highlight rows)
        // -----------------------------------------------------------------
        $waiting = Schema::hasTable('approval_requests')
            ? ApprovalRequest::pending()
                ->whereNotNull('concerns_user_id')
                ->pluck('concerns_user_id')
                ->all()
            : [];

        // -----------------------------------------------------------------
        // View data
        // -----------------------------------------------------------------
        return view('livewire.users.index', [
            'users'   => $users,
            'waiting' => $waiting,
            'openVariancesByUser' => $openVariancesByUser,

            'kpi' => compact(
                'totalUsers',
                'activeUsers',
                'inactiveUsers',
                'suspendedUsers',
                'pendingUsers',
                'lockedUsers',
                'noStaff',
                'mustResetPwd',
            ),

            'canManage'  => $me->hasPermission('users.manage'),
            'canRecover' => $me->hasPermission('users.recover'),
            'canActivate' => $me->hasPermission('users.activate'),

            'availableStaff' => ($this->modal === 'create' && Schema::hasTable('staff'))
                ? Staff::whereNull('user_id')
                       ->where('status', '!=', Staff::ENDED)
                       ->orderBy('name')
                       ->get()
                : collect(),

            'allRoles' => RoleEnum::cases(),

            'reveals' => ($me->hasPermission('users.manage') && Schema::hasTable('credential_reveals'))
                ? CredentialReveal::where('for_user_id', $me->id)
                                  ->where('expires_at', '>', now())
                                  ->get()
                : collect(),

            'target' => $this->targetId
                ? User::with(['roles', 'staff'])->find($this->targetId)
                : null,
        ])->layout('layouts.app', ['title' => __('nav.users')]);
    }
}
