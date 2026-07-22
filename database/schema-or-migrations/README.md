# Schema & Migrations

## Approach: entity-driven schema

The `support_ticket` module does **not** ship hand-written SQL migration files. Storage is owned by Drupal's **Content Entity** system:

| Entity | PHP class | Base table |
|--------|-----------|------------|
| `ticket` | `Drupal\support_ticket\Entity\Ticket` | `support_ticket` |
| `ticket_comment` | `Drupal\support_ticket\Entity\TicketComment` | `support_ticket_comment` |

Field definitions live in `baseFieldDefinitions()` on each entity class. Drupal creates and alters tables when:

- The module is **first enabled** (initial schema install)
- An **update hook** calls `entityDefinitionUpdateManager()` (e.g. `support_ticket_update_10001()` for `TicketComment` on existing sites)

This is the project's **migration strategy**: schema changes are versioned as `hook_update_N()` entries in `support_ticket.install`, not as raw DDL scripts.

## What gets created on enable

Typical tables (exact names depend on field storage):

- `support_ticket` — scalar/base fields for tickets (`title`, `description`, `priority`, `status`, references, timestamps)
- `support_ticket_comment` — comment storage (`ticket_id`, `message`, `created_by`, `created`)
- Additional `*_revision` / field tables if revisions or complex fields are added later (not used in v1)

Inspect live schema:

```bash
drush sql:query "SHOW TABLES LIKE 'support_ticket%';"
```

Or use phpMyAdmin / your DB client.

## Update hooks (changelog)

| Hook | Purpose |
|------|---------|
| `support_ticket_update_10001()` | Install `ticket_comment` entity table on sites enabled before comments existed |
| `support_ticket_update_10002()` | Set `jsonapi.settings:read_only` to `FALSE` |
| `support_ticket_update_10003()` | Run demo seed (`SupportTicketSeedData::seedIfNeeded()`) |

Apply pending updates:

```bash
drush updatedb -y
```

## Optional SQL dump for reference

You may export a **reference dump** after a clean install for reviewers or offline inspection. This is **optional** and not required to run the app.

```bash
# Example: dump only support_ticket tables
drush sql:dump --tables-list=support_ticket,support_ticket_comment \
  --result-file=../database/schema-or-migrations/reference-dump.sql
```

**Do not commit** dumps that contain real credentials or production data. Add `*.sql` dumps to `.gitignore` if generated locally.

A reference dump is useful to:

- Show final column layout without reading PHP entity code
- Diff schema after entity field changes
- Restore demo data quickly in a throwaway environment (import with care)

## Adding schema changes in future work

1. Change `baseFieldDefinitions()` or entity attributes in PHP.
2. Add `support_ticket_update_10xxx()` that calls the entity update manager.
3. Document the hook in this file.
4. Run `drush updatedb` on all environments.

Never edit production tables manually outside Drupal's update system.
