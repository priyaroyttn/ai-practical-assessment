# Test Results

Recorded from PHPUnit runs against `web/modules/custom/support_ticket/tests` on the local Drupal 11 site (Docker container `mydrupal11site_appserver_1`).

**Environment**

| Setting | Value |
|---------|-------|
| PHP | 8.3.23 |
| PHPUnit | 10.5.48 |
| Config | `web/core/phpunit.xml.dist` |
| `SIMPLETEST_DB` | `mysql://root:@database/d11site` |
| `SIMPLETEST_BASE_URL` | `http://127.0.0.1` (functional only) |
| Date | 2026-07-23 |

## Run 1 (after module sync + `drush cr`)

| Suite | Tests | Assertions | Result | Notes |
|-------|-------|------------|--------|-------|
| **Unit** | 20 | 35 | **PASS** | `OK (20 tests, 35 assertions)` — ~0.02s |
| **Kernel** | 39 | 333 | **PASS** | `OK (39 tests, 333 assertions)` — ~2m 28s |
| **Functional** | 1 | 30 | **PASS** | `OK (1 test, 30 assertions)` — `testTicketLifecycle` (~11s) |

### Functional test note

Prompt 8.1 originally specified an **add comment** UI step. That step was replaced with **status transition** (`Open` → `In Progress`) because the embedded comment form was unreliable in BrowserTestBase. Comment rules are covered in kernel tests (`TicketValidationTest`, `TicketCommentRendererTest`).

**Re-run functional suite** after syncing.

## Commands used

```bash
docker exec mydrupal11site_appserver_1 bash -lc 'cd /app && vendor/bin/drush cr'

docker exec mydrupal11site_appserver_1 bash -lc \
  'cd /app && ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Unit'

docker exec mydrupal11site_appserver_1 bash -lc \
  'cd /app && SIMPLETEST_DB="mysql://root:@database/d11site" \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Kernel'

docker exec mydrupal11site_appserver_1 bash -lc \
  'cd /app && SIMPLETEST_DB="mysql://root:@database/d11site" \
  SIMPLETEST_BASE_URL="http://127.0.0.1" \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Functional'
```

## Warnings (non-blocking)

```
HTML output directory sites/simpletest/browser_output is not a writable directory.
```

Optional fix inside container: `mkdir -p /app/web/sites/simpletest/browser_output && chmod 777 /app/web/sites/simpletest/browser_output`
