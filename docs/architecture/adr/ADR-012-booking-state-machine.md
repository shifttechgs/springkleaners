# ADR-012 — Explicit booking state machine

## Status
[PROPOSED] · recommendation from this review (December 2026). Not implemented.

## Context
Transitions are scattered across five classes. The status menu accepts any status, so Pending → Completed (invoice for an unquoted job) and Declined → Completed are reachable.

## Decision
Introduce `App\Domain\Booking\BookingStateMachine` with a transition table (from, to, guard, side effects). Every controller calls `transition($booking, $to, $actor)`. Side effects (invoice number, snapshot, slot re-check) move into it, and each transition writes an audit entry.

## Alternatives
Keep the current approach and restrict the menu in the UI only; adopt a state-machine package.

## Consequences
One place to read and test the lifecycle; impossible states become impossible.

## Trade-offs
A refactor of five call sites and their tests; staff lose the free-form override (keep an explicit, audited "admin override" transition if needed).

## Evidence
`app/Enums/BookingStatus.php`, `Admin\BookingController::update`, `ClientQuoteController`, `QuoteEditorController`, `QuoteExpiry`.
