# Business Workflows, Interactions and State

Part of SK-ARCH-001. This file holds chapters 07–09. Baseline commit `b1d19fc`.

## 07 — End-to-end business workflows

Five workflows carry the business. Each is traced from the screen to the database and back. Swimlane diagrams show who does what; the tables beneath them give the rules the diagrams cannot.

### WF-1 · Online booking request

![D-08 · Workflow swimlane — Online booking request](diagrams/rendered/D-08-wf-online-booking.svg)

*Figure D-08. Lanes: visitor, browser, Laravel, MySQL, SMTP. Every red end is a recoverable error with a specific status code. Evidence: `BookingController::availability`, `::reserve`, `partials/quote-flow-script.blade.php`.*

| Element | Detail |
|---|---|
| Business objective | Convert a visitor into a held slot and a lead with full job details, without staff involvement |
| Initiating actor | Prospective client (hero card, phone booking sheet, or the full `/book` form) |
| Preconditions | At least one service has `bookable = true`; the database is reachable (if it is not, the card falls back to a link to `/book`) |
| Trigger | Visitor submits the final step |
| Primary flow | 1 Choose service and size; price calculated in the browser from live prices. 2 `GET /book/availability?month=` returns counts, taken slots, capacity, bookable days, open and closed dates, next available date. 3 Pick date and slot; enter name, phone, email, address, access, parking, pets, photo consent. 4 `POST /book/reserve`. 5 Server sweeps stale holds, validates, checks the day, takes the date lock, checks capacity, finds or creates the client, inserts a Pending booking. 6 Alert to the official inbox, two copy addresses and subscribed users; acknowledgement to the client. 7 Success screen. |
| Alternative flows | Slot taken by someone else between calendar load and submit → `409 time_taken`, pick the other slot. Day full → `409 full` with `next_available`. Lock wait over 10 s → treated as `time_taken`. |
| Validation rules | `service`, `date`, `time ∈ TIME_SLOTS`, `name`, `phone` (≤ 50), `email` required; text limits 255/1000/2000; add-on quantities 0–200; unknown add-ons dropped; `photo_consent` is false unless explicitly ticked. **Not validated:** that `service` exists and is bookable. |
| Failure scenarios | SMTP down: booking still saved, failure logged (`critical` for the official inbox). DB down: 500. Bot traffic: a hidden honeypot field silently discards form-filling bots, the route is throttled per IP, and one IP can make at most 3 bookings a day (429 `too_many`; see chapter 12). |
| Data changes | `bookings` +1 (status `pending`); `clients` +1 if the phone is new; `cache_locks` row for ≤ 15 s; stale bookings may flip to `expired` |
| Outcome | A Pending booking holds the slot for 5 days; staff have an email with every detail |

### WF-2 · Quote, client decision and confirmation

![D-09 · Workflow swimlane — Quote, client decision and confirmation](diagrams/rendered/D-09-wf-quote-acceptance.svg)

*Figure D-09. Evidence: Admin `BookingController::sendQuote`, `QuoteEditorController`, `ClientQuoteController`, `QuoteExpiry`.*

