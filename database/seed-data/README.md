# Seed Data

Demo content is created by `Drupal\support_ticket\Install\SupportTicketSeedData` during `hook_install()` (and by update `support_ticket_update_10003()` on sites that enabled the module earlier).

## When it runs

| Trigger | Behaviour |
|---------|-----------|
| `drush en support_ticket` (fresh install) | `hook_install()` → `seedIfNeeded()` |
| `drush updatedb` (existing site) | `support_ticket_update_10003()` if not yet run |
| Re-run | **Skipped** if state flag `support_ticket.seed_complete` is set **or** any ticket title starts with `SEED:` |

Individual users are also skipped when their username already exists.

## Seeded users (4)

All accounts receive the **`support_agent`** role (installed from `config/install/user.role.support_agent.yml`).

| Username | Email | Role |
|----------|-------|------|
| `agent.alice` | agent.alice@example.com | support_agent |
| `agent.bob` | agent.bob@example.com | support_agent |
| `lead.carol` | lead.carol@example.com | support_agent |
| `reporter.dave` | reporter.dave@example.com | support_agent |

**Default password (local dev only):** `ChangeMe123!`

Defined in `SupportTicketSeedData::DEFAULT_PASSWORD`. Change these passwords on any shared or non-local environment.

## Seeded tickets (6)

All titles are prefixed with **`SEED:`** for easy identification and idempotency.

| Title | Status | Priority | Assigned to | Created by | Comments |
|-------|--------|----------|-------------|------------|----------|
| SEED: Login page returns 500 | Open | High | agent.alice | reporter.dave | 2 |
| SEED: Payment gateway timeout | In Progress | Critical | agent.bob | reporter.dave | 2 |
| SEED: Email notifications delayed | Resolved | Medium | lead.carol | reporter.dave | 1 |
| SEED: Dashboard widgets misaligned | Closed | Low | agent.alice | lead.carol | 2 |
| SEED: API rate limit errors | Open | Medium | *(unassigned)* | reporter.dave | 0 |
| SEED: Mobile app crash on launch | Cancelled | High | agent.bob | reporter.dave | 1 |

Statuses cover the full workflow: Open, In Progress, Resolved, Closed, Cancelled.

## Seeded comments

Comments are attached to their parent ticket via `ticket_id` and store:

- `message` (plain text format)
- `created_by` (one of the seeded users)

Total: **8 comments** across 5 tickets (two tickets have no comments by design).

## How references work

- `created_by` and `assigned_to` on tickets point to seeded **user** entity IDs.
- `ticket_id` on comments points to seeded **ticket** entity IDs.
- `created_by` on comments points to the authoring user.

Drupal core `user` entities are used — there is no separate custom User entity.

## Resetting seed data

Module **uninstall** removes ticket/comment tables and clears the `support_ticket.seed_complete` state flag. Seeded **users are not deleted** automatically (they are core users).

To fully reset:

1. `drush pmu support_ticket -y` (removes tickets/comments)
2. Manually delete seed users if desired: `/admin/people`
3. `drush en support_ticket -y` to reinstall and re-seed

Or truncate ticket tables and clear state (advanced; prefer uninstall/reinstall in local dev).

## Verify after seed

```bash
drush sql:query "SELECT id, title, status, priority FROM support_ticket WHERE title LIKE 'SEED:%';"
drush user:information agent.alice
```

Browse: `/admin/content/support-tickets` — filter keyword `SEED`.
