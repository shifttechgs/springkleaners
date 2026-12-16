<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Service;
use Illuminate\Validation\ValidationException;

class QuotePricing
{
    private const BEDROOM_COUNTS = ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5+' => 5];

    private const BATHROOM_COUNTS = ['1' => 1, '2' => 2, '3' => 3, '4+' => 4];

    private const ROOM_COUNTS = ['0' => 0, '1' => 1, '2' => 2, '3' => 3, '4+' => 4];

    /**
     * Build an itemised quote breakdown for a booking, for display on the
     * quote and invoice PDFs. Reads the stored booking fields + service
     * config, with the wording taken from the booking's frozen scope
     * snapshot — does not re-derive the persisted subtotal/total, only
     * explains how they were made up.
     *
     * @return array<int, array{description: string, note: ?string, qty: int, unit_price: float, total: float}>
     */
    public static function lineItems(Booking $booking): array
    {
        if (static::isCustom($booking)) {
            return array_map(fn (array $item) => static::line(
                (string) ($item['description'] ?? ''),
                $item['note'] ?? null,
                (int) ($item['qty'] ?? 1),
                (float) ($item['unit_price'] ?? 0),
            ), $booking->quote_items);
        }

        return static::automaticLineItems($booking);
    }

    /** The fields of a service's current price that a booking locks in (see Booking::booted). */
    public const RATE_FIELDS = ['base_price', 'included_bedrooms', 'included_bathrooms', 'bedroom_price', 'bathroom_price', 'extra_room_price', 'service_fee', 'minimum_price', 'pricing'];

    /** A service's prices as they stand now, or null for an unknown service. */
    public static function currentRates(?string $slug): ?array
    {
        $service = $slug ? Services::find($slug) : null;

        if (! $service) {
            return null;
        }

        return collect(static::RATE_FIELDS)->mapWithKeys(fn ($field) => [
            $field => match (true) {
                $field === 'pricing' => (string) ($service['pricing'] ?? Service::PRICING_ROOMS),
                str_starts_with($field, 'included_') => (int) ($service[$field] ?? 0),
                default => (float) ($service[$field] ?? 0),
            },
        ])->all();
    }

    /** True when an admin has edited this quote's lines by hand. */
    public static function isCustom(Booking $booking): bool
    {
        return ! empty($booking->quote_items);
    }

    /** Sum of a set of quote lines, rounded to cents. */
    public static function total(array $items): float
    {
        return round(array_sum(array_map(fn (array $item) => (float) $item['total'], $items)), 2);
    }

    /** One quote line, with its total worked out and rounded to cents. */
    public static function line(string $description, ?string $note, int $qty, float $unitPrice): array
    {
        return [
            'description' => $description,
            'note' => filled($note) ? $note : null,
            'qty' => $qty,
            'unit_price' => round($unitPrice, 2),
            'total' => round($qty * $unitPrice, 2),
        ];
    }

    /**
     * The booking fields to save when an admin sets a final price directly (the quick "price" box rather than
     * the line editor). The lines always have to add up to the price the client sees, so:
     *  - a hand-edited quote keeps its own total (the lines are the price; edit them to change it);
     *  - an automatic quote that is overridden gets its lines frozen plus a "Price adjustment" line for the gap.
     *
     * @return array{quoted_price: float, quote_items?: array<int, array>}
     */
    public static function priceOverride(Booking $booking, float $price): array
    {
        $lines = static::lineItems($booking);
        $linesTotal = static::total($lines);

        if (static::isCustom($booking)) {
            return ['quoted_price' => $linesTotal];
        }

        $price = round($price, 2);

        if (abs($price - $linesTotal) < 0.005) {
            return ['quoted_price' => $price];
        }

        $lines[] = static::line('Price adjustment', 'Agreed change to the estimated price.', 1, $price - $linesTotal);

        return ['quoted_price' => $price, 'quote_items' => static::storable($lines)];
    }

    /** Lines in the shape stored on the booking (totals are always recalculated, never trusted). */
    public static function storable(array $lines): array
    {
        return array_values(array_map(fn (array $line) => [
            'description' => $line['description'],
            'note' => $line['note'] ?? null,
            'qty' => (int) $line['qty'],
            'unit_price' => round((float) $line['unit_price'], 2),
        ], $lines));
    }

