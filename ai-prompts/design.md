# Design

---

**Activity:** design
**Prompt (verbatim or summary):**
> **Prompt 1.4 — design, API contract, data model, UI flow**
```
Write four files:
- design-notes.md: Architecture Overview (Drupal custom module = backend + UI; DB = Drupal's
  database layer); Frontend Design (Drupal controllers/forms + Twig, with loading/empty/error/
  success states); Backend Design (custom content entities, state-machine service, controllers,
  JSON:API/REST); Database Design (entity base fields -> auto schema; hook_install seed);
  Validation Strategy; Error Handling Strategy; link to test-strategy.md. Explicitly record the
  decision to reference Drupal core users for createdBy/assignedTo and the SupportUser
  alternative as Stretch.
- data-model.md: fields, types, required/optional, and relationships for Ticket, Comment, and
  the referenced core User; include the state enum and allowed transitions.
- api-contract.md: for each endpoint (list, detail, create, update, transition-status,
  add-comment, search+filter) give Method, Path, Purpose, Request JSON, Response JSON,
  Validation Rules, Error Responses. Use Drupal JSON:API paths where applicable plus any custom
  routes for status transitions.
- ui-flow.md: the screen/flow map (list -> detail -> edit/transition/comment) and how each
  UI state (loading/empty/success/error, invalid-transition error) is shown.

LOG THIS PROMPT → ai-prompts/design.md
```

**AI response summary:** Wrote `design-notes.md` (architecture, frontend/backend/DB design, validation/error strategies, core User decision + SupportUser stretch, link to test-strategy). Wrote `data-model.md` (ER diagram, Ticket/Comment/User fields, enums, transitions, relationships). Wrote `api-contract.md` (7 endpoints with method, path, request/response JSON, validation, errors). Wrote `ui-flow.md` (navigation diagram, per-screen flows and UI states).
**What I accepted:** "Accepted design documents"
**What I changed:** " Accepted All"
