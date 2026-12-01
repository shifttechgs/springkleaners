# ADR-013 — Take deposits and full payments online with Paystack

## Status
[PROPOSED] · 2 December 2026. Would supersede ADR-007 for bookings made online, and partly supersede ADR-004 for money (a `payments` ledger instead of single columns). Design: chapter 19, `features/ONLINE_PAYMENTS.md`.

## Context
Online bookings hold one of only two daily slots for five days without commitment, which invites no-shows and fake bookings (SEC-01 limits volume but not intent). The business wants a slot to be reserved only when the client pays a deposit or the full amount. Clients are in South Africa and expect card and instant EFT.

## Decision
Add a Paystack checkout as the last step of every booking flow. The server prices the job from Admin prices, holds the slot as `awaiting_payment` for 30 minutes, initializes a Paystack transaction, and confirms the booking only after a signed webhook plus a server-side verify with matching amount and currency. Record every payment, online or manual, in a new `payments` ledger. Refunds are admin-only through the Paystack API.

## Alternatives
- **Keep EFT only, ask for proof of payment:** no integration cost, but slow, manual, and slots are still held without money.
- **Yoco, Ozow, PayFast, Stripe:** viable; Paystack chosen by the business. Ozow covers instant EFT only; Stripe's South African availability and local-method coverage were not preferred.
- **Payment links sent by staff after quoting:** less build, but the slot is still unpaid while it is held, which is the problem.

## Consequences
Confirmed bookings arrive without staff quoting; no-shows cost the client the deposit; revenue can be reported as cash received. Prices shown at booking become binding estimates, so lines are frozen at checkout.

## Trade-offs
Card fees on every booking; a new external dependency in the booking path (mitigated by the WhatsApp fallback); PCI, POPIA and Terms updates; webhook and refund edge cases to maintain; Paystack KYC before launch.

## Evidence
Current flow: `BookingController::reserve`, `Booking::withDateLock`, `QuoteExpiry`, `QuotePricing`, `InvoiceController::markDepositPaid`, `markPaid`. Design: `docs/architecture/features/ONLINE_PAYMENTS.md`, diagrams D-33 to D-39, `features/payments-simulator.html`.
