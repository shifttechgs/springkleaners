# Architecture Decision Records

Part of SK-ARCH-001. This file holds chapter 16. Each ADR is its own file in this folder; copy `ADR-template.md` for new ones.

## 16 — Architecture Decision Records

The project never kept formal ADRs. This catalogue reconstructs them. Each record says where the decision came from:

- [DOCUMENTED] — the decision and its reason are written down in the repository (`docs/memory.md`, `docs/instructions.md`, code comments, migration comments) or in the owner's recorded instructions.
- [INFERRED] — the decision is visible in the code but its reasoning was reconstructed during this review.

| ID | Decision | Status | Origin |
|---|---|---|---|
| ADR-001 | One Laravel layered monolith | [ACCEPTED] | [INFERRED] |
| ADR-002 | Enforce slot capacity in code under a per-date cache lock | [ACCEPTED] | [DOCUMENTED] |
| ADR-003 | Keep marketing content in config files, not the database | [ACCEPTED] | [DOCUMENTED] |
| ADR-004 | One `bookings` row carries request, quote, invoice and payment | [ACCEPTED] | [DOCUMENTED] |
| ADR-005 | Freeze the service scope onto the booking | [ACCEPTED] | [DOCUMENTED] |
| ADR-006 | Write prices into copy as placeholders filled at response time | [ACCEPTED] | [DOCUMENTED] |
| ADR-007 | No payment gateway; WhatsApp-first communication | [ACCEPTED] | [DOCUMENTED] |
| ADR-008 | Client portals use unguessable token URLs, not client accounts | [ACCEPTED] | [INFERRED] |
| ADR-009 | Hand-built Blade/Alpine back-office with two roles | [ACCEPTED] | [DOCUMENTED] |
| ADR-010 | Deploy by Hosting Pods git pull | [ACCEPTED] | [DOCUMENTED] |
| ADR-011 | Weekend-only calendar with two fixed slots | [ACCEPTED] | [DOCUMENTED] |
| ADR-012 | Explicit booking state machine | [PROPOSED] | Review recommendation |
| ADR-013 | Take deposits and full payments online with Paystack | [PROPOSED] | Owner request, 2 Dec 2026 (chapter 19) |

Expand a record below to read it in full.
