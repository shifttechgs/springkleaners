# API Architecture

Part of SK-ARCH-001. This file holds chapter 11. Baseline commit `b1d19fc`; endpoint inventory from `php artisan route:list` (95 routes).

## 11 — API architecture

The platform is a server-rendered web application, not an API product. It exposes **three small JSON endpoints**; everything else returns HTML, XML, text or PDF. There is no versioning, no OpenAPI document and no third-party consumer.

![D-27 · API interaction map — consumers, endpoint groups, guards](diagrams/rendered/D-27-api-map.svg)

*Figure D-27. Consumers on the left, endpoint groups on the right, with the guard each group uses. Evidence: `routes/web.php`.*

### Route inventory

| Group | Routes | Guard | Response |
|---|---|---|---|
| Public pages | 12 GET + 1 legacy redirect + 1 permanent redirect | none | HTML |
| Discovery feeds | 3 GET | none | XML / text |
| Booking JSON | 2 | CSRF on POST | JSON |
| Lead capture | 1 POST | CSRF | PDF download |
| Token portals | 5 (3 GET, 2 POST) | UUID in path, CSRF on POST | HTML / PDF |
| Back-office guest | 7 | `throttle:5,1` on login, forgot, reset | HTML |
| Invitation | 2 | `signed` | HTML |
| Back-office | 40 | `auth` | HTML, 1 JSON, PDFs |
| Admin-only | 18 | `auth` + `admin` | HTML |
| Machine | `POST /deploy/migrate`, `GET /up` | token header / none | text |

### JSON contracts

<details open><summary><code>GET /book/availability?month=YYYY-MM-DD</code></summary>

Public. Runs the expiry sweep first. Response 200:

```json
{
  "counts": { "2026-12-05": 1 },
  "times": { "2026-12-05": ["8:00 AM – 12:00 PM"] },
  "capacity": 2,
  "slots": ["8:00 AM – 12:00 PM", "1:00 PM – 5:00 PM"],
  "bookable_days": [6, 0],
  "closed": { "2026-12-26": "Closed for the holidays" },
  "open": { "2026-12-16": "Extra pre-Christmas day" },
  "next_available": "2026-12-05"
}
```

Note: `closed` and `open` include the internal reason text for each date.
</details>

<details><summary><code>POST /book/reserve</code></summary>

Public, CSRF-protected, JSON body. Required: `service`, `date`, `time` (one of `slots`), `name`, `phone`, `email`. Optional: address, suburb, property_type, bedrooms, bathrooms, extra_rooms, last_cleaned, floor_types[], pets, notes, access_instructions, parking, photo_consent, addons[], addon_quantities{}, booking_type, frequency, subtotal, total.

| Status | Body | Meaning |
|---|---|---|
| 200 | `{"status":"ok"}` | Booking created as Pending |
| 422 | Laravel validation errors | Field problems |
| 422 | `{"status":"closed","message":"…"}` | Date is in `closed_dates` |
| 422 | `{"status":"invalid_day"}` | Past date or not a bookable day |
| 409 | `{"status":"full","next_available":"YYYY-MM-DD"}` | Both slots taken |
| 409 | `{"status":"time_taken"}` | Chosen slot taken, or lock wait timed out |

The response never returns the booking id or token, which is correct: the requester gets no handle on the record.
</details>

<details><summary><code>GET /admin/clients/search?q=</code></summary>

Authenticated. Returns up to 6 clients matching name, raw phone, or normalised digits (≥ 3 digits), each with suburb, address, access instructions and parking from their latest booking, for auto-filling the admin booking form.
</details>

### Conventions

| Concern | Convention in code |
|---|---|
| Naming | Resourceful paths for admin (`/admin/bookings/{booking}`), action sub-paths for commands (`/send-quote`, `/mark-paid`, `/send-email`) |
| Methods | GET reads; POST commands; PATCH for status update; PUT for full-form updates; DELETE for removal |
| Identifiers | Auto-increment ids in admin URLs; UUID tokens in client URLs; slugs for content |
| Validation | Inline `$request->validate()`; 422 JSON for XHR, redirect-back with errors for forms |
| Authorisation | Route middleware only; no policies or gates |
| Errors | Laravel defaults (404, 403, 419 CSRF, 429 throttle, 500); custom JSON `status` codes on the booking API |
| Pagination | `AdminPagination::PER_PAGE` with `withQueryString()`; pages past the end redirect to the last page |
| Versioning | None |
| Rate limiting | Login, forgot-password and reset-password (5/min); `POST /book/reserve` (6/min and 20/hour per IP, plus 3 successful bookings per IP per day, 429 `{"status":"too_many"}`) |

### Integration contracts (outbound)

| Integration | Call | Timeout | On failure |
|---|---|---|---|
| OpenRouteService geocode | `GET /geocode/search?api_key=…&text=…&boundary.country=ZA&size=1` | 12 s | `null`, warning logged |
| OpenRouteService matrix | `POST /v2/matrix/driving-car` with `Authorization: <key>` | 12 s | `null` |
| SMTP | Laravel mailer | Mailer default | Depends on the mailable (chapter 08) |
| WhatsApp | URL only: `https://wa.me/27815274711?text=…` | — | — |

The ORS geocode call puts the API key in the query string, which can end up in proxy logs; the matrix call correctly uses a header.
