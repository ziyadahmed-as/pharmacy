<?php

return [
    'key' => 'Setting',
    'value' => 'Value',
    'history' => 'History',
    'pending' => 'Change pending approval',
    'request_change' => 'Request change',
    'edit_setting' => 'Edit setting',
    'saved' => 'Setting updated successfully.',
    'request_sent' => 'The change was sent for approval. It is not active yet.',
    'approval_note' => 'A Pharmacy Manager or the Owner must approve this before it takes effect.',
    'read_only' => 'You can view settings. Only the System Administrator can request changes; you approve them.',
    'list_hint' => 'For lists separate values with commas.',
    'logo' => 'Logo (PNG, JPG or WebP, up to 1 MB)',
    'summary' => 'Change setting :key',
    'group' => [
        'profile' => 'Pharmacy Profile',
        'security' => 'Security & Access',
        'approvals' => 'Approvals',
        'staff' => 'Staff & Licences',
        'inventory' => 'Inventory Control',
        'sales' => 'Sales & Shifts',
        'prescriptions' => 'Prescriptions & Controlled Drugs',
        'finance' => 'Finance & Profit',
        'general' => 'Language & Receipts',
        'backup' => 'Backup & Data Retention',
        'pharmacy' => 'Controlled Drugs & Compliance',
        'shifts' => 'Till & Cash Shifts',
        'reports' => 'Reporting & Analytics',
    ],
    'error' => [
        'unknown' => 'Unknown setting.',
        'required' => 'A value is required.',
        'pos_int' => 'Enter a whole number greater than zero.',
        'currency' => 'Enter a 3-letter currency code, for example ETB.',
        'int_list' => 'Enter whole numbers greater than zero, separated by commas.',
        'descending' => 'Numbers must go from largest to smallest with no repeats, for example 90, 60, 30.',
        'money' => 'Enter an amount of zero or more.',
        'payment_methods' => 'Choose from: cash, mobile_money, card, bank_transfer.',
        'locale' => 'Choose a supported language.',
        'pending_exists' => 'A change for this setting is already waiting for approval.',
    ],

    // Payment methods master (UC-30)
    'payment_method_created' => 'Payment method created successfully.',
    'payment_method_updated' => 'Payment method updated successfully.',
    'payment_method_status_updated' => 'Payment method status updated.',

    // Expense categories master (UC-28)
    'expense_category_created' => 'Expense category created successfully.',
    'expense_category_updated' => 'Expense category updated successfully.',
    'expense_category_status_updated' => 'Expense category status updated.',
];
