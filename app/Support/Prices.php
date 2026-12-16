<?php

namespace App\Support;

use App\Models\Service;
use App\Models\ServiceAddon;
use Illuminate\Support\Facades\Cache;

/**
 * Prices written into copy (FAQ answers, meta descriptions, blog posts) as placeholders, filled in from the
 * live services table (Admin > Services) on the way out, so the text changes the moment the price does.
 * The FillPrices middleware runs fill() over every page.
 *
 *   {price:deep-cleaning}             "from" price: base + service fee, what a clean of the included size
 *                                     (2 bed, 1 bath) costs, the same figure the quote card shows → R1,800
 *   {price:deep-cleaning.base}        base price alone, without the service fee
 *   {price:deep-cleaning.service_fee} the service fee
 *   {price:window-cleaning.minimum}   minimum call-out (a per-item service's {price:slug} is this too) → R500
 *   {price:deep-cleaning.bedroom}     per extra bedroom    → R100
 *   {price:deep-cleaning.bathroom}    per extra bathroom   → R150
 *   {price:deep-cleaning.extra_room}  per extra room
 *   {price:addon.windows}             an add-on            → R50
 *   {price:12*addon.windows + 4*addon.sliding-door-panels}  a worked example → R920
 */
class Prices
{
    private const CACHE_KEY = 'prices:live';

    private const LAST_KNOWN_KEY = 'prices:last-known';

    /** Every price, keyed as in the placeholders. Cached briefly; cleared whenever a service or add-on is saved. */
    public static function table(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, 600, function () {
                $table = [];
                foreach (Service::all() as $service) {
                    // What the service starts at: base + fee, or the minimum call-out for a per-item service (windows).
                    $table[$service->slug] = $service->pricing === Service::PRICING_ITEMS
                        ? (float) $service->minimum_price
                        : (float) $service->base_price + (float) $service->service_fee;
                    $table[$service->slug.'.minimum'] = (float) $service->minimum_price;
                    $table[$service->slug.'.base'] = (float) $service->base_price;
                    $table[$service->slug.'.bedroom'] = (float) $service->bedroom_price;
                    $table[$service->slug.'.bathroom'] = (float) $service->bathroom_price;
                    $table[$service->slug.'.extra_room'] = (float) $service->extra_room_price;
                    $table[$service->slug.'.service_fee'] = (float) $service->service_fee;
                }
                foreach (ServiceAddon::all() as $addon) {
                    $table['addon.'.$addon->key] = (float) $addon->price;
                }
                Cache::forever(self::LAST_KNOWN_KEY, $table);

                return $table;
            });
        } catch (\Throwable $e) {
            // Database unreachable: the last prices we saw beat showing placeholders (or an error) to visitors.
            report($e);

            try {
                return Cache::get(self::LAST_KNOWN_KEY, []);
            } catch (\Throwable) {
                return []; // the cache can live in the same database
            }
        }
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** "R1,800" */
    public static function money(float $amount): string
    {
        return 'R'.number_format($amount, fmod($amount, 1.0) == 0.0 ? 0 : 2);
    }

    public static function get(string $key): ?float
    {
        return self::table()[$key] ?? null;
    }

    /** Replace every {price:…} placeholder. Unknown keys are left as they are (a test fails on any left in a page). */
    public static function fill(string $text): string
    {
        if (! str_contains($text, '{price:')) {
            return $text;
        }

        $table = self::table();

        return preg_replace_callback('/\{price:([a-z0-9.\-_*+ ]+)\}/', function (array $m) use ($table) {
            $total = 0.0;
            foreach (explode('+', $m[1]) as $term) {
                $parts = array_map('trim', explode('*', $term));
                $key = array_pop($parts);
                $times = $parts ? (float) $parts[0] : 1.0;
                if (! array_key_exists($key, $table)) {
                    return $m[0];
                }
                $total += $times * $table[$key];
            }

            return self::money($total);
        }, $text);
    }
}
