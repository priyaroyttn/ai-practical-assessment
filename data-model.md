# Data Model

Entity-relationship view of the Support Ticket domain. All custom entities are defined in PHP
(`src/support_ticket/src/Entity/`). User records use Drupal core's `user` entity.

---

## Entity relationship diagram

```
┌─────────────────┐         assignedTo (optional)        ┌─────────────────┐
│     Ticket      │─────────────────────────────────────►│  user (core)    │
│                 │                                      │                 │
│  support_ticket │         createdBy (required)         │  users table    │
│     table       │─────────────────────────────────────►│                 │
└────────┬────────┘                                      └────────▲────────┘
         │                                                         │
         │ ticketId (required)                          createdBy (required)
         │ 1 ── *                                                    │
┌────────▼────────┐                                      ┌─────────┴────────┐
│  TicketComment  │──────────────────────────────────────│                  │
│                 │         createdBy (required)         │                  │
│ support_ticket_ │                                      └──────────────────┘
│  comment table  │
└─────────────────┘
```

---

## Ticket

**Entity type ID:** `support_ticket` (or as defined in `@ContentEntityType` annotation)  
**Base table:** `support_ticket`  
**Class:** `Drupal\support_ticket\Entity\Ticket`

| Field | Storage type | Required | Default | Description |
|-------|--------------|----------|---------|-------------|
| `id` | integer (serial) | auto | — | Primary key |
| `uuid` | uuid | auto | — | Universal identifier |
| `title` | string (255) | **yes** | — | Short summary of the issue |
| `description` | text_long | **yes** | — | Full problem description |
| `priority` | list_string | **yes** | `Medium` | See priority enum |
| `status` | list_string | **yes** | `Open` | See status enum |
| `assignedTo` | entity_reference → `user` | no | `NULL` | Support agent responsible |
| `createdBy` | entity_reference → `user` | **yes** | current user | Who opened the ticket |
| `createdAt` | `created` (timestamp) | auto | request time | Immutable creation time |
| `updatedAt` | `changed` (timestamp) | auto | request time | Last modification time |

### Priority enum

| Value | Meaning |
|-------|---------|
| `Low` | Minor issue; no urgency |
| `Medium` | Standard priority (default) |
| `High` | Needs prompt attention |
| `Critical` | Severe impact; top priority |

### Status enum

| Value | Terminal? | Description |
|-------|-----------|-------------|
| `Open` | no | Newly created; not yet worked |
| `In Progress` | no | Actively being handled |
| `Resolved` | no | Fix applied; awaiting closure |
| `Closed` | **yes** | Completed; no further action |
| `Cancelled` | **yes** | Will not be completed |

New tickets **always** start as `Open`. Clients cannot set an arbitrary initial status.

### Allowed status transitions

```
Open ──────────────► In Progress ──────► Resolved ──────► Closed
  │                       │
  └──────► Cancelled ◄────┘
```

| From | Allowed targets |
|------|-----------------|
| `Open` | `In Progress`, `Cancelled` |
| `In Progress` | `Resolved`, `Cancelled` |
| `Resolved` | `Closed` |
| `Closed` | *(none — terminal)* |
| `Cancelled` | *(none — terminal)* |

Enforced by `TicketStateMachine` service. Any other `from → to` pair is rejected.

### Relationships

| Field | Target | Cardinality | On delete |
|-------|--------|-------------|-----------|
| `assignedTo` | `user` | many tickets → one user | Set NULL or restrict (implementer's choice; document in entity handler) |
| `createdBy` | `user` | many tickets → one user | Restrict (preserve audit trail) |
| *(inverse)* | `TicketComment` via `ticketId` | one ticket → many comments | Cascade delete comments when ticket deleted (recommended) |

---

## TicketComment

**Entity type ID:** `support_ticket_comment`  
**Base table:** `support_ticket_comment`  
**Class:** `Drupal\support_ticket\Entity\TicketComment`

| Field | Storage type | Required | Default | Description |
|-------|--------------|----------|---------|-------------|
| `id` | integer (serial) | auto | — | Primary key |
| `uuid` | uuid | auto | — | Universal identifier |
| `ticketId` | entity_reference → Ticket | **yes** | — | Parent ticket |
| `message` | text_long | **yes** | — | Comment body |
| `createdBy` | entity_reference → `user` | **yes** | current user | Author |
| `createdAt` | `created` (timestamp) | auto | request time | When comment was posted |

### Relationships

| Field | Target | Cardinality | On delete |
|-------|--------|-------------|-----------|
| `ticketId` | Ticket | many comments → one ticket | Delete comment when ticket deleted |
| `createdBy` | `user` | many comments → one user | Restrict |

---

## User (Drupal core — referenced, not owned by module)

The module does **not** define a custom User entity. It references Drupal core `user`.

| Field (core) | Used by module |
|--------------|----------------|
| `uid` | Referenced as `assignedTo`, `createdBy` target ID |
| `name` | Displayed in list/detail as assignee and author |
| `mail` | Seed data identifier; not exposed in ticket UI |
| `roles` | `support_agent` role grants module permissions |

### Seed users (hook_install)

Created on module install; typical examples:

| Username | Role | Purpose |
|----------|------|---------|
| `agent.alice` | support_agent | Default assignee on sample tickets |
| `agent.bob` | support_agent | Alternate assignee |
| `agent.carol` | support_agent | Comment author variety |
| `admin.support` | support_agent + elevated | Administer permission (optional) |

Exact names/emails defined in `support_ticket.install`. No user-registration UI in module scope.

### Stretch: SupportUser (not implemented)

A custom `SupportUser` entity could hold support-specific metadata (team, shift, SLA tier)
decoupled from Drupal login. Rejected for v1 in favour of core `user` + role. See
`design-notes.md`.

---

## Indexes and query patterns

Drupal entity storage creates indexes on `id`, `uuid`, and reference columns automatically.

Common queries:

| Use case | Query approach |
|----------|----------------|
| List all tickets | Entity query on `support_ticket`, sort by `updatedAt` DESC |
| Filter by status | `->condition('status', $value)` |
| Keyword search | `->condition('title', $keyword, 'CONTAINS')` OR `description CONTAINS` (entity query or DB condition group) |
| Comments for ticket | Entity query on `support_ticket_comment` where `ticketId` = N |
| Tickets by assignee | `->condition('assignedTo', $uid)` |

---

## Persistence guarantees

- All writes go through entity storage → SQL INSERT/UPDATE.
- Data survives web server restart, PHP-FPM reload, and Drupal cache rebuild.
- Module **disable** retains data; module **uninstall** drops `support_ticket` and
  `support_ticket_comment` tables (core `users` remain).
