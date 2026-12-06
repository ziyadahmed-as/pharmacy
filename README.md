# Pharmacy Management System (PMS)

An integrated, enterprise-grade Pharmacy Management System designed for single pharmacy operations compliant with regulatory traceability, controlled substance accounting, unalterable audit trails, and strict role segregation.

## Stack & Architecture

- **Framework**: Laravel 12 / PHP 8.3+
- **Frontend / Reactivity**: Livewire 3 & Alpine.js
- **Styling**: Tailwind CSS / Flux UI
- **Testing**: Pest PHP
- **Production Database**: **MySQL 8** (per `AGENTS.md`; MariaDB 10.4+ and PostgreSQL 14+ are fully supported with cross-driver trigger and constraint abstraction)
- **Testing Database**: **SQLite** (in-memory `:memory:`)
- **Timezone**: UTC internal storage, `Africa/Addis_Ababa` business display and date boundaries

## Database Immutability & Constraint Enforcement

The database enforces data integrity, append-only ledgers, and foreign-key restrictions at the engine level through migration helper `App\Support\AppendOnly`:

1. **Append-Only Triggers**:
   - `audit_logs`: Updates and deletes forbidden across MySQL, SQLite, and PostgreSQL (via PL/pgSQL function).
   - `controlled_drug_register`: Append-only; updates and deletes forbidden.
   - `stock_movements`: Append-only stock ledger; updates and deletes forbidden.
   - `approval_requests`: Deletes forbidden; state updates allowed.
   - `sales`: Once completed, records cannot be deleted; only `status` and `reprint_count` may be modified.
   - `sale_lines` & `payments`: Updates and deletes are forbidden once the parent sale is completed.

2. **CHECK Constraints**:
   - `batch_stocks.quantity >= 0`
   - `batch_stocks.status IN ('sellable', 'quarantine')`
   - `sale_lines.quantity > 0` and `sale_lines.subtotal >= 0`
   - `payments.amount > 0`
   - `sales.total >= 0` and `sales.status IN ('completed', 'voided')`
   - `stock_movements.type` and `stock_status` lists
   - `shifts.status IN ('open', 'closed')` and `opening_float >= 0`
   - `daily_closings.status IN ('open', 'locked')`
   - `approval_requests.status` and `prescriptions.status` allowed states

3. **Referential Integrity (`ON DELETE RESTRICT`)**:
   - Cascade and null-on-delete behaviors are replaced with `RESTRICT` across audit logs, sales, payments, batches, batch stocks, receipts, prescriptions, dispensing events, shifts, and user-linked history tables. Master records cannot be deleted while dependent operational or audit records exist.

## Setup & Running

```bash
# 1. Environment Configuration
cp .env.example .env
php artisan key:generate

# 2. Database Migration (MySQL 8 for Production)
php artisan migrate

# 3. Seed Permissions and Roles
php artisan db:seed

# 4. Run Test Suite (SQLite in-memory)
php artisan test
```

---

## Business Architecture & Core Control Engines

All state-changing operations flow through centralized, transaction-locked domain **Actions** (`app/Actions/...`) and **Single Source of Truth (SSOT) Engines**:

