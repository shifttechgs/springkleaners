# System Architecture

Part of the SpringKleaners **System Architecture & Engineering Blueprint** (SK-ARCH-001). This file holds chapters 01–06. See [README.md](README.md) for the full map, the status legend and how to rebuild the HTML/PDF.

Baseline: commit `b1d19fc` on `main`, 2 December 2026. Every claim below was checked against that code. Status tokens such as [IMPLEMENTED] render as badges in the HTML artifact.

## 01 — Executive overview

### What the system is

The SpringKleaners Platform is the software the business runs on. SpringKleaners is a registered residential and commercial cleaning company in Parklands, Cape Town, serving the Northern Suburbs, Milnerton, the Blaauwberg coast and parts of the Atlantic Seaboard. One Laravel 12 application does four jobs:

1. **Wins customers.** A fast, search-optimised marketing site: 14 service pages, 25 suburb pages, 18 guides, structured data, and an `llms.txt` feed for AI assistants.
2. **Takes bookings.** An instant-quote calculator and a live-availability calendar. A visitor can hold one of two daily slots on a bookable day without phoning anyone.
3. **Turns bookings into paid jobs.** A back-office where staff price the job line by line, send a quote link, let the client accept it, raise an invoice when the job is done, and record the deposit and the payment.
4. **Keeps the books honest.** Expenses (with a fuel-cost estimator), a client registry, and a dashboard with revenue, profit, win rate and the job calendar.

### The problem it solves

Before the platform, every enquiry was a WhatsApp conversation and every quote was typed by hand. The business had no single view of who had booked, which days were full, what had been quoted, or who still owed money. The platform puts that whole chain into one system and keeps WhatsApp for the human conversation.

### Business objectives the code serves

| Objective | How the code serves it | Status |
|---|---|---|
| Turn search traffic into booked jobs | Service, area and guide pages; JSON-LD; sitemap; instant quote; GA4 funnel events `quote_step` and `generate_lead` | [IMPLEMENTED] |
| Never double-book the team | Two fixed slots a day, a per-date lock, the same capacity rules for web and admin bookings | [IMPLEMENTED] |
| Publish prices the business stands behind | Prices live in the `services` and `service_addons` tables and are written into copy at response time | [IMPLEMENTED] |
| Quote and invoice consistently | Automatic line items, a hand-editable quote, a frozen scope snapshot, numbered invoices, PDFs | [IMPLEMENTED] |
| Get paid without a payment gateway | Banking details on every document, deposit and payment recorded by hand | [IMPLEMENTED] |
| See profitability | Expenses per job, monthly revenue, profit and margin on the dashboard | [IMPLEMENTED] |

### Users

| Persona | Channel | What they do |
|---|---|---|
| Prospective client | Public site, phone or desktop | Reads services and prices, uses the quote calculator, requests a slot, downloads the deposit-back checklist |
| Booked client | Token link in WhatsApp or email | Views the quote, accepts or declines, views and downloads the invoice |
| Staff user | `/admin`, often on a phone | Handles bookings, quotes, invoices, payments, clients, expenses and business settings |
| Admin user | `/admin` | Everything staff can do, plus users and the service/add-on catalogue and prices |

### Core value proposition

A small team runs a professional quote-to-cash operation from a phone, with published prices that cannot drift from what the system charges, and a calendar that cannot be double-booked.

### Implementation maturity at a glance

- **Size.** 4,315 lines of PHP in `app/`, 118 Blade templates (14,371 lines), 95 HTTP routes, 33 migrations, 8 business tables.
- **Quality signals.** 199 PHPUnit feature tests (6,164 assertions) pass in 21 s against in-memory SQLite. 30 Playwright end-to-end tests cover booking, mobile layouts and the admin phone UI.
- **History.** 110 commits from June to December 2026, one author, trunk-based on `main`.
- **Shape.** One deployable Laravel monolith with a thin domain layer (`app/Models`, `app/Enums`, `app/Support`). No queues in use, no external payment system, no microservices. That is the right size for the business today.

### Headline findings

**Strengths**

