# UI Flow

Screen map and navigation for the server-rendered Support Ticket UI. All pages require
login as a user with the appropriate `support_ticket` permissions.

---

## Navigation overview

```
                    ┌─────────────────┐
                    │  Main menu link │
                    │ "Support Tickets"│
                    └────────┬────────┘
                             │
                    ┌────────▼────────┐
              ┌─────│   Ticket List   │◄──── search/filter submitted
              │     │  /support-tickets│
              │     └────────┬────────┘
              │              │ click row / title
              │     ┌────────▼────────┐
              │     │  Ticket Detail  │
              │     │/support-ticket/{id}│
              │     └───┬───┬───┬───┘
              │         │   │   │
    "Create"  │    edit│   │   │add comment
              │         │   │   │
     ┌────────▼──┐ ┌────▼───┐ ┌▼──────────┐ ┌─────────────┐
     │Create Form│ │Edit    │ │Transition │ │Comment Form │
     │/add       │ │Form    │ │Form       │ │(on detail)  │
     └─────┬─────┘ └───┬────┘ └─────┬─────┘ └──────┬──────┘
           │           │            │               │
           └───────────┴────────────┴───────────────┘
                             │
                    redirect + messenger
                             │
                    ┌────────▼────────┐
                    │  Ticket Detail  │  (or List after create)
                    │   or List       │
                    └─────────────────┘
```

---

## Screen 1 — Ticket list

**Route:** `GET /support-tickets`  
**Controller:** `TicketController::list`  
**Template:** `support-ticket-list.html.twig`

### Contents

- Page heading: "Support Tickets"
- **Search box** — keyword input (`keyword` query param)
- **Status filter** — dropdown: All, Open, In Progress, Resolved, Closed, Cancelled
- **Create ticket** button → `/support-ticket/add`
- Table: title (link), priority, status, assignee, updated date
- Pagination (if implemented)

### UI states

| State | Trigger | Display |
|-------|---------|---------|
| **Empty** | Zero tickets in database | Illustration/message: "No tickets yet." + prominent "Create ticket" button |
| **Empty search** | Keyword/filter matches nothing | "No tickets match your search." + link to clear filters |
| **Success** | Redirect after create with messenger | Green banner: "Ticket created successfully." |
| **Error** | Rare (query failure) | Red banner: "Could not load tickets. Try again." |
| **Default** | Tickets exist | Populated table |

Loading state omitted — full page server render.

---

## Screen 2 — Ticket detail

**Route:** `GET /support-ticket/{ticket}`  
**Controller:** `TicketController::view`  
**Template:** `support-ticket-detail.html.twig`

### Contents

- Title, status badge, priority badge
- Description (full text)
- Metadata: created by, assigned to, created at, updated at
- **Actions:** Edit | Change status (if transitions available)
- **Comments section:** list + inline comment form
- Breadcrumb: Support Tickets → {title}

### UI states

| State | Trigger | Display |
|-------|---------|---------|
| **Empty comments** | No comments on ticket | "No comments yet. Be the first to comment." |
| **Success** | After transition, edit, or comment | Messenger: "Status updated to In Progress" / "Comment added" |
| **Error — invalid transition** | Bad transition submit | Red alert box at top: "Cannot transition from {from} to {to}" |
| **Error — not found** | Invalid ID | Drupal 404 page |
| **Error — access** | No permission | 403 or login redirect |
| **Default** | Valid ticket | Full detail + comments + action buttons |

### Status transition control

- Button or dropdown shows **only** `TicketStateMachine::getAllowedTransitions(current)`.
- Terminal states (Closed, Cancelled): hide transition control; show read-only status badge.
- Submit → `TicketStatusForm` → success messenger or inline error.

---

## Screen 3 — Create ticket

**Route:** `GET|POST /support-ticket/add`  
**Form:** `TicketForm` (add mode)  
**Template:** Form rendered via Twig / default form theme

### Fields

- Title (text, required)
- Description (textarea, required)
- Priority (select: Low / Medium / High / Critical, default Medium)
- Assigned to (autocomplete/select of support users, optional)

