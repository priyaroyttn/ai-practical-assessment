# Design Notes

## Architecture Overview

The Support Ticket Management System is delivered as a **single Drupal 11 custom module**
(`support_ticket`) at `src/support_ticket/`. Drupal provides both the **backend** (entities,
validation, state machine, API, persistence) and a **thin server-rendered UI** (controllers,
forms, Twig templates).

```
┌─────────────────────────────────────────────────────────────┐
│                    Drupal 11 site (local)                    │
│  ┌───────────────────────────────────────────────────────┐  │
│  │              support_ticket module                     │  │
│  │  ┌─────────────┐  ┌──────────────┐  ┌─────────────┐  │  │
│  │  │ Controllers │  │    Forms     │  │   Twig/CSS  │  │  │
│  │  │  + Routes   │  │ TicketForm,  │  │  templates  │  │  │
│  │  │             │  │ CommentForm, │  │             │  │  │
│  │  │             │  │ StatusForm   │  │             │  │  │
│  │  └──────┬──────┘  └──────┬───────┘  └─────────────┘  │  │
│  │         │                │                             │  │
│  │  ┌──────▼────────────────▼─────────────────────────┐  │  │
│  │  │         TicketStateMachine (service)             │  │  │
│  │  └──────┬──────────────────────────────────────────┘  │  │
│  │         │                                              │  │
│  │  ┌──────▼──────────────────────────────────────────┐  │  │
│  │  │   Entity layer: Ticket, TicketComment            │  │  │
│  │  │   (+ core User references)                       │  │  │
│  │  └──────┬──────────────────────────────────────────┘  │  │
│  │         │                                              │  │
│  │  ┌──────▼──────────┐  ┌───────────────────────────┐  │  │
│  │  │ JSON:API / REST │  │  Custom transition route  │  │  │
│  │  └─────────────────┘  └───────────────────────────┘  │  │
│  └───────────────────────────────────────────────────────┘  │
│                            │                                 │
│  ┌─────────────────────────▼─────────────────────────────┐  │
│  │     Drupal database layer (MySQL / MariaDB)            │  │
│  │     support_ticket · support_ticket_comment · users    │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
```

**Database:** Drupal's entity storage API backed by the site's SQL database. No separate
application database or in-memory store. Schema is auto-created from entity base field
definitions when the module is enabled.

**Repo vs runtime:** This repository ships only `src/support_ticket/` plus docs. The module
is copied or symlinked into `web/modules/custom/support_ticket/` on a local Drupal 11 site.

---

## Frontend Design

The UI is **server-rendered** — no React SPA. Pages are built with:

- **Controllers** — assemble data for list and detail views.
- **Form API** — create, edit, status transition, and comment forms with built-in validation
  display.
- **Twig templates** — markup for list and detail; attached CSS library for minimal styling.
- **Drupal Messenger** — success toasts after create, update, comment, transition.

### UI states

| State | Where | How it is shown |
|-------|-------|-----------------|
| **Loading** | Optional | Server-rendered pages load synchronously; no spinner required. AJAX not used in v1. |
| **Empty** | List (no tickets), search (no matches), detail (no comments) | Dedicated Twig partial with heading + short message + CTA (e.g. "Create ticket") |
| **Success** | After any successful write | Green/status messenger: "Ticket created", "Status updated to In Progress", etc. |
| **Error — validation** | Forms | Inline field errors from Form API (`#states`, `#required`, custom validators) |
| **Error — business rule** | Status transition | Prominent error block: "Cannot transition from Open to Closed" |
| **Error — not found** | Invalid ticket ID | Drupal 404 page or custom not-found template |

See `ui-flow.md` for screen-by-screen navigation.

---

## Backend Design

### Custom content entities (code-defined)

| Entity | Class | Purpose |
|--------|-------|---------|
| `Ticket` | `Entity/Ticket.php` | Core domain object; lifecycle tracked via `status` |
| `TicketComment` | `Entity/TicketComment.php` | Threaded discussion on a ticket |

Both use annotation-based `@ContentEntityType`, base field definitions, and standard
handlers (list builder, form, view, access).

### State-machine service

`StateMachine/TicketStateMachine.php` is registered as an injectable service. It is the
**single authority** for allowed status transitions. Called from:

- Ticket entity presave (or dedicated transition method)
- `TicketStatusForm`
- Custom REST transition controller
- JSON:API PATCH interceptor or validation constraint (status changes)

