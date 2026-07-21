# Tool Workflow

Part A — how I use AI (Cursor) on this Support Ticket Management System assessment
(Project Option 1, Drupal 11 custom module `support_ticket`).

---

## 1. Primary AI tool

**Cursor** (Agent mode) is my primary AI tool for this project. I opened the
`ai-practical-assessment` folder as the workspace root so Cursor reads `.cursorrules`
automatically on every session.

I use Cursor for:

- Scaffolding repo structure and markdown artifacts
- Writing planning and design documents
- Generating Drupal 11 module code (entities, services, forms, controllers, tests)
- Reviewing diffs and asking follow-up questions when output is wrong

I do **not** switch tools mid-stream for this assessment — keeping one tool makes the prompt
log in `ai-prompts/` coherent and easier to reflect on.

---

## 2. How I provide project context

Before implementation prompts, I established persistent context in three layers:

| Layer | File | Role |
|-------|------|------|
| **Always-on rules** | `.cursorrules` | Stack (Drupal 11, PHP 8.3+), entity model, state machine, engineering standards, working agreement |
| **Human-readable overview** | `tool-specific/cursor-workflow/project-context.md` | What the system is, entities, transitions, repo-to-site mapping |
| **Technical spec** | `tool-specific/cursor-workflow/spec.md` | Fields, endpoints, validation rules, permissions |

Cursor picks up `.cursorrules` without me pasting it each time. For larger tasks I also
`@`-reference `requirements-analysis.md`, `api-contract.md`, or `spec.md` in the chat so the
model stays aligned with decisions already made.

I follow the build guide's copy-paste prompts sequentially (Phase 0 → Phase 8) rather than
asking for the whole module in one shot — smaller prompts with existing context produce
reviewable diffs.

---

## 3. Requirement analysis with AI

**Prompt used:** Build guide Prompt 1.1 → `requirements-analysis.md`

I asked Cursor to write the requirements doc with fixed sections: selected option, plain-language
understanding, functional requirements (mapped to each core feature), non-functional requirements,
assumptions, PO clarifications, and edge cases.

**My process:**

1. Pasted the guided prompt from `cursor-build-guide.md`.
2. Reviewed the output against `.cursorrules` (especially the five allowed transitions).
3. Filled in honest notes in `ai-prompts/planning.md` — what I accepted, what I changed.

I treated the AI draft as a **starting point**, not the final word. For example, I kept the
assumption that Drupal 11 is valid for Backend-Heavy (even though the brief lists React/Node as
examples) because our `.cursorrules` already committed to that stack.

---

## 4. Planning and design with AI

**Prompts used:**

- 1.2 → `acceptance-criteria.md` (GitHub-style checklist, mirrored to `tool-specific/`)
- 1.3 → `implementation-plan.md`, `tasks.md`, `spec.md`
- 1.4 → `design-notes.md`, `data-model.md`, `api-contract.md`, `ui-flow.md`

I work **spec-driven**: planning artifacts exist before module code. The implementation order
in `tasks.md` is fixed (scaffold → entities → seed users → state machine → CRUD → … → tests).

For design, I had Cursor produce architecture notes, ER-style data model, full API contract
(JSON:API + custom transition route), and UI flow with explicit empty/error/success states.
I cross-checked `api-contract.md` against `spec.md` so endpoint paths and validation rules
match.

Each prompt is logged in `ai-prompts/planning.md` or `ai-prompts/design.md` with the
accept/changed/rejected fields — that log is part of the assessment deliverable.

---

## 5. Code generation with AI

**Approach:** One feature per prompt, one commit per step (per build guide).

Examples coming next in the guide:

- Prompt 2.1 — module skeleton at `src/support_ticket/`
- Prompt 3.1 — `Ticket` entity
- Prompt 4.1 — `TicketStateMachine` service
- Prompt 5.x — CRUD, transitions, comments, search, JSON:API

**Rules I follow:**

- Cursor creates all files; I do not hand-write module code.
- Agent mode so files are written directly in the repo.
- After each generation: **read the full diff** before committing.
- Reject or fix deprecated Drupal APIs, `\Drupal::` static calls in classes, or state-machine
  logic placed only in the UI.

I log implementation prompts in `ai-prompts/implementation.md`.

---

## 6. How I validate AI-generated code

Validation is manual and layered — the assessment rewards understanding, not blind acceptance.

| Step | What I do |
|------|-----------|
| **Read the diff** | Every new/changed file in `src/support_ticket/` — entities, services, routing, tests |
| **Copy module to site** | Symlink or copy `src/support_ticket/` → `web/modules/custom/support_ticket/` on my local Drupal 11 site |
| **Enable module** | `drush en support_ticket -y` — confirm no install errors |
| **Smoke-test UI** | Create ticket → list → detail → edit → transition → comment → search/filter |
| **Exercise API** | Hit JSON:API and `POST /api/support-ticket/{id}/transition`; confirm 422 on invalid transition |
| **Run tests** | PHPUnit kernel/functional tests; record real output in `test-results.md` |
| **Check secrets** | `git diff --staged` — no `.env`, `settings.local.php`, or credentials |

