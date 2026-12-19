<?php

use App\Enums\Role;
use App\Http\Controllers\AuditExportController;
use App\Http\Controllers\BrandLogoController;
use App\Http\Controllers\CashRevenueExportController;
use App\Http\Controllers\ControlledDrugExportController;
use App\Http\Controllers\DailyClosingReportController;
use App\Http\Controllers\ExpiryStockExportController;
use App\Http\Controllers\KeepAliveController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\PrescriptionExportController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RefundReceiptController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\ShiftSummaryController;
use App\Http\Controllers\StaffDocumentController;
use App\Http\Controllers\StaffLicenceDocumentController;
use App\Http\Controllers\StaffPhotoController;
use App\Http\Controllers\UserDocumentController;
use App\Http\Controllers\UserEducationController;
use App\Http\Controllers\UserPhotoController;
use App\Http\Controllers\StockExportController;
use App\Livewire\Alerts as AlertsUi;
use App\Livewire\Approvals as ApprovalsUi;
use App\Livewire\Audit as AuditUi;
use App\Livewire\Auth\ChooseActingRole;
use App\Livewire\Auth\ForcePasswordChange;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Security;
use App\Livewire\Auth\TwoFactorChallenge;
use App\Livewire\Backup\RestoreChecklist;
use App\Livewire\Catalogue\Categories;
use App\Livewire\Catalogue\Form;
use App\Livewire\Catalogue\Import;
use App\Livewire\Catalogue\Index;
use App\Livewire\Catalogue\Show;
use App\Livewire\Closing as ClosingUi;
use App\Livewire\Credits\Ageing;
use App\Livewire\Credits\SetLimit;
use App\Livewire\Dashboard;
use App\Livewire\Finance\CashRevenue;
use App\Livewire\Finance\Expenses as ExpensesUi;
use App\Livewire\Inventory\Adjustments as AdjustmentsUi;
use App\Livewire\Inventory\Disposals as DisposalsUi;
use App\Livewire\Inventory\Receive;
use App\Livewire\Inventory\ShowReceipt;
use App\Livewire\Inventory\Stocktakes as StocktakesUi;
use App\Livewire\Notifications;
use App\Livewire\Pos as PosUi;
use App\Livewire\Prescriptions\Register;
use App\Livewire\Prescriptions\Search;
use App\Livewire\Quarantine as QuarantineUi;
use App\Livewire\Reports\Run;
use App\Livewire\Returns as ReturnsUi;
use App\Livewire\Sales as SalesUi;
use App\Livewire\Settings as SettingsUi;
use App\Livewire\Shifts as ShiftsUi;
use App\Livewire\Staff as StaffUi;
use App\Livewire\Stock as StockUi;
use App\Livewire\Tills as TillsUi;
use App\Livewire\Users as UsersUi;
use App\Models\Expense;
use App\Models\Prescription;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
| Pharmacy Management System - web routes.
| Every restricted route is protected by a permission gate (`can:`) AND by the
| action/component it opens (AGENTS.md section 4): never rely on hidden buttons.
*/

Route::get('/locale/{locale}', LocaleController::class)->name('locale.switch');
Route::get('/branding/logo', BrandLogoController::class)->name('branding.logo');

