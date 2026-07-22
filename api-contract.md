# API Contract

HTTP API for the Support Ticket Management System. It combines **JSON:API** (Drupal core) for
entity CRUD and **one custom REST route** for guarded status transitions.

**Base URL:** `http://{site-host}` (local example: `http://127.0.0.1:51415`)

**Authentication:** Session cookie (browser) — the module registers the custom transition route
with `cookie` auth. All endpoints require an authenticated user with the relevant permission.

**Content types:**
- JSON:API: `application/vnd.api+json`
- Custom REST route: `application/json`

## Resource types (real, verified)

| Entity | JSON:API resource type | Base path |
|--------|------------------------|-----------|
| Ticket | `ticket--ticket` | `/jsonapi/ticket/ticket` |
| Comment | `ticket_comment--ticket_comment` | `/jsonapi/ticket_comment/ticket_comment` |

> These entities have no bundles, so the JSON:API bundle segment repeats the entity type id.
> In JSON:API, a resource's `id` is the entity **UUID**; the numeric id is exposed as the
> attribute `drupal_internal__id` (and `drupal_internal__id` on comments too).

## One-time setup

JSON:API core ships **read-only** by default. This module enables writes on install
(`support_ticket_install()` / update `support_ticket_update_10002()` set
`jsonapi.settings:read_only = FALSE`). Access remains fully gated per entity by the module's
permissions and access-control handlers.

For cookie-authenticated **write** requests (JSON:API POST/PATCH/DELETE and the custom transition
route) you must send a CSRF token header:

```
GET /session/token            # returns a token string
X-CSRF-Token: <token>         # send on every unsafe request
```

---

## 1. List tickets

| Property | Value |
|----------|-------|
| **Method** | `GET` |
| **Path (JSON:API)** | `/jsonapi/ticket/ticket` |
| **Path (UI)** | `/admin/content/support-tickets` |
| **Purpose** | Return all tickets the current user may view |

### Query parameters (JSON:API)

| Param | Example | Purpose |
|-------|---------|---------|
| `page[offset]` | `0` | Pagination offset |
| `page[limit]` | `25` | Page size |
| `sort` | `-changed` | Sort by updatedAt descending |
| `filter[status]` | `Open` | Filter by status |

### Response JSON (JSON:API — 200)

```json
{
  "jsonapi": { "version": "1.0" },
  "data": [
    {
      "type": "ticket--ticket",
      "id": "3f2a9c1e-...-uuid",
      "attributes": {
        "drupal_internal__id": 1,
        "title": "Login page returns 500",
        "description": "Users cannot log in since yesterday.",
        "priority": "High",
        "status": "Open",
        "created": "2026-07-20T10:00:00+00:00",
        "changed": "2026-07-20T10:00:00+00:00"
      },
      "relationships": {
        "assigned_to": { "data": { "type": "user--user", "id": "<user-uuid>" } },
        "created_by": { "data": { "type": "user--user", "id": "<user-uuid>" } }
      }
    }
  ],
  "links": { "self": { "href": "http://127.0.0.1:51415/jsonapi/ticket/ticket" } }
}
```

### Validation / errors

- Requires `view support tickets`.
- `401` not authenticated · `403` forbidden.

---

## 2. Ticket detail

| Property | Value |
|----------|-------|
| **Method** | `GET` |
| **Path (JSON:API)** | `/jsonapi/ticket/ticket/{uuid}` |
| **Path (UI)** | `/support-ticket/{id}` |
| **Purpose** | Return one ticket with all fields |

### Response JSON (JSON:API — 200)

```json
{
  "data": {
    "type": "ticket--ticket",
    "id": "3f2a9c1e-...-uuid",
    "attributes": {
      "drupal_internal__id": 1,
      "title": "Login page returns 500",
      "description": "Users cannot log in since yesterday.",
      "priority": "High",
      "status": "In Progress",
      "created": "2026-07-20T10:00:00+00:00",
      "changed": "2026-07-21T08:30:00+00:00"
    },
    "relationships": {
      "assigned_to": { "data": { "type": "user--user", "id": "<user-uuid>" } },
      "created_by": { "data": { "type": "user--user", "id": "<user-uuid>" } }
    }
  }
}
```

