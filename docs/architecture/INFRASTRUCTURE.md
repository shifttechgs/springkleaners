# Infrastructure, Deployment and Delivery

Part of SK-ARCH-001. This file holds chapters 13–14. Baseline commit `b1d19fc`.

Infrastructure is the least visible part of this system: the repository contains no Dockerfile, no infrastructure-as-code and no working CI. What follows separates what the code proves from what the owner has described and what still needs checking on the host.

## 13 — Infrastructure and deployment architecture

![D-29 · Deployment topology — verified vs. needs operational confirmation](diagrams/rendered/D-29-infra-deployment.svg)

*Figure D-29. Solid boxes are verified in code or by the owner's documented procedure; dashed grey boxes need confirmation on the host; the red box is the dead CI path. Evidence: `bootstrap/app.php`, `AppServiceProvider`, `.github/workflows/deploy.yml`, `docs/deployment.md`.*

### Environment inventory

| Component | Production | Local development | Evidence | Status |
|---|---|---|---|---|
| Hosting | Hosting Pods application container, app root `/app` | WAMP on Windows | Owner procedure; `trustProxies` comment | [IMPLEMENTED] (owner-confirmed) |
| Domain | `springkleaners.co.za` | `localhost` | `config/app.php`, `llms.txt` route | [IMPLEMENTED] |
| TLS | Terminated at the provider's reverse proxy | none | `bootstrap/app.php` comment | [UNVERIFIED] certificate source and renewal |
| PHP | 8.2 minimum (`composer.json`); docs mention 8.3 | WAMP PHP | `composer.json` | [UNVERIFIED] exact version on host |
| Web server | Provider-managed | `php artisan serve` | — | [UNVERIFIED] |
| Database | MySQL | MySQL (WAMP); tests use in-memory SQLite | `.env.example`, `phpunit.xml` | [IMPLEMENTED] · version, host and backups [UNVERIFIED] |
| Sessions, cache, locks | `database` driver | same | `.env.example` | [IMPLEMENTED] |
| Queue | `database` configured, nothing dispatched | same | `.env.example`, `app/Mail` | Configured, unused |
| Scheduler | `bookings:expire-stale-quotes` daily | — | `routes/console.php` | Code [IMPLEMENTED] · cron [UNVERIFIED] |
| Mail | SMTP over TLS | same SMTP account | `.env.example` | [IMPLEMENTED] · production provider [UNVERIFIED] |
| File storage | Local disk; nothing user-uploaded | same | `config/filesystems.php` | [IMPLEMENTED] |
| Logs | `storage/logs/laravel.log`, `stack` → `single` | same | `config/logging.php` | [IMPLEMENTED] · rotation none |
| Timezone | App runs in UTC; business day is Africa/Johannesburg (UTC+2) | same | `config/app.php`, `PromoBanner` | [IMPLEMENTED] |

### Runtime topology

A single application container serves everything. Requests arrive over HTTPS at the provider's proxy, which forwards plain HTTP to the container; Laravel rebuilds HTTPS URLs from `X-Forwarded-Proto` and, in production, forces the `https` scheme and the configured root URL. Static assets in `public/build` are compiled by Vite on the developer's machine and **committed to git** (`git ls-files public/build` lists the manifest and hashed CSS/JS). The host needs no Node toolchain, but a push with a stale build ships stale CSS; nothing checks that the committed build matches the sources.

### Timezone note

`config/app.php` sets `UTC`. `PromoBanner` correctly uses `Africa/Johannesburg`, but booking rules (`now()->startOfDay()`, "today" on the dashboard, the past-date check) use UTC. Between 00:00 and 02:00 Cape Town time the server still thinks it is yesterday, so a same-day booking check is two hours out. Low impact on a weekend-only, two-slot calendar, but worth fixing by setting `APP_TIMEZONE=Africa/Johannesburg`.

### Backup and recovery

