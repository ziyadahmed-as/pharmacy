<?php

namespace App\Livewire\Reports;

use App\Enums\Role;
use App\Jobs\ProcessQueuedReportExport;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ReportQueuedExport;
use App\Models\ReportRunsLog;
use App\Models\ReportSavedFilter;
use App\Models\ReportSchedule;
use App\Models\Till;
use App\Models\User;
use App\Reports\Contracts\ReportDefinition;
use App\Reports\ReportRegistry;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Enhanced Report Run Component (UC-30).
 * Features:
 * - Common filters: date range, till, staff, category, product, search.
 * - Saved filter presets per user.
 * - Sorting, pagination, column visibility.
 * - Totals / summary rows.
 * - Export formats: CSV, Excel, PDF, Print, plus background queueing.
 * - Schedule report modal for owners (daily, weekly, monthly).
 */
#[Layout('layouts.app')]
#[Title('Run Report')]
class Run extends Component
{
    public string $type = '';

    #[Url]
    public string $mode = 'month'; // 'day' | 'week' | 'month' | 'year' | 'custom'

    #[Url]
    public string $startDate = '';

    #[Url]
    public string $endDate = '';

    #[Url]
    public string $groupBy = 'day';

    #[Url]
    public string $search = '';

    #[Url]
    public string $categoryId = '';

    #[Url]
    public string $userId = '';

    #[Url]
    public string $tillId = '';

    #[Url]
    public string $productId = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $batchId = '';     // batch_id filter for batch-level reports

    #[Url]
    public string $batchNo = '';     // batch_no search for FEFO allocation report

    #[Url]
    public string $method = '';

    #[Url]
    public string $thresholdDays = '';

    #[Url]
    public string $customerId = '';

    #[Url]
    public string $reason = '';

    #[Url]
    public string $action = '';

    #[Url]
    public string $month = '';

    public int $pageSize = 25;

    public int $page = 1;

    public ?int $sortCol = null;

    public string $sortDir = 'asc';

    public array $visibleColumns = [];

    // Saved filter presets
    public string $filterPresetName = '';

    public string $selectedPreset = '';

    public ?string $feedbackMessage = null;

    // Scheduling modal state (Owner only)
    public bool $showScheduleModal = false;

    public string $scheduleFrequency = 'daily';

    public string $scheduleFormat = 'pdf';

    public string $scheduleRecipients = '';

    public float $renderDurationMs = 0.0;

    public string $lastLoggedSignature = '';

    public function mount(string $type, ReportRegistry $registry): void
    {
        $this->type = $type;
        /** @var User|null $user */
        $user = Auth::user();

        abort_if(! $user || $user->hasRole(Role::SystemAdmin) || ! $user->canAccessBusinessData(), 403);

        $definition = $registry->get($type);
        abort_unless($definition && $definition->canView($user), 403);

        $tz = config('pms.timezone', 'Africa/Addis_Ababa');

        if ($this->startDate === '') {
            $this->startDate = now()->timezone($tz)->startOfMonth()->format('Y-m-d');
        }

        if ($this->endDate === '') {
            $this->endDate = business_date();
        }

        // Initialize all columns as visible
        $headers = $definition->headers($user);
        $this->visibleColumns = array_fill(0, count($headers), true);
    }

    public function setToday(): void
    {
        $this->mode = 'day';
        $this->startDate = business_date();
        $this->endDate = business_date();
        $this->groupBy = 'day';
        $this->page = 1;
    }

    public function setYesterday(): void
    {
        $this->mode = 'day';
        $this->startDate = business_date(now()->subDay());
        $this->endDate = business_date(now()->subDay());
        $this->groupBy = 'day';
        $this->page = 1;
    }

    public function setThisWeek(): void
    {
        $tz = config('pms.timezone', 'Africa/Addis_Ababa');
        $this->mode = 'week';
        $this->startDate = now()->timezone($tz)->startOfWeek()->format('Y-m-d');
        $this->endDate = business_date();
        $this->groupBy = 'day';
        $this->page = 1;
    }

    public function setThisMonth(): void
    {
        $tz = config('pms.timezone', 'Africa/Addis_Ababa');
        $this->mode = 'month';
        $this->startDate = now()->timezone($tz)->startOfMonth()->format('Y-m-d');
        $this->endDate = business_date();
        $this->groupBy = 'day';
        $this->page = 1;
    }

    public function setThisYear(): void
    {
        $tz = config('pms.timezone', 'Africa/Addis_Ababa');
        $this->mode = 'year';
        $this->startDate = now()->timezone($tz)->startOfYear()->format('Y-m-d');
        $this->endDate = business_date();
        $this->groupBy = 'month';
        $this->page = 1;
    }