- The booking engine is concurrency-safe: check-then-insert runs inside a per-date cache lock shared by the website and the back-office (`Booking::withDateLock`).
- Pricing has one source of truth. The FAQ, blog, meta descriptions and booking calculator all read the live price table (`App\Support\Prices`, `FillPrices` middleware), and a test fails if any placeholder is left unfilled.
- Documents are legally stable. The service wording a client agreed to is frozen onto the booking (`service_snapshot`), and paid invoices are locked.
- Testing is better than typical for a business this size: 199 feature tests, with domain rules (slots, open/closed dates, pricing, quote editing, invoices) covered directly.

**Top risks** (detail in chapters 12, 15 and 17)

1. ~~Booking endpoint has no rate limit or bot check.~~ **Resolved 2026-12-02** (after the baseline): `POST /book/reserve` is now throttled per IP, capped at 3 successful bookings per IP per day, and has a honeypot field (see SEC-01).
2. ~~Staff can change the banking details printed on every invoice.~~ **Resolved 2026-12-02** (after the baseline): Business Details is admin-only, and every admin is emailed when the banking details change (see SEC-02).
3. [RISK-H] **No verified backups or restore procedure.** All revenue history lives in one MySQL database whose backup arrangement is unconfirmed.
4. [RISK-M] **No CI gate.** The 199 tests run only when someone runs them, and the GitHub Actions workflow has failed on every push since July 2026.
5. [RISK-M] **The status workflow is enforced by convention, not code.** The status menu accepts any status, so Declined → Completed raises an invoice.

## 02 — System landscape

### Boundaries

The system boundary is the Laravel application and its MySQL database. Everything else is an external system reached over the network, or a person.

![D-01 · C4 Level 1 — System context](diagrams/rendered/D-01-system-context.svg)

*Figure D-01. People are yellow, the platform is navy, external systems are dashed grey. Evidence: `routes/web.php`, `BookingController`, `App\Support\Distance`, `resources/views/layouts/app.blade.php`.*

### Actors

| Actor | Type | Authenticates by | Trust level |
|---|---|---|---|
| Prospective client | Person | Nothing (anonymous) | Untrusted |
| Booked client | Person | Possession of a UUID link | Bearer of one booking |
| Staff user | Person | Email + password, session cookie | Trusted operator |
| Admin user | Person | Email + password, session cookie, `role = admin` | Highest |
| Search and AI crawlers | System | None | Untrusted, read-only |
| CI / deploy automation | System | `X-Deploy-Token` header | Machine, high privilege |

### External systems

| System | Direction | Protocol | Purpose | Evidence | Status |
|---|---|---|---|---|---|
| SMTP mail server | Outbound | SMTP over TLS (port 465 in `.env.example`) | 8 transactional mailables | `config/mail.php`, `app/Mail/*` | [IMPLEMENTED] |
| OpenRouteService | Outbound | HTTPS JSON, 12 s timeout | Geocode the job address and HQ; driving distance for the fuel estimate | `App\Support\Distance` | [IMPLEMENTED] |
| WhatsApp | Link only | `https://wa.me/27…?text=` | Pre-filled messages, sent by a person | `App\Support\WhatsApp`, admin booking page | [IMPLEMENTED] |
| Google Analytics 4 | Browser → Google | gtag.js | Page views and funnel events | `layouts/app.blade.php`, `partials/quote-flow-script.blade.php` | [PARTIAL] |
| Google Fonts, jsDelivr | Browser → CDN | HTTPS | Plus Jakarta Sans, Inter; Alpine.js `3.x.x` | `layouts/app.blade.php` | [IMPLEMENTED] |
| GitHub | Hosting pulls | git over SSH (read-only deploy key) | Source of every deploy | Owner-confirmed procedure | [IMPLEMENTED] |
| Google Business Profile | None (link only) | HTTPS link | Review link, printed as a QR code on the thank-you email | `Company::reviewUrl`, `App\Support\QrCode` | [IMPLEMENTED] |

GA4 is marked partial: the tag and two funnel events exist, but `docs/todo.md` still lists GA4 as deferred and no conversion reporting is configured in code. The two disagree; the code is newer.

### Information flows

| Flow | From → to | Data | Sensitivity |
|---|---|---|---|
| Booking request | Browser → app | Name, phone, email, address, suburb, property details, access instructions, pets, photo consent | Personal data (POPIA) |
| Booking alert | App → SMTP → business inboxes | The same booking details | Personal data |
| Quote / invoice link | Staff → WhatsApp → client | UUID URL | Bearer secret |
| Quote / invoice page | App → client | Price, scope, address, banking details | Personal and financial |
| Fuel estimate | App → OpenRouteService | Job street address + suburb | Personal data leaves the system |
| Analytics | Browser → Google | Page path, service, property type, quote value | Low |

