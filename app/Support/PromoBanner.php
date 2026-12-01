<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * The seasonal banner (config/promo_banner.php). Its wording comes from the same rules the booking form uses
 * (weekends only, closed dates, two jobs a day), so it never promises a day the form would refuse.
 */
class PromoBanner
{
    /** Banner content for today, or null when there's nothing to show. */
    public static function current(): ?array
    {
        $config = (array) config('promo_banner', []);
        if (! ($config['enabled'] ?? false) || empty($config['starts']) || empty($config['ends'])) {
            return null;
        }

        // The server runs on UTC; the business day is Cape Town's.
        $today = Carbon::now('Africa/Johannesburg')->startOfDay();
        if ($today->lt(Carbon::parse($config['starts'], 'Africa/Johannesburg'))
            || $today->gt(Carbon::parse($config['ends'], 'Africa/Johannesburg'))) {
            return null;
        }

        $until = Carbon::parse($config['countdown_until'] ?? $config['ends'], 'Africa/Johannesburg');

        return Cache::remember('promo-banner:'.$config['id'].':'.$today->toDateString(), 300, function () use ($config, $today, $until) {
            $banner = ['id' => (string) $config['id'], 'href' => route('booking.show')];

            if ($today->gt($until)) {
                $reopen = self::nextBookableDay($until->copy()->addDay())->format('j M');

                return $banner + [
                    'label' => 'Happy holidays',
                    'headline' => 'From all of us at SpringKleaners',
                    'sub' => "Bookings reopen {$reopen}",
                    'short' => "Happy holidays · back {$reopen}",
                    'cta' => 'Book January',
                ];
            }

            $weekends = self::openWeekends($today, $until);
            $banner['label'] = 'Festive season';
            $banner['tag'] = 'Festive'; // the short label on the phone homepage chip

            return $banner + match (true) {
                $weekends === 0 => [
                    'headline' => 'Our weekends before Christmas are fully booked',
                    'sub' => 'January dates are open',
                    'short' => 'Christmas weekends are full',
                    'cta' => 'Book January',
                ],
                $weekends === 1 => [
                    'headline' => 'Last weekend before Christmas',
                    'sub' => 'Book your pre-holiday clean',
                    'short' => 'Last weekend before Christmas',
                    'cta' => 'Pick a date',
                ],
                default => [
                    'headline' => "Only {$weekends} weekends left before Christmas",
                    'sub' => 'Book your pre-holiday clean',
                    'short' => "{$weekends} weekends left before Christmas",
                    'cta' => 'Pick a date',
                ],
            };
        });
    }

    /** Weekends from $from to $until with at least one bookable day that isn't full yet. */
    public static function openWeekends(Carbon $from, Carbon $until): int
    {
        // A banner must never take a page down: if bookings can't be read, count by the calendar alone.
        try {
            $counts = Booking::query()
                ->whereIn('status', BookingStatus::occupyingSlot())
                ->whereBetween('date', [$from->toDateString(), $until->toDateString()])
                ->get(['date'])
                ->countBy(fn (Booking $booking) => $booking->date->toDateString());
        } catch (\Throwable $e) {
            report($e);
            $counts = collect();
        }

        $weekends = [];
        for ($day = $from->copy(); $day->lte($until); $day->addDay()) {
            // Only Sat/Sun count: extra open weekdays (config/open_dates.php) aren't "weekends".
            if ($day->isWeekend() && Booking::isBookableDay($day) &&($counts[$day->toDateString()] ?? 0) < Booking::DAILY_CAPACITY) {
                // Saturday and the Sunday after it are one weekend.
                $weekends[$day->copy()->startOfWeek(Carbon::SATURDAY)->toDateString()] = true;
            }
        }

        return count($weekends);
    }

    private static function nextBookableDay(Carbon $from): Carbon
    {
        $day = $from->copy();
        for ($i = 0; $i < 60 && ! Booking::isBookableDay($day); $i++) {
            $day->addDay();
        }

        return $day;
    }
}
