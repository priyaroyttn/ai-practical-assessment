# Tests

PHPUnit tests for the Support Ticket module live **inside the module**:

```
src/support_ticket/tests/src/
├── Unit/          # Fast isolated tests (no database)
├── Kernel/        # Drupal kernel + entity layer
└── Functional/    # Browser-style UI/route tests
```

When the module is installed on a Drupal site, the same tree is at:

```
web/modules/custom/support_ticket/tests/
```

## Prerequisites

1. Drupal 11 site with `support_ticket` enabled at `web/modules/custom/support_ticket/`.
2. PHPUnit from the **site root** (`vendor/bin/phpunit` — not inside `web/`).
3. For **Kernel** and **Functional** tests, environment variables (see below).

## Environment variables

### Kernel + Functional (database)

Drupal creates temporary tables using a `SIMPLETEST_DB` URL. Use the **same credentials** as your site database from `web/sites/default/settings.php` (or `settings.local.php`):

```bash
export SIMPLETEST_DB='mysql://DB_USER:DB_PASS@DB_HOST:3306/DB_NAME'
```

Example shape only — substitute your real values:

```bash
export SIMPLETEST_DB='mysql://drupal:drupal@database:3306/d11site'
```

### Functional only (HTTP)

Functional tests drive a real HTTP request cycle. Set the base URL of your running site:

```bash
export SIMPLETEST_BASE_URL='http://127.0.0.1:51415'
```

Inside Docker, the appserver may need the internal hostname instead of `127.0.0.1` — use whichever URL responds from **inside the container**.

Optional (recommended in Docker):

```bash
export BROWSERTEST_OUTPUT_DIRECTORY='/tmp/browser_output'
```

## Exact commands (Drupal 11 site)

Run from the **Composer project root** (e.g. `/app` in Docker, or your local site root where `vendor/` lives).

### All module tests

```bash
cd /app && \
  SIMPLETEST_DB='mysql://DB_USER:DB_PASS@DB_HOST:3306/DB_NAME' \
  SIMPLETEST_BASE_URL='http://127.0.0.1:51415' \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests
```

### Unit only (no database, fastest)

```bash
cd /app && \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Unit
```

### Kernel only

```bash
cd /app && \
  SIMPLETEST_DB='mysql://DB_USER:DB_PASS@DB_HOST:3306/DB_NAME' \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Kernel
```

### Functional only

```bash
cd /app && \
  SIMPLETEST_DB='mysql://DB_USER:DB_PASS@DB_HOST:3306/DB_NAME' \
  SIMPLETEST_BASE_URL='http://127.0.0.1:51415' \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Functional
```

### Filter by group

```bash
./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  --group support_ticket \
  web/modules/custom/support_ticket/tests
```

### Docker one-liner (template)

Replace `DB_USER`, `DB_PASS`, `DB_HOST`, `DB_NAME`, and the base URL with your values:

```bash
docker exec mydrupal11site_appserver_1 bash -lc \
  'cd /app && \
   SIMPLETEST_DB="mysql://DB_USER:DB_PASS@DB_HOST:3306/DB_NAME" \
   SIMPLETEST_BASE_URL="http://127.0.0.1:51415" \
   ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
   web/modules/custom/support_ticket/tests'
```

## Assessment repo layout

If you develop in the `ai-practical-assessment` repo and copy/symlink the module into a Drupal site, tests remain at:

`ai-practical-assessment/src/support_ticket/tests/`

Run PHPUnit from the **Drupal site root**, pointing at the installed module path (as above).

## Test inventory

| File | Type | What it proves |
|------|------|----------------|
| `Unit/TicketStateMachineTest.php` | Unit | All valid/invalid transitions on the service |
| `Kernel/TicketStateMachineTest.php` | Kernel | Service + entity `validate()` / `save()` enforcement |
| `Kernel/TicketValidationTest.php` | Kernel | Required fields on ticket and comment |
| `Kernel/TicketCommentRendererTest.php` | Kernel | Saved comments render in the comment thread |
| `Functional/TicketFlowTest.php` | Functional | Create → list → view → update → status transition |

## Drush

Drupal core Drush does **not** ship a generic `drush php:unit` in all versions. Prefer the `phpunit` commands above. If your environment provides a project-specific test wrapper, it should call the same PHPUnit invocation.

## Recording results

After a run, note pass/fail counts in `test-results.md` at the repo root.

## Related docs

- [test-strategy.md](../test-strategy.md) — scope, gaps, and rationale
- [api-contract.md](../api-contract.md) — API endpoints not covered by this PHPUnit suite
