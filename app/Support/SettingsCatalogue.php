<?php

namespace App\Support;

/**
 * Every setting the system knows (UC-38 step 2, README "Settings reference").
 *
 * `default` is the BRD default; null means "Not set": later use cases must treat
 * a missing required setting as "approval required" or "feature blocked",
 * never guess (AGENTS.md rule 8).
 */
final class SettingsCatalogue
{
    /**
     * @return array<string, array{group: string, type: string, default: mixed, required: bool, sensitive?: bool, description: string, label: string}>
     */
    public static function all(): array
    {
        return [
            // 1. Pharmacy Profile & Branding
            'profile.name' => self::def('profile', 'string', null, true, 'Official registered pharmacy name', 'Pharmacy Name'),
            'profile.licence_number' => self::def('profile', 'string', null, true, 'Regulatory pharmacy practice licence number', 'Pharmacy Licence Number'),
            'profile.phone' => self::def('profile', 'string', null, false, 'Primary pharmacy contact phone number', 'Contact Phone Number'),
            'profile.address' => self::def('profile', 'string', null, false, 'Physical business address and facility location', 'Facility Address'),
            'profile.currency' => self::def('profile', 'currency', 'ETB', true, 'Standard operating currency code (e.g. ETB)', 'Currency Code'),
            'profile.logo' => self::def('profile', 'image', null, false, 'Pharmacy brand logo displayed on receipts and headers', 'Brand Logo'),
            'profile.receipt_footer' => self::def('profile', 'string', null, false, 'Standard thank you message or legal notice on receipts', 'Receipt Footer Note'),

            // 2. Sales & Point of Sale
            'sales.active_payment_methods' => self::def('sales', 'payment_methods', ['cash', 'mobile_money', 'card', 'bank_transfer'], true, 'Active payment channels enabled at point-of-sale checkout', 'Active Payment Channels'),
            'shifts.variance_alert_threshold' => self::def('sales', 'money', 5000, false, 'Cash shift variance threshold (in santim) triggering an alert', 'Cash Variance Alert Threshold'),
            'sales.refund_limit' => self::def('sales', 'money', null, false, 'Refund value above which manager approval is required', 'Refund Approval Threshold'),
            'sales.return_window_days' => self::def('sales', 'pos_int', null, false, 'Maximum eligible days for customer return acceptance', 'Return Window (Days)'),

            // 3. Inventory & Expiry Control
            'inventory.near_expiry_alert_days' => self::def('inventory', 'desc_int_list', [90, 60, 30], true, 'Near-expiry warning intervals in days (descending sequence)', 'Near-Expiry Warning Intervals'),
            'inventory.receipt_requires_confirmation' => self::def('inventory', 'bool', true, true, 'Require pharmacy manager verification before received stock is sellable', 'Mandatory Receipt Verification'),
            'inventory.minimum_shelf_life_days' => self::def('inventory', 'pos_int', null, false, 'Minimum remaining shelf life accepted when receiving stock', 'Minimum Shelf Life (Days)'),
            'inventory.adjustment_value_threshold' => self::def('inventory', 'money', null, false, 'Stock adjustment valuation requiring manager approval', 'Adjustment Approval Threshold'),
            'inventory.recount_threshold' => self::def('inventory', 'pos_int', null, false, 'Discrepancy quantity threshold that triggers mandatory recount', 'Discrepancy Recount Threshold'),
            'inventory.disposal_methods' => self::def('inventory', 'string_list', ['return_to_supplier', 'incineration', 'authorised_collector', 'other'], false, 'Authorized disposal methods for expired and damaged items', 'Authorized Disposal Methods'),
            'inventory.authorised_collectors' => self::def('inventory', 'string_list', [], false, 'Authorized waste collection agencies for pharmaceutical disposal', 'Authorized Waste Collectors'),

            // 4. Prescriptions & Clinical Compliance
            'pharmacy.handles_controlled_drugs' => self::def('prescriptions', 'bool', true, true, 'Enable controlled substances dispensing and official register maintenance', 'Controlled Drugs Register'),
            'prescriptions.validity_days' => self::def('prescriptions', 'pos_int', null, false, 'Prescription validity duration from date of issue', 'Prescription Validity Window'),
            'prescriptions.repeat_purchase_warning_days' => self::def('prescriptions', 'pos_int', null, false, 'Alert window for frequent repeated prescription purchases', 'Repeat Purchase Alert Window'),
            'prescriptions.licence_categories_allowed' => self::def('prescriptions', 'string_list', [], false, 'Staff licence categories authorized to dispense prescriptions', 'Authorized Dispenser Licences'),

            // 5. System, Security & Policies
            'security.idle_timeout_minutes' => self::def('security', 'pos_int', 15, true, 'System idle minutes before automated session timeout', 'Session Idle Timeout (Minutes)'),
            'security.max_failed_logins' => self::def('security', 'pos_int', 5, true, 'Consecutive failed login attempts allowed before account lock', 'Max Failed Login Attempts'),
            'security.lockout_minutes' => self::def('security', 'pos_int', 15, true, 'Account lockout duration in minutes (0 for manual unlock only)', 'Account Lockout Duration'),
            'security.password_history' => self::def('security', 'pos_int', 5, true, 'Number of recent passwords restricted from reuse', 'Password History Restriction'),
            'approvals.expiry_hours' => self::def('security', 'pos_int', 72, true, 'Hours before pending approval requests expire automatically', 'Approval Request Expiry (Hours)'),
            'staff.licence_alert_days' => self::def('security', 'pos_int', 60, true, 'Advance warning days before staff professional licence expires', 'Staff Licence Expiry Warning'),
            'finance.expense_approval_limit' => self::def('security', 'money', null, false, 'Operational expense limit above which owner approval is required', 'Expense Owner Approval Limit'),
            'reports.show_cost_profit' => self::def('security', 'bool', false, false, 'Display Cost of Goods Sold and gross profit metrics on management dashboard', 'Show Margins & Profits in Reports'),
            'general.default_language' => self::def('security', 'locale', 'en', true, 'Default user interface language', 'System Default Language'),
            'general.receipt_language' => self::def('security', 'receipt_language', 'default', false, 'Receipt print language preference', 'Thermal Receipt Language'),
            'general.receipt_format' => self::def('security', 'string', null, false, 'Receipt printing layout guidelines and thermal printer settings', 'Thermal Print Layout Guidelines'),
            'backup.opening_hours' => self::def('security', 'string', null, false, 'Operating hours window during which automated backups are scheduled', 'Backup Operating Hours Window'),
            'backup.retention_days' => self::def('security', 'pos_int', null, false, 'Automated backup snapshot retention period in days', 'Backup Snapshot Retention (Days)'),
        ];
    }

    /** @return list<string> */
    public static function groups(): array
    {
        return array_values(array_unique(array_map(fn ($d) => $d['group'], self::all())));
    }

    /** @return array{group: string, type: string, default: mixed, required: bool, description: string, label: string}|null */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    private static function def(string $group, string $type, mixed $default, bool $required, string $description, ?string $label = null, bool $sensitive = false): array
    {
        $label = $label ?? $description;

        return compact('group', 'type', 'default', 'required', 'description', 'label') + ['sensitive' => $sensitive];
    }
}