    /**
     * The lines worked out from the service and add-on prices.
     *
     * @return array<int, array{description: string, note: ?string, qty: int, unit_price: float, total: float}>
     */
    public static function automaticLineItems(Booking $booking): array
    {
        // The rates locked in when the booking was made; live prices only for a booking that somehow has none.
        $service = filled($booking->price_rates) ? $booking->price_rates : (static::currentRates($booking->service) ?? []);
        $snapshot = ServiceSnapshot::for($booking);

        $bedroomCount = self::BEDROOM_COUNTS[$booking->bedrooms] ?? 0;
        $bathroomCount = self::BATHROOM_COUNTS[$booking->bathrooms] ?? 0;
        $extraRoomsCount = self::ROOM_COUNTS[$booking->extra_rooms] ?? 0;

        $includedBedrooms = $service['included_bedrooms'] ?? 0;
        $includedBathrooms = $service['included_bathrooms'] ?? 0;

        $extraBedrooms = max(0, $bedroomCount - $includedBedrooms);
        $extraBathrooms = max(0, $bathroomCount - $includedBathrooms);

        $items = [];

        // A per-item service (Window Cleaning) has no base rate or rooms: its price is the windows and panels booked.
        if (($service['pricing'] ?? Service::PRICING_ROOMS) !== Service::PRICING_ITEMS) {
            $items[] = [
                'description' => $snapshot['name'].' — base rate ('.$includedBedrooms.' bed, '.$includedBathrooms.' bath included)',
                // The full scope wording is printed in its own block on the
                // document, so the table row stays a one-liner.
                'note' => null,
                'qty' => 1,
                'unit_price' => (float) ($service['base_price'] ?? 0),
                'total' => (float) ($service['base_price'] ?? 0),
            ];

            if ($extraBedrooms > 0) {
                $items[] = [
                    'description' => 'Extra bedroom(s)',
                    'note' => 'Beyond the '.$includedBedrooms.' bedroom(s) covered by the base rate.',
                    'qty' => $extraBedrooms,
                    'unit_price' => (float) ($service['bedroom_price'] ?? 0),
                    'total' => $extraBedrooms * (float) ($service['bedroom_price'] ?? 0),
                ];
            }

            if ($extraBathrooms > 0) {
                $items[] = [
                    'description' => 'Extra bathroom(s)',
                    'note' => 'Beyond the '.$includedBathrooms.' bathroom(s) covered by the base rate.',
                    'qty' => $extraBathrooms,
                    'unit_price' => (float) ($service['bathroom_price'] ?? 0),
                    'total' => $extraBathrooms * (float) ($service['bathroom_price'] ?? 0),
                ];
            }

            if ($extraRoomsCount > 0) {
                $items[] = [
                    'description' => 'Extra room(s)',
                    'note' => 'Additional living, dining or utility rooms cleaned.',
                    'qty' => $extraRoomsCount,
                    'unit_price' => (float) ($service['extra_room_price'] ?? 0),
                    'total' => $extraRoomsCount * (float) ($service['extra_room_price'] ?? 0),
                ];
            }
        }

        foreach ($snapshot['addons'] as $addon) {
            $qty = max(1, (int) ($addon['qty'] ?? 1));

            $items[] = [
                'description' => $addon['label'].(filled($addon['unit_label'] ?? null) ? ' (per '.$addon['unit_label'].')' : ''),
                'note' => $addon['description'] ?? null,
                'qty' => $qty,
                'unit_price' => (float) $addon['price'],
                'total' => $qty * (float) $addon['price'],
            ];
        }

        // A service priced with no separate fee (it's in the base rate) doesn't print a "Service fee R0.00" line.
        if ((float) ($service['service_fee'] ?? 0) > 0) {
            $items[] = [
                'description' => 'Service fee',
                'note' => 'Covers travel, cleaning products and equipment.',
                'qty' => 1,
                'unit_price' => (float) ($service['service_fee'] ?? 0),
                'total' => (float) ($service['service_fee'] ?? 0),
            ];
        }

        // Below the service's minimum call-out, a top-up line brings the lines up to it, so they add up to the price.
        $minimum = (float) ($service['minimum_price'] ?? 0);
        $sum = static::total($items);

        if ($minimum > 0 && $sum < $minimum) {
            $items[] = static::line('Minimum call-out top-up', 'Jobs under R'.number_format($minimum).' are charged the minimum call-out.', 1, $minimum - $sum);
        }

        return $items;
    }

    /**
     * Booking data for a per-item service (Window Cleaning), ready to save: only the per-item add-ons count, there are
     * no rooms to price, and the price is worked out here. Any other service's data comes back unchanged.
     *
     * @throws ValidationException when no windows or door panels were booked
     */
    public static function prepareItemBooking(array $data): array
    {
        $service = Services::find($data['service'] ?? '');

        if (! Services::isItemPriced($service)) {
            return $data;
        }

        $unitKeys = Services::unitAddonKeys();
        $addons = array_values(array_intersect($data['addons'] ?? [], $unitKeys));

        if ($addons === []) {
            throw ValidationException::withMessages(['addons' => 'Add how many windows or glass door panels you need cleaned.']);
        }

        $quantities = array_intersect_key($data['addon_quantities'] ?? [], array_flip($addons));

        return [
            ...$data,
            'addons' => $addons,
            'addon_quantities' => $quantities ?: null,
            'bedrooms' => null,
            'bathrooms' => null,
            'extra_rooms' => null,
            'last_cleaned' => null,
            'floor_types' => null,
            ...static::itemTotals(static::currentRates($data['service']), $addons, $quantities),
        ];
    }

    /**
     * Subtotal and total for a per-item service (Window Cleaning), worked out on the server from the add-ons booked
     * and the service's rates, so the saved price never depends on what the browser sent.
     *
     * @param  array<int, string>  $addonKeys
     * @param  array<string, int>|null  $quantities
     * @return array{subtotal: float, total: float}
     */
    public static function itemTotals(array $rates, array $addonKeys, ?array $quantities): array
    {
        $prices = collect(Services::addons())->keyBy('key');
        $subtotal = 0.0;

        foreach ($addonKeys as $key) {
            $addon = $prices->get($key);

            if ($addon) {
                $subtotal += (float) $addon['price'] * (filled($addon['unit']) ? max(1, (int) ($quantities[$key] ?? 1)) : 1);
            }
        }

        $total = max($subtotal + (float) ($rates['service_fee'] ?? 0), (float) ($rates['minimum_price'] ?? 0));

        return ['subtotal' => round($subtotal, 2), 'total' => round($total, 2)];
    }
}
