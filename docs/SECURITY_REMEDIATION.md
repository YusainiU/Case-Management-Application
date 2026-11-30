# Composer security remediation

Date: 30 November 2026. Branch: `fix/composer-security-vulnerabilities`. Integration target: `refactor/package-owned-migrations`, not main.

## Original findings

The developer's Composer audit reported 13 advisories across five packages:

| Package | Advisories |
| --- | --- |
| symfony/http-kernel | CVE-2026-133743 |
| symfony/mailer | CVE-2026-133751, CVE-2026-133755 |
| symfony/routing | CVE-2026-133746, CVE-2026-133754 |
| symfony/serializer | CVE-2026-133761, CVE-2026-133752 |
| web-auth/webauthn-lib | GHSA-rxc4-cg58-jrpw, GHSA-8gvp-8vj9-p3q7, GHSA-p8cj-mmjr-5c2m, GHSA-c9p6-r72h-rp3x, GHSA-2jv3-c2vg-rhc4, GHSA-p653-gg6c-rrjw |

These findings identify affected dependencies, not proof of exploitation or application-level reachability.

## Targeted update

After reviewing a dry run, the developer executed:

```bash
composer update symfony/http-kernel symfony/mailer symfony/routing symfony/serializer web-auth/webauthn-lib --with-all-dependencies --minimal-changes
```

| Package | Before | After |
| --- | --- | --- |
| symfony/http-kernel | 8.1.11 | 8.1.13 |
| symfony/mailer | 8.1.10 | 8.1.12 |
| symfony/routing | 8.1.11 | 8.1.12 |
| symfony/serializer | 8.1.11 | 8.1.13 |
| web-auth/webauthn-lib | 5.3.12 | 5.3.17 |
| symfony/http-foundation | 8.1.11 | 8.2.0 |
| symfony/polyfill-deepclone | Not installed | 1.43.2 |

The resulting versions were confirmed in the pushed composer.lock. No major upgrades or package removals were reported. The Symfony HTTP Foundation minor upgrade and new polyfill are related dependency changes.

## Local verification

Developer-reported results:

- Composer audit: no security vulnerability advisories found, exit 0.
- Composer validate: valid with nine existing internal package wildcard constraint warnings.
- Composer check-platform-reqs: passed on PHP 8.4.28.
- Full PHPUnit 11.5.57 suite: 278 tests, eight expected skips, no reported failures or errors. The final post-update assertion count was not supplied; pre-update baseline was 1257.
- Skips: one opt-in live AI test and seven disabled two-factor authentication tests.
- PackageMigrationStructureTest: 3 tests, 139 assertions, passed.
- Disposable upgrade database deployment check: 55 migrations, exit 0.
- Schema comparison against clean reference database: passed, exit 0.
- Reconciliation dry run: no historical migration names need reconciliation.

These are local results, not production verification. A clean audit is a point-in-time result and does not guarantee absence of unknown vulnerabilities.

## Integration and release gates

Merge into the migration branch only after reviewing the committed diff. Reproduce the lock file with composer install, rerun the audit, platform checks and isolated regression suite. Verify the production PHP runtime and production-only dependency requirements separately. Review authentication, sessions, routing, email and passkey functionality where enabled using safe test accounts and transports.

Do not merge into main until the controlled production migration release procedure in [PRODUCTION_MIGRATION_RELEASE.md](PRODUCTION_MIGRATION_RELEASE.md) is satisfied. Do not automatically reconcile or migrate production databases. Keep the existing backup and recovery safeguards.

Future security updates should use targeted dependency resolution, review the lock-file diff, and repeat these verification steps. Do not suppress advisories merely to obtain a successful audit.
