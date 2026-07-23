# Reflection — Support Ticket Assessment

## What I Built

A Drupal 11 custom module (`support_ticket`) that delivers the full Option 1 backend-heavy support ticket system: two content entities (Ticket, TicketComment), a five-state workflow with server-side enforcement, admin UI with Twig templates, keyword/status filtering, JSON:API CRUD, a custom transition REST endpoint, install-time seed data, and a PHPUnit suite (Unit, Kernel, Functional).

The module lives in `src/support_ticket/` and is designed to be copied into `web/modules/custom/` on any Drupal 11 site — the repo does not ship a full Drupal codebase.

## How I Used AI Across the Lifecycle

| Phase | Tool | What I did |
|-------|------|------------|
| **Planning** | Cursor Agent | Scaffolded repo structure, wrote requirements analysis, acceptance criteria, implementation plan (`ai-prompts/planning.md`) |
| **Design** | Cursor Agent | Generated design notes, data model, API contract, UI flow (`ai-prompts/design.md`) |
| **Implementation** | Cursor Agent | Built entities, state machine, forms, API controller, templates, seed data in incremental prompts (`ai-prompts/implementation.md`) |
| **Testing** | Cursor Agent + manual runs | AI wrote tests and test docs; I ran PHPUnit in Docker and recorded real output in `test-results.md` (`ai-prompts/testing.md`) |
| **Debugging** | Cursor Agent | Pasted real UI bugs; AI diagnosed and fixed comment form issues; I validated in browser (`ai-prompts/debugging.md`) |
| **Code review** | Cursor Agent | AI produced prioritised findings; I chose apply/reject/defer and AI implemented selected fixes (`ai-prompts/code-review.md`) |
| **Documentation** | Cursor Agent | This README, PR description, reflection, and AI usage summary |

Context was provided via `.cursorrules`, `project-context.md`, and `spec.md` as described in `tool-workflow.md`.

## What AI Helped With Most

1. **Boilerplate at speed** — Entity definitions, routing YAML, permissions, services, and test scaffolding came together quickly with consistent Drupal 11 patterns (`declare(strict_types=1)`, PHP attributes, DI).

2. **State machine depth** — AI wired the same transition rules through service, constraint validator, presave hook, forms, and API — with matching unit/kernel tests.

3. **Documentation drafts** — API contract, setup notes, test strategy, and debugging write-ups saved significant time; I edited for accuracy against what actually ran.

4. **Debugging the comment form** — AI traced the render pipeline and identified lazy-builder and POST-target issues I would have taken longer to isolate alone.

## What AI Got Wrong

1. **Ticket list UI** — Initial entity work created DB tables but no visible Add Ticket link; I had to prompt multiple times to fix menu links, duplicate buttons, and status field visibility on create vs edit (`implementation.md` Prompts 3.1.1–3.1.3).

2. **Comment form on detail page** — AI's first approaches (embedded `ContentEntityForm`, lazy builder, POST to canonical URL) broke the form when comments existed and caused stale pages after submit. I accepted the fix only after manual browser verification (`debugging.md`, commit `23f2134`).

3. **Functional test flakiness** — The add-comment UI step failed repeatedly; I directed AI to replace it with a status-transition step that passes reliably (`testing.md`).

4. **Incorrect service on ticket view** — AI initially wired the wrong dependency on the view builder; I caught and corrected it during template work (`implementation.md` Prompt 6.2).

5. **Kernel test environment** — Comment renderer tests failed until `system` config was installed and date formatting was hardened — AI fixed after I reported the failure (`test-results.md`).

## How I Validated AI Output

- **Read every diff** before accepting; rejected or steered when behaviour didn't match spec
- **`drush en` / `drush cr`** after each sync to the local Docker site
- **Manual UI walkthrough** of list, detail, edit, transition, comment, search/filter
- **PHPUnit** — Unit, Kernel, Functional suites with output pasted into `test-results.md`
- **API smoke tests** — JSON:API and transition curl examples from `api-contract.md`
- **`git grep`** for secrets before submission
- **Code review pass** — Applied only findings I agreed with (1, 4, 5, 6, 8); rejected JSON:API rollback

## What I Would Improve Next

- Add a browser functional test for the add-comment flow now that the dedicated POST route is stable
- Gate seed data and default passwords behind an environment flag (deferred finding #3)
- Add API integration tests for the transition endpoint and JSON:API writes
- Reduce duplicate enforcement layers (presave vs constraint) if UX for API errors needs refinement
- Bulk status actions on the admin list (raised during early implementation prompts)

## Reusable Workflow

1. **Layer context** — `.cursorrules` + spec + acceptance criteria before coding
2. **One feature per prompt/commit** — easier to review and revert
3. **Log prompts** — `ai-prompts/*.md` with accepted/changed/rejected fields (honest account of judgment)
4. **Validate in the real stack** — enable module, hit UI, run PHPUnit, don't trust green diffs alone
5. **Paste exact errors** when debugging — AI fixes faster with reproduction detail
6. **Review AI output critically** — apply selective fixes; reject scope creep (e.g. I kept JSON:API write enablement)
7. **Record test output verbatim** — `test-results.md` proves what actually ran

This workflow is documented in full in [tool-workflow.md](tool-workflow.md).