| Pillar | Enforcing Component | Business & Regulatory Guarantee |
| :--- | :--- | :--- |
| **Role Segregation (Chinese Wall)** | `App\Enums\Role`, `App\Support\Permissions` | Four roles exist: **Owner (`OW`)**, **Pharmacy Manager (`PM`)**, **Pharmacy Staff (`PS`)**, and **System Administrator (`SA`)**. `SA` is blocked from all patient, prescription, sales, cost, and financial data (`Role::hasBusinessDataAccess()` returns `false` for `SA`). Staff (`PS`) cannot access buying costs (`cost.view`). |
| **Single Stock Writer (SSOT)** | `App\Services\StockService`, `App\Services\StockMovementService` | `StockService::applyMovement()` is the **only** writer permitted to mutate `batches.quantity_on_hand`, `batches.quarantine_qty`, and `batch_stocks`. Every call acquires a row lock (`lockForUpdate`), blocks negative quantities, manages `DEPLETED`/`SELLABLE` transitions, writes an append-only `stock_movements` row, and logs to `controlled_drug_register` when applicable. |
| **Unified Dual-Control Engine** | `App\Services\ApprovalService`, `App\Approvals\ApprovalRouter` | High-risk operations create an `ApprovalRequest` routed to eligible approvers. Approving or rejecting requires server-verified password re-authentication (`approval.decide`), forbids self-approval (`initiator_id !== approver_id`), expires after `approvals.expiry_hours`, and executes the handler inside a savepoint transaction. |
| **Immutable Forensic Audit** | `App\Services\AuditLogger`, `App\Models\AuditLog` | Every business and security mutation records `user_id`, `role_used`, `terminal`, `old_values`, and `new_values` with passwords/tokens/health fields masked. |
| **Monetary & Sequence Integrity** | `App\Services\DocumentSequence`, `App\Models\DailyClosing` | All money is stored as integer minor units (**santim**). Zero discount, tax, or price-override fields exist at checkout. Gapless sequential numbering (`DocumentSequence::next`) and daily accounting day-locks (`DailyClosing`) prevent backdated tampering. |

---

## End-to-End Business Value Chain (Ordered Data Flow)

Data flows through the pharmacy in **eight ordered operational layers**:

```mermaid
flowchart LR
    L1["1. Governance & Access\nUsers, Roles, Settings"] --> L2["2. Workforce & Licences\nStaff, Roster, Attendance"]
    L2 --> L3["3. Master Catalogue\nProducts, Units, Prices"]
    L3 --> L4["4. Inbound Stock Custody\nReceipts -> Batches -> Ledger"]
    L4 --> L5["5. Clinical & Retail Fulfilment\nRx Verify -> FEFO POS -> Returns"]
    L5 --> L6["6. Receivables & Expenses\nCredit Ledger, Operating Costs"]
    L6 --> L7["7. Cash Shift & Day Closing\nShift Reconcile -> Day Lock"]
    L7 --> L8["8. BI Reports, Payroll & Backup\n37 Reports, Payroll, AES-256"]
```

---

## Detailed Domain Workflows & Data Flows

### 1. Governance, Identity, Authentication & Configuration

#### 1.1 Authentication, Lockout & MFA (`UC-33`)
- **Action Path:** `App\Actions\Auth\LogIn` → `VerifyTwoFactor` → `CompleteLogin`
- **Ordered Flow:**
  1. **Constant-Time Lookup:** Searches `User` by `username` or `email`. Unknown users still trigger a dummy `Hash::check` to prevent username enumeration, then log `auth.login.failed`.
  2. **Failure & Timed Lockout:** Wrong passwords acquire a row lock, increment `failed_login_attempts`, and set `locked_at` at `security.max_failed_logins` (`auth.login.locked`). Once `security.lockout_minutes` elapses, a valid login auto-unlocks (`auth.user.unlocked`).
  3. **Status & MFA Gate:** Refuses `STATUS_PENDING` and deactivated accounts. If MFA is enabled (`Role::allowsMfa()` — all roles except `PharmacyStaff`), prompts `/two-factor-challenge`.
  4. **Session Guards:** `CompleteLogin` regenerates the session ID and records `auth.login.success`. Route middleware enforces `account.active`, `password.changed` (`/force-password-change` with `security.password_history` enforcement), and `acting.role` (`/acting-role` for multi-role users).

#### 1.2 User Provisioning & Account Lifecycle (`UC-35`, `UC-36`)
- **Action Path:** `App\Actions\Users\CreateUserAccount` / `RequestUserChange` → `ApprovalService` → `CreateUserHandler` / `ChangeRolesHandler` / `DeactivateUserHandler` / `ReactivateUserHandler`
- **Ordered Flow:**
  1. `SA` selects an active `Staff` record without an account, validates `RoleCombinationRule` (`SA` remains exclusive), and creates a `User` in `STATUS_PENDING` (`is_active = false`, `must_change_password = true`).
  2. `ApprovalRouter::forAccountChange()` routes requests concerning a `PharmacyManager` to `Owner`, requests concerning `Owner` to `PharmacyManager`, and all others to `PharmacyManager`.
  3. Upon password-reauthenticated approval, the handler activates/updates the account and triggers `CredentialRevealService` or `EndUserSessions`.

