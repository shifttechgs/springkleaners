<?php

/*
| The thin yellow strip at the top of every public page (and a chip in the phone homepage hero).
|
| It shows itself between `starts` and `ends` (inclusive) and disappears on its own afterwards. The wording is
| worked out in app/Support/PromoBanner.php from real availability: "Only 3 weekends left before Christmas",
| then "Last weekend before Christmas", then a happy-holidays note once `countdown_until` has passed.
|
| `id`: visitors who close the banner don't see it again; give it a new id to show a new banner to everyone.
| Set `enabled` to false to switch it off straight away.
*/

return [
    'enabled' => true,
    'id' => 'holidays-2026',
    'starts' => '2026-11-30',
    'ends' => '2027-01-01',
    'countdown_until' => '2026-12-24',
];
