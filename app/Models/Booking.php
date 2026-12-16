<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    /** The only bookable time slots each day. One booking per slot, so the daily capacity is the slot count. */
    public const MORNING_SLOT = '8:00 AM – 12:00 PM';

    public const AFTERNOON_SLOT = '1:00 PM – 5:00 PM';

    public const TIME_SLOTS = [self::MORNING_SLOT, self::AFTERNOON_SLOT];

    public const DAILY_CAPACITY = 2;

    /** Homes this size get a custom quote: no automatic price online, the admin sets it when sending the quote. */
    public const CUSTOM_QUOTE_BEDROOMS = '5+';

    public function isCustomQuoteSize(): bool
    {
        return $this->bedrooms === self::CUSTOM_QUOTE_BEDROOMS;
    }

    /** True for a per-item service booking (Window Cleaning): priced by windows and panels, not rooms. */
    public function isItemPriced(): bool
    {
        $pricing = $this->price_rates['pricing'] ?? \App\Support\Services::find((string) $this->service)['pricing'] ?? null;

        return $pricing === Service::PRICING_ITEMS;
    }

    /**
     * The slot a stored time belongs to. Older bookings were saved with single times ("9:00 AM", "2:00 PM"),
     * so anything before noon counts as the morning slot and anything from noon on as the afternoon slot.
     */
    public static function slotFor(?string $time): string
    {
        if (in_array($time, self::TIME_SLOTS, true)) {
            return $time;
        }

        try {
            return \Illuminate\Support\Carbon::parse((string) $time)->hour < 12 ? self::MORNING_SLOT : self::AFTERNOON_SLOT;
        } catch (\Throwable) {
            return self::MORNING_SLOT;
        }
    }

    /** Slots already taken on a date, by bookings that still hold their slot. */
    public static function takenSlots(\DateTimeInterface $date): array
    {
        return self::query()
            ->whereIn('status', BookingStatus::occupyingSlot())
            ->whereDate('date', $date->format('Y-m-d'))
            ->pluck('time')
            ->map(fn ($time) => self::slotFor($time))
            ->unique()
            ->values()
            ->all();
    }

    /** Lock a date while a booking is checked and saved, so two people can't take the same slot at the same moment. */
    public static function withDateLock(\DateTimeInterface $date, callable $callback): mixed
    {
        return \Illuminate\Support\Facades\Cache::lock('booking-date:'.$date->format('Y-m-d'), 15)->block(10, $callback);
    }

    /**
     * Days of the week we take bookings on (Carbon dayOfWeek: 0 = Sunday … 6 = Saturday).
     * Currently weekends only. Add 1–5 back to reopen weekdays.
     */
    public const BOOKABLE_DAYS = [6, 0];

    public function isInvoiced(): bool
    {
        return filled($this->invoice_number);
    }

    /** A paid invoice is a closed record; until then the quote/invoice can still be corrected. */
    public function isPriceLocked(): bool
    {
        return $this->isInvoiced() && $this->payment_status === PaymentStatus::Paid;
    }

    /** Corrected since it was last emailed (or never emailed since the correction). */
    public function invoiceNeedsResend(): bool
    {
        return $this->invoice_revised_at !== null
            && ($this->invoice_sent_at === null || $this->invoice_sent_at->lt($this->invoice_revised_at));
    }

    public static function isBookableDay(\DateTimeInterface $date): bool
    {
        return (in_array((int) $date->format('w'), self::BOOKABLE_DAYS, true) || self::isExtraOpen($date))
            && ! self::isClosed($date);
    }

    /** Extra days we take bookings on outside BOOKABLE_DAYS (config/open_dates.php), as 'YYYY-MM-DD' => reason. */
    public static function openDates(): array
    {
        return (array) config('open_dates', []);
    }

    public static function isExtraOpen(\DateTimeInterface $date): bool
    {
        return array_key_exists($date->format('Y-m-d'), self::openDates());
    }

    /** Dates we're closed (config/closed_dates.php), as 'YYYY-MM-DD' => reason. */
    public static function closedDates(): array
    {
        return (array) config('closed_dates', []);
    }

    public static function isClosed(\DateTimeInterface $date): bool
    {
        return array_key_exists($date->format('Y-m-d'), self::closedDates());
    }

    /** What to tell someone who picked a day we don't take bookings on. */
    public static function unbookableDayMessage(\DateTimeInterface $date): string
    {
        return self::isClosed($date)
            ? "We're closed on ".$date->format('l j F').'. Please pick another date.'
            : 'We only take bookings on Saturdays and Sundays — pick a weekend date.';
    }

    /**
     * The service rates a booking is priced at (base price, included rooms, per-room prices, service fee), locked in
     * when it is made, so changing prices in Admin > Services only affects new bookings. Taken again if an admin
     * moves the booking to a different service.
     */
    protected static function booted(): void
    {
        static::saving(function (Booking $booking) {
            if (blank($booking->price_rates) || $booking->isDirty('service')) {
                $booking->price_rates = \App\Support\QuotePricing::currentRates($booking->service);
            }
        });
    }

    protected $fillable = [
        'client_id', 'service', 'date', 'time', 'name', 'phone', 'address', 'suburb',
        'property_type', 'bedrooms', 'bathrooms', 'extra_rooms', 'last_cleaned',
        'floor_types', 'pets', 'notes', 'access_instructions', 'parking', 'photo_consent',
        'addons', 'addon_quantities', 'service_snapshot', 'price_rates', 'booking_type', 'frequency', 'subtotal', 'total',
        'status', 'quoted_price', 'admin_notes', 'accepted_token',
        'quote_sent_at', 'accepted_at', 'quote_items', 'quote_edited_at',
        'invoice_number', 'invoiced_at', 'invoice_revised_at', 'invoice_sent_at', 'payment_status', 'payment_method', 'paid_at',
        'deposit_amount', 'deposit_paid_at', 'confirmation_sent_at', 'thank_you_sent_at',
    ];

    protected $casts = [
        'date' => 'date',
        'floor_types' => 'array',
        'addons' => 'array',
        'addon_quantities' => 'array',
        'service_snapshot' => 'array',
        'price_rates' => 'array',
        'pets' => 'boolean',
        'photo_consent' => 'boolean',
        'subtotal' => 'decimal:2',
        'total' => 'decimal:2',
        'quoted_price' => 'decimal:2',
        'status' => BookingStatus::class,
        'quote_sent_at' => 'datetime',
        'quote_items' => 'array',
        'quote_edited_at' => 'datetime',
        'accepted_at' => 'datetime',
        'invoiced_at' => 'datetime',
        'invoice_revised_at' => 'datetime',
        'invoice_sent_at' => 'datetime',
        'payment_status' => PaymentStatus::class,
        'paid_at' => 'datetime',
        'deposit_amount' => 'decimal:2',
        'deposit_paid_at' => 'datetime',
        'confirmation_sent_at' => 'datetime',
        'thank_you_sent_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