### Trust boundaries

Four lines matter, and chapter 12 covers each one:

1. **Internet → edge proxy.** TLS ends at the hosting provider's proxy. Laravel trusts every proxy's `X-Forwarded-*` headers.
2. **Anonymous → token holder.** Anyone holding a quote/invoice UUID can read that booking and accept or decline it.
3. **Anonymous → authenticated.** Session login, throttled to 5 attempts a minute.
4. **Staff → admin.** The `admin` middleware guards users, services and add-ons. Since 2 December 2026 Business Details (company and banking) is on the admin side too; profile, password, notification and fuel settings stay on the staff side.

## 03 — Product capability map

![D-02 · Product capability map — business domains and modules](diagrams/rendered/D-02-capability-map.svg)

*Figure D-02. Six business domains, 38 capabilities. White = implemented, amber = partial, blue dashed = planned (chapter 19), dotted grey = not built. Evidence: `routes/web.php`, `app/Http/Controllers/**`, `config/*.php`.*

### Module catalogue

| Domain | Module | Purpose and responsibilities | Depends on | Roles | Status |
|---|---|---|---|---|---|
| Acquisition | Marketing pages | Home, about, FAQ, legal; 14 service pages from `config/service_pages.php` + `services` table | Catalogue, Prices | Public | [IMPLEMENTED] |
| Acquisition | Area pages | 25 suburbs in 3 clusters, nearby-suburb links (`LocationController`, `config/locations.php`) | Catalogue | Public | [IMPLEMENTED] |
| Acquisition | Guides | 18 posts, topic filter, related posts (`BlogController`, `config/blog.php`) | Prices | Public | [IMPLEMENTED] |
| Acquisition | Discovery feeds | `sitemap.xml`, `robots.txt`, `llms.txt`, JSON-LD (LocalBusiness, FAQPage, BreadcrumbList) | Catalogue, Booking rules | Crawlers | [IMPLEMENTED] |
| Acquisition | Lead magnet | Deposit-back checklist: stores the lead, emails and downloads a PDF | Mail, DomPDF | Public | [IMPLEMENTED] |
| Acquisition | Promo banner | Seasonal strip whose wording comes from real availability (`PromoBanner`) | Booking rules | Public | [IMPLEMENTED] |
| Booking | Quote flow | Alpine component used by the hero card and the phone booking sheet (`QuoteFlow`, `quote-flow-script`) | Catalogue | Public | [IMPLEMENTED] |
| Booking | Availability + reservation | Month availability JSON, slot reservation with capacity and lock | Booking, Client, Mail | Public | [IMPLEMENTED] |
| Booking | Date rules | Weekend-only base rule plus `config/open_dates.php` and `config/closed_dates.php` | — | Owner edits config | [IMPLEMENTED] |
| Booking | Hold expiry | Pending/Quoted older than 5 days become Expired (`QuoteExpiry`) | Booking | System | [IMPLEMENTED] |
| Booking | Admin bookings | Staff record phone bookings under the same lock and rules | Booking, Client | Staff | [IMPLEMENTED] |
| Sales | Pricing engine | Automatic lines, price override as an adjustment line (`QuotePricing`) | Catalogue, Snapshot | Staff | [IMPLEMENTED] |
| Sales | Quote editor | Up to 30 lines, discounts, deposit, reschedule under lock (`QuoteEditorController`) | Pricing, Booking | Staff | [IMPLEMENTED] |
| Sales | Scope snapshot | Freezes service and add-on wording when quoted or invoiced (`ServiceSnapshot`) | Catalogue | System | [IMPLEMENTED] |
| Sales | Client quote portal | `/quote/{token}` view, accept, decline, WhatsApp follow-ups | Booking | Client | [IMPLEMENTED] |
| Finance | Invoicing | Number on completion, revision tracking, email, PDF, client portal | Booking, Mail, DomPDF | Staff, Client | [IMPLEMENTED] |
| Finance | Payments | Deposit received, paid by cash or EFT, lock on payment | Booking | Staff | [IMPLEMENTED] |
| Finance | Expenses | 7 categories, link to a job, recurring flag, ORS fuel suggestion | Distance, Settings | Staff | [IMPLEMENTED] |
| Finance | Dashboard | Revenue, expenses, profit, margin, booked revenue, win rate, calendar | All | Staff | [IMPLEMENTED] |
| CRM | Client registry | Deduplicated by normalised SA phone number; history; JSON type-ahead | Booking | Staff | [IMPLEMENTED] |
| CRM | Lifecycle emails | Request received, alert, confirmation, invoice, thank-you with review QR | Mail, QR | System, Staff | [IMPLEMENTED] |
| Platform | Identity | Login, logout, reset, invitations, profile, password change | Mail | All users | [IMPLEMENTED] |
| Platform | Roles | `admin` and `staff`; one middleware (`EnsureUserIsAdmin`) | Identity | Admin | [IMPLEMENTED] |
| Platform | Catalogue admin | Services (prices, room rules, bookable flag, scope) and add-ons | Prices | Admin | [IMPLEMENTED] |
| Platform | Settings | Company, banking and review URL (admin only, banking changes alert all admins); fuel price and vehicle economy (staff) | `settings` table, Mail | Admin / Staff | [IMPLEMENTED] |
| Platform | Audit trail | Who changed a status, price, payment or bank account | — | — | Not built |
| Booking | Recurring schedules | `booking_type` and `frequency` columns are stored but drive nothing | — | — | [PARTIAL] |
| Finance | Online payments | Paystack deposit or full payment at booking, designed in chapter 19 (ADR-013) | — | — | [PLANNED] |

