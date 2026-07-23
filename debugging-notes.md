# Debugging Notes

This file records real issues encountered during the assessment and how they were resolved.

---

# Issue 1 — Ticket comment form on detail page

## Problem

Two related bugs appeared on the ticket canonical (detail) page after adding comments:

### Bug A — Form missing when comments already exist

On `/support-ticket/{id}`, existing comments rendered correctly, but the add-comment form was absent and the page showed:

> The comment form could not be loaded. Please try again later.

The form had worked when there were zero comments.

### Bug B — Stale page immediately after submit (fixed only after manual reload)

After submitting a new comment:

- The comment **was saved** to the database (confirmed after a full page reload).
- The redirect response still showed the **old** comment list (missing the comment just added).
- The form error message appeared again: *"The comment form could not be loaded."*
- A manual browser refresh showed the new comment **and** a working add-comment form.

Example observed on ticket "test ticket 2": after submit, comments stopped at `01:28`; after reload, the `01:31` comment appeared with the form below.

### Red herring — "duplicate" comments

Two comments with identical text (`js fixes deployed on QA`) but different timestamps (`01:14` and `01:18`) looked like a rendering bug. Investigation showed they were **two separate `ticket_comment` records** in the database (likely from double-submit during earlier testing), not duplicate output from the renderer.

---

## How I Investigated

1. **Reproduced in the browser** on the local Drupal 11 site (`my_sited11_name_dir`), comparing behaviour immediately after form submit vs after hard refresh.

2. **Traced the error string** to `TicketCommentRenderer::build()` — the message is emitted only when `buildCommentForm()` throws inside a `try/catch` block.

3. **Reviewed the render pipeline:**
   - `TicketViewBuilder::view()` calls `TicketCommentRenderer::build($entity, TRUE)`.
   - Comments load via entity query on `ticket_id`.
   - The add-comment UI was initially built with `#lazy_builder` and later with `entity.form_builder->getForm()` on a `TicketComment` entity.

4. **Compared POST vs GET behaviour:** Bug B only happened on the POST-redirect response, not on a clean GET. That pointed away from pure cache invalidation and toward **form submission conflicting with entity view rendering in the same request**.

5. **Inspected `TicketAddCommentForm`:** The embedded form's `#action` was set to the ticket **canonical URL**. On submit, Drupal processed the POST against the entity view route while simultaneously trying to rebuild the embedded form inside that view — a known fragile pattern in Drupal.

6. **Ran kernel tests** (`TicketCommentRendererTest`, `TicketAddCommentFormTest`) inside Docker to confirm the renderer outputs the form and that programmatic submission persists comments without the "could not be loaded" error.

7. **Checked cache invalidation** in `support_ticket.module` (`support_ticket_invalidate_ticket_comment_cache()` on comment insert/update/delete). Tags were correct; the stale list on redirect was a symptom of the broken POST response, not missing invalidation on reload.

---

## How AI Helped

- Located the exact `try/catch` that produced the user-facing error and mapped the render chain from `TicketViewBuilder` → `TicketCommentRenderer` → form build.
- Identified that `#lazy_builder` with `#create_placeholder` often renders empty without Big Pipe (explaining missing form on pages with existing comments).
- Replaced the embedded `ContentEntityForm` with a dedicated `FormBase` (`TicketAddCommentForm`) — the standard pattern for inline forms on entity pages.
- Diagnosed Bug B as a **POST target mismatch**: form embedded on canonical view but posting back to the same URL, causing Form API and entity view to collide on the redirect response.
- Added a dedicated route `support_ticket.ticket.add_comment` (`/support-ticket/{ticket}/comments/add`), matching the existing pattern used by `TicketStatusForm` on `/transition`.
- Added kernel tests to lock in renderer output and form submission behaviour.

---

## What I Validated

| Check | Result |
|-------|--------|
| `TicketCommentRendererTest` (3 tests) — comments render, form HTML present, HTML filtered | **PASS** |
| `TicketAddCommentFormTest` — programmatic submit saves comment; renderer rebuild shows comment + form | **PASS** |
| Manual UI — add comment with existing comments on page | Form visible below list |
| Manual UI — submit comment | New comment appears immediately; form remains; no error message |
| Manual UI — hard refresh | Same state (no regression) |
| Form `action` attribute in browser devtools | Points to `/support-ticket/{id}/comments/add`, not canonical URL |
| `drush cr` after syncing module to live site | Required after routing/service changes |

Functional test `TicketFlowTest` intentionally does **not** cover the inline comment UI (replaced with status transition after earlier flakiness); comment behaviour is covered by kernel tests and manual QA.

---

## Final Fix

**Commit:** `23f2134` — *main: record test results* (includes comment form fixes and kernel tests).

