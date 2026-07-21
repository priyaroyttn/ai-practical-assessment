# Tasks

Ordered, checkable task list for building `support_ticket`. Complete in sequence; verify each
step before moving on.

---

## 1. Module scaffold

- [ ] Create `src/support_ticket/support_ticket.info.yml` (Drupal 11, package Custom)
- [ ] Create `support_ticket.module` with file docblock and `hook_help` stub
- [ ] Create `support_ticket.install` with empty install/uninstall hooks
- [ ] Create `support_ticket.routing.yml`, `support_ticket.links.menu.yml`, `support_ticket.permissions.yml`, `support_ticket.services.yml`
- [ ] Create PSR-4 folders: `src/Entity/`, `src/StateMachine/`, `src/Controller/`, `src/Form/`
- [ ] Create `templates/`, `css/`, `tests/src/Unit/`, `tests/src/Kernel/`, `tests/src/Functional/`
- [ ] Verify: copy module to site, `drush en support_ticket -y`

## 2. Ticket entity

- [ ] Define `Ticket` content entity (`base_table: support_ticket`)
- [ ] Add base fields: id, uuid, title, description, priority, status, assignedTo, createdBy, createdAt, updatedAt
- [ ] Add list builder, form/view handlers, canonical/add/edit routes
- [ ] Centralise priority/status allowed values in callbacks
- [ ] Verify: entity schema installed; add form loads

## 3. Comment entity

- [ ] Define `TicketComment` content entity (`base_table: support_ticket_comment`)
- [ ] Add base fields: id, uuid, ticketId, message, createdBy, createdAt
- [ ] Add list builder, form/view handlers, permissions
- [ ] Document ticket-delete behaviour for comments (cascade or restrict)
- [ ] Verify: comment entity installs cleanly

## 4. Seed users

- [ ] Populate `support_ticket.permissions.yml` (view, create, edit, transition, comment, administer)
- [ ] Add `support_agent` role via `config/install` if used
- [ ] In `hook_install`, seed 3–4 support users with role assignment (idempotent guards)
- [ ] Wire entity access to permissions
- [ ] Verify: seed users exist after `drush en support_ticket -y`

## 5. State-machine service

- [ ] Create `TicketStateMachine` service (`getAllowedTransitions`, `isValidTransition`, `assertTransition`)
- [ ] Register in `support_ticket.services.yml`
- [ ] Enforce transitions on ticket status change (presave or dedicated method)
- [ ] Allow initial create with status Open only
- [ ] Verify: Open → Closed rejected with clear error

## 6. CRUD controllers/forms

- [ ] `TicketController::list` — load tickets from DB, show key columns
- [ ] `TicketController::view` — detail page with all fields
- [ ] `TicketForm` — create with required-field validation
- [ ] `TicketForm` edit mode — update title, description, priority, assignedTo
- [ ] Wire routes and menu link
- [ ] Verify: create → list → detail → edit flow works

## 7. Status-transition endpoint

- [ ] `TicketStatusForm` (or controller action) showing only allowed next statuses
- [ ] Custom REST route `POST /api/support-ticket/{ticket}/transition` with `{"to": "<status>"}`
- [ ] Return 200 on success, 422 with clear error on invalid transition
- [ ] Add transition control on ticket detail page
- [ ] Verify: valid transition saves; invalid transition rejected in UI and API

## 8. Comments

- [ ] `CommentForm` — message required, createdBy = current user, ticketId set
- [ ] Render comments on ticket detail (newest-first or chronological — pick one, document it)
- [ ] Backend-validate non-empty message and existing ticket
- [ ] Verify: comment appears on detail after submit

## 9. Search + status filter

- [ ] Keyword search on title and description (entity query API, parameterised)
- [ ] Status dropdown filter (All + each status value)
- [ ] Combine search and filter; persist in URL query string
- [ ] Empty state when no matches
- [ ] Verify: filter + search return correct subsets

## 10. UI templates with empty/error states

- [ ] Twig templates for list and detail pages
- [ ] CSS library via `support_ticket.libraries.yml`
- [ ] Empty state: no tickets / no search results
- [ ] Success messages via Drupal messenger (created, updated, commented, transitioned)
- [ ] Error states: inline validation; prominent invalid-transition message
- [ ] Verify: each state visible in browser

## 11. JSON:API/REST exposure

- [ ] Enable JSON:API for Ticket and TicketComment entities
- [ ] Document list, detail, create, update endpoints in `api-contract.md`
- [ ] Document transition endpoint request/response/error shapes
- [ ] Verify: JSON:API returns entity JSON; transition endpoint matches contract

## 12. Tests

- [ ] Unit tests: `TicketStateMachine` valid/invalid transitions (no full Drupal bootstrap)
- [ ] Kernel tests: each valid transition passes
- [ ] Kernel tests: invalid transitions rejected (skip, backward, terminal)
- [ ] Kernel tests: required-field validation on ticket and comment
- [ ] Functional test: create → list → detail → update → transition → comment
- [ ] Record results in `test-results.md`
- [ ] Verify: test suite runs green

## 13. Docs

- [ ] Finalise `api-contract.md`, `data-model.md`, `ui-flow.md`, `design-notes.md`
- [ ] Write `database/setup-notes.md`, update schema/seed READMEs
- [ ] Update root `README.md` with project overview and quick start
- [ ] Complete `ai-prompts/` log entries and reflection artifacts
- [ ] Verify: documentation acceptance criteria checked off
