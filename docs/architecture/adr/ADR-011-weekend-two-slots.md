# ADR-011 — Weekend-only calendar with two fixed slots

## Status
[ACCEPTED] · [DOCUMENTED] in `Booking::BOOKABLE_DAYS` ("Currently weekends only. Add 1–5 back to reopen weekdays") and config comments. The calendar was briefly opened to every day in September 2026 and returned to weekends.

## Context
The team works weekends, including office cleans. One team can do one job a morning and one an afternoon.

## Decision
Two fixed slots, 8:00–12:00 and 13:00–17:00; capacity two per day; Saturday and Sunday bookable; extra open days and closed days listed by date in config. Every surface (hero card, phone sheet, full form, admin, promo banner, `llms.txt`) reads the same constants.

## Alternatives
Free time selection; capacity per team; a staff availability table.

## Consequences
A simple, honest calendar; the banner and `llms.txt` can never promise a day the form refuses.

## Trade-offs
Opening a day needs a code deploy; capacity cannot grow with the team without code changes.

## Evidence
`app/Models/Booking.php`, `config/open_dates.php`, `config/closed_dates.php`, `App\Support\PromoBanner`, `tests/Feature/OpenDatesTest.php`, `ClosedDatesTest.php`.
