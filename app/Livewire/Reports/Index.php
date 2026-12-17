<?php

namespace App\Livewire\Reports;

use App\Enums\Role;
use App\Models\Category;
use App\Models\ReportFavourite;
use App\Models\ReportRunsLog;
use App\Models\Role as RoleModel;
use App\Models\User;
use App\Reports\ReportRegistry;
use App\Services\ReportsAnalyticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Reports & Analytics landing page — role-aware report directory, dashboard KPI strip,
 * analytics charts, and System Administrator technical overview.
 *
 * Access rules:
 *  - SystemAdmin sees only the technical/security dashboard (no reports, no business data).
 *  - Owner, PharmacyManager, PharmacyStaff see the report directory + role-scoped analytics.
 *  - Unauthenticated users receive 403.
 *
 * @uc UC-30
 * @fr FR-7.1 to 7.6, FR-7.7, FR-9.2
 */
#[Layout('layouts.app')]
class Index extends Component
{
    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'category', except: 'all')]
    public string $selectedCategory = 'all';

    #[Url(except: 'month')]
    public string $period = 'month';

    #[Url(except: '')]
    public string $startDate = '';

    #[Url(except: '')]
    public string $endDate = '';

    #[Url(except: '')]
    public string $categoryId = '';

    #[Url(except: 'revenue')]
    public string $topMeasure = 'revenue';

    #[Url(except: 'day')]
    public string $groupBy = 'day';

    #[Url(except: 'sales')]
    public string $analyticsTab = 'sales';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        // Must be authenticated
        abort_if(! $user, 403);

        if ($this->selectedCategory !== 'all' && in_array($this->selectedCategory, ['sales', 'inventory', 'finance', 'compliance', 'staff', 'audit'], true)) {
            $this->analyticsTab = $this->selectedCategory;
        }
    }

    public function setPeriod(string $period): void
    {
        if (! in_array($period, ['today', 'yesterday', 'week', 'month', 'year', 'custom'], true)) {
            return;
        }

        $this->period = $period;

        if ($period !== 'custom') {
            $this->startDate = '';
            $this->endDate = '';
        }

        if (in_array($period, ['today', 'yesterday', 'week'], true)) {
            $this->groupBy = 'day';
        } elseif ($period === 'year') {
            $this->groupBy = 'month';
        }
    }

    public function setAnalyticsTab(string $tab): void
    {
        if (in_array($tab, ['sales', 'inventory', 'finance', 'compliance', 'staff', 'purchasing', 'audit'], true)) {
            $this->analyticsTab = $tab;
        }
    }

    public function selectCategory(string $category): void
    {
        $this->selectedCategory = $category;

        if ($category !== 'all' && in_array($category, ['sales', 'inventory', 'finance', 'compliance', 'staff', 'purchasing', 'audit'], true)) {
            $this->analyticsTab = $category;
        }
    }

    public function resetDashboardFilters(): void
    {
        $this->period = 'month';
        $this->startDate = '';
        $this->endDate = '';
        $this->categoryId = '';
        $this->topMeasure = 'revenue';
        $this->groupBy = 'day';
    }

    public function toggleFavourite(string $reportKey): void
    {
        $userId = Auth::id();
        if (! $userId || ! Schema::hasTable('report_favourites')) {
            return;
        }

        $fav = ReportFavourite::where('user_id', $userId)->where('report_key', $reportKey)->first();
        if ($fav) {
            $fav->delete();
        } else {
            ReportFavourite::create([
                'user_id' => $userId,
                'report_key' => $reportKey,
            ]);
        }
    }

    public function render(ReportRegistry $registry, ReportsAnalyticsService $analyticsService): View
    {
        /** @var User $user */
        $user = Auth::user();

        $isSystemAdmin = $user->hasRole(Role::SystemAdmin) || ! $user->canAccessBusinessData();
        $isOwner = $user->hasRole(Role::Owner);
        $isManager = $user->hasRole(Role::PharmacyManager);
        $isStaff = $user->hasRole(Role::PharmacyStaff) && ! $isOwner && ! $isManager;

        // ── SYSTEM ADMINISTRATOR: purely technical dashboard, zero business data ──
        if ($isSystemAdmin) {
            $adminDashboard = $analyticsService->computeAdminDashboard();

            return view('livewire.reports.index', [
                'isSystemAdmin'   => true,
                'adminDashboard'  => $adminDashboard,
                // Provide safe defaults for every variable the shared view references
                'isOwner'          => false,
                'isManager'        => false,
                'isStaff'          => false,
                'allCategories'    => [],
                'categoryCounts'   => [],
                'totalReportCount' => 0,
                'categories'       => [],
                'starredReports'   => [],
                'recentReports'    => [],
                'favKeys'          => [],
                'audienceMap'      => [],
                'showAnalyticsCharts' => false,
                'analytics'        => null,
                'categoriesList'   => collect(),
            ]);
        }

        // ── BUSINESS USER: Owner / Manager / Staff ────────────────────────────────
        $rawCategories = $registry->byCategoryFor($user);
        $allCategories = [];
        foreach ($rawCategories as $catKey => $catData) {
            $allCategories[$catKey] = $catData['reports'] ?? [];
        }

        $favKeys = Schema::hasTable('report_favourites')
            ? ReportFavourite::where('user_id', $user->id)->pluck('report_key')->toArray()
            : [];

        $recentKeys = Schema::hasTable('report_runs_log')
            ? ReportRunsLog::where('user_id', $user->id)
                ->orderByDesc('run_at')
                ->pluck('report_key')
                ->unique()
                ->take(5)
                ->values()
                ->toArray()
            : [];

        $starredReports = [];
        foreach ($favKeys as $key) {
            $rep = $registry->get($key);
            if ($rep && $rep->canView($user)) {
                $starredReports[] = $rep;
            }
        }

        $recentReports = [];
        foreach ($recentKeys as $key) {
            $rep = $registry->get($key);
            if ($rep && $rep->canView($user)) {
                $recentReports[] = $rep;
            }
        }

        // Zero-query in-memory role previews to compute audience badges without DB hits.
        $staffPreview = new User;
        $staffPreview->setRelation('roles', collect([new RoleModel(['slug' => Role::PharmacyStaff->value, 'name' => 'Pharmacy Staff'])]));
        $managerPreview = new User;
        $managerPreview->setRelation('roles', collect([new RoleModel(['slug' => Role::PharmacyManager->value, 'name' => 'Pharmacy Manager'])]));

        $audienceMap = [];
        $totalReportCount = 0;
        $categoryCounts = [];
        foreach ($allCategories as $catKey => $reps) {
            $categoryCounts[$catKey] = count($reps);
            $totalReportCount += count($reps);
            foreach ($reps as $rep) {
                if ($rep->canView($staffPreview)) {
                    $audienceMap[$rep->key()] = 'All Staff';
                } elseif ($rep->canView($managerPreview)) {
                    $audienceMap[$rep->key()] = 'Owner & Manager';
                } else {
                    $audienceMap[$rep->key()] = 'Owner Only';
                }
            }
        }

        $categories = $allCategories;
        if (trim($this->search) === '' && $this->selectedCategory !== 'all' && isset($categories[$this->selectedCategory])) {
            $categories = [$this->selectedCategory => $categories[$this->selectedCategory]];
        }

        if (trim($this->search) !== '') {
            $term = strtolower(trim($this->search));
            foreach ($categories as $cat => $reps) {
                $filtered = array_filter(
                    $reps,
                    fn ($rep) => str_contains(strtolower($rep->name()), $term)
                        || str_contains(strtolower($rep->description()), $term)
                        || str_contains(strtolower($rep->key()), $term)
                );
                if (empty($filtered)) {
                    unset($categories[$cat]);
                } else {
                    $categories[$cat] = array_values($filtered);
                }
            }
        }

        // Staff cannot see Finance, Compliance, Purchasing, Audit or Staff Performance analytics tabs
        if ($isStaff && $this->selectedCategory === 'compliance') {
            $this->selectedCategory = 'all';
        }
        if ($isStaff && in_array($this->analyticsTab, ['finance', 'compliance', 'staff', 'purchasing', 'audit'], true)) {
            $this->analyticsTab = 'sales';
        }

        // Analytics charts are shown both on the Overview Dashboard and inside selected categories
        $showAnalyticsCharts = true;

        $analytics = $analyticsService->buildDashboard(
            viewer: $user,
            period: $this->period,
            startDate: $this->startDate !== '' ? $this->startDate : null,
            endDate: $this->endDate !== '' ? $this->endDate : null,
            categoryId: $this->categoryId !== '' ? (int) $this->categoryId : null,
            topMeasure: $this->topMeasure,
            groupBy: $this->groupBy
        );

        $categoriesList = Schema::hasTable('categories')
            ? Category::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.reports.index', [
            'isSystemAdmin'    => false,
            'adminDashboard'   => null,
            'isOwner'          => $isOwner,
            'isManager'        => $isManager,
            'isStaff'          => $isStaff,
            'allCategories'    => $allCategories,
            'categoryCounts'   => $categoryCounts,
            'totalReportCount' => $totalReportCount,
            'categories'       => $categories,
            'starredReports'   => $starredReports,
            'recentReports'    => $recentReports,
            'favKeys'          => $favKeys,
            'audienceMap'      => $audienceMap,
            'showAnalyticsCharts' => $showAnalyticsCharts,
            'analytics'        => $analytics,
            'categoriesList'   => $categoriesList,
        ]);
    }
}
