<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Support\QuotePricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Raising prices in Admin > Services must only affect bookings made afterwards. */
class PriceRatesLockedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function book(string $service = 'deep-cleaning', string $email = 'client@example.com'): Booking
    {
        $this->postJson('/book/reserve', [
            'service' => $service,
            'date' => Carbon::now()->next(Carbon::SATURDAY)->toDateString(),
            'time' => Booking::MORNING_SLOT,
            'name' => 'Test Client', 'phone' => '0821234567', 'email' => $email,
            'bedrooms' => '4', 'bathrooms' => '2', 'extra_rooms' => '0',
        ])->assertOk();

        return Booking::latest('id')->first();
    }

    private function raiseDeepCleanPrices(): void
    {
        Service::where('slug', 'deep-cleaning')->update(['base_price' => 1750, 'bedroom_price' => 500, 'bathroom_price' => 150, 'service_fee' => 50]);
    }

    public function test_an_existing_booking_keeps_its_price_after_prices_go_up(): void
    {
        $booking = $this->book();
        $before = QuotePricing::total(QuotePricing::lineItems($booking));

        $this->raiseDeepCleanPrices();

        $booking->refresh();
        $this->assertSame($before, QuotePricing::total(QuotePricing::lineItems($booking)), 'Quote lines unchanged');

        // Saving the booking again (an admin edit) must not pick up the new prices either.
        $booking->update(['admin_notes' => 'Called the client']);
        $this->assertSame($before, QuotePricing::total(QuotePricing::lineItems($booking->fresh())));
    }

    public function test_a_new_booking_gets_the_new_prices(): void
    {
        $this->raiseDeepCleanPrices();

        $booking = $this->book();

        // 4 bed / 2 bath: R1,750 base + 2 extra bedrooms × R500 + 1 extra bathroom × R150 + R50 fee.
        $this->assertSame(2950.0, QuotePricing::total(QuotePricing::lineItems($booking)));
        $this->assertEquals(1750, $booking->price_rates['base_price']);
    }

    public function test_moving_a_booking_to_another_service_takes_that_services_current_prices(): void
    {
        $booking = $this->book();
        $this->raiseDeepCleanPrices();

        $booking->update(['service' => 'post-construction']);

        $expected = Service::where('slug', 'post-construction')->value('base_price');
        $this->assertEquals((float) $expected, $booking->fresh()->price_rates['base_price']);
    }
}
