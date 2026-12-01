# Security Architecture

Part of SK-ARCH-001. This file holds chapter 12. Baseline commit `b1d19fc`. Implemented controls and gaps are kept in separate tables on purpose.

## 12 — Security architecture

![D-28 · Security architecture — trust zones and controls](diagrams/rendered/D-28-security-zones.svg)

*Figure D-28. Green boxes are controls in place; amber boxes are zones with known gaps. Evidence: `bootstrap/app.php`, `routes/web.php`, `app/Http/Middleware/*`, `DeployController`, `config/session.php`.*

### Identity and authentication

| Control | Implementation | Evidence | Status |
|---|---|---|---|
| Identity store | `users` table, Laravel session guard | `config/auth.php` | [IMPLEMENTED] |
| Password hashing | bcrypt via `hashed` cast; 12 rounds by default | `User::casts`, `.env.example` | [IMPLEMENTED] |
| Password policy | ≥ 10 characters + confirmation (invite, change); reset uses the broker's rules | `InvitationController`, `PasswordController` | [IMPLEMENTED] |
| Login throttling | 5 attempts per minute per IP+route | `throttle:5,1` | [IMPLEMENTED] |
| Session fixation | `session()->regenerate()` on login; invalidate + new CSRF token on logout | `AuthController` | [IMPLEMENTED] |
| Account enumeration | Generic login error; identical forgot-password message | `AuthController`, `ForgotPasswordController` | [IMPLEMENTED] |
| Onboarding | No shared passwords: signed 7-day invite, user sets their own | `UserController`, `InvitationController` | [IMPLEMENTED] |
| Password reset | Hashed token, 60-minute expiry, throttled | `config/auth.php` | [IMPLEMENTED] |
| "Remember me" | Long-lived remember token | `AuthController` | [IMPLEMENTED] |
| Multi-factor auth | None | — | Not built |
| Email verification | Column exists, not enforced | `email_verified_at` | Not used |

### Authorisation

Two roles, one middleware, no policies. Authorisation is by route group only.

| Capability | Anonymous | Token holder | Staff | Admin |
|---|:-:|:-:|:-:|:-:|
| Browse site, get instant quote, request a slot | ✓ | ✓ | ✓ | ✓ |
| View own quote, accept or decline | — | ✓ (that booking) | ✓ | ✓ |
| View and download own invoice | — | ✓ (that booking) | ✓ | ✓ |
| Dashboard, calendar, revenue and profit | — | — | ✓ | ✓ |
| Create bookings, change status, quote, reschedule | — | — | ✓ | ✓ |
| Edit invoices, mark deposit and payment | — | — | ✓ | ✓ |
| Email clients (confirmation, invoice, thank-you) | — | — | ✓ | ✓ |
| Clients and client search | — | — | ✓ | ✓ |
| Expenses (create, edit, delete) | — | — | ✓ | ✓ |
| Own profile, password, notification preference | — | — | ✓ | ✓ |
| Fuel settings | — | — | ✓ | ✓ |
| Business details and banking (every admin is emailed on a banking change) | — | — | — | ✓ |
| Users: invite, change role, remove | — | — | — | ✓ |
| Services and add-ons, including prices | — | — | — | ✓ |
| Run migrations via `/deploy/migrate` | — | — | — | — (token only) |

Every authenticated user sees every booking, client and amount. There is no data partitioning between staff, which is appropriate for a team this size.

### Token and signed-URL access

| Mechanism | Strength | Lifetime | Revocation |
|---|---|---|---|
| Quote/invoice `accepted_token` | UUID v4 (122 random bits), unique index | No expiry | None |
| Invitation link | HMAC-SHA256 over URL with `APP_KEY`, `expires` parameter | 7 days | Delete the user; resending issues a new link (old one still valid until expiry) |
| Reset link | Hashed token in `password_reset_tokens` | 60 minutes | Used once |
| Deploy endpoint | 48-character shared secret, `hash_equals` | Until rotated | Rotate `DEPLOY_TOKEN` |

Token pages carry `noindex, nofollow`, and `robots.txt` disallows `/quote/` and `/invoice/`, so search engines do not list them. The URLs still travel through WhatsApp and email, and anyone who sees one can read the client's name, address, price and banking details, and accept or decline.

### Input validation and output encoding

- Every write endpoint validates with Laravel rules, including type, length and enumerations ([IMPLEMENTED]).
- Eloquent and the query builder bind parameters. The `LIKE` searches interpolate user input into the pattern only, which is safe from injection ([IMPLEMENTED]). Raw SQL appears only as static `orderByRaw` / `selectRaw` strings.
- Blade escapes output by default. JSON-LD is built with `json_encode` in `@php` blocks ([IMPLEMENTED]).
- CSRF on every web POST except `deploy/migrate` ([IMPLEMENTED]).
- Mass assignment is guarded by explicit `$fillable` lists; controllers pass only validated arrays ([IMPLEMENTED]).

