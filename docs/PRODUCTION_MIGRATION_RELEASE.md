# Production release: package-owned migrations

## Release approval checklist

- [ ] Full application test suite passes on an isolated test database.
- [ ] Composer validation, dependency audit and frontend build reviewed.
- [ ] Feature branch and intended merge commit reviewed; no unrelated changes.
- [ ] Production database name, server, credentials and active release verified.
- [ ] Production backup and restore rehearsal completed; application files and shared configuration protected.
- [ ] Clean reference database migrated using the exact candidate code and compatible MySQL configuration.
- [ ] Restored production copy passes schema verification, guarded reconciliation and deployment gate.
- [ ] Application smoke tests on the restored copy pass.
- [ ] Maintenance window and rollback responsibilities agreed.

## Production cutover

Do not merge until the checklist is complete. The main-branch workflow automatically deploys, but its read-only migration gate blocks activation if history does not match. It does not reconcile or migrate automatically.

Prepare the reviewed candidate code in an isolated directory, with dependencies installed and production connection configuration securely supplied only when needed. Never run candidate migrations against the existing production database. Create the separate reference database and migrate it only after verifying its connection target. Use the same database server for schema comparison.

Suspend application writes, queue workers, scheduled jobs and other deployment activity. Record the active release and create a fresh verified backup of the production database and a separate export of its migrations table. Keep backups outside the web root. Rehearse restoration into an empty database. Run the following from the candidate directory, substituting actual database names and backup path:

```bash
php artisan migrations:verify-packages --reference=REFERENCE_DATABASE
php artisan migrations:reconcile-packages
php artisan migrations:reconcile-packages --apply \
    --confirm-database=PRODUCTION_DATABASE \
    --reference=REFERENCE_DATABASE \
    --backup=/absolute/path/to/PRODUCTION_DATABASE-TIMESTAMP-ID.sql.gz
php artisan migrations:check-deployment
php artisan migrate:status
```

Stop on any failure. Confirm the merge contains the reviewed candidate migration files. Merge only with explicit operator approval. Monitor the workflow, verify the active release and test authenticated application functions before resuming writes and background jobs. Do not run migration commands from the old release after reconciliation.

## Rollback

The workflow's symlink rollback restores code, not database history. Keep writes suspended if activation or smoke tests fail. Coordinate restoration of the old release and original migration history with the database administrator. Restore the saved migration table only after confirming no schema changes or other migrations occurred; otherwise plan recovery from the full backup and preserve subsequent data. Verify old release compatibility before resuming service. Never use migrate:rollback or migrate:fresh to undo this filename refactor.

See [backup and recovery](DATABASE_BACKUP_RECOVERY.md) and [package migrations](PACKAGE_MIGRATIONS.md). The checklist is an operator procedure, not evidence that production has already been verified.
