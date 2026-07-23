# Code Review Notes — `support_ticket` module

## AI-Assisted Review Summary

A structured review of the `support_ticket` Drupal 11 module covered correctness, security (raw SQL, route/entity access, secrets), Drupal best practices, and state-machine completeness. The state machine was found **complete** and well tested. No raw SQL data access was found.

Fifteen findings were prioritised (P1–P4). The user applied **five** fixes, **rejected one**, and **deferred one**. Remaining findings were left open for a future pass.

---

## My Review Observations

| # | Finding | Decision | Rationale |
|---|---------|----------|-----------|
| 1 | Transition routes missing `_entity_access: ticket.view`; API lacked view check | **Applied** | Prevents transitioning or reading ticket JSON for tickets the user cannot view |
| 2 | Site-wide JSON:API `read_only = FALSE` on install | **Rejected** | Intentional for assessment API demo; access still gated per entity |
| 3 | Hardcoded seed password `ChangeMe123!` | **Deferred** | Acceptable for local dev; revisit before any shared/staging deploy |
| 4 | Comment renderer allowed `view support tickets` without `view support ticket comments` | **Applied** | Aligns UI with `TicketCommentAccessControlHandler` |
| 5 | List builders missing `user.permissions` cache context | **Applied** | Prevents stale permission-gated buttons under Dynamic Page Cache |
| 6 | `\Drupal::database()` static call in `TicketCommentRenderer` | **Applied** | Proper DI via `@database` |
| 7 | API transition without `ticket.update` access | **Open** | Transition-without-edit may be by design; not in applied set |
| 8 | Empty `TicketStatusForm::form()` stub | **Applied** | Dead code removal |
| 9–12 | Markup, broad exception catch, presave duplication, delete forbidden | **Open** | Low priority; acceptable for assessment scope |

---

## Changes Made After Review

1. **`support_ticket.routing.yml`** — Added `_entity_access: 'ticket.view'` to `entity.ticket.transition` and `support_ticket.api.transition`.

2. **`TicketTransitionApiController.php`** — Returns HTTP 403 when `$ticket->access('view')` is denied before processing the JSON body.

3. **`TicketCommentRenderer.php`** — `canViewComments()` now requires `view support ticket comments` (or administer); injected `Connection` replaces `\Drupal::database()`.

4. **`support_ticket.services.yml`** — Added `@database` argument to `support_ticket.comment_renderer`. **Requires `drush cr`** on the Drupal site after deploy or sync (see `debugging-notes.md` Issue 2).

5. **`TicketListBuilder.php`** — Added `user.permissions` to render cache contexts.

6. **`TicketCommentListBuilder.php`** — Added `user.permissions` cache context on the list build.

7. **`TicketStatusForm.php`** — Removed empty `form()` override.

8. **`TicketCommentRendererTest.php`** — Added `testCommentRendererRequiresCommentViewPermission()` to lock in finding #4.

---

## Suggestions Rejected and Why

### #2 — Remove site-wide JSON:API write enablement

**Rejected.** The module depends on JSON:API and documents entity CRUD via the API as part of the assessment. Setting `jsonapi.settings:read_only = FALSE` on install is a deliberate enabler for that demo surface. Entity access handlers and permissions still gate writes. Removing it would break documented API workflows without a separate admin setup step.

### Deferred (not rejected)

### #3 — Hardcoded seed password

**Deferred**, not rejected. The password is documented as local-dev-only in `SupportTicketSeedData` and setup notes. A production guard (env flag, random password, or post-install rotation checklist) can be added later without blocking the assessment deliverable.
