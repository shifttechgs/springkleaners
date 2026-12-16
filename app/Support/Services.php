<?php

namespace App\Support;

use App\Models\Service;
use App\Models\ServiceAddon;

class Services
{
    public static function list(): array
    {
        return Service::orderBy('sort_order')->get()->mapWithKeys(fn (Service $service) => [
            $service->slug => [
                'slug' => $service->slug,
                'name' => $service->name,
                'tagline' => $service->tagline,
                'description' => $service->description,
                'inclusions' => $service->inclusions ?? [],
                'icon' => $service->icon,
                'base_price' => (float) $service->base_price,
                'included_bedrooms' => $service->included_bedrooms,
                'included_bathrooms' => $service->included_bathrooms,
                'bedroom_price' => (float) $service->bedroom_price,
                'bathroom_price' => (float) $service->bathroom_price,
                'extra_room_price' => (float) $service->extra_room_price,
                'service_fee' => (float) $service->service_fee,
                'minimum_price' => (float) ($service->minimum_price ?? 0),
                'pricing' => $service->pricing ?: Service::PRICING_ROOMS,
                'avg_hours' => $service->avg_hours,
                'unit_label' => $service->unit_label,
                'bookable' => $service->bookable,
            ],
        ])->all();
    }

    public static function find(string $slug): ?array
    {
        return static::list()[$slug] ?? null;
    }

    /** "R1,800": a service's live starting price for marketing cards (see App\Support\Prices). */
    public static function fromPrice(string $slug): string
    {
        return Prices::money(Prices::get($slug) ?? (float) config("cleaning_services.list.$slug.base_price", 0) + (float) config("cleaning_services.list.$slug.service_fee", 0));
    }

    /** True for a service priced only from the per-item add-ons booked (windows, door panels), not by rooms. */
    public static function isItemPriced(?array $service): bool
    {
        return ($service['pricing'] ?? Service::PRICING_ROOMS) === Service::PRICING_ITEMS;
    }

    /** The lowest a booking of this service can cost: its minimum for a per-item service, else base + service fee. */
    public static function startingAmount(array $service): float
    {
        return static::isItemPriced($service)
            ? (float) ($service['minimum_price'] ?? 0)
            : (float) ($service['base_price'] ?? 0) + (float) ($service['service_fee'] ?? 0);
    }

    /** Keys of the add-ons priced per item (windows, glass door panels): the only ones a per-item service offers. */
    public static function unitAddonKeys(): array
    {
        return collect(static::addons())->filter(fn ($addon) => filled($addon['unit']))->pluck('key')->all();
    }

    public static function bookable(): array
    {
        return array_filter(static::list(), fn ($service) => $service['bookable']);
    }

    public static function addons(): array
    {
        return ServiceAddon::orderBy('sort_order')->get()->map(fn (ServiceAddon $addon) => [
            'key' => $addon->key,
            'label' => $addon->label,
            'price' => (float) $addon->price,
            'unit' => $addon->unit_label,
            'desc' => $addon->description,
        ])->values()->all();
    }

    /**
     * Clean up the add-ons sent with a booking: unknown keys are dropped, per-item add-ons (windows, door
     * panels) need a quantity of at least 1 to count, and flat add-ons never carry a quantity.
     *
     * @return array{addons: array<int, string>, addon_quantities: array<string, int>|null}
     */
    public static function normaliseAddonSelection(array $keys, array $quantities): array
    {
        $byKey = collect(static::addons())->keyBy('key');
        $selected = [];
        $counts = [];

        foreach (array_unique($keys) as $key) {
            $addon = $byKey->get($key);

            if (! $addon) {
                continue;
            }

            if (filled($addon['unit'])) {
                $qty = (int) ($quantities[$key] ?? 0);

                if ($qty < 1) {
                    continue;
                }

                $counts[$key] = $qty;
            }

            $selected[] = $key;
        }

        return ['addons' => $selected, 'addon_quantities' => $counts ?: null];
    }

    public static function slugs(): array
    {
        return Service::orderBy('sort_order')->pluck('slug')->all();
    }
}
