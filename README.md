# Support Ticket Management System

AI Capability Exercise — **Project Option 1** (Backend-Heavy). A Drupal 11 custom module (`support_ticket`) that implements ticket and comment entities, a guarded status state machine, search/filter UI, JSON:API CRUD, and a custom transition API.

The assessment ships **only the module** in `src/support_ticket/` — not a full Drupal site. Copy it into your local Drupal 11 project's `web/modules/custom/` directory.

## Prerequisites

| Requirement | Version / notes |
|-------------|-----------------|
| Drupal | 11.x |
| PHP | 8.3+ |
| Composer | For the host Drupal site |
| Drush | Recommended (`drush en`, `drush cr`, `drush updatedb`) |
| Database | MySQL 8 or MariaDB (via Drupal's DB layer) |
| PHPUnit | Bundled with Drupal core (`vendor/bin/phpunit`) |

Optional: Docker/Lando for local stack (this assessment was validated against a Docker appserver).

## Setup (exact steps)

### 1. Copy the module into your Drupal site

From the assessment repo root:

```bash
cp -R src/support_ticket /path/to/drupal/web/modules/custom/support_ticket
```

Or sync during development:

```bash
rsync -av src/support_ticket/ /path/to/drupal/web/modules/custom/support_ticket/
```

**After every sync** (especially `support_ticket.services.yml`, `support_ticket.routing.yml`, or PHP service changes), rebuild cache:

```bash
drush cr
```

Docker:

```bash
docker exec mydrupal11site_appserver_1 bash -lc 'cd /app && vendor/bin/drush cr'
```

Skipping `drush cr` after a service definition change can cause `ArgumentCountError` on ticket pages — see [debugging-notes.md](debugging-notes.md) (Issue 2).

### 2. Configure database credentials (not in this repo)

Create `web/sites/default/settings.local.php` on your Drupal site with MySQL credentials. See [database/setup-notes.md](database/setup-notes.md) for an example. **Never commit** `settings.local.php` or `.env` files.

### 3. Install Drupal (fresh site only)

```bash
cd /path/to/drupal
composer install   # if needed
drush site:install standard --account-name=admin --account-pass=admin -y
```

### 4. Enable the module (runs seed automatically)

```bash
drush en support_ticket -y
drush cr
```

`hook_install()` will:

- Enable JSON:API write mode site-wide (`jsonapi.settings:read_only = FALSE`) — see [Known limitations](#known-limitations)
- Seed 4 demo users, 6 sample tickets (`SEED:` prefix), and comments via `SupportTicketSeedData`

### 5. Already-enabled sites (seed / schema updates only)

```bash
drush updatedb -y
drush cr
```

### 6. Open the ticket list

| Page | URL |
|------|-----|
| Ticket list (admin) | `/admin/content/support-tickets` |
| Ticket detail | `/support-ticket/{id}` |
| Add ticket | `/admin/content/support-tickets/add` |

Log in as **admin** (or a user with `support_agent` role). Seed users: `agent.alice` / `ChangeMe123!` — see [database/seed-data/README.md](database/seed-data/README.md).

**Docker example:**

```bash
docker exec mydrupal11site_appserver_1 bash -lc \
  'cd /app && vendor/bin/drush en support_ticket -y && vendor/bin/drush cr'
```

## Running tests

Tests live in `src/support_ticket/tests/` and run from the **Drupal site root** (where `vendor/` lives).

See [tests/README.md](tests/README.md) for full detail. Quick reference:

```bash
cd /path/to/drupal

# Unit (no database)
./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Unit

# Kernel (requires SIMPLETEST_DB)
SIMPLETEST_DB='mysql://USER:PASS@HOST:3306/DBNAME' \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Kernel

# Functional (requires SIMPLETEST_DB + SIMPLETEST_BASE_URL)
SIMPLETEST_DB='mysql://USER:PASS@HOST:3306/DBNAME' \
SIMPLETEST_BASE_URL='http://127.0.0.1' \
  ./vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/custom/support_ticket/tests/src/Functional
```

Recorded results: [test-results.md](test-results.md) (Unit 20 PASS, Kernel 40 PASS after fixes, Functional 1 PASS).

## API usage

Full contract: [api-contract.md](api-contract.md).

| Surface | Base path |
|---------|-----------|
| JSON:API tickets | `GET/POST/PATCH /jsonapi/ticket/ticket` |
| JSON:API comments | `GET/POST /jsonapi/ticket_comment/ticket_comment` |
| Custom transition | `POST /api/support-ticket/{id}/transition` |

**CSRF** (required for writes with cookie auth):

```bash
TOKEN=$(curl -s http://127.0.0.1/session/token)

curl -s -X POST \
  -H "Content-Type: application/json" \
  -H "X-CSRF-Token: $TOKEN" \
  -b cookies.txt -c cookies.txt \
  -d '{"to":"In Progress"}' \
  http://127.0.0.1/api/support-ticket/1/transition
```

Log in first to obtain session cookies. Transition requires `transition support ticket status` (or `administer support tickets`) and `ticket.view` access.

## Manual verification — 11 Core acceptance criteria

| # | Criterion | How to verify |
|---|-----------|---------------|
| 1 | **Create via UI** | `/admin/content/support-tickets/add` → fill title, description, priority → save. Status defaults to **Open**; success message shown; ticket appears in list. |
| 2 | **View all from DB** | `/admin/content/support-tickets` shows seeded `SEED:` tickets plus any you created. Rows show title, status, priority, assignee, updated date. |
| 3 | **Open detail** | Click a ticket title → `/support-ticket/{id}`. All fields + comment thread visible. Visit `/support-ticket/99999` → 404. |
| 4 | **Update + reassign** | Edit ticket → change title/description/priority/assigned user → save. **Updated** timestamp changes on detail page. |
| 5 | **Add comments** | On ticket detail, use **Add a comment** form → submit. Comment appears newest-first; form remains visible. |
| 6 | **Valid transitions only** | Open ticket → **Change status** → Open→In Progress succeeds. Try Open→Resolved (e.g. tamper form or API) → rejected with clear error. Test API: `POST /api/support-ticket/{id}/transition` with `{"to":"In Progress"}` vs `{"to":"Closed"}`. |
| 7 | **Search + filter** | On list page, use keyword + status filter (GET form). Combine filters; clear to see all. No matches → empty-state message (not an error). |
| 8 | **Data survives restart** | Create a ticket + comment → `drush cr` or restart Docker/DB → records still present. |
| 9 | **Backend validation** | Submit ticket with empty title on add/edit form → field errors, no save. Try invalid API transition → 422 with error message. |
| 10 | **No secrets committed** | `git grep -i password` in this repo shows only dev seed docs; no `settings.local.php` or `.env` in git. |
| 11 | **State-machine tests pass** | Run Kernel + Unit suites (see [test-results.md](test-results.md)). `TicketStateMachineTest` covers all valid transitions and representative invalid cases. |

## Repository layout

```
ai-practical-assessment/
├── src/support_ticket/          # Drupal module (the deliverable)
├── database/                    # Setup, seed, schema docs
├── tests/README.md              # How to run PHPUnit
├── api-contract.md              # HTTP API reference
├── test-results.md              # Recorded PHPUnit output
├── ai-prompts/                  # Prompt history log
├── debugging-notes.md           # Real bug write-up
├── code-review-notes.md         # AI-assisted review
└── tool-workflow.md             # Part A workflow answers
```

## Known limitations

- Functional test covers create→list→view→update→**status transition**, not inline add-comment UI (comment flow covered by Kernel tests).
- JSON:API writes are enabled site-wide on module install (intentional for assessment API demo).
- Seed users use a documented dev password (`ChangeMe123!`) — change on non-local environments.
- Ticket delete is restricted to `administer support tickets`.

## Related documentation

- [database/setup-notes.md](database/setup-notes.md) — DB layer, entity schema, seed behaviour
- [test-strategy.md](test-strategy.md) — test scope and gaps
- [tool-specific/cursor-workflow/acceptance-criteria.md](tool-specific/cursor-workflow/acceptance-criteria.md) — full checklist
