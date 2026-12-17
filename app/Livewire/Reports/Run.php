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
 * - Sub-report tab navigation for consolidated reports.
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

    /**
     * Active sub-report tab for consolidated reports.
     * Corresponds to a key in BaseConsolidatedReport::constituents().
     */
    #[Url(except: '')]
    public string $subReport = '';

    public int $pageSize = 10;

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

    /**
     * Switch the active sub-report tab within a consolidated report.
     * Resets pagination but preserves date filters.
     */
    public function setSubReport(string $key): void
    {
        $this->subReport = $key;
        $this->page = 1;
        $this->sortCol = null;
        $this->sortDir = 'asc';
    }

    public function saveCurrentFilter(): void
    {
        if (trim($this->filterPresetName) === '' || ! Schema::hasTable('report_saved_filters')) {
            return;
        }

        $userId = Auth::id();
        ReportSavedFilter::updateOrCreate(
            [
                'user_id'    => $userId,
                'report_key' => $this->type,
                'name'       => trim($this->filterPresetName),
            ],
            [
                'filters' => [
                    'start_date'     => $this->startDate,
                    'end_date'       => $this->endDate,
                    'mode'           => $this->mode,
                    'group_by'       => $this->groupBy,
                    'search'         => $this->search,
                    'category_id'    => $this->categoryId,
                    'user_id'        => $this->userId,
                    'till_id'        => $this->tillId,
                    'product_id'     => $this->productId,
                    'status'         => $this->status,
                    'batch_id'       => $this->batchId,
                    'batch_no'       => $this->batchNo,
                    'method'         => $this->method,
                    'threshold_days' => $this->thresholdDays,
                    'customer_id'    => $this->customerId,
                    'reason'         => $this->reason,
                    'action'         => $this->action,
                    'month'          => $this->month,
                    'sub_report'     => $this->subReport,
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
            $this->startDate    = $f['start_date']     ?? $this->startDate;
            $this->endDate      = $f['end_date']       ?? $this->endDate;
            $this->mode         = $f['mode']           ?? $this->mode;
            $this->groupBy      = $f['group_by']       ?? $this->groupBy;
            $this->search       = $f['search']         ?? '';
            $this->categoryId   = $f['category_id']    ?? '';
            $this->userId       = $f['user_id']        ?? '';
            $this->tillId       = $f['till_id']        ?? '';
            $this->productId    = $f['product_id']     ?? '';
            $this->status       = $f['status']         ?? '';
            $this->batchId      = $f['batch_id']       ?? '';
            $this->batchNo      = $f['batch_no']       ?? '';
            $this->method       = $f['method']         ?? '';
            $this->thresholdDays = $f['threshold_days'] ?? '';
            $this->customerId   = $f['customer_id']    ?? '';
            $this->reason       = $f['reason']         ?? '';
            $this->action       = $f['action']         ?? '';
            $this->month        = $f['month']          ?? '';
            $this->subReport    = $f['sub_report']     ?? '';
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

        // ── Sub-report resolution for consolidated reports ────────────────────
        $isConsolidated = $definition instanceof \App\Reports\Definitions\BaseConsolidatedReport;
        $tabs = [];
        $activeSubReport = '';

        if ($isConsolidated) {
            $tabs = $definition->tabs();
            // If no sub_report set yet, default to the first constituent
            if ($this->subReport === '' && ! empty($tabs)) {
                $this->subReport = $tabs[0]['key'];
                $filters['sub_report'] = $this->subReport;
            }
            $activeSubReport = $this->subReport;
        }

        $startTime = microtime(true);
        $queryFilters = array_merge($filters, [
            'page' => $this->page,
            'per_page' => $this->pageSize,
            'sort_col' => $this->sortCol,
            'sort_dir' => $this->sortDir,
        ]);
        $result = $definition->query($queryFilters, $user);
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

        $isServerPaginated = (bool) ($result['server_paginated'] ?? false);
        $allRows = $result['rows'];

        if ($isServerPaginated) {
            $totalRows = (int) ($result['row_count'] ?? count($allRows));
            $totalPages = max(1, (int) ceil($totalRows / max(1, $this->pageSize)));
            $this->page = max(1, min($this->page, $totalPages));
            $paginatedRows = $allRows;
        } else {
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
        }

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
        $breakdownChart = $this->buildBreakdownChart($definition, $result['headers'], $allRows, $chartData);

        return view('livewire.reports.run', [
            'definition'       => $definition,
            'availableFilters' => $availableFilters,
            'headers'          => $result['headers'],
            'rows'             => $paginatedRows,
            'allRowsCount'     => $totalRows,
            'totalPages'       => $totalPages,
            'summary'          => $result['summary'],
            'categories'       => $categories,
            'staffUsers'       => $staffUsers,
            'tills'            => $tills,
            'products'         => $products,
            'customers'        => $customers,
            'savedFilters'     => $savedFilters,
            'recentExports'    => $recentExports,
            'hasActiveFilters' => $hasActiveFilters,
            'chartData'        => $chartData,
            'breakdownChart'   => $breakdownChart,
            'canViewCost'      => $definition->canViewCost($user),
            'currency'         => setting('profile.currency', 'ETB'),
            'isOwner'          => $user->hasRole(Role::Owner),
            // Consolidated report tab data
            'isConsolidated'   => $isConsolidated,
            'tabs'             => $tabs,
            'activeSubReport'  => $activeSubReport,
        ]);
    }

    /** @return array<string, mixed> */
    private function currentFilters(): array
    {
        return [
            'start_date'    => $this->startDate,
            'end_date'      => $this->endDate,
            'group_by'      => $this->groupBy,
            'search'        => $this->search,
            'category_id'   => $this->categoryId,
            'user_id'       => $this->userId,
            'till_id'       => $this->tillId,
            'product_id'    => $this->productId,
            'status'        => $this->status,
            'batch_id'      => $this->batchId,
            'batch_no'      => $this->batchNo,
            'method'        => $this->method,
            'threshold_days'=> $this->thresholdDays,
            'customer_id'   => $this->customerId,
            'reason'        => $this->reason,
            'action'        => $this->action,
            'month'         => $this->month,
            'sub_report'    => $this->subReport,   // active tab within consolidated reports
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
        $skipCols = ['id', 'date', 'time', 'phone', 'barcode', 'batch', 'receipt', 'refund', 'prescription', 'certificate', 'shift', 'reference', 'note', 'reason', 'expiry'];
        $metricKeywords = ['amount', 'total', 'sales', 'count', 'qty', 'quantity', 'units', 'revenue', 'profit', 'cost', 'price', 'value', 'balance', 'variance', 'loss', 'margin', 'hours', 'dispensed', 'verified', 'cancelled', 'lines', 'impact', '0-30', '31-60', '61-90', '90+'];

        $numericCols = [];
        for ($col = 1; $col < count($headers); $col++) {
            $hdr = strtolower((string) ($headers[$col] ?? ''));
            $hasMetricKeyword = false;
            foreach ($metricKeywords as $mk) {
                if (str_contains($hdr, $mk)) {
                    $hasMetricKeyword = true;
                    break;
                }
            }
            $shouldSkip = false;
            if (! $hasMetricKeyword) {
                foreach ($skipCols as $kw) {
                    if (str_contains($hdr, $kw)) {
                        $shouldSkip = true;
                        break;
                    }
                }
            }
            if ($shouldSkip) {
                continue;
            }

            $nonZero = 0;
            $validCount = 0;
            $hasNegativeOnly = true;
            foreach ($slice as $row) {
                $val = $this->parseNumericCell($row[$col] ?? null);
                if ($val === null) {
                    continue;
                }
                $validCount++;
                if (abs($val) > 0) {
                    $nonZero++;
                }
                if ($val > 0) {
                    $hasNegativeOnly = false;
                }
            }

            if ($validCount >= max(1, (int) floor(count($slice) * 0.6)) && $nonZero > 0) {
                $numericCols[] = [
                    'col' => $col,
                    'name' => (string) $headers[$col],
                    'useAbs' => $hasNegativeOnly,
                ];
            }
            if (count($numericCols) >= 2) {
                break;
            }
        }

        if (empty($numericCols)) {
            return null;
        }

        $firstHeader = strtolower((string) ($headers[0] ?? ''));
        $secondHeader = strtolower((string) ($headers[1] ?? ''));
        $isTimeSeries = str_contains($definition->key(), 'summary')
            || str_contains($firstHeader, 'period')
            || (str_contains($firstHeader, 'date') && $numericCols[0]['col'] === 1);

        // When col 0 is Date/Time and col 1 is a non-numeric entity (e.g. Product, User, Receipt), label bars with col 1
        $labelCol = 0;
        if (! $isTimeSeries && (str_contains($firstHeader, 'date') || str_contains($firstHeader, 'time')) && $numericCols[0]['col'] > 1 && ! str_contains($secondHeader, 'id')) {
            $labelCol = 1;
        }

        $labels = [];
        foreach ($slice as $row) {
            $lbl = (string) ($row[$labelCol] ?? '—');
            $labels[] = \Illuminate\Support\Str::limit($lbl !== '' ? $lbl : '—', 18);
        }

        $palette = ['#4F46E5', '#10B981'];
        $series = [];
        foreach ($numericCols as $i => $nc) {
            $data = [];
            foreach ($slice as $row) {
                $val = $this->parseNumericCell($row[$nc['col']] ?? null) ?? 0.0;
                $data[] = $nc['useAbs'] ? abs($val) : max(0.0, $val);
            }
            $series[] = [
                'name' => $nc['name'],
                'color' => $palette[$i % count($palette)],
                'data' => $data,
            ];
        }

        return [
            'type' => $isTimeSeries && count($labels) > 1 ? 'line' : 'bar',
            'title' => $definition->name() . ' — Visual Overview' . (count($allRows) > 12 ? ' (Top 12 rows)' : ''),
            'labels' => $labels,
            'series' => $series,
        ];
    }

    /**
     * Build a categorical distribution chart (doughnut or horizontal bar) across all rows.
     * Ensures non-numeric reports (Audit, Compliance, FEFO, Approvals) still render a clear visual breakdown.
     *
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $allRows
     * @param  array<string, mixed>|null  $primaryChart
     * @return array<string, mixed>|null
     */
    private function buildBreakdownChart(ReportDefinition $definition, array $headers, array $allRows, ?array $primaryChart): ?array
    {
        if (empty($allRows) || count($headers) < 2) {
            return null;
        }

        $priorityKeywords = [
            'status', 'allocation type', 'movement type', 'movement', 'action',
            'method', 'reason', 'category', 'type', 'role', 'velocity',
            'cashier', 'staff', 'user', 'product', 'drug',
        ];
        $excludedKeywords = ['date', 'time', 'note', 'reference', 'receipt', 'refund', 'batch', 'expiry', 'phone', 'barcode', 'certificate', 'details', 'turnaround', 'id'];

        $chosenCol = null;
        foreach ($priorityKeywords as $kw) {
            foreach ($headers as $idx => $hdr) {
                $h = strtolower((string) $hdr);
                $excluded = false;
                foreach ($excludedKeywords as $ex) {
                    if ($h === $ex || (str_contains($h, $ex) && $kw !== $h)) {
                        $excluded = true;
                        break;
                    }
                }
                if ($excluded) {
                    continue;
                }
                if (str_contains($h, $kw)) {
                    $chosenCol = $idx;
                    break 2;
                }
            }
        }

        // If no priority column found and no primary numeric chart exists, fall back to first non-date text column
        if ($chosenCol === null && $primaryChart === null) {
            foreach ($headers as $idx => $hdr) {
                $h = strtolower((string) $hdr);
                if (str_contains($h, 'date') || str_contains($h, 'time')) {
                    continue;
                }
                $chosenCol = $idx;
                break;
            }
        }

        if ($chosenCol === null) {
            return null;
        }

        // If primary chart already plots per-row labels using the exact same column as its X-axis (e.g. Sales by Category),
        // avoid duplicating an identical chart unless there are >1 rows and it adds value by status/category grouping.
        $counts = [];
        foreach ($allRows as $row) {
            $val = trim((string) ($row[$chosenCol] ?? ''));
            if ($val === '' || $val === '-' || $val === '—') {
                $val = 'Unspecified';
            }
            $counts[$val] = ($counts[$val] ?? 0) + 1;
        }

        if (empty($counts)) {
            return null;
        }

        // Skip redundant 1-to-1 breakdown when every single row has a unique label and primary chart already shows them
        if ($primaryChart !== null && count($counts) === count($allRows) && count($allRows) > 1) {
            return null;
        }

        arsort($counts);
        $topCounts = array_slice($counts, 0, 8, true);
        $totalCount = array_sum($counts);
        $palette = ['#4F46E5', '#0D9488', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#3B82F6', '#EC4899'];

        $items = [];
        $i = 0;
        foreach ($topCounts as $label => $cnt) {
            $pct = $totalCount > 0 ? round(($cnt / $totalCount) * 100, 1) : 0.0;
            $items[] = [
                'label' => \Illuminate\Support\Str::limit((string) $label, 28),
                'value' => $cnt,
                'display' => number_format($cnt) . ($cnt === 1 ? ' record' : ' records'),
                'pct' => $pct,
                'color' => $palette[$i % count($palette)],
            ];
            $i++;
        }

        return [
            'type' => count($items) <= 6 ? 'doughnut' : 'horizontal_bar',
            'title' => 'Breakdown by ' . ($headers[$chosenCol] ?? 'Category'),
            'center_label' => 'Records',
            'center_value' => number_format($totalCount),
            'items' => $items,
        ];
    }

    private function parseNumericCell(mixed $raw): ?float
    {
        if ($raw === null) {
            return null;
        }
        $clean = trim(str_replace([',', 'ETB', 'etb', '$', '%', 'units', 'mins', 'h', ' '], '', (string) $raw));
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        return (float) $clean;
    }
}
