# Pharmacy Management System (PMS)

An enterprise-grade **Pharmacy Management System (PMS)** built with **Laravel 12**, **Livewire 3**, **Alpine.js**, **Tailwind CSS v4**, and **MySQL 8**. Designed for end-to-end single-pharmacy operations with strict role segregation, immutable audit trails, database-enforced append-only stock/clinical ledgers, FEFO batch allocation, multi-medicine prescription POS integration, and consolidated executive & operational analytics.

---

## Table of Contents

1. [Technology Stack](#technology-stack)
2. [System Architecture](#system-architecture)
3. [Directory Structure](#directory-structure)
4. [Security, Roles & STRIDE Controls](#security-roles--stride-controls)
5. [Database Integrity & Immutability](#database-integrity--immutability)
6. [Setup, Seeders & Operations](#setup-seeders--operations)
7. [Core Modules & Recent System Updates](#core-modules--recent-system-updates)
8. [Dual-Control Approval Engine (`UC-34`)](#dual-control-approval-engine-uc-34)
9. [Reports & Analytics Centre (15 Consolidated Reports)](#reports--analytics-centre-15-consolidated-reports)
10. [Scheduled Jobs & Maintenance](#scheduled-jobs--maintenance)
11. [Testing & Verification](#testing--verification)

---

## Technology Stack

| Layer | Technology |
| :--- | :--- |
| **Backend Framework** | Laravel `^12.0` (PHP `^8.2`) |
| **Interactive UI** | Livewire `v3.8.11` & Alpine.js |
| **Styling & Build** | Tailwind CSS `^4.0.0` (`@tailwindcss/vite`), Vite `^6.0.11` |
| **Production Database** | MySQL 8 (cross-driver support in migrations for SQLite & PostgreSQL) |
| **Testing Stack** | Pest PHP `^3.8`, PHPUnit `^11.5.3`, SQLite (`:memory:`) |
| **Timezone & Localization** | UTC database storage; `Africa/Addis_Ababa` display/boundaries; English (`en`) & Amharic (`am`) |
| **Currency** | Ethiopian Birr (`ETB`), stored as integer minor units (**santim**) |

---

## System Architecture

PMS follows a **strict layered architecture** where presentation components never directly mutate sensitive domain tables. Every business mutation passes through middleware, authorization gates, single-purpose **Domain Actions**, **Single Source of Truth (SSOT) Engines**, database row locks, and append-only audit/ledger triggers.

```mermaid
flowchart TB
    subgraph L1["1. Presentation & Routing Layer"]
        UI["Livewire Components (app/Livewire/*)\n& Blade Views (resources/views/*)"]
        CTRL["HTTP Controllers (app/Http/Controllers/*)\nExports, Receipts, Protected Media/Docs"]
    end

    subgraph L2["2. Security & Access Middleware"]
        MW["auth · account.active · password.changed\nacting.role · session.timeout · security.headers · throttle"]
        AUTHZ["App\Support\Permissions · Gate Policies\nApp\Enums\Role · Prescription::scopeVisibleTo()"]
    end

    subgraph L3["3. Transactional Application Layer"]
        ACT["Domain Actions (app/Actions/*)\nCompleteSale, RegisterAndLoadCart, CloseShift, SaveProduct..."]
        APPR["Unified Dual-Control Engine\nApprovalService · ApprovalRouter · 13 Approval Handlers"]
    end

    subgraph L4["4. SSOT Domain & Analytics Services"]
        SSOT["StockService / StockMovementService (Single Stock Writer)\nFefoBatchResolver · PriceResolver · LicenceGate\nDocumentSequence · ControlledDrugRegister · AuditLogger"]
        BI["Read & Analytics Services (app/Services/* & app/Queries/*)\nReportsAnalyticsService · PrescriptionDashboardService\nOwnerCommandCentreService · PrescriptionSearch"]
    end

    subgraph L5["5. Persistence & Engine-Level Enforcement"]
        MODELS["79 Eloquent Models (app/Models/*)"]
        DB["71 Migrations · CHECK Constraints\nON DELETE RESTRICT · Append-Only SQL Triggers"]
    end

    UI --> MW
    CTRL --> MW
    MW --> AUTHZ
    AUTHZ --> ACT
    AUTHZ --> BI
    ACT -->|"Direct Tx"| SSOT
    ACT -->|"Dual-Control"| APPR
    APPR -->|"On Approval"| SSOT
    SSOT --> MODELS
    BI --> MODELS
    MODELS --> DB
```

### Request-to-Persistence Pipeline

1. **Middleware & Route Gates (`routes/web.php`, `app/Providers/AppServiceProvider.php`)**: Verifies session validity, active account status, forced password change, acting role selection, permission gates, and rate limits (`web` 120/min, `auth` 20/min, `exports` 30/min).
2. **Input Validation & Role Scoping (`app/Livewire/*`)**: Livewire components handle UI state, filter/pagination controls, and validation before invoking an Action or read service.
3. **Domain Actions (`app/Actions/*`)**: Open `DB::transaction()`, acquire pessimistic row locks (`lockForUpdate()`), enforce idempotency keys and `DailyClosing` day locks, and execute or enqueue an `ApprovalRequest`.
4. **SSOT Engines (`app/Services/*`)**:
   - `StockService::applyMovement()` is the **only** writer allowed to update `batches.quantity_on_hand`, `batches.quarantine_qty`, and `batch_stocks`.
   - `DocumentSequence::next()` issues gapless references (`PRD-...`, `REC-...`, `RCL-...`, `RFD-...`, `CPR-...`, `RX-...`).
   - `AuditLogger::record()` writes immutable forensic entries with masked secrets/health fields.

---

## Directory Structure

```text
app/
├── Actions/                 # Single-purpose transactional business actions by domain (17 submodules)
├── Approvals/
│   ├── ApprovalRouter.php   # Role-based approver resolution
│   └── Handlers/            # 13 concrete ApprovalHandler classes + abstract UserAccountHandler base
├── Console/Commands/        # 14 Artisan operational & scheduled commands
├── Contracts/               # Approval & domain contracts
├── Enums/                   # Role, statuses, and domain enums
├── Exceptions/              # Domain-specific exceptions (sellability, Rx, shift, day-lock)
├── Http/
│   ├── Controllers/         # Receipt, Report/Stock/Rx/Audit exports, Backup & Protected File streams
│   └── Middleware/          # Account active, acting role, password change, role access, session idle, headers, locale
├── Jobs/                    # Background queued report exports (ProcessQueuedReportExport)
├── Livewire/                # Interactive full-page & modal components across 30 module directories
├── Models/                  # 79 Eloquent models
├── Policies/                # Authorization policies (UserPolicy)
├── Providers/               # AppServiceProvider (Gates, ApprovalHandler tagging, Rate limiters)
├── Queries/                 # Dedicated read-query objects
├── Reports/
│   ├── ReportRegistry.php   # Registry of 15 consolidated reports
│   └── Definitions/         # Consolidated wrappers + underlying Audit, Compliance, Finance, Inventory, Sales, Staff reports
├── Services/                # 41 SSOT, FEFO, pricing, analytics, backup, PDF, and messaging services
└── Support/                 # Permissions matrix, Navigation builder, AppendOnly schema helpers, helpers.php
database/
├── migrations/              # 71 migrations including CHECK constraints & append-only triggers
└── seeders/                 # RolePermissionSeeder, BootstrapSeeder, UserSeeder, DocumentSequenceSeeder
resources/views/
├── components/              # Reusable UI components (TailAdmin cards, charts, paginated Rx table)
├── layouts/                 # Collapsible sidebar & responsive header (app.blade.php)
└── livewire/                # Blade templates for all Livewire modules
tests/
├── Arch/                    # Architectural invariant checks
└── Feature/                 # 85 feature test files covering all modules & security boundaries
```

---

## Security, Roles & STRIDE Controls

### Role Segregation (`App\Enums\Role` & `App\Support\Permissions`)

| Role | Code | Operational Scope |
| :--- | :--- | :--- |
| **Owner** | `OW` | Full business, financial, buying-cost, margin, settings, branding, approval, user, compliance, and executive command centre authority. |
| **Pharmacy Manager** | `PM` | Operations, catalogue, stock receiving/confirmation, adjustments, stocktakes, approvals, roster/user management, compliance reports, and cost visibility. |
| **Pharmacy Staff** | `PS` | POS sales, shift open/close, stock viewing, prescription registration/dispensing scoped **strictly to their own created prescriptions and own sales/shift totals**. Buying costs, margins, Compliance & Regulatory reports, and other employees' records are blocked (`403`). |
| **System Administrator** | `SA` | Technical user/backup role restricted from business data (`Role::hasBusinessDataAccess() === false`), redirected from `/dashboard` to `/users`, and omitted from database seeders and dashboard widgets. |

### Implemented STRIDE Protections

- **Spoofing & Authentication Hardening:** Constant-time login lookup (`App\Actions\Auth\LogIn`), rate-limited login (`20/min`), account lockout/deactivation after **5 failed attempts** (`security.max_failed_logins`, reactivated by Owner/Manager), TOTP 2FA (`Role::allowsMfa()`), password history (`security.password_history`), and idle session timeout (`EnsureSessionNotExpired`).
- **Tampering & Repudiation:** Immutable `audit_logs`, `stock_movements`, `controlled_drug_register`, and completed `sales`/`sale_lines`/`payments` protected by database triggers and `AuditLogger` recording `user_id`, `role_used`, terminal IP/OS, and JSON old/new diffs.
- **Information Disclosure (Privacy & Role Isolation):**
  - Private storage streams (`/users/*/documents/*`, `/users/*/education/*`, `/staff/*/licences/*`, `/prescriptions/*/scan`, `/finance/expenses/*/proof`) enforce path traversal checks, `Cache-Control: no-store, private`, and authorization checks.
  - Patient health data (`allergies`, `chronic_conditions`) requires `consent_given = true` and audits every access in `customer_health_views`.
  - Pharmacy Staff prescription isolation via `Prescription::scopeVisibleTo()` and `Prescription::isVisibleTo()` across dashboards, search, details (`/prescriptions/{id}`), dispensing (`/prescriptions/{id}/dispense`), scan downloads, `GlobalSearch`, POS drawer, and reports.

---

## Database Integrity & Immutability

Enforced at the database engine level via `App\Support\AppendOnly`:

- **Append-Only SQL Triggers:** Forbid `UPDATE`/`DELETE` on `audit_logs`, `controlled_drug_register`, and `stock_movements`; forbid deletes on `approval_requests`; lock completed `sales`, `sale_lines`, and `payments`.
- **CHECK Constraints:** Guarantee non-negative `batch_stocks.quantity`, positive `sale_lines.quantity` and `payments.amount`, non-negative `sales.total` and `shifts.opening_float`, and strict `ENUM`-like status values across `sales`, `shifts`, `daily_closings`, `approval_requests`, and `prescriptions`.
- **Referential Integrity (`ON DELETE RESTRICT`):** Prevents deletion of master records (products, batches, users, customers, prescriptions, shifts) once operational or audit history exists.

---

## Setup, Seeders & Operations

### Local Development & Fresh Database Setup

```bash
# 1. Configure environment
cp .env.example .env
php artisan key:generate

# 2. Install dependencies & build frontend assets
composer install
npm install && npm run build

# 3. Run migrations (MySQL 8)
php artisan migrate

# 4. Seed roles, sequences, and operational user accounts
php artisan db:seed
```

### Seeder Behaviour (`database/seeders/`)

| Seeder | Purpose |
| :--- | :--- |
| `RolePermissionSeeder` | Seeds the 4 roles (`owner`, `pharmacy_manager`, `pharmacy_staff`, `system_admin`) and verifies permission definitions. |
| `BootstrapSeeder` | Seeds initial `owner` and `manager` (`pm`) accounts from `config/pms.php` (`PMS_OWNER_*`, `PMS_PM_*`), defaulting to password `password` and `must_change_password = false`. **System Admin is omitted.** |
| `UserSeeder` | Runs in non-production environments (`! app()->isProduction()`), seeding `owner` (`owner@pms.com`), `manager` (`manager@pms.com`), and `staff` (`staff@pms.com`)—all with password **`password`**—plus linked `Staff` records. **System Admin is omitted.** |
| `DocumentSequenceSeeder` | Initializes gapless document sequences (`PRD`, `REC`, `RCL`, `RFD`, `CPR`, `RX`, etc.). |

> **Note:** `TillSeeder` was removed from `DatabaseSeeder`. On a freshly seeded database, create active POS tills/shifts under `/tills` before cashiers open a shift.

### Production Cache Notes

```bash
composer dump-autoload --optimize
php artisan migrate --force
php artisan optimize
```

> When running automated SQLite tests after `php artisan optimize`, run `php artisan config:clear` first so Laravel does not read cached MySQL connection settings from `bootstrap/cache/config.php`.

---

## Core Modules & Recent System Updates

1. **Unified User & Account Management (`/users`, `/roster`)**
   - Unified staff onboarding directly into user account creation (`/users/create`), capturing personal details, employment information, and multiple educational documents (`UserEducation`) & attachments (`UserDocument`) without duplicate name attributes or standalone "Add Staff Member" sidebar links.
   - Account activation/deactivation lifecycle for locked or pending accounts managed by Owner and Pharmacy Manager.
2. **System Settings & Pharmacy Branding (`/settings`)**
   - Owner/authorized users can configure the official pharmacy name and upload/preview/replace the pharmacy logo stored in DB-backed settings (`SettingsRepository`).
   - Branding updates automatically propagate to the application header, printed thermal receipts (`80mm POS`, `58mm POS`), `A4` receipts, PDF receipts, and reprints.
3. **Product Catalogue & Stock Management (`/catalogue`, `/inventory/*`)**
   - Full product authoring and editing directly from the Owner and Pharmacy Manager dashboards, plus live search/category/classification/attribute filtering on the POS product browse table (paginated cleanly at 10 rows).
   - **Receive Stock (`/inventory/receive`)**: Supports draft receipts, pending confirmation queue, multi-line batch/expiry entry, short shelf-life manager override, and automatic `ControlledDrugRegister` logging.
   - **Adjustments, Quarantine, Disposals, Stocktakes & Recalls**: Product/batch selection from live stock, dual-control approval workflow (`ApprovalService`), and certificate-backed disposals.
4. **Multi-Medicine Prescriptions & Direct POS Integration (`/prescriptions`, `/pos`)**
   - Prescriptions support multiple medicines in a single entry with individual prescribed quantities, live stock checks, automated **FEFO** batch allocation, direct POS cart loading (`RegisterAndLoadCart` & `Pos\Sale`), single-transaction checkout, and real-time remaining-quantity updates.
   - **Creator-Scoped Staff Privacy & Global Pagination:**
     - **Pharmacy Staff** only see, search, load, or view prescriptions they personally created (`created_by = Auth::id()`), ordered most recent first. Accessing another employee's prescription via `/prescriptions/{id}`, `/prescriptions/{id}/dispense`, `/prescriptions/{id}/scan`, `GlobalSearch`, or POS returns `403` / excludes the record.
     - **Global Server-Side Pagination (`10` per page default, selectable `10 / 25 / 50 / 100`)** with filter preservation and 11 standardized columns (`Prescription Ref`, `Date`, `Customer / Patient`, `Prescriber`, `Medicines`, `Prescribed Qty`, `Purchased Qty`, `Remaining Qty`, `Status`, `Created By`, `Actions`) across the Main Dashboard, Owner Command Centre, Prescription Management Dashboard, Prescription Search, Purchase History, and Sales History.
5. **Shifts, Cash Variance Accountability & Sales Receipts (`/shifts/*`, `/sales`)**
   - Closed shifts with cash shortages or surpluses automatically create immutable `StaffShiftVariance` records linked to the responsible staff member's account until settled/adjusted (`StaffShiftVarianceSettlement`) with manager/owner authorization.
   - Redesigned Sales Receipt Dashboard & Print Preview (`/sales/{sale}/receipt`) with unified action toolbar (`80mm POS`, `58mm POS`, `A4`, Print, PDF, Return to POS, New Sale).
6. **UI/UX, Mobile Responsiveness & Dark Mode**
   - TailAdmin-inspired modern cards, typography, Windster-style charts (`x-charts.line`, `x-charts.bar`, `x-charts.horizontal-bar`, `x-charts.doughnut`), mobile slide-out drawer with always-accessible user profile & logout controls, compact collapsible Amharic-translated Reports sidebar, and persistent Dark Mode.

---

## Dual-Control Approval Engine (`UC-34`)

All 13 approval handlers registered in `App\Providers\AppServiceProvider`:

| Approval Type | Handler Class | Transactional Effect on Approval |
| :--- | :--- | :--- |
| `user.create` | `CreateUserHandler` | Activates pending `User` & triggers initial credential reveal |
| `user.roles.update` | `ChangeRolesHandler` | Updates assigned roles & invalidates active sessions |
| `user.deactivate` | `DeactivateUserHandler` | Deactivates account & terminates open sessions |
| `user.reactivate` | `ReactivateUserHandler` | Reactivates deactivated account & resets lockout state |
| `settings.update` | `SettingsUpdateHandler` | Persists setting via `SettingsRepository::put()` |
| `stock.quarantine.release` | `QuarantineReleaseHandler` | Releases non-expired quarantine stock back to `sellable` |
| `stock.adjustment` | `StockAdjustmentHandler` | Posts signed adjustment movement via `StockMovementService` |
| `stock.disposal` | `StockDisposalHandler` | Deducts quarantined stock (`disposal`/`supplier_return`), issues certificate |
| `stock.recall.close` | `CloseRecallHandler` | Closes active batch recall after customer tracing |
| `sale.void` | `VoidSaleHandler` | Marks sale voided, restores sellable stock (`sale_void`), reverses credit |
| `sale.refund` | `RefundApprovalHandler` | Completes `SaleReturn` & restocks to sellable or quarantine |
| `finance.expense` | `ExpenseApprovalHandler` | Marks over-limit `Expense` as `STATUS_POSTED` |
| `backup.restore` | `RestoreApprovalHandler` | Executes guarded encrypted backup restore |

> Every decision in `/approvals` verifies `initiator_id !== approver_id` and requires password re-authentication (`ReAuthentication`).

---

## Reports & Analytics Centre (15 Consolidated Reports)

`App\Reports\ReportRegistry` organizes **15 consolidated reports** (merging the original constituent reports via `sub_report` tabs) across **6 business categories**, featuring live analytics charts, Amharic translations, CSV/Excel/PDF/Print exports, saved filter presets, queued background exports, and scheduled email delivery:

| Category | Consolidated Report Key | Constituents Included | Role Access |
| :--- | :--- | :--- | :--- |
| **Sales & Revenue** | `sales_revenue_analysis` | Sales Summary, Payment Methods, Customer Purchase History | `OW`, `PM`, `PS` (own) |
| **Sales & Revenue** | `product_category_sales` | Product Sales, Category Sales, Staff Sales Performance | `OW`, `PM`, `PS` (own) |
| **Sales & Revenue** | `batch_fefo_traceability` | Sales by Batch, FEFO Allocation & Overrides | `OW`, `PM`, `PS` (own) |
| **Sales & Revenue** | `returns_refunds_voids` | Returns & Refunds, Voided Sales, Refund Audit | `OW`, `PM`, `PS` (own) |
| **Inventory & Stock** | `inventory_stock_valuation` | Current Stock, Stock Valuation, Batch Tracking | `OW`, `PM`, `PS` (no cost) |
| **Inventory & Stock** | `stock_alerts_expiry` | Low Stock, Near-Expiry, Expired Batches | `OW`, `PM`, `PS` |
| **Inventory & Stock** | `stock_movements_adjustments` | Stock Ledger, Product Movement, Adjustments Audit | `OW`, `PM`, `PS` |
| **Inventory & Stock** | `stocktake_disposals` | Stocktake Variances, Disposals & Supplier Returns, Compliance Disposals | `OW`, `PM` |
| **Finance** | `cash_payments_reconciliation` | Cash Shift Summary, Daily Closing History | `OW`, `PM` |
| **Finance** | `expenses_profit_credit` | Expenses by Category, Credit Ageing, Price Changes Audit | `OW`, `PM` |
| **Compliance & Regulatory** | `prescription_dispensing` | Prescription Log & Dispensing (completed sales qty/remaining qty, server-paginated), Dispensing by Staff | `OW`, `PM` (**Blocked for `PS`**) |
| **Compliance & Regulatory** | `controlled_drugs_recalls` | Controlled Drug Register, Batch Recall Compliance | `OW`, `PM` (**Blocked for `PS`**) |
| **Audit & Governance** | `user_activity_security` | User Activity & Security Audit | `OW`, `PM` |
| **Audit & Governance** | `approvals_governance_audit` | Dual-Control Approvals Log | `OW`, `PM` |
| **Staff & Performance** | `staff_performance_productivity` | Staff Profit, Working Time & Top-Selling Products | `OW`, `PM` |

---

## Scheduled Jobs & Maintenance

Configured in `routes/console.php` (`Africa/Addis_Ababa`):

| Schedule | Command | Purpose |
| :--- | :--- | :--- |
| Daily `00:01` | `batches:quarantine-expired` | Automatically quarantines expired sellable batches |
| Daily `02:00` | `backup:run --type=full` | Runs encrypted AES-256-CBC full system + DB backup |
| Daily `03:00` | `backup:clean` | Prunes expired backup archives |
| Daily `03:30` | `stock:integrity-check` | Verifies `batches` vs `batch_stocks` vs `stock_movements` consistency |
| Daily `06:00` | `staff:licence-alerts` | Notifies managers on expiring professional licences |
| Daily `07:00` | `stock:evaluate-alerts` | Evaluates reorder-level and near-expiry alerts |
| Hourly | `approvals:expire` | Expires stale pending approval requests |
| Hourly (open hours) | `backup:run --type=db` | Incremental database backup during pharmacy operating hours |
| Hourly | `backup:monitor` | Checks backup freshness and alerts on staleness |
| Hourly | `pms:send-scheduled-reports` | Dispatches scheduled owner reports |

---

## Testing & Verification

Run the automated Pest test suite (make sure config is uncached first so PHPUnit uses SQLite `:memory:`):

```bash
php artisan config:clear
php artisan test
```

Targeted suite examples:

```bash
# Prescriptions, staff compliance restriction, and global pagination
php artisan test tests/Feature/Prescriptions tests/Feature/Reports

# Seeders & production-readiness checks
php artisan test tests/Feature/Auth/ProductionReadinessAndSystemAdminDashboardTest.php
```
