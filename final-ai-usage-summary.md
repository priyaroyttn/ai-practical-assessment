# Final AI Usage Summary

Concise overview of how Cursor Agent was used across the Support Ticket assessment, with pointers to prompt logs and key commits.

## Tool & context

- **Primary tool:** Cursor Agent (Composer model)
- **Workspace:** `ai-practical-assessment` repo root
- **Context layers:** `.cursorrules`, `tool-specific/cursor-workflow/project-context.md`, `spec.md`, build-guide prompts
- **Deliverable:** Single Drupal 11 module at `src/support_ticket/`

## Lifecycle map

| Phase | Prompt log | Key artifacts |
|-------|------------|---------------|
| Repo scaffold & planning | [ai-prompts/planning.md](ai-prompts/planning.md) | `requirements-analysis.md`, `acceptance-criteria.md`, `implementation-plan.md`, `tool-workflow.md` |
| Design | [ai-prompts/design.md](ai-prompts/design.md) | `design-notes.md`, `data-model.md`, `api-contract.md`, `ui-flow.md` |
| Implementation | [ai-prompts/implementation.md](ai-prompts/implementation.md) | Full `support_ticket` module (entities → API → UI → seed) |
| Testing | [ai-prompts/testing.md](ai-prompts/testing.md) | `test-strategy.md`, `tests/README.md`, `test-results.md` |
| Debugging | [ai-prompts/debugging.md](ai-prompts/debugging.md) | `debugging-notes.md` |
| Code review | [ai-prompts/code-review.md](ai-prompts/code-review.md) | `code-review-notes.md`, `review-fixes.md` |
| Documentation | [ai-prompts/documentation.md](ai-prompts/documentation.md) | `README.md`, `pr-description.md`, this file |

## What AI did well

- Rapid Drupal 11 module scaffolding with modern PHP (attributes, strict types, DI)
- Multi-layer state machine (service + constraint + presave + forms + API)
- Test suite generation (Unit/Kernel/Functional) and test documentation
- API contract and database setup documentation
- Root-cause analysis of comment-form bugs when given exact UI symptoms

## Where human judgment mattered

| Issue | AI mistake | Human action | Log / commit |
|-------|------------|--------------|--------------|
| Add Ticket missing / duplicate buttons | Entity routes without usable list UI | Multiple correction prompts | `implementation.md` 3.1.1–3.1.3 |
| Comment form broken on detail page | Lazy builder + wrong form POST target | Reported bugs; accepted fix after browser test | `debugging.md`, **`23f2134`** |
| Functional test failures | Flaky add-comment UI step | Directed replacement with status transition | `testing.md` |
| Code review scope | Suggested removing JSON:API write enablement | **Rejected #2** — kept for assessment API | `code-review.md` |
| Seed password risk | Hardcoded dev password | **Deferred #3** — documented, not blocked | `code-review.md` |
| View builder service | Wrong service injected | Caught during template review | `implementation.md` 6.2 |

## Key commits (AI-assisted, human-reviewed)

| Commit | Summary |
|--------|---------|
| `596fc7e` | Module scaffold |
| `d8fd631` / `763a90e` | Ticket + TicketComment entities |
| `b28ed61` | State machine backend enforcement |
| `cecb9e3` | Comments + detail form (later fixed) |
| `25b2a03` | JSON:API + transition API |
| `145223a` | PHPUnit test suite |
| **`23f2134`** | **Comment form fix** (AI mistake corrected — dedicated route + `TicketAddCommentForm`) |
| `f1094ed` | Debugging notes |
| `80da93b` | Code review fixes (access, cache, DI) |

## Honest acceptance pattern (from prompt logs)

- **Accepted:** Most structural work (entities, state machine, templates, tests, docs)
- **Changed:** UI fixes, functional test scope, comment form architecture, kernel test setup
- **Rejected:** Unnecessary code-review changes (JSON:API `read_only` rollback)

## Reuse checklist for real projects

1. Keep `.cursorrules` and spec in repo; log prompts with accepted/changed/rejected
2. Small prompts → small commits → easier review
3. Always enable module + run tests locally; paste real output
4. Don't commit AI-generated code without reading diffs
5. Use AI for review **findings**, not blind application — pick what fits the project

Full workflow detail: [tool-workflow.md](tool-workflow.md).
