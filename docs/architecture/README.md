# SpringKleaners — System Architecture & Engineering Blueprint

| | |
|---|---|
| Document | SK-ARCH-001 · version 1.0 |
| Date | 2 December 2026 |
| Baseline | Commit `b1d19fc` on `main` |
| Scope | The whole SpringKleaners Laravel application: public site, booking engine, client portals, back-office, data, security, infrastructure and delivery |
| Classification | Internal — contains security findings |

This folder documents the system as it is, grounded in the code, and separates that from recommendations. It changes no application code and adds no application dependency.

## Read it

- **HTML:** open [`artifact/index.html`](artifact/index.html) in a browser. Search, chapter navigation, light/dark mode, expandable details, click-to-enlarge diagrams, print styles. Fully self-contained (fonts load from Google Fonts when online).
- **PDF:** [`artifact/SpringKleaners-Architecture-Blueprint.pdf`](artifact/SpringKleaners-Architecture-Blueprint.pdf), A4 with page numbers.
- **Markdown:** the files below are the source of truth.

| File | Chapters |
|---|---|
| [SYSTEM_ARCHITECTURE.md](SYSTEM_ARCHITECTURE.md) | 01 Executive overview · 02 System landscape · 03 Capability map · 04 System architecture · 05 Components · 06 Domain |
| [BUSINESS_WORKFLOWS.md](BUSINESS_WORKFLOWS.md) | 07 Workflows · 08 Sequence diagrams · 09 State machines |
| [DATA_ARCHITECTURE.md](DATA_ARCHITECTURE.md) | 10 Data architecture |
| [API_ARCHITECTURE.md](API_ARCHITECTURE.md) | 11 API architecture |
| [SECURITY_ARCHITECTURE.md](SECURITY_ARCHITECTURE.md) | 12 Security architecture |
| [INFRASTRUCTURE.md](INFRASTRUCTURE.md) | 13 Infrastructure · 14 DevOps |
| [ENGINEERING_ROADMAP.md](ENGINEERING_ROADMAP.md) | 15 Non-functional · 17 Maturity · 18 Roadmap |
| [adr/](adr/README.md) | 16 Architecture Decision Records (ADR-001 to ADR-013) |
| [features/ONLINE_PAYMENTS.md](features/ONLINE_PAYMENTS.md) | 19 Feature design: deposit or full payment at booking (Paystack), with an [interactive simulator](features/payments-simulator.html) |
| [diagrams/source/](diagrams/source/) | 39 editable Mermaid diagrams, `D-01` to `D-39` |
| [diagrams/rendered/](diagrams/rendered/) | The same diagrams as SVG |

## Status legend

| Token in Markdown | Meaning |
|---|---|
| `[IMPLEMENTED]` | Verified in the code at the baseline commit |
| `[PARTIAL]` | Present but incomplete |
| `[PLANNED]` | Written down as intended but not built |
| `[RECOMMENDED]` | Proposed by this review |
| `[UNVERIFIED]` | Needs confirmation outside the repository (usually on the host) |
| `[RISK-H]` / `[RISK-M]` / `[RISK-L]` | High / medium / low risk finding |
| `[DOCUMENTED]` / `[INFERRED]` | ADR origin: written down before, or reconstructed from code |
| `[L1]`–`[L5]` | Maturity level |

## Diagram notation

Yellow rounded = person or external actor · navy = the system's own containers and key components · white = internal component · dashed grey = external system or unverified infrastructure · amber = partial or manual · red dashed = broken · violet dashed = recommended, not built. C4 for structure, UML for sequences and states, swimlanes for workflows, crow's foot for data.

## Rebuild

```bash
# from the repository root; uses the Playwright Chromium already installed for e2e tests
node docs/architecture/tools/build.mjs              # diagrams → SVG, Markdown → HTML, HTML → PDF
node docs/architecture/tools/build.mjs --diagrams   # only re-render diagrams
node docs/architecture/tools/build.mjs --no-pdf     # skip the PDF
```

The build fetches Mermaid 11.4.1 and marked 15.0.6 from jsDelivr at build time only. Chapters are collected from every Markdown file by their `## NN — Title` heading and ordered by number, so a chapter can move between files without touching the build.

## Keeping it true

- When a change alters a rule, a table or a route, update the chapter and the diagram in the same commit.
- Record significant decisions as a new ADR from `adr/ADR-template.md`.
- Re-baseline (update the commit and date above) whenever the document is re-reviewed.
