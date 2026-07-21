# Tests

PHPUnit tests for the Support Ticket module live under:

`src/support_ticket/tests/src/`

| Folder | Purpose |
|--------|---------|
| **Unit/** | Fast, isolated tests (e.g. `TicketStateMachine` transition logic without full bootstrap) |
| **Kernel/** | Drupal kernel tests (entity validation, state machine integration with entity layer) |
| **Functional/** | Browser-style tests (create → list → detail → update → transition → comment) |

## Run tests

From your Drupal 11 site root (with the module installed at `web/modules/custom/support_ticket/`):

```bash
# All module tests
./vendor/bin/phpunit web/modules/custom/support_ticket/tests

# Unit tests only
./vendor/bin/phpunit web/modules/custom/support_ticket/tests/src/Unit

# Kernel tests only
./vendor/bin/phpunit web/modules/custom/support_ticket/tests/src/Kernel

# Functional tests only
./vendor/bin/phpunit web/modules/custom/support_ticket/tests/src/Functional
```

Or with Drush (if configured):

```bash
drush php:unit --filter=support_ticket
```

Record results in `test-results.md` at the repo root.
