# Planning
**Activity:** implementation
**Prompt (verbatim or summary):**
> **Prompt 0.1 — scaffold the whole repo**
```
You are setting up the repository for an AI capability assessment (Project Option 1:
Backend-Heavy Support Ticket Management System), built as a Drupal 11 custom module.

Create the following in the current folder (repo root), creating every file and folder
yourself. Do NOT write application code yet — only structure and placeholders.

1. .gitignore with: OS/editor junk, settings.local.php, *.sql, .env and .env.*, and ignore
   web/ and vendor/ (we ship only the module, never a full Drupal site or secrets).
2. .cursorrules with the project rules I will paste next — for now create it empty with a
   single comment line "# rules to be filled by Prompt 0.2".
3. Empty (with a top H1 heading only) markdown files at repo root:
   README.md, candidate-info.md, tool-workflow.md, requirements-analysis.md,
   acceptance-criteria.md, implementation-plan.md, design-notes.md, api-contract.md,
   data-model.md, ui-flow.md, test-strategy.md, test-results.md, debugging-notes.md,
   code-review-notes.md, review-fixes.md, pr-description.md, reflection.md,
   final-ai-usage-summary.md
4. Folders with placeholder README.md files:
   src/ (empty for now), tests/README.md,
   database/schema-or-migrations/README.md, database/seed-data/README.md,
   database/setup-notes.md,
   ai-prompts/ with planning.md, design.md, implementation.md, testing.md,
   debugging.md, code-review.md, documentation.md (each with an H1 heading),
   tool-specific/cursor-workflow/ with project-context.md, spec.md, tasks.md,
   acceptance-criteria.md, cursor-rules-or-instructions.md (each with an H1 heading).

List every file you created.
```

**AI response summary:** <1–3 lines: what files it created/changed, what it did>
**What I accepted:** "I accepted All Root markdown (H1 heading only) files and  folders created"
**What I changed:** "Nothing"

---

**Activity:** planning
**Prompt (verbatim or summary):**
> **Prompt 0.2 — write persistent context (.cursorrules + project-context + spec)**
```
Fill in three files with our persistent project context so all future work is spec-driven.

1. .cursorrules — write the full project rules: stack is Drupal 11 custom module
   `support_ticket` at src/support_ticket/, PHP 8.3+, no deprecated APIs; Ticket and Comment
   are custom content entities in code; seeded User uses Drupal core user entity via
   hook_install; no user-management UI. Include the exact ticket state machine
   (Open->In Progress; In Progress->Resolved; Resolved->Closed; Open->Cancelled;
   In Progress->Cancelled) enforced server-side and rejected clearly in the UI; backend
   validation of required fields; data must persist across restarts; no secrets in repo.
   Include engineering standards (Drupal coding standards, dependency injection, thin
   controllers, state-machine logic in a service, integration tests for transitions) and a
   working agreement (Cursor creates all files; small reviewable changes; on "LOG THIS PROMPT"
   append a structured entry to the named ai-prompts file).
2. tool-specific/cursor-workflow/cursor-rules-or-instructions.md — mirror the same rules and
   add a short note on how these rules enforce standards across the project.
3. tool-specific/cursor-workflow/project-context.md — 1 page: what the system is, the entities,
   the state machine, the tech approach (custom module, JSON:API/REST + Drupal-rendered UI),
   and how the repo maps to a running Drupal 11 site.

LOG THIS PROMPT → ai-prompts/planning.md
```

**AI response summary:** Filled `.cursorrules` with full project rules (stack, entities, state machine, engineering standards, working agreement). Mirrored rules into `cursor-rules-or-instructions.md` with a standards-enforcement note. Wrote one-page `project-context.md` covering system overview, entities, state machine, tech approach, and repo-to-site mapping.
**What I accepted:** "filled rule files with the assignment requirements"
**What I changed:** "I made changes in .cursorriules file in Working agreement section"

---

**Activity:** planning
**Prompt (verbatim or summary):**
> **Prompt 1.1 — requirement analysis**
```
Write requirements-analysis.md for Project Option 1 (Support Ticket Management System) built
as a Drupal 11 custom module. Use these sections: Selected Project Option; My Understanding
(in plain words); Functional Requirements (map each Core feature: create/list/detail/update/
reassign/status-transition/comment/search+status-filter/persistence/validation/UI error states);
Non-Functional Requirements (persistence, validation-in-backend, security/no-secrets,
maintainability, testability); Assumptions (incl. WHY Drupal 11 is a valid Backend-Heavy choice
even though the brief lists React/Node/Java/Python as examples, and WHY the seeded User reuses
Drupal core users); Clarifications (questions I'd ask a product owner); Edge Cases (invalid
state transitions, missing required fields, commenting on a closed/cancelled ticket, empty
search, reassigning to a non-existent user).

LOG THIS PROMPT → ai-prompts/planning.md
```

**AI response summary:** Wrote full `requirements-analysis.md` with all requested sections: plain-language understanding, 11 mapped functional requirements, non-functional requirements, Drupal 11 and core-user assumptions, 10 PO clarification questions, and edge-case tables for invalid transitions, validation failures, comments on closed tickets, empty search, and bad user references.
**What I accepted:** "added requirements-analysis.md for full requirements"
**What I changed:** "Accepted All"

---

**Activity:** planning
**Prompt (verbatim or summary):**
> **Prompt 1.2 — acceptance criteria (checklist)**
```
Write acceptance-criteria.md as GitHub-style checkboxes grouped under: Core, Validation,
Error Handling, Testing, Documentation. The Core section must include the 11 Core acceptance
criteria for Option 1 (create via UI; view all from DB; open detail; update fields + reassign;
add comments; status changes only via valid transitions and invalid rejected; keyword search +
status filter; data survives restart; backend validation prevents invalid records; no secrets
committed; state-machine integration tests pass). Also copy this file's content into
tool-specific/cursor-workflow/acceptance-criteria.md.

LOG THIS PROMPT → ai-prompts/planning.md
```

**AI response summary:** Wrote `acceptance-criteria.md` with GitHub-style checkboxes in five groups (Core with all 11 required criteria, plus Validation, Error Handling, Testing, Documentation). Mirrored identical content to `tool-specific/cursor-workflow/acceptance-criteria.md`.
**What I accepted:** "Added full acceptance criteria"
**What I changed:** "Accepted All"

---

**Activity:** planning
**Prompt (verbatim or summary):**
> **Prompt 1.3 — implementation plan + tasks + spec**
```
Write implementation-plan.md (sections: Overview; Task Breakdown; Milestones; AI Usage Plan;
Risks; Mitigation) for building the support_ticket Drupal 11 module in this order: module
scaffold -> Ticket entity -> Comment entity -> seed users -> state-machine service -> CRUD
controllers/forms -> status-transition endpoint -> comments -> search+status filter -> UI
templates with empty/error states -> JSON:API/REST exposure -> tests -> docs.
Then write tool-specific/cursor-workflow/tasks.md as an ordered, checkable task list matching
that order, and tool-specific/cursor-workflow/spec.md as a concise technical spec (entities,
fields, transitions, endpoints, validation rules).

LOG THIS PROMPT → ai-prompts/planning.md
```

**AI response summary:** Wrote `implementation-plan.md` (overview, 13-step task breakdown table, 5 milestones, AI usage plan, risks/mitigation). Created `tasks.md` as 13 ordered checkbox sections matching the build sequence. Created `spec.md` with entities, fields, transitions, UI/JSON:API/REST endpoints, validation rules, permissions, and out-of-scope items.
**What I accepted:** "implementation-plan.md file changes"
**What I changed:** "Accepted All"