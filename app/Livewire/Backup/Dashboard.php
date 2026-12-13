<?php

namespace App\Livewire\Backup;

use App\Actions\Backup\RequestRestore;
use App\Models\BackupRun;
use App\Models\RestoreRequest;
use App\Services\BackupService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Checkpoint & Restore Management')]
class Dashboard extends Component
{
    use WithPagination;

    public bool $showRestoreModal = false;

    public string $selectedFilename = '';

    public string $restoreReason = '';

    /** @var ?string */
    public ?string $errorMessage = null;

    /** @var ?string */
    public ?string $successMessage = null;

    /** Active tab: 'checkpoints' | 'restores' */
    public string $activeTab = 'checkpoints';

    public function mount(): void
    {
        $user = Auth::user();
        abort_if(! $user || ! $user->isSystemAdmin(), 403);
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['checkpoints', 'restores'], true)) {
            $this->activeTab = $tab;
            $this->resetPage();
        }
    }

    public function runBackupNow(BackupService $service): void
    {
        $user = Auth::user();
        abort_unless($user && $user->isSystemAdmin() && $user->hasPermission('backup.run'), 403);

        $this->errorMessage = null;
        $this->successMessage = null;

        try {
            $run = $service->createBackup(BackupRun::TYPE_FULL);
            $this->successMessage = __('backup.backup_created_success', ['file' => $run->filename]);
            $this->activeTab = 'checkpoints';
        } catch (\Throwable $e) {
            Log::error('Manual backup execution failed', ['exception' => $e->getMessage()]);
            $this->errorMessage = __('backup.backup_failed_msg', ['error' => 'Backup failed. Check server logs.']);
        }
    }

    public function openRestoreModal(string $filename): void
    {
        $user = Auth::user();
        abort_unless($user && $user->isSystemAdmin() && $user->hasPermission('backup.run'), 403);

        $this->selectedFilename = basename($filename);
        $this->restoreReason = '';
        $this->errorMessage = null;
        $this->showRestoreModal = true;
    }

    public function closeRestoreModal(): void
    {
        $this->showRestoreModal = false;
        $this->selectedFilename = '';
        $this->restoreReason = '';
        $this->errorMessage = null;
    }

    public function submitRestoreRequest(RequestRestore $action): void
    {
        $user = Auth::user();
        abort_unless($user && $user->isSystemAdmin() && $user->hasPermission('backup.run'), 403);

        $this->errorMessage = null;

        try {
            $restore = $action->execute($user, [
                'backup_filename' => basename($this->selectedFilename),
                'reason' => $this->restoreReason,
            ]);

            $this->showRestoreModal = false;
            $this->successMessage = __('backup.restore_requested_success', ['id' => $restore->id]);
            $this->activeTab = 'restores';
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();
        } catch (\Throwable $e) {
            Log::error('Restore request failed', ['exception' => $e->getMessage()]);
            $this->errorMessage = __('common.error');
        }
    }

    public function render(BackupService $service): View
    {
        $lastSuccess = BackupRun::successful()->latest('completed_at')->first();
        $lastFailure = BackupRun::failed()->latest('started_at')->first();
        $isStale = $service->checkStaleness();

        // Checkpoint history (paginated, 15/page)
        $backups = BackupRun::latest('started_at')->paginate(15, ['*'], 'backup_page');

        // Restore history (paginated, 10/page)
        $restoreHistory = RestoreRequest::with(['requestedBy', 'approvedBy'])
            ->latest()
            ->paginate(10, ['*'], 'restore_page');

        // Backup trend for the last 30 days (grouped by day)
        $trendRows = BackupRun::where('started_at', '>=', now()->subDays(30))
            ->selectRaw("DATE(started_at) as day, status, COUNT(*) as cnt, MAX(size_bytes) as max_size")
            ->groupBy('day', 'status')
            ->orderBy('day')
            ->get();

        $trendByDay = [];
        foreach ($trendRows as $row) {
            $trendByDay[(string) $row->day] = $trendByDay[(string) $row->day] ?? ['success' => 0, 'failed' => 0, 'size' => 0];
            if ($row->status === BackupRun::STATUS_SUCCESS) {
                $trendByDay[(string) $row->day]['success'] = (int) $row->cnt;
                $trendByDay[(string) $row->day]['size'] = (int) $row->max_size;
            } elseif ($row->status === BackupRun::STATUS_FAILED) {
                $trendByDay[(string) $row->day]['failed'] = (int) $row->cnt;
            }
        }
        ksort($trendByDay);

        // Stats for header strip
        $totalBackups = BackupRun::count();
        $successCount = BackupRun::successful()->count();
        $failedCount = BackupRun::failed()->count();
        $totalRestores = RestoreRequest::count();
        $completedRestores = RestoreRequest::where('status', RestoreRequest::STATUS_COMPLETED)->count();

        return view('livewire.backup.dashboard', [
            'lastSuccess'       => $lastSuccess,
            'lastFailure'       => $lastFailure,
            'backups'           => $backups,
            'restoreHistory'    => $restoreHistory,
            'isStale'           => $isStale,
            'trendByDay'        => $trendByDay,
            'totalBackups'      => $totalBackups,
            'successCount'      => $successCount,
            'failedCount'       => $failedCount,
            'totalRestores'     => $totalRestores,
            'completedRestores' => $completedRestores,
        ]);
    }
}
