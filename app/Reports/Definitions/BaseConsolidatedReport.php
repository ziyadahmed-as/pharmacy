<?php

namespace App\Reports\Definitions;

use App\Reports\Contracts\ReportDefinition;

/**
 * Base class for the 15 consolidated reports.
 *
 * Each consolidated report wraps 2–5 original report definitions.
 * The active sub-report is selected via the `sub_report` filter key,
 * which is passed through from the Run component's URL parameter.
 *
 * When no sub_report is specified the first constituent is used by default.
 *
 * The consolidation map is documented in ConsolidationMap.php.
 */
abstract class BaseConsolidatedReport extends BaseReportDefinition
{
    /**
     * Returns the ordered list of constituent report definitions.
     * Keys are the sub_report slug; values are the ReportDefinition instances.
     *
     * @return array<string, ReportDefinition>
     */
    abstract public function constituents(): array;

    /**
     * Resolve the active sub-report definition for a given filters array.
     */
    public function resolveConstituent(array $filters): ReportDefinition
    {
        $key = $filters['sub_report'] ?? '';
        $map = $this->constituents();
        return $map[$key] ?? reset($map);
    }

    /**
     * availableFilters merges the constituents' filters union,
     * plus the sub_report selector itself.
     */
    public function availableFilters(): array
    {
        $merged = ['sub_report' => true];
        foreach ($this->constituents() as $def) {
            foreach ($def->availableFilters() as $k => $v) {
                if (! isset($merged[$k])) {
                    $merged[$k] = $v;
                }
            }
        }
        return $merged;
    }

    public function headers(\App\Models\User $user): array
    {
        // Headers are dynamic — resolved per sub-report at query time.
        return [];
    }

    public function query(array $filters, \App\Models\User $user): array
    {
        $constituent = $this->resolveConstituent($filters);
        return $constituent->query($filters, $user);
    }

    public function isSensitive(): bool
    {
        return true;
    }

    /**
     * Return tab metadata for the Run view to render the sub-report navigation.
     * Each entry: ['key' => string, 'label' => string, 'description' => string]
     *
     * @return list<array{key: string, label: string, description: string}>
     */
    public function tabs(): array
    {
        $tabs = [];
        foreach ($this->constituents() as $key => $def) {
            $tabs[] = [
                'key'         => $key,
                'label'       => $def->name(),
                'description' => $def->description(),
            ];
        }
        return $tabs;
    }
}