### Changes

1. **`TicketAddCommentForm.php` (new)** — `FormBase` for inline comments; validates via `TicketComment` entity constraints; redirects to canonical ticket with `#support-ticket-comments-heading` fragment.

2. **`support_ticket.routing.yml`** — new route:
   ```yaml
   support_ticket.ticket.add_comment:
     path: '/support-ticket/{ticket}/comments/add'
     defaults:
       _form: 'Drupal\support_ticket\Form\TicketAddCommentForm'
   ```

3. **`TicketAddCommentForm::buildForm()`** — `#action` posts to the dedicated route, not `entity.ticket.canonical`.

4. **`TicketCommentRenderer.php`** — removed lazy builder; builds form synchronously via `@form_builder` and `TicketAddCommentForm::class`.

5. **`support_ticket.services.yml`** — renderer uses `@form_builder` (not `@entity.form_builder`).

6. **Tests** — `TicketCommentRendererTest.php`, `TicketAddCommentFormTest.php`.

### Key lesson

**Do not POST an embedded Form API form to the same URL that renders an entity view containing that form.** Either use a dedicated form route for the POST (chosen here, same as status transition) or AJAX. Embedding `ContentEntityForm` or using lazy builders on entity canonical pages caused additional failures.

### Deploy steps used locally

```bash
rsync -av /Users/priyaroy/ai-practical-assessment/src/support_ticket/ \
  /Users/priyaroy/my_sited11_name_dir/web/modules/custom/support_ticket/

docker exec mydrupal11site_appserver_1 bash -lc 'cd /app && vendor/bin/drush cr'
```

---

# Issue 2 — `ArgumentCountError` on ticket view / edit / add (stale service container)

## Problem

After syncing code-review fix **#6** (inject `@database` into `TicketCommentRenderer`), ticket pages crashed:

```
ArgumentCountError: Too few arguments to function
Drupal\support_ticket\Service\TicketCommentRenderer::__construct(),
5 passed ... and exactly 6 expected
```

Affected routes included:

- `/support-ticket/{id}` (view)
- `/support-ticket/{id}/edit` (edit)
- `/admin/content/support-tickets/add` (add — via `TicketForm` embedding read-only comments)

Logged in Drupal dblog (e.g. event 89).

## How I Investigated

1. Confirmed `TicketCommentRenderer::__construct()` expects **6** arguments (including `Connection $database`) in `src/support_ticket/src/Service/TicketCommentRenderer.php`.
2. Confirmed `support_ticket.services.yml` in the assessment repo **already lists** six arguments, ending with `@database` (commit `80da93b`).
3. Compared assessment repo (`ai-practical-assessment/src/support_ticket/`) with the running site (`web/modules/custom/support_ticket/` in Docker `/app`) — YAML and PHP were in sync.
4. Concluded Drupal was still using a **compiled service container** built before `@database` was added to `support_ticket.comment_renderer`.

## How AI Helped

- Mapped the error to a constructor/DI mismatch, not missing PHP in the repo.
- Verified files on disk vs container; identified cache rebuild as the fix (no additional code change required).

## What I Validated

| Check | Result |
|-------|--------|
| `support_ticket.services.yml` includes `@database` as 6th argument | **Yes** (assessment repo + Docker `/app`) |
| `drush cr` after sync | **Fixes** — `drush php:eval` loads `support_ticket.comment_renderer` without error |
| Ticket view / edit / add in browser | **Works** after cache rebuild |

## Final Fix

**No new code commit required** — fix was already in **`80da93b`** (`support_ticket.services.yml` + `TicketCommentRenderer.php`).

**Runtime fix:** rebuild Drupal's container cache after syncing module files:

```bash
# Sync assessment module → local Drupal site (if not already done)
rsync -av /path/to/ai-practical-assessment/src/support_ticket/ \
  /path/to/drupal/web/modules/custom/support_ticket/

# Required whenever services.yml or service constructors change
docker exec mydrupal11site_appserver_1 bash -lc 'cd /app && vendor/bin/drush cr'
```

### Key lesson

When a service class gains constructor dependencies, update **`support_ticket.services.yml`** in the assessment repo **and** run **`drush cr`** on the Drupal site. Syncing PHP without rebuilding cache leaves the old compiled container (wrong argument count).

### Where the code lives

| Location | Role |
|----------|------|
| `ai-practical-assessment/src/support_ticket/` | **Source of truth** (assessment repo) |
| `my_sited11_name_dir/web/modules/custom/support_ticket/` | Local Drupal site copy (rsync target) |
| Docker `/app/web/modules/custom/support_ticket/` | Runtime copy used by `http://127.0.0.1:51415` |