### Transport and headers

| Control | Status |
|---|---|
| HTTPS in production (`URL::forceScheme('https')`, TLS at the proxy) | [IMPLEMENTED] · proxy config [UNVERIFIED] |
| HSTS | [UNVERIFIED] — not set by the app |
| Content-Security-Policy, X-Frame-Options, Referrer-Policy | Not set by the app |
| Secure / HttpOnly / SameSite cookies | Laravel defaults (`http_only`, `same_site=lax`); `secure` depends on env [UNVERIFIED] |
| Session encryption at rest | `SESSION_ENCRYPT=false` in `.env.example` |
| Third-party script integrity | Alpine.js loaded from jsDelivr as `@3.x.x` with no SRI hash |

### Secrets

| Secret | Where | Note |
|---|---|---|
| `APP_KEY`, DB, SMTP, `ORS_API_KEY`, `DEPLOY_TOKEN` | Server `.env`, not in git (`.gitignore`) | With config cached, a change needs `php artisan optimize` |
| Business bank account and registration number | Hard-coded **defaults** in `App\Support\Company`, overridden by `settings` | Public information on invoices, but should not be in source |
| Notification copy addresses | Two personal addresses hard-coded in `BookingController` | Move to settings or config |
| Local `.env` | Present in the working copy, ignored by git | Contains the local SMTP account |

### Audit trails

None beyond timestamps (chapter 10). Nobody can tell who marked an invoice paid, who changed a price, or who edited the bank account number.

### Gaps and recommendations

| ID | Gap | Risk | Recommendation |
|---|---|---|---|
| SEC-01 | **Resolved 2026-12-02.** `POST /book/reserve` had no rate limit or bot check, and each request holds a slot for 5 days. Now: named limiter `booking-reserve` (6/min, 20/hour per IP), at most 3 *successful* bookings per IP per 24 h (failed attempts don't count), and a hidden `company_website` honeypot that returns a fake success and saves nothing. Limits in `config/cleaning_services.php` → `booking_limits`; tests in `tests/Feature/BookingAbuseLimitsTest.php`. Residual: a botnet with many IPs; add Cloudflare Turnstile if that appears. | [IMPLEMENTED] | Watch the log for `honeypot` and `daily booking cap` warnings. |
| SEC-02 | **Resolved 2026-12-02.** Staff could edit Business Details, including the bank account printed on every quote and invoice, unrecorded. Now: the routes sit in the `admin` group (staff get 403 and no tab), and any change to the account holder, type, bank, branch or account number emails every active admin (`BankingDetailsChangedMail`, account numbers masked to the last 4 digits) with who, when and from which IP, plus a `Banking details changed` log line. Tests: `tests/Feature/Admin/BusinessDetailsAccessTest.php`. Residual: a compromised admin account can still change it, but every other admin is told at once; MFA (SEC-08) and an audit table (roadmap 7) close that further. | [IMPLEMENTED] | — |
| SEC-03 | `POST /deposit-back-checklist` sends an email with a PDF attachment to any address, unthrottled. | [RISK-M] | Throttle and add a honeypot. |
| SEC-04 | Token links never expire and cannot be revoked; they expose address and banking details. | [RISK-M] | Expire unaccepted quote links with the hold window; allow regenerating a token; consider showing the address only partially. |
| SEC-05 | No security headers (CSP, frame-ancestors, HSTS, Referrer-Policy). | [RISK-M] | Add a small middleware; start CSP in report-only mode. |
| SEC-06 | Alpine.js from a floating CDN tag without SRI. A compromised CDN release runs in the admin panel. | [RISK-M] | Bundle Alpine through Vite (it is already the build tool) or pin a version with an SRI hash. |
| SEC-07 | `trustProxies(at: '*')` trusts forwarded headers from any client that reaches the app directly. | [RISK-L] | Restrict to the provider's proxy range if the container is reachable other than through the proxy [UNVERIFIED]. |
| SEC-08 | No MFA on accounts that can see all client data and change prices. | [RISK-M] | Add TOTP for admins first. |
| SEC-09 | `POST /deploy/migrate` is a live, high-privilege endpoint that the real deploy path no longer uses. | [RISK-L] | Leave `DEPLOY_TOKEN` empty in production (the endpoint then always 403s) or remove the route. |
| SEC-10 | `availability` JSON publishes internal reasons for open and closed dates. | [RISK-L] | Return dates only. |
| SEC-11 | Logs record client and user email addresses on mail failures; no log retention policy. | [RISK-L] | Rotate logs (`daily` channel, 14 days). |
| SEC-12 | ORS API key sent in a query string. | [RISK-L] | Use the header form for geocoding too. |

What is already done well: password handling, login throttling, session regeneration, CSRF, signed invitations, enumeration-safe reset, explicit `$fillable`, Blade escaping, noindex on private pages, constant-time token compare, and the "last admin" guards.
