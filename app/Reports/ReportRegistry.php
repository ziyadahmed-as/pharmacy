<?php

namespace App\Reports;

use App\Models\User;
use App\Reports\Contracts\ReportDefinition;
use App\Reports\Definitions\Consolidated\Audit\ApprovalsGovernanceAuditReport;
use App\Reports\Definitions\Consolidated\Audit\UserActivitySecurityReport;
use App\Reports\Definitions\Consolidated\Compliance\ControlledDrugsRecallsReport;
use App\Reports\Definitions\Consolidated\Compliance\PrescriptionDispensingReport;
use App\Reports\Definitions\Consolidated\Finance\CashPaymentsReconciliationReport;
use App\Reports\Definitions\Consolidated\Finance\ExpensesProfitCreditReport;
use App\Reports\Definitions\Consolidated\Inventory\InventoryStockValuationReport;
use App\Reports\Definitions\Consolidated\Inventory\StockAlertsExpiryReport;
use App\Reports\Definitions\Consolidated\Inventory\StockMovementsAdjustmentsReport;
use App\Reports\Definitions\Consolidated\Inventory\StocktakeDisposalsReport;
use App\Reports\Definitions\Consolidated\Sales\BatchFefoTraceabilityReport;
use App\Reports\Definitions\Consolidated\Sales\ProductCategorySalesReport;
use App\Reports\Definitions\Consolidated\Sales\ReturnsRefundsVoidsReport;
use App\Reports\Definitions\Consolidated\Sales\SalesRevenueAnalysisReport;
use App\Reports\Definitions\Consolidated\Staff\StaffPerformanceProductivityReport;

/**
 * Registry of the 15 consolidated report definitions (UC-30).
 *
 * The original 36 reports have been merged into these 15 essential reports.
 * See ConsolidationMap::map() for the full 36→15 mapping documentation.
 * The original report definition classes are retained in their directories
 * and are instantiated inside each consolidated report's constituents() method.
 *
 * @uc UC-30 @fr FR-7.1 to 7.6, 2.19, 4.12 @ac AC-29
 */
class ReportRegistry
{
    /** @var array<string, ReportDefinition> */
    protected array $reports = [];

    public function __construct()
    {
        $this->registerDefaults();
    }

    protected function registerDefaults(): void
    {
        // ── Sales & Revenue (4 consolidated reports) ─────────────────────────
        $this->register(new SalesRevenueAnalysisReport);    // was: sales_summary + sales_by_payment_method + customer_purchase_history
        $this->register(new ProductCategorySalesReport);    // was: sales_by_product + sales_by_category + sales_by_staff
        $this->register(new BatchFefoTraceabilityReport);   // was: sales_by_batch + sales_fefo_allocation
        $this->register(new ReturnsRefundsVoidsReport);     // was: sales_returns_refunds + audit_voids + audit_refunds

        // ── Inventory & Stock (4 consolidated reports) ────────────────────────
        $this->register(new InventoryStockValuationReport); // was: inventory_current_stock + stock_valuation + inventory_batch_tracking
        $this->register(new StockAlertsExpiryReport);       // was: inventory_low_stock + inventory_near_expiry + inventory_expired
        $this->register(new StockMovementsAdjustmentsReport); // was: inventory_ledger + product_movement + audit_adjustments
        $this->register(new StocktakeDisposalsReport);      // was: stocktake_variance + inventory_disposals_returns + compliance_disposals + audit_disposals

        // ── Finance (2 consolidated reports) ─────────────────────────────────
        $this->register(new CashPaymentsReconciliationReport); // was: cash_shift_summary + daily_closing_history
        $this->register(new ExpensesProfitCreditReport);    // was: expenses_by_category + credit_ageing + audit_price_changes

        // ── Compliance & Regulatory (2 consolidated reports) ─────────────────
        $this->register(new PrescriptionDispensingReport);  // was: compliance_prescriptions + dispensing_by_staff
        $this->register(new ControlledDrugsRecallsReport);  // was: compliance_controlled_drugs + compliance_recalls

        // ── Audit & Governance (2 consolidated reports) ───────────────────────
        $this->register(new UserActivitySecurityReport);    // was: audit_user_activity
        $this->register(new ApprovalsGovernanceAuditReport); // was: approvals_log

        // ── Staff & Performance (1 consolidated report) ───────────────────────
        $this->register(new StaffPerformanceProductivityReport); // was: staff_performance + sales_by_staff (second view)
    }

    public function register(ReportDefinition $report): void
    {
        $this->reports[$report->key()] = $report;
    }

    public function get(string $key): ?ReportDefinition
    {
        return $this->reports[$key] ?? null;
    }

    /** @return array<string, ReportDefinition> */
    public function all(): array
    {
        return $this->reports;
    }

    /** @return array<string, ReportDefinition> */
    public function availableFor(User $user): array
    {
        return array_filter($this->reports, fn (ReportDefinition $report) => $report->canView($user));
    }

    /**
     * @return array<string, array{title: string, reports: array<string, ReportDefinition>}>
     */
    public function byCategoryFor(User $user): array
    {
        $available = $this->availableFor($user);

        $grouped = [
            'sales'      => ['title' => __('reports.category_sales'),      'reports' => []],
            'inventory'  => ['title' => __('reports.category_inventory'),  'reports' => []],
            'finance'    => ['title' => __('reports.category_finance'),    'reports' => []],
            'compliance' => ['title' => __('reports.category_compliance'), 'reports' => []],
            'audit'      => ['title' => __('reports.category_audit'),      'reports' => []],
            'staff'      => ['title' => __('reports.category_staff'),      'reports' => []],
        ];

        foreach ($available as $key => $report) {
            $cat = $report->category();
            if (isset($grouped[$cat])) {
                $grouped[$cat]['reports'][$key] = $report;
            }
        }

        // Filter out empty categories
        return array_filter($grouped, fn ($g) => ! empty($g['reports']));
    }
}