#### 1.3 System Settings Governance (`UC-38`)
- **Owner Direct Path:** `App\Actions\Settings\SaveSettingDirectly` validates via `SettingValidator`, writes directly through `SettingsRepository::put()` (flushing cache), and logs `settings.value.updated`.
- **SA Dual-Control Path:** `App\Actions\Settings\RequestSettingChange` submits `settings.update` via `ApprovalService` (`SettingsUpdateHandler`), requiring `PM` or `OW` approval before taking effect.

---

### 2. Staff Lifecycle, Licences, Attendance & Payroll

#### 2.1 Staff Records & Clinical Licence Gate (`UC-39`)
- `SaveStaffRecord` and `AddOrRenewLicence` manage employee profiles, private documents, and professional licences.
- Daily command `staff:licence-alerts` (`06:00 Africa/Addis_Ababa`) alerts on expiring licences using `staff.licence_alert_days`.
- `App\Services\LicenceGate::allows()` blocks prescription verification and dispensing if the user has no active `Staff` record, an expired `StaffLicence`, or a licence category outside `prescriptions.licence_categories_allowed`.

#### 2.2 Roster, Attendance, Leave & Payroll Flow (`UC-40`, `UC-41`, `UC-42`)

```mermaid
flowchart TD
    R["1. RosterEntry\nScheduled shift and till"] --> A["2. Attendance ClockIn / ClockOut\nComputes lateness_minutes and hours_worked"]
    L["LeaveRequest\nChecks LeaveBalance -> Approval"] --> P["3. PreparePayroll\nPulls SalaryProfile, Overtime, Advances -> Draft"]
    A --> P
    P -->|"PM submits"| AP["4. ApprovalService\nType: staff.payroll -> Owner"]
    P -->|"Owner submits"| APR["PayrollRun: STATUS_APPROVED"]
    AP --> APR
    APR --> PAY["5. RecordPayrollPayment\nRecovers SalaryAdvances + Posts Expense (salaries)"]
```

1. **Staff Records & Roster (`UC-39`, `UC-40`):** `SaveStaffRecord`, `AddOrRenewLicence`, and `SaveRosterEntry` manage employee profiles, professional licences (`LicenceGate`), and shift assignments.

---

### 3. Product Catalogue, FEFO Left Quantity & Versioned Pricing

- **Product Authoring (`UC-01`, `UC-03`):** `SaveProduct` enforces duplicate checks (barcode and `brand + strength + dosage_form + pack`), auto-generates `product_code` (`PRD-YYYY-NNNNN`), defaults `country_of_origin` to `'Ethiopia'`, and supports multi-unit packaging (`ProductUnit` with `loose_allowed`), `DrugInformation`, `ProductActiveIngredient`, and `ProductSubstitute`. Users holding `catalogue.edit_basic` without `price.set` have price inputs stripped server-side.
- **Left Quantity & FEFO Expiry Visibility (`Catalogue\Index`, `Catalogue\Show`):** Displays live sellable left quantity, quarantined/expired counts, **Next to Sell (FEFO)** batch number + expiry date + days-left badge, expandable per-product FEFO batch queues, and (for **Manager & Owner** via `cost.view`) unit cost, total stock value, and at-risk expiry value (`<= 90 days`).
- **Versioned Pricing (`UC-02`):** `SetSellingPrice` never overwrites existing prices; it inserts an immutable `ProductPrice` row with `effective_from`, `unit_id`, `reason`, and `set_by`, audited as `price.changed`. `PriceResolver::at()` resolves the active price at checkout.

---

### 4. Inbound Inventory, Batch Lifecycle & Stock Control

```mermaid
stateDiagram-v2
    [*] --> PendingConfirmation: "SubmitStockReceipt (requires_confirmation=true)"
    PendingConfirmation --> Sellable: "ConfirmStockReceipt (flag=ok/short/over)"
    PendingConfirmation --> Quarantine: "ConfirmStockReceipt (flag=damaged)"
    PendingConfirmation --> Rejected: "ConfirmStockReceipt (reject=true)"
    Sellable --> Depleted: "Sale / Adjustment reaches 0 (StockService)"
    Depleted --> Sellable: "Restock / Return / Void (StockService)"
    Sellable --> Quarantine: "QuarantineStock / StartRecall / Expired Cron"
    Quarantine --> Sellable: "QuarantineReleaseHandler approved (non-expired)"
    Quarantine --> DisposedOrReturned: "StockDisposalHandler approved"
```

