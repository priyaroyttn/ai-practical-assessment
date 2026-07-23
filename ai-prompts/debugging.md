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

## Other debugging sessions

No other distinct debugging sessions were logged beyond the ticket comment form issues above.
