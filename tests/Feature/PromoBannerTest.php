<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Support\PromoBanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** The seasonal strip (config/promo_banner.php) counts real open weekends and switches itself off. */
class PromoBannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'promo_banner' => ['enabled' => true, 'id' => 'holidays-2026', 'starts' => '2026-11-30', 'ends' => '2027-01-01', 'countdown_until' => '2026-12-24'],
            'closed_dates' => ['2026-12-26' => 'Closed', '2026-12-27' => 'Closed'],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function at(string $date): ?array
    {
        Carbon::setTestNow(Carbon::parse($date.' 08:00', 'Africa/Johannesburg'));

        return PromoBanner::current();
    }

    private function fill(string $date): void
    {
        foreach ([Booking::MORNING_SLOT, Booking::AFTERNOON_SLOT] as $slot) {
            Booking::create(['service' => 'deep-cleaning', 'date' => $date, 'time' => $slot, 'name' => 'Test', 'phone' => '0800000000', 'status' => BookingStatus::Pending]);
        }
    }

    public function test_counts_down_the_weekends_before_christmas(): void
    {
        $this->assertSame('Only 3 weekends left before Christmas', $this->at('2026-11-30')['headline']);
        $this->assertSame('2 weekends left before Christmas', $this->at('2026-12-07')['short']);
        $this->assertSame('Last weekend before Christmas', $this->at('2026-12-14')['headline']);
    }

    public function test_a_fully_booked_weekend_is_not_counted(): void
    {
        $this->fill('2026-12-12');
        $this->fill('2026-12-13');

        $this->assertStringStartsWith('Only 2 weekends left', $this->at('2026-11-30')['headline']);
    }

    public function test_after_the_countdown_it_wishes_happy_holidays_and_skips_the_closed_weekend(): void
    {
        $this->assertSame('Bookings reopen 2 Jan', $this->at('2026-12-25')['sub']);
        $this->assertSame('Happy holidays', $this->at('2026-12-25')['label']);
    }

    public function test_hidden_outside_its_dates_or_when_switched_off(): void
    {
        $this->assertNull($this->at('2026-11-29'));
        $this->assertNull($this->at('2027-01-02'));

        config(['promo_banner.enabled' => false]);
        $this->assertNull($this->at('2026-12-07'));
    }

    public function test_shows_on_public_pages_but_not_on_the_booking_page(): void
    {
        $this->at('2026-12-07');

        $this->get('/faq')->assertOk()->assertSee('id="promoBar"', false)->assertSee('2 weekends left before Christmas');
        $this->get('/')->assertOk()->assertSee('id="promoBar"', false)->assertSee('max-lg:hidden', false);
        $this->get(route('booking.show'))->assertOk()->assertDontSee('id="promoBar"', false);
    }
}
