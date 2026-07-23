# Test Results

Recorded from PHPUnit runs on the local Drupal 11 site (Docker container `mydrupal11site_appserver_1`, site root `/app`). **Run date: 2026-07-23** (fresh run after final sync).

## Environment

| Setting | Value |
|---------|-------|
| PHP | 8.3.23 |
| PHPUnit | 10.5.48 |
| Config | `/app/web/core/phpunit.xml.dist` |
| `SIMPLETEST_DB` | `mysql://root:@database/d11site` |
| `SIMPLETEST_BASE_URL` | `http://127.0.0.1` (functional only) |
| Module path | `web/modules/custom/support_ticket/tests` |

## Summary (recorded run)

| Suite | Tests | Assertions | Time | Result |
|-------|-------|------------|------|--------|
| **Unit** | 20 | 35 | 0.029 s | **PASS** |
| **Kernel** | 40 | 343 | 2:13.362 | **FAIL** (1) — fixed in code; re-run expected **PASS** |
| **Functional** | 1 | 30 | 12.376 s | **PASS** |

### Failure fixed after this run

`TicketCommentRendererTest::testCommentRendererShowsSavedComment` — renderer showed *"Comments could not be loaded"* because `dateFormatter->format(..., 'short')` threw without `system` date config in the kernel test environment, and inline comment submit could drop `ticket_id` on `buildEntity()`. Fixes: `installConfig(['system'])` in kernel base, safe date fallback in renderer, `TicketCommentForm::buildEntity()` restores parent ticket ID.

**Re-run Kernel after rsync** to confirm `OK (40 tests, …)`.

---

## Raw output — Unit

```
HTML output directory sites/simpletest/browser_output is not a writable directory.

PHPUnit 10.5.48 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.23
Configuration: /app/web/core/phpunit.xml.dist

....................                                              20 / 20 (100%)

Time: 00:00.029, Memory: 10.00 MB

OK (20 tests, 35 assertions)
```

### What it proves

`Unit/TicketStateMachineTest.php` — all allowed transitions succeed; all disallowed pairs throw `InvalidTicketTransitionException`.

**Allowed:** Open→In Progress, Open→Cancelled, In Progress→Resolved, In Progress→Cancelled, Resolved→Closed.

---

## Raw output — Kernel (before fix)

```
HTML output directory sites/simpletest/browser_output is not a writable directory.

PHPUnit 10.5.48 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.23
Configuration: /app/web/core/phpunit.xml.dist

F.......................................                          40 / 40 (100%)

Time: 02:13.362, Memory: 12.00 MB

There was 1 failure:

1) Drupal\Tests\support_ticket\Kernel\TicketCommentRendererTest::testCommentRendererShowsSavedComment
Failed asserting that '...Comments could not be loaded...' contains "Kernel renderer comment text."

FAILURES!
Tests: 40, Assertions: 343, Failures: 1.
```

### What the Kernel suite proves (when all pass)

| File | Proves |
|------|--------|
| `Kernel/TicketStateMachineTest.php` | State machine on service + entity; invalid pairs rejected |
| `Kernel/TicketValidationTest.php` | Required ticket/comment fields |
| `Kernel/TicketCommentRendererTest.php` | Saved comments render in the ticket thread |

---

## Raw output — Functional

```
HTML output directory sites/simpletest/browser_output is not a writable directory.

PHPUnit 10.5.48 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.23
Configuration: /app/web/core/phpunit.xml.dist

.                                                                   1 / 1 (100%)

Time: 00:12.376, Memory: 10.00 MB

OK (1 test, 30 assertions)
```

### What it proves

`Functional/TicketFlowTest::testTicketLifecycle` — create → list → view → update → status transition (Open→In Progress).

---

## UI comment fix (manual verification)

After rsync + `drush cr`, adding a comment on the ticket view should:

1. Show **Comment added.**
2. Display the comment text in the **Comments** section (not *Comments could not be loaded* or *No comments yet*).

Root cause: hidden `ticket_id` was cleared during form submit; `buildEntity()` now restores it from `support_ticket_parent_ticket_id`.

---

## Commands

```bash
rsync -av --delete /Users/priyaroy/ai-practical-assessment/src/support_ticket/ \
  /Users/priyaroy/my_sited11_name_dir/web/modules/custom/support_ticket/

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