Route::middleware(['guest', 'throttle:auth'])->group(function () {
    Route::get('/', fn () => redirect()->route('login'));
    Route::get('/login', Login::class)->name('login');
    Route::get('/two-factor-challenge', TwoFactorChallenge::class)->name('two-factor.login');
});

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/force-password-change', ForcePasswordChange::class)->name('password.force-change');
    Route::post('/logout', LogoutController::class)->name('logout');
    Route::post('/keep-alive', KeepAliveController::class)->name('keep-alive');

    Route::middleware('password.changed')->group(function () {
        Route::get('/acting-role', ChooseActingRole::class)->name('acting-role');

        Route::middleware('acting.role')->group(function () {
            Route::get('/dashboard', Dashboard::class)->name('dashboard');
            Route::get('/owner/dashboard', App\Livewire\Owner\Dashboard::class)->middleware('can:role-owner')->name('owner.dashboard');
            Route::get('/notifications', Notifications::class)->name('notifications');
            Route::get('/security', Security::class)->name('security');

            // UC-39: staff records and licences (new staff are registered during user account creation)
            Route::middleware('can:viewAny,App\Models\Staff')->group(function () {
                Route::get('/staff', StaffUi\Index::class)->name('staff.index');
                Route::get('/staff/create', fn () => redirect()->route('users.create'))->middleware('can:staff.manage')->name('staff.create');
                Route::get('/staff/{staff}', StaffUi\Show::class)->name('staff.show');
                Route::get('/staff/{staff}/edit', StaffUi\Edit::class)->middleware('can:staff.manage')->name('staff.edit');
                Route::get('/staff/{staff}/photo', StaffPhotoController::class)->name('staff.photo');
                Route::get('/staff/{staff}/documents/{document}', [StaffDocumentController::class, 'show'])->name('staff.documents.show');
            });

            // UC-40: roster and shifts
            Route::get('/roster', StaffUi\Roster\Index::class)
                ->middleware('can:viewAny,App\Models\RosterEntry')
                ->name('roster.index');

            // UC-35 / UC-36: user accounts, recovery (row actions on the list)
            Route::get('/users', UsersUi\Index::class)->middleware('can:users.view')->name('users.index');
            Route::get('/users/create', UsersUi\CreateEdit::class)->middleware('can:users.manage')->name('users.create');
            Route::get('/users/account-security', UsersUi\AccountSecurity::class)->middleware('can:users.manage')->name('users.security');
            Route::get('/users/{user}', UsersUi\Show::class)->middleware('can:users.view')->name('users.show');
            Route::get('/users/{user}/edit', UsersUi\CreateEdit::class)->middleware('can:users.manage')->name('users.edit');
            Route::get('/users/{user}/photo', [UserPhotoController::class, 'show'])->name('users.photo');
            Route::get('/users/{user}/documents/{document}', [UserDocumentController::class, 'show'])->name('users.documents.show');
            Route::get('/users/{user}/education/{education}', [UserEducationController::class, 'show'])->name('users.education.show');
            Route::get('/staff/{staff}/licences/{licence}', [StaffLicenceDocumentController::class, 'show'])->name('staff.licences.show');

            // UC-34: approvals
            Route::get('/approvals', ApprovalsUi\Queue::class)->middleware('can:approvals.request')->name('approvals.index');
            Route::get('/approvals/{approvalRequest}', ApprovalsUi\Show::class)->middleware('can:approvals.request')->name('approvals.show');

            // : audit log
            Route::get('/audit', AuditUi\Index::class)->middleware('can:audit.access')->name('audit.index');
            Route::get('/audit/export/{format}', AuditExportController::class)->whereIn('format', ['csv', 'pdf'])->middleware(['can:audit.export', 'throttle:exports'])->name('audit.export');

            // UC-37: Backup & Restore
            Route::get('/admin/backups', App\Livewire\Backup\Dashboard::class)->middleware('can:backup.run')->name('admin.backups');
            Route::get('/admin/backups/download/{filename}', [App\Http\Controllers\BackupDownloadController::class, 'download'])
                ->where('filename', '[A-Za-z0-9._\-]+')
                ->middleware(['can:backup.run', 'throttle:5,1'])
                ->name('admin.backups.download');
            Route::get('/backup/checklist', RestoreChecklist::class)->middleware('can:access-business-data')->name('backup.checklist');

            // UC-01 / UC-03: Product Catalogue
            Route::get('/catalogue', Index::class)->middleware('can:catalogue.view')->name('catalogue.index');
            Route::get('/catalogue/categories', Categories::class)->middleware('can:catalogue.manage')->name('catalogue.categories');
            Route::get('/catalogue/import', Import::class)->middleware('can:catalogue.manage')->name('catalogue.import');
            Route::get('/catalogue/create', Form::class)->middleware('can:catalogue.edit_basic')->name('catalogue.create');
            Route::get('/catalogue/thumbnail/{filename}', function (string $filename) {
                $path = 'product-thumbs/' . basename($filename);
                abort_if(! Storage::disk('public')->exists($path), 404);

                return Storage::disk('public')->response($path, basename($path), [
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'private, max-age=86400',
                ]);
            })->where('filename', '[A-Za-z0-9._\-]+')->middleware('can:catalogue.view')->name('catalogue.thumbnail');
            Route::get('/catalogue/{product}', Show::class)->middleware('can:catalogue.view')->name('catalogue.show');
            Route::get('/catalogue/{product}/edit', Form::class)->middleware('can:catalogue.edit_basic')->name('catalogue.edit');

            // UC-04: Stock Receipts
            Route::get('/inventory/receive', Receive::class)->middleware('can:stock.receive')->name('inventory.receive');
            Route::get('/inventory/receipts', App\Livewire\Inventory\ReceiptsIndex::class)->middleware('can:stock.view')->name('inventory.receipts.index');
            Route::get('/inventory/receipts/{receipt}', ShowReceipt::class)->middleware('can:stock.view')->name('inventory.receipts.show');

            // UC-06: Stock Adjustments
            Route::get('/inventory/adjustments', AdjustmentsUi\Index::class)->middleware('can:stock.adjust.request')->name('inventory.adjustments.index');
            Route::get('/inventory/adjustments/create', AdjustmentsUi\Create::class)->middleware('can:stock.adjust.request')->name('inventory.adjustments.create');

            // UC-07: Stocktakes
            Route::get('/inventory/stocktakes', StocktakesUi\Index::class)->middleware('can:stock.stocktake')->name('inventory.stocktakes.index');
            Route::get('/inventory/stocktakes/{stocktake}', StocktakesUi\Show::class)->middleware('can:stock.stocktake')->name('inventory.stocktakes.show');

            // UC-09: Stock Disposals & Supplier Returns
            Route::get('/inventory/disposals', DisposalsUi\Index::class)->middleware('can:stock.dispose')->name('inventory.disposals.index');
            Route::get('/inventory/disposals/{disposal}', DisposalsUi\Show::class)->middleware('can:stock.dispose')->name('inventory.disposals.show');
            Route::get('/inventory/disposals/{disposal}/certificate', DisposalsUi\Certificate::class)->middleware('can:stock.dispose')->name('inventory.disposals.certificate');

            // UC-11: Stock on Hand & Ledger
            Route::get('/inventory/stock', StockUi\Index::class)->middleware('can:stock.view')->name('inventory.stock');
            Route::get('/inventory/stock/export/{format}', [StockExportController::class, 'stockOnHand'])->whereIn('format', ['csv', 'pdf'])->middleware(['can:stock.view', 'throttle:exports'])->name('inventory.stock.export');
            Route::get('/inventory/ledger', StockUi\Ledger::class)->middleware('can:stock.view')->name('inventory.ledger');
            Route::get('/inventory/ledger/export/{format}', [StockExportController::class, 'ledger'])->whereIn('format', ['csv', 'pdf'])->middleware(['can:stock.view', 'throttle:exports'])->name('inventory.ledger.export');

            // UC-05: Stock Alerts & Reorder List
            Route::get('/inventory/alerts', AlertsUi\Index::class)->middleware('can:stock.view')->name('inventory.alerts');
            Route::get('/inventory/reorder/export/{format}', [StockExportController::class, 'reorderList'])->whereIn('format', ['csv', 'pdf'])->middleware(['can:stock.view', 'throttle:exports'])->name('inventory.reorder.export');

            // UC-32 FR-7.7: Expiry & Stock Widget
            Route::get('/inventory/expiry-stock', App\Livewire\Inventory\ExpiryStockWidget::class)->middleware('can:stock.view')->name('inventory.expiry-stock');
            Route::get('/inventory/expiry-stock/export/{format}', ExpiryStockExportController::class)->whereIn('format', ['csv', 'pdf', 'excel'])->middleware(['can:stock.view', 'throttle:exports'])->name('inventory.expiry-stock.export');

            // UC-08: Quarantine Stock
            Route::get('/inventory/quarantine', QuarantineUi\Index::class)->middleware('can:stock.view')->name('inventory.quarantine');

            // UC-12: Cash Shifts & Tills
            Route::get('/shifts/open', ShiftsUi\Open::class)->middleware('can:shifts.open')->name('shifts.open');
            Route::get('/shifts/close', ShiftsUi\Close::class)->middleware('can:shifts.open')->name('shifts.close');
            Route::get('/shifts/variances', ShiftsUi\Variances::class)->middleware('can:shifts.view')->name('shifts.variances');
            Route::get('/shifts/{shift}/summary', [ShiftSummaryController::class, 'show'])->middleware('can:shifts.view')->name('shifts.summary');
            Route::get('/tills', TillsUi\Index::class)->middleware('can:tills.manage')->name('tills.index');

            // UC-13: POS Sales & Receipts
            Route::get('/pos', PosUi\Sale::class)->middleware('can:shifts.open')->name('pos.sale');
            Route::get('/sales', SalesUi\Index::class)->middleware('can:shifts.view')->name('sales.index');
            Route::get('/sales/{sale}/receipt', [ReceiptController::class, 'show'])->middleware('can:shifts.view')->name('sales.receipt');
            Route::get('/sales/{sale}/receipt/pdf', [ReceiptController::class, 'pdf'])->middleware('can:shifts.view')->name('sales.receipt.pdf');

            // UC-15: Sale detail & Void request
            Route::get('/sales/{sale}', SalesUi\Show::class)->middleware('can:shifts.view')->name('sales.show');

            // UC-16: Customer returns & refunds
            Route::get('/returns', ReturnsUi\Process::class)->middleware('can:shifts.open')->name('returns.process');
            Route::get('/returns/{saleReturn}/receipt', [RefundReceiptController::class, 'show'])->middleware('can:shifts.open')->name('returns.receipt');

            // UC-18: Daily closing & day lock
            Route::get('/closing/day', ClosingUi\Day::class)->middleware('can:shifts.view')->name('closing.day');
            Route::get('/closing/day/{dailyClosing}/report', [DailyClosingReportController::class, 'show'])->middleware('can:shifts.view')->name('closing.report');

            // UC-25: Customer management (Stage 4)
            Route::get('/customers', App\Livewire\Customers\Index::class)->middleware('can:customers.view')->name('customers.index');
            Route::get('/customers/create', App\Livewire\Customers\Form::class)->middleware('can:customers.manage')->name('customers.create');
            Route::get('/customers/{customer}', App\Livewire\Customers\Show::class)->middleware('can:customers.view')->name('customers.show');
            Route::get('/customers/{customer}/edit', App\Livewire\Customers\Form::class)->middleware('can:customers.manage')->name('customers.edit');

            // UC-26: Credit accounts & receivables (Stage 7)
            Route::get('/credits', App\Livewire\Credits\Index::class)->middleware('can:customers.manage')->name('credits.index');
            Route::get('/credits/ageing', Ageing::class)->middleware('can:customers.manage')->name('credits.ageing');
            Route::get('/credits/{account}', App\Livewire\Credits\Show::class)->middleware('can:customers.manage')->name('credits.show');
            Route::get('/customers/{customer}/credit-limit', SetLimit::class)->middleware('can:customers.manage')->name('credits.set-limit');

            // UC-27: Refill Reminders (Stage 7)
            Route::get('/reminders', App\Livewire\Reminders\Index::class)->middleware('can:prescriptions.dispense')->name('reminders.index');

            // UC-19, UC-20, UC-21, UC-22, UC-23: Prescriptions and Controlled Drugs (Stage 4)
            Route::get('/prescribers', App\Livewire\Prescribers\Index::class)->middleware('can:prescriptions.view')->name('prescribers.index');
            Route::get('/prescriptions', App\Livewire\Prescriptions\Index::class)->middleware('can:prescriptions.view')->name('prescriptions.index');
            Route::get('/prescriptions/search', Search::class)->middleware('can:prescriptions.view')->name('prescriptions.search');
            Route::get('/prescriptions/export/{format}', PrescriptionExportController::class)->whereIn('format', ['csv', 'pdf'])->middleware(['can:prescriptions.view', 'throttle:exports'])->name('prescriptions.export');
            Route::get('/prescriptions/create', Register::class)->middleware('can:prescriptions.register')->name('prescriptions.create');
            Route::get('/prescriptions/create/dispense', \App\Livewire\Prescriptions\RegisterAndDispense::class)->middleware('can:prescriptions.register')->name('prescriptions.create.dispense');
            Route::get('/prescriptions/{prescription}/dispense', App\Livewire\Dispense\Show::class)->middleware('can:prescriptions.dispense')->name('prescriptions.dispense');
            Route::get('/prescriptions/{prescription}', App\Livewire\Prescriptions\Show::class)->middleware('can:prescriptions.view')->name('prescriptions.show');
            Route::get('/prescriptions/{prescription}/scan', function (Prescription $prescription) {
                abort_unless(auth()->user()?->hasPermission('prescriptions.view'), 403);
                abort_if(auth()->user()->hasRole(Role::SystemAdmin), 403);
                abort_unless($prescription->isVisibleTo(auth()->user()), 403);
                $path = (string) $prescription->scan_path;
                abort_if($path === '' || str_contains($path, '..') || ! Storage::disk('private')->exists($path), 404);

                $mime = Storage::disk('private')->mimeType($path) ?: 'application/octet-stream';
                $safeInline = in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true);
                $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store, private'];

                return $safeInline
                    ? Storage::disk('private')->response($path, basename($path), $headers)
                    : Storage::disk('private')->download($path, basename($path), $headers);
            })->middleware('can:prescriptions.view')->name('prescriptions.scan');

            Route::get('/controlled-drugs/register', App\Livewire\ControlledDrugs\Register::class)->middleware('can:controlled_drugs.view')->name('controlled-drugs.register');
            Route::get('/controlled-drugs/export/{format}', ControlledDrugExportController::class)->whereIn('format', ['csv', 'pdf'])->middleware(['can:controlled_drugs.export', 'throttle:exports'])->name('controlled-drugs.export');

            // UC-28: Operating expenses (Stage 6)
            Route::get('/finance/expenses', ExpensesUi\Index::class)->middleware('can:finance.expense.view')->name('finance.expenses.index');
            Route::get('/finance/expenses/{expense}/proof', function (Expense $expense) {
                abort_unless(auth()->user()?->hasPermission('finance.expense.view'), 403);
                abort_if(auth()->user()->hasRole(Role::SystemAdmin), 403);
                $path = (string) $expense->proof_path;
                abort_if($path === '' || str_contains($path, '..') || ! Storage::disk('private')->exists($path), 404);

                $mime = Storage::disk('private')->mimeType($path) ?: 'application/octet-stream';
                $safeInline = in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true);
                $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store, private'];

                return $safeInline
                    ? Storage::disk('private')->response($path, basename($path), $headers)
                    : Storage::disk('private')->download($path, basename($path), $headers);
            })->middleware('can:finance.expense.view')->name('finance.expenses.proof');

            // UC-29: Cash and revenue summaries (Stage 6)
            Route::get('/finance/cash-revenue', CashRevenue::class)->middleware('can:finance.expense.view')->name('finance.cash-revenue');
            Route::get('/finance/cash-revenue/export/{format}', [CashRevenueExportController::class, 'export'])->whereIn('format', ['csv', 'excel', 'pdf'])->middleware(['can:finance.expense.view', 'throttle:exports'])->name('finance.cash-revenue.export');
            Route::get('/finance/cash-revenue/print', [CashRevenueExportController::class, 'print'])->middleware(['can:finance.expense.view', 'throttle:exports'])->name('finance.cash-revenue.print');

            // UC-30: Generate and export reports (Stage 6)
            Route::get('/reports', App\Livewire\Reports\Index::class)->middleware('can:access-business-data')->name('reports.index');
            Route::get('/reports/{type}', Run::class)->middleware('can:access-business-data')->name('reports.run');
            Route::get('/reports/{type}/export/{format}', [ReportExportController::class, 'export'])->whereIn('format', ['csv', 'excel', 'pdf'])->middleware(['can:access-business-data', 'throttle:exports'])->name('reports.export');
            Route::get('/reports/exports/download/{id}', [ReportExportController::class, 'downloadQueued'])->middleware(['can:access-business-data', 'throttle:exports'])->name('reports.export.download');
            Route::get('/reports/{type}/print', [ReportExportController::class, 'print'])->middleware(['can:access-business-data', 'throttle:exports'])->name('reports.print');

            // UC-38: settings
            Route::get('/settings', SettingsUi\Index::class)->middleware('can:settings.view')->name('settings.index');
            Route::get('/settings/locations', SettingsUi\Locations::class)->middleware('can:settings.view')->name('settings.locations');
            Route::get('/settings/payment-methods', SettingsUi\PaymentMethods::class)->middleware('can:settings.finance.manage')->name('settings.payment-methods');
            Route::get('/settings/expense-categories', SettingsUi\ExpenseCategories::class)->middleware('can:settings.finance.manage')->name('settings.expense-categories');

            // Route list used by the "SA never reaches business data" test; it grows with each stage.
            Route::get('/pharmacy/business-data', fn () => response()->json(['section' => 'business_data']))
                ->middleware('can:access-business-data')->name('business-data.probe');
        });
    });
});