## 04 — System architecture

### Containers

![D-03 · C4 Level 2 — Containers](diagrams/rendered/D-03-container.svg)

*Figure D-03. One Laravel deployable with four logical containers inside it, one MySQL database, three external services. Evidence: `bootstrap/app.php`, `config/database.php`, `config/cache.php`, `config/session.php`, `config/mail.php`, `vite.config.js`, `routes/console.php`.*

| Container | Technology | Responsibility | Status |
|---|---|---|---|
| Reverse proxy | Provider-managed | TLS termination, forwards plain HTTP with `X-Forwarded-*` | [UNVERIFIED] product and config |
| Public web | Laravel 12, Blade, Tailwind CSS v4 (Vite), Alpine.js 3 (CDN), GSAP on the home page only | Marketing pages, booking JSON endpoints, token portals, feeds | [IMPLEMENTED] |
| Back-office | Same runtime, separate stylesheet `resources/css/admin.css`, iOS-style phone layout | Session-authenticated operations | [IMPLEMENTED] |
| Domain + support layer | Eloquent models, PHP 8.1 enums, static service classes in `App\Support` | Business rules: slots, pricing, snapshots, expiry, settings | [IMPLEMENTED] |
| Console + scheduler | Artisan | `bookings:expire-stale-quotes` daily, `admin:check {email}` | [IMPLEMENTED] code · [UNVERIFIED] cron on host |
| MySQL | MySQL (version unverified) | Business data plus sessions, cache and cache locks (all `database` drivers) | [IMPLEMENTED] |
| Static assets | `public/build` from Vite, AVIF images with generated `srcset` (`App\Support\Img`) | Served directly | [IMPLEMENTED] |

### How containers talk

| From → to | Protocol | Sync? | Notes |
|---|---|---|---|
| Browser → proxy | HTTPS | Sync | `URL::forceScheme('https')` in production |
| Proxy → Laravel | HTTP | Sync | `trustProxies(at: '*')` |
| Laravel → MySQL | PDO | Sync | Eloquent and query builder, bound parameters |
| Laravel → SMTP | SMTP/TLS | **Sync, inside the web request** | `Mail::send`, no mailable implements `ShouldQueue`; the `jobs` table exists but is unused |
| Laravel → OpenRouteService | HTTPS | Sync, 12 s timeout | Only when opening "new expense" from a job |
| Laravel → cache | SQL (`cache`, `cache_locks`) | Sync | Price table (600 s), last-known prices (forever), HQ coordinates (forever), date locks (15 s) |

### Architectural style

The system is a **layered monolith**: one process, one database, MVC controllers on top of a small domain layer. It is not Clean Architecture and not Domain-Driven Design. Controllers call Eloquent and the `App\Support` classes directly, and there are no repositories, service interfaces or domain events. For a two-person operation that choice is correct (ADR-001). Chapter 18 recommends making module boundaries explicit before adding anything bigger.

