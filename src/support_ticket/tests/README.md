# Support Ticket — PHPUnit tests

Tests ship with the module at `tests/src/`:

```
tests/src/
├── Unit/          # Fast isolated tests (no database)
├── Kernel/        # Drupal kernel + entity layer
└── Functional/    # Browser-style UI/route tests
```

On a Drupal site the same tree is at `web/modules/custom/support_ticket/tests/`.

## Prerequisites

1. Drupal 11 with `support_ticket` enabled.
2. PHPUnit from the **Composer site root** (`vendor/bin/phpunit`).
3. `SIMPLETEST_DB` for Kernel and Functional suites.
4. `SIMPLETEST_BASE_URL` for Functional suite only.

## Environment variables

```bash
export SIMPLETEST_DB='mysql://DB_USER:DB_PASS@DB_HOST:3306/DB_NAME'
export SIMPLETEST_BASE_URL='http://127.0.0.1'
```

Docker example (adjust credentials/URL to match your site):

```bash
export SIMPLETEST_DB='mysql://root:@database/d11site'
export SIMPLETEST_BASE_URL='http://127.0.0.1'
```

## Commands (from site root, e.g. `/app` in Docker)

### All module tests

```bash
cd /app && \
  SIMPLETEST_DB='mysql://root:@database/d11site' \
  SIMPLETEST_BASE_URL='http://127.0.0.1' \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests
```

### Unit only

```bash
cd /app && \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Unit
```

### Kernel only

```bash
cd /app && \
  SIMPLETEST_DB='mysql://root:@database/d11site' \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Kernel
```

### Functional only

```bash
cd /app && \
  SIMPLETEST_DB='mysql://root:@database/d11site' \
  SIMPLETEST_BASE_URL='http://127.0.0.1' \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Functional
```

### Docker one-liner

```bash
docker exec mydrupal11site_appserver_1 bash -lc \
  'cd /app && SIMPLETEST_DB="mysql://root:@database/d11site" \
  SIMPLETEST_BASE_URL="http://127.0.0.1" \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests'
```

## Test inventory

| File | Type | What it proves |
|------|------|----------------|
| `Unit/TicketStateMachineTest.php` | Unit | All valid/invalid transitions on the service |
| `Kernel/TicketStateMachineTest.php` | Kernel | Service + entity `validate()` / `save()` enforcement |
| `Kernel/TicketValidationTest.php` | Kernel | Required fields on ticket and comment entities |
| `Kernel/TicketCommentRendererTest.php` | Kernel | Saved comments render in the comment thread |
| `Functional/TicketFlowTest.php` | Functional | Create → list → view → update → status transition |

## Drush

Use PHPUnit from the site root. Core Drush does not replace `vendor/bin/phpunit` for these suites.
