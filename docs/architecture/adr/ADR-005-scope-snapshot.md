# ADR-005 — Freeze the service scope onto the booking

## Status
[ACCEPTED] · [DOCUMENTED] in migration comments (August 2026) and `App\Support\ServiceSnapshot`.

## Context
Service descriptions, inclusions and add-on prices are edited in Admin. A reprinted quote or invoice must still show what the client agreed to.

## Decision
When a quote is sent or an invoice raised, copy the service name, description, inclusions, hours and selected add-ons (with unit prices and quantities) into `bookings.service_snapshot`. Documents read the snapshot; bookings without one fall back to live data. Before repricing an add-on, a migration freezes snapshots on affected bookings.

## Alternatives
Versioned service tables: more general but heavier. Reading live data: documents would change after the fact.

## Consequences
Quotes and invoices are stable records.

## Trade-offs
Duplicated text per booking; the snapshot shape is a JSON contract that code must keep reading.

## Evidence
`ServiceSnapshot::build/for/ensureStored`, migrations `add_service_snapshot_to_bookings_table`, `backfill_service_snapshots_on_issued_quotes`, `add_per_unit_window_addons`; `tests/Feature/ServiceDetailsOnDocumentsTest.php`.