1. **Receiving (`UC-04`):** `SubmitStockReceipt` checks idempotency, blocks inactive products, enforces `inventory.minimum_shelf_life_days` (PM override allowed with reason), strips `unit_cost` for users without `cost.view`, and creates `StockReceipt` (`REC-...`). `ConfirmStockReceipt` (`PM`/`OW`) creates/updates `Batch` rows and posts via `StockMovementService::post()` to `sellable` or `quarantine` (enforcing `controlled_cabinet` locations for controlled drugs).
2. **Quarantine & Release (`UC-08`):** `QuarantineStock` transfers quantity out of `sellable` and into `quarantine` under a `QuarantineRecord`. Release requires `RequestQuarantineRelease` (`stock.quarantine.release`) and is forbidden for expired or recalled stock.
3. **Adjustments (`UC-06`):** `RequestStockAdjustment` enforces valid reason (`damage`, `loss`, `expiry_write_off`, `found_stock`), non-negative resulting stock, controlled-drug second witness, and unlocked business date before routing `stock.adjustment` through `ApprovalService`.
4. **Stocktakes (`UC-07`):** `CreateStocktake` → `RecordStocktakeCount` → mandatory `RecordRecount` if variance exceeds `inventory.recount_threshold` → `ApproveStocktake` (`PM` or `OW`, never self-approved if `PM` started) posts `adjustment` movements.
5. **Disposals & Supplier Returns (`UC-09`):** `RequestDisposal` accepts **only** open `QuarantineRecord` stock, enforces an independent witness (`witness_id !== performer_id`) for controlled drugs, and upon `stock.disposal` approval deducts quarantined stock and issues a disposal certificate.
6. **Recalls (`UC-10`):** `StartRecall` (`RCL-...`) immediately quarantines all sellable stock for affected batches, notifies `OW`/`PM`, enables customer sale tracing (`TraceRecallSales`), and closes via `RequestCloseRecall` (`stock.recall.close`).

---

### 5. Clinical Care, Prescriptions, Controlled Drugs & Refill Reminders

```mermaid
sequenceDiagram
    actor Staff as "PS / PM / OW"
    participant Reg as "RegisterPrescription"
    participant Ver as "VerifyPrescription + LicenceGate"
    participant Disp as "DispensePrescriptionLine / Controlled"
    participant POS as "CompleteSale + FEFO"
    participant CDR as "ControlledDrugRegister"

    Staff->>Reg: "Prescriber + Rx/Controlled Lines + Scan"
    Reg->>Reg: "Check prescriptions.validity_days & Rx-only lines"
    Reg-->>Staff: "Prescription (STATUS_PENDING_VERIFICATION)"
    Staff->>Ver: "Clinical verification request"
    Ver->>Ver: "LicenceGate (unexpired & allowed category)"
    Ver-->>Staff: "Prescription (STATUS_VERIFIED)"
    Staff->>Disp: "Select line, qty, batch (optional), payments"
    Disp->>Disp: "Check LicenceGate + Open Shift + Expiry + Repeat Warning"
    Disp->>POS: "Execute CompleteSale(prescriptionId)"
    POS-->>Disp: "Sale + StockMovement (-qty)"
    Disp->>CDR: "Write ControlledDrugRegister entry (if controlled)"
```

