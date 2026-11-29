# Package-owned migration cleanup

This change moves package schemas out of the application's `database/migrations` directory, replacing numeric names, `.stub` files and `.php.php` filenames with timestamped Laravel migrations. The package service providers load their migrations automatically with `loadMigrationsFrom`. Keep Laravel framework, authentication, Spatie permission and activity log migrations at the application root.

## Existing installations — IMPORTANT

Do **not** run `php artisan migrate`, `migrate:fresh`, `migrate:refresh` or `migrate:rollback` immediately after pulling these changes on an existing database. Migration identity in Laravel is the filename *without* the final `.php` extension; changing that filename causes an already-applied migration to appear pending. Some historical migrations also had duplicate entries in the root and package paths.

1. Back up the entire database, especially the `migrations` table, and confirm you can restore it.
2. On a staging copy of the database, deploy the branch, run `composer dump-autoload` and then `php artisan migrations:reconcile-packages`. This is a read-only preview of the legacy migration history changes.
3. Inspect every suggested rename and duplicate. **Run the command with `--apply` only after checking the database schema and reviewing the mapping.** The command updates migration history rows; it does not change schema or run migrations.
4. Run `php artisan migrate:status` to check pending entries. If the older installation was incomplete, reconcile the schema manually before migrating. In particular, the original package's numeric migrations might never have been discovered automatically by Laravel, while copies in the root may have been executed.
5. Once every previously applied migration is recorded under its package-owned name and no unexpected schema operations appear pending, run `php artisan migrate --pretend` before any actual migration.

**Do not automatically mark every new migration as applied merely because a similarly named table exists.** The safety command only maps documented historical migration names already present in the `migrations` table; it does not blindly mark unrecorded migrations as executed. For incomplete or customized databases, a DBA should verify tables, columns, foreign keys and data before any reconciliation or deployment.

## Package ownership

- `CaseManagement`: customers, contacts, products, suppliers, assets, service level agreements, tickets, tasks, SLA pauses, comments and historical changes.
- `EngineerManagement`: engineers, skills and certifications.
- `UserManagement`: user details, statuses and identification.
- `StockManagement`: stock requests and their updates.
- `AIManagement`, `EventPlannerManagement`, `Expenses`, `FileUploadManagement`, and `NotificationManagement`: already load their package migrations. File uploads and notification schemas were renamed for consistency.

Migration timestamps provide a **dependency order for fresh installs**, not a historical claim about original creation dates. Application tables such as `users` and `roles` must be present before their package dependents. Future changes should add new timestamped migrations in the owning package rather than republishing or editing historical migrations.

## Validation

On a fresh **disposable** database, check `php artisan migrate:status`, run `php artisan migrate` and the relevant automated tests. Do not run `migrate:fresh` against any production or valuable database. On an upgraded staging database, check migration status, the new reconciliation command output and the resulting application behaviour before merging into production.

This refactor intentionally does not alter the semantics of pre-existing table definitions. Some historical migrations contain database-specific logic or incomplete rollbacks and need separate schema-level review before cross-database guarantees can be made.
