# Setup Notes — Support Ticket System

## Database choice

This project uses **Drupal's database abstraction layer** backed by **MySQL 8** (MariaDB is also compatible). Drupal issues all queries through its DB API and entity storage — there is no custom raw-SQL data layer in the `support_ticket` module.

| Layer | Technology |
|-------|------------|
| CMS / ORM | Drupal 11 entity + Field API |
| Driver | `mysql` (PDO) via Drupal core |
| Typical local DB | MySQL 8.0 in Docker / Lando |

## Entity schema (“migration”)

Custom entities are defined in PHP (`Ticket`, `TicketComment`) with `#[ContentEntityType]` attributes. **No hand-written SQL migration files are required.**

When the `support_ticket` module is **enabled**:

1. Drupal reads each entity's `baseFieldDefinitions()`.
2. Core creates (or updates) storage tables automatically:
   - `support_ticket` — tickets
   - `support_ticket_comment` — comments
3. Supporting field tables are created as needed by the Field API.

For sites that enabled the module **before** `TicketComment` existed, update hook `support_ticket_update_10001()` installs the comment entity schema via `entityDefinitionUpdateManager()->installEntityType()`.

**This entity-driven install is our schema migration strategy** — document changes with update hooks in `support_ticket.install`, not ad-hoc SQL.

## Seed data on install

`hook_install()` calls `SupportTicketSeedData::seedIfNeeded()` after enabling JSON:API writes. The seed:

- Creates **4 demo users** (if missing) with the `support_agent` role
- Creates **6 sample tickets** (titles prefixed `SEED:`) across all statuses and several priorities
- Adds **comments** on most tickets (2 each on several tickets)

**Idempotency guards:**

- Drupal `state` key `support_ticket.seed_complete`
- Skips if any ticket title already starts with `SEED:`
- Skips user creation when a username already exists

Sites that enabled the module before seeding was added can run **`support_ticket_update_10003()`** via `/update.php` or Drush.

See [seed-data/README.md](seed-data/README.md) for the full inventory.

## Environment / credentials

**Never commit database credentials.** Local connection settings belong in:

```
web/sites/default/settings.local.php
```

Example (adjust host/port for your stack):

```php
$databases['default']['default'] = [
  'database' => 'd11site',
  'username' => 'drupal',
  'password' => 'drupal',
  'host' => 'database',
  'port' => '3306',
  'driver' => 'mysql',
  'prefix' => '',
  'collation' => 'utf8mb4_general_ci',
];
```

Add to `settings.php` (only if not already present):

```php
if (file_exists($app_root . '/' . $site_path . '/settings.local.php')) {
  include $app_root . '/' . $site_path . '/settings.local.php';
}
```

Ensure `settings.local.php` is listed in `.gitignore`.

## Local run steps

Assumes a Drupal 11 site with Composer and the module copied/symlinked to `web/modules/custom/support_ticket`.

### 1. Install dependencies (if needed)

```bash
composer install
```

### 2. Configure database

Create `web/sites/default/settings.local.php` with your MySQL credentials (see above).

### 3. Install Drupal (fresh site only)

```bash
drush site:install standard --account-name=admin --account-pass=admin -y
```

### 4. Enable the module

```bash
drush en support_ticket -y
drush cr
```

`hook_install()` runs automatically: JSON:API writes enabled + seed data created.

### 5. Already-enabled sites (seed only)

```bash
drush updatedb -y
drush cr
```

Runs `support_ticket_update_10003()` if not yet applied.

### 6. Verify

| Check | URL / command |
|-------|----------------|
| Ticket list | `/admin/content/support-tickets` |
| Sample ticket | `/support-ticket/{id}` (pick a `SEED:` ticket) |
| Log in as seed user | `agent.alice` / see [seed-data/README.md](seed-data/README.md) |

### Docker example (this assessment)

```bash
docker exec mydrupal11site_appserver_1 bash -lc \
  'cd /app && vendor/bin/drush updatedb -y && vendor/bin/drush cr'
```

## Syncing from the assessment repo

Module source of truth: `ai-practical-assessment/src/support_ticket/`.

Copy into your Drupal site (example paths):

```bash
rsync -av /path/to/ai-practical-assessment/src/support_ticket/ \
  /path/to/drupal/web/modules/custom/support_ticket/

docker exec mydrupal11site_appserver_1 bash -lc 'cd /app && vendor/bin/drush cr'
```

Always run **`drush cr`** after syncing `support_ticket.services.yml`, routing, or service class changes.

## Troubleshooting

### `ArgumentCountError` on `TicketCommentRenderer::__construct()` (5 passed, 6 expected)

**Symptom:** White screen / dblog error on ticket view, edit, or add after pulling code-review fix #6.

**Cause:** Drupal's compiled service container is stale; `support_ticket.services.yml` now passes `@database` as a sixth argument but cache was not rebuilt.

**Fix:** `drush cr` (no code change in the assessment repo if already at commit `80da93b` or later).

See [debugging-notes.md](../debugging-notes.md) Issue 2.

## Related docs

- [schema-or-migrations/README.md](schema-or-migrations/README.md) — entity schema details and optional SQL dump
- [seed-data/README.md](seed-data/README.md) — seeded users, tickets, comments
