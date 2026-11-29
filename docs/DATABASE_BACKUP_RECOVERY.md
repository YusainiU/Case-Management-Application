# Database backup and recovery

Run these commands on a trusted host using MySQL client utilities. Never commit backups or credentials. Use a private dedicated backup directory outside the repository and web root. Backups are compressed, not encrypted; protect them at rest and off-host.

## Backup

Configure a MySQL login path interactively:

```bash
mysql_config_editor set --login-path=case-management --host=localhost --user=YOUR_DB_USER --password
bash scripts/backup-database.sh case-management package_project "$HOME/case-management-backups"
```

Use the actual database name and a suitably privileged account. The dump includes routines, events and triggers; missing privileges cause failure. The single-transaction option provides a consistent snapshot for transactional tables only. Stop application writes, workers and scheduled jobs during the migration maintenance window, and avoid concurrent DDL. Check available disk space. Back up application storage and configuration separately.

Verify the reported archive and checksum in the backup directory with gzip -t and sha256sum -c. A checksum does not authenticate an archive; only restore trusted backups.

## Recovery rehearsal

Create a new empty database using an administrator, with matching charset and collation, and grant the restore account appropriate privileges. Never use the live database as the target. Review dumps for explicit schema references, DEFINER clauses and scheduled events; isolate the rehearsal environment and prevent unintended side effects.

```bash
bash scripts/restore-database.sh case-management case_management_recovery_test /absolute/path/to/backup.sql.gz
```

Type the requested confirmation. A failed import can leave a partial target; do not retry against it. Have an administrator prepare a new empty target. Verify migration history, schema and representative application data. A successful import alone does not prove recovery readiness.

## Migration release gate

Before applying reconciliation, retain a verified backup, rehearse restoration, compare the existing schema to a clean reference, inspect the reconciliation dry run and record the current release. Test reconciliation on the restored copy first. Confirm no pending migrations and repeat the dry run. Do not run migrate:fresh or rollback on a live database.

Production recovery requires a controlled maintenance window, a verified restored database and coordinated application release rollback or database cutover. Preserve the original database until recovery is validated. A code symlink rollback does not reverse database changes.

The scripts do not yet enforce these gates in Artisan or GitHub Actions.
