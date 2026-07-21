# Requirements Analysis

## Selected Project Option

**Project Option 1: Backend-Heavy — Support Ticket Management System**

Delivered as a single Drupal 11 custom module (`support_ticket`) at `src/support_ticket/`.
The module provides ticket lifecycle management, comments, search/filter, a Drupal-rendered
UI, and a JSON:API/REST API surface. This repo ships the module and assessment artifacts
only — not a full Drupal site.

---

## My Understanding (in plain words)

Support staff need a place to log customer issues as **tickets**, track them through a
fixed set of statuses, assign them to team members, and discuss them via **comments**. The
system must enforce business rules on the server — especially which status changes are
allowed — and store everything in a real database so data survives restarts.

The "Backend-Heavy" label means the priority is correct server-side logic (entities,
validation, state machine, API, tests). The UI can be thin but must work: create and
view tickets, update fields, change status through allowed transitions only, add comments,
and search/filter the list. Invalid actions must fail with clear, user-visible errors.

We are not building user registration or account management. A small set of support users
is seeded when the module is installed, using Drupal's built-in user system.

---

## Functional Requirements

Each core feature below maps to a concrete capability the module must provide.

### 1. Create ticket

- A user with the appropriate permission can create a ticket via the UI form or API.
- Required fields: **title**, **description**, **priority** (Low / Medium / High / Critical).
- **Status** defaults to **Open** on creation; the creator cannot skip straight to Resolved or Closed.
- **createdBy** is set automatically from the current authenticated user.
- **assignedTo** is optional at creation time.
- On success, the user sees a confirmation and is redirected to the ticket detail or list.
- On validation failure, the form/API returns field-level errors without saving partial data.

### 2. List tickets

- All tickets stored in the database are listed (paginated if needed).
- Each row shows at minimum: title, status, priority, assigned user (or "Unassigned"),
  created date, and updated date.
- The list is loaded from persistent storage, not from session or cache-only data.
- An **empty state** is shown when no tickets exist (e.g. before seed data or after a fresh install).

### 3. Ticket detail

- A user can open a single ticket by ID and see all fields: title, description, priority,
  status, assignedTo, createdBy, createdAt, updatedAt.
- The detail page shows the comment thread for that ticket.
- Available status-transition actions reflect only **valid next states** from the current status.
- A 404 or access-denied response is returned for non-existent or inaccessible tickets.

### 4. Update ticket fields

- A user can edit **title**, **description**, and **priority** on an existing ticket.
- **updatedAt** is refreshed on save.
- Field edits do not bypass status rules (status changes use the dedicated transition flow).
- Backend validation applies the same required-field rules as on create.

### 5. Reassign ticket

- A user can change **assignedTo** to another valid, existing support user (or clear assignment).
- Reassignment is allowed regardless of ticket status unless product rules later restrict it
  (default: permitted on Open, In Progress, Resolved; clarify with PO for Closed/Cancelled).
- Assigning to a non-existent user ID is rejected server-side with a clear error.

### 6. Status transition

- Status changes are allowed **only** through the defined state machine:

  | From | To |
  |------|-----|
  | Open | In Progress |
  | In Progress | Resolved |
  | Resolved | Closed |
  | Open | Cancelled |
  | In Progress | Cancelled |

- Transitions are enforced in a dedicated backend service (`TicketStateMachine`), not only
  in the UI.
- Invalid transitions (e.g. Open → Closed, Resolved → Open, Closed → anything) are
  **rejected** with an explicit error message; the ticket status is not changed.
- The UI shows only valid transition options; the API returns HTTP 4xx with an error body
  for invalid attempts.

### 7. Add comment

- A user can add a **comment** (message text) to a ticket.
- **createdBy** and **createdAt** are set automatically.
- Comments are linked to the ticket via **ticketId**.
- Comments appear on the ticket detail page in chronological order.
- Policy for closed/cancelled tickets: see Edge Cases (default assumption: comments allowed
  for audit/history unless PO says otherwise).