## 05 — Application and component architecture

### Public web boundary

![D-04 · C4 Level 3 — Public web boundary](diagrams/rendered/D-04-component-public.svg)

*Figure D-04. The web middleware pipeline, transactional versus content controllers, and the support classes they use. Evidence: `routes/web.php`, `app/Http/Controllers/*.php`, `app/Http/Middleware/FillPrices.php`.*

### Back-office boundary

![D-05 · C4 Level 3 — Back-office boundary](diagrams/rendered/D-05-component-admin.svg)

*Figure D-05. Three authorisation tiers: guest/signed, authenticated (staff and admin), admin-only. Evidence: `routes/web.php` admin group, `app/Http/Controllers/Admin/*.php`.*

### Support-layer dependencies

![D-06 · Module dependency graph — App\Support services and models](diagrams/rendered/D-06-support-dependencies.svg)

*Figure D-06. Dependencies point from use-case helpers (QuoteFlow, QuoteExpiry, PromoBanner) down to models and storage. The one back-edge is an event: saving a Service or add-on flushes the price cache. Evidence: imports and static calls in `app/Support/*.php` and `app/Models/*.php`.*

### Layers

| Layer | Contents | Rule observed in code |
|---|---|---|
| Presentation | 118 Blade views, Alpine components, Tailwind | Views read some support classes directly (`WhatsApp::link`, `Services::find`, `Company::*`) |
| HTTP | 28 controllers, 2 custom middleware, route closures | Validation happens inline in controllers via `$request->validate()`; there are no FormRequest classes |
| Domain | 7 models, 4 enums, model static helpers (`Booking::isBookableDay`, `takenSlots`, `withDateLock`) | Business rules sit on the model or in `App\Support` |
| Application services | 15 static classes in `app/Support` | Stateless; no interfaces; Laravel facades used directly |
| Infrastructure | Mail, DomPDF, endroid/qr-code, Http client, Cache, DB | Called straight from controllers or support classes |

### Patterns in use

| Pattern | Where | Notes |
|---|---|---|
| Configuration as content | `config/blog.php`, `locations.php`, `service_pages.php`, `faq.php`, `open_dates.php`, `closed_dates.php`, `promo_banner.php` | Content ships with the code (ADR-003) |
| Aggregate on one table | `bookings` holds request, quote, invoice and payment | ADR-004 |
| Snapshot | `service_snapshot` JSON freezes scope text | ADR-005 |
| Template placeholders | `{price:slug.field}` filled by middleware | ADR-006 |
| Pessimistic lock | `Cache::lock('booking-date:Y-m-d', 15)->block(10)` | ADR-002 |
| Lazy sweep | `QuoteExpiry::sweep()` on read paths plus a daily schedule | Works even if cron is missing |
| Capability token | `accepted_token` UUID in public URLs | ADR-008 |
| Graceful degradation | `Prices` falls back to last-known prices; `QuoteFlow` returns `[]`; `PromoBanner` counts by calendar | Pages render when the DB is down |

### Error handling

- **Validation:** Laravel's default — 422 JSON for the booking API, redirect-back with errors for forms. Business-rule errors use the same channel (`ValidationException::withMessages`).
- **Booking conflicts:** explicit JSON status codes: `422 closed`, `422 invalid_day`, `409 full` with `next_available`, `409 time_taken`.
- **Email:** inconsistent. Booking alerts, acknowledgements, invitations and reset links are wrapped in `try/catch` and logged; the official alert logs at `critical`. Invoice, confirmation, thank-you and lead-magnet emails are **not** caught, so an SMTP failure there returns a 500 to the user.
- **External APIs:** `Distance` catches everything and returns `null`.
- **Global handler:** `withExceptions` in `bootstrap/app.php` is empty; there is no error reporting service.

## 06 — Domain architecture

![D-07 · Domain relationships and candidate bounded contexts](diagrams/rendered/D-07-domain-map.svg)

*Figure D-07. Candidate bounded contexts drawn around today's code. They are logical groupings only; the code is not yet organised by them. Evidence: model relations in `app/Models`, `app/Support`.*

### Domains and entities