Fetch the ticket's comments via:

`GET /jsonapi/ticket_comment/ticket_comment?filter[ticket_id.id]={ticket-uuid}&sort=-created`

### Validation / errors

- Requires `view support tickets`.
- `404` not found · `403` access denied.

---

## 3. Create ticket

| Property | Value |
|----------|-------|
| **Method** | `POST` |
| **Path (JSON:API)** | `/jsonapi/ticket/ticket` |
| **Path (UI)** | `/admin/content/support-tickets/add` (form) |
| **Purpose** | Create a new ticket (server forces status `Open`) |

### Request JSON (JSON:API)

```json
{
  "data": {
    "type": "ticket--ticket",
    "attributes": {
      "title": "Payment gateway timeout",
      "description": "Checkout fails after 30 seconds on production.",
      "priority": "Critical"
    },
    "relationships": {
      "assigned_to": { "data": { "type": "user--user", "id": "<user-uuid>" } }
    }
  }
}
```

`status` defaults to `Open`; `created_by` is set from the current user.

### Response JSON (201)

The created `ticket--ticket` resource (same shape as detail).

### Validation rules

| Rule | Error if violated |
|------|-------------------|
| `title` non-empty | `422` field error |
| `description` non-empty | `422` field error |
| `priority` ∈ {Low, Medium, High, Critical} | `422` field error |
| `assigned_to` references an existing user or omitted | `422` field error |
| Permission `create support tickets` | `403` |

---

## 4. Update ticket

| Property | Value |
|----------|-------|
| **Method** | `PATCH` |
| **Path (JSON:API)** | `/jsonapi/ticket/ticket/{uuid}` |
| **Path (UI)** | `/support-ticket/{id}/edit` (form) |
| **Purpose** | Update title, description, priority, assignedTo |

Prefer the transition endpoint (section 5) for `status`. A status change sent via PATCH is
still validated by the state-machine constraint and rejected (`422`) if the move is not allowed.

### Request JSON

```json
{
  "data": {
    "type": "ticket--ticket",
    "id": "3f2a9c1e-...-uuid",
    "attributes": { "title": "Login page returns 500 — updated", "priority": "Medium" }
  }
}
```

### Errors

- `422` validation failure · `404` not found · `403` forbidden (`edit support tickets`).

---

## 5. Transition status (custom route)

| Property | Value |
|----------|-------|
| **Method** | `POST` |
| **Path** | `/api/support-ticket/{ticket}/transition` |
| **Auth** | Cookie + `X-CSRF-Token` header |
| **Purpose** | Move a ticket to a new status through `TicketStateMachine` |

`{ticket}` is the **numeric ticket ID**.

### Request JSON

```json
{ "to": "In Progress" }
```

### Response JSON (200)

```json
{
  "ticket": {
    "id": 1,
    "title": "Login page returns 500",
    "description": "Users cannot log in since yesterday.",
    "priority": "High",
    "status": "In Progress",
    "assignedTo": 2,
    "createdBy": 1,
    "createdAt": "2026-07-20T10:00:00+00:00",
    "updatedAt": "2026-07-21T09:15:00+00:00"
  }
}
```

### Allowed transitions (state machine)

```
Open        -> In Progress | Cancelled
In Progress -> Resolved | Cancelled
Resolved    -> Closed
Closed      -> (none)
Cancelled   -> (none)
```

### Validation rules

