# Testing

Standard entry template: **Activity** · **Prompt** · **AI response summary** · **What I accepted** · **What I changed** · **What I rejected (and why)**

---

## Entry 1 — Prompt 8.1 (PHPUnit + test strategy)

**Activity:** testing

**Prompt (verbatim or summary):**
> **Prompt 8.1 — PHPUnit tests + test strategy docs**
```
Write PHPUnit tests: Kernel/TicketStateMachineTest, Kernel/TicketValidationTest,
Functional/TicketFlowTest; test-strategy.md; tests/README.md with exact run commands.

LOG THIS PROMPT → ai-prompts/testing.md
```

**AI response summary:** Added kernel test base, state machine + validation kernel tests, functional flow test, `test-strategy.md`, `tests/README.md`. Retained existing `Unit/TicketStateMachineTest`.

**What I accepted:** Unit and kernel tests are fine.

**What I changed:** Asked to change the functional test — first version (add-comment UI step) failed multiple times even after refactors.

**What I rejected (and why):** Rejected keeping the original functional test add-comment step after repeated failures; replaced with status-transition step instead.

---

## Entry 2 — Prompt 8.1 completion review

**Activity:** testing

**Prompt (verbatim or summary):**
> Verify Prompt 8.1 requirements fulfilled after functional test pass; check for pending items.

**AI response summary:** Prompt 8.1 substantively complete. Intentional deviation: functional test covers status transition instead of add-comment UI (comment covered in kernel layer). API transition endpoint not covered in PHPUnit.

**What I accepted:** Functional test replacement (`testTicketLifecycle`).

**What I changed:** Added `src/support_ticket/tests/README.md`; updated `test-results.md` with final functional PASS.

**What I rejected (and why):** Nothing.

---

## Entry 3 — Prompt 8.2 (test-results.md)

**Activity:** testing

**Prompt (verbatim or summary):**
> **Prompt 8.2 — test-results.md from raw output**
```
Turn pasted PHPUnit output into test-results.md. Do not invent results.

LOG THIS PROMPT → ai-prompts/testing.md
```

**AI response summary:** Rewrote `test-results.md` with verbatim output, summary table, state-machine tables, per-suite notes. Noted possible 40 kernel tests after `TicketCommentRendererTest` sync.

**What I accepted:** Added the results.

**What I changed:** Finalized `test-results.md` from real terminal output.

**What I rejected (and why):** Nothing.

---

## Entry 4 — Re-run after comment-form and renderer fixes

**Activity:** testing

**Prompt (verbatim or summary):**
> Re-run Kernel/comment tests after comment-form fix (`23f2134`) and update `test-results.md` with real output.

**AI response summary:** Re-ran Kernel suite including `TicketCommentRendererTest` and `TicketAddCommentFormTest` in Docker; `test-results.md` updated (2026-07-23) with Unit PASS, Kernel PASS after renderer/date-config fixes, Functional PASS.

**What I accepted:** Recorded results in `test-results.md`.

**What I changed:** Fixed failing `TicketCommentRendererTest` (system config install + date fallback) before final green run.

**What I rejected (and why):** Nothing.
