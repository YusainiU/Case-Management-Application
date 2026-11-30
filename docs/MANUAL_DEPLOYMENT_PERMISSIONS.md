# Manual Apache deployment permissions

The guided installer is for local development. It preserves the caller's umask except while creating .env, and verifies access as the installing user, not Apache.

For the dedicated manual checkout at /var/www/case-management, use PHP 8.5 and the www-data group. The deployment owner must have sudo access. Confirm that storage and bootstrap/cache are exclusive to this checkout, including any mounts or nested links, before updating. Do not run this script against the automated release tree.

## Permission policy

Use umask 0027 for application updates. Typical source files are 0640 and directories 2750; writable Laravel files are 0660 and directories 2770. Keep .env restricted to the owner and web group (0640). Keep database backups private (0600 files, 0700 directories). Never use chmod 777. The updater adds required group access; it does not remove all pre-existing excessive permissions or audit ACLs.

## Updating

After reviewing and merging the updater to main, obtain it in the manual checkout using a fast-forward pull. Run as the deployment owner:

```bash
cd /var/www/case-management
bash scripts/update-manual-deployment.sh
```

Coordinate with the automated deployment and other operators. Avoid concurrent database schema changes. The script installs locked dependencies, builds assets, corrects permissions, verifies web-user startup and checks migration history. It never runs migrations, seeds, key generation or application cache clearing. Shared database schema changes must be coordinated separately. Do not run composer update or npm audit fix on the server.

This is an in-place update, not atomic deployment. Back up configuration, application state and database as appropriate before updating. A failure may leave a partially updated checkout; investigate before retrying. Do not restore a shared database merely to undo a code update. Verify HTTP, login and key application functions after success.

## Validation

From a disposable local development checkout run:

```bash
bash tests/installer/permissions-smoke.sh
```

These checks cover syntax, ShellCheck, argument rejection, path rejection and installer prerequisites. They do not exercise a complete installation or privileged update. Rehearse a full installation and deployment in an isolated environment before relying on the updater.

If Apache returns HTTP 500, inspect its error log and test autoload and Artisan as www-data. Permission denied errors require checking directory traversal and file readability, not indiscriminately granting write access.
