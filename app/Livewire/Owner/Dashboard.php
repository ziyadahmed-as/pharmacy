<?php

namespace App\Livewire\Owner;

use App\Actions\Catalogue\DeactivateProduct;
use App\Actions\Catalogue\ReactivateProduct;
use App\Actions\Owner\SendDailySummary;
use App\Enums\Role;
use App\Models\Product;
use App\Models\Staff;
use App\Models\Till;
use App\Services\OwnerCommandCentreService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Executive Owner Command Centre (UC-32 v2).
 * Fast (< 3s), cached queries with 60-second refresh, multi-dimension filters,
 * 12 core KPIs with previous-period comparison, 7 interactive charts with table toggle & CSV,
 * Needs-Attention panel, live activity feed, and deep drill-down links.
 *
 * @uc UC-32
 *
 * @fr FR-7.7, FR-9.2
 */
#[Layout('layouts.app')]
#[Title('Owner Command Centre')]
class Dashboard extends Component
{
    use \Livewire\WithPagination;

    #[Url]
    public string $period = 'today'; // 'today', 'yesterday', '7_days', 'this_month', 'custom'

    #[Url]
    public ?string $dateFrom = null;

    #[Url]
    public ?string $dateTo = null;

    #[Url]
    public ?int $tillId = null;

    #[Url]
    public ?int $staffId = null;

    public array $showTable = [];

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public string $productSearch = '';

    public string $rxSearch = '';

    public string $rxStatus = '';

    public string $rxCreator = '';

    public int $rxPerPage = 10;

    public bool $forceFresh = false;

    public function updating(string $property): void
    {
        if (in_array($property, ['rxSearch', 'rxStatus', 'rxCreator', 'rxPerPage'], true)) {
            $this->resetPage('rxPage');
        }
    }

    public function clearRxFilters(): void
    {
        $this->reset(['rxSearch', 'rxStatus', 'rxCreator']);
        $this->resetPage('rxPage');
    }

    public function mount(OwnerCommandCentreService $service): void
    {
        $user = Auth::user();
        abort_unless($user, 403);
        abort_unless($user->hasRole(Role::Owner), 403);

        if ($this->period !== 'custom' || empty($this->dateFrom)) {
            [$from, $to] = $service->resolveDateRanges($this->period, $this->dateFrom, $this->dateTo);
            $this->dateFrom = $from->toDateString();
            $this->dateTo = $to->toDateString();
        }
    }

    public function updatedPeriod(string $value, OwnerCommandCentreService $service): void
    {
        if ($value !== 'custom') {
            [$from, $to] = $service->resolveDateRanges($value);
            $this->dateFrom = $from->toDateString();
            $this->dateTo = $to->toDateString();
        }
        $this->forceFresh = true;
    }

    public function updatedDateFrom(): void
    {
        $this->period = 'custom';
        $this->forceFresh = true;
    }

    public function updatedDateTo(): void
    {
        $this->period = 'custom';
        $this->forceFresh = true;
    }

    public function updatedTillId(): void
    {
        $this->forceFresh = true;
    }

    public function updatedStaffId(): void
    {
        $this->forceFresh = true;
    }

    public function toggleTable(string $chartKey): void
    {
        $this->showTable[$chartKey] = ! ($this->showTable[$chartKey] ?? false);
    }

    public function refreshDashboard(): void
    {
        $this->forceFresh = true;
        $this->statusMessage = __('dashboard.owner.refreshed_success');
    }

