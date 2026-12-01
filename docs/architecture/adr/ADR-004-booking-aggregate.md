# ADR-004 — One bookings row carries request, quote, invoice and payment

## Status
[ACCEPTED] · [DOCUMENTED] in `docs/instructions.md` ("No new Invoice model/table was introduced").

## Context
Each job is quoted once, invoiced once and paid once (plus an optional deposit). Separate tables would mostly hold one row per booking.

## Decision
Add quote, invoice, deposit and payment columns to `bookings` instead of creating `quotes`, `invoices` and `payments` tables. Invoice state is derived (`isInvoiced`, `isPriceLocked`, `invoiceNeedsResend`).

## Alternatives
Normalised `quotes` / `invoices` / `payments` tables: needed for partial payments, credit notes or multiple invoices per job, none of which the business does.

## Consequences
Simple queries, no joins for the dashboard, one record to load on every page.

## Trade-offs
A 48-column table; no history of earlier quotes or payment events; partial payments, refunds and credit notes are impossible without a redesign.

## Evidence
Migrations `add_quote_fields_to_bookings_table`, `add_invoicing_and_payments_to_bookings_table`, `add_quote_items_to_bookings_table`, `add_invoice_revision_fields_to_bookings_table`; `app/Models/Booking.php`.
