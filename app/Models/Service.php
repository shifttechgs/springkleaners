<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    /** Prices in FAQ/blog copy are cached (App\Support\Prices): a price change in Admin shows straight away. */
    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Prices::flush());
        static::deleted(fn () => \App\Support\Prices::flush());
    }

    /** Priced from base rate + bedrooms/bathrooms (most services). */
    public const PRICING_ROOMS = 'rooms';

    /** Priced only from the per-item add-ons booked (windows, glass door panels), e.g. Window Cleaning. */
    public const PRICING_ITEMS = 'items';

    protected $fillable = [
        'slug', 'name', 'tagline', 'description', 'inclusions', 'icon', 'base_price',
        'included_bedrooms', 'included_bathrooms', 'bedroom_price', 'bathroom_price',
        'extra_room_price', 'service_fee', 'minimum_price', 'pricing', 'avg_hours', 'unit_label', 'sort_order', 'bookable',
    ];

    protected $casts = [
        'inclusions' => 'array',
        'base_price' => 'decimal:2',
        'bedroom_price' => 'decimal:2',
        'bathroom_price' => 'decimal:2',
        'extra_room_price' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'minimum_price' => 'decimal:2',
        'included_bedrooms' => 'integer',
        'included_bathrooms' => 'integer',
        'avg_hours' => 'integer',
        'sort_order' => 'integer',
        'bookable' => 'boolean',
    ];
}