    public function deactivateProduct(int $productId, DeactivateProduct $action): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasRole(Role::Owner) && $user->hasPermission('catalogue.manage'), 403);

        $product = Product::findOrFail($productId);
        $action->execute($product, 'Deactivated via Owner Command Centre', $user);
        $this->statusMessage = __('catalogue.product_deactivated_success');
        $this->forceFresh = true;
    }

    public function reactivateProduct(int $productId, ReactivateProduct $action): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasRole(Role::Owner) && $user->hasPermission('catalogue.manage'), 403);

        $product = Product::findOrFail($productId);
        $action->execute($product, 'Reactivated via Owner Command Centre', $user);
        $this->statusMessage = __('catalogue.product_reactivated_success');
        $this->forceFresh = true;
    }

    public function sendSummary(SendDailySummary $action, string $channel = 'sms'): void
    {
        $this->statusMessage = null;
        $this->errorMessage = null;

        try {
            $result = $action->execute(Auth::user(), $channel);
            if ($result['success']) {
                $this->statusMessage = __('dashboard.owner.summary_sent_success', ['recipient' => $result['recipient']]);
            } else {
                $this->errorMessage = __('dashboard.owner.summary_sent_failed', ['error' => $result['error'] ?? 'Unknown error']);
            }
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function exportChartCsv(string $chartKey, OwnerCommandCentreService $service): StreamedResponse
    {
        $data = $service->getDashboardData(
            $this->period,
            $this->dateFrom,
            $this->dateTo,
            $this->tillId,
            $this->staffId
        );

        $chart = $data['charts'][$chartKey] ?? null;
        abort_unless($chart, 404);

        $filename = "owner_{$chartKey}_{$this->period}_".now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($chart) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Label', 'Revenue_ETB', 'Count_or_Quantity', 'Percentage_of_Total']);

            foreach ($chart['data'] as $item) {
                fputcsv($handle, [
                    $item['label'],
                    number_format(($item['value'] ?? 0) / 100, 2, '.', ''),
                    $item['count'] ?? 0,
                    $item['percentage'] ?? 0,
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function render(OwnerCommandCentreService $service): View
    {
        $data = $service->getDashboardData(
            $this->period,
            $this->dateFrom,
            $this->dateTo,
            $this->tillId,
            $this->staffId,
            $this->forceFresh
        );

        $this->forceFresh = false;

        $tills = Till::where('is_active', true)->orderBy('name')->get();
        $staffMembers = Staff::where('status', '!=', Staff::ENDED)->orderBy('name')->get();
        $managedProducts = Schema::hasTable('products')
            ? Product::query()
                ->with(['category', 'latestPrice'])
                ->when(Schema::hasTable('batch_stocks'), fn ($q) => $q->withSum(
                    ['batchStocks as sellable_stock' => fn ($sq) => $sq->where('batch_stocks.status', 'sellable')],
                    'batch_stocks.quantity'
                ))
                ->when(trim($this->productSearch) !== '', function ($q) {
                    $term = '%'.trim($this->productSearch).'%';
                    $q->where(fn ($sub) => $sub
                        ->where('brand', 'like', $term)
                        ->orWhere('generic_name', 'like', $term)
                        ->orWhere('product_code', 'like', $term)
                        ->orWhere('barcode', 'like', $term));
                })
                ->orderByDesc('updated_at')
                ->take(8)
                ->get()
            : collect();

        $prescriptions = Schema::hasTable('prescriptions')
            ? app(\App\Services\PrescriptionDashboardService::class)->paginatedPrescriptions(
                search: $this->rxSearch,
                statusFilter: $this->rxStatus,
                perPage: $this->rxPerPage,
                viewer: Auth::user(),
                createdBy: $this->rxCreator !== '' ? (int) $this->rxCreator : null,
                pageName: 'rxPage',
            )
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);

        $rxCreators = Schema::hasTable('users')
            ? \App\Models\User::whereHas('roles', fn ($q) => $q->whereIn('slug', [
                Role::Owner->value,
                Role::PharmacyManager->value,
                Role::PharmacyStaff->value,
            ]))->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.owner.dashboard', [
            'data' => $data,
            'tills' => $tills,
            'staffMembers' => $staffMembers,
            'managedProducts' => $managedProducts,
            'prescriptions' => $prescriptions,
            'rxCreators' => $rxCreators,
        ]);
    }
}
