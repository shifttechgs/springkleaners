# Data Architecture

Part of SK-ARCH-001. This file holds chapter 10. Baseline commit `b1d19fc`; reverse-engineered from the 33 files in `database/migrations` and the casts in `app/Models`.

## 10 — Data architecture

### Conceptual model

![D-22 · Conceptual data model](diagrams/rendered/D-22-data-conceptual.svg)

*Figure D-22. Eight business concepts. Booking is the centre of gravity: it is the request, the quote, the scheduled job, the invoice and the payment record in one row.*

### Logical model

![D-23 · Logical ERD — business tables (crow's foot)](diagrams/rendered/D-23-erd-logical.svg)

*Figure D-23. Keys and relationships only. Two of the relationships (to `services` and `service_addons`) exist only in code: they are matched by slug and by key inside JSON, with no foreign key.*

### Physical model by domain

![D-24 · Physical ERD — Job lifecycle and CRM](diagrams/rendered/D-24-erd-booking-crm.svg)

*Figure D-24. `bookings` grew through eight migrations from July to November 2026; the column comments give the meaning each phase added.*

![D-25 · Physical ERD — Catalogue, settings and marketing](diagrams/rendered/D-25-erd-catalogue-settings.svg)

*Figure D-25. Standalone tables. Services were first seeded by migrations and are now edited live in Admin, so production prices differ from the seed values in code.*

![D-26 · Physical ERD — Identity and framework tables](diagrams/rendered/D-26-erd-identity-platform.svg)

*Figure D-26. Laravel's framework tables, abridged to the columns that matter here. Sessions, cache and cache locks all use the database drivers.*

### Tables

| Table | Rows represent | Owner module | Approx. columns | Notes |
|---|---|---|---|---|
| `bookings` | One job from request to payment | Job lifecycle | 48 | Aggregate root; status + invoice + payment |
| `clients` | One customer, keyed by phone | CRM | 9 | Unique `phone_normalized` |
| `expenses` | One cost | Cost tracking | 13 | Optional job link |
| `services` | One sellable service and its price rules | Catalogue | 20 | `bookable` decides if the wizard offers it |
| `service_addons` | One optional extra | Catalogue | 9 | `unit_label` null = flat price |
| `settings` | One business setting | Settings | 5 | Key/value, `value` is `text` |
| `lead_magnet_downloads` | One checklist request | Marketing | 6 | Name + email only |
| `users` | One back-office account | Identity | 12 | Role enum, invitation fields |

### Keys, constraints and indexes

| Table | Primary key | Unique | Foreign keys | Other indexes |
|---|---|---|---|---|
| `bookings` | `id` | `accepted_token`, `invoice_number` | `client_id → clients.id` on delete set null | `date`, `status` |
| `clients` | `id` | `phone_normalized` | — | — |
| `expenses` | `id` | — | `booking_id → bookings.id` set null; `created_by → users.id` set null | `category`, `date` |
| `services` | `id` | `slug` | — | — |
| `service_addons` | `id` | `key` | — | — |
| `settings` | `id` | `key` | — | — |
| `users` | `id` | `email` | `invited_by → users.id` set null | — |
| `lead_magnet_downloads` | `id` | — | — | — |

### Cardinality

| Relationship | Cardinality | Enforced by |
|---|---|---|
| Client → Booking | 1 to 0..* (a booking may have no client) | FK, nullable |
| Booking → Service | many to 1 | Code only (slug string) |
| Booking → ServiceAddon | many to many | Code only (JSON array of keys + JSON quantities) |
| Booking → Expense | 1 to 0..* | FK, nullable |
| User → Expense | 1 to 0..* | FK, nullable |
| User → User (invited_by) | 1 to 0..* | FK, nullable |

### Data integrity rules

| Rule | Where it lives | Gap |
|---|---|---|
| One booking per slot, two per day | Code, under a cache lock | No DB constraint by design (legacy free-text times) |
| Status is a known value | `BookingStatus` cast, validation | Column is a plain `varchar` |
| Money is exact | `decimal(8,2)` / `decimal(10,2)` and `decimal:2` casts | `bookings.subtotal`, `total`, `quoted_price` are `8,2` (max R999,999.99); deposits and catalogue are `10,2` |
| Quote total = sum of lines | Code (`QuotePricing`) | Totals are recalculated on read, never trusted from storage |
| Invoice numbers unique | Unique index | Format uses the booking id, so numbers are not sequential per year and reveal booking volume |
| Contact details valid | Validation on write | Booking phone and email are not format-checked beyond length |

### Data ownership and lifecycle

| Data | Created | Changed | Deleted | Retention |
|---|---|---|---|---|
| Booking | Website or staff | Staff, client (accept/decline), sweep | Never deleted in code | Indefinite |
| Client | First booking from that phone | Not updated by later bookings | Never | Indefinite |
| Expense | Staff | Staff | Staff (hard delete) | Indefinite |
| Service / add-on | Migration or admin | Admin | Admin (hard delete) | Old bookings keep a snapshot |
| Setting | Admin UI or default | Staff (business details, fuel) | Never | Current value only, no history |
| User | Admin | User (profile, password), admin (role) | Admin (hard delete) | — |
| Lead | Lead form | Never | Never | Indefinite |
| Session | Login | Each request | Lifetime 120 min, garbage-collected | Short |

### Auditing

There is no audit log. What exists is a set of single-purpose timestamps on `bookings` (`quote_sent_at`, `quote_edited_at`, `accepted_at`, `invoiced_at`, `invoice_revised_at`, `invoice_sent_at`, `deposit_paid_at`, `paid_at`, `confirmation_sent_at`, `thank_you_sent_at`) and `expenses.created_by`. They record *when* the latest change happened, never *who* made it or *what the previous value was*. Settings, including the bank account number, keep no history at all. [RISK-H]

### Personal data

Bookings hold names, phone numbers, street addresses, suburbs, access instructions (which can include gate codes) and whether pets are present; clients add email; leads hold name and email. This is personal information under South Africa's POPIA. The privacy policy page exists (`legal/privacy.blade.php`), but the code has no retention limit, export or deletion routine, and the client's address is sent to OpenRouteService when a fuel estimate is requested. [UNVERIFIED] whether the database is encrypted at rest on the host.

### Migration practice

- 33 migrations, all forward-only in practice; most have `down()` methods.
- Data migrations are mixed in with schema migrations: new services and add-ons were introduced by inserting rows, and one migration (`add_per_unit_window_addons`) freezes snapshots on existing bookings **before** repricing an add-on, which protected old quotes from a price change. That is careful work.
- Because production prices are edited in Admin after seeding, the seed values in migrations and `config/cleaning_services.php` are now historical. The live prices are in the production database; check Admin → Services, not the code.
- Migrations run on every deploy with `migrate --force`. There is no pre-migration backup step.
