# ADR-002 — Enforce slot capacity in code under a per-date cache lock

## Status
[ACCEPTED] · [DOCUMENTED] in code comments on `Booking::withDateLock` and the reserve/store/quote-editor paths.

## Context
Only two slots exist each day. Two visitors (or a visitor and a staff member) can submit for the same slot at the same moment. Older bookings stored free-text times such as "9:00 AM", which belong to a slot only after `Booking::slotFor()` maps them, so a unique `(date, time)` index cannot express the rule.

## Decision
Every write that creates or moves a booking runs "count, check slot, write" inside `Cache::lock('booking-date:Y-m-d', 15)->block(10)`. The same lock is used by the website, admin booking creation and quote-editor rescheduling. A lock timeout is reported as "slot taken".

## Alternatives
- Unique DB index on `(date, time)`: blocked by legacy time strings; would also not cap the day at two.
- `SELECT … FOR UPDATE` in a transaction: works on MySQL but not on the SQLite test database, and needs a row to lock.
- Optimistic insert then re-check: leaves a window for two winners.

## Consequences
Double-booking is prevented without schema tricks, and tests cover it.

## Trade-offs
Correctness depends on every writer remembering the lock (three copies of the logic today) and on the cache store being shared (`database` today). A `file` cache across two servers would silently break the guarantee.

## Evidence
`app/Models/Booking.php` (`withDateLock`, `takenSlots`, `slotFor`), `BookingController::reserve`, `Admin\BookingController::store`, `QuoteEditorController::update`, `tests/Feature/BookingSlotsTest.php`.