| Context | Entities and value objects | Owner in code |
|---|---|---|
| Job lifecycle (core) | `Booking`; quote lines, service snapshot, invoice fields, payment fields | `Booking`, `QuotePricing`, `ServiceSnapshot`, Admin `BookingController`, `QuoteEditorController`, `InvoiceController`, `ClientQuoteController` |
| Scheduling | Slot, daily capacity, bookable days, open/closed dates, date lock | Constants and statics on `Booking`, `config/open_dates.php`, `config/closed_dates.php` |
| Catalogue + pricing | `Service`, `ServiceAddon`, price table | `Services`, `Prices`, `QuoteFlow`, admin catalogue controllers |
| Customer | `Client` (identity = normalised phone) | `Client::findOrCreateByPhone`, `PhoneNumber` |
| Cost tracking | `Expense`, `ExpenseCategory` | `ExpenseController`, `Distance` |
| Identity + access | `User`, `UserRole` | Auth, invitation, user controllers |
| Business settings | `Setting` key/value | `Setting`, `Company` |
| Marketing content | Config arrays, `LeadMagnetDownload` | Content controllers |

### Business rules and invariants

| # | Rule | Enforced in | Strength |
|---|---|---|---|
| BR-01 | Only two slots exist: 8:00 AM – 12:00 PM and 1:00 PM – 5:00 PM | `Booking::TIME_SLOTS`, `Rule::in` on every write | Code |
| BR-02 | At most one booking per slot and two per day, counting Pending, Quoted, Accepted and Completed | `takenSlots`, `DAILY_CAPACITY`, checked under the date lock | Code + lock (no DB constraint) |
| BR-03 | Bookable days are Saturday and Sunday, plus dates in `open_dates`, minus dates in `closed_dates` | `Booking::isBookableDay` | Code |
| BR-04 | A booking cannot be made for a past date | `reserve`, `QuoteEditorController` | Code (admin `store` allows past dates) |
| BR-05 | Pending or Quoted bookings older than 5 days expire and release their slot | `QuoteExpiry::sweep` | Code |
| BR-06 | A client is identified by their normalised phone number | Unique index on `clients.phone_normalized` | DB constraint |
| BR-07 | The quoted price always equals the sum of the quote lines | `QuotePricing::priceOverride`, `QuoteEditorController` | Code |
| BR-08 | Deposit ≤ quote total; a received deposit cannot be changed | `sendQuote`, `QuoteEditorController::update` | Code |
| BR-09 | Quote total cannot be negative; at most 30 lines | `QuoteEditorController` | Code |
| BR-10 | Accepting or declining only works from Quoted | `ClientQuoteController` | Code |
| BR-11 | Changing the price of an Accepted quote returns it to Quoted | `QuoteEditorController::update` | Code |
| BR-12 | First move to Completed issues `INV-{year}-{id:4}` | Admin `BookingController::update` | Code + unique index |
| BR-13 | A paid invoice cannot be edited | `Booking::isPriceLocked`, `lockedRedirect` | Code |
| BR-14 | Reopening a Declined or Expired booking needs its slot to be free | Admin `BookingController::update` | Code |
| BR-15 | Per-unit add-ons need a quantity ≥ 1; unknown add-on keys are dropped | `Services::normaliseAddonSelection` | Code |
| BR-16 | The last admin cannot be deleted or demote themself | `UserController` | Code |

### Cross-domain communication

Everything is in-process and synchronous. Contexts call each other's static methods or query each other's tables. The only event-like mechanism is Eloquent's `saved`/`deleted` hook on `Service` and `ServiceAddon`, which flushes the price cache. There are no domain events, no queues and no outbox.

### Domain observations

- **Booking is a large aggregate.** 48 columns cover four lifecycle phases. It works because one booking really is one job, but invoicing and payment rules are spread across three controllers instead of living on the aggregate.
- **Bookings reference services by slug, with no foreign key.** Renaming a slug or deleting a service leaves old bookings pointing at nothing. The snapshot keeps their documents readable, but automatic pricing for un-snapshotted bookings falls back to zero.
- **Client email is only captured once.** `findOrCreateByPhone` returns the existing client unchanged, so a returning client's new email is used for the acknowledgement but not saved; later invoices go to the old address. Admin-created bookings capture no email at all.
- **Name and phone are copied onto each booking.** That is a deliberate snapshot of the contact at booking time, but nothing keeps the client record and the booking in step.
- **`subtotal` and `total` come from the browser.** They are stored as sent and used as a fallback value on the dashboard until a real quote exists. They never reach an invoice: quotes and invoices are always recalculated server-side.
