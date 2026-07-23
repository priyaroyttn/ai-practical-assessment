# Code Review

Standard entry template: **Activity** · **Prompt** · **AI response summary** · **What I accepted** · **What I changed** · **What I rejected (and why)**

---

## Entry 1 — Initial module review (findings list)

**Activity:** code review

**Prompt (verbatim or summary):**
> **Build guide — module review**
```
Review the support_ticket module for correctness, Drupal 11 best practices, security (no raw
SQL, access checks on routes/entities, no secrets), and state-machine completeness. Produce a
prioritised list of findings. Then I'll decide which to apply.
```

**AI response summary:** Produced prioritised findings (P1–P4): transition route access, JSON:API site-wide write, seed password, comment permission mismatch, list cache contexts, `\Drupal::database()` in service, and others.

**What I accepted:** Accepted P1 and improvements (reviewed findings list).

**What I changed:** Nothing at this stage (review only).

**What I rejected (and why):** Nothing at review-only stage — deferred apply/reject/defer decisions to Entry 2 after reading the full findings list.

---

## Entry 2 — Apply selected fixes

**Activity:** code review

**Prompt (verbatim or summary):**
> ```
> “apply 1, 4, 5, 6, 8; reject 2; defer 3”
> ```
> Then:
```
Write code-review-notes.md and review-fixes.md for findings we actually acted on.

LOG THIS PROMPT → ai-prompts/code-review.md
```

**AI response summary:** Applied #1 (entity access on transition routes + API view check), #4 (comment permission alignment), #5 (cache contexts), #6 (inject `@database`), #8 (remove empty `form()`). Wrote `code-review-notes.md` and `review-fixes.md`.

**What I accepted:** Apply 1, 4, 5, 6, 8; reject 2; defer 3.

**What I changed:** Nothing beyond the selected findings.

**What I rejected (and why):**
- **#2 (JSON:API `read_only = FALSE` site-wide)** — Intentional for assessment API demo; entity access still gates writes.
- **#3 (hardcoded seed password)** — Deferred; acceptable for local dev with documentation.
- **Other open findings (#7, #9–#12)** — Not in apply set; left for future if needed.

**Commit:** `80da93b` — *docs: code review notes and fixes* (includes code changes for findings #1, #4, #5, #6, #8 plus `code-review-notes.md` and `review-fixes.md`).