| Rule | Result if violated |
|------|--------------------|
| Body is a JSON object | `400 {"error": "Request body must be a JSON object."}` |
| `to` present, non-empty string | `400 {"error": "Missing or invalid \"to\" status."}` |
| `to` is a known status value | `400 {"error": "Unknown status \"...\"."}` |
| Transition allowed by state machine | `422 {"error": "Cannot transition from Open to Closed."}` |
| Ticket exists | `404` (route param upcasting) |
| Permission `transition support ticket status` (or `administer support tickets`) | `403` |
| Valid CSRF token header (cookie auth) | `403` |

A same-status request (`to` equals the current status) is a no-op and returns `200` unchanged.

### Example (curl)

```bash
TOKEN=$(curl -s --cookie cookies.txt http://127.0.0.1:51415/session/token)
curl -s -X POST \
  --cookie cookies.txt \
  -H "Content-Type: application/json" \
  -H "X-CSRF-Token: $TOKEN" \
  -d '{"to":"In Progress"}' \
  http://127.0.0.1:51415/api/support-ticket/1/transition
```

---

## 6. Add comment

| Property | Value |
|----------|-------|
| **Method** | `POST` |
| **Path (JSON:API)** | `/jsonapi/ticket_comment/ticket_comment` |
| **Path (UI)** | Add-comment form embedded on `/support-ticket/{id}` |
| **Purpose** | Add a comment to a ticket |

### Request JSON (JSON:API)

```json
{
  "data": {
    "type": "ticket_comment--ticket_comment",
    "attributes": { "message": "Reproduced on staging. Escalating to infra." },
    "relationships": {
      "ticket_id": { "data": { "type": "ticket--ticket", "id": "<ticket-uuid>" } }
    }
  }
}
```

`created_by` is set from the current user server-side.

### Response JSON (201)

The created `ticket_comment--ticket_comment` resource.

### Validation rules

| Rule | Error if violated |
|------|-------------------|
| `message` non-empty | `422` |
| `ticket_id` references an existing ticket | `422` |
| Permission `add support ticket comments` | `403` |

---

## 7. Search + filter

| Property | Value |
|----------|-------|
| **Method** | `GET` |
| **Path (UI)** | `/admin/content/support-tickets?keyword={q}&status={status}` |
| **Path (JSON:API)** | `/jsonapi/ticket/ticket` with filters (below) |
| **Purpose** | Find tickets by keyword and/or status |

### UI route parameters

| Param | Required | Example | Purpose |
|-------|----------|---------|---------|
| `keyword` | no | `login` | Match title or description (CONTAINS) |
| `status` | no | `Open` | Exact status match; omit for all |

### JSON:API equivalent

```
GET /jsonapi/ticket/ticket
  ?filter[kw][group][conjunction]=OR
  &filter[t][condition][path]=title&filter[t][condition][operator]=CONTAINS&filter[t][condition][value]=login&filter[t][condition][memberOf]=kw
  &filter[d][condition][path]=description&filter[d][condition][operator]=CONTAINS&filter[d][condition][value]=login&filter[d][condition][memberOf]=kw
  &filter[status]=Open
```

Empty `data: []` when nothing matches (not an error).

---

## Common error envelopes

**JSON:API** (sections 1–4, 6):

```json
{
  "errors": [
    {
      "status": "422",
      "title": "Unprocessable Entity",
      "detail": "title: This value should not be null.",
      "source": { "pointer": "/data/attributes/title" }
    }
  ]
}
```

**Custom transition route** (section 5): `{ "error": "<human-readable message>" }`.

---

## Permission matrix

| Endpoint | Permission |
|----------|------------|
| List / detail / search | `view support tickets` |
| Create | `create support tickets` |
| Update | `edit support tickets` |
| Transition | `transition support ticket status` (or `administer support tickets`) |
| Add comment | `add support ticket comments` |

---

## Versioning notes

- JSON:API response field names use the entity machine names (`assigned_to`, `created_by`,
  `ticket_id`). The custom transition route uses camelCase (`assignedTo`, `createdBy`).
- The custom transition route is versioned implicitly with the module; no `/v1` prefix in v1.
