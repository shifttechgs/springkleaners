# ADR-001 — One Laravel layered monolith

## Status
[ACCEPTED] · [INFERRED] from the code; in place since the first commit (June 2026).

## Context
A cleaning company with one developer and one or two operators needs a marketing site, a booking engine and a back-office. The traffic is small; the business rules (slots, pricing, invoices) are shared between the public site and the back-office.

## Decision
Build everything as one Laravel application with one MySQL database. Controllers sit on Eloquent models and a folder of static helper classes (`app/Support`). Blade renders every page server-side.

## Alternatives
- Separate marketing site (static or CMS) plus a booking SaaS: cheaper to start, but prices and availability would live in two places.
- API + SPA: more moving parts and a second deploy for no user-facing gain.
- Microservices: no team, scale or isolation need justifies them.

## Consequences
One deploy, one database, rules shared in-process. The public calculator, the FAQ and invoices all read the same prices.

## Trade-offs
Module boundaries are by convention only, so they erode without discipline. A fault in one area (for example SMTP) can slow unrelated requests.

## Evidence
`composer.json` (laravel/framework ^12), `routes/web.php`, `app/Support/*`, absence of any API or service split.