1. **Customer Consent & Health Data (`UC-25`):** `SaveCustomer` blocks saving allergies or chronic conditions unless `consent_given` is `true` (`ConsentRequiredException`). `ViewHealthFields` logs `CustomerHealthView` and `customer.health.viewed` audit entries.
2. **Registration (`UC-19`):** `RegisterPrescription` links `Prescriber`, validates `prescriptions.validity_days`, permits only `rx` and `controlled` products, saves optional private scan, and initializes `STATUS_PENDING_VERIFICATION`.
3. **Verification (`UC-20`):** `VerifyPrescription` enforces `LicenceGate::allows($user, 'prescription.verify')` and transitions to `STATUS_VERIFIED`; `RejectPrescription` logs suspect-prescription alerts.
4. **Dispensing & Controlled Register (`UC-21`, `UC-22`):** `DispensePrescriptionLine` (and `DispenseControlledDrug` for controlled drugs when `pharmacy.handles_controlled_drugs` is active) enforces `LicenceGate`, open shift, prescription status/expiry, repeat-purchase warning window, and quantity override rules; delegates sale/FEFO execution to `CompleteSale`; tracks partial dispenses/next refill dates (`DispensePartially`); and writes append-only `ControlledDrugRegister` entries.
5. **Privacy-Safe Refill Reminders (`UC-27`):** `BuildRefillReminders` queues SMS reminders for consented customers without exposing drug names or medical conditions.

---

### 6. Front-Counter POS, Shifts, Credit Sales, Returns & Voids

1. **Cash Shifts (`UC-12`, `UC-17`):** `OpenShift` enforces unlocked day, active till, one open shift per till, and one open shift per user. `CloseShift` reconciles counted tenders against `ShiftExpectedCalculator` and requires a `variance_reason` for any non-zero variance.
2. **POS Checkout Order (`UC-13` — `CompleteSale`):**
   - Reject `SA`, check `DailyClosing` day lock, require open `Shift`, lock `shifts` row, and deduplicate by `idempotency_key`.
   - Validate `prescriptionId` (`LicenceGate`, status, expiry, remaining qty) whenever cart contains `rx`/`controlled` items; enforce `loose_allowed` for split-pack `ProductUnit` sales.
   - Resolve active price (`PriceResolver::at()`) and allocate unexpired, non-recalled sellable stock via **FEFO** (`FefoBatchResolver::resolve()`).
   - Reconcile `SUM(payments) === saleTotalSantim` and validate `CreditAccount::hasRoom()` if paying by `credit`.
   - Generate gapless `REC-...` number, snapshot `batch.unit_cost` onto `SaleLine`, deduct stock via `StockMovementService::post(..., type: 'sale')`, record `Payment` rows, charge `CreditAccount` (`CompleteCreditSale`), and audit `sale.completed`.
   - **Hold/Resume (`UC-14`):** `HoldSale` saves cart JSON in `held_sales` without reserving physical stock; `ResumeSale` re-validates live stock/prices.
3. **Credit Collections (`UC-26`):** `RecordCreditPayment` (`PM`/`OW` only) locks `CreditAccount`, verifies unlocked day and `amount <= balance`, decrements balance, issues `CPR-...` receipt, and records `CreditPayment`.
4. **Customer Returns (`UC-16`):** `ProcessReturn` checks return window (`sales.return_window_days`) and unlocked accounting dates. Refunds above `sales.refund_limit` (or when limit is unset) route through `ApprovalService` (`sale.refund`). Resaleable unexpired returns restock `sellable`; non-resaleable or expired-batch returns automatically enter `QuarantineRecord`.
5. **Sale Voids (`UC-15`):** `RequestVoid` blocks locked days and creates `sale.void` approval (`VoidSaleHandler` posts `sale_void` stock return and reverses credit charges).

---

### 7. Operating Expenses & Daily Closing

- **Expenses (`UC-28` — `RecordExpense`):** Validates active `ExpenseCategory`, blocks locked days, posts immediately for `Owner`, and routes `PM` expenses above `finance.expense_approval_limit` (or when limit is unset) to `Owner` via `finance.expense` approval.
- **Daily Closing (`UC-18` — `LockDay`):** Restricted to `PM`/`OW` with password re-authentication (`closing.lock_day`), blocked if any shift on that date remains open, reconciles system vs. counted totals by payment method with mandatory variance reasons, and creates `DailyClosing` (`STATUS_LOCKED`), blocking all further shifts, sales, returns, voids, adjustments, expenses, and credit payments for that date.

---

### 8. Report Centre, Continuity Backups & Scheduled Tasks

