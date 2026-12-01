# Google Business Profile posts

A queue of ready-to-publish GBP "Update" posts, plus a log of what's already gone out. Posted manually in the GBP dashboard (no API integration) — copy the text, set the CTA/link, attach a real photo, publish.

Per [`docs/reports/seo-geo-strategy-2026-07.md`](./reports/seo-geo-strategy-2026-07.md): weekly cadence, each post tied to real content (a blog post, a genuine operational change, a seasonal angle, a real before/after photo) — never a fabricated claim or stock-photo filler.

## How to publish one

1. Copy the post text below into GBP → Posts → Update.
2. Set the CTA button and link exactly as noted.
3. Attach a **real** job/crew photo from the gallery — not stock. Photo posts get meaningfully more views than text-only.
4. Move the entry from "Queue" to "Posted" below with the date it went out, so nothing gets reused too soon.

## Queue (ready to post)

### Now: extra weekdays before Christmas (16–18 Dec 2026) — time-sensitive
Post type **Event** (shows the dates and drops off by itself afterwards).
- **Event title:** Extra cleaning days before Christmas
- **Start / end:** Wed 16 Dec 2026 – Fri 18 Dec 2026
```
We've opened three extra weekdays before Christmas: Wednesday 16, Thursday 17 and Friday 18 December.

We normally only clean on weekends, so this is a rare chance to get your home or office sorted midweek, before family arrives or before you lock up for the holidays.

Deep cleaning, end-of-tenancy, carpets, upholstery, windows and more.

✔ Upfront pricing, no surprises
✔ Insured, background-checked team
✔ Book online in a couple of minutes

We only take two jobs a day, so these slots will go quickly. Serving Cape Town's Northern Suburbs: Milnerton, Table View, Blouberg, Parklands, Century City, Durbanville, Bellville and nearby.
```
- **CTA:** Book (if Reserve-with-Google is set up) or Learn more → `https://springkleaners.co.za/book`
- **Photo:** a real crew photo, ideally a home looking ready for the holidays
- **Length:** ~690 characters
- **Tied to:** `config/open_dates.php` opening 16–18 Dec (2026-12-01)
- **Post by:** as soon as possible; pointless after 18 Dec

### 1. Every-day scheduling launch
> ⚠️ **Out of date — don't post.** Bookings went back to weekends only; this post would promise days the booking form refuses.

```
Good news: we now clean every day of the week, not just weekends.

Deep Cleaning, End-of-Tenancy, Recurring Cleaning, Carpet, Upholstery, Window Cleaning and more — book whichever day actually suits your schedule.

✔ Free inspection, upfront pricing
✔ Fully insured & background-checked team
✔ Book online in minutes, no phone tag

Cape Town's Northern Suburbs — Parklands, Table View, Blouberg, Century City & beyond.
```
- **CTA:** Book (if Reserve-with-Google is set up) or Learn more → `https://springkleaners.co.za/book`
- **Photo:** a real crew/job photo from the gallery
- **Length:** ~430 characters
- **Tied to:** the booking calendar opening to every day (2026-09-02) — see [`memory.md`](./memory.md)
- **Priority:** post this one first — it's the freshest, most actionable update

### 2. Carpet cleaning cost & frequency
```
Carpet cleaning, done properly: R250/room, R950 minimum call-out, pet hair & odour treatment included. Coastal homes near Blouberg and Big Bay should book more often than inland ones — sea-air humidity speeds up musty buildup. Full pricing guide on our blog.
```
- **CTA:** Learn more → `https://springkleaners.co.za/blog/carpet-cleaning-cost-cape-town`
- **Photo:** a real carpet-cleaning job in progress, or a clean-finish shot
- **Length:** ~265 characters
- **Tied to:** [`carpet-cleaning-cost-cape-town`](../resources/views/blog/posts/carpet-cleaning-cost-cape-town.blade.php) blog post (2026-09-02)
- **Suggested timing:** week 2, after the every-day post has had a week to run

### 3. Window cleaning cost & salt residue
```
Salt residue doesn't just look bad on windows — left too long it can etch the glass. From R1,400/property or R40/pane. If you're in Bloubergstrand, Big Bay or Table View, your windows likely need cleaning every 2-4 weeks. See why on our blog.
```
- **CTA:** Learn more → `https://springkleaners.co.za/blog/window-cleaning-cost-cape-town`
- **Photo:** a real window-cleaning job, ideally a streak-free before/after
- **Length:** ~248 characters
- **Tied to:** [`window-cleaning-cost-cape-town`](../resources/views/blog/posts/window-cleaning-cost-cape-town.blade.php) blog post (2026-09-02)
- **Suggested timing:** week 3

## Posted

*(empty — move an entry here with its publish date once it's live on GBP)*
