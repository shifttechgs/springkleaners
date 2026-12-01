<?php

/*
| Extra days we take bookings on, outside the normal weekend days (Booking::BOOKABLE_DAYS).
| Clients can pick them on the hero card, the phone booking sheet and the full booking form,
| the server accepts them, and admin can schedule onto them.
|
| Add a line per date, 'YYYY-MM-DD' => 'reason' (the reason is for us). A date in config/closed_dates.php
| stays closed even if it's listed here. Past dates can be deleted.
*/

return [
    '2026-12-16' => 'Extra pre-Christmas day',
    '2026-12-17' => 'Extra pre-Christmas day',
    '2026-12-18' => 'Extra pre-Christmas day',
];
