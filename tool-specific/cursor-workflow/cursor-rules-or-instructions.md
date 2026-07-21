# Cursor Rules or Instructions

## Project
- Assessment: AI Capability Exercise, Project Option 1 (Backend-Heavy, Support Ticket System).
- Stack: Drupal 11 custom module named `support_ticket`. PHP 8.3+. No deprecated Drupal APIs.
- The whole app is ONE custom module living at repo path `src/support_ticket/`.
- Ticket and Comment are CUSTOM CONTENT ENTITIES defined in code. The seeded User uses
  Drupal core's `user` entity (seeded via `hook_install`). Do not build a user-management UI.

## Non-negotiable domain rules
- Ticket status state machine (enforced in the BACKEND, rejected clearly in the UI):
    Open -> In Progress
    In Progress -> Resolved
    Resolved -> Closed
    Open -> Cancelled
    In Progress -> Cancelled
  Any transition not in this list must be rejected server-side with a clear error.
- Backend must validate required fields and reject invalid input (never trust the UI).
- Data must persist and survive a site restart (real DB storage, not memory/session).
- No secrets, API keys, or DB credentials in the repo.

## Entities
- Ticket: id, title, description, priority, status, assignedTo (ref: user),
  createdBy (ref: user), createdAt, updatedAt.
- Comment (TicketComment): id, ticketId (ref: ticket), message, createdBy (ref: user), createdAt.

## Engineering standards
- Follow Drupal coding standards. Use dependency injection, not `\Drupal::` in classes.
- Every non-trivial method gets a short docblock. Keep controllers thin; put state-machine
  logic in a dedicated service (`TicketStateMachine`).
- Provide integration tests proving valid transitions succeed and invalid ones are rejected.

## Working agreement
- You create all files and folders yourself; I do not write code by hand.
- Prefer small, reviewable changes. After each change, tell me exactly which files you
  created/edited and how to test the result manually.
- When I paste "LOG THIS PROMPT", append a structured entry to the named `ai-prompts/*.md` file.

## How these rules enforce standards

These rules are the single source of truth for every Cursor session in this repo. They
prevent scope creep (one module, no user-management UI), lock in the domain model (custom
entities in code, core `user` for actors), and make backend enforcement non-negotiable
(state machine, validation, persistence). Engineering standards (DI, thin controllers,
dedicated state-machine service, integration tests) keep generated code reviewable and
Drupal-idiomatic. The working agreement ensures incremental, testable changes and a
traceable prompt log in `ai-prompts/` for the assessment artifacts.
