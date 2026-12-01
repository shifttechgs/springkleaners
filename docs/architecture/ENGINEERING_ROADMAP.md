# Engineering Assessment and Roadmap

Part of SK-ARCH-001. This file holds chapters 15, 17 and 18. Chapter 16 (Architecture Decision Records) is in [adr/README.md](adr/README.md). Baseline commit `b1d19fc`.

No performance figures in this document were measured in production. Where a number appears it comes from the code (a timeout, a cache TTL, a capacity) or from the local test run.

## 15 — Non-functional architecture

| Quality | Current implementation | Risks | Improvement |
|---|---|---|---|
| **Performance** | Server-rendered pages; AVIF images with `srcset`; Tailwind compiled; GSAP only on the home page; prices cached 600 s; HQ geocode cached forever. | Synchronous SMTP inside `POST /book/reserve` (up to four or more sends); `nextAvailableDate()` can run up to ~240 queries when a month is full; dashboard loads whole result sets to sum in PHP; `Services::list()` re-queries on every call. | Queue mail; compute `next_available` from one query; sum in SQL; memoise `Services::list()` per request. |
| **Scalability** | Single container, single database. Load is tiny: capacity is two jobs a day. | None at current volume. Database cache and session drivers add DB load as traffic grows. | Nothing needed yet. If traffic grows, move cache/sessions to Redis before adding servers. |
| **Availability** | One container, one database, no redundancy. Pages degrade gracefully when the DB fails (`Prices` last-known, `QuoteFlow` empty, banner calendar fallback). | Single points of failure everywhere. No uptime monitoring. | External uptime check on `/up` and `/book`. Accept single-node for now. |
| **Reliability** | Per-date lock; idempotent accept/decline; data migrations that freeze old quotes before repricing; email failures on booking logged, not fatal. | Uncaught SMTP errors on four staff email actions; free-form status changes; schedule depends on unverified cron; booking `subtotal/total` trusted from the browser for dashboard fallback values. | Catch and report all mail failures; enforce transitions; verify cron. |
| **Maintainability** | Small, readable codebase with intent-revealing comments; consistent naming; tests describe business rules. | Fat controllers (validation, rules and persistence together); duplicated capacity checks in three controllers; 48-column booking table; config-vs-DB content split; docs drift. | Extract `BookingService::reserve()`, `BookingStateMachine`, FormRequests. Refresh `docs/instructions.md`. |
| **Security** | See chapter 12. Strong basics. | Unthrottled lead form, no general audit log, no headers, no MFA. | SEC-03 to SEC-06 first (SEC-01, SEC-02 resolved). |
| **Extensibility** | New services and add-ons need no code; new suburbs and posts are a config entry; open/closed dates are a config edit. | Adding a third slot or staff-based capacity needs code changes in several places; slot labels are stored as display strings. | Model slots and capacity as data when the team grows. |
| **Accessibility** | Semantic Blade, alt text policy, `aria` labels on key controls; Playwright mobile sweeps. | No automated accessibility checks. | Add axe-core to the Playwright suite. |
| **Testability** | 199 feature tests with in-memory DB and array mailer; e2e for critical flows. | Static `App\Support` classes are hard to substitute; tests not run automatically. | CI; inject time (`Carbon::setTestNow` is already usable). |
| **Observability** | Single log file; `critical` log when the official booking alert fails. | Nobody is alerted by a log line; no error tracking; no metrics. | Error tracker (Sentry, Flare or similar), daily log channel, mail failure alerts. |
| **Disaster recovery** | Code in GitHub; host can re-pull. | Backups unverified; `.env` only on server; no restore drill. | Daily off-site encrypted dumps plus a pre-deploy dump; keep `.env` in a password manager; test a restore quarterly. |

## 17 — Engineering maturity assessment

Scale: 1 Initial · 2 Foundational · 3 Established · 4 Optimized · 5 Advanced. Scores are for a production system that takes customer data and money, not for a prototype.

| Dimension | Level | Evidence and reasoning |
|---|---|---|
| Architecture fit | [L3] | A layered monolith sized to the business, with clear domain helpers and well-placed invariants. Not higher: boundaries are by convention and the booking aggregate is spread across controllers. |
| Domain modelling | [L3] | Enums with behaviour, snapshot pattern, slot and capacity rules on the model, careful price-lock and revision semantics. Lifecycle transitions are not enforced. |
| Data management | [L2] | Proper keys, unique tokens, decimal money, considered data migrations. No FK to services, no audit history, no retention, backups unverified. |
| Code quality | [L3] | Readable, commented, consistent. Fat controllers and duplicated capacity logic hold it back. No static analysis. |
| Testing | [L3] | 199 feature tests and 30 e2e tests covering business rules is well above typical for a team of one. Not automated, no coverage figure. |
| Security | [L2] | Solid framework-level controls; booking endpoint now rate-limited; banking admin-only with alerts. Unthrottled lead form, no audit, no headers, no MFA. |
| Delivery and CI/CD | [L2] | Automatic deploy from `main` works. No CI gate, no staging, no automated verification, a broken workflow left in place. |
| Operations and observability | [L1] | One log file, no alerting, no uptime monitor, cron and backups unverified. |
| Documentation | [L2] | Good in-repo notes and decision history, but several are out of date; README is framework boilerplate. This blueprint lifts it. |
| Performance | [L3] | Fine for the load; images and assets well optimised; a few obvious inefficiencies. |

### Strengths

