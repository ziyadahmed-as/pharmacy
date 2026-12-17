<?php

namespace App\Reports\Definitions\Finance;

use App\Models\Expense;
use App\Models\User;
use App\Reports\Definitions\BaseReportDefinition;
use Illuminate\Support\Facades\Schema;

/**
 * Expenses by category report (UC-30/UC-28).
 */
class ExpensesByCategoryReport extends BaseReportDefinition
{
    public function key(): string
    {
        return 'expenses_by_category';
    }

    public function name(): string
    {
        return __('reports.expenses_by_category_name') ?: 'Expenses by Category';
    }

    public function category(): string
    {
        return 'finance';
    }

    public function description(): string
    {
        return __('reports.expenses_by_category_desc') ?: 'Breakdown of operational expenses grouped by category, showing approvals and totals.';
    }

    public function availableFilters(): array
    {
        return [
            'date_range' => true,
            'category_id' => true,
            'status' => true,
        ];
    }

    public function headers(User $user): array
    {
        return [
            __('reports.col_date') ?: 'Date',
            __('reports.col_category') ?: 'Category',
            __('reports.col_description') ?: 'Description',
            __('reports.col_amount') ?: 'Amount',
            __('reports.col_status') ?: 'Status',
            __('reports.col_recorded_by') ?: 'Recorded By',
            __('reports.col_approved_by') ?: 'Approved By',
        ];
    }

    public function query(array $filters, User $user): array
    {
        [$start, $end] = $this->parseDateRange($filters);

        $hasCatTable = Schema::hasTable('expense_categories');
        $with = $hasCatTable ? ['creator', 'approver', 'expenseCategory'] : ['creator', 'approver'];

        $query = Expense::with($with)
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']), fn ($q) => $q->where('status', Expense::STATUS_POSTED))
            ->when(! empty($filters['category_id']) && $hasCatTable, fn ($q) => $q->where('expense_category_id', $filters['category_id']))
            ->orderByDesc('date');

        $expenses = $query->get();

        $rows = [];
        $totalAmount = 0;

        foreach ($expenses as $e) {
            $totalAmount += (int) $e->amount;
            $catName = ($hasCatTable && $e->relationLoaded('expenseCategory'))
                ? ($e->expenseCategory?->name ?? ucfirst($e->category))
                : ucfirst($e->category);

            $rows[] = [
                $e->date ? $e->date->format('Y-m-d') : '—',
                $catName,
                $e->description,
                $this->formatMoney((int) $e->amount),
                ucfirst($e->status),
                $e->creator?->name ?? '—',
                $e->approver?->name ?? '—',
            ];
        }

        return [
            'headers' => $this->headers($user),
            'rows' => $rows,
            'summary' => [
                'count' => count($expenses),
                'total_expenses' => $this->formatMoney($totalAmount),
            ],
            'row_count' => count($rows),
        ];
    }
}
