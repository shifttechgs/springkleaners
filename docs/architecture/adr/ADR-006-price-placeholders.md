# ADR-006 — Prices written into copy as placeholders

## Status
[ACCEPTED] · [DOCUMENTED] in `App\Support\Prices` and commits `25c9873`, `7c5943c` (November 2026).

## Context
Hand-typed prices in FAQs, blog posts and meta descriptions drifted from the prices in Admin.

## Decision
Copy uses `{price:slug}`, `{price:slug.bedroom}`, `{price:addon.key}` and simple sums such as `{price:12*addon.windows + 4*addon.sliding-door-panels}`. The `FillPrices` web middleware replaces them in every HTML response from a cached price table (600 s, flushed when a service or add-on is saved, last-known fallback if the DB is down). A test fails if any placeholder survives into a page.

## Alternatives
Render prices in Blade with helpers: does not reach config-stored copy or meta tags as easily. Manual updates: the problem being solved.

## Consequences
Published prices cannot drift from charged prices.

## Trade-offs
A regex pass over every HTML response; `Content-Length` removed; placeholders are invisible to tools that read source copy.

## Evidence
`app/Http/Middleware/FillPrices.php`, `app/Support/Prices.php`, `Service::booted`, `tests/Feature/LivePricesTest.php`.