### 8. Search + status filter

- Users can **keyword search** tickets (at minimum against title and description).
- Users can **filter by status** (Open, In Progress, Resolved, Closed, Cancelled).
- Search and filter can be combined (e.g. keyword + status = Open).
- An empty search result shows an appropriate empty state, not an error.

### 9. Persistence

- Tickets, comments, and user references are stored in the Drupal database via entity storage.
- Data survives web server restarts, cache clears, and module disable/enable (data retained
  unless the module is uninstalled).
- Seed data (sample users, tickets, comments) is installed via `hook_install` for demo and testing.

### 10. Validation (backend)

- All required fields are validated on the server for create and update operations.
- Invalid priority values, empty title/description, and invalid entity references are rejected.
- The UI may perform client-side hints, but the backend is the source of truth.
- No record is persisted when validation fails.

### 11. UI error states

- Forms and pages must handle and display:
  - **Validation errors** (field-level messages after submit).
  - **Business-rule errors** (e.g. invalid status transition).
  - **Not found** (missing ticket).
  - **Empty states** (no tickets, no search results, no comments yet).
  - **Success feedback** after create, update, transition, or comment.
- Error messages must be human-readable, not generic stack traces.

---

## Non-Functional Requirements

### Persistence

- Use Drupal's entity API and database layer (MySQL/MariaDB or equivalent).
- Entity schema is installed automatically when the module is enabled.
- No in-memory-only or session-only ticket storage.

### Validation in backend

- State machine, required fields, and reference integrity are enforced in PHP services and
  entity validation — never assumed from the UI or API client alone.
- API consumers cannot bypass rules by sending crafted requests.

### Security / no secrets

- No database credentials, API keys, or passwords committed to the repository.
- Local settings (`settings.local.php`, `.env`) are gitignored.
- Use Drupal permissions to control who can create, view, update, transition, and comment.
- Authenticated access required for ticket operations (no anonymous ticket management).

### Maintainability

- Single custom module with clear folder structure (Entity, Controller, Form, StateMachine, tests).
- Dependency injection throughout; thin controllers; state-machine logic isolated in one service.
- Follow Drupal coding standards and PHPDoc on non-trivial methods.
- Configuration and seed data documented in `database/setup-notes.md`.

### Testability

- Kernel or functional tests prove:
  - Valid status transitions succeed.
  - Invalid transitions are rejected.
  - Required-field validation blocks bad input.
- Tests are runnable via PHPUnit / Drupal's test runner without manual UI clicks.
- Test strategy and results documented in `test-strategy.md` and `test-results.md`.

---

## Assumptions

### Drupal 11 is a valid Backend-Heavy choice

The assessment brief lists React, Node, Java, and Python as *examples*, not an exclusive
stack. Option 1 is labeled **Backend-Heavy**, which emphasises:

- Robust server-side domain logic (state machine, validation, persistence).
- A clear API surface for integration.
- Automated tests for business rules.

Drupal 11 satisfies this because it provides:

- **Custom content entities** defined in code (Ticket, TicketComment).
- **Entity storage and validation** out of the box.
- **JSON:API and REST** modules for API exposure without a separate API framework.
- **Form API, routing, permissions, and dependency injection** for structured backend development.
- **PHPUnit integration** for kernel and functional tests.

The UI is delivered via Drupal controllers, forms, and Twig — a thin but correct frontend
that keeps focus on backend correctness. A separate React SPA would add frontend scope
without strengthening the backend-heavy evaluation criteria.

### Seeded User reuses Drupal core `user` entity

- Drupal already provides a mature `user` entity with authentication, roles, and permissions.
- `createdBy` and `assignedTo` are standard **entity references** to `user` — idiomatic Drupal.
- Seed users are created in `hook_install`; no custom user-management UI is required for
  the assessment scope.
