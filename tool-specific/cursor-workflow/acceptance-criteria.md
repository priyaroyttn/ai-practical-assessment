# Acceptance Criteria

Use this checklist to verify the Support Ticket Management System (`support_ticket` Drupal 11
module) meets Project Option 1 requirements. Check items off as each is implemented and verified.

---

## Core

- [ ] **Create via UI** — A user with permission can create a ticket through a Drupal form
  with title, description, and priority; status defaults to Open; createdBy is set automatically;
  success feedback is shown after save.
- [ ] **View all from DB** — The ticket list page loads all persisted tickets from the database
  (not session/memory); each row shows key fields (title, status, priority, assignee, dates).
- [ ] **Open detail** — A user can open a single ticket by ID and see all fields plus its
  comment thread; non-existent tickets return a not-found response.
- [ ] **Update fields + reassign** — A user can edit title, description, and priority on an
  existing ticket and change assignedTo to another valid support user (or clear assignment);
  updatedAt is refreshed on save.
- [ ] **Add comments** — A user can add a comment (message) to a ticket; createdBy and
  createdAt are set automatically; comments appear on the ticket detail page in order.
- [ ] **Status changes only via valid transitions; invalid rejected** — Status can move only
  along allowed paths (Open→In Progress; In Progress→Resolved; Resolved→Closed; Open→Cancelled;
  In Progress→Cancelled); invalid transitions are rejected server-side with a clear error and
  the status is not changed.
- [ ] **Keyword search + status filter** — Users can search tickets by keyword (title/description)
  and filter by status; search and filter can be combined; empty results show an appropriate
  empty state.
- [ ] **Data survives restart** — Tickets, comments, and assignments persist in the Drupal
  database across web server restarts and cache clears; verified by creating data, restarting,
  and confirming records still exist.
- [ ] **Backend validation prevents invalid records** — Required fields and business rules are
  enforced in PHP (not UI-only); invalid create/update/transition/comment requests are rejected
  without saving partial data.
- [ ] **No secrets committed** — Repository contains no database credentials, API keys, or
  passwords; `.env`, `settings.local.php`, and similar files are gitignored and absent from
  version control.
- [ ] **State-machine integration tests pass** — Automated tests prove valid transitions succeed
  and invalid transitions are rejected; test suite runs green via PHPUnit / Drupal test runner.

---

## Validation

- [ ] **Required fields on create** — Empty title, description, or invalid priority on ticket
  create returns validation errors; no ticket is saved.
- [ ] **Required fields on update** — Clearing title or description on update is rejected.
- [ ] **Comment message required** — Empty comment message is rejected on submit.
- [ ] **Valid priority values only** — Only Low, Medium, High, Critical are accepted for priority.
- [ ] **Valid user references** — assignedTo and createdBy must reference existing Drupal user
  IDs; non-existent user IDs are rejected.
- [ ] **Status defaults on create** — New tickets always start as Open; clients cannot set an
  arbitrary initial status that bypasses the state machine.
- [ ] **State machine enforced in service** — `TicketStateMachine` (or equivalent) is the single
  authority for transition validation, used by both forms and API endpoints.
- [ ] **API validation parity** — JSON:API/REST endpoints apply the same validation rules as
  the UI forms.

---

## Error Handling

- [ ] **Invalid transition error message** — UI and API return a clear, human-readable message
  when a disallowed status change is attempted (e.g. "Cannot transition from Open to Closed").
- [ ] **Field-level validation errors** — Form errors appear next to the offending fields;
  API returns structured field errors (e.g. HTTP 400 with details).
- [ ] **Not found handling** — Requesting a non-existent ticket ID returns 404 (API) or a
  user-friendly not-found page (UI).
- [ ] **Access denied handling** — Unauthenticated or unauthorised users receive login redirect
  or 403 without exposing ticket data.
- [ ] **Empty list state** — Ticket list with zero tickets shows an empty-state message, not a
  broken page.
- [ ] **Empty search results** — Search/filter with no matches shows "no results" messaging,
  not an error.
- [ ] **No silent failures** — Failed saves, transitions, and comments never appear successful;
  success messages are shown only after confirmed persistence.

---

## Testing

- [ ] **Valid transition tests** — Each allowed transition (Open→In Progress, In Progress→Resolved,
  Resolved→Closed, Open→Cancelled, In Progress→Cancelled) has a passing test.
- [ ] **Invalid transition tests** — At least one test per disallowed transition category
  (skip ahead, backward, from terminal state) confirms rejection.
- [ ] **Required-field validation tests** — Tests confirm tickets and comments with missing
  required fields are not saved.
- [ ] **Functional happy-path test** — An end-to-end test covers create → list → detail → update
  → transition → comment flow.
- [ ] **Test results documented** — `test-results.md` records the command run, pass/fail counts,
  and any failures with resolution notes.
- [ ] **Tests runnable from module** — Test instructions in `tests/README.md` explain how to
  execute the suite against a Drupal 11 site.

---

## Documentation

- [ ] **Requirements analysis complete** — `requirements-analysis.md` documents functional and
  non-functional requirements, assumptions, and edge cases.
- [ ] **Implementation plan exists** — `implementation-plan.md` outlines task breakdown,
  milestones, and risks.
- [ ] **API contract documented** — `api-contract.md` lists endpoints with method, path, request,
  response, and error cases.
- [ ] **Data model documented** — `data-model.md` describes Ticket, Comment, and User fields,
  types, and relationships.
- [ ] **UI flow documented** — `ui-flow.md` maps screens and navigation (list → detail →
  edit/transition/comment).
- [ ] **Setup notes** — `database/setup-notes.md` explains how to install the module in a local
  Drupal 11 site and verify seed data.
- [ ] **Prompt log maintained** — `ai-prompts/*.md` files contain structured entries for planning,
  design, implementation, testing, and review activities.
- [ ] **README describes repo** — Root `README.md` explains what the project is and how to get
  started.