| Element | Detail |
|---|---|
| Business objective | Agree a price and scope in writing before the team travels |
| Initiating actor | Staff user |
| Preconditions | Booking exists and has no invoice number |
| Trigger | Staff opens a Pending booking |
| Primary flow | 1 Review the automatic lines (base rate with included rooms, extra bedrooms/bathrooms/rooms, add-ons × quantity, service fee). 2 Optionally edit lines, add a discount, set a deposit, move the date or slot. 3 Generate the quote: status `quoted`, UUID token, `quote_sent_at`, scope snapshot. 4 Share the link on WhatsApp (pre-filled message on the booking page). 5 Client opens `/quote/{token}`, sees scope, lines, banking details, PDF, and accepts. 6 Staff send the booking confirmation by email or WhatsApp. |
| Alternative flows | Client declines → `declined`; page offers a WhatsApp link to ask for a new quote. No decision for 5 days → `expired`, slot released, page offers to request a fresh quote. Staff change the price after acceptance → back to `quoted` for the client to confirm again. Typed price differs from the lines → an automatic "Price adjustment" line keeps the sum honest. |
| Validation rules | Price ≥ 0; deposit ≥ 0 and ≤ total; lines 1–30, qty 1–999, unit price ±1,000,000, total ≥ 0; a new date must be today or later and bookable; a new slot must be free (checked under the date lock). |
| Failure scenarios | Invoiced booking → refused with "use Edit invoice". Slot clash on reschedule → validation error. Lock timeout → treated as a clash. |
| Data changes | `status`, `quoted_price`, `quote_items`, `deposit_amount`, `accepted_token`, `quote_sent_at`, `quote_edited_at`, `service_snapshot`, `accepted_at`, possibly `date`/`time` |
| Outcome | An Accepted booking, confirmed to the client, with a price both sides can see at the same URL |

### WF-3 · Completion, invoicing and payment

![D-10 · Workflow swimlane — Job completion, invoicing and payment](diagrams/rendered/D-10-wf-invoice-payment.svg)

*Figure D-10. Payment happens outside the system (EFT or cash); the system records it. Evidence: Admin `BookingController::update`, `InvoiceController`, `QuoteEditorController`, `ClientInvoiceController`, `InvoiceMail`, `ThankYouMail`.*

| Element | Detail |
|---|---|
| Business objective | Bill the agreed amount, collect it, and close the job |
| Initiating actor | Staff user |
| Preconditions | Job carried out. (The code does not require the booking to be Accepted first.) |
| Trigger | Staff set the status to Completed |
| Primary flow | 1 First move to Completed issues `INV-{year}-{id padded to 4}`, sets `invoiced_at`, ensures a token and a scope snapshot. 2 Staff email the invoice (`InvoiceMail`) or share `/invoice/{token}`. 3 Client views or downloads the PDF and pays by EFT using the banking details printed on it. 4 Staff mark it paid with method `cash` or `eft`. 5 The invoice is now locked. 6 Staff send a thank-you email with a QR code for a Google review. |
| Alternative flows | Deposit paid in advance: "Mark deposit received" is available on both the booking and invoice pages and subtracts the deposit from the outstanding total. Correction before payment: edit the lines; `invoice_revised_at` is set and the page flags "resend needed" until it is emailed again. |
| Validation rules | Payment method ∈ {cash, eft}; client must have an email to send by email; a paid invoice refuses edits. |
| Failure scenarios | No email on file → error message. SMTP exception → uncaught 500, and `invoice_sent_at` is not set. Marking paid is not reversible in the UI. Nothing stops "mark paid" on a booking with no invoice number. |
| Data changes | `invoice_number`, `invoiced_at`, `accepted_token`, `service_snapshot`, `invoice_revised_at`, `invoice_sent_at`, `deposit_paid_at`, `payment_status`, `payment_method`, `paid_at`, `thank_you_sent_at` |
| Outcome | A paid, locked invoice counted in that month's revenue on the dashboard |

Revenue on the dashboard is **completed jobs by job date**, valued at `quoted_price` (falling back to the browser `total`). It is not cash received, and it does not depend on `payment_status`.

### WF-4 · Staff onboarding by invitation

![D-11 · Workflow swimlane — Staff onboarding by invitation](diagrams/rendered/D-11-wf-staff-onboarding.svg)

*Figure D-11. Evidence: Admin `UserController`, `InvitationController`, `signed` middleware.*

| Element | Detail |
|---|---|
| Business objective | Give a new team member access without anyone handling their password |
| Initiating actor | Admin user |
| Preconditions | Email not already registered |
| Trigger | Admin submits "Add user" |
| Primary flow | User row created with `password = null`, `invited_at`, `invited_by`; a temporary signed URL valid 7 days is emailed; the invitee sets a password (≥ 10 characters, confirmed) and is logged straight in. |
| Alternative flows | Mail fails → account still created, admin told to "Resend". Link already used → redirect to login. Admin cancels a pending invite → user deleted. |
| Failure scenarios | Tampered or expired link → 403 from the `signed` middleware. |
| Data changes | `users` +1; `password` set on acceptance; session row |
| Outcome | An active staff or admin account |

