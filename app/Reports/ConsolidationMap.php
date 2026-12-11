<?php

namespace App\Reports;

/**
 * Documents the consolidation of 36 original reports into 15 essential reports.
 *
 * FORMAT:
 *   '<consolidated_key>' => [
 *       'title'        => 'Consolidated Report Name',
 *       'category'     => 'sales|inventory|finance|compliance|audit',
 *       'constituents' => [
 *           '<sub_report_key>' => '<original_report_key>',
 *           ...
 *       ],
 *   ]
 *
 * The original 36 report keys and their consolidated destinations are listed below.
 * No original report definitions are deleted; they are instantiated inside each
 * consolidated class and remain queryable via the sub_report filter.
 */
final class ConsolidationMap
{
    /**
     * @return array<string, array{title: string, category: string, constituents: array<string, string>}>
     */
    public static function map(): array
    {
        return [

            // ── SALES & REVENUE ───────────────────────────────────────────────

            'sales_revenue_analysis' => [
                'title'        => 'Sales Summary & Revenue Analysis',
                'category'     => 'sales',
                'constituents' => [
                    'sales_summary'           => 'sales_summary',           // original
                    'sales_by_payment_method' => 'sales_by_payment_method', // original
                    'customer_purchase_history' => 'customer_purchase_history', // original
                ],
            ],

            'product_category_sales' => [
                'title'        => 'Product & Category Sales Performance',
                'category'     => 'sales',
                'constituents' => [
                    'sales_by_product'  => 'sales_by_product',  // original
                    'sales_by_category' => 'sales_by_category', // original
                    'sales_by_staff'    => 'sales_by_staff',    // original
                ],
            ],

            'batch_fefo_traceability' => [
                'title'        => 'Batch Sales & FEFO Traceability',
                'category'     => 'sales',
                'constituents' => [
                    'sales_by_batch'       => 'sales_by_batch',       // original
                    'sales_fefo_allocation'=> 'sales_fefo_allocation', // original
                ],
            ],

            'returns_refunds_voids' => [
                'title'        => 'Returns, Refunds & Voided Sales',
                'category'     => 'sales',
                'constituents' => [
                    'sales_returns_refunds' => 'sales_returns_refunds', // original
                    'audit_voids'           => 'audit_voids',           // original (moved from audit)
                    'audit_refunds'         => 'audit_refunds',         // original (moved from audit)
                ],
            ],

            // ── INVENTORY & STOCK ─────────────────────────────────────────────

            'inventory_stock_valuation' => [
                'title'        => 'Inventory Overview & Stock Valuation',
                'category'     => 'inventory',
                'constituents' => [
                    'inventory_current_stock' => 'inventory_current_stock', // original
                    'stock_valuation'         => 'stock_valuation',         // original
                    'inventory_batch_tracking'=> 'inventory_batch_tracking',// original
                ],
            ],

            'stock_alerts_expiry' => [
                'title'        => 'Stock Alerts & Expiry Management',
                'category'     => 'inventory',
                'constituents' => [
                    'inventory_low_stock'  => 'inventory_low_stock',  // original
                    'inventory_near_expiry'=> 'inventory_near_expiry',// original
                    'inventory_expired'    => 'inventory_expired',    // original
                ],
            ],

            'stock_movements_adjustments' => [
                'title'        => 'Stock Movements, Adjustments & Traceability',
                'category'     => 'inventory',
                'constituents' => [
                    'inventory_ledger'      => 'inventory_ledger',      // original
                    'product_movement'      => 'product_movement',      // original
                    'audit_adjustments'     => 'audit_adjustments',     // original (moved from audit)
                ],
            ],

            'stocktake_disposals' => [
                'title'        => 'Stocktake, Disposals & Supplier Returns',
                'category'     => 'inventory',
                'constituents' => [
                    'stocktake_variance'           => 'stocktake_variance',           // original
                    'inventory_disposals_returns'  => 'inventory_disposals_returns',  // original
                    'compliance_disposals'         => 'compliance_disposals',         // original (moved from compliance)
                    'audit_disposals'              => 'audit_disposals',              // original (moved from audit)
                ],
            ],

            // ── FINANCE ───────────────────────────────────────────────────────

            'cash_payments_reconciliation' => [
                'title'        => 'Cash, Payments & Shift Reconciliation',
                'category'     => 'finance',
                'constituents' => [
                    'cash_shift_summary'      => 'cash_shift_summary',      // original
                    'daily_closing_history'   => 'daily_closing_history',   // original
                ],
            ],

            'expenses_profit_credit' => [
                'title'        => 'Expenses, Profit & Credit Receivables',
                'category'     => 'finance',
                'constituents' => [
                    'expenses_by_category' => 'expenses_by_category', // original
                    'credit_ageing'        => 'credit_ageing',        // original
                    'audit_price_changes'  => 'audit_price_changes',  // original (moved from audit)
                ],
            ],

            // ── COMPLIANCE & REGULATORY ───────────────────────────────────────

            'prescription_dispensing' => [
                'title'        => 'Prescription & Dispensing Compliance',
                'category'     => 'compliance',
                'constituents' => [
                    'compliance_prescriptions' => 'compliance_prescriptions', // original
                    'dispensing_by_staff'      => 'dispensing_by_staff',      // original
                ],
            ],

            'controlled_drugs_recalls' => [
                'title'        => 'Controlled Drugs, Recalls & Disposal Compliance',
                'category'     => 'compliance',
                'constituents' => [
                    'compliance_controlled_drugs' => 'compliance_controlled_drugs', // original
                    'compliance_recalls'          => 'compliance_recalls',          // original
                ],
            ],

            // ── AUDIT & GOVERNANCE ────────────────────────────────────────────

            'user_activity_security' => [
                'title'        => 'User Activity & Security Audit',
                'category'     => 'audit',
                'constituents' => [
                    'audit_user_activity' => 'audit_user_activity', // original
                ],
            ],

            'approvals_governance_audit' => [
                'title'        => 'Approvals, Refunds & Stock Adjustment Audit',
                'category'     => 'audit',
                'constituents' => [
                    'approvals_log'   => 'approvals_log',   // original
                    'audit_adjustments_audit' => 'audit_adjustments', // alias for audit tab
                ],
            ],

            // ── STAFF & PERFORMANCE ───────────────────────────────────────────

            'staff_performance' => [
                'title'        => 'Staff Performance & Productivity',
                'category'     => 'staff',
                'constituents' => [
                    'staff_performance'  => 'staff_performance',  // original
                    'sales_by_staff_perf'=> 'sales_by_staff',     // original (second view)
                ],
            ],

        ];
    }

    /**
     * Returns every original report key and the consolidated key it belongs to.
     *
     * @return array<string, string>
     */
    public static function originalToConsolidated(): array
    {
        $result = [];
        foreach (self::map() as $consolidatedKey => $data) {
            foreach ($data['constituents'] as $subKey => $originalKey) {
                $result[$originalKey] = $consolidatedKey;
            }
        }
        return $result;
    }
}
