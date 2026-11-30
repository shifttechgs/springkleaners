<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceAddon extends Model
{
    /** Prices in FAQ/blog copy are cached (App\Support\Prices): a price change in Admin shows straight away. */
    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Prices::flush());
        static::deleted(fn () => \App\Support\Prices::flush());
    }

    protected $fillable = ['key', 'label', 'price', 'unit_label', 'description', 'sort_order'];

    protected $casts = [
        'price' => 'decimal:2',
        'sort_order' => 'integer',
    ];
}