- **Report Centre (`UC-30`):** `ReportRegistry` exposes **33 reports** across Sales (7), Inventory (10), Finance (4), Compliance (5), and Audit (7), supporting saved filter presets, favourites, execution logs, CSV/Excel/PDF/Print exports, queued large exports (`ProcessQueuedReportExport`), and hourly scheduled delivery (`pms:send-scheduled-reports`). `SA` is denied all reports; `PS` is scoped to own operational data with cost/profit stripped.
- **Encrypted Backups & Restore (`UC-37`):** `BackupService` runs AES-256-CBC encrypted backups (`02:00` full daily, hourly DB backup during `backup.opening_hours`, `03:00` cleanup, hourly staleness monitor). `RequestRestore` allows `SA` to request restoration (`backup.restore`), requiring `PM` or `OW` approval (`RestoreApprovalHandler`).
- **Scheduler (`routes/console.php`, timezone `Africa/Addis_Ababa`):**
  - `00:01` daily: `batches:quarantine-expired`
  - `02:00` daily: `backup:run --type=full`
  - `03:00` daily: `backup:clean`
  - `03:30` daily: `stock:integrity-check`
  - `06:00` daily: `staff:licence-alerts`
  - `07:00` daily: `stock:evaluate-alerts`
  - Hourly: `approvals:expire`, `backup:run --type=db` (opening hours), `backup:monitor`, `pms:send-scheduled-reports`

---

## Dual-Control Approval Matrix (`UC-34`)

All 13 approval handlers registered in `App\Providers\AppServiceProvider`:

| Approval Type | Handler Class | Typical Initiator | Eligible Approvers | Transactional Action on Approval |
| :--- | :--- | :--- | :--- | :--- |
| `user.create` | `CreateUserHandler` | `SA` | `PM` (or `OW` if target is `PM`) | Activates pending `User`, reveals initial credentials |
| `user.roles.update` | `ChangeRolesHandler` | `SA` | `ApprovalRouter::forAccountChange` | Updates roles & terminates active sessions |
| `user.deactivate` | `DeactivateUserHandler` | `SA` | `ApprovalRouter::forAccountChange` | Deactivates account & terminates sessions |
| `user.reactivate` | `ReactivateUserHandler` | `SA` | `ApprovalRouter::forAccountChange` | Reactivates account |
| `settings.update` | `SettingsUpdateHandler` | `SA` | `PM` or `OW` | Persists setting via `SettingsRepository::put()` |
| `stock.quarantine.release` | `QuarantineReleaseHandler` | `PS` / `PM` / `OW` | `PM` or `OW` | Releases non-expired quarantine stock to sellable |
| `stock.adjustment` | `StockAdjustmentHandler` | `PS` / `PM` / `OW` | `PM` (if `PS`) / `OW` (if `PM`/`OW`) | Posts signed `adjustment` via `StockMovementService` |
| `stock.disposal` | `StockDisposalHandler` | `PS` / `PM` / `OW` | `PM` (if `PS`) / `OW` (if `PM`/`OW`) | Deducts quarantined stock (`disposal`/`supplier_return`), issues certificate |
| `stock.recall.close` | `CloseRecallHandler` | `PM` / `OW` | `PM` or `OW` | Marks recall closed after tracing |
| `sale.void` | `VoidSaleHandler` | `PS` / `PM` | `PM` (if `PS`) / `OW` (if `PM`/`OW`) | Marks sale voided, restores sellable stock (`sale_void`), reverses credit |
| `sale.refund` | `RefundApprovalHandler` | `PS` / `PM` / `OW` | `PM` or `OW` | Completes `SaleReturn`, returns stock to sellable or quarantine |
| `finance.expense` | `ExpenseApprovalHandler` | `PM` (above limit) | `OW` | Marks `Expense` as `STATUS_POSTED` |
| `backup.restore` | `RestoreApprovalHandler` | `SA` | `PM` or `OW` | Executes guarded archive restore |

---

## Standard Write Workflow (Request-to-Persistence Pipeline)

Every data-modifying operation in PMS follows a strict, non-bypassable **9-step Write Workflow**. Livewire components and controllers never write sensitive operational tables directly; they delegate to single-purpose **Action** classes inside `app/Actions/`.

