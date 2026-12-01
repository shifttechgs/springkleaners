# ADR-007 — No payment gateway; WhatsApp-first communication

## Status
[ACCEPTED] · [DOCUMENTED] in `docs/memory.md` ("No payment gateway … don't introduce Stripe/PayPal/etc. without being asked") and `docs/instructions.md`. **Under review:** ADR-013 (proposed 2 December 2026) would supersede this for online bookings.

## Context
Local clients expect to talk to a person and pay by EFT or cash. Card fees and gateway onboarding add cost and friction for a small operator.

## Decision
Every document prints banking details; staff record deposits and payments by hand. Client-facing calls to action open WhatsApp with a pre-filled message. Since July 2026 the booking wizard saves to the database and sends emails instead of ending in WhatsApp; quote and invoice sharing still use WhatsApp.

## Alternatives
Card payments (Paystack, Yoco, PayFast, Stripe) with webhooks.

## Consequences
No PCI scope, no webhook handling, no fees.

## Trade-offs
Payment status is only as accurate as staff updates; no automatic reconciliation; banking details on documents become a fraud target (see SEC-02).

## Evidence
`App\Support\Company::bankingRows`, `InvoiceController::markPaid`, `App\Support\WhatsApp`, `resources/views/partials/banking-details*.blade.php`.