- A custom `SupportUser` entity (noted as a stretch goal in `design-notes.md`) would duplicate
  core functionality without clear benefit for this exercise.

### Other assumptions

- One local Drupal 11 site exists for verification; the module is copied/symlinked into
  `web/modules/custom/support_ticket/`.
- PHP 8.3+ and Drush are available on the developer machine.
- A single "support" role with appropriate permissions is sufficient for demo users.
- English-only UI strings for the assessment (i18n via `t()` is good practice but not a hard requirement).
- Pagination on the ticket list is acceptable for large datasets; exact page size TBD.

---

## Clarifications (questions I'd ask a product owner)

1. **Comments on closed/cancelled tickets** — Should users be able to add comments after a
   ticket is Closed or Cancelled (read-only lifecycle vs. open audit trail)?
2. **Reassignment on terminal statuses** — Can Closed or Cancelled tickets be reassigned, or
   are they fully locked except for viewing?
3. **Editing after resolve/close** — Can title, description, or priority be edited once a
   ticket is Resolved, Closed, or Cancelled?
4. **Who can transition status** — Any support agent, or only the assigned user / a manager role?
5. **Priority changes** — Are there restrictions on changing priority when In Progress or Resolved?
6. **Search scope** — Should search include comment text, ticket ID, or assignee name?
7. **Delete / archive** — Is hard delete or soft archive required, or is the lifecycle
   (through Cancelled/Closed) sufficient?
8. **API authentication** — Session cookie for browser, API key, or OAuth for external API clients?
9. **Concurrent edits** — How should the system behave if two users update the same ticket
   simultaneously (last-write-wins vs. conflict detection)?
10. **Audit log** — Is a separate history of status changes and reassignments required beyond
    comments?

---

## Edge Cases

### Invalid state transitions

| Attempt | Expected behaviour |
|---------|-------------------|
| Open → Closed | Rejected; status remains Open; error shown in UI/API |
| Open → Resolved | Rejected |
| In Progress → Open | Rejected (no backward transition defined) |
| Resolved → Cancelled | Rejected |
| Closed → In Progress | Rejected |
| Cancelled → any | Rejected |
| Same status → same status (no-op) | Rejected or ignored with clear message (implement consistently) |

All rejections must be enforced in `TicketStateMachine`, covered by integration tests, and
surfaced to the user without partial saves.

### Missing required fields

- Submitting a ticket with empty **title** or **description** → validation error, no save.
- Submitting with invalid or missing **priority** → validation error, default not applied if
  the submitted value is invalid.
- API POST/PUT with null or empty required JSON fields → 400 with field errors.
- Comment with empty **message** → rejected.

### Commenting on a closed/cancelled ticket

- **If PO allows:** comment form remains available; comment is saved and displayed.
- **If PO disallows (recommended default for strict lifecycle):** form is hidden/disabled;
  API returns 403 or 422 with message "Cannot comment on a closed or cancelled ticket."
- Decision should be documented in `design-notes.md` once clarified.

### Empty search

- Keyword search with no matches → empty results list with message (e.g. "No tickets match
  your search"), not a 500 error.
- Filter by status with zero tickets in that status → empty state.
- Blank keyword with status filter only → return all tickets matching that status.
- Blank keyword and no status filter → return full list (or paginated default).

### Reassigning to a non-existent user

- UI: user picker limited to existing support users (preferred).
- API: if `assignedTo` references a UID that does not exist → validation error, no save.
- Clearing assignment (null/unassigned) is allowed where `assignedTo` is optional.

### Additional edge cases

- **Non-existent ticket ID** in detail, update, comment, or transition URLs → 404.
- **Unauthenticated access** → access denied / redirect to login.
- **User without permission** → 403 on create, update, transition, or comment.
- **Module reinstall** — `hook_install` re-seeds demo data; document that uninstall drops
  custom entity tables.
- **Very long title/description** — enforce sensible max lengths in field definitions to
  prevent DB or UI issues.
