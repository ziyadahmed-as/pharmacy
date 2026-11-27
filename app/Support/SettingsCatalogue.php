<?php

namespace App\Support;

/**
 * Every setting the system knows (UC-38 step 2, README "Settings reference").
 *
 * `default` is the BRD default; null means "Not set": later use cases must treat
 * a missing required setting as "approval required" or "feature blocked",
 * never guess (AGENTS.md rule 8).
 *
 * `required` keys appear in the Owner/PM dashboard banner while "Not set".
 */
final class SettingsCatalogue
{
    /**
     * @return array<string, array{group: string, type: string, default: mixed, required: bool, sensitive?: bool, description: string}>
     */
    public static function all(): array
    {
        return [
            // profile
            'profile.name' => self::def('profile', 'string', null, true, 'Official registered pharmacy name'),
            'profile.address' => self::def('profile', 'string', null, false, 'Physical business address and facility location'),
            'profile.phone' => self::def('profile', 'string', null, false, 'Primary pharmacy contact phone number'),
            'profile.licence_number' => self::def('profile', 'string', null, true, 'Regulatory pharmacy practice licence number'),
            'profile.logo' => self::def('profile', 'image', null, false, 'Pharmacy brand logo displayed on receipts and headers'),
            'profile.currency' => self::def('profile', 'currency', 'ETB', true, 'Standard operating currency code (e.g. ETB)'),
            'profile.receipt_footer' => self::def('profile', 'string', null, false, 'Standard thank you message or legal notice on receipts'),
            // security
            'security.max_failed_logins' => self::def('security', 'pos_int', 5, true, 'Consecutive failed login attempts allowed before account lock'),
            'security.lockout_minutes' => self::def('security', 'pos_int', 15, true, 'Account lockout duration in minutes (0 for manual unlock only)'),
            'security.idle_timeout_minutes' => self::def('security', 'pos_int', 15, true, 'System idle minutes before automated session timeout'),
            'security.password_history' => self::def('security', 'pos_int', 5, true, 'Number of recent passwords restricted from reuse'),
            // approvals
            'approvals.expiry_hours' => self::def('approvals', 'pos_int', 72, true, 'Hours before pending approval requests expire automatically'),
            // staff
            'staff.licence_alert_days' => self::def('staff', 'pos_int', 60, true, 'Advance warning days before staff professional licence expires'),
            // inventory
            'inventory.near_expiry_alert_days' => self::def('inventory', 'desc_int_list', [90, 60, 30], true, 'Near-expiry warning intervals in days (descending sequence)'),
            'inventory.minimum_shelf_life_days' => self::def('inventory', 'pos_int', null, false, 'Minimum remaining shelf life accepted when receiving stock'),
            'inventory.adjustment_value_threshold' => self::def('inventory', 'money', null, false, 'Stock adjustment valuation requiring manager approval'),
            'inventory.recount_threshold' => self::def('inventory', 'pos_int', null, false, 'Discrepancy quantity threshold that triggers mandatory recount'),
            'inventory.receipt_requires_confirmation' => self::def('inventory', 'bool', true, true, 'Require pharmacy manager verification before received stock is sellable'),
            'inventory.disposal_methods' => self::def('inventory', 'string_list', ['return_to_supplier', 'incineration', 'authorised_collector', 'other'], false, 'Authorized disposal methods for expired and damaged items'),
            'inventory.authorised_collectors' => self::def('inventory', 'string_list', [], false, 'Authorized waste collection agencies for pharmaceutical disposal'),
            // sales
            'sales.refund_limit' => self::def('sales', 'money', null, false, 'Refund value above which manager approval is required'),
            'sales.return_window_days' => self::def('sales', 'pos_int', null, false, 'Maximum eligible days for customer return acceptance'),
            'sales.active_payment_methods' => self::def('sales', 'payment_methods', ['cash', 'mobile_money', 'card', 'bank_transfer'], true, 'Active payment channels enabled at point-of-sale checkout'),
            'shifts.variance_alert_threshold' => self::def('sales', 'money', 5000, false, 'Cash shift variance threshold (in santim) triggering an alert'),
            // prescriptions
            'prescriptions.validity_days' => self::def('prescriptions', 'pos_int', null, false, 'Prescription validity duration from date of issue'),
            'prescriptions.repeat_purchase_warning_days' => self::def('prescriptions', 'pos_int', null, false, 'Alert window for frequent repeated prescription purchases'),
            'prescriptions.licence_categories_allowed' => self::def('prescriptions', 'string_list', [], false, 'Staff licence categories authorized to dispense prescriptions'),
            'pharmacy.handles_controlled_drugs' => self::def('prescriptions', 'bool', true, true, 'Enable controlled substances dispensing and official register maintenance'),
            // finance
            'finance.expense_approval_limit' => self::def('finance', 'money', null, false, 'Operational expense limit above which owner approval is required'),
            'reports.show_cost_profit' => self::def('finance', 'bool', false, false, 'Display Cost of Goods Sold and gross profit metrics on management dashboard'),
            // receipt and language
            'general.default_language' => self::def('general', 'locale', 'en', true, 'Default user interface language'),
            'general.receipt_language' => self::def('general', 'receipt_language', 'default', false, 'Receipt print language preference'),
            'general.receipt_format' => self::def('general', 'string', null, false, 'Receipt printing layout guidelines and thermal printer settings'),
            // backup
            'backup.opening_hours' => self::def('backup', 'string', null, false, 'Operating hours window during which automated backups are scheduled'),
            'backup.retention_days' => self::def('backup', 'pos_int', null, false, 'Automated backup snapshot retention period in days'),
        ];
    }

    /** @return list<string> */
    public static function groups(): array
    {
        return array_values(array_unique(array_map(fn ($d) => $d['group'], self::all())));
    }

    /** @return array{group: string, type: string, default: mixed, required: bool, description: string}|null */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    private static function def(string $group, string $type, mixed $default, bool $required, string $description, bool $sensitive = false): array
    {
        return compact('group', 'type', 'default', 'required', 'description') + ['sensitive' => $sensitive];
    }
}
