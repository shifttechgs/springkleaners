# ADR-009 — Hand-built Blade/Alpine back-office with two roles

## Status
[ACCEPTED] · [DOCUMENTED] in `docs/memory.md` ("No Filament, no spatie/laravel-permission … explicitly rejected as scope creep").

## Context
Two or three people run the business, mostly from phones.

## Decision
Build the admin with Blade, Alpine and Tailwind, an iOS-style phone layout (tab bar, sheets, swipe rows), and a single `role` column with `admin` and `staff`. One middleware guards admin-only routes.

## Alternatives
Filament or Nova; a permissions package.

## Consequences
Full control over the phone experience; no package upgrade treadmill.

## Trade-offs
Every screen is custom code; authorisation is coarse (route groups, no policies), which is why Business Details ended up on the staff side.

## Evidence
`resources/views/admin/*`, `app/Enums/UserRole.php`, `EnsureUserIsAdmin`, `tests/e2e/admin-mobile.spec.js`.
