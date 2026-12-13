<?php

namespace App\Livewire\Backup;

use App\Enums\Role;
use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\RestoreRequest;
use App\Models\Shift;
use App\Models\StockReceipt;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Post-Restore Checklist')]
class RestoreChecklist extends Component
{
    public function mount(): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->isSystemAdmin(), 403);
        abort_unless($user->hasRole(Role::PharmacyManager) || $user->hasRole(Role::Owner), 403);
    }

    public function render(): View
    {
        $productCount = Schema::hasTable('products') ? Product::where('is_active', true)->count() : 0;
        $batchCount = Schema::hasTable('batches') ? Batch::count() : 0;

        $totalStockValue = 0;
        if (Schema::hasTable('batches') && Schema::hasTable('products')) {
            $todayStr = now()->toDateString();
            if (Schema::hasColumn('batches', 'quantity_on_hand')) {
                $totalStockValue = (int) DB::table('batches as b')
                    ->join('products as p', 'p.id', '=', 'b.product_id')
                    ->where('p.is_active', true)
                    ->where('b.status', Batch::STATUS_SELLABLE)
                    ->where('b.expiry_date', '>', $todayStr)
                    ->selectRaw('COALESCE(SUM(b.quantity_on_hand * COALESCE(b.unit_cost, 0)), 0) as total_val')
                    ->value('total_val');
            } elseif (Schema::hasTable('batch_stocks')) {
                $totalStockValue = (int) DB::table('batches as b')
                    ->join('products as p', 'p.id', '=', 'b.product_id')
                    ->join('batch_stocks as bs', 'bs.batch_id', '=', 'b.id')
                    ->where('p.is_active', true)
                    ->where('bs.status', 'sellable')
                    ->where('b.expiry_date', '>', $todayStr)
                    ->selectRaw('COALESCE(SUM(bs.quantity * COALESCE(b.unit_cost, 0)), 0) as total_val')
                    ->value('total_val');
            }
        }

        $pendingPrescriptions = Schema::hasTable('prescriptions')
            ? Prescription::where('status', Prescription::STATUS_PENDING_VERIFICATION)->count()
            : 0;
        $openShifts = Schema::hasTable('shifts')
            ? Shift::where('status', 'open')->count()
            : 0;
        $auditRowsCount = Schema::hasTable('audit_logs')
            ? AuditLog::count()
            : 0;
        $pendingApprovals = Schema::hasTable('approval_requests')
            ? ApprovalRequest::pending()->count()
            : 0;
        $pendingReceipts = Schema::hasTable('stock_receipts')
            ? StockReceipt::where('status', 'pending_confirmation')->count()
            : 0;
        $activeUsers = Schema::hasTable('users')
            ? User::where('is_active', true)->where('account_status', User::STATUS_ACTIVE)->count()
            : 0;

        $latestRestore = Schema::hasTable('restore_requests')
            ? RestoreRequest::with(['requestedBy', 'approvedBy'])->latest()->first()
            : null;

        return view('livewire.backup.restore-checklist', [
            'productCount' => $productCount,
            'batchCount' => $batchCount,
            'totalStockValue' => $totalStockValue,
            'pendingPrescriptions' => $pendingPrescriptions,
            'openShifts' => $openShifts,
            'auditRowsCount' => $auditRowsCount,
            'pendingApprovals' => $pendingApprovals,
            'pendingReceipts' => $pendingReceipts,
            'activeUsers' => $activeUsers,
            'latestRestore' => $latestRestore,
        ]);
    }
}
