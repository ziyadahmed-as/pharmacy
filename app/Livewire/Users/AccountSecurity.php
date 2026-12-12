<?php

namespace App\Livewire\Users;

use App\Actions\Users\ResetPassword;
use App\Actions\Users\SuspendAccount;
use App\Actions\Users\UnlockAccount;
use App\Exceptions\ApprovalException;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EndUserSessions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Account Security management page.
 *
 * Shows security-critical account data across all users:
 *  - Accounts with failed login attempts or lockouts
 *  - Accounts with must_change_password flag
 *  - Accounts with 2FA enabled/disabled
 *  - Accounts with active suspensions
 *  - Recent security audit events
 *
 * Provides quick-action buttons for unlock, reset password, and force-logout.
 *
 * @uc UC-36 @fr FR-8.6,FR-8.10 @br BR-14
 */
class AccountSecurity extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $concern = ''; // locked | must_reset | no_2fa | suspended | ''

    public string $modal = '';

    #[Locked]
    public ?int $targetId = null;

    public bool $identityVerified = false;
    public string $note = '';
    public string $reason = '';

    public ?string $revealedPassword = null;
    public ?string $revealedFor = null;

    public function mount(): void
    {
        Gate::authorize('users.manage');
    }

    public function updating(string $name): void
    {
        $this->resetPage();
    }

    public function open(string $modal, int $targetId): void
    {
        Gate::authorize('users.manage');
        $this->resetErrorBag();
        $this->reset(['identityVerified', 'note', 'reason', 'revealedPassword', 'revealedFor']);
        $this->targetId = $targetId;
        $this->modal    = $modal;
    }

    public function closeModal(): void
    {
        $this->reset(['modal', 'targetId', 'revealedPassword', 'revealedFor']);
    }

    public function unlock(UnlockAccount $action): void
    {
        $this->guarded(function () use ($action): void {
            $action->execute(Auth::user(), User::findOrFail($this->targetId), $this->identityVerified, $this->note);
            session()->flash('status', __('users.unlocked'));
            $this->closeModal();
        });
    }

    public function resetPassword(ResetPassword $action): void
    {
        $this->guarded(function () use ($action): void {
            $target = User::findOrFail($this->targetId);
            $result = $action->execute(Auth::user(), $target, $this->identityVerified, $this->note);
            $this->revealedPassword = $result['temporary_password'];
            $this->revealedFor      = $target->username;
            $this->modal            = 'reveal';
        });
    }

    public function forceLogout(EndUserSessions $sessions): void
    {
        Gate::authorize('users.manage');
        $target = User::findOrFail($this->targetId);

        if ($target->id === Auth::id()) {
            $this->addError('target', __('users.error.self'));
            return;
        }

        ($sessions)($target);

        AuditLogger::record('user.sessions.terminated', $target, [], [], [
            'target_username' => $target->username,
        ], Auth::user());

        session()->flash('status', 'Sessions terminated for ' . $target->username . '.');
        $this->closeModal();
    }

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

    public function render()
    {
        Gate::authorize('users.manage');

        // Security KPIs
        $lockedCount      = User::whereNotNull('locked_at')->count();
        $mustResetCount   = User::where('must_change_password', true)->where('is_active', true)->count();
        $suspendedCount   = User::where('account_status', 'suspended')->count();
        $no2faCount       = User::where('two_factor_enabled', false)
                                ->whereHas('roles', fn ($q) => $q->whereIn('slug', ['owner','pharmacy_manager','system_admin']))
                                ->where('is_active', true)
                                ->count();
        $failedAttempts   = User::where('failed_login_attempts', '>', 0)->count();

        // User table with security concerns
        $query = User::query()
            ->where('account_status', '!=', 'rejected')
            ->where('username', '!=', 'system')
            ->when($this->search !== '', fn ($q) => $q->where(
                fn ($w) => $w->where('username', 'like', "%{$this->search}%")
                             ->orWhere('name', 'like', "%{$this->search}%")
            ))
            ->when($this->concern === 'locked',     fn ($q) => $q->whereNotNull('locked_at'))
            ->when($this->concern === 'must_reset', fn ($q) => $q->where('must_change_password', true)->where('is_active', true))
            ->when($this->concern === 'no_2fa',     fn ($q) => $q->where('two_factor_enabled', false)
                ->whereHas('roles', fn ($r) => $r->whereIn('slug', ['owner','pharmacy_manager','system_admin']))
                ->where('is_active', true))
            ->when($this->concern === 'suspended',  fn ($q) => $q->where('account_status', 'suspended'))
            ->with('roles')
            ->orderByDesc('failed_login_attempts')
            ->orderBy('username');

        $users = $query->paginate(20);

        // Recent security audit events
        $recentEvents = collect();
        if (Schema::hasTable('audit_logs')) {
            $recentEvents = AuditLog::whereIn('action', [
                    'auth.login.failed',
                    'user.account.locked',
                    'user.account.suspended',
                    'user.account.unlocked',
                    'user.password.reset',
                    'user.sessions.terminated',
                    'auth.mfa.enabled',
                    'auth.mfa.disabled',
                ])
                ->orderByDesc('created_at')
                ->limit(30)
                ->get();
        }

        return view('livewire.users.account-security', [
            'users'         => $users,
            'recentEvents'  => $recentEvents,
            'kpi' => [
                'locked'       => $lockedCount,
                'mustReset'    => $mustResetCount,
                'suspended'    => $suspendedCount,
                'no2fa'        => $no2faCount,
                'failedAttempts' => $failedAttempts,
            ],
            'target' => $this->targetId ? User::find($this->targetId) : null,
        ])->layout('layouts.app', ['title' => __('nav.account_security')]);
    }
}