```mermaid
sequenceDiagram
    actor User as "Authenticated User"
    participant MW as "Route Middleware & Gate"
    participant LW as "Livewire Component / Controller"
    participant Act as "Domain Action (app/Actions)"
    participant Guard as "Business & Day-Lock Guards"
    participant DB as "DB::transaction + lockForUpdate"
    participant SSOT as "SSOT Engine (Stock / Approval / Sequence)"
    participant Audit as "AuditLogger + DB Triggers"

    User->>MW: "1. Trigger UI Write Action"
    MW->>LW: "2. auth, account.active, password.changed, acting.role, can:*"
    LW->>Act: "3. Validate input & invoke Action::execute()"
    Act->>Guard: "4. Check Role, LicenceGate, Open Shift, DailyClosing Lock, Idempotency"
    Guard-->>Act: "5. Reject immediately if any guard fails (0 writes)"
    Act->>DB: "6. Open atomic DB transaction & acquire row locks"
    DB->>SSOT: "7. Execute SSOT write (StockService / ApprovalService / DocumentSequence)"
    SSOT->>Audit: "8. Write immutable StockMovement / ControlledDrugRegister / AuditLog"
    Audit-->>User: "9. Enforce SQL CHECK & Append-Only Triggers, return committed result"
```

### Direct Write vs. Dual-Control Write Branching

```mermaid
flowchart TD
    S["1. Action::execute(User, Payload)"] --> G{"2. Permission, Licence,\nDay Lock & Validation OK?"}
    G -- "No" --> ERR["Abort with Authorization /\nValidation / Runtime Exception"]
    G -- "Yes" --> M{"3. Dual-Control\nRequired?"}
    M -- "Direct Write\n(e.g. Sale, Owner Settings,\nOwner Expense, ClockIn)" --> TX1["4a. DB::transaction + lockForUpdate\nMutate Domain Tables & Sequences"]
    TX1 --> LED["5a. StockService / Ledger / AuditLogger"]
    M -- "Approval Required\n(e.g. Void, High Refund,\nAdjustment, Disposal, User,\nSA Settings, Payroll by PM)" --> REQ["4b. ApprovalService::request()\nCreate Pending ApprovalRequest\nNotify Eligible Approvers"]
    REQ --> DEC{"5b. Approver != Initiator\n+ Password Re-Auth"}
    DEC -- "Reject / Expire" --> REJ["Mark Rejected/Expired\nExecute Handler::onRejected()"]
    DEC -- "Approve" --> TX2["6b. Lock Row + Savepoint Transaction\nExecute Handler::onApproved()\nUpdate Status + AuditLogger"]
```

### Module Write-Path Summary

