# Automated testing

Use `composer install` to reproduce the committed dependency baseline. Clear cached configuration with `php artisan optimize:clear` in the local development environment before testing.

## Database safety

Review `phpunit.xml.dist` and ensure the effective database is a dedicated disposable MySQL test database (`package_project_test`), never development or production. Check environment overrides and any local `phpunit.xml`. Tests using `RefreshDatabase` may rebuild tables. Use dedicated test credentials where possible.

## Running tests

```bash
vendor/bin/phpunit --display-skipped
```

Create independent records using factories and the traits in `tests/Support`. Avoid hardcoded IDs, debug dumps and assertions comparing values to themselves. Fake queues and mail as appropriate; use the array mail transport for raw mail tests. Do not send real messages or call external APIs in ordinary regression tests.

## Verified baseline

The developer reported PHP 8.4.28, PHPUnit 11.5.57, 278 tests, 1256 assertions, zero errors, failures or risky tests, and eight skips before the final CaseStatusTest cleanup. Re-run after that cleanup to establish the updated assertion count.

One skip is the opt-in live AI integration test. Run it only with deliberate authorization, test credentials and awareness of API charges:

```bash
RUN_LIVE_AI_TESTS=1 vendor/bin/phpunit --filter=test_it_can_call_openai
```

Seven skips relate to disabled two-factor authentication. They do not verify behavior when that feature is enabled. Do not enable public registration or weaken authorization to make tests pass.

## Dependency updates

Keep security dependency changes separate from test repairs. Review `composer audit`, validate Composer metadata and rerun the full suite after updates. Investigate unexpected skips or failures before release. Do not merge to main until the migration deployment release gates are satisfied.
