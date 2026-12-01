# ADR-008 — Client portals use unguessable token URLs

## Status
[ACCEPTED] · [INFERRED] from routes and the unique `accepted_token` column (July 2026).

## Context
Clients book once or twice a year. Asking them to create an account to accept a quote would lose bookings.

## Decision
Generate a UUID v4 per booking when it is first quoted or invoiced. `/quote/{token}` and `/invoice/{token}` resolve the booking by that token. Pages are `noindex` and disallowed in `robots.txt`.

## Alternatives
Client accounts; magic-link login; signed URLs with expiry.

## Consequences
One tap from WhatsApp to the quote; no passwords.

## Trade-offs
The link is the credential: it never expires, cannot be revoked, and exposes address and banking details to anyone it is forwarded to.

## Evidence
`routes/web.php` (`{booking:accepted_token}`), `ClientQuoteController`, `ClientInvoiceController`, migration `add_quote_fields_to_bookings_table`.
