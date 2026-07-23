# Debugging

Standard entry template: **Activity** · **Prompt** · **AI response summary** · **What I accepted** · **What I changed** · **What I rejected (and why)**

---

## Entry 1 — Comment form bugs (debugging notes)

**Activity:** debugging

**Prompt (verbatim or summary):**
> **Build guide — debugging notes**
```
I hit this real issue while building: [DESCRIBE THE ACTUAL BUG + paste the error]. Help me write
debugging-notes.md for it using: Problem; How I Investigated; How AI Helped; What I Validated;
Final Fix. Base it only on what actually happened. If we fixed it in a specific commit, note the
commit hash.

LOG THIS PROMPT → ai-prompts/debugging.md
```
>
> Actual bugs reported in chat: comment form missing when comments exist ("The comment form could
> not be loaded"); after submit, stale list + form error until manual reload; duplicate-looking
> comments (separate DB rows).

**AI response summary:** Wrote `debugging-notes.md`. Root causes: lazy builder + embedded `ContentEntityForm`; form `#action` posting to canonical URL. Fix in commit `23f2134`: `TicketAddCommentForm` + `support_ticket.ticket.add_comment` route.

**What I accepted:** Accepted the fix — both comment form bugs resolved after browser verification.

**What I changed:** Asked in chat to fix the issues (multiple iterations before final fix).

**What I rejected (and why):**
- Rejected **lazy builder** (`#lazy_builder` + `#create_placeholder`) for the comment form — form did not render reliably when comments already existed.
- Rejected **embedded `ContentEntityForm`** on the ticket detail page — caused "The comment form could not be loaded" errors.
- Rejected **POST to ticket canonical URL** — after submit, comment list and form were stale until manual reload; fixed with dedicated `support_ticket.ticket.add_comment` route.

---

## Entry 2 — `ArgumentCountError` after code-review DI fix (stale cache)

**Activity:** debugging

**Prompt (verbatim or summary):**
> Ticket view/edit/add crash with:
> `ArgumentCountError: Too few arguments to function TicketCommentRenderer::__construct(), 5 passed ... 6 expected`
> User asked where fixes were made (no new files in assessment repo) and to update related `.md` files.

**AI response summary:** Code fix already in assessment repo commit `80da93b` (`@database` in `support_ticket.services.yml`). Runtime failure was stale Drupal container cache after sync without `drush cr`. Documented in `debugging-notes.md` Issue 2, `README.md`, `review-fixes.md`, `code-review-notes.md`, `database/setup-notes.md`.

**What I accepted:** `drush cr` as the fix; documentation updates in assessment repo.

**What I changed:** Updated debugging and setup docs; no additional PHP/YAML changes required.

**What I rejected (and why):** Nothing — no code revert; DI fix from code review retained.

---

## Other debugging sessions

Issue 1 (comment form) is documented above. Issue 2 (service container) is Entry 2.
