# PMS Production Database Migration & cPanel Recovery Guide

This guide covers safe deployment, pre-flight verification, and non-destructive recovery for the Pharmacy Management System (PMS) on cPanel MariaDB (10.4 / 10.6+) and MySQL 8+.

---

## 1. Root Cause of Historical MariaDB Migration Failures

The `2026_11_15_000003_create_storage_locations_table.php` migration previously failed on production cPanel MariaDB with:

- `SQLSTATE[HY000]: General error: 1553 Cannot drop index 'batch_stocks_batch_id_status_location_unique': needed in a foreign key constraint`
- `SQLSTATE[42000]: Syntax error or access violation: 1072 Key column 'location' doesn't exist in table`

**Why it happened:**
1. `batch_stocks.batch_id` had a foreign key constraint backed only by the legacy composite unique index `batch_stocks_batch_id_status_location_unique` (`['batch_id', 'status', 'location']`).
2. Because DDL statements (`CREATE TABLE`, `ALTER TABLE`) trigger implicit commits in MySQL/MariaDB, creating `storage_locations`, adding `batch_stocks.location_id`, and copying location rows succeeded and committed, while dropping the legacy unique index failed silently inside a `try/catch` and dropping `location` crashed immediately afterward.
3. Because the migration did not finish, Laravel kept `2026_11_15_000003_create_storage_locations_table` marked as **Pending** while half of its schema changes already existed in the database.

**Permanent Fix Implemented:**
- `App\Support\MigrationHelper` inspects tables, columns, indexes, foreign keys, CHECK constraints, and engine dialect (`MariaDB` vs `MySQL` vs `SQLite`).
- Before dropping any column or legacy multi-column index on a foreign-key-constrained table, `MigrationHelper::dropIndexesReferencingColumn()` guarantees a valid FK-supporting index (`batch_stocks_batch_id_status_location_id_unique` or single-column FK index) already exists.
- `App\Support\AppendOnly` checks `information_schema.TABLE_CONSTRAINTS` and `MigrationHelper::isMariaDb()` so `DROP CONSTRAINT IF EXISTS` (MariaDB) vs `DROP CHECK` (MySQL 8+) is never mismatched, and exposes `AppendOnly::withoutTriggers()` so migrations can safely backfill append-only ledger tables (`stock_movements`, `controlled_drug_register`) and immediately restore immutability triggers afterward.
- `php artisan pms:migration-check` performs a non-destructive pre-flight audit of the database engine, pending migrations, and any partially executed artifacts.

---

## 2. Production cPanel Deployment Checklist (Zero-Data-Loss)

1. **Take a Full Database Backup First (Mandatory)**
   - In cPanel → **phpMyAdmin** → Select the production database → **Export** (Quick/SQL), or via SSH:
     ```bash
     mysqldump --single-transaction --routines --triggers -u DB_USER -p DB_NAME > ~/pms_backup_$(date +%F_%H%M).sql
     ```
   - Verify the `.sql` file is non-empty before proceeding.

2. **Put the Application in Maintenance Mode**
   ```bash
   php artisan down --retry=60
   ```

3. **Deploy Updated Application Code**
   - Upload/pull the updated release files onto cPanel (including `app/Support/MigrationHelper.php`, `app/Support/AppendOnly.php`, `app/Console/Commands/MigrationPreflightCommand.php`, and `database/migrations/*`).

4. **Clear Stale Laravel Bootstrap & Config Caches**
   ```bash
   php artisan optimize:clear
   ```

5. **Run Non-Destructive Pre-Flight Diagnostics**
   ```bash
   php artisan pms:migration-check
   ```
   - Confirm `Driver`, `Server Version`, `MariaDB Detected`, `Ran / Pending` counts, and any `partial_states`.
   - For machine-readable diagnostics: `php artisan pms:migration-check --json`.

6. **Inspect Migration Status**
   ```bash
   php artisan migrate:status
   ```

7. **Execute Pending / Recovery Migrations Safely**
   ```bash
   php artisan migrate --force
   ```
   > **Note:** Never run `php artisan migrate:fresh` or `php artisan db:wipe` in production — both destroy all pharmacy records.

8. **Verify Post-Migration State & Stock Integrity**
   ```bash
   php artisan pms:migration-check --strict
   php artisan migrate
   php artisan stock:integrity-check
   ```
   - `php artisan migrate` must report `Nothing to migrate.`
   - `php artisan pms:migration-check --strict` must exit `0` with `OVERALL STATUS: OK`.

9. **Rebuild Production Caches & Bring Site Back Online**
   ```bash
   php artisan optimize
   php artisan up
   ```

---

## 3. Recovering a Production Database Already Stuck on `2026_11_15_000003`

If your production database previously failed mid-way through `2026_11_15_000003_create_storage_locations_table` (meaning `storage_locations` exists, `batch_stocks.location_id` exists, `batch_stocks.location` still exists, and `php artisan migrate:status` shows `Pending`):

1. **Back up the database** (see Step 1 above). Do **NOT** manually delete `storage_locations`, `batch_stocks` rows, or edit the `migrations` table.
2. Deploy the updated codebase and run:
   ```bash
   php artisan optimize:clear
   php artisan pms:migration-check
   php artisan migrate --force
   ```
3. The updated migration will automatically:
   - Reuse the existing `storage_locations` table and preserve all seeded/custom locations.
   - Map any remaining legacy text values in `batch_stocks.location` to `storage_locations` rows without overwriting already-linked `location_id` values.
   - Create `batch_stocks_batch_id_status_location_id_unique` **before** removing legacy indexes on `batch_stocks.location` so MariaDB InnoDB FK constraints remain satisfied.
   - Drop `batch_stocks.location` cleanly.
   - Backfill `stock_movements.location_id` while safely pausing and immediately re-installing append-only triggers.
   - Record `2026_11_15_000003_create_storage_locations_table` as **Ran** and proceed through any remaining pending migrations.
4. Verify with:
   ```bash
   php artisan pms:migration-check --strict
   php artisan stock:integrity-check
   ```

---

## 4. Handling Locked Down cPanel Database Privileges (Triggers & Procedures)

Some shared cPanel MariaDB hosts restrict `TRIGGER` privileges unless `log_bin_trust_function_creators` or account privileges permit trigger creation:
- If `php artisan migrate --force` reports a `MigrationHelper::runStep` diagnostic exception referencing `TRIGGER` privilege (`ERROR 1419` or `ERROR 1227`), contact your cPanel host or grant `TRIGGER` privilege to the application MySQL user in cPanel → **MySQL Databases → Manage User Privileges**, then re-run `php artisan migrate --force`.
- Every `MigrationHelper::runStep` error explicitly outputs:
  - Migration file name
  - Driver and server version
  - Target table and failing operation
  - Whether prior DDL steps in the file already auto-committed
  - The sanitized underlying database error (credentials are never logged or printed).