### Controllers and forms

| Component | Responsibility |
|-----------|----------------|
| `TicketController::list` | Entity query with search/filter; render list Twig |
| `TicketController::view` | Load ticket + comments; render detail Twig |
| `TicketForm` | Create / edit title, description, priority, assignedTo |
| `TicketStatusForm` | Show only `getAllowedTransitions()` options; submit via state machine |
| `CommentForm` | Add comment to ticket |
| `TicketApiController` (or similar) | Custom `POST .../transition` endpoint |

### API surface

- **JSON:API** — standard CRUD for Ticket and TicketComment entities (Drupal core module).
- **Custom REST route** — `POST /api/support-ticket/{ticket}/transition` for guarded status
  changes with explicit 422 errors.

Full request/response shapes are in `api-contract.md`.

---

## Database Design

### Schema

Entity base fields map to SQL columns automatically:

| Table | Entity | Created by |
|-------|--------|------------|
| `support_ticket` | Ticket | Module enable / entity definition update |
| `support_ticket_comment` | TicketComment | Module enable / entity definition update |
| `users` (core) | User | Drupal core; seed users added in `hook_install` |

No hand-written SQL migrations for entity tables. Optional SQL dump for reference may be
exported to `database/schema-or-migrations/` (see that folder's README).

### Seed data (`hook_install`)

On first install, the module seeds:

- `support_agent` role with module permissions
- 3–4 support users (name, email, role)
- 5–6 sample tickets across statuses and priorities
- 2+ comments per sample ticket where useful

Seeding uses idempotent guards (check role name / user email before create) to avoid
duplicates on reinstall.

---

## Validation Strategy

Validation is **backend-first** at three layers:

1. **Entity field constraints** — required fields, allowed values for priority/status,
   entity reference targets must exist.
2. **State machine** — any status change must pass `TicketStateMachine::assertTransition()`.
   Initial create sets status to Open without a prior state.
3. **Form / API controllers** — duplicate checks where needed; return structured errors.

The UI may mark fields `required` for UX, but a crafted API request cannot bypass PHP
validation.

| Operation | Key validations |
|-----------|-----------------|
| Create ticket | title, description, priority required; status forced to Open; createdBy = current user |
| Update ticket | same field rules; status unchanged via edit form |
| Transition | only allowed `from → to`; permission `transition support ticket status` |
| Add comment | message non-empty; ticket exists; permission `add support ticket comments` |
| Reassign | assignedTo is null or valid existing user UID |

---

## Error Handling Strategy

| Scenario | UI behaviour | API behaviour |
|----------|--------------|---------------|
| Missing required field | Inline form error per field | `400` JSON:API errors array |
| Invalid transition | Messenger + error block on detail | `422` `{"error": "Cannot transition from X to Y"}` |
| Ticket not found | 404 page | `404` JSON:API not found |
| Access denied | 403 / login redirect | `403` JSON:API forbidden |
| Empty search results | Empty-state partial, not an error | `200` with empty `data` array |
| Non-existent assignee | Form error on assignedTo | `400` with field error |

**Principles:**

- Never persist partial or invalid records.
- Error messages name the problem in plain language (include `from` and `to` for transitions).
- No stack traces or internal paths exposed to end users.
- Log unexpected exceptions via Drupal logger (`support_ticket` channel) for debugging.

---

## User entity decision

**Decision:** `createdBy` and `assignedTo` on Ticket, and `createdBy` on TicketComment,
reference **Drupal core `user`** entities.

**Rationale:**

- Core user provides authentication, roles, and permissions out of the box.
- Entity references to `user` are idiomatic Drupal; no duplicate identity model.
- Seed users in `hook_install` satisfy demo and test needs without a user-management UI.

**Stretch alternative — custom `SupportUser` entity:**

A dedicated `SupportUser` content entity could model support-staff profiles separately from
Drupal accounts. This would add schema, access rules, and sync complexity with little benefit
for the assessment scope. Documented here as a future option if the product needed profiles
independent of Drupal login (e.g. external SSO mapping). **Not implemented in v1.**

---

## Testing

Automated tests focus on the state machine and validation (kernel tests) plus a functional
happy path (create → list → detail → update → transition → comment).

See **[test-strategy.md](test-strategy.md)** for the full test plan, tooling, and coverage
targets.