If something fails, I fix it myself or prompt Cursor with the **actual error message** (not
"vaguely wrong"). I document corrections in `ai-prompts/implementation.md` or
`ai-prompts/debugging.md`.

---

## 7. Testing with AI

**Prompt (upcoming):** Build guide Prompt 8.1 → kernel tests for state machine, validation,
functional happy path.

I use Cursor to **generate** test classes under `src/support_ticket/tests/src/Kernel/` and
`Functional/`, but I **run** them locally and write honest results in `test-results.md`.

Priority tests (mandatory for acceptance):

- Each valid transition succeeds
- Invalid transitions (Open→Closed, Closed→anything) are rejected
- Required-field validation on ticket and comment

I do not mark tests as passing in docs until PHPUnit actually reports green on my machine.

---

## 8. Debugging with AI

When something breaks:

1. Reproduce the failure (Drush error, white screen, test failure, wrong API status code).
2. Copy the **exact** stack trace or test output into Cursor.
3. Point at the relevant file (`@TicketStateMachine.php`, `@TicketForm.php`).
4. Ask for a minimal fix, not a rewrite.

I log the issue, what AI suggested, and what actually fixed it in `ai-prompts/debugging.md` and
summarise patterns in `debugging-notes.md`.

Common issues I expect on this project:

- Entity schema not updated after field change → `drush entity:updates` or reinstall
- State machine bypassed on direct entity save
- JSON:API field names not matching `api-contract.md`
- Permission denied because seed user lacks `support_agent` role

---

## 9. Code review with AI

Before each commit I do a quick self-review; for larger steps I use a dedicated review prompt
(build guide Phase 9) logged in `ai-prompts/code-review.md`.

**What I ask Cursor to check:**

- State machine enforced server-side, not only in forms
- Dependency injection in services and controllers
- Drupal coding standards (strict types, docblocks on non-trivial methods)
- No secrets, no deprecated APIs
- Tests cover invalid transitions

Findings go in `code-review-notes.md`; fixes applied in code and noted in `review-fixes.md`.

I treat AI review as a **second pair of eyes**, not a substitute for my own read of the diff.

---

## 10. What I avoid sharing with AI

| Do not share | Why |
|--------------|-----|
| Database passwords, API keys, OAuth secrets | Security; repo `.gitignore` already excludes `.env` and `settings.local.php` |
| Production URLs, customer data, real ticket content | Privacy / proprietary data |
| Full `settings.php` or `services.yml` from a live site | May contain salts, keys, internal hostnames |
| SSH private keys, Drush aliases with credentials | Credential leakage |

**Safe to share:** Error messages (redacted), entity field definitions, routing YAML, test
failures, anonymised sample JSON, and the public assessment spec from this repo.

My Drupal site credentials stay in local `settings.local.php` on my machine only — never in
the `ai-practical-assessment` repo or in Cursor prompts.

---

## 11. How I'd reuse this workflow on a real project

This assessment repo is a **template** I'd adapt for production Drupal (or similar) work:

1. **Repo root = Cursor workspace** with a committed `.cursorrules` (or `.cursor/rules/*.mdc`)
   defining stack, domain rules, and working agreement.
2. **`tool-specific/{tool}-workflow/`** — `project-context.md`, `spec.md`, `tasks.md`,
   `acceptance-criteria.md` so new team members and AI share the same source of truth.
3. **`ai-prompts/` or team changelog** — log significant prompts and what was accepted/rejected
   (valuable for onboarding and audits, even outside an assessment).
4. **Small prompts, small PRs** — one entity, one feature, one test file per change; matches
   how we built `tasks.md` for `support_ticket`.
5. **Validate every AI output** — enable module, run tests, read diff; same loop as Section 6.
6. **Spec before code** — `requirements-analysis.md` → `api-contract.md` → implementation;
   prevents AI from inventing endpoints or transitions.
7. **Secrets stay local** — module-only repo symlinked into the site; CI runs tests against a
   disposable DB, not production.

On a real client project I'd also add: CI (PHPUnit + PHPCS), mandatory human review on PRs,
and stricter rules in `.cursorrules` for modules the team already owns (naming, patterns,
existing services to reuse).

---

## Summary

| Phase | Tool | Key artifacts |
|-------|------|----------------|
| Context | Cursor + `.cursorrules` | `project-context.md`, `spec.md` |
| Planning | Cursor prompts 0.x–1.x | `requirements-analysis.md`, `acceptance-criteria.md`, `implementation-plan.md` |
| Design | Cursor prompt 1.4 | `design-notes.md`, `api-contract.md`, `data-model.md`, `ui-flow.md` |
| Build | Cursor Agent + Drush | `src/support_ticket/` |
| Verify | Drush, browser, PHPUnit | `test-results.md` |
| Reflect | Manual notes | `ai-prompts/*.md`, `reflection.md` |

The workflow is **spec-driven, incrementally generated, and manually verified** — Cursor
writes the code and docs; I own correctness, commits, and the honest prompt log.