### WF-5 · Expense recording with fuel estimate

| Element | Detail |
|---|---|
| Business objective | Know the true cost and profit of each job |
| Initiating actor | Staff user |
| Trigger | "Add expense" from a job or from Expenses |
| Primary flow | When opened from a job, `Distance::roundTripKm` geocodes HQ (cached forever) and the job address via OpenRouteService and returns the round-trip driving distance. The form uses the stored petrol price per litre (default R23.50) and vehicle km/l (default 10) to suggest a fuel cost. Staff confirm category, amount, payee, recurring flag, notes. |
| Validation rules | Category ∈ 7 enum values; amount ≥ 0; `booking_id` must exist |
| Failure scenarios | No `ORS_API_KEY`, no address, or ORS error → no suggestion; the form still works |
| Data changes | `expenses` +1 with `created_by` |
| Outcome | Expenses roll into monthly profit and margin on the dashboard |

Two smaller workflows complete the picture: the **lead magnet** (store name and email, email the checklist, stream the PDF) and **catalogue maintenance** (admin edits a service or add-on; the price cache is flushed so every page shows the new price at once).

## 08 — System interaction and sequence diagrams

### Reserve a slot

![D-12 · Sequence — Reserve a slot (POST /book/reserve)](diagrams/rendered/D-12-seq-reserve.svg)

*Figure D-12. The most important interaction in the system: the capacity check and the insert happen inside one lock, so two visitors cannot both win the last slot. Evidence: `BookingController::reserve`, `Booking::withDateLock`, `Client::findOrCreateByPhone`.*

<details><summary>Why the lock lives in the cache, not the database</summary>

There is no unique index on `(date, time)` because legacy bookings stored single times such as "9:00 AM", which `Booking::slotFor()` maps onto a slot at read time. A database constraint could not express that mapping, so the rule is enforced in code under `Cache::lock('booking-date:Y-m-d', 15)->block(10)`. With `CACHE_STORE=database` the lock is a row in `cache_locks`, so it holds across PHP workers on one database. If the cache store were ever switched to `file` on a multi-server setup, the guarantee would weaken. See ADR-002.
</details>

### Back-office sign-in and authorisation

![D-13 · Sequence — Back-office sign-in and authorisation](diagrams/rendered/D-13-seq-auth.svg)

*Figure D-13. Evidence: `Admin\AuthController`, `routes/web.php` (`throttle:5,1`, `auth`, `admin`), `EnsureUserIsAdmin`, `config/session.php`.*

### Password reset

![D-17 · Sequence — Password reset](diagrams/rendered/D-17-seq-password-reset.svg)

*Figure D-17. The response never reveals whether an email is registered. Reset tokens expire after 60 minutes (`config/auth.php`). Evidence: `ForgotPasswordController`, `ResetPasswordController`, `AdminResetPasswordNotification`.*

### Generate a quote and accept it

![D-14 · Sequence — Generate quote, client accepts](diagrams/rendered/D-14-seq-quote-accept.svg)

*Figure D-14. Accept and decline are idempotent: a second click, or a click on an expired quote, changes nothing. Evidence: `sendQuote`, `QuotePricing::priceOverride`, `ServiceSnapshot::build`, `ClientQuoteController`.*

### Complete a job and send the invoice

![D-15 · Sequence — Complete job, raise and send invoice](diagrams/rendered/D-15-seq-invoice.svg)

*Figure D-15. Evidence: Admin `BookingController::update`, `InvoiceController::sendEmail`, `ClientInvoiceController::download`.*

### Stale-hold expiry

![D-16 · Sequence — Stale-hold expiry (scheduled and opportunistic)](diagrams/rendered/D-16-seq-expiry.svg)