Status is hidden; defaults to Open. Created by set server-side.

### Flow

1. User clicks "Create ticket" on list.
2. Fills form → Submit.
3. **Success:** redirect to detail (or list) + messenger "Ticket created."
4. **Validation error:** re-render form with inline field errors; no redirect.

### UI states

| State | Display |
|-------|---------|
| **Error — validation** | Red inline errors under title, description, priority, assignedTo |
| **Success** | Redirect + green messenger |
| **Default** | Empty form |

---

## Screen 4 — Edit ticket

**Route:** `GET|POST /support-ticket/{ticket}/edit`  
**Form:** `TicketForm` (edit mode)

### Fields

- Title, description, priority (editable)
- Assigned to (reassign)
- Status shown **read-only** (changes via transition flow only)

### Flow

1. From detail → "Edit".
2. Modify fields → Submit.
3. **Success:** redirect to detail + "Ticket updated."
4. **Validation error:** inline errors; **invalid assignee:** error on assignedTo field.

---

## Screen 5 — Status transition

**Route:** `GET|POST /support-ticket/{ticket}/transition`  
**Form:** `TicketStatusForm`  
*(May be embedded on detail page instead of separate route — either is acceptable if behaviour matches.)*

### Contents

- Current status (read-only)
- Target status (select/radio — only allowed next states)
- Confirm button

### Flow

1. User picks allowed target (e.g. Open → In Progress).
2. Submit → state machine validates → save.
3. **Success:** redirect to detail + "Status updated to In Progress."
4. **Invalid transition:** error message; status unchanged.

### UI states

| State | Display |
|-------|---------|
| **Error — invalid transition** | Prominent message: "Cannot transition from {from} to {to}" |
| **No transitions** | Control hidden on detail (terminal status) |
| **Success** | Messenger + updated status badge on detail |

---

## Screen 6 — Add comment

**Location:** Embedded on ticket detail page (or `POST /support-ticket/{ticket}/comment`)  
**Form:** `CommentForm`

### Fields

- Message (textarea, required)

### Flow

1. User types comment → Submit.
2. **Success:** page reload/detail refresh; new comment in list; messenger "Comment added."
3. **Validation error:** inline error on message field.

### Comment display

- Newest first (or oldest first — pick one; **newest first** recommended for support workflows).
- Each item: author name, timestamp, message body.

### UI states

| State | Display |
|-------|---------|
| **Empty thread** | Placeholder before first comment |
| **Error — empty message** | "Message is required." |
| **Success** | Comment appears + messenger |

---

## Search + filter flow

1. User on **Ticket list** enters keyword and/or selects status.
2. Submit → `GET /support-tickets?keyword=login&status=Open`.
3. List re-renders with filtered results; search inputs retain values.
4. **No matches:** empty-search state (not an error).
5. Clear filters → full list.

Filters persist in URL for bookmarking and shareable links.

---

## Messenger summary (success states)

| Action | Message (example) |
|--------|-------------------|
| Create ticket | "Ticket created successfully." |
| Update ticket | "Ticket updated." |
| Transition status | "Status updated to {new status}." |
| Add comment | "Comment added." |

Messages use Drupal `messenger()->addStatus()`. Errors use `addError()` or form `#markup`
for transition failures.

---

## Access and error routing

| Condition | User experience |
|-----------|-----------------|
| Not logged in | Redirect to Drupal login; return to requested page after login |
| Logged in, no permission | 403 access denied page |
| Ticket ID does not exist | 404 not found |
| Invalid transition | Stay on detail/transition form with error (no silent revert) |

---

## CSS / templates

- `support_ticket.libraries.yml` attaches `css/support-ticket.css` on list and detail routes.
- Templates use BEM-style classes: `.support-ticket-list`, `.support-ticket-detail`,
  `.support-ticket-empty`, `.support-ticket-error`, `.support-ticket-status-badge`.
- Status badges colour-coded: Open (blue), In Progress (amber), Resolved (green),
  Closed (grey), Cancelled (red).
