# Review Fixes — Applied Changes

User decision: **apply 1, 4, 5, 6, 8; reject 2; defer 3**

> **Commit:** `80da93b` — *docs: code review notes and fixes*

Suggested commit message:

```
fix(support_ticket): apply code review access, cache, and DI fixes

Add ticket.view entity access on transition routes and API view check;
align comment renderer permissions with entity handler; add user.permissions
cache contexts on list builders; inject database into comment renderer;
remove dead TicketStatusForm::form() stub.
```

---

## Fix 1 — Entity access on transition routes and API

**What:** Added `_entity_access: 'ticket.view'` to `entity.ticket.transition` and `support_ticket.api.transition`. API controller returns 403 when the current user cannot view the ticket.

**Why:** Permission-only route checks allowed users with `transition support ticket status` but without `view support tickets` to act on tickets by ID and receive full ticket JSON from the API.

**Files:**
- `src/support_ticket/support_ticket.routing.yml`
- `src/support_ticket/src/Controller/TicketTransitionApiController.php`

---

## Fix 4 — Align comment view permissions

**What:** Removed `view support tickets` from `TicketCommentRenderer::canViewComments()`. Comment thread visibility now matches `TicketCommentAccessControlHandler` (`view support ticket comments` or administer).

**Why:** Users with ticket view but not comment view could see comments on the detail page while being denied elsewhere — inconsistent and broader than entity access.

**Files:**
- `src/support_ticket/src/Service/TicketCommentRenderer.php`
- `src/support_ticket/tests/src/Kernel/TicketCommentRendererTest.php` (new test)

---

## Fix 5 — List builder cache contexts

**What:** Added `user.permissions` to `#cache['contexts']` on `TicketListBuilder::render()` and `TicketCommentListBuilder::render()`.

**Why:** Permission-gated “Add ticket” / “Add comment” links could be cached for the wrong user under Dynamic Page Cache.

**Files:**
- `src/support_ticket/src/Entity/TicketListBuilder.php`
- `src/support_ticket/src/Entity/TicketCommentListBuilder.php`

---

## Fix 6 — Inject database into comment renderer

**What:** Replaced `\Drupal::database()` with injected `@database` (`Drupal\Core\Database\Connection`) in `TicketCommentRenderer`.

**Why:** Services should use dependency injection; static calls in service classes are harder to test and violate Drupal service patterns.

**Files:**
- `src/support_ticket/src/Service/TicketCommentRenderer.php`
- `src/support_ticket/support_ticket.services.yml`

**Troubleshooting:** If ticket view/edit/add throws `ArgumentCountError: Too few arguments to function TicketCommentRenderer::__construct(), 5 passed ... 6 expected`, the PHP and YAML in the repo are usually correct — run **`drush cr`** on the Drupal site after syncing. See [debugging-notes.md](debugging-notes.md) Issue 2.

## Fix 8 — Remove empty `TicketStatusForm::form()`

**What:** Deleted the no-op `form()` method; `buildForm()` remains the sole form builder.

**Why:** Dead code left from an earlier refactor; confusing for maintainers.

**Files:**
- `src/support_ticket/src/Form/TicketStatusForm.php`

---

## Not applied (for reference)

| # | Item | Status |
|---|------|--------|
| 2 | JSON:API site-wide write enablement | **Rejected** — intentional for assessment API |
| 3 | Hardcoded seed password | **Deferred** — local dev only for now |
| 7, 9–12 | API update access, markup, exception catch, etc. | **Open** — out of scope for this pass |
