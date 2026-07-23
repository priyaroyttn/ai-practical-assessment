# Code Review

---

**Activity:** code review (initial findings)
**Prompt (verbatim or summary):**
> **Build guide — module review**
```
Review the support_ticket module for correctness, Drupal 11 best practices, security (no raw
SQL, access checks on routes/entities, no secrets), and state-machine completeness. Produce a
prioritised list of findings. Then I'll decide which to apply.
```

**AI response summary:** Produced prioritised review findings across security/access, caching, architecture, state machine completeness, and Drupal 11 practices. Awaiting user decision on which findings to apply before writing `code-review-notes.md` and `review-fixes.md`.
**What I accepted:** *"Accepted P1 and improvements"*
**What I changed:** *rejected unneccessary changes*

---

**Activity:** code review (apply selected fixes + documentation)
**Prompt (verbatim or summary):**
> ```
> “apply 1, 4, 5, 6, 8; reject 2; defer 3”
> ```
> Then (build guide follow-up):
```
Write code-review-notes.md (AI-Assisted Review Summary; My Review Observations; Changes Made
After Review; Suggestions Rejected and why) and review-fixes.md (each fix: what, why, commit).
Use only the findings we actually acted on.

LOG THIS PROMPT → ai-prompts/code-review.md
```

**AI response summary:** Applied findings #1 (entity access on transition routes + API view check), #4 (comment permission alignment + kernel test), #5 (user.permissions cache on list builders), #6 (inject @database into comment renderer), #8 (remove empty TicketStatusForm::form()). Rejected #2 (JSON:API read_only — intentional for assessment). Deferred #3 (seed password). Wrote `code-review-notes.md` and `review-fixes.md`.
**What I accepted:** "apply 1, 4, 5, 6, 8; reject 2; defer 3"
**What I changed:** Nothing beyond the selected findings.
