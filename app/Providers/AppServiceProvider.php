<?php

namespace App\Providers;

use App\Http\Controllers\BookingController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            URL::forceRootUrl(config('app.url'));
        }

        // Booking requests: stops anyone hammering the endpoint. A person submits once, maybe twice after picking
        // another slot. The cap on bookings actually made lives in BookingController (it only counts successes).
        RateLimiter::for('booking-reserve', function (Request $request) {
            $limits = config('cleaning_services.booking_limits');
            $tooMany = fn () => response()->json([
                'status' => 'too_many',
                'message' => BookingController::TOO_MANY_MESSAGE,
            ], 429);

            return [
                Limit::perMinute($limits['attempts_per_minute'])->by('booking-min:'.$request->ip())->response($tooMany),
                Limit::perHour($limits['attempts_per_hour'])->by('booking-hour:'.$request->ip())->response($tooMany),
            ];
        });
    }
}