| Item | Status |
|---|---|
| Database backups | [UNVERIFIED] — no backup script, schedule or documentation in the repository |
| Restore procedure | Not documented |
| Point-in-time recovery | Unknown |
| Code recovery | GitHub holds every commit; the host can re-pull any SHA |
| Configuration recovery | The production `.env` exists only on the server [UNVERIFIED copy elsewhere] |
| Assets | In git |

This is the single largest operational exposure: bookings, invoices and payment history live only in that database.

## 14 — DevOps and engineering lifecycle

![D-30 · Engineering delivery pipeline — current state](diagrams/rendered/D-30-pipeline-current.svg)

*Figure D-30. Amber steps are manual. Every push to `main` also fires a GitHub Actions workflow that fails. Evidence: `composer.json`, `package.json`, `phpunit.xml`, `playwright.config.js`, `.github/workflows/deploy.yml`, git history.*

| Practice | Current state | Evidence | Status |
|---|---|---|---|
| Source control | Git on GitHub; 110 commits; one author | `git log` | [IMPLEMENTED] |
| Branching | Trunk-based: everything is committed directly to `main`; no PRs, no review | `git branch -a` | [IMPLEMENTED] |
| Build | Composer (`--no-dev --optimize-autoloader` on deploy); Vite 7 + Tailwind 4 for CSS/JS; `scripts/image-variants.php` and `scripts/og-images.cjs` for images | `composer.json`, `package.json` | [IMPLEMENTED] |
| Unit / feature tests | 199 PHPUnit tests (163 methods plus data sets), in-memory SQLite, mail to `array` | `tests/Feature`, `phpunit.xml` | [IMPLEMENTED] |
| End-to-end tests | 30 Playwright tests, Chromium, against `php artisan serve` on port 8123 | `tests/e2e`, `playwright.config.js` | [IMPLEMENTED] |
| Code style | Laravel Pint installed, not enforced | `composer.json` | [PARTIAL] |
| Static analysis | None | — | Not built |
| Dependency audit | None | — | Not built |
| CI | `.github/workflows/deploy.yml` (build + FTPS + `/deploy/migrate`) fails on every run because its secrets were never set. It runs no tests. | Workflow file; `gh run list` (2026-09) | Broken, not in the deploy path |
| Deployment | Hosting Pods pulls `main` with a read-only SSH deploy key, then `composer install --no-dev`, `migrate --force`, `optimize:clear`, `optimize`, `chown` | Owner procedure, 2026-11-24 | [IMPLEMENTED] |
| Environment promotion | None: local → production. No staging | — | Not built |
| Database migrations | Run automatically on every deploy, no backup first | Deploy command | [IMPLEMENTED] |
| Rollback | Re-deploy an earlier commit by hand; migrations rarely reversed | — | Manual |
| Release verification | `curl` checks described in `docs/deployment.md`, by hand | — | Manual |
| Monitoring | Laravel log file only; `/up` health route exists, nothing polls it [UNVERIFIED] | `bootstrap/app.php` | [PARTIAL] |
| Error tracking | None | — | Not built |

### Documentation drift found during this review

| Document | Says | Code says |
|---|---|---|
| `docs/deployment.md`, `docs/instructions.md` | Deploys run through GitHub Actions over FTPS | Hosting Pods pulls from GitHub; the workflow is dead |
| `docs/instructions.md` | Only `bookings`, `clients`, `users`, `settings` are real tables; services live in config; only 3 services exist | 8 business tables; services are DB-driven; 14 services |
| `docs/memory.md` (2026-09-02) | Calendar opened to every day | `BOOKABLE_DAYS = [6, 0]`, weekends only, with `open_dates` exceptions |
| `docs/todo.md` | GA4 deferred | GA4 tag and funnel events are live |
| `README.md` | Laravel framework boilerplate | — |

### Target pipeline

![D-31 · Engineering delivery pipeline — recommended target](diagrams/rendered/D-31-pipeline-target.svg)

*Figure D-31. Recommendation only. The smallest useful change is a CI job that runs the existing tests on every push; everything else can follow.*