*Figure D-16. Expiry runs from two directions so it keeps working if the host's cron is missing. Evidence: `routes/console.php`, `QuoteExpiry`, `config/cleaning_services.php`.*

### Live price injection

![D-18 · Sequence — Live price injection into rendered pages](diagrams/rendered/D-18-seq-price-fill.svg)

*Figure D-18. Copy is written with placeholders such as `{price:deep-cleaning}`. Evidence: `FillPrices`, `Prices`, `Service::booted`.*

### Notifications summary

| Mailable | Trigger | Recipient | Failure handling |
|---|---|---|---|
| `NewBookingAlertMail` | Website booking | Official inbox, 2 hard-coded copies, users with `notify_new_bookings` | Caught; `critical` for official inbox, `error` for the rest |
| `BookingRequestReceivedMail` | Website booking | Client | Caught, logged |
| `BookingConfirmationMail` | Staff button | Client email on file | Not caught |
| `InvoiceMail` | Staff button | Client email on file | Not caught |
| `ThankYouMail` (with review QR PNG) | Staff button | Client email on file | Not caught |
| `UserInvitationMail` | Admin adds or re-invites | Invitee | Caught; admin told to resend |
| `AdminResetPasswordNotification` | Forgot password | User | Caught; generic message |
| `DepositBackChecklistMail` (PDF attached) | Lead form | Lead | Not caught |

All mail is sent synchronously inside the request. A slow SMTP server makes the booking request slow.

## 09 — State machine architecture

### Booking status

![D-19 · State machine — Booking status (BookingStatus enum)](diagrams/rendered/D-19-state-booking.svg)

*Figure D-19. Navy states hold a calendar slot (`BookingStatus::occupyingSlot()`); grey states release it. Evidence: `app/Enums/BookingStatus.php` and the controllers listed on the figure.*

| From | To | Trigger | Guard | Code |
|---|---|---|---|---|
| — | Pending | Website reserve or admin create | Bookable day, slot free, under lock | `BookingController::reserve`, Admin `store` |
| Pending | Quoted | Generate quote | Not invoiced; deposit ≤ total | `sendQuote` |
| Quoted | Quoted | Re-quote or edit lines | Not paid | `sendQuote`, `QuoteEditorController` |
| Quoted | Accepted | Client accepts | Current status is Quoted | `ClientQuoteController::accept` |
| Quoted | Declined | Client declines | Current status is Quoted | `ClientQuoteController::decline` |
| Accepted | Quoted | Price changed | Total moved by ≥ R0.005 | `QuoteEditorController::update` |
| Accepted | Completed | Staff mark done | — | Admin `update` |
| Pending, Quoted | Expired | 5 days since `quote_sent_at` (or `created_at` if never sent) | — | `QuoteExpiry::sweep` |

**Invalid transitions the code does not block.** The status menu on the booking page posts to `Admin\BookingController::update`, which only checks that the value is a known status. So staff can move Pending straight to Completed (an invoice is raised for an unquoted job), Declined to Completed, or Completed back to Pending. The only guard is the slot check when a released booking is reopened. Chapter 18 recommends an explicit transition table (ADR-012).

### Invoice and payment

![D-20 · State machine — Invoice and payment lifecycle (columns on bookings)](diagrams/rendered/D-20-state-invoice.svg)

*Figure D-20. Invoice state is derived from columns, not stored as a status: `isInvoiced()` = has `invoice_number`; `isPriceLocked()` = invoiced and paid; `invoiceNeedsResend()` = revised after the last send. The deposit is an independent track. Evidence: `Booking`, `InvoiceController`, `QuoteEditorController::lockedRedirect`.*

### User account

![D-21 · State machine — Back-office user account](diagrams/rendered/D-21-state-user.svg)

*Figure D-21. "Invited" is not a column; it is `password IS NULL`. Evidence: `User::isPending`, `UserController`, `InvitationController`.*