    public function sortBy(int $colIndex): void
    {
        if ($this->sortCol === $colIndex) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortCol = $colIndex;
            $this->sortDir = 'asc';
        }
    }

    public function toggleColumn(int $index): void
    {
        $this->visibleColumns[$index] = ! ($this->visibleColumns[$index] ?? true);
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['startDate', 'endDate', 'groupBy', 'search', 'categoryId', 'userId', 'tillId', 'productId', 'status', 'batchId', 'batchNo', 'pageSize'], true)) {
            $this->page = 1;
        }
    }

    public function applyFilters(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->clearFilters();
    }

    public function clearFilters(): void
    {
        $this->reset([
            'search', 'categoryId', 'userId', 'tillId', 'productId', 'status',
            'batchId', 'batchNo', 'method', 'thresholdDays', 'customerId',
            'reason', 'action', 'month',
        ]);
        $this->page = 1;
    }

    public function saveCurrentFilter(): void
    {
        if (trim($this->filterPresetName) === '' || ! Schema::hasTable('report_saved_filters')) {
            return;
        }

        $userId = Auth::id();
        ReportSavedFilter::updateOrCreate(
            [
                'user_id' => $userId,
                'report_key' => $this->type,
                'name' => trim($this->filterPresetName),
            ],
            [
                'filters' => [
                    'start_date'  => $this->startDate,
                    'end_date'    => $this->endDate,
                    'mode'        => $this->mode,
                    'group_by'    => $this->groupBy,
                    'search'      => $this->search,
                    'category_id' => $this->categoryId,
                    'user_id'     => $this->userId,
                    'till_id'     => $this->tillId,
                    'product_id'  => $this->productId,
                    'status'      => $this->status,
                    'batch_id'    => $this->batchId,
                    'batch_no'    => $this->batchNo,
                ],
            ]
        );

        $this->feedbackMessage = "Filter preset '{$this->filterPresetName}' saved.";
        $this->filterPresetName = '';
    }

    public function loadSavedFilter(string $name): void
    {
        if (! Schema::hasTable('report_saved_filters')) {
            return;
        }

        $userId = Auth::id();
        $preset = ReportSavedFilter::where('user_id', $userId)
            ->where('report_key', $this->type)
            ->where('name', $name)
            ->first();

        if ($preset && is_array($preset->filters)) {
            $f = $preset->filters;
            $this->startDate  = $f['start_date']  ?? $this->startDate;
            $this->endDate    = $f['end_date']    ?? $this->endDate;
            $this->mode       = $f['mode']        ?? $this->mode;
            $this->groupBy    = $f['group_by']    ?? $this->groupBy;
            $this->search     = $f['search']      ?? '';
            $this->categoryId = $f['category_id'] ?? '';
            $this->userId     = $f['user_id']     ?? '';
            $this->tillId     = $f['till_id']     ?? '';
            $this->productId  = $f['product_id']  ?? '';
            $this->status     = $f['status']      ?? '';
            $this->batchId    = $f['batch_id']    ?? '';
            $this->batchNo    = $f['batch_no']    ?? '';
            $this->page = 1;
            $this->feedbackMessage = "Loaded preset '{$name}'.";
        }
    }

    public function queueExport(string $format): void
    {
        if (! Schema::hasTable('report_queued_exports')) {
            $this->feedbackMessage = 'Background export queue is unavailable until migrations are complete.';

            return;
        }

        $userId = Auth::id();
        $filters = $this->currentFilters();

        $export = ReportQueuedExport::create([
            'user_id' => $userId,
            'report_key' => $this->type,
            'format' => $format,
            'filters' => $filters,
            'status' => ReportQueuedExport::STATUS_PENDING,
        ]);

        ProcessQueuedReportExport::dispatch($export->id);

        $this->feedbackMessage = 'Export job queued! You will receive a notification when ready.';
    }

    public function createSchedule(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->hasRole(Role::Owner) || ! Schema::hasTable('report_schedules')) {
            return;
        }

        $emails = array_filter(array_map('trim', explode(',', $this->scheduleRecipients)));
        if (empty($emails)) {
            $emails = [$user->email];
        }

        $filters = $this->currentFilters();

        ReportSchedule::create([
            'report_key' => $this->type,
            'frequency' => $this->scheduleFrequency,
            'format' => $this->scheduleFormat,
            'recipient_emails' => $emails,
            'filters' => $filters,
            'is_active' => true,
            'created_by' => $user->id,
            'next_run_at' => match ($this->scheduleFrequency) {
                'weekly' => now()->addWeek()->startOfWeek()->addHours(8),
                'monthly' => now()->addMonth()->startOfMonth()->addHours(8),
                default => now()->addDay()->startOfDay()->addHours(8),
            },
        ]);

        AuditLogger::record('report.schedule_created', null, [], [], [
            'report' => $this->type,
            'frequency' => $this->scheduleFrequency,
            'recipients' => $emails,
        ]);

        $this->showScheduleModal = false;
        $this->scheduleRecipients = '';
        $this->feedbackMessage = 'Report schedule created successfully.';
    }

    public function render(ReportRegistry $registry): View
    {
        /** @var User $user */
        $user = Auth::user();

        $definition = $registry->get($this->type);
        abort_unless($definition && $definition->canView($user), 403);

        $availableFilters = $definition->availableFilters();
        $filters = $this->currentFilters();

        $startTime = microtime(true);
        $result = $definition->query($filters, $user);
        $this->renderDurationMs = round((microtime(true) - $startTime) * 1000, 2);

        // Record execution in log once per distinct report/filter combination (avoid duplicate logs on sort/paginate/toggle)
        $sig = md5($this->type.'|'.json_encode($filters));
        if ($sig !== $this->lastLoggedSignature && Schema::hasTable('report_runs_log')) {
            $this->lastLoggedSignature = $sig;
            ReportRunsLog::create([
                'user_id' => $user->id,
                'report_key' => $this->type,
                'filters' => $filters,
                'row_count' => $result['row_count'] ?? count($result['rows']),
                'duration_ms' => $this->renderDurationMs,
                'run_at' => now(),
            ]);
        }

        $allRows = $result['rows'];

        // Apply client-side sorting if requested
        if ($this->sortCol !== null && ! empty($allRows)) {
            usort($allRows, function ($a, $b) {
                $valA = $a[$this->sortCol] ?? '';
                $valB = $b[$this->sortCol] ?? '';

                $numA = is_string($valA) ? str_replace(',', '', $valA) : $valA;
                $numB = is_string($valB) ? str_replace(',', '', $valB) : $valB;

                if (is_numeric($numA) && is_numeric($numB)) {
                    return $this->sortDir === 'asc' ? $numA <=> $numB : $numB <=> $numA;
                }

                return $this->sortDir === 'asc' ? strcmp((string) $valA, (string) $valB) : strcmp((string) $valB, (string) $valA);
            });
        }

        // Pagination
        $totalRows = count($allRows);
        $totalPages = max(1, (int) ceil($totalRows / $this->pageSize));
        $this->page = max(1, min($this->page, $totalPages));
        $paginatedRows = array_slice($allRows, ($this->page - 1) * $this->pageSize, $this->pageSize);

        // Reference lists (guarded for schema safety)
        $categories = Schema::hasTable('categories') ? Category::orderBy('name')->get(['id', 'name']) : collect();
        $staffUsers = Schema::hasTable('users')
            ? User::whereHas('roles', fn ($q) => $q->whereIn('slug', [
                Role::Owner->value,
                Role::PharmacyManager->value,
                Role::PharmacyStaff->value,
            ]))->orderBy('name')->get(['id', 'name'])
            : collect();
        $tills = Schema::hasTable('tills') ? Till::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect();
        $products = Schema::hasTable('products') ? Product::where('is_active', true)->orderBy('brand')->take(150)->get(['id', 'brand']) : collect();
        $customers = (isset($availableFilters['customer_id']) && Schema::hasTable('customers'))
            ? Customer::orderBy('name')->take(150)->get(['id', 'name'])
            : collect();
        $savedFilters = Schema::hasTable('report_saved_filters')
            ? ReportSavedFilter::where('user_id', $user->id)->where('report_key', $this->type)->get()
            : collect();
        $recentExports = Schema::hasTable('report_queued_exports')
            ? ReportQueuedExport::where('user_id', $user->id)->where('report_key', $this->type)->latest('id')->limit(3)->get()
            : collect();
        $hasActiveFilters = $this->search !== ''
            || $this->categoryId !== ''
            || $this->userId !== ''
            || $this->tillId !== ''
            || $this->productId !== ''
            || $this->status !== ''
            || $this->batchId !== ''
            || $this->batchNo !== ''
            || $this->method !== ''
            || $this->thresholdDays !== ''
            || $this->customerId !== ''
            || $this->reason !== ''
            || $this->action !== ''
            || $this->month !== '';

        $chartData = $this->buildReportChart($definition, $result['headers'], $allRows);

        return view('livewire.reports.run', [
            'definition' => $definition,
            'availableFilters' => $availableFilters,
            'headers' => $result['headers'],
            'rows' => $paginatedRows,
            'allRowsCount' => $totalRows,
            'totalPages' => $totalPages,
            'summary' => $result['summary'],
            'categories' => $categories,
            'staffUsers' => $staffUsers,
            'tills' => $tills,
            'products' => $products,
            'customers' => $customers,
            'savedFilters' => $savedFilters,
            'recentExports' => $recentExports,
            'hasActiveFilters' => $hasActiveFilters,
            'chartData' => $chartData,
            'canViewCost' => $definition->canViewCost($user),
            'currency' => setting('profile.currency', 'ETB'),
            'isOwner' => $user->hasRole(Role::Owner),
        ]);
    }

    /** @return array<string, mixed> */
    private function currentFilters(): array
    {
        return [
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'group_by' => $this->groupBy,
            'search' => $this->search,
            'category_id' => $this->categoryId,
            'user_id' => $this->userId,
            'till_id' => $this->tillId,
            'product_id' => $this->productId,
            'status' => $this->status,
            'batch_id' => $this->batchId,
            'batch_no' => $this->batchNo,
            'method' => $this->method,
            'threshold_days' => $this->thresholdDays,
            'customer_id' => $this->customerId,
            'reason' => $this->reason,
            'action' => $this->action,
            'month' => $this->month,
        ];
    }

    /**
     * Build a chart payload from up to 12 tabular report rows when numeric metrics are present.
     *
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $allRows
     * @return array<string, mixed>|null
     */
    private function buildReportChart(ReportDefinition $definition, array $headers, array $allRows): ?array
    {
        if (empty($allRows) || count($headers) < 2) {
            return null;
        }

        $slice = array_slice($allRows, 0, 12);
        $skipCols = ['id', 'date', 'time', 'phone', 'barcode', 'batch', 'receipt', 'refund', 'prescription', 'certificate', 'shift'];

        $numericCols = [];
        for ($col = 1; $col < count($headers); $col++) {
            $hdr = strtolower((string) ($headers[$col] ?? ''));
            $shouldSkip = false;
            foreach ($skipCols as $kw) {
                if (str_contains($hdr, $kw) && ! str_contains($hdr, 'amount') && ! str_contains($hdr, 'total') && ! str_contains($hdr, 'sales') && ! str_contains($hdr, 'count')) {
                    $shouldSkip = true;
                    break;
                }
            }
            if ($shouldSkip) {
                continue;
            }

            $values = [];
            $nonZero = 0;
            $validCount = 0;
            foreach ($slice as $row) {
                $raw = (string) ($row[$col] ?? '');
                $clean = trim(str_replace([',', 'ETB', 'etb', '$', '%', 'units', 'mins', 'h', ' '], '', $raw));
                if ($clean === '' || ! is_numeric($clean)) {
                    continue;
                }
                $val = (float) $clean;
                $values[] = max(0.0, $val);
                $validCount++;
                if ($val > 0) {
                    $nonZero++;
                }
            }

            if ($validCount >= max(1, (int) floor(count($slice) * 0.6)) && $nonZero > 0) {
                $numericCols[] = [
                    'col' => $col,
                    'name' => (string) $headers[$col],
                    'values' => $values,
                ];
            }
            if (count($numericCols) >= 2) {
                break;
            }
        }

        if (empty($numericCols)) {
            return null;
        }

        $labels = [];
        foreach ($slice as $row) {
            $labels[] = \Illuminate\Support\Str::limit((string) ($row[0] ?? '—'), 18);
        }

        $palette = ['#4F46E5', '#10B981'];
        $series = [];
        foreach ($numericCols as $i => $nc) {
            $data = [];
            foreach ($slice as $rIdx => $row) {
                $raw = (string) ($row[$nc['col']] ?? '0');
                $clean = trim(str_replace([',', 'ETB', 'etb', '$', '%', 'units', 'mins', 'h', ' '], '', $raw));
                $data[] = is_numeric($clean) ? max(0.0, (float) $clean) : 0.0;
            }
            $series[] = [
                'name' => $nc['name'],
                'color' => $palette[$i % count($palette)],
                'data' => $data,
            ];
        }

        $firstHeader = strtolower((string) ($headers[0] ?? ''));
        $isTimeSeries = str_contains($definition->key(), 'summary')
            || str_contains($firstHeader, 'period')
            || str_contains($firstHeader, 'date');

        return [
            'type' => $isTimeSeries && count($labels) > 1 ? 'line' : 'bar',
            'title' => $definition->name() . ' — Visual Overview' . (count($allRows) > 12 ? ' (Top 12 rows)' : ''),
            'labels' => $labels,
            'series' => $series,
        ];
    }
}
