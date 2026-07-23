# Design

Standard entry template: **Activity** · **Prompt** · **AI response summary** · **What I accepted** · **What I changed** · **What I rejected (and why)**

---

## Entry 1 — Prompt 1.4 (design, API contract, data model, UI flow)

**Activity:** design

**Prompt (verbatim or summary):**
> **Prompt 1.4 — design, API contract, data model, UI flow**
```
Write four files:
- design-notes.md
- data-model.md
- api-contract.md
- ui-flow.md
(See full prompt for required sections.)

LOG THIS PROMPT → ai-prompts/design.md
```

**AI response summary:** Wrote `design-notes.md` (architecture, frontend/backend/DB design, validation/error strategies, core User decision + SupportUser stretch, link to test-strategy). Wrote `data-model.md` (ER diagram, Ticket/Comment/User fields, enums, transitions, relationships). Wrote `api-contract.md` (7 endpoints with method, path, request/response JSON, validation, errors). Wrote `ui-flow.md` (navigation diagram, per-screen flows and UI states).

**What I accepted:** Accepted design documents.

**What I changed:** Nothing.

**What I rejected (and why):** Nothing. (SupportUser custom entity was recorded as a stretch goal only, not implemented or rejected.)
