<?php

namespace App\Livewire\Approvals;

use App\Actions\Inventory\RecordRecount;
use App\Exceptions\ApprovalException;
use App\Models\AdjustmentRequest;
use App\Models\ApprovalRequest;
use App\Models\Disposal;
use App\Models\Expense;
use App\Models\QuarantineRecord;
use App\Models\Recall;
use App\Models\RestoreRequest;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Staff;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\AuditLogger;
use App\Support\SettingsCatalogue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public int $requestId;

    public string $comment = '';

    public string $recountNotes = '';

    public string $pending = ''; // 'approve' | 'reject' while waiting for the password

    public function mount(ApprovalRequest $approvalRequest): void
    {
        Gate::authorize('view', $approvalRequest);
        $this->requestId = $approvalRequest->id;
    }

    public function startDecision(string $decision): void
    {
        $request = ApprovalRequest::findOrFail($this->requestId);
        Gate::authorize('decide', $request);

        if ($decision === 'reject' && trim($this->comment) === '') {
            $this->addError('comment', __('approvals.error.comment_required'));

            return;
        }

        $this->pending = $decision === 'reject' ? 'reject' : 'approve';
        $this->dispatch('confirm-password', purpose: ApprovalService::REAUTH_PURPOSE);
    }

    #[On('password-confirmed')]
    public function decide(string $purpose, ApprovalService $service)
    {
        if ($purpose !== ApprovalService::REAUTH_PURPOSE || $this->pending === '') {
            return;
        }

        $request = ApprovalRequest::findOrFail($this->requestId);
        Gate::authorize('decide', $request);

        try {
            $this->pending === 'approve'
                ? $service->approve($request, Auth::user(), $this->comment ?: null)
                : $service->reject($request, Auth::user(), $this->comment);
        } catch (ApprovalException $e) {
            $this->addError('decision', $e->getMessage());
            $this->pending = '';

            return;
        }

        session()->flash('status', __('approvals.decided'));

        return redirect()->route('approvals.index');
    }

    public function recordAdjustmentRecount(RecordRecount $recountAction): void
    {
        $request = ApprovalRequest::findOrFail($this->requestId);
        Gate::authorize('decide', $request);

        if ($request->type !== 'stock.adjustment') {
            return;
        }

        $adjId = $request->payload['adjustment_request_id'] ?? null;
        $adj = $adjId ? AdjustmentRequest::with('batch')->find($adjId) : null;
        if (! $adj || ! $adj->isPending()) {
            $this->addError('decision', __('catalogue.cannot_recount_non_pending_adjustment'));

            return;
        }

        $this->validate([
            'recountNotes' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $recountAction->execute(Auth::user(), $adj, trim($this->recountNotes));
            $this->recountNotes = '';
            $this->resetErrorBag('decision');
            session()->flash('status', __('catalogue.recount_recorded_success'));
        } catch (\Throwable $e) {
            $this->addError('decision', $e->getMessage());
        }
    }

    public function cancelRequest(ApprovalService $service)
    {
        $request = ApprovalRequest::findOrFail($this->requestId);
        Gate::authorize('cancel', $request);
        $service->cancel($request, Auth::user());
        session()->flash('status', __('approvals.cancelled'));

        return redirect()->route('approvals.index');
    }

    public function render()
    {
        $request = ApprovalRequest::with(['initiator', 'approver', 'concernedUser.roles', 'concernedUser.staff'])->findOrFail($this->requestId);
        Gate::authorize('view', $request);

        $payload = AuditLogger::mask($request->payload ?? []);
        unset($payload['password']);

        return view('livewire.approvals.show', [
            'r'                 => $request,
            'payload'           => $payload,
            'contextDetails'    => $this->resolveContext($request, $payload),
            'userContext'       => $this->resolveUserContext($request, $payload),
            'adjustmentContext' => $this->resolveAdjustmentContext($request, $payload),
            'canDecide'         => Gate::allows('decide', $request),
            'canCancel'         => Gate::allows('cancel', $request),
        ])->layout('layouts.app', ['title' => __('approvals.detail')]);
    }

    /**
     * Resolve stock adjustment recount status so approvers can see and record BR-07 recounts directly.
     *
     * @param  array<string, mixed>  $payload
     */
    private function resolveAdjustmentContext(ApprovalRequest $request, array $payload): ?array
    {
        if ($request->type !== 'stock.adjustment' || empty($payload['adjustment_request_id']) || ! Schema::hasTable('adjustment_requests')) {
            return null;
        }

        $adj = AdjustmentRequest::with(['batch.product', 'recounter'])->find($payload['adjustment_request_id']);
        if (! $adj) {
            return null;
        }

        return [
            'adj'              => $adj,
            'requiresRecount'  => $adj->requiresRecount(),
            'recountDone'      => (bool) $adj->recount_done,
            'canRecordRecount' => Auth::user()?->hasPermission('stock.adjust.request') ?? false,
        ];
    }

    /**
     * Rich user/account context for user.create, user.roles.update, user.deactivate,
     * user.reactivate. Returns null for non-user approval types.
     *
     * @param  array<string, mixed>  $payload
     */
    private function resolveUserContext(ApprovalRequest $request, array $payload): ?array
    {
        $userTypes = ['user.create', 'user.roles.update', 'user.deactivate', 'user.reactivate'];

        if (! in_array($request->type, $userTypes, true)) {
            return null;
        }

        $user = $request->concernedUser;
        if (! $user) {
            return null;
        }

        // Staff record linked to this user
        $staff = null;
        if (Schema::hasTable('staff')) {
            $staff = Staff::find($payload['staff_id'] ?? null) ?? $user->staff;
        }

        // Current roles (as displayed labels)
        $currentRoles = $user->roles->map(fn ($r) => $r->name)->join(', ') ?: '—';

        // Requested / future roles
        $futureRoleSlugs = $payload['roles'] ?? $payload['new_roles'] ?? [];
        $futureRoles = collect($futureRoleSlugs)->map(function ($slug) {
            $role = \App\Models\Role::where('slug', $slug)->first();
            return $role?->name ?? ucwords(str_replace('_', ' ', $slug));
        })->join(', ');

        // Old roles for a role-change request
        $oldRoleSlugs = $payload['old_roles'] ?? [];
        $oldRoles = collect($oldRoleSlugs)->map(function ($slug) {
            $role = \App\Models\Role::where('slug', $slug)->first();
            return $role?->name ?? ucwords(str_replace('_', ' ', $slug));
        })->join(', ');

        return [
            'user'         => $user,
            'staff'        => $staff,
            'currentRoles' => $currentRoles,
            'futureRoles'  => $futureRoles ?: null,
            'oldRoles'     => $oldRoles ?: null,
            'isCreate'     => $request->type === 'user.create',
            'isRoleChange' => $request->type === 'user.roles.update',
            'isDeactivate' => $request->type === 'user.deactivate',
            'isReactivate' => $request->type === 'user.reactivate',
        ];
    }

    /**
     * Resolve human-readable context from the linked updated-system models without leaking
     * business data if an entity table is unavailable.
     *
     * @param  array<string, mixed>  $payload
     * @return list<array{label: string, value: string}>
     */
    private function resolveContext(ApprovalRequest $request, array $payload): array
    {
        $details = [];

        if ($request->concernedUser) {
            $details[] = [
                'label' => __('users.username'),
                'value' => trim($request->concernedUser->name.' (@'.$request->concernedUser->username.')'),
            ];
        }

        if (! empty($payload['staff_id']) && Schema::hasTable('staff')) {
            $staff = Staff::find($payload['staff_id']);
            if ($staff) {
                $details[] = ['label' => __('nav.staff'), 'value' => $staff->name];
            }
        }

        if (! empty($payload['key']) && $request->type === 'settings.update') {
            $def = SettingsCatalogue::find((string) $payload['key']);
            if ($def) {
                $details[] = ['label' => __('settings.key'), 'value' => ($def['label'] ?? $payload['key']).' ('.$payload['key'].')'];
            }
        }

        if (! empty($payload['expense_id']) && Schema::hasTable('expenses')) {
            $expense = Expense::find($payload['expense_id']);
            if ($expense) {
                $details[] = [
                    'label' => __('nav.expenses'),
                    'value' => ($expense->reference ?: '#'.$expense->id).' — '.number_format($expense->amount / 100, 2).' '.setting('profile.currency', 'ETB'),
                ];
            }
        }

        if (! empty($payload['restore_request_id']) && Schema::hasTable('restore_requests')) {
            $restore = RestoreRequest::find($payload['restore_request_id']);
            if ($restore) {
                $details[] = ['label' => __('backup.archive_selected'), 'value' => $restore->backup_filename.' ('.strtoupper($restore->status).')'];
            }
        }

        if (! empty($payload['sale_id']) && Schema::hasTable('sales')) {
            $sale = Sale::find($payload['sale_id']);
            if ($sale) {
                $details[] = ['label' => __('nav.pos'), 'value' => $sale->receipt_no.' — '.number_format($sale->total / 100, 2).' '.setting('profile.currency', 'ETB')];
            }
        }

        if (! empty($payload['sale_return_id']) && Schema::hasTable('sale_returns')) {
            $ret = SaleReturn::find($payload['sale_return_id']);
            if ($ret) {
                $details[] = ['label' => __('approvals.type'), 'value' => $ret->refund_no.' — '.number_format($ret->total_refund / 100, 2).' '.setting('profile.currency', 'ETB')];
            }
        }

        if (! empty($payload['adjustment_request_id']) && Schema::hasTable('adjustment_requests')) {
            $adj = AdjustmentRequest::with('batch.product')->find($payload['adjustment_request_id']);
            if ($adj?->batch?->product) {
                $details[] = [
                    'label' => __('nav.stock_adjustments'),
                    'value' => $adj->batch->product->brand.' (Batch '.$adj->batch->batch_no.', Qty '.($adj->quantity > 0 ? '+'.$adj->quantity : $adj->quantity).')',
                ];
            }
        }

        if (! empty($payload['disposal_id']) && Schema::hasTable('disposals')) {
            $disp = Disposal::with('batch.product')->find($payload['disposal_id']);
            if ($disp?->batch?->product) {
                $details[] = [
                    'label' => __('nav.disposals'),
                    'value' => $disp->batch->product->brand.' (Batch '.$disp->batch->batch_no.', Qty '.$disp->quantity.')',
                ];
            }
        }

        if (! empty($payload['quarantine_record_id']) && Schema::hasTable('quarantine_records')) {
            $qr = QuarantineRecord::with('batch.product')->find($payload['quarantine_record_id']);
            if ($qr?->batch?->product) {
                $details[] = [
                    'label' => __('nav.quarantine'),
                    'value' => $qr->batch->product->brand.' (Batch '.$qr->batch->batch_no.', Qty '.$qr->quantity.')',
                ];
            }
        }

        if (! empty($payload['recall_id']) && Schema::hasTable('recalls')) {
            $recall = Recall::find($payload['recall_id']);
            if ($recall) {
                $details[] = ['label' => __('nav.stock_alerts'), 'value' => $recall->recall_ref ?? ('Recall #'.$recall->id)];
            }
        }

        return $details;
    }
}
