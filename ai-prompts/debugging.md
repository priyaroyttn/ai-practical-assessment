# Debugging

---

**Activity:** debugging
**Prompt (verbatim or summary):**
> **Build guide Prompt — debugging notes**
```
I hit this real issue while building: [DESCRIBE THE ACTUAL BUG + paste the error]. Help me write
debugging-notes.md for it using: Problem; How I Investigated; How AI Helped; What I Validated;
Final Fix. Base it only on what actually happened. If we fixed it in a specific commit, note the
commit hash.

LOG THIS PROMPT → ai-prompts/debugging.md
```

**AI response summary:** Wrote `debugging-notes.md` documenting the ticket comment form bugs on the detail page: (A) form missing / "The comment form could not be loaded" when comments already existed — caused by lazy builder and embedded `ContentEntityForm`; (B) after submit, stale comment list and form error until manual reload — caused by form `#action` posting to the ticket canonical URL while the entity view tried to rebuild the embedded form in the same request. Noted duplicate-looking comments were separate DB records, not a render bug. Documented investigation steps, kernel test validation, and final fix in commit `23f2134` (dedicated `TicketAddCommentForm` + `support_ticket.ticket.add_comment` route, synchronous form build in `TicketCommentRenderer`).
**What I accepted:** *"there are 2 bugs on the page , I have accepted the fix as it's working fine*
**What I changed:** * "Asked in the chat to fix the issues"*
