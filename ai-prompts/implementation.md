# Implementation

Standard entry template: **Activity** · **Prompt** · **AI response summary** · **What I accepted** · **What I changed** · **What I rejected (and why)**

---

## Entry 1 — Prompt 2.1 (module scaffold)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 2.1 — module scaffold** — Create Drupal 11 module skeleton at `src/support_ticket/` (see full prompt).

**AI response summary:** Created `src/support_ticket/` module skeleton: `.info.yml`, `.module`, `.install`, placeholder YAML files, PSR-4 folders, templates/css/tests directories.

**What I accepted:** Accepted the Drupal custom module full structure with all required files/folders.

**What I changed:** Unit test folder was missing — asked to add it and update documentation to mention unit tests.

**What I rejected (and why):** Nothing.

---

## Entry 2 — Prompt 3.1 (Ticket entity + UI fixes)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 3.1 — Ticket entity** — Define Ticket content entity with base fields, list builder, routes, forms (see full prompt).
>
> Follow-up prompts in same thread:
> - **3.1.1** — Add ticket link missing on list page; fix properly.
> - **3.1.2** — Duplicate Add ticket button; hide Closed/Cancelled on create form.
> - **3.1.3** — Add close/cancel paths on edit (no bulk ops on list).

**AI response summary:** Added Ticket content entity with all base fields, list builder, access handler, forms, permissions, admin menu. Follow-up fixes addressed missing Add link, duplicate button, status field visibility on create vs edit, and transition paths for close/cancel.

**What I accepted:** Accepted the new custom entity creation (after UI fixes).

**What I changed:** Entity was not visible on UI initially (table existed in DB) — asked for corrections via prompts 3.1.1–3.1.3.

**What I rejected (and why):** Rejected bulk status operations on the ticket list page — close/cancel are handled via the edit form and the dedicated **Change status** form on the detail page instead.

---

## Entry 3 — Prompt 3.2 (Comment entity + inline UX)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 3.2 — Comment entity** — Define TicketComment entity; cascade delete behaviour (see full prompt).
>
> Follow-up **3.2.1** — Inline comment on ticket detail instead of separate admin-only flow.

**AI response summary:** Added `ticket_comment` entity, handlers, permissions, cascade delete on ticket removal. Follow-up embedded add-comment on ticket detail page.

**What I accepted:** Kept `TicketComment` as a separate content entity; accepted inline add-comment on the ticket detail page (prompt 3.2.1) after the admin-only workflow proved poor UX.

**What I changed:** Asked for inline comment on ticket page (prompt 3.2.1) instead of admin-only workflow.

**What I rejected (and why):** Rejected storing comments as plain ticket fields without a comment entity (node-style) — kept a dedicated entity for permissions, validation, and cascade delete on ticket removal.

---

## Entry 4 — Prompt 3.3 (permissions + roles)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 3.3 — permissions + roles** — Granular permissions + `support_agent` role (see full prompt).

**AI response summary:** Seven granular permissions, `support_agent` role via config install, access handlers wired, status field gated on edit form.

**What I accepted:** Ticket comment add form and permissions.

**What I changed:** Comment form was not visible initially — asked in chat to fix.

**What I rejected (and why):** Nothing.

---

## Entry 5 — Prompt 4.1 (state machine service)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 4.1 — state machine service** — `TicketStateMachine` service with exact transitions + backend enforcement (see full prompt).

**AI response summary:** Finalised `TicketStateMachine`, presave hook + entity constraint enforcement, unit tests for valid/invalid transitions.

**What I accepted:** All changes.

**What I changed:** Nothing.

**What I rejected (and why):** Nothing.

---

## Entry 6 — Prompt 5.1 (CRUD flows)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 5.1 — CRUD flows** — List, detail, create, update via Drupal entity system (see full prompt).

**AI response summary:** Verified existing entity-based CRUD; no duplicate controllers added.

**What I accepted:** No new code needed — entity flows already in place.

**What I changed:** Nothing.

**What I rejected (and why):** Rejected adding redundant `TicketController` / custom routes that duplicate entity handlers.

---

## Entry 7 — Prompt 5.2 (status transition form)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 5.2 — dedicated status-transition path** — `TicketStatusForm` + route + detail page control (see full prompt).

**AI response summary:** Added `TicketStatusForm`, `entity.ticket.transition` route, Change status button on detail page.

**What I accepted:** Changes are fine and accepted.

**What I changed:** Nothing.

**What I rejected (and why):** Nothing.

---

## Entry 8 — Prompt 5.3 (comments)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 5.3 — comments** — CommentForm, detail rendering, backend validation (see full prompt).

**AI response summary:** Comment flow already present; changed display order to newest-first (`created DESC`).

**What I accepted:** Add comment and display comment was already added.

**What I changed:** Updated comments display order to newest-first.

**What I rejected (and why):** Nothing.

---

## Entry 9 — Prompt 5.4 (search + filter)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 5.4 — search + status filter** — Keyword + status filter on list via entity query (see full prompt).
>
> Follow-up — Fix error on `/admin/content/support-tickets` after filter form added.

**AI response summary:** Added `TicketListFilterForm`, URL-persisted filters, entity query filters, empty states, filter CSS.

**What I accepted:** All changes.

**What I changed:** Asked in chat to fix list page error after initial filter implementation.

**What I rejected (and why):** Nothing.

---

## Entry 10 — Prompt 6.1 (JSON:API + transition API)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 6.1 — clean Backend API** — JSON:API for entities + `POST /api/support-ticket/{ticket}/transition` (see full prompt).

**AI response summary:** JSON:API resource types documented; `read_only = FALSE` on install; `TicketTransitionApiController` with 400/422/200 responses; `api-contract.md` rewritten.

**What I accepted:** Verified JSON:API working fine.

**What I changed:** Nothing.

**What I rejected (and why):** Nothing at implementation time. (Later declined to roll back JSON:API `read_only = FALSE` during code review — see `ai-prompts/code-review.md` Entry 2.)

---

## Entry 11 — Prompt 6.2 (Twig templates + UI states)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 6.2 — Twig templates + UI states** — List/detail/empty-state templates + CSS (see full prompt).

**AI response summary:** Three Twig templates, theme hooks, list/detail restructure, empty/success/error styling on forms.

**What I accepted:** All templates with minimal CSS changes.

**What I changed:** Incorrect service was added on ticket view page — corrected that.

**What I rejected (and why):** Nothing.

---

## Entry 12 — Prompt 7.1 (seed data + database docs)

**Activity:** implementation

**Prompt (verbatim or summary):**
> **Prompt 7.1 — seed data + database docs** — `hook_install` seed + setup/schema/seed READMEs (see full prompt).

**AI response summary:** `SupportTicketSeedData`, 4 users, 6 `SEED:` tickets, comments, idempotent guards, `database/setup-notes.md` and related docs.

**What I accepted:** New tickets and users added.

**What I changed:** Nothing.

**What I rejected (and why):** Nothing.

---

## Related work logged elsewhere

Comment form debugging fixes (lazy builder, dedicated POST route) are in **`ai-prompts/debugging.md`** (commit `23f2134`). Post-review access/cache/DI fixes are in **`ai-prompts/code-review.md`** (commit `80da93b`).
