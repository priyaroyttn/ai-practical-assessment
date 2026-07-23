# Test Strategy — Support Ticket Module

## Test scope

Automated tests prove three layers of the `support_ticket` module:

| Layer | What we prove |
|-------|----------------|
| **State machine** | Allowed status transitions succeed; forbidden transitions are rejected with clear errors |
| **Entity validation** | Required fields and references are enforced before persistence |
| **UI / routes** | A support agent can create, list, view, update, and transition a ticket through Drupal forms |

Tests live **inside the module** at `src/support_ticket/tests/src/` so they ship with the code they exercise.

## Unit / component

| Test | Location | Scope |
|------|----------|-------|
| `TicketStateMachineTest` (unit) | `tests/src/Unit/` | Pure `TicketStateMachine` logic — all valid pairs succeed; all invalid pairs fail. Fast, no DB. |
| `TicketStateMachineTest` (kernel) | `tests/src/Kernel/` | Same rules via the **service container** and **Ticket entity** (`validate()` + `save()`), including representative invalid cases (Open→Resolved, Resolved→Open, Closed/Cancelled→anything). |
| `TicketValidationTest` | `tests/src/Kernel/` | Required ticket fields (`title`, `description`, `created_by`), invalid `priority`, and comment `message` / `ticket_id` constraints. |

**Component boundaries:** Kernel tests boot a minimal Drupal kernel (entity schema + `filter` config) but do not use HTTP or themes.

## API / integration

| Area | Covered? | How |
|------|----------|-----|
| Custom transition API `POST /api/support-ticket/{id}/transition` | **Not in this suite** | Requires JSON + CSRF + cookie auth; better suited to a follow-up `FunctionalJsonApiTest` or Guzzle-based kernel test. Documented in `api-contract.md`. |
| JSON:API CRUD | **Not in this suite** | Same rationale — contract documented; manual/curl verification in `database/setup-notes.md`. |
| Entity presave guard | **Indirectly** | Kernel transition tests assert `save()` fails when validation fails (presave would also block programmatic bypass attempts). |
| UI forms / routes | **Yes** | `TicketFlowTest` exercises admin add form, collection list, canonical view, edit form, and status transition form. Inline comment form is covered by kernel tests instead. |

## Edge cases

| Edge case | Test |
|-----------|------|
| Same-status save (no transition) | `TicketStateMachineTest::testSameStatusIsAllowedOnEntity` |
| Terminal states (Closed, Cancelled) | Invalid transition data provider |
| Skip-step transitions (Open→Resolved) | Invalid transition data provider + entity validation |
| Empty ticket title / description | `TicketValidationTest` |
| Orphan comment (no ticket) | `TicketValidationTest::testCommentRequiresTicket` |
| Invalid priority value | `TicketValidationTest::testTicketRejectsInvalidPriority` |

## Tests not covered (and why)

| Area | Reason |
|------|--------|
| **JSON:API / REST transition endpoint** | Needs auth token/session setup and separate HTTP client; out of scope for first functional pass. Contract is frozen in `api-contract.md`. |
| **Search / filter on list** | UI regression risk is low; entity-query logic is straightforward. Could add `FunctionalJavascriptTest` later if filters grow. |
| **Permission matrix exhaustively** | Access handlers are thin wrappers around permissions; one happy-path agent role is enough for smoke coverage. |
| **Concurrent edits / race conditions** | Not a stated requirement; would need dedicated stress tests. |
| **Seed data installer** | Install/update hooks verified manually via `drush updatedb`; idempotency guards are deterministic but slow to test in PHPUnit. |
| **Theme / Twig layout** | Visual regression not automated; functional test asserts text presence only. |
| **Inline comment form on ticket detail** | Embedded entity forms are flaky in BrowserTestBase; comment entity rules are covered in `TicketValidationTest` and `TicketCommentRendererTest`. |

## Running tests

See [tests/README.md](tests/README.md) for exact commands against a Drupal 11 site.

## Success criteria

- All tests in `src/support_ticket/tests` pass with zero failures.
- Kernel suite runs without a web server.
- Functional suite requires `SIMPLETEST_BASE_URL` and a reachable site (see README).