- Concurrency-safe booking with a shared lock for web and admin.
- One source of truth for prices, enforced by a test.
- Legally careful documents: frozen scope, revision flags, payment lock.
- A test suite that encodes the business rules.
- Graceful degradation when the database is unreachable.

### Technical debt register

| ID | Debt | Interest being paid |
|---|---|---|
| TD-01 | Capacity check duplicated in `BookingController`, Admin `BookingController`, `QuoteEditorController` | A rule change must be made three times |
| TD-02 | Status transitions not modelled | Odd states reachable from the status menu |
| TD-03 | Synchronous mail | Slow requests; 500s on SMTP errors |
| TD-04 | `bookings.service` has no FK | Orphaned references after a slug change |
| TD-05 | Client email not updated on later bookings | Invoices go to stale addresses |
| TD-06 | Dead CI workflow and `/deploy/migrate` endpoint | Noise, false alarms, an unused privileged endpoint |
| TD-07 | Hard-coded emails, banking defaults, WhatsApp number | Config changes need a deploy |
| TD-08 | Outdated docs | New contributors are misled |
| TD-09 | `booking_type`/`frequency` stored but unused | Looks like recurring bookings exist; they do not |
| TD-10 | UTC application timezone | Date edge cases near midnight |

## 18 — Future-state architecture and roadmap

The target is **the same monolith, made safer and more observable**. Microservices, a SPA rewrite or a separate API would add cost without solving a problem this business has.

![D-32 · Future-state architecture — pragmatic evolution of the monolith](diagrams/rendered/D-32-future-state.svg)

*Figure D-32. Navy = exists today; violet dashed = recommended. Recommendation only.*

### Immediate priorities (next 2 weeks)

| # | Action | Impact | Risk reduced | Effort | Depends on |
|---|---|---|---|---|---|
| 1 | Confirm database backups with Hosting Pods; add a daily off-site dump and one restore test | Very high | Data loss | S | Host access |
| 2 | ~~Rate-limit `/book/reserve`; add a honeypot~~ **Done 2026-12-02.** Still to do: the same for `/deposit-back-checklist` | High | Calendar and inbox abuse (SEC-01 resolved, SEC-03 open) | S | — |
| 3 | ~~Move Business Details into the admin-only group; email admins on banking changes~~ **Done 2026-12-02.** | High | Payment redirection (SEC-02 resolved) | S | — |
| 4 | Verify the scheduler cron on the pod | Medium | Stale holds blocking slots | S | Host access |
| 5 | Delete or disable the failing GitHub workflow; clear `DEPLOY_TOKEN` in production | Medium | Noise, unused privileged endpoint | S | — |
| 6 | Add a CI workflow that runs `php artisan test` on every push | High | Regressions reaching customers | S | — |

### Short-term (1–3 months)

| # | Action | Impact | Effort |
|---|---|---|---|
| 7 | Audit log table for status, price, payment and setting changes (who, when, old, new) | High | M |
| 8 | `BookingStateMachine` with an explicit transition table, used by every controller | High | M |
| 9 | Queue all mail with a database queue worker (supervised by the host) and catch every failure | Medium | M |
| 10 | Uptime monitor on `/up` and `/book`; error tracking | High | S |
| 11 | Security headers middleware; bundle Alpine via Vite | Medium | S |
| 12 | Update client email on new bookings; capture email on admin bookings | Medium | S |
| 13 | Set `APP_TIMEZONE=Africa/Johannesburg` with a test for the midnight boundary | Low | S |
| 14 | Refresh `docs/instructions.md`, `deployment.md`, `todo.md`, root README | Medium | S |

### Medium-term (3–9 months)

| # | Action | Why |
|---|---|---|
| 15 | Extract `BookingService` (reserve, reschedule, reopen) to remove the triplicated capacity logic | One place for the most important rule |
| 16 | Organise `app/` into modules (Scheduling, QuotingBilling, CRM, Catalogue) | Boundaries before growth |
| 17 | Staging pod fed from a `staging` branch, with Playwright smoke tests | Safe promotion |
| 18 | Token expiry and regeneration for quote links | SEC-04 |
| 19 | MFA for admins | SEC-08 |
| 20 | POPIA tooling: export and delete a client's data, retention rule for leads | Compliance |

### Long-term (9 months +, only if the business needs it)

| Trigger | Response |
|---|---|
| More than one team or more slots per day | Model teams, slots and capacity as data; assign bookings to teams |
| Recurring contracts become common | Real recurrence (series, generated occurrences) using the unused `frequency` column |
| Clients ask to pay online | A payment provider behind a `PaymentGateway` interface, webhook-driven `payment_status` (revisit ADR-007) |
| Traffic or staff count grows | Redis for cache, sessions and queues; a second web container |
| Accounting integration needed | Export invoices and expenses to the accounting system |

### Current versus future

| Area | Today | Target |
|---|---|---|
| Architecture | Layered monolith, implicit modules | Modular monolith, explicit modules and a booking state machine |
| Booking safety | Per-date lock, per-IP rate limits, daily booking cap, honeypot | Lock + rate limits + honeypot (+ CAPTCHA on demand) |
| Email | Synchronous, partly unguarded | Queued, retried, every failure reported |
| Audit | Timestamps only | Append-only audit log |
| Access | 2 roles, banking admin-only with change alerts | Banking admin-only, MFA for admins |
| Delivery | Push to `main` deploys untested code | CI gate, pre-deploy backup, automated smoke test |
| Operations | Log file | Uptime + error tracking + verified cron |
| Data protection | Backups unverified | Daily off-site encrypted backups with restore drills |
| Docs | Partly stale | This blueprint, kept in step via ADRs |
