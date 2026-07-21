# Spec

Concise technical specification for the `support_ticket` Drupal 11 module.

---

## Module

| Property | Value |
|----------|-------|
| Machine name | `support_ticket` |
| Repo path | `src/support_ticket/` |
| PHP | 8.3+ |
| Drupal | 11.x (`core_version_requirement: ^11`) |
| Namespace | `Drupal\support_ticket` |

---

## Entities

### Ticket (`support_ticket`)

| Field | Type | Required | Default | Notes |
|-------|------|----------|---------|-------|
| id | integer | auto | — | Primary key |
| uuid | uuid | auto | — | |
| title | string | yes | — | Max length per field definition |
| description | text_long | yes | — | |
| priority | list_string | yes | Medium | `Low`, `Medium`, `High`, `Critical` |
| status | list_string | yes | Open | See transitions below |
| assignedTo | entity_reference → user | no | null | Must reference existing user if set |
| createdBy | entity_reference → user | yes | current user | Set on create |
| createdAt | created | auto | now | |
| updatedAt | changed | auto | now | |

**Base table:** `support_ticket`

### TicketComment (`support_ticket_comment`)

| Field | Type | Required | Default | Notes |
|-------|------|----------|---------|-------|
| id | integer | auto | — | |
| uuid | uuid | auto | — | |
| ticketId | entity_reference → ticket | yes | — | Parent ticket |
| message | text_long | yes | — | Non-empty |
| createdBy | entity_reference → user | yes | current user | |
| createdAt | created | auto | now | |

**Base table:** `support_ticket_comment`

### User (Drupal core)

- Seeded via `hook_install`; no custom user-management UI.
- Referenced by `Ticket.createdBy`, `Ticket.assignedTo`, `TicketComment.createdBy`.
- Default role: `support_agent` with module permissions.

---

## Status values

`Open` · `In Progress` · `Resolved` · `Closed` · `Cancelled`

New tickets always start as **Open**.

---

## Transitions

Enforced by `TicketStateMachine` service at the backend (forms, entity presave, API).

| From | To |
|------|-----|
| Open | In Progress |
| In Progress | Resolved |
| Resolved | Closed |
| Open | Cancelled |
| In Progress | Cancelled |

All other transitions are **invalid** and must be rejected with a clear error naming
`from` and `to` states. No transition out of `Closed` or `Cancelled`.

**Service methods:**
- `getAllowedTransitions(string $current): array`
- `isValidTransition(string $from, string $to): bool`
- `assertTransition(string $from, string $to): void` — throws on invalid

---

## Endpoints

### UI routes (Drupal controllers/forms)

| Method | Path (example) | Purpose |
|--------|----------------|---------|
| GET | `/support-tickets` | List tickets (with search/filter query params) |
| GET | `/support-ticket/{ticket}` | Ticket detail + comments + transition control |
| GET/POST | `/support-ticket/add` | Create ticket |
| GET/POST | `/support-ticket/{ticket}/edit` | Update fields + reassign |
| GET/POST | `/support-ticket/{ticket}/transition` | Status transition form |
| POST | `/support-ticket/{ticket}/comment` | Add comment |

Exact paths defined in `support_ticket.routing.yml`.

### JSON:API (entity resources)

| Resource | Operations |
|----------|------------|
| `support_ticket--ticket` | GET collection, GET individual, POST, PATCH |
| `support_ticket--ticket_comment` | GET collection, GET individual, POST |

Standard JSON:API paths under `/jsonapi/support_ticket/ticket` and
`/jsonapi/support_ticket/ticket_comment` (exact paths depend on entity type ID).

### Custom REST transition

| Method | Path | Request | Success | Error |
|--------|------|---------|---------|-------|
| POST | `/api/support-ticket/{ticket}/transition` | `{"to": "In Progress"}` | `200` + updated ticket JSON | `422` + `{"error": "Cannot transition from Open to Closed"}` |

Status changes via PATCH on JSON:API must also pass through `TicketStateMachine`.

---

## Validation rules

| Rule | Applies to |
|------|------------|
| title non-empty | Ticket create/update |
| description non-empty | Ticket create/update |
| priority ∈ {Low, Medium, High, Critical} | Ticket create/update |
| status ∈ allowed values; create defaults to Open | Ticket create |
| status change ∈ allowed transitions | Ticket transition |
| assignedTo references existing user UID or is empty | Ticket create/update |
| createdBy set to authenticated user on create | Ticket, Comment |
| message non-empty | Comment create |
| ticketId references existing ticket | Comment create |
| Authenticated user with correct permission | All operations |

Validation runs in PHP (entity constraints, form validation, API controllers). UI hints are
supplementary only.

---

## Permissions

| Permission | Grants |
|------------|--------|
| `view support tickets` | List and view tickets/comments |
| `create support tickets` | Create tickets |
| `edit support tickets` | Update fields, reassign |
| `transition support ticket status` | Change status via allowed transitions |
| `add support ticket comments` | Add comments |
| `administer support tickets` | Full entity admin (optional) |

---

## Persistence

- Entity storage via Drupal DB layer (MySQL/MariaDB).
- Schema created on module enable; seed data in `hook_install`.
- Data survives restarts; uninstall removes custom tables.

---

## Out of scope

- User registration / account management UI
- Custom `SupportUser` entity (stretch only)
- Email notifications
- File attachments
- Multi-tenant / org isolation
