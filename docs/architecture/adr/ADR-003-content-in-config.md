# ADR-003 — Keep marketing content in config files

## Status
[ACCEPTED] · [DOCUMENTED] in `docs/memory.md` ("No database for content") and `docs/instructions.md`. Partly superseded for services, which moved to the database in July 2026 so prices could be edited in Admin.

## Context
Blog posts, suburb pages, service-page copy and FAQs change rarely and are written by the developer, not by staff.

## Decision
Store them as PHP arrays in `config/blog.php`, `config/locations.php`, `config/service_pages.php`, `config/faq.php`, with post bodies as Blade views. Prices inside that copy use placeholders (ADR-006).

## Alternatives
A CMS or database tables with an editor: more flexible for non-developers, but adds admin screens and migrations for content nobody else edits.

## Consequences
Content is versioned with the code, reviewed in diffs and cached by `config:cache`. Adding a suburb is one array entry.

## Trade-offs
Only a developer can publish content. Service data is now split: prices and scope in the `services` table, marketing copy in `config/service_pages.php`.

## Evidence
`config/*.php`, `BlogController`, `LocationController`, `ServiceController`, migration `add_scope_details_to_services_table`.
