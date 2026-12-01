# Feature Design — Deposit or Full Payment at Booking (Paystack)

Part of SK-ARCH-001. This file holds chapter 19. Status: **Proposed, not built.** Written 2 December 2026 against `main` @ `017283c`. Decision record: [ADR-013](../adr/ADR-013-online-payments-paystack.md). Interactive walkthrough: **[Payments Flow Simulator](https://claude.ai/artifact/26NJ5XN59w6UpgCCLUhKmm)** (source `docs/architecture/features/payments-simulator.html`; open the file in a browser to run it locally).

## 19 — Feature design: deposit or full payment at booking

### Summary

Today a website booking holds a slot for five days without any money changing hands, and every payment is an EFT or cash amount that staff record by hand (ADR-007). This feature lets a client **pay a deposit or the full amount with Paystack as the last step of booking**, and only a successful payment confirms the slot. The balance can be paid online from the invoice, and staff can still record EFT and cash.

[PLANNED] Everything in this chapter is a design. Where it says "today", it describes the code at `017283c`.

### Goals and non-goals

| Goals | Non-goals |
|---|---|
| Client chooses **deposit** or **full payment** at the end of every booking flow (hero card, phone sheet, `/book`) | Storing card details (Paystack holds them; we never see a card number) |
| A slot is **confirmed only by a verified payment**; unpaid attempts release the slot quickly | Subscriptions or automatic recurring billing |
| The amount charged is **worked out on the server** from Admin prices, never from the browser | Self-service refunds by clients |
| The client can **pay the balance or a price increase online** from the existing quote and invoice links | Other currencies |
| Staff see a **payments ledger** per booking and can **refund** (admin only) | Replacing EFT or cash: both stay as manual entries |
| Dashboard revenue can finally show **cash received**, not only completed jobs | Accounting integration (later, see chapter 18) |

### What changes for each person

| Person | Today | With this feature |
|---|---|---|
| Client | Requests a slot, waits for a quote, accepts, pays by EFT after the job | Sees the price, pays a deposit or everything, gets an instant confirmation and receipt; pays any balance by card from the invoice link |
| Staff | Quote every booking by hand, chase acceptance, mark deposit and payment received | Paid bookings arrive already confirmed; staff only re-quote if the property check changes the price; payments appear by themselves |
| Admin | Same as staff | Can issue refunds; gets alerts on refunds (same pattern as the banking alert, SEC-02) |
| Business | No money until after the job; no-shows cost a slot | Deposit up front cuts no-shows and fake bookings; cash flow earlier |

### Business rules

| # | Rule | Default (recommended) | Owner decision |
|---|---|---|---|
| PR-01 | The amount is calculated on the server from the live Admin prices using the existing automatic quote lines (`QuotePricing::automaticLineItems`). The browser's `subtotal`/`total` are ignored for money. | — | — |
| PR-02 | The quote lines and total are **frozen** on the booking at checkout (`quote_items`, `quoted_price`), because automatic lines read live prices and a later price change in Admin must not change what was paid for. | — | — |
| PR-03 | **Deposit** = a percentage of the total, rounded **up** to the nearest R10, with a minimum, never more than the total. | 30 %, minimum R300 | D2 |
| PR-04 | **Full payment** = 100 % of the total. | No discount | D3 |
| PR-05 | Starting checkout holds the slot as `awaiting_payment` for a short time. Held slots count towards the two-a-day capacity exactly like today's statuses. | 30 minutes | D6 |
| PR-06 | A slot is confirmed (`accepted`) only when the server has **verified** the payment with Paystack and the amount and currency match. The browser's "success" is never trusted. | — | — |
| PR-07 | A booking that has any successful payment is **never auto-expired** by `QuoteExpiry`. | — | — |
| PR-08 | If the property check **raises** the price, the client approves it on their quote link (today's re-acceptance flow) and the difference joins the balance, payable online or by EFT. | — | — |
| PR-09 | If the price **drops**: with a deposit, the balance simply shrinks; when paid in full, an admin refunds the difference through Paystack. | — | — |
| PR-10 | The **balance** (total − payments) is due after the job; the invoice link gets a "Pay balance" button. EFT and cash stay available and are recorded by staff. | — | D7 |
| PR-11 | **Cancellation**: free up to 48 hours before the slot; later than that the deposit amount is kept and anything above it is refunded. | 48 h, deposit kept | D4 |
| PR-12 | Rescheduling keeps all payments on the booking; it uses the existing quote-editor move under the date lock. | — | — |
| PR-13 | **Refunds are admin-only**, always through Paystack for Paystack payments, and every refund emails all admins. | — | D8 |
| PR-14 | If a payment succeeds after its hold expired **and** someone else took the slot, the booking is flagged `slot_conflict`, staff are alerted immediately, and they reschedule or refund. | — | — |
| PR-15 | Whether a client can still **request without paying** (today's flow) for bookable services. | Required to hold a slot online; WhatsApp link for anyone who can't pay by card | D1 |

### Owner decisions needed before build

| ID | Decision | Recommendation | Why it matters |
|---|---|---|---|
| D1 | Is payment **required** to hold a slot online, or optional? | Required. Keep a "Prefer to pay by EFT? WhatsApp us" link. | Optional payment keeps the fake-booking and no-show problem; required may lose a few bookings. |
| D2 | Deposit size | 30 % rounded up to R10, minimum R300 | Deep Cleaning at R1,850 → R560 deposit. Too low doesn't deter no-shows; too high hurts conversion. |
| D3 | Discount for paying in full? | None at launch; measure the deposit/full split first | A discount is easy to add later, awkward to remove. |
| D4 | Cancellation and refund policy | Free ≥ 48 h before; deposit kept inside 48 h | Must go into the Terms of Service before launch; Paystack fees on refunded payments may not be returned [UNVERIFIED]. |
| D5 | Card fees: absorb or pass on? | Absorb; prices already include margin | Surcharges complicate every amount on the site. |
| D6 | Hold length during checkout | 30 minutes | Long enough for 3-D Secure and Instant EFT; short enough that abandoned attempts don't block the calendar. |
| D7 | Balance: online, EFT, or both? | Both | Some clients will always prefer EFT. |
| D8 | Who may refund? | Admins only, with email alert | Refunds move money out; same reasoning as SEC-02. |
| D9 | Paystack account | Business account in the company's name (reg. 2021/363748/07), settlement to the Nedbank business account | KYC can take days; it gates the live launch, not the build. |

### Booking lifecycle

![D-37 · Online payments — booking status with the new AwaitingPayment state (planned)](../diagrams/rendered/D-37-pay-states.svg)

*Figure D-37. Two new statuses: `awaiting_payment` (holds the slot during checkout) and `cancelled` (today a cancelled job has to be marked Declined). A verified payment moves straight to `accepted`, which the calendar already shows as confirmed. `Pending` stays for quote-only services and, if D1 says so, for unpaid requests.*

### Checkout flow

![D-34 · Online payments — checkout workflow swimlane (planned)](../diagrams/rendered/D-34-pay-checkout-flow.svg)

*Figure D-34. Every unhappy path ends with the slot released automatically: a declined card, a closed payment window and an abandoned tab all fall to the hold-expiry sweep.*

![D-35 · Online payments — checkout, webhook and verification sequence (planned)](../diagrams/rendered/D-35-pay-sequence.svg)

*Figure D-35. Three independent checks stand between a request and a confirmed booking: the webhook signature, a server-to-server verify call, and an exact match on reference, amount and currency.*

### After booking

![D-36 · Online payments — after booking: price changes, balance and refunds (planned)](../diagrams/rendered/D-36-pay-after-booking.svg)

*Figure D-36. Builds on flows that already exist: price changes go through the quote editor and the client's quote link; the balance goes through the invoice link.*

### Architecture

![D-33 · Online payments — containers and trust boundaries (planned)](../diagrams/rendered/D-33-pay-container.svg)

*Figure D-33. Still one Laravel application (ADR-001). The new code is a small `app/Payments` module plus two controllers. Paystack is the only new external system.*

| New component | Responsibility | Builds on |
|---|---|---|
| `App\Payments\PaystackClient` | Thin wrapper over the Paystack REST API: `initialize`, `verify`, `refund`. Laravel `Http` client, 15 s timeout, secret key from config. | `App\Support\Distance` pattern |
| `App\Payments\PaymentService` | Works out amounts (`DepositPolicy`), creates ledger rows, `settle()` after verification, moves the booking status, sends emails. The only class allowed to mark money as received. | `QuotePricing`, `ServiceSnapshot` |
| `App\Payments\DepositPolicy` | Percentage, rounding, minimum (PR-03). Config-driven. | `config/cleaning_services.php` |
| `CheckoutController` | `POST /book/checkout`, `GET /book/checkout/{reference}/return`, `GET /book/checkout/{reference}/status` | `BookingController::reserve` (validation, lock, rate limit, honeypot) |
| `PaystackWebhookController` | `POST /webhooks/paystack`: signature check, event log, idempotency, hands off to `PaymentService` | `DeployController` (CSRF-exempt, secret compare) |
| Hold expiry | Extend `QuoteExpiry::sweep()` to expire `awaiting_payment` bookings past `hold_expires_at` and mark their payment rows `abandoned` | `QuoteExpiry` |
| Admin payments card | Ledger on booking and invoice pages; "Record EFT / cash" replaces today's two buttons; "Refund" (admin only) | `InvoiceController` |
| Portal buttons | "Pay difference" on `/quote/{token}`, "Pay balance" on `/invoice/{token}` | `ClientQuoteController`, `ClientInvoiceController` |

### Paystack integration contract

Values to confirm against Paystack's documentation and the account dashboard when the build starts are marked [UNVERIFIED].

| Concern | Design |
|---|---|
| Keys | `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_SECRET_KEY` in the server `.env` only; test keys locally and in staging, live keys only in production. The secret key never reaches the browser. |
| Initialize | `POST https://api.paystack.co/transaction/initialize` with `email`, `amount` in cents (`R560.00` → `56000`), `currency: ZAR`, our `reference`, `callback_url`, `channels` limited to instant methods, and `metadata` `{booking_id, purpose, payment_option}`. Returns `access_code` and `authorization_url`. |
| Checkout UI | Paystack's inline popup resumed with `access_code` (script from `js.paystack.co`), with `authorization_url` redirect as the fallback when the popup is blocked. |
| Reference | Ours, unique: `SK-{booking id}-{8 random chars}`; unique index on `payments.reference`. |
| Confirmation | Webhook `charge.success`, then `GET /transaction/verify/{reference}`; settle only if `status = success`, `amount` and `currency` equal the payment row. The return URL also calls verify, so a missing webhook never strands a paid client. |
| Webhook security | Reject unless `x-paystack-signature` equals HMAC-SHA512 of the raw body with the secret key (`hash_equals`). Optional allow-list of Paystack's webhook IPs [UNVERIFIED current list]. Route is CSRF-exempt and outside the `web` session. |
| Idempotency | `payment_events.dedupe_key` unique; `settle()` is a no-op for a payment already `success`. Webhooks are treated as at-least-once and possibly out of order. |
| Refunds | `POST /refund` with `transaction` and `amount` (cents); outcome via `refund.processed` / `refund.failed` webhooks. |
| Channels | Card, Instant EFT and wallets available to a South African account [UNVERIFIED exact list]; exclude any channel whose confirmation can take longer than the hold. |
| Fees and settlement | Per Paystack South Africa pricing [UNVERIFIED]; fee per transaction read from `verify` and stored as `fees_cents` so the dashboard can show net revenue. |
| Test mode | Paystack test cards for success, decline and 3-D Secure [UNVERIFIED card numbers]; the whole build runs in test mode until D9 is done. |

### Data model

![D-39 · Online payments — data model changes (planned)](../diagrams/rendered/D-39-pay-erd.svg)

*Figure D-39. A real ledger replaces "one deposit and one payment column". This partly supersedes ADR-004 for money; the existing columns stay and are kept in step so invoices, the dashboard and old bookings keep working.*

![D-38 · Online payments — payment record lifecycle (planned)](../diagrams/rendered/D-38-pay-payment-states.svg)

*Figure D-38. One row per attempt. Manual EFT and cash rows are created straight into `success` by staff, with `recorded_by`.*

| Change | Detail |
|---|---|
| New table `payments` | Ledger of every charge attempt and manual payment; amounts in integer cents |
| New table `payment_events` | Raw webhook log for audit and idempotency |
| `bookings` new columns | `payment_option`, `hold_expires_at` (indexed), `slot_conflict` |
| `BookingStatus` | Add `AwaitingPayment` (occupies a slot) and `Cancelled` (does not) |
| Derived values | `Booking::amountPaid()`, `balanceDue()`; `payment_status` becomes "paid" when `amountPaid() ≥ quoted_price` |
| Compatibility | On a successful deposit also set `deposit_amount` / `deposit_paid_at`; on settling in full also set `payment_status`, `payment_method = paystack`, `paid_at` |
| Backfill | One migration turns existing `deposit_paid_at` / `paid_at` values into manual ledger rows so history reads the same everywhere |

### Endpoints

| Method + path | Guard | Purpose |
|---|---|---|
| `POST /book/checkout` | CSRF, `throttle:booking-reserve`, honeypot, daily booking cap | Validate, price, hold slot, initialize; returns `access_code`, amount, `hold_expires_at` |
| `GET /book/checkout/{reference}/status` | Reference + short TTL, throttled | Browser polls after the popup closes: `awaiting`, `confirmed`, `failed`, `expired` |
| `GET /book/checkout/{reference}/return` | Paystack callback | Verifies and shows the confirmation (redirect fallback) |
| `POST /webhooks/paystack` | Signature, CSRF-exempt | Settle charges and refunds |
| `POST /quote/{token}/pay` | Token, CSRF, throttled | Initialize a top-up after a price increase |
| `POST /invoice/{token}/pay` | Token, CSRF, throttled | Initialize the balance |
| `POST /admin/bookings/{booking}/payments` | `auth` | Record EFT or cash |
| `POST /admin/bookings/{booking}/refunds` | `auth` + `admin` | Refund through Paystack |

The existing `POST /book/reserve` stays until launch, then either goes away or remains for unpaid requests, depending on D1.

### Emails

| Email | To | When |
|---|---|---|
| Booking confirmed + receipt (new) | Client | Deposit or full payment verified |
| New booking alert (extended) | Business inboxes | Same as today, now headed "PAID · deposit R560" or "PAID IN FULL" |
| Slot conflict alert (new) | All admins | PR-14 |
| Balance / top-up receipt (new) | Client | Later payments |
| Refund issued (new) | Client + all admins | Refund created and processed |
| `BookingRequestReceivedMail` | Client | Only for unpaid requests, if D1 keeps them |

### Failure handling

| Scenario | Behaviour |
|---|---|
| Card declined | Paystack shows the error; the client retries in the same window; the hold keeps running |
| Client closes the window | "Payment not finished, your slot is held until 10:42" with a "Try again" button that re-uses the same `access_code` |
| Paystack initialize fails or times out | Hold released at once; 503 `payment_unavailable` with the WhatsApp fallback; error logged as critical |
| Webhook never arrives | The return URL and the status poll both call `verify`; a scheduled job verifies any `initialized` payment older than 10 minutes |
| Webhook arrives twice or out of order | `dedupe_key` and the `success` no-op make it harmless |
| Amount or currency mismatch | Not settled; logged as critical; admin alert (possible tampering or a bug) |
| Paid after the hold expired, slot still free | Re-occupy under the date lock; confirm normally |
| Paid after the hold expired, slot taken | PR-14: `slot_conflict`, admin alert, client told "we'll call you to pick a new time or refund in full" |
| SMTP down | Payment is still settled (money first); emails retried by the queue (chapter 18 recommends queued mail; this feature should ship with it) |
| Dispute or chargeback | Out of scope for automation; Paystack notifies by email; admin records it in notes |

### Security and compliance

- **No card data touches our server.** Paystack's hosted popup and redirect keep the site in the lightest PCI category; the site still needs HTTPS everywhere, which it has.
- **Never trust the browser** for amount, status or success; only the verified server-to-server result.
- **Secret key** in `.env` only, rotated if exposed; a separate key pair for test and live.
- **Webhook** checks the signature before reading the body as JSON; failures are logged without the payload.
- **Refunds** are admin-only, rate-limited, and alert every admin.
- **Content-Security-Policy** (SEC-05, when added) must allow Paystack's script and checkout hosts.
- **POPIA:** Paystack becomes an operator processing client names and emails; update the Privacy Policy and Terms (D4) before launch.

### Testing plan

| Layer | What |
|---|---|
| Unit | `DepositPolicy` rounding and minimums; cents conversion; frozen lines equal `QuotePricing` totals |
| Feature (PHPUnit, `Http::fake`) | Checkout happy path; slot taken; rate limit and honeypot still apply; initialize failure releases the hold; webhook bad signature 401; duplicate webhook no-op; amount mismatch not settled; hold expiry frees the slot and abandons the payment; late payment with slot free and with slot taken; refund admin-only; balance payment marks the invoice paid |
| Playwright (Paystack test mode, staging only) | Deposit with a success card; full payment; decline then success; closed window then retry; balance from the invoice link |
| Manual before live | One real R10 payment and refund on the live keys, then disable the test service |

### Delivery plan

| Phase | Scope | Estimate |
|---|---|---|
| 0 · Decide | D1–D9; open the Paystack business account; update Terms and Privacy | Owner, ~1 week elapsed |
| 1 · Foundations | Migrations, `payments` ledger with backfill, `PaystackClient`, `DepositPolicy`, queued mail | 2 days |
| 2 · Checkout | `CheckoutController`, holds and expiry, webhook + verify, confirmation emails, feature flag `PAYMENTS_ENABLED` | 3 days |
| 3 · Front end | Pay step in the quote flow and `/book`; popup, polling, error states | 2 days |
| 4 · Back-office | Ledger card, record EFT/cash, refunds, dashboard "cash received" | 2 days |
| 5 · Balance + top-up | Portal pay buttons | 1 day |
| 6 · Launch | Staging run in test mode, live keys, R10 test, switch the flag on, watch logs for a week | 1 day + monitoring |

About **11 developer days** after the owner decisions, behind a feature flag so the current flow keeps working until the switch.

### Acceptance criteria

1. A client can book any bookable service, choose deposit or full, pay in Paystack, and see "Confirmed" with a receipt email, in one sitting.
2. No booking becomes `accepted` through online payment without a verified Paystack transaction whose amount and currency match.
3. An abandoned checkout releases its slot within the hold time, with no staff action.
4. Two people paying for the same slot at the same moment: one confirmed, the other never charged (the slot check happens before initialize).
5. Staff see every payment and its source on the booking; admins can refund; every refund alerts all admins.
6. The balance on the invoice always equals the total minus successful payments plus refunds.
7. All existing tests still pass; the new tests above are green; the feature is off unless `PAYMENTS_ENABLED=true`.