| Domain | Livewire Entry Point | Domain Write Action | Primary Tables Mutated | Ledger / Sequence / Audit Output |
| :--- | :--- | :--- | :--- | :--- |
| **User Accounts** | `App\Livewire\Users\Index` | `CreateUserAccount`, `RequestUserChange` | `users`, `role_user`, `approval_requests` | `user.account.requested`, `approval.request.*` |
| **Settings** | `App\Livewire\Settings\Index` | `SaveSettingDirectly` (`OW`), `RequestSettingChange` (`SA`) | `settings`, `setting_histories`, `approval_requests` | `settings.value.updated` (and cache flush) |
| **Catalogue & Price** | `Catalogue\Form`, `Catalogue\PricePanel` | `SaveProduct`, `SetSellingPrice`, `ConfirmImport` | `products`, `product_units`, `product_prices`, `drug_information` | `DocumentSequence` (`PRD`), `price.changed` |
| **Stock Receiving** | `Inventory\Receive`, `Inventory\ShowReceipt` | `SubmitStockReceipt` → `ConfirmStockReceipt` | `stock_receipts`, `stock_receipt_lines`, `batches`, `batch_stocks` | `DocumentSequence` (`REC`), `stock_movements` (`receipt`) |
| **Quarantine / Recall** | `Quarantine\Index` | `QuarantineStock`, `RequestQuarantineRelease`, `StartRecall` | `quarantine_records`, `recalls`, `recall_batches`, `batches` | `DocumentSequence` (`RCL`), `stock_movements` (`quarantine`) |
| **Adjustments & Stocktake** | `Adjustments\Create`, `Stocktakes\Show` | `RequestStockAdjustment`, `CreateStocktake`, `ApproveStocktake` | `adjustment_requests`, `stocktakes`, `stocktake_lines`, `batches` | `stock_movements` (`adjustment`), `stock.stocktake.approved` |
| **Disposals** | `Disposals\Index`, `Disposals\Show` | `RequestDisposal` → `StockDisposalHandler` | `disposals`, `quarantine_records`, `batches`, `approval_requests` | `stock_movements` (`disposal`/`supplier_return`), certificate |
| **Prescriptions** | `Prescriptions\Register`, `Prescriptions\Show` | `RegisterPrescription`, `VerifyPrescription`, `RejectPrescription` | `prescriptions`, `prescription_lines`, `prescription_status_histories` | `prescription.verified`, `prescription.verify.refused` |
| **Dispensing & CDR** | `Dispense\Show` | `DispensePrescriptionLine`, `DispenseControlledDrug`, `DispensePartially` | `dispensing_events`, `prescription_lines`, `controlled_drug_register` | Linked `Sale` + append-only `ControlledDrugRegister` |
| **POS Checkout** | `Pos\Sale` | `CompleteSale`, `HoldSale`, `CompleteCreditSale` | `sales`, `sale_lines`, `payments`, `held_sales`, `credit_accounts` | `DocumentSequence` (`REC`), `stock_movements` (`sale`), `sale.completed` |
| **Returns & Voids** | `Returns\Process`, `Sales\Show` | `ProcessReturn`, `RequestVoid` | `sale_returns`, `sale_return_lines`, `sale_voids`, `quarantine_records` | `DocumentSequence` (`RFD`), `stock_movements` (`return`/`sale_void`) |
| **Shifts & Day Close** | `Shifts\Open`, `Shifts\Close`, `Closing\Day` | `OpenShift`, `CloseShift`, `RecordCashMovement`, `LockDay` | `shifts`, `shift_cash_movements`, `daily_closings` | `shift.closed`, `DailyClosing` (`STATUS_LOCKED`) |
| **Finance & Credit** | `Expenses\Index`, `Credits\Show` | `RecordExpense`, `RecordCreditPayment`, `SetCreditLimit` | `expenses`, `credit_accounts`, `credit_payments` | `DocumentSequence` (`CPR`), `credit.payment.recorded` |
| **Staff & Licences** | `Staff\Index`, `Staff\Show` | `SaveStaff`, `SaveLicence`, `UploadStaffDocument` | `staff`, `staff_licences`, `staff_documents` | `staff.licence.*`, `staff.document.*` |
| **Backup & Restore** | `Backup\Dashboard` | `BackupService::createBackup()`, `RequestRestore` | `backup_runs`, `restore_requests`, `approval_requests` | AES-256-CBC archive + `backup.restore.requested` |

---

### 9. UI/UX, Product Master & Stock Updates

- **TailAdmin Design System & Night Mode**: Unified `.card`, `.btn-*`, `.badge-*`, Title Case table headers and form labels, collapsible desktop sidebar, and persistent Dark/Night Mode toggle (`resources/views/layouts/app.blade.php` + `resources/views/components/ui/*`).
- **Product Management (`/catalogue`)**: Standardized single-product creation/editing with EFDA Registration Code (`config/efda_codes.php`), Product Type, Classification, Primary/Secondary Route of Administration (`config/routes_of_administration.php`), Storage Condition, Buying/Selling Prices, Owner-only deletion of unused products, and `image_path` / `thumbnail_path` upload via `public/storage`.
- **Stock & POS Integration (`/inventory/*`, `/pos`)**: Batch-level unit cost editing on Stock on Hand, synchronized `batch_stocks` KPIs and FEFO allocation, `Sales by Shift` and `Daily/Weekly/Monthly Revenue` cards on the dashboard, and multi-format receipt printing (`80mm POS`, `58mm POS`, `A4`) with pharmacy logo (`resources/views/sales/receipt.blade.php`).
